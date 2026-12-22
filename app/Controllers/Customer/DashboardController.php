<?php

/**
 * FILE: DashboardController.php
 *
 * PURPOSE:
 * Renders the personalized Customer Dashboard summarizing membership status,
 * loyalty points, recent/pending orders, active offers, birthday rewards,
 * recommended frames, and upcoming lens-care reminders.
 *
 * RESPONSIBILITIES:
 * 1. Aggregate customer-owned commerce, loyalty, and reminder summaries.
 * 2. Display honest empty states when a new customer has no orders yet.
 *
 * CONNECTED MODEL:
 * CustomerModel.php, MembershipModel.php, OrderModel.php, ProductModel.php, ServiceModel.php
 *
 * LOCATION:
 * app/Controllers/Customer/
 */

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\CustomerModel;
use App\Models\MembershipModel;
use App\Models\OrderModel;
use App\Models\ServiceModel;
use App\Models\StyleDNAModel;

/**
 * Customer Panel dashboard controller.
 */
class DashboardController extends BaseController
{
    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Gathers personalized dashboard metrics for the signed-in customer.
     *
     * WHY IT IS REQUIRED:
     * Provides a unified overview of orders, loyalty, care reminders, and frame picks.
     */
    public function index(): string
    {
        $customer = $this->currentCustomerRecord();
        if ($customer === null) {
            return view('errors/html/session_expired');
        }

        $customerId      = (int) $customer['id'];
        $membershipModel = new MembershipModel();
        $orderModel      = new OrderModel();
        $serviceModel    = new ServiceModel();
        $styleDnaModel   = new StyleDNAModel();
        $customerModel   = new CustomerModel();

        $membership     = $membershipModel->ensureMembershipForCustomer($customerId);
        $birthdayReward = $membershipModel->evaluateBirthdayReward($customer, $membership);
        $allOrders      = $orderModel->getCustomerOrders($customerId, 5);
        $pendingOrders  = array_values(array_filter($allOrders, static fn (array $o): bool => in_array($o['order_status'], ['pending_approval', 'pending', 'confirmed', 'processing', 'shipped'], true)));

        return $this->renderView('customer/dashboard/index', [
            'pageTitle'      => 'Customer Dashboard — OPTICAL STOP',
            'panelHeading'   => 'My Optical Stop Dashboard',
            'customer'       => $customer,
            'membership'     => $membership,
            'birthdayReward' => $birthdayReward,
            'recentOrders'   => $allOrders,
            'pendingOrders'  => $pendingOrders,
            'activeOffers'   => $membershipModel->getActiveRewardRules(),
            'recommended'    => $styleDnaModel->getRecommendationsForCustomer($customerId, 4),
            'reminders'      => $serviceModel->getUpcomingReminders($customerId, 4),
            'notifications'  => $serviceModel->getNotifications($customerId, 5),
            'cartCount'      => count($orderModel->getCartItems($customerId)),
            'wishlistCount'  => count($customerModel->getWishlist($customerId)),
        ]);
    }
}
