# Software check log

This file does not record versions. What runs in production is the tag of the
deployed release: the PHP runtime, base images, Redis and dependencies are
pinned at that tag in `Dockerfile`, `compose*.yaml` and the lock files. The
host (PostgreSQL, Caddy, Docker Engine) is outside the repository.

Last vulnerability check: 2026-12-19 MSK; Composer and npm packages only: 2026-12-27 MSK.
Last update check: 2026-12-19 MSK.

## Findings 2026-12-27

| Finding | Decision |
|---|---|
| `nesbot/carbon` 3.16.1: GHSA-5cvh-686p-h46c, medium, quadratic CPU use in `translateTimeString()`; GHSA-3hfg-7jjg-93f8, low, `CarbonInterval::createFromFormat()` | Updated to 3.17.0 in the repository; the application does not call the affected methods. 3.17.0 also fixes GHSA-wmq3-qcp5-6wrg, which `composer audit` did not report |
| `composer audit --locked`, `npm audit` after the update | No advisories |

## Findings 2026-12-26

| Finding | Decision |
|---|---|
| `openspout/openspout` 4.33.0: GHSA-84qc-g7hh-cwgg, high; 4.33.1 of 2026-12-24 backports the fix | Updated to 4.33.1 in the repository, the ignore is removed from `composer.json` |
| `composer audit --locked`, `npm audit` | No advisories |

## Findings 2026-12-25

| Finding | Decision |
|---|---|
| `kirschbaum-development/eloquent-power-joins` 4.3.6: GHSA-x2qr-f49m-x39g, high, SQL injection through the operator, aggregate and sort column arguments | Updated to 4.4.1 in the repository; the application does not call the package, it comes with Filament |

## Findings 2026-12-23

| Finding | Decision |
|---|---|
| `league/commonmark` 2.10.13: GHSA-3jp3-hwvj-8g9p, medium, memory exhaustion on crafted Markdown | Updated to 2.11.1 in the repository |
| `openspout/openspout` 4.33.0: GHSA-84qc-g7hh-cwgg, high, memory exhaustion when reading a crafted XLSX or ODS file; no fixed 4.x release, Filament 5 requires 4.x | Ignored in `composer.json` (`config.audit.ignore`): neither the application nor Filament uses the readers, only the XLSX export writer |
| `npm audit` | No advisories |

## Findings 2026-12-19

| Finding | Decision |
|---|---|
| PHP 8.5.13: PHP 8.5.14 of 2026-12-17 fixes 15 CVEs, 5 of them critical | FrankenPHP 1.14.2 with PHP 8.5.14 in the next release |
| Redis 8.12.0: 8.12.2 is out | Updated in the repository; applied on production by `sh deploy-host.sh entrance` after the release |
| Node 26.14.0 image rebuilt upstream | Digest updated in the repository |
| `composer audit --locked`, `npm audit` | No advisories |

## Postponed updates

| Update | Reason | Revisit |
|---|---|---|
| phpredis 6.4.0 | Released on 2026-12-22; `Dockerfile` pins 6.3.0, the version in the 1.17.0 image | Next scheduled update |
| PHP 8.6 | Waits for phpredis 6.4.0 | After the update to phpredis 6.4.0 |
| `sentry/sentry` 5 | `sentry/sentry-laravel` 5 is only a release candidate | When `sentry/sentry-laravel` 5.0.0 is stable |
| `openspout/openspout` 5, `chillerlan/php-qrcode` 6 | Held by Filament 5 | When Filament allows them |
| `iamcal/sql-parser` 0.8 | Held by Larastan | When Larastan allows it |
| `voku/portable-ascii` 3 | Held by Laravel | When Laravel allows it |
| Minor and patch releases without advisories | Wait for the next scheduled update | Next scheduled update |
