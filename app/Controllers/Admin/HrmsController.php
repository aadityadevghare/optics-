<?php

/**
 * FILE: HrmsController.php
 *
 * PURPOSE:
 * Complete Admin HRMS, Staff Dossier, Document Vault, Target Assignment,
 * Automated Commission & Incentive Ledger, Perks, Sales Slips, and Monthly
 * Payroll management controller.
 *
 * RESPONSIBILITIES:
 * 1. Display executive HRMS console with targets leaderboard and payroll KPIs (`index()`).
 * 2. View and update complete individual staff dossiers, photos, bank, PAN, and salary rules (`show()`, `updateProfile()`).
 * 3. Manage private KYC/HR documents safely outside public web root (`uploadDocument()`, `verifyDocument()`, `downloadDocument()`).
 * 4. Assign targets, award bonuses, update financial ledger, and manage perks.
 * 5. Generate & settle monthly salary slips (`generatePayroll()`, `paySalarySlip()`, `salarySlip()`) and itemized sales slips (`salesSlip()`).
 *
 * CONNECTED MODEL:
 * HrmsModel.php, AuditLogModel.php
 *
 * LOCATION:
 * app/Controllers/Admin/
 */

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\HrmsModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Admin HRMS, Targets, Incentives, Ledger & Payroll controller.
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
     * Renders the Executive HRMS Hub (`/admin/hrms`) with staff dossiers,
     * target assignment console, and monthly payroll generation tools.
     */
    public function index(): string
    {
        $monthYear = trim((string) ($this->request->getGet('month') ?: date('Y-m')));
        $overview  = $this->hrmsModel->getExecutiveOverview($monthYear);

        return $this->renderView('admin/hrms/index', [
            'pageTitle'    => 'HRMS, Targets & Payroll — OptiVista',
            'panelHeading' => 'Staff HRMS, Targets, Incentives & Payroll',
            'overview'     => $overview,
            'activeRoute'  => 'admin/hrms',
        ]);
    }

    /**
     * FUNCTION: show()
     *
     * PURPOSE:
     * Displays the full HRMS dossier for one staff member (`/admin/hrms/staff/{id}`).
     */
    public function show(int $staffUserId): string
    {
        $dossier = $this->hrmsModel->getStaffDossier($staffUserId);
        if ($dossier === null) {
            throw PageNotFoundException::forPageNotFound('Staff HRMS dossier not found.');
        }

        return $this->renderView('admin/hrms/show', [
            'pageTitle'    => 'HRMS Dossier: ' . $dossier['profile']['full_name'] . ' — OptiVista',
            'panelHeading' => 'Staff HRMS Dossier: ' . $dossier['profile']['full_name'],
            'dossier'      => $dossier,
            'activeRoute'  => 'admin/hrms',
        ]);
    }

    /**
     * FUNCTION: updateProfile()
     *
     * PURPOSE:
     * Saves HR compensation, bank, KYC, branch, and optional validated profile image.
     */
    public function updateProfile(int $staffUserId): RedirectResponse
    {
        $dossier = $this->hrmsModel->getStaffDossier($staffUserId);
        if ($dossier === null) {
            throw PageNotFoundException::forPageNotFound('Staff HRMS dossier not found.');
        }

        $rules = [
            'designation'         => 'required|min_length[2]|max_length[80]',
            'department'          => 'required|min_length[2]|max_length[80]',
            'studio_branch'       => 'required|min_length[2]|max_length[120]',
            'employment_type'     => 'required|in_list[full_time,part_time,contract]',
            'base_salary'         => 'required|numeric|greater_than_equal_to[0]',
            'hra_allowance'       => 'required|numeric|greater_than_equal_to[0]',
            'commission_rate_pct' => 'required|numeric|greater_than_equal_to[0]|less_than_equal_to[50]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $payload = [
            'designation'         => trim((string) $this->request->getPost('designation')),
            'department'          => trim((string) $this->request->getPost('department')),
            'studio_branch'       => trim((string) $this->request->getPost('studio_branch')),
            'employment_type'     => (string) $this->request->getPost('employment_type'),
            'base_salary'         => round((float) $this->request->getPost('base_salary'), 2),
            'hra_allowance'       => round((float) $this->request->getPost('hra_allowance'), 2),
            'commission_rate_pct' => round((float) $this->request->getPost('commission_rate_pct'), 2),
            'bank_name'           => trim((string) $this->request->getPost('bank_name')) ?: null,
            'bank_account_no'     => trim((string) $this->request->getPost('bank_account_no')) ?: null,
            'bank_ifsc'           => strtoupper(trim((string) $this->request->getPost('bank_ifsc'))) ?: null,
            'pan_number'          => strtoupper(trim((string) $this->request->getPost('pan_number'))) ?: null,
            'emergency_contact'   => trim((string) $this->request->getPost('emergency_contact')) ?: null,
            'date_of_birth'       => trim((string) $this->request->getPost('date_of_birth')) ?: null,
        ];

        $photo = $this->request->getFile('staff_photo');
        if ($photo !== null && $photo->isValid() && ! $photo->hasMoved()) {
            $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
            if (! in_array($photo->getMimeType(), $allowedMime, true) || $photo->getSizeByUnit('kb') > 2048) {
                $this->setFlash('error', 'Profile image must be JPG, PNG, or WEBP under 2 MB.');

                return redirect()->back()->withInput();
            }
            $dir = FCPATH . 'assets/uploads/staff_photos';
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $newName = 'staff_' . $staffUserId . '_' . $photo->getRandomName();
            $photo->move($dir, $newName);
            $payload['avatar_path'] = 'assets/uploads/staff_photos/' . $newName;
        }

        $this->hrmsModel->updateHrProfile($staffUserId, $payload);

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'hrms_profile_updated',
            'user',
            $staffUserId,
            'Updated HRMS profile, compensation & branch for ' . $dossier['profile']['staff_code'],
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', 'HR profile, salary rules & photo saved.');

        return redirect()->to(site_url('admin/hrms/staff/' . $staffUserId));
    }

    /**
     * FUNCTION: uploadDocument()
     *
     * PURPOSE:
     * Securely stores a staff KYC/HR document outside the public web root (`writable/hrms_docs/`).
     */
    public function uploadDocument(int $staffUserId): RedirectResponse
    {
        $dossier = $this->hrmsModel->getStaffDossier($staffUserId);
        if ($dossier === null) {
            throw PageNotFoundException::forPageNotFound('Staff HRMS dossier not found.');
        }

        $rules = [
            'doc_type'  => 'required|max_length[60]',
            'doc_title' => 'required|min_length[2]|max_length[160]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $file = $this->request->getFile('document_file');
        if ($file === null || ! $file->isValid() || $file->hasMoved()) {
            $this->setFlash('error', 'Choose a valid document file (PDF, JPG, PNG, or WEBP up to 5 MB).');

            return redirect()->back();
        }

        $allowedMime = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
        if (! in_array($file->getMimeType(), $allowedMime, true) || $file->getSizeByUnit('kb') > 5120) {
            $this->setFlash('error', 'Unsupported document format or file exceeds 5 MB.');

            return redirect()->back();
        }

        $dir = WRITEPATH . 'hrms_docs';
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }

        $mime    = $file->getMimeType();
        $newName = 'doc_' . $staffUserId . '_' . $file->getRandomName();
        $file->move($dir, $newName);

        $this->hrmsModel->addDocument($staffUserId, [
            'doc_type'    => (string) $this->request->getPost('doc_type'),
            'doc_title'   => (string) $this->request->getPost('doc_title'),
            'doc_number'  => (string) $this->request->getPost('doc_number'),
            'file_path'   => 'hrms_docs/' . $newName,
            'mime_type'   => $mime,
            'is_verified' => $this->request->getPost('is_verified') ? 1 : 0,
        ], (int) $this->session->get('user_id'));

        $this->setFlash('success', 'Staff document uploaded to private HR vault.');

        return redirect()->to(site_url('admin/hrms/staff/' . $staffUserId));
    }

    /**
     * FUNCTION: verifyDocument()
     *
     * PURPOSE:
     * Marks a staff document as verified or pending verification.
     */
    public function verifyDocument(int $docId): RedirectResponse
    {
        $doc = $this->hrmsModel->findDocument($docId);
        if (! $doc) {
            throw PageNotFoundException::forPageNotFound('Document not found.');
        }

        $next = ((int) $doc['is_verified']) === 1 ? false : true;
        $this->hrmsModel->verifyDocument($docId, $next);
        $this->setFlash('success', $next ? 'Document verified.' : 'Verification cleared.');

        return redirect()->to(site_url('admin/hrms/staff/' . $doc['staff_user_id']));
    }

    /**
     * FUNCTION: downloadDocument()
     *
     * PURPOSE:
     * Streams a privately stored KYC/HR document only to authorized Admins.
     */
    public function downloadDocument(int $docId): ResponseInterface
    {
        $doc = $this->hrmsModel->findDocument($docId);
        if (! $doc) {
            throw PageNotFoundException::forPageNotFound('Document not found.');
        }

        $baseDir  = realpath(WRITEPATH . 'hrms_docs');
        $fullPath = realpath(WRITEPATH . $doc['file_path']);

        if ($baseDir === false || $fullPath === false || ! str_starts_with($fullPath, $baseDir) || ! is_file($fullPath)) {
            throw PageNotFoundException::forPageNotFound('Document file is unavailable.');
        }

        return $this->response->download($fullPath, null);
    }

    /**
     * FUNCTION: assignTarget()
     *
     * PURPOSE:
     * Assigns an automated sales target + bonus + perk reward to a staff member.
     */
    public function assignTarget(): RedirectResponse
    {
        $rules = [
            'staff_user_id'          => 'required|is_natural_no_zero',
            'title'                  => 'required|min_length[3]|max_length[160]',
            'start_date'             => 'required|valid_date[Y-m-d]',
            'end_date'               => 'required|valid_date[Y-m-d]',
            'target_sales_amount'    => 'required|numeric|greater_than_equal_to[0]',
            'target_units_count'     => 'required|is_natural',
            'incentive_bonus_amount' => 'required|numeric|greater_than_equal_to[0]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $staffUserId = (int) $this->request->getPost('staff_user_id');
        if ($this->hrmsModel->getStaffDossier($staffUserId) === null) {
            $this->setFlash('error', 'Selected staff member does not exist.');

            return redirect()->back();
        }

        $this->hrmsModel->assignTarget($staffUserId, [
            'title'                  => $this->request->getPost('title'),
            'period_type'            => $this->request->getPost('period_type') ?: 'monthly',
            'start_date'             => $this->request->getPost('start_date'),
            'end_date'               => $this->request->getPost('end_date'),
            'target_sales_amount'    => $this->request->getPost('target_sales_amount'),
            'target_units_count'     => $this->request->getPost('target_units_count'),
            'incentive_bonus_amount' => $this->request->getPost('incentive_bonus_amount'),
            'commission_percent'     => $this->request->getPost('commission_percent') ?: 2.50,
            'perk_reward'            => $this->request->getPost('perk_reward'),
        ], (int) $this->session->get('user_id'));

        $this->setFlash('success', 'Target assigned and live sales progress synchronized automatically.');

        $redirectTo = $this->request->getPost('redirect_to') === 'staff'
            ? site_url('admin/hrms/staff/' . $staffUserId)
            : site_url('admin/hrms');

        return redirect()->to($redirectTo);
    }

    /**
     * FUNCTION: awardBonus()
     *
     * PURPOSE:
     * Grants an instant spot/performance incentive and posts it to the ledger.
     */
    public function awardBonus(int $staffUserId): RedirectResponse
    {
        $rules = [
            'amount' => 'required|numeric|greater_than[0]',
            'notes'  => 'required|min_length[3]|max_length[240]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->hrmsModel->awardManualBonus(
            $staffUserId,
            (float) $this->request->getPost('amount'),
            trim((string) $this->request->getPost('notes')),
            (int) $this->session->get('user_id')
        );

        $this->setFlash('success', 'Incentive bonus credited to staff ledger.');

        return redirect()->to(site_url('admin/hrms/staff/' . $staffUserId));
    }

    /**
     * FUNCTION: addLedger()
     *
     * PURPOSE:
     * Posts an advance, deduction, allowance, or payout entry into the staff ledger.
     */
    public function addLedger(int $staffUserId): RedirectResponse
    {
        $rules = [
            'entry_type'  => 'required|in_list[allowance_credit,advance_deduction,penalty_deduction,payout_settlement,adjustment]',
            'direction'   => 'required|in_list[credit,debit]',
            'amount'      => 'required|numeric|greater_than[0]',
            'description' => 'required|min_length[3]|max_length[240]',
            'entry_date'  => 'required|valid_date[Y-m-d]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->hrmsModel->addLedgerEntry($staffUserId, [
            'entry_type'  => $this->request->getPost('entry_type'),
            'direction'   => $this->request->getPost('direction'),
            'amount'      => $this->request->getPost('amount'),
            'description' => $this->request->getPost('description'),
            'entry_date'  => $this->request->getPost('entry_date'),
        ], (int) $this->session->get('user_id'));

        $this->setFlash('success', 'Ledger entry posted and running balance updated.');

        return redirect()->to(site_url('admin/hrms/staff/' . $staffUserId));
    }

    /**
     * FUNCTION: addPerk()
     *
     * PURPOSE:
     * Grants a new staff perk/benefit record.
     */
    public function addPerk(int $staffUserId): RedirectResponse
    {
        $rules = [
            'perk_name'      => 'required|min_length[2]|max_length[140]',
            'perk_category'  => 'required|max_length[50]',
            'monetary_value' => 'required|numeric|greater_than_equal_to[0]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->hrmsModel->addPerk($staffUserId, [
            'perk_name'      => $this->request->getPost('perk_name'),
            'perk_category'  => $this->request->getPost('perk_category'),
            'monetary_value' => $this->request->getPost('monetary_value'),
            'notes'          => $this->request->getPost('notes'),
            'status'         => 'active',
        ], (int) $this->session->get('user_id'));

        $this->setFlash('success', 'Staff perk granted.');

        return redirect()->to(site_url('admin/hrms/staff/' . $staffUserId));
    }

    /**
     * FUNCTION: togglePerk()
     *
     * PURPOSE:
     * Updates perk claim status (`active` / `unlocked` -> `claimed`).
     */
    public function togglePerk(int $perkId, int $staffUserId): RedirectResponse
    {
        $status = (string) ($this->request->getPost('status') ?: 'claimed');
        $this->hrmsModel->updatePerkStatus($perkId, $status);
        $this->setFlash('success', 'Perk status updated to ' . ucfirst($status) . '.');

        return redirect()->to(site_url('admin/hrms/staff/' . $staffUserId));
    }

    /**
     * FUNCTION: syncStaff()
     *
     * PURPOSE:
     * Runs automatic sales commission backfill & target evaluation for one staff member.
     */
    public function syncStaff(int $staffUserId): RedirectResponse
    {
        $achieved = $this->hrmsModel->syncAllSalesAndTargetsForStaff($staffUserId, (int) $this->session->get('user_id'));
        $this->setFlash('success', 'Synchronized live sales & targets (' . $achieved . ' target bonus(es) unlocked).');

        return redirect()->to(site_url('admin/hrms/staff/' . $staffUserId));
    }

    /**
     * FUNCTION: generatePayroll()
     *
     * PURPOSE:
     * Automatically generates or refreshes monthly salary slips for one staff or all staff.
     */
    public function generatePayroll(): RedirectResponse
    {
        $monthYear   = trim((string) ($this->request->getPost('month_year') ?: date('Y-m')));
        $staffUserId = (int) ($this->request->getPost('staff_user_id') ?: 0);
        $actorId     = (int) $this->session->get('user_id');

        if (! preg_match('/^\d{4}-\d{2}$/', $monthYear)) {
            $this->setFlash('error', 'Choose a valid payroll month (YYYY-MM).');

            return redirect()->back();
        }

        if ($staffUserId > 0) {
            $this->hrmsModel->syncAllSalesAndTargetsForStaff($staffUserId, $actorId);
            $slip = $this->hrmsModel->generateSalarySlip($staffUserId, $monthYear, $actorId);
            $this->setFlash($slip ? 'success' : 'error', $slip ? 'Generated salary slip ' . $slip['slip_number'] . '.' : 'Could not generate salary slip.');

            return redirect()->to(site_url('admin/hrms/staff/' . $staffUserId));
        }

        $count = $this->hrmsModel->generateMonthlyPayrollAll($monthYear, $actorId);
        $this->setFlash('success', 'Auto-synced sales & generated monthly salary slips for ' . $count . ' staff member(s) (' . $monthYear . ').');

        return redirect()->to(site_url('admin/hrms?month=' . $monthYear));
    }

    /**
     * FUNCTION: paySalarySlip()
     *
     * PURPOSE:
     * Marks a generated salary slip paid and posts the payout settlement into the ledger.
     */
    public function paySalarySlip(int $slipId): RedirectResponse
    {
        $slip = $this->hrmsModel->getSalarySlipDetail($slipId);
        if (! $slip) {
            throw PageNotFoundException::forPageNotFound('Salary slip not found.');
        }

        $mode = trim((string) ($this->request->getPost('payment_mode') ?: 'bank_transfer'));
        $ref  = trim((string) ($this->request->getPost('payment_reference') ?: 'NEFT-' . date('Ymd')));

        $ok = $this->hrmsModel->markSalarySlipPaid($slipId, $mode, $ref, (int) $this->session->get('user_id'));
        $this->setFlash($ok ? 'success' : 'error', $ok ? 'Salary slip ' . $slip['slip_number'] . ' marked Paid & settled on ledger.' : 'Salary slip is already paid.');

        return redirect()->to(site_url('admin/hrms/salary-slip/' . $slipId));
    }

    /**
     * FUNCTION: salarySlip()
     *
     * PURPOSE:
     * Displays an official printable OptiVista monthly Salary Slip.
     */
    public function salarySlip(int $slipId): string
    {
        $slip = $this->hrmsModel->getSalarySlipDetail($slipId);
        if (! $slip) {
            throw PageNotFoundException::forPageNotFound('Salary slip not found.');
        }

        return $this->renderView('admin/hrms/salary_slip', [
            'pageTitle'    => 'Salary Slip ' . $slip['slip_number'] . ' — OptiVista',
            'panelHeading' => 'Monthly Salary Slip',
            'slip'         => $slip,
            'isStaffView'  => false,
            'activeRoute'  => 'admin/hrms',
        ]);
    }

    /**
     * FUNCTION: salesSlip()
     *
     * PURPOSE:
     * Displays a printable itemized Staff Sales & Commission Statement Slip.
     */
    public function salesSlip(int $staffUserId): string
    {
        $monthYear = trim((string) $this->request->getGet('month'));
        $statement = $this->hrmsModel->getSalesSlipStatement($staffUserId, $monthYear ?: null);

        if ($statement['staff'] === null) {
            throw PageNotFoundException::forPageNotFound('Staff member not found.');
        }

        return $this->renderView('admin/hrms/sales_slip', [
            'pageTitle'    => 'Sales Slip: ' . $statement['staff']['full_name'] . ' — OptiVista',
            'panelHeading' => 'Staff Sales & Commission Statement',
            'statement'    => $statement,
            'isStaffView'  => false,
            'activeRoute'  => 'admin/hrms',
        ]);
    }

    /**
     * FUNCTION: updateTarget()
     *
     * PURPOSE:
     * Updates an existing staff sales target goal, bonus, dates, and perk reward.
     */
    public function updateTarget(int $targetId): RedirectResponse
    {
        $rules = [
            'title'                  => 'required|min_length[3]|max_length[160]',
            'start_date'             => 'required|valid_date[Y-m-d]',
            'end_date'               => 'required|valid_date[Y-m-d]',
            'target_sales_amount'    => 'required|numeric|greater_than_equal_to[0]',
            'target_units_count'     => 'required|is_natural',
            'incentive_bonus_amount' => 'required|numeric|greater_than_equal_to[0]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $staffUserId = $this->hrmsModel->updateTarget($targetId, [
            'title'                  => $this->request->getPost('title'),
            'start_date'             => $this->request->getPost('start_date'),
            'end_date'               => $this->request->getPost('end_date'),
            'target_sales_amount'    => $this->request->getPost('target_sales_amount'),
            'target_units_count'     => $this->request->getPost('target_units_count'),
            'incentive_bonus_amount' => $this->request->getPost('incentive_bonus_amount'),
            'perk_reward'            => $this->request->getPost('perk_reward'),
        ]);

        if ($staffUserId === null) {
            throw PageNotFoundException::forPageNotFound('Target not found.');
        }

        $this->hrmsModel->syncAllSalesAndTargetsForStaff($staffUserId, (int) $this->session->get('user_id'));
        $this->setFlash('success', 'Sales target updated & synced.');

        return redirect()->to(site_url('admin/hrms/staff/' . $staffUserId));
    }

    /**
     * FUNCTION: revokeTarget()
     *
     * PURPOSE:
     * Revokes or re-activates a staff sales target cleanly.
     */
    public function revokeTarget(int $targetId): RedirectResponse
    {
        $res = $this->hrmsModel->toggleTargetRevoke($targetId);
        if ($res === null) {
            throw PageNotFoundException::forPageNotFound('Target not found.');
        }

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'hrms_target_' . $res['status'],
            'staff_target',
            $targetId,
            'Target status changed to ' . $res['status'],
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('info', $res['status'] === 'revoked' ? 'Sales target revoked.' : 'Sales target re-activated.');

        return redirect()->to(site_url('admin/hrms/staff/' . $res['staff_user_id']));
    }

    /**
     * FUNCTION: deleteTarget()
     *
     * PURPOSE:
     * Removes a staff sales target assignment permanently.
     */
    public function deleteTarget(int $targetId): RedirectResponse
    {
        $staffUserId = $this->hrmsModel->deleteTarget($targetId);
        if ($staffUserId === null) {
            throw PageNotFoundException::forPageNotFound('Target not found.');
        }

        $this->setFlash('info', 'Sales target deleted.');

        return redirect()->to(site_url('admin/hrms/staff/' . $staffUserId));
    }

    /**
     * FUNCTION: deleteDocument()
     *
     * PURPOSE:
     * Removes a staff KYC/HR document from both the private vault and database.
     */
    public function deleteDocument(int $docId): RedirectResponse
    {
        $staffUserId = $this->hrmsModel->deleteDocument($docId);
        if ($staffUserId === null) {
            throw PageNotFoundException::forPageNotFound('Document not found.');
        }

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'hrms_document_deleted',
            'staff_document',
            $docId,
            'Removed staff document #' . $docId,
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('info', 'Staff document deleted.');

        return redirect()->to(site_url('admin/hrms/staff/' . $staffUserId));
    }

    /**
     * FUNCTION: deletePerk()
     *
     * PURPOSE:
     * Removes a staff perk record permanently.
     */
    public function deletePerk(int $perkId, int $staffUserId): RedirectResponse
    {
        $this->hrmsModel->deletePerk($perkId);
        $this->setFlash('info', 'Staff perk deleted.');

        return redirect()->to(site_url('admin/hrms/staff/' . $staffUserId));
    }

    /**
     * FUNCTION: reverseLedger()
     *
     * PURPOSE:
     * Reverses an earlier staff ledger transaction via an auditable offsetting entry.
     */
    public function reverseLedger(int $entryId): RedirectResponse
    {
        $staffUserId = $this->hrmsModel->reverseLedgerEntry($entryId, (int) $this->session->get('user_id'));
        if ($staffUserId === null) {
            throw PageNotFoundException::forPageNotFound('Ledger entry not found.');
        }

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'hrms_ledger_reversed',
            'staff_ledger',
            $entryId,
            'Reversed ledger entry #' . $entryId,
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('info', 'Offsetting reversal entry posted on staff ledger.');

        return redirect()->to(site_url('admin/hrms/staff/' . $staffUserId));
    }

    /**
     * FUNCTION: deleteSalarySlip()
     *
     * PURPOSE:
     * Deletes an unpaid draft salary slip while blocking deletion of settled payroll slips.
     */
    public function deleteSalarySlip(int $slipId): RedirectResponse
    {
        $res         = $this->hrmsModel->deleteDraftSalarySlip($slipId);
        $staffUserId = (int) ($res['staff_user_id'] ?? 0);

        $this->setFlash($res['ok'] ? 'info' : 'error', $res['message']);

        return redirect()->to($staffUserId > 0 ? site_url('admin/hrms/staff/' . $staffUserId) : site_url('admin/hrms'));
    }
}
