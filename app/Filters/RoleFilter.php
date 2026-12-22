<?php

/**
 * FILE: RoleFilter.php
 *
 * PURPOSE:
 * Shared abstract role-enforcement filter extended by `CustomerFilter`,
 * `AdminFilter`, and `StaffFilter` to prevent duplicated 403/audit logic.
 *
 * RESPONSIBILITIES:
 * 1. Enforce exact role match on the server side (`$requiredRole`).
 * 2. Record unauthorized access attempts in `audit_logs`.
 * 3. Return HTTP 403 with the custom `error_403` view.
 *
 * CONNECTED MODEL:
 * AuditLogModel.php
 *
 * LOCATION:
 * app/Filters/
 */

namespace App\Filters;

use App\Models\AuditLogModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Base class for role-based route protection filters.
 */
abstract class RoleFilter implements FilterInterface
{
    protected string $requiredRole = '';

    /**
     * FUNCTION: before()
     *
     * PURPOSE:
     * Checks that the authenticated user's role matches `$this->requiredRole`.
     *
     * WHY IT IS REQUIRED:
     * Blocks horizontal and vertical privilege escalation across the three panels.
     *
     * @param list<string>|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $session     = service('session');
        $currentRole = strtolower((string) ($session->get('user_role') ?? ''));

        if ($currentRole === $this->requiredRole) {
            return null;
        }

        $userId = $session->get('user_id');
        (new AuditLogModel())->logEvent(
            $userId !== null ? (int) $userId : null,
            'access_denied',
            'route',
            null,
            'Role "' . ($currentRole ?: 'guest') . '" attempted to access "' . $this->requiredRole . '" route: ' . $request->getUri()->getPath(),
            $request->getIPAddress(),
            $request->getUserAgent()->getAgentString()
        );

        return service('response')
            ->setStatusCode(403)
            ->setBody(view('errors/html/error_403'));
    }

    /**
     * FUNCTION: after()
     *
     * PURPOSE:
     * Required FilterInterface hook.
     *
     * WHY IT IS REQUIRED:
     * Satisfies CodeIgniter 4 FilterInterface contract.
     *
     * @param list<string>|null $arguments
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
