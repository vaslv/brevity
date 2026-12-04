# Framework tables to `timestamptz`, 2026-12-04

Conversion of the moments in the framework tables from `timestamp without
time zone` to `timestamptz` (migration
`2026_12_03_170430_convert_framework_timestamps_to_timestamptz`). No personal
data: only counts, times and column names. Times without an offset are the
stored wall-clock values.

## Columns

| Table | Columns | Rows | Dependent objects |
|---|---|---|---|
| `users` | `email_verified_at`, `created_at`, `updated_at` | 2 | none |
| `password_reset_tokens` | `created_at` | 0 | none |
| `personal_access_tokens` | `last_used_at`, `expires_at`, `created_at`, `updated_at` | 2 | index on `expires_at` |
| `failed_jobs` | `failed_at` | 1 | `DEFAULT CURRENT_TIMESTAMP`, `NOT NULL` |

No views, generated columns, expression indexes, partitioning or
publications depend on the columns (`pg_depend`, `pg_publication_tables`).
`DEFAULT CURRENT_TIMESTAMP` stays valid after the change: it yields a
`timestamptz`.

## Write zone

Writers: the application only (Eloquent timestamps, Sanctum, the framework's
failed job provider and password broker). All of them write
`APP_TIMEZONE` wall-clock time without an offset; nothing writes these
columns through the database default (`failed_jobs.failed_at` is always
passed by the provider). `APP_TIMEZONE` is `Europe/Moscow`; from the start
of production (2026-06-13) every day of the earlier check
([time-zone-check-2026-12-01](../time-zone-check-2026-12-01/README.md)) shows
application values in Moscow time.

Independent check against `links.created_at`, a `timestamptz` column with a
verified zone, written in the same request:

| Row | Stored value | Same request | Result |
|---|---|---|---|
| token 1 `last_used_at` | 2026-04-08 06:18:56 | first link of its service: 2026-04-08 06:18:56+03 | Moscow |
| token 2 `last_used_at` | 2026-12-03 17:03:36 | latest link of its service: 2026-12-03 17:03:36+03 | Moscow |
| token 2 `created_at` | 2026-06-13 00:21:39 | first link of its service: 2026-06-13 00:25:36+03 | consistent with Moscow (read as UTC, the token would be three hours younger than its service's first link) |
| user 1 `created_at` | 2026-04-08 06:17:19 | 27 s before token 1 | Moscow |

Not proven independently, taken as Moscow by the owner's decision
(2026-12-04), possible error up to 3 hours:

- user 2 `created_at` 2026-04-23 09:59:51. Until release 1.7.2 the code set
  the application zone to UTC, yet the April rows above are Moscow time.
- `users.updated_at` 2026-11-07 09:00:26, both rows in the same second; the
  writer was not found.
- `failed_jobs.failed_at` 2026-07-15 09:08:04.

Moscow has had no daylight saving time since 2014, so no value is ambiguous.

## Method

`ALTER … TYPE timestamp(0) with time zone USING <column> AT TIME ZONE
'Europe/Moscow'` in the migration's transaction, with `lock_timeout` and
`statement_timeout` of 5 s. The rollback converts back with the same zone.
Checked on a disposable database: values after `up` are the same moments,
`down` restores the exact wall-clock values.

## Lock duration

Measured on a copy of the four tables with the production indexes (9) on the
production database server: the four `ALTER`s took 2.5, 1.3, 2.3 and 1.9 ms,
commit 3.4 ms. Budget 5 s.

## Rollout and compatibility

The migration runs in the release's `migrate` step. The previous release
writes wall-clock Moscow time without an offset; the database session zone
is `Europe/Moscow`, so its writes during and after `migrate` land as the
right moments. Rollback: `migrate:rollback` of this migration.

## Remaining

`settings` and `filament_topbar_menu_items` (`created_at`, `updated_at`)
come from packages and are still `timestamp without time zone`.
