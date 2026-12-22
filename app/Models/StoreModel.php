<?php

/**
 * FILE: StoreModel.php
 *
 * PURPOSE:
 * Manages Optical Stop retail studio locations (`store_locations`) and
 * Free Eye Test Appointment bookings (`eye_appointments`).
 *
 * RESPONSIBILITIES:
 * 1. Idempotently ensure nationwide Optical Stop studios exist per slug.
 * 2. Search and filter studios by area, city, pincode, or GPS coordinates
 *    (Haversine distance sorting).
 * 3. Create confirmed Free Eye Test bookings with unique confirmation codes.
 *
 * CONNECTED MODEL:
 * None
 *
 * LOCATION:
 * app/Models/
 */

namespace App\Models;

use CodeIgniter\Model;

/**
 * Store locator and eye-test appointment model.
 */
class StoreModel extends Model
{
    protected $table            = 'store_locations';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'name',
        'slug',
        'area',
        'city',
        'pincode',
        'address',
        'phone',
        'hours',
        'rating',
        'review_count',
        'latitude',
        'longitude',
        'map_x_pct',
        'map_y_pct',
        'services',
        'is_open_now',
        'is_active',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * FUNCTION: ensureDefaultStores()
     *
     * PURPOSE:
     * Idempotently ensures Optical Stop studio locations across major Indian
     * cities exist in `store_locations` (checked per unique slug).
     *
     * WHY IT IS REQUIRED:
     * Enables real nearest-store discovery via GPS location or city/pincode search.
     */
    public function ensureDefaultStores(): void
    {
        $now    = date('Y-m-d H:i:s');
        $stores = [
            [
                'name' => 'Optical Stop — Indiranagar Flagship', 'slug' => 'indiranagar-flagship',
                'area' => 'Indiranagar', 'city' => 'Bengaluru', 'pincode' => '560038',
                'address' => '742, 100 Feet Road, HAL 2nd Stage, Indiranagar, Bengaluru 560038',
                'phone' => '+91 80 4123 8900', 'hours' => '10:00 AM – 8:30 PM',
                'rating' => 4.9, 'review_count' => 642, 'latitude' => 12.971891, 'longitude' => 77.641151,
                'map_x_pct' => 58, 'map_y_pct' => 42, 'services' => 'Free Optometrist Eye Test, 3D Frame Fitting, Ultrasonic Care',
            ],
            [
                'name' => 'Optical Stop — Koramangala Studio', 'slug' => 'koramangala-studio',
                'area' => 'Koramangala', 'city' => 'Bengaluru', 'pincode' => '560034',
                'address' => '80 Feet Road, 4th Block Koramangala, Bengaluru 560034',
                'phone' => '+91 80 4123 8912', 'hours' => '10:00 AM – 9:00 PM',
                'rating' => 4.8, 'review_count' => 418, 'latitude' => 12.935223, 'longitude' => 77.624481,
                'map_x_pct' => 46, 'map_y_pct' => 66, 'services' => 'Free Eye Exam, Contact Lens Trial, Instant Adjustments',
            ],
            [
                'name' => 'Optical Stop — Jayanagar Lounge', 'slug' => 'jayanagar-lounge',
                'area' => 'Jayanagar', 'city' => 'Bengaluru', 'pincode' => '560011',
                'address' => '11th Main Road, 4th Block Jayanagar, Bengaluru 560011',
                'phone' => '+91 80 4123 8925', 'hours' => '10:30 AM – 8:30 PM',
                'rating' => 4.9, 'review_count' => 385, 'latitude' => 12.925007, 'longitude' => 77.593803,
                'map_x_pct' => 28, 'map_y_pct' => 74, 'services' => 'Free Eye Test, Progressive Fitting, Kids Eyewear Studio',
            ],
            [
                'name' => 'Optical Stop — Whitefield Optical Bar', 'slug' => 'whitefield-optical-bar',
                'area' => 'Whitefield', 'city' => 'Bengaluru', 'pincode' => '560048',
                'address' => 'Level 1, ITPL Main Road, Whitefield, Bengaluru 560048',
                'phone' => '+91 80 4123 8940', 'hours' => '10:30 AM – 9:30 PM',
                'rating' => 4.8, 'review_count' => 294, 'latitude' => 12.996613, 'longitude' => 77.696144,
                'map_x_pct' => 80, 'map_y_pct' => 30, 'services' => 'Free Optometrist Check, Sunglasses Polarized Bar, Same-Day Lens Cut',
            ],
            [
                'name' => 'Optical Stop — Bandra Linking Road Studio', 'slug' => 'mumbai-bandra-studio',
                'area' => 'Bandra West', 'city' => 'Mumbai', 'pincode' => '400050',
                'address' => 'Linking Road, Opposite National College, Bandra West, Mumbai 400050',
                'phone' => '+91 22 4890 1120', 'hours' => '10:30 AM – 9:30 PM',
                'rating' => 4.9, 'review_count' => 715, 'latitude' => 19.060692, 'longitude' => 72.836249,
                'map_x_pct' => 30, 'map_y_pct' => 50, 'services' => 'Free Digital Eye Test, Italian Acetate Lounge, Same-Day Fitting',
            ],
            [
                'name' => 'Optical Stop — Andheri Lokhandwala Studio', 'slug' => 'mumbai-andheri-studio',
                'area' => 'Andheri West', 'city' => 'Mumbai', 'pincode' => '400053',
                'address' => 'Lokhandwala Complex Main Road, Andheri West, Mumbai 400053',
                'phone' => '+91 22 4890 1144', 'hours' => '10:30 AM – 9:30 PM',
                'rating' => 4.8, 'review_count' => 508, 'latitude' => 19.141226, 'longitude' => 72.826106,
                'map_x_pct' => 30, 'map_y_pct' => 48, 'services' => 'Free Eye Check, 3D Style Consultation, Polarized Sunglasses Bar',
            ],
            [
                'name' => 'Optical Stop — Thane Viviana Optical Lounge', 'slug' => 'thane-west-studio',
                'area' => 'Thane West', 'city' => 'Thane', 'pincode' => '400606',
                'address' => 'Eastern Express Highway, Majiwada, Thane West, Maharashtra 400606',
                'phone' => '+91 22 4890 1168', 'hours' => '11:00 AM – 9:30 PM',
                'rating' => 4.9, 'review_count' => 460, 'latitude' => 19.208960, 'longitude' => 72.971565,
                'map_x_pct' => 32, 'map_y_pct' => 46, 'services' => 'Free Optometrist Exam, Contact Lens Trial, Instant Frame Alignment',
            ],
            [
                'name' => 'Optical Stop — Borivali Link Road Studio', 'slug' => 'mumbai-borivali-studio',
                'area' => 'Borivali West', 'city' => 'Mumbai', 'pincode' => '400092',
                'address' => 'New Link Road, Near IC Colony, Borivali West, Mumbai 400092',
                'phone' => '+91 22 4890 1188', 'hours' => '10:30 AM – 9:00 PM',
                'rating' => 4.8, 'review_count' => 390, 'latitude' => 19.240330, 'longitude' => 72.849220,
                'map_x_pct' => 30, 'map_y_pct' => 45, 'services' => 'Free Eye Test, Kids TR90 Frames, Blue-Light Consultation',
            ],
            [
                'name' => 'Optical Stop — Vasai-Virar Optical Studio', 'slug' => 'vasai-virar-studio',
                'area' => 'Vasai West', 'city' => 'Vasai-Virar', 'pincode' => '401202',
                'address' => 'Ambadi Road, Near Dattani Mall, Vasai West, Maharashtra 401202',
                'phone' => '+91 250 233 4490', 'hours' => '10:30 AM – 9:00 PM',
                'rating' => 4.9, 'review_count' => 278, 'latitude' => 19.391927, 'longitude' => 72.839732,
                'map_x_pct' => 30, 'map_y_pct' => 43, 'services' => 'Free Digital Refraction, Frame Passport Verification, Repairs',
            ],
            [
                'name' => 'Optical Stop — Vashi Navi Mumbai Studio', 'slug' => 'navi-mumbai-vashi',
                'area' => 'Vashi Sector 17', 'city' => 'Navi Mumbai', 'pincode' => '400703',
                'address' => 'Sector 17, Palm Beach Corridor, Vashi, Navi Mumbai 400703',
                'phone' => '+91 22 4890 1205', 'hours' => '10:30 AM – 9:30 PM',
                'rating' => 4.8, 'review_count' => 340, 'latitude' => 19.074475, 'longitude' => 72.997810,
                'map_x_pct' => 32, 'map_y_pct' => 50, 'services' => 'Free Eye Test, Progressive Lenses, Ultrasonic Cleaning',
            ],
            [
                'name' => 'Optical Stop — Pune FC Road Flagship', 'slug' => 'pune-fc-road',
                'area' => 'Shivajinagar / FC Road', 'city' => 'Pune', 'pincode' => '411004',
                'address' => 'Fergusson College Road, Deccan Gymkhana, Pune 411004',
                'phone' => '+91 20 4120 7700', 'hours' => '10:00 AM – 9:00 PM',
                'rating' => 4.9, 'review_count' => 530, 'latitude' => 18.523650, 'longitude' => 73.841450,
                'map_x_pct' => 38, 'map_y_pct' => 52, 'services' => 'Free Optometrist Exam, 3D Try-On Kiosk, Express Lens Edge',
            ],
            [
                'name' => 'Optical Stop — Pune Koregaon Park Studio', 'slug' => 'pune-koregaon-park',
                'area' => 'Koregaon Park', 'city' => 'Pune', 'pincode' => '411001',
                'address' => 'Lane 7, North Main Road, Koregaon Park, Pune 411001',
                'phone' => '+91 20 4120 7735', 'hours' => '10:30 AM – 9:00 PM',
                'rating' => 4.9, 'review_count' => 412, 'latitude' => 18.536208, 'longitude' => 73.893975,
                'map_x_pct' => 39, 'map_y_pct' => 52, 'services' => 'Luxury Titanium & Acetate Bar, Free Eye Check, Lens Care',
            ],
            [
                'name' => 'Optical Stop — Ahmedabad CG Road Studio', 'slug' => 'ahmedabad-cg-road',
                'area' => 'Navrangpura / CG Road', 'city' => 'Ahmedabad', 'pincode' => '380009',
                'address' => 'Chimanlal Girdharlal Road, Navrangpura, Ahmedabad 380009',
                'phone' => '+91 79 4012 6600', 'hours' => '10:30 AM – 9:00 PM',
                'rating' => 4.8, 'review_count' => 320, 'latitude' => 23.028500, 'longitude' => 72.559400,
                'map_x_pct' => 25, 'map_y_pct' => 38, 'services' => 'Free Optometrist Eye Test, Contact Lens Fitting, Repairs',
            ],
            [
                'name' => 'Optical Stop — Hyderabad Jubilee Hills', 'slug' => 'hyderabad-jubilee-hills',
                'area' => 'Jubilee Hills', 'city' => 'Hyderabad', 'pincode' => '500033',
                'address' => 'Road No. 36, Jubilee Hills, Hyderabad 500033',
                'phone' => '+91 40 4812 9100', 'hours' => '10:30 AM – 9:30 PM',
                'rating' => 4.9, 'review_count' => 495, 'latitude' => 17.432523, 'longitude' => 78.407015,
                'map_x_pct' => 56, 'map_y_pct' => 54, 'services' => 'Free Digital Eye Check, Prescription Sunglasses, Ultrasonic Care',
            ],
            [
                'name' => 'Optical Stop — New Delhi Connaught Place', 'slug' => 'delhi-connaught-place',
                'area' => 'Connaught Place', 'city' => 'New Delhi', 'pincode' => '110001',
                'address' => 'Block N, Outer Circle, Connaught Place, New Delhi 110001',
                'phone' => '+91 11 4950 3300', 'hours' => '10:30 AM – 9:00 PM',
                'rating' => 4.9, 'review_count' => 680, 'latitude' => 28.630420, 'longitude' => 77.217722,
                'map_x_pct' => 50, 'map_y_pct' => 22, 'services' => 'Free Optometrist Exam, Titanium Atelier, Contact Lens Bar',
            ],
            [
                'name' => 'Optical Stop — Chennai T. Nagar Studio', 'slug' => 'chennai-t-nagar',
                'area' => 'T. Nagar', 'city' => 'Chennai', 'pincode' => '600017',
                'address' => 'Usman Road, Thyagaraya Nagar, Chennai 600017',
                'phone' => '+91 44 4320 5500', 'hours' => '10:00 AM – 9:00 PM',
                'rating' => 4.8, 'review_count' => 410, 'latitude' => 13.041760, 'longitude' => 80.234077,
                'map_x_pct' => 65, 'map_y_pct' => 76, 'services' => 'Free Eye Check, Progressive Lens Clinic, Same-Day Adjustments',
            ],
        ];

        $existingSlugs = array_column(
            $this->db->table('store_locations')->select('slug')->get()->getResultArray(),
            'slug'
        );

        foreach ($stores as $st) {
            if (in_array($st['slug'], $existingSlugs, true)) {
                continue;
            }
            $st['is_open_now'] = 1;
            $st['is_active']   = 1;
            $st['created_at']  = $now;
            $st['updated_at']  = $now;
            $this->db->table('store_locations')->insert($st);
        }
    }

    /**
     * FUNCTION: searchStores()
     *
     * PURPOSE:
     * Queries active studios matching optional area/city/pincode text and sorts by
     * Haversine distance when user coordinates are supplied.
     *
     * WHY IT IS REQUIRED:
     * Powers Find a Store Near You search and real GPS nearest-studio sorting.
     *
     * @return list<array<string, mixed>>
     */
    public function searchStores(string $query = '', ?float $lat = null, ?float $lng = null): array
    {
        $this->ensureDefaultStores();

        $builder = $this->where('is_active', 1);
        $clean   = trim($query);
        if ($clean !== '') {
            $builder->groupStart()
                ->like('name', $clean)
                ->orLike('area', $clean)
                ->orLike('city', $clean)
                ->orLike('pincode', $clean)
                ->orLike('address', $clean)
                ->groupEnd();
        }

        $stores = $builder->orderBy('id', 'ASC')->findAll();

        if ($lat !== null && $lng !== null) {
            foreach ($stores as &$st) {
                if (! empty($st['latitude']) && ! empty($st['longitude'])) {
                    $st['distance_km'] = round($this->haversineKm($lat, $lng, (float) $st['latitude'], (float) $st['longitude']), 1);
                } else {
                    $st['distance_km'] = null;
                }
            }
            unset($st);

            usort($stores, static function (array $a, array $b): int {
                return ($a['distance_km'] ?? 9999) <=> ($b['distance_km'] ?? 9999);
            });
        }

        return $stores;
    }

    /**
     * FUNCTION: getFlagshipStores()
     *
     * PURPOSE:
     * Returns the 4 featured flagship Optical Stop studio locations ordered for
     * the visual boutique card showcase on `/stores`.
     *
     * WHY IT IS REQUIRED:
     * Keeps flagship boutique card presentation independent of area/pincode filter
     * queries while linking directly to real `store_locations` booking records.
     *
     * @return list<array<string, mixed>>
     */
    public function getFlagshipStores(): array
    {
        $this->ensureDefaultStores();

        $slugOrder = [
            'indiranagar-flagship',
            'hyderabad-jubilee-hills',
            'mumbai-bandra-studio',
            'delhi-connaught-place',
        ];

        $rows = $this->where('is_active', 1)
            ->whereIn('slug', $slugOrder)
            ->findAll();

        $bySlug = [];
        foreach ($rows as $row) {
            $bySlug[(string) ($row['slug'] ?? '')] = $row;
        }

        $ordered = [];
        foreach ($slugOrder as $slug) {
            if (isset($bySlug[$slug])) {
                $ordered[] = $bySlug[$slug];
            }
        }

        if (count($ordered) < 4) {
            return $this->where('is_active', 1)->orderBy('id', 'ASC')->findAll(4);
        }

        return $ordered;
    }

    /**
     * FUNCTION: bookAppointment()
     *
     * PURPOSE:
     * Validates and inserts a real Free Eye Test appointment record with unique code.
     *
     * WHY IT IS REQUIRED:
     * Provides genuine appointment scheduling directly from `/stores`.
     *
     * @param array<string, mixed> $data
     *
     * @return array{ok: bool, message: string, booking_code?: string}
     */
    public function bookAppointment(array $data, ?int $customerId = null): array
    {
        $store = $this->where(['id' => (int) ($data['store_id'] ?? 0), 'is_active' => 1])->first();
        if (! $store) {
            return ['ok' => false, 'message' => 'Please choose a valid Optical Stop studio location.'];
        }

        $bookingCode = 'OS-APT-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
        $now         = date('Y-m-d H:i:s');

        $this->db->table('eye_appointments')->insert([
            'booking_code'     => $bookingCode,
            'store_id'         => (int) $store['id'],
            'customer_id'      => $customerId,
            'visitor_name'     => trim((string) $data['visitor_name']),
            'visitor_phone'    => trim((string) $data['visitor_phone']),
            'visitor_email'    => trim((string) ($data['visitor_email'] ?? '')) ?: null,
            'appointment_date' => (string) $data['appointment_date'],
            'time_slot'        => (string) $data['time_slot'],
            'service_type'     => (string) ($data['service_type'] ?: 'Free Optometrist Eye Test'),
            'notes'            => trim((string) ($data['notes'] ?? '')) ?: null,
            'status'           => 'confirmed',
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);

        if ($customerId !== null) {
            $this->db->table('customer_notifications')->insert([
                'customer_id' => $customerId,
                'title'       => 'Eye Test Appointment Confirmed (' . $bookingCode . ')',
                'message'     => 'Booked at ' . $store['name'] . ' on ' . $data['appointment_date'] . ' (' . $data['time_slot'] . ').',
                'category'    => 'service',
                'is_read'     => 0,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }

        return [
            'ok'           => true,
            'booking_code' => $bookingCode,
            'message'      => 'Appointment confirmed! Booking Code: ' . $bookingCode . ' at ' . $store['name'] . ' on ' . $data['appointment_date'] . ' (' . $data['time_slot'] . ').',
        ];
    }

    private function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r    = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a    = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return 2 * $r * asin(min(1.0, sqrt($a)));
    }
}
