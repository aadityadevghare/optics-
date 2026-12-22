<?php

/**
 * FILE: AuthFilter.php
 *
 * PURPOSE:
 * Verifies that an incoming request belongs to an active authenticated user
 * session before reaching any protected panel controller.
 *
 * RESPONSIBILITIES:
 * 1. Redirect unauthenticated requests to `/login` with a safe warning flash.
 * 2. Re-verify active account status in MySQL (`is_active = 1`) so deactivated
 *    or soft-deleted accounts are logged out immediately.
 * 3. Refresh current role and effective permissions in session from the database.
 *
 * CONNECTED MODEL:
 * UserModel.php
 *
 * LOCATION:
 * app/Filters/
 */

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Server-side authentication filter.
 */
class AuthFilter implements FilterInterface
{
    /**
     * FUNCTION: before()
     *
     * PURPOSE:
     * Executes prior to protected controllers to verify active login state.
     *
     * WHY IT IS REQUIRED:
     * Prevents unauthenticated direct URL access to Customer, Staff, or Admin pages.
     *
     * @param list<string>|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = service('session');
        $userId  = $session->get('user_id');

        if (! $session->get('is_logged_in') || empty($userId)) {
            $session->setFlashdata('warning', 'Please sign in to continue.');

            return redirect()->to(site_url('login'));
        }

        $userModel = new UserModel();
        $user      = $userModel->findActiveWithRoleById((int) $userId);

        if ($user === null) {
            $session->destroy();

            return service('response')
                ->setStatusCode(401)
                ->setBody(view('errors/html/session_expired'));
        }

        // Keep session role and effective permissions synchronized with DB
        $session->set('user_name', $user['full_name']);
        $session->set('user_email', $user['email']);
        $session->set('user_role', $user['role_slug']);
        $session->set('user_permissions', $userModel->getEffectivePermissionSlugs((int) $user['id'], (int) $user['role_id']));

        return null;
    }

    /**
     * FUNCTION: after()
     *
     * PURPOSE:
     * Required FilterInterface hook (no post-processing needed).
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
