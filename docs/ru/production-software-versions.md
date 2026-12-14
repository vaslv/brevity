# Версии ПО в production

Версии сервисов production-установки, проверенные на работающих сервисах.
Файл обновляется после каждой проверки и каждого обновления
(`docs/ru/06-deploy.md`, «Обновление production»).

| Сервис | Версия | Проверено | Как |
|---|---|---|---|
| Образ приложения | 1.16.1 (`ghcr.io/vaslv/brevity@sha256:a928bf74…`) | 2026-12-08 | `.deploy/active.env` |
| PHP | 8.5.13 | 2026-12-04 | `php -r 'echo PHP_VERSION;'` в роли web |
| FrankenPHP | 1.14.1 | 2026-12-04 | `frankenphp version` в роли web |
| Laravel | 13.45.0 | 2026-12-04 | `php artisan --version` |
| Filament | 5.12.5 | 2026-12-08 | `composer.lock` тега |
| Octane, Horizon, Sanctum | 2.26.0, 5.52.0, 4.5.0 | 2026-12-04 | `composer.lock` тега |
| Caddy приложения | 2.11.9 | 2026-12-01 | `caddy version` в контейнере |
| Веб-сервер хоста (Caddy) | 2.11.9 | 2026-12-01 | `caddy version` на хосте |
| Redis (очереди и кэш) | 8.12.0 | 2026-12-04 | `redis-server --version` в контейнерах |
| PostgreSQL (на хосте) | 19.0 (пакеты PGDG) | 2026-12-04 | `SELECT version()` |

## Последняя проверка обновлений зависимостей: 2026-12-14

Зависимости Composer и npm обновляются до последних стабильных версий, включая
major (решение владельца 2026-12-14). Отложить можно только пакет, обновление
которого не проходит тесты или несовместимо с другими, — с причиной здесь.

- Composer: новых major у прямых зависимостей нет. Laravel 13.46.0,
  Filament 5.12.6, Octane 2.27.0 и другие миноры и патчи — в тот же день
  раньше (`2efcad2`). Rector 2.9.5 включает правила Laravel в себя и
  конфликтует с отдельным `driftingly/rector-laravel`, поэтому этот пакет
  удалён из `require-dev`; наборы `RectorLaravel` в `rector.php` остаются.
  Внутренние пакеты — на последних релизах: `vaslv/filament-topbar-menu`
  1.13.0, `vaslv/filament-app-version` 1.2.0, `vaslv/laravel-settings` 1.3.0,
  `vaslv/composer-release` 1.0.0.
- npm: новых major у прямых зависимостей нет; Vite 8.4.2 и jsvectormap 1.7.1,
  ассеты пересобраны.
- После обновления `composer outdated --direct` и `npm outdated` пусты.
  Отложенных нет. Новые major транзитивных пакетов держат требующие их
  пакеты, уже на последних релизах: `sentry/sentry` 5 (`sentry/sentry-laravel`
  4.31.0), `openspout/openspout` 5 и `chillerlan/php-qrcode` 6 (Filament
  5.12.6), `iamcal/sql-parser` 0.8 (Larastan 3.16.0).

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

## Последняя проверка уязвимостей: 2026-12-14

- `composer audit --locked`: шесть рекомендаций средней важности в `laravel/framework` 13.45.0 (GHSA-4829-mfp9-g3rr, GHSA-mgcq-m6gm-6rf9, GHSA-95r9-r7qm-3h5q, GHSA-584h-q53v-xhgf, GHSA-ghf7-h74p-xxrm, GHSA-fm9p-5jp3-v552; исправлены в 13.46.0). В репозитории обновлён до 13.46.0 вместе с другими пакетами Composer; выйдет в следующем релизе. После обновления рекомендаций нет.
- `npm audit`: уязвимостей нет, в том числе после обновления npm в тот же день.
