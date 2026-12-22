<?php

/**
 * FILE: DashboardController.php
 *
 * PURPOSE:
 * Renders the Store Staff Operations Dashboard displaying assigned daily tasks,
 * personal counter sales metrics, pending follow-ups, and granted permissions.
 *
 * RESPONSIBILITIES:
 * 1. Enforce `staff.dashboard` permission via `enforcePermission()`.
 * 2. Display staff profile, assigned tasks, personal sales summary, and care reminders.
 * 3. Allow staff to mark their own assigned tasks in-progress or completed.
 *
 * CONNECTED MODEL:
 * StaffModel.php, FollowupModel.php
 *
 * LOCATION:
 * app/Controllers/Staff/
 */

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\FollowupModel;
use App\Models\StaffModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Staff operations dashboard controller.
 */
class DashboardController extends BaseController
{
    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Loads staff profile, assigned tasks, personal sales summary, and pending
     * follow-ups for `/staff/dashboard`.
     *
     * WHY IT IS REQUIRED:
     * Provides a fast daily counter overview for store staff.
     */
    public function index(): string|ResponseInterface
    {
        if ($denied = $this->enforcePermission('staff.dashboard')) {
            return $denied;
        }

        $userId      = (int) $this->session->get('user_id');
        $staffModel  = new StaffModel();
        $permissions = (array) ($this->session->get('user_permissions') ?? []);

        return $this->renderView('staff/dashboard/index', [
            'pageTitle'           => 'Staff Operations — OPTICAL STOP',
            'panelHeading'        => 'Store Staff Operations Desk',
            'staffProfile'        => $staffModel->findByUserId($userId),
            'assignedPermissions' => $staffModel->getPermissionDetailsBySlugs($permissions),
            'tasks'               => $staffModel->getAssignedTasks($userId),
            'salesSummary'        => $staffModel->getPersonalSalesSummary($userId),
            'pendingFollowups'    => (new FollowupModel())->getFollowupsList('pending'),
            'dueReminders'        => $staffModel->getDueCareReminders(5),
        ]);
    }

    /**
     * FUNCTION: updateTask()
     *
     * PURPOSE:
     * Updates the status of an assigned task owned by the logged-in staff user.
     *
     * WHY IT IS REQUIRED:
     * Lets staff check off daily store tasks without touching other staff tasks.
     */
    public function updateTask(int $taskId): RedirectResponse|ResponseInterface
    {
        if ($denied = $this->enforcePermission('staff.dashboard')) {
            return $denied;
        }

        $status = (string) $this->request->getPost('status');
        if (! in_array($status, ['pending', 'in_progress', 'completed'], true)) {
            $this->setFlash('error', 'Invalid task status.');

            return redirect()->back();
        }

        $updated = (new StaffModel())->updateAssignedTaskStatus($taskId, (int) $this->session->get('user_id'), $status);
        $this->setFlash($updated ? 'success' : 'error', $updated ? 'Task status updated.' : 'Task not found.');

        return redirect()->to(site_url('staff/dashboard'));
    }
}
