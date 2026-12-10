-- FutsalHub — development seed data
-- All demo accounts use the password: Password123!

USE futsal_booking;

SET @password = '$2y$12$OS4vbwkSM2323.aezovT2.fb6JuesH.tfWiiiekltnV1a6p8UlDMe';

INSERT INTO users (id, first_name, last_name, email, phone, password_hash, role, status) VALUES
(1, 'Platform', 'Admin', 'admin@futsalhub.test', '9800000001', @password, 'admin', 'active'),
(2, 'Sujal', 'Shrestha', 'owner@futsalhub.test', '9800000002', @password, 'owner', 'active'),
(3, 'Anisha', 'Gurung', 'owner2@futsalhub.test', '9800000003', @password, 'owner', 'active'),
(4, 'Nayan', 'Nembang', 'customer@futsalhub.test', '9800000004', @password, 'customer', 'active'),
(5, 'Rita', 'Karki', 'rita@futsalhub.test', '9800000005', @password, 'customer', 'active');

INSERT INTO settings (setting_key, setting_value) VALUES
('platform_commission_rate', '10.00'),
('platform_name', 'FutsalHub'),
('support_email', 'support@futsalhub.test'),
('currency', 'NPR');

INSERT INTO venues (id, owner_id, name, slug, description, address, city, phone, email, cover_image_url, approval_status, commission_rate) VALUES
(1, 2, 'Goalpoint Futsal Arena', 'goalpoint-futsal-arena',
 'A floodlit indoor arena in the heart of Baneshwor with changing rooms, parking and a spectator gallery. Perfect for after-work five-a-side games.',
 'Koteshwor Road, Baneshwor', 'Kathmandu', '9812345670', 'hello@goalpoint.test', '/assets/img/venue-1.jpg', 'approved', NULL),
(2, 2, 'Striker''s Dome', 'strikers-dome',
 'A premium covered futsal dome in Patan with professional turf, LED lighting and a cafe overlooking the pitch.',
 'Jhamsikhel, Lalitpur', 'Lalitpur', '9812345671', 'play@strikersdome.test', '/assets/img/venue-2.jpg', 'approved', 12.00),
(3, 3, 'Himalayan Futsal Club', 'himalayan-futsal-club',
 'An open-air futsal ground with mountain views, ideal for evening matches and weekend tournaments.',
 'Lakeside Road, Pokhara', 'Pokhara', '9812345672', 'info@himalayanfutsal.test', '/assets/img/venue-3.jpg', 'approved', NULL),
(4, 2, 'Bhaktapur Khel Maidan', 'bhaktapur-khel-maidan',
 'A community futsal ground near Durbar Square with fresh turf and covered dugouts. Awaiting platform review.',
 'Suryabinayak, Bhaktapur', 'Bhaktapur', '9812345673', 'hello@khelmaidan.test', '/assets/img/venue-1.jpg', 'pending', NULL);

INSERT INTO courts (id, venue_id, name, court_type, status) VALUES
(1, 1, 'Court A', 'indoor', 'active'),
(2, 1, 'Court B', 'indoor', 'active'),
(3, 2, 'Main Arena', 'indoor', 'active'),
(4, 3, 'Himalayan Ground', 'outdoor', 'active'),
(5, 4, 'Ground One', 'outdoor', 'active');

-- Every venue opens 06:00–23:00, seven days a week.
INSERT INTO operating_hours (venue_id, day_of_week, opens_at, closes_at, is_closed) VALUES
(1,0,'06:00','23:00',0),(1,1,'06:00','23:00',0),(1,2,'06:00','23:00',0),(1,3,'06:00','23:00',0),(1,4,'06:00','23:00',0),(1,5,'06:00','23:00',0),(1,6,'06:00','23:00',0),
(2,0,'06:00','23:00',0),(2,1,'06:00','23:00',0),(2,2,'06:00','23:00',0),(2,3,'06:00','23:00',0),(2,4,'06:00','23:00',0),(2,5,'06:00','23:00',0),(2,6,'06:00','23:00',0),
(3,0,'06:00','22:00',0),(3,1,'06:00','22:00',0),(3,2,'06:00','22:00',0),(3,3,'06:00','22:00',0),(3,4,'06:00','22:00',0),(3,5,'06:00','22:00',0),(3,6,'06:00','22:00',0),
(4,0,'07:00','21:00',0),(4,1,'07:00','21:00',0),(4,2,'07:00','21:00',0),(4,3,'07:00','21:00',0),(4,4,'07:00','21:00',0),(4,5,'07:00','21:00',0),(4,6,'07:00','21:00',0);

INSERT INTO pricing_rules (id, court_id, name, start_time, end_time, hourly_rate, is_active) VALUES
(1, 1, 'Day rate',  '06:00', '17:00', 1400.00, 1),
(2, 1, 'Prime time', '17:00', '23:00', 1800.00, 1),
(3, 2, 'Day rate',  '06:00', '17:00', 1200.00, 1),
(4, 2, 'Prime time', '17:00', '23:00', 1600.00, 1),
(5, 3, 'Day rate',  '06:00', '18:00', 1600.00, 1),
(6, 3, 'Prime time', '18:00', '23:00', 2000.00, 1),
(7, 4, 'Day rate',  '06:00', '16:00', 1000.00, 1),
(8, 4, 'Prime time', '16:00', '22:00', 1400.00, 1),
(9, 5, 'Standard',  '07:00', '21:00', 1200.00, 1);

INSERT INTO bookings
(id, reference, customer_id, venue_id, court_id, booking_date, start_time, end_time, duration_minutes,
 hourly_rate, subtotal, total_amount, status, commission_rate, commission_amount, venue_net_amount,
 commission_status, expires_at, created_at)
VALUES
(1, 'FB-DEMO-0001', 4, 1, 1, CURDATE() + INTERVAL 1 DAY, '18:00', '19:00', 60,
 1800.00, 1800.00, 1800.00, 'confirmed', 10.00, 180.00, 1620.00, 'earned', NULL, NOW() - INTERVAL 2 DAY),
(2, 'FB-DEMO-0002', 5, 2, 3, CURDATE() + INTERVAL 2 DAY, '19:00', '20:30', 90,
 2000.00, 3000.00, 3000.00, 'confirmed', 12.00, 360.00, 2640.00, 'earned', NULL, NOW() - INTERVAL 1 DAY),
(3, 'FB-DEMO-0003', 4, 1, 2, CURDATE() + INTERVAL 3 DAY, '17:00', '18:00', 60,
 1600.00, 1600.00, 1600.00, 'pending', 0.00, 0.00, 0.00, 'pending', NOW() + INTERVAL 2 HOUR, NOW() - INTERVAL 20 MINUTE),
(4, 'FB-DEMO-0004', 5, 3, 4, CURDATE() - INTERVAL 2 DAY, '16:00', '17:00', 60,
 1400.00, 1400.00, 1400.00, 'completed', 10.00, 140.00, 1260.00, 'earned', NULL, NOW() - INTERVAL 7 DAY),
(5, 'FB-DEMO-0005', 4, 2, 3, CURDATE() - INTERVAL 5 DAY, '18:00', '19:00', 60,
 2000.00, 2000.00, 2000.00, 'cancelled', 12.00, 240.00, 1760.00, 'reversed', NULL, NOW() - INTERVAL 9 DAY);

INSERT INTO booking_slots (court_id, booking_date, slot_start, booking_id) VALUES
(1, CURDATE() + INTERVAL 1 DAY, '18:00', 1),
(1, CURDATE() + INTERVAL 1 DAY, '18:30', 1),
(3, CURDATE() + INTERVAL 2 DAY, '19:00', 2),
(3, CURDATE() + INTERVAL 2 DAY, '19:30', 2),
(3, CURDATE() + INTERVAL 2 DAY, '20:00', 2),
(2, CURDATE() + INTERVAL 3 DAY, '17:00', 3),
(2, CURDATE() + INTERVAL 3 DAY, '17:30', 3),
(4, CURDATE() - INTERVAL 2 DAY, '16:00', 4),
(4, CURDATE() - INTERVAL 2 DAY, '16:30', 4);

INSERT INTO payments (id, booking_id, gateway, amount, status, provider_reference, verified_at, created_at) VALUES
(1, 1, 'mock', 1800.00, 'success', 'MOCK-SEED-0001', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY),
(2, 2, 'mock', 3000.00, 'success', 'MOCK-SEED-0002', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY),
(3, 4, 'mock', 1400.00, 'success', 'MOCK-SEED-0003', NOW() - INTERVAL 7 DAY, NOW() - INTERVAL 7 DAY),
(4, 5, 'mock', 2000.00, 'refunded', 'MOCK-SEED-0004', NOW() - INTERVAL 9 DAY, NOW() - INTERVAL 9 DAY);

ALTER TABLE users AUTO_INCREMENT = 6;
ALTER TABLE venues AUTO_INCREMENT = 5;
ALTER TABLE courts AUTO_INCREMENT = 6;
ALTER TABLE pricing_rules AUTO_INCREMENT = 10;
ALTER TABLE bookings AUTO_INCREMENT = 6;
ALTER TABLE payments AUTO_INCREMENT = 5;
