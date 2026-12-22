<?php

/**
 * FILE: PrescriptionController.php
 *
 * PURPOSE:
 * Manages protected optical prescriptions (`customer_prescriptions`) including
 * structured lens powers and secure document uploads stored outside `public/`.
 *
 * RESPONSIBILITIES:
 * 1. Display only the logged-in customer's prescriptions (`/customer/prescriptions`).
 * 2. Validate prescription measurements and upload PDF/JPG/PNG files safely
 *    into `writable/prescriptions/`.
 * 3. Stream prescription documents only to their verified owner (`download()`).
 * 4. Soft-delete outdated prescriptions owned by the signed-in customer.
 *
 * CONNECTED MODEL:
 * CustomerModel.php, AuditLogModel.php
 *
 * LOCATION:
 * app/Controllers/Customer/
 */

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\CustomerModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Protected customer optical prescription controller.
 */
class PrescriptionController extends BaseController
{
    private CustomerModel $customerModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `CustomerModel` for prescription CRUD.
     *
     * WHY IT IS REQUIRED:
     * Keeps prescription storage and ownership checks encapsulated in CustomerModel.
     */
    public function __construct()
    {
        $this->customerModel = new CustomerModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Displays the signed-in customer's saved eye prescriptions and add form.
     *
     * WHY IT IS REQUIRED:
     * Centralizes prescription viewing and upload inside the authenticated Customer Panel.
     */
    public function index(): string
    {
        $customer = $this->currentCustomerRecord();

        return $this->renderView('customer/prescriptions/index', [
            'pageTitle'     => 'My Prescriptions — OPTICAL STOP',
            'panelHeading'  => 'My Protected Prescriptions',
            'prescriptions' => $this->customerModel->getPrescriptions((int) $customer['id']),
        ]);
    }

    /**
     * FUNCTION: store()
     *
     * PURPOSE:
     * Validates optical power measurements and optional document upload (PDF/JPG/PNG
     * up to 2 MB), storing files in non-public `writable/prescriptions/`.
     *
     * WHY IT IS REQUIRED:
     * Prevents executable file uploads and secures sensitive health documents.
     */
    public function store(): RedirectResponse
    {
        $customer   = $this->currentCustomerRecord();
        $customerId = (int) $customer['id'];

        $rules = [
            'patient_name'      => 'required|min_length[2]|max_length[120]',
            'prescription_type' => 'required|in_list[Single Vision,Bifocal,Progressive,Reading,Contact Lens]',
            'right_sph'         => 'permit_empty|max_length[15]',
            'right_cyl'         => 'permit_empty|max_length[15]',
            'right_axis'        => 'permit_empty|max_length[15]',
            'right_add'         => 'permit_empty|max_length[15]',
            'left_sph'          => 'permit_empty|max_length[15]',
            'left_cyl'          => 'permit_empty|max_length[15]',
            'left_axis'         => 'permit_empty|max_length[15]',
            'left_add'          => 'permit_empty|max_length[15]',
            'pd_mm'             => 'permit_empty|max_length[15]',
            'prescribed_by'     => 'permit_empty|max_length[120]',
            'prescribed_date'   => 'permit_empty|valid_date[Y-m-d]',
            'expiry_date'       => 'permit_empty|valid_date[Y-m-d]',
            'document'          => 'permit_empty|max_size[document,2048]|ext_in[document,pdf,jpg,jpeg,png]|mime_in[document,application/pdf,image/jpeg,image/png]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $docPath         = null;
        $docOriginalName = null;
        $file            = $this->request->getFile('document');

        if ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $file->isValid() || $file->hasMoved()) {
                $this->setFlash('error', 'Uploaded prescription file could not be processed.');

                return redirect()->back()->withInput();
            }

            $uploadDir = WRITEPATH . 'prescriptions';
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0750, true);
            }

            $newName         = $file->getRandomName();
            $docOriginalName = $file->getClientName();
            $file->move($uploadDir, $newName);
            $docPath = $newName;
        }

        $rxId = $this->customerModel->addPrescription($customerId, [
            'patient_name'           => trim((string) $this->request->getPost('patient_name')),
            'prescription_type'      => (string) $this->request->getPost('prescription_type'),
            'right_sph'              => trim((string) $this->request->getPost('right_sph')),
            'right_cyl'              => trim((string) $this->request->getPost('right_cyl')),
            'right_axis'             => trim((string) $this->request->getPost('right_axis')),
            'right_add'              => trim((string) $this->request->getPost('right_add')),
            'left_sph'               => trim((string) $this->request->getPost('left_sph')),
            'left_cyl'               => trim((string) $this->request->getPost('left_cyl')),
            'left_axis'              => trim((string) $this->request->getPost('left_axis')),
            'left_add'               => trim((string) $this->request->getPost('left_add')),
            'pd_mm'                  => trim((string) $this->request->getPost('pd_mm')),
            'prescribed_by'          => trim((string) $this->request->getPost('prescribed_by')),
            'prescribed_date'        => $this->request->getPost('prescribed_date'),
            'expiry_date'            => $this->request->getPost('expiry_date'),
            'document_path'          => $docPath,
            'document_original_name' => $docOriginalName,
            'notes'                  => trim((string) $this->request->getPost('notes')),
        ]);

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'prescription_added',
            'customer_prescription',
            $rxId,
            'Customer added prescription record.',
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', 'Prescription saved securely to your account.');

        return redirect()->to(site_url('customer/prescriptions'));
    }

    /**
     * FUNCTION: download()
     *
     * PURPOSE:
     * Verifies prescription ownership and serves the protected upload from `writable/prescriptions/`.
     *
     * WHY IT IS REQUIRED:
     * Ensures no unauthenticated user or other customer can download private Rx files.
     */
    public function download(int $prescriptionId): DownloadResponse
    {
        $customer = $this->currentCustomerRecord();
        $rx       = $this->customerModel->findOwnedPrescription($prescriptionId, (int) $customer['id']);

        if ($rx === null || empty($rx['document_path'])) {
            throw PageNotFoundException::forPageNotFound('Prescription document not found.');
        }

        $safeFile = basename((string) $rx['document_path']);
        $fullPath = WRITEPATH . 'prescriptions' . DIRECTORY_SEPARATOR . $safeFile;
        if (! is_file($fullPath)) {
            throw PageNotFoundException::forPageNotFound('Prescription file missing from storage.');
        }

        $downloadName = $rx['document_original_name'] ?: $safeFile;

        return $this->response->download($fullPath, null)->setFileName($downloadName);
    }

    /**
     * FUNCTION: delete()
     *
     * PURPOSE:
     * Soft-deletes a prescription belonging strictly to the signed-in customer.
     *
     * WHY IT IS REQUIRED:
     * Protects against cross-customer IDOR deletion.
     */
    public function delete(int $prescriptionId): RedirectResponse
    {
        $customer = $this->currentCustomerRecord();
        $deleted  = $this->customerModel->deleteOwnedPrescription($prescriptionId, (int) $customer['id']);

        $this->setFlash($deleted ? 'info' : 'error', $deleted ? 'Prescription removed.' : 'Prescription not found.');

        return redirect()->to(site_url('customer/prescriptions'));
    }
}
