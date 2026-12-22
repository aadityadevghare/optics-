<?php

/**
 * FILE: LoginController.php
 *
 * PURPOSE:
 * Handles authentication, session lifecycle, role-based dashboard redirection,
 * logout, forgot-password token generation, password resets, and email verification.
 *
 * RESPONSIBILITIES:
 * 1. Render and process the unified login form with brute-force throttling.
 * 2. Regenerate PHP session IDs on login and destroy sessions on logout.
 * 3. Issue and validate single-use hashed password reset tokens.
 * 4. Verify customer email verification tokens.
 *
 * CONNECTED MODEL:
 * UserModel.php, AuditLogModel.php
 *
 * LOCATION:
 * app/Controllers/Auth/
 */

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Authentication and password recovery controller.
 */
class LoginController extends BaseController
{
    private UserModel $userModel;
    private AuditLogModel $auditModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Instantiates authentication and audit logging models.
     *
     * WHY IT IS REQUIRED:
     * Keeps authentication actions connected to UserModel and AuditLogModel.
     */
    public function __construct()
    {
        $this->userModel  = new UserModel();
        $this->auditModel = new AuditLogModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Displays the sign-in form or redirects already logged-in users to their panel.
     *
     * WHY IT IS REQUIRED:
     * Prevents logged-in users from seeing a stale login page.
     */
    public function index(): string|RedirectResponse
    {
        if ($this->isLoggedIn()) {
            return $this->redirectToRoleDashboard();
        }

        return $this->renderView('auth/login', [
            'pageTitle'  => 'Sign In — OptiVista',
            'metaRobots' => 'noindex, nofollow',
        ]);
    }

    /**
     * FUNCTION: authenticate()
     *
     * PURPOSE:
     * Validates credentials, enforces login throttling, regenerates the session ID,
     * loads role/permissions into session, and redirects to the user's panel.
     *
     * WHY IT IS REQUIRED:
     * Core server-side login gate protecting Customer, Staff, and Admin panels.
     */
    public function authenticate(): RedirectResponse
    {
        $rules = [
            'email'    => 'required|valid_email|max_length[160]',
            'password' => 'required|min_length[6]|max_length[128]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email     = strtolower(trim((string) $this->request->getPost('email')));
        $password  = (string) $this->request->getPost('password');
        $ipAddress = $this->request->getIPAddress();
        $userAgent = $this->request->getUserAgent()->getAgentString();

        if ($this->userModel->isLoginThrottled($email, $ipAddress)) {
            $this->auditModel->logEvent(
                null,
                'login_throttled',
                'auth',
                null,
                'Too many failed attempts for ' . $email,
                $ipAddress,
                $userAgent
            );
            $this->setFlash('error', 'Too many failed login attempts. Please wait 15 minutes before trying again.');

            return redirect()->back()->withInput();
        }

        $user = $this->userModel->findWithRoleByEmail($email);

        if ($user === null || ! password_verify($password, (string) $user['password_hash'])) {
            $this->userModel->recordLoginAttempt($email, $ipAddress, false);
            $this->auditModel->logEvent(
                $user ? (int) $user['id'] : null,
                'login_failed',
                'auth',
                $user ? (int) $user['id'] : null,
                'Invalid credentials for ' . $email,
                $ipAddress,
                $userAgent
            );
            $this->setFlash('error', 'Invalid email address or password.');

            return redirect()->back()->withInput();
        }

        if ((int) $user['is_active'] !== 1) {
            $this->auditModel->logEvent(
                (int) $user['id'],
                'login_blocked_inactive',
                'user',
                (int) $user['id'],
                'Inactive account login blocked.',
                $ipAddress,
                $userAgent
            );
            $this->setFlash('error', 'This account has been deactivated. Please contact the store administrator.');

            return redirect()->back()->withInput();
        }

        // Prevent session fixation by regenerating session ID upon login
        $this->session->regenerate(true);

        $permissions = $this->userModel->getEffectivePermissionSlugs((int) $user['id'], (int) $user['role_id']);

        $this->session->set([
            'is_logged_in'     => true,
            'user_id'          => (int) $user['id'],
            'user_name'        => $user['full_name'],
            'user_email'       => $user['email'],
            'user_role'        => $user['role_slug'],
            'user_permissions' => $permissions,
        ]);

        $this->userModel->update((int) $user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);
        $this->userModel->recordLoginAttempt($email, $ipAddress, true);
        $this->auditModel->logEvent(
            (int) $user['id'],
            'login_success',
            'user',
            (int) $user['id'],
            'Signed in as ' . $user['role_slug'],
            $ipAddress,
            $userAgent
        );

        $this->setFlash('success', 'Welcome back, ' . $user['full_name'] . '.');

        return $this->redirectToRoleDashboard();
    }

    /**
     * FUNCTION: logout()
     *
     * PURPOSE:
     * Logs the sign-out event and completely destroys the active PHP session.
     *
     * WHY IT IS REQUIRED:
     * Prevents unauthorized session reuse on shared store or personal devices.
     */
    public function logout(): RedirectResponse
    {
        if ($this->isLoggedIn()) {
            $this->auditModel->logEvent(
                (int) $this->session->get('user_id'),
                'logout',
                'user',
                (int) $this->session->get('user_id'),
                'User signed out.',
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );
        }

        $this->session->destroy();

        return redirect()->to(site_url('login'))->with('info', 'You have been signed out securely.');
    }

    /**
     * FUNCTION: forgotPassword()
     *
     * PURPOSE:
     * Renders the Forgot Password request page.
     *
     * WHY IT IS REQUIRED:
     * Allows users to initiate a secure token-based password reset.
     */
    public function forgotPassword(): string|RedirectResponse
    {
        if ($this->isLoggedIn()) {
            return $this->redirectToRoleDashboard();
        }

        return $this->renderView('auth/forgot_password', [
            'pageTitle'  => 'Forgot Password — OptiVista',
            'metaRobots' => 'noindex, nofollow',
        ]);
    }

    /**
     * FUNCTION: sendResetLink()
     *
     * PURPOSE:
     * Generates a single-use SHA-256 hashed password reset token for valid active
     * accounts without disclosing whether an email is registered.
     *
     * WHY IT IS REQUIRED:
     * Enables secure password recovery while preventing email enumeration.
     */
    public function sendResetLink(): RedirectResponse
    {
        if (! $this->validate(['email' => 'required|valid_email|max_length[160]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $user  = $this->userModel->findWithRoleByEmail($email);

        if ($user !== null && (int) $user['is_active'] === 1) {
            $rawToken = $this->userModel->createPasswordResetToken((int) $user['id'], $email);
            $resetUrl = site_url('reset-password/' . $rawToken);

            // Never leak reset tokens in HTTP responses; log privately when MAIL_ENABLED is false
            $mailEnabled = filter_var(env('MAIL_ENABLED', false), FILTER_VALIDATE_BOOL);
            if (! $mailEnabled) {
                log_message('info', '[OpticalStop Dev Mailer] Password reset link for {email}: {url}', [
                    'email' => $email,
                    'url'   => $resetUrl,
                ]);
            }

            $this->auditModel->logEvent(
                (int) $user['id'],
                'password_reset_requested',
                'user',
                (int) $user['id'],
                'Password reset token generated (expires in 30 minutes).',
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );
        }

        $this->setFlash('info', 'If an active account matches that email, a password reset link has been generated (valid for 30 minutes).');

        return redirect()->to(site_url('forgot-password'));
    }

    /**
     * FUNCTION: resetPassword()
     *
     * PURPOSE:
     * Validates the token from the URL and renders the Reset Password form.
     *
     * WHY IT IS REQUIRED:
     * Rejects expired, malformed, or already-used tokens before showing the form.
     */
    public function resetPassword(string $token): string|RedirectResponse
    {
        $record = $this->userModel->findValidPasswordResetToken($token);

        if ($record === null) {
            $this->setFlash('error', 'This password reset link is invalid or has expired.');

            return redirect()->to(site_url('forgot-password'));
        }

        return $this->renderView('auth/reset_password', [
            'pageTitle'  => 'Reset Password — OptiVista',
            'metaRobots' => 'noindex, nofollow',
            'token'      => $token,
        ]);
    }

    /**
     * FUNCTION: updatePassword()
     *
     * PURPOSE:
     * Validates the new password and atomically consumes the reset token.
     *
     * WHY IT IS REQUIRED:
     * Completes password recovery securely using `password_hash()`.
     */
    public function updatePassword(): RedirectResponse
    {
        $token = (string) $this->request->getPost('token');
        $rules = [
            'token'            => 'required',
            'password'         => 'required|min_length[8]|max_length[128]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]',
            'password_confirm' => 'required|matches[password]',
        ];

        $messages = [
            'password' => [
                'regex_match' => 'Password must contain at least one letter and one number.',
            ],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $record = $this->userModel->findValidPasswordResetToken($token);
        if ($record === null) {
            $this->setFlash('error', 'This password reset link is invalid or has expired.');

            return redirect()->to(site_url('forgot-password'));
        }

        $newPassword = (string) $this->request->getPost('password');
        $ok          = $this->userModel->consumePasswordResetAndUpdatePassword(
            (int) $record['id'],
            (int) $record['user_id'],
            $newPassword
        );

        if (! $ok) {
            $this->setFlash('error', 'Unable to update password. Please try again.');

            return redirect()->back();
        }

        $this->auditModel->logEvent(
            (int) $record['user_id'],
            'password_reset_completed',
            'user',
            (int) $record['user_id'],
            'Password reset completed via single-use token.',
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', 'Your password has been updated. You can now sign in.');

        return redirect()->to(site_url('login'));
    }

    /**
     * FUNCTION: verifyEmail()
     *
     * PURPOSE:
     * Activates email verification status when a customer clicks a valid link.
     *
     * WHY IT IS REQUIRED:
     * Supports email verification workflows when configured.
     */
    public function verifyEmail(string $token): RedirectResponse
    {
        $verified = $this->userModel->verifyEmailByToken($token);

        if (! $verified) {
            $this->setFlash('error', 'Verification link is invalid or has already been used.');

            return redirect()->to(site_url('login'));
        }

        $this->setFlash('success', 'Your email address has been verified.');

        return redirect()->to($this->isLoggedIn() ? $this->dashboardUrlForRole($this->currentRole()) : site_url('login'));
    }
}
