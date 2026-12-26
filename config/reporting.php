<?php

declare(strict_types=1);

return [
    'generator_namespaces' => [
        'App\\Reports\\Generators',
    ],

    'generator_paths' => [
        app_path('Reports/Generators'),
    ],

    'disk' => env('REPORTING_DISK', 'local'),

    'directory' => 'reports',

    'default_cooldown_minutes' => 30,

    'pdf_engine' => env('REPORTING_PDF_ENGINE', 'mpdf'),

    'chunk_size' => 1000,

    'pdf_chunk_size' => 500,

    'logo_path' => env('REPORTING_LOGO_PATH'),

    'pdf_font' => [
        'name' => env('REPORTING_PDF_FONT_NAME'),
        'path' => env('REPORTING_PDF_FONT_PATH'),
    ],

    'queue' => env('REPORTING_QUEUE'),

    'failure_email' => env('REPORTING_FAILURE_EMAIL'),

    'table_prefix' => 'r_',

    'cleanup_days' => 90,

    'team_model' => env('REPORTING_TEAM_MODEL'),

    'super_admin_role' => env('REPORTING_SUPER_ADMIN_ROLE', 'super_admin'),

    'navigation' => [
        'cluster' => env('REPORTING_NAVIGATION_CLUSTER'),
        'group' => env('REPORTING_NAVIGATION_GROUP'),
        'parent_item' => null,
        'visible' => true,
        'sort' => null,

        'entry' => [],
        'reports' => [],
        'histories' => [],
        'schedules' => [],
    ],
];
