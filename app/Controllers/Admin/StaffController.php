<?php

/**
 * FILE: StaffController.php
 *
 * PURPOSE:
 * Manages store employee accounts, role permissions (`user_permissions`),
 * activation/deactivation, sales performance, and Repair & Warranty ticket
 * assignment within the Admin Panel.
 *
 * RESPONSIBILITIES:
 * 1. List staff members, performance metrics, and service tickets (`index()`).
 * 2. Create new staff accounts with granular permissions (`store()`).
 * 3. Edit staff profile, status, and permission checkboxes (`edit()`, `update()`).
 * 4. Assign staff and update statuses on Repair & Warranty tickets (`updateService()`).
 *
 * CONNECTED MODEL:
 * StaffModel.php, UserModel.php, ServiceModel.php, AuditLogModel.php
 *
 * LOCATION:
 * app/Controllers/Admin/
 */

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\ServiceModel;
use App\Models\StaffModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Admin staff, permissions, and repair oversight controller.
 */
class StaffController extends BaseController
{
    private StaffModel $staffModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `StaffModel`.
     *
     * WHY IT IS REQUIRED:
     * Keeps staff onboarding, permissions, and service ticket queries in StaffModel.
     */
    public function __construct()
    {
        $this->staffModel = new StaffModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Displays staff list, performance summary, new-staff form, and repair tickets.
     *
     * WHY IT IS REQUIRED:
     * Centralizes Admin control over employees and repair/warranty workflows.
     */
    public function index(): string
    {
        $staffPermissions = $this->staffModel->getStaffPermissionsMatrix(0)['permissions'];

        return $this->renderView('admin/staff/index', [
            'pageTitle'        => 'Staff & Repairs Management — OPTICAL STOP',
            'panelHeading'     => 'Staff Accounts, Permissions & Repairs',
            'staffList'        => $this->staffModel->getAllStaffWithPerformance(),
            'staffPermissions' => $staffPermissions,
            'serviceRequests'  => $this->staffModel->getAllServiceRequestsAdmin(),
        ]);
    }

    /**
     * FUNCTION: store()
     *
     * PURPOSE:
     * Creates a new staff account with hashed password, `staff_profiles` row,
     * and selected staff permission overrides.
     *
     * WHY IT IS REQUIRED:
     * Lets store Owners onboard employees with tailored counter permissions.
     */
    public function store(): RedirectResponse
    {
        $rules = [
            'full_name'   => 'required|min_length[2]|max_length[120]',
            'email'       => 'required|valid_email|max_length[160]|is_unique[users.email]',
            'phone'       => 'permit_empty|regex_match[/^[0-9+\-\s]{10,20}$/]',
            'designation' => 'required|min_length[2]|max_length[80]',
            'department'  => 'required|min_length[2]|max_length[80]',
            'password'    => 'required|min_length[8]|max_length[128]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $selectedPerms = array_map('intval', (array) ($this->request->getPost('permissions') ?? []));
        $newUserId     = $this->staffModel->createStaffAccount([
            'full_name'   => trim((string) $this->request->getPost('full_name')),
            'email'       => trim((string) $this->request->getPost('email')),
            'phone'       => trim((string) $this->request->getPost('phone')),
            'designation' => trim((string) $this->request->getPost('designation')),
            'department'  => trim((string) $this->request->getPost('department')),
            'password'    => (string) $this->request->getPost('password'),
        ], $selectedPerms);

        if ($newUserId <= 0) {
            $this->setFlash('error', 'Failed to create staff account.');

            return redirect()->back()->withInput();
        }

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'staff_created',
            'user',
            $newUserId,
            'Created staff account for ' . $this->request->getPost('email'),
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', 'Staff account created and permissions assigned.');

        return redirect()->to(site_url('admin/staff'));
    }

    /**
     * FUNCTION: edit()
     *
     * PURPOSE:
     * Renders the Edit Staff & Permissions screen for a staff user ID.
     *
     * WHY IT IS REQUIRED:
     * Allows Admins to toggle staff account status and customize permissions.
     */
    public function edit(int $userId): string
    {
        $staff = $this->staffModel->findByUserId($userId);
        if ($staff === null) {
            throw PageNotFoundException::forPageNotFound('Staff account not found.');
        }

        $userRow = (new UserModel())->find($userId);
        $matrix  = $this->staffModel->getStaffPermissionsMatrix($userId);

        return $this->renderView('admin/staff/edit', [
            'pageTitle'    => 'Edit Staff: ' . $staff['full_name'] . ' — OPTICAL STOP',
            'panelHeading' => 'Edit Staff & Permissions: ' . $staff['full_name'],
            'staff'        => $staff,
            'userAccount'  => $userRow,
            'permissions'  => $matrix['permissions'],
            'grantedIds'   => $matrix['granted_ids'],
        ]);
    }

    /**
     * FUNCTION: update()
     *
     * PURPOSE:
     * Updates staff designation, active flag, and explicit `user_permissions`.
     *
     * WHY IT IS REQUIRED:
     * Changes take effect immediately on the staff user's next request via AuthFilter.
     */
    public function update(int $userId): RedirectResponse
    {
        $staff = $this->staffModel->findByUserId($userId);
        if ($staff === null) {
            throw PageNotFoundException::forPageNotFound('Staff account not found.');
        }

        $rules = [
            'full_name'   => 'required|min_length[2]|max_length[120]',
            'designation' => 'required|min_length[2]|max_length[80]',
            'department'  => 'required|min_length[2]|max_length[80]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $userModel = new UserModel();
        $userRow   = $userModel->find($userId);
        $isActive  = $this->request->getPost('is_active') ? 1 : 0;

        $userModel->update($userId, [
            'full_name' => trim((string) $this->request->getPost('full_name')),
            'phone'     => trim((string) $this->request->getPost('phone')) ?: null,
            'is_active' => $isActive,
        ]);

        $this->staffModel->update((int) $staff['id'], [
            'designation' => trim((string) $this->request->getPost('designation')),
            'department'  => trim((string) $this->request->getPost('department')),
            'is_on_duty'  => $this->request->getPost('is_on_duty') ? 1 : 0,
        ]);

        $selectedPerms = array_map('intval', (array) ($this->request->getPost('permissions') ?? []));
        $this->staffModel->syncStaffPermissions($userId, (int) $userRow['role_id'], $selectedPerms);

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'staff_updated',
            'user',
            $userId,
            'Updated staff ' . $staff['staff_code'] . ' (active=' . $isActive . ')',
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', 'Staff details and permissions updated.');

        return redirect()->to(site_url('admin/staff'));
    }

    /**
     * FUNCTION: updateService()
     *
     * PURPOSE:
     * Assigns a staff member and updates status/resolution notes on a repair ticket.
     *
     * WHY IT IS REQUIRED:
     * Implements Admin Repair & Warranty Management oversight.
     */
    public function updateService(int $ticketId): RedirectResponse
    {
        $status = (string) $this->request->getPost('status');
        if (! in_array($status, ['pending', 'assigned', 'in_progress', 'completed', 'cancelled'], true)) {
            $this->setFlash('error', 'Invalid service ticket status.');

            return redirect()->back();
        }

        $assignedStaffId = (int) $this->request->getPost('assigned_staff_id');
        (new ServiceModel())->update($ticketId, [
            'assigned_staff_id' => $assignedStaffId > 0 ? $assignedStaffId : null,
            'status'            => $status,
            'resolution_notes'  => trim((string) $this->request->getPost('resolution_notes')) ?: null,
        ]);

        $this->setFlash('success', 'Service ticket updated.');

        return redirect()->to(site_url('admin/staff'));
    }

    /**
     * FUNCTION: revoke()
     *
     * PURPOSE:
     * Revokes or restores a staff employee's portal login & duty access immediately.
     */
    public function revoke(int $userId): RedirectResponse
    {
        $staff = $this->staffModel->findByUserId($userId);
        if ($staff === null) {
            throw PageNotFoundException::forPageNotFound('Staff account not found.');
        }

        if ($userId === (int) $this->session->get('user_id')) {
            $this->setFlash('error', 'You cannot revoke your own active session.');

            return redirect()->to(site_url('admin/staff'));
        }

        $userModel = new UserModel();
        $userRow   = $userModel->find($userId);
        $next      = ((int) ($userRow['is_active'] ?? 1) === 1) ? 0 : 1;

        $userModel->update($userId, ['is_active' => $next]);
        $this->staffModel->update((int) $staff['id'], ['is_on_duty' => $next]);

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            $next === 1 ? 'staff_access_restored' : 'staff_access_revoked',
            'user',
            $userId,
            'Staff ' . $staff['staff_code'] . ' access active=' . $next,
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('info', $next === 1 ? 'Staff portal access restored.' : 'Staff portal access & duty revoked.');

        return redirect()->to(site_url('admin/staff'));
    }

    /**
     * FUNCTION: delete()
     *
     * PURPOSE:
     * Disables staff login and soft-deletes the employee record to Trash Bin.
     */
    public function delete(int $userId): RedirectResponse
    {
        $staff = $this->staffModel->findByUserId($userId);
        if ($staff === null) {
            $this->setFlash('error', 'Staff account not found.');

            return redirect()->to(site_url('admin/staff'));
        }

        if ($userId === (int) $this->session->get('user_id')) {
            $this->setFlash('error', 'Cannot delete currently signed-in account.');

            return redirect()->to(site_url('admin/staff'));
        }

        $userModel = new UserModel();
        $userModel->update($userId, ['is_active' => 0]);
        $this->staffModel->update((int) $staff['id'], ['is_on_duty' => 0]);
        $this->staffModel->delete((int) $staff['id']);
        $userModel->delete($userId);

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'staff_trashed',
            'staff_profile',
            (int) $staff['id'],
            'Moved staff ' . $staff['staff_code'] . ' to Trash Bin',
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('info', 'Staff "' . $staff['full_name'] . '" moved to Trash.');

        return redirect()->to(site_url('admin/staff'));
    }

    /**
     * FUNCTION: revokeService()
     *
     * PURPOSE:
     * Revokes/cancels an active service or repair ticket cleanly.
     */
    public function revokeService(int $ticketId): RedirectResponse
    {
        $serviceModel = new ServiceModel();
        $ticket       = $serviceModel->find($ticketId);
        if ($ticket) {
            $serviceModel->update($ticketId, [
                'status'           => 'cancelled',
                'resolution_notes' => 'Ticket revoked by Admin',
            ]);
            (new AuditLogModel())->logEvent(
                (int) $this->session->get('user_id'),
                'service_ticket_revoked',
                'service_request',
                $ticketId,
                'Revoked service ticket ' . $ticket['ticket_number'],
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );
            $this->setFlash('info', 'Repair ticket ' . $ticket['ticket_number'] . ' revoked (cancelled).');
        }

        return redirect()->to(site_url('admin/staff'));
    }

    /**
     * FUNCTION: deleteService()
     *
     * PURPOSE:
     * Deletes a service/repair ticket permanently.
     */
    public function deleteService(int $ticketId): RedirectResponse
    {
        $serviceModel = new ServiceModel();
        $ticket       = $serviceModel->find($ticketId);
        if ($ticket) {
            $serviceModel->delete($ticketId);
            (new AuditLogModel())->logEvent(
                (int) $this->session->get('user_id'),
                'service_ticket_deleted',
                'service_request',
                $ticketId,
                'Deleted service ticket ' . $ticket['ticket_number'],
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );
            $this->setFlash('info', 'Repair ticket ' . $ticket['ticket_number'] . ' deleted.');
        }

        return redirect()->to(site_url('admin/staff'));
    }
}
