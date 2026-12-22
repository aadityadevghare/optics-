<?php

/**
 * FILE: HrmsModel.php
 *
 * PURPOSE:
 * Complete HRMS, Automatic Target & Commission Engine, Financial Ledger,
 * KYC Document Vault, Perks Management, Sales Slips, and Monthly Payroll engine
 * for OptiVista store staff.
 *
 * RESPONSIBILITIES:
 * 1. Manage rich staff HR profiles, profile photos, bank/PAN/emergency records.
 * 2. Store and verify private HR/KYC documents (`staff_documents`).
 * 3. Assign sales/order targets and AUTOMATICALLY compute real-time progress,
 *    sales commissions, target completion bonuses, and unlocked perks whenever
 *    counter bills or approved orders are recorded.
 * 4. Maintain a double-entry-style Staff Financial Ledger (`staff_ledger_entries`).
 * 5. Auto-generate monthly Salary Slips and itemized Sales Slips from live DB rows.
 *
 * CONNECTED MODEL:
 * StaffModel.php, OrderModel.php, UserModel.php
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;

/**
 * Automated HRMS, Payroll, Targets, Incentives, Perks & Ledger model.
 */
class HrmsModel extends Model
{
    protected $table      = 'staff_profiles';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    /**
     * FUNCTION: getExecutiveOverview()
     *
     * PURPOSE:
     * Aggregates HR, photo, sales, target progress, incentives, ledger balance,
     * perks, documents, and current-month payroll status for every staff member.
     *
     * WHY IT IS REQUIRED:
     * Powers the Admin HRMS Executive Console KPIs and staff directory table.
     *
     * @return array{kpis: array<string, mixed>, staff: list<array<string, mixed>>, active_targets: list<array<string, mixed>>, month_year: string}
     */
    public function getExecutiveOverview(?string $monthYear = null): array
    {
        $monthYear = ($monthYear && preg_match('/^\d{4}-\d{2}$/', $monthYear)) ? $monthYear : date('Y-m');

        $staffRows = $this->db->table('staff_profiles sp')
            ->select(
                'sp.*, u.full_name, u.email, u.phone, u.is_active, u.last_login_at, '
                . "COUNT(o.id) AS orders_handled, "
                . "COALESCE(SUM(CASE WHEN o.order_status NOT IN ('cancelled','returned') THEN o.grand_total ELSE 0 END), 0) AS sales_total"
            )
            ->join('users u', 'u.id = sp.user_id')
            ->join('orders o', 'o.staff_user_id = u.id AND o.deleted_at IS NULL', 'left')
            ->where('sp.deleted_at IS NULL', null, false)
            ->where('u.deleted_at IS NULL', null, false)
            ->groupBy('sp.id')
            ->orderBy('sales_total', 'DESC')
            ->get()
            ->getResultArray();

        $totalIncentives = 0.0;
        $totalPayroll    = 0.0;
        $achievedCount   = 0;
        $activeCount     = 0;

        foreach ($staffRows as &$st) {
            $uid = (int) $st['user_id'];

            $st['ledger_balance'] = $this->getLedgerBalance($uid);

            $docRow               = $this->db->table('staff_documents')->selectCount('id', 'cnt')->where('staff_user_id', $uid)->get()->getRowArray();
            $st['docs_count']     = (int) ($docRow['cnt'] ?? 0);

            $perkRow              = $this->db->table('staff_perks')->selectCount('id', 'cnt')->where('staff_user_id', $uid)->whereIn('status', ['active', 'unlocked'])->get()->getRowArray();
            $st['perks_count']    = (int) ($perkRow['cnt'] ?? 0);

            $incRow               = $this->db->table('staff_incentives')->selectSum('amount', 'tot')->where('staff_user_id', $uid)->get()->getRowArray();
            $st['incentive_total'] = round((float) ($incRow['tot'] ?? 0), 2);
            $totalIncentives      += $st['incentive_total'];

            $latestTarget         = $this->db->table('staff_targets')
                ->where('staff_user_id', $uid)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
            $st['latest_target']  = $latestTarget ?: null;

            $slip                 = $this->db->table('staff_salary_slips')
                ->where(['staff_user_id' => $uid, 'month_year' => $monthYear])
                ->get()
                ->getRowArray();
            $st['current_slip']   = $slip ?: null;
            $totalPayroll         += $slip ? (float) $slip['net_payable'] : ((float) ($st['base_salary'] ?? 0) + (float) ($st['hra_allowance'] ?? 0));
        }
        unset($st);

        $allTargets = $this->db->table('staff_targets st')
            ->select('st.*, u.full_name, sp.staff_code')
            ->join('users u', 'u.id = st.staff_user_id')
            ->join('staff_profiles sp', 'sp.user_id = u.id', 'left')
            ->orderBy('st.id', 'DESC')
            ->limit(25)
            ->get()
            ->getResultArray();

        foreach ($allTargets as $tg) {
            if ($tg['status'] === 'achieved') {
                $achievedCount++;
            } elseif ($tg['status'] === 'active') {
                $activeCount++;
            }
        }

        return [
            'month_year'     => $monthYear,
            'staff'          => $staffRows,
            'active_targets' => $allTargets,
            'kpis'           => [
                'total_staff'      => count($staffRows),
                'active_targets'   => $activeCount,
                'achieved_targets' => $achievedCount,
                'total_incentives' => round($totalIncentives, 2),
                'monthly_payroll'  => round($totalPayroll, 2),
            ],
        ];
    }

    /**
     * FUNCTION: getStaffDossier()
     *
     * PURPOSE:
     * Loads the complete HRMS file for one staff member (profile, photo, KYC docs,
     * targets, incentives, perks, ledger passbook, sales bills, and salary slips).
     *
     * WHY IT IS REQUIRED:
     * Powers both Admin Staff Dossier (`/admin/hrms/staff/{id}`) and Staff Self-Service (`/staff/hrms`).
     *
     * @return array<string, mixed>|null
     */
    public function getStaffDossier(int $staffUserId): ?array
    {
        $profile = $this->db->table('staff_profiles sp')
            ->select('sp.*, u.full_name, u.email, u.phone, u.is_active, u.last_login_at')
            ->join('users u', 'u.id = sp.user_id')
            ->where('sp.user_id', $staffUserId)
            ->where('sp.deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (! $profile) {
            return null;
        }

        $documents = $this->db->table('staff_documents')
            ->where('staff_user_id', $staffUserId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $targets = $this->db->table('staff_targets')
            ->where('staff_user_id', $staffUserId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $incentives = $this->db->table('staff_incentives')
            ->where('staff_user_id', $staffUserId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $perks = $this->db->table('staff_perks')
            ->where('staff_user_id', $staffUserId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $ledger = $this->db->table('staff_ledger_entries')
            ->where('staff_user_id', $staffUserId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $salarySlips = $this->db->table('staff_salary_slips')
            ->where('staff_user_id', $staffUserId)
            ->orderBy('month_year', 'DESC')
            ->get()
            ->getResultArray();

        $salesStatement = $this->getSalesSlipStatement($staffUserId);

        return [
            'profile'        => $profile,
            'documents'      => $documents,
            'targets'        => $targets,
            'incentives'     => $incentives,
            'perks'          => $perks,
            'ledger'         => $ledger,
            'ledger_balance' => $this->getLedgerBalance($staffUserId),
            'salary_slips'   => $salarySlips,
            'sales_summary'  => $salesStatement['summary'],
            'recent_bills'   => $salesStatement['bills'],
        ];
    }

    /**
     * FUNCTION: updateHrProfile()
     *
     * PURPOSE:
     * Saves HR, compensation, bank, KYC, branch, and photo fields for a staff user.
     *
     * WHY IT IS REQUIRED:
     * Centralizes compensation rules used by automatic commissions and payroll slips.
     *
     * @param array<string, mixed> $data
     */
    public function updateHrProfile(int $staffUserId, array $data): bool
    {
        $now     = date('Y-m-d H:i:s');
        $payload = ['updated_at' => $now];

        $allowed = [
            'studio_branch', 'employment_type', 'base_salary', 'hra_allowance',
            'commission_rate_pct', 'bank_name', 'bank_account_no', 'bank_ifsc',
            'pan_number', 'emergency_contact', 'date_of_birth', 'avatar_path',
            'designation', 'department',
        ];

        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $payload[$field] = $data[$field];
            }
        }

        $this->db->table('staff_profiles')->where('user_id', $staffUserId)->update($payload);

        return $this->db->affectedRows() >= 0;
    }

    /**
     * FUNCTION: addDocument()
     *
     * PURPOSE:
     * Records metadata for a privately stored staff KYC/HR document.
     *
     * WHY IT IS REQUIRED:
     * Maintains verifiable staff onboarding documents safely outside public web root.
     *
     * @param array<string, mixed> $doc
     */
    public function addDocument(int $staffUserId, array $doc, ?int $uploadedBy = null): int
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('staff_documents')->insert([
            'staff_user_id'       => $staffUserId,
            'doc_type'            => trim((string) $doc['doc_type']),
            'doc_title'           => trim((string) $doc['doc_title']),
            'doc_number'          => trim((string) ($doc['doc_number'] ?? '')) ?: null,
            'file_path'           => (string) $doc['file_path'],
            'mime_type'           => (string) ($doc['mime_type'] ?? ''),
            'is_verified'         => ! empty($doc['is_verified']) ? 1 : 0,
            'uploaded_by_user_id' => $uploadedBy,
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * FUNCTION: findDocument()
     *
     * PURPOSE:
     * Looks up a single staff document row safely by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findDocument(int $docId): ?array
    {
        $row = $this->db->table('staff_documents')->where('id', $docId)->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * FUNCTION: verifyDocument()
     *
     * PURPOSE:
     * Toggles KYC verification status on a staff document.
     */
    public function verifyDocument(int $docId, bool $verified): bool
    {
        $this->db->table('staff_documents')->where('id', $docId)->update([
            'is_verified' => $verified ? 1 : 0,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        return $this->db->affectedRows() > 0;
    }

    /**
     * FUNCTION: assignTarget()
     *
     * PURPOSE:
     * Assigns a revenue/unit sales target with completion bonus & perk reward, then
     * immediately evaluates existing sales inside the target date window.
     *
     * WHY IT IS REQUIRED:
     * Enables automated goal tracking and incentive payouts upon target achievement.
     *
     * @param array<string, mixed> $data
     */
    public function assignTarget(int $staffUserId, array $data, ?int $assignedBy = null): int
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('staff_targets')->insert([
            'staff_user_id'          => $staffUserId,
            'assigned_by_user_id'    => $assignedBy,
            'title'                  => trim((string) $data['title']),
            'period_type'            => (string) ($data['period_type'] ?: 'monthly'),
            'start_date'             => (string) $data['start_date'],
            'end_date'               => (string) $data['end_date'],
            'target_sales_amount'    => round((float) ($data['target_sales_amount'] ?? 0), 2),
            'target_units_count'     => max(0, (int) ($data['target_units_count'] ?? 0)),
            'achieved_amount'        => 0.00,
            'achieved_units'         => 0,
            'achievement_pct'        => 0.00,
            'incentive_bonus_amount' => round((float) ($data['incentive_bonus_amount'] ?? 0), 2),
            'commission_percent'     => round((float) ($data['commission_percent'] ?? 2.50), 2),
            'perk_reward'            => trim((string) ($data['perk_reward'] ?? '')) ?: null,
            'status'                 => 'active',
            'incentive_awarded'      => 0,
            'created_at'             => $now,
            'updated_at'             => $now,
        ]);

        $targetId = (int) $this->db->insertID();
        $this->recalculateTargetsForStaff($staffUserId, $assignedBy);

        return $targetId;
    }

    /**
     * FUNCTION: recordSaleCommissionAndTargets()
     *
     * PURPOSE:
     * Automatically credits sales commission to `staff_incentives` + `staff_ledger_entries`
     * for a completed order and recalculates all active targets for the staff member.
     *
     * WHY IT IS REQUIRED:
     * Removes manual commission entry by awarding incentives automatically on billing.
     */
    public function recordSaleCommissionAndTargets(int $orderId): void
    {
        $order = $this->db->table('orders')->where('id', $orderId)->get()->getRowArray();
        if (! $order || empty($order['staff_user_id'])) {
            return;
        }
        if (in_array((string) $order['order_status'], ['cancelled', 'returned'], true)) {
            return;
        }

        $staffUserId = (int) $order['staff_user_id'];
        $profile     = $this->db->table('staff_profiles')->where('user_id', $staffUserId)->get()->getRowArray();
        if (! $profile) {
            return;
        }

        $already = $this->db->table('staff_incentives')
            ->where([
                'staff_user_id'  => $staffUserId,
                'reference_type' => 'order_commission',
                'reference_id'   => $orderId,
            ])
            ->countAllResults();

        if ($already === 0) {
            $rate       = (float) ($profile['commission_rate_pct'] ?? 2.50);
            $saleAmount = (float) ($order['grand_total'] ?? 0);
            $commission = round($saleAmount * ($rate / 100.0), 2);
            $earnedDate = date('Y-m-d', strtotime((string) ($order['created_at'] ?: 'now')));

            if ($commission > 0) {
                $note = 'Auto ' . number_format($rate, 2) . '% sales commission on Order ' . $order['order_number'];
                $this->db->table('staff_incentives')->insert([
                    'staff_user_id'  => $staffUserId,
                    'incentive_type' => 'sales_commission',
                    'amount'         => $commission,
                    'reference_type' => 'order_commission',
                    'reference_id'   => $orderId,
                    'notes'          => $note,
                    'status'         => 'credited',
                    'earned_on'      => $earnedDate,
                    'created_at'     => date('Y-m-d H:i:s'),
                ]);

                $this->addLedgerEntry($staffUserId, [
                    'entry_type'     => 'commission_credit',
                    'direction'      => 'credit',
                    'amount'         => $commission,
                    'reference_type' => 'order_commission',
                    'reference_id'   => $orderId,
                    'description'    => $note,
                    'entry_date'     => $earnedDate,
                ]);
            }
        }

        $this->recalculateTargetsForStaff($staffUserId, $staffUserId);
    }

    /**
     * FUNCTION: recalculateTargetsForStaff()
     *
     * PURPOSE:
     * Computes actual revenue & bill counts against each active target window,
     * and when 100% achieved, automatically awards bonus incentive, ledger credit,
     * and target-linked perk rewards idempotently.
     *
     * WHY IT IS REQUIRED:
     * Guarantees accurate, duplicate-free automatic bonus and perk fulfillment.
     */
    public function recalculateTargetsForStaff(int $staffUserId, ?int $actorId = null): int
    {
        $targets = $this->db->table('staff_targets')
            ->where('staff_user_id', $staffUserId)
            ->where('status', 'active')
            ->get()
            ->getResultArray();

        $newlyAchieved = 0;
        $now           = date('Y-m-d H:i:s');
        $today         = date('Y-m-d');

        foreach ($targets as $tg) {
            $startTs = $tg['start_date'] . ' 00:00:00';
            $endTs   = $tg['end_date'] . ' 23:59:59';

            $agg = $this->db->table('orders')
                ->select("COUNT(id) AS bills_cnt, COALESCE(SUM(grand_total), 0) AS rev_sum")
                ->where('staff_user_id', $staffUserId)
                ->where('deleted_at IS NULL', null, false)
                ->whereNotIn('order_status', ['cancelled', 'returned'])
                ->where('created_at >=', $startTs)
                ->where('created_at <=', $endTs)
                ->get()
                ->getRowArray();

            $achievedAmt   = round((float) ($agg['rev_sum'] ?? 0), 2);
            $achievedUnits = (int) ($agg['bills_cnt'] ?? 0);
            $targetAmt     = (float) ($tg['target_sales_amount'] ?? 0);
            $targetUnits   = (int) ($tg['target_units_count'] ?? 0);

            $amtPct  = $targetAmt > 0 ? ($achievedAmt / $targetAmt) * 100.0 : 0.0;
            $unitPct = $targetUnits > 0 ? ($achievedUnits / $targetUnits) * 100.0 : 0.0;
            $pct     = $targetAmt > 0 ? $amtPct : $unitPct;
            if ($targetAmt > 0 && $targetUnits > 0) {
                $pct = max($amtPct, $unitPct);
            }
            $pct = round(min(100.0, max(0.0, $pct)), 2);

            $hitAmount = $targetAmt > 0 && $achievedAmt >= $targetAmt;
            $hitUnits  = $targetUnits > 0 && $achievedUnits >= $targetUnits;
            $isHit     = $hitAmount || ($targetAmt <= 0 && $hitUnits) || ($targetAmt > 0 && $targetUnits > 0 && $hitAmount && $hitUnits);
            // Achievement occurs when primary sales amount goal is met OR unit goal is met if set as alternative
            if ($targetAmt > 0 && $achievedAmt >= $targetAmt) {
                $isHit = true;
            } elseif ($targetUnits > 0 && $achievedUnits >= $targetUnits) {
                $isHit = true;
            }

            $update = [
                'achieved_amount' => $achievedAmt,
                'achieved_units'  => $achievedUnits,
                'achievement_pct' => $pct,
                'updated_at'      => $now,
            ];

            if ($isHit) {
                $update['status']      = 'achieved';
                $update['achieved_at'] = $now;
                $update['incentive_awarded'] = 1;
            } elseif ($tg['end_date'] < $today) {
                $update['status'] = 'missed';
            }

            $this->db->table('staff_targets')->where('id', (int) $tg['id'])->update($update);

            if ($isHit && (int) $tg['incentive_awarded'] === 0) {
                $newlyAchieved++;
                $bonus = round((float) ($tg['incentive_bonus_amount'] ?? 0), 2);
                $tid   = (int) $tg['id'];

                $alreadyBonus = $this->db->table('staff_incentives')
                    ->where(['staff_user_id' => $staffUserId, 'reference_type' => 'target_bonus', 'reference_id' => $tid])
                    ->countAllResults();

                if ($bonus > 0 && $alreadyBonus === 0) {
                    $note = 'Automatic Target Achieved Bonus: ' . $tg['title'];
                    $this->db->table('staff_incentives')->insert([
                        'staff_user_id'  => $staffUserId,
                        'incentive_type' => 'target_bonus',
                        'amount'         => $bonus,
                        'reference_type' => 'target_bonus',
                        'reference_id'   => $tid,
                        'notes'          => $note,
                        'status'         => 'credited',
                        'earned_on'      => $today,
                        'created_at'     => $now,
                    ]);

                    $this->addLedgerEntry($staffUserId, [
                        'entry_type'     => 'target_bonus_credit',
                        'direction'      => 'credit',
                        'amount'         => $bonus,
                        'reference_type' => 'target_bonus',
                        'reference_id'   => $tid,
                        'description'    => $note,
                        'entry_date'     => $today,
                    ], $actorId);
                }

                if (! empty($tg['perk_reward'])) {
                    $existingUnlock = $this->db->table('staff_perks')
                        ->where(['staff_user_id' => $staffUserId, 'unlock_target_id' => $tid])
                        ->countAllResults();
                    if ($existingUnlock === 0) {
                        $this->db->table('staff_perks')->insert([
                            'staff_user_id'      => $staffUserId,
                            'perk_name'          => (string) $tg['perk_reward'],
                            'perk_category'      => 'target_reward',
                            'monetary_value'     => 0.00,
                            'unlock_target_id'   => $tid,
                            'status'             => 'unlocked',
                            'notes'              => 'Automatically unlocked on achieving "' . $tg['title'] . '"',
                            'granted_by_user_id' => $actorId,
                            'granted_at'         => $now,
                            'created_at'         => $now,
                            'updated_at'         => $now,
                        ]);
                    }
                }
            }
        }

        return $newlyAchieved;
    }

    /**
     * FUNCTION: syncAllSalesAndTargetsForStaff()
     *
     * PURPOSE:
     * Backfills commissions for any completed orders not yet credited and re-evaluates
     * all active targets for a staff member.
     */
    public function syncAllSalesAndTargetsForStaff(int $staffUserId, ?int $actorId = null): int
    {
        $orders = $this->db->table('orders')
            ->select('id')
            ->where('staff_user_id', $staffUserId)
            ->where('deleted_at IS NULL', null, false)
            ->whereNotIn('order_status', ['cancelled', 'returned'])
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($orders as $ord) {
            $this->recordSaleCommissionAndTargets((int) $ord['id']);
        }

        return $this->recalculateTargetsForStaff($staffUserId, $actorId);
    }

    /**
     * FUNCTION: awardManualBonus()
     *
     * PURPOSE:
     * Grants a spot/performance bonus directly to `staff_incentives` + `staff_ledger_entries`.
     */
    public function awardManualBonus(int $staffUserId, float $amount, string $notes, ?int $actorId = null): void
    {
        $today = date('Y-m-d');
        $now   = date('Y-m-d H:i:s');
        $amt   = round(max(0.0, $amount), 2);
        if ($amt <= 0) {
            return;
        }

        $this->db->table('staff_incentives')->insert([
            'staff_user_id'  => $staffUserId,
            'incentive_type' => 'spot_bonus',
            'amount'         => $amt,
            'reference_type' => 'manual_bonus',
            'reference_id'   => null,
            'notes'          => $notes,
            'status'         => 'credited',
            'earned_on'      => $today,
            'created_at'     => $now,
        ]);

        $incId = (int) $this->db->insertID();
        $this->addLedgerEntry($staffUserId, [
            'entry_type'     => 'spot_bonus_credit',
            'direction'      => 'credit',
            'amount'         => $amt,
            'reference_type' => 'manual_bonus',
            'reference_id'   => $incId,
            'description'    => $notes,
            'entry_date'     => $today,
        ], $actorId);
    }

    /**
     * FUNCTION: getLedgerBalance()
     *
     * PURPOSE:
     * Returns the latest running balance (`balance_after`) on the staff member's ledger.
     */
    public function getLedgerBalance(int $staffUserId): float
    {
        $row = $this->db->table('staff_ledger_entries')
            ->select('balance_after')
            ->where('staff_user_id', $staffUserId)
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        return round((float) ($row['balance_after'] ?? 0.0), 2);
    }

    /**
     * FUNCTION: addLedgerEntry()
     *
     * PURPOSE:
     * Appends an atomic credit or debit entry to `staff_ledger_entries` updating running balance.
     *
     * @param array<string, mixed> $entry
     */
    public function addLedgerEntry(int $staffUserId, array $entry, ?int $actorId = null): int
    {
        $amt       = round(max(0.0, (float) ($entry['amount'] ?? 0)), 2);
        $direction = ($entry['direction'] ?? 'credit') === 'debit' ? 'debit' : 'credit';
        $current   = $this->getLedgerBalance($staffUserId);
        $newBal    = round($direction === 'credit' ? ($current + $amt) : ($current - $amt), 2);

        $this->db->table('staff_ledger_entries')->insert([
            'staff_user_id'      => $staffUserId,
            'entry_type'         => (string) ($entry['entry_type'] ?? 'adjustment'),
            'direction'          => $direction,
            'amount'             => $amt,
            'balance_after'      => $newBal,
            'reference_type'     => $entry['reference_type'] ?? null,
            'reference_id'       => $entry['reference_id'] ?? null,
            'description'        => trim((string) ($entry['description'] ?? 'Staff ledger entry')),
            'entry_date'         => (string) ($entry['entry_date'] ?? date('Y-m-d')),
            'created_by_user_id' => $actorId,
            'created_at'         => date('Y-m-d H:i:s'),
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * FUNCTION: addPerk()
     *
     * PURPOSE:
     * Grants a structured staff perk/benefit (`active` or `unlocked`).
     *
     * @param array<string, mixed> $data
     */
    public function addPerk(int $staffUserId, array $data, ?int $actorId = null): int
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('staff_perks')->insert([
            'staff_user_id'      => $staffUserId,
            'perk_name'          => trim((string) $data['perk_name']),
            'perk_category'      => (string) ($data['perk_category'] ?? 'benefit'),
            'monetary_value'     => round(max(0.0, (float) ($data['monetary_value'] ?? 0)), 2),
            'status'             => (string) ($data['status'] ?? 'active'),
            'notes'              => trim((string) ($data['notes'] ?? '')) ?: null,
            'granted_by_user_id' => $actorId,
            'granted_at'         => $now,
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * FUNCTION: updatePerkStatus()
     *
     * PURPOSE:
     * Updates perk status (`active`, `unlocked`, `claimed`, `expired`).
     */
    public function updatePerkStatus(int $perkId, string $status): bool
    {
        if (! in_array($status, ['active', 'unlocked', 'claimed', 'expired'], true)) {
            return false;
        }

        $this->db->table('staff_perks')->where('id', $perkId)->update([
            'status'     => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->db->affectedRows() > 0;
    }

    /**
     * FUNCTION: generateSalarySlip()
     *
     * PURPOSE:
     * Automatically computes and upserts a monthly salary slip (`staff_salary_slips`)
     * for `$staffUserId` and `$monthYear` (`YYYY-MM`) from live salary rules,
     * orders, earned commissions/bonuses, cash perks, and ledger advances/deductions.
     *
     * WHY IT IS REQUIRED:
     * Automates payroll calculation without manual spreadsheet mistakes.
     *
     * @return array<string, mixed>|null
     */
    public function generateSalarySlip(int $staffUserId, string $monthYear, ?int $actorId = null): ?array
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $monthYear)) {
            return null;
        }

        $profile = $this->db->table('staff_profiles')->where('user_id', $staffUserId)->get()->getRowArray();
        if (! $profile) {
            return null;
        }

        $startDt = $monthYear . '-01';
        $endDt   = date('Y-m-t', strtotime($startDt));

        // 1. Live Sales & Bills for month
        $salesAgg = $this->db->table('orders')
            ->select("COUNT(id) AS bills_cnt, COALESCE(SUM(grand_total), 0) AS rev_sum")
            ->where('staff_user_id', $staffUserId)
            ->where('deleted_at IS NULL', null, false)
            ->whereNotIn('order_status', ['cancelled', 'returned'])
            ->where('created_at >=', $startDt . ' 00:00:00')
            ->where('created_at <=', $endDt . ' 23:59:59')
            ->get()
            ->getRowArray();

        $salesAmt   = round((float) ($salesAgg['rev_sum'] ?? 0), 2);
        $billsCount = (int) ($salesAgg['bills_cnt'] ?? 0);

        // 2. Incentives earned in month
        $commRow = $this->db->table('staff_incentives')
            ->selectSum('amount', 'tot')
            ->where(['staff_user_id' => $staffUserId, 'incentive_type' => 'sales_commission'])
            ->where('earned_on >=', $startDt)
            ->where('earned_on <=', $endDt)
            ->get()
            ->getRowArray();
        $commEarned = round((float) ($commRow['tot'] ?? 0), 2);

        $bonusRow = $this->db->table('staff_incentives')
            ->selectSum('amount', 'tot')
            ->where('staff_user_id', $staffUserId)
            ->whereIn('incentive_type', ['target_bonus', 'spot_bonus'])
            ->where('earned_on >=', $startDt)
            ->where('earned_on <=', $endDt)
            ->get()
            ->getRowArray();
        $bonusEarned = round((float) ($bonusRow['tot'] ?? 0), 2);

        // 3. Monetary Perks active/unlocked
        $perkRow = $this->db->table('staff_perks')
            ->selectSum('monetary_value', 'tot')
            ->where('staff_user_id', $staffUserId)
            ->whereIn('status', ['active', 'unlocked'])
            ->get()
            ->getRowArray();
        $perksCash = round((float) ($perkRow['tot'] ?? 0), 2);

        // 4. Ledger Deductions (advances / penalties in month)
        $dedRow = $this->db->table('staff_ledger_entries')
            ->selectSum('amount', 'tot')
            ->where(['staff_user_id' => $staffUserId, 'direction' => 'debit'])
            ->whereIn('entry_type', ['advance_deduction', 'penalty_deduction'])
            ->where('entry_date >=', $startDt)
            ->where('entry_date <=', $endDt)
            ->get()
            ->getRowArray();
        $deductions = round((float) ($dedRow['tot'] ?? 0), 2);

        $baseSalary = round((float) ($profile['base_salary'] ?? 28000.00), 2);
        $hra        = round((float) ($profile['hra_allowance'] ?? 6000.00), 2);
        $gross      = round($baseSalary + $hra + $commEarned + $bonusEarned + $perksCash, 2);
        $netPayable = round(max(0.0, $gross - $deductions), 2);
        $now        = date('Y-m-d H:i:s');

        $existing = $this->db->table('staff_salary_slips')
            ->where(['staff_user_id' => $staffUserId, 'month_year' => $monthYear])
            ->get()
            ->getRowArray();

        $payload = [
            'base_salary'         => $baseSalary,
            'hra_allowance'       => $hra,
            'total_sales_amount'  => $salesAmt,
            'bills_count'         => $billsCount,
            'commission_earned'   => $commEarned,
            'target_bonus_earned' => $bonusEarned,
            'perks_cash_value'    => $perksCash,
            'deductions_amount'   => $deductions,
            'gross_earnings'      => $gross,
            'net_payable'         => $netPayable,
            'updated_at'          => $now,
        ];

        if ($existing) {
            if ($existing['payment_status'] !== 'paid') {
                $this->db->table('staff_salary_slips')->where('id', (int) $existing['id'])->update($payload);
            }
            $slipId = (int) $existing['id'];
        } else {
            $slipNum = 'OV-PAY-' . str_replace('-', '', $monthYear) . '-' . str_pad((string) $staffUserId, 4, '0', STR_PAD_LEFT);
            $payload['slip_number']          = $slipNum;
            $payload['staff_user_id']        = $staffUserId;
            $payload['month_year']           = $monthYear;
            $payload['payment_status']       = 'generated';
            $payload['generated_by_user_id'] = $actorId;
            $payload['created_at']           = $now;
            $this->db->table('staff_salary_slips')->insert($payload);
            $slipId = (int) $this->db->insertID();
        }

        return $this->getSalarySlipDetail($slipId);
    }

    /**
     * FUNCTION: generateMonthlyPayrollAll()
     *
     * PURPOSE:
     * Batch-generates or refreshes monthly salary slips for all active staff.
     */
    public function generateMonthlyPayrollAll(string $monthYear, ?int $actorId = null): int
    {
        $staff = $this->db->table('staff_profiles')
            ->select('user_id')
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getResultArray();

        $count = 0;
        foreach ($staff as $st) {
            $uid = (int) $st['user_id'];
            $this->syncAllSalesAndTargetsForStaff($uid, $actorId);
            if ($this->generateSalarySlip($uid, $monthYear, $actorId) !== null) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * FUNCTION: markSalarySlipPaid()
     *
     * PURPOSE:
     * Marks a salary slip paid and posts matching credit & settlement entries into the
     * staff financial ledger idempotently inside a transaction.
     */
    public function markSalarySlipPaid(int $slipId, string $mode, string $reference, int $actorId): bool
    {
        $slip = $this->db->table('staff_salary_slips')->where('id', $slipId)->get()->getRowArray();
        if (! $slip || $slip['payment_status'] === 'paid') {
            return false;
        }

        $now   = date('Y-m-d H:i:s');
        $today = date('Y-m-d');
        $uid   = (int) $slip['staff_user_id'];

        $this->db->transBegin();

        $this->db->table('staff_salary_slips')->where('id', $slipId)->update([
            'payment_status'    => 'paid',
            'payment_mode'      => $mode,
            'payment_reference' => $reference,
            'paid_at'           => $now,
            'updated_at'        => $now,
        ]);

        // Credit Base + HRA salary entitlement & immediately post payout settlement
        $fixedPay = round((float) $slip['base_salary'] + (float) $slip['hra_allowance'], 2);
        if ($fixedPay > 0) {
            $this->addLedgerEntry($uid, [
                'entry_type'     => 'salary_credit',
                'direction'      => 'credit',
                'amount'         => $fixedPay,
                'reference_type' => 'salary_slip',
                'reference_id'   => $slipId,
                'description'    => 'Base + HRA Salary Credit for ' . $slip['month_year'] . ' (' . $slip['slip_number'] . ')',
                'entry_date'     => $today,
            ], $actorId);
        }

        $this->addLedgerEntry($uid, [
            'entry_type'     => 'payout_settlement',
            'direction'      => 'debit',
            'amount'         => (float) $slip['net_payable'],
            'reference_type' => 'salary_slip',
            'reference_id'   => $slipId,
            'description'    => 'Salary Payout (' . strtoupper($mode) . ($reference ? ' #' . $reference : '') . ') — ' . $slip['slip_number'],
            'entry_date'     => $today,
        ], $actorId);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return false;
        }

        $this->db->transCommit();

        return true;
    }

    /**
     * FUNCTION: getSalarySlipDetail()
     *
     * PURPOSE:
     * Fetches full printable salary slip joined with staff and bank details.
     *
     * @return array<string, mixed>|null
     */
    public function getSalarySlipDetail(int $slipId): ?array
    {
        $row = $this->db->table('staff_salary_slips sss')
            ->select('sss.*, u.full_name, u.email, u.phone, sp.staff_code, sp.designation, sp.department, sp.studio_branch, sp.bank_name, sp.bank_account_no, sp.bank_ifsc, sp.pan_number, sp.joined_at')
            ->join('users u', 'u.id = sss.staff_user_id')
            ->join('staff_profiles sp', 'sp.user_id = u.id', 'left')
            ->where('sss.id', $slipId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * FUNCTION: getSalesSlipStatement()
     *
     * PURPOSE:
     * Returns an itemized Sales & Commission Slip for `$staffUserId` across an optional
     * `YYYY-MM` period, joined with invoice numbers and auto-credited commissions.
     *
     * @return array{staff: array<string, mixed>|null, month_year: string, summary: array<string, mixed>, bills: list<array<string, mixed>>}
     */
    public function getSalesSlipStatement(int $staffUserId, ?string $monthYear = null): array
    {
        $staff = $this->db->table('staff_profiles sp')
            ->select('sp.*, u.full_name, u.email, u.phone')
            ->join('users u', 'u.id = sp.user_id')
            ->where('sp.user_id', $staffUserId)
            ->get()
            ->getRowArray();

        $builder = $this->db->table('orders o')
            ->select('o.*, inv.invoice_number, cu.full_name AS customer_name, c.customer_code, si.amount AS commission_amount')
            ->join('invoices inv', 'inv.order_id = o.id', 'left')
            ->join('customers c', 'c.id = o.customer_id', 'left')
            ->join('users cu', 'cu.id = c.user_id', 'left')
            ->join('staff_incentives si', "si.reference_type = 'order_commission' AND si.reference_id = o.id AND si.staff_user_id = o.staff_user_id", 'left')
            ->where('o.staff_user_id', $staffUserId)
            ->where('o.deleted_at IS NULL', null, false)
            ->whereNotIn('o.order_status', ['cancelled', 'returned']);

        if ($monthYear && preg_match('/^\d{4}-\d{2}$/', $monthYear)) {
            $start = $monthYear . '-01 00:00:00';
            $end   = date('Y-m-t', strtotime($monthYear . '-01')) . ' 23:59:59';
            $builder->where('o.created_at >=', $start)->where('o.created_at <=', $end);
        }

        $bills = $builder->orderBy('o.id', 'DESC')->get()->getResultArray();

        $totalSales = 0.0;
        $totalComm  = 0.0;
        $rate       = (float) ($staff['commission_rate_pct'] ?? 2.50);

        foreach ($bills as &$b) {
            $totalSales += (float) $b['grand_total'];
            if ($b['commission_amount'] === null) {
                $b['commission_amount'] = round((float) $b['grand_total'] * ($rate / 100.0), 2);
            }
            $totalComm += (float) $b['commission_amount'];
        }
        unset($b);

        return [
            'staff'      => $staff ?: null,
            'month_year' => ($monthYear && preg_match('/^\d{4}-\d{2}$/', $monthYear)) ? $monthYear : 'All Time',
            'bills'      => $bills,
            'summary'    => [
                'bills_count'     => count($bills),
                'total_sales'     => round($totalSales, 2),
                'total_commission'=> round($totalComm, 2),
                'commission_rate' => $rate,
            ],
        ];
    }

    /**
     * FUNCTION: updateTarget()
     *
     * PURPOSE:
     * Updates an existing staff sales target's goal, dates, bonus, and perk.
     */
    public function updateTarget(int $targetId, array $data): ?int
    {
        $row = $this->db->table('staff_targets')->where('id', $targetId)->get()->getRowArray();
        if (! $row) {
            return null;
        }

        $this->db->table('staff_targets')->where('id', $targetId)->update([
            'title'                  => trim((string) $data['title']),
            'start_date'             => (string) $data['start_date'],
            'end_date'               => (string) $data['end_date'],
            'target_sales_amount'    => max(0.0, (float) $data['target_sales_amount']),
            'target_units_count'     => max(0, (int) $data['target_units_count']),
            'incentive_bonus_amount' => max(0.0, (float) $data['incentive_bonus_amount']),
            'perk_reward'            => trim((string) ($data['perk_reward'] ?? '')) ?: null,
            'updated_at'             => date('Y-m-d H:i:s'),
        ]);

        return (int) $row['staff_user_id'];
    }

    /**
     * FUNCTION: toggleTargetRevoke()
     *
     * PURPOSE:
     * Revokes an active target or restores a revoked target back to active.
     *
     * @return array{staff_user_id: int, status: string}|null
     */
    public function toggleTargetRevoke(int $targetId): ?array
    {
        $row = $this->db->table('staff_targets')->where('id', $targetId)->get()->getRowArray();
        if (! $row) {
            return null;
        }

        $next = ($row['status'] === 'revoked') ? 'active' : 'revoked';
        $this->db->table('staff_targets')->where('id', $targetId)->update([
            'status'     => $next,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return ['staff_user_id' => (int) $row['staff_user_id'], 'status' => $next];
    }

    /**
     * FUNCTION: deleteTarget()
     *
     * PURPOSE:
     * Permanently removes a staff target assignment.
     */
    public function deleteTarget(int $targetId): ?int
    {
        $row = $this->db->table('staff_targets')->where('id', $targetId)->get()->getRowArray();
        if (! $row) {
            return null;
        }
        $this->db->table('staff_targets')->where('id', $targetId)->delete();

        return (int) $row['staff_user_id'];
    }

    /**
     * FUNCTION: deleteDocument()
     *
     * PURPOSE:
     * Deletes a staff KYC/HR document record and removes its private file from `writable/hrms_docs/`.
     */
    public function deleteDocument(int $docId): ?int
    {
        $doc = $this->findDocument($docId);
        if (! $doc) {
            return null;
        }

        $baseDir  = realpath(WRITEPATH . 'hrms_docs');
        $fullPath = realpath(WRITEPATH . $doc['file_path']);
        if ($baseDir !== false && $fullPath !== false && str_starts_with($fullPath, $baseDir) && is_file($fullPath)) {
            @unlink($fullPath);
        }

        $this->db->table('staff_documents')->where('id', $docId)->delete();

        return (int) $doc['staff_user_id'];
    }

    /**
     * FUNCTION: deletePerk()
     *
     * PURPOSE:
     * Removes a staff perk record.
     */
    public function deletePerk(int $perkId): ?int
    {
        $row = $this->db->table('staff_perks')->where('id', $perkId)->get()->getRowArray();
        if (! $row) {
            return null;
        }
        $this->db->table('staff_perks')->where('id', $perkId)->delete();

        return (int) $row['staff_user_id'];
    }

    /**
     * FUNCTION: reverseLedgerEntry()
     *
     * PURPOSE:
     * Posts an offsetting reversal entry in `staff_ledger_entries` so passbook math
     * remains auditable and accurate.
     */
    public function reverseLedgerEntry(int $entryId, int $actorId): ?int
    {
        $row = $this->db->table('staff_ledger_entries')->where('id', $entryId)->get()->getRowArray();
        if (! $row) {
            return null;
        }

        $reverseDir = ($row['direction'] === 'credit') ? 'debit' : 'credit';
        $this->addLedgerEntry((int) $row['staff_user_id'], [
            'entry_type'     => 'adjustment',
            'direction'      => $reverseDir,
            'amount'         => (float) $row['amount'],
            'reference_type' => 'ledger_reversal',
            'reference_id'   => $entryId,
            'description'    => 'Reversal of: ' . $row['description'],
            'entry_date'     => date('Y-m-d'),
        ], $actorId);

        return (int) $row['staff_user_id'];
    }

    /**
     * FUNCTION: deleteDraftSalarySlip()
     *
     * PURPOSE:
     * Deletes an unpaid (`generated`) draft salary slip while protecting settled (`paid`) payroll slips.
     *
     * @return array{ok: bool, message: string, staff_user_id?: int}
     */
    public function deleteDraftSalarySlip(int $slipId): array
    {
        $slip = $this->getSalarySlipDetail($slipId);
        if (! $slip) {
            return ['ok' => false, 'message' => 'Salary slip not found.'];
        }
        if ((string) $slip['payment_status'] === 'paid') {
            return [
                'ok'            => false,
                'message'       => 'Paid salary slips are immutable accounting records and cannot be trashed.',
                'staff_user_id' => (int) $slip['staff_user_id'],
            ];
        }
        $this->db->table('staff_salary_slips')->where('id', $slipId)->delete();

        return [
            'ok'            => true,
            'message'       => 'Draft salary slip ' . $slip['slip_number'] . ' deleted.',
            'staff_user_id' => (int) $slip['staff_user_id'],
        ];
    }
}
