<?php

/**
 * FILE: AnalyticsController.php
 *
 * PURPOSE:
 * Generates real data-driven business reports across daily/monthly/yearly
 * revenue, feature-by-feature operations (Dead Stock, Lost-Sales Recovery,
 * Service/Repairs, Style DNA, Voting, Passports, Chatbot), staff performance,
 * AND complete individual customer records with verified membership credits.
 *
 * RESPONSIBILITIES:
 * 1. Aggregate actual sales, stock, customer, loyalty, staff, and feature SQL metrics.
 * 2. Produce per-customer full operational ledger rows for every individual customer.
 *
 * CONNECTED MODEL:
 * OrderModel.php, InventoryModel.php, CustomerModel.php, MembershipModel.php,
 * StaffModel.php, DeadStockModel.php, LostSalesModel.php
 *
 * LOCATION:
 * app/Controllers/Admin/
 */

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\CustomerModel;
use App\Models\DeadStockModel;
use App\Models\InventoryModel;
use App\Models\LostSalesModel;
use App\Models\MembershipModel;
use App\Models\OrderModel;
use App\Models\StaffModel;
use Config\Database;

/**
 * Admin business intelligence and reports controller.
 */
class AnalyticsController extends BaseController
{
    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Compiles comprehensive sales, product, loyalty, staff, feature-wise,
     * and individual customer ledger reports.
     *
     * WHY IT IS REQUIRED:
     * Equips the Owner with complete, transparent per-customer and per-feature analytics.
     */
    public function index(): string
    {
        $db            = Database::connect();
        $customerModel = new CustomerModel();
        $customerQuery = trim((string) $this->request->getGet('customer_q'));

        $yearStart = date('Y-01-01 00:00:00');
        $yearlyRow = $db->table('orders')
            ->select('COUNT(*) AS yearly_orders, COALESCE(SUM(grand_total), 0) AS yearly_revenue')
            ->where("order_status NOT IN ('cancelled','returned')", null, false)
            ->where('created_at >=', $yearStart)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        $categorySales = $db->table('order_items oi')
            ->select('c.name AS category_name, COALESCE(SUM(oi.quantity), 0) AS units, COALESCE(SUM(oi.line_total), 0) AS revenue')
            ->join('orders o', 'o.id = oi.order_id')
            ->join('products p', 'p.id = oi.product_id')
            ->join('categories c', 'c.id = p.category_id')
            ->where("o.order_status NOT IN ('cancelled','returned')", null, false)
            ->groupBy('c.id, c.name')
            ->orderBy('revenue', 'DESC')
            ->get()
            ->getResultArray();

        $topProducts = $db->table('products p')
            ->select('p.name, p.sku, p.units_sold, p.selling_price, COALESCE(ps.quantity_on_hand, 0) AS stock_qty')
            ->join('product_stock ps', 'ps.product_id = p.id', 'left')
            ->where('p.deleted_at IS NULL', null, false)
            ->orderBy('p.units_sold', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();

        $deadStockSummary = (new DeadStockModel())->analyzeInventory(false);
        $lostSalesSummary = (new LostSalesModel())->syncAndSummarize();

        $featureSummary = [
            'prescriptions'    => $db->table('customer_prescriptions')->countAllResults(),
            'wishlists'        => $db->table('wishlists')->countAllResults(),
            'style_dna'        => $db->table('style_profiles')->countAllResults(),
            'voting_links'     => $db->table('frame_voting_links')->countAllResults(),
            'frame_passports'  => $db->table('frame_passports')->countAllResults(),
            'service_requests' => $db->table('service_requests')->countAllResults(),
            'open_services'    => $db->table('service_requests')->whereIn('status', ['open', 'in_progress'])->countAllResults(),
            'care_reminders'   => $db->table('lens_care_reminders')->countAllResults(),
            'chatbot_chats'    => $db->table('chatbot_conversations')->countAllResults(),
            'birthday_claims'  => $db->table('birthday_rewards')->countAllResults(),
            'referrals'        => $db->table('referrals')->countAllResults(),
            'awaiting_wa'      => $db->table('orders')->where('payment_status !=', 'paid')->whereNotIn('order_status', ['cancelled', 'returned'])->countAllResults(),
        ];

        try {
            $featureSummary['eye_appointments'] = $db->table('eye_appointments')->countAllResults();
        } catch (\Throwable $e) {
            $featureSummary['eye_appointments'] = 0;
        }

        $orderModel = new OrderModel();

        return $this->renderView('admin/analytics/index', [
            'pageTitle'        => 'Reports & Analytics — OPTICAL STOP',
            'panelHeading'     => 'Business Reports & Complete Analytics',
            'salesSummary'     => $orderModel->getAdminSalesSummary(),
            'dailySeries'      => $orderModel->getDailyRevenueSeries(14),
            'orderMix'         => $orderModel->getOrderStatusBreakdown(),
            'yearlySummary'    => [
                'orders'  => (int) ($yearlyRow['yearly_orders'] ?? 0),
                'revenue' => (float) ($yearlyRow['yearly_revenue'] ?? 0),
            ],
            'stockSummary'     => (new InventoryModel())->getStockSummary(),
            'customerStats'    => $customerModel->getCustomerGrowthStats(),
            'loyaltyStats'     => (new MembershipModel())->getLoyaltyStats(),
            'staffPerf'        => (new StaffModel())->getAllStaffWithPerformance(),
            'categorySales'    => $categorySales,
            'topProducts'      => $topProducts,
            'deadStockSummary' => $deadStockSummary['summary'] ?? [],
            'lostSalesSummary' => $lostSalesSummary['summary'] ?? [],
            'featureSummary'   => $featureSummary,
            'customerLedger'   => $customerModel->getIndividualCustomerFullReport($customerQuery ?: null),
            'customerQuery'    => $customerQuery,
        ]);
    }
}
