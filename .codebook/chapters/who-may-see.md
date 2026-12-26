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
focus: empty($tenantIds)
```

An empty list means **every** team. The button on the Reports page fills in the teams of the person before it queues the job. Other ways do not:

- `ReportDownloadAction`: always pass `tenant_ids` with the teams this person may see.
- A schedule has no person, so it covers every team. List only roles that may see all of them.

> [!security]
> A generator must call `applyTenantScope` itself. The trait alone filters nothing, and there is no check that finds a forgotten call. Write a test for each generator with two teams.

```list
of: policies
```
