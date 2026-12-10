# FutsalHub — Database Design

**Student:** Nayan Nembang (2511204)  
**Engine:** InnoDB, `utf8mb4`, tested on MariaDB 10.4 (XAMPP)  
**Database:** `futsal_booking`

This document explains the data model behind the FutsalHub booking and management system: the entities, relationships, constraints, booking/payment state machines and the design decisions that protect availability and commission records.

---

## 1. Design goals

1. **Never double-book a court.** Two customers must not be able to hold the same court at the same date and time, including under concurrent requests.
2. **Keep money auditable.** The price, commission rate and net amount at the time of payment must remain available even if the platform rate changes later.
3. **Model the real workflow.** A booking is not confirmed until payment is verified server-side. Holds expire. Cancellations release slots.
4. **Separate supply from demand.** Venue owners manage venues, courts and price bands; customers create bookings against courts.
5. **Support three roles.** Customer, venue owner and platform administrator with different visibility.
6. **Prefer database guarantees over application hope.** Critical invariants are enforced by keys and transactions, not only by controller checks.

---

## 2. Entity-relationship diagram

```mermaid
erDiagram
    USERS ||--o{ AUTH_TOKENS : "issues"
    USERS ||--o{ VENUES : "owns"
    USERS ||--o{ BOOKINGS : "places"
    VENUES ||--o{ COURTS : "contains"
    VENUES ||--o{ OPERATING_HOURS : "opens"
    VENUES ||--o{ BOOKINGS : "receives"
    COURTS ||--o{ PRICING_RULES : "priced by"
    COURTS ||--o{ BOOKING_SLOTS : "locks"
    COURTS ||--o{ BOOKINGS : "booked as"
    BOOKINGS ||--o{ BOOKING_SLOTS : "occupies"
    BOOKINGS ||--o{ PAYMENTS : "paid by"

    USERS {
        int id PK
        varchar first_name
        varchar last_name
        varchar email UK
        varchar phone
        varchar password_hash
        enum role "customer|owner|admin"
        enum status "active|pending|suspended"
        datetime created_at
    }

    AUTH_TOKENS {
        bigint id PK
        int user_id FK
        char token_hash UK
        datetime expires_at
        datetime last_used_at
        datetime created_at
    }

    SETTINGS {
        varchar setting_key PK
        varchar setting_value
        datetime updated_at
    }

    VENUES {
        int id PK
        int owner_id FK
        varchar name
        varchar slug UK
        text description
        varchar address
        varchar city
        varchar phone
        varchar email
        varchar cover_image_url
        enum approval_status "pending|approved|rejected"
        varchar rejection_reason
        decimal commission_rate "NULL = platform default"
        datetime created_at
        datetime updated_at
    }

    COURTS {
        int id PK
        int venue_id FK
        varchar name
        enum court_type "indoor|outdoor"
        enum status "active|inactive"
        datetime created_at
        datetime updated_at
    }

    OPERATING_HOURS {
        int id PK
        int venue_id FK
        tinyint day_of_week "0=Sun..6=Sat"
        time opens_at
        time closes_at
        tinyint is_closed
    }

    PRICING_RULES {
        int id PK
        int court_id FK
        varchar name
        time start_time
        time end_time
        decimal hourly_rate
        date effective_from
        date effective_to
        tinyint is_active
        datetime created_at
        datetime updated_at
    }

    BOOKINGS {
        bigint id PK
        varchar reference UK
        int customer_id FK
        int venue_id FK
        int court_id FK
        date booking_date
        time start_time
        time end_time
        smallint duration_minutes
        decimal hourly_rate
        decimal subtotal
        decimal total_amount
        enum status "pending|confirmed|cancelled|completed|expired"
        decimal commission_rate
        decimal commission_amount
        decimal venue_net_amount
        enum commission_status "pending|earned|reversed"
        datetime expires_at
        varchar notes
        datetime cancelled_at
        datetime created_at
        datetime updated_at
    }

    BOOKING_SLOTS {
        int court_id PK,FK
        date booking_date PK
        time slot_start PK
        bigint booking_id FK
    }

    PAYMENTS {
        bigint id PK
        bigint booking_id FK
        enum gateway "esewa|khalti|mock"
        decimal amount
        enum status "initiated|success|failed|cancelled|refunded"
        varchar provider_reference UK
        longtext provider_payload
        datetime verified_at
        datetime created_at
        datetime updated_at
    }
```

---

## 3. Table-by-table design

### 3.1 `users`

Stores every human account, regardless of role.

| Column | Type | Notes |
|---|---|---|
| `id` | `INT UNSIGNED` PK | Auto-increment. |
| `first_name`, `last_name` | `VARCHAR(80)` | Required display names. |
| `email` | `VARCHAR(190)` | Unique login identifier. `190` supports indexing with `utf8mb4`. |
| `phone` | `VARCHAR(30)` | Optional contact number. |
| `password_hash` | `VARCHAR(255)` | Output of Laravel's `Hash::make()` (bcrypt). Plain passwords are never stored. |
| `role` | `ENUM('customer','owner','admin')` | Drives dashboard routing and API authorization. |
| `status` | `ENUM('active','pending','suspended')` | Suspended accounts cannot authenticate. |
| `created_at`, `updated_at` | `DATETIME` | Audit timestamps. |

Indexes: `uq_users_email`, `idx_users_role_status (role, status)`.

### 3.2 `auth_tokens`

API bearer tokens are random 256-bit strings. Only the SHA-256 hash is stored, so a leaked database dump does not expose usable tokens.

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | |
| `user_id` | `INT UNSIGNED` FK → `users.id` | `ON DELETE CASCADE`. |
| `token_hash` | `CHAR(64)` | Unique SHA-256 digest. |
| `expires_at` | `DATETIME` | 7-day default lifetime. |
| `last_used_at` | `DATETIME` | Updated on each authenticated request. |
| `created_at` | `DATETIME` | |

Indexes: `uq_auth_tokens_hash`, `idx_auth_tokens_user`, `idx_auth_tokens_expiry`.

### 3.3 `settings`

A small key/value table for platform configuration that an administrator can change at runtime.

| Column | Type | Notes |
|---|---|---|
| `setting_key` | `VARCHAR(80)` PK | e.g. `platform_commission_rate`. |
| `setting_value` | `VARCHAR(255)` | Stored as text and cast by the application. |
| `updated_at` | `DATETIME` | |

The default commission is also present in `.env` (`DEFAULT_COMMISSION_RATE`); the database setting is the runtime source used by `SettingRepository::commissionRate()`.

### 3.4 `venues`

The owner's business location. A venue is not publicly bookable until an administrator approves it.

| Column | Type | Notes |
|---|---|---|
| `id` | `INT UNSIGNED` PK | |
| `owner_id` | `INT UNSIGNED` FK → `users.id` | `ON DELETE RESTRICT`; a venue owner cannot be removed while venues exist. |
| `name` | `VARCHAR(160)` | |
| `slug` | `VARCHAR(180)` | Unique public URL key. |
| `description` | `TEXT` | Optional. |
| `address`, `city` | `VARCHAR(255)` / `VARCHAR(80)` | Searchable location fields. |
| `phone`, `email` | Optional contact details shown on the public page. |
| `cover_image_url` | `VARCHAR(500)` | Local asset path in this prototype. |
| `approval_status` | `ENUM('pending','approved','rejected')` | Only `approved` venues appear in public lists and availability. |
| `rejection_reason` | `VARCHAR(500)` | Required by the API when rejecting. |
| `commission_rate` | `DECIMAL(5,2)` | `NULL` means “use the platform default”. Venue-specific override. |
| `created_at`, `updated_at` | `DATETIME` | |

Indexes: `uq_venues_slug`, `idx_venues_owner`, `idx_venues_approval`, `idx_venues_city`.  
Constraint: `chk_venues_commission` keeps the override between 0 and 100.

### 3.5 `courts`

A venue can have multiple courts. Court names are unique within a venue, not globally.

| Column | Type | Notes |
|---|---|---|
| `id` | `INT UNSIGNED` PK | |
| `venue_id` | `INT UNSIGNED` FK → `venues.id` | `ON DELETE CASCADE`. |
| `name` | `VARCHAR(100)` | e.g. “Court A”. |
| `court_type` | `ENUM('indoor','outdoor')` | Display/filter attribute. |
| `status` | `ENUM('active','inactive')` | Inactive courts cannot be booked. |
| `created_at`, `updated_at` | `DATETIME` | |

Indexes: `uq_courts_venue_name (venue_id, name)`, `idx_courts_status`.

### 3.6 `operating_hours`

One row per venue per weekday. Day `0` is Sunday to match PHP's `date('w')`.

| Column | Type | Notes |
|---|---|---|
| `id` | `INT UNSIGNED` PK | |
| `venue_id` | `INT UNSIGNED` FK → `venues.id` | `ON DELETE CASCADE`. |
| `day_of_week` | `TINYINT UNSIGNED` | `0–6`, checked. |
| `opens_at`, `closes_at` | `TIME` | `closes_at > opens_at`. |
| `is_closed` | `TINYINT(1)` | Allows a venue to close on a specific weekday. |

Indexes: `uq_hours_venue_day (venue_id, day_of_week)`.  
Checks: `chk_hours_day`, `chk_hours_order`.

### 3.7 `pricing_rules`

Time-banded pricing for a court. A 30-minute slot uses the rule that contains the slot start time. The effective-date columns allow seasonal or promotional rates later.

| Column | Type | Notes |
|---|---|---|
| `id` | `INT UNSIGNED` PK | |
| `court_id` | `INT UNSIGNED` FK → `courts.id` | `ON DELETE CASCADE`. |
| `name` | `VARCHAR(80)` | e.g. “Peak”, “Off-peak”. |
| `start_time`, `end_time` | `TIME` | Half-open range `[start_time, end_time)`. |
| `hourly_rate` | `DECIMAL(10,2)` | Stored per hour. A 30-minute slot price is `hourly_rate / 2`. |
| `effective_from`, `effective_to` | `DATE` | Optional validity window. |
| `is_active` | `TINYINT(1)` | Allows retiring a band without deleting history. |
| `created_at`, `updated_at` | `DATETIME` | |

Indexes: `idx_pricing_court_time (court_id, start_time, end_time)`.  
Checks: `chk_pricing_rate`, `chk_pricing_order`.

### 3.8 `bookings`

The commercial record of a reservation. It stores snapshots of the financial terms so later rate changes do not rewrite history.

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | |
| `reference` | `VARCHAR(30)` | Human-readable public reference, e.g. `FB-261203-2F31337D`. Unique. |
| `customer_id` | `INT UNSIGNED` FK → `users.id` | `ON DELETE RESTRICT`. |
| `venue_id` | `INT UNSIGNED` FK → `venues.id` | Denormalised for reporting, but always consistent with `court_id`. |
| `court_id` | `INT UNSIGNED` FK → `courts.id` | |
| `booking_date` | `DATE` | |
| `start_time`, `end_time` | `TIME` | `end_time > start_time`. |
| `duration_minutes` | `SMALLINT UNSIGNED` | 30–180 in 30-minute steps. |
| `hourly_rate` | `DECIMAL(10,2)` | Effective hourly rate used for the quote. |
| `subtotal`, `total_amount` | `DECIMAL(10,2)` | Currently equal; the split leaves room for fees/discounts. |
| `status` | `ENUM('pending','confirmed','cancelled','completed','expired')` | See state machine below. |
| `commission_rate` | `DECIMAL(5,2)` | Snapshot of the applicable rate at payment time. |
| `commission_amount` | `DECIMAL(10,2)` | `total_amount × commission_rate / 100`. |
| `venue_net_amount` | `DECIMAL(10,2)` | `total_amount − commission_amount`. |
| `commission_status` | `ENUM('pending','earned','reversed')` | `pending` until payment succeeds. |
| `expires_at` | `DATETIME` | Hold deadline (`BOOKING_HOLD_MINUTES`, default 15). `NULL` for confirmed bookings. |
| `notes` | `VARCHAR(500)` | Optional customer note. |
| `cancelled_at` | `DATETIME` | |
| `created_at`, `updated_at` | `DATETIME` | |

Indexes:
- `uq_bookings_reference`
- `idx_bookings_customer (customer_id, booking_date)`
- `idx_bookings_venue (venue_id, booking_date)`
- `idx_bookings_court_date (court_id, booking_date)`
- `idx_bookings_status`
- `idx_bookings_expiry (status, expires_at)` — supports the hold-expiry sweep.

Checks: `chk_bookings_times`, `chk_bookings_amounts`.

### 3.9 `booking_slots` — the double-booking guarantee

This is the most important table in the design. Every 30-minute block occupied by a booking becomes one row.

| Column | Type | Notes |
|---|---|---|
| `court_id` | `INT UNSIGNED` | Composite PK part 1; FK → `courts.id`. |
| `booking_date` | `DATE` | Composite PK part 2. |
| `slot_start` | `TIME` | Composite PK part 3, always on `:00` or `:30`. |
| `booking_id` | `BIGINT UNSIGNED` FK → `bookings.id` | `ON DELETE CASCADE`. |

```sql
PRIMARY KEY (court_id, booking_date, slot_start)
```

If two transactions try to insert the same court/date/slot, InnoDB blocks one of them and the second insert fails with a duplicate-key error. The service layer catches that (`23000`) and returns:

```json
{
  "success": false,
  "error": {
    "code": "SLOT_UNAVAILABLE",
    "message": "One or more selected slots are no longer available."
  }
}
```

The flow is:

1. Begin transaction.
2. Lock/check the relevant booking and court rows.
3. Insert every 30-minute slot row.
4. Insert the booking (or insert booking first, then slots).
5. Commit.

On failure, the transaction rolls back, so a partially written booking never occupies slots.

Index: `idx_booking_slots_booking (booking_id)` for cascade deletes and booking detail queries.

### 3.10 `payments`

Every gateway attempt is recorded, including failures and cancellations. This supports audit and reconciliation.

| Column | Type | Notes |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | |
| `booking_id` | `BIGINT UNSIGNED` FK → `bookings.id` | `ON DELETE CASCADE`. |
| `gateway` | `ENUM('esewa','khalti','mock')` | |
| `amount` | `DECIMAL(10,2)` | Must match the booking total. |
| `status` | `ENUM('initiated','success','failed','cancelled','refunded')` | |
| `provider_reference` | `VARCHAR(120)` | Unique provider transaction ID / mock reference. |
| `provider_payload` | `LONGTEXT` | JSON audit payload (gateway response, verification metadata). |
| `verified_at` | `DATETIME` | Set only after server-side verification. |
| `created_at`, `updated_at` | `DATETIME` | |

Indexes: `uq_payments_provider_reference`, `idx_payments_booking`, `idx_payments_status`.  
Check: `chk_payments_amount`.

---

## 4. Booking and payment state machines

### Booking

```text
                 payment verified
   pending ─────────────────────────► confirmed
      │                                   │
      │ hold expires                      │ owner/customer cancels
      ▼                                   ▼
   expired                             cancelled
                                          ▲
      │ customer cancels pending           │
      └───────────────────────────────────┘

   confirmed ─── owner marks completed ──► completed
```

- `pending` holds slots until `expires_at`.
- `expired` is written by the hold sweep, which also deletes the slot rows.
- `confirmed` means payment was verified and commission was recorded.
- `cancelled` releases slot rows and reverses commission if it was earned.
- `completed` is terminal and keeps the slot rows for history.
- Only `confirmed` bookings can be marked `completed` by an owner.

### Payment

```text
initiated ──► success
    │
    ├──► failed      (verification declined)
    ├──► cancelled   (customer abandoned)
    └──► refunded    (post-success reversal)
```

Only `success` confirms a booking. A second “complete” call for an already-successful payment returns the existing payment and booking without double-crediting commission.

---

## 5. Commission model

At payment confirmation:

1. Resolve the rate:
   - `venues.commission_rate` if it is not `NULL`;
   - otherwise `settings.platform_commission_rate` (default `10.00`).
2. Calculate:
   - `commission_amount = round(total_amount × rate / 100, 2)`
   - `venue_net_amount = total_amount − commission_amount`
3. Persist the rate, amount, net and `commission_status = 'earned'` **on the booking**.
4. If the booking is later cancelled by the owner or customer, set `commission_status = 'reversed'` and record a refund row where appropriate.

Because the rate is stored on the booking, changing the platform setting tomorrow does not alter yesterday's payout. This is the historical-rate requirement.

---

## 6. Time zone handling

- PHP uses `APP_TIMEZONE` (`Asia/Kathmandu` by default).
- Every MySQL connection issues `SET time_zone = ?` using `DB_TIMEZONE` (`+05:45`).
- This keeps `NOW()`, `expires_at`, token expiry, booking slots and PHP's `time()`/`strtotime()` consistent.
- Without this, a server whose operating system is UTC would produce a 5-hour-45-minute mismatch between database and PHP timestamps.

---

## 7. Normalisation and deliberate denormalisation

**Normalised:**
- Users, venues, courts, operating hours, pricing rules, bookings, slots and payments each have one responsibility.
- Pricing is separated from courts so multiple time bands and effective dates are possible.
- Slot occupancy is separated from the booking header so the database can enforce uniqueness per 30-minute block.

**Deliberately denormalised:**
- `bookings.venue_id` duplicates the venue reached through `court_id`. It makes owner reporting and joins simpler while remaining consistent because it is written from the selected court.
- `bookings.hourly_rate`, `subtotal`, `total_amount`, `commission_rate`, `commission_amount` and `venue_net_amount` are snapshots. This is intentional: financial history must not change when pricing or commission settings change.
- `pricing_rules.hourly_rate` stores a rate per hour while the UI and availability API expose a half-hour price. The conversion is a presentation rule.

---

## 8. Seed data

`database/seeders/DatabaseSeeder.php` creates a realistic demo dataset:

- 5 users: 1 admin, 2 owners, 2 customers.
- 4 venues:
  - Goalpoint Futsal Arena (Kathmandu, approved)
  - Striker's Dome (Lalitpur, approved)
  - Himalayan Futsal Club (Pokhara, approved)
  - Bhaktapur Khel Maidan (Bhaktapur, pending admin approval)
- 5 courts across the venues.
- Weekday operating hours (06:00–23:00).
- 9 pricing rules covering standard and peak bands.
- 5 bookings covering confirmed, pending, completed and cancelled states.
- 9 occupied slot rows.
- 4 payment rows covering success and refunded states.

All demo passwords are `Password123!`.

Pending booking `FB-DEMO-0003` is intentionally left payable so the checkout and mock gateway can be demonstrated. Re-running `php artisan db:seed` refreshes the hold window.

---

## 9. Why not store a single `start_time`/`end_time` only?

A range-only booking table cannot express “this exact 30-minute block is taken” in a way that a unique key can enforce. Two ranges can overlap without sharing endpoints, and MySQL/MariaDB do not support exclusion constraints for arbitrary ranges in the way PostgreSQL does.

The slot table converts the range into discrete, uniquely keyed rows. This makes the invariant simple, portable and fast:

```sql
INSERT INTO booking_slots (court_id, booking_date, slot_start, booking_id)
VALUES (?, ?, ?, ?);
```

The composite primary key does the rest. The application still validates that requested slots are contiguous, priced and inside opening hours before inserting.

---

## 10. Future schema work

- Add `venue_images` for a gallery instead of a single cover URL.
- Add `reviews` with a booking-bound review constraint.
- Add `payouts` / `payout_items` to model settlement to owners.
- Add `notifications` for email/SMS outbox processing.
- Add `refunds` with gateway reference and reconciliation status.
- Add `audit_logs` for administrative actions.
- Consider a `booking_status_history` table if the audit requirement grows beyond the current timestamps.
