<?php

/**
 * FILE: CustomerPhase4Seeder.php
 *
 * PURPOSE:
 * Idempotently populates Optical Stop membership tiers (`reward_rules`) and
 * initializes sample Phase 4 data for the development customer account.
 *
 * RESPONSIBILITIES:
 * 1. Seed Silver, Gold, and Platinum membership tiers with reward & birthday rules.
 * 2. Provision a digital membership card, welcome points, notification, and
 *    sample lens-care reminder for the seeded development customer.
 *
 * CONNECTED MODEL:
 * MembershipModel.php, LoyaltyModel.php, ServiceModel.php
 *
 * LOCATION:
 * app/Database/Seeds/
 */

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Idempotent Phase 4 seeder for reward rules and dev customer membership.
 */
class CustomerPhase4Seeder extends Seeder
{
    /**
     * FUNCTION: run()
     *
     * PURPOSE:
     * Seeds reward rules and sample customer membership/notification records.
     *
     * WHY IT IS REQUIRED:
     * Ensures loyalty earning/redemption and birthday rewards work immediately.
     */
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $rules = [
            [
                'tier_name'               => 'Optical Stop Silver',
                'tier_slug'               => 'silver',
                'min_lifetime_points'     => 0,
                'points_per_100_inr'      => 5,
                'point_value_inr'         => 1.00,
                'min_redeem_points'       => 50,
                'member_discount_percent' => 5.00,
                'birthday_bonus_points'   => 150,
                'referral_bonus_points'   => 100,
            ],
            [
                'tier_name'               => 'Optical Stop Gold',
                'tier_slug'               => 'gold',
                'min_lifetime_points'     => 500,
                'points_per_100_inr'      => 8,
                'point_value_inr'         => 1.00,
                'min_redeem_points'       => 50,
                'member_discount_percent' => 8.00,
                'birthday_bonus_points'   => 250,
                'referral_bonus_points'   => 150,
            ],
            [
                'tier_name'               => 'Optical Stop Platinum',
                'tier_slug'               => 'platinum',
                'min_lifetime_points'     => 1500,
                'points_per_100_inr'      => 12,
                'point_value_inr'         => 1.00,
                'min_redeem_points'       => 50,
                'member_discount_percent' => 12.00,
                'birthday_bonus_points'   => 400,
                'referral_bonus_points'   => 200,
            ],
        ];

        $silverId = null;
        foreach ($rules as $rule) {
            $existing = $this->db->table('reward_rules')->where('tier_slug', $rule['tier_slug'])->get()->getRowArray();
            if ($existing) {
                if ($rule['tier_slug'] === 'silver') {
                    $silverId = (int) $existing['id'];
                }
                continue;
            }
            $rule['is_active']  = 1;
            $rule['created_at'] = $now;
            $rule['updated_at'] = $now;
            $this->db->table('reward_rules')->insert($rule);
            if ($rule['tier_slug'] === 'silver') {
                $silverId = (int) $this->db->insertID();
            }
        }

        if (ENVIRONMENT === 'production' || $silverId === null) {
            return;
        }

        // Provision membership & welcome state for seeded customer@opticalstop.local
        $customer = $this->db->table('customers c')
            ->select('c.id, u.full_name')
            ->join('users u', 'u.id = c.user_id')
            ->where('u.email', 'customer@opticalstop.local')
            ->get()
            ->getRowArray();

        if (! $customer) {
            return;
        }

        $customerId = (int) $customer['id'];
        $existingMem = $this->db->table('memberships')->where('customer_id', $customerId)->get()->getRowArray();
        if (! $existingMem) {
            $this->db->table('memberships')->insert([
                'customer_id'       => $customerId,
                'membership_number' => 'OS-MEM-0001',
                'reward_rule_id'    => $silverId,
                'points_balance'    => 120,
                'lifetime_points'   => 120,
                'referral_code'     => 'RIYA-OS01',
                'status'            => 'active',
                'joined_at'         => $now,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $memId = (int) $this->db->insertID();

            $this->db->table('loyalty_transactions')->insert([
                'customer_id'      => $customerId,
                'membership_id'    => $memId,
                'transaction_type' => 'earned',
                'points'           => 120,
                'balance_after'    => 120,
                'reference_type'   => 'welcome_bonus',
                'reference_id'     => null,
                'description'      => 'Welcome onboarding bonus points',
                'created_at'       => $now,
            ]);

            $this->db->table('customer_notifications')->insert([
                'customer_id' => $customerId,
                'title'       => 'Welcome to Optical Stop Membership',
                'message'     => 'Your Digital Membership Card (OS-MEM-0001) is active with 120 starter loyalty points.',
                'category'    => 'loyalty',
                'is_read'     => 0,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);

            $this->db->table('lens_care_reminders')->insert([
                'customer_id'   => $customerId,
                'order_id'      => null,
                'reminder_type' => 'lens_cleaning',
                'title'         => 'Complimentary Ultrasonic Frame & Lens Spa',
                'message'       => 'Visit Optical Stop within 14 days for complimentary microfiber & nose-pad hygiene care.',
                'due_date'      => date('Y-m-d', strtotime('+10 days')),
                'channel'       => 'in_app',
                'status'        => 'scheduled',
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }
    }
}
