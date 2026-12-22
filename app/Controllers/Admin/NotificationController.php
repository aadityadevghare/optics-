<?php

/**
 * FILE: NotificationController.php
 *
 * PURPOSE:
 * Admin Multi-Channel Notification Center controller allowing the Store Owner to
 * review & manually dispatch post-purchase customer confirmations as well as generate
 * custom notifications across Web Portal, Email, and WhatsApp.
 *
 * RESPONSIBILITIES:
 * 1. Display channel readiness, post-purchase review queue, manual composer, and logs (`index()`).
 * 2. Generate & dispatch manual notifications across chosen channels (`send()`).
 * 3. Approve, customize, and dispatch queued post-purchase drafts (`dispatchDraft()`).
 * 4. Toggle post-purchase workflow mode between `manual` and `auto` (`updateMode()`).
 *
 * CONNECTED MODEL:
 * NotificationDispatchModel.php, CustomerModel.php, OrderModel.php
 *
 * LOCATION:
 * app/Controllers/Admin/
 */

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\CustomerModel;
use App\Models\NotificationDispatchModel;
use App\Models\OrderModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Admin multi-channel notification generation and dispatch controller.
 */
class NotificationController extends BaseController
{
    private NotificationDispatchModel $dispatchModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `NotificationDispatchModel`.
     *
     * WHY IT IS REQUIRED:
     * Connects Admin notification actions to multi-channel Web, Email, and WhatsApp dispatch logic.
     */
    public function __construct()
    {
        $this->dispatchModel = new NotificationDispatchModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Renders `/admin/notifications` with channel status, pending post-purchase drafts,
     * manual notification composer, and dispatch history.
     *
     * WHY IT IS REQUIRED:
     * Gives the Admin full control over manual and post-purchase customer notifications.
     */
    public function index(): string
    {
        $customers    = (new CustomerModel())->getAdminCustomerList();
        $recentOrders = array_slice((new OrderModel())->getAllOrdersAdmin(), 0, 20);

        return $this->renderView('admin/notifications/index', [
            'pageTitle'     => 'Notification Center — OPTICAL STOP',
            'panelHeading'  => 'Multi-Channel Notification Center (Web, Email & WhatsApp)',
            'channelConfig' => $this->dispatchModel->getChannelConfig(),
            'pendingQueue'  => $this->dispatchModel->getPendingPostPurchaseQueue(15),
            'dispatches'    => $this->dispatchModel->getRecentDispatches(25),
            'customers'     => $customers,
            'recentOrders'  => $recentOrders,
        ]);
    }

    /**
     * FUNCTION: send()
     *
     * PURPOSE:
     * Validates and dispatches an Admin-composed notification across Web, Email,
     * and/or WhatsApp.
     *
     * WHY IT IS REQUIRED:
     * Enables manual multi-channel customer outreach directly from the Admin Panel.
     */
    public function send(): RedirectResponse
    {
        $rules = [
            'customer_id' => 'required|is_natural_no_zero',
            'category'    => 'required|in_list[order,offer,care,warranty,general]',
            'title'       => 'required|min_length[3]|max_length[160]',
            'message'     => 'required|min_length[5]|max_length[2000]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $sendWeb      = $this->request->getPost('send_web') ? 1 : 0;
        $sendEmail    = $this->request->getPost('send_email') ? 1 : 0;
        $sendWhatsapp = $this->request->getPost('send_whatsapp') ? 1 : 0;

        if (($sendWeb + $sendEmail + $sendWhatsapp) === 0) {
            $this->setFlash('error', 'Select at least one notification channel (Web, Email, or WhatsApp).');

            return redirect()->back()->withInput();
        }

        $result = $this->dispatchModel->dispatchNotification([
            'customer_id'    => (int) $this->request->getPost('customer_id'),
            'order_id'       => (int) ($this->request->getPost('order_id') ?: 0),
            'category'       => (string) $this->request->getPost('category'),
            'title'          => (string) $this->request->getPost('title'),
            'message'        => (string) $this->request->getPost('message'),
            'send_web'       => $sendWeb,
            'send_email'     => $sendEmail,
            'send_whatsapp'  => $sendWhatsapp,
            'trigger_source' => 'manual_admin',
        ], (int) $this->session->get('user_id'));

        $this->setFlash($result['ok'] ? 'success' : 'error', $result['message']);

        return redirect()->to(site_url('admin/notifications'));
    }

    /**
     * FUNCTION: dispatchDraft()
     *
     * PURPOSE:
     * Dispatches a queued post-purchase notification draft after manual Admin review,
     * allowing custom message edits and channel selection.
     *
     * WHY IT IS REQUIRED:
     * Implements manual approval of post-purchase notifications before multi-channel delivery.
     */
    public function dispatchDraft(int $draftId): RedirectResponse
    {
        $draft = $this->dispatchModel->find($draftId);
        if (! $draft) {
            $this->setFlash('error', 'Queued notification draft not found.');

            return redirect()->to(site_url('admin/notifications'));
        }

        $sendWeb      = $this->request->getPost('send_web') ? 1 : 0;
        $sendEmail    = $this->request->getPost('send_email') ? 1 : 0;
        $sendWhatsapp = $this->request->getPost('send_whatsapp') ? 1 : 0;

        if (($sendWeb + $sendEmail + $sendWhatsapp) === 0) {
            $this->setFlash('error', 'Choose at least one channel (Web, Email, or WhatsApp) to dispatch.');

            return redirect()->back();
        }

        $title   = trim((string) ($this->request->getPost('title') ?: $draft['title']));
        $message = trim((string) ($this->request->getPost('message') ?: $draft['message']));

        $result = $this->dispatchModel->dispatchNotification([
            'customer_id'    => (int) $draft['customer_id'],
            'order_id'       => $draft['order_id'] ? (int) $draft['order_id'] : null,
            'category'       => (string) $draft['category'],
            'title'          => $title,
            'message'        => $message,
            'send_web'       => $sendWeb,
            'send_email'     => $sendEmail,
            'send_whatsapp'  => $sendWhatsapp,
            'trigger_source' => 'post_purchase_queue',
        ], (int) $this->session->get('user_id'), $draftId);

        $this->setFlash($result['ok'] ? 'success' : 'error', $result['message']);

        return redirect()->to(site_url('admin/notifications'));
    }

    /**
     * FUNCTION: updateMode()
     *
     * PURPOSE:
     * Switches post-purchase notification trigger behavior between `manual`
     * (queue for Admin dispatch) and `auto` (dispatch immediately on order).
     *
     * WHY IT IS REQUIRED:
     * Gives the Owner runtime control over manual vs automated post-purchase sending.
     */
    public function updateMode(): RedirectResponse
    {
        $mode = (string) $this->request->getPost('post_purchase_mode');
        if (! in_array($mode, ['manual', 'auto'], true)) {
            $this->setFlash('error', 'Invalid post-purchase mode.');

            return redirect()->to(site_url('admin/notifications'));
        }

        $this->dispatchModel->setNotificationMode($mode, (int) $this->session->get('user_id'));
        $this->setFlash('success', 'Post-purchase notification workflow set to ' . ($mode === 'auto' ? 'Automatic Send' : 'Manual Admin Review') . '.');

        return redirect()->to(site_url('admin/notifications'));
    }

    /**
     * FUNCTION: revoke()
     *
     * PURPOSE:
     * Revokes a pending draft or marks an earlier dispatch record as revoked.
     */
    public function revoke(int $dispatchId): RedirectResponse
    {
        $row = $this->dispatchModel->find($dispatchId);
        if (! $row) {
            $this->setFlash('error', 'Notification record not found.');

            return redirect()->to(site_url('admin/notifications'));
        }

        $this->dispatchModel->update($dispatchId, ['dispatch_status' => 'revoked']);
        (new AuditLogModel())->logEvent(
            (int) $this->session->get('user_id'),
            'notification_revoked',
            'notification_dispatches',
            $dispatchId,
            'Revoked notification "' . $row['title'] . '"',
            $this->request->getIPAddress(),
            $this->request->getUserAgent()->getAgentString()
        );

        $this->setFlash('info', 'Notification "' . $row['title'] . '" revoked.');

        return redirect()->to(site_url('admin/notifications'));
    }

    /**
     * FUNCTION: delete()
     *
     * PURPOSE:
     * Deletes a notification draft or history entry cleanly.
     */
    public function delete(int $dispatchId): RedirectResponse
    {
        $row = $this->dispatchModel->find($dispatchId);
        if ($row) {
            $this->dispatchModel->delete($dispatchId);
            (new AuditLogModel())->logEvent(
                (int) $this->session->get('user_id'),
                'notification_deleted',
                'notification_dispatches',
                $dispatchId,
                'Deleted notification "' . $row['title'] . '"',
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );
            $this->setFlash('info', 'Notification deleted.');
        }

        return redirect()->to(site_url('admin/notifications'));
    }
}
