# Версии ПО в production

Версии сервисов production-установки, проверенные на работающих сервисах.
Файл обновляется после каждой проверки и каждого обновления
(`docs/ru/06-deploy.md`, «Обновление production»).

| Сервис | Версия | Проверено | Как |
|---|---|---|---|
| Образ приложения | 1.14.1 (`ghcr.io/vaslv/brevity@sha256:6ecdd5b6…`) | 2026-12-01 | `.deploy/active.env` |
| PHP | 8.4.27 | 2026-12-01 | `php -r 'echo PHP_VERSION;'` в роли web |
| FrankenPHP | 1.13.2 (внутри Caddy 2.11.7) | 2026-12-01 | `frankenphp version` в роли web |
| Laravel | 13.43.0 | 2026-12-01 | `php artisan --version` |
| Filament | 5.12.3 | 2026-12-01 | `composer.lock` тега |
| Octane, Horizon, Sanctum | 2.22.0, 5.50.1, 4.3.3 | 2026-12-01 | `composer.lock` тега |
| Caddy приложения | 2.11.9 | 2026-12-01 | `caddy version` в контейнере |
| Веб-сервер хоста (Caddy) | 2.11.9 | 2026-12-01 | `caddy version` на хосте |
| Redis (очереди и кэш) | 8.4.2 | 2026-12-01 | `redis-server --version` в контейнерах |
| PostgreSQL (на хосте) | 18.6 | 2026-12-01 | `SELECT version()` |

## Последняя проверка обновлений: 2026-12-01

| Сервис | Доступно | Решение |
|---|---|---|
| FrankenPHP / PHP | 1.14.0 / 8.4.28 | Обновить отдельным релизом |
| Redis | 8.4.8 (тот же минор) | Обновить отдельным релизом; применяется `sh deploy-host.sh entrance` |
| Laravel и другие пакеты Composer | патчи и миноры (Laravel 13.44.1, Octane 2.26.0, Horizon 5.52.0, Sanctum 4.5.0) | Обновить отдельным релизом |
| Caddy (приложения и хоста) | новее 2.11.9 нет | — |
| PostgreSQL | новее 18.6 в дистрибутиве нет | — |

## Последняя проверка уязвимостей: 2026-12-01

- `composer audit --locked`: 25 рекомендаций в Filament 5.10.3, Symfony 8.1,
  `league/csv` 9.28. Исправлено релизом 1.14.1 (Filament 5.12.3, Symfony 8.2,
  `league/csv` 9.30.1); после него рекомендаций нет.
- `npm audit`: уязвимостей нет.
