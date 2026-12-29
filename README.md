# atendwa/laravel-reporting

[![PHP](https://img.shields.io/packagist/dependency-v/atendwa/laravel-reporting/php?label=php&color=777BB4)](https://packagist.org/packages/atendwa/laravel-reporting)
[![Laravel](https://img.shields.io/packagist/dependency-v/atendwa/laravel-reporting/illuminate%2Fcontracts?label=laravel&color=FF2D20)](https://packagist.org/packages/atendwa/laravel-reporting)
[![Filament](https://img.shields.io/packagist/dependency-v/atendwa/laravel-reporting/filament%2Ffilament?label=filament&color=FDAE4B)](https://packagist.org/packages/atendwa/laravel-reporting)
[![Release](https://img.shields.io/packagist/v/atendwa/laravel-reporting?label=release&color=007EC6)](https://packagist.org/packages/atendwa/laravel-reporting)
[![License](https://img.shields.io/packagist/l/atendwa/laravel-reporting?label=license&color=97CA00)](https://github.com/atendwa/laravel-reporting/blob/develop/LICENSE.md)
[![Tests](https://github.com/atendwa/laravel-reporting/actions/workflows/tests.yml/badge.svg?branch=develop)](https://github.com/atendwa/laravel-reporting/actions/workflows/tests.yml)
[![Quality](https://github.com/atendwa/laravel-reporting/actions/workflows/quality.yml/badge.svg?branch=develop)](https://github.com/atendwa/laravel-reporting/actions/workflows/quality.yml)

Reports for Filament panels: filters, CSV and PDF files, schedules, run history and access by role.

Write a class that returns rows, and get a report people can run from a Filament panel: a form for its filters, CSV and PDF
files, schedules, a history of every run, and control over which roles may see it.

<img class="filament-hidden" src="https://raw.githubusercontent.com/atendwa/laravel-reporting/develop/art/cover.jpg" alt="Reporting for Filament">

![The reports that a person may run](https://raw.githubusercontent.com/atendwa/laravel-reporting/develop/art/reports.jpg)

![The filters of a report](https://raw.githubusercontent.com/atendwa/laravel-reporting/develop/art/generate.jpg)

## Requirements

- PHP 8.3, Laravel 12 or 13, Filament 5
- [spatie/laravel-permission](https://spatie.be/docs/laravel-permission), with `HasRoles` on your user model
- a PDF engine: `mpdf/mpdf` (default) or `barryvdh/laravel-dompdf`
- a queue worker, and the scheduler for scheduled reports

## Installation

The reporting tables refer to the `roles` table, so set up spatie/laravel-permission first if your app does not use it yet:

```bash
composer require spatie/laravel-permission
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan make:notifications-table   # skip if you already have a notifications table
php artisan migrate
```

Then install the package:

```bash
composer require atendwa/laravel-reporting mpdf/mpdf
php artisan migrate
```

Register the plugin:

```php
use Atendwa\Reporting\Filament\Plugins\ReportingPlugin;

$panel
    ->databaseNotifications()
    ->plugin(ReportingPlugin::make());
```

And create the permissions, four default schedules, and a report for each generator you have:

```bash
php artisan reporting:setup
```

With Filament Shield the permissions are generated for the `app` panel, or your default panel if there is no `app`; use
`--panel=` to choose. Without Shield they are created directly and given to the `super_admin` role.

To use dompdf instead, install `barryvdh/laravel-dompdf` and set `REPORTING_PDF_ENGINE=dompdf`.

## Configuration

`php artisan vendor:publish --tag=reporting-config` publishes `config/reporting.php`.

| Key | Environment | Default | Meaning |
|---|---|---|---|
| `generator_namespaces`, `generator_paths` | | `App\Reports\Generators` | where generators are looked for |
| `disk` | `REPORTING_DISK` | `local` | disk for report files; keep it private |
| `directory` | | `reports` | folder on that disk |
| `default_cooldown_minutes` | | `30` | cooldown for heavy reports |
| `pdf_engine` | `REPORTING_PDF_ENGINE` | `mpdf` | `mpdf` or `dompdf` |
| `chunk_size`, `pdf_chunk_size` | | `1000`, `500` | rows written at a time |
| `logo_path` | `REPORTING_LOGO_PATH` | none | absolute path to a logo for PDF headers |
| `pdf_font.name`, `pdf_font.path` | `REPORTING_PDF_FONT_NAME`, `REPORTING_PDF_FONT_PATH` | mPDF's own | a TTF font; set both |
| `cleanup_days` | | `90` | days of history `reporting:prune` keeps |
| `queue` | `REPORTING_QUEUE` | the connection's default | queue for report jobs; a worker must listen to it |
| `failure_email` | `REPORTING_FAILURE_EMAIL` | none | who is mailed when a run nobody started fails; commas between several |
| `table_prefix` | | `r_` | in front of the table names; choose it before migrating |
| `super_admin_role` | `REPORTING_SUPER_ADMIN_ROLE` | `super_admin` | role that sees every report |
| `team_model` | `REPORTING_TEAM_MODEL` | none | for team-limited reports |
| `navigation` | `REPORTING_NAVIGATION_CLUSTER`, `REPORTING_NAVIGATION_GROUP` | the package's own cluster | [where the pages go](#where-the-pages-go) |

### Where the pages go

The three pages sit in a cluster called Reporting. Place them on the plugin, for that panel only:

```php
use Atendwa\Reporting\Filament\Resources\ReportHistoryResource;
use Atendwa\Reporting\Filament\Resources\ReportResource;

ReportingPlugin::make()
    ->navigationGroup('Finance')
    ->navigationSort(40)
    ->navigationLabel('Exports')
    ->navigationLabel('Past runs', for: ReportHistoryResource::class)
```

or in `config/reporting.php`, for every panel. The plugin wins.

| Plugin | Config, under `navigation` | Meaning |
|---|---|---|
| `cluster()` | `cluster` | a cluster of your own, or `false` for none |
| `navigationGroup()`, `navigationParentItem()`, `navigationSort()` | `group`, `parent_item`, `sort` | the place in the main navigation: of the Reporting cluster, or of the pages when they are in no cluster |
| `registerNavigation(false)` | `visible` | leaves the pages out of the navigation. They can still be opened |
| `navigationLabel()`, `navigationIcon()`, `activeNavigationIcon()`, `slug()` | `label`, `icon`, `active_icon`, `slug` | one entry: the Reporting cluster unless you say `for:` |

For one page, add `for:` with its class, or use the lists `entry` (the Reporting cluster), `reports`, `histories` and `schedules` in the config:

```php
'navigation' => [
    'group' => 'Finance',
    'histories' => ['label' => 'Past runs', 'sort' => 1],
],
```

## Usage

### Write a report

```bash
php artisan reporting:make:generator MonthlySales
php artisan reporting:make:generator MonthlySales --model=Order
```

The class goes in `app/Reports/Generators`. The two methods that matter most:

```php
public function getModifiers(): array
{
    return [
        ['name' => 'from', 'label' => 'From', 'type' => 'date', 'required' => true],
        ['name' => 'region', 'label' => 'Region', 'type' => 'select', 'options' => ['north' => 'North', 'south' => 'South']],
    ];
}

public function generate(array $modifiers): Collection
{
    return Order::query()
        ->where('created_at', '>=', $modifiers['from'])
        ->get()
        ->map(fn (Order $order): array => ['number' => $order->number, 'total' => $order->total]);
}
```

Modifiers become the form shown before a run. Types: `date`, `select`, `multiselect`, `number` and `text`.

Then register it, which adds it to the Reports page:

```bash
php artisan reporting:make:report-from-generator
```

### Who can see a report

The `super_admin` role sees everything. Anyone else needs the `ViewAny:Report` permission (and `ViewAny:ReportHistory` for
past runs) **and** a role listed under the report's "Allowed Roles". A run's files can be opened by the person who started
it and by anyone who can see that run.

### Download from another page

```php
use Atendwa\Reporting\Filament\Actions\ReportDownloadAction;

ReportDownloadAction::for(MonthlySales::class, ['region' => 'north'])
```

This runs the report at once and streams the file. Filters passed here are fixed and left out of the form. The action does
not check the report's allowed roles, so add `->visible(...)` or `->authorize(...)` where you use it.

### Schedules and heavy reports

Attach schedules to a report on its page. They run through `reporting:run`, so Laravel's scheduler must be running. A
scheduled run uses the filters saved in the report's `parameters`. If it fails for good, `REPORTING_FAILURE_EMAIL` is told.

A report marked heavy cannot be run again until its cooldown has passed.

### Commands

| Command | Purpose |
|---|---|
| `reporting:setup` | create permissions, default schedules and reports |
| `reporting:install` | publish the config and choose where the pages go in the navigation |
| `reporting:make:generator` | scaffold a generator |
| `reporting:make:report-from-generator` | register generators as reports |
| `reporting:run {report}` | queue a report |
| `reporting:prune --days=90` | delete old runs and their files; runs daily |
| `reporting:cache:clear` | refresh the list of generators |
| `reporting:plugin:reset` | empty all reporting tables |

## Extending

### Teams

Add the `Atendwa\Reporting\Generator\Concerns\IsTenantAware` trait to limit a report to the user's teams. Set
`reporting.team_model`; that model needs an `is_default` column and your user model a `teams()` relation. The trait filters nothing by itself: offer
the teams in the form, and limit the query.

```php
public function getModifiers(): array
{
    return [$this->buildTenantModifier()];
}

public function generate(array $modifiers): Collection
{
    return $this->applyTenantScope(Order::query(), $modifiers)->get();
}
```

The column is `team_id`; override `getTenantColumn()` for another.

Someone who may not see all teams gets only their own, whatever they choose, and no rows without a team. In your own calls,
`tenant_ids` is `null` for every team and `[]` for none. Teams you pass to `ReportDownloadAction::for()` are used as they are.

### Events

`ReportGenerationStarted`, `ReportGenerated` and `ReportFailed`, in `Atendwa\Reporting\Events`, each with the report and its run.

## Testing

```bash
composer install
composer quality   # Pint, Rector, Sloppy, PHPStan and Pest
```

## Changelog

See [CHANGELOG.md](https://github.com/atendwa/laravel-reporting/blob/develop/CHANGELOG.md).

### Upgrading from 0.1

1. Replace the `Reporting\` namespace with `Atendwa\Reporting\` in your code, including `bootstrap/providers.php` and published
   config. Old migrations and jobs already queued keep working, because old class names load as the new ones.
2. Check `queue` in your published `config/reporting.php`; it now takes effect. The old default,
   `env('REPORTING_QUEUE') ?? env('QUEUE_CONNECTION')`, names a connection, not a queue: change it to `env('REPORTING_QUEUE')`.

Table names, permissions, routes and commands are the same.

## License

MIT. See [LICENSE.md](https://github.com/atendwa/laravel-reporting/blob/develop/LICENSE.md).
