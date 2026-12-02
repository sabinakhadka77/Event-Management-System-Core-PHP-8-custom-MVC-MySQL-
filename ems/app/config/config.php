<?php
// Application configuration. Adjust DB credentials for your XAMPP install.
return [
    'app_name' => 'EventHub',
    'timezone' => 'Asia/Kathmandu',
    'debug'    => true,   // set false in production

    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'ems_db',
        'user'    => 'root',
        'pass'    => '',          // XAMPP default is an empty password
        'charset' => 'utf8mb4',
    ],

    'security' => [
        'session_name'        => 'EMSSESSID',
        'idle_timeout'        => 1800,  // seconds of inactivity before auto logout
        'max_failed_logins'   => 5,     // lockout threshold
        'lockout_minutes'     => 15,
        'min_password_length' => 8,
    ],

    'mail' => ['enabled' => false, 'from' => 'no-reply@eventhub.local'],   // enabled=false: emails go to storage/mail.log

    'registration' => [
        // Participants may cancel up to N hours before the event starts.
        'cancel_cutoff_hours' => 24,
    ],

    'upload' => [
        'max_bytes' => 2 * 1024 * 1024,
        'mimes'     => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
    ],
];
