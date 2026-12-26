---
title: Traps
summary: Names and rules that must stay as they are.
kind: reference
needs: [who-may-see, what-runs-by-itself]
---

## Old names still load

```codebook
show: src/legacy.php
focus: class_alias
```

Until 1.0 the namespace was `Reporting\`. Migrations that ran and jobs that wait in a queue still hold the old names. Do not remove this file before a new major version.

## One table has no prefix

`table_prefix` goes in front of four tables. The fifth, `reporting_report_role`, always has the same name. And the prefix must be chosen **before** the first `migrate`: later the models look for tables that do not exist.

## "Heavy" is not a lock

```codebook
show: src/Utilities/CooldownChecker.php#CooldownChecker.findRecentHistory
focus: STATUS_COMPLETED
```

It looks for a **finished** run. Two people who click within the same minute both start it.

## Not in the panel's tenant

The three resources are left out of the tenant of a panel, because their tables have no such column. Teams are limited in the generator instead, see
[who may see a report](who-may-see.md).

## Where a page is, is asked at any time

```codebook
show: src/Filament/Concerns/HasReportingPlacement.php#HasReportingPlacement.placement
focus: ReportingPlugin::current()
focus: $isShared
```

Each panel has its own plugin object with its own places, and nothing is written into `config()`. Filament also asks for the address of a page in **another** panel. Then
the current panel is the wrong one, so [whileOn](src/Filament/Plugins/ReportingPlugin.php#ReportingPlugin.whileOn) says which plugin counts for that moment.

`$isShared` is there because a group for all pages makes no sense inside the package's own cluster. There, it places the cluster.

An application may add the plugin twice to one panel. The places that were set first stay.

## The nullable columns

The last migration drops `created_by` and `updated_by` and makes them again as nullable. Nothing in the package ever filled them, so there was nothing to keep.

## Tests of schedules

Laravel does not send the event that loads the reports while tests run. A test that looks for them in `schedule:list` needs the trait `WithConsoleEvents`.
