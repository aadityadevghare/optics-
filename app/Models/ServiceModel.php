<?php

/**
 * FILE: ServiceModel.php
 *
 * PURPOSE:
 * Manages customer repair/service tickets (`service_requests`), product warranties
 * (`warranty_records`), lens-care reminders (`lens_care_reminders`), and
 * customer notifications (`customer_notifications`).
 *
 * RESPONSIBILITIES:
 * 1. Create and list customer service/repair requests.
 * 2. Retrieve active warranty records owned by a customer.
 * 3. Fetch upcoming lens care reminders and notifications with read-state updates.
 *
 * CONNECTED MODEL:
 * CustomerModel.php, OrderModel.php
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;

/**
 * Customer service, repair, warranty, and reminder model.
 */
class ServiceModel extends Model
{
    protected $table            = 'service_requests';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'ticket_number',
        'customer_id',
        'order_id',
        'product_id',
        'assigned_staff_id',
        'service_type',
        'issue_description',
        'status',
        'resolution_notes',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * FUNCTION: getCustomerRequests()
     *
     * PURPOSE:
     * Lists all repair/service tickets submitted by `$customerId`.
     *
     * WHY IT IS REQUIRED:
     * Powers the Customer Repair Tracking section.
     *
     * @return list<array<string, mixed>>
     */
    public function getCustomerRequests(int $customerId): array
    {
        return $this->db->table('service_requests sr')
            ->select('sr.*, o.order_number, p.name AS product_name')
            ->join('orders o', 'o.id = sr.order_id', 'left')
            ->join('products p', 'p.id = sr.product_id', 'left')
            ->where('sr.customer_id', $customerId)
            ->orderBy('sr.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: createRequest()
     *
     * PURPOSE:
     * Creates a new service/repair ticket owned by `$customerId`.
     *
     * WHY IT IS REQUIRED:
     * Lets customers log frame alignment, hinge repair, or warranty claims online.
     *
     * @param array<string, mixed> $data
     */
    public function createRequest(int $customerId, array $data): string
    {
        $ticketNumber = 'OS-SRV-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
        $this->insert([
            'ticket_number'     => $ticketNumber,
            'customer_id'       => $customerId,
            'order_id'          => ! empty($data['order_id']) ? (int) $data['order_id'] : null,
            'product_id'        => ! empty($data['product_id']) ? (int) $data['product_id'] : null,
            'service_type'      => $data['service_type'],
            'issue_description' => $data['issue_description'],
            'status'            => 'pending',
        ]);

        return $ticketNumber;
    }

    /**
     * FUNCTION: getCustomerWarranties()
     *
     * PURPOSE:
     * Fetches warranty records owned by `$customerId`.
     *
     * WHY IT IS REQUIRED:
     * Displays active coverage expiry dates and warranty codes in the Customer Panel.
     *
     * @return list<array<string, mixed>>
     */
    public function getCustomerWarranties(int $customerId): array
    {
        return $this->db->table('warranty_records wr')
            ->select('wr.*, p.name AS product_name, o.order_number')
            ->join('products p', 'p.id = wr.product_id')
            ->join('orders o', 'o.id = wr.order_id')
            ->where('wr.customer_id', $customerId)
            ->orderBy('wr.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: getUpcomingReminders()
     *
     * PURPOSE:
     * Lists scheduled lens care & adjustment reminders for `$customerId`.
     *
     * WHY IT IS REQUIRED:
     * Displays upcoming lens care reminders on Customer Dashboard and Services page.
     *
     * @return list<array<string, mixed>>
     */
    public function getUpcomingReminders(int $customerId, int $limit = 10): array
    {
        return $this->db->table('lens_care_reminders')
            ->where('customer_id', $customerId)
            ->orderBy('due_date', 'ASC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: getNotifications()
     *
     * PURPOSE:
     * Retrieves notifications addressed to `$customerId`.
     *
     * WHY IT IS REQUIRED:
     * Surfaces order confirmations, loyalty updates, and care alerts.
     *
     * @return list<array<string, mixed>>
     */
    public function getNotifications(int $customerId, int $limit = 15): array
    {
        return $this->db->table('customer_notifications')
            ->where('customer_id', $customerId)
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: markNotificationRead()
     *
     * PURPOSE:
     * Marks a notification read only if owned by `$customerId`.
     *
     * WHY IT IS REQUIRED:
     * Prevents IDOR modification of another customer's notifications.
     */
    public function markNotificationRead(int $notificationId, int $customerId): bool
    {
        $this->db->table('customer_notifications')
            ->where(['id' => $notificationId, 'customer_id' => $customerId])
            ->update(['is_read' => 1, 'updated_at' => date('Y-m-d H:i:s')]);

        return $this->db->affectedRows() > 0;
    }
}
