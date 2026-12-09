<?php

// Clinic schedule and billing settings. Change these numbers and the system follows.
return [
    // The first slot starts at open_hour and the last one ends at close_hour (24-hour clock).
    'open_hour' => 7,
    'close_hour' => 18,

    // Doctors' lunch break: no appointments are booked in this hour.
    'lunch_start' => 12,
    'lunch_end' => 13,

    // The clinic has no day off, so no day is closed.
    // To close a day again, add it: 0 = Sunday, 1 = Monday ... 6 = Saturday.
    'closed_days' => [],

    // A slot must start at least this many minutes from now, and bookings
    // can be made at most this many days ahead.
    'min_notice_minutes' => 60,
    'booking_days_ahead' => 60,

    // Emergency (ER) visit: extra fee in pesos (PLACEHOLDER: set the real fee)
    // and how long the pet owner has to arrive. ER can be booked 24 hours a day.
    // Extra fee of an emergency visit. For payment tests, put CLINIC_ER_FEE=1 in .env (remove it to go back to 800).
    'er_fee' => (float) env('CLINIC_ER_FEE', 800),
    'er_arrive_within_minutes' => 120,

    // Billing
    // Cost of one day of confinement in the clinic (PLACEHOLDER: set the real rate).
    'confinement_rate' => 800,


    // Rescheduling: the pet owner can ask for a new date only this many days (or more) before the appointment,
    // so not on the day before, on the same day, or after. A request can move an appointment this many times.
    'reschedule_notice_days' => 2,
    'reschedule_max' => 2,

    // Shown on the Terms of Service and Privacy Policy pages. Fill them in .env (they stay hidden when empty):
    // CLINIC_ADDRESS, CLINIC_PHONE, CLINIC_EMAIL.
    'legal' => [
        'name' => 'Furrhouse Veterinary Clinic',
        'address' => env('CLINIC_ADDRESS'),
        'phone' => env('CLINIC_PHONE'),
        'email' => env('CLINIC_EMAIL', env('MAIL_FROM_ADDRESS')),
        'updated' => 'December 2026',
    ],

    // Receipts are numbered like FH-2026-000123.
    'receipt_prefix' => 'FH',

    
    // Online payments: maya_sandbox (Maya test checkout, with the built-in practice checkout as backup),
    // simulated (always the built-in practice checkout), or manual (GCash QR + reference + front desk verification).
    'payment_mode' => env('PAYMENT_MODE', 'maya_sandbox'),

    // The main administrator account. It has no Settings page, cannot be deactivated, and its
    // password cannot be changed in User Management.
    'main_admin_email' => 'admin@furrhouse.com',
];