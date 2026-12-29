# Changelog

All notable changes to `atendwa/laravel-reporting` are documented here, in the form of [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [1.2.2] - 2026-12-30

### Fixed

- Old reports were never removed where the routes are cached, as after `php artisan optimize` in production. **`reporting:prune` starts
  to run with this version.**

## [1.2.1] - 2026-12-27

### Fixed

- `reporting:install` broke a config that ends with `array(...)`, or has no comma after its last setting. It now adds the navigation settings
  correctly, and leaves a config alone that it cannot add to.
- Long landscape reports made with Dompdf had portrait pages after the first part, which cut off the columns on the right.
- An empty report made with mPDF says "No data available", as one made with Dompdf does.
- The name of a report and its error message are shown as plain text in notifications. HTML in them was shown as HTML.
- A scheduled report whose command was killed runs again after 10 minutes. It could stay off for a day.
- `reporting:plugin:reset` said that the tables were reset, and ended well, when one could not be emptied. It now fails.

## [1.2.0] - 2026-12-26

### Added

- Every page can be placed, on the plugin and in the config: cluster (or none), group, parent item, sort, label, icons, slug, and whether it is in the navigation. The
  plugin holds for its own panel, so two panels can differ.
- spatie/laravel-permission 7 and 8 are allowed, next to 6.

### Changed

- `navigation.group` now places the Reporting cluster itself. Inside that cluster it only drew a heading.
- Laravel 11 is no longer allowed in `composer.json`. Filament 5 on Laravel 12 and 13 is what is tested.

### Fixed

- A new time on a schedule counts at once. It took up to five minutes.
- `reporting:install` no longer breaks a config whose `navigation` has a default inside `env()`.
- `reporting:setup` keeps the group of a generator, as `reporting:make:report-from-generator` does.

### Removed

- The internal `Support\Navigation` and `Concerns\ResourceAccessGate`, which the new placement replaces.

## [1.1.0] - 2026-12-26

- **Security:** team limits also hold for someone without a team, and for a direct download with the teams left blank. An empty
  `tenant_ids` now means no teams; pass `null` for all of them.
- Scheduled runs use the filters saved on the report, and are recorded as scheduled.
- New setting: `reporting.failure_email`, who is mailed when a run that nobody started fails.

## [1.0.0] - 2026-12-25

- **Breaking:** the namespace is `Atendwa\Reporting\`, was `Reporting\`. Old class names still load, so that released migrations
  and jobs already queued keep working; update type hints, listeners and imports in your own code.
- **Breaking:** `reporting.queue` now takes effect. Without it, jobs use the connection's default queue. The old config
  default used the connection's name as the queue; see "Upgrading from 0.1" in the README.
- New setting: `reporting.table_prefix`, `r_` as before.

## [0.1.16] - 2026-12-25

- **Security:** the preview and download links of a run (`/reporting/preview/{id}`, `/reporting/download/{id}/...`) were open
  to every signed-in user. They now need the same access as the Histories page, or to have started the run.
- `reporting:setup` works without Filament Shield, and with panels not called `app` (`--panel=`).
- `reporting:make:generator` creates classes that load. They were missing `getGroup()` and had a wrong return type.
- A generator is found as soon as it is written; the commands no longer read a stale cached list.
- `reporting:prune` keeps `reporting.cleanup_days` days unless `--days` is given.
- New setting: `reporting.super_admin_role`.
- Removed `reporting:plugin:test`, which ran the application's test suite.
- `GeneratorDiscovery::getGeneratorOptions()` is `generatorOptions()`.
- Policies type the user as Laravel's `Authorizable` (anything with `can()`) instead of any model.
- Config values (`disk`, `directory`, chunk sizes, cooldown, font and logo paths) are read without casting errors; a
  non-numeric chunk size falls back to its default, and `navigation.cluster` falls back to the plugin's cluster unless
  it names a Filament cluster class.
- Role and team lookups go through `Access`, so a host user model without `roles()`, `teams()` or `hasRole()` no
  longer errors.
- `make:report-from-generator --regenerate` drops and re-registers the reports in one transaction, so a failure part-way
  keeps the existing reports instead of leaving none.
- The "Report Generated" notification has a Preview button that opens the PDF preview, next to the downloads.

## [0.1.7]

- The Reports, Histories and Schedules resources are no longer scoped to the panel tenant, so the plugin can be
  registered on a tenanted panel. Their models have no tenant relationship; reports reach tenants through
  `IsTenantAware` generators and each role's `can_access_all_tenants` instead.

## [0.1.6]

- Report schedules are loaded from the database only when a `schedule:*` command starts. They used to load
  whenever the `Schedule` resolved, which the package's own console routes do on every boot, so every web
  request and every test ran the query (and, in a test suite booting before migrations, threw and logged a
  missing-table error each time). Note that Laravel does not raise console events under `runningUnitTests()`,
  so a test that runs `schedule:list` and expects report schedules needs the `WithConsoleEvents` trait.

## [0.1.5]

- Fixed `created_by`/`updated_by` being NOT NULL with no default and no code path that ever populated
  `updated_by` - every report/schedule/history insert failed under strict SQL mode. Both are nullable
  now and populated everywhere a record is actually created or updated.
- Fixed `Report::schedules()` / `ReportingSchedule::reports()` querying the wrong pivot table name
  (`reporting_report_schedules` instead of the actually-migrated `r_report_schedules`) - this was the
  root cause of `r_report_schedules` missing-table errors.
- Removed a leftover `isSystemStaff()` special-case in `Access::isAdministrator()` that the v0.1.3
  cleanup missed - page access is now solely `hasRole('super_admin')` via this package's own
  spatie/laravel-permission dependency. Also removed the unused, host-specific `Reporting::PANEL`
  constant.
- The report font (mPDF/DomPDF) and header logo no longer assume a consuming app has placed
  `public_path('fonts/futuralt.ttf')` / `public_path('images/branding/logo.png')` - both are now
  optional, via `config('reporting.pdf_font')` and the existing `config('reporting.logo_path')`,
  falling back to sane defaults when unset.
- Fixed DomPDF chunk generation not creating `storage/framework/temp` before writing to it.
- The package's own test suite had no working harness at all (no `TestCase`, no `phpunit.xml`) and
  three Filament resource tests referenced test-support classes and a `Team` model that don't exist
  anywhere in this package. Added a self-contained harness so `vendor/bin/pest` passes on its own.

## [0.1.4]

- Migrations no longer depend on the host project's `Support\Abstractions\PluginMigration` or the `audit()` Blueprint
  macro: the package ships `Reporting\Database\PluginMigration` with its own `auditColumns()`.

## [0.1.3]

- Removed the last dependencies on the origin project: the `BetaFilament` traits/overrides and the global
  `isSystemStaff()` helper. The package now ships its own `UsesPolicySetup`, `ResourceAccessGate` and
  `Access::isAdministrator()` (super_admin role, or `isSystemStaff()` on the user model when it exists).
- `ListReports` now extends Filament's `ListRecords` directly.

## [0.1.2]

- Added `reporting:install` (Shield-style) to publish the config and interactively choose the Filament
  cluster or navigation group the Reports/Histories/Schedules resources register under.
- Added `reporting.navigation.cluster` / `reporting.navigation.group` config keys, applied consistently
  across all three resources; defaults to the package's own built-in `Reporting` cluster.
- Removed the last hardcoded navigation group: `ReportingScheduleResource` previously always showed
  under "Support Data" via `BetaFilament\Concerns\SupportResourceNavigationGroup`; it's config-driven now.

## [0.1.0]

- Initial extraction as a standalone composer package from its origin monorepo.
- Restructured to standard Laravel-package layout (`config/`, `database/`, `resources/`, `routes/` at
  package root; `src/` for PHP classes only), wired through `spatie/laravel-package-tools`.
- Config-driven generator namespaces/paths, PDF engine, and tenant model — no more hardcoded
  application-specific defaults.
- Fixed: `reporting:run` referenced a nonexistent `LockManager` class and would always fail.
- Fixed: the Schedules relation manager tab crashed on open (called a method from a removed trait).
- Fixed: the History relation manager tab rendered blank instead of showing history rows.
- Fixed: numeric formatting always appended `.00` to integers due to a `float === int` comparison that
  is never true in PHP.
- Fixed: retrying a report from an orphaned history row (parent `Report` deleted) would crash.
