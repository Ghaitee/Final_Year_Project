# MaiDaan

A web-based futsal court booking and management system built as the practical artefact for **6CS007 Project and Professionalism**.

| | |
|---|---|
| **Student** | Nayan Nembang (2511204) |
| **Programme** | BSc (Hons) Computer Science |
| **College** | Biratnagar International College |
| **Supervisor** | Bishal Jimee |
| **Stack** | PHP 8.5, Laravel 13, MySQL/MariaDB, Blade, HTML5, CSS3, vanilla JavaScript |
| **Automated tests** | PHPUnit feature suite (35 tests / 477 assertions) + Postman collection verified with Newman (62 requests / 176 assertions) |

The application gives players a live availability and checkout flow, gives venue owners a management studio, and gives the platform administrator an approval and moderation console.

---

## 1. Log book deliverables covered

Weekly evidence is kept in [`docs/logbook/`](docs/logbook/README.md), linking each week's assigned modules to the implementation and tests:

| Week ending | Focus | Entry |
|---|---|---|
| 11 December 2026 | Authentication, admin and user modules | [`docs/logbook/2026-12-11-auth-admin-user.md`](docs/logbook/2026-12-11-auth-admin-user.md) |
| 25 December 2026 | Venue owner dashboard, management workflows and automated tests | [`docs/logbook/2026-12-25-owner-dashboard.md`](docs/logbook/2026-12-25-owner-dashboard.md) |

Core project artefacts remain in `resources/views/` (Blade templates), `public/assets/css/` (design system), `app/` (controllers, models, repositories, services, middleware), `database/migrations/` and `database/seeders/DatabaseSeeder.php`, `postman/` (collection, environment and generator), `tests/` (PHPUnit feature suite) and the reference docs in [`docs/`](docs/).

---

## 2. Features

### Players (customers)
- Browse approved venues with search and city filters.
- View venue details, amenities, opening hours, courts and price bands.
- Check live 30-minute availability for a chosen court and date.
- Select a contiguous slot (30–180 minutes) and create a held booking.
- Complete payment through the mock gateway, which follows the same server-side confirmation pattern intended for eSewa/Khalti.
- View upcoming bookings, booking history, payment history and a printable receipt-style detail page.
- Cancel pending/confirmed bookings before the slot starts.

### Venue owners
- Owner dashboard with net earnings, gross booking value, commission paid and upcoming bookings.
- Filter owned bookings by status, open any booking detail, mark confirmed bookings completed or cancel pending/confirmed bookings (cancel releases slots and reverses earned commission).
- Manage a portfolio of venues (create new venues for admin approval, edit details and cover image); rejected venues show the admin's rejection reason.
- See whether each venue uses a commission override or the platform default.
- Add and edit courts, including type and active/inactive status.
- Add and edit 30-minute pricing rules.
- Edit the seven-day opening-hours schedule; closed days produce no availability.
- See bookings across all owned venues.

### Platform administrator
- Platform stats: commission earned, gross booking value, total bookings, venue counts.
- Approve or reject venue applications with a rejection reason.
- Inspect venue performance and recent bookings.
- Suspend/reactivate non-admin accounts.
- Change the default commission rate and set or clear a per-venue override; venue-specific rates take precedence and historical bookings retain their stored rate.

### Engineering
- Laravel 13 application with MVC structure, Eloquent models, query builder and service layer.
- Bearer-token authentication for the JSON API; session authentication for the server-rendered pages.
- CSRF protection for session-authenticated state changes, with a custom `VerifyApiCsrf` middleware that exempts bearer clients.
- Password hashing through Laravel's `Hash` facade (bcrypt).
- Hashed API tokens (SHA-256) with expiry.
- Prepared statements everywhere; Blade output escaping.
- Server-calculated totals, prices, commission and net amounts.
- Database-enforced double-booking prevention through the `booking_slots` composite primary key.
- Structured JSON errors with validation details.
- Availability excludes booked slots correctly on MariaDB (`HH:MM:SS` normalized to `HH:MM` before matching slot keys).
- PHPUnit feature suite (35 tests, 477 assertions) running against a dedicated MySQL/MariaDB test database (`futsal_booking_test`).
- Responsive layouts for desktop, tablet and mobile.

---

## 3. Quick start

### Requirements
- PHP **8.2+** with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo` (tested on PHP 8.5.13).
- Composer 2.
- MySQL 5.7+ or MariaDB 10.4+ (tested on MariaDB 10.4.32 shipped with XAMPP).
- A modern browser.
- Optional: Node.js/npm for the Newman command-line API run, or the Postman desktop app.

### 3.1 Start the database
Start MySQL/MariaDB from the XAMPP control panel, or from a terminal:

```powershell
C:\xampp\mysql\bin\mysqld.exe --defaults-file=C:\xampp\mysql\bin\my.ini --standalone
```

The default configuration expects:

```text
host: 127.0.0.1
port: 3306
database: futsal_booking
username: root
password: (empty)
```

### 3.2 Install dependencies and configure the environment
```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Adjust `DB_*` values in `.env` if your database credentials differ.

`DB_TIMEZONE=+05:45` keeps the MySQL session time aligned with `APP_TIMEZONE=Asia/Kathmandu`. Do not remove it unless you change both settings together.

### 3.3 Install the schema and demo data
```powershell
php artisan migrate --seed
```

> **Warning:** the seeder truncates the MaiDaan tables. Run it only on a development machine. If the database still contains legacy tables or schema from the earlier custom-PHP prototype, rebuild it once with `php artisan migrate:fresh --seed --force`.

Expected output ends with:

```text
INFO  Seeding database.
```

### 3.4 Run the application
```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Open <http://127.0.0.1:8000>.

If `php` is not on your PATH, use the Herd Lite or XAMPP binary, for example:

```powershell
C:\xampp\php\php.exe artisan serve --host=127.0.0.1 --port=8000
```

### Optional: Apache / XAMPP virtual host
Point a virtual host at the `public` directory and enable `mod_rewrite` and `AllowOverride All`.

Example `httpd-vhosts.conf` entry:

```apache
<VirtualHost *:80>
    ServerName maidaan.test
    DocumentRoot "C:/Users/nayan/OneDrive/Desktop/Default Project/public"
    <Directory "C:/Users/nayan/OneDrive/Desktop/Default Project/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Then add `127.0.0.1 maidaan.test` to `C:\Windows\System32\drivers\etc\hosts` and set `APP_URL=http://maidaan.test` in `.env`.

---

## 4. Demo accounts

All seeded accounts use the password **`Password123!`**.

| Role | Email | Landing page |
|---|---|---|
| Platform admin | `admin@maidaan.test` | `/admin/dashboard` |
| Venue owner | `owner@maidaan.test` | `/owner/dashboard` |
| Venue owner (second) | `owner2@maidaan.test` | `/owner/dashboard` |
| Player | `customer@maidaan.test` | `/dashboard` |
| Player (second) | `rita@maidaan.test` | `/dashboard` |

The login page includes one-click demo buttons that fill and submit these credentials.

Seed bookings use references `FB-DEMO-0001` to `FB-DEMO-0005`. `FB-DEMO-0003` is a pending hold that can be used to demonstrate checkout and the mock payment screen.

---

## 5. Postman API testing

### Import
1. Open Postman → **Import**.
2. Import `postman/MaiDaan.postman_collection.json`.
3. Import `postman/MaiDaan-Local.postman_environment.json`.
4. Select the **MaiDaan Local** environment in the top-right environment selector.
5. Make sure the Laravel server is running on `http://127.0.0.1:8000`.

### Run
Run the folders **in order** with the Collection Runner:

1. `00 · Health & auth`
2. `01 · Public discovery`
3. `02 · Customer booking & payment`
4. `03 · Venue owner`
5. `04 · Platform admin`
6. `05 · Negative & role checks`

The collection writes these values into the active environment as it runs: bearer tokens (including the second owner), venue slug, court ID, booking date, availability slots, booking reference/ID, payment ID, owner venue/court IDs, and the admin moderation target.

### Expected result
The collection contains **62 requests** and **176 assertions**. A clean run finishes with **0 failures**. See [`docs/testing.md`](docs/testing.md) for the latest run, requirement traceability and the usability/performance checklist.

### Command line (Newman)
```powershell
npx newman run postman/MaiDaan.postman_collection.json `
  -e postman/MaiDaan-Local.postman_environment.json `
  --reporters cli
```

The Postman run creates a throwaway player, a booking, a cancellation and a test venue, and exercises venue/court/pricing edits, opening hours, per-venue commission overrides, owner booking status transitions and cross-owner isolation checks. Run `php artisan db:seed` afterwards to restore the clean demo dataset.

### Rebuilding the collection
`postman/build.php` is the source of truth for the collection and environment. After editing it:

```powershell
php postman/build.php
```

---

## 6. PHPUnit feature suite

The repository includes a PHPUnit feature suite that runs against a dedicated MySQL/MariaDB database, `futsal_booking_test`, so the development database `futsal_booking` is never touched by tests.

- Configuration: `phpunit.xml`, `.env.testing`, `tests/bootstrap.php`
- Base class: `tests/TestCase.php` (migrates the test schema, seeds demo data and refuses to run unless the connection is MySQL on `futsal_booking_test`)
- Coverage:
  - `tests/Feature/OwnerDashboardApiTest.php` — role guards, scoped stats/venues/bookings, status filter and invalid filter.
  - `tests/Feature/OwnerVenueManagementTest.php` — venue/court/pricing/hours validation, field normalisation, duplicate courts, unique/regenerated slugs and cross-owner isolation.
  - `tests/Feature/BookingWorkflowTest.php` — booked-slot availability regression, cancellation slot release, completed-booking lock, commission reversal and role rules.
  - `tests/Feature/OwnerDashboardWebTest.php` — Blade rendering, filter state, invalid-status fallback, rejection notice, login/role gates and booking-detail commission visibility.

Run the suite:

```powershell
php artisan test
```

Expected result on a clean checkout (after `composer install` and with MariaDB/MySQL running):

```text
Tests:    35 passed (477 assertions)
```

`tests/bootstrap.php` creates `futsal_booking_test` on demand using the credentials in `.env.testing` (falling back to `.env`). Each test migrates and seeds the test database, so the production-like development database `futsal_booking` is left untouched.

---

## 7. Payment integration status

The proposal specifies **eSewa/Khalti sandbox integration** in a later phase. No merchant credentials were supplied with this submission, so the production adapters are deliberately disabled and the application ships with a clearly labelled test gateway.

Current behaviour:

| Gateway | Behaviour |
|---|---|
| `mock` | Enabled. Creates a payment record, opens `/payment/mock/{id}`, and completes only through a server-side verification endpoint. Demonstrates success, failure and cancellation outcomes. |
| `esewa` | Returns `503 GATEWAY_NOT_CONFIGURED` until `ESEWA_MERCHANT_CODE` / `ESEWA_SECRET_KEY` are provided. |
| `khalti` | Returns `503 GATEWAY_NOT_CONFIGURED` until `KHALTI_PUBLIC_KEY` / `KHALTI_SECRET_KEY` are provided. |
| callbacks | The `/api/payments/callback/{gateway}` endpoint is scaffolded and returns `501` until the gateway-specific signature verification is implemented. |

The mock flow calls the same `PaymentService::completeMock()` transaction that a real callback would use, so booking confirmation, commission calculation and slot locking are exercised end to end.

**No real money is charged.**

---

## 8. Project structure

```text
.
├── app/
│   ├── Exceptions/ApiException.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/              JSON API controllers
│   │   │   └── Web/              server-rendered page controllers
│   │   └── Middleware/           API user resolution and API CSRF
│   ├── Models/                   Eloquent models
│   ├── Repositories/             query-builder access per aggregate
│   ├── Services/                 booking, payment and commission business rules
│   └── Support/                  helpers, API auth and response utilities
├── bootstrap/app.php             middleware, routing and exception configuration
├── config/                       application, booking, payment and commission settings
├── database/
│   ├── migrations/               table definitions and constraints
│   └── seeders/DatabaseSeeder.php
├── docs/
│   ├── api.md                    API reference
│   ├── database-design.md        data model and design rationale
│   ├── testing.md                test evidence and evaluation
│   └── logbook/                  weekly supervisor evidence entries
├── postman/
│   ├── MaiDaan.postman_collection.json
│   ├── MaiDaan-Local.postman_environment.json
│   └── build.php                 regenerates the two JSON files
├── public/
│   └── assets/                   CSS, JavaScript, images, favicon
├── resources/views/              Blade templates
├── routes/
│   ├── api.php                   `/api/*`
│   ├── web.php                   page routes
│   └── console.php
├── tests/
│   ├── Feature/                  PHPUnit feature tests
│   ├── Unit/                     PHPUnit unit tests
│   ├── TestCase.php              test DB guard, seeding and auth helpers
│   └── bootstrap.php             creates the test database on demand
├── .env.example
├── .env.testing                  PHPUnit environment (`futsal_booking_test`)
├── artisan
├── composer.json
├── phpunit.xml
└── README.md
```

---

## 9. Database in one minute

The full data dictionary is in [`docs/database-design.md`](docs/database-design.md).

- `users`, `auth_tokens`, `settings` — identity and platform configuration.
- `venues`, `courts`, `operating_hours`, `pricing_rules` — the supply side.
- `bookings` — commercial record of a reservation with snapshotted rate, commission and net amount.
- `booking_slots` — one row per occupied 30-minute slot; its composite primary key is the anti-double-booking guarantee.
- `payments` — every gateway attempt, including failed and cancelled attempts, for audit.

The key constraint is:

```sql
PRIMARY KEY (court_id, booking_date, slot_start)
```

Two active bookings cannot write the same court/date/slot row, even if two requests arrive at the same instant. The service layer also uses transactions and duplicate-key handling to turn that constraint into a clean `409 SLOT_UNAVAILABLE` response.

---

## 10. Security notes

- Passwords are hashed with Laravel's `Hash` facade (bcrypt by default).
- API bearer tokens are random 256-bit values; only their SHA-256 hashes are stored.
- Session cookies are `HttpOnly` and `SameSite=Lax`; set `SESSION_SECURE_COOKIE=true` behind HTTPS.
- Session-authenticated `POST`/`PUT`/`PATCH`/`DELETE` requests require a CSRF token (`X-CSRF-Token` or `_csrf`). Bearer-token requests and the login/register endpoints are exempt.
- Role checks run on the server for every owner/admin action; the UI is not the security boundary.
- Prices, durations, totals and commission are calculated server-side; client-supplied amounts are ignored.
- All SQL uses prepared statements, and Blade escapes output by default.
- Error responses never expose stack traces unless `APP_DEBUG=true`.

### Known limitations
- eSewa/Khalti live sandbox redirect and signature verification are pending merchant credentials.
- No email/SMS notifications.
- Refunds are recorded as `refunded` payment rows; automated gateway refunds are out of scope.
- The mock gateway is for demonstration only and must be disabled in a production environment (`PAYMENT_MOCK_ENABLED=false`).
- The PHPUnit suite requires a MySQL/MariaDB server (it exercises the same MySQL-specific SQL as the application) and runs only against the dedicated `futsal_booking_test` database.

---

## 11. Useful commands

```powershell
# Rebuild demo data (destructive)
php artisan db:seed

# Rebuild schema and demo data from scratch
php artisan migrate:fresh --seed --force

# Run the PHPUnit feature suite (uses futsal_booking_test, never the dev DB)
php artisan test

# Start the development server
php artisan serve --host=127.0.0.1 --port=8000

# Run the API regression suite
npx newman run postman/MaiDaan.postman_collection.json `
  -e postman/MaiDaan-Local.postman_environment.json `
  --reporters cli

# Regenerate the Postman JSON files
php postman/build.php

# Quick API health check
Invoke-RestMethod http://127.0.0.1:8000/api/health
```

---

## 12. Image credits

The photographs in `public/assets/img/` are placeholder images used for academic demonstration and were resized for the layout. They were sourced from Wikimedia Commons. In particular, `venue-3.jpg` is a resized copy of **“Pistas de futsal del Complejo Deportivo Sur”** (CC BY-SA 4.0). The original file pages for the other placeholders were not retained during the build.

Before publishing or redistributing this project, replace the placeholders with your own venue photography or verify and preserve each original file's author and licence. Image credits do not affect the assessed application code.

---

## 13. Academic note

This repository is a student project submitted for **6CS007 Project and Professionalism**. The mock payment gateway and seeded accounts exist solely to demonstrate the workflows without live merchant credentials or real transactions.
