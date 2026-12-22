<?php

/**
 * FILE: ServiceController.php
 *
 * PURPOSE:
 * Handles Staff repair ticket updates, warranty lookup assistance, and
 * scheduled customer lens-care reminders, gated by `staff.services`.
 *
 * RESPONSIBILITIES:
 * 1. Enforce `staff.services` permission on every action.
 * 2. List store repair tickets and allow staff status/note updates (`updateTicket()`).
 * 3. Search warranty records by warranty code or customer (`index()`).
 * 4. Mark customer lens-care reminders assisted (`completeReminder()`).
 *
 * CONNECTED MODEL:
 * StaffModel.php, ServiceModel.php
 *
 * LOCATION:
 * app/Controllers/Staff/
 */

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\ServiceModel;
use App\Models\StaffModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

/**
 * Staff repair, warranty, and reminder assistance controller.
 */
class ServiceController extends BaseController
{
    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Displays repair tickets, warranty lookup results, and due lens-care reminders.
     *
     * WHY IT IS REQUIRED:
     * Equips store staff to resolve repairs, verify warranties, and assist reminders.
     */
    public function index(): string|ResponseInterface
    {
        if ($denied = $this->enforcePermission('staff.services')) {
            return $denied;
        }

        $staffModel  = new StaffModel();
        $warrantyQ   = trim((string) $this->request->getGet('warranty_q'));

        return $this->renderView('staff/services/index', [
            'pageTitle'     => 'Repairs, Warranty & Reminders — OPTICAL STOP',
            'panelHeading'  => 'Staff Repairs, Warranty & Care Desk',
            'tickets'       => $staffModel->getAllServiceRequestsAdmin(),
            'warranties'    => $staffModel->searchWarranties($warrantyQ ?: null),
            'warrantyQuery' => $warrantyQ,
            'reminders'     => $staffModel->getDueCareReminders(15),
        ]);
    }

    /**
     * FUNCTION: updateTicket()
     *
     * PURPOSE:
     * Updates repair request status and resolution notes from the Staff desk.
     *
     * WHY IT IS REQUIRED:
     * Lets optical technicians keep repair tracking up to date for customers.
     */
    public function updateTicket(int $ticketId): RedirectResponse|ResponseInterface
    {
        if ($denied = $this->enforcePermission('staff.services')) {
            return $denied;
        }

        $status = (string) $this->request->getPost('status');
        if (! in_array($status, ['pending', 'assigned', 'in_progress', 'completed'], true)) {
            $this->setFlash('error', 'Invalid service ticket status.');

            return redirect()->back();
        }

        (new ServiceModel())->update($ticketId, [
            'assigned_staff_id' => (int) $this->session->get('user_id'),
            'status'            => $status,
            'resolution_notes'  => trim((string) $this->request->getPost('resolution_notes')) ?: null,
        ]);

        $this->setFlash('success', 'Repair ticket updated.');

        return redirect()->to(site_url('staff/services'));
    }

    /**
     * FUNCTION: completeReminder()
     *
     * PURPOSE:
     * Marks a scheduled customer lens-care reminder as assisted/completed.
     *
     * WHY IT IS REQUIRED:
     * Tracks store follow-through on periodic lens cleaning and adjustments.
     */
    public function completeReminder(int $reminderId): RedirectResponse|ResponseInterface
    {
        if ($denied = $this->enforcePermission('staff.services')) {
            return $denied;
        }

        Database::connect()->table('lens_care_reminders')
            ->where('id', $reminderId)
            ->update(['status' => 'completed', 'updated_at' => date('Y-m-d H:i:s')]);

        $this->setFlash('info', 'Lens care reminder marked completed.');

        return redirect()->to(site_url('staff/services'));
    }
}
