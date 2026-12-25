<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Generator Namespaces
    |--------------------------------------------------------------------------
    |
    | Namespaces to scan for report generator implementations.
    |
    */
    'generator_namespaces' => [
        'App\\Reports\\Generators',
    ],

    /*
    |--------------------------------------------------------------------------
    | Generator Paths
    |--------------------------------------------------------------------------
    |
    | Directories to scan for report generator class files.
    |
    */
    'generator_paths' => [
        app_path('Reports/Generators'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Storage Disk
    |--------------------------------------------------------------------------
    |
    | The filesystem disk to store generated report files.
    |
    */
    'disk' => env('REPORTING_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Storage Directory
    |--------------------------------------------------------------------------
    |
    | The directory within the disk for report files.
    |
    */
    'directory' => 'reports',

    /*
    |--------------------------------------------------------------------------
    | Default Cooldown Minutes
    |--------------------------------------------------------------------------
    |
    | Default cooldown period in minutes for heavy reports. If a completed
    | report exists within this window, cached results are served instead.
    |
    */
    'default_cooldown_minutes' => 30,

    /*
    |--------------------------------------------------------------------------
    | PDF Engine
    |--------------------------------------------------------------------------
    |
    | The PDF engine to use for report generation.
    | Supported: "dompdf" (chunked DomPDF + FPDI merge), "mpdf" (incremental mPDF)
    |
    */
    'pdf_engine' => env('REPORTING_PDF_ENGINE', 'mpdf'),

    /*
    |--------------------------------------------------------------------------
    | Chunk Size
    |--------------------------------------------------------------------------
    |
    | Number of rows to process per chunk during CSV file generation.
    |
    */
    'chunk_size' => 1000,

    /*
    |--------------------------------------------------------------------------
    | PDF Chunk Size
    |--------------------------------------------------------------------------
    |
    | Number of rows per chunk when generating PDFs. Smaller values use
    | less memory but produce more intermediate files (DomPDF) or more
    | WriteHTML calls (mPDF).
    |
    */
    'pdf_chunk_size' => 500,

    /*
    |--------------------------------------------------------------------------
    | Logo Path
    |--------------------------------------------------------------------------
    |
    | Absolute path to the logo image file included in PDF report headers.
    |
    */
    'logo_path' => env('REPORTING_LOGO_PATH'),

    /*
    |--------------------------------------------------------------------------
    | PDF Font
    |--------------------------------------------------------------------------
    |
    | A custom TTF font for the mPDF engine's report body. Leave 'path' null
    | to use mPDF's own bundled default font - no file needed. Set both
    | 'name' and 'path' to embed your own brand font instead.
    |
    */
    'pdf_font' => [
        'name' => env('REPORTING_PDF_FONT_NAME'),
        'path' => env('REPORTING_PDF_FONT_PATH'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue
    |--------------------------------------------------------------------------
    |
    | The queue report jobs go on. Leave it empty for the connection's default
    | queue. A worker must listen to the queue named here, or no report runs.
    |
    */
    'queue' => env('REPORTING_QUEUE'),

    /*
    |--------------------------------------------------------------------------
    | Failure Email
    |--------------------------------------------------------------------------
    |
    | Who gets a mail when a run that nobody started, such as a scheduled one,
    | has failed its last try. Several addresses go with commas in between.
    | Nobody is mailed when it is empty.
    |
    */
    'failure_email' => env('REPORTING_FAILURE_EMAIL'),

    /*
    |--------------------------------------------------------------------------
    | Table Prefix
    |--------------------------------------------------------------------------
    |
    | Goes in front of the reports, histories and schedules tables. Choose it
    | before the first migration: changing it later does not rename tables.
    |
    */
    'table_prefix' => 'r_',

    /*
    |--------------------------------------------------------------------------
    | Cleanup Days
    |--------------------------------------------------------------------------
    |
    | Default number of days to retain report history.
    |
    */
    'cleanup_days' => 90,

    /*
    |--------------------------------------------------------------------------
    | Team Model
    |--------------------------------------------------------------------------
    |
    | Fully-qualified class name of the tenant/team model, required only when
    | a generator uses the Atendwa\Reporting\Generator\Concerns\IsTenantAware trait.
    | The model must expose an `is_default` column and, on the user model,
    | a `teams()` relation.
    |
    */
    'team_model' => env('REPORTING_TEAM_MODEL'),

    /*
    |--------------------------------------------------------------------------
    | Super Admin Role
    |--------------------------------------------------------------------------
    |
    | The role that sees every report, whatever its allowed roles are.
    |
    */
    'super_admin_role' => env('REPORTING_SUPER_ADMIN_ROLE', 'super_admin'),

    /*
    |--------------------------------------------------------------------------
    | Navigation
    |--------------------------------------------------------------------------
    |
    | Controls where the Reports, Histories, and Schedules resources register
    | in your Filament panel's navigation. This applies to all three
    | resources consistently.
    |
    | 'cluster' — FQCN of a Filament cluster to nest the resources under.
    |             Leave null to use this package's own built-in
    |             Atendwa\Reporting\Filament\Clusters\Reporting cluster.
    |
    | 'group'   — Navigation group label. Only takes effect on resources
    |             that aren't inside a cluster, since a cluster manages its
    |             own top-level navigation entry.
    |
    */
    'navigation' => [
        'cluster' => env('REPORTING_NAVIGATION_CLUSTER'),
        'group' => env('REPORTING_NAVIGATION_GROUP'),
    ],
];
