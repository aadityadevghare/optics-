<?php

/**
 * FILE: BarcodeController.php
 *
 * PURPOSE:
 * Provides Staff barcode product lookup (USB HID keyboard scanner) and
 * quick product/stock search, gated by `staff.barcode`.
 *
 * RESPONSIBILITIES:
 * 1. Enforce `staff.barcode` permission on every action.
 * 2. Look up exact product price and stock via scanned barcode ID.
 * 3. Search products by name, SKU, or brand to check store availability.
 *
 * CONNECTED MODEL:
 * BarcodeModel.php, ProductModel.php
 *
 * LOCATION:
 * app/Controllers/Staff/
 */

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\BarcodeModel;
use App\Models\ProductModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Staff barcode lookup and stock availability controller.
 */
class BarcodeController extends BaseController
{
    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Renders USB barcode scanner input, matched item card, and stock table.
     *
     * WHY IT IS REQUIRED:
     * Gives store floor staff instant pricing and stock confirmation.
     */
    public function index(): string|ResponseInterface
    {
        if ($denied = $this->enforcePermission('staff.barcode')) {
            return $denied;
        }

        $barcodeModel = new BarcodeModel();
        $scanCode     = trim((string) $this->request->getGet('code'));
        $query        = trim((string) $this->request->getGet('q'));
        $scannedItem  = $scanCode !== '' ? $barcodeModel->findProductByBarcode($scanCode) : null;

        return $this->renderView('staff/barcode/index', [
            'pageTitle'    => 'Barcode & Stock Lookup — OPTICAL STOP',
            'panelHeading' => 'Staff Barcode & Stock Availability',
            'scanCode'     => $scanCode,
            'searchQuery'  => $query,
            'scannedItem'  => $scannedItem,
            'products'     => (new ProductModel())->getAdminProductList($query ?: $scanCode),
        ]);
    }
}
