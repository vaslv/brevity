# Production and deployment

Operational facts that cannot be derived from the code.

## How a release works

A production installation has two kinds of Compose projects:

- **Stable project `brevity`** (`compose.production.yaml`): the
  application Caddy, two Redis instances and, with
  `BREVITY_DATABASE=bundled`, PostgreSQL (`compose.db.yaml`). They
  outlive releases. `redis` holds queues, Horizon, sessions and cache
  locks (`noeviction`, persisted); `redis-cache` holds the cache only
  (`allkeys-lru`, nothing on disk).
- **Generation `brevity-gen-<N>`** (`compose.generation.yaml`): web
  (Octane on FrankenPHP), Horizon and the scheduler of one image digest.
  Every release starts a new generation next to the live one. The roles
  run as UID 1000 without capabilities (`cap_drop: [ALL]`,
  `no-new-privileges`), with memory and CPU limits; they read the server
  `.env` through Compose `env_file`.

The application Caddy is the web server in front of FrankenPHP and the
switch between generations. Its configuration is the `Caddyfile` of the
repository; during a release only `caddy/conf/upstream.caddy` changes, a
single line naming the live generation.

`sh deploy-host.sh deploy <image>` runs these steps under a host lock:

1. Pull the image and resolve its digest. Nothing has changed yet.
2. Prepare the entrance: check the directories and settings, start a
   missing Redis instance, keep the running ones (and the bundled
   PostgreSQL) without recreating them, start Caddy if it is not running,
   apply a changed `Caddyfile` with `caddy validate` and `caddy reload`.
3. Stop the scheduler and Horizon of the live generation (Horizon finishes
   its running jobs, up to 120 s), then hand the `brevity_geoip_data`
   volume to the user of the new image.
4. Run `migrate --force` and `domains:sync` from the new image.
5. Start the new web role and wait for its health check.
6. Check the new web from inside Caddy, write the route, `caddy validate`,
   `caddy reload`.
7. Probe `/up` and `/login` through Caddy: both must answer 200 with
   `X-Brevity-Generation: <N>`.
8. Start the new scheduler and Horizon and wait for their health checks.
9. Record the live generation in `.deploy/active.env` (the previous record
   moves to `.deploy/previous.env`).
10. Wait until Caddy has no request in flight to the previous web (up to
    300 s), then remove the previous generation.
11. Record the release in `.deploy/releases` and remove old images. The
    live one and up to five previous releases replaced within the last 14
    days stay; the two latest previous ones stay at any time. The time
    counts from the next release, and a rollback is a release too. Images
    of failed releases go. A failure here only prints a warning, and the
    next release retries.

A failure before step 9 puts the previous route back, removes the
candidate and restarts the stopped background roles: the previous
generation keeps serving. **Migrations are not rolled back**: they must
stay compatible with the code of the running generation (add columns and
tables first, drop them in a later release).

Consequences:

- HTTP has no downtime. Queue processing and scheduled tasks pause from
  step 3 to step 8 (mostly the migrations); jobs wait in Redis.
- Two web roles run side by side during a switch: the host must fit both.
- Caddy 2.11 may reset a connection that waits in the queue of the old
  listener during a reload; requests in flight finish.
- Rollback is a deploy of an earlier digest (`IMAGE` in
  `.deploy/previous.env`). The schema of the newer release stays. An image
  removed in step 11 is pulled again as long as GHCR has it.

## Server layout

The install directory (`/srv/brevity` in production, owned by the
installation user `brevity`, mode `700`) holds:

| Path | Content |
|---|---|
| `compose.*.yaml`, `Caddyfile`, `deploy-host.sh` | Copied from the release tag on every release |
| `.env` | Settings and secrets of the installation, mode `600` |
| `.deploy/` | Lock, generation counter, `active.env`, `previous.env`, `releases` (time and image of the kept releases, the newest first), the `database-ready` marker |
| `caddy/conf/` | `Caddyfile` and `upstream.caddy`, written by `deploy-host.sh` (`0755` / `0644`) |
| `caddy/data/`, `caddy/config/` | Caddy data: ACME account and certificates. Owner UID `65532`, mode `0700`, created once by root. Back up `caddy/data` in the public mode |

Docker objects: volumes `brevity_redis_data`, `brevity_geoip_data` (the
MaxMind database shared by every generation) and `brevity_pgsql19_data`
(bundled database, named after the PostgreSQL major); networks `brevity_proxy` (the roles, Redis and a
bundled PostgreSQL) and `brevity-apps` (Caddy and the web role), both with
a fixed subnet.

## Settings

`deploy-host.sh` reads these keys from `.env` (template:
`.env.production.example`) and refuses inconsistent values before it
changes anything:

| Key | Meaning |
|---|---|
| `CADDY_MODE` | `public`: Brevity is the only site on the host, Caddy holds 80/443 and obtains certificates for `APP_HOST`. `behind-host`: a web server on the host terminates TLS and proxies to `127.0.0.1:CADDY_PORT` |
| `ACME_EMAIL`, `TLS_MAX` | Public mode: ACME contact; highest TLS version (`tls1.3` by default) |
| `CADDY_PORT` | Behind-host mode: loopback port of the application Caddy (default `8082`) |
| `CADDY_TRUSTED_PROXY` | Behind-host mode: gateway of `brevity-apps`, the address the host web server connects from. The only source whose `X-Forwarded-*` Caddy keeps |
| `BREVITY_APPS_SUBNET` | Fixed subnet of `brevity-apps` (default `172.31.250.0/24`) |
| `BREVITY_BACKEND_SUBNET` | Fixed subnet of `brevity_proxy` (default `172.31.249.0/24`). A database on the host sees Horizon and the scheduler arrive from its gateway, the web role from the gateway of `brevity-apps`: admit both subnets there |
| `TRUSTED_PROXIES` | Must equal `BREVITY_APPS_SUBNET`: the application trusts only its own Caddy |
| `BREVITY_DATABASE` | `external`, `bundled` or `host`; `host` also needs `DATABASE_NETWORK`, the Docker network of the host PostgreSQL |
| `APP_HOST` | Every served name, technical host first. Caddy serves exactly these names; an unknown name gets no certificate |
| `APP_PRIVATE_HOST` | Optional private name of the technical host for a plain-HTTP entrance of the host web server (admin panel, API, Horizon; no short codes). Not in `APP_HOST` |

`APP_TIMEZONE` (default `Europe/Moscow`) is the zone of the application
and of its database session. Eloquent writes timestamps as wall-clock time
of this zone without an offset, and PostgreSQL reads them in the zone of
the session, so the two must match; `config/database.php` takes the
session zone from `APP_TIMEZONE`. The containers of the roles and Redis
run with `TZ=Europe/Moscow`. Changing `APP_TIMEZONE` on an existing
dataset does not move stored instants, but releases before 1.14.0 left
the session at the server zone: see "Upgrading to 1.14.0".

The version shown in the panel and `SENTRY_RELEASE` are baked into the
image. `deploy-host.sh` refuses a `.env` that sets `APP_VERSION` or
`SENTRY_RELEASE`: the roles read `.env` through `env_file`, which would
override the image value.

## Host web server (behind-host)

The host web server terminates TLS for every `APP_HOST` name, sets HSTS
and the HTTP-to-HTTPS redirect, and proxies to the application Caddy.
Example site for a Caddy on the host (`/etc/caddy/sites/brevity.caddy`):

```caddyfile
brevity.example.com, lnk1.example.com {
	tls {
		protocols tls1.2 tls1.3
	}
	header Strict-Transport-Security "max-age=31536000"
	reverse_proxy 127.0.0.1:8082
}

# Optional private entrance for internal services (APP_PRIVATE_HOST):
# plain HTTP, only from the private network, the Host header is kept.
http://brevity.internal {
	@outside not remote_ip 10.0.0.0/24
	respond @outside 403
	reverse_proxy 127.0.0.1:8082
}
```

The global options of the host Caddy keep `protocols h1 h2` and
A service in a container on the same host reaches the private entrance
from the gateway of its own Docker network, not from the private
network. List that network's subnet in `remote_ip` next to the private
network, and only when the subnet is fixed in that service's Compose
file: a subnet Docker assigns can change when the network is recreated.

The global options of the host Caddy keep `protocols h1 h2` and
`ocsp_stapling off`, and its `write_idle` stays above the 60 s read timeout
of the application route. Apply with `caddy validate` and
`systemctl reload caddy`. The application Caddy publishes its port on
`127.0.0.1` only, and trusts `X-Forwarded-*` only from the gateway of
`brevity-apps`.

The host site adds no forwarding headers and no body limit: the
application Caddy sets the limit, and derives `X-Forwarded-Port` from the
scheme the host forwards (`https` and 443 from the TLS sites, `http` and
80 from a plain-HTTP entrance). A host Nginx must pass
`X-Forwarded-Proto $scheme`.

## Moving from the layout before generations

Before generations, production ran web, Horizon and the scheduler in the
project `brevity` (`brevity-web-1` on `127.0.0.1:8081`,
`brevity-horizon-1`, `brevity-scheduler-1`), and the host web server
proxied to port 8081. The move
is one deploy plus a change on the host; HTTP keeps working throughout.

1. Back up the database.
2. In `.env` set `CADDY_MODE=behind-host`, `CADDY_PORT=<a free loopback port>`,
   `BREVITY_APPS_SUBNET=<free /24>`, `TRUSTED_PROXIES=<the same subnet>`,
   `CADDY_TRUSTED_PROXY=<first address of the subnet>`,
   `BREVITY_DATABASE=host` and `DATABASE_NETWORK=<network of the host
   PostgreSQL>`; keep `DB_HOST`. The old web read its configuration at
   start and is not affected.
3. As root, once: `install -d -m 700 -o 65532 -g 65532
   /srv/brevity/caddy/data /srv/brevity/caddy/config`.
4. Deploy the release tag (see "Updating production"). The script
   stops the old Horizon and scheduler (and disables their restart
   policy), migrates, starts generation 1 and Caddy on
   `127.0.0.1:<CADDY_PORT>`.
   The old web keeps serving through port 8081.
5. On the host, point every Brevity site at `127.0.0.1:<CADDY_PORT>`,
   then `caddy validate` and `systemctl reload caddy` (with Nginx on the
   host: change only `proxy_pass`, keep its forwarding headers, then
   `nginx -t` and `systemctl reload nginx`). Check that
   `curl -sI https://<technical-host>/up` returns `X-Brevity-Generation`.
6. `sh deploy-host.sh retire-legacy` removes the old web,
   Horizon and scheduler (and `nginx-proxy` / `acme-companion`, if any).
7. Remove leftover volumes of the old layout (`brevity_nginx_*`) after a
   check.

Until step 6 the way back is: point the host site at 8081 again, then
`docker update --restart=always brevity-horizon-1 brevity-scheduler-1` and
`docker start brevity-horizon-1 brevity-scheduler-1`.

## Deploying your own instance

GitHub Actions publishes `ghcr.io/vaslv/brevity` for `linux/amd64`. The
server needs Docker with Compose v2. In the public mode it also needs free
ports 80/443 and DNS A records of every served name pointing at it; do not
publish AAAA records while Docker networks are IPv4 only, or every IPv6
visitor reaches Caddy from one bridge address.

1. Copy `compose.production.yaml`, `compose.generation.yaml`,
   `compose.db.yaml`, `compose.host.yaml`, `Caddyfile`,
   `deploy-host.sh` and `.env.production.example` of a release tag into a
   dedicated directory. Run `cp .env.production.example .env` and
   `chmod 600 .env`. Preserve the existing `.env` and keys when upgrading.
2. The image becomes available after the first successful **Docker
   image** workflow run. To allow anonymous pulls, the owner must make the
   package Public under GitHub → Packages → package → Package settings →
   Change visibility. For private packages, use
   `docker login ghcr.io -u <github-user>` and enter a classic PAT with
   `read:packages` at the password prompt.
3. Generate two independent secrets for a new installation:

   ```bash
   docker run --rm --entrypoint php ghcr.io/vaslv/brevity:<release> -r 'echo "base64:".base64_encode(random_bytes(32)).PHP_EOL;'
   docker run --rm --entrypoint php ghcr.io/vaslv/brevity:<release> -r 'echo bin2hex(random_bytes(16)).PHP_EOL;'
   ```

   Store the first as `APP_KEY`, the second as `HASHIDS_SALT`. Keep the
   salt unchanged once links exist. Fill `APP_URL=https://<technical-host>`,
   `APP_HOST` (all hostnames, comma-separated), the mode settings above,
   SMTP and `DB_*`. Keep `REDIS_HOST=redis`. GeoIP is optional
   (`GEOIP_LICENSE_KEY`).
4. Choose **one** PostgreSQL setup:
   - **Bundled:** `BREVITY_DATABASE=bundled`, `DB_HOST=pgsql`,
     `DB_PORT=5432`, `DB_DATABASE`, `DB_USERNAME` and a nonempty
     `DB_PASSWORD`. Data persists in `brevity_pgsql19_data`; the port is not
     exposed. Editing `.env` does not change the password of an
     initialized database.
   - **External:** `BREVITY_DATABASE=external` and a reachable `DB_HOST`,
     `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` and, if
     required, `DB_SSLMODE`. The database must exist and the user must
     have migration privileges. `localhost` is the container itself; use
     `host.docker.internal` for PostgreSQL on the Docker host.
5. Prepare the directories once and allow the first migration:

   ```bash
   sudo install -d -m 700 -o 65532 -g 65532 caddy/data caddy/config
   mkdir -p .deploy && chmod 700 .deploy && touch .deploy/database-ready
   ```

   Create `.deploy/database-ready` **only when the database is ready**;
   after a restore, verify the backup first. Without the marker the script
   refuses to run migrations.
6. Deploy and create the first administrator:

   ```bash
   sh deploy-host.sh deploy ghcr.io/vaslv/brevity:<release>
   sh deploy-host.sh artisan make:filament-user
   ```

   Sign in at `https://<technical-host>/login`. Other configured hosts
   serve short links only, not the admin panel, API or Horizon.

## GitHub builds

Workflow `.github/workflows/docker.yml` first runs the checks of
`.github/workflows/ci.yml` (`composer quality:ci`, shellcheck of the deploy
scripts); the image is built only when they pass.

- `pull_request`: validation of the Compose configurations, the
  deployment script test and a build without publishing;
- push to `main`: publishes `sha-<full SHA>` to GHCR (there is no `latest` tag);
- push of a version tag like `1.2.3`: publishes only the release tag,
  without changing `sha-<full SHA>`;
- `workflow_dispatch`: manual run; publishing only for `main` and tags.

It uses the built-in `GITHUB_TOKEN` with `packages: write`; no extra
registry, SSH or database secrets are needed, and it never connects to
the server.

Repository rulesets: `main` cannot be force-pushed or deleted; release tags
(`*.*.*`) cannot be moved or deleted.

Release and SHA tags can be overwritten by a rebuild; `deploy-host.sh`
resolves the tag to a digest at pull time and runs that digest.

## Updating production

GitHub hosts the code and builds the image; it holds no server
credentials and never connects to the server. A new image alone does
not update the server.

Production is updated by hand on the server, as the installation user
`brevity` (a member of the `docker` group), never as root: files written
by root break the next deploy.

1. Copy the deployment files of the release tag into `/srv/brevity`:
   `compose.production.yaml`, `compose.generation.yaml`,
   `compose.db.yaml`, `compose.host.yaml`, `Caddyfile` and
   `deploy-host.sh` (for example
   `git archive <tag> <files> | ssh brevity@<host> tar -x -C /srv/brevity`).
2. Run the deploy detached, so a dropped SSH session does not stop it:
   `sh deploy-host.sh deploy ghcr.io/vaslv/brevity:<tag>` (or
   `ghcr.io/vaslv/brevity@sha256:<digest>`) in `tmux`, with the output in
   a log.

After a check of vulnerabilities or updates, record its date, findings and
decisions in `docs/production-software-versions.md`.

Releases after 1.16.0 name the Compose files `compose*.yaml`. After the
first deploy of such a release, delete the old `docker-compose*.yml` from
`/srv/brevity`: nothing reads them any more.

Never run `docker compose down -v` on the stable project: it deletes the
persistent volumes.

## Manual operations on the server

As the installation user:

```bash
cd /srv/brevity
sh deploy-host.sh status                  # live generation, route, containers
sh deploy-host.sh artisan horizon:status  # php artisan in the live web role
docker compose -p brevity-gen-<N> logs --tail 100 web horizon scheduler
curl -sI https://brevity.example.com/up   # X-Brevity-Generation: <N>
```

Bulk data commands — `ips:prune`, `clicks:prune`,
`clicks:rebuild-counters`, `geo:backfill-coordinates`,
`geo:locate-clicks`, `user-agents:detect-bots` — only report what they
would change; add `--execute` to apply it. `--limit=<N>` bounds the
rows one run changes (all but `clicks:rebuild-counters`, which replaces
the whole table at once). The scheduler runs `ips:prune --execute`.

The application logs to stderr, one JSON object per line
(`LOG_CHANNEL=stderr`, `LOG_STDERR_FORMATTER=Monolog\Formatter\JsonFormatter`).
The same stream also carries plain lines from Octane and Horizon, so
filter with `jq -R`, for example
`docker compose -p brevity-gen-<N> logs --no-log-prefix web | jq -R 'fromjson? | select(.level_name == "ERROR")'`.

`sh deploy-host.sh entrance` applies a changed Caddy service definition
(a new Caddy image digest, ports, limits): it validates the configuration
and recreates Caddy, then recreates a Redis instance whose definition
changed (a deploy reports both). This interrupts the entrance, and Redis,
for a few seconds; run it in a window. A changed `Caddyfile` alone needs no window: every deploy
applies it with a reload. After any change of the `Caddyfile`, the Caddy
service or proxy trust, run `sh tests/caddy-chain.sh` locally.

## Monitoring

Brevity reports to Sentry or a compatible server. Without
`SENTRY_LARAVEL_DSN` nothing is sent; set these keys in `.env`:

| Key | Value |
|---|---|
| `SENTRY_LARAVEL_DSN` | DSN of the Sentry project |
| `SENTRY_ENVIRONMENT` | `production`: name of the environment in Sentry; empty takes `APP_ENV` |
| `SENTRY_TRACES_SAMPLE_RATE`, `SENTRY_PROFILES_SAMPLE_RATE` | `0`: errors and check-ins only, no tracing or profiling |
| `SENTRY_TRACE_QUEUE_ENABLED` | `false` |

What the application sends:

| Signal | Where in Sentry |
|---|---|
| Unhandled errors | Issues |
| A job waits longer than `horizon.waits` of its queue | Issue `LongQueueWait` per queue, tag `alert=queue` |
| New failed jobs in the last hour | Issue `FailedJobsAccumulated`, tag `alert=queue` |
| Queue heartbeats, every 5 minutes | Cron monitors `queue-heartbeat-default`, `queue-heartbeat-callbacks`, `queue-heartbeat-geo` |
| Scheduled tasks | Cron monitors `callbacks-redispatch`, `sanctum-prune-expired`, `ips-prune`, `failed-jobs-check`, `failed-jobs-prune` |

The queue signals come from
[`vaslv/horizon-signals`](https://github.com/vaslv/horizon-signals). It
also removes `failed_jobs` rows older than 14 days, daily at 03:50 in
`APP_TIMEZONE`. A monitor appears in Sentry with its first check-in.

Set up on your side:

- an alert for new and regressed issues;
- an alert for every event with the tag `alert=queue`, at most once an
  hour, so an unresolved queue problem keeps reminding you;
- an alert for missed and failed check-ins of the cron monitors;
- an external uptime check of `https://<technical host>/up`: the
  application cannot report that the whole server is down.

A new queue needs a threshold in `horizon.waits`; a test checks it.

## Upgrading to 1.14.0

Two one-time steps. Both need the application stopped, so do them in one
window, right before deploying 1.14.0.

**`APP_TIMEZONE` must be set.** Its default changed from `UTC` to
`Europe/Moscow`. An installation without the key would switch zones, and
columns without a zone (`users`, `personal_access_tokens`, `failed_jobs`,
`settings`) would be read three hours off: API tokens with an expiry would
expire early. Set `APP_TIMEZONE` to the zone the installation ran in
(`UTC` if the key was missing) before the deploy.

**Timestamps written in the wrong zone.** From 1.7.2 to 1.13.x the
application wrote timestamps in `APP_TIMEZONE`, while the database session
kept the zone of the server. If the two differed (check:
`SELECT reset_val FROM pg_settings WHERE name = 'TimeZone';`), every
timestamp the application wrote from 1.7.2 on is shifted by the difference:
with `APP_TIMEZONE=Europe/Moscow` and a server in UTC it is stored three
hours later than it happened. Columns the database fills by default
(`created_at` of `urls`, `user_agents`, `ip_addresses`, `referrers`,
`services`, `domains`, `geo_locations`) are correct. The application-written
columns are corrected with the application stopped, in one transaction,
from the first row written by 1.7.2 or later (`<since>`, a stored value):

```sql
BEGIN;
UPDATE links SET created_at = (created_at AT TIME ZONE '<server zone>') AT TIME ZONE '<APP_TIMEZONE>' WHERE created_at >= '<since>';
-- the same for links.deleted_at, rules.created_at, clicks.created_at,
-- conditions.created_at, callbacks.created_at, callbacks.last_attempt_at,
-- domain_groups.created_at, domain_groups.updated_at
COMMIT;
```

`links.valid_since` and `links.valid_until` are correct when the API set
them and shifted when the panel did; there is no way to tell which, so
check each such link by hand.

Afterwards do not deploy a release before 1.14.0: it would write shifted
timestamps again.

**The `brevity_proxy` network gets a fixed subnet.** `deploy-host.sh`
creates the network with `BREVITY_BACKEND_SUBNET` when it is missing and
never recreates it: under running generations that would stop Redis. A
network from an earlier release keeps serving, and every deploy reports
its other subnet. A database on the host must admit the new subnet before
the window. In the window, as the installation user:

1. Put Caddy into maintenance (it answers 503): write
   `import brevity_maintenance` into `caddy/conf/upstream.caddy` and run
   `docker exec <caddy container> caddy reload --config /etc/caddy/conf/Caddyfile --adapter caddyfile`.
2. Remove the live generation (Horizon finishes its running jobs):
   `docker compose -p brevity-gen-<N> down --timeout 120`.
3. Remove Redis and the network (the queue stays on the `brevity_redis_data`
   volume): `docker compose -p brevity --env-file .env -f compose.production.yaml rm -sf redis redis-cache`,
   then `docker network rm brevity_proxy`.
4. Correct the timestamps, if needed (above).
5. Copy the files of 1.14.0 and deploy it: the deploy creates the network,
   starts Redis on it, migrates, starts the new generation and switches Caddy from
   maintenance to it.

## Upgrading the bundled PostgreSQL

Applies to `BREVITY_DATABASE=bundled` only. A new PostgreSQL major
cannot read the data of the previous one, so the bundled database keeps
its data on a volume named after the major (`brevity_pgsql19_data` for
PostgreSQL 19; PostgreSQL 17 used `brevity_pgsql_data`) and moves to a new
major by dump and restore. A deploy never recreates a running database:
it keeps the old one and reports the changed definition. In a window, as
the installation user, before copying the files of the new release:

1. Put Caddy into maintenance and remove the live generation (steps 1–2
   of "Upgrading to 1.14.0").
2. Dump the database and remove its container (the old volume stays):

   ```bash
   docker compose -p brevity --env-file .env -f compose.production.yaml -f compose.db.yaml exec -T pgsql sh -c 'pg_dump -Fc -U "$POSTGRES_USER" "$POSTGRES_DB"' > pgsql-before-upgrade.dump
   docker compose -p brevity --env-file .env -f compose.production.yaml -f compose.db.yaml rm -sf pgsql
   ```

3. Copy the files of the new release, start the new database on its
   empty volume and restore the dump into it:

   ```bash
   docker compose -p brevity --env-file .env -f compose.production.yaml -f compose.db.yaml up -d --wait pgsql
   docker compose -p brevity --env-file .env -f compose.production.yaml -f compose.db.yaml exec -T pgsql sh -c 'pg_restore -U "$POSTGRES_USER" -d "$POSTGRES_DB" --no-owner --exit-on-error' < pgsql-before-upgrade.dump
   ```

4. Deploy the release: it migrates, starts the new generation and switches
   Caddy from maintenance to it.

Once the installation works, delete the dump and the old volume
(`docker volume rm brevity_pgsql_data`). If the restore fails, remove the
new container and volume, copy back the files of the previous release
and deploy it: the old volume is untouched.

## Outstanding post-deploy steps (development stages 1–4)

Run **once** on the first deploy of the branches with these stages;
cross them off here afterwards. Migrations apply automatically (scheduler).

**Deploy stages 1–3 in a quiet window.** Reasons (review 2026-07-12):

- The migrations build four indexes on `clicks` with a regular
  (blocking) `CREATE INDEX`. On a table with millions of rows this
  holds up click writes for the duration of the build — redirects do
  not suffer (accounting is asynchronous), but Horizon accumulates a
  backlog. At production scale it makes sense to create them by hand
  in advance with `CREATE INDEX CONCURRENTLY` before `migrate` (the
  migration then completes instantly) — or simply deploy in a
  low-traffic window.
- The stage 3 migration **drops `rules.condition_id`** (moved to the
  `condition_rule` pivot). The old code still expects that column, so
  in the "new schema + not-yet-updated code" window it misroutes
  conditional rules and throws 500s on writes. Keep the
  incompatibility window short: migrations and the code rollout as a
  single deploy, with no long gap in between.
- `clicks:rebuild-counters` takes `ACCESS EXCLUSIVE` on the counters
  for the whole aggregation over `clicks` — during that time redirects
  of links with `max_clicks` stall as well (their `isAlive` reads the
  sum of the counters). Run it in the same window, not under load.

**Stages 1 and 3 (bots + counters)** — strictly in this order, after
the migrations:

```bash
sh deploy-host.sh artisan user-agents:detect-bots --execute
sh deploy-host.sh artisan clicks:rebuild-counters --execute   # only AFTER detect-bots
```

The order is mandatory: `rebuild-counters` takes the bot flag from
`user_agents`, so the flags must be set beforehand. `rebuild-counters`
is idempotent (TRUNCATE + recount) and can be repeated. **Stage 3
changed the bot detection library** (crawler-detect →
device-detector), so `detect-bots` is also mandatory when deploying
stage 3: the verdict for some UAs changes, and the counters must be
rebuilt.

**Stage 2 (lifecycle + API)** — new server `.env` keys (the defaults
are safe, so they need not be set right away):

- `TRACKING_IGNORED_SOURCES=` — office/monitoring IPs and CIDRs,
  comma-separated (empty = track everything);
- `TRACKING_DISABLE_PARAM=` — name of the query parameter that
  disables tracking (empty = off). **This is effectively a secret:**
  knowing the name = bypassing click accounting, the callback, and the
  `max_clicks` limit (a visit with the parameter does not spend the
  link's budget). Pick an unguessable name and rotate it if it leaks;
  do not publish it in partner docs. The parameter is stripped from
  the forwarded `forward_query`, but is visible in the
  browser/history.
- `TRACKING_IP_RETENTION_DAYS=90` — retention period for raw IPs;
- `LINK_DELETE_CONFIRM_THRESHOLD=15` — warning threshold on deletion.

`ips:prune` is included in the scheduler (daily) — on its first run on
an old database it will anonymize all clicks older than the retention
period in a single pass; no special action is required.

**Stage 4 (geolocation) — in the same quiet window as stages 1 and
3.** Contrary to the initial estimate, the migration is NOT instant
(review 2026-07-13, r26): `clicks.geo_location_id` is added nullable
(that part is cheap — metadata only, no rewrite), but the partial
index `WHERE geo_location_id IS NOT NULL` still scans the entire
`clicks` heap (the predicate only filters which tuples end up in the
index — Postgres does not skip pages), and the `restrictOnDelete` FK
is a second full scan (RI_Initial_Check), and both run inside the
migration's transaction under the ACCESS EXCLUSIVE taken by
`ADD COLUMN`. On a table with millions of rows this holds up click
writes for the duration of the two scans. As with stages 1/3: either
deploy in a low-traffic window, or at production scale do it by hand
in advance, before `migrate` — `ADD COLUMN` separately, the FK as
`ADD CONSTRAINT … NOT VALID` + a separate `VALIDATE CONSTRAINT`
(which takes only SHARE UPDATE EXCLUSIVE), and
`CREATE INDEX CONCURRENTLY` (the migration then completes instantly).
After the migration:

- New server `.env` keys (already in `.env.example`; without the key
  geo is simply off and clicks are left without a location — click
  recording does not suffer):
  - `GEOIP_LICENSE_KEY=` — MaxMind license key; empty = database
    download and auto-update are disabled;
  - `GEOIP_DATABASE_PATH=` — path to the `.mmdb` (empty =
    `storage/app/geoip/GeoLite2-City.mmdb`);
  - `GEOIP_MAX_AGE_DAYS=30` — threshold for the traffic-driven
    auto-update.
- Initial database download (after setting the key):

  ```bash
  sh deploy-host.sh artisan geo:download-db
  ```

  The database lives on the shared `geoip_data` named volume (mounted
  into every generation), so a download from the web role is
  immediately visible to the reader in Horizon, where the lookups
  happen, and survives every release. From
  then on the database keeps itself fresh: a click asynchronously
  pings the age check and, when the database is stale, schedules a
  background re-download (no cron needed). A worker that has not yet
  opened the reader picks up the initial install immediately; on a
  **manual re-download over an already open** database the octane
  workers keep reading the old inode until a restart — if an
  immediate swap is needed, run
  `sh deploy-host.sh artisan octane:reload` (geo data
  changes slowly, usually not required).
- Backfilling geolocation for historical clicks — **after** the
  database is installed (without it the command exits immediately
  without scanning anything). Idempotent and resumable, can be run in
  the background in separate passes:

  ```bash
  sh deploy-host.sh artisan geo:locate-clicks --execute
  ```

**`trustProxies`.** The application trusts `X-Forwarded-*` from
`TRUSTED_PROXIES`, and `deploy-host.sh` requires it to equal the
`brevity-apps` subnet, where only its own Caddy sends requests from. The
value is read from the cached configuration (`app.trusted_proxies`); an
empty value trusts no proxy, and `*` stops the application at boot.

Contract changes for integrators: the `is_bot` flag in every callback
(stage 1); paths moved to `/api/v1` with RFC 7807 errors, legacy
`/api/*` is deprecated (stage 2). Notify the partners — see
[03-api.md](./03-api.md).

## Secrets and configs outside git

Server `.env`: `DB_PASSWORD`, `APP_KEY`, `HASHIDS_SALT` (independent
of `APP_KEY` — see [08-decisions.md](./08-decisions.md)), SMTP
credentials. Convention: the keys (not the values) of `.env` /
`.env.example` / `.env.production` are kept in sync;
`.env.production.example` (the public template) follows whenever a new
key is production-relevant.
