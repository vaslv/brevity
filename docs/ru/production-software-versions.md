# Журнал проверок ПО

Версии здесь не записываются. Что работает в production — тег развёрнутого
релиза: рантайм PHP, базовые образы, Redis и зависимости закреплены на нём в
`Dockerfile`, `compose*.yaml` и lock-файлах. Хост (PostgreSQL, Caddy, Docker
Engine) — вне репозитория.

Последняя проверка уязвимостей: 2026-12-19 МСК; только пакеты Composer и npm: 2026-12-29 МСК.
Последняя проверка обновлений: 2026-12-29 МСК (пакеты Composer и npm, базовые образы, GitHub Actions).

## Находки 2026-12-29

| Находка | Решение |
|---|---|
| `livewire/livewire` 4.4.13: GHSA-cj62-77f8-5j8p, critical, удалённое выполнение кода через компонент с `WithPagination` | Обновлён в репозитории до 4.4.14; без входа не достижимо: страница входа отдаёт только `Login` и `Notifications`, трейт используют таблицы Filament и уведомления из базы |
| `egulias/email-validator` 4.0.5: GHSA-gqww-hx7q-rvqm, high, инъекция SMTP-команд; GHSA-8fc8-4g95-gg3h, high, квадратичный расход CPU на длинных Unicode-доменах | Обновлён в репозитории до 4.0.7; приходит с Laravel |
| `nette/php-generator` 4.2.5: GHSA-gf66-crvh-w4mc, high, недоверенный ввод печатается как код | Обновлён в репозитории до 4.2.6; Filament использует его только в генераторах `make:*` |
| `league/commonmark` 2.11.5: GHSA-5gh6-chcf-gvwv, medium, отказ в обслуживании в расширении Embed | Обновлён в репозитории до 2.12.1; приложение расширение не подключает |
| `composer audit --locked`, `npm audit` после обновления | Уязвимостей нет |

## Находки 2026-12-27

| Находка | Решение |
|---|---|
| `nesbot/carbon` 3.16.1: GHSA-5cvh-686p-h46c, medium, квадратичный расход CPU в `translateTimeString()`; GHSA-3hfg-7jjg-93f8, low, `CarbonInterval::createFromFormat()` | Обновлён в репозитории до 3.17.0; приложение затронутые методы не вызывает. 3.17.0 закрывает и GHSA-wmq3-qcp5-6wrg, о которой `composer audit` не сообщал |
| `composer audit --locked`, `npm audit` после обновления | Уязвимостей нет |

## Находки 2026-12-26

| Находка | Решение |
|---|---|
| `openspout/openspout` 4.33.0: GHSA-84qc-g7hh-cwgg, high; в 4.33.1 от 2026-12-24 исправление перенесено в 4.x | Обновлён до 4.33.1 в репозитории, исключение убрано из `composer.json` |
| `composer audit --locked`, `npm audit` | Уязвимостей нет |

## Находки 2026-12-25

| Находка | Решение |
|---|---|
| `kirschbaum-development/eloquent-power-joins` 4.3.6: GHSA-x2qr-f49m-x39g, high, SQL-инъекция через аргументы оператора, агрегата и колонки сортировки | Обновлён в репозитории до 4.4.1; приложение пакет не вызывает, его подключает Filament |

## Находки 2026-12-23

| Находка | Решение |
|---|---|
| `league/commonmark` 2.10.13: GHSA-3jp3-hwvj-8g9p, medium, исчерпание памяти на подготовленном Markdown | Обновлён в репозитории до 2.11.1 |
| `openspout/openspout` 4.33.0: GHSA-84qc-g7hh-cwgg, high, исчерпание памяти при чтении подготовленного XLSX или ODS; исправленной 4.x нет, Filament 5 требует 4.x | В исключениях `composer.json` (`config.audit.ignore`): ни приложение, ни Filament не используют чтение, только запись XLSX при экспорте |
| `npm audit` | Уязвимостей нет |

## Находки 2026-12-19

| Находка | Решение |
|---|---|
| PHP 8.5.13: PHP 8.5.14 от 2026-12-17 закрывает 15 CVE, из них 5 critical | FrankenPHP 1.14.2 с PHP 8.5.14 в следующем релизе |
| Redis 8.12.0: вышел 8.12.2 | Обновлён в репозитории; на production — `sh deploy-host.sh entrance` после релиза |
| Образ Node 26.14.0 пересобран | Digest обновлён в репозитории |
| `composer audit --locked`, `npm audit` | Уязвимостей нет |

## Отложенные обновления

| Обновление | Причина | Когда вернуться |
|---|---|---|
| PHP 8.6 | Смена рантайма затрагивает образы Sail и CI, `composer.json` и не успевает к сроку исправления Livewire (GHSA-cj62-77f8-5j8p) | Следующий релиз |
| `sentry/sentry` 5 | `sentry/sentry-laravel` 5 — только релиз-кандидат | Когда выйдет стабильный `sentry/sentry-laravel` 5.0.0 |
| `openspout/openspout` 5, `chillerlan/php-qrcode` 6 | Держит Filament 5 | Когда Filament их допустит |
| `iamcal/sql-parser` 0.8 | Держит Larastan | Когда Larastan его допустит |
| `voku/portable-ascii` 3 | Держит Laravel | Когда Laravel его допустит |
| Минорные и патч-релизы без уязвимостей | Ждут планового обновления | Плановое обновление |
