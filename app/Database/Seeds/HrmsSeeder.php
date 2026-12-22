<?php

/**
 * FILE: HrmsSeeder.php
 *
 * PURPOSE:
 * Idempotently populates OptiVista HRMS records: enriches existing staff profiles
 * with salary/banking/branch metadata, assigns monthly sales targets, provisions
 * staff perks, and syncs existing counter sales into automatic commission, ledger,
 * and current-month salary slip records.
 *
 * LOCATION:
 * app/Database/Seeds/
 */

namespace App\Database\Seeds;

use App\Models\HrmsModel;
use CodeIgniter\Database\Seeder;

/**
 * HRMS seed records and initial automated synchronization.
 */
class HrmsSeeder extends Seeder
{
    /**
     * FUNCTION: run()
     *
     * PURPOSE:
     * Seeds compensation profiles, targets, perks, and triggers automatic sync.
     *
     * WHY IT IS REQUIRED:
     * Ensures the Admin HRMS hub and Staff self-service portal work with real
     * ledger, incentive, perk, and target data out of the box.
     */
    public function run(): void
    {
        $now      = date('Y-m-d H:i:s');
        $month    = date('Y-m');
        $startDt  = date('Y-m-01');
        $endDt    = date('Y-m-t');
        $staffAll = $this->db->table('staff_profiles sp')
            ->select('sp.*, u.full_name, u.email')
            ->join('users u', 'u.id = sp.user_id')
            ->where('sp.deleted_at IS NULL', null, false)
            ->get()
            ->getResultArray();

        if (empty($staffAll)) {
            return;
        }

        $branches = ['Indiranagar Flagship', 'Bandra Linking Road Studio', 'Hyderabad Jubilee Hills'];

        foreach ($staffAll as $idx => $st) {
            $uid = (int) $st['user_id'];

            if (empty($st['bank_name'])) {
                $this->db->table('staff_profiles')->where('id', (int) $st['id'])->update([
                    'studio_branch'       => $branches[$idx % count($branches)],
                    'employment_type'     => 'full_time',
                    'base_salary'         => 28000.00 + ($idx * 4000.00),
                    'hra_allowance'       => 6000.00 + ($idx * 1000.00),
                    'commission_rate_pct' => 2.50,
                    'bank_name'           => 'HDFC Bank',
                    'bank_account_no'     => '50100' . str_pad((string) (442100 + $uid), 7, '0', STR_PAD_LEFT),
                    'bank_ifsc'           => 'HDFC0000142',
                    'pan_number'          => 'OVSTF' . str_pad((string) (1020 + $uid), 4, '0', STR_PAD_LEFT) . 'A',
                    'emergency_contact'   => '+91 98200 770' . str_pad((string) $uid, 2, '0', STR_PAD_LEFT),
                    'updated_at'          => $now,
                ]);
            }

            $existingTarget = $this->db->table('staff_targets')
                ->where(['staff_user_id' => $uid, 'start_date' => $startDt, 'end_date' => $endDt])
                ->countAllResults();

            if ($existingTarget === 0) {
                $this->db->table('staff_targets')->insert([
                    'staff_user_id'          => $uid,
                    'title'                  => date('F Y') . ' Store Sales Target',
                    'period_type'            => 'monthly',
                    'start_date'             => $startDt,
                    'end_date'               => $endDt,
                    'target_sales_amount'    => 45000.00,
                    'target_units_count'     => 8,
                    'achieved_amount'        => 0.00,
                    'achieved_units'         => 0,
                    'achievement_pct'        => 0.00,
                    'incentive_bonus_amount' => 4500.00,
                    'commission_percent'     => 2.50,
                    'perk_reward'            => '2 Paid Wellness Leaves + ₹1,500 Eyewear Voucher',
                    'status'                 => 'active',
                    'incentive_awarded'      => 0,
                    'created_at'             => $now,
                    'updated_at'             => $now,
                ]);
            }

            $existingPerk = $this->db->table('staff_perks')
                ->where('staff_user_id', $uid)
                ->countAllResults();

            if ($existingPerk === 0) {
                $this->db->table('staff_perks')->insertBatch([
                    [
                        'staff_user_id'  => $uid,
                        'perk_name'      => 'Complimentary Annual Spectacles Allowance',
                        'perk_category'  => 'eyewear_benefit',
                        'monetary_value' => 3000.00,
                        'status'         => 'active',
                        'notes'          => '1 complimentary frame + blue-cut lenses per year for all store staff.',
                        'granted_at'     => $now,
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ],
                    [
                        'staff_user_id'  => $uid,
                        'perk_name'      => 'Group Medical & Vision Care Insurance',
                        'perk_category'  => 'health',
                        'monetary_value' => 1200.00,
                        'status'         => 'active',
                        'notes'          => 'Monthly employer health coverage benefit.',
                        'granted_at'     => $now,
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ],
                ]);
            }
        }

        $hrms = new HrmsModel();
        foreach ($staffAll as $st) {
            $hrms->syncAllSalesAndTargetsForStaff((int) $st['user_id']);
            $hrms->generateSalarySlip((int) $st['user_id'], $month);
        }
    }
}
