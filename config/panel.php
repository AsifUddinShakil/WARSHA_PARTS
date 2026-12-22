<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Panel access
    |--------------------------------------------------------------------------
    | Only accounts with one of these active roles may sign in to /admin.
    | Role assignments live in account_roles and are keyed by email.
    */
    'admin_roles' => ['super_admin', 'admin'],

    'login_throttle_per_minute' => (int) env('PANEL_LOGIN_THROTTLE', 5),

    'brand' => [
        'name' => env('PANEL_BRAND_NAME', 'Warsha Parts'),
        'short' => env('PANEL_BRAND_SHORT', 'WP'),
        'tagline' => env('PANEL_BRAND_TAGLINE', 'Access Control Panel'),
    ],

    'pagination' => 25,

    'audit' => [
        'enabled' => filter_var(env('PANEL_AUDIT_ENABLED', true), FILTER_VALIDATE_BOOL),
    ],
];
