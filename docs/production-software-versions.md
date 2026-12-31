# Software check log

This file does not record versions. What runs in production is the tag of the
deployed release: the PHP runtime, base images, Redis and dependencies are
pinned at that tag in `Dockerfile`, `compose*.yaml` and the lock files. The
host (PostgreSQL, Caddy, Docker Engine) is outside the repository.

Last vulnerability check: 2026-12-19 MSK; Composer and npm packages only: 2026-12-30 MSK.
Last update check: 2026-12-30 MSK (Composer and npm packages, base images, GitHub Actions).

## Findings 2026-12-31

`composer audit` only.

| Finding | Decision |
|---|---|
| `openspout/openspout` 4.33.2 (comes with Filament): PKSA-ksz1-8djv-qfc9, GHSA-2fvc-2hc6-3v92, medium, published 2026-12-31: quadratic time when the XLSX reader parses number formats. No fixed release (4.33.2 and 5.20.2 are affected). Not reachable: the application does not use the XLSX reader | Ignored for now in `composer.json` (`config.audit.ignore`), decision of the owner of 2026-12-31. Remove with the update to a fixed release; the check is `composer audit --locked` without the ignore |

## Findings 2026-12-30

| Finding | Decision |
|---|---|
| `openspout/openspout` 4.33.1: PKSA-q68c-y5mx-rvtm and PKSA-9jxj-4k5r-h64d, medium, a crafted XLSX or ODS file exhausts the memory | Updated to 4.33.2 in the repository; comes with Filament |
| Laravel 13.50.0, Symfony 8.2.3 and other minor and patch releases | Updated in the repository. The full test run passes (661 tests) |
| `composer audit --locked`, `npm audit` after the update | No advisories |

## Findings 2026-12-29

| Finding | Decision |
|---|---|
| `livewire/livewire` 4.4.13: GHSA-cj62-77f8-5j8p, critical, remote code execution through a component with `WithPagination` | Updated to 4.4.14 in the repository; not reachable without signing in: the login page serves only `Login` and `Notifications`, the trait is used by Filament tables and database notifications |
| `egulias/email-validator` 4.0.5: GHSA-gqww-hx7q-rvqm, high, SMTP command injection; GHSA-8fc8-4g95-gg3h, high, quadratic CPU use on long Unicode domains | Updated to 4.0.7 in the repository; comes with Laravel |
| `nette/php-generator` 4.2.5: GHSA-gf66-crvh-w4mc, high, untrusted input printed as code; 4.2.6 was an incomplete fix | Updated to 4.2.7 in the repository; Filament uses it only in the `make:*` generators |
| `league/commonmark` 2.11.5: GHSA-5gh6-chcf-gvwv, medium, denial of service in the Embed extension | Updated to 2.12.1 in the repository; the application does not enable the extension |
| PHP 8.6.1 is out; the PHP 8.6 images are built without `mbstring` | Moved to PHP 8.6.1 in the repository; the extension is now installed explicitly. The full test run on 8.6.1 passes (660 tests) |
| `composer audit --locked`, `npm audit` after the update | No advisories |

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

Tried 2026-12-30 MSK with `composer why-not <package> <version> --locked`.

| Update | Reason | Revisit |
|---|---|---|
| `sentry/sentry` 5 | `sentry/sentry-laravel` 4.32.0 requires `^4.40.0`, version 5 is only a release candidate | When `sentry/sentry-laravel` 5.0.0 is stable |
| `openspout/openspout` 5, `chillerlan/php-qrcode` 6 | Filament 5.12.7 requires `^4.23` and `^5.0` | When Filament allows them |
| `iamcal/sql-parser` 0.8 | `larastan/larastan` 3.16.0 requires `^0.7.0` | When Larastan allows it |
| `voku/portable-ascii` 3 | `laravel/framework` 13.50.0 requires `^2.0.2` | When Laravel allows it |
| Minor and patch releases without advisories | Wait for the next scheduled update | Next scheduled update |
