# Week ending 11 December 2026 — Authentication, Admin and User

**Student:** Nayan Nembang (2511204)

**Supervisor-assigned modules:** authentication, platform administration, customer (user) journey

**Project:** FutsalHub — Laravel 13, MariaDB, Blade, vanilla JavaScript

---

## 1. Objective

Complete and demonstrate the three core access areas assigned for this week:

1. **Authentication** — registration, login, logout, role-based access and token/session handling.
2. **Admin** — platform dashboard, venue approval, user moderation and commission control.
3. **User** — customer dashboard, venue discovery, availability, booking, payment and cancellation.

The repository contains the full application so it can be run and demonstrated. This entry focuses only on the modules assigned for this week.

---

## 2. Authentication

### Implemented

- Customer and owner registration with server-side validation.
- Login for customer, owner and admin accounts.
- Logout with token revocation and session invalidation.
- Role-aware redirect to `/dashboard`, `/owner/dashboard` or `/admin/dashboard`.
- Bearer tokens for the JSON API and Laravel sessions for browser pages.
- Passwords hashed with bcrypt; API tokens stored as SHA-256 hashes.
- CSRF protection for session-authenticated mutations.
- Server-side role checks returning `403` for wrong-role access.

### Key files

- `app/Http/Controllers/Api/AuthController.php`
- `app/Support/ApiAuth.php` (token issue, verification and revocation)
- `app/Http/Middleware/...` (role and CSRF handling)
- `resources/views/auth/login.blade.php`
- `resources/views/auth/register.blade.php`
- `routes/api.php` lines 16–19

### Endpoints

| Method | Path | Purpose |
|---|---|---|
| POST | `/api/auth/register` | Create a customer or owner account |
| POST | `/api/auth/login` | Authenticate and issue a bearer token |
| GET | `/api/auth/me` | Return the current user and role flags |
| POST | `/api/auth/logout` | Revoke the current token / end the session |

### Verified

- Registration returns `201` with a token.
- All three demo roles log in and receive the correct home route.
- Missing token returns `401`.
- Customer calling an owner API and owner calling an admin API return `403`.
- Logout revokes the token; reuse returns `401`.
- Invalid credentials return `401` without revealing which field failed.

---

## 3. Admin

### Implemented

- Platform dashboard with booking, user and venue statistics.
- Pending venue queue with approve/reject actions.
- Venue list with approval status.
- User list with suspend/reactivate controls; admin accounts are protected from this action.
- Global commission rate setting.
- Per-venue commission override with reset to the platform default.

### Key files

- `app/Http/Controllers/Api/AdminController.php`
- `app/Repositories/BookingRepository.php` (`adminStats`, `venuePerformance`)
- `resources/views/dashboard/admin.blade.php`
- `routes/api.php` lines 49–56

### Endpoints

| Method | Path | Purpose |
|---|---|---|
| GET | `/api/admin/dashboard` | Platform statistics, pending venues, venue performance and recent bookings |
| GET | `/api/admin/venues` | Venue list, optionally filtered by status |
| PATCH | `/api/admin/venues/{id}/approval` | Approve or reject a venue |
| PUT | `/api/admin/venues/{id}/commission` | Set or clear a per-venue commission override |
| GET | `/api/admin/users` | List users, optionally filtered by role or status |
| PATCH | `/api/admin/users/{id}/status` | Suspend or reactivate a user |
| GET | `/api/admin/settings` | Read the global commission rate |
| PUT | `/api/admin/settings/commission` | Update the global commission rate |

### Verified

- Admin dashboard returns platform totals and the pending queue.
- Approving a venue changes its status to `approved` and clears the rejection reason.
- Suspending and reactivating a customer persists.
- Global commission update persists and is returned as a number.
- Per-venue override persists; a blank value clears it and falls back to the global default.
- A commission outside 0–50% returns `422`.
- Owner calling an admin endpoint returns `403`.

---

## 4. User (customer journey)

### Implemented

- Customer dashboard with upcoming games, total bookings, completed games and total spend.
- Public venue search, city filter and venue detail.
- Live availability generated from operating hours, price bands and existing bookings.
- Booking hold with server-calculated total and expiry.
- Mock payment initiation and completion; confirmed payment stores the commission rate and amount.
- Booking detail with payment history; commission fields are hidden from customers.
- Cancellation of pending bookings with slot release.
- Double-booking prevention with `409 SLOT_UNAVAILABLE`.

### Key files

- `app/Http/Controllers/Api/CustomerDashboardController.php`
- `app/Http/Controllers/Api/BookingController.php`
- `app/Http/Controllers/Api/PaymentController.php`
- `app/Http/Controllers/Api/AvailabilityController.php`
- `app/Http/Controllers/Api/VenueController.php`
- `app/Repositories/BookingRepository.php`
- `resources/views/dashboard/customer.blade.php`
- `resources/views/venues/show.blade.php`
- `resources/views/checkout/show.blade.php`
- `routes/api.php` lines 21–35

### Endpoints

| Method | Path | Purpose |
|---|---|---|
| GET | `/api/venues` | Search and list approved venues |
| GET | `/api/venues/{slug}` | Venue detail with courts, prices and hours |
| GET | `/api/courts/{courtId}/availability` | Available 30-minute slots for a date |
| GET | `/api/customer/dashboard` | Customer stats and booking lists |
| GET | `/api/bookings` | Current customer's bookings |
| POST | `/api/bookings` | Create a booking hold |
| GET | `/api/bookings/{reference}` | Booking detail and payment history |
| POST | `/api/bookings/{reference}/cancel` | Cancel a pending booking |
| POST | `/api/payments/initiate` | Start a mock or configured gateway payment |
| GET | `/api/payments/{id}` | Payment status |
| POST | `/api/payments/mock/{id}/complete` | Complete a mock payment |
| GET/POST | `/api/payments/callback/{gateway}` | Gateway callback scaffold |

### Verified

- Approved venues are listed with court count and minimum price.
- City and search filters return the matching subset.
- Availability returns 30-minute slots and removes booked or closed periods.
- Past dates return `422 DATE_IN_PAST`.
- Booking creation returns `201`, status `pending`, server-calculated total and hold expiry.
- An overlapping booking returns `409 SLOT_UNAVAILABLE`.
- Mock payment completion confirms the booking and records commission.
- Customer booking responses do not expose commission fields.
- Cancelling a pending booking releases the slot.

---

## 5. Test evidence

### Automated API regression

Command:

```powershell
php artisan db:seed --force

npx --yes newman run "postman\FutsalHub.postman_collection.json" `
  -e "postman\FutsalHub-Local.postman_environment.json" `
  --reporters cli --reporter-cli-no-banner

php artisan db:seed --force
```

Latest result:

| Metric | Result |
|---|---|
| Iterations | 1 |
| Requests | **49** |
| Assertions | **133** |
| Failures | **0** |
| Duration | 6.8 s |
| Average response | 74 ms |

Folder coverage relevant to this week:

| Folder | Requests | This week's focus |
|---|---:|---|
| `00 · Health & auth` | 7 | Registration, three logins, current user, logout and token revocation |
| `02 · Customer booking & payment` | 11 | Booking, payment, dashboard, cancellation, conflict and validation |
| `04 · Platform admin` | 10 | Dashboard, approval, commission and user moderation |
| `05 · Negative & role checks` | 5 | Missing token, wrong role, invalid login and unknown venue |

The full breakdown, requirement traceability, usability checklist and performance baseline are in [`docs/testing.md`](../testing.md).

### Browser checks

- Logged in with the demo customer, owner and admin accounts; each landed on the correct dashboard.
- Customer dashboard, booking detail and checkout pages returned `200` with CSRF tokens.
- Owner and admin dashboards returned `200` with their management panels.
- The availability widget loaded 34 bookable slots for a future date.
- No browser console errors, broken images or horizontal overflow were found on the checked pages.

### Demo accounts

| Role | Email | Password |
|---|---|---|
| Admin | `admin@futsalhub.test` | `Password123!` |
| Owner | `owner@futsalhub.test` | `Password123!` |
| Customer | `customer@futsalhub.test` | `Password123!` |

---

## 6. Screenshots for the log book

Recommended captures:

1. Login page.
2. Registration page.
3. Customer dashboard after login.
4. Venue detail with availability slots.
5. Checkout or booking detail with payment status.
6. Admin dashboard with the pending venue queue.
7. Admin users table with suspend/reactivate controls.
8. Admin commission controls.
9. Newman summary showing 49 requests / 133 assertions / 0 failures.

---

## 7. Git evidence

Project history at the time of this entry:

- `9e5b8c5` — baseline custom-PHP FutsalHub prototype
- `48da35b` — Laravel 13 migration
- `2f724f3` — owner schedule editing, venue commission controls and test report

The auth, admin and user modules are in the current `main` branch and are covered by the test suite above.

To show only this week's evidence:

```powershell
git log --oneline -3
git show --stat 2f724f3
git show 2f724f3 -- app/Http/Controllers/Api/AuthController.php `
  app/Http/Controllers/Api/AdminController.php `
  app/Http/Controllers/Api/CustomerDashboardController.php `
  app/Http/Controllers/Api/BookingController.php `
  app/Http/Controllers/Api/PaymentController.php
```

---

## 8. Problems and decisions

- The mock payment gateway is used because eSewa/Khalti sandbox credentials are not available. The adapter and callback routes are scaffolded.
- Commission is snapshotted per booking at payment time, so later rate changes do not rewrite historical bookings.
- The owner venue-management enhancements were completed in the same repository but are outside this week's assigned modules; they are documented in `README.md` and `docs/api.md`.
- The repository is being published to GitHub today, and future weeks will continue on the same `main` branch.

---

## 9. Next week

- Continue committing weekly work to `main`.
- Add live eSewa/Khalti integration only if sandbox credentials are provided.
- Complete the final report and demonstration script.
- Address the minor Lighthouse contrast findings.
