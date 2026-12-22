<?php

/**
 * FILE: StoreLocatorTest.php
 *
 * PURPOSE:
 * Verifies `/stores` Find a Store Near You locator, area/pincode search,
 * geolocation sorting, and Free Eye Test appointment booking into `eye_appointments`.
 *
 * LOCATION:
 * tests/feature/
 */

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

/**
 * @internal
 */
final class StoreLocatorTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';

    public function testStoreLocatorSearchAndAppointmentBooking(): void
    {
        // 1. Locator renders Bengaluru studios and Free Eye Test banner
        $page = $this->get('stores');
        $page->assertOK();
        $page->assertSee('Find a Store Near You');
        $page->assertSee('BOOK YOUR FREE EYE TEST');
        $page->assertSee('Indiranagar Flagship');
        $page->assertSee('Koramangala Studio');

        // 2. Area filter isolates Whitefield
        $filtered = $this->get('stores?q=Whitefield');
        $filtered->assertOK();
        $filtered->assertSee('Whitefield Optical Bar');
        $filtered->assertDontSee('Koramangala Studio');

        // 3. Geolocation query near Mumbai / Vasai sorts Mumbai-region studios closest first
        $geo = $this->get('stores?lat=19.22&lng=72.85');
        $geo->assertOK();
        $geo->assertSee('Sorted Nearest to Your Location');
        $geo->assertSee('km away');
        $geo->assertSee('Borivali');
        $geo->assertSee('maps.google.com/maps');
        $geo->assertSee('Satellite (3D)');

        // 4. Book a real Free Eye Test appointment
        $security = service('security');
        $csrfName = $security->getTokenName();
        $res      = $this->post('stores/book-appointment', [
            $csrfName          => $security->getHash(),
            'store_id'         => '1',
            'visitor_name'     => 'Arjun Nair',
            'visitor_phone'    => '9845012345',
            'visitor_email'    => 'arjun@example.com',
            'appointment_date' => date('Y-m-d', strtotime('+2 days')),
            'time_slot'        => '10:30 AM – 11:30 AM',
            'service_type'     => 'Free Optometrist Eye Test',
        ]);
        $res->assertRedirectTo(site_url('stores?store=1'));

        $db  = Database::connect($this->DBGroup);
        $apt = $db->table('eye_appointments')->where('visitor_name', 'Arjun Nair')->get()->getRowArray();
        $this->assertNotNull($apt);
        $this->assertStringStartsWith('OS-APT-', (string) $apt['booking_code']);
        $this->assertSame('confirmed', $apt['status']);
    }
}
