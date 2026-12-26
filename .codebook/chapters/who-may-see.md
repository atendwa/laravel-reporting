---
title: Who may see a report
summary: A permission and a role, both, and a third rule for teams.
kind: feature
needs: [one-run]
---

```codebook
show: src/Support/Access.php#Access.allows
focus: Gate::allows
focus: hasReports
```

The role `super_admin` sees everything. Anybody else needs the permission **and** a role that is listed at the report. With only one of the two, the page is not even in the menu.

## Files

```codebook
show: src/Support/Access.php#Access.allowsFiles
focus: triggered_by_user_id
```

Who started a run may always open its files, also after losing the role. That is on purpose: they have seen the content.

These routes are the only guard for the files. Keep the disk private, and never make a public address for it.

## Teams

```codebook
show: src/Generator/Concerns/IsTenantAware.php#IsTenantAware.applyTenantScope
focus: $tenantIds === null
```

`null` means **every** team, and an empty list means **none**. The two are easy to mix up in your own code.

The buttons settle this list before the run is queued, because a queue worker has no person to ask:

```codebook
show: src/Support/Access.php#Access.limitToTeams
```

Two ways do not go through it:

- **Teams you pass to `ReportDownloadAction::for()`** are used as they are.
- **A schedule** has no person. It covers every team, unless `tenant_ids` is in the saved filters of the report. List only roles that may see what it covers.

> [!security]
> A generator must call `applyTenantScope` itself. The trait alone filters nothing, and there is no check that finds a forgotten call. Write a test for each generator with two teams.

```list
of: policies
```
