<?php

/**
 * FILE: BaseController.php
 *
 * PURPOSE:
 * Provides shared controller initialization, session access, helper loading,
 * and common view-rendering utilities for all Optical Stop controllers.
 *
 * RESPONSIBILITIES:
 * 1. Load core CodeIgniter helpers (`url`, `form`, `html`).
 * 2. Initialize the PHP session service consistently across all panels.
 * 3. Provide lightweight helper methods for authenticated user context,
 *    flash messaging, and shared layout view data without storing business logic.
 *
 * CONNECTED MODEL:
 * None (parent controller class).
 *
 * LOCATION:
 * app/Controllers/
 */

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Session\Session;
use Psr\Log\LoggerInterface;

/**
 * Abstract base controller inherited by public, Auth, Customer, Admin, and Staff controllers.
 */
abstract class BaseController extends Controller
{
    /**
     * Instance of the main Request object.
     *
     * @var CLIRequest|IncomingRequest
     */
    protected $request;

    /**
     * Helpers loaded automatically for all controllers extending BaseController.
     *
     * @var list<string>
     */
    protected $helpers = ['url', 'form', 'html'];

    /**
     * Shared CodeIgniter session service instance.
     */
    protected Session $session;

    /**
     * Default data merged into every rendered view.
     *
     * @var array<string, mixed>
     */
    protected array $viewData = [];

    /**
     * FUNCTION: initController()
     *
     * PURPOSE:
     * Initializes the controller, loads helpers, starts the session service,
     * and prepares baseline template variables shared across layouts.
     *
     * WHY IT IS REQUIRED:
     * Ensures every controller in Optical Stop has consistent access to
     * session state, flash messages, and brand metadata.
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);

        $this->session = service('session');

        $this->viewData = [
            'brandName'   => 'OPTICAL STOP',
            'pageTitle'   => 'OPTICAL STOP — Smart Optical Retail & Eyewear',
            'activeRoute' => trim($this->request->getUri()->getPath(), '/'),
            'currentUser' => $this->currentUser(),
            'currentRole' => $this->currentRole(),
            'flashSuccess' => $this->session->getFlashdata('success'),
            'flashError'   => $this->session->getFlashdata('error'),
            'flashWarning' => $this->session->getFlashdata('warning'),
            'flashInfo'    => $this->session->getFlashdata('info'),
        ];
    }

    /**
     * FUNCTION: renderView()
     *
     * PURPOSE:
     * Merges controller-specific view data with shared layout metadata and
     * renders the requested view file.
     *
     * WHY IT IS REQUIRED:
     * Prevents repetitive array merging in child controllers and keeps view
     * rendering uniform across all three panels.
     *
     * @param array<string, mixed> $data
     */
    protected function renderView(string $viewName, array $data = []): string
    {
        return view($viewName, array_merge($this->viewData, $data));
    }

    /**
     * FUNCTION: isLoggedIn()
     *
     * PURPOSE:
     * Checks whether an authenticated user session currently exists.
     *
     * WHY IT IS REQUIRED:
     * Used by layouts and controllers to adjust navigation safely on the server side
     * (paired with dedicated Auth/Role filters in Phase 2).
     */
    protected function isLoggedIn(): bool
    {
        return (bool) $this->session->get('is_logged_in') && $this->session->get('user_id') !== null;
    }

    /**
     * FUNCTION: currentUser()
     *
     * PURPOSE:
     * Returns a sanitized summary array of the active logged-in user, or null.
     *
     * WHY IT IS REQUIRED:
     * Lets headers and dashboards display the active user's name and role safely.
     *
     * @return array<string, mixed>|null
     */
    protected function currentUser(): ?array
    {
        if (! $this->isLoggedIn()) {
            return null;
        }

        return [
            'id'    => (int) $this->session->get('user_id'),
            'name'  => (string) $this->session->get('user_name'),
            'email' => (string) $this->session->get('user_email'),
            'role'  => (string) $this->session->get('user_role'),
        ];
    }

    /**
     * FUNCTION: currentRole()
     *
     * PURPOSE:
     * Returns the lowercase role slug (`customer`, `admin`, `staff`) or `guest`.
     *
     * WHY IT IS REQUIRED:
     * Simplifies role-aware layout rendering in shared views.
     */
    protected function currentRole(): string
    {
        if (! $this->isLoggedIn()) {
            return 'guest';
        }

        return strtolower((string) ($this->session->get('user_role') ?? 'guest'));
    }

    /**
     * FUNCTION: setFlash()
     *
     * PURPOSE:
     * Stores a one-time status message (`success`, `error`, `warning`, `info`)
     * in session flashdata.
     *
     * WHY IT IS REQUIRED:
     * Standardizes post-redirect feedback messages across all modules.
     */
    protected function setFlash(string $type, string $message): void
    {
        $allowed = ['success', 'error', 'warning', 'info'];
        $key     = in_array($type, $allowed, true) ? $type : 'info';

        $this->session->setFlashdata($key, $message);
    }

    /**
     * FUNCTION: hasPermission()
     *
     * PURPOSE:
     * Checks whether the authenticated user holds a specific RBAC permission slug.
     *
     * WHY IT IS REQUIRED:
     * Enforces granular server-side permission validation inside Admin and Staff modules.
     */
    protected function hasPermission(string $permissionSlug): bool
    {
        if (! $this->isLoggedIn()) {
            return false;
        }

        if ($this->currentRole() === 'admin') {
            return true;
        }

        $permissions = (array) ($this->session->get('user_permissions') ?? []);

        return in_array($permissionSlug, $permissions, true);
    }

    /**
     * FUNCTION: dashboardUrlForRole()
     *
     * PURPOSE:
     * Maps a role slug (`admin`, `staff`, `customer`) to its landing dashboard URL.
     *
     * WHY IT IS REQUIRED:
     * Centralizes role-to-panel URL mapping across Login, Register, and Layouts.
     */
    protected function dashboardUrlForRole(string $role): string
    {
        return match (strtolower($role)) {
            'admin'    => site_url('admin/dashboard'),
            'staff'    => site_url('staff/dashboard'),
            'customer' => site_url('customer/dashboard'),
            default    => site_url('/'),
        };
    }

    /**
     * FUNCTION: redirectToRoleDashboard()
     *
     * PURPOSE:
     * Redirects the authenticated user to their designated panel dashboard.
     *
     * WHY IT IS REQUIRED:
     * Prevents duplicated switch/match blocks across authentication controllers.
     */
    protected function redirectToRoleDashboard(): RedirectResponse
    {
        return redirect()->to($this->dashboardUrlForRole($this->currentRole()));
    }

    /**
     * FUNCTION: currentCustomerRecord()
     *
     * PURPOSE:
     * Resolves the authenticated customer's `customers` row from the session user ID.
     *
     * WHY IT IS REQUIRED:
     * Ensures every Customer Panel module scopes queries strictly to the signed-in owner.
     *
     * @return array<string, mixed>|null
     */
    protected function currentCustomerRecord(): ?array
    {
        if (! $this->isLoggedIn() || $this->currentRole() !== 'customer') {
            return null;
        }

        return (new \App\Models\CustomerModel())->findByUserId((int) $this->session->get('user_id'));
    }

    /**
     * FUNCTION: enforcePermission()
     *
     * PURPOSE:
     * Checks whether the current user holds `$permissionSlug`; if not, logs an
     * `access_denied` audit event and returns a 403 `error_403` response.
     *
     * WHY IT IS REQUIRED:
     * Ensures Staff can only access features explicitly permitted by the Admin.
     */
    protected function enforcePermission(string $permissionSlug): ?ResponseInterface
    {
        if ($this->hasPermission($permissionSlug)) {
            return null;
        }

        $userId = $this->session->get('user_id');
        (new \App\Models\AuditLogModel())->logEvent(
            $userId !== null ? (int) $userId : null,
            'access_denied',
            'permission',
            null,
            'Missing permission "' . $permissionSlug . '" on ' . $this->request->getUri()->getPath(),
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        return $this->response->setStatusCode(403)->setBody(view('errors/html/error_403'));
    }
}
