<?php

/**
 * FILE: LostSalesModel.php
 *
 * PURPOSE:
 * Powers Optical Stop's Intelligent Lost-Sales Recovery System, Customer Retention
 * Dashboard analytics, WhatsApp Business follow-up readiness, and automated
 * birthday/lens-care reminder dispatching.
 *
 * RESPONSIBILITIES:
 * 1. Aggregate pending enquiries, recovered sales, lost sales, and recovery rates.
 * 2. Sync walk-in enquiries into `lost_sales_records` with estimated liked-frame value.
 * 3. Record recovery conversions or closed-lost dispositions.
 * 4. Compute Customer Retention cohorts (repeat buyers, inactive buyers, birthday month).
 * 5. Prepare consent-verified WhatsApp Business follow-up payloads cleanly.
 *
 * CONNECTED MODEL:
 * EnquiryModel.php, FollowupModel.php, ServiceModel.php
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;

/**
 * Lost-sales recovery and customer retention analytics model.
 */
class LostSalesModel extends Model
{
    protected $table            = 'lost_sales_records';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'enquiry_id',
        'customer_id',
        'estimated_value',
        'recovery_status',
        'recovered_order_id',
        'recovered_amount',
        'whatsapp_ready_message',
        'recorded_at',
        'updated_at',
    ];

    /**
     * FUNCTION: syncAndSummarize()
     *
     * PURPOSE:
     * Synchronizes `customer_enquiries` with `lost_sales_records` using real
     * liked-frame prices and returns complete recovery metrics and enquiry rows.
     *
     * WHY IT IS REQUIRED:
     * Ensures Owner Dashboard and Lost-Sales Recovery reports reflect live store enquiries.
     *
     * @return array<string, mixed>
     */
    public function syncAndSummarize(): array
    {
        $now       = date('Y-m-d H:i:s');
        $enquiries = (new EnquiryModel())->getEnquiriesList();
        $enqModel  = new EnquiryModel();

        $pendingCount   = 0;
        $recoveredCount = 0;
        $lostCount      = 0;
        $recoveredValue = 0.0;
        $atRiskValue    = 0.0;

        foreach ($enquiries as &$enq) {
            $eid         = (int) $enq['id'];
            $likedFrames = $enqModel->getLikedFramesForEnquiry($eid);
            $enq['liked_frames'] = $likedFrames;

            $estValue = 0.0;
            $frameNames = [];
            foreach ($likedFrames as $lf) {
                $estValue    += (float) $lf['selling_price'];
                $frameNames[] = $lf['name'];
            }
            $enq['estimated_value'] = round($estValue, 2);

            $recStatus = match ($enq['status']) {
                'converted' => 'recovered',
                'lost'      => 'lost',
                default     => 'pending',
            };

            $recoveredAmt = 0.0;
            if ($recStatus === 'recovered' && ! empty($enq['converted_order_id'])) {
                $ord = $this->db->table('orders')->select('grand_total')->where('id', (int) $enq['converted_order_id'])->get()->getRowArray();
                $recoveredAmt = $ord ? (float) $ord['grand_total'] : $estValue;
            } elseif ($recStatus === 'recovered') {
                $recoveredAmt = $estValue;
            }

            $waPreview = 'Hi ' . $enq['customer_name'] . ', thanks for visiting Optical Stop! '
                . ($frameNames !== [] ? 'Your liked frames (' . implode(', ', array_slice($frameNames, 0, 2)) . ') are reserved for a complimentary fitting. ' : '')
                . 'Reply if you would like to schedule a trial or home delivery.';

            $existing = $this->where('enquiry_id', $eid)->first();
            $payload  = [
                'enquiry_id'             => $eid,
                'customer_id'            => (int) $enq['customer_id'],
                'estimated_value'        => round($estValue, 2),
                'recovery_status'        => $recStatus,
                'recovered_order_id'     => $enq['converted_order_id'] ?: null,
                'recovered_amount'       => round($recoveredAmt, 2),
                'whatsapp_ready_message' => $waPreview,
                'updated_at'             => $now,
            ];

            if ($existing) {
                $this->update((int) $existing['id'], $payload);
            } else {
                $payload['recorded_at'] = $now;
                $this->insert($payload);
            }

            $enq['whatsapp_preview'] = $waPreview;
            $enq['recovered_amount'] = $recoveredAmt;

            if ($recStatus === 'pending') {
                $pendingCount++;
                $atRiskValue += $estValue;
            } elseif ($recStatus === 'recovered') {
                $recoveredCount++;
                $recoveredValue += $recoveredAmt;
            } else {
                $lostCount++;
            }
        }

        $totalClosed  = $recoveredCount + $lostCount;
        $recoveryRate = $totalClosed > 0 ? round(($recoveredCount / $totalClosed) * 100, 1) : 0.0;

        return [
            'enquiries'       => $enquiries,
            'pending_count'   => $pendingCount,
            'recovered_count' => $recoveredCount,
            'lost_count'      => $lostCount,
            'at_risk_value'   => round($atRiskValue, 2),
            'recovered_value' => round($recoveredValue, 2),
            'recovery_rate'   => $recoveryRate,
            'whatsapp_enabled' => filter_var(env('WHATSAPP_BUSINESS_ENABLED', false), FILTER_VALIDATE_BOOL),
        ];
    }

    /**
     * FUNCTION: markEnquiryDisposition()
     *
     * PURPOSE:
     * Updates an enquiry's recovery outcome (`converted` or `lost`), optionally
     * linking an actual customer order ID for verified recovered revenue.
     *
     * WHY IT IS REQUIRED:
     * Closes the loop between walk-in enquiries and realized sales.
     *
     * @return array{ok: bool, message: string}
     */
    public function markEnquiryDisposition(int $enquiryId, string $status, ?string $orderNumber = null): array
    {
        $enq = $this->db->table('customer_enquiries')->where('id', $enquiryId)->get()->getRowArray();
        if (! $enq) {
            return ['ok' => false, 'message' => 'Enquiry not found.'];
        }

        $convertedOrderId = null;
        if ($status === 'converted' && $orderNumber !== null && trim($orderNumber) !== '') {
            $ord = $this->db->table('orders')
                ->where('order_number', trim($orderNumber))
                ->where('customer_id', (int) $enq['customer_id'])
                ->get()
                ->getRowArray();

            if (! $ord) {
                return ['ok' => false, 'message' => 'Order number "' . trim($orderNumber) . '" was not found for this customer.'];
            }
            $convertedOrderId = (int) $ord['id'];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('customer_enquiries')->where('id', $enquiryId)->update([
            'status'             => $status,
            'converted_order_id' => $convertedOrderId,
            'updated_at'         => $now,
        ]);

        $followupOutcome = $status === 'converted' ? 'converted_to_sale' : 'closed_lost';
        $this->db->table('customer_followups')
            ->where('enquiry_id', $enquiryId)
            ->where('outcome', 'pending')
            ->update(['outcome' => $followupOutcome, 'completed_at' => $now, 'updated_at' => $now]);

        $this->syncAndSummarize();

        return ['ok' => true, 'message' => 'Enquiry marked as ' . ucfirst($status) . '.'];
    }

    /**
     * FUNCTION: getRetentionMetrics()
     *
     * PURPOSE:
     * Computes real customer retention cohorts: repeat buyers (2+ orders),
     * inactive customers (no order in 90+ days), birthday-month customers,
     * and scheduled lens-care reminders due within 14 days.
     *
     * WHY IT IS REQUIRED:
     * Powers the Customer Retention Dashboard with factual customer engagement data.
     *
     * @return array<string, mixed>
     */
    public function getRetentionMetrics(): array
    {
        $customers = $this->db->table('customers c')
            ->select(
                'c.id, c.customer_code, c.date_of_birth, c.whatsapp_consent, '
                . 'u.full_name, u.email, u.phone, '
                . "COUNT(CASE WHEN o.order_status NOT IN ('cancelled','returned') THEN o.id END) AS order_count, "
                . 'MAX(o.created_at) AS last_order_at'
            )
            ->join('users u', 'u.id = c.user_id')
            ->join('orders o', 'o.customer_id = c.id AND o.deleted_at IS NULL', 'left')
            ->where('c.deleted_at IS NULL', null, false)
            ->groupBy('c.id')
            ->get()
            ->getResultArray();

        $repeatCustomers   = [];
        $inactiveCustomers = [];
        $birthdayCustomers = [];
        $cutoff90          = strtotime('-90 days');
        $currentMonth      = date('m');
        $currentYear       = (int) date('Y');

        foreach ($customers as $cust) {
            $orderCount = (int) $cust['order_count'];
            if ($orderCount >= 2) {
                $repeatCustomers[] = $cust;
            }

            $lastOrderTs = ! empty($cust['last_order_at']) ? strtotime((string) $cust['last_order_at']) : null;
            if ($lastOrderTs === null || $lastOrderTs < $cutoff90) {
                $inactiveCustomers[] = $cust;
            }

            if (! empty($cust['date_of_birth']) && date('m', strtotime((string) $cust['date_of_birth'])) === $currentMonth) {
                $claimed = $this->db->table('birthday_rewards')
                    ->where(['customer_id' => (int) $cust['id'], 'reward_year' => $currentYear])
                    ->countAllResults() > 0;
                $cust['birthday_claimed'] = $claimed;
                $birthdayCustomers[]      = $cust;
            }
        }

        $dueReminders = $this->db->table('lens_care_reminders lcr')
            ->select('lcr.*, c.customer_code, u.full_name AS customer_name')
            ->join('customers c', 'c.id = lcr.customer_id')
            ->join('users u', 'u.id = c.user_id')
            ->where('lcr.status', 'scheduled')
            ->where('lcr.due_date <=', date('Y-m-d', strtotime('+14 days')))
            ->orderBy('lcr.due_date', 'ASC')
            ->get()
            ->getResultArray();

        return [
            'total_customers'    => count($customers),
            'repeat_customers'   => $repeatCustomers,
            'inactive_customers' => $inactiveCustomers,
            'birthday_customers' => $birthdayCustomers,
            'due_reminders'      => $dueReminders,
        ];
    }

    /**
     * FUNCTION: dispatchDueCareAndBirthdayAlerts()
     *
     * PURPOSE:
     * Generates in-app `customer_notifications` for due lens-care reminders
     * (without sending unsolicited external messages) and marks notified reminders.
     *
     * WHY IT IS REQUIRED:
     * Automates periodic customer lens-care engagement safely inside Optical Stop.
     */
    public function dispatchDueCareAlerts(): int
    {
        $now = date('Y-m-d H:i:s');
        $due = $this->db->table('lens_care_reminders')
            ->where('status', 'scheduled')
            ->where('due_date <=', date('Y-m-d', strtotime('+14 days')))
            ->get()
            ->getResultArray();

        $sent = 0;
        foreach ($due as $rem) {
            $this->db->table('customer_notifications')->insert([
                'customer_id' => (int) $rem['customer_id'],
                'title'       => 'Lens Care Reminder: ' . $rem['title'],
                'message'     => $rem['message'],
                'category'    => 'lens_care',
                'is_read'     => 0,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
            $this->db->table('lens_care_reminders')
                ->where('id', (int) $rem['id'])
                ->update(['status' => 'notified', 'updated_at' => $now]);
            $sent++;
        }

        return $sent;
    }

    /**
     * FUNCTION: deleteEnquiry()
     *
     * PURPOSE:
     * Removes a customer walk-in enquiry and its linked follow-ups/lost-sales tracker rows.
     */
    public function deleteEnquiry(int $enquiryId): bool
    {
        $row = $this->db->table('customer_enquiries')->where('id', $enquiryId)->get()->getRowArray();
        if (! $row) {
            return false;
        }

        $this->db->table('customer_followups')->where('enquiry_id', $enquiryId)->delete();
        $this->db->table('lost_sales_records')->where('enquiry_id', $enquiryId)->delete();
        $this->db->table('customer_enquiries')->where('id', $enquiryId)->delete();

        return true;
    }
}
