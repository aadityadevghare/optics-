<?php

/**
 * FILE: MembershipModel.php
 *
 * PURPOSE:
 * Manages Optical Stop memberships, digital membership cards, tier upgrades,
 * active reward policies, referral invitations, and birthday reward automation.
 *
 * RESPONSIBILITIES:
 * 1. Ensure every customer has an active Digital Membership Card (`OS-MEM-XXXX`).
 * 2. Compute tier eligibility and member discounts from `reward_rules`.
 * 3. Enforce single-claim-per-year birthday reward eligibility.
 * 4. Record referral invitations without duplicates.
 *
 * CONNECTED MODEL:
 * LoyaltyModel.php, CustomerModel.php
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;

/**
 * Membership, tiers, referrals, and birthday rewards model.
 */
class MembershipModel extends Model
{
    protected $table            = 'memberships';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'customer_id',
        'membership_number',
        'reward_rule_id',
        'points_balance',
        'lifetime_points',
        'referral_code',
        'status',
        'joined_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * FUNCTION: ensureMembershipForCustomer()
     *
     * PURPOSE:
     * Fetches the customer's membership joined with its active tier rule,
     * automatically provisioning a starter membership if none exists yet.
     *
     * WHY IT IS REQUIRED:
     * Newly registered customers receive a Digital Membership Card seamlessly.
     *
     * @return array<string, mixed>
     */
    public function ensureMembershipForCustomer(int $customerId): array
    {
        $existing = $this->findJoinedByCustomerId($customerId);
        if ($existing !== null) {
            return $existing;
        }

        $starterRule = $this->db->table('reward_rules')
            ->where('is_active', 1)
            ->orderBy('min_lifetime_points', 'ASC')
            ->get()
            ->getRowArray();

        $now = date('Y-m-d H:i:s');
        if (! $starterRule) {
            $this->db->table('reward_rules')->insert([
                'tier_name'               => 'Optical Stop Silver',
                'tier_slug'               => 'silver',
                'min_lifetime_points'     => 0,
                'points_per_100_inr'      => 5,
                'point_value_inr'         => 1.00,
                'min_redeem_points'       => 50,
                'member_discount_percent' => 5.00,
                'birthday_bonus_points'   => 150,
                'referral_bonus_points'   => 100,
                'is_active'               => 1,
                'created_at'              => $now,
                'updated_at'              => $now,
            ]);
            $ruleId = (int) $this->db->insertID();
        } else {
            $ruleId = (int) $starterRule['id'];
        }

        $this->insert([
            'customer_id'       => $customerId,
            'membership_number' => 'OS-MEM-' . str_pad((string) $customerId, 4, '0', STR_PAD_LEFT),
            'reward_rule_id'    => $ruleId,
            'points_balance'    => 0,
            'lifetime_points'   => 0,
            'referral_code'     => 'OSREF-' . strtoupper(substr(md5((string) $customerId . '-os'), 0, 6)),
            'status'            => 'active',
            'joined_at'         => $now,
        ]);

        return $this->findJoinedByCustomerId($customerId) ?? [];
    }

    /**
     * FUNCTION: findJoinedByCustomerId()
     *
     * PURPOSE:
     * Retrieves membership record joined with `reward_rules` tier metadata.
     *
     * WHY IT IS REQUIRED:
     * Supplies discount rates, point multipliers, and tier names cleanly.
     *
     * @return array<string, mixed>|null
     */
    public function findJoinedByCustomerId(int $customerId): ?array
    {
        $row = $this->db->table('memberships m')
            ->select(
                'm.*, r.tier_name, r.tier_slug, r.points_per_100_inr, '
                . 'r.point_value_inr, r.min_redeem_points, r.member_discount_percent, '
                . 'r.birthday_bonus_points, r.referral_bonus_points'
            )
            ->join('reward_rules r', 'r.id = m.reward_rule_id')
            ->where('m.customer_id', $customerId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * FUNCTION: getActiveRewardRules()
     *
     * PURPOSE:
     * Lists all active membership tiers and reward rules configured in `reward_rules`.
     *
     * WHY IT IS REQUIRED:
     * Lets customers view tier thresholds, member discounts, and earning rates.
     *
     * @return list<array<string, mixed>>
     */
    public function getActiveRewardRules(): array
    {
        return $this->db->table('reward_rules')
            ->where('is_active', 1)
            ->orderBy('min_lifetime_points', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: evaluateBirthdayReward()
     *
     * PURPOSE:
     * Determines if a customer is currently eligible to claim their annual birthday reward.
     *
     * WHY IT IS REQUIRED:
     * Automates birthday reward availability while blocking duplicate claims per year.
     *
     * @param array<string, mixed> $customer
     * @param array<string, mixed> $membership
     *
     * @return array<string, mixed>
     */
    public function evaluateBirthdayReward(array $customer, array $membership): array
    {
        $bonusPoints = (int) ($membership['birthday_bonus_points'] ?? 150);
        $dob         = $customer['date_of_birth'] ?? null;
        $currentYear = (int) date('Y');

        if (empty($dob)) {
            return [
                'eligible'        => false,
                'already_claimed' => false,
                'bonus_points'    => $bonusPoints,
                'message'         => 'Add your date of birth in Profile to unlock annual birthday bonus points.',
            ];
        }

        $claimed = $this->db->table('birthday_rewards')
            ->where(['customer_id' => (int) $customer['id'], 'reward_year' => $currentYear])
            ->get()
            ->getRowArray();

        if ($claimed) {
            return [
                'eligible'        => false,
                'already_claimed' => true,
                'bonus_points'    => (int) $claimed['bonus_points'],
                'message'         => 'You already claimed your ' . $currentYear . ' birthday reward (' . $claimed['bonus_points'] . ' pts).',
            ];
        }

        $birthMonth = (int) date('m', strtotime($dob));
        $nowMonth   = (int) date('m');

        if ($birthMonth !== $nowMonth) {
            return [
                'eligible'        => false,
                'already_claimed' => false,
                'bonus_points'    => $bonusPoints,
                'message'         => 'Available during your birth month (' . date('F', strtotime($dob)) . ').',
            ];
        }

        return [
            'eligible'        => true,
            'already_claimed' => false,
            'bonus_points'    => $bonusPoints,
            'message'         => 'Happy Birthday Month! Claim ' . $bonusPoints . ' bonus loyalty points now.',
        ];
    }

    /**
     * FUNCTION: claimBirthdayReward()
     *
     * PURPOSE:
     * Transactionally records the annual birthday claim and credits points to the wallet.
     *
     * WHY IT IS REQUIRED:
     * Prevents duplicate claims or unauthorized point tampering.
     *
     * @param array<string, mixed> $customer
     *
     * @return array{ok: bool, message: string}
     */
    public function claimBirthdayReward(array $customer): array
    {
        $customerId = (int) $customer['id'];
        $membership = $this->ensureMembershipForCustomer($customerId);
        $status     = $this->evaluateBirthdayReward($customer, $membership);

        if (! $status['eligible']) {
            return ['ok' => false, 'message' => (string) $status['message']];
        }

        $points      = (int) $status['bonus_points'];
        $currentYear = (int) date('Y');
        $now         = date('Y-m-d H:i:s');

        $this->db->transBegin();

        // Re-check inside transaction before inserting unique (customer_id, reward_year)
        $dup = $this->db->table('birthday_rewards')
            ->where(['customer_id' => $customerId, 'reward_year' => $currentYear])
            ->countAllResults();

        if ($dup > 0) {
            $this->db->transRollback();

            return ['ok' => false, 'message' => 'Birthday reward already claimed for ' . $currentYear . '.'];
        }

        $this->db->table('birthday_rewards')->insert([
            'customer_id'  => $customerId,
            'reward_year'  => $currentYear,
            'bonus_points' => $points,
            'claimed_at'   => $now,
        ]);

        (new LoyaltyModel())->awardPoints(
            $customerId,
            (int) $membership['id'],
            $points,
            'birthday_reward',
            (int) $this->db->insertID(),
            'Birthday Month Bonus (' . $currentYear . ')'
        );

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return ['ok' => false, 'message' => 'Could not claim birthday reward. Please try again.'];
        }

        $this->db->transCommit();

        return ['ok' => true, 'message' => 'Credited ' . $points . ' birthday bonus points to your wallet!'];
    }

    /**
     * FUNCTION: getReferrals()
     *
     * PURPOSE:
     * Lists referrals sent by `$customerId`.
     *
     * WHY IT IS REQUIRED:
     * Displays referral programme status on the Customer Membership page.
     *
     * @return list<array<string, mixed>>
     */
    public function getReferrals(int $customerId): array
    {
        return $this->db->table('referrals')
            ->where('referrer_customer_id', $customerId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: createReferralInvite()
     *
     * PURPOSE:
     * Records a new referral invitation email if not already invited by this customer.
     *
     * WHY IT IS REQUIRED:
     * Prevents duplicate referral entries for the same email.
     *
     * @return array{ok: bool, message: string}
     */
    public function createReferralInvite(int $customerId, string $email): array
    {
        $normalized = strtolower(trim($email));
        $exists     = $this->db->table('referrals')
            ->where(['referrer_customer_id' => $customerId, 'referred_email' => $normalized])
            ->countAllResults();

        if ($exists > 0) {
            return ['ok' => false, 'message' => 'You have already referred ' . $normalized . '.'];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('referrals')->insert([
            'referrer_customer_id' => $customerId,
            'referred_email'       => $normalized,
            'status'               => 'invited',
            'bonus_awarded'        => 0,
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);

        return ['ok' => true, 'message' => 'Referral invitation recorded for ' . $normalized . '.'];
    }

    /**
     * FUNCTION: syncTierByLifetimePoints()
     *
     * PURPOSE:
     * Automatically upgrades a customer's membership tier when lifetime points cross thresholds.
     *
     * WHY IT IS REQUIRED:
     * Keeps Silver / Gold / Platinum tier benefits accurate after every points credit.
     */
    public function syncTierByLifetimePoints(int $membershipId, int $lifetimePoints): void
    {
        $qualifiedRule = $this->db->table('reward_rules')
            ->where('is_active', 1)
            ->where('min_lifetime_points <=', $lifetimePoints)
            ->orderBy('min_lifetime_points', 'DESC')
            ->get()
            ->getRowArray();

        if ($qualifiedRule) {
            $this->update($membershipId, ['reward_rule_id' => (int) $qualifiedRule['id']]);
        }
    }

    /**
     * FUNCTION: updateRewardRule()
     *
     * PURPOSE:
     * Allows Admins to update membership tier discount, points earning, and bonus rules.
     *
     * WHY IT IS REQUIRED:
     * Fulfills Admin control over loyalty earning, redemption, and birthday rules.
     *
     * @param array<string, mixed> $data
     */
    public function updateRewardRule(int $ruleId, array $data): bool
    {
        return $this->db->table('reward_rules')
            ->where('id', $ruleId)
            ->update([
                'points_per_100_inr'      => (int) $data['points_per_100_inr'],
                'point_value_inr'         => (float) $data['point_value_inr'],
                'min_redeem_points'       => (int) $data['min_redeem_points'],
                'member_discount_percent' => (float) $data['member_discount_percent'],
                'birthday_bonus_points'   => (int) $data['birthday_bonus_points'],
                'referral_bonus_points'   => (int) $data['referral_bonus_points'],
                'updated_at'              => date('Y-m-d H:i:s'),
            ]);
    }

    /**
     * FUNCTION: getAllCoupons()
     *
     * PURPOSE:
     * Lists all promotional discount coupons configured by Admin.
     *
     * WHY IT IS REQUIRED:
     * Powers Admin Offers & Coupon Management.
     *
     * @return list<array<string, mixed>>
     */
    public function getAllCoupons(): array
    {
        return $this->db->table('coupons')
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: createCoupon()
     *
     * PURPOSE:
     * Creates a new promotional discount coupon with validity dates and usage cap.
     *
     * WHY IT IS REQUIRED:
     * Enables Admin promotional campaigns.
     *
     * @param array<string, mixed> $data
     */
    public function createCoupon(array $data): int
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('coupons')->insert([
            'code'             => strtoupper(trim((string) $data['code'])),
            'title'            => $data['title'],
            'discount_type'    => $data['discount_type'],
            'discount_value'   => (float) $data['discount_value'],
            'min_order_amount' => (float) $data['min_order_amount'],
            'usage_limit'      => max(1, (int) $data['usage_limit']),
            'times_used'       => 0,
            'valid_from'       => $data['valid_from'],
            'valid_until'      => $data['valid_until'],
            'is_active'        => 1,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * FUNCTION: getLoyaltyStats()
     *
     * PURPOSE:
     * Computes aggregate membership count, active points balance, total points
     * issued, and total points redeemed across the entire store.
     *
     * WHY IT IS REQUIRED:
     * Feeds Admin Owner Dashboard and Loyalty Analytics reports.
     *
     * @return array<string, int>
     */
    public function getLoyaltyStats(): array
    {
        $mem = $this->db->table('memberships')
            ->select('COUNT(*) AS total_members, COALESCE(SUM(points_balance), 0) AS active_points, COALESCE(SUM(lifetime_points), 0) AS total_earned')
            ->get()
            ->getRowArray();

        $redeemed = $this->db->table('reward_redemptions')
            ->select('COALESCE(SUM(points_used), 0) AS total_redeemed')
            ->get()
            ->getRowArray();

        return [
            'total_members'  => (int) ($mem['total_members'] ?? 0),
            'active_points'  => (int) ($mem['active_points'] ?? 0),
            'total_earned'   => (int) ($mem['total_earned'] ?? 0),
            'total_redeemed' => (int) ($redeemed['total_redeemed'] ?? 0),
        ];
    }

    /**
     * FUNCTION: getAllReferralsAdmin()
     *
     * PURPOSE:
     * Lists customer referral invitations joined with referrer details for Admin verification.
     *
     * WHY IT IS REQUIRED:
     * Enables Admins to credit referral reward bonuses cleanly without duplicates.
     *
     * @return list<array<string, mixed>>
     */
    public function getAllReferralsAdmin(int $limit = 30): array
    {
        return $this->db->table('referrals rf')
            ->select('rf.*, c.customer_code, u.full_name AS referrer_name')
            ->join('customers c', 'c.id = rf.referrer_customer_id')
            ->join('users u', 'u.id = c.user_id')
            ->orderBy('rf.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: completeReferralBonus()
     *
     * PURPOSE:
     * Atomically marks a referral completed and credits the referrer's configured
     * referral bonus points once, preventing duplicate claims.
     *
     * WHY IT IS REQUIRED:
     * Ensures referral programme credits apply accurately to wallets and tiers.
     *
     * @return array{ok: bool, message: string}
     */
    public function completeReferralBonus(int $referralId): array
    {
        $ref = $this->db->table('referrals')->where('id', $referralId)->get()->getRowArray();
        if (! $ref) {
            return ['ok' => false, 'message' => 'Referral record not found.'];
        }
        if ((string) $ref['status'] === 'completed' || (int) $ref['bonus_awarded'] > 0) {
            return ['ok' => false, 'message' => 'Referral bonus already credited.'];
        }

        $customerId = (int) $ref['referrer_customer_id'];
        $membership = $this->ensureMembershipForCustomer($customerId);
        $bonusPts   = max(50, (int) ($membership['referral_bonus_points'] ?? 100));
        $now        = date('Y-m-d H:i:s');

        $this->db->transBegin();

        $this->db->table('referrals')
            ->where('id', $referralId)
            ->where('bonus_awarded', 0)
            ->update([
                'status'        => 'completed',
                'bonus_awarded' => $bonusPts,
                'updated_at'    => $now,
            ]);

        if ($this->db->affectedRows() === 0) {
            $this->db->transRollback();

            return ['ok' => false, 'message' => 'Referral already completed.'];
        }

        (new LoyaltyModel())->awardPoints(
            $customerId,
            (int) $membership['id'],
            $bonusPts,
            'referral',
            $referralId,
            'Referral Bonus (' . $ref['referred_email'] . ')'
        );

        $this->db->table('customer_notifications')->insert([
            'customer_id' => $customerId,
            'title'       => 'Referral Reward Credited (+' . $bonusPts . ' pts)',
            'message'     => 'Your referral for ' . $ref['referred_email'] . ' was verified! ' . $bonusPts . ' loyalty points have been added.',
            'category'    => 'loyalty',
            'is_read'     => 0,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return ['ok' => false, 'message' => 'Could not complete referral credit.'];
        }

        $this->db->transCommit();

        return ['ok' => true, 'message' => 'Awarded +' . $bonusPts . ' referral bonus points cleanly!'];
    }

    /**
     * FUNCTION: updateCoupon()
     *
     * PURPOSE:
     * Updates an existing coupon's offer title, value, usage cap, and validity window.
     *
     * @param array<string, mixed> $data
     */
    public function updateCoupon(int $couponId, array $data): bool
    {
        return (bool) $this->db->table('coupons')->where('id', $couponId)->update([
            'title'            => trim((string) $data['title']),
            'discount_type'    => (string) $data['discount_type'],
            'discount_value'   => (float) $data['discount_value'],
            'min_order_amount' => (float) $data['min_order_amount'],
            'usage_limit'      => (int) $data['usage_limit'],
            'valid_from'       => (string) $data['valid_from'],
            'valid_until'      => (string) $data['valid_until'],
            'updated_at'       => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * FUNCTION: toggleCouponActive()
     *
     * PURPOSE:
     * Revokes or re-activates a promotional coupon code.
     */
    public function toggleCouponActive(int $couponId): ?int
    {
        $row = $this->db->table('coupons')->where('id', $couponId)->where('deleted_at IS NULL', null, false)->get()->getRowArray();
        if (! $row) {
            return null;
        }
        $next = ((int) ($row['is_active'] ?? 1) === 1) ? 0 : 1;
        $this->db->table('coupons')->where('id', $couponId)->update([
            'is_active'  => $next,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $next;
    }

    /**
     * FUNCTION: deleteCoupon()
     *
     * PURPOSE:
     * Soft-deletes a promotional coupon into the Trash Bin (`deleted_at`).
     */
    public function deleteCoupon(int $couponId): bool
    {
        $now = date('Y-m-d H:i:s');

        return (bool) $this->db->table('coupons')->where('id', $couponId)->update([
            'is_active'  => 0,
            'deleted_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * FUNCTION: revokeReferral()
     *
     * PURPOSE:
     * Revokes/cancels a pending referral invitation before points are awarded.
     */
    public function revokeReferral(int $referralId): bool
    {
        $row = $this->db->table('referrals')->where('id', $referralId)->get()->getRowArray();
        if (! $row || (string) $row['status'] === 'completed') {
            return false;
        }

        return (bool) $this->db->table('referrals')->where('id', $referralId)->update([
            'status'     => 'revoked',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
