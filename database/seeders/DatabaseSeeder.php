<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's demo data.
     */
    public function run(): void
    {
        $password = Hash::make('Password123!');
        $now = now();

        // Allow repeat seeding for demos and Postman regression runs.
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        foreach ([
            'payments', 'booking_slots', 'bookings', 'pricing_rules', 'operating_hours',
            'courts', 'venues', 'auth_tokens', 'settings', 'users',
        ] as $table) {
            DB::table($table)->truncate();
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $tomorrow = $now->copy()->addDay()->toDateString();
        $plusTwo = $now->copy()->addDays(2)->toDateString();
        $plusThree = $now->copy()->addDays(3)->toDateString();
        $minusTwo = $now->copy()->subDays(2)->toDateString();
        $minusFive = $now->copy()->subDays(5)->toDateString();

        DB::transaction(function () use (
            $password, $now, $tomorrow, $plusTwo, $plusThree, $minusTwo, $minusFive
        ): void {
            DB::table('users')->insert([
                [
                    'id' => 1, 'first_name' => 'Platform', 'last_name' => 'Admin',
                    'email' => 'admin@futsalhub.test', 'phone' => '9800000001',
                    'password' => $password, 'role' => 'admin', 'status' => 'active',
                    'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'id' => 2, 'first_name' => 'Sujal', 'last_name' => 'Shrestha',
                    'email' => 'owner@futsalhub.test', 'phone' => '9800000002',
                    'password' => $password, 'role' => 'owner', 'status' => 'active',
                    'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'id' => 3, 'first_name' => 'Anisha', 'last_name' => 'Gurung',
                    'email' => 'owner2@futsalhub.test', 'phone' => '9800000003',
                    'password' => $password, 'role' => 'owner', 'status' => 'active',
                    'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'id' => 4, 'first_name' => 'Nayan', 'last_name' => 'Nembang',
                    'email' => 'customer@futsalhub.test', 'phone' => '9800000004',
                    'password' => $password, 'role' => 'customer', 'status' => 'active',
                    'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'id' => 5, 'first_name' => 'Rita', 'last_name' => 'Karki',
                    'email' => 'rita@futsalhub.test', 'phone' => '9800000005',
                    'password' => $password, 'role' => 'customer', 'status' => 'active',
                    'created_at' => $now, 'updated_at' => $now,
                ],
            ]);

            DB::table('settings')->insert([
                ['setting_key' => 'platform_commission_rate', 'setting_value' => '10.00', 'updated_at' => $now],
                ['setting_key' => 'platform_name', 'setting_value' => 'FutsalHub', 'updated_at' => $now],
                ['setting_key' => 'support_email', 'setting_value' => 'support@futsalhub.test', 'updated_at' => $now],
                ['setting_key' => 'currency', 'setting_value' => 'NPR', 'updated_at' => $now],
            ]);

            DB::table('venues')->insert([
                [
                    'id' => 1, 'owner_id' => 2, 'name' => 'Goalpoint Futsal Arena',
                    'slug' => 'goalpoint-futsal-arena',
                    'description' => 'A floodlit indoor arena in the heart of Baneshwor with changing rooms, parking and a spectator gallery. Perfect for after-work five-a-side games.',
                    'address' => 'Koteshwor Road, Baneshwor', 'city' => 'Kathmandu',
                    'phone' => '9812345670', 'email' => 'hello@goalpoint.test',
                    'cover_image_url' => '/assets/img/venue-1.jpg', 'approval_status' => 'approved',
                    'rejection_reason' => null, 'commission_rate' => null,
                    'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'id' => 2, 'owner_id' => 2, 'name' => "Striker's Dome",
                    'slug' => 'strikers-dome',
                    'description' => 'A premium covered futsal dome in Patan with professional turf, LED lighting and a cafe overlooking the pitch.',
                    'address' => 'Jhamsikhel, Lalitpur', 'city' => 'Lalitpur',
                    'phone' => '9812345671', 'email' => 'play@strikersdome.test',
                    'cover_image_url' => '/assets/img/venue-2.jpg', 'approval_status' => 'approved',
                    'rejection_reason' => null, 'commission_rate' => 12.00,
                    'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'id' => 3, 'owner_id' => 3, 'name' => 'Himalayan Futsal Club',
                    'slug' => 'himalayan-futsal-club',
                    'description' => 'An open-air futsal ground with mountain views, ideal for evening matches and weekend tournaments.',
                    'address' => 'Lakeside Road, Pokhara', 'city' => 'Pokhara',
                    'phone' => '9812345672', 'email' => 'info@himalayanfutsal.test',
                    'cover_image_url' => '/assets/img/venue-3.jpg', 'approval_status' => 'approved',
                    'rejection_reason' => null, 'commission_rate' => null,
                    'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'id' => 4, 'owner_id' => 2, 'name' => 'Bhaktapur Khel Maidan',
                    'slug' => 'bhaktapur-khel-maidan',
                    'description' => 'A community futsal ground near Durbar Square with fresh turf and covered dugouts. Awaiting platform review.',
                    'address' => 'Suryabinayak, Bhaktapur', 'city' => 'Bhaktapur',
                    'phone' => '9812345673', 'email' => 'hello@khelmaidan.test',
                    'cover_image_url' => '/assets/img/venue-1.jpg', 'approval_status' => 'pending',
                    'rejection_reason' => null, 'commission_rate' => null,
                    'created_at' => $now, 'updated_at' => $now,
                ],
            ]);

            DB::table('courts')->insert([
                ['id' => 1, 'venue_id' => 1, 'name' => 'Court A', 'court_type' => 'indoor', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
                ['id' => 2, 'venue_id' => 1, 'name' => 'Court B', 'court_type' => 'indoor', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
                ['id' => 3, 'venue_id' => 2, 'name' => 'Main Arena', 'court_type' => 'indoor', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
                ['id' => 4, 'venue_id' => 3, 'name' => 'Himalayan Ground', 'court_type' => 'outdoor', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
                ['id' => 5, 'venue_id' => 4, 'name' => 'Ground One', 'court_type' => 'outdoor', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ]);

            $hours = [];

            foreach ([1 => ['06:00', '23:00'], 2 => ['06:00', '23:00'], 3 => ['06:00', '22:00'], 4 => ['07:00', '21:00']] as $venueId => [$opens, $closes]) {
                for ($day = 0; $day <= 6; $day++) {
                    $hours[] = [
                        'venue_id' => $venueId,
                        'day_of_week' => $day,
                        'opens_at' => $opens,
                        'closes_at' => $closes,
                        'is_closed' => false,
                    ];
                }
            }

            DB::table('operating_hours')->insert($hours);

            DB::table('pricing_rules')->insert([
                ['id' => 1, 'court_id' => 1, 'name' => 'Day rate', 'start_time' => '06:00', 'end_time' => '17:00', 'hourly_rate' => 1400.00, 'effective_from' => null, 'effective_to' => null, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 2, 'court_id' => 1, 'name' => 'Prime time', 'start_time' => '17:00', 'end_time' => '23:00', 'hourly_rate' => 1800.00, 'effective_from' => null, 'effective_to' => null, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 3, 'court_id' => 2, 'name' => 'Day rate', 'start_time' => '06:00', 'end_time' => '17:00', 'hourly_rate' => 1200.00, 'effective_from' => null, 'effective_to' => null, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 4, 'court_id' => 2, 'name' => 'Prime time', 'start_time' => '17:00', 'end_time' => '23:00', 'hourly_rate' => 1600.00, 'effective_from' => null, 'effective_to' => null, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 5, 'court_id' => 3, 'name' => 'Day rate', 'start_time' => '06:00', 'end_time' => '18:00', 'hourly_rate' => 1600.00, 'effective_from' => null, 'effective_to' => null, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 6, 'court_id' => 3, 'name' => 'Prime time', 'start_time' => '18:00', 'end_time' => '23:00', 'hourly_rate' => 2000.00, 'effective_from' => null, 'effective_to' => null, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 7, 'court_id' => 4, 'name' => 'Day rate', 'start_time' => '06:00', 'end_time' => '16:00', 'hourly_rate' => 1000.00, 'effective_from' => null, 'effective_to' => null, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 8, 'court_id' => 4, 'name' => 'Prime time', 'start_time' => '16:00', 'end_time' => '22:00', 'hourly_rate' => 1400.00, 'effective_from' => null, 'effective_to' => null, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['id' => 9, 'court_id' => 5, 'name' => 'Standard', 'start_time' => '07:00', 'end_time' => '21:00', 'hourly_rate' => 1200.00, 'effective_from' => null, 'effective_to' => null, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('bookings')->insert([
                [
                    'id' => 1, 'reference' => 'FB-DEMO-0001', 'customer_id' => 4, 'venue_id' => 1, 'court_id' => 1,
                    'booking_date' => $tomorrow, 'start_time' => '18:00', 'end_time' => '19:00', 'duration_minutes' => 60,
                    'hourly_rate' => 1800.00, 'subtotal' => 1800.00, 'total_amount' => 1800.00, 'status' => 'confirmed',
                    'commission_rate' => 10.00, 'commission_amount' => 180.00, 'venue_net_amount' => 1620.00,
                    'commission_status' => 'earned', 'expires_at' => null, 'notes' => null, 'cancelled_at' => null,
                    'created_at' => $now->copy()->subDays(2), 'updated_at' => $now->copy()->subDays(2),
                ],
                [
                    'id' => 2, 'reference' => 'FB-DEMO-0002', 'customer_id' => 5, 'venue_id' => 2, 'court_id' => 3,
                    'booking_date' => $plusTwo, 'start_time' => '19:00', 'end_time' => '20:30', 'duration_minutes' => 90,
                    'hourly_rate' => 2000.00, 'subtotal' => 3000.00, 'total_amount' => 3000.00, 'status' => 'confirmed',
                    'commission_rate' => 12.00, 'commission_amount' => 360.00, 'venue_net_amount' => 2640.00,
                    'commission_status' => 'earned', 'expires_at' => null, 'notes' => null, 'cancelled_at' => null,
                    'created_at' => $now->copy()->subDay(), 'updated_at' => $now->copy()->subDay(),
                ],
                [
                    'id' => 3, 'reference' => 'FB-DEMO-0003', 'customer_id' => 4, 'venue_id' => 1, 'court_id' => 2,
                    'booking_date' => $plusThree, 'start_time' => '17:00', 'end_time' => '18:00', 'duration_minutes' => 60,
                    'hourly_rate' => 1600.00, 'subtotal' => 1600.00, 'total_amount' => 1600.00, 'status' => 'pending',
                    'commission_rate' => 0.00, 'commission_amount' => 0.00, 'venue_net_amount' => 0.00,
                    'commission_status' => 'pending', 'expires_at' => $now->copy()->addHours(2), 'notes' => null,
                    'cancelled_at' => null, 'created_at' => $now->copy()->subMinutes(20), 'updated_at' => $now->copy()->subMinutes(20),
                ],
                [
                    'id' => 4, 'reference' => 'FB-DEMO-0004', 'customer_id' => 5, 'venue_id' => 3, 'court_id' => 4,
                    'booking_date' => $minusTwo, 'start_time' => '16:00', 'end_time' => '17:00', 'duration_minutes' => 60,
                    'hourly_rate' => 1400.00, 'subtotal' => 1400.00, 'total_amount' => 1400.00, 'status' => 'completed',
                    'commission_rate' => 10.00, 'commission_amount' => 140.00, 'venue_net_amount' => 1260.00,
                    'commission_status' => 'earned', 'expires_at' => null, 'notes' => null, 'cancelled_at' => null,
                    'created_at' => $now->copy()->subDays(7), 'updated_at' => $now->copy()->subDays(2),
                ],
                [
                    'id' => 5, 'reference' => 'FB-DEMO-0005', 'customer_id' => 4, 'venue_id' => 2, 'court_id' => 3,
                    'booking_date' => $minusFive, 'start_time' => '18:00', 'end_time' => '19:00', 'duration_minutes' => 60,
                    'hourly_rate' => 2000.00, 'subtotal' => 2000.00, 'total_amount' => 2000.00, 'status' => 'cancelled',
                    'commission_rate' => 12.00, 'commission_amount' => 240.00, 'venue_net_amount' => 1760.00,
                    'commission_status' => 'reversed', 'expires_at' => null, 'notes' => null,
                    'cancelled_at' => $now->copy()->subDays(6), 'created_at' => $now->copy()->subDays(9), 'updated_at' => $now->copy()->subDays(6),
                ],
            ]);

            DB::table('booking_slots')->insert([
                ['court_id' => 1, 'booking_date' => $tomorrow, 'slot_start' => '18:00', 'booking_id' => 1],
                ['court_id' => 1, 'booking_date' => $tomorrow, 'slot_start' => '18:30', 'booking_id' => 1],
                ['court_id' => 3, 'booking_date' => $plusTwo, 'slot_start' => '19:00', 'booking_id' => 2],
                ['court_id' => 3, 'booking_date' => $plusTwo, 'slot_start' => '19:30', 'booking_id' => 2],
                ['court_id' => 3, 'booking_date' => $plusTwo, 'slot_start' => '20:00', 'booking_id' => 2],
                ['court_id' => 2, 'booking_date' => $plusThree, 'slot_start' => '17:00', 'booking_id' => 3],
                ['court_id' => 2, 'booking_date' => $plusThree, 'slot_start' => '17:30', 'booking_id' => 3],
                ['court_id' => 4, 'booking_date' => $minusTwo, 'slot_start' => '16:00', 'booking_id' => 4],
                ['court_id' => 4, 'booking_date' => $minusTwo, 'slot_start' => '16:30', 'booking_id' => 4],
            ]);

            DB::table('payments')->insert([
                [
                    'id' => 1, 'booking_id' => 1, 'gateway' => 'mock', 'amount' => 1800.00, 'status' => 'success',
                    'provider_reference' => 'MOCK-SEED-0001', 'provider_payload' => null,
                    'verified_at' => $now->copy()->subDays(2), 'created_at' => $now->copy()->subDays(2), 'updated_at' => $now->copy()->subDays(2),
                ],
                [
                    'id' => 2, 'booking_id' => 2, 'gateway' => 'mock', 'amount' => 3000.00, 'status' => 'success',
                    'provider_reference' => 'MOCK-SEED-0002', 'provider_payload' => null,
                    'verified_at' => $now->copy()->subDay(), 'created_at' => $now->copy()->subDay(), 'updated_at' => $now->copy()->subDay(),
                ],
                [
                    'id' => 3, 'booking_id' => 4, 'gateway' => 'mock', 'amount' => 1400.00, 'status' => 'success',
                    'provider_reference' => 'MOCK-SEED-0003', 'provider_payload' => null,
                    'verified_at' => $now->copy()->subDays(7), 'created_at' => $now->copy()->subDays(7), 'updated_at' => $now->copy()->subDays(7),
                ],
                [
                    'id' => 4, 'booking_id' => 5, 'gateway' => 'mock', 'amount' => 2000.00, 'status' => 'refunded',
                    'provider_reference' => 'MOCK-SEED-0004', 'provider_payload' => null,
                    'verified_at' => $now->copy()->subDays(9), 'created_at' => $now->copy()->subDays(9), 'updated_at' => $now->copy()->subDays(6),
                ],
            ]);
        });
    }
}
