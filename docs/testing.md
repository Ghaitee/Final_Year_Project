# FutsalHub — Testing and Evaluation

**Project:** FutsalHub — Futsal Court Booking and Venue Management Platform  
**Prepared by:** Nayan Nembang (2511204)  
**Latest test run:** 11 December 2026  
**Document version:** 1.0

---

## 1. Purpose and scope

This document records how the FutsalHub prototype was verified against the objectives in the project proposal. It covers:

- functional testing of the three role journeys: customer, venue owner and platform administrator;
- automated regression testing of the JSON API with Postman and Newman;
- validation, authentication, authorization and CSRF checks;
- a usability heuristic review and responsive-layout inspection;
- a local performance baseline and a Lighthouse accessibility/SEO audit;
- known limitations and remaining work.

**Out of scope**

- Live eSewa/Khalti transactions. Sandbox credentials are not available; the mock gateway exercises the same booking → payment → verified → commission workflow. The real gateway adapters and callbacks are scaffolded.
- Production-scale load testing. FutsalHub is a single-host academic prototype running on the PHP development server.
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
| Node.js | 24.11.1 |
| API runner | Newman 6.2.3 |
| Browser | Chromium (OpenCode desktop browser) |
| Timezone | `Asia/Kathmandu` (UTC+05:45) |
| Demo accounts | `admin@futsalhub.test`, `owner@futsalhub.test`, `owner2@futsalhub.test`, `customer@futsalhub.test`, `rita@futsalhub.test` — password `Password123!` |

The database was rebuilt and seeded before the automated run. The suite itself creates additional records with unique timestamped names.

---

## 3. Test approach

| Level | Method | What it verifies |
|---|---|---|
| Static checks | `php -l`, `node --check`, `php artisan route:list` | Syntax errors, route registration and controller wiring |
| API integration | Newman/Postman collection, folders `00`–`05` | Status codes, response envelopes, database effects, role gates, validation |
| Web smoke tests | Authenticated HTTP requests and Chromium walkthrough | Pages render for each role, forms are prefilled, assets load |
| Browser form tests | Chromium: submit owner hours and admin commission forms | JavaScript serialisation, CSRF handling, API call, page reload |
| Security checks | Deliberate invalid requests | 401/403/404/409/419/422 behaviour, ownership isolation |
| Usability review | Heuristic checklist and responsive CSS inspection | Form clarity, feedback, consistency, error recovery |
| Accessibility | Lighthouse (desktop, current tab) | Accessibility, best-practices and SEO signals |
| Performance | Repeated page timing and Newman timings | Local response-time baseline and obvious bottlenecks |

Test data is disposable. The seeder truncates application tables, and the Postman suite captures the IDs and tokens it needs at runtime, so the run can be repeated from a clean seed.

---

## 4. Automated API regression suite

### 4.1 Location and command

- Collection: `postman/FutsalHub.postman_collection.json`
- Environment: `postman/FutsalHub-Local.postman_environment.json`
- Generator: `postman/build.php`

```powershell
php artisan db:seed --force

npx --yes newman run "postman\FutsalHub.postman_collection.json" `
  -e "postman\FutsalHub-Local.postman_environment.json" `
  --reporters cli --reporter-cli-no-banner

php artisan db:seed --force
```

The suite mutates bookings, venues and users, so the final seed restores the demo state.

### 4.2 Latest result

| Metric | Result |
|---|---|
| Iterations | 1 |
| Requests | **49** |
| Test scripts | 49 |
| Assertions | **133** |
| Failures | **0** |
| Total run duration | 6.8 s |
| Average response time | 74 ms (min 22 ms, max 472 ms) |
| Data received | ≈76.95 kB |

Raw Newman summary:

```text
┌─────────────────────────┬───────────────────┬───────────────────┐
│                         │          executed │            failed │
├─────────────────────────┼───────────────────┼───────────────────┤
│              iterations │                 1 │                 0 │
├─────────────────────────┼───────────────────┼───────────────────┤
│                requests │                49 │                 0 │
├─────────────────────────┼───────────────────┼───────────────────┤
│            test-scripts │                49 │                 0 │
├─────────────────────────┼───────────────────┼───────────────────┤
│      prerequest-scripts │                49 │                 0 │
├─────────────────────────┼───────────────────┼───────────────────┤
│              assertions │               133 │                 0 │
└─────────────────────────┴───────────────────┴───────────────────┘
total run duration: 6.8s
average response time: 74ms [min: 22ms, max: 472ms, s.d.: 106ms]
```

The slowest responses are the register and login requests because they perform bcrypt password hashing; run-to-run variance is expected on a development server. Booking, availability and dashboard requests are typically in the 20–55 ms range.

### 4.3 Coverage by folder

| Folder | Requests | Key scenarios |
|---|---:|---|
| `00 · Health & auth` | 7 | Health check, customer registration, login for customer/owner/admin, current user, logout and token revocation |
| `01 · Public discovery` | 5 | Venue list, city/search filter, venue detail, availability slots, past-date rejection |
| `02 · Customer booking & payment` | 11 | Booking hold, booking read, mock payment initiation/completion, customer dashboard, second booking, unconfigured eSewa rejection, cancellation, double-booking conflict, invalid payload |
| `03 · Venue owner` | 11 | Owner dashboard, owned venues, venue creation/update, seven-day opening hours, court creation/update, pricing creation/update, owner bookings, completion status |
| `04 · Platform admin` | 10 | Admin dashboard, pending queue, venue approval, per-venue commission override and reset, user list, suspend/reactivate, global commission read/update |
| `05 · Negative & role checks` | 5 | Missing token, customer blocked from owner API, owner blocked from admin API, invalid login, unknown venue |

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

### 4.5 Repeatability

The collection runs in folder order because later folders consume IDs captured earlier:

1. `00` logs in all roles and stores bearer tokens.
2. `02` creates the paid booking used by the owner folder.
3. `03` creates a venue, court, price band and opening hours.
4. `04` approves that venue and exercises commission and user moderation.
5. `05` deliberately sends unauthenticated and wrong-role requests.

Because the suite writes data, always reseed before publishing a result and reseed afterwards to restore the demo dataset.

---

## 5. Requirement traceability

| ID | Proposal requirement | Implementation | Test evidence | Status |
|---|---|---|---|---|
| R1 | Customer registration, login and role-based access | Laravel session + SHA-256 bearer tokens; `customer`, `owner`, `admin` roles | Newman `00`, `05`; TC-01–06 | Met |
| R2 | Search and browse futsal venues | Public venue list, search, city filter and detail page | Newman `01`; TC-07–08 | Met |
| R3 | Check court availability by date | 30-minute slot generator driven by operating hours, price bands and existing bookings | Newman `01`; TC-09–11 | Met |
| R4 | Book a court and prevent double booking | Transactional slot hold with expiry and overlap check | Newman `02`; TC-12–13 | Met |
| R5 | Online payment and commission | Mock gateway, verified callback, commission snapshot per booking | Newman `02`; TC-14–15 | Met (mock) |
| R6 | Owner venue, court and schedule management | Owner dashboard; create/edit venue, court and pricing; seven-day opening hours | Newman `03`; TC-21–29 | Met |
| R7 | Admin approval and platform management | Venue approval, user moderation, global and per-venue commission | Newman `04`; TC-31–35 | Met |
| R8 | REST API and documented contract | JSON API with consistent envelopes; `docs/api.md`; Postman collection | Full Newman run; API reference | Met |
| R9 | Input validation and security | Server-side validation, ownership checks, CSRF, hashed passwords and tokens | TC-04–06, TC-17, TC-37 | Met |
| R10 | Responsive and usable interface | Shared design system, breakpoints down to mobile, inline feedback | Section 7; TC-38–40 | Met with minor findings |
| R11 | Acceptable local performance | Indexed schema, eager-loaded dashboard data, local baseline recorded | Section 8 | Met for prototype scale |
| R12 | Test evidence for the report | This document + Newman collection and environment | This document | Met |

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
| L8 | Repository | No GitHub remote configured | Submission/hosting step still pending | Action required by author |

No functional defects were observed in the latest automated run.

---

## 10. Reproduction and evidence checklist

1. Confirm `.env` points at the local MariaDB database.
2. Rebuild and seed:

   ```powershell
   php artisan migrate:fresh --seed
   ```

3. Start the application:

   ```powershell
   php artisan serve --host=127.0.0.1 --port=8000
   ```

4. Run the API suite and retain the console output:

   ```powershell
   npx --yes newman run "postman\FutsalHub.postman_collection.json" `
     -e "postman\FutsalHub-Local.postman_environment.json" `
     --reporters cli --reporter-cli-no-banner
   ```

5. Confirm `requests: 49`, `assertions: 133`, `failures: 0`.
6. Reseed to restore demo data:

   ```powershell
   php artisan db:seed --force
   ```

7. For the browser checks, log in with the demo buttons on `/login` and open:
   - `/owner/dashboard` → **Opening hours** and **Edit venue details**
   - `/admin/dashboard` → the **Rate** column in venue performance
8. For Lighthouse, open the page in Chromium DevTools and run an Accessibility/Best Practices/SEO audit.

### Evidence summary

| Evidence | Location / result |
|---|---|
| Postman collection | `postman/FutsalHub.postman_collection.json` |
| Postman environment | `postman/FutsalHub-Local.postman_environment.json` |
| Collection generator | `postman/build.php` |
| Latest Newman run | 49 requests, 133 assertions, 0 failures, 6.8 s |
| API contract | `docs/api.md` |
| Database design | `docs/database-design.md` |
| Browser walkthrough | Owner hours form and admin commission form submitted successfully on 11 Dec 2026 |
| Accessibility audit | Lighthouse 94–96 accessibility, 100 best practices, 100 SEO |
| Performance baseline | Section 8.1 |

---

## 11. Conclusion

The implemented prototype satisfies the functional scope described in the proposal: customers can discover venues and book courts, the mock payment flow confirms bookings and records commission, owners can manage venues, courts, prices and weekly schedules, and administrators can approve venues, moderate accounts and control commission at platform and venue level. The automated regression suite passes cleanly with 49 requests and 133 assertions.

The remaining gaps are documented rather than hidden: live wallet integration awaits sandbox credentials, cancellation policy and commission auditing are future work, and the usability evidence is heuristic rather than a formal user study. Within those constraints, the implementation is stable, reproducible and ready for demonstration.
