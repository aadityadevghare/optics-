<?php

/**
 * FILE: UserModel.php
 *
 * PURPOSE:
 * Handles all user identity, role resolution, permission resolution, login
 * throttling, email verification, and password reset token database operations.
 *
 * RESPONSIBILITIES:
 * 1. Fetch active users joined with their assigned role slug and name.
 * 2. Compute effective permission slugs from `role_permissions` + `user_permissions`.
 * 3. Record and enforce login attempt rate limiting (`login_attempts`).
 * 4. Generate, validate, and consume hashed single-use password reset and email
 *    verification tokens.
 *
 * CONNECTED MODEL:
 * Works alongside CustomerModel.php, StaffModel.php, and AuditLogModel.php.
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;

/**
 * Central authentication & RBAC user model.
 */
class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'role_id',
        'full_name',
        'email',
        'phone',
        'password_hash',
        'is_active',
        'email_verified_at',
        'phone_verified_at',
        'email_verification_token_hash',
        'last_login_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    private const MAX_FAILED_ATTEMPTS = 5;
    private const LOCKOUT_MINUTES     = 15;

    /**
     * FUNCTION: findWithRoleByEmail()
     *
     * PURPOSE:
     * Retrieves a non-deleted user record along with its role name and slug.
     *
     * WHY IT IS REQUIRED:
     * Used during login authentication to verify credentials and route users
     * to their authorized panel.
     *
     * @return array<string, mixed>|null
     */
    public function findWithRoleByEmail(string $email): ?array
    {
        $row = $this->db->table('users u')
            ->select('u.*, r.name AS role_name, r.slug AS role_slug')
            ->join('roles r', 'r.id = u.role_id')
            ->where('u.email', strtolower(trim($email)))
            ->where('u.deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * FUNCTION: findActiveWithRoleById()
     *
     * PURPOSE:
     * Retrieves an active, non-deleted user by ID with role metadata.
     *
     * WHY IT IS REQUIRED:
     * AuthFilter calls this on protected requests so deactivated or deleted
     * accounts are immediately blocked even if an old session cookie exists.
     *
     * @return array<string, mixed>|null
     */
    public function findActiveWithRoleById(int $userId): ?array
    {
        $row = $this->db->table('users u')
            ->select('u.id, u.role_id, u.full_name, u.email, u.phone, u.is_active, u.email_verified_at, u.last_login_at, r.name AS role_name, r.slug AS role_slug')
            ->join('roles r', 'r.id = u.role_id')
            ->where('u.id', $userId)
            ->where('u.is_active', 1)
            ->where('u.deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * FUNCTION: getRoleIdBySlug()
     *
     * PURPOSE:
     * Resolves a role slug (`customer`, `staff`, `admin`) to its primary key ID.
     *
     * WHY IT IS REQUIRED:
     * Avoids hardcoding numeric role IDs in controllers during registration.
     */
    public function getRoleIdBySlug(string $slug): ?int
    {
        $row = $this->db->table('roles')->select('id')->where('slug', $slug)->get()->getRowArray();

        return $row ? (int) $row['id'] : null;
    }

    /**
     * FUNCTION: getEffectivePermissionSlugs()
     *
     * PURPOSE:
     * Computes the final list of permission slugs granted to a user by merging
     * role-level permissions with user-specific allow/deny overrides.
     *
     * WHY IT IS REQUIRED:
     * Enables granular Admin-managed staff permissions without duplicating RBAC logic.
     *
     * @return list<string>
     */
    public function getEffectivePermissionSlugs(int $userId, int $roleId): array
    {
        $rolePerms = $this->db->table('role_permissions rp')
            ->select('p.slug')
            ->join('permissions p', 'p.id = rp.permission_id')
            ->where('rp.role_id', $roleId)
            ->get()
            ->getResultArray();

        $effective = [];
        foreach ($rolePerms as $perm) {
            $effective[$perm['slug']] = true;
        }

        $overrides = $this->db->table('user_permissions up')
            ->select('p.slug, up.is_granted')
            ->join('permissions p', 'p.id = up.permission_id')
            ->where('up.user_id', $userId)
            ->get()
            ->getResultArray();

        foreach ($overrides as $override) {
            if ((int) $override['is_granted'] === 1) {
                $effective[$override['slug']] = true;
            } else {
                unset($effective[$override['slug']]);
            }
        }

        return array_keys($effective);
    }

    /**
     * FUNCTION: isLoginThrottled()
     *
     * PURPOSE:
     * Checks whether failed login attempts for an email or IP address have
     * reached the security threshold within the lockout window.
     *
     * WHY IT IS REQUIRED:
     * Protects accounts against automated credential stuffing and brute force.
     */
    public function isLoginThrottled(string $identifier, string $ipAddress): bool
    {
        $cutoff = date('Y-m-d H:i:s', strtotime('-' . self::LOCKOUT_MINUTES . ' minutes'));

        $failedByIdentifier = $this->db->table('login_attempts')
            ->where('identifier', strtolower(trim($identifier)))
            ->where('success', 0)
            ->where('attempted_at >=', $cutoff)
            ->countAllResults();

        if ($failedByIdentifier >= self::MAX_FAILED_ATTEMPTS) {
            return true;
        }

        $failedByIp = $this->db->table('login_attempts')
            ->where('ip_address', $ipAddress)
            ->where('success', 0)
            ->where('attempted_at >=', $cutoff)
            ->countAllResults();

        return $failedByIp >= (self::MAX_FAILED_ATTEMPTS * 2);
    }

    /**
     * FUNCTION: recordLoginAttempt()
     *
     * PURPOSE:
     * Logs a login attempt and clears prior failed entries for the identifier
     * when authentication succeeds.
     *
     * WHY IT IS REQUIRED:
     * Maintains accurate brute-force tracking and resets lockout state on valid login.
     */
    public function recordLoginAttempt(string $identifier, string $ipAddress, bool $success): void
    {
        $normalized = strtolower(trim($identifier));

        $this->db->table('login_attempts')->insert([
            'identifier'   => $normalized,
            'ip_address'   => $ipAddress,
            'success'      => $success ? 1 : 0,
            'attempted_at' => date('Y-m-d H:i:s'),
        ]);

        if ($success) {
            $this->db->table('login_attempts')
                ->where('identifier', $normalized)
                ->where('success', 0)
                ->delete();
        }
    }

    /**
     * FUNCTION: createPasswordResetToken()
     *
     * PURPOSE:
     * Invalidates any unused reset tokens for the user and stores a new
     * SHA-256 hashed single-use token valid for 30 minutes.
     *
     * WHY IT IS REQUIRED:
     * Ensures forgot-password tokens are never stored in plaintext in MySQL.
     */
    public function createPasswordResetToken(int $userId, string $email): string
    {
        $rawToken  = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $now       = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', strtotime('+30 minutes'));

        $this->db->table('password_resets')
            ->where('user_id', $userId)
            ->where('used_at IS NULL', null, false)
            ->update(['used_at' => $now]);

        $this->db->table('password_resets')->insert([
            'user_id'    => $userId,
            'email'      => strtolower(trim($email)),
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
            'created_at' => $now,
        ]);

        return $rawToken;
    }

    /**
     * FUNCTION: findValidPasswordResetToken()
     *
     * PURPOSE:
     * Finds an unused, unexpired `password_resets` row matching a raw token.
     *
     * WHY IT IS REQUIRED:
     * Validates reset links before displaying or processing the reset-password form.
     *
     * @return array<string, mixed>|null
     */
    public function findValidPasswordResetToken(string $rawToken): ?array
    {
        if ($rawToken === '' || ! ctype_xdigit($rawToken)) {
            return null;
        }

        $row = $this->db->table('password_resets')
            ->where('token_hash', hash('sha256', $rawToken))
            ->where('used_at IS NULL', null, false)
            ->where('expires_at >=', date('Y-m-d H:i:s'))
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * FUNCTION: consumePasswordResetAndUpdatePassword()
     *
     * PURPOSE:
     * Atomically updates the user's password hash and marks the reset token used.
     *
     * WHY IT IS REQUIRED:
     * Prevents token reuse and ensures partial failures never leave stale tokens.
     */
    public function consumePasswordResetAndUpdatePassword(int $resetId, int $userId, string $newPassword): bool
    {
        $this->db->transBegin();

        $this->update($userId, [
            'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
        ]);

        $this->db->table('password_resets')
            ->where('id', $resetId)
            ->update(['used_at' => date('Y-m-d H:i:s')]);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return false;
        }

        $this->db->transCommit();

        return true;
    }

    /**
     * FUNCTION: verifyEmailByToken()
     *
     * PURPOSE:
     * Marks a user's email verified when a valid verification token is presented.
     *
     * WHY IT IS REQUIRED:
     * Supports secure email verification for newly registered customer accounts.
     */
    public function verifyEmailByToken(string $rawToken): bool
    {
        if ($rawToken === '' || ! ctype_xdigit($rawToken)) {
            return false;
        }

        $hash = hash('sha256', $rawToken);
        $user = $this->where('email_verification_token_hash', $hash)
            ->where('is_active', 1)
            ->first();

        if (! $user) {
            return false;
        }

        return (bool) $this->update((int) $user['id'], [
            'email_verified_at'             => date('Y-m-d H:i:s'),
            'email_verification_token_hash' => null,
        ]);
    }

    /**
     * FUNCTION: countUsersByRole()
     *
     * PURPOSE:
     * Aggregates active user counts grouped by role for the Admin Dashboard.
     *
     * WHY IT IS REQUIRED:
     * Lets the Admin monitor registered customers, staff, and admin accounts.
     *
     * @return array<string, int>
     */
    public function countUsersByRole(): array
    {
        $rows = $this->db->table('roles r')
            ->select('r.slug, COUNT(u.id) AS total')
            ->join('users u', 'u.role_id = r.id AND u.deleted_at IS NULL', 'left')
            ->groupBy('r.id, r.slug')
            ->get()
            ->getResultArray();

        $counts = ['admin' => 0, 'staff' => 0, 'customer' => 0];
        foreach ($rows as $row) {
            $counts[$row['slug']] = (int) $row['total'];
        }

        return $counts;
    }
}
