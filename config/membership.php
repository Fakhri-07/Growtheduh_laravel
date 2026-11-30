<?php

/*
 | Membership settings. Plan names, prices, durations and Premium benefits
 | live in the database (Admin → Membership); only behaviour lives here.
 */
return [
    // Days before the end of a Premium period when the patient is reminded.
    'reminder_days' => array_map('intval', explode(',', (string) env('MEMBERSHIP_REMINDER_DAYS', '7,3'))),

    // What every patient account includes (shown on the membership page).
    'free_features' => [
        'Profil pasien dan dashboard',
        'Membaca artikel kesehatan mental publik',
        'Melihat psikolog dan spesialisasinya',
        'Menulis ulasan untuk psikolog',
        'Riwayat ulasan pribadi',
    ],
];
