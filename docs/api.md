# MaiDaan — API Reference

**Base URL (local):** `http://127.0.0.1:8000`  
**Content type:** `application/json`  
**API version:** 1 (unversioned path in this academic prototype)  
**Postman collection:** `postman/MaiDaan.postman_collection.json`

The API is consumed by the application's own JavaScript (availability, booking, checkout and dashboard actions) and is independently testable with Postman or cURL.

---

## 1. Response envelope

### Success

```json
{
  "success": true,
  "message": "OK",
  "data": {}
}
```

### Error

```json
{
  "success": false,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Some booking details are invalid.",
    "details": {
      "court_id": ["Court id is required."],
      "booking_date": ["Booking date is required."]
    }
  }
}
```

`details` is optional. It contains field-level arrays for validation failures.

HTTP status codes carry the same meaning as `code`, for example `422` for validation, `409` for conflicts and `403` for role failures.

---

## 2. Authentication

### Bearer token (API clients)

1. Call `POST /api/auth/login` or `POST /api/auth/register`.
2. Read `data.token`.
3. Send it on every protected request:

```http
Authorization: Bearer <token>
Accept: application/json
```

Tokens are random 256-bit values. The database stores only their SHA-256 hashes. Tokens expire after 7 days.

### Session cookie (browser)

The web pages log the user in with a PHP session. JavaScript calls to the API then authenticate through the session cookie. For any session-authenticated `POST`, `PUT`, `PATCH` or `DELETE`, send the CSRF token from the page:

```http
X-CSRF-Token: <csrf-token>
```

The token is available in `<meta name="csrf-token">` and in the `window.APP.csrfToken` payload. The login, register and payment-callback endpoints are exempt; bearer-token requests are also exempt.

### Role model

| Role | Scope |
|---|---|
| `customer` | Own bookings, own payments, customer dashboard, public discovery |
| `owner` | Own venues, courts, pricing, owner bookings, owner dashboard |
| `admin` | All venues, all users, platform settings, platform dashboard |

Role checks are enforced on the server. A role failure returns `403 FORBIDDEN`.

---

## 3. Endpoint summary

| Method | Path | Auth | Purpose |
|---|---|---|---|
| `GET` | `/api/health` | Public | API and database health. |
| `POST` | `/api/auth/register` | Public | Create a customer or owner account. |
| `POST` | `/api/auth/login` | Public | Authenticate and issue a bearer token. |
| `GET` | `/api/auth/me` | Any | Current identity, role and permissions. |
| `POST` | `/api/auth/logout` | Any | Revoke the current bearer token and session. |
| `GET` | `/api/venues` | Public | List approved venues. Filters: `q`, `city`. |
| `GET` | `/api/venues/{slug}` | Public | Venue detail with courts, hours and price range. |
| `GET` | `/api/courts/{courtId}/availability` | Public | 30-minute slots for `?date=YYYY-MM-DD`. |
| `GET` | `/api/customer/dashboard` | Any | Customer stats, upcoming bookings and history. |
| `GET` | `/api/bookings` | Any | Bookings belonging to the authenticated customer. |
| `POST` | `/api/bookings` | Any | Create a pending booking and hold slots. |
| `GET` | `/api/bookings/{reference}` | Owner of booking / venue, or admin | Booking detail with payments. |
| `POST` | `/api/bookings/{reference}/cancel` | Booking customer or admin | Cancel and release slots. |
| `POST` | `/api/payments/initiate` | Booking customer or admin | Create a gateway attempt. |
| `GET` | `/api/payments/{id}` | Payment customer or admin | Payment detail. |
| `POST` | `/api/payments/mock/{id}/complete` | Payment customer or admin | Simulate the gateway callback. |
| `GET/POST` | `/api/payments/callback/{gateway}` | Public (scaffold) | Real gateway callback placeholder. |
| `GET` | `/api/owner/dashboard` | Owner | Owner stats, venues and recent bookings. |
| `GET` | `/api/owner/venues` | Owner | List owned venues with courts and pricing. |
| `POST` | `/api/owner/venues` | Owner | Submit a new venue for approval. |
| `PATCH` | `/api/owner/venues/{id}` | Owner | Update an owned venue. |
| `PUT` | `/api/owner/venues/{id}/hours` | Owner | Replace the seven weekly opening-hour rows. |
| `POST` | `/api/owner/venues/{venueId}/courts` | Owner | Add a court. |
| `PATCH` | `/api/owner/courts/{id}` | Owner | Update a court. |
| `POST` | `/api/owner/courts/{courtId}/pricing` | Owner | Add a pricing band. |
| `PATCH` | `/api/owner/courts/{courtId}/pricing/{ruleId}` | Owner | Update a pricing band. |
| `GET` | `/api/owner/bookings` | Owner | Owner bookings. Optional `?status=`. |
| `PATCH` | `/api/owner/bookings/{id}` | Owner / admin | Mark completed or cancel. |
| `GET` | `/api/admin/dashboard` | Admin | Platform stats and queues. |
| `GET` | `/api/admin/venues` | Admin | Venue list. Optional `?status=pending|approved|rejected`. |
| `PATCH` | `/api/admin/venues/{id}/approval` | Admin | Approve or reject a venue. |
| `PUT` | `/api/admin/venues/{id}/commission` | Admin | Set or clear a venue-specific commission rate. |
| `GET` | `/api/admin/users` | Admin | All accounts. |
| `PATCH` | `/api/admin/users/{id}/status` | Admin | Suspend or reactivate an account. |
| `GET` | `/api/admin/settings` | Admin | Read platform settings. |
| `PUT` | `/api/admin/settings/commission` | Admin | Update the default commission rate. |

---

## 4. Authentication endpoints

### 4.1 Register

```http
POST /api/auth/register
```

```json
{
  "first_name": "Nayan",
  "last_name": "Nembang",
  "email": "nayan@example.test",
  "phone": "9800000000",
  "password": "Password123!",
  "password_confirmation": "Password123!",
  "role": "customer"
}
```

`role` may be `customer` or `owner`. Admin accounts are seeded, not self-registered.

Success `201`:

```json
{
  "success": true,
  "message": "Account created successfully.",
  "data": {
    "user": {
      "id": 6,
      "first_name": "Nayan",
      "last_name": "Nembang",
      "email": "nayan@example.test",
      "role": "customer",
      "status": "active"
    },
    "token": "…64 hex characters…",
    "token_type": "Bearer",
    "expires_in": 604800,
    "home": "/dashboard"
  }
}
```

Possible errors: `422 VALIDATION_ERROR`, `422 EMAIL_TAKEN`.

### 4.2 Login

```http
POST /api/auth/login
```

```json
{
  "email": "customer@maidaan.test",
  "password": "Password123!"
}
```

Success `200` has the same shape as registration. `data.home` is role-aware:

| Role | Home |
|---|---|
| customer | `/dashboard` |
| owner | `/owner/dashboard` |
| admin | `/admin/dashboard` |

Errors: `401 INVALID_CREDENTIALS`, `403 ACCOUNT_SUSPENDED`, `403 ACCOUNT_INACTIVE`.

### 4.3 Current user

```http
GET /api/auth/me
Authorization: Bearer <token>
```

```json
{
  "success": true,
  "message": "OK",
  "data": {
    "user": { "id": 4, "first_name": "Nayan", "role": "customer", "status": "active" },
    "home": "/dashboard",
    "permissions": {
      "is_customer": true,
      "is_owner": false,
      "is_admin": false
    }
  }
}
```

### 4.4 Logout

```http
POST /api/auth/logout
Authorization: Bearer <token>
```

Revokes that bearer token and destroys the PHP session. Returns `{ "logged_out": true }`.

---

## 5. Discovery

### 5.1 List venues

```http
GET /api/venues
GET /api/venues?q=goal&city=Kathmandu
```

Response data:

```json
{
  "venues": [
    {
      "id": 1,
      "name": "Goalpoint Futsal Arena",
      "slug": "goalpoint-futsal-arena",
      "city": "Kathmandu",
      "address": "Koteshwor Road, Baneshwor",
      "court_count": 2,
      "min_price": 1200,
      "cover_image_url": "/assets/img/venue-1.jpg",
      "approval_status": "approved"
    }
  ],
  "count": 3,
  "cities": ["Bhaktapur", "Kathmandu", "Lalitpur", "Pokhara"],
  "filters": { "q": "goal", "city": "Kathmandu" }
}
```

Only approved venues appear. `q` matches venue name/address/city; `city` is an exact facet filter.

### 5.2 Venue detail

```http
GET /api/venues/goalpoint-futsal-arena
```

Returns the venue with:

- `courts[]` (each with `pricing_rules[]`),
- `operating_hours[]`,
- aggregate `court_count` and `min_price`.

Unknown or unapproved slug: `404 VENUE_NOT_FOUND`.

### 5.3 Availability

```http
GET /api/courts/2/availability?date=2026-12-07
```

`date` defaults to today. It must be today or up to `BOOKING_MAX_ADVANCE_DAYS` (60) days ahead.

Example data (slots abbreviated):

```json
{
  "venue": { "id": 1, "name": "Goalpoint Futsal Arena", "slug": "goalpoint-futsal-arena" },
  "court": { "id": 2, "name": "Court B", "court_type": "indoor" },
  "date": "2026-12-07",
  "day_name": "Monday",
  "is_closed": false,
  "hours": { "opens_at": "06:00:00", "closes_at": "23:00:00" },
  "slot_minutes": 30,
  "currency": "NPR",
  "slots": [
    {
      "start_time": "06:00",
      "end_time": "06:30",
      "price": 600,
      "available": true,
      "reason": null
    },
    {
      "start_time": "18:00",
      "end_time": "18:30",
      "price": 800,
      "available": false,
      "reason": "booked"
    }
  ],
  "pricing_rules": [
    {
      "id": 2,
      "name": "Standard",
      "start_time": "06:00:00",
      "end_time": "17:00:00",
      "hourly_rate": 1200
    }
  ]
}
```

`reason` is one of:

| Reason | Meaning |
|---|---|
| `booked` | A pending/confirmed/completed booking holds this slot. |
| `past` | The slot start is in the past for today's date. |
| `no_price` | No pricing rule covers the slot. |

Occupied slots are read from `booking_slots`. MariaDB returns `TIME` columns as `HH:MM:SS`, so the repository normalises each value to `HH:MM` before matching slot keys; a seeded or paid booking therefore shows `available: false, reason: "booked"` and becomes available again after cancellation.

Errors: `404 COURT_NOT_FOUND`, `409 COURT_UNAVAILABLE`, `422 DATE_IN_PAST`, `422 DATE_TOO_FAR`, `422 VALIDATION_ERROR`.

---

## 6. Customer booking flow

### 6.1 Create booking

```http
POST /api/bookings
Authorization: Bearer <customer-token>
```

```json
{
  "court_id": 2,
  "booking_date": "2026-12-07",
  "start_time": "18:00",
  "duration_minutes": 60,
  "notes": "Five-a-side with friends"
}
```

- `duration_minutes` must be one of `30, 60, 90, 120, 150, 180`.
- The server resolves the price from `pricing_rules`, validates opening hours, checks each slot is free, inserts the booking and holds every 30-minute slot.
- The hold expiry is `BOOKING_HOLD_MINUTES` (15) minutes.
- The client never supplies a price.

Success `201` (key fields):

```json
{
  "success": true,
  "message": "Booking created. Complete payment within 15 minutes to confirm it.",
  "data": {
    "booking": {
      "id": 6,
      "reference": "FB-261203-A851E1AF",
      "court_id": 2,
      "court_name": "Court B",
      "venue_name": "Goalpoint Futsal Arena",
      "booking_date": "2026-12-07",
      "start_time": "18:00:00",
      "end_time": "19:00:00",
      "duration_minutes": 60,
      "total_amount": 1600,
      "status": "pending",
      "expires_at": "2026-12-03 23:31:00"
    }
  }
}
```

Errors:

| Status | Code | When |
|---|---|---|
| `409` | `SLOT_UNAVAILABLE` | A slot is taken; the transaction is rolled back. |
| `409` | `COURT_UNAVAILABLE` | Court is inactive or venue not approved. |
| `409` | `VENUE_CLOSED` | No opening hours for that date, or `is_closed`. |
| `422` | `VALIDATION_ERROR` | Missing/invalid fields, bad duration, invalid slot boundary. |
| `422` | `SLOT_IN_PAST` | The chosen start time has already passed. |

### 6.2 List my bookings

```http
GET /api/bookings
Authorization: Bearer <customer-token>
```

Returns `{ "bookings": [...], "count": n }` for the authenticated user. Commission fields are hidden from customers.

### 6.3 Booking detail

```http
GET /api/bookings/FB-261203-A851E1AF
Authorization: Bearer <token>
```

Accessible to the booking customer, the venue owner and an administrator. Returns:

```json
{
  "booking": { "…": "…" },
  "payments": [
    {
      "id": 5,
      "gateway": "mock",
      "amount": 1600,
      "status": "success",
      "provider_reference": "MOCK-65E50AF58841",
      "verified_at": "2026-12-03 22:45:12"
    }
  ]
}
```

Commission fields are hidden unless the caller is the venue owner or an admin.

### 6.4 Cancel booking

```http
POST /api/bookings/FB-261203-A851E1AF/cancel
Authorization: Bearer <customer-token>
```

Releases all held slot rows. Pending and confirmed bookings can be cancelled before the start time. If commission was earned, it is marked `reversed`.

Errors: `404 BOOKING_NOT_FOUND`, `403 FORBIDDEN`, `409 BOOKING_NOT_CANCELLABLE`, `409 BOOKING_IN_PAST`.

### 6.5 Customer dashboard

```http
GET /api/customer/dashboard
Authorization: Bearer <token>
```

```json
{
  "stats": {
    "total_bookings": 4,
    "upcoming_bookings": 3,
    "completed_bookings": 0,
    "total_spent": 4600
  },
  "upcoming": [],
  "bookings": []
}
```

Exact stat keys are produced by `BookingRepository::customerStats()`; the list fields are `upcoming` and `bookings`.

---

## 7. Payments

### 7.1 Initiate payment

```http
POST /api/payments/initiate
Authorization: Bearer <customer-token>
```

```json
{
  "booking_reference": "FB-261203-A851E1AF",
  "gateway": "mock"
}
```

Allowed gateways: `mock`, `esewa`, `khalti`.

Success `201`:

```json
{
  "success": true,
  "message": "Payment initiated.",
  "data": {
    "payment": {
      "id": 5,
      "booking_id": 6,
      "gateway": "mock",
      "amount": 1600,
      "status": "initiated",
      "provider_reference": "MOCK-65E50AF58841"
    },
    "gateway": "mock",
    "redirect_url": "/payment/mock/5"
  }
}
```

Gateway behaviour:

| Gateway | Result |
|---|---|
| `mock` | Enabled in development; returns the redirect URL. |
| `esewa` | `503 GATEWAY_NOT_CONFIGURED` until merchant code/secret are set. |
| `khalti` | `503 GATEWAY_NOT_CONFIGURED` until public/secret keys are set. |

Other errors: `404 BOOKING_NOT_FOUND`, `403 FORBIDDEN`, `409 ALREADY_PAID`, `409 BOOKING_NOT_PAYABLE`, `410 BOOKING_EXPIRED`.

### 7.2 Complete mock payment

```http
POST /api/payments/mock/5/complete
Authorization: Bearer <customer-token>
```

```json
{
  "outcome": "success"
}
```

`outcome` is `success`, `failed` or `cancelled`.

On `success`, the server:

1. Locks the booking row.
2. Rejects if the hold expired (writes `expired`, releases slots, marks payment `failed`; commits that cleanup, then returns `410`).
3. Checks the payment amount equals the booking total.
4. Resolves the commission rate (venue override or platform default).
5. Records commission and net amount on the booking.
6. Sets booking `confirmed`, payment `success`, `verified_at`.
7. Returns the payment, booking and redirect URL.

On `cancelled`, a pending booking is cancelled and its slots are released. On `failed`, the payment is marked failed and the booking remains pending until its hold expires.

A repeated success call is idempotent: an already-confirmed booking is not charged twice.

Example response:

```json
{
  "success": true,
  "message": "Test payment processed.",
  "data": {
    "payment": { "id": 5, "status": "success" },
    "booking": {
      "id": 6,
      "reference": "FB-261203-A851E1AF",
      "status": "confirmed",
      "commission_status": "earned",
      "venue_net_amount": 1440
    },
    "redirect_url": "/bookings/FB-261203-A851E1AF"
  }
}
```

### 7.3 Payment detail

```http
GET /api/payments/5
Authorization: Bearer <token>
```

Readable by the payment customer or an administrator. Returns `{ "payment": {...} }`.

### 7.4 Real gateway callback (scaffold)

```http
GET|POST /api/payments/callback/{gateway}
```

Returns `501 GATEWAY_INTEGRATION_PENDING` until sandbox credentials and signature verification are implemented. This endpoint is intentionally public in the route table but is not a live callback yet.

---

## 8. Venue owner endpoints

All routes below require an `owner` bearer token. Ownership is checked per venue, court, pricing rule and booking: resources outside the authenticated owner's account return `404 VENUE_NOT_FOUND`, `404 COURT_NOT_FOUND` or `404 PRICING_NOT_FOUND`, while managing another owner's booking returns `403 FORBIDDEN`.

### 8.1 Dashboard

```http
GET /api/owner/dashboard
```

Returns `stats`, owned `venues` and `recent_bookings` (up to 20, scoped to the owner's venues).

`stats` contains `total_bookings`, `upcoming_bookings`, `pending_bookings`, `completed_bookings`, `gross_value`, `commission_earned` and `net_earnings` from `BookingRepository::ownerStats()`. Gross value covers confirmed and completed bookings; commission and net earnings count only `commission_status = "earned"` bookings, so cancelled confirmed bookings are excluded after commission reversal.

### 8.2 List owned venues

```http
GET /api/owner/venues
```

Returns `{ "venues": [...], "count": n }`. Each venue includes its courts and pricing rules.

### 8.3 Create venue

```http
POST /api/owner/venues
```

```json
{
  "name": "New Arena",
  "description": "A floodlit court in Kathmandu.",
  "address": "Koteshwor Road",
  "city": "Kathmandu",
  "phone": "9800000000",
  "email": "hello@newarena.test"
}
```

The venue is created with `approval_status = "pending"`. Only an admin can approve it. Success `201` returns `{ "venue": {...} }`.

Validation requires `name`, `address` and `city`; each is trimmed. `description`, `phone` and `email` are optional: whitespace-only values are stored as `null`, values are trimmed and emails are lowercased. The `slug` is generated from the trimmed name and made unique (`-2`, `-3`, … on collision). Missing/blank required fields or a malformed email return `422 VALIDATION_ERROR` with field-level `details`.

### 8.4 Update venue

```http
PATCH /api/owner/venues/5
```

Any subset of `name`, `description`, `address`, `city`, `phone`, `email`, `cover_image_url`. Required fields (`name`, `address`, `city`) supplied on update cannot be blank. Optional fields are trimmed; send an empty string or `null` to clear them; emails are lowercased. Changing the trimmed `name` regenerates the slug (including a unique suffix on collision); supplying the unchanged name keeps the existing slug. Success `200` returns the updated venue with courts and operating hours. Another owner's venue returns `404 VENUE_NOT_FOUND`; invalid values return `422 VALIDATION_ERROR`.

### 8.5 Add court

```http
POST /api/owner/venues/5/courts
```

```json
{
  "name": "Court C",
  "court_type": "indoor",
  "status": "active"
}
```

Court names are unique per venue and are trimmed before saving; `status` defaults to `active`. Success `201` returns `{ "court": {...} }`; a duplicate name at the same venue returns `409 COURT_EXISTS`. An unknown venue or one owned by another account returns `404 VENUE_NOT_FOUND`; invalid payloads return `422 VALIDATION_ERROR`.

### 8.6 Update court

```http
PATCH /api/owner/courts/6
```

Any subset of `name`, `court_type`, `status`. `name` is trimmed, and a duplicate name within the same venue returns `409 COURT_EXISTS`. Invalid values return `422 VALIDATION_ERROR`; unknown or other-owner courts return `404 COURT_NOT_FOUND`.

### 8.7 Add pricing rule

```http
POST /api/owner/courts/6/pricing
```

```json
{
  "name": "Standard",
  "start_time": "06:00",
  "end_time": "23:00",
  "hourly_rate": 1500
}
```

Optional `effective_from` / `effective_to` dates. `start_time` and `end_time` use `H:i` (for example `17:00`), `hourly_rate` is a non-negative number up to 100000, and `end_time` must be after `start_time` (otherwise `422 VALIDATION_ERROR`). The 30-minute slot price is `hourly_rate / 2`. Success `201`; an unknown or other-owner court returns `404 COURT_NOT_FOUND`.

### 8.8 Update pricing rule

```http
PATCH /api/owner/courts/6/pricing/10
```

```json
{
  "name": "Evening peak",
  "start_time": "17:00",
  "end_time": "23:00",
  "hourly_rate": 1800
}
```

All four fields are required; the end time must be after the start time and the hourly rate must be within `0`–`100000` (invalid payloads return `422 VALIDATION_ERROR`). Existing bookings keep the price calculated when the hold was created. Success `200` returns `{ "pricing_rule": {...} }`. A court outside the owner's account returns `404 COURT_NOT_FOUND`; a rule not belonging to that court (including another owner's rule) returns `404 PRICING_NOT_FOUND`.

### 8.9 Operating hours

```http
PUT /api/owner/venues/5/hours
```

```json
{
  "hours": [
    { "day_of_week": 0, "opens_at": "06:00", "closes_at": "23:00", "is_closed": 0 },
    { "day_of_week": 1, "opens_at": "06:00", "closes_at": "23:00", "is_closed": 1 },
    { "day_of_week": 2, "opens_at": "06:00", "closes_at": "23:00", "is_closed": 0 },
    { "day_of_week": 3, "opens_at": "06:00", "closes_at": "23:00", "is_closed": 0 },
    { "day_of_week": 4, "opens_at": "06:00", "closes_at": "23:00", "is_closed": 0 },
    { "day_of_week": 5, "opens_at": "06:00", "closes_at": "23:00", "is_closed": 0 },
    { "day_of_week": 6, "opens_at": "06:00", "closes_at": "23:00", "is_closed": 0 }
  ]
}
```

All seven days must be supplied exactly once (`0 = Sunday`). Closing time must be after opening time on open days; closed days (`is_closed = true`) skip that ordering check. Invalid schedules return `422 VALIDATION_ERROR` with `details` (including `hours`); another owner's venue returns `404 VENUE_NOT_FOUND`. Availability generation uses these rows, so a closed day produces no slots. Success `200` returns the saved `operating_hours`.

### 8.10 Owner bookings

```http
GET /api/owner/bookings
GET /api/owner/bookings?status=confirmed
```

Returns `{ "bookings": [...], "count": n }` for bookings at the owner's venues, ordered by newest booking date/time first (up to 200 rows). An empty or omitted `status` returns all statuses. Allowed filter values: `pending`, `confirmed`, `completed`, `cancelled`, `expired`. Any other non-empty value returns `422 VALIDATION_ERROR` with `details.status`. The server-rendered `/owner/dashboard?status=` applies the same list but silently falls back to all bookings for unknown values.

### 8.11 Update booking status

```http
PATCH /api/owner/bookings/6
```

```json
{
  "status": "completed"
}
```

`status` must be `completed` or `cancelled`; any other value returns `422 VALIDATION_ERROR`.

- `completed` is only valid for a confirmed booking. The status becomes `completed`, commission stays `earned` and the booking is terminal for this endpoint.
- `cancelled` is valid for pending or confirmed bookings. It deletes the booking's `booking_slots` rows and sets `cancelled_at`. Cancelling a confirmed booking reverses earned commission (`commission_status = "reversed"`) while retaining the snapshotted amount; cancelling a pending booking leaves commission `pending`.

Success `200` returns `{ "booking": {...} }`. Errors include `403 FORBIDDEN` for another owner's booking, `404 BOOKING_NOT_FOUND`, and `409 INVALID_STATUS` for invalid transitions (for example completing a pending booking, cancelling a completed/cancelled booking, or re-completing a completed booking).

---

## 9. Administrator endpoints

All routes below require an `admin` bearer token.

### 9.1 Dashboard

```http
GET /api/admin/dashboard
```

Returns platform `stats`, user counts, venue stats, `pending_venues`, `venue_performance` and `recent_bookings`.

### 9.2 Venue applications

```http
GET /api/admin/venues?status=pending
```

`status` may be empty, `pending`, `approved` or `rejected`. Returns `{ "venues": [...], "count": n }`.

### 9.3 Approve or reject a venue

```http
PATCH /api/admin/venues/5/approval
```

```json
{
  "status": "approved",
  "rejection_reason": null
}
```

Rejecting requires a non-empty `rejection_reason`. Success returns the updated venue.

### 9.4 Users

```http
GET /api/admin/users
```

Returns all users. Password hashes are never selected.

### 9.5 Change account status

```http
PATCH /api/admin/users/5/status
```

```json
{
  "status": "suspended"
}
```

Allowed values: `active`, `suspended`. An admin cannot change their own status, and admin accounts cannot be suspended through this endpoint.

### 9.6 Read settings

```http
GET /api/admin/settings
```

Returns all settings, the current `commission_rate` and the configured default.

### 9.7 Update commission

```http
PUT /api/admin/settings/commission
```

```json
{
  "commission_rate": 10
}
```

Range: `0–50` percent. The response includes a note that venue-specific rates override the default and historical bookings keep their stored rate.

### 9.8 Per-venue commission override

```http
PUT /api/admin/venues/5/commission
```

```json
{
  "commission_rate": 12.5
}
```

Sets a venue-specific rate that overrides the platform default. Send `null` or an empty string to clear the override and fall back to the default:

```json
{
  "commission_rate": null
}
```

Range: `0–50` percent. The override applies to future payments; each booking stores its own `commission_rate` and `commission_amount` at payment time, so historical totals never change. Success `200` returns the updated `venue`, the effective `commission_rate` (or `null` when cleared) and the platform `default_rate`.

---

## 10. Common error codes

| HTTP | Code | Typical cause |
|---|---|---|
| `401` | `UNAUTHENTICATED` | No or invalid bearer/session identity. |
| `401` | `INVALID_CREDENTIALS` | Wrong email/password. |
| `403` | `FORBIDDEN` | Authenticated but wrong role, admin-only action, or another owner's booking. |
| `403` | `ACCOUNT_SUSPENDED` | Suspended account tries to log in. |
| `404` | `VENUE_NOT_FOUND` / `COURT_NOT_FOUND` | Unknown resource or a venue/court outside the authenticated owner's account. |
| `404` | `PRICING_NOT_FOUND` | Pricing rule does not belong to the target court. |
| `404` | `BOOKING_NOT_FOUND` / `PAYMENT_NOT_FOUND` | Unknown reference/ID. |
| `409` | `SLOT_UNAVAILABLE` | Concurrent/duplicate slot occupancy. |
| `409` | `COURT_EXISTS` | Duplicate court name within the same venue. |
| `409` | `COURT_UNAVAILABLE` | Inactive court or unapproved venue. |
| `409` | `VENUE_CLOSED` | No opening hours for that date. |
| `409` | `INVALID_STATUS` | Owner booking transition not allowed (e.g. complete a pending booking, re-complete a completed booking, cancel a terminal booking). |
| `409` | `ALREADY_PAID` | Payment attempted on a confirmed booking. |
| `409` | `BOOKING_NOT_PAYABLE` | Booking expired/cancelled/completed. |
| `410` | `BOOKING_EXPIRED` | Hold expired before verification. |
| `422` | `VALIDATION_ERROR` | Field-level validation failure; inspect `details`. |
| `422` | `DATE_IN_PAST` / `DATE_TOO_FAR` | Availability date outside the allowed window. |
| `422` | `SLOT_IN_PAST` | Booking start time already passed. |
| `422` | `AMOUNT_MISMATCH` | Payment amount differs from booking total. |
| `503` | `GATEWAY_NOT_CONFIGURED` | eSewa/Khalti credentials absent. |
| `501` | `GATEWAY_INTEGRATION_PENDING` | Adapter present but live redirect not implemented. |
| `500` | `SERVER_ERROR` | Unexpected server error; debug details only when `APP_DEBUG=true`. |

---

## 11. cURL examples

### Login and capture a token

```bash
curl -s http://127.0.0.1:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"customer@maidaan.test","password":"Password123!"}'
```

### Check availability

```bash
curl -s "http://127.0.0.1:8000/api/courts/2/availability?date=2026-12-07"
```

### Create a booking

```bash
curl -s http://127.0.0.1:8000/api/bookings \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"court_id":2,"booking_date":"2026-12-07","start_time":"18:00","duration_minutes":60}'
```

### Complete a mock payment

```bash
curl -s http://127.0.0.1:8000/api/payments/mock/5/complete \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"outcome":"success"}'
```

---

## 12. Postman collection

The repository ships a complete regression suite:

- `postman/MaiDaan.postman_collection.json`
- `postman/MaiDaan-Local.postman_environment.json`

Import both, select **MaiDaan Local**, and run folders `00`–`05` in order. The collection captures tokens and IDs automatically.

Command line:

```powershell
npx newman run postman/MaiDaan.postman_collection.json `
  -e postman/MaiDaan-Local.postman_environment.json `
  --reporters cli
```

Expected clean run:

```text
requests: 62
assertions: 176
failures: 0
```

The suite covers health, all logins (including the second venue owner), discovery, availability and booked-slot regression, booking creation, mock payment success, cancellation with slot release, double-booking rejection, owner dashboard/stats, owner booking status filtering and invalid filter, venue validation and normalisation, court creation/duplicate rejection, pricing and opening-hours management, owner booking completion/cancellation and locked transitions, admin approval/moderation/settings and per-venue commission overrides, and cross-owner 404/403 isolation checks.

---

## 13. Implementation notes and limits

- **CSRF:** Bearer requests skip CSRF by design. If you test with a Postman session cookie instead of a bearer token, include `X-CSRF-Token`.
- **Cookies vs tokens:** Postman inherits cookies from prior login requests. The negative “no token” test runs after logout, so the session cookie is already destroyed. Use a fresh runner session if you reorder folders.
- **Time:** All date/time values are interpreted in `Asia/Kathmandu` and the MySQL session is set to `+05:45` by the connection configuration.
- **Money:** Amounts are NPR decimals. Slot prices are half the hourly rate; the API returns `price` for the 30-minute slot.
- **Rate limiting:** Not implemented; this is an academic prototype.
- **Owner validation:** venue and court text fields are trimmed in the controller; blank optional fields become `null`; emails are lowercased; unique venue slugs and per-venue court-name uniqueness are enforced by the repository/database constraints.
- **Availability booked slots:** occupied slots are read from `booking_slots` and MariaDB `HH:MM:SS` values are normalised to `HH:MM` before comparison.
- **Real gateways:** eSewa/Khalti adapters and callbacks are deliberately pending sandbox credentials. The mock gateway exists to demonstrate the verified-payment workflow safely.
