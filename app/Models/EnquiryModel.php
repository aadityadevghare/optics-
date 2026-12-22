<?php

/**
 * FILE: EnquiryModel.php
 *
 * PURPOSE:
 * Manages walk-in customer enquiries (`customer_enquiries`) and liked frame
 * preferences (`enquiry_liked_frames`) recorded with customer consent.
 *
 * RESPONSIBILITIES:
 * 1. Create consented walk-in enquiries linked to customers and liked frames.
 * 2. List enquiries with customer details, liked frame counts, and follow-up status.
 * 3. Retrieve liked frames for an enquiry and mark enquiries converted or lost.
 *
 * CONNECTED MODEL:
 * FollowupModel.php, CustomerModel.php
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;

/**
 * Walk-in customer enquiry and frame preference model.
 */
class EnquiryModel extends Model
{
    protected $table            = 'customer_enquiries';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'enquiry_number',
        'customer_id',
        'staff_user_id',
        'consent_given',
        'budget_range',
        'notes',
        'status',
        'converted_order_id',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * FUNCTION: createEnquiryWithFrames()
     *
     * PURPOSE:
     * Atomically records a consented customer enquiry, associates liked frames,
     * and schedules an initial follow-up task.
     *
     * WHY IT IS REQUIRED:
     * Ensures walk-in interest is never lost and strictly records follow-up consent.
     *
     * @param array<string, mixed> $data
     * @param list<int>            $productIds
     *
     * @return array{ok: bool, message: string, enquiry_id?: int}
     */
    public function createEnquiryWithFrames(array $data, array $productIds, int $staffUserId): array
    {
        if (empty($data['consent_given'])) {
            return ['ok' => false, 'message' => 'Customer consent must be confirmed before recording a follow-up enquiry.'];
        }

        $now           = date('Y-m-d H:i:s');
        $enquiryNumber = 'OS-ENQ-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

        $this->db->transBegin();

        $this->insert([
            'enquiry_number' => $enquiryNumber,
            'customer_id'    => (int) $data['customer_id'],
            'staff_user_id'  => $staffUserId,
            'consent_given'  => 1,
            'budget_range'   => $data['budget_range'] ?: null,
            'notes'          => $data['notes'] ?: null,
            'status'         => 'follow_up_pending',
        ]);
        $enquiryId = (int) $this->getInsertID();

        $uniqueIds = array_values(array_unique(array_filter(array_map('intval', $productIds), static fn (int $id): bool => $id > 0)));
        foreach ($uniqueIds as $pid) {
            $this->db->table('enquiry_liked_frames')->insert([
                'enquiry_id'       => $enquiryId,
                'product_id'       => $pid,
                'preference_notes' => $data['frame_notes'] ?: null,
                'created_at'       => $now,
            ]);
        }

        if (! empty($data['followup_date'])) {
            $this->db->table('customer_followups')->insert([
                'enquiry_id'    => $enquiryId,
                'staff_user_id' => $staffUserId,
                'scheduled_for' => $data['followup_date'],
                'channel'       => $data['followup_channel'] ?: 'phone',
                'outcome'       => 'pending',
                'notes'         => $data['followup_notes'] ?: 'Initial walk-in enquiry follow-up',
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return ['ok' => false, 'message' => 'Could not record customer enquiry.'];
        }

        $this->db->transCommit();

        return ['ok' => true, 'message' => 'Enquiry ' . $enquiryNumber . ' recorded with follow-up task.', 'enquiry_id' => $enquiryId];
    }

    /**
     * FUNCTION: getEnquiriesList()
     *
     * PURPOSE:
     * Lists enquiries joined with customer info, staff name, and liked frame summary.
     *
     * WHY IT IS REQUIRED:
     * Powers both Staff Enquiry Management and Phase 7 Lost-Sales Recovery screens.
     *
     * @return list<array<string, mixed>>
     */
    public function getEnquiriesList(?string $statusFilter = null): array
    {
        $builder = $this->db->table('customer_enquiries ce')
            ->select(
                'ce.*, c.customer_code, c.whatsapp_consent, u.full_name AS customer_name, u.phone AS customer_phone, '
                . 'su.full_name AS staff_name, COUNT(elf.id) AS liked_frames_count'
            )
            ->join('customers c', 'c.id = ce.customer_id')
            ->join('users u', 'u.id = c.user_id')
            ->join('users su', 'su.id = ce.staff_user_id')
            ->join('enquiry_liked_frames elf', 'elf.enquiry_id = ce.id', 'left');

        if ($statusFilter !== null && $statusFilter !== '') {
            $builder->where('ce.status', $statusFilter);
        }

        return $builder->groupBy('ce.id')->orderBy('ce.id', 'DESC')->get()->getResultArray();
    }

    /**
     * FUNCTION: getLikedFramesForEnquiry()
     *
     * PURPOSE:
     * Fetches the specific frames a customer liked during a store visit.
     *
     * WHY IT IS REQUIRED:
     * Equips staff with exact frame names, SKUs, and prices during follow-up calls.
     *
     * @return list<array<string, mixed>>
     */
    public function getLikedFramesForEnquiry(int $enquiryId): array
    {
        return $this->db->table('enquiry_liked_frames elf')
            ->select('elf.*, p.name, p.sku, p.selling_price')
            ->join('products p', 'p.id = elf.product_id')
            ->where('elf.enquiry_id', $enquiryId)
            ->get()
            ->getResultArray();
    }
}
