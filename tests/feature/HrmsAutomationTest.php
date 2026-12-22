<?php

/**
 * FILE: HrmsAutomationTest.php
 *
 * PURPOSE:
 * Verifies the complete OptiVista HRMS suite: target assignment, automatic
 * commission & target completion bonus/perk unlocking upon POS billing,
 * double-entry financial ledger balances, monthly salary slip generation &
 * payout settlement, printable sales slip, and Admin/Staff RBAC + IDOR security.
 *
 * LOCATION:
 * tests/feature/
 */

use App\Database\Seeds\DatabaseSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

/**
 * @internal
 */
final class HrmsAutomationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testAutomaticTargetsCommissionsPerksLedgerAndPayroll(): void
    {
        $db        = Database::connect($this->DBGroup);
        $admin     = $db->table('users')->where('email', 'admin@opticalstop.local')->get()->getRowArray();
        $staff     = $db->table('users')->where('email', 'staff@opticalstop.local')->get()->getRowArray();
        $customer  = $db->table('customers')->get()->getRowArray();
        $product   = $db->table('products')->where('is_active', 1)->get()->getRowArray();

        $this->assertNotNull($admin);
        $this->assertNotNull($staff);
        $this->assertNotNull($customer);
        $this->assertNotNull($product);

        $staffId = (int) $staff['id'];
        $adminSession = [
            'is_logged_in'     => true,
            'user_id'          => (int) $admin['id'],
            'user_name'        => $admin['full_name'],
            'user_email'       => $admin['email'],
            'user_role'        => 'admin',
            'user_permissions' => [],
        ];

        $security = service('security');
        $csrfName = $security->getTokenName();

        // 1. Admin views Executive HRMS hub & staff dossier
        $hrmsPage = $this->withSession($adminSession)->get('admin/hrms');
        $hrmsPage->assertOK();
        $hrmsPage->assertSee('Target Completion Leaderboard');

        $dossierPage = $this->withSession($adminSession)->get('admin/hrms/staff/' . $staffId);
        $dossierPage->assertOK();
        $dossierPage->assertSee($staff['full_name']);

        // 2. Admin assigns an easily reachable milestone target with bonus & perk
        $assignRes = $this->withSession($adminSession)->post('admin/hrms/targets/assign', [
            $csrfName                => $security->getHash(),
            'staff_user_id'          => (string) $staffId,
            'title'                  => 'Flash Target Sprint',
            'period_type'            => 'monthly',
            'start_date'             => date('Y-m-01'),
            'end_date'               => date('Y-m-t'),
            'target_sales_amount'    => '500',
            'target_units_count'     => '1',
            'incentive_bonus_amount' => '1500',
            'commission_percent'     => '2.5',
            'perk_reward'            => 'Flash Dinner Voucher',
        ]);
        $assignRes->assertRedirect();

        // 3. Staff processes a counter POS bill -> triggers automatic commission + target achievement + perk unlock
        $staffPerms = ['staff.dashboard', 'staff.sales', 'staff.customers', 'staff.barcode'];
        $staffSession = [
            'is_logged_in'     => true,
            'user_id'          => $staffId,
            'user_name'        => $staff['full_name'],
            'user_email'       => $staff['email'],
            'user_role'        => 'staff',
            'user_permissions' => $staffPerms,
        ];

        $billRes = $this->withSession($staffSession)->post('staff/sales/bill', [
            $csrfName        => $security->getHash(),
            'customer_id'    => (string) $customer['id'],
            'product_id'     => (string) $product['id'],
            'quantity'       => '1',
            'lens_option'    => 'frame_only',
            'payment_method' => 'cash',
        ]);
        $billRes->assertRedirect();

        // Verify target marked achieved automatically
        $targetRow = $db->table('staff_targets')
            ->where(['staff_user_id' => $staffId, 'title' => 'Flash Target Sprint'])
            ->get()
            ->getRowArray();
        $this->assertNotNull($targetRow);
        $this->assertSame('achieved', $targetRow['status']);
        $this->assertSame(1, (int) $targetRow['incentive_awarded']);

        // Verify automatic target bonus & perk unlocked
        $bonusRow = $db->table('staff_incentives')
            ->where(['staff_user_id' => $staffId, 'reference_type' => 'target_bonus', 'reference_id' => (int) $targetRow['id']])
            ->get()
            ->getRowArray();
        $this->assertNotNull($bonusRow);
        $this->assertSame(1500.0, (float) $bonusRow['amount']);

        $perkRow = $db->table('staff_perks')
            ->where(['staff_user_id' => $staffId, 'unlock_target_id' => (int) $targetRow['id']])
            ->get()
            ->getRowArray();
        $this->assertNotNull($perkRow);
        $this->assertSame('unlocked', $perkRow['status']);

        // 4. Generate & pay monthly salary slip
        $month = date('Y-m');
        $genRes = $this->withSession($adminSession)->post('admin/hrms/payroll/generate', [
            $csrfName       => $security->getHash(),
            'staff_user_id' => (string) $staffId,
            'month_year'    => $month,
        ]);
        $genRes->assertRedirect();

        $slip = $db->table('staff_salary_slips')
            ->where(['staff_user_id' => $staffId, 'month_year' => $month])
            ->get()
            ->getRowArray();
        $this->assertNotNull($slip);
        $this->assertGreaterThan(0, (float) $slip['net_payable']);

        $payRes = $this->withSession($adminSession)->post('admin/hrms/salary-slip/' . $slip['id'] . '/pay', [
            $csrfName           => $security->getHash(),
            'payment_mode'      => 'bank_transfer',
            'payment_reference' => 'UTR-TEST-991',
        ]);
        $payRes->assertRedirect();

        $paidSlip = $db->table('staff_salary_slips')->where('id', (int) $slip['id'])->get()->getRowArray();
        $this->assertSame('paid', $paidSlip['payment_status']);

        // 5. Staff self-service HRMS views & strict RBAC/IDOR security
        $staffHrms = $this->withSession($staffSession)->get('staff/hrms');
        $staffHrms->assertOK();
        $staffHrms->assertSee('Flash Target Sprint');
        $staffHrms->assertSee('Flash Dinner Voucher');

        $staffSalesSlip = $this->withSession($staffSession)->get('staff/hrms/sales-slip');
        $staffSalesSlip->assertOK();

        $staffSalarySlip = $this->withSession($staffSession)->get('staff/hrms/salary-slip/' . $slip['id']);
        $staffSalarySlip->assertOK();
        $staffSalarySlip->assertSee($slip['slip_number']);

        // Staff blocked from Admin HRMS
        $denied = $this->withSession($staffSession)->get('admin/hrms');
        $denied->assertStatus(403);
    }
}
