<?php

/**
 * FILE: ProfileController.php
 *
 * PURPOSE:
 * Manages authenticated customer profile details and secure password changes.
 *
 * RESPONSIBILITIES:
 * 1. Display customer profile and change-password forms (`/customer/profile`).
 * 2. Update profile information owned strictly by the logged-in user (no IDOR).
 * 3. Verify the current password before hashing and saving a new password.
 *
 * CONNECTED MODEL:
 * CustomerModel.php, UserModel.php, AuditLogModel.php
 *
 * LOCATION:
 * app/Controllers/Customer/
 */

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\CustomerModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Customer profile and account security controller.
 */
class ProfileController extends BaseController
{
    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Loads the signed-in customer's profile and password settings page.
     *
     * WHY IT IS REQUIRED:
     * Allows customers to manage personal contact details and change passwords.
     */
    public function index(): string
    {
        $userId   = (int) $this->session->get('user_id');
        $customer = (new CustomerModel())->findByUserId($userId);

        return $this->renderView('customer/profile/index', [
            'pageTitle'    => 'My Profile & Security — OPTICAL STOP',
            'panelHeading' => 'My Profile & Account Security',
            'customer'     => $customer,
        ]);
    }

    /**
     * FUNCTION: updateProfile()
     *
     * PURPOSE:
     * Validates and updates only the authenticated customer's own profile fields.
     *
     * WHY IT IS REQUIRED:
     * Derives identity strictly from `session->get('user_id')` to prevent IDOR.
     */
    public function updateProfile(): RedirectResponse
    {
        $rules = [
            'full_name'         => 'required|min_length[2]|max_length[120]',
            'phone'             => 'permit_empty|regex_match[/^[0-9+\-\s]{10,20}$/]',
            'date_of_birth'     => 'permit_empty|valid_date[Y-m-d]',
            'gender'            => 'permit_empty|in_list[male,female,other,prefer_not_to_say]',
            'preferred_contact' => 'required|in_list[email,phone,whatsapp]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $userId        = (int) $this->session->get('user_id');
        $customerModel = new CustomerModel();

        $saved = $customerModel->updateProfileByUserId($userId, [
            'full_name' => trim((string) $this->request->getPost('full_name')),
            'phone'     => trim((string) $this->request->getPost('phone')),
        ], [
            'date_of_birth'     => $this->request->getPost('date_of_birth'),
            'gender'            => $this->request->getPost('gender'),
            'preferred_contact' => $this->request->getPost('preferred_contact'),
            'whatsapp_consent'  => $this->request->getPost('whatsapp_consent') ? 1 : 0,
        ]);

        if (! $saved) {
            $this->setFlash('error', 'Failed to update profile. Please try again.');

            return redirect()->back()->withInput();
        }

        $this->session->set('user_name', trim((string) $this->request->getPost('full_name')));

        (new AuditLogModel())->logEvent(
            $userId,
            'customer_profile_updated',
            'customer',
            $userId,
            'Customer updated profile information.',
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', 'Your profile details have been saved.');

        return redirect()->to(site_url('customer/profile'));
    }

    /**
     * FUNCTION: changePassword()
     *
     * PURPOSE:
     * Verifies the current password and updates `password_hash` securely.
     *
     * WHY IT IS REQUIRED:
     * Fulfills the customer account change-password requirement with session ID rotation.
     */
    public function changePassword(): RedirectResponse
    {
        $rules = [
            'current_password' => 'required',
            'new_password'     => 'required|min_length[8]|max_length[128]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]',
            'confirm_password' => 'required|matches[new_password]',
        ];

        $messages = [
            'new_password' => [
                'regex_match' => 'New password must contain at least one letter and one number.',
            ],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->with('password_errors', $this->validator->getErrors());
        }

        $userId    = (int) $this->session->get('user_id');
        $userModel = new UserModel();
        $user      = $userModel->find($userId);

        if (! $user || ! password_verify((string) $this->request->getPost('current_password'), (string) $user['password_hash'])) {
            $this->setFlash('error', 'Current password is incorrect.');

            return redirect()->back();
        }

        $userModel->update($userId, [
            'password_hash' => password_hash((string) $this->request->getPost('new_password'), PASSWORD_DEFAULT),
        ]);

        $this->session->regenerate(true);

        (new AuditLogModel())->logEvent(
            $userId,
            'password_changed',
            'user',
            $userId,
            'Customer changed account password.',
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', 'Password changed successfully.');

        return redirect()->to(site_url('customer/profile'));
    }
}
