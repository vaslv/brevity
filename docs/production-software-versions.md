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

## Last update check: 2026-12-01

| Service | Available | Decision |
|---|---|---|
| FrankenPHP / PHP | 1.14.0 / 8.4.28 | Update in a separate release |
| Redis | 8.4.8 (same minor) | Update in a separate release; applied by `sh deploy-host.sh entrance` |
| Laravel and other Composer packages | patch and minor releases (Laravel 13.44.1, Octane 2.26.0, Horizon 5.52.0, Sanctum 4.5.0) | Update in a separate release |
| Caddy (application and host) | none newer than 2.11.9 | — |
| PostgreSQL | none newer than 18.6 in the distribution | — |

## Last vulnerability check: 2026-12-01

- `composer audit --locked`: 25 advisories in Filament 5.10.3, Symfony 8.1,
  `league/csv` 9.28. Fixed by release 1.14.1 (Filament 5.12.3, Symfony 8.2,
  `league/csv` 9.30.1); after it, no advisories.
- `npm audit`: no vulnerabilities.
