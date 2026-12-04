# Версии ПО в production

Версии сервисов production-установки, проверенные на работающих сервисах.
Файл обновляется после каждой проверки и каждого обновления
(`docs/ru/06-deploy.md`, «Обновление production»).

| Сервис | Версия | Проверено | Как |
|---|---|---|---|
| Образ приложения | 1.14.2 (`ghcr.io/vaslv/brevity@sha256:9a687328…`) | 2026-12-02 | `.deploy/active.env` |
| PHP | 8.4.27 | 2026-12-01 | `php -r 'echo PHP_VERSION;'` в роли web |
| FrankenPHP | 1.13.2 (внутри Caddy 2.11.7) | 2026-12-01 | `frankenphp version` в роли web |
| Laravel | 13.43.0 | 2026-12-01 | `php artisan --version` |
| Filament | 5.12.3 | 2026-12-01 | `composer.lock` тега |
| Octane, Horizon, Sanctum | 2.22.0, 5.50.1, 4.3.3 | 2026-12-01 | `composer.lock` тега |
| Caddy приложения | 2.11.9 | 2026-12-01 | `caddy version` в контейнере |
| Веб-сервер хоста (Caddy) | 2.11.9 | 2026-12-01 | `caddy version` на хосте |
| Redis (очереди и кэш) | 8.4.2 | 2026-12-01 | `redis-server --version` в контейнерах |
| PostgreSQL (на хосте) | 19.0 (пакеты PGDG) | 2026-12-04 | `SELECT version()` |

## Последняя проверка обновлений: 2026-12-04

| Сервис | Доступно | Решение |
|---|---|---|
| FrankenPHP / PHP | 1.14.1 / 8.6.0 | PHP 8.5.13 с FrankenPHP 1.14.1 в следующем релизе. PHP 8.6 отложен: у phpredis под него собирается только релиз-кандидат (6.4.0RC2); вернуться, когда выйдет стабильный phpredis 6.4.0 |
| Redis | 8.12.0 | Обновлён в репозитории (production и Sail); на production применяется `sh deploy-host.sh entrance` после релиза |
| Пакеты Composer | Laravel 13.45.0, Octane 2.26.0, Horizon 5.52.0, Sanctum 4.5.0, Filament 5.12.4 и другие | Обновлены в репозитории; выйдут в следующем релизе |
| Пакеты npm | миноры и патчи (Vite 8.4.1, Tailwind CSS 4.3.5) | Обновлены в репозитории; выйдут в следующем релизе |
| Node (сборка ассетов) | 26.14.0 (LTS) | Обновлён с 22 в образе, Sail и CI |
| GitHub Actions | checkout 7.0.1, setup-node 7.2.0, login-action 4.8.0 | Обновлены |
| Caddy (приложения и хоста) | новее 2.11.9 нет | — |
| PostgreSQL | 19.0 | Обновлён 2026-12-04 через `pg_upgradecluster --link` из репозитория PGDG; Sail и CI на 19.0 |
| Docker Engine на хосте | 29.10.1, Compose 5.8.1 | Обновить хост в ближайшее окно обслуживания (перезапускает контейнеры) |

## Последняя проверка уязвимостей: 2026-12-04

- `composer audit --locked`: рекомендаций нет.
- `npm audit`: уязвимостей нет.
