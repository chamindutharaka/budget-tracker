<?php
// App settings. Edit these before (or after) uploading.
return [
    // Shown in the browser tab and header.
    'app_name'     => 'My Planner',

    // Where the SQLite database lives. Keep it OUTSIDE the public web folder.
    'db_path'      => __DIR__ . '/data/app.db',

    // Your local timezone (affects "today" for tasks and dates for money).
    'timezone'     => 'Asia/Colombo',

    // Default currency label for new accounts (can be changed in Settings).
    'currency'     => 'LKR',

    // If the app lives in a sub-folder (e.g. example.com/planner) put '/planner' here.
    // For a subdomain like app.example.com leave it empty.
    'base_path'    => '',

    // How long you stay logged in (days).
    'session_days' => 30,
];
