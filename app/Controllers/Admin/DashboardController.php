<?php

/**
 * FILE: DashboardController.php
 *
 * PURPOSE:
 * Renders the Intelligent Owner Dashboard inside the Admin Panel using real
 * aggregated sales, customer, inventory, loyalty, staff, and security data.
 *
 * RESPONSIBILITIES:
 * 1. Fetch live revenue, daily/monthly sales, and order status counts.
 * 2. Fetch live inventory health, best sellers, slow movers, and valuation.
 * 3. Fetch customer growth, loyalty totals, staff performance, and audit logs.
 *
 * CONNECTED MODEL:
 * OrderModel.php, InventoryModel.php, CustomerModel.php, MembershipModel.php,
 * StaffModel.php, ProductModel.php, AuditLogModel.php
 *
 * LOCATION:
 * app/Controllers/Admin/
 */

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\CustomerModel;
use App\Models\DeadStockModel;
use App\Models\InventoryModel;
use App\Models\LostSalesModel;
use App\Models\MembershipModel;
use App\Models\OrderModel;
use App\Models\StaffModel;
use Config\Database;

/**
 * Admin / Owner intelligent dashboard controller.
 */
class DashboardController extends BaseController
{
    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Aggregates real business KPIs across sales, inventory, customers,
     * loyalty, staff, and audit logs for `/admin/dashboard`.
     *
     * WHY IT IS REQUIRED:
     * Gives the optical store Owner single-screen visibility into store health.
     */
    public function index(): string
    {
        $db = Database::connect();

        $orderModel    = new OrderModel();
        $salesSummary  = $orderModel->getAdminSalesSummary();
        $dailySeries   = $orderModel->getDailyRevenueSeries(14);
        $orderMix      = $orderModel->getOrderStatusBreakdown();
        $stockSummary  = (new InventoryModel())->getStockSummary();
        $customerStats = (new CustomerModel())->getCustomerGrowthStats();
        $loyaltyStats     = (new MembershipModel())->getLoyaltyStats();
        $staffPerf        = (new StaffModel())->getAllStaffWithPerformance();
        $recentLogs       = (new AuditLogModel())->getRecentLogs(8);
        $deadlockAnalysis = (new DeadStockModel())->analyzeInventory(false);
        $lostSalesSummary = (new LostSalesModel())->syncAndSummarize();

        $bestSellers = $db->table('products p')
            ->select('p.name, p.sku, p.units_sold, p.selling_price, COALESCE(ps.quantity_on_hand, 0) AS stock_qty')
            ->join('product_stock ps', 'ps.product_id = p.id', 'left')
            ->where('p.is_active', 1)
            ->where('p.deleted_at IS NULL', null, false)
            ->orderBy('p.units_sold', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        $slowMovers = $db->table('products p')
            ->select('p.name, p.sku, p.units_sold, p.cost_price, COALESCE(ps.quantity_on_hand, 0) AS stock_qty')
            ->join('product_stock ps', 'ps.product_id = p.id', 'left')
            ->where('p.is_active', 1)
            ->where('p.deleted_at IS NULL', null, false)
            ->where('COALESCE(ps.quantity_on_hand, 0) >', 0)
            ->orderBy('p.units_sold', 'ASC')
            ->orderBy('stock_qty', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        return $this->renderView('admin/dashboard/index', [
            'pageTitle'        => 'Owner Dashboard — OPTICAL STOP',
            'panelHeading'     => 'Intelligent Owner Dashboard',
            'salesSummary'     => $salesSummary,
            'dailySeries'      => $dailySeries,
            'orderMix'         => $orderMix,
            'stockSummary'     => $stockSummary,
            'customerStats'    => $customerStats,
            'loyaltyStats'     => $loyaltyStats,
            'staffPerf'        => $staffPerf,
            'bestSellers'      => $bestSellers,
            'slowMovers'       => $slowMovers,
            'recentLogs'       => $recentLogs,
            'deadlockAnalysis' => $deadlockAnalysis,
            'lostSalesSummary' => $lostSalesSummary,
        ]);
    }
}
