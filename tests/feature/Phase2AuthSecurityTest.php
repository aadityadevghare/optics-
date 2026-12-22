<?php

/**
 * FILE: Phase2AuthSecurityTest.php
 *
 * PURPOSE:
 * End-to-end feature and security tests for Phase 2 authentication, registration,
 * session management, CSRF protection, login throttling, password reset tokens,
 * and strict RBAC isolation across Customer, Staff, and Admin panels.
 *
 * LOCATION:
 * tests/feature/
 */

use App\Database\Seeds\AuthRbacSeeder;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class Phase2AuthSecurityTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = AuthRbacSeeder::class;

    private string $testEmail = 'phase2.test.customer@example.com';

    public function testProtectedPanelsRedirectGuestsToLogin(): void
    {
        foreach (['customer/dashboard', 'customer/profile', 'admin/dashboard', 'staff/dashboard'] as $uri) {
            $result = $this->get($uri);
            $result->assertRedirectTo(site_url('login'));
        }
    }

    public function testPostWithoutCsrfTokenIsRejected(): void
    {
        $this->expectException(\CodeIgniter\Security\Exceptions\SecurityException::class);
        $this->post('login', [
            'email'    => 'customer@opticalstop.local',
            'password' => 'Customer@12345',
        ]);
    }

    public function testRoleBasedAccessControlIsolatesThreePanels(): void
    {
        $customerSession = [
            'is_logged_in'     => true,
            'user_id'          => 3,
            'user_name'        => 'Riya Sharma',
            'user_email'       => 'customer@opticalstop.local',
            'user_role'        => 'customer',
            'user_permissions' => ['customer.portal'],
        ];

        $this->withSession($customerSession)->get('customer/dashboard')->assertOK();
        $this->withSession($customerSession)->get('customer/profile')->assertOK();
        $this->withSession($customerSession)->get('admin/dashboard')->assertStatus(403);
        $this->withSession($customerSession)->get('staff/dashboard')->assertStatus(403);

        $staffSession = [
            'is_logged_in'     => true,
            'user_id'          => 2,
            'user_name'        => 'Aarav Optician',
            'user_email'       => 'staff@opticalstop.local',
            'user_role'        => 'staff',
            'user_permissions' => ['staff.dashboard'],
        ];

        $this->withSession($staffSession)->get('staff/dashboard')->assertOK();
        $this->withSession($staffSession)->get('admin/dashboard')->assertStatus(403);
        $this->withSession($staffSession)->get('customer/dashboard')->assertStatus(403);

        $adminSession = [
            'is_logged_in'     => true,
            'user_id'          => 1,
            'user_name'        => 'Optical Stop Owner',
            'user_email'       => 'admin@opticalstop.local',
            'user_role'        => 'admin',
            'user_permissions' => ['admin.dashboard'],
        ];

        $this->withSession($adminSession)->get('admin/dashboard')->assertOK();
        $this->withSession($adminSession)->get('staff/dashboard')->assertStatus(403);
        $this->withSession($adminSession)->get('customer/dashboard')->assertStatus(403);
    }

    public function testCustomerRegistrationLoginProfileAndPasswordResetFlow(): void
    {
        $security = service('security');
        $csrfName = $security->getTokenName();

        // 1. Register new customer
        $regResult = $this->post('register', [
            $csrfName          => $security->getHash(),
            'full_name'        => 'Phase Two Tester',
            'email'            => $this->testEmail,
            'phone'            => '9876543210',
            'date_of_birth'    => '1998-08-20',
            'gender'           => 'other',
            'password'         => 'SecurePass123',
            'password_confirm' => 'SecurePass123',
        ]);
        $regResult->assertRedirectTo(site_url('login'));

        $userModel = new UserModel();
        $created   = $userModel->findWithRoleByEmail($this->testEmail);
        $this->assertNotNull($created);
        $this->assertSame('customer', $created['role_slug']);
        $this->assertTrue(password_verify('SecurePass123', $created['password_hash']));

        // 2. Duplicate email registration rejected
        $dupResult = $this->post('register', [
            $csrfName          => $security->getHash(),
            'full_name'        => 'Duplicate Tester',
            'email'            => $this->testEmail,
            'password'         => 'SecurePass123',
            'password_confirm' => 'SecurePass123',
        ]);
        $dupResult->assertRedirect();

        // 3. Login with created credentials
        $loginResult = $this->post('login', [
            $csrfName  => $security->getHash(),
            'email'    => $this->testEmail,
            'password' => 'SecurePass123',
        ]);
        $loginResult->assertRedirectTo(site_url('customer/dashboard'));

        // 4. Password reset token lifecycle (single-use)
        $rawToken = $userModel->createPasswordResetToken((int) $created['id'], $this->testEmail);
        $this->get('reset-password/' . $rawToken)->assertOK();

        $resetResult = $this->post('reset-password', [
            $csrfName          => $security->getHash(),
            'token'            => $rawToken,
            'password'         => 'UpdatedPass456',
            'password_confirm' => 'UpdatedPass456',
        ]);
        $resetResult->assertRedirectTo(site_url('login'));

        $updated = $userModel->findWithRoleByEmail($this->testEmail);
        $this->assertTrue(password_verify('UpdatedPass456', $updated['password_hash']));
        $this->assertNull($userModel->findValidPasswordResetToken($rawToken));
    }

    public function testLoginThrottlingBlocksAfterFiveFailures(): void
    {
        $userModel = new UserModel();
        $email     = 'throttle.check@example.com';

        for ($i = 0; $i < 5; $i++) {
            $userModel->recordLoginAttempt($email, '127.0.0.10', false);
        }

        $this->assertTrue($userModel->isLoginThrottled($email, '127.0.0.10'));

        $userModel->recordLoginAttempt($email, '127.0.0.10', true);
        $this->assertFalse($userModel->isLoginThrottled($email, '127.0.0.10'));
    }
}
