<?php

/**
 * FILE: NotificationDispatchModel.php
 *
 * PURPOSE:
 * Orchestrates Optical Stop's Admin-controlled Multi-Channel Notification Generator
 * across Web Portal (`customer_notifications`), Email (`.env` SMTP or `mailto:` manual
 * fallback), and WhatsApp (Meta Cloud API or pre-filled `wa.me` click-to-chat).
 *
 * RESPONSIBILITIES:
 * 1. Queue post-purchase notification drafts for Admin review (or auto-dispatch if enabled).
 * 2. Dispatch notifications across selected channels (`send_web`, `send_email`, `send_whatsapp`).
 * 3. Track exact delivery statuses (`sent`, `manual_ready`, `failed`, `skipped`) without
 *    falsely claiming unavailable external API delivery.
 * 4. Read and update the Admin `post_purchase_notification_mode` setting.
 *
 * CONNECTED MODEL:
 * AuditLogModel.php
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;
use Config\Services;
use Throwable;

/**
 * Multi-channel notification generator and dispatch log model.
 */
class NotificationDispatchModel extends Model
{
    protected $table            = 'notification_dispatches';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'customer_id',
        'order_id',
        'category',
        'title',
        'message',
        'send_web',
        'send_email',
        'send_whatsapp',
        'web_status',
        'email_status',
        'whatsapp_status',
        'whatsapp_url',
        'mailto_url',
        'trigger_source',
        'dispatch_status',
        'dispatched_by',
        'dispatched_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * FUNCTION: getNotificationMode()
     *
     * PURPOSE:
     * Returns whether post-purchase multi-channel notifications require manual Admin review
     * (`manual`) or auto-send upon order completion (`auto`).
     *
     * WHY IT IS REQUIRED:
     * Gives the Admin/Owner explicit control over manual vs automated post-purchase messaging.
     */
    public function getNotificationMode(): string
    {
        $row = $this->db->table('system_settings')
            ->where('setting_key', 'post_purchase_notification_mode')
            ->get()
            ->getRowArray();

        $val = strtolower((string) ($row['setting_value'] ?? 'manual'));

        return $val === 'auto' ? 'auto' : 'manual';
    }

    /**
     * FUNCTION: setNotificationMode()
     *
     * PURPOSE:
     * Persists the Admin's chosen post-purchase notification mode (`manual` or `auto`).
     *
     * WHY IT IS REQUIRED:
     * Lets the store owner toggle manual approval vs instant post-purchase notifications anytime.
     */
    public function setNotificationMode(string $mode, int $adminUserId): void
    {
        $cleanMode = $mode === 'auto' ? 'auto' : 'manual';
        $now       = date('Y-m-d H:i:s');
        $exists    = $this->db->table('system_settings')
            ->where('setting_key', 'post_purchase_notification_mode')
            ->countAllResults();

        if ($exists > 0) {
            $this->db->table('system_settings')
                ->where('setting_key', 'post_purchase_notification_mode')
                ->update(['setting_value' => $cleanMode, 'updated_at' => $now]);
        } else {
            $this->db->table('system_settings')->insert([
                'setting_key'   => 'post_purchase_notification_mode',
                'setting_value' => $cleanMode,
                'updated_at'    => $now,
            ]);
        }

        (new AuditLogModel())->logEvent(
            $adminUserId,
            'notification_mode_updated',
            'system_settings',
            null,
            'Post-purchase notification mode set to: ' . $cleanMode
        );
    }

    /**
     * FUNCTION: getChannelConfig()
     *
     * PURPOSE:
     * Reports live gateway readiness for Web, Email SMTP, and WhatsApp Business API.
     *
     * WHY IT IS REQUIRED:
     * Displays truthful delivery capabilities in `/admin/notifications`.
     *
     * @return array<string, bool|string>
     */
    public function getChannelConfig(): array
    {
        return [
            'web_enabled'      => true,
            'email_enabled'    => filter_var(env('MAIL_ENABLED', false), FILTER_VALIDATE_BOOL),
            'whatsapp_enabled' => filter_var(env('WHATSAPP_BUSINESS_ENABLED', false), FILTER_VALIDATE_BOOL)
                && trim((string) env('WHATSAPP_PHONE_NUMBER_ID', '')) !== ''
                && trim((string) env('WHATSAPP_ACCESS_TOKEN', '')) !== '',
            'post_purchase_mode' => $this->getNotificationMode(),
        ];
    }

    /**
     * FUNCTION: queuePostPurchaseDraft()
     *
     * PURPOSE:
     * Creates a post-purchase multi-channel notification draft right after an order
     * or POS bill completes. Keeps it in `pending_review` when mode is `manual`, or
     * dispatches immediately when mode is `auto`.
     *
     * WHY IT IS REQUIRED:
     * Ensures every purchase generates a ready-to-send customer confirmation across
     * Web, Email, and WhatsApp under Admin control.
     */
    public function queuePostPurchaseDraft(
        int $customerId,
        int $orderId,
        string $orderNumber,
        string $invoiceNumber,
        float $grandTotal,
        int $pointsEarned,
        ?int $actorUserId = null
    ): int {
        $customer = $this->getCustomerContact($customerId);
        if (! $customer) {
            return 0;
        }

        $name    = (string) ($customer['full_name'] ?? 'Valued Customer');
        $title   = 'Order Confirmed: ' . $orderNumber . ' (Optical Stop)';
        $message = 'Hello ' . $name . ', thank you for shopping at Optical Stop! '
            . 'Your order ' . $orderNumber . ' (Invoice ' . $invoiceNumber . ', Total ' . format_inr($grandTotal, false) . ') is confirmed. '
            . ($pointsEarned > 0 ? 'You earned ' . $pointsEarned . ' loyalty points. ' : '')
            . 'Your Digital Frame Passport & invoice are ready in your Optical Stop account.';

        if ($this->getNotificationMode() === 'auto') {
            $res = $this->dispatchNotification([
                'customer_id'    => $customerId,
                'order_id'       => $orderId,
                'category'       => 'order',
                'title'          => $title,
                'message'        => $message,
                'send_web'       => 1,
                'send_email'     => 1,
                'send_whatsapp'  => ! empty($customer['whatsapp_consent']) ? 1 : 0,
                'trigger_source' => 'post_purchase_auto',
            ], $actorUserId ?? 0);

            return (int) ($res['dispatch_id'] ?? 0);
        }

        $waUrl     = $this->buildWhatsAppUrl((string) ($customer['phone'] ?? ''), $message);
        $mailtoUrl = $this->buildMailtoUrl((string) ($customer['email'] ?? ''), $title, $message);

        $this->insert([
            'customer_id'     => $customerId,
            'order_id'        => $orderId,
            'category'        => 'order',
            'title'           => $title,
            'message'         => $message,
            'send_web'        => 1,
            'send_email'      => 1,
            'send_whatsapp'   => 1,
            'web_status'      => 'pending',
            'email_status'    => 'pending',
            'whatsapp_status' => 'pending',
            'whatsapp_url'    => $waUrl,
            'mailto_url'      => $mailtoUrl,
            'trigger_source'  => 'post_purchase_queue',
            'dispatch_status' => 'pending_review',
        ]);

        return (int) $this->getInsertID();
    }

    /**
     * FUNCTION: dispatchNotification()
     *
     * PURPOSE:
     * Executes multi-channel delivery (Web in-app, Email SMTP / `mailto:` fallback,
     * WhatsApp Business API / `wa.me` click-to-chat) and persists dispatch logs.
     *
     * WHY IT IS REQUIRED:
     * Gives Admin a single authoritative generator for manual and queued notifications.
     *
     * @param array<string, mixed> $payload
     *
     * @return array{ok: bool, message: string, dispatch_id: int, summary: array<string, string>}
     */
    public function dispatchNotification(array $payload, int $adminUserId, ?int $existingDraftId = null): array
    {
        $customerId = (int) ($payload['customer_id'] ?? 0);
        $customer   = $this->getCustomerContact($customerId);
        if (! $customer) {
            return ['ok' => false, 'message' => 'Customer record not found.', 'dispatch_id' => 0, 'summary' => []];
        }

        $orderId      = ! empty($payload['order_id']) ? (int) $payload['order_id'] : null;
        $category     = (string) ($payload['category'] ?? 'general');
        $title        = trim((string) ($payload['title'] ?? ''));
        $message      = trim((string) ($payload['message'] ?? ''));
        $sendWeb      = ! empty($payload['send_web']) ? 1 : 0;
        $sendEmail    = ! empty($payload['send_email']) ? 1 : 0;
        $sendWhatsapp = ! empty($payload['send_whatsapp']) ? 1 : 0;
        $source       = (string) ($payload['trigger_source'] ?? 'manual_admin');
        $now          = date('Y-m-d H:i:s');

        $webStatus      = 'skipped';
        $emailStatus    = 'skipped';
        $whatsappStatus = 'skipped';

        // 1. Web Portal Notification (`customer_notifications`)
        if ($sendWeb === 1) {
            $this->db->table('customer_notifications')->insert([
                'customer_id' => $customerId,
                'title'       => $title,
                'message'     => $message,
                'category'    => $category,
                'is_read'     => 0,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
            $webStatus = 'sent';
        }

        // 2. Email Channel (CodeIgniter Email if MAIL_ENABLED=true, else mailto ready)
        $recipientEmail = trim((string) ($customer['email'] ?? ''));
        $mailtoUrl      = $this->buildMailtoUrl($recipientEmail, $title, $message);
        if ($sendEmail === 1) {
            if ($recipientEmail === '') {
                $emailStatus = 'failed';
            } elseif (filter_var(env('MAIL_ENABLED', false), FILTER_VALIDATE_BOOL)) {
                $emailStatus = $this->sendRealEmail($recipientEmail, $title, $message) ? 'sent' : 'failed';
            } else {
                $emailStatus = 'manual_ready';
            }
        }

        // 3. WhatsApp Channel (Meta Cloud API if enabled, else wa.me click-to-chat link)
        $recipientPhone = trim((string) ($customer['phone'] ?? ''));
        $waUrl          = $this->buildWhatsAppUrl($recipientPhone, $message);
        if ($sendWhatsapp === 1) {
            if ($recipientPhone === '') {
                $whatsappStatus = 'failed';
            } elseif ($this->isWhatsAppApiReady()) {
                $whatsappStatus = $this->sendWhatsAppCloudMessage($recipientPhone, $message) ? 'sent' : 'failed';
            } else {
                $whatsappStatus = 'manual_ready';
            }
        }

        $record = [
            'customer_id'     => $customerId,
            'order_id'        => $orderId,
            'category'        => $category,
            'title'           => $title,
            'message'         => $message,
            'send_web'        => $sendWeb,
            'send_email'      => $sendEmail,
            'send_whatsapp'   => $sendWhatsapp,
            'web_status'      => $webStatus,
            'email_status'    => $emailStatus,
            'whatsapp_status' => $whatsappStatus,
            'whatsapp_url'    => $waUrl,
            'mailto_url'      => $mailtoUrl,
            'trigger_source'  => $source,
            'dispatch_status' => 'dispatched',
            'dispatched_by'   => $adminUserId > 0 ? $adminUserId : null,
            'dispatched_at'   => $now,
        ];

        if ($existingDraftId !== null && $existingDraftId > 0) {
            $this->update($existingDraftId, $record);
            $dispatchId = $existingDraftId;
        } else {
            $this->insert($record);
            $dispatchId = (int) $this->getInsertID();
        }

        if ($adminUserId > 0) {
            (new AuditLogModel())->logEvent(
                $adminUserId,
                'notification_dispatched',
                'notification_dispatches',
                $dispatchId,
                sprintf('Dispatched "%s" to customer #%d [Web:%s, Email:%s, WhatsApp:%s]', $title, $customerId, $webStatus, $emailStatus, $whatsappStatus)
            );
        }

        return [
            'ok'          => true,
            'dispatch_id' => $dispatchId,
            'message'     => sprintf(
                'Notification processed — Web: %s, Email: %s, WhatsApp: %s.',
                ucfirst(str_replace('_', ' ', $webStatus)),
                ucfirst(str_replace('_', ' ', $emailStatus)),
                ucfirst(str_replace('_', ' ', $whatsappStatus))
            ),
            'summary' => [
                'web'      => $webStatus,
                'email'    => $emailStatus,
                'whatsapp' => $whatsappStatus,
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getPendingPostPurchaseQueue(int $limit = 15): array
    {
        return $this->db->table('notification_dispatches nd')
            ->select('nd.*, c.customer_code, c.whatsapp_consent, u.full_name AS customer_name, u.email AS customer_email, u.phone AS customer_phone, o.order_number, o.grand_total')
            ->join('customers c', 'c.id = nd.customer_id')
            ->join('users u', 'u.id = c.user_id')
            ->join('orders o', 'o.id = nd.order_id', 'left')
            ->where('nd.dispatch_status', 'pending_review')
            ->orderBy('nd.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getRecentDispatches(int $limit = 25): array
    {
        return $this->db->table('notification_dispatches nd')
            ->select('nd.*, c.customer_code, u.full_name AS customer_name, u.email AS customer_email, u.phone AS customer_phone, o.order_number')
            ->join('customers c', 'c.id = nd.customer_id')
            ->join('users u', 'u.id = c.user_id')
            ->join('orders o', 'o.id = nd.order_id', 'left')
            ->where('nd.dispatch_status', 'dispatched')
            ->orderBy('nd.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getCustomerContact(int $customerId): ?array
    {
        $row = $this->db->table('customers c')
            ->select('c.id, c.customer_code, c.whatsapp_consent, u.full_name, u.email, u.phone')
            ->join('users u', 'u.id = c.user_id')
            ->where('c.id', $customerId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    private function buildWhatsAppUrl(string $phone, string $message): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return null;
        }
        if (strlen($digits) === 10) {
            $digits = '91' . $digits;
        }

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }

    private function buildMailtoUrl(string $email, string $subject, string $body): ?string
    {
        if (trim($email) === '') {
            return null;
        }

        return 'mailto:' . rawurlencode($email) . '?subject=' . rawurlencode($subject) . '&body=' . rawurlencode($body);
    }

    private function sendRealEmail(string $toEmail, string $subject, string $body): bool
    {
        try {
            $email = Services::email();
            $email->setTo($toEmail);
            $email->setSubject($subject);
            $email->setMessage($body);

            return $email->send();
        } catch (Throwable $e) {
            log_message('error', '[NotificationEmail] Failed sending email: {msg}', ['msg' => $e->getMessage()]);

            return false;
        }
    }

    private function isWhatsAppApiReady(): bool
    {
        return filter_var(env('WHATSAPP_BUSINESS_ENABLED', false), FILTER_VALIDATE_BOOL)
            && trim((string) env('WHATSAPP_PHONE_NUMBER_ID', '')) !== ''
            && trim((string) env('WHATSAPP_ACCESS_TOKEN', '')) !== '';
    }

    private function sendWhatsAppCloudMessage(string $phone, string $message): bool
    {
        $digits  = preg_replace('/\D+/', '', $phone) ?? '';
        $phoneId = trim((string) env('WHATSAPP_PHONE_NUMBER_ID', ''));
        $token   = trim((string) env('WHATSAPP_ACCESS_TOKEN', ''));

        if ($digits === '' || $phoneId === '' || $token === '') {
            return false;
        }
        if (strlen($digits) === 10) {
            $digits = '91' . $digits;
        }

        try {
            $client   = Services::curlrequest(['timeout' => 10]);
            $response = $client->post('https://graph.facebook.com/v19.0/' . rawurlencode($phoneId) . '/messages', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Content-Type'  => 'application/json',
                ],
                'json' => [
                    'messaging_product' => 'whatsapp',
                    'to'                => $digits,
                    'type'              => 'text',
                    'text'              => ['body' => $message],
                ],
            ]);

            return $response->getStatusCode() >= 200 && $response->getStatusCode() < 300;
        } catch (Throwable $e) {
            log_message('error', '[NotificationWhatsApp] Cloud API send failed: {msg}', ['msg' => $e->getMessage()]);

            return false;
        }
    }
}
