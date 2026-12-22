<?php

/**
 * FILE: CustomerModel.php
 *
 * PURPOSE:
 * Manages customer profile records stored in the `customers` table and linked
 * 1:1 with `users`.
 *
 * RESPONSIBILITIES:
 * 1. Generate unique Optical Stop customer codes (`OS-CUS-XXXX`).
 * 2. Create customer profile records during self-registration.
 * 3. Retrieve and update customer demographic/contact preferences safely.
 *
 * CONNECTED MODEL:
 * UserModel.php
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;

/**
 * Customer domain model.
 */
class CustomerModel extends Model
{
    protected $table            = 'customers';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'customer_code',
        'date_of_birth',
        'gender',
        'preferred_contact',
        'whatsapp_consent',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * FUNCTION: findByUserId()
     *
     * PURPOSE:
     * Fetches the customer profile joined with core user details for a user ID.
     *
     * WHY IT IS REQUIRED:
     * Allows Customer Dashboard and Profile pages to display customer code and
     * contact preferences without exposing password hashes.
     *
     * @return array<string, mixed>|null
     */
    public function findByUserId(int $userId): ?array
    {
        $row = $this->db->table('customers c')
            ->select('c.*, u.full_name, u.email, u.phone, u.email_verified_at, u.last_login_at')
            ->join('users u', 'u.id = c.user_id')
            ->where('c.user_id', $userId)
            ->where('c.deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * FUNCTION: createForUser()
     *
     * PURPOSE:
     * Inserts a new `customers` profile linked to a newly created `users` row.
     *
     * WHY IT IS REQUIRED:
     * Completes customer onboarding during registration and staff walk-in signup.
     *
     * @param array<string, mixed> $profileData
     */
    public function createForUser(int $userId, array $profileData = []): int
    {
        $this->insert([
            'user_id'           => $userId,
            'customer_code'     => $this->generateCustomerCode(),
            'date_of_birth'     => ! empty($profileData['date_of_birth']) ? $profileData['date_of_birth'] : null,
            'gender'            => ! empty($profileData['gender']) ? $profileData['gender'] : null,
            'preferred_contact' => $profileData['preferred_contact'] ?? 'email',
            'whatsapp_consent'  => ! empty($profileData['whatsapp_consent']) ? 1 : 0,
        ]);

        return (int) $this->getInsertID();
    }

    /**
     * FUNCTION: updateProfileByUserId()
     *
     * PURPOSE:
     * Atomically updates a customer's `users` contact info and `customers` profile.
     *
     * WHY IT IS REQUIRED:
     * Lets authenticated customers update their own profile details safely.
     *
     * @param array<string, mixed> $userData
     * @param array<string, mixed> $customerData
     */
    public function updateProfileByUserId(int $userId, array $userData, array $customerData): bool
    {
        $this->db->transBegin();

        $this->db->table('users')
            ->where('id', $userId)
            ->update([
                'full_name'  => $userData['full_name'],
                'phone'      => $userData['phone'] ?: null,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        $this->db->table('customers')
            ->where('user_id', $userId)
            ->update([
                'date_of_birth'     => $customerData['date_of_birth'] ?: null,
                'gender'            => $customerData['gender'] ?: null,
                'preferred_contact' => $customerData['preferred_contact'] ?? 'email',
                'whatsapp_consent'  => ! empty($customerData['whatsapp_consent']) ? 1 : 0,
                'updated_at'        => date('Y-m-d H:i:s'),
            ]);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return false;
        }

        $this->db->transCommit();

        return true;
    }

    /**
     * FUNCTION: generateCustomerCode()
     *
     * PURPOSE:
     * Produces a unique customer identifier formatted as `OS-CUS-XXXX`.
     *
     * WHY IT IS REQUIRED:
     * Gives staff and billing desks a clean customer reference code.
     */
    private function generateCustomerCode(): string
    {
        $last = $this->withDeleted()->selectMax('id')->first();
        $next = ((int) ($last['id'] ?? 0)) + 1;

        return 'OS-CUS-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /**
     * FUNCTION: getAddresses()
     *
     * PURPOSE:
     * Retrieves all saved delivery addresses owned by the customer.
     *
     * WHY IT IS REQUIRED:
     * Populates checkout address selection and customer address book.
     *
     * @return list<array<string, mixed>>
     */
    public function getAddresses(int $customerId): array
    {
        return $this->db->table('customer_addresses')
            ->where('customer_id', $customerId)
            ->orderBy('is_default', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: addAddress()
     *
     * PURPOSE:
     * Saves a new customer delivery address and clears previous default if requested.
     *
     * WHY IT IS REQUIRED:
     * Supports checkout shipping selection without duplicating address logic.
     *
     * @param array<string, mixed> $data
     */
    public function addAddress(int $customerId, array $data): int
    {
        $now       = date('Y-m-d H:i:s');
        $isDefault = ! empty($data['is_default']) ? 1 : 0;

        if ($isDefault === 1) {
            $this->db->table('customer_addresses')
                ->where('customer_id', $customerId)
                ->update(['is_default' => 0]);
        }

        $this->db->table('customer_addresses')->insert([
            'customer_id'    => $customerId,
            'label'          => $data['label'] ?: 'Home',
            'recipient_name' => $data['recipient_name'],
            'phone'          => $data['phone'],
            'address_line1'  => $data['address_line1'],
            'address_line2'  => $data['address_line2'] ?: null,
            'city'           => $data['city'],
            'state'          => $data['state'],
            'postal_code'    => $data['postal_code'],
            'is_default'     => $isDefault,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * FUNCTION: findOwnedAddress()
     *
     * PURPOSE:
     * Fetches an address only if it belongs to `$customerId` (prevents IDOR).
     *
     * WHY IT IS REQUIRED:
     * Ensures checkout cannot reference another customer's saved address.
     *
     * @return array<string, mixed>|null
     */
    public function findOwnedAddress(int $addressId, int $customerId): ?array
    {
        $row = $this->db->table('customer_addresses')
            ->where('id', $addressId)
            ->where('customer_id', $customerId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * FUNCTION: getPrescriptions()
     *
     * PURPOSE:
     * Lists non-deleted eye prescriptions belonging strictly to `$customerId`.
     *
     * WHY IT IS REQUIRED:
     * Displays protected prescription history in the Customer Panel.
     *
     * @return list<array<string, mixed>>
     */
    public function getPrescriptions(int $customerId): array
    {
        return $this->db->table('customer_prescriptions')
            ->where('customer_id', $customerId)
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: addPrescription()
     *
     * PURPOSE:
     * Inserts a validated optical prescription record for `$customerId`.
     *
     * WHY IT IS REQUIRED:
     * Stores SPH/CYL/AXIS/ADD/PD values and optional protected file metadata.
     *
     * @param array<string, mixed> $data
     */
    public function addPrescription(int $customerId, array $data): int
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('customer_prescriptions')->insert([
            'customer_id'            => $customerId,
            'patient_name'           => $data['patient_name'],
            'prescription_type'      => $data['prescription_type'] ?? 'Single Vision',
            'right_sph'              => $data['right_sph'] ?: null,
            'right_cyl'              => $data['right_cyl'] ?: null,
            'right_axis'             => $data['right_axis'] ?: null,
            'right_add'              => $data['right_add'] ?: null,
            'left_sph'               => $data['left_sph'] ?: null,
            'left_cyl'               => $data['left_cyl'] ?: null,
            'left_axis'              => $data['left_axis'] ?: null,
            'left_add'               => $data['left_add'] ?: null,
            'pd_mm'                  => $data['pd_mm'] ?: null,
            'prescribed_by'          => $data['prescribed_by'] ?: null,
            'prescribed_date'        => $data['prescribed_date'] ?: null,
            'expiry_date'            => $data['expiry_date'] ?: null,
            'document_path'          => $data['document_path'] ?? null,
            'document_original_name' => $data['document_original_name'] ?? null,
            'notes'                  => $data['notes'] ?: null,
            'created_at'             => $now,
            'updated_at'             => $now,
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * FUNCTION: findOwnedPrescription()
     *
     * PURPOSE:
     * Retrieves a single prescription record only if owned by `$customerId`.
     *
     * WHY IT IS REQUIRED:
     * Enforces IDOR protection before downloading prescription documents or attaching to orders.
     *
     * @return array<string, mixed>|null
     */
    public function findOwnedPrescription(int $prescriptionId, int $customerId): ?array
    {
        $row = $this->db->table('customer_prescriptions')
            ->where('id', $prescriptionId)
            ->where('customer_id', $customerId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * FUNCTION: deleteOwnedPrescription()
     *
     * PURPOSE:
     * Soft-deletes a prescription belonging to `$customerId`.
     *
     * WHY IT IS REQUIRED:
     * Allows customers to remove outdated prescriptions while preserving audit integrity.
     */
    public function deleteOwnedPrescription(int $prescriptionId, int $customerId): bool
    {
        $this->db->table('customer_prescriptions')
            ->where('id', $prescriptionId)
            ->where('customer_id', $customerId)
            ->update(['deleted_at' => date('Y-m-d H:i:s')]);

        return $this->db->affectedRows() > 0;
    }

    /**
     * FUNCTION: getWishlist()
     *
     * PURPOSE:
     * Fetches saved wishlist products joined with brand, stock, and primary image.
     *
     * WHY IT IS REQUIRED:
     * Powers the Customer Wishlist & Saved Frames module.
     *
     * @return list<array<string, mixed>>
     */
    public function getWishlist(int $customerId): array
    {
        return $this->db->table('wishlists w')
            ->select(
                'w.id AS wishlist_id, w.created_at AS saved_at, p.*, '
                . 'b.name AS brand_name, c.name AS category_name, '
                . 'COALESCE(ps.quantity_on_hand, 0) AS stock_qty, '
                . 'COALESCE(ps.reorder_level, 5) AS reorder_level, '
                . 'pi.image_path AS primary_image'
            )
            ->join('products p', 'p.id = w.product_id')
            ->join('brands b', 'b.id = p.brand_id')
            ->join('categories c', 'c.id = p.category_id')
            ->join('product_stock ps', 'ps.product_id = p.id', 'left')
            ->join('product_images pi', 'pi.product_id = p.id AND pi.is_primary = 1', 'left')
            ->where('w.customer_id', $customerId)
            ->where('p.is_active', 1)
            ->where('p.deleted_at IS NULL', null, false)
            ->orderBy('w.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: addToWishlist()
     *
     * PURPOSE:
     * Idempotently saves an active product to the customer's wishlist.
     *
     * WHY IT IS REQUIRED:
     * Prevents duplicate wishlist rows while letting customers save favourite frames.
     */
    public function addToWishlist(int $customerId, int $productId): bool
    {
        $product = $this->db->table('products')
            ->where('id', $productId)
            ->where('is_active', 1)
            ->where('deleted_at IS NULL', null, false)
            ->countAllResults();

        if ($product === 0) {
            return false;
        }

        $exists = $this->db->table('wishlists')
            ->where(['customer_id' => $customerId, 'product_id' => $productId])
            ->countAllResults();

        if ($exists === 0) {
            $this->db->table('wishlists')->insert([
                'customer_id' => $customerId,
                'product_id'  => $productId,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        }

        return true;
    }

    /**
     * FUNCTION: removeFromWishlist()
     *
     * PURPOSE:
     * Removes a product from `$customerId`'s wishlist only.
     *
     * WHY IT IS REQUIRED:
     * Prevents removing items from another customer's wishlist.
     */
    public function removeFromWishlist(int $customerId, int $productId): bool
    {
        $this->db->table('wishlists')
            ->where(['customer_id' => $customerId, 'product_id' => $productId])
            ->delete();

        return $this->db->affectedRows() > 0;
    }

    /**
     * FUNCTION: isInWishlist()
     *
     * PURPOSE:
     * Checks if a product is already saved in the customer's wishlist.
     *
     * WHY IT IS REQUIRED:
     * Lets product detail pages toggle Save / Saved state accurately.
     */
    public function isInWishlist(int $customerId, int $productId): bool
    {
        return $this->db->table('wishlists')
            ->where(['customer_id' => $customerId, 'product_id' => $productId])
            ->countAllResults() > 0;
    }

    /**
     * FUNCTION: getAdminCustomerList()
     *
     * PURPOSE:
     * Lists customers with membership tier, points, order count, and total spend.
     *
     * WHY IT IS REQUIRED:
     * Powers Admin and Staff customer directories and search.
     *
     * @return list<array<string, mixed>>
     */
    public function getAdminCustomerList(?string $search = null): array
    {
        $builder = $this->db->table('customers c')
            ->select(
                'c.*, u.full_name, u.email, u.phone, u.is_active, u.created_at AS registered_at, '
                . 'm.membership_number, COALESCE(m.points_balance, 0) AS points_balance, '
                . 'r.tier_name, COUNT(o.id) AS order_count, '
                . "COALESCE(SUM(CASE WHEN o.order_status NOT IN ('cancelled','returned') THEN o.grand_total ELSE 0 END), 0) AS total_spend"
            )
            ->join('users u', 'u.id = c.user_id')
            ->join('memberships m', 'm.customer_id = c.id', 'left')
            ->join('reward_rules r', 'r.id = m.reward_rule_id', 'left')
            ->join('orders o', 'o.customer_id = c.id AND o.deleted_at IS NULL', 'left')
            ->where('c.deleted_at IS NULL', null, false)
            ->where('u.deleted_at IS NULL', null, false);

        if ($search !== null && trim($search) !== '') {
            $term = trim($search);
            $builder->groupStart()
                ->like('u.full_name', $term)
                ->orLike('u.email', $term)
                ->orLike('u.phone', $term)
                ->orLike('c.customer_code', $term)
                ->groupEnd();
        }

        return $builder->groupBy('c.id')->orderBy('c.id', 'DESC')->get()->getResultArray();
    }

    /**
     * FUNCTION: findAdminCustomerById()
     *
     * PURPOSE:
     * Fetches full customer profile joined with user account fields for Admin inspection.
     *
     * WHY IT IS REQUIRED:
     * Powers the Admin single-customer CRM detail screen.
     *
     * @return array<string, mixed>|null
     */
    public function findAdminCustomerById(int $customerId): ?array
    {
        $row = $this->db->table('customers c')
            ->select('c.*, u.full_name, u.email, u.phone, u.is_active, u.last_login_at, u.created_at AS registered_at')
            ->join('users u', 'u.id = c.user_id')
            ->where('c.id', $customerId)
            ->where('c.deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * FUNCTION: getCustomerGrowthStats()
     *
     * PURPOSE:
     * Computes total active customers and customers registered within the last 30 days.
     *
     * WHY IT IS REQUIRED:
     * Supplies real customer growth metrics to Owner Dashboard and Analytics.
     *
     * @return array{total_customers: int, new_customers_30d: int}
     */
    public function getCustomerGrowthStats(): array
    {
        $cutoff = date('Y-m-d H:i:s', strtotime('-30 days'));
        $total  = $this->db->table('customers')->where('deleted_at IS NULL', null, false)->countAllResults();
        $recent = $this->db->table('customers')
            ->where('deleted_at IS NULL', null, false)
            ->where('created_at >=', $cutoff)
            ->countAllResults();

        return ['total_customers' => $total, 'new_customers_30d' => $recent];
    }

    /**
     * FUNCTION: getIndividualCustomerFullReport()
     *
     * PURPOSE:
     * Aggregates a complete per-customer ledger across every Optical Stop feature:
     * orders/spend, membership tier & points credits, birthday/referral rewards,
     * prescriptions, wishlist, Style DNA, Family Frame Voting, enquiries, repairs,
     * and Digital Frame Passports.
     *
     * WHY IT IS REQUIRED:
     * Powers the Admin Reports & Analytics individual customer audit ledger.
     *
     * @return list<array<string, mixed>>
     */
    public function getIndividualCustomerFullReport(?string $search = null): array
    {
        $builder = $this->db->table('customers c')
            ->select(
                'c.id, c.customer_code, c.date_of_birth, c.whatsapp_consent, c.created_at AS customer_since, '
                . 'u.full_name, u.email, u.phone, u.is_active, '
                . 'm.membership_number, COALESCE(m.points_balance, 0) AS points_balance, '
                . 'COALESCE(m.lifetime_points, 0) AS lifetime_points, r.tier_name'
            )
            ->join('users u', 'u.id = c.user_id')
            ->join('memberships m', 'm.customer_id = c.id', 'left')
            ->join('reward_rules r', 'r.id = m.reward_rule_id', 'left')
            ->where('c.deleted_at IS NULL', null, false)
            ->where('u.deleted_at IS NULL', null, false);

        if ($search !== null && trim($search) !== '') {
            $term = trim($search);
            $builder->groupStart()
                ->like('u.full_name', $term)
                ->orLike('u.email', $term)
                ->orLike('u.phone', $term)
                ->orLike('c.customer_code', $term)
                ->groupEnd();
        }

        $customers = $builder->orderBy('c.id', 'ASC')->get()->getResultArray();
        if ($customers === []) {
            return [];
        }

        $countMap = function (string $table, string $col = 'customer_id', ?string $whereSql = null): array {
            $q = $this->db->table($table)->select($col . ' AS cid, COUNT(*) AS cnt');
            if ($whereSql !== null) {
                $q->where($whereSql, null, false);
            }
            $rows = $q->groupBy($col)->get()->getResultArray();
            $map  = [];
            foreach ($rows as $row) {
                $map[(int) $row['cid']] = (int) $row['cnt'];
            }

            return $map;
        };

        $orderRows = $this->db->table('orders')
            ->select(
                'customer_id, COUNT(*) AS total_orders, '
                . "SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) AS paid_orders, "
                . "SUM(CASE WHEN order_status IN ('pending_approval','pending') THEN 1 ELSE 0 END) AS awaiting_orders, "
                . "COALESCE(SUM(CASE WHEN order_status NOT IN ('cancelled','returned') THEN grand_total ELSE 0 END), 0) AS total_spend"
            )
            ->where('deleted_at IS NULL', null, false)
            ->groupBy('customer_id')
            ->get()
            ->getResultArray();
        $orderMap = [];
        foreach ($orderRows as $or) {
            $orderMap[(int) $or['customer_id']] = $or;
        }

        $redeemRows = $this->db->table('reward_redemptions')
            ->select('customer_id, COALESCE(SUM(points_used), 0) AS pts_redeemed')
            ->groupBy('customer_id')
            ->get()
            ->getResultArray();
        $redeemMap = [];
        foreach ($redeemRows as $rr) {
            $redeemMap[(int) $rr['customer_id']] = (int) $rr['pts_redeemed'];
        }

        $rxMap        = $countMap('customer_prescriptions');
        $wishMap      = $countMap('wishlists');
        $dnaMap       = $countMap('style_profiles');
        $voteMap      = $countMap('frame_voting_links');
        $enqMap       = $countMap('customer_enquiries');
        $srvMap       = $countMap('service_requests');
        $passportMap  = $countMap('frame_passports', 'customer_id', 'customer_id IS NOT NULL');
        $bdayMap      = $countMap('birthday_rewards');
        $refMap       = $countMap('referrals', 'referrer_customer_id');

        foreach ($customers as &$cust) {
            $cid                          = (int) $cust['id'];
            $ord                          = $orderMap[$cid] ?? [];
            $cust['orders_count']         = (int) ($ord['total_orders'] ?? 0);
            $cust['paid_orders']          = (int) ($ord['paid_orders'] ?? 0);
            $cust['awaiting_orders']      = (int) ($ord['awaiting_orders'] ?? 0);
            $cust['total_spend']          = (float) ($ord['total_spend'] ?? 0);
            $cust['points_redeemed']      = $redeemMap[$cid] ?? 0;
            $cust['prescriptions_count']  = $rxMap[$cid] ?? 0;
            $cust['wishlist_count']       = $wishMap[$cid] ?? 0;
            $cust['style_dna_count']      = $dnaMap[$cid] ?? 0;
            $cust['voting_polls_count']   = $voteMap[$cid] ?? 0;
            $cust['enquiries_count']      = $enqMap[$cid] ?? 0;
            $cust['service_count']        = $srvMap[$cid] ?? 0;
            $cust['passports_count']      = $passportMap[$cid] ?? 0;
            $cust['birthday_claims']      = $bdayMap[$cid] ?? 0;
            $cust['referrals_count']      = $refMap[$cid] ?? 0;
        }

        return $customers;
    }
}
