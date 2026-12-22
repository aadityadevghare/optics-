<?php

/**
 * FILE: StyleDNAModel.php
 *
 * PURPOSE:
 * Manages Personal Style DNA profiles (`style_profiles`) and computes
 * Intelligent Product Recommendations (`product_recommendations`) based on
 * saved customer preferences, budget, and frame attributes.
 *
 * RESPONSIBILITIES:
 * 1. Persist and update a customer's Style DNA card with a public share token.
 * 2. Compute a descriptive Style Archetype from selected style & occasions.
 * 3. Score active catalog products against Style DNA attributes and refresh
 *    `product_recommendations`.
 * 4. Serve public shareable Style DNA cards without exposing personal data.
 *
 * CONNECTED MODEL:
 * ProductModel.php, CustomerModel.php
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;

/**
 * Personal Style DNA and intelligent recommendation model.
 */
class StyleDNAModel extends Model
{
    protected $table            = 'style_profiles';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'customer_id',
        'share_token',
        'archetype_name',
        'preferred_shapes',
        'preferred_colors',
        'preferred_material',
        'budget_max',
        'preferred_style',
        'occasions',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * FUNCTION: findByCustomerId()
     *
     * PURPOSE:
     * Fetches the customer's Personal Style DNA profile.
     *
     * WHY IT IS REQUIRED:
     * Displays the personalized Style DNA card in the Customer Panel.
     *
     * @return array<string, mixed>|null
     */
    public function findByCustomerId(int $customerId): ?array
    {
        return $this->where('customer_id', $customerId)->first();
    }

    /**
     * FUNCTION: findPublicByToken()
     *
     * PURPOSE:
     * Loads a shareable Style DNA card by `share_token` without sensitive customer fields.
     *
     * WHY IT IS REQUIRED:
     * Allows customers to share their eyewear style profile safely with friends/stylists.
     *
     * @return array<string, mixed>|null
     */
    public function findPublicByToken(string $shareToken): ?array
    {
        $row = $this->db->table('style_profiles sp')
            ->select('sp.*, u.full_name AS display_first_name')
            ->join('customers c', 'c.id = sp.customer_id')
            ->join('users u', 'u.id = c.user_id')
            ->where('sp.share_token', trim($shareToken))
            ->get()
            ->getRowArray();

        if (! $row) {
            return null;
        }

        // Only expose first name on public share card
        $parts                     = explode(' ', trim((string) $row['display_first_name']));
        $row['display_first_name'] = $parts[0] ?: 'Optical Stop Member';

        return $row;
    }

    /**
     * FUNCTION: saveProfileAndRecommend()
     *
     * PURPOSE:
     * Saves or updates Style DNA preferences, assigns a Style Archetype, and
     * refreshes personalized `product_recommendations` from active catalog frames.
     *
     * WHY IT IS REQUIRED:
     * Connects Style DNA directly to intelligent frame recommendations.
     *
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    public function saveProfileAndRecommend(int $customerId, array $input): array
    {
        $shapes   = array_values(array_filter(array_map('trim', (array) ($input['preferred_shapes'] ?? []))));
        $colors   = array_values(array_filter(array_map('trim', (array) ($input['preferred_colors'] ?? []))));
        $occasions = array_values(array_filter(array_map('trim', (array) ($input['occasions'] ?? []))));
        $material = trim((string) ($input['preferred_material'] ?? 'Acetate'));
        $style    = trim((string) ($input['preferred_style'] ?? 'Classic Heritage'));
        $budget   = max(500.0, (float) ($input['budget_max'] ?? 3500.0));

        $archetype = match ($style) {
            'Minimalist Executive' => 'The Precision Minimalist',
            'Bold Statement'       => 'The Avant-Garde Curator',
            'Featherweight Active' => 'The Dynamic Mover',
            default                => 'The Timeless Classic',
        };

        $existing = $this->where('customer_id', $customerId)->first();
        $payload  = [
            'customer_id'        => $customerId,
            'share_token'        => $existing['share_token'] ?? bin2hex(random_bytes(10)),
            'archetype_name'     => $archetype,
            'preferred_shapes'   => implode(', ', $shapes ?: ['Rectangle']),
            'preferred_colors'   => implode(', ', $colors ?: ['Matte Black']),
            'preferred_material' => $material,
            'budget_max'         => $budget,
            'preferred_style'    => $style,
            'occasions'          => implode(', ', $occasions ?: ['Everyday Casual']),
        ];

        if ($existing) {
            $this->update((int) $existing['id'], $payload);
        } else {
            $this->insert($payload);
        }

        $this->refreshRecommendations($customerId, $shapes, $colors, $material, $budget);

        return $this->findByCustomerId($customerId) ?? $payload;
    }

    /**
     * FUNCTION: getRecommendationsForCustomer()
     *
     * PURPOSE:
     * Retrieves top recommended active frames stored for `$customerId`, falling
     * back to featured in-stock frames when Style DNA is not yet completed.
     *
     * WHY IT IS REQUIRED:
     * Surfaces personalized product picks on Customer Dashboard and Style DNA card.
     *
     * @return list<array<string, mixed>>
     */
    public function getRecommendationsForCustomer(int $customerId, int $limit = 4): array
    {
        $recs = $this->db->table('product_recommendations pr')
            ->select(
                'pr.reason, pr.score, p.*, c.name AS category_name, c.slug AS category_slug, '
                . 'b.name AS brand_name, COALESCE(ps.quantity_on_hand, 0) AS stock_qty, '
                . 'COALESCE(ps.reorder_level, 5) AS reorder_level, pi.image_path AS primary_image'
            )
            ->join('products p', 'p.id = pr.product_id')
            ->join('categories c', 'c.id = p.category_id')
            ->join('brands b', 'b.id = p.brand_id')
            ->join('product_stock ps', 'ps.product_id = p.id', 'left')
            ->join('product_images pi', 'pi.product_id = p.id AND pi.is_primary = 1', 'left')
            ->where('pr.customer_id', $customerId)
            ->where('p.is_active', 1)
            ->where('p.deleted_at IS NULL', null, false)
            ->orderBy('pr.score', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        if ($recs !== []) {
            return $recs;
        }

        return (new ProductModel())->getHomepageSection('is_featured', $limit);
    }

    /**
     * @param list<string> $shapes
     * @param list<string> $colors
     */
    private function refreshRecommendations(int $customerId, array $shapes, array $colors, string $material, float $budget): void
    {
        $products = $this->db->table('products p')
            ->select('p.*, COALESCE(ps.quantity_on_hand, 0) AS stock_qty')
            ->join('product_stock ps', 'ps.product_id = p.id', 'left')
            ->where('p.is_active', 1)
            ->where('p.deleted_at IS NULL', null, false)
            ->get()
            ->getResultArray();

        $scored = [];
        foreach ($products as $prod) {
            $score   = 10;
            $reasons = [];

            if (in_array($prod['frame_shape'], $shapes, true)) {
                $score += 35;
                $reasons[] = 'Matches ' . $prod['frame_shape'] . ' shape';
            }
            if (strcasecmp((string) $prod['frame_material'], $material) === 0) {
                $score += 25;
                $reasons[] = $material . ' material';
            }
            if (in_array($prod['frame_color'], $colors, true)) {
                $score += 20;
                $reasons[] = $prod['frame_color'] . ' finish';
            }
            if ((float) $prod['selling_price'] <= $budget) {
                $score += 15;
                $reasons[] = 'Within ₹' . number_format($budget, 0) . ' budget';
            }
            if ((int) $prod['stock_qty'] > 0) {
                $score += 10;
            }

            $scored[] = [
                'product_id' => (int) $prod['id'],
                'score'      => $score,
                'reason'     => $reasons !== [] ? implode(' • ', $reasons) : 'Popular Optical Stop frame',
            ];
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        $this->db->table('product_recommendations')->where('customer_id', $customerId)->delete();
        $now = date('Y-m-d H:i:s');
        foreach (array_slice($scored, 0, 6) as $pick) {
            $this->db->table('product_recommendations')->insert([
                'customer_id' => $customerId,
                'product_id'  => $pick['product_id'],
                'reason'      => $pick['reason'],
                'score'       => $pick['score'],
                'created_at'  => $now,
            ]);
        }
    }
}
