# Environment Setup

## Verified environment

Verified on 2026-12-01:

| Tool | Version / result |
| --- | --- |
| PHP | 8.3.28; Laravel 13-required extensions enabled |
| Composer | 2.9.5 |
| Laravel Installer | 5.25.3 |
| Node.js | 20.20.1 |
| npm | 10.8.2 |
| MySQL | 8.4.7 client; WAMP MySQL service running |
| PowerShell | 5.1.26100.9818 |

Composer's diagnostic reported security advisories in the globally installed
Composer version and one of its dependencies. The global Composer installation
was not upgraded. See the Phase 0 completion report.

## Project location

`C:\laravel\orgsphere`

## Installation and setup commands

Run these commands from the project directory:

```powershell
composer create-project laravel/laravel . '^13.0' --no-interaction --prefer-dist --no-scripts
composer run post-root-package-install --no-interaction
php artisan key:generate
composer run post-autoload-dump --no-interaction
npm install
npm run build
```

The initial Composer scripts were skipped to prevent the skeleton's
post-create script from attempting migrations. The required Laravel setup
scripts were run explicitly, without running any database migrations.
The local template uses file-backed sessions and cache, plus a synchronous
queue, so the default web routes do not need a database during Phase 0.
MySQL is the configured database driver. The expected local database name is
`orgsphere`; no database, user, or tables have been created.

## Verification commands

```powershell
php artisan --version
php artisan route:list
composer validate --strict
composer check-platform-reqs
composer audit
php artisan test
npm run build
```

No MySQL database or user is provisioned for this project yet. Do not run
migrations until the dedicated `orgsphere` database and credentials are ready.
