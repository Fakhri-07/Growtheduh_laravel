<?php

/*
 | Counseling booking behaviour. Prices, services and psychologists are
 | managed in the admin panel; only scheduling rules live here.
 */
return [
    // Session start times offered to patients (Asia/Jakarta).
    'slots' => array_values(array_filter(array_map('trim', explode(',', (string) env('COUNSELING_SLOTS', '09:00,10:30,13:00,14:30,16:00,19:00'))))),

    // Days of the week without sessions (0 = Sunday … 6 = Saturday).
    'closed_weekdays' => array_map('intval', array_filter(explode(',', (string) env('COUNSELING_CLOSED_WEEKDAYS', '0')), 'strlen')),

    // Earliest / latest bookable day, counted from today.
    'min_days_ahead' => (int) env('COUNSELING_MIN_DAYS_AHEAD', 1),
    'max_days_ahead' => (int) env('COUNSELING_MAX_DAYS_AHEAD', 60),
];
