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
| `getGroupingConfig()` | Grouping comes from the fields of the report |

## Without a form

A scheduled run gets the filters saved on the report, which start as `getDefaultParameters()`. One without a value is **left out**. So a generator that reads `$modifiers['from']` can work from the button and fail on a schedule. Give each one a default in the generator.

```quiz
ask: A report works from the button and fails every Monday from its schedule. What do you look at first?
right: Whether `generate()` needs a filter that is not saved on the report
wrong: Whether the roles of the report include the scheduler
wrong: Whether somebody has signed in that Monday
why: The button takes its values from the form. The schedule only has the ones saved on the report.
```
