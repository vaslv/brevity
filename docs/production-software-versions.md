# Production software versions

Versions of the services of the production installation, checked on the
running services. Update this file after every check and every update
(`docs/06-deploy.md`, "Updating production").

| Service | Version | Checked | How |
|---|---|---|---|
| Application image | 1.14.2 (`ghcr.io/vaslv/brevity@sha256:9a687328…`) | 2026-12-02 | `.deploy/active.env` |
| PHP | 8.4.27 | 2026-12-01 | `php -r 'echo PHP_VERSION;'` in the web role |
| FrankenPHP | 1.13.2 (Caddy 2.11.7 inside) | 2026-12-01 | `frankenphp version` in the web role |
| Laravel | 13.43.0 | 2026-12-01 | `php artisan --version` |
| Filament | 5.12.3 | 2026-12-01 | `composer.lock` of the tag |
| Octane, Horizon, Sanctum | 2.22.0, 5.50.1, 4.3.3 | 2026-12-01 | `composer.lock` of the tag |
| Application Caddy | 2.11.9 | 2026-12-01 | `caddy version` in the container |
| Host web server (Caddy) | 2.11.9 | 2026-12-01 | `caddy version` on the host |
| Redis (queues and cache) | 8.4.2 | 2026-12-01 | `redis-server --version` in the containers |
| PostgreSQL (on the host) | 18.6 | 2026-12-01 | `SELECT version()` |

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
| PostgreSQL | 18.7 upstream, not yet in the distribution; 19.0 | Sail and CI on 18.7; production follows when the distribution ships it. 19 is a major upgrade of the host database: separate task |
| Docker Engine on the host | 29.10.1, Compose 5.8.1 | Host update with the next maintenance window (restarts the containers) |

## Last vulnerability check: 2026-12-04

- `composer audit --locked`: no advisories.
- `npm audit`: no vulnerabilities.
