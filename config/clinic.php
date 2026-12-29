<?php

return [
    'name' => 'Chanse Physician & Children’s Clinic',
    'timezone' => 'Africa/Kampala',

    // E.164 without the plus sign, as tel: and wa.me links need it.
    'phone' => env('CLINIC_PHONE', '256759130250'),
    'phone_alternative' => env('CLINIC_PHONE_ALTERNATIVE', '256703768955'),
    'whatsapp' => env('CLINIC_WHATSAPP', '256759130250'),
    'email' => env('CLINIC_EMAIL', 'chansehospitals@gmail.com'),
    'map_url' => 'https://maps.app.goo.gl/9ygGopYiGL4zXpTZ7',

    // New visit requests are announced here. Leave empty to rely on the admin panel alone.
    'notification_email' => env('CLINIC_NOTIFICATION_EMAIL'),

    // Handled requests older than this are deleted every night. Leave empty to keep them.
    'visit_retention_months' => env('VISIT_RETENTION_MONTHS'),

    // How far ahead a visit can be asked for.
    'booking_days' => 60,

    // What a patient can ask for, and the picture staff see beside it.
    // Names match "booking_option" in the departments table.
    'booking_options' => [
        'General consultation' => 'capsule',
        'Pediatric care' => 'baby',
        'Physician' => 'stethoscope',
        'Vaccination' => 'syringe',
        'Laboratory tests' => 'microscope',
        'Prenatal care' => 'pram',
        'Gynecology' => 'bloom',
        'Family planning' => 'care',
        'ECG & ECHO' => 'cardio',
        'Scan' => 'vision',
    ],
];
