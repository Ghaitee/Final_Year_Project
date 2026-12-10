<?php

declare(strict_types=1);

return [
    'slot_minutes' => (int) env('BOOKING_SLOT_MINUTES', 30),
    'hold_minutes' => (int) env('BOOKING_HOLD_MINUTES', 15),
    'max_advance_days' => (int) env('BOOKING_MAX_ADVANCE_DAYS', 60),
    'durations' => [30, 60, 90, 120, 150, 180],
];
