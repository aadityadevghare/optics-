<?php

/**
 * FILE: DeadStockModel.php
 *
 * PURPOSE:
 * Implements Optical Stop's Intelligent Stock Deadlock Detector and Inventory
 * Reorder Intelligence based strictly on actual recorded stock, purchase dates,
 * and sales history.
 *
 * RESPONSIBILITIES:
 * 1. Manage Admin-configurable stock-ageing bracket rules (`stock_ageing_rules`).
 * 2. Analyze every active in-stock SKU to compute days in inventory, blocked cost
 *    value, ageing bracket, and actionable clearance/discount recommendations.
 * 3. Persist snapshots into `stock_ageing_records` and surface dashboard insights
 *    (e.g., exact value unsold for >120 days).
 * 4. Identify fast-moving SKUs needing immediate reorder vs excess/slow SKUs.
 *
 * CONNECTED MODEL:
 * InventoryModel.php, ProductModel.php
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;
use DateTimeImmutable;

/**
 * Stock Deadlock Detector and Reorder Intelligence model.
 */
class DeadStockModel extends Model
{
    protected $table            = 'stock_ageing_records';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'product_id',
        'stock_qty',
        'cost_value',
        'retail_value',
        'days_in_inventory',
        'last_sold_at',
        'units_sold',
        'ageing_bracket',
        'recommendation',
        'analyzed_at',
    ];

    /**
     * FUNCTION: getAgeingRules()
     *
     * PURPOSE:
     * Retrieves all Admin-configured stock-ageing brackets ordered by min_days.
     *
     * WHY IT IS REQUIRED:
     * Allows Admins to customize Fresh / Normal / Slow / Risk / Critical thresholds.
     *
     * @return list<array<string, mixed>>
     */
    public function getAgeingRules(): array
    {
        $rules = $this->db->table('stock_ageing_rules')
            ->orderBy('min_days', 'ASC')
            ->get()
            ->getResultArray();

        if ($rules !== []) {
            return $rules;
        }

        // Default fallback if seeder hasn't run yet in an isolated test
        return [
            ['id' => 1, 'bracket_name' => 'Fresh Stock', 'slug' => 'fresh', 'min_days' => 0, 'max_days' => 30, 'badge_class' => 'os-badge-success', 'recommended_action' => 'Monitor sell-through normally.'],
            ['id' => 2, 'bracket_name' => 'Normal Stock', 'slug' => 'normal', 'min_days' => 31, 'max_days' => 60, 'badge_class' => 'os-badge-teal', 'recommended_action' => 'Feature in store display.'],
            ['id' => 3, 'bracket_name' => 'Slow Moving', 'slug' => 'slow_moving', 'min_days' => 61, 'max_days' => 90, 'badge_class' => 'os-badge-amber', 'recommended_action' => 'Bundle with lens package or promote.'],
            ['id' => 4, 'bracket_name' => 'Dead Stock Risk', 'slug' => 'dead_stock_risk', 'min_days' => 91, 'max_days' => 180, 'badge_class' => 'os-badge-amber', 'recommended_action' => 'Recommend 15–20% discount and pause reorders.'],
            ['id' => 5, 'bracket_name' => 'Critical Dead Stock', 'slug' => 'critical_dead_stock', 'min_days' => 181, 'max_days' => null, 'badge_class' => 'os-badge-danger', 'recommended_action' => 'Run clearance discount (25%+) or discontinue SKU.'],
        ];
    }

    /**
     * FUNCTION: updateAgeingRule()
     *
     * PURPOSE:
     * Updates a configurable stock-ageing bracket's day bounds and action guidance.
     *
     * WHY IT IS REQUIRED:
     * Satisfies Admin configurability of stock-ageing categories.
     *
     * @param array<string, mixed> $data
     */
    public function updateAgeingRule(int $ruleId, array $data): bool
    {
        return $this->db->table('stock_ageing_rules')
            ->where('id', $ruleId)
            ->update([
                'min_days'           => max(0, (int) $data['min_days']),
                'max_days'           => $data['max_days'] !== '' && $data['max_days'] !== null ? (int) $data['max_days'] : null,
                'recommended_action' => $data['recommended_action'],
                'updated_at'         => date('Y-m-d H:i:s'),
            ]);
    }

    /**
     * FUNCTION: analyzeInventory()
     *
     * PURPOSE:
     * Evaluates all active products with recorded inventory against real purchase
     * and sale dates, updates `stock_ageing_records`, and returns structured
     * deadlock, blocked capital, and reorder intelligence reports.
     *
     * WHY IT IS REQUIRED:
     * Guarantees every metric and recommendation comes strictly from real DB records.
     *
     * @return array<string, mixed>
     */
    public function analyzeInventory(bool $persistSnapshot = true): array
    {
        $rules = $this->getAgeingRules();
        $today = new DateTimeImmutable(date('Y-m-d'));
        $now   = date('Y-m-d H:i:s');

        $rows = $this->db->table('products p')
            ->select(
                'p.id, p.sku, p.name, p.cost_price, p.selling_price, p.discount_percent, '
                . 'p.units_sold, p.created_at, c.name AS category_name, b.name AS brand_name, '
                . 'COALESCE(ps.quantity_on_hand, 0) AS stock_qty, '
                . 'COALESCE(ps.reorder_level, 5) AS reorder_level, '
                . 'ps.last_purchased_at, ps.last_sold_at'
            )
            ->join('categories c', 'c.id = p.category_id')
            ->join('brands b', 'b.id = p.brand_id')
            ->join('product_stock ps', 'ps.product_id = p.id', 'left')
            ->where('p.is_active', 1)
            ->where('p.deleted_at IS NULL', null, false)
            ->get()
            ->getResultArray();

        $analyzedItems        = [];
        $bracketSummary       = [];
        $blockedOver120Value  = 0.0;
        $deadlockValue        = 0.0;
        $deadlockCount        = 0;
        $reorderCandidates    = [];
        $excessCandidates     = [];

        foreach ($rules as $r) {
            $bracketSummary[$r['bracket_name']] = [
                'bracket_name' => $r['bracket_name'],
                'badge_class'  => $r['badge_class'],
                'sku_count'    => 0,
                'units'        => 0,
                'cost_value'   => 0.0,
            ];
        }

        foreach ($rows as $row) {
            $stockQty     = (int) $row['stock_qty'];
            $reorderLevel = (int) $row['reorder_level'];
            $unitsSold    = (int) $row['units_sold'];
            $costPrice    = (float) $row['cost_price'];
            $sellPrice    = (float) $row['selling_price'];

            // Reorder Intelligence: fast-selling low-stock items
            if ($stockQty <= $reorderLevel || ($unitsSold >= 20 && $stockQty <= ($reorderLevel * 2))) {
                $reorderCandidates[] = [
                    'id'            => (int) $row['id'],
                    'sku'           => $row['sku'],
                    'name'          => $row['name'],
                    'category_name' => $row['category_name'],
                    'stock_qty'     => $stockQty,
                    'reorder_level' => $reorderLevel,
                    'units_sold'    => $unitsSold,
                    'action'        => $stockQty <= 0 ? 'Out of stock — Reorder urgently' : 'Fast mover running low — Reorder recommended',
                ];
            }

            if ($stockQty <= 0) {
                continue;
            }

            $baseDateStr = $row['last_sold_at'] ?: ($row['last_purchased_at'] ?: $row['created_at']);
            $baseDate    = new DateTimeImmutable(date('Y-m-d', strtotime((string) $baseDateStr)));
            $daysAge     = max(0, (int) $today->diff($baseDate)->days);

            $costValue   = round($stockQty * $costPrice, 2);
            $retailValue = round($stockQty * $sellPrice, 2);

            $matchedRule = $this->matchRuleForDays($rules, $daysAge);
            $bracketName = (string) $matchedRule['bracket_name'];
            $actionText  = (string) $matchedRule['recommended_action'];

            if ($daysAge > 120) {
                $blockedOver120Value += $costValue;
            }

            if ($daysAge >= 61) {
                $deadlockValue += $costValue;
                $deadlockCount++;
            }

            if ($daysAge >= 91 && $stockQty >= 10 && $unitsSold <= 2) {
                $excessCandidates[] = [
                    'id'         => (int) $row['id'],
                    'sku'        => $row['sku'],
                    'name'       => $row['name'],
                    'stock_qty'  => $stockQty,
                    'days_age'   => $daysAge,
                    'cost_value' => $costValue,
                    'action'     => 'Excess unsold stock — Avoid repurchasing & run clearance bundle',
                ];
            }

            if (isset($bracketSummary[$bracketName])) {
                $bracketSummary[$bracketName]['sku_count']++;
                $bracketSummary[$bracketName]['units']      += $stockQty;
                $bracketSummary[$bracketName]['cost_value'] += $costValue;
            }

            $itemRecord = [
                'product_id'        => (int) $row['id'],
                'sku'               => $row['sku'],
                'name'              => $row['name'],
                'category_name'     => $row['category_name'],
                'brand_name'        => $row['brand_name'],
                'stock_qty'         => $stockQty,
                'cost_value'        => $costValue,
                'retail_value'      => $retailValue,
                'days_in_inventory' => $daysAge,
                'last_sold_at'      => $row['last_sold_at'],
                'last_purchased_at' => $row['last_purchased_at'],
                'units_sold'        => $unitsSold,
                'discount_percent'  => (int) $row['discount_percent'],
                'ageing_bracket'    => $bracketName,
                'badge_class'       => $matchedRule['badge_class'],
                'recommendation'    => $actionText,
            ];
            $analyzedItems[] = $itemRecord;

            if ($persistSnapshot) {
                $existing = $this->where('product_id', (int) $row['id'])->first();
                $payload  = [
                    'product_id'        => (int) $row['id'],
                    'stock_qty'         => $stockQty,
                    'cost_value'        => $costValue,
                    'retail_value'      => $retailValue,
                    'days_in_inventory' => $daysAge,
                    'last_sold_at'      => $row['last_sold_at'],
                    'units_sold'        => $unitsSold,
                    'ageing_bracket'    => $bracketName,
                    'recommendation'    => $actionText,
                    'analyzed_at'       => $now,
                ];
                if ($existing) {
                    $this->update((int) $existing['id'], $payload);
                } else {
                    $this->insert($payload);
                }
            }
        }

        usort($analyzedItems, static fn (array $a, array $b): int => $b['days_in_inventory'] <=> $a['days_in_inventory']);

        return [
            'items'                  => $analyzedItems,
            'bracket_summary'        => array_values($bracketSummary),
            'blocked_over_120_value' => round($blockedOver120Value, 2),
            'deadlock_value'         => round($deadlockValue, 2),
            'deadlock_count'         => $deadlockCount,
            'reorder_candidates'     => $reorderCandidates,
            'excess_candidates'      => $excessCandidates,
            'rules'                  => $rules,
        ];
    }

    /**
     * @param list<array<string, mixed>> $rules
     *
     * @return array<string, mixed>
     */
    private function matchRuleForDays(array $rules, int $days): array
    {
        foreach ($rules as $rule) {
            $min = (int) $rule['min_days'];
            $max = $rule['max_days'] !== null ? (int) $rule['max_days'] : PHP_INT_MAX;
            if ($days >= $min && $days <= $max) {
                return $rule;
            }
        }

        return end($rules) ?: [
            'bracket_name'       => 'Unclassified',
            'badge_class'        => 'os-badge-navy',
            'recommended_action' => 'Review stock movement.',
        ];
    }
}
