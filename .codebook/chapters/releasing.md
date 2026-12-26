---
title: Working on it, and releasing
summary: Checks, the way to Packagist, and a first task.
kind: reference
---

```bash
composer install
composer quality     # Pint, Rector, Sloppy, PHPStan and Pest
```

The tests alone take about 40 seconds. They bring their own small application with SQLite.

1. A branch from `develop`, and a pull request to it.
2. Write it in `CHANGELOG.md`. A changed signature in `GeneratorInterface` breaks **every generator of every application**, so that is a major version.
3. Give the version and its date a heading in the changelog. Then a pull request from `develop` to `main`, merged with a merge commit: `release.yml` makes the tag and the
   release, and Packagist reads the tag by itself. `composer.json` holds no version.

The branch `0.1.x` is for corrections to the old version.

## Take care with

- **Migrations** run in applications by themselves. Never change one that was released.
- **Settings.** An application keeps its published copy. A new setting needs a default in the code too.
- **Stubs.** They become code in other people's projects. After a change, make a generator with them and run it.

## Undo

Never remove a release. Publish a higher version.

## Where to start

A safe first task: let `pdf_engine` refuse a name it does not know, in `ReportingServiceProvider.packageRegistered`. Today every other value means dompdf.
