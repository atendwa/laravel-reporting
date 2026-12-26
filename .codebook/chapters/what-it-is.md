---
title: What it is
summary: The application brings the rows. This package does the rest.
kind: introduction
---

An application writes a class that returns rows. The package gives it a form, a queue, CSV and PDF files, schedules, a history, and rules about who may see it. For how to use it, read the README.

| Word | Meaning |
|---|---|
| Generator | The class in the application that returns the rows |
| Report | A row in the database that points to one generator, with its settings and roles |
| Modifier | A filter that a person fills in before a run |
| History | One run: when, by whom, its files or its error |
| Schedule | A time, such as "every Monday at 7". One can serve many reports |
| Heavy | A report that must wait some time between two runs |

The generator is code, the report is data. A generator without a report is not shown anywhere, and a report whose generator was renamed fails when it runs.

## Where to go

| You want to change | Go to |
|---|---|
| What happens in a run | [ReportExecutor](src/Services/ReportExecutor.php#ReportExecutor) |
| The files | `src/Services`, `resources/views/pdf` |
| Which classes are found | [GeneratorDiscovery](src/Services/GeneratorDiscovery.php#GeneratorDiscovery) |
| Who may see what | [Access](src/Support/Access.php#Access) |
| The screens | `src/Filament` |
| Where they are in the menu | [ReportingPlugin](src/Filament/Plugins/ReportingPlugin.php#ReportingPlugin) |
| What a new generator looks like | `stubs/` |

```list
of: models
```

```list
of: resources
```

```list
of: packages
filament/filament: The screens.
illuminate/contracts: Fixes which versions of Laravel work.
laravel/prompts: Questions in the commands.
spatie/laravel-package-tools: Registers settings, migrations and commands.
spatie/laravel-permission: Not optional. The tables refer to its roles, so its migrations must run first.
spatie/simple-excel: Writes the CSV files.
```
