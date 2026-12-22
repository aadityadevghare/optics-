<?php

/**
 * FILE: MembershipController.php
 *
 * PURPOSE:
 * Manages the Customer Membership Card, tier benefits, birthday reward claims,
 * and referral invitations.
 *
 * RESPONSIBILITIES:
 * 1. Display the Digital Membership Card (`OS-MEM-XXXX`) and active tier rules.
 * 2. Process birthday reward claims with duplicate-claim prevention.
 * 3. Record referral invitations sent by the customer.
 *
 * CONNECTED MODEL:
 * MembershipModel.php
 *
 * LOCATION:
 * app/Controllers/Customer/
 */

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\MembershipModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Customer membership, offers, referrals, and birthday reward controller.
 */
class MembershipController extends BaseController
{
    private MembershipModel $membershipModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `MembershipModel`.
     *
     * WHY IT IS REQUIRED:
     * Centralizes membership and birthday reward logic in MembershipModel.
     */
    public function __construct()
    {
        $this->membershipModel = new MembershipModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Renders the Customer Membership Card, tier benefits, birthday status, and referrals.
     *
     * WHY IT IS REQUIRED:
     * Gives customers full visibility into membership discounts and referral perks.
     */
    public function index(): string
    {
        $customer   = $this->currentCustomerRecord();
        $customerId = (int) $customer['id'];
        $membership = $this->membershipModel->ensureMembershipForCustomer($customerId);

        return $this->renderView('customer/membership/index', [
            'pageTitle'      => 'My Membership & Offers — OPTICAL STOP',
            'panelHeading'   => 'Optical Stop Membership',
            'customer'       => $customer,
            'membership'     => $membership,
            'rewardRules'    => $this->membershipModel->getActiveRewardRules(),
            'birthdayReward' => $this->membershipModel->evaluateBirthdayReward($customer, $membership),
            'referrals'      => $this->membershipModel->getReferrals($customerId),
        ]);
    }

    /**
     * FUNCTION: claimBirthday()
     *
     * PURPOSE:
     * Processes a birthday bonus points claim via `MembershipModel::claimBirthdayReward()`.
     *
     * WHY IT IS REQUIRED:
     * Enforces birth-month and single-claim-per-year validation on the server.
     */
    public function claimBirthday(): RedirectResponse
    {
        $customer = $this->currentCustomerRecord();
        $result   = $this->membershipModel->claimBirthdayReward($customer);

        $this->setFlash($result['ok'] ? 'success' : 'error', $result['message']);

        return redirect()->to(site_url('customer/membership'));
    }

    /**
     * FUNCTION: inviteReferral()
     *
     * PURPOSE:
     * Validates and records a friend referral email invitation.
     *
     * WHY IT IS REQUIRED:
     * Supports the Optical Stop referral programme without duplicate invites.
     */
    public function inviteReferral(): RedirectResponse
    {
        if (! $this->validate(['referred_email' => 'required|valid_email|max_length[160]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $customer = $this->currentCustomerRecord();
        $email    = strtolower(trim((string) $this->request->getPost('referred_email')));

        if ($email === strtolower((string) $customer['email'])) {
            $this->setFlash('error', 'You cannot refer your own email address.');

            return redirect()->back();
        }

        $result = $this->membershipModel->createReferralInvite((int) $customer['id'], $email);
        $this->setFlash($result['ok'] ? 'success' : 'error', $result['message']);

        return redirect()->to(site_url('customer/membership'));
    }
}
