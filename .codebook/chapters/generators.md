---
title: Generators
summary: What the package takes from the class, and what it ignores.
kind: feature
needs: [one-run]
---

```codebook
show: src/Services/GeneratorDiscovery.php#GeneratorDiscovery.scanDirectory
focus: File::files
```

Classes are found by reading the folders in `generator_paths`. **Folders inside them are not read.** The result is kept for an hour: after adding a class by hand, run `php artisan reporting:cache:clear`. The commands that make one do it themselves.

## Rows and headings

```codebook
show: src/Support/RowValue.php#RowValue.for
```

A heading "Total Amount" takes the value `total_amount`. When there is none, the cell is **empty, without an error**. So an empty column in a file means a name that does not match.

## Promised, but not used

| In the generator | What happens with it |
|---|---|
| `estimateExecutionTime()` | Nothing |
| `getDefaultParameters()` | Saved with the report, and not given to a run |
| `getGroupingConfig()` | Grouping comes from the fields of the report |

So a scheduled run calls `generate([])`, **with no modifiers at all**. A generator that reads `$modifiers['from']` works from the button and fails on a schedule. Give each one a default in the generator.

```quiz
ask: A report works from the button and fails every Monday from its schedule. What do you look at first?
right: Whether `generate()` can do without modifiers
wrong: Whether the roles of the report include the scheduler
wrong: Whether the default parameters of the report are filled in
why: The schedule runs `reporting:run` with the ID alone, and the saved parameters are not used.
```
