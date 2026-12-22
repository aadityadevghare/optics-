<?php

/**
 * FILE: HrmsController.php
 *
 * PURPOSE:
 * Self-service Staff HRMS portal allowing authenticated employees to inspect
 * their own targets, auto-earned incentives, perks, ledger passbook, printable
 * sales commission slips, and monthly salary slips (strictly session-scoped).
 *
 * CONNECTED MODEL:
 * HrmsModel.php
 *
 * LOCATION:
 * app/Controllers/Staff/
 */

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\HrmsModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Staff self-service HRMS, targets, perks, sales slip & salary slip controller.
 */
class HrmsController extends BaseController
{
    private HrmsModel $hrmsModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `HrmsModel`.
     */
    public function __construct()
    {
        $this->hrmsModel = new HrmsModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Displays the logged-in staff member's own HRMS profile, targets, incentives,
     * perks, ledger, and salary slips (`/staff/hrms`).
     */
    public function index(): string|ResponseInterface
    {
        if ($denied = $this->enforcePermission('staff.dashboard')) {
            return $denied;
        }

        $staffUserId = (int) $this->session->get('user_id');
        $dossier     = $this->hrmsModel->getStaffDossier($staffUserId);
        if ($dossier === null) {
            throw PageNotFoundException::forPageNotFound('Staff HR profile not initialized.');
        }

        return $this->renderView('staff/hrms/index', [
            'pageTitle'    => 'My Targets, Perks & Payroll — OptiVista',
            'panelHeading' => 'My HR Profile, Targets, Perks & Payroll',
            'dossier'      => $dossier,
            'activeRoute'  => 'staff/hrms',
        ]);
    }

    /**
     * FUNCTION: salesSlip()
     *
     * PURPOSE:
     * Displays the logged-in staff member's itemized Sales & Commission Slip (`/staff/hrms/sales-slip`).
     */
    public function salesSlip(): string|ResponseInterface
    {
        if ($denied = $this->enforcePermission('staff.dashboard')) {
            return $denied;
        }

        $staffUserId = (int) $this->session->get('user_id');
        $monthYear   = trim((string) $this->request->getGet('month'));
        $statement   = $this->hrmsModel->getSalesSlipStatement($staffUserId, $monthYear ?: null);

        if ($statement['staff'] === null) {
            throw PageNotFoundException::forPageNotFound('Staff profile not found.');
        }

        return $this->renderView('admin/hrms/sales_slip', [
            'pageTitle'    => 'My Sales Slip — OptiVista',
            'panelHeading' => 'My Sales & Commission Slip',
            'statement'    => $statement,
            'isStaffView'  => true,
            'activeRoute'  => 'staff/hrms',
        ]);
    }

    /**
     * FUNCTION: salarySlip()
     *
     * PURPOSE:
     * Displays a monthly Salary Slip owned strictly by the logged-in staff member.
     */
    public function salarySlip(int $slipId): string|ResponseInterface
    {
        if ($denied = $this->enforcePermission('staff.dashboard')) {
            return $denied;
        }

        $staffUserId = (int) $this->session->get('user_id');
        $slip        = $this->hrmsModel->getSalarySlipDetail($slipId);

        if (! $slip || (int) $slip['staff_user_id'] !== $staffUserId) {
            return $this->response->setStatusCode(403)->setBody(view('errors/html/error_403'));
        }

        return $this->renderView('admin/hrms/salary_slip', [
            'pageTitle'    => 'My Salary Slip ' . $slip['slip_number'] . ' — OptiVista',
            'panelHeading' => 'My Monthly Salary Slip',
            'slip'         => $slip,
            'isStaffView'  => true,
            'activeRoute'  => 'staff/hrms',
        ]);
    }
}
