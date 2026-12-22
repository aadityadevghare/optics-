<?php

/**
 * FILE: MembershipController.php
 *
 * PURPOSE:
 * Allows Admins to configure loyalty reward rules (`reward_rules`), birthday
 * and referral bonuses, and promotional discount coupons (`coupons`).
 *
 * RESPONSIBILITIES:
 * 1. Display membership tiers, loyalty summary stats, and coupons (`index()`).
 * 2. Update tier reward rules (`updateRule()`).
 * 3. Create promotional discount coupons (`storeCoupon()`).
 *
 * CONNECTED MODEL:
 * MembershipModel.php, AuditLogModel.php
 *
 * LOCATION:
 * app/Controllers/Admin/
 */

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\CustomerModel;
use App\Models\LoyaltyModel;
use App\Models\MembershipModel;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;

/**
 * Admin membership rules, birthday rewards, and coupon campaign controller.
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
     * Connects Admin reward-rule and coupon operations to MembershipModel.
     */
    public function __construct()
    {
        $this->membershipModel = new MembershipModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Renders tier rule editors, loyalty wallet aggregates, and coupon management.
     *
     * WHY IT IS REQUIRED:
     * Gives the store Owner full control over loyalty economics and promotional offers.
     */
    public function index(): string
    {
        return $this->renderView('admin/membership/index', [
            'pageTitle'    => 'Membership & Offers — OPTICAL STOP',
            'panelHeading' => 'Membership Rules, Rewards & Coupons',
            'rules'        => $this->membershipModel->getActiveRewardRules(),
            'coupons'      => $this->membershipModel->getAllCoupons(),
            'loyaltyStats' => $this->membershipModel->getLoyaltyStats(),
            'customers'    => (new CustomerModel())->getAdminCustomerList(),
            'referrals'    => $this->membershipModel->getAllReferralsAdmin(),
        ]);
    }

    /**
     * FUNCTION: updateRule()
     *
     * PURPOSE:
     * Updates points earning rate, redemption value, discount %, and birthday/referral bonuses.
     *
     * WHY IT IS REQUIRED:
     * Allows Admins to tune reward policies without touching source code.
     */
    public function updateRule(int $ruleId): RedirectResponse
    {
        $rules = [
            'points_per_100_inr'      => 'required|is_natural_no_zero',
            'point_value_inr'         => 'required|decimal|greater_than[0]',
            'min_redeem_points'       => 'required|is_natural',
            'member_discount_percent' => 'required|decimal|greater_than_equal_to[0]|less_than_equal_to[50]',
            'birthday_bonus_points'   => 'required|is_natural',
            'referral_bonus_points'   => 'required|is_natural',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $this->membershipModel->updateRewardRule($ruleId, [
            'points_per_100_inr'      => $this->request->getPost('points_per_100_inr'),
            'point_value_inr'         => $this->request->getPost('point_value_inr'),
            'min_redeem_points'       => $this->request->getPost('min_redeem_points'),
            'member_discount_percent' => $this->request->getPost('member_discount_percent'),
            'birthday_bonus_points'   => $this->request->getPost('birthday_bonus_points'),
            'referral_bonus_points'   => $this->request->getPost('referral_bonus_points'),
        ]);

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'reward_rule_updated',
            'reward_rule',
            $ruleId,
            'Updated reward rule #' . $ruleId,
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', 'Membership reward rule updated.');

        return redirect()->to(site_url('admin/membership'));
    }

    /**
     * FUNCTION: storeCoupon()
     *
     * PURPOSE:
     * Creates a new promotional discount coupon with validity dates and usage cap.
     *
     * WHY IT IS REQUIRED:
     * Lets Admins launch time-bound storewide or frame promotions.
     */
    public function storeCoupon(): RedirectResponse
    {
        $rules = [
            'code'             => 'required|min_length[3]|max_length[40]|is_unique[coupons.code]',
            'title'            => 'required|min_length[3]|max_length[120]',
            'discount_type'    => 'required|in_list[percent,fixed]',
            'discount_value'   => 'required|decimal|greater_than[0]',
            'min_order_amount' => 'required|decimal|greater_than_equal_to[0]',
            'usage_limit'      => 'required|is_natural_no_zero',
            'valid_from'       => 'required|valid_date[Y-m-d]',
            'valid_until'      => 'required|valid_date[Y-m-d]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->membershipModel->createCoupon([
            'code'             => $this->request->getPost('code'),
            'title'            => trim((string) $this->request->getPost('title')),
            'discount_type'    => $this->request->getPost('discount_type'),
            'discount_value'   => $this->request->getPost('discount_value'),
            'min_order_amount' => $this->request->getPost('min_order_amount'),
            'usage_limit'      => $this->request->getPost('usage_limit'),
            'valid_from'       => $this->request->getPost('valid_from'),
            'valid_until'      => $this->request->getPost('valid_until'),
        ]);

        $this->setFlash('success', 'Promotional coupon created.');

        return redirect()->to(site_url('admin/membership'));
    }

    /**
     * FUNCTION: creditCustomerPoints()
     *
     * PURPOSE:
     * Credits audited bonus loyalty points to a specific customer's wallet,
     * syncs tier upgrades, and notifies the customer immediately.
     *
     * WHY IT IS REQUIRED:
     * Lets Admins award service goodwill/welcome/promotional points cleanly so
     * balances and tier benefits reflect accurately in Customer Dashboard & Analytics.
     */
    public function creditCustomerPoints(): RedirectResponse
    {
        $rules = [
            'customer_id' => 'required|is_natural_no_zero',
            'points'      => 'required|is_natural_no_zero|less_than_equal_to[10000]',
            'reason'      => 'required|min_length[3]|max_length[160]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $customerId = (int) $this->request->getPost('customer_id');
        $points     = (int) $this->request->getPost('points');
        $reason     = trim((string) $this->request->getPost('reason'));
        $membership = $this->membershipModel->ensureMembershipForCustomer($customerId);

        (new LoyaltyModel())->awardPoints($customerId, (int) $membership['id'], $points, 'admin_credit', null, $reason);

        $now = date('Y-m-d H:i:s');
        Database::connect()->table('customer_notifications')->insert([
            'customer_id' => $customerId,
            'title'       => 'Loyalty Bonus Credited (+' . $points . ' pts)',
            'message'     => $reason . ' — +' . $points . ' loyalty points added to your Optical Stop wallet.',
            'category'    => 'loyalty',
            'is_read'     => 0,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'admin_loyalty_credit',
            'membership',
            (int) $membership['id'],
            'Credited ' . $points . ' pts to customer #' . $customerId . ': ' . $reason,
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('success', 'Credited +' . $points . ' loyalty points cleanly.');

        return redirect()->to(site_url('admin/membership'));
    }

    /**
     * FUNCTION: completeReferral()
     *
     * PURPOSE:
     * Verifies a pending referral invitation and credits referral bonus points once.
     *
     * WHY IT IS REQUIRED:
     * Connects referral invites to verified wallet rewards without duplicates.
     */
    public function completeReferral(int $referralId): RedirectResponse
    {
        $res = $this->membershipModel->completeReferralBonus($referralId);
        $this->setFlash($res['ok'] ? 'success' : 'error', $res['message']);

        return redirect()->to(site_url('admin/membership'));
    }

    /**
     * FUNCTION: updateCoupon()
     *
     * PURPOSE:
     * Updates an existing promotional coupon's terms and validity dates.
     */
    public function updateCoupon(int $couponId): RedirectResponse
    {
        $rules = [
            'title'            => 'required|min_length[3]|max_length[120]',
            'discount_type'    => 'required|in_list[percent,fixed]',
            'discount_value'   => 'required|decimal|greater_than[0]',
            'min_order_amount' => 'required|decimal|greater_than_equal_to[0]',
            'usage_limit'      => 'required|is_natural_no_zero',
            'valid_from'       => 'required|valid_date[Y-m-d]',
            'valid_until'      => 'required|valid_date[Y-m-d]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $this->membershipModel->updateCoupon($couponId, [
            'title'            => trim((string) $this->request->getPost('title')),
            'discount_type'    => $this->request->getPost('discount_type'),
            'discount_value'   => $this->request->getPost('discount_value'),
            'min_order_amount' => $this->request->getPost('min_order_amount'),
            'usage_limit'      => $this->request->getPost('usage_limit'),
            'valid_from'       => $this->request->getPost('valid_from'),
            'valid_until'      => $this->request->getPost('valid_until'),
        ]);

        $this->setFlash('success', 'Coupon updated.');

        return redirect()->to(site_url('admin/membership'));
    }

    /**
     * FUNCTION: revokeCoupon()
     *
     * PURPOSE:
     * Revokes or re-activates a promotional coupon immediately.
     */
    public function revokeCoupon(int $couponId): RedirectResponse
    {
        $next = $this->membershipModel->toggleCouponActive($couponId);
        if ($next === null) {
            $this->setFlash('error', 'Coupon not found.');

            return redirect()->to(site_url('admin/membership'));
        }

        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            $next === 1 ? 'coupon_activated' : 'coupon_revoked',
            'coupon',
            $couponId,
            'Set coupon active=' . $next,
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('info', $next === 1 ? 'Coupon re-activated.' : 'Coupon revoked.');

        return redirect()->to(site_url('admin/membership'));
    }

    /**
     * FUNCTION: deleteCoupon()
     *
     * PURPOSE:
     * Moves a promotional coupon to the Trash Bin (`deleted_at`).
     */
    public function deleteCoupon(int $couponId): RedirectResponse
    {
        $this->membershipModel->deleteCoupon($couponId);
        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'coupon_trashed',
            'coupon',
            $couponId,
            'Moved coupon #' . $couponId . ' to Trash Bin',
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );
        $this->setFlash('info', 'Coupon moved to Trash.');

        return redirect()->to(site_url('admin/membership'));
    }

    /**
     * FUNCTION: revokeReferral()
     *
     * PURPOSE:
     * Revokes/cancels a pending referral invitation before points are credited.
     */
    public function revokeReferral(int $referralId): RedirectResponse
    {
        $ok = $this->membershipModel->revokeReferral($referralId);
        $this->setFlash($ok ? 'info' : 'error', $ok ? 'Referral invite revoked.' : 'Completed referrals cannot be revoked.');

        return redirect()->to(site_url('admin/membership'));
    }
}
