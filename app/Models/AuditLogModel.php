<?php

/**
 * FILE: AuditLogModel.php
 *
 * PURPOSE:
 * Records and queries security and administrative audit trail events in `audit_logs`.
 *
 * RESPONSIBILITIES:
 * 1. Persist authentication, authorization failure, password change, and Admin events.
 * 2. Provide recent audit entries for the Owner/Admin Dashboard.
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
 * Security and administrative audit trail model.
 */
class AuditLogModel extends Model
{
    protected $table            = 'audit_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'action',
        'entity_type',
        'entity_id',
        'details',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $useTimestamps = false;

    /**
     * FUNCTION: logEvent()
     *
     * PURPOSE:
     * Inserts a structured audit log entry with IP address and user-agent metadata.
     *
     * WHY IT IS REQUIRED:
     * Creates an accountable history of logins, failed attempts, password resets,
     * and unauthorized access attempts.
     */
    public function logEvent(
        ?int $userId,
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $details = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): void {
        $this->insert([
            'user_id'     => $userId,
            'action'      => $action,
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'details'     => $details,
            'ip_address'  => $ipAddress,
            'user_agent'  => $userAgent !== null ? substr($userAgent, 0, 255) : null,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * FUNCTION: getRecentLogs()
     *
     * PURPOSE:
     * Returns the latest security audit entries joined with user names/emails.
     *
     * WHY IT IS REQUIRED:
     * Feeds the Owner Dashboard security activity table.
     *
     * @return list<array<string, mixed>>
     */
    public function getRecentLogs(int $limit = 12): array
    {
        return $this->db->table('audit_logs a')
            ->select('a.*, u.full_name, u.email')
            ->join('users u', 'u.id = a.user_id', 'left')
            ->orderBy('a.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }
}
