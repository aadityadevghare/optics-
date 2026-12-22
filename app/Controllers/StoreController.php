<?php

/**
 * FILE: StoreController.php
 *
 * PURPOSE:
 * Handles the public Find a Store Near You locator (`/stores`) and Free Eye
 * Test Appointment booking submissions (`/stores/book-appointment`).
 *
 * RESPONSIBILITIES:
 * 1. Search Optical Stop studios by area, pincode, or optional GPS coordinates.
 * 2. Validate and confirm Free Eye Test appointment bookings into `eye_appointments`.
 *
 * CONNECTED MODEL:
 * StoreModel.php
 *
 * LOCATION:
 * app/Controllers/
 */

namespace App\Controllers;

use App\Models\StoreModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Public Store Locator and Eye Test Appointment Booking controller.
 */
class StoreController extends BaseController
{
    private StoreModel $storeModel;

    /**
     * FUNCTION: __construct()
     *
     * PURPOSE:
     * Initializes `StoreModel`.
     *
     * WHY IT IS REQUIRED:
     * Connects storefront locator and eye test booking routes to database storage.
     */
    public function __construct()
    {
        $this->storeModel = new StoreModel();
    }

    /**
     * FUNCTION: index()
     *
     * PURPOSE:
     * Renders the Find a Store Near You page with area/pincode filtering,
     * interactive studio map pins, and Free Eye Test booking form (`/stores`).
     *
     * WHY IT IS REQUIRED:
     * Lets customers discover nearby studios and book eye tests before visiting.
     */
    public function index(): string
    {
        $q             = trim((string) $this->request->getGet('q'));
        $latParam      = $this->request->getGet('lat');
        $lngParam      = $this->request->getGet('lng');
        $lat           = is_numeric($latParam) ? (float) $latParam : null;
        $lng           = is_numeric($lngParam) ? (float) $lngParam : null;
        $selectedStore = (int) ($this->request->getGet('store') ?: 0);

        $stores = $this->storeModel->searchStores($q, $lat, $lng);

        $storeItems = [];
        foreach ($stores as $idx => $st) {
            $storeItems[] = [
                '@type'    => 'ListItem',
                'position' => $idx + 1,
                'item'     => [
                    '@type'     => 'Optician',
                    'name'      => str_replace('Optical Stop', 'OptiVista', (string) $st['name']),
                    'url'       => site_url('stores?store=' . $st['id']),
                    'telephone' => $st['phone'] ?? '',
                    'image'     => base_url('assets/images/stores/indiranagar-flagship.jpg'),
                    'address'   => [
                        '@type'           => 'PostalAddress',
                        'streetAddress'   => $st['address'] ?? '',
                        'addressLocality' => $st['city'] ?? '',
                        'postalCode'      => $st['pincode'] ?? '',
                        'addressCountry'  => 'IN',
                    ],
                    'geo'       => [
                        '@type'     => 'GeoCoordinates',
                        'latitude'  => (float) ($st['latitude'] ?? 0),
                        'longitude' => (float) ($st['longitude'] ?? 0),
                    ],
                    'aggregateRating' => [
                        '@type'       => 'AggregateRating',
                        'ratingValue' => (string) ($st['rating'] ?? '4.9'),
                        'reviewCount' => (int) ($st['review_count'] ?? 100),
                    ],
                ],
            ];
        }

        return $this->renderView('stores/index', [
            'pageTitle'       => 'Find a Store Near You & Book Free Eye Test — OptiVista',
            'metaDescription' => 'Find ' . count($stores) . ' OptiVista retail optical studios across Bengaluru, Mumbai, Hyderabad, New Delhi & Pune. View Google Maps, hours & book a free optometrist eye test.',
            'canonicalUrl'    => site_url('stores'),
            'metaImage'       => base_url('assets/images/stores/indiranagar-flagship.jpg'),
            'jsonLdSchemas'   => [[
                '@context'        => 'https://schema.org',
                '@type'           => 'ItemList',
                'name'            => 'OptiVista Optical Studios',
                'itemListElement' => $storeItems,
            ]],
            'stores'          => $stores,
            'searchArea'      => $q,
            'hasGeo'          => $lat !== null && $lng !== null,
            'userLat'         => $lat,
            'userLng'         => $lng,
            'selectedStore'   => $selectedStore,
        ]);
    }

    /**
     * FUNCTION: bookAppointment()
     *
     * PURPOSE:
     * Validates visitor contact, store selection, date, and time slot, then
     * books a confirmed Free Eye Test appointment.
     *
     * WHY IT IS REQUIRED:
     * Enables real server-validated appointment booking with confirmation codes.
     */
    public function bookAppointment(): RedirectResponse
    {
        $rules = [
            'store_id'         => 'required|is_natural_no_zero',
            'visitor_name'     => 'required|min_length[2]|max_length[120]',
            'visitor_phone'    => 'required|min_length[7]|max_length[25]',
            'visitor_email'    => 'permit_empty|valid_email|max_length[160]',
            'appointment_date' => 'required|valid_date[Y-m-d]',
            'time_slot'        => 'required|max_length[40]',
            'service_type'     => 'required|max_length[80]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $date = (string) $this->request->getPost('appointment_date');
        if ($date < date('Y-m-d')) {
            return redirect()->back()->withInput()->with('error', 'Choose today or a future date for your eye test appointment.');
        }

        $customer = $this->currentCustomerRecord();
        $res      = $this->storeModel->bookAppointment(
            $this->request->getPost(),
            $customer ? (int) $customer['id'] : null
        );

        $this->setFlash($res['ok'] ? 'success' : 'error', $res['message']);

        return redirect()->to(site_url('stores?store=' . (int) $this->request->getPost('store_id')));
    }
}
