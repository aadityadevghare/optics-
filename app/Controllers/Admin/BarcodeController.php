<?php

/**
 * FILE: BarcodeController.php
 *
 * PURPOSE:
 * Manages Admin barcode generation, product-barcode mapping, USB HID keyboard
 * barcode scanning lookup, and barcode-driven stock updates.
 *
 * RESPONSIBILITIES:
 * 1. List and search all barcode records (`index()`).
 * 2. Look up product details instantly from a USB barcode input (`?code=...`).
 * 3. Generate or assign custom barcode IDs (`assign()`).
 * 4. Adjust inventory directly via scanned barcode (`adjustByScan()`).
 *
 * CONNECTED MODEL:
 * BarcodeModel.php, ProductModel.php
 *
 * LOCATION:
 * app/Controllers/Admin/
 */

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\BarcodeModel;
use App\Models\ProductModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Admin barcode registry and USB scanner controller.
 */
class BarcodeController extends BaseController
{
    private BarcodeModel $barcodeModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `BarcodeModel`.
     *
     * WHY IT IS REQUIRED:
     * Connects barcode lookup and stock update endpoints to BarcodeModel.
     */
    public function __construct()
    {
        $this->barcodeModel = new BarcodeModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Renders the barcode lookup scanner box, assignment form, and barcode registry.
     *
     * WHY IT IS REQUIRED:
     * Supports USB keyboard-emulating barcode scanners in pure HTML/PHP without JS.
     */
    public function index(): string
    {
        $scanCode    = trim((string) $this->request->getGet('code'));
        $scannedItem = $scanCode !== '' ? $this->barcodeModel->findProductByBarcode($scanCode) : null;

        return $this->renderView('admin/barcode/index', [
            'pageTitle'    => 'Barcode Management — OPTICAL STOP',
            'panelHeading' => 'Barcode Registry & USB Scanner Lookup',
            'scanCode'     => $scanCode,
            'scannedItem'  => $scannedItem,
            'barcodes'     => $this->barcodeModel->getAllWithProducts($scanCode),
            'products'     => (new ProductModel())->getAdminProductList(),
        ]);
    }

    /**
     * FUNCTION: assign()
     *
     * PURPOSE:
     * Generates or maps a unique barcode ID to a selected product.
     *
     * WHY IT IS REQUIRED:
     * Allows Admins to label frames with unique scannable identifiers.
     */
    public function assign(): RedirectResponse
    {
        if (! $this->validate(['product_id' => 'required|is_natural_no_zero'])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $productId    = (int) $this->request->getPost('product_id');
        $customCode   = trim((string) $this->request->getPost('barcode_value'));
        $barcodeType  = (string) ($this->request->getPost('barcode_type') ?: 'CODE128');

        $result = $this->barcodeModel->assignBarcode($productId, $customCode !== '' ? $customCode : null, $barcodeType);
        $this->setFlash($result['ok'] ? 'success' : 'error', $result['message']);

        return redirect()->to(site_url('admin/barcodes'));
    }

    /**
     * FUNCTION: adjustByScan()
     *
     * PURPOSE:
     * Updates product stock by scanning/entering a barcode ID and delta quantity.
     *
     * WHY IT IS REQUIRED:
     * Speeds up stock receiving and counter adjustments via USB barcode scanners.
     */
    public function adjustByScan(): RedirectResponse
    {
        $rules = [
            'barcode_value' => 'required|min_length[3]|max_length[64]',
            'direction'     => 'required|in_list[in,out]',
            'quantity'      => 'required|is_natural_no_zero',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $code      = trim((string) $this->request->getPost('barcode_value'));
        $direction = (string) $this->request->getPost('direction');
        $qty       = (int) $this->request->getPost('quantity');
        $delta     = $direction === 'out' ? -$qty : $qty;
        $movType   = $direction === 'out' ? 'adjustment_out' : 'adjustment_in';

        $res = $this->barcodeModel->adjustStockByBarcode(
            $code,
            $delta,
            $movType,
            (int) $this->session->get('user_id'),
            trim((string) $this->request->getPost('notes'))
        );

        $this->setFlash($res['ok'] ? 'success' : 'error', $res['message']);

        return redirect()->to(site_url('admin/barcodes?code=' . urlencode($code)));
    }

    /**
     * FUNCTION: update()
     *
     * PURPOSE:
     * Updates a barcode value, format type, or mapped product cleanly.
     */
    public function update(int $barcodeId): RedirectResponse
    {
        $row = $this->barcodeModel->find($barcodeId);
        if (! $row) {
            $this->setFlash('error', 'Barcode record not found.');

            return redirect()->to(site_url('admin/barcodes'));
        }

        $code = strtoupper(trim((string) $this->request->getPost('barcode_value')));
        $type = (string) ($this->request->getPost('barcode_type') ?: $row['barcode_type']);
        if ($code === '' || strlen($code) < 3 || strlen($code) > 64) {
            $this->setFlash('error', 'Barcode value must be 3–64 characters.');

            return redirect()->to(site_url('admin/barcodes'));
        }

        $duplicate = $this->barcodeModel
            ->where('barcode_value', $code)
            ->where('id !=', $barcodeId)
            ->countAllResults();
        if ($duplicate > 0) {
            $this->setFlash('error', 'Barcode "' . $code . '" is already assigned.');

            return redirect()->to(site_url('admin/barcodes'));
        }

        $productId = (int) ($this->request->getPost('product_id') ?: $row['product_id']);
        $this->barcodeModel->update($barcodeId, [
            'product_id'    => $productId,
            'barcode_value' => $code,
            'barcode_type'  => $type,
        ]);

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'barcode_updated',
            'product_barcode',
            $barcodeId,
            'Updated barcode to ' . $code . ' (Product #' . $productId . ')',
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', 'Barcode ' . $code . ' updated.');

        return redirect()->to(site_url('admin/barcodes'));
    }

    /**
     * FUNCTION: revoke()
     *
     * PURPOSE:
     * Revokes or re-activates a barcode so revoked labels cannot be scanned at POS.
     */
    public function revoke(int $barcodeId): RedirectResponse
    {
        $row = $this->barcodeModel->find($barcodeId);
        if (! $row) {
            $this->setFlash('error', 'Barcode record not found.');

            return redirect()->to(site_url('admin/barcodes'));
        }

        $next = ((int) ($row['is_active'] ?? 1) === 1) ? 0 : 1;
        $this->barcodeModel->update($barcodeId, ['is_active' => $next]);

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            $next === 1 ? 'barcode_activated' : 'barcode_revoked',
            'product_barcode',
            $barcodeId,
            'Barcode ' . $row['barcode_value'] . ' active=' . $next,
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('info', $next === 1 ? 'Barcode re-activated.' : 'Barcode "' . $row['barcode_value'] . '" revoked.');

        return redirect()->to(site_url('admin/barcodes'));
    }

    /**
     * FUNCTION: delete()
     *
     * PURPOSE:
     * Permanently deletes an unused or duplicate barcode label from the registry.
     */
    public function delete(int $barcodeId): RedirectResponse
    {
        $row = $this->barcodeModel->find($barcodeId);
        if ($row) {
            $this->barcodeModel->delete($barcodeId);
            (new AuditLogModel())->logEvent(
                (int) $this->session->get('user_id'),
                'barcode_deleted',
                'product_barcode',
                $barcodeId,
                'Deleted barcode ' . $row['barcode_value'],
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );
            $this->setFlash('info', 'Barcode "' . $row['barcode_value'] . '" trashed.');
        }

        return redirect()->to(site_url('admin/barcodes'));
    }
}
