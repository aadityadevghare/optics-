<?php

/**
 * FILE: InventoryController.php
 *
 * PURPOSE:
 * Manages Admin inventory monitoring, stock adjustments, damaged/returned logs,
 * optical suppliers, supplier purchase receipts, and movement history.
 *
 * RESPONSIBILITIES:
 * 1. Display live stock levels, low-stock/out-of-stock filters, and valuation (`index()`).
 * 2. Process atomic stock adjustments (`adjust()`).
 * 3. Manage optical suppliers and record incoming stock purchases (`storeSupplier()`, `recordPurchase()`).
 *
 * CONNECTED MODEL:
 * InventoryModel.php, AuditLogModel.php
 *
 * LOCATION:
 * app/Controllers/Admin/
 */

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\InventoryModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Admin inventory, supplier, and stock movement controller.
 */
class InventoryController extends BaseController
{
    private InventoryModel $inventoryModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `InventoryModel`.
     *
     * WHY IT IS REQUIRED:
     * Keeps all stock & supplier transactions inside InventoryModel.
     */
    public function __construct()
    {
        $this->inventoryModel = new InventoryModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Renders stock availability, low/out-of-stock alerts, suppliers, purchases, and movements.
     *
     * WHY IT IS REQUIRED:
     * Provides complete inventory oversight in `/admin/inventory`.
     */
    public function index(): string
    {
        $filter = trim((string) $this->request->getGet('filter'));

        return $this->renderView('admin/inventory/index', [
            'pageTitle'    => 'Inventory & Suppliers — OPTICAL STOP',
            'panelHeading' => 'Inventory, Purchases & Stock Movements',
            'summary'      => $this->inventoryModel->getStockSummary(),
            'inventory'    => $this->inventoryModel->getInventoryList($filter ?: null),
            'suppliers'    => $this->inventoryModel->getSuppliers(),
            'purchases'    => $this->inventoryModel->getRecentPurchases(15),
            'movements'    => $this->inventoryModel->getRecentMovements(20),
            'activeFilter' => $filter,
        ]);
    }

    /**
     * FUNCTION: adjust()
     *
     * PURPOSE:
     * Applies an atomic stock increase/decrease (damaged, returned, adjustment)
     * while preventing negative inventory.
     *
     * WHY IT IS REQUIRED:
     * Ensures physical stock discrepancies and damages are recorded cleanly.
     */
    public function adjust(): RedirectResponse
    {
        $rules = [
            'product_id'    => 'required|is_natural_no_zero',
            'movement_type' => 'required|in_list[adjustment_in,adjustment_out,damaged,returned]',
            'quantity'      => 'required|is_natural_no_zero',
            'notes'         => 'permit_empty|max_length[255]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $productId    = (int) $this->request->getPost('product_id');
        $movementType = (string) $this->request->getPost('movement_type');
        $qty          = (int) $this->request->getPost('quantity');
        $delta        = in_array($movementType, ['adjustment_out', 'damaged'], true) ? -$qty : $qty;
        $notes        = trim((string) $this->request->getPost('notes'));
        $actorId      = (int) $this->session->get('user_id');

        $result = $this->inventoryModel->adjustStock($productId, $movementType, $delta, $actorId, $notes);

        if ($result['ok']) {
            (new AuditLogModel())->logEvent(
                $actorId,
                'inventory_adjusted',
                'product_stock',
                $productId,
                $movementType . ' (' . ($delta > 0 ? '+' : '') . $delta . ') — ' . $notes,
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );
        }

        $this->setFlash($result['ok'] ? 'success' : 'error', $result['message']);

        return redirect()->to(site_url('admin/inventory'));
    }

    /**
     * FUNCTION: storeSupplier()
     *
     * PURPOSE:
     * Adds a new eyewear or lens supplier record.
     *
     * WHY IT IS REQUIRED:
     * Supports supplier tracking on incoming stock purchases.
     */
    public function storeSupplier(): RedirectResponse
    {
        if (! $this->validate(['name' => 'required|min_length[2]|max_length[140]'])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $this->inventoryModel->createSupplier([
            'name'           => trim((string) $this->request->getPost('name')),
            'contact_person' => trim((string) $this->request->getPost('contact_person')),
            'phone'          => trim((string) $this->request->getPost('phone')),
            'email'          => trim((string) $this->request->getPost('email')),
            'city'           => trim((string) $this->request->getPost('city')),
        ]);

        $this->setFlash('success', 'Supplier added successfully.');

        return redirect()->to(site_url('admin/inventory'));
    }

    /**
     * FUNCTION: recordPurchase()
     *
     * PURPOSE:
     * Records a supplier purchase receipt and increments stock atomically.
     *
     * WHY IT IS REQUIRED:
     * Tracks restocking dates and unit cost for valuation and Stock Deadlock ageing.
     */
    public function recordPurchase(): RedirectResponse
    {
        $rules = [
            'supplier_id' => 'required|is_natural_no_zero',
            'product_id'  => 'required|is_natural_no_zero',
            'quantity'    => 'required|is_natural_no_zero',
            'unit_cost'   => 'required|decimal|greater_than_equal_to[0]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $actorId = (int) $this->session->get('user_id');
        $result  = $this->inventoryModel->recordSupplierPurchase([
            'supplier_id' => (int) $this->request->getPost('supplier_id'),
            'product_id'  => (int) $this->request->getPost('product_id'),
            'quantity'    => (int) $this->request->getPost('quantity'),
            'unit_cost'   => (float) $this->request->getPost('unit_cost'),
            'notes'       => trim((string) $this->request->getPost('notes')),
        ], $actorId);

        $this->setFlash($result['ok'] ? 'success' : 'error', $result['message']);

        return redirect()->to(site_url('admin/inventory'));
    }

    /**
     * FUNCTION: updateSupplier()
     *
     * PURPOSE:
     * Updates an existing supplier's contact person, phone, email, and city.
     */
    public function updateSupplier(int $supplierId): RedirectResponse
    {
        if (! $this->validate(['name' => 'required|min_length[2]|max_length[140]'])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $name = trim((string) $this->request->getPost('name'));
        $this->inventoryModel->updateSupplier($supplierId, [
            'name'           => $name,
            'contact_person' => trim((string) $this->request->getPost('contact_person')),
            'phone'          => trim((string) $this->request->getPost('phone')),
            'email'          => trim((string) $this->request->getPost('email')),
            'city'           => trim((string) $this->request->getPost('city')),
        ]);

        $this->setFlash('success', 'Supplier "' . $name . '" updated.');

        return redirect()->to(site_url('admin/inventory'));
    }

    /**
     * FUNCTION: revokeSupplier()
     *
     * PURPOSE:
     * Revokes or re-activates a supplier in procurement operations.
     */
    public function revokeSupplier(int $supplierId): RedirectResponse
    {
        $next = $this->inventoryModel->toggleSupplierActive($supplierId);
        if ($next === null) {
            $this->setFlash('error', 'Supplier not found.');

            return redirect()->to(site_url('admin/inventory'));
        }

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            $next === 1 ? 'supplier_activated' : 'supplier_revoked',
            'supplier',
            $supplierId,
            'Set supplier active=' . $next,
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('info', $next === 1 ? 'Supplier re-activated.' : 'Supplier revoked.');

        return redirect()->to(site_url('admin/inventory'));
    }

    /**
     * FUNCTION: deleteSupplier()
     *
     * PURPOSE:
     * Deletes a supplier if no purchase receipts depend on it.
     */
    public function deleteSupplier(int $supplierId): RedirectResponse
    {
        $res = $this->inventoryModel->deleteSupplier($supplierId);
        if ($res['ok']) {
            (new AuditLogModel())->logEvent(
                (int) $this->session->get('user_id'),
                'supplier_deleted',
                'supplier',
                $supplierId,
                $res['message'],
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );
        }

        $this->setFlash($res['ok'] ? 'info' : 'error', $res['message']);

        return redirect()->to(site_url('admin/inventory'));
    }
}
