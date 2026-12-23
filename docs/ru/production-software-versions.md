# Журнал проверок ПО

Версии здесь не записываются. Что работает в production — тег развёрнутого
релиза: рантайм PHP, базовые образы, Redis и зависимости закреплены на нём в
`Dockerfile`, `compose*.yaml` и lock-файлах. Хост (PostgreSQL, Caddy, Docker
Engine) — вне репозитория.

Последняя проверка уязвимостей: 2026-12-19 МСК; только пакеты Composer и npm: 2026-12-23 МСК.
Последняя проверка обновлений: 2026-12-19 МСК.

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
| PHP 8.6 | У phpredis только релиз-кандидат (6.4.0RC3) | Когда выйдет стабильный phpredis 6.4.0 |
| `sentry/sentry` 5 | `sentry/sentry-laravel` 5 — только релиз-кандидат | Когда выйдет стабильный `sentry/sentry-laravel` 5.0.0 |
| `openspout/openspout` 5, `chillerlan/php-qrcode` 6 | Держит Filament 5 | Когда Filament их допустит; с `openspout` 5.16.1 и новее убрать GHSA-84qc-g7hh-cwgg из `config.audit.ignore` |
| `iamcal/sql-parser` 0.8 | Держит Larastan | Когда Larastan его допустит |
| `voku/portable-ascii` 3 | Держит Laravel | Когда Laravel его допустит |
| Минорные и патч-релизы без уязвимостей | Ждут планового обновления | Плановое обновление |
