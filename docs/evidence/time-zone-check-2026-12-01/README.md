# Time zone check of the production data, 2026-12-01

Check of every layer and every timestamp column against the rule "one zone,
`Europe/Moscow`, set explicitly on each layer". Times are given in MSK and UTC.
No personal data: only counts, boundaries and column names.

## Layers before the fix

| Layer | Value | Explicit |
|---|---|---|
| Containers of the roles | UTC (no `TZ`) | no |
| Application (`APP_TIMEZONE`) | `Europe/Moscow` | yes, server `.env` |
| Database session | `UTC` (server default) | no |
| Database server | `UTC` | server configuration |

The application formats timestamps as wall-clock time of `APP_TIMEZONE`
without an offset, and PostgreSQL reads such a value in the session zone. With
the session in UTC every application-written `timestamptz` was stored three
hours later than it happened.

## Columns

Checked with: the number of values later than `now()`; the difference between
an application-written value and a value the database filled by default in the
same request (`rules.created_at` against `urls.created_at` of a new URL,
`clicks.created_at` against `user_agents.created_at` of a new user agent).

| Column | Written by | State |
|---|---|---|
| `clicks.created_at`, `links.created_at`, `links.deleted_at`, `rules.created_at`, `domain_groups.created_at`, `domain_groups.updated_at` | application | shifted +3 h |
| `conditions.created_at`, `callbacks.created_at`, `callbacks.last_attempt_at` | application | would be shifted; no rows |
| `links.valid_since`, `links.valid_until` | API (UTC) or panel | no rows |
| `urls`, `user_agents`, `ip_addresses`, `referrers`, `services`, `domains`, `geo_locations` (`created_at`) | database default | correct |
| `users`, `personal_access_tokens`, `failed_jobs`, `settings`, topbar menu items | application, columns without a zone | Moscow wall-clock time; correct when read in Moscow |

Every day from the start of production shows a difference of exactly 3 h
(thousands of pairs a day). The three pairs before the start show 0.

## Boundary

The shift starts with the first production rows: stored value
2026-06-13 00:25 (real time 2026-06-13 00:25 MSK, 2026-06-12 21:25 UTC). The
rows before it are two test rows of 2026-04-08 and 2026-06-02 and are correct.
The correction covered stored values from 2026-06-10 00:00 UTC; there are no
rows between 2026-06-02 and 2026-06-13.

## Correction

Expression: `(value AT TIME ZONE 'UTC') AT TIME ZONE 'Europe/Moscow'`, that
is minus 3 h (Moscow has no daylight saving time since 2014).

| Step | Time, MSK (UTC) | Rows |
|---|---|---|
| Snapshot of the affected columns (ids and values), kept on the server | 09:37 (06:37) | 4 881 353, every row at that moment |
| Online pass, batches of 50 000 ids | 09:56–09:59 (06:56–06:59) | 4 882 178 |
| Window: rows after the online pass, `deleted_at`, `domain_groups` | 10:01 (07:01) | 55 new links and their rules and clicks |

## Result after release 1.14.0

- Database session `Europe/Moscow`, `now()` and new clicks and links agree.
- No values later than `now()` in `links`, `rules`, `clicks`.
- Containers of the roles and Redis run with `TZ=Europe/Moscow`.
