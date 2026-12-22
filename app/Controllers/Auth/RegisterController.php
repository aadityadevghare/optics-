<?php

/**
 * FILE: RegisterController.php
 *
 * PURPOSE:
 * Handles self-service customer registration for Optical Stop.
 *
 * RESPONSIBILITIES:
 * 1. Render the registration form (`/register`).
 * 2. Validate customer inputs, enforce password strength, and prevent duplicate emails.
 * 3. Atomically create `users` (strictly `customer` role) + `customers` profile inside
 *    a database transaction.
 * 4. Generate a hashed email verification token and log registration in `audit_logs`.
 *
 * CONNECTED MODEL:
 * UserModel.php, CustomerModel.php, AuditLogModel.php
 *
 * LOCATION:
 * app/Controllers/Auth/
 */

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\CustomerModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;

/**
 * Customer self-registration controller.
 */
class RegisterController extends BaseController
{
    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Displays the Customer Registration form or redirects authenticated users.
     *
     * WHY IT IS REQUIRED:
     * Entry point for new Optical Stop customers creating an account.
     */
    public function index(): string|RedirectResponse
    {
        if ($this->isLoggedIn()) {
            return $this->redirectToRoleDashboard();
        }

        return $this->renderView('auth/register', [
            'pageTitle'  => 'Create Customer Account — OptiVista',
            'metaRobots' => 'noindex, nofollow',
        ]);
    }

    /**
     * FUNCTION: store()
     *
     * PURPOSE:
     * Validates registration input, hashes the password with `password_hash()`,
     * and creates the `users` and `customers` records inside a transaction.
     *
     * WHY IT IS REQUIRED:
     * Guarantees every self-registered user is strictly assigned the `customer` role
     * and receives a valid customer profile code.
     */
    public function store(): RedirectResponse
    {
        $rules = [
            'full_name'        => 'required|min_length[2]|max_length[120]',
            'email'            => 'required|valid_email|max_length[160]|is_unique[users.email]',
            'phone'            => 'permit_empty|regex_match[/^[0-9+\-\s]{10,20}$/]',
            'date_of_birth'    => 'permit_empty|valid_date[Y-m-d]',
            'gender'           => 'permit_empty|in_list[male,female,other,prefer_not_to_say]',
            'password'         => 'required|min_length[8]|max_length[128]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]',
            'password_confirm' => 'required|matches[password]',
        ];

        $messages = [
            'email' => [
                'is_unique' => 'An account with this email address already exists.',
            ],
            'phone' => [
                'regex_match' => 'Please enter a valid 10–15 digit phone number.',
            ],
            'password' => [
                'regex_match' => 'Password must contain at least one letter and one number.',
            ],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $userModel     = new UserModel();
        $customerModel = new CustomerModel();
        $auditModel    = new AuditLogModel();
        $roleId        = $userModel->getRoleIdBySlug('customer');

        if ($roleId === null) {
            log_message('error', '[RegisterController] Customer role missing in roles table.');
            $this->setFlash('error', 'Registration is temporarily unavailable. Please try again shortly.');

            return redirect()->back()->withInput();
        }

        $email       = strtolower(trim((string) $this->request->getPost('email')));
        $fullName    = trim((string) $this->request->getPost('full_name'));
        $phone       = trim((string) $this->request->getPost('phone'));
        $rawToken    = bin2hex(random_bytes(32));
        $tokenHash   = hash('sha256', $rawToken);
        $db          = Database::connect();

        $db->transBegin();

        $userModel->insert([
            'role_id'                       => $roleId,
            'full_name'                     => $fullName,
            'email'                         => $email,
            'phone'                         => $phone !== '' ? $phone : null,
            'password_hash'                 => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'is_active'                     => 1,
            'email_verification_token_hash' => $tokenHash,
        ]);
        $userId = (int) $userModel->getInsertID();

        $customerModel->createForUser($userId, [
            'date_of_birth'     => $this->request->getPost('date_of_birth'),
            'gender'            => $this->request->getPost('gender'),
            'preferred_contact' => 'email',
            'whatsapp_consent'  => $this->request->getPost('whatsapp_consent') ? 1 : 0,
        ]);

        if ($db->transStatus() === false) {
            $db->transRollback();
            $this->setFlash('error', 'Could not complete registration. Please try again.');

            return redirect()->back()->withInput();
        }

        $db->transCommit();

        $verifyUrl   = site_url('verify-email/' . $rawToken);
        $mailEnabled = filter_var(env('MAIL_ENABLED', false), FILTER_VALIDATE_BOOL);
        if (! $mailEnabled) {
            log_message('info', '[OpticalStop Dev Mailer] Email verification link for {email}: {url}', [
                'email' => $email,
                'url'   => $verifyUrl,
            ]);
        }

        $auditModel->logEvent(
            $userId,
            'customer_registered',
            'user',
            $userId,
            'New customer registered: ' . $email,
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', 'Account created successfully! Please sign in with your email and password.');

        return redirect()->to(site_url('login'));
    }
}
