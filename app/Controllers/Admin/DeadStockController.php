<?php

/**
 * FILE: DeadStockController.php
 *
 * PURPOSE:
 * Powers Optical Stop's Intelligent Stock Deadlock Detector and Inventory
 * Reorder Intelligence inside the Admin Panel.
 *
 * RESPONSIBILITIES:
 * 1. Run real-time inventory ageing analysis and snapshot updates (`index()`).
 * 2. Allow Admins to apply recommended promotional discounts to aged SKUs (`applyDiscount()`).
 * 3. Allow Admins to configure stock-ageing day brackets (`updateRule()`).
 *
 * CONNECTED MODEL:
 * DeadStockModel.php, ProductModel.php, AuditLogModel.php
 *
 * LOCATION:
 * app/Controllers/Admin/
 */

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\DeadStockModel;
use App\Models\ProductModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Admin Intelligent Stock Deadlock Detector controller.
 */
class DeadStockController extends BaseController
{
    private DeadStockModel $deadStockModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `DeadStockModel`.
     *
     * WHY IT IS REQUIRED:
     * Keeps ageing analysis and reorder intelligence inside DeadStockModel.
     */
    public function __construct()
    {
        $this->deadStockModel = new DeadStockModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Displays the Stock Deadlock Detector, bracket breakdown, blocked capital
     * insights, Reorder Intelligence, and configurable ageing rules.
     *
     * WHY IT IS REQUIRED:
     * Surfaces unsold capital and data-backed corrective actions for the Owner.
     */
    public function index(): string
    {
        $analysis = $this->deadStockModel->analyzeInventory(true);

        return $this->renderView('admin/dead_stock/index', [
            'pageTitle'    => 'Stock Deadlock Detector — OPTICAL STOP',
            'panelHeading' => 'Intelligent Stock Deadlock & Reorder Intelligence',
            'analysis'     => $analysis,
        ]);
    }

    /**
     * FUNCTION: applyDiscount()
     *
     * PURPOSE:
     * Applies an Admin-approved promotional discount percentage to a slow/dead
     * stock product and recalculates selling price from MRP.
     *
     * WHY IT IS REQUIRED:
     * Converts Deadlock Detector recommendations into immediate corrective pricing.
     */
    public function applyDiscount(int $productId): RedirectResponse
    {
        $pct = (int) $this->request->getPost('discount_percent');
        if ($pct < 5 || $pct > 60) {
            $this->setFlash('error', 'Promotional discount must be between 5% and 60%.');

            return redirect()->back();
        }

        $productModel = new ProductModel();
        $product      = $productModel->find($productId);
        if (! $product) {
            $this->setFlash('error', 'Product not found.');

            return redirect()->back();
        }

        $mrp      = (float) $product['mrp'];
        $newPrice = round($mrp * (1 - ($pct / 100.0)), 2);

        $productModel->update($productId, [
            'selling_price'    => $newPrice,
            'discount_percent' => $pct,
            'is_featured'      => 1,
        ]);

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'dead_stock_promo_applied',
            'product',
            $productId,
            'Applied ' . $pct . '% promo to ' . $product['sku'] . ' (new price ' . format_inr($newPrice) . ')',
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', 'Applied ' . $pct . '% promotional discount to ' . $product['name'] . ' (' . format_inr($newPrice) . ').');

        return redirect()->to(site_url('admin/dead-stock'));
    }

    /**
     * FUNCTION: updateRule()
     *
     * PURPOSE:
     * Updates day thresholds and recommended action text for an ageing bracket.
     *
     * WHY IT IS REQUIRED:
     * Lets Admins customize stock-ageing thresholds to match store turnover.
     */
    public function updateRule(int $ruleId): RedirectResponse
    {
        $rules = [
            'min_days'           => 'required|is_natural',
            'max_days'           => 'permit_empty|is_natural',
            'recommended_action' => 'required|min_length[5]|max_length[255]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $this->deadStockModel->updateAgeingRule($ruleId, [
            'min_days'           => $this->request->getPost('min_days'),
            'max_days'           => $this->request->getPost('max_days'),
            'recommended_action' => trim((string) $this->request->getPost('recommended_action')),
        ]);

        $this->setFlash('success', 'Stock ageing bracket updated.');

        return redirect()->to(site_url('admin/dead-stock'));
    }
}
