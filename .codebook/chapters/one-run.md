---
title: One run
summary: From the button to a file, and what is left behind when it fails.
kind: feature
needs: [what-it-is]
---

```codebook
step: src/Filament/Resources/ReportResource/Actions/GenerateReportAction.php#GenerateReportAction.handleGeneration | Fills in the teams, and queues the job
step: src/Jobs/GenerateReportJob.php#GenerateReportJob.handle | In the worker
step: src/Services/ReportExecutor.php#ReportExecutor.execute | One history row, the rows, the files
step: src/Services/FileGenerator.php#FileGenerator.generate | CSV, PDF or both, as the report says
step: src/Listeners/SendReportCompletedNotification.php#SendReportCompletedNotification.handle | Tells the person who asked
```

## Inside the run

```codebook
show: src/Services/ReportExecutor.php#ReportExecutor.execute
focus: createHistory
focus: generator->generate
focus: markAsFailed
focus: throw $throwable
```

The history row comes first, so a run that fails can be seen. The error is thrown again, so that the queue notices it too.

The job is tried **three times**, after 1 and 2 minutes. Each try makes its own history row and its own alert. Three failed rows are one failed run.

If the worker is killed in the middle, nothing catches that: the row stays on "processing" for good.

## Without the queue

[ReportDownloadAction](src/Filament/Actions/ReportDownloadAction.php#ReportDownloadAction) runs the same steps while the person waits, and streams the file. A slow generator then meets the time limit of the web server.

```quiz
ask: The history shows the same report failed three times within minutes. What happened?
right: One run. The queue tried it again, and each try writes a row
wrong: Three people started it
wrong: The schedule ran it once for each file type
why: `GenerateReportJob` has three tries, and each goes through `ReportExecutor.execute`, which starts a new history.
```
