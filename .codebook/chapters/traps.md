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

## Tests of schedules

Laravel does not send the event that loads the reports while tests run. A test that looks for them in `schedule:list` needs the trait `WithConsoleEvents`.
