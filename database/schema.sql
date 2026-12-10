-- FutsalHub — MySQL schema
-- Student: Nayan Nembang (2511204)
-- Engine: InnoDB / utf8mb4. Tested on MariaDB 10.4 (XAMPP).

CREATE DATABASE IF NOT EXISTS futsal_booking
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE futsal_booking;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS booking_slots;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS pricing_rules;
DROP TABLE IF EXISTS operating_hours;
DROP TABLE IF EXISTS courts;
DROP TABLE IF EXISTS venues;
DROP TABLE IF EXISTS auth_tokens;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    first_name VARCHAR(80) NOT NULL,
    last_name VARCHAR(80) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(30) NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer', 'owner', 'admin') NOT NULL DEFAULT 'customer',
    status ENUM('active', 'pending', 'suspended') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role_status (role, status)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE settings (
    setting_key VARCHAR(80) NOT NULL,
    setting_value VARCHAR(255) NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (setting_key)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE auth_tokens (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    last_used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_auth_tokens_hash (token_hash),
    KEY idx_auth_tokens_user (user_id),
    KEY idx_auth_tokens_expiry (expires_at),
    CONSTRAINT fk_auth_tokens_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE venues (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    owner_id INT UNSIGNED NOT NULL,
    name VARCHAR(160) NOT NULL,
    slug VARCHAR(180) NOT NULL,
    description TEXT NULL,
    address VARCHAR(255) NOT NULL,
    city VARCHAR(80) NOT NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(190) NULL,
    cover_image_url VARCHAR(500) NULL,
    approval_status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    rejection_reason VARCHAR(500) NULL,
    commission_rate DECIMAL(5, 2) NULL COMMENT 'NULL = use platform default',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_venues_slug (slug),
    KEY idx_venues_owner (owner_id),
    KEY idx_venues_approval (approval_status),
    KEY idx_venues_city (city),
    CONSTRAINT fk_venues_owner FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT chk_venues_commission CHECK (commission_rate IS NULL OR (commission_rate >= 0 AND commission_rate <= 100))
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE courts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    venue_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    court_type ENUM('indoor', 'outdoor') NOT NULL DEFAULT 'indoor',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_courts_venue_name (venue_id, name),
    KEY idx_courts_status (status),
    CONSTRAINT fk_courts_venue FOREIGN KEY (venue_id) REFERENCES venues (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE operating_hours (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    venue_id INT UNSIGNED NOT NULL,
    day_of_week TINYINT UNSIGNED NOT NULL COMMENT '0 = Sunday, 6 = Saturday',
    opens_at TIME NOT NULL,
    closes_at TIME NOT NULL,
    is_closed TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hours_venue_day (venue_id, day_of_week),
    CONSTRAINT fk_hours_venue FOREIGN KEY (venue_id) REFERENCES venues (id) ON DELETE CASCADE,
    CONSTRAINT chk_hours_day CHECK (day_of_week BETWEEN 0 AND 6),
    CONSTRAINT chk_hours_order CHECK (closes_at > opens_at)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE pricing_rules (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    court_id INT UNSIGNED NOT NULL,
    name VARCHAR(80) NOT NULL DEFAULT 'Standard',
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    hourly_rate DECIMAL(10, 2) NOT NULL,
    effective_from DATE NULL,
    effective_to DATE NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_pricing_court_time (court_id, start_time, end_time),
    CONSTRAINT fk_pricing_court FOREIGN KEY (court_id) REFERENCES courts (id) ON DELETE CASCADE,
    CONSTRAINT chk_pricing_rate CHECK (hourly_rate >= 0),
    CONSTRAINT chk_pricing_order CHECK (end_time > start_time)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE bookings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    reference VARCHAR(30) NOT NULL,
    customer_id INT UNSIGNED NOT NULL,
    venue_id INT UNSIGNED NOT NULL,
    court_id INT UNSIGNED NOT NULL,
    booking_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    duration_minutes SMALLINT UNSIGNED NOT NULL,
    hourly_rate DECIMAL(10, 2) NOT NULL DEFAULT 0,
    subtotal DECIMAL(10, 2) NOT NULL DEFAULT 0,
    total_amount DECIMAL(10, 2) NOT NULL DEFAULT 0,
    status ENUM('pending', 'confirmed', 'cancelled', 'completed', 'expired') NOT NULL DEFAULT 'pending',
    commission_rate DECIMAL(5, 2) NOT NULL DEFAULT 0,
    commission_amount DECIMAL(10, 2) NOT NULL DEFAULT 0,
    venue_net_amount DECIMAL(10, 2) NOT NULL DEFAULT 0,
    commission_status ENUM('pending', 'earned', 'reversed') NOT NULL DEFAULT 'pending',
    expires_at DATETIME NULL,
    notes VARCHAR(500) NULL,
    cancelled_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_bookings_reference (reference),
    KEY idx_bookings_customer (customer_id, booking_date),
    KEY idx_bookings_venue (venue_id, booking_date),
    KEY idx_bookings_court_date (court_id, booking_date),
    KEY idx_bookings_status (status),
    KEY idx_bookings_expiry (status, expires_at),
    CONSTRAINT fk_bookings_customer FOREIGN KEY (customer_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_bookings_venue FOREIGN KEY (venue_id) REFERENCES venues (id) ON DELETE RESTRICT,
    CONSTRAINT fk_bookings_court FOREIGN KEY (court_id) REFERENCES courts (id) ON DELETE RESTRICT,
    CONSTRAINT chk_bookings_times CHECK (end_time > start_time),
    CONSTRAINT chk_bookings_amounts CHECK (subtotal >= 0 AND total_amount >= 0 AND commission_amount >= 0 AND venue_net_amount >= 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- One row per 30-minute slot. The composite primary key is the database-level
-- guarantee that two active bookings can never occupy the same court slot.
CREATE TABLE booking_slots (
    court_id INT UNSIGNED NOT NULL,
    booking_date DATE NOT NULL,
    slot_start TIME NOT NULL,
    booking_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (court_id, booking_date, slot_start),
    KEY idx_booking_slots_booking (booking_id),
    CONSTRAINT fk_booking_slots_booking FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE CASCADE,
    CONSTRAINT fk_booking_slots_court FOREIGN KEY (court_id) REFERENCES courts (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE payments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id BIGINT UNSIGNED NOT NULL,
    gateway ENUM('esewa', 'khalti', 'mock') NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    status ENUM('initiated', 'success', 'failed', 'cancelled', 'refunded') NOT NULL DEFAULT 'initiated',
    provider_reference VARCHAR(120) NULL,
    provider_payload LONGTEXT NULL,
    verified_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payments_provider_reference (provider_reference),
    KEY idx_payments_booking (booking_id),
    KEY idx_payments_status (status),
    CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE CASCADE,
    CONSTRAINT chk_payments_amount CHECK (amount >= 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
