<?php

/**
 * FILE: StaffModel.php
 *
 * PURPOSE:
 * Manages store employee profile records (`staff_profiles`) and retrieves
 * staff-specific permission metadata.
 *
 * RESPONSIBILITIES:
 * 1. Fetch staff profile details joined with `users`.
 * 2. List human-readable permission names assigned to a staff member.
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
 * Staff operations profile model.
 */
class StaffModel extends Model
{
    protected $table            = 'staff_profiles';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'staff_code',
        'designation',
        'department',
        'is_on_duty',
        'joined_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    /**
     * FUNCTION: findByUserId()
     *
     * PURPOSE:
     * Retrieves the active staff profile joined with user account fields.
     *
     * WHY IT IS REQUIRED:
     * Used on the Staff Dashboard to display staff code, designation, and duty state.
     *
     * @return array<string, mixed>|null
     */
    public function findByUserId(int $userId): ?array
    {
        $row = $this->db->table('staff_profiles sp')
            ->select('sp.*, u.full_name, u.email, u.phone, u.last_login_at')
            ->join('users u', 'u.id = sp.user_id')
            ->where('sp.user_id', $userId)
            ->where('sp.deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * FUNCTION: getPermissionDetailsBySlugs()
     *
     * PURPOSE:
     * Resolves a list of permission slugs into descriptive permission records.
     *
     * WHY IT IS REQUIRED:
     * Displays clearly which store operations the Admin has permitted for a staff user.
     *
     * @param list<string> $slugs
     *
     * @return list<array<string, mixed>>
     */
    public function getPermissionDetailsBySlugs(array $slugs): array
    {
        if ($slugs === []) {
            return [];
        }

        return $this->db->table('permissions')
            ->select('slug, name, module, description')
            ->whereIn('slug', $slugs)
            ->orderBy('module', 'ASC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: getAllStaffWithPerformance()
     *
     * PURPOSE:
     * Lists all staff accounts joined with user status and recorded sales performance.
     *
     * WHY IT IS REQUIRED:
     * Powers Admin Staff Management and Owner Dashboard staff performance KPIs.
     *
     * @return list<array<string, mixed>>
     */
    public function getAllStaffWithPerformance(): array
    {
        return $this->db->table('staff_profiles sp')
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
            ->orderBy('sp.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: getStaffPermissionsMatrix()
     *
     * PURPOSE:
     * Retrieves all `staff`-module permissions and the list of permission IDs
     * currently enabled for `$userId`.
     *
     * WHY IT IS REQUIRED:
     * Lets Admins assign or revoke individual permissions per staff member.
     *
     * @return array{permissions: list<array<string, mixed>>, granted_ids: list<int>}
     */
    public function getStaffPermissionsMatrix(int $userId): array
    {
        $permissions = $this->db->table('permissions')
            ->where('module', 'staff')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $userRow = $this->db->table('users')->select('role_id')->where('id', $userId)->get()->getRowArray();
        $roleId  = (int) ($userRow['role_id'] ?? 0);

        $rolePermRows = $this->db->table('role_permissions')->where('role_id', $roleId)->get()->getResultArray();
        $grantedMap   = [];
        foreach ($rolePermRows as $rp) {
            $grantedMap[(int) $rp['permission_id']] = true;
        }

        $overrides = $this->db->table('user_permissions')->where('user_id', $userId)->get()->getResultArray();
        foreach ($overrides as $ov) {
            $pid = (int) $ov['permission_id'];
            if ((int) $ov['is_granted'] === 1) {
                $grantedMap[$pid] = true;
            } else {
                unset($grantedMap[$pid]);
            }
        }

        return ['permissions' => $permissions, 'granted_ids' => array_keys($grantedMap)];
    }

    /**
     * FUNCTION: createStaffAccount()
     *
     * PURPOSE:
     * Transactionally creates a `users` row (`staff` role), a `staff_profiles`
     * row (`OS-STF-XXXX`), and explicit per-staff permission overrides.
     *
     * WHY IT IS REQUIRED:
     * Centralizes secure staff onboarding under Admin control.
     *
     * @param array<string, mixed> $data
     * @param list<int>            $grantedPermissionIds
     */
    public function createStaffAccount(array $data, array $grantedPermissionIds): int
    {
        $roleRow = $this->db->table('roles')->where('slug', 'staff')->get()->getRowArray();
        if (! $roleRow) {
            return 0;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        $this->db->table('users')->insert([
            'role_id'           => (int) $roleRow['id'],
            'full_name'         => $data['full_name'],
            'email'             => strtolower(trim((string) $data['email'])),
            'phone'             => $data['phone'] ?: null,
            'password_hash'     => password_hash((string) $data['password'], PASSWORD_DEFAULT),
            'is_active'         => 1,
            'email_verified_at' => $now,
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);
        $userId = (int) $this->db->insertID();

        $last      = $this->withDeleted()->selectMax('id')->first();
        $next      = ((int) ($last['id'] ?? 0)) + 1;
        $staffCode = 'OS-STF-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);

        $this->insert([
            'user_id'     => $userId,
            'staff_code'  => $staffCode,
            'designation' => $data['designation'] ?: 'Optical Associate',
            'department'  => $data['department'] ?: 'Retail Floor',
            'is_on_duty'  => 1,
            'joined_at'   => date('Y-m-d'),
        ]);

        $this->syncStaffPermissions($userId, (int) $roleRow['id'], $grantedPermissionIds);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return 0;
        }

        $this->db->transCommit();

        return $userId;
    }

    /**
     * FUNCTION: syncStaffPermissions()
     *
     * PURPOSE:
     * Persists explicit allow/deny `user_permissions` rows for staff permissions.
     *
     * WHY IT IS REQUIRED:
     * Lets Admins restrict or grant individual staff permissions cleanly.
     *
     * @param list<int> $grantedPermissionIds
     */
    public function syncStaffPermissions(int $userId, int $roleId, array $grantedPermissionIds): void
    {
        $allStaffPerms = $this->db->table('permissions')->where('module', 'staff')->get()->getResultArray();
        $this->db->table('user_permissions')->where('user_id', $userId)->delete();

        $now        = date('Y-m-d H:i:s');
        $grantedSet = array_map('intval', $grantedPermissionIds);

        foreach ($allStaffPerms as $perm) {
            $pid = (int) $perm['id'];
            $this->db->table('user_permissions')->insert([
                'user_id'       => $userId,
                'permission_id' => $pid,
                'is_granted'    => in_array($pid, $grantedSet, true) ? 1 : 0,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }
    }

    /**
     * FUNCTION: getAllServiceRequestsAdmin()
     *
     * PURPOSE:
     * Lists all customer service/repair requests joined with customer and assigned staff.
     *
     * WHY IT IS REQUIRED:
     * Allows Admins to assign staff and oversee repair/warranty completions.
     *
     * @return list<array<string, mixed>>
     */
    public function getAllServiceRequestsAdmin(): array
    {
        return $this->db->table('service_requests sr')
            ->select('sr.*, u.full_name AS customer_name, c.customer_code, o.order_number, su.full_name AS staff_name')
            ->join('customers c', 'c.id = sr.customer_id')
            ->join('users u', 'u.id = c.user_id')
            ->join('orders o', 'o.id = sr.order_id', 'left')
            ->join('users su', 'su.id = sr.assigned_staff_id', 'left')
            ->orderBy('sr.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: getPersonalSalesSummary()
     *
     * PURPOSE:
     * Computes today's and lifetime counter sales handled by `$staffUserId`.
     *
     * WHY IT IS REQUIRED:
     * Powers the Staff Dashboard and Staff Sales personal summary metrics.
     *
     * @return array<string, float|int>
     */
    public function getPersonalSalesSummary(int $staffUserId): array
    {
        $todayStart = date('Y-m-d 00:00:00');
        $row        = $this->db->table('orders')
            ->select(
                'COUNT(*) AS total_bills, '
                . 'COALESCE(SUM(grand_total), 0) AS total_sales, '
                . 'COALESCE(SUM(CASE WHEN created_at >= ' . $this->db->escape($todayStart) . ' THEN grand_total ELSE 0 END), 0) AS today_sales'
            )
            ->where('staff_user_id', $staffUserId)
            ->where("order_status NOT IN ('cancelled','returned')", null, false)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return [
            'total_bills' => (int) ($row['total_bills'] ?? 0),
            'total_sales' => (float) ($row['total_sales'] ?? 0),
            'today_sales' => (float) ($row['today_sales'] ?? 0),
        ];
    }

    /**
     * FUNCTION: getStaffRecentSales()
     *
     * PURPOSE:
     * Lists counter orders processed by `$staffUserId`.
     *
     * WHY IT IS REQUIRED:
     * Gives staff quick access to their recent counter bills and invoices.
     *
     * @return list<array<string, mixed>>
     */
    public function getStaffRecentSales(int $staffUserId, int $limit = 15): array
    {
        return $this->db->table('orders o')
            ->select('o.*, c.customer_code, u.full_name AS customer_name, i.id AS invoice_id, i.invoice_number')
            ->join('customers c', 'c.id = o.customer_id')
            ->join('users u', 'u.id = c.user_id')
            ->join('invoices i', 'i.order_id = o.id', 'left')
            ->where('o.staff_user_id', $staffUserId)
            ->where('o.deleted_at IS NULL', null, false)
            ->orderBy('o.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: getAssignedTasks()
     *
     * PURPOSE:
     * Retrieves tasks assigned to `$staffUserId`.
     *
     * WHY IT IS REQUIRED:
     * Displays daily counter tasks on the Staff Dashboard.
     *
     * @return list<array<string, mixed>>
     */
    public function getAssignedTasks(int $staffUserId): array
    {
        return $this->db->table('assigned_tasks')
            ->where('staff_user_id', $staffUserId)
            ->orderBy("CASE WHEN status = 'completed' THEN 1 ELSE 0 END", 'ASC', false)
            ->orderBy('due_date', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: updateAssignedTaskStatus()
     *
     * PURPOSE:
     * Updates status of an assigned task owned by `$staffUserId`.
     *
     * WHY IT IS REQUIRED:
     * Ensures staff can only update their own assigned tasks.
     */
    public function updateAssignedTaskStatus(int $taskId, int $staffUserId, string $status): bool
    {
        $this->db->table('assigned_tasks')
            ->where(['id' => $taskId, 'staff_user_id' => $staffUserId])
            ->update(['status' => $status, 'updated_at' => date('Y-m-d H:i:s')]);

        return $this->db->affectedRows() > 0;
    }

    /**
     * FUNCTION: findWarrantyByCode()
     *
     * PURPOSE:
     * Looks up a warranty record by `warranty_code` or lists recent warranties.
     *
     * WHY IT IS REQUIRED:
     * Supports Staff warranty verification assistance at the store desk.
     *
     * @return list<array<string, mixed>>
     */
    public function searchWarranties(?string $code = null): array
    {
        $builder = $this->db->table('warranty_records wr')
            ->select('wr.*, p.name AS product_name, p.sku, o.order_number, c.customer_code, u.full_name AS customer_name')
            ->join('products p', 'p.id = wr.product_id')
            ->join('orders o', 'o.id = wr.order_id')
            ->join('customers c', 'c.id = wr.customer_id')
            ->join('users u', 'u.id = c.user_id');

        if ($code !== null && trim($code) !== '') {
            $term = trim($code);
            $builder->groupStart()
                ->like('wr.warranty_code', $term)
                ->orLike('o.order_number', $term)
                ->orLike('c.customer_code', $term)
                ->groupEnd();
        }

        return $builder->orderBy('wr.id', 'DESC')->limit(20)->get()->getResultArray();
    }

    /**
     * FUNCTION: getDueCareReminders()
     *
     * PURPOSE:
     * Lists scheduled lens-care reminders so staff can assist customers.
     *
     * WHY IT IS REQUIRED:
     * Fulfills the Staff customer reminders capability.
     *
     * @return list<array<string, mixed>>
     */
    public function getDueCareReminders(int $limit = 15): array
    {
        return $this->db->table('lens_care_reminders lcr')
            ->select('lcr.*, c.customer_code, u.full_name AS customer_name, u.phone AS customer_phone')
            ->join('customers c', 'c.id = lcr.customer_id')
            ->join('users u', 'u.id = c.user_id')
            ->orderBy("CASE WHEN lcr.status = 'scheduled' THEN 0 ELSE 1 END", 'ASC', false)
            ->orderBy('lcr.due_date', 'ASC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }
}
