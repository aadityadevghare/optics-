<?php

/**
 * FILE: CustomerController.php
 *
 * PURPOSE:
 * Manages Admin CRM customer directory, detailed customer purchase/loyalty/service
 * overview, and customer profile/account status updates.
 *
 * RESPONSIBILITIES:
 * 1. Search and list customers with membership and total spend summaries (`index()`).
 * 2. View full customer history: orders, loyalty ledger, and service requests (`show()`).
 * 3. Edit customer contact details or toggle active account status (`update()`).
 *
 * CONNECTED MODEL:
 * CustomerModel.php, OrderModel.php, MembershipModel.php, LoyaltyModel.php, ServiceModel.php
 *
 * LOCATION:
 * app/Controllers/Admin/
 */

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\CustomerModel;
use App\Models\LoyaltyModel;
use App\Models\MembershipModel;
use App\Models\OrderModel;
use App\Models\ServiceModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Admin customer CRM management controller.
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
     * Connects Admin CRM actions to CustomerModel queries.
     */
    public function __construct()
    {
        $this->customerModel = new CustomerModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Displays searchable customer directory with membership and spend metrics.
     *
     * WHY IT IS REQUIRED:
     * Gives Admins quick access to customer records and loyalty balances.
     */
    public function index(): string
    {
        $q = trim((string) $this->request->getGet('q'));

        return $this->renderView('admin/customers/index', [
            'pageTitle'    => 'Customer Management — OPTICAL STOP',
            'panelHeading' => 'Customer Directory & CRM',
            'customers'    => $this->customerModel->getAdminCustomerList($q),
            'searchQuery'  => $q,
        ]);
    }

    /**
     * FUNCTION: show()
     *
     * PURPOSE:
     * Displays complete CRM history for a single customer (orders, membership,
     * loyalty transactions, and service tickets).
     *
     * WHY IT IS REQUIRED:
     * Provides 360-degree customer context for Admin support and retention.
     */
    public function show(int $customerId): string
    {
        $customer = $this->customerModel->findAdminCustomerById($customerId);
        if ($customer === null) {
            throw PageNotFoundException::forPageNotFound('Customer not found.');
        }

        $membership = (new MembershipModel())->ensureMembershipForCustomer($customerId);

        return $this->renderView('admin/customers/show', [
            'pageTitle'    => $customer['full_name'] . ' — Customer CRM',
            'panelHeading' => 'Customer Profile: ' . $customer['full_name'],
            'customer'     => $customer,
            'membership'   => $membership,
            'orders'       => (new OrderModel())->getCustomerOrders($customerId),
            'transactions' => (new LoyaltyModel())->getTransactions($customerId, 15),
            'services'     => (new ServiceModel())->getCustomerRequests($customerId),
        ]);
    }

    /**
     * FUNCTION: update()
     *
     * PURPOSE:
     * Updates a customer's contact details and active account flag.
     *
     * WHY IT IS REQUIRED:
     * Allows Admins to correct customer contact info or deactivate abusive accounts.
     */
    public function update(int $customerId): RedirectResponse
    {
        $customer = $this->customerModel->findAdminCustomerById($customerId);
        if ($customer === null) {
            throw PageNotFoundException::forPageNotFound('Customer not found.');
        }

        $rules = [
            'full_name' => 'required|min_length[2]|max_length[120]',
            'phone'     => 'permit_empty|regex_match[/^[0-9+\-\s]{10,20}$/]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $userId   = (int) $customer['user_id'];
        $isActive = $this->request->getPost('is_active') ? 1 : 0;

        $this->customerModel->updateProfileByUserId($userId, [
            'full_name' => trim((string) $this->request->getPost('full_name')),
            'phone'     => trim((string) $this->request->getPost('phone')),
        ], [
            'date_of_birth'     => $customer['date_of_birth'],
            'gender'            => $customer['gender'],
            'preferred_contact' => $this->request->getPost('preferred_contact') ?: $customer['preferred_contact'],
            'whatsapp_consent'  => $customer['whatsapp_consent'],
        ]);

        (new \App\Models\UserModel())->update($userId, ['is_active' => $isActive]);

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'admin_customer_updated',
            'customer',
            $customerId,
            'Updated customer ' . $customer['customer_code'] . ' (active=' . $isActive . ')',
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', 'Customer record updated.');

        return redirect()->to(site_url('admin/customers/' . $customerId));
    }

    /**
     * FUNCTION: revoke()
     *
     * PURPOSE:
     * Revokes or restores a customer's portal login access immediately (`users.is_active`).
     */
    public function revoke(int $customerId): RedirectResponse
    {
        $customer = $this->customerModel->findAdminCustomerById($customerId);
        if ($customer === null) {
            throw PageNotFoundException::forPageNotFound('Customer not found.');
        }

        $userId    = (int) $customer['user_id'];
        $nextState = ((int) $customer['is_active'] === 1) ? 0 : 1;
        (new \App\Models\UserModel())->update($userId, ['is_active' => $nextState]);

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            $nextState === 1 ? 'customer_restored_access' : 'customer_access_revoked',
            'customer',
            $customerId,
            'Customer ' . $customer['customer_code'] . ' access set active=' . $nextState,
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('info', $nextState === 1 ? 'Customer portal access restored.' : 'Customer portal access revoked.');

        return redirect()->to(site_url('admin/customers'));
    }

    /**
     * FUNCTION: delete()
     *
     * PURPOSE:
     * Disables customer login and soft-deletes the customer record to Trash Bin.
     */
    public function delete(int $customerId): RedirectResponse
    {
        $customer = $this->customerModel->findAdminCustomerById($customerId);
        if ($customer === null) {
            $this->setFlash('error', 'Customer not found.');

            return redirect()->to(site_url('admin/customers'));
        }

        $userId    = (int) $customer['user_id'];
        $userModel = new \App\Models\UserModel();
        $userModel->update($userId, ['is_active' => 0]);
        $this->customerModel->delete($customerId);
        $userModel->delete($userId);

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'customer_trashed',
            'customer',
            $customerId,
            'Moved customer ' . $customer['customer_code'] . ' to Trash Bin',
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('info', 'Customer "' . $customer['full_name'] . '" moved to Trash.');

        return redirect()->to(site_url('admin/customers'));
    }
}
