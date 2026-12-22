<?php

/**
 * FILE: LoyaltyController.php
 *
 * PURPOSE:
 * Displays the customer's Loyalty Points Wallet, points earned/redeemed totals,
 * and immutable reward transaction history.
 *
 * RESPONSIBILITIES:
 * 1. Load active membership wallet balance and tier earning rate.
 * 2. Display `loyalty_transactions` ledger and `reward_redemptions` history.
 *
 * CONNECTED MODEL:
 * LoyaltyModel.php, MembershipModel.php
 *
 * LOCATION:
 * app/Controllers/Customer/
 */

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\LoyaltyModel;
use App\Models\MembershipModel;

/**
 * Customer loyalty wallet controller.
 */
class LoyaltyController extends BaseController
{
    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Renders the Loyalty Points Wallet and transaction history.
     *
     * WHY IT IS REQUIRED:
     * Gives customers transparent tracking of earned and redeemed points.
     */
    public function index(): string
    {
        $customer     = $this->currentCustomerRecord();
        $customerId   = (int) $customer['id'];
        $membership   = (new MembershipModel())->ensureMembershipForCustomer($customerId);
        $loyaltyModel = new LoyaltyModel();
        $transactions = $loyaltyModel->getTransactions($customerId);

        $earnedTotal   = 0;
        $redeemedTotal = 0;
        foreach ($transactions as $txn) {
            if ((int) $txn['points'] >= 0) {
                $earnedTotal += (int) $txn['points'];
            } else {
                $redeemedTotal += abs((int) $txn['points']);
            }
        }

        return $this->renderView('customer/membership/loyalty', [
            'pageTitle'     => 'Loyalty Points Wallet — OPTICAL STOP',
            'panelHeading'  => 'Loyalty Points Wallet',
            'membership'    => $membership,
            'earnedTotal'   => $earnedTotal,
            'redeemedTotal' => $redeemedTotal,
            'transactions'  => $transactions,
            'redemptions'   => $loyaltyModel->getRedemptions($customerId),
        ]);
    }
}
