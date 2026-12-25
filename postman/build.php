<?php

declare(strict_types=1);

/**
 * Builds the importable Postman collection and local environment.
 *
 * Usage: php postman/build.php
 */

function bearer(string $tokenVariable): array
{
    return [
        'type' => 'bearer',
        'bearer' => [
            ['key' => 'token', 'value' => '{{' . $tokenVariable . '}}', 'type' => 'string'],
        ],
    ];
}

function testScript(string $code): array
{
    return [
        'listen' => 'test',
        'script' => [
            'type' => 'text/javascript',
            'exec' => explode("\n", trim($code)),
        ],
    ];
}

function jsonBody(string $json): array
{
    return [
        'mode' => 'raw',
        'raw' => trim($json),
        'options' => ['raw' => ['language' => 'json']],
    ];
}

function request(
    string $name,
    string $method,
    string $path,
    string $description = '',
    ?string $body = null,
    ?string $tests = null,
    ?array $auth = null
): array {
    $item = [
        'name' => $name,
        'request' => [
            'method' => strtoupper($method),
            'header' => [
                ['key' => 'Accept', 'value' => 'application/json'],
            ],
            'url' => '{{baseUrl}}' . $path,
            'description' => $description,
        ],
    ];

    if ($body !== null) {
        $item['request']['header'][] = ['key' => 'Content-Type', 'value' => 'application/json'];
        $item['request']['body'] = jsonBody($body);
    }

    if ($auth !== null) {
        $item['request']['auth'] = $auth;
    }

    if ($tests !== null) {
        $item['event'] = [testScript($tests)];
    }

    return $item;
}

$loginPlayer = <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('bearer token returned', () => pm.expect(body.data.token).to.be.a('string').and.not.empty);
pm.test('player role', () => pm.expect(body.data.user.role).to.eql('customer'));
pm.test('role-aware home', () => pm.expect(body.data.home).to.eql('/dashboard'));

if (body.data && body.data.token) {
    pm.environment.set('customerToken', body.data.token);
    pm.environment.set('customerId', String(body.data.user.id));
}
JS;

$loginOwner = <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('venue owner role', () => pm.expect(body.data.user.role).to.eql('owner'));
pm.test('owner home', () => pm.expect(body.data.home).to.eql('/owner/dashboard'));

if (body.data && body.data.token) {
    pm.environment.set('ownerToken', body.data.token);
}
JS;

$loginAdmin = <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('administrator role', () => pm.expect(body.data.user.role).to.eql('admin'));
pm.test('admin home', () => pm.expect(body.data.home).to.eql('/admin/dashboard'));

if (body.data && body.data.token) {
    pm.environment.set('adminToken', body.data.token);
}
JS;

$loginOwnerTwo = <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('second venue owner role', () => pm.expect(body.data.user.role).to.eql('owner'));
pm.test('second owner home', () => pm.expect(body.data.home).to.eql('/owner/dashboard'));

if (body.data && body.data.token) {
    pm.environment.set('owner2Token', body.data.token);
}
JS;

$collection = [
    'info' => [
        '_postman_id' => '6a4f5c1e-8b5e-4e9f-9d71-maidaan2026',
        'name' => 'MaiDaan API',
        'description' => "End-to-end API regression suite for the MaiDaan academic project.\n\nRun the folders in order. The collection captures bearer tokens, venue/court IDs, the availability slot, booking reference, payment ID and the test venue ID into the active environment. Use the 'MaiDaan Local' environment and start the PHP server before running.",
        'schema' => 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
    ],
    'event' => [
        [
            'listen' => 'prerequest',
            'script' => [
                'type' => 'text/javascript',
                'exec' => [
                    '// Keep booking dates dynamic so the suite stays valid over time.',
                    'const date = new Date();',
                    'date.setDate(date.getDate() + 4);',
                    "pm.environment.set('bookingDate', date.toISOString().slice(0, 10));",
                ],
            ],
        ],
    ],
    'item' => [
        [
            'name' => '00 · Health & auth',
            'description' => 'Health check plus login for each demo role. Tokens are written to the environment for later folders.',
            'item' => [
                request(
                    'Health check',
                    'GET',
                    '/api/health',
                    'Verifies the API process and the MariaDB connection.',
                    null,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('database is connected', () => pm.expect(body.data.status).to.eql('ok'));
pm.test('database version reported', () => pm.expect(body.data.database).to.be.a('string'));
pm.test('time is ISO-8601', () => pm.expect(body.data.time).to.match(/^\d{4}-\d{2}-\d{2}T/));
JS
                ),
                request(
                    'Register player (unique email)',
                    'POST',
                    '/api/auth/register',
                    'Creates a throwaway player. Uses a timestamped email so repeated runs do not collide.',
                    <<<'JSON'
{
    "first_name": "Postman",
    "last_name": "Player",
    "email": "postman+{{$timestamp}}@maidaan.test",
    "phone": "9800000099",
    "password": "Password123!",
    "password_confirmation": "Password123!",
    "role": "customer"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('201 Created', () => pm.response.to.have.status(201));
pm.test('token issued', () => pm.expect(body.data.token).to.be.a('string').and.not.empty);

if (body.data && body.data.token) {
    pm.environment.set('newCustomerToken', body.data.token);
    pm.environment.set('newCustomerEmail', body.data.user.email);
}
JS
                ),
                request('Login player', 'POST', '/api/auth/login', 'Seeded customer account.', <<<'JSON'
{
    "email": "{{customerEmail}}",
    "password": "{{customerPassword}}"
}
JSON, $loginPlayer),
                request('Login venue owner', 'POST', '/api/auth/login', 'Seeded venue-owner account.', <<<'JSON'
{
    "email": "{{ownerEmail}}",
    "password": "{{ownerPassword}}"
}
JSON, $loginOwner),
                request('Login administrator', 'POST', '/api/auth/login', 'Seeded platform-admin account.', <<<'JSON'
{
    "email": "{{adminEmail}}",
    "password": "{{adminPassword}}"
}
JSON, $loginAdmin),
                request('Login second venue owner', 'POST', '/api/auth/login', 'Seeded second venue-owner account used for cross-owner isolation checks.', <<<'JSON'
{
    "email": "{{owner2Email}}",
    "password": "{{owner2Password}}"
}
JSON, $loginOwnerTwo),
                request(
                    'Current user',
                    'GET',
                    '/api/auth/me',
                    'Reads the identity behind the player bearer token.',
                    null,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('player permissions', () => pm.expect(body.data.permissions.is_customer).to.be.true);
pm.test('dashboard route', () => pm.expect(body.data.home).to.eql('/dashboard'));
JS,
                    bearer('customerToken')
                ),
                request(
                    'Logout throwaway session',
                    'POST',
                    '/api/auth/logout',
                    'Invalidates the token from the registration request, leaving the main player token intact.',
                    null,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('token revoked', () => pm.expect(body.data.logged_out).to.be.true);
JS,
                    bearer('newCustomerToken')
                ),
            ],
        ],
        [
            'name' => '01 · Public discovery',
            'description' => 'Venue browsing, filters, venue detail, live availability and a validation check.',
            'item' => [
                request(
                    'List public venues',
                    'GET',
                    '/api/venues',
                    'Captures the slug of the first venue for the detail request.',
                    null,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('venues returned', () => pm.expect(body.data.venues).to.be.an('array').with.length.above(2));
pm.test('city facets returned', () => pm.expect(body.data.cities).to.be.an('array'));

if (body.data.venues.length) {
    pm.environment.set('venueSlug', body.data.venues[0].slug);
}
JS
                ),
                request(
                    'Filter venues by city and search',
                    'GET',
                    '/api/venues?city=Kathmandu&q=Goalpoint',
                    'Checks the search/city query contract.',
                    null,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('search filter echoed', () => pm.expect(body.data.filters.q).to.eql('Goalpoint'));
pm.test('results match filter', () => pm.expect(body.data.venues.length).to.be.above(0));
pm.test('all results are in Kathmandu', () => {
    body.data.venues.forEach((venue) => pm.expect(venue.city).to.eql('Kathmandu'));
});
JS
                ),
                request(
                    'Venue detail',
                    'GET',
                    '/api/venues/{{venueSlug}}',
                    'Captures the first court ID for availability checks.',
                    null,
                    <<<'JS'
const venue = pm.response.json().data.venue;

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('courts listed', () => pm.expect(venue.courts).to.be.an('array').with.length.above(0));
pm.test('pricing visible', () => pm.expect(venue).to.have.property('min_price'));

if (venue.courts && venue.courts.length) {
    pm.environment.set('courtId', String(venue.courts[0].id));
}
pm.environment.set('venueSlug', venue.slug);
JS
                ),
                request(
                    'Live availability',
                    'GET',
                    '/api/courts/{{courtId}}/availability?date={{bookingDate}}',
                    'Captures a contiguous 60-minute slot and a separate slot for the cancellation test.',
                    null,
                    <<<'JS'
const availability = pm.response.json().data;

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('slots generated', () => pm.expect(availability.slots.length).to.be.above(0));
pm.test('court metadata returned', () => pm.expect(availability.court.id).to.be.a('number'));

let startTime = '';
for (let index = 0; index < availability.slots.length - 1; index += 1) {
    if (availability.slots[index].available && availability.slots[index + 1].available) {
        startTime = availability.slots[index].start_time;
        break;
    }
}

pm.test('contiguous 60-minute slot exists', () => pm.expect(startTime).to.not.eql(''));

const blocked = new Set();
if (startTime) {
    pm.environment.set('startTime', startTime);
    blocked.add(startTime);
    const startIndex = availability.slots.findIndex((slot) => slot.start_time === startTime);
    for (let offset = 0; offset < 2; offset += 1) {
        if (availability.slots[startIndex + offset]) {
            blocked.add(availability.slots[startIndex + offset].start_time);
        }
    }
}

const free = availability.slots.filter((slot) => slot.available);
const cancelSlot = free.slice().reverse().find((slot) => !blocked.has(slot.start_time));
pm.test('separate cancellation slot exists', () => pm.expect(cancelSlot).to.not.be.undefined);
if (cancelSlot) {
    pm.environment.set('cancelStartTime', cancelSlot.start_time);
}

pm.environment.set('courtId', String(availability.court.id));
pm.environment.set('availableSlotCount', String(free.length));
JS
                ),
                request(
                    'Availability rejects past dates',
                    'GET',
                    '/api/courts/{{courtId}}/availability?date=2020-01-01',
                    'Negative contract test for the date guard.',
                    null,
                    <<<'JS'
const body = pm.response.json();

pm.test('422 Unprocessable Entity', () => pm.response.to.have.status(422));
pm.test('DATE_IN_PAST code', () => pm.expect(body.error.code).to.eql('DATE_IN_PAST'));
JS
                ),
            ],
        ],
        [
            'name' => '02 · Customer booking & payment',
            'description' => 'Creates a booking, runs the mock gateway through success, verifies history/dashboard, then exercises cancellation and double-booking protection.',
            'auth' => bearer('customerToken'),
            'item' => [
                request(
                    'Create booking',
                    'POST',
                    '/api/bookings',
                    'Books the captured 60-minute window. Captures the booking reference and ID.',
                    <<<'JSON'
{
    "court_id": {{courtId}},
    "booking_date": "{{bookingDate}}",
    "start_time": "{{startTime}}",
    "duration_minutes": 60,
    "notes": "Postman end-to-end booking"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('201 Created', () => pm.response.to.have.status(201));
pm.test('booking is pending', () => pm.expect(body.data.booking.status).to.eql('pending'));
pm.test('server-calculated total', () => pm.expect(body.data.booking.total_amount).to.be.above(0));
pm.test('expiry window set', () => pm.expect(body.data.booking.expires_at).to.be.a('string'));

pm.environment.set('bookingReference', body.data.booking.reference);
pm.environment.set('bookingId', String(body.data.booking.id));
JS
                ),
                request(
                    'Read booking',
                    'GET',
                    '/api/bookings/{{bookingReference}}',
                    'Confirms owner/customer access to the booking detail.',
                    null,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('same booking reference', () => pm.expect(body.data.booking.reference).to.eql(pm.environment.get('bookingReference')));
pm.test('no payments yet', () => pm.expect(body.data.payments).to.be.an('array'));
JS
                ),
                request(
                    'Initiate mock payment',
                    'POST',
                    '/api/payments/initiate',
                    'Creates a mock gateway payment and captures its ID.',
                    <<<'JSON'
{
    "booking_reference": "{{bookingReference}}",
    "gateway": "mock"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('201 Created', () => pm.response.to.have.status(201));
pm.test('mock gateway selected', () => pm.expect(body.data.gateway).to.eql('mock'));
pm.test('redirect URL returned', () => pm.expect(body.data.redirect_url).to.match(/^\/payment\/mock\/\d+$/));

pm.environment.set('paymentId', String(body.data.payment.id));
pm.environment.set('redirectUrl', body.data.redirect_url);
JS
                ),
                request(
                    'Complete mock payment',
                    'POST',
                    '/api/payments/mock/{{paymentId}}/complete',
                    'Simulates a gateway callback. Confirms the booking and records commission server-side.',
                    <<<'JSON'
{
    "outcome": "success"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('payment successful', () => pm.expect(body.data.payment.status).to.eql('success'));
pm.test('booking confirmed', () => pm.expect(body.data.booking.status).to.eql('confirmed'));
pm.test('commission recorded', () => pm.expect(body.data.booking.commission_status).to.eql('earned'));
pm.test('net amount below gross', () => pm.expect(Number(body.data.booking.venue_net_amount)).to.be.below(Number(body.data.booking.total_amount)));
JS
                ),
                request(
                    'My bookings',
                    'GET',
                    '/api/bookings',
                    'Checks the customer booking history includes the new reference.',
                    null,
                    <<<'JS'
const body = pm.response.json();
const reference = pm.environment.get('bookingReference');

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('booking appears in history', () => {
    pm.expect(body.data.bookings.some((booking) => booking.reference === reference)).to.be.true;
});
pm.test('commission hidden from customer', () => {
    const booking = body.data.bookings.find((item) => item.reference === reference);
    pm.expect(booking).to.not.have.property('commission_amount');
});
JS
                ),
                request(
                    'Customer dashboard',
                    'GET',
                    '/api/customer/dashboard',
                    'Confirms aggregate customer stats and recent bookings.',
                    null,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('stats returned', () => pm.expect(body.data.stats).to.be.an('object'));
pm.test('upcoming bookings returned', () => pm.expect(body.data.upcoming).to.be.an('array'));
pm.test('booking history returned', () => pm.expect(body.data.bookings).to.be.an('array'));
JS
                ),
                request(
                    'Create second booking for cancellation',
                    'POST',
                    '/api/bookings',
                    'Uses a separate late slot so the cancellation test cannot release the paid booking.',
                    <<<'JSON'
{
    "court_id": {{courtId}},
    "booking_date": "{{bookingDate}}",
    "start_time": "{{cancelStartTime}}",
    "duration_minutes": 30,
    "notes": "Postman cancellation flow"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('201 Created', () => pm.response.to.have.status(201));
pm.test('second booking pending', () => pm.expect(body.data.booking.status).to.eql('pending'));

pm.environment.set('cancelReference', body.data.booking.reference);
pm.environment.set('cancelBookingId', String(body.data.booking.id));
JS
                ),
                request(
                    'eSewa gateway is not configured yet',
                    'POST',
                    '/api/payments/initiate',
                    'Documents the sandbox-credential guard without charging anything.',
                    <<<'JSON'
{
    "booking_reference": "{{cancelReference}}",
    "gateway": "esewa"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('503 Service Unavailable', () => pm.response.to.have.status(503));
pm.test('GATEWAY_NOT_CONFIGURED code', () => pm.expect(body.error.code).to.eql('GATEWAY_NOT_CONFIGURED'));
JS
                ),
                request(
                    'Cancel pending booking',
                    'POST',
                    '/api/bookings/{{cancelReference}}/cancel',
                    'Cancels the second hold and releases its database slot rows.',
                    null,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('booking cancelled', () => pm.expect(body.data.booking.status).to.eql('cancelled'));
JS
                ),
                request(
                    'Cancelled slot is available again',
                    'GET',
                    '/api/courts/{{courtId}}/availability?date={{bookingDate}}',
                    'Re-reads availability after cancellation: the cancelled slot is free while the paid slot stays booked.',
                    null,
                    <<<'JS'
const availability = pm.response.json().data;
const cancelStart = pm.environment.get('cancelStartTime');
const paidStart = pm.environment.get('startTime');
const cancelSlot = availability.slots.find((slot) => slot.start_time === cancelStart);
const paidSlot = availability.slots.find((slot) => slot.start_time === paidStart);

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('cancelled slot is available again', () => pm.expect(cancelSlot.available).to.be.true);
pm.test('cancelled slot reason cleared', () => pm.expect(cancelSlot.reason).to.be.null);
pm.test('paid slot remains unavailable', () => pm.expect(paidSlot.available).to.be.false);
pm.test('paid slot reason is booked', () => pm.expect(paidSlot.reason).to.eql('booked'));
JS
                ),
                request(
                    'Double booking is rejected',
                    'POST',
                    '/api/bookings',
                    'Re-books the paid slot and expects the database-level slot lock to return 409.',
                    <<<'JSON'
{
    "court_id": {{courtId}},
    "booking_date": "{{bookingDate}}",
    "start_time": "{{startTime}}",
    "duration_minutes": 30,
    "notes": "Should conflict with the paid booking"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('409 Conflict', () => pm.response.to.have.status(409));
pm.test('SLOT_UNAVAILABLE code', () => pm.expect(body.error.code).to.eql('SLOT_UNAVAILABLE'));
JS
                ),
                request(
                    'Invalid booking payload returns validation details',
                    'POST',
                    '/api/bookings',
                    'Checks the structured 422 error envelope.',
                    '{}',
                    <<<'JS'
const body = pm.response.json();

pm.test('422 Unprocessable Entity', () => pm.response.to.have.status(422));
pm.test('field-level details returned', () => pm.expect(body.error.details).to.have.property('court_id'));
pm.test('error envelope shape', () => pm.expect(body.success).to.be.false);
JS
                ),
            ],
        ],
        [
            'name' => '03 · Venue owner',
            'description' => 'Owner dashboard, venue/court/pricing management, booking list and completion status.',
            'auth' => bearer('ownerToken'),
            'item' => [
                request(
                    'Owner dashboard',
                    'GET',
                    '/api/owner/dashboard',
                    'Checks owner-only statistics and portfolio data.',
                    null,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('owner venues returned', () => pm.expect(body.data.venues).to.be.an('array').with.length.above(0));
pm.test('owner stats returned', () => pm.expect(body.data.stats).to.be.an('object'));
JS
                ),
                request(
                    'My venues',
                    'GET',
                    '/api/owner/venues',
                    'Captures the first owned venue ID.',
                    null,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('venues visible', () => pm.expect(body.data.count).to.be.above(0));

if (body.data.venues.length) {
    pm.environment.set('ownerVenueId', String(body.data.venues[0].id));
}
JS
                ),
                request(
                    'Venue validation rejects blank required fields',
                    'POST',
                    '/api/owner/venues',
                    'Blank name/address/city and malformed email return structured 422 details.',
                    <<<'JSON'
{
    "name": "   ",
    "address": "",
    "city": "",
    "email": "not-an-email"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('422 Unprocessable Entity', () => pm.response.to.have.status(422));
pm.test('VALIDATION_ERROR code', () => pm.expect(body.error.code).to.eql('VALIDATION_ERROR'));
pm.test('all invalid fields listed', () => {
    pm.expect(body.error.details).to.have.property('name');
    pm.expect(body.error.details).to.have.property('address');
    pm.expect(body.error.details).to.have.property('city');
    pm.expect(body.error.details).to.have.property('email');
});
JS
                ),
                request(
                    'Create venue',
                    'POST',
                    '/api/owner/venues',
                    'Creates a pending venue that the admin folder will approve.',
                    <<<'JSON'
{
    "name": "Postman Test Arena {{$timestamp}}",
    "description": "Venue created by the Postman regression suite.",
    "address": "Test Marg 12",
    "city": "Kathmandu",
    "phone": "9800000098",
    "email": "postman-arena-{{$timestamp}}@maidaan.test"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('201 Created', () => pm.response.to.have.status(201));
pm.test('venue awaits approval', () => pm.expect(body.data.venue.approval_status).to.eql('pending'));

pm.environment.set('newVenueId', String(body.data.venue.id));
pm.environment.set('newVenueSlug', body.data.venue.slug);
JS
                ),
                request(
                    'Update venue',
                    'PATCH',
                    '/api/owner/venues/{{newVenueId}}',
                    'Partial update of the newly created venue.',
                    <<<'JSON'
{
    "description": "Updated by Postman after creation.",
    "phone": "9800000097"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('description updated', () => pm.expect(body.data.venue.description).to.eql('Updated by Postman after creation.'));
JS
                ),
                request(
                    'Update venue name trims fields and regenerates slug',
                    'PATCH',
                    '/api/owner/venues/{{newVenueId}}',
                    'Trims the new name, lowercases the email, clears a blank phone and regenerates the slug.',
                    <<<'JSON'
{
    "name": "  Postman Arena Renamed  ",
    "email": "  POSTMAN-RENAMED@MAIDAAN.TEST  ",
    "phone": "   "
}
JSON,
                    <<<'JS'
const body = pm.response.json();
const venue = body.data.venue;

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('name trimmed', () => pm.expect(venue.name).to.eql('Postman Arena Renamed'));
pm.test('slug regenerated from new name', () => pm.expect(venue.slug).to.match(/^postman-arena-renamed(-\d+)?$/));
pm.test('email normalized to lowercase', () => pm.expect(venue.email).to.eql('postman-renamed@maidaan.test'));
pm.test('blank optional phone becomes null', () => pm.expect(venue.phone).to.be.null);

pm.environment.set('newVenueSlug', venue.slug);
JS
                ),
                request(
                    'Venue update rejects blank address',
                    'PATCH',
                    '/api/owner/venues/{{newVenueId}}',
                    'Required fields supplied on update cannot be blank.',
                    <<<'JSON'
{
    "address": "   "
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('422 Unprocessable Entity', () => pm.response.to.have.status(422));
pm.test('VALIDATION_ERROR code', () => pm.expect(body.error.code).to.eql('VALIDATION_ERROR'));
pm.test('address error returned', () => pm.expect(body.error.details).to.have.property('address'));
JS
                ),
                request(
                    'Set opening hours',
                    'PUT',
                    '/api/owner/venues/{{newVenueId}}/hours',
                    'Writes all seven weekly opening-hour rows, with Monday closed.',
                    <<<'JSON'
{
    "hours": [
        {"day_of_week": 0, "opens_at": "06:00", "closes_at": "23:00", "is_closed": 0},
        {"day_of_week": 1, "opens_at": "06:00", "closes_at": "23:00", "is_closed": 1},
        {"day_of_week": 2, "opens_at": "06:00", "closes_at": "23:00", "is_closed": 0},
        {"day_of_week": 3, "opens_at": "06:00", "closes_at": "23:00", "is_closed": 0},
        {"day_of_week": 4, "opens_at": "06:00", "closes_at": "23:00", "is_closed": 0},
        {"day_of_week": 5, "opens_at": "06:00", "closes_at": "23:00", "is_closed": 0},
        {"day_of_week": 6, "opens_at": "06:00", "closes_at": "23:00", "is_closed": 0}
    ]
}
JSON,
                    <<<'JS'
const body = pm.response.json();
const monday = body.data.operating_hours.find((day) => Number(day.day_of_week) === 1);

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('seven days saved', () => pm.expect(body.data.operating_hours).to.be.an('array').with.lengthOf(7));
pm.test('closed day stored', () => pm.expect(monday.is_closed).to.be.true);
JS
                ),
                request(
                    'Add court',
                    'POST',
                    '/api/owner/venues/{{newVenueId}}/courts',
                    'Adds a court to the pending venue and captures its ID.',
                    <<<'JSON'
{
    "name": "Postman Court {{$timestamp}}",
    "court_type": "indoor",
    "status": "active"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('201 Created', () => pm.response.to.have.status(201));
pm.test('court belongs to new venue', () => pm.expect(Number(body.data.court.venue_id)).to.eql(Number(pm.environment.get('newVenueId'))));

pm.environment.set('newCourtId', String(body.data.court.id));
JS
                ),
                request(
                    'Add pricing rule',
                    'POST',
                    '/api/owner/courts/{{newCourtId}}/pricing',
                    'Makes the new court bookable across the day.',
                    <<<'JSON'
{
    "name": "Postman Standard",
    "start_time": "06:00",
    "end_time": "23:00",
    "hourly_rate": 1500
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('201 Created', () => pm.response.to.have.status(201));
pm.test('hourly rate echoed', () => pm.expect(Number(body.data.pricing_rule.hourly_rate)).to.eql(1500));

pm.environment.set('newPricingId', String(body.data.pricing_rule.id));
JS
                ),
                request(
                    'Update court',
                    'PATCH',
                    '/api/owner/courts/{{newCourtId}}',
                    'Renames the new court and switches it outdoors.',
                    <<<'JSON'
{
    "name": "Postman Court Renamed",
    "court_type": "outdoor",
    "status": "active"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('court renamed', () => pm.expect(body.data.court.name).to.eql('Postman Court Renamed'));
pm.test('court type updated', () => pm.expect(body.data.court.court_type).to.eql('outdoor'));
JS
                ),
                request(
                    'Duplicate court name at same venue rejected',
                    'POST',
                    '/api/owner/venues/{{newVenueId}}/courts',
                    'Court names are unique per venue; the renamed court name collides with the existing row.',
                    <<<'JSON'
{
    "name": "Postman Court Renamed",
    "court_type": "indoor"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('409 Conflict', () => pm.response.to.have.status(409));
pm.test('COURT_EXISTS code', () => pm.expect(body.error.code).to.eql('COURT_EXISTS'));
JS
                ),
                request(
                    'Update pricing rule',
                    'PATCH',
                    '/api/owner/courts/{{newCourtId}}/pricing/{{newPricingId}}',
                    'Moves the price band to the evening and confirms the new rate.',
                    <<<'JSON'
{
    "name": "Postman Peak",
    "start_time": "17:00",
    "end_time": "23:00",
    "hourly_rate": 1800
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('price band renamed', () => pm.expect(body.data.pricing_rule.name).to.eql('Postman Peak'));
pm.test('hourly rate updated', () => pm.expect(Number(body.data.pricing_rule.hourly_rate)).to.eql(1800));
JS
                ),
                request(
                    'Owner bookings',
                    'GET',
                    '/api/owner/bookings',
                    'Lists bookings across the owner portfolio.',
                    null,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('booking list returned', () => pm.expect(body.data.bookings).to.be.an('array').with.length.above(0));
JS
                ),
                request(
                    'Owner bookings filtered by confirmed status',
                    'GET',
                    '/api/owner/bookings?status=confirmed',
                    'Status filter returns only confirmed bookings, including the newly paid one.',
                    null,
                    <<<'JS'
const body = pm.response.json();
const reference = pm.environment.get('bookingReference');

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('count matches returned list', () => pm.expect(body.data.count).to.eql(body.data.bookings.length));
pm.test('only confirmed bookings returned', () => {
    pm.expect(body.data.bookings.every((booking) => booking.status === 'confirmed')).to.be.true;
});
pm.test('new paid booking is present', () => {
    pm.expect(body.data.bookings.some((booking) => booking.reference === reference)).to.be.true;
});
pm.test('pending seed booking excluded', () => pm.expect(body.data.bookings.some((booking) => booking.reference === 'FB-DEMO-0003')).to.be.false);
JS
                ),
                request(
                    'Owner bookings rejects invalid status filter',
                    'GET',
                    '/api/owner/bookings?status=refunded',
                    'Unknown status values fail validation instead of silently listing everything.',
                    null,
                    <<<'JS'
const body = pm.response.json();

pm.test('422 Unprocessable Entity', () => pm.response.to.have.status(422));
pm.test('VALIDATION_ERROR code', () => pm.expect(body.error.code).to.eql('VALIDATION_ERROR'));
pm.test('status error returned', () => pm.expect(body.error.details).to.have.property('status'));
JS
                ),
                request(
                    'Owner cancels seeded pending booking',
                    'PATCH',
                    '/api/owner/bookings/3',
                    'Cancels the seeded pending booking owned by the first owner and checks the timestamp.',
                    <<<'JSON'
{
    "status": "cancelled"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('seeded pending booking cancelled', () => pm.expect(body.data.booking.reference).to.eql('FB-DEMO-0003'));
pm.test('status cancelled', () => pm.expect(body.data.booking.status).to.eql('cancelled'));
pm.test('cancelled_at recorded', () => pm.expect(body.data.booking.cancelled_at).to.be.a('string'));
pm.test('pending booking keeps unearned commission', () => pm.expect(body.data.booking.commission_status).to.eql('pending'));
JS
                ),
                request(
                    'Mark paid booking completed',
                    'PATCH',
                    '/api/owner/bookings/{{bookingId}}',
                    'Completes the booking paid in folder 02.',
                    <<<'JSON'
{
    "status": "completed"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('booking completed', () => pm.expect(body.data.booking.status).to.eql('completed'));
JS
                ),
                request(
                    'Completed booking cannot be cancelled',
                    'PATCH',
                    '/api/owner/bookings/{{bookingId}}',
                    'Completed bookings are terminal for the owner status endpoint.',
                    <<<'JSON'
{
    "status": "cancelled"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('409 Conflict', () => pm.response.to.have.status(409));
pm.test('INVALID_STATUS code', () => pm.expect(body.error.code).to.eql('INVALID_STATUS'));
JS
                ),
            ],
        ],
        [
            'name' => '04 · Platform admin',
            'description' => 'Admin dashboard, venue approval, account moderation and platform commission settings.',
            'auth' => bearer('adminToken'),
            'item' => [
                request(
                    'Admin dashboard',
                    'GET',
                    '/api/admin/dashboard',
                    'Checks platform-wide stats, pending applications and user mix.',
                    null,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('platform stats returned', () => pm.expect(body.data.stats).to.be.an('object'));
pm.test('user mix returned', () => pm.expect(body.data.users.total).to.be.above(0));
pm.test('pending venue queue available', () => pm.expect(body.data.pending_venues).to.be.an('array'));
JS
                ),
                request(
                    'Pending venue applications',
                    'GET',
                    '/api/admin/venues?status=pending',
                    'Checks the approval queue contains the venue created in folder 03.',
                    null,
                    <<<'JS'
const body = pm.response.json();
const newVenueId = Number(pm.environment.get('newVenueId'));

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('test venue is pending', () => {
    pm.expect(body.data.venues.some((venue) => Number(venue.id) === newVenueId)).to.be.true;
});
JS
                ),
                request(
                    'Approve test venue',
                    'PATCH',
                    '/api/admin/venues/{{newVenueId}}/approval',
                    'Moves the Postman venue from pending to approved.',
                    <<<'JSON'
{
    "status": "approved",
    "rejection_reason": null
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('venue approved', () => pm.expect(body.data.venue.approval_status).to.eql('approved'));
pm.test('rejection reason cleared', () => pm.expect(body.data.venue.rejection_reason).to.be.null);
JS
                ),
                request(
                    'Set venue commission override',
                    'PUT',
                    '/api/admin/venues/{{newVenueId}}/commission',
                    'Overrides the platform default with a venue-specific rate.',
                    <<<'JSON'
{
    "commission_rate": 12.5
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('override returned', () => pm.expect(body.data.commission_rate).to.eql(12.5));
pm.test('venue stores override', () => pm.expect(Number(body.data.venue.commission_rate)).to.eql(12.5));
pm.test('platform default unchanged', () => pm.expect(body.data.default_rate).to.eql(10));
JS
                ),
                request(
                    'Reset venue commission override',
                    'PUT',
                    '/api/admin/venues/{{newVenueId}}/commission',
                    'Clears the override so the venue falls back to the platform default.',
                    <<<'JSON'
{
    "commission_rate": null
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('override cleared', () => pm.expect(body.data.commission_rate).to.be.null);
pm.test('venue falls back to default', () => pm.expect(body.data.venue.commission_rate).to.be.null);
JS
                ),
                request(
                    'List users',
                    'GET',
                    '/api/admin/users',
                    'Captures a seeded non-admin account for moderation checks.',
                    null,
                    <<<'JS'
const body = pm.response.json();
const target = body.data.users.find((user) => user.email === 'rita@maidaan.test');

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('seeded target account present', () => pm.expect(target).to.not.be.undefined);

if (target) {
    pm.environment.set('targetUserId', String(target.id));
    pm.environment.set('targetUserEmail', target.email);
}
JS
                ),
                request(
                    'Suspend user',
                    'PATCH',
                    '/api/admin/users/{{targetUserId}}/status',
                    'Suspends the seeded customer account.',
                    <<<'JSON'
{
    "status": "suspended"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('account suspended', () => pm.expect(body.data.user.status).to.eql('suspended'));
JS
                ),
                request(
                    'Reactivate user',
                    'PATCH',
                    '/api/admin/users/{{targetUserId}}/status',
                    'Restores the account so the demo data remains usable.',
                    <<<'JSON'
{
    "status": "active"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('account active', () => pm.expect(body.data.user.status).to.eql('active'));
JS
                ),
                request(
                    'Read platform settings',
                    'GET',
                    '/api/admin/settings',
                    'Reads the global commission setting.',
                    null,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('commission rate returned', () => pm.expect(body.data.commission_rate).to.be.a('number'));
JS
                ),
                request(
                    'Update commission rate',
                    'PUT',
                    '/api/admin/settings/commission',
                    'Writes the current 10% academic default and confirms it.',
                    <<<'JSON'
{
    "commission_rate": 10
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('commission persisted', () => pm.expect(body.data.commission_rate).to.eql(10));
JS
                ),
            ],
        ],
        [
            'name' => '05 · Negative & role checks',
            'description' => 'Authentication, authorization and not-found contracts. Each request sets its own bearer token so failures are genuine.',
            'item' => [
                request(
                    'Protected route without token',
                    'GET',
                    '/api/bookings',
                    'Expects the API to refuse anonymous access.',
                    null,
                    <<<'JS'
const body = pm.response.json();

pm.test('401 Unauthorized', () => pm.response.to.have.status(401));
pm.test('UNAUTHENTICATED code', () => pm.expect(body.error.code).to.eql('UNAUTHENTICATED'));
JS,
                    ['type' => 'noauth']
                ),
                request(
                    'Player blocked from owner API',
                    'GET',
                    '/api/owner/dashboard',
                    'Player token must not pass the owner role gate.',
                    null,
                    <<<'JS'
const body = pm.response.json();

pm.test('403 Forbidden', () => pm.response.to.have.status(403));
pm.test('FORBIDDEN code', () => pm.expect(body.error.code).to.eql('FORBIDDEN'));
JS,
                    bearer('customerToken')
                ),
                request(
                    'Owner blocked from admin API',
                    'GET',
                    '/api/admin/dashboard',
                    'Owner token must not pass the admin role gate.',
                    null,
                    <<<'JS'
const body = pm.response.json();

pm.test('403 Forbidden', () => pm.response.to.have.status(403));
pm.test('FORBIDDEN code', () => pm.expect(body.error.code).to.eql('FORBIDDEN'));
JS,
                    bearer('ownerToken')
                ),
                request(
                    'Invalid login rejected',
                    'POST',
                    '/api/auth/login',
                    'Wrong password returns 401 without leaking whether the email exists.',
                    <<<'JSON'
{
    "email": "{{customerEmail}}",
    "password": "definitely-wrong-password"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('401 Unauthorized', () => pm.response.to.have.status(401));
pm.test('INVALID_CREDENTIALS code', () => pm.expect(body.error.code).to.eql('INVALID_CREDENTIALS'));
JS,
                    ['type' => 'noauth']
                ),
                request(
                    'Unknown venue returns 404',
                    'GET',
                    '/api/venues/definitely-not-a-venue',
                    'Checks the public not-found contract.',
                    null,
                    <<<'JS'
const body = pm.response.json();

pm.test('404 Not Found', () => pm.response.to.have.status(404));
pm.test('VENUE_NOT_FOUND code', () => pm.expect(body.error.code).to.eql('VENUE_NOT_FOUND'));
JS,
                    ['type' => 'noauth']
                ),
                request(
                    'Second owner sees only own bookings',
                    'GET',
                    '/api/owner/bookings',
                    'Owner 2 only sees bookings for venues they own (venue 3).',
                    null,
                    <<<'JS'
const body = pm.response.json();
const firstOwnerReference = pm.environment.get('bookingReference');

pm.test('200 OK', () => pm.response.to.have.status(200));
pm.test('booking list scoped to second owner', () => {
    pm.expect(body.data.bookings.every((booking) => Number(booking.venue_id) === 3)).to.be.true;
});
pm.test('first owner booking hidden', () => {
    pm.expect(body.data.bookings.some((booking) => booking.reference === firstOwnerReference)).to.be.false;
});
JS,
                    bearer('owner2Token')
                ),
                request(
                    'Second owner cannot update first owner venue',
                    'PATCH',
                    '/api/owner/venues/{{newVenueId}}',
                    'Ownership check returns 404 without leaking the other owner venue.',
                    <<<'JSON'
{
    "name": "Taken over"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('404 Not Found', () => pm.response.to.have.status(404));
pm.test('VENUE_NOT_FOUND code', () => pm.expect(body.error.code).to.eql('VENUE_NOT_FOUND'));
JS,
                    bearer('owner2Token')
                ),
                request(
                    'Second owner cannot cancel first owner booking',
                    'PATCH',
                    '/api/owner/bookings/{{bookingId}}',
                    'Ownership check rejects managing bookings at another owner venue.',
                    <<<'JSON'
{
    "status": "cancelled"
}
JSON,
                    <<<'JS'
const body = pm.response.json();

pm.test('403 Forbidden', () => pm.response.to.have.status(403));
pm.test('FORBIDDEN code', () => pm.expect(body.error.code).to.eql('FORBIDDEN'));
JS,
                    bearer('owner2Token')
                ),
            ],
        ],
    ],
];

$environment = [
    'id' => 'maidaan-local-environment',
    'name' => 'MaiDaan Local',
    'values' => [
        ['key' => 'baseUrl', 'value' => 'http://127.0.0.1:8000', 'type' => 'default', 'enabled' => true],
        ['key' => 'customerEmail', 'value' => 'customer@maidaan.test', 'type' => 'default', 'enabled' => true],
        ['key' => 'customerPassword', 'value' => 'Password123!', 'type' => 'secret', 'enabled' => true],
        ['key' => 'ownerEmail', 'value' => 'owner@maidaan.test', 'type' => 'default', 'enabled' => true],
        ['key' => 'ownerPassword', 'value' => 'Password123!', 'type' => 'secret', 'enabled' => true],
        ['key' => 'owner2Email', 'value' => 'owner2@maidaan.test', 'type' => 'default', 'enabled' => true],
        ['key' => 'owner2Password', 'value' => 'Password123!', 'type' => 'secret', 'enabled' => true],
        ['key' => 'adminEmail', 'value' => 'admin@maidaan.test', 'type' => 'default', 'enabled' => true],
        ['key' => 'adminPassword', 'value' => 'Password123!', 'type' => 'secret', 'enabled' => true],
        ['key' => 'customerToken', 'value' => '', 'type' => 'secret', 'enabled' => true],
        ['key' => 'ownerToken', 'value' => '', 'type' => 'secret', 'enabled' => true],
        ['key' => 'owner2Token', 'value' => '', 'type' => 'secret', 'enabled' => true],
        ['key' => 'adminToken', 'value' => '', 'type' => 'secret', 'enabled' => true],
        ['key' => 'newCustomerToken', 'value' => '', 'type' => 'secret', 'enabled' => true],
        ['key' => 'newCustomerEmail', 'value' => '', 'type' => 'default', 'enabled' => true],
        ['key' => 'customerId', 'value' => '', 'type' => 'default', 'enabled' => true],
        ['key' => 'venueSlug', 'value' => 'goalpoint-futsal-arena', 'type' => 'default', 'enabled' => true],
        ['key' => 'courtId', 'value' => '2', 'type' => 'default', 'enabled' => true],
        ['key' => 'bookingDate', 'value' => '', 'type' => 'default', 'enabled' => true],
        ['key' => 'startTime', 'value' => '', 'type' => 'default', 'enabled' => true],
        ['key' => 'cancelStartTime', 'value' => '', 'type' => 'default', 'enabled' => true],
        ['key' => 'availableSlotCount', 'value' => '', 'type' => 'default', 'enabled' => true],
        ['key' => 'bookingReference', 'value' => '', 'type' => 'default', 'enabled' => true],
        ['key' => 'bookingId', 'value' => '', 'type' => 'default', 'enabled' => true],
        ['key' => 'cancelReference', 'value' => '', 'type' => 'default', 'enabled' => true],
        ['key' => 'cancelBookingId', 'value' => '', 'type' => 'default', 'enabled' => true],
        ['key' => 'paymentId', 'value' => '', 'type' => 'default', 'enabled' => true],
        ['key' => 'redirectUrl', 'value' => '', 'type' => 'default', 'enabled' => true],
        ['key' => 'ownerVenueId', 'value' => '', 'type' => 'default', 'enabled' => true],
        ['key' => 'newVenueId', 'value' => '', 'type' => 'default', 'enabled' => true],
        ['key' => 'newVenueSlug', 'value' => '', 'type' => 'default', 'enabled' => true],
        ['key' => 'newCourtId', 'value' => '', 'type' => 'default', 'enabled' => true],
        ['key' => 'targetUserId', 'value' => '', 'type' => 'default', 'enabled' => true],
        ['key' => 'targetUserEmail', 'value' => '', 'type' => 'default', 'enabled' => true],
    ],
    '_postman_variable_scope' => 'environment',
    '_postman_exported_at' => gmdate('Y-m-d\TH:i:s.v\Z'),
    '_postman_exported_using' => 'MaiDaan build script',
];

$directory = __DIR__;
$collectionPath = $directory . '/MaiDaan.postman_collection.json';
$environmentPath = $directory . '/MaiDaan-Local.postman_environment.json';

file_put_contents(
    $collectionPath,
    json_encode($collection, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL
);

file_put_contents(
    $environmentPath,
    json_encode($environment, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL
);

echo 'Wrote ' . $collectionPath . PHP_EOL;
echo 'Wrote ' . $environmentPath . PHP_EOL;
