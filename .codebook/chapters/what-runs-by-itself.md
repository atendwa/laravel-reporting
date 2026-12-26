---
title: What runs by itself
summary: Schedules from the database, a daily clean-up, and alerts.
kind: reference
needs: [one-run]
---

```list
of: schedule
ReportingServiceProvider.php, line 164: The reports with a schedule, read from the database. Each queues one run.
CleanupReportsCommand: Deletes runs older than cleanup_days, and their files. The figures of a run are gone too.
```

Reports are added to the schedule from the database, and only when a command that starts with `schedule:` runs. Loading them always would mean a query in each web request.

The list is kept for five minutes. Changing a report clears it, **changing the time of a schedule does not**. So a new time can take five minutes to count.

## Commands

```list
of: commands
ResetTablesCommand: Empties all reporting tables, reports and history. The files stay on the disk, and nothing points to them any more.
RunReportCommand: Queues, it does not run. Success means "queued". Refuses a report that is switched off, or a heavy one that ran just now.
SetupCommand: Needs the permission tables. Read what it will create before running it on production.
InstallCommand: Publishes the settings and asks where the pages go in the menu.
MakeGeneratorCommand: Writes a class in the application.
MakeReportFromGeneratorCommand: With --regenerate it drops all reports and makes them again. Their roles and schedules are lost.
```

## Jobs, events and alerts

```list
of: jobs
GenerateReportJob: Needs a worker that listens to reporting.queue.
```

```list
of: events
```

```list
of: listeners
SendReportCompletedNotification: To the person who started the run. A scheduled run has no such person.
SendReportFailedNotification: Only to the person who started the run. For a run without one, see below.
```

```list
of: observers
ReportHistoryObserver: Deletes the files with the row. Deleting with a query, such as ReportHistory::query()->delete(), skips it and leaves the files.
```

```list
of: providers
```

## When a schedule fails

```codebook
show: src/Jobs/GenerateReportJob.php#GenerateReportJob.failed
```

It is mailed after the last try, to `REPORTING_FAILURE_EMAIL`. When that is empty, nobody is told.

```quiz
ask: `REPORTING_FAILURE_EMAIL` is empty, and a scheduled report has failed for two weeks. Who was told?
right: Nobody. The runs are on the Histories page, and in the log
wrong: The person who made the schedule
wrong: Everyone with a role on the report
why: The alert goes to the user who started the run, and a schedule has none.
```
