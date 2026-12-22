<?php

/**
 * FILE: 2026-12-21-123000_CreateStoresAndAppointmentsTables.php
 *
 * PURPOSE:
 * Creates `store_locations` and `eye_appointments` tables to power the
 * Find a Store Near You locator and Free Eye Test Appointment Booking system.
 *
 * CONNECTED MODEL:
 * StoreModel.php
 *
 * LOCATION:
 * app/Database/Migrations/
 */

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration for Optical Stop store locations and eye test appointments.
 */
class CreateStoresAndAppointmentsTables extends Migration
{
    /**
     * FUNCTION: up()
     *
     * PURPOSE:
     * Creates `store_locations` and `eye_appointments`.
     *
     * WHY IT IS REQUIRED:
     * Supports area/pincode/geolocation store discovery and real eye test reservations.
     */
    public function up(): void
    {
        $tableAttrs = ($this->db->DBDriver === 'MySQLi') ? ['ENGINE' => 'InnoDB'] : [];

        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 120],
            'slug'         => ['type' => 'VARCHAR', 'constraint' => 120],
            'area'         => ['type' => 'VARCHAR', 'constraint' => 100],
            'city'         => ['type' => 'VARCHAR', 'constraint' => 80],
            'pincode'      => ['type' => 'VARCHAR', 'constraint' => 16],
            'address'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'phone'        => ['type' => 'VARCHAR', 'constraint' => 30],
            'hours'        => ['type' => 'VARCHAR', 'constraint' => 80],
            'rating'       => ['type' => 'DECIMAL', 'constraint' => '3,1', 'default' => 4.9],
            'review_count' => ['type' => 'INT', 'constraint' => 10, 'default' => 120],
            'latitude'     => ['type' => 'DECIMAL', 'constraint' => '10,6', 'null' => true],
            'longitude'    => ['type' => 'DECIMAL', 'constraint' => '10,6', 'null' => true],
            'map_x_pct'    => ['type' => 'INT', 'constraint' => 3, 'default' => 50],
            'map_y_pct'    => ['type' => 'INT', 'constraint' => 3, 'default' => 50],
            'services'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_open_now'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'is_active'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('store_locations', true, $tableAttrs);

        $this->forge->addField([
            'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'booking_code'     => ['type' => 'VARCHAR', 'constraint' => 40],
            'store_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'customer_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'visitor_name'     => ['type' => 'VARCHAR', 'constraint' => 120],
            'visitor_phone'    => ['type' => 'VARCHAR', 'constraint' => 30],
            'visitor_email'    => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
            'appointment_date' => ['type' => 'DATE'],
            'time_slot'        => ['type' => 'VARCHAR', 'constraint' => 40],
            'service_type'     => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'Free Optometrist Eye Test'],
            'notes'            => ['type' => 'TEXT', 'null' => true],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'confirmed'],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('booking_code');
        $this->forge->addKey(['store_id', 'appointment_date']);
        $this->forge->addForeignKey('store_id', 'store_locations', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('eye_appointments', true, $tableAttrs);
    }

    /**
     * FUNCTION: down()
     *
     * PURPOSE:
     * Drops `eye_appointments` and `store_locations`.
     *
     * WHY IT IS REQUIRED:
     * Supports clean migration rollback.
     */
    public function down(): void
    {
        $this->forge->dropTable('eye_appointments', true);
        $this->forge->dropTable('store_locations', true);
    }
}
