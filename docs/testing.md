# MaiDaan — Testing and Evaluation

**Project:** MaiDaan — Futsal Court Booking and Venue Management Platform
**Prepared by:** Nayan Nembang (2511204)
**Latest test run:** 25 December 2026
**Document version:** 1.1

---

## 1. Purpose and scope

This document records how the MaiDaan prototype was verified against the objectives in the project proposal. It covers:

- functional testing of the three role journeys: customer, venue owner and platform administrator;
- automated regression testing with PHPUnit feature tests and the Postman/Newman JSON API collection;
- validation, authentication, authorization and CSRF checks;
- a usability heuristic review and responsive-layout inspection;
- a local performance baseline and a Lighthouse accessibility/SEO audit;
- known limitations and remaining work.

**Out of scope**

- Live eSewa/Khalti transactions. Sandbox credentials are not available; the mock gateway exercises the same booking → payment → verified → commission workflow. The real gateway adapters and callbacks are scaffolded.
- Production-scale load testing. MaiDaan is a single-host academic prototype running on the PHP development server.
- A formal usability study with external participants. A heuristic review and browser inspection were performed instead, and this is noted as a limitation.

---

## 2. Test environment

| Component | Version / configuration |
|---|---|
| Operating system | Windows 11 Home, build 10.0.26300 |
| Web server | PHP built-in development server, `http://127.0.0.1:8000` |
| PHP | 8.5.13 (NTS, Visual C++ 2022 x64) |
| Framework | Laravel 13.46.0 |
| Database | MariaDB 10.4.32 at `127.0.0.1:3306`, database `futsal_booking` |
| Test database | MariaDB database `futsal_booking_test`, created on demand by `tests/bootstrap.php`; the development database is never used by PHPUnit |
| PHPUnit | 12.5.48 |
| Node.js | 24.11.1 |
| API runner | Newman 6.2.3 |
| Browser | Chromium (OpenCode desktop browser) |
| Timezone | `Asia/Kathmandu` (UTC+05:45) |
| Demo accounts | `admin@maidaan.test`, `owner@maidaan.test`, `owner2@maidaan.test`, `customer@maidaan.test`, `rita@maidaan.test` — password `Password123!` |

The database was rebuilt and seeded before the automated run. The suite itself creates additional records with unique timestamped names.

---

## 3. Test approach

| Level | Method | What it verifies |
|---|---|---|
| Static checks | `php -l`, `node --check`, `php artisan route:list` | Syntax errors, route registration and controller wiring |
| API integration | Newman/Postman collection, folders `00`–`05` | Status codes, response envelopes, database effects, role gates, validation |
| PHPUnit feature tests | `tests/Feature` and `tests/Unit` on `futsal_booking_test` | Owner/API workflows, validation and normalization, ownership isolation, booking status rules, availability regression and Blade dashboard rendering |
| Web smoke tests | Authenticated HTTP requests and Chromium walkthrough | Pages render for each role, forms are prefilled, assets load |
| Browser form tests | Chromium: submit owner hours and admin commission forms | JavaScript serialisation, CSRF handling, API call, page reload |
| Security checks | Deliberate invalid requests | 401/403/404/409/419/422 behaviour, ownership isolation |
| Usability review | Heuristic checklist and responsive CSS inspection | Form clarity, feedback, consistency, error recovery |
| Accessibility | Lighthouse (desktop, current tab) | Accessibility, best-practices and SEO signals |
| Performance | Repeated page timing and Newman timings | Local response-time baseline and obvious bottlenecks |

Test data is disposable. The seeder truncates application tables, and the Postman suite captures the IDs and tokens it needs at runtime, so the run can be repeated from a clean seed.

---

## 4. Automated test suites

Two automated suites back the regression evidence: the **Newman/Postman API regression suite** (4.1–4.5) and the **PHPUnit feature suite** (4.6). The Newman suite runs against the seeded development database; PHPUnit runs only against `futsal_booking_test` and never modifies `futsal_booking`.

### 4.1 Location and command

- Collection: `postman/MaiDaan.postman_collection.json`
- Environment: `postman/MaiDaan-Local.postman_environment.json`
- Generator: `postman/build.php`

```powershell
php artisan db:seed --force

npx --yes newman run "postman\MaiDaan.postman_collection.json" `
  -e "postman\MaiDaan-Local.postman_environment.json" `
  --reporters cli --reporter-cli-no-banner

php artisan db:seed --force
```

The suite mutates bookings, venues and users, so the final seed restores the demo state.

### 4.2 Latest result

| Metric | Result |
|---|---|
| Iterations | 1 |
| Requests | **62** |
| Test scripts | 62 |
| Assertions | **176** |
| Failures | **0** |
| Total run duration | 10.7 s |
| Average response time | 98 ms (min 34 ms, max 443 ms) |
| Data received | ≈87.57 kB |

Raw Newman summary:

```text
┌─────────────────────────┬───────────────────┬───────────────────┐
│                         │          executed │            failed │
├─────────────────────────┼───────────────────┼───────────────────┤
│              iterations │                 1 │                 0 │
├─────────────────────────┼───────────────────┼───────────────────┤
│                requests │                62 │                 0 │
├─────────────────────────┼───────────────────┼───────────────────┤
│            test-scripts │                62 │                 0 │
├─────────────────────────┼───────────────────┼───────────────────┤
│      prerequest-scripts │                62 │                 0 │
├─────────────────────────┼───────────────────┼───────────────────┤
│              assertions │               176 │                 0 │
└─────────────────────────┴───────────────────┴───────────────────┘
total run duration: 10.7s
average response time: 98ms [min: 34ms, max: 443ms, s.d.: 109ms]
```

The slowest responses are the register and login requests because they perform bcrypt password hashing; run-to-run variance is expected on a development server. Booking, availability and dashboard requests are typically in the 20–55 ms range.

### 4.3 Coverage by folder

| Folder | Requests | Key scenarios |
|---|---:|---|
| `00 · Health & auth` | 8 | Health check, customer registration, login for customer/owner/admin/second owner, current user, logout and token revocation |
| `01 · Public discovery` | 5 | Venue list, city/search filter, venue detail, availability slots, past-date rejection |
| `02 · Customer booking & payment` | 12 | Booking hold, booking read, mock payment initiation/completion, customer dashboard, second booking, unconfigured eSewa rejection, cancellation, released slot availability, double-booking conflict, invalid payload |
| `03 · Venue owner` | 19 | Owner dashboard, owned venues, venue validation and normalisation, venue create/update, seven-day opening hours, court creation/update, duplicate court rejection, pricing creation/update, owner bookings filter and invalid filter, seeded pending booking cancellation, completion status and completed-booking lock |
| `04 · Platform admin` | 10 | Admin dashboard, pending queue, venue approval, per-venue commission override and reset, user list, suspend/reactivate, global commission read/update |
| `05 · Negative & role checks` | 8 | Missing token, customer blocked from owner API, owner blocked from admin API, invalid login, unknown venue, second-owner booking scoping, cross-owner venue 404 and booking 403 |

### 4.4 What the assertions check

- The response envelope is consistently `{ success, message, data }` on success and `{ success, error: { code, message, details? } }` on failure.
- HTTP status codes match the error class: `401` unauthenticated, `403` forbidden, `404` not found, `409` slot conflict, `422` validation.
- Booking totals are calculated on the server, not trusted from the client.
- A confirmed payment records the commission rate and amount on the booking and reduces the venue net amount.
- A second overlapping booking is rejected, and cancelling releases the slot.
- Owner operations are scoped to the authenticated owner; the admin API is blocked for non-admins.
- Opening hours are stored as seven rows and a closed day is preserved.
- A venue commission override is applied and can be cleared back to the platform default.
- Customer responses do not expose commission fields.
- Owner booking filtering returns only the requested status; an unknown status returns `422 VALIDATION_ERROR`.
- Venue and court inputs are trimmed, blank optional fields become `null`, emails are lowercased, slugs are unique and regenerated only when the name changes, and duplicate court names return `409`.
- A completed booking cannot be completed again or cancelled, and a pending booking cannot be completed.
- Cancelling releases its database slots; cancelling a confirmed booking reverses earned commission while retaining the snapshotted amount.
- Availability marks booked slots as unavailable (`reason: "booked"`) and shows them available again after cancellation.
- The second owner sees only their own bookings, receives `404 VENUE_NOT_FOUND` on another owner's venue and `403 FORBIDDEN` on another owner's booking.

### 4.5 Repeatability

The collection runs in folder order because later folders consume IDs captured earlier:

1. `00` logs in all roles, including the second owner, and stores bearer tokens.
2. `02` creates the paid booking used by the owner folder, cancels the second hold and checks that its slot is released again.
3. `03` creates and updates a venue, court, price band and opening hours; filters owner bookings; cancels the seeded pending booking; marks the paid booking completed; and confirms the completed booking is locked.
4. `04` approves that venue and exercises commission and user moderation.
5. `05` deliberately sends unauthenticated, wrong-role and second-owner requests.

The suite was run against a freshly rebuilt development database (`php artisan migrate:fresh --seed --force`). Because the suite writes data, always reseed before publishing a result and reseed afterwards to restore the demo dataset. PHPUnit (4.6) is independent and does not require reseeding `futsal_booking`.

### 4.6 PHPUnit feature suite

Location and command:

- `tests/Feature/` and `tests/Unit/`
- `tests/TestCase.php`, `tests/bootstrap.php`, `.env.testing`, `phpunit.xml`

```powershell
php artisan test --colors=never
# or: php vendor/bin/phpunit --colors=never
```

Latest result:

| Metric | Result |
|---|---|
| Tests | **35** |
| Assertions | **477** |
| Failures | **0** |
| Duration | 44.1 s |

The suite runs on PHPUnit 12.5.48 against MySQL/MariaDB database `futsal_booking_test`. `tests/bootstrap.php` creates the test database on demand from `.env.testing` / `.env` credentials; `phpunit.xml` pins `DB_CONNECTION=mysql` and `DB_DATABASE=futsal_booking_test`. `tests/TestCase.php` uses `DatabaseMigrations`, seeds `DatabaseSeeder` before each test and throws a `RuntimeException` if the connection is not MySQL or the database is not `futsal_booking_test`.

| Test file | Tests | What it covers |
|---|---:|---|
| `tests/Feature/OwnerDashboardApiTest.php` | 6 | Guest/customer role guards; owner-scoped dashboard stats, venues and bookings; second-owner isolation; valid status filters; invalid status `422` |
| `tests/Feature/OwnerVenueManagementTest.php` | 15 | Venue list scoping; venue creation normalisation; venue validation; unique slug generation; update normalisation and slug regeneration; partial updates; blank required field rejection; cross-owner venue/court/pricing `404`; opening hours save and validation; court add/update and duplicate `409`; pricing add/update and validation |
| `tests/Feature/BookingWorkflowTest.php` | 6 | Booked-slot availability regression (`HH:MM:SS` → `HH:MM`), customer cancellation slot release, owner completion and terminal lock, owner cancellation rules and commission reversal, pending-booking completion rejection, owner status payload/role/ownership checks |
| `tests/Feature/OwnerDashboardWebTest.php` | 6 | Owner Blade dashboard stats, venue cards, commission hints, status filters and links; filtered/empty/invalid status views; rejected venue notice and fallback reason; login/role gates; booking detail commission visibility and reference `404` |
| `tests/Feature/ExampleTest.php` + `tests/Unit/ExampleTest.php` | 2 | Protected endpoint requires authentication; framework unit placeholder |
| **Total** | **35** | **477 assertions** |

The feature suite is safe to run alongside the development server: it never writes to `futsal_booking`.

---

## 5. Requirement traceability

| ID | Proposal requirement | Implementation | Test evidence | Status |
|---|---|---|---|---|
| R1 | Customer registration, login and role-based access | Laravel session + SHA-256 bearer tokens; `customer`, `owner`, `admin` roles | Newman `00`, `05`; TC-01–06 | Met |
| R2 | Search and browse futsal venues | Public venue list, search, city filter and detail page | Newman `01`; TC-07–08 | Met |
| R3 | Check court availability by date | 30-minute slot generator driven by operating hours, price bands and existing bookings | Newman `01`; PHPUnit `BookingWorkflowTest`; TC-09–14, TC-58–59 | Met |
| R4 | Book a court and prevent double booking | Transactional slot hold with expiry and overlap check | Newman `02`; PHPUnit `BookingWorkflowTest`; TC-15–17, TC-21 | Met |
| R5 | Online payment and commission | Mock gateway, verified callback, commission snapshot per booking | Newman `02`; TC-14–15 | Met (mock) |
| R6 | Owner venue, court and schedule management | Owner dashboard; create/edit venue, court and pricing; seven-day opening hours; booking status operations | Newman `03`; PHPUnit owner feature tests; TC-24–34, TC-48–57, TC-60 | Met |
| R7 | Admin approval and platform management | Venue approval, user moderation, global and per-venue commission | Newman `04`; TC-31–35 | Met |
| R8 | REST API and documented contract | JSON API with consistent envelopes; `docs/api.md`; Postman collection | Full Newman run; PHPUnit API tests; API reference | Met |
| R9 | Input validation and security | Server-side validation, ownership checks, CSRF, hashed passwords and tokens | TC-04–06, TC-17, TC-37, TC-48–60; PHPUnit validation and isolation tests | Met |
| R10 | Responsive and usable interface | Shared design system, breakpoints down to mobile, inline feedback | Section 7; TC-38–40 | Met with minor findings |
| R11 | Acceptable local performance | Indexed schema, eager-loaded dashboard data, local baseline recorded | Section 8 | Met for prototype scale |
| R12 | Test evidence for the report | This document + PHPUnit suite + Newman collection and environment | This document | Met |

---

## 6. Functional test cases

### 6.1 Authentication and access control

| ID | Test case | Expected result | Result |
|---|---|---|---|
| TC-01 | Register a new customer with valid details | `201`, token issued, customer dashboard route | Pass |
| TC-02 | Log in as customer, owner and admin | `200`, correct role and role-aware home route | Pass |
| TC-03 | Log out and reuse the bearer token | Token revoked; protected request returns `401` | Pass |
| TC-04 | Call a protected API without a token | `401 UNAUTHENTICATED` | Pass |
| TC-05 | Customer calls owner API; owner calls admin API | `403 FORBIDDEN` in both cases | Pass |
| TC-06 | Submit a session-authenticated mutation without a CSRF token | `419` and no state change | Pass |
| TC-07 | Owner A tries to edit a venue owned by Owner B | `404 VENUE_NOT_FOUND`, no update | Pass |
| TC-08 | Owner calls the admin commission endpoint | `403 FORBIDDEN` | Pass |

### 6.2 Discovery and availability

| ID | Test case | Expected result | Result |
|---|---|---|---|
| TC-09 | List approved venues | Only approved venues, with court count and minimum price | Pass |
| TC-10 | Filter by city and search text | Matching subset, filter echoed in response | Pass |
| TC-11 | Open venue detail | Courts, price bands and opening hours returned | Pass |
| TC-12 | Request availability for a future date | 30-minute slots with price, contiguous options and booked slots removed | Pass |
| TC-13 | Request availability for a past date | `422 DATE_IN_PAST` | Pass |
| TC-14 | Mark a weekday closed and request availability for that weekday | Closed day produces zero slots | Pass |

### 6.3 Booking and payment

| ID | Test case | Expected result | Result |
|---|---|---|---|
| TC-15 | Create a booking with a valid slot | `201`, status `pending`, server-calculated total, hold expiry set | Pass |
| TC-16 | Create an overlapping booking | `409 SLOT_UNAVAILABLE`; original hold intact | Pass |
| TC-17 | Submit an invalid booking payload | `422 VALIDATION_ERROR` with field-level details | Pass |
| TC-18 | Initiate a mock payment | `201`, gateway `mock`, redirect URL returned | Pass |
| TC-19 | Complete the mock payment | Booking becomes `confirmed`; commission rate/amount stored; net amount below gross | Pass |
| TC-20 | Read the booking as its customer | Payment history visible; commission fields hidden | Pass |
| TC-21 | Cancel a pending booking | `200`, status `cancelled`, slots released | Pass |
| TC-22 | Request eSewa before credentials are configured | `503 GATEWAY_NOT_CONFIGURED` | Pass |
| TC-23 | Open customer dashboard | Stats, upcoming bookings and history returned | Pass |

### 6.4 Venue owner

| ID | Test case | Expected result | Result |
|---|---|---|---|
| TC-24 | Open owner dashboard | Own venues with courts, prices and opening hours; portfolio stats | Pass |
| TC-25 | Create a venue | `201`, status `pending`, admin approval required | Pass |
| TC-26 | Edit venue name, city, address, contact and cover image | Values persist; slug regenerated when the name changes | Pass |
| TC-27 | Add a court | `201`, unique per venue, duplicate returns `409` | Pass |
| TC-28 | Rename a court and change type/status | `200`, values persist | Pass |
| TC-29 | Add and edit a price band | `201`/`200`, rate and time window persist | Pass |
| TC-30 | Save seven opening-hour rows with Monday closed | All rows persist; Monday stored as closed | Pass |
| TC-31 | Submit hours with fewer than seven rows or closing before opening | `422 VALIDATION_ERROR`, no update | Pass |
| TC-32 | Mark a paid booking completed | `200`, status `completed` | Pass |
| TC-33 | Open the owner edit-venue and opening-hours panels in Chromium | Forms prefilled; seven day rows and 28 fields render | Pass |
| TC-34 | Change Monday to closed in the browser and submit | Page reloads and the API reports Monday closed | Pass |

### 6.5 Administration

| ID | Test case | Expected result | Result |
|---|---|---|---|
| TC-35 | Open admin dashboard | Platform stats, pending queue, venue performance and recent bookings | Pass |
| TC-36 | Approve a pending venue | `200`, status `approved`, rejection reason cleared | Pass |
| TC-37 | Suspend and reactivate a customer | Status changes persist; admin accounts cannot be suspended this way | Pass |
| TC-38 | Read and update the global commission rate | `200`, value persisted and returned as a number | Pass |
| TC-39 | Set a venue commission override | `200`, venue stores the override; global default unchanged | Pass |
| TC-40 | Clear a venue commission override | `200`, override becomes `null` and the venue falls back to the default | Pass |
| TC-41 | Submit a commission rate outside 0–50 | `422 VALIDATION_ERROR`, no update | Pass |
| TC-42 | Set a venue override in the Chromium dashboard form | Value persists after reload and appears in the admin API | Pass |

### 6.6 Cross-cutting and security

| ID | Test case | Expected result | Result |
|---|---|---|---|
| TC-43 | Render public pages, login/register, customer/owner/admin dashboards and checkout | HTTP `200`, expected content and CSRF meta tag | Pass |
| TC-44 | Verify JavaScript syntax and PHP syntax | `node --check` and `php -l` clean; routes registered | Pass |
| TC-45 | Inspect SQL access | Eloquent/query builder with bound parameters; no user input concatenated into SQL | Pass (review) |
| TC-46 | Verify password and token storage | Passwords hashed with bcrypt; bearer tokens stored as SHA-256 hashes | Pass (review) |
| TC-47 | Check commission history behaviour | Booking stores its own rate/amount at payment; later overrides do not rewrite history | Pass |

### 6.7 Owner dashboard and automation additions (25 December 2026)

| ID | Test case | Expected result | Result |
|---|---|---|---|
| TC-48 | Open owner dashboard as the seeded owner and as the second owner | First owner sees stats (4 total / 2 upcoming / 1 pending / gross 4800 / commission 540 / net 4260), 3 venues and 4 own bookings only; second owner sees venue 3 and booking 4 only | Pass |
| TC-49 | Filter `/api/owner/bookings` by each valid status and by an invalid status | Only matching statuses returned and count matches; invalid status returns `422 VALIDATION_ERROR` with `details.status` | Pass |
| TC-50 | Open `/owner/dashboard` with `?status=pending`, `?status=completed` and an invalid status | Pending renders 1 booking and active chip; completed shows empty state and reset link; invalid status falls back to all 4 without leaking invalid text | Pass |
| TC-51 | Create a venue with padded name/address/city, whitespace description, mixed-case email and blank phone | `201`; trimmed values; description/phone `null`; lowercase email; unique slug; status `pending` | Pass |
| TC-52 | Update a venue's name and optional fields; send a partial update; attempt duplicate slug name | Name/optional values trimmed and normalised; slug regenerated only when trimmed name differs; duplicate name receives unique suffix; partial update keeps name/slug | Pass |
| TC-53 | Submit blank required venue/court fields, malformed email, unknown court type or negative hourly rate | `422 VALIDATION_ERROR` with field-level `details`; database unchanged | Pass |
| TC-54 | Add or rename a court to a name already used at the same venue; use the same name at another venue | Same-venue duplicate returns `409 COURT_EXISTS`; same name at another venue returns `201` | Pass |
| TC-55 | Owner 1 targets owner 2 venue/court/pricing; owner 2 targets owner 1 booking | Cross-owner venue/court/pricing returns `404`; cross-owner booking returns `403 FORBIDDEN`; no data changes | Pass |
| TC-56 | Mark a confirmed booking completed, then retry completion/cancellation; try completing pending or cancelled booking | First completion `200` with commission `earned`; follow-ups return `409 INVALID_STATUS`; pending cannot be completed without changing slots/status | Pass |
| TC-57 | Cancel pending and confirmed bookings as owner | Pending cancel releases slots and keeps commission `pending`; confirmed cancel releases slots and reverses earned commission while retaining amount; repeated cancel `409`; stats recomputed from remaining earned commission | Pass |
| TC-58 | Request availability for seeded booked slots | MariaDB `HH:MM:SS` values normalised: court 1 tomorrow `18:00`/`18:30` and court 3 `+2 days` `19:00`/`19:30`/`20:00` return `available: false, reason: "booked"` | Pass |
| TC-59 | Customer cancels a confirmed booking and availability is requested again | Slots are released from `booking_slots`; same slots return `available: true, reason: null`; other paid slot remains booked | Pass |
| TC-60 | Render rejected venue notice, owner dashboard auth gates and booking detail commission visibility | Rejection reason or fallback shown; guest redirected to login; customer/admin get `403`; owning owner sees commission figures, customer does not; other owner's reference `403`; unknown reference `404` | Pass |

---

## 7. Usability and compatibility review

### 7.1 Heuristic checklist

| # | Heuristic | Review focus | Observation | Status |
|---|---|---|---|---|
| U1 | Visibility of system status | Loading states, toasts, badges, counts | Buttons show saving states; toasts confirm actions; booking and payment states use labelled badges | Pass |
| U2 | Match between system and real world | Futsal and local conventions | Courts, slots, NPR amounts, 12-hour times and weekday names are used consistently | Pass |
| U3 | User control and freedom | Reversible actions | Forms can be collapsed; edits are explicit; cancellation is confirmed for destructive booking actions | Pass |
| U4 | Consistency and standards | Buttons, forms, cards, spacing | Shared design system and the same form pattern across owner and admin panels | Pass |
| U5 | Error prevention | Constraints before submission | Required fields, min/max rates, `type="time"`, server-side validation and conflict checks | Pass |
| U6 | Recognition rather than recall | Prefilled context | Edit forms are prefilled; opening hours default to existing values; demo credentials are one click away | Pass |
| U7 | Flexibility and efficiency | Filters, direct links, shortcuts | Search/city filters, dashboard shortcuts and direct venue pages; no keyboard shortcuts | Partial |
| U8 | Aesthetic and minimalist design | Visual hierarchy | Clear card layout, restrained palette and consistent typography | Pass |
| U9 | Help users recover from errors | Error messages | Inline alerts and field-level API errors; expired or unavailable slots are explained | Pass |
| U10 | Help and documentation | On-screen guidance | Hints under opening hours and commission fields; README and API reference | Pass |

### 7.2 Responsive layout

- Breakpoints are defined at 1120, 1024, 900, 760, 640 and 520 px. Dashboard columns collapse to a single column; the opening-hours grid collapses to two fields per row below 760 px.
- The owner dashboard was inspected at desktop width: `document.scrollWidth` did not exceed the viewport, so there was no horizontal overflow.
- Forms use a single-column mobile pattern and native date/time controls.
- A physical-device pass (iOS Safari and a low-end Android device) was **not** performed and is recommended before submission demonstrations.

### 7.3 Lighthouse results

Lighthouse was run in Chromium against the local development server. Scores are desktop scores and are indicative, not a production guarantee.

| Page | Accessibility | Best practices | SEO | Observations |
|---|---:|---:|---:|---|
| Public home | 94 | 100 | 100 | Colour contrast; heading order; visible label/accessible-name mismatch |
| Owner dashboard | 95 | 100 | 100 | Colour contrast; one large table without complete header associations |
| Admin dashboard | 96 | 100 | 100 | Colour contrast |

The contrast findings relate to muted helper text on the cream background. They do not block use, but raising the contrast of secondary text is a low-effort improvement.

---

## 8. Performance baseline

### 8.1 Page timings

Each page was requested three times through the local PHP development server on the same machine. The first home request includes cold-start overhead.

| Page | HTTP | HTML size | Average | Range |
|---|---:|---:|---:|---:|
| `/` | 200 | 24.3 kB | 104 ms | 53–201 ms |
| `/venues` | 200 | 13.4 kB | 53 ms | 50–57 ms |
| `/venues/goalpoint-futsal-arena` | 200 | 18.3 kB | 51 ms | 44–57 ms |
| `/login` | 200 | 9.5 kB | 45 ms | 39–57 ms |
| `/dashboard` (customer) | 200 | 19.1 kB | 71 ms | 69–75 ms |
| `/owner/dashboard` | 200 | 131.2 kB | 160 ms | 150–169 ms |
| `/admin/dashboard` | 200 | 32.3 kB | 136 ms | 106–176 ms |

Observations:

- Public pages and the customer dashboard are comfortably under 100 ms locally.
- The owner dashboard is the heaviest page because every venue renders inline edit forms, pricing bands and seven opening-hour rows. At the seeded three-venue scale this is acceptable; a production version should paginate or lazy-load venue panels.
- No external font, analytics or CDN request blocks rendering. CSS and JavaScript are served locally.

### 8.2 Database and API notes

- Foreign keys and unique constraints cover the hot paths (`venues.slug`, `courts.venue_id + name`, `operating_hours.venue_id + day_of_week`, booking slot lookups).
- Booking overlap checks use indexed court/date/time columns.
- Dashboard queries are bounded (recent bookings limited, venue performance limited to ten rows).
- The API shows no N+1 pattern in the exercised paths; venue details load courts, rules and hours explicitly.

### 8.3 Performance checklist

| Check | Result |
|---|---|
| Public pages respond in under 250 ms locally | Pass |
| Authenticated dashboards respond in under 250 ms locally | Pass |
| No page throws a 500 error under normal load | Pass |
| Booking conflict check runs inside a transaction | Pass |
| No unbounded “all bookings” query on dashboards | Pass |
| Owner dashboard pagination for large portfolios | Not implemented — limitation |
| Production load/soak testing | Not performed — limitation |

---

## 9. Defects and known limitations

| ID | Area | Description | Impact | Status |
|---|---|---|---|---|
| L1 | Payments | eSewa/Khalti adapters require sandbox credentials; only the mock gateway completes payments | Cannot demonstrate a live wallet transaction | Accepted for proposal scope |
| L2 | Cancellation | No per-venue cancellation window or refund policy | A customer can cancel a pending hold at any time; paid cancellations are admin/owner actions | Future work |
| L3 | Usability | No formal participant study; findings are heuristic | Subjective usability claims are limited | Recommended before final defence |
| L4 | Accessibility | Muted text contrast and one owner table header association flagged by Lighthouse | Minor screen-reader/readability issues | Low priority |
| L5 | Scale | Owner dashboard renders all venues and forms in one document | Slower with a large portfolio | Paginate/lazy-load in production |
| L6 | Operations | No rate limiting, queue worker or production web server configuration | Not production-hardened | Out of scope for prototype |
| L7 | Commission audit | Only the current override is stored; changes are not written to an audit log | Cannot reconstruct who changed a rate and when | Future work |
| L8 | Repository | No GitHub remote configured | Submission/hosting step still pending | Resolved — `origin` configured to `https://github.com/Ghaitee/Final_Year_Project.git`; weekly commits pushed to `main` |
| L9 | Availability | Booked slots could appear free on MariaDB because `TIME` values are returned as `HH:MM:SS` while availability slot keys use `HH:MM` | Players could attempt to book already-held slots | Resolved 25 Dec 2026 in `BookingRepository::bookedSlotStarts()`; covered by TC-58/TC-59 and Newman |

The latest automated runs (35 PHPUnit tests / 477 assertions and 62 Newman requests / 176 assertions) completed with zero failures. The one functional defect found while preparing this week's work (L9) was fixed and covered by regression assertions; the seeded development database was rebuilt with the Laravel schema because it still contained the legacy custom-PHP schema.

---

## 10. Reproduction and evidence checklist

1. Confirm `.env` points at the local MariaDB development database (`futsal_booking`).
2. Rebuild and seed the development database (required when legacy prototype schema or tables exist):

   ```powershell
   php artisan migrate:fresh --seed --force
   ```

3. Start the application:

   ```powershell
   php artisan serve --host=127.0.0.1 --port=8000
   ```

4. Run the PHPUnit feature suite (uses `futsal_booking_test`; the development database is untouched):

   ```powershell
   php artisan test --colors=never
   ```

   Confirm `Tests: 35 passed (477 assertions)` and 0 failures.
5. Run the API suite and retain the console output:

   ```powershell
   npx --yes newman run "postman\MaiDaan.postman_collection.json" `
     -e "postman\MaiDaan-Local.postman_environment.json" `
     --reporters cli --reporter-cli-no-banner
   ```

6. Confirm `requests: 62`, `assertions: 176`, `failures: 0`.
7. Reseed to restore demo data:

   ```powershell
   php artisan db:seed --force
   ```

8. For the browser checks, log in with the demo buttons on `/login` and open:
   - `/owner/dashboard` → **Opening hours**, **Edit venue details**, status filter chips and a booking **View** link
   - `/bookings/FB-DEMO-0001` → commission breakdown for the owning owner
   - `/admin/dashboard` → the **Rate** column in venue performance
9. For Lighthouse, open the page in Chromium DevTools and run an Accessibility/Best Practices/SEO audit.

### Evidence summary

| Evidence | Location / result |
|---|---|
| PHPUnit feature suite | `tests/Feature` + `tests/Unit`; 35 tests, 477 assertions, 0 failures on `futsal_booking_test` |
| Weekly log book | `docs/logbook/2026-12-25-owner-dashboard.md` |
| Postman collection | `postman/MaiDaan.postman_collection.json` |
| Postman environment | `postman/MaiDaan-Local.postman_environment.json` |
| Collection generator | `postman/build.php` |
| Latest Newman run | 62 requests, 176 assertions, 0 failures, 10.7 s |
| API contract | `docs/api.md` |
| Database design | `docs/database-design.md` |
| Browser walkthrough | Owner hours form and admin commission form submitted successfully on 11 Dec 2026; owner dashboard, filters and booking detail verified 25 Dec 2026 |
| Accessibility audit | Lighthouse 94–96 accessibility, 100 best practices, 100 SEO (11 Dec 2026 baseline) |
| Performance baseline | Section 8.1 |

---

## 11. Conclusion

The implemented prototype satisfies the functional scope described in the proposal: customers can discover venues and book courts, the mock payment flow confirms bookings and records commission, owners can manage venues, courts, prices, weekly schedules and booking transitions, and administrators can approve venues, moderate accounts and control commission at platform and venue level. The automated evidence passes cleanly with 35 PHPUnit tests (477 assertions) and 62 Newman requests (176 assertions), with zero failures.

The remaining gaps are documented rather than hidden: live wallet integration awaits sandbox credentials, cancellation policy and commission auditing are future work, and the usability evidence is heuristic rather than a formal user study. Within those constraints, the implementation is stable, reproducible and ready for demonstration.
