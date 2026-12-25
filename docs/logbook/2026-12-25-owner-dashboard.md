# Week ending 25 December 2026 — Venue Owner Dashboard

**Student:** Nayan Nembang (2511204)

**Supervisor-assigned modules:** venue owner dashboard, venue/court/schedule management, booking operations and automated test coverage

**Project:** MaiDaan — Laravel 13, MariaDB, Blade, vanilla JavaScript

---

## 1. Objective

Complete this week's venue owner work and add durable automated evidence:

1. **Owner dashboard** — accurate portfolio statistics, venue cards, booking management actions, status filtering and clear commission/rejection feedback.
2. **Owner management API** — harden venue, court, pricing and opening-hours validation, field normalisation and cross-owner isolation.
3. **Booking operations** — make owner completion/cancellation transitions consistent with slot release and commission reversal.
4. **Automated tests** — add a PHPUnit feature suite on a dedicated test database, extend the Postman/Newman collection, and document the run for the supervisor.

The work continues the Laravel 13 `main` history from `3bd6150` (`Rebrand FutsalHub as MaiDaan`), not the earlier custom-PHP prototype.

---

## 2. Implemented changes

### 2.1 Owner dashboard

- Dashboard statistics for the logged-in owner: total bookings, upcoming bookings, pending bookings, completed bookings, gross value, commission earned and net earnings.
- Venue cards show approval status, courts, minimum price and per-venue commission treatment (`venue override` vs `platform default`).
- Rejected venues display the admin's rejection reason with a fallback message when no reason was supplied.
- Recent bookings table with status filter chips (`All`, `Pending`, `Confirmed`, `Completed`, `Cancelled`, `Expired`), accurate filtered counts and an empty state with a reset link.
- Each booking row links to `/bookings/{reference}`; confirmed bookings expose **Mark completed** and pending/confirmed bookings expose **Cancel**.
- Web dashboard silently falls back to all bookings for an unknown `?status=` value; the JSON API returns a structured `422` instead.

### 2.2 Owner management API

- `GET /api/owner/bookings` accepts an optional `status` filter and rejects unknown statuses with `422 VALIDATION_ERROR`.
- Venue creation/update trims required fields, treats whitespace-only optional fields as `null`, lowercases emails and generates a unique slug. The slug is regenerated only when the trimmed name changes.
- Court creation/update trims names and returns `409 COURT_EXISTS` for duplicate names within a venue.
- Pricing rules enforce required fields, `HH:MM` time format, `hourly_rate` range and `end_time > start_time`.
- Opening hours require all seven distinct days; closed days skip the closing-after-opening check.
- Cross-owner access to venues, courts, pricing rules and bookings returns `404 VENUE_NOT_FOUND` / `COURT_NOT_FOUND` / `PRICING_NOT_FOUND` or `403 FORBIDDEN` for another owner's booking.
- Owner booking transitions: only confirmed bookings can be marked `completed` (terminal); `cancelled` is allowed for pending/confirmed bookings, releases `booking_slots` rows, and reverses earned commission while keeping the snapshotted amount. Invalid transitions return `409 INVALID_STATUS`.

### 2.3 Availability booked-slot fix

MariaDB returns `TIME` columns as `HH:MM:SS`, while availability slot keys use `HH:MM`. `BookingRepository::bookedSlotStarts()` now normalises each value with `substr((string) $row->slot_start, 0, 5)`, so seeded and newly booked slots are correctly reported as `available: false, reason: "booked"` instead of appearing free.

### 2.4 Automated test suite

- PHPUnit feature suite on a separate MySQL/MariaDB database, `futsal_booking_test`.
- `.env.testing`, `phpunit.xml` and `tests/bootstrap.php` create/prepare the test database on demand; `tests/TestCase.php` refuses to run unless the connection is MySQL and the database is `futsal_booking_test`.
- 35 PHPUnit tests / 477 assertions across:
  - `tests/Feature/OwnerDashboardApiTest.php` — role guards, scoped stats/venues/bookings, status filtering and invalid filters.
  - `tests/Feature/OwnerVenueManagementTest.php` — venue/court/pricing/hours validation, normalisation, slug uniqueness, duplicate courts and cross-owner isolation.
  - `tests/Feature/BookingWorkflowTest.php` — availability booked-slot regression, cancellation slot release, completion lock, commission reversal and role checks.
  - `tests/Feature/OwnerDashboardWebTest.php` — Blade dashboard rendering, status filter/empty state/invalid fallback, rejection notice, auth gates and booking detail commission visibility.
  - Existing `ExampleTest` cases retained.
- Postman/Newman collection extended from 49 requests / 133 assertions to **62 requests / 176 assertions**, adding second-owner login, invalid status filter, venue validation/normalisation, duplicate court `409`, completed-booking lock, owner cancellation, cancelled-slot availability and cross-owner checks.

---

## 3. Key files

- `app/Http/Controllers/Api/OwnerController.php`
- `app/Http/Controllers/Web/DashboardController.php`
- `app/Repositories/BookingRepository.php`
- `app/Services/BookingService.php`
- `resources/views/dashboard/owner.blade.php`
- `public/assets/css/dashboard.css`
- `postman/build.php`
- `tests/TestCase.php`, `tests/bootstrap.php`, `tests/Feature/*.php`
- `.env.testing`, `phpunit.xml`

---

## 4. Endpoints touched

| Method | Path | Purpose |
|---|---|---|
| GET | `/api/owner/dashboard` | Scoped owner stats, venues and recent bookings |
| GET | `/api/owner/venues` | List owned venues with courts, pricing and hours |
| POST | `/api/owner/venues` | Submit a venue for approval with validation/normalisation |
| PATCH | `/api/owner/venues/{id}` | Update owned venue; trim, normalise, regenerate slug when name changes |
| PUT | `/api/owner/venues/{id}/hours` | Replace seven-day opening hours |
| POST | `/api/owner/venues/{venueId}/courts` | Add a court (unique per venue) |
| PATCH | `/api/owner/courts/{id}` | Update court name/type/status |
| POST | `/api/owner/courts/{courtId}/pricing` | Add a pricing rule |
| PATCH | `/api/owner/courts/{courtId}/pricing/{ruleId}` | Update a pricing rule |
| GET | `/api/owner/bookings` | Owned bookings with optional `?status=` filter |
| PATCH | `/api/owner/bookings/{id}` | Complete confirmed booking or cancel pending/confirmed booking |
| GET | `/api/courts/{courtId}/availability` | Availability now excludes booked slots correctly on MariaDB |
| GET | `/owner/dashboard` | Owner dashboard with `?status=` filter |

---

## 5. Test evidence

### PHPUnit feature suite

```powershell
php artisan test --colors=never
```

Latest result:

```text
Tests:    35 passed (477 assertions)
Duration: 44.1 s
Failures: 0
```

The suite runs against MySQL/MariaDB database `futsal_booking_test`, not the development database `futsal_booking`.

### Automated API regression

```powershell
php artisan migrate:fresh --seed --force

npx --yes newman run "postman\MaiDaan.postman_collection.json" `
  -e "postman\MaiDaan-Local.postman_environment.json" `
  --reporters cli --reporter-cli-no-banner

php artisan db:seed --force
```

Latest result:

| Metric | Result |
|---|---|
| Iterations | 1 |
| Requests | **62** |
| Test scripts | 62 |
| Assertions | **176** |
| Failures | **0** |
| Duration | 10.7 s |
| Average response | 98 ms (min 34 ms, max 443 ms) |
| Data received | ≈87.57 kB |

Folder coverage:

| Folder | Requests | This week's focus |
|---|---:|---|
| `00 · Health & auth` | 8 | Plus second-owner login for cross-owner checks |
| `01 · Public discovery` | 5 | Availability and public discovery |
| `02 · Customer booking & payment` | 12 | Booking/payment/cancellation and released slot |
| `03 · Venue owner` | 19 | Dashboard, bookings filter, validation, normalisation, duplicate court, status lock, cancellation |
| `04 · Platform admin` | 10 | Approval and commission controls |
| `05 · Negative & role checks` | 8 | Second-owner scoping and cross-owner 404/403 checks |

### Live availability verification

- Court 1, tomorrow: `18:00` and `18:30` returned `available: false, reason: "booked"`.
- Court 3, two days ahead: `19:00`, `19:30` and `20:00` returned `available: false, reason: "booked"`.

### Browser checks

- Owner dashboard renders `Run the venue.`, venue cards, commission hints, rejection notice, status filters and booking links.
- Filters work on `/owner/dashboard?status=pending`; empty status shows a reset link.
- Booking detail page shows commission only to the owning owner, not to customers.

The full breakdown, requirement traceability, usability checklist and performance baseline are in [`docs/testing.md`](../testing.md).

---

## 6. Screenshots for the log book

Recommended captures:

1. Owner dashboard with stats and the **Recent bookings** status filter chips.
2. Rejected venue card showing the rejection reason.
3. Filtered owner bookings view (e.g. `?status=pending`) and a **View** booking detail with commission breakdown.
4. Court/venue edit panels showing trimmed/saved values.
5. Venue detail page availability showing booked slots unavailable.
6. Newman summary showing 62 requests / 176 assertions / 0 failures.
7. PHPUnit terminal summary showing 35 tests / 477 assertions passed.

---

## 7. Git evidence

Project history at the time of this entry:

- `3bd6150` — Rebrand FutsalHub as MaiDaan (base `main` commit)
- This week's work is the next `Week 2: ...` commit on `main`.

To show this week's evidence:

```powershell
git log --oneline -3
git show --stat HEAD
git show HEAD -- app/Http/Controllers/Api/OwnerController.php `
  app/Http/Controllers/Web/DashboardController.php `
  app/Repositories/BookingRepository.php `
  resources/views/dashboard/owner.blade.php `
  tests/Feature
```

---

## 8. Problems and decisions

- The local development database `futsal_booking` still contained the legacy custom-PHP schema (for example `users.password_hash` instead of `users.password`). It was rebuilt with `php artisan migrate:fresh --seed --force` before the Newman run.
- Automated tests use a dedicated `futsal_booking_test` database because the application SQL uses MySQL-specific syntax (`FIELD()`, `DATE_FORMAT`, `UPDATE ... JOIN`). The test guard prevents accidental writes to the development database.
- The web dashboard treats an invalid `?status=` as "all bookings" for a friendly URL experience, while the JSON API rejects it with `422` so API clients get a strict contract.
- Cancelling a confirmed booking releases its slots and reverses earned commission; cancelling a pending booking leaves commission in its unearned `pending` state.
- Completed bookings are terminal through the owner status endpoint; a second completion or cancellation returns `409 INVALID_STATUS`.
- The Postman suite mutates demo data, so it is wrapped with seed commands; PHPUnit tests are isolated on the test database and do not require reseeding `futsal_booking`.

---

## 9. Next week

- Continue committing weekly work to `main`.
- Add live eSewa/Khalti integration only if sandbox credentials are provided.
- Complete the final report and demonstration script.
- Address the remaining minor Lighthouse contrast findings.
