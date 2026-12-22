<?php

/**
 * FILE: CustomerController.php
 *
 * PURPOSE:
 * Provides Staff counter customer search and quick walk-in customer
 * registration, gated by the `staff.customers` permission.
 *
 * RESPONSIBILITIES:
 * 1. Enforce `staff.customers` permission on every action.
 * 2. Search existing customers by name, phone, email, or customer code.
 * 3. Register walk-in customers transactionally (`users` + `customers` + `memberships`).
 *
 * CONNECTED MODEL:
 * CustomerModel.php, UserModel.php, MembershipModel.php, AuditLogModel.php
 *
 * LOCATION:
 * app/Controllers/Staff/
 */

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\CustomerModel;
use App\Models\MembershipModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

/**
 * Staff walk-in customer search and registration controller.
 */
class CustomerController extends BaseController
{
    private CustomerModel $customerModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `CustomerModel`.
     *
     * WHY IT IS REQUIRED:
     * Connects staff customer lookup and registration to CustomerModel.
     */
    public function __construct()
    {
        $this->customerModel = new CustomerModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Displays quick customer search and walk-in registration form.
     *
     * WHY IT IS REQUIRED:
     * Lets counter staff locate existing shoppers or onboard walk-in buyers rapidly.
     */
    public function index(): string|ResponseInterface
    {
        if ($denied = $this->enforcePermission('staff.customers')) {
            return $denied;
        }

        $q = trim((string) $this->request->getGet('q'));

        return $this->renderView('staff/customers/index', [
            'pageTitle'    => 'Customer Search & Register — OPTICAL STOP',
            'panelHeading' => 'Staff Customer Search & Registration',
            'customers'    => $this->customerModel->getAdminCustomerList($q),
            'searchQuery'  => $q,
        ]);
    }

    /**
     * FUNCTION: register()
     *
     * PURPOSE:
     * Validates walk-in customer details and creates `users`, `customers`,
     * and `memberships` records inside a transaction.
     *
     * WHY IT IS REQUIRED:
     * Enables staff to register store visitors for billing, warranties, and follow-ups.
     */
    public function register(): RedirectResponse|ResponseInterface
    {
        if ($denied = $this->enforcePermission('staff.customers')) {
            return $denied;
        }

        $rules = [
            'full_name' => 'required|min_length[2]|max_length[120]',
            'email'     => 'required|valid_email|max_length[160]|is_unique[users.email]',
            'phone'     => 'required|regex_match[/^[0-9+\-\s]{10,20}$/]',
            'gender'    => 'permit_empty|in_list[male,female,other,prefer_not_to_say]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $userModel = new UserModel();
        $roleId    = $userModel->getRoleIdBySlug('customer');
        if ($roleId === null) {
            $this->setFlash('error', 'Customer role unavailable.');

            return redirect()->back()->withInput();
        }

        $db    = Database::connect();
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $temp  = bin2hex(random_bytes(8)) . 'A1';

        $db->transBegin();

        $userModel->insert([
            'role_id'       => $roleId,
            'full_name'     => trim((string) $this->request->getPost('full_name')),
            'email'         => $email,
            'phone'         => trim((string) $this->request->getPost('phone')),
            'password_hash' => password_hash($temp, PASSWORD_DEFAULT),
            'is_active'     => 1,
        ]);
        $userId     = (int) $userModel->getInsertID();
        $customerId = $this->customerModel->createForUser($userId, [
            'date_of_birth'     => $this->request->getPost('date_of_birth'),
            'gender'            => $this->request->getPost('gender'),
            'preferred_contact' => $this->request->getPost('preferred_contact') ?: 'phone',
            'whatsapp_consent'  => $this->request->getPost('whatsapp_consent') ? 1 : 0,
        ]);
        (new MembershipModel())->ensureMembershipForCustomer($customerId);

        if ($db->transStatus() === false) {
            $db->transRollback();
            $this->setFlash('error', 'Could not register customer.');

            return redirect()->back()->withInput();
        }

        $db->transCommit();

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'staff_registered_customer',
            'customer',
            $customerId,
            'Staff registered walk-in customer ' . $email,
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', 'Customer registered! Use Forgot Password if they wish to set a portal password.');

        return redirect()->to(site_url('staff/customers?q=' . urlencode($email)));
    }
}
