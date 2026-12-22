<?php

/**
 * FILE: LostSalesController.php
 *
 * PURPOSE:
 * Manages the Intelligent Lost-Sales Recovery System, Customer Retention
 * Dashboard, WhatsApp Business follow-up readiness, and Care Reminder dispatch.
 *
 * RESPONSIBILITIES:
 * 1. Sync and display lost-sale vs recovered-sale metrics and walk-in enquiries (`index()`).
 * 2. Mark enquiries recovered (with optional linked order) or closed-lost (`updateDisposition()`).
 * 3. Display Customer Retention cohorts (repeat, inactive 90+ days, birth-month)
 *    and dispatch in-app lens-care reminders (`dispatchCareAlerts()`).
 *
 * CONNECTED MODEL:
 * LostSalesModel.php, AuditLogModel.php
 *
 * LOCATION:
 * app/Controllers/Admin/
 */

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\LostSalesModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Admin Lost-Sales Recovery & Customer Retention controller.
 */
class LostSalesController extends BaseController
{
    private LostSalesModel $lostSalesModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `LostSalesModel`.
     *
     * WHY IT IS REQUIRED:
     * Centralizes enquiry recovery calculations and retention analytics.
     */
    public function __construct()
    {
        $this->lostSalesModel = new LostSalesModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Renders Lost-Sales Recovery analytics, consented WhatsApp follow-up previews,
     * and the Customer Retention Dashboard.
     *
     * WHY IT IS REQUIRED:
     * Turns missed walk-in visitors into measurable recovered revenue and repeat visits.
     */
    public function index(): string
    {
        return $this->renderView('admin/lost_sales/index', [
            'pageTitle'    => 'Lost-Sales Recovery & Retention — OPTICAL STOP',
            'panelHeading' => 'Lost-Sales Recovery & Customer Retention',
            'recovery'     => $this->lostSalesModel->syncAndSummarize(),
            'retention'    => $this->lostSalesModel->getRetentionMetrics(),
        ]);
    }

    /**
     * FUNCTION: updateDisposition()
     *
     * PURPOSE:
     * Marks a walk-in enquiry as `converted` (recovered) or `lost`, optionally
     * linking the customer's realized order number.
     *
     * WHY IT IS REQUIRED:
     * Tracks actual recovered sales revenue accurately in `lost_sales_records`.
     */
    public function updateDisposition(int $enquiryId): RedirectResponse
    {
        $status      = (string) $this->request->getPost('status');
        $orderNumber = trim((string) $this->request->getPost('order_number'));

        if (! in_array($status, ['converted', 'lost'], true)) {
            $this->setFlash('error', 'Invalid disposition status.');

            return redirect()->back();
        }

        $res = $this->lostSalesModel->markEnquiryDisposition($enquiryId, $status, $orderNumber ?: null);
        if ($res['ok']) {
            (new AuditLogModel())->logEvent(
                (int) $this->session->get('user_id'),
                'lost_sale_disposition',
                'customer_enquiry',
                $enquiryId,
                $res['message'],
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );
        }

        $this->setFlash($res['ok'] ? 'success' : 'error', $res['message']);

        return redirect()->to(site_url('admin/lost-sales'));
    }

    /**
     * FUNCTION: dispatchCareAlerts()
     *
     * PURPOSE:
     * Sends in-app `customer_notifications` for upcoming due lens-care reminders.
     *
     * WHY IT IS REQUIRED:
     * Encourages repeat store visits safely without unsolicited external messaging.
     */
    public function dispatchCareAlerts(): RedirectResponse
    {
        $sent = $this->lostSalesModel->dispatchDueCareAlerts();
        $this->setFlash('info', 'Dispatched ' . $sent . ' in-app lens care reminder notification(s).');

        return redirect()->to(site_url('admin/lost-sales'));
    }

    /**
     * FUNCTION: deleteEnquiry()
     *
     * PURPOSE:
     * Removes a walk-in enquiry and its associated follow-up/lost-sale rows.
     */
    public function deleteEnquiry(int $enquiryId): RedirectResponse
    {
        $ok = $this->lostSalesModel->deleteEnquiry($enquiryId);
        if ($ok) {
            (new AuditLogModel())->logEvent(
                (int) $this->session->get('user_id'),
                'enquiry_deleted',
                'customer_enquiry',
                $enquiryId,
                'Deleted customer enquiry #' . $enquiryId,
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );
        }

        $this->setFlash($ok ? 'info' : 'error', $ok ? 'Enquiry trashed.' : 'Enquiry not found.');

        return redirect()->to(site_url('admin/lost-sales'));
    }
}
