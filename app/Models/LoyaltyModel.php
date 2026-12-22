<?php

/**
 * FILE: LoyaltyModel.php
 *
 * PURPOSE:
 * Manages customer loyalty wallet transactions (`loyalty_transactions`) and
 * redemptions (`reward_redemptions`), maintaining immutable points ledgers.
 *
 * RESPONSIBILITIES:
 * 1. Credit earned points atomically and update membership balances + tier.
 * 2. Redeem points safely while preventing negative wallet balances.
 * 3. Query points transaction history and redemption history for customers.
 *
 * CONNECTED MODEL:
 * MembershipModel.php, OrderModel.php
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;

/**
 * Loyalty points ledger model.
 */
class LoyaltyModel extends Model
{
    protected $table            = 'loyalty_transactions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'customer_id',
        'membership_id',
        'transaction_type',
        'points',
        'balance_after',
        'reference_type',
        'reference_id',
        'description',
        'created_at',
    ];

    protected $useTimestamps = false;

    /**
     * FUNCTION: getTransactions()
     *
     * PURPOSE:
     * Fetches loyalty ledger entries owned by `$customerId`.
     *
     * WHY IT IS REQUIRED:
     * Powers the Points Wallet & Reward History view.
     *
     * @return list<array<string, mixed>>
     */
    public function getTransactions(int $customerId, int $limit = 30): array
    {
        return $this->where('customer_id', $customerId)
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->findAll();
    }

    /**
     * FUNCTION: getRedemptions()
     *
     * PURPOSE:
     * Lists points redemptions applied to orders for `$customerId`.
     *
     * WHY IT IS REQUIRED:
     * Gives customers transparent visibility into points spent on purchases.
     *
     * @return list<array<string, mixed>>
     */
    public function getRedemptions(int $customerId, int $limit = 20): array
    {
        return $this->db->table('reward_redemptions rr')
            ->select('rr.*, o.order_number')
            ->join('orders o', 'o.id = rr.order_id', 'left')
            ->where('rr.customer_id', $customerId)
            ->orderBy('rr.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: awardPoints()
     *
     * PURPOSE:
     * Credits positive loyalty points to a membership wallet and records a ledger row.
     *
     * WHY IT IS REQUIRED:
     * Centralizes all points earning (orders, birthday bonuses, referrals).
     */
    public function awardPoints(
        int $customerId,
        int $membershipId,
        int $points,
        string $referenceType,
        ?int $referenceId,
        string $description
    ): void {
        if ($points <= 0) {
            return;
        }

        $membership = $this->db->table('memberships')->where('id', $membershipId)->get()->getRowArray();
        if (! $membership) {
            return;
        }

        $newBalance  = (int) $membership['points_balance'] + $points;
        $newLifetime = (int) $membership['lifetime_points'] + $points;

        $this->db->table('memberships')
            ->where('id', $membershipId)
            ->update([
                'points_balance'  => $newBalance,
                'lifetime_points' => $newLifetime,
                'updated_at'      => date('Y-m-d H:i:s'),
            ]);

        $this->insert([
            'customer_id'      => $customerId,
            'membership_id'    => $membershipId,
            'transaction_type' => 'earned',
            'points'           => $points,
            'balance_after'    => $newBalance,
            'reference_type'   => $referenceType,
            'reference_id'     => $referenceId,
            'description'      => $description,
            'created_at'       => date('Y-m-d H:i:s'),
        ]);

        (new MembershipModel())->syncTierByLifetimePoints($membershipId, $newLifetime);
    }

    /**
     * FUNCTION: redeemPoints()
     *
     * PURPOSE:
     * Atomically deducts loyalty points only if `points_balance >= $points`,
     * preventing negative balances or race-condition double spending.
     *
     * WHY IT IS REQUIRED:
     * Enforces server-side business logic security during checkout redemption.
     */
    public function redeemPoints(
        int $customerId,
        int $membershipId,
        int $points,
        float $discountValue,
        ?int $orderId,
        string $description
    ): bool {
        if ($points <= 0) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->query(
            'UPDATE ' . $this->db->prefixTable('memberships')
            . ' SET points_balance = points_balance - ?, updated_at = ?'
            . ' WHERE id = ? AND customer_id = ? AND points_balance >= ?',
            [$points, $now, $membershipId, $customerId, $points]
        );

        if ($this->db->affectedRows() === 0) {
            return false;
        }

        $updated    = $this->db->table('memberships')->where('id', $membershipId)->get()->getRowArray();
        $newBalance = (int) ($updated['points_balance'] ?? 0);

        $this->insert([
            'customer_id'      => $customerId,
            'membership_id'    => $membershipId,
            'transaction_type' => 'redeemed',
            'points'           => -$points,
            'balance_after'    => $newBalance,
            'reference_type'   => 'order',
            'reference_id'     => $orderId,
            'description'      => $description,
            'created_at'       => $now,
        ]);

        $this->db->table('reward_redemptions')->insert([
            'customer_id'    => $customerId,
            'order_id'       => $orderId,
            'points_used'    => $points,
            'discount_value' => $discountValue,
            'created_at'     => $now,
        ]);

        return true;
    }
}
