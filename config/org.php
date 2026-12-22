<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Organization (partner) realm auth
    |--------------------------------------------------------------------------
    | External organizations authenticate with their own headers. They never
    | use X-Api-Key / X-User-Email and they never share platform users rows.
    */
    'header_token' => env('ORG_AUTH_HEADER_TOKEN', 'X-Org-Token'),
    'header_account' => env('ORG_AUTH_HEADER_ACCOUNT', 'X-Org-Account'),

    // Routes that consume one quota unit on success. Reads never consume.
    'quota_routes' => [
        'partner.part-pricing.requests.store',
    ],

    // Route name -> api_services.service_key (quota row lookup).
    'quota_service_map' => [
        'partner.part-pricing.requests.store' => 'part-pricing.request',
        'partner.parts.show' => 'part-pricing.request',
        'partner.me' => null,
        'partner.activity.index' => null,
    ],
    'messages' => [
        'invalid_account' => 'Invalid email, please contact WarshaPlus.',
        'inactive' => 'Your organization or account is not active, please contact WarshaPlus.',
        'invalid_token' => 'Invalid token, please contact WarshaPlus.',
        'expired' => 'Expired subscription, please contact WarshaPlus.',
        'quota' => 'Maximum Quta Used, please contact WarshaPlus to upgrade your package.',
        'service_not_granted' => 'This service is not included in your package, please contact WarshaPlus.',
    ],

    'pagination' => (int) env('ORG_PAGINATION', 25),
];
