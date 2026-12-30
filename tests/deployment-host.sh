#!/bin/sh
# Release orchestration of deploy-host.sh with isolated command doubles: no Docker needed.
# The curl double answers like the application Caddy: with the generation named in the
# upstream file, so a probe proves which route is live.
set -eu
root=$(CDPATH='' cd -- "$(dirname "$0")/.." && pwd)
directory=$(mktemp -d)
cleanup() {
    result=$?
    if test "$result" -ne 0; then
        cat "$directory/output" "$TEST_LOG" >&2 || true
    fi
    rm -rf "$directory"
}
trap cleanup EXIT
app="$directory/app"
mkdir "$directory/bin" "$directory/state" "$app"
cp "$root/deploy-host.sh" "$root/Caddyfile" "$app/"
export TEST_LOG="$directory/commands" TEST_STATE="$directory/state" TEST_APP="$app"
export TEST_DIGEST="ghcr.io/vaslv/brevity@sha256:aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa"
export PATH="$directory/bin:$PATH"
: > "$TEST_LOG"
: > "$directory/output"

cat > "$directory/bin/docker" <<'SH'
#!/bin/sh
printf '%s\n' "docker $*" >> "$TEST_LOG"
args="$*"
fails() { test "${1:-0}" = 0 || exit 1; }
case "$*" in
    pull*) fails "${TEST_PULL_FAIL:-0}" ;;
    'image inspect --format {{.Config.User}}'*) printf '%s\n' "${TEST_IMAGE_USER-1000:1000}" ;;
    'image inspect --format {{json .Metadata.LastTagTime}} '*) sed -n "s/^[^ ]* ${args##* } \(.*\)/\"\1\"/p" "$TEST_STATE/images" ;;
    'image ls'*)
        test "${TEST_IMAGES_FAIL:-0}" = 0 || exit 1
        # REPOSITORY@DIGEST ID TIME per line; only the asked repository, as Docker does.
        if test -f "$TEST_STATE/images"; then
            sed -n "s#^\(${args##* }@[^ ]* [^ ]*\) .*#\1#p" "$TEST_STATE/images"
        fi ;;
    'image rm'*)
        fails "${TEST_IMAGE_RM_FAIL:-0}"
        sed "/^[^ ]* ${args##* } /d" "$TEST_STATE/images" > "$TEST_STATE/images.next"
        mv "$TEST_STATE/images.next" "$TEST_STATE/images" ;;
    'image inspect'*) printf '%s\n' "$TEST_DIGEST" ;;
    *'config --hash'*) printf '%s\n' 'caddy-behind-host hash-1' ;;
    *'up -d --wait --wait-timeout 300 caddy-behind-host') touch "$TEST_STATE/caddy" ;;
    *' run --rm --no-deps -T --name brevity-migrate-'*) fails "${TEST_MIGRATE_FAIL:-0}" ;;
    *'up -d --no-deps --wait --wait-timeout 300 web') fails "${TEST_WEB_FAIL:-0}" ;;
    *'up -d --no-deps --wait --wait-timeout 300 scheduler horizon') fails "${TEST_WORKERS_FAIL:-0}" ;;
    'ps -q'*service=caddy-behind-host*) if test -f "$TEST_STATE/caddy"; then echo caddy-1; fi ;;
    'ps -q'*project=brevity\ *service=scheduler*|'ps -q'*project=brevity\ *service=horizon*)
        if test "${TEST_LEGACY:-0}" = 1; then echo "legacy-${args##*service=}"; fi ;;
    'ps -q'*project=brevity\ *service=web*) if test "${TEST_LEGACY:-0}" = 1; then echo legacy-web; fi ;;
    'ps -q'*project=brevity-gen-*service=scheduler*|'ps -q'*project=brevity-gen-*service=horizon*)
        project=${args#*project=}; project=${project%% *}; echo "$project-${args##*service=}" ;;
    'inspect --format'*config-hash*) echo hash-1 ;;
    *'.Subnet}}'*brevity_proxy)
        test "${TEST_BACKEND_SUBNET:-}" != none || exit 1
        echo "${TEST_BACKEND_SUBNET:-172.31.249.0/24}" ;;
    *'.Subnet}}'*) echo '172.31.250.0/24' ;;
    *'.Gateway}}'*) echo '172.31.250.1' ;;
    'exec caddy-1 curl'*'/reverse_proxy/upstreams') echo '[{"address":"brevity-web-1:8000","num_requests":0,"fails":0}]' ;;
    'exec caddy-1 curl'*'-D -'*)
        # Answers like Caddy: with the generation named in the route file.
        set -- $(cat "$TEST_APP/caddy/conf/upstream.caddy")
        code=200
        if test "${TEST_PROBE_FAIL:-0}" = 1; then code=502; fi
        printf 'HTTP/1.1 %s\r\nx-brevity-generation: %s\r\n\r\n%s' "$code" "${4:-}" "$code" ;;
    'port caddy-1 8080/tcp') echo "${TEST_PUBLISHED:-127.0.0.1:8082}" ;;
    'exec caddy-1 curl'*) fails "${TEST_HEALTH_FAIL:-0}" ;;
    'exec caddy-1 caddy reload'*) fails "${TEST_RELOAD_FAIL:-0}" ;;
esac
exit 0
SH
# The host may have no curl: the release must not call it.
cat > "$directory/bin/curl" <<'SH'
#!/bin/sh
printf '%s\n' "host curl $*" >> "$TEST_LOG"
exit 1
SH
cat > "$directory/bin/flock" <<'SH'
#!/bin/sh
test "${TEST_LOCK_FAIL:-0}" = 0
SH
cat > "$directory/bin/sleep" <<'SH'
#!/bin/sh
exit 0
SH
# caddy/data and caddy/config belong to Caddy's UID on a server; a test user cannot chown.
cat > "$directory/bin/ls" <<'SH'
#!/bin/sh
echo "drwx------ 2 65532 65532 64 Jan 1 00:00 $3"
SH
chmod +x "$directory/bin/"*

deploy() { sh "$app/deploy-host.sh" deploy "${1:-ghcr.io/vaslv/brevity:1.12.0}" > "$directory/output" 2>&1; }
expect_failure() {
    if deploy "$@"; then
        echo 'Expected deployment to fail.' >&2
        exit 1
    fi
}
expect_log() {
    grep -Fq -- "$1" "$TEST_LOG" || { echo "Expected command: $1" >&2; exit 1; }
}
refuse_log() {
    if grep -Fq -- "$1" "$TEST_LOG"; then echo "Unexpected command: $1" >&2; exit 1; fi
}
route() { cat "$app/caddy/conf/upstream.caddy"; }
active() { sed -n 's/^GENERATION=//p' "$app/.deploy/active.env"; }

# Refused before any Docker call.
expect_failure 'not-an-image'
expect_failure
test ! -s "$TEST_LOG"
cat > "$app/.env" <<'ENV'
APP_HOST=brevity.example.com,lnk1.example.com
CADDY_MODE=behind-host
CADDY_PORT=8082
CADDY_TRUSTED_PROXY=172.31.250.1
TRUSTED_PROXIES=10.0.0.0/8
ENV
expect_failure
grep -q 'TRUSTED_PROXIES=172.31.250.0/24' "$directory/output"
sed -i.bak 's#^TRUSTED_PROXIES=.*#TRUSTED_PROXIES=172.31.250.0/24#' "$app/.env"
# The env_file of the roles would override the version baked into the image.
cp "$app/.env" "$directory/env.clean"
for line in 'APP_VERSION=1.0.0' 'export SENTRY_RELEASE=abc' '  APP_VERSION = 1' 'SENTRY_RELEASE' \
    'APP_VERSION: 1' "$(printf '\357\273\277')APP_VERSION=1"; do
    { cat "$directory/env.clean"; printf '%s\n' "$line"; } > "$app/.env"
    expect_failure
    grep -Eq 'Remove (APP_VERSION|SENTRY_RELEASE) from .env' "$directory/output" ||
        { echo "Expected a refusal for: $line" >&2; exit 1; }
done
# Similar names and comments pass this check.
{ cat "$directory/env.clean"; printf '%s\n' '# APP_VERSION=1.0.0' 'APP_VERSION_NOTE=x' 'SENTRY_RELEASE_HEALTH=true'; } > "$app/.env"
expect_failure
if grep -q 'Remove' "$directory/output"; then echo 'Refused a similar key name or a comment.' >&2; exit 1; fi
cp "$directory/env.clean" "$app/.env"
test ! -s "$TEST_LOG"
expect_failure
grep -q 'Database is not ready' "$directory/output"
mkdir -p "$app/.deploy" "$app/caddy/data" "$app/caddy/config"
touch "$app/.deploy/database-ready"
(export TEST_LOCK_FAIL=1; expect_failure)
test ! -s "$TEST_LOG"
(export TEST_PULL_FAIL=1; expect_failure)
refuse_log 'docker stop'
refuse_log 'compose'

# Caddy published on another address than the loopback port is refused before anything stops.
: > "$TEST_LOG"
touch "$TEST_STATE/caddy"
(export TEST_PUBLISHED=0.0.0.0:8082; expect_failure)
grep -q 'Caddy must publish only 127.0.0.1:8082' "$directory/output"
refuse_log 'docker stop'
rm -f "$TEST_STATE/caddy"

# First release on the layout before generations: its web keeps serving the host web server
# until the operator moves it to Caddy; its background roles stop before the migration.
: > "$TEST_LOG"
(export TEST_LEGACY=1; deploy)
test "$(route)" = 'import brevity_generation brevity-web-1:8000 1'
test "$(active)" = 1
grep -q "^IMAGE=$TEST_DIGEST$" "$app/.deploy/active.env"
expect_log 'docker update --restart=no legacy-scheduler'
expect_log 'docker stop --time 120 legacy-horizon'
expect_log 'up -d --no-recreate --wait --wait-timeout 300 redis redis-cache'
# The unprivileged image gets the shared GeoIP volume after the old roles stop.
expect_log "docker run --rm --network none --user 0:0 --entrypoint chown -v brevity_geoip_data:/geoip $TEST_DIGEST -R 1000:1000 /geoip"
test "$(grep -n 'entrypoint chown' "$TEST_LOG" | cut -d: -f1)" -gt "$(grep -n 'docker stop --time 120 legacy-horizon' "$TEST_LOG" | cut -d: -f1)"
expect_log 'http://127.0.0.1:8080/login'
refuse_log 'host curl'
refuse_log 'down'
refuse_log 'legacy-web'
grep -q 'retire-legacy' "$directory/output"
test "$(cat "$app/caddy/conf/Caddyfile")" = "$(cat "$app/Caddyfile")"

# A failed migration keeps the route and restarts the stopped roles of the live generation.
: > "$TEST_LOG"
# shellcheck disable=SC2030 # the subshell scopes the fake failure to this one deploy
(export TEST_MIGRATE_FAIL=1; expect_failure)
test "$(route)" = 'import brevity_generation brevity-web-1:8000 1'
test "$(active)" = 1
expect_log 'docker stop --time 120 brevity-gen-1-scheduler'
expect_log 'docker start brevity-gen-1-scheduler'
expect_log 'docker start brevity-gen-1-horizon'
expect_log 'compose -p brevity-gen-2 down'
refuse_log 'up -d --no-deps --wait --wait-timeout 300 web'

# A failed probe after the switch puts the previous route back.
: > "$TEST_LOG"
(export TEST_PROBE_FAIL=1; expect_failure)
test "$(route)" = 'import brevity_generation brevity-web-1:8000 1'
test "$(active)" = 1
expect_log 'compose -p brevity-gen-3 down'
expect_log 'docker start brevity-gen-1-horizon'
refuse_log 'scheduler horizon'

# A rejected reload restores the route file Caddy still serves.
: > "$TEST_LOG"
(export TEST_RELOAD_FAIL=1; expect_failure)
test "$(route)" = 'import brevity_generation brevity-web-1:8000 1'
expect_log 'compose -p brevity-gen-4 down'

# Caddy cannot reach the new web: no switch at all.
: > "$TEST_LOG"
(export TEST_HEALTH_FAIL=1; expect_failure)
test "$(route)" = 'import brevity_generation brevity-web-1:8000 1'
refuse_log 'caddy reload'

# A corrupt route file is refused before anything stops.
cp "$app/caddy/conf/upstream.caddy" "$directory/route"
printf 'reverse_proxy example.com\n' > "$app/caddy/conf/upstream.caddy"
: > "$TEST_LOG"
expect_failure
refuse_log 'docker stop'
refuse_log 'caddy reload'
cp "$directory/route" "$app/caddy/conf/upstream.caddy"

# A successful release switches, starts the new background roles, drains and removes the old.
: > "$TEST_LOG"
deploy
test "$(route)" = 'import brevity_generation brevity-web-6:8000 6'
test "$(active)" = 6
grep -q '^GENERATION=1$' "$app/.deploy/previous.env"
expect_log 'up -d --no-deps --wait --wait-timeout 300 scheduler horizon'
expect_log '/reverse_proxy/upstreams'
expect_log 'compose -p brevity-gen-1 down'
refuse_log 'compose -p brevity-gen-6 down'
if grep -Eq 'nginx-proxy|acme-companion|pgsql|force-recreate' "$TEST_LOG"; then
    echo 'A release touched the entrance or infrastructure.' >&2
    exit 1
fi
# A release never recreates a running Redis.
refuse_log 'up -d --wait --wait-timeout 300 redis'

# A root image (a rollback to a release before the unprivileged one) leaves the volume alone.
: > "$TEST_LOG"
(export TEST_IMAGE_USER=''; deploy)
test "$(active)" = 7
refuse_log 'entrypoint chown'
# A backend network from before the fixed subnet keeps serving: the release reports it and
# never recreates it. A missing one is created with the fixed subnet before Redis starts.
: > "$TEST_LOG"
# shellcheck disable=SC2030 # the subshell scopes the fake subnet to this one deploy
(export TEST_BACKEND_SUBNET=172.19.0.0/16; deploy)
grep -q 'brevity_proxy network uses 172.19.0.0/16, not BREVITY_BACKEND_SUBNET=172.31.249.0/24' "$directory/output"
refuse_log 'network create'
refuse_log 'network rm'
: > "$TEST_LOG"
# shellcheck disable=SC2031 # the subshell scopes the fake subnet to this one deploy
(export TEST_BACKEND_SUBNET=none; deploy)
expect_log 'docker network create --driver bridge --subnet 172.31.249.0/24 brevity_proxy'
test "$(grep -n 'network create' "$TEST_LOG" | cut -d: -f1)" -lt "$(grep -n 'redis redis-cache' "$TEST_LOG" | cut -d: -f1)"

# Old images: the live one and up to five previous releases replaced within 14 days stay; two
# previous stay at any time. The order is that of the releases.
days_ago() {
    seconds=$(($(date +%s) - $1 * 86400))
    date -u -d "@$seconds" +%Y-%m-%dT%H:%M:%S 2>/dev/null || date -u -r "$seconds" +%Y-%m-%dT%H:%M:%S
}
repository=ghcr.io/vaslv/brevity
releases="$app/.deploy/releases"
# image NAME DAYS [REPOSITORY]: an image on the host, downloaded DAYS ago.
image() { printf '%s@sha256:%s id-%s %sZ\n' "${3:-$repository}" "$1" "$1" "$(days_ago "$2")" >> "$TEST_STATE/images"; }
# released NAME DAYS [REPOSITORY]: the same image, released DAYS ago. The newest comes first.
released() {
    image "$@"
    printf '%s %s@sha256:%s\n' "$(days_ago "$2")" "${3:-$repository}" "$1" >> "$releases"
}
# host PREVIOUS: only the image of the next release, and PREVIOUS serves until it.
host() {
    rm -f "$releases"
    printf '%s id-live %sZ\n' "$TEST_DIGEST" "$(days_ago 0)" > "$TEST_STATE/images"
    printf 'GENERATION=1\nIMAGE=%s@sha256:%s\n' "${2:-$repository}" "$1" > "$app/.deploy/active.env"
    : > "$TEST_LOG"
}
expect_removed() {
    removed=$(sed -n 's/^docker image rm id-//p' "$TEST_LOG" | sort | tr '\n' ' ')
    test "$removed" = "$1" || { echo "Expected to remove '$1', removed '$removed'." >&2; exit 1; }
}
expect_releases() {
    listed=$(sed 's/.*@sha256://; s/^a\{32,\}$/live/' "$releases" | tr '\n' ' ')
    test "$listed" = "$1" || { echo "Expected releases '$1', found '$listed'." >&2; exit 1; }
}

# The count: five previous stay, the rest goes after the old generation is gone.
host b
for release in 'b 1' 'c 2' 'd 3' 'e 4' 'f 5' 'g 6' 'h 7'; do released "${release% *}" "${release#* }"; done
deploy
expect_removed 'g h '
expect_releases 'live b c d e f '
test "$(grep -n 'image rm' "$TEST_LOG" | head -n 1 | cut -d: -f1)" -gt "$(grep -n 'brevity-gen-1 down' "$TEST_LOG" | cut -d: -f1)"

# The time counts from the replacement: d served from day 60 to day 10 and stays, e was replaced
# 60 days ago and goes.
host b
for release in 'b 1' 'c 10' 'd 60' 'e 61'; do released "${release% *}" "${release#* }"; done
deploy
expect_removed 'e '
expect_releases 'live b c d '

# Two previous releases stay however long ago they were replaced.
host b
for release in 'b 30' 'c 40' 'd 50'; do released "${release% *}" "${release#* }"; done
deploy
expect_removed 'd '

# A rollback is a new release: the image moves to the top and is not listed twice.
host b
released b 1
printf '%s %s\n' "$(days_ago 2)" "$TEST_DIGEST" >> "$releases"
released c 3
deploy
expect_removed ''
expect_releases 'live b c '

# The first release with this file takes the order of the downloads.
host b
for release in 'e 50' 'b 40' 'c 20' 'd 30'; do image "${release% *}" "${release#* }"; done
deploy
expect_removed 'd e '
expect_releases 'live b c '

# An image of a failed release goes, one removed by hand takes no place, another project stays.
host b
image failed 1
image other 90 ghcr.io/vaslv/other
released b 1
printf '%s %s@sha256:gone\n' "$(days_ago 2)" "$repository" >> "$releases"
for release in 'c 3' 'd 4' 'e 5' 'f 6'; do released "${release% *}" "${release#* }"; done
deploy
expect_removed 'failed '
expect_releases 'live b c d e f '

# After a move of the registry the old repository is cleaned by the same rule.
host b ghcr.io/old/brevity
for release in 'b 30' 'c 40' 'd 50'; do released "${release% *}" "${release#* }" ghcr.io/old/brevity; done
deploy
expect_removed 'd '

# A failed cleanup leaves the release live and is retried; a failed release removes nothing.
host b
for release in 'b 30' 'c 40' 'd 50'; do released "${release% *}" "${release#* }"; done
(export TEST_IMAGE_RM_FAIL=1; deploy)
grep -q 'Could not remove old images' "$directory/output"
expect_releases 'live b c d '
: > "$TEST_LOG"
deploy
expect_removed 'd '
host b
for release in 'b 30' 'c 40' 'd 50'; do released "${release% *}" "${release#* }"; done
(export TEST_IMAGES_FAIL=1; deploy)
grep -q 'Could not remove old images' "$directory/output"
expect_removed ''
# shellcheck disable=SC2031 # the subshell scopes the fake failure to this one deploy
(export TEST_MIGRATE_FAIL=1; expect_failure)
expect_removed ''
# A list without the live image removes nothing.
sed '/ id-live /d' "$TEST_STATE/images" > "$TEST_STATE/images.next"
mv "$TEST_STATE/images.next" "$TEST_STATE/images"
deploy
expect_removed ''
expect_releases 'live b c d '

echo 'Host deployment: refusals, legacy layout, migration, probe, reload and health failures, a full switch, the backend network and the image cleanup passed.'
