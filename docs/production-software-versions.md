# Production software versions

Versions of the services of the production installation, checked on the
running services. Update this file after every check and every update
(`docs/06-deploy.md`, "Updating production").

| Service | Version | Checked | How |
|---|---|---|---|
| Application image | 1.16.2 (`ghcr.io/vaslv/brevity@sha256:35410f78…`) | 2026-12-14 | `.deploy/active.env` |
| PHP | 8.5.13 | 2026-12-04 | `php -r 'echo PHP_VERSION;'` in the web role |
| FrankenPHP | 1.14.1 | 2026-12-04 | `frankenphp version` in the web role |
| Laravel | 13.46.0 | 2026-12-14 | `php artisan --version` |
| Filament | 5.12.6 | 2026-12-14 | `composer.lock` of the tag |
| Octane, Horizon, Sanctum | 2.27.0, 5.52.0, 4.5.0 | 2026-12-14 | `composer.lock` of the tag |
| Application Caddy | 2.11.9 | 2026-12-01 | `caddy version` in the container |
| Host web server (Caddy) | 2.11.9 | 2026-12-01 | `caddy version` on the host |
| Redis (queues and cache) | 8.12.0 | 2026-12-04 | `redis-server --version` in the containers |
| PostgreSQL (on the host) | 19.0 (PGDG packages) | 2026-12-04 | `SELECT version()` |

## Last dependency update check: 2026-12-14

Composer and npm dependencies go to their latest stable versions, majors
included (owner decision 2026-12-14). A package is postponed only when its
update fails the tests or conflicts with other packages, with the reason here.

- Composer: no direct dependency has a newer major. Laravel 13.46.0,
  Filament 5.12.6, Octane 2.27.0 and other minor and patch releases came in
  earlier the same day (`2efcad2`). Rector 2.9.5 now bundles the Laravel rules
  and conflicts with the standalone `driftingly/rector-laravel`, so that package
  is removed from `require-dev`; `rector.php` keeps its `RectorLaravel` sets.
  Internal packages are on their latest releases: `vaslv/filament-topbar-menu`
  1.13.0, `vaslv/filament-app-version` 1.2.0, `vaslv/laravel-settings` 1.3.0,
  `vaslv/composer-release` 1.0.0.
- npm: no direct dependency has a newer major; Vite 8.4.2 and jsvectormap
  1.7.1, assets rebuilt.
- After the update `composer outdated --direct` and `npm outdated` are empty.
  Postponed: none. Newer majors of transitive packages are held by the
  packages that require them, already on their latest releases: `sentry/sentry`
  5 (`sentry/sentry-laravel` 4.31.0), `openspout/openspout` 5 and
  `chillerlan/php-qrcode` 6 (Filament 5.12.6), `iamcal/sql-parser` 0.8
  (Larastan 3.16.0).

## Last update check: 2026-12-04

| Service | Available | Decision |
|---|---|---|
| FrankenPHP / PHP | 1.14.1 / 8.6.0 | PHP 8.5.13 with FrankenPHP 1.14.1 in the next release. PHP 8.6 is postponed: phpredis has only a release candidate (6.4.0RC2) that builds on it; revisit when phpredis 6.4.0 is stable |
| Redis | 8.12.0 | Updated in the repository (production and Sail); applied on production by `sh deploy-host.sh entrance` after the release |
| Composer packages | Laravel 13.45.0, Octane 2.26.0, Horizon 5.52.0, Sanctum 4.5.0, Filament 5.12.4 and others | Updated in the repository; ship in the next release |
| npm packages | minor and patch releases (Vite 8.4.1, Tailwind CSS 4.3.5) | Updated in the repository; ship in the next release |
| Node (asset build) | 26.14.0 (LTS) | Updated from 22 in the image, Sail and CI |
| GitHub Actions | checkout 7.0.1, setup-node 7.2.0, login-action 4.8.0 | Updated |
| Caddy (application and host) | none newer than 2.11.9 | — |
| PostgreSQL | 19.0 | Updated 2026-12-04 with `pg_upgradecluster --link` from the PGDG repository; Sail and CI on 19.0 |
| Docker Engine on the host | 29.10.1, Compose 5.8.1 | Host update with the next maintenance window (restarts the containers) |

## Last vulnerability check: 2026-12-14

- `composer audit --locked`: six medium advisories in `laravel/framework` 13.45.0 (GHSA-4829-mfp9-g3rr, GHSA-mgcq-m6gm-6rf9, GHSA-95r9-r7qm-3h5q, GHSA-584h-q53v-xhgf, GHSA-ghf7-h74p-xxrm, GHSA-fm9p-5jp3-v552; fixed in 13.46.0). Updated in the repository to 13.46.0 with the other Composer packages; ships in the next release. After the update: no advisories.
- `npm audit`: no vulnerabilities; also none after the npm update the same day.
