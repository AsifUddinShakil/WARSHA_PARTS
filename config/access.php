<?php

return [
    // Temporary auth (replace with token/session resolver later).
    'static_api_key' => env('API_STATIC_KEY', 'dev-static-api-key'),
    'auth_header_key' => env('API_AUTH_HEADER_KEY', 'X-Api-Key'),
    'auth_header_email' => env('API_AUTH_HEADER_EMAIL', 'X-User-Email'),

    // Admin basic auth for /api/admin.
    'admin_user' => env('ADMIN_USER', 'admin'),
    'admin_password' => env('ADMIN_PASSWORD', 'admin'),
    'admin_allowed_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('ADMIN_ALLOWED_IPS', ''))))),

    // Country check: deny|allow when country cannot be resolved.
    'country_unresolved' => env('COUNTRY_UNRESOLVED', 'deny'),
    'geoip_db_path' => env('GEOIP_DB_PATH', storage_path('app/geoip/GeoLite2-Country.mmdb')),
    'trust_cloudflare_ip_header' => filter_var(env('TRUST_CLOUDFLARE_IP_HEADER', false), FILTER_VALIDATE_BOOL),

    'log_max_response_bytes' => (int) env('API_LOG_MAX_RESPONSE_BYTES', 65536),
    'log_retention_days' => (int) env('API_LOG_RETENTION_DAYS', 90),

    // Bypassable validation rules (overrides.rules). Missing key = false.
    'bypassable_rules' => ['subscription', 'country', 'account_active'],

    // Role priority for role_profile/response shaping selection.
    'role_priority' => [
        'super_admin' => 500,
        'admin' => 400,
        'operation_manager' => 300,
        'operation_admin' => 200,
        'operation' => 100,
        'default' => 0,
    ],

    // Masked keys in request payload/headers/body.
    'mask_keys' => [
        'password', 'password_confirmation', 'token', 'authorization',
        'api_key', 'secret', 'client_code', 'otp', 'x-api-key',
    ],

    // Fallback route->service map (DB api_services.route_name takes precedence).
    'service_map' => [
        'users.index' => ['service_key' => 'users.list', 'service_name' => 'List Users'],
        'users.store' => ['service_key' => 'users.create', 'service_name' => 'Create User'],
        'users.show' => ['service_key' => 'users.show', 'service_name' => 'Get User'],
        'users.update' => ['service_key' => 'users.update', 'service_name' => 'Update User'],
        'users.destroy' => ['service_key' => 'users.delete', 'service_name' => 'Delete User'],
        'users.toggle-active' => ['service_key' => 'users.toggle_active', 'service_name' => 'Toggle User Active'],

        'part-cards.index' => ['service_key' => 'part-cards.list', 'service_name' => 'List Part Cards'],
        'part-cards.store' => ['service_key' => 'part-cards.create', 'service_name' => 'Create Part Card'],
        'part-cards.show' => ['service_key' => 'part-cards.show', 'service_name' => 'Get Part Card'],
        'part-cards.update' => ['service_key' => 'part-cards.update', 'service_name' => 'Update Part Card'],
        'part-cards.destroy' => ['service_key' => 'part-cards.delete', 'service_name' => 'Delete Part Card'],
        'part-cards.parts' => ['service_key' => 'part-cards.parts.list', 'service_name' => 'List Card Parts'],

        'parts.index' => ['service_key' => 'parts.list', 'service_name' => 'List Parts'],
        'parts.store' => ['service_key' => 'parts.create', 'service_name' => 'Create Part'],
        'parts.show' => ['service_key' => 'parts.show', 'service_name' => 'Get Part'],
        'parts.update' => ['service_key' => 'parts.update', 'service_name' => 'Update Part'],
        'parts.destroy' => ['service_key' => 'parts.delete', 'service_name' => 'Delete Part'],

        'parts.prices.index' => ['service_key' => 'part-prices.list', 'service_name' => 'List Part Prices'],
        'parts.prices.store' => ['service_key' => 'part-prices.create', 'service_name' => 'Create Part Price'],
        'parts.prices.update' => ['service_key' => 'part-prices.update', 'service_name' => 'Update Part Price'],
        'parts.prices.destroy' => ['service_key' => 'part-prices.delete', 'service_name' => 'Delete Part Price'],

        'parts.photos.index' => ['service_key' => 'part-photos.list', 'service_name' => 'List Part Photos'],
        'parts.photos.store' => ['service_key' => 'part-photos.create', 'service_name' => 'Create Part Photo'],
        'parts.photos.show' => ['service_key' => 'part-photos.show', 'service_name' => 'Get Part Photo'],
        'parts.photos.approve' => ['service_key' => 'part-photos.approve', 'service_name' => 'Approve Part Photo'],
        'parts.photos.destroy' => ['service_key' => 'part-photos.delete', 'service_name' => 'Delete Part Photo'],

        'parts.alternatives.index' => ['service_key' => 'parts.alternatives.read', 'service_name' => 'List Alternative Parts'],
        'parts.alternatives.store' => ['service_key' => 'parts.alternatives.create', 'service_name' => 'Link Alternative Part'],
        'parts.alternatives.destroy' => ['service_key' => 'parts.alternatives.create', 'service_name' => 'Unlink Alternative Part'],

        'parts.logs.index' => ['service_key' => 'parts.actions.read', 'service_name' => 'List Part Activity Logs'],

        'parts.fitments.index' => ['service_key' => 'parts.fitments.read', 'service_name' => 'List Part Fitments'],
        'parts.fitments.store' => ['service_key' => 'parts.fitments.create', 'service_name' => 'Link Part Fitment'],
        'parts.fitments.destroy' => ['service_key' => 'parts.fitments.create', 'service_name' => 'Unlink Part Fitment'],

        'car-makes.index' => ['service_key' => 'car-makes.list', 'service_name' => 'List Car Makes'],
        'car-makes.store' => ['service_key' => 'car-makes.create', 'service_name' => 'Create Car Make'],
        'car-makes.show' => ['service_key' => 'car-makes.show', 'service_name' => 'Get Car Make'],
        'car-makes.update' => ['service_key' => 'car-makes.update', 'service_name' => 'Update Car Make'],
        'car-makes.destroy' => ['service_key' => 'car-makes.delete', 'service_name' => 'Delete Car Make'],
        'car-makes.alternative-names.store' => ['service_key' => 'car-makes.update', 'service_name' => 'Add Car Make Alternative Name'],
        'car-makes.alternative-names.destroy' => ['service_key' => 'car-makes.update', 'service_name' => 'Delete Car Make Alternative Name'],
        'car-makes.valuation.update' => ['service_key' => 'car-makes.update', 'service_name' => 'Update Car Make Valuation'],

        'car-models.index' => ['service_key' => 'car-models.list', 'service_name' => 'List Car Models'],
        'car-models.store' => ['service_key' => 'car-models.create', 'service_name' => 'Create Car Model'],
        'car-models.show' => ['service_key' => 'car-models.show', 'service_name' => 'Get Car Model'],
        'car-models.update' => ['service_key' => 'car-models.update', 'service_name' => 'Update Car Model'],
        'car-models.destroy' => ['service_key' => 'car-models.delete', 'service_name' => 'Delete Car Model'],
        'car-models.alternative-names.store' => ['service_key' => 'car-models.update', 'service_name' => 'Add Car Model Alternative Name'],
        'car-models.alternative-names.destroy' => ['service_key' => 'car-models.update', 'service_name' => 'Delete Car Model Alternative Name'],

        'car-variants.index' => ['service_key' => 'car-variants.list', 'service_name' => 'List Car Variants'],
        'car-variants.store' => ['service_key' => 'car-variants.create', 'service_name' => 'Create Car Variant'],
        'car-variants.show' => ['service_key' => 'car-variants.show', 'service_name' => 'Get Car Variant'],
        'car-variants.update' => ['service_key' => 'car-variants.update', 'service_name' => 'Update Car Variant'],
        'car-variants.destroy' => ['service_key' => 'car-variants.delete', 'service_name' => 'Delete Car Variant'],

        'car-variants.market-prices.index' => ['service_key' => 'car-market-prices.list', 'service_name' => 'List Car Market Prices'],
        'car-variants.market-prices.store' => ['service_key' => 'car-market-prices.create', 'service_name' => 'Create Car Market Price'],
        'car-prices.quote' => ['service_key' => 'car-market-prices.quote', 'service_name' => 'Quote Car Market Price'],

        'blog.index' => ['service_key' => 'blog.list', 'service_name' => 'List Blog Posts'],
        'blog.store' => ['service_key' => 'blog.create', 'service_name' => 'Create Blog Post'],
        'blog.show' => ['service_key' => 'blog.show', 'service_name' => 'Get Blog Post'],
        'blog.update' => ['service_key' => 'blog.update', 'service_name' => 'Update Blog Post'],
        'blog.destroy' => ['service_key' => 'blog.delete', 'service_name' => 'Delete Blog Post'],
        'blog.logs.index' => ['service_key' => 'blog.logs.read', 'service_name' => 'Get Blog Logs'],

        'cms.tree' => ['service_key' => 'cms.read', 'service_name' => 'Get CMS Tree'],
        'cms.audit-logs.index' => ['service_key' => 'cms.audit.read', 'service_name' => 'Get CMS Audit Logs'],
        'cms.nodes.index' => ['service_key' => 'cms.read', 'service_name' => 'List CMS Nodes'],
        'cms.nodes.show' => ['service_key' => 'cms.read', 'service_name' => 'Get CMS Node'],
        'cms.nodes.store' => ['service_key' => 'cms.create', 'service_name' => 'Create CMS Node'],
        'cms.nodes.update' => ['service_key' => 'cms.update', 'service_name' => 'Update CMS Node'],
        'cms.nodes.destroy' => ['service_key' => 'cms.delete', 'service_name' => 'Delete CMS Node'],
        'cms.pages.reorder-sections' => ['service_key' => 'cms.update', 'service_name' => 'Reorder CMS Sections'],
        'cms.templates.data.store' => ['service_key' => 'cms.data.write', 'service_name' => 'Save CMS Template Data'],

        'qa.dashboard' => ['service_key' => 'qa.dashboard.read', 'service_name' => 'Get QA Dashboard'],
        'qa.logs.index' => ['service_key' => 'qa.logs.read', 'service_name' => 'Get QA Logs'],
        'qa.cases.index' => ['service_key' => 'qa.cases.read', 'service_name' => 'List QA Cases'],
        'qa.cases.show' => ['service_key' => 'qa.cases.read', 'service_name' => 'Get QA Case'],
        'qa.cases.store' => ['service_key' => 'qa.cases.create', 'service_name' => 'Create QA Case'],
        'qa.cases.update' => ['service_key' => 'qa.cases.update', 'service_name' => 'Update QA Case'],
        'qa.cases.destroy' => ['service_key' => 'qa.cases.delete', 'service_name' => 'Delete QA Case'],
        'qa.cases.runs.store' => ['service_key' => 'qa.runs.create', 'service_name' => 'Record QA Test Run'],
        'qa.cases.tickets.store' => ['service_key' => 'qa.tickets.create', 'service_name' => 'Raise QA Ticket'],
        'qa.cases.resolve-number' => ['service_key' => 'qa.cases.update', 'service_name' => 'Resolve QA Case Number'],

        'monitoring.overview' => ['service_key' => 'monitoring.read', 'service_name' => 'Get Monitoring Overview'],
        'monitoring.checks.index' => ['service_key' => 'monitoring.read', 'service_name' => 'List Monitoring Checks'],
        'monitoring.checks.sample' => ['service_key' => 'monitoring.read', 'service_name' => 'Get Monitoring Check Sample'],
        'monitoring.checks.run' => ['service_key' => 'monitoring.checks.run', 'service_name' => 'Run Monitoring Check'],
        'monitoring.risks-issues' => ['service_key' => 'monitoring.read', 'service_name' => 'Get Monitoring Risks and Issues'],
        'monitoring.counters.index' => ['service_key' => 'monitoring.read', 'service_name' => 'Get Monitoring Counters'],
        'monitoring.alerts.store' => ['service_key' => 'monitoring.alerts.create', 'service_name' => 'Create Monitoring Alert'],
        'monitoring.alerts.resolve' => ['service_key' => 'monitoring.alerts.resolve', 'service_name' => 'Resolve Monitoring Alert'],
    ],
];
