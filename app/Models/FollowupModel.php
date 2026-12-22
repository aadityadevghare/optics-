<?php

/**
 * FILE: FollowupModel.php
 *
 * PURPOSE:
 * Manages customer follow-up tasks (`customer_followups`) and outcome updates
 * that synchronize with parent enquiries.
 *
 * RESPONSIBILITIES:
 * 1. List pending and completed follow-up tasks joined with customer and enquiry data.
 * 2. Schedule new follow-up tasks for open enquiries.
 * 3. Record follow-up outcomes (`contacted`, `converted_to_sale`, `closed_lost`)
 *    and update parent `customer_enquiries` status atomically.
 *
 * CONNECTED MODEL:
 * EnquiryModel.php
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;

/**
 * Customer follow-up task and outcome model.
 */
class FollowupModel extends Model
{
    protected $table            = 'customer_followups';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'enquiry_id',
        'staff_user_id',
        'scheduled_for',
        'channel',
        'outcome',
        'notes',
        'completed_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * FUNCTION: getFollowupsList()
     *
     * PURPOSE:
     * Retrieves follow-up tasks joined with enquiry, customer, and staff names.
     *
     * WHY IT IS REQUIRED:
     * Powers Staff daily follow-up queues and Admin Lost-Sales Recovery monitoring.
     *
     * @return list<array<string, mixed>>
     */
    public function getFollowupsList(?string $outcomeFilter = null): array
    {
        $builder = $this->db->table('customer_followups cf')
            ->select(
                'cf.*, ce.enquiry_number, ce.budget_range, ce.status AS enquiry_status, '
                . 'c.customer_code, c.whatsapp_consent, u.full_name AS customer_name, u.phone AS customer_phone, '
                . 'su.full_name AS staff_name'
            )
            ->join('customer_enquiries ce', 'ce.id = cf.enquiry_id')
            ->join('customers c', 'c.id = ce.customer_id')
            ->join('users u', 'u.id = c.user_id')
            ->join('users su', 'su.id = cf.staff_user_id');

        if ($outcomeFilter !== null && $outcomeFilter !== '') {
            $builder->where('cf.outcome', $outcomeFilter);
        }

        return $builder->orderBy("CASE WHEN cf.outcome = 'pending' THEN 0 ELSE 1 END", 'ASC', false)
            ->orderBy('cf.scheduled_for', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * FUNCTION: recordOutcome()
     *
     * PURPOSE:
     * Updates a follow-up task outcome and synchronizes the parent enquiry status.
     *
     * WHY IT IS REQUIRED:
     * Tracks whether an undecided visitor returned and purchased or was lost.
     */
    public function recordOutcome(int $followupId, string $outcome, string $notes, ?int $convertedOrderId = null): bool
    {
        $row = $this->find($followupId);
        if (! $row) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        $this->update($followupId, [
            'outcome'      => $outcome,
            'notes'        => $notes ?: $row['notes'],
            'completed_at' => $outcome !== 'pending' ? $now : null,
        ]);

        $enquiryStatus = match ($outcome) {
            'converted_to_sale' => 'converted',
            'closed_lost'       => 'lost',
            default             => 'follow_up_pending',
        };

        $enqUpdate = ['status' => $enquiryStatus, 'updated_at' => $now];
        if ($convertedOrderId !== null) {
            $enqUpdate['converted_order_id'] = $convertedOrderId;
        }

        $this->db->table('customer_enquiries')
            ->where('id', (int) $row['enquiry_id'])
            ->update($enqUpdate);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return false;
        }

        $this->db->transCommit();

        return true;
    }
}
