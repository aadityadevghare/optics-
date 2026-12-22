<?php

/**
 * FILE: StaffPhase6Seeder.php
 *
 * PURPOSE:
 * Idempotently populates initial staff assigned tasks, a walk-in frame
 * enquiry with liked frames, and a pending follow-up task for development testing.
 *
 * RESPONSIBILITIES:
 * 1. Seed daily operational tasks for `staff@opticalstop.local`.
 * 2. Seed a sample walk-in enquiry with liked frames and follow-up task.
 *
 * CONNECTED MODEL:
 * StaffModel.php, EnquiryModel.php, FollowupModel.php
 *
 * LOCATION:
 * app/Database/Seeds/
 */

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Idempotent Phase 6 seeder for staff tasks and walk-in enquiries.
 */
class StaffPhase6Seeder extends Seeder
{
    /**
     * FUNCTION: run()
     *
     * PURPOSE:
     * Seeds initial staff tasks and enquiry/follow-up test records in non-production.
     *
     * WHY IT IS REQUIRED:
     * Enables immediate verification of Staff Dashboard, Enquiries, and Follow-ups.
     */
    public function run(): void
    {
        if (ENVIRONMENT === 'production') {
            return;
        }

        $now       = date('Y-m-d H:i:s');
        $staffUser = $this->db->table('users')->where('email', 'staff@opticalstop.local')->get()->getRowArray();
        $adminUser = $this->db->table('users')->where('email', 'admin@opticalstop.local')->get()->getRowArray();
        $customer  = $this->db->table('customers c')
            ->select('c.id')
            ->join('users u', 'u.id = c.user_id')
            ->where('u.email', 'customer@opticalstop.local')
            ->get()
            ->getRowArray();

        if (! $staffUser || ! $customer) {
            return;
        }

        $staffId    = (int) $staffUser['id'];
        $adminId    = $adminUser ? (int) $adminUser['id'] : null;
        $customerId = (int) $customer['id'];

        // 1. Assigned Tasks
        if ($this->db->table('assigned_tasks')->where('staff_user_id', $staffId)->countAllResults() === 0) {
            $this->db->table('assigned_tasks')->insertBatch([
                [
                    'staff_user_id'       => $staffId,
                    'assigned_by_user_id' => $adminId,
                    'title'               => 'Verify Morning Spectacles Rack Barcodes',
                    'description'         => 'Scan front display frames using USB scanner and confirm shelf counts.',
                    'priority'            => 'high',
                    'due_date'            => date('Y-m-d'),
                    'status'              => 'pending',
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ],
                [
                    'staff_user_id'       => $staffId,
                    'assigned_by_user_id' => $adminId,
                    'title'               => 'Call Walk-In Enquiries Pending Follow-Up',
                    'description'         => 'Reach out only to consented customers with scheduled follow-up tasks.',
                    'priority'            => 'normal',
                    'due_date'            => date('Y-m-d', strtotime('+1 day')),
                    'status'              => 'pending',
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ],
            ]);
        }

        // 2. Sample Walk-In Enquiry + Liked Frames + Follow-Up
        if ($this->db->table('customer_enquiries')->where('enquiry_number', 'OS-ENQ-SAMPLE01')->countAllResults() === 0) {
            $this->db->table('customer_enquiries')->insert([
                'enquiry_number' => 'OS-ENQ-SAMPLE01',
                'customer_id'    => $customerId,
                'staff_user_id'  => $staffId,
                'consent_given'  => 1,
                'budget_range'   => '₹2,000 – ₹3,500',
                'notes'          => 'Tried titanium rimless and acetate rectangle frames; wanted to check blue-light lens quote.',
                'status'         => 'follow_up_pending',
                'created_at'     => date('Y-m-d H:i:s', strtotime('-2 days')),
                'updated_at'     => $now,
            ]);
            $enqId = (int) $this->db->insertID();

            $products = $this->db->table('products')->select('id')->orderBy('id', 'ASC')->limit(2)->get()->getResultArray();
            foreach ($products as $prod) {
                $this->db->table('enquiry_liked_frames')->insert([
                    'enquiry_id'       => $enqId,
                    'product_id'       => (int) $prod['id'],
                    'preference_notes' => 'Liked temple fit during walk-in trial',
                    'created_at'       => $now,
                ]);
            }

            $this->db->table('customer_followups')->insert([
                'enquiry_id'    => $enqId,
                'staff_user_id' => $staffId,
                'scheduled_for' => date('Y-m-d'),
                'channel'       => 'phone',
                'outcome'       => 'pending',
                'notes'         => 'Share updated blue-light package estimate with customer consent.',
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }
    }
}
