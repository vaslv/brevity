# Pin the base image to the PHP 8.5.14 tag + manifest-list digest for reproducible,
# multi-arch builds (was an untagged `latest`, which could silently change the
# bundled PHP version). Bump the tag and digest together when updating.
# Build the Vite entries (the dashboard's map bundle, app css/js): the
# runtime image must carry public/build — .dockerignore keeps any local build
# out of the context, and the panel dashboard loads a @vite entry at runtime.
# Pinned tag + manifest-list digest, same convention as the base image below.
FROM node:26.14.0-alpine@sha256:454d0b047f8c94058fee4e5c4c05c6ff84eb61989321c334cbb6f343f295a9eb AS assets

WORKDIR /app

COPY package.json package-lock.json ./

RUN npm ci

COPY . .

RUN npm run build

# The runtime base: PHP extensions only. Build tools (Composer, git, unzip) live in the
# vendor stage below and never reach the final image.
FROM dunglas/frankenphp:1.14.2-php8.5.14@sha256:5dfb1f8d72fb9bc7eda424708b2cd75ea5fe8bece3db4da855c1250afd16c08c AS base

WORKDIR /app

RUN apt update \
    && apt upgrade -y \
    && apt-get -y autoremove \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/* /tmp/* /var/tmp/*

# phpredis is pinned: an unpinned name takes the latest stable release at build time, so
# a rebuild would silently move from 6.3.0 to 6.4.0 (2026-12-22).
RUN install-php-extensions \
    bcmath \
    intl \
    opcache \
    pcntl \
    pdo_pgsql \
    redis-6.3.0 \
    zip

FROM base AS vendor

# Pinned tag + manifest-list digest, same convention as the images above.
COPY --from=composer:2.11.3@sha256:5b2137f112f939a92788ceb5e55f54859d9dbf467a44037cf7760bdda949f365 /usr/bin/composer /usr/local/bin/composer

RUN apt update \
    && apt install -y git unzip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Dependencies before the source tree, so that editing application code does not
# re-download all 130-odd packages: this layer's cache key is the two manifests
# alone, and a release that leaves composer.lock untouched reuses it wholesale.
# Anonymous dist downloads are rate-limited per IP by GitHub, and a shared CI
# runner that refetches everything on every tag eventually collects an HTTP 429
# mid-install — so the cheapest fix for a flaky build is to not download at all.
COPY composer.json composer.lock ./

# --no-scripts / --no-autoloader because both need the application code, which
# arrives only in the next layer: post-autoload-dump runs `package:discover` and
# `filament:upgrade`, and the PSR-4 roots point at app/ and database/. The
# autoloader is generated further down instead, once the tree is in place.
#
# The BuildKit cache mount keeps Composer's archive cache on the runner between
# builds (GitHub Actions uses Buildx), so even a lock bump only
# fetches what actually changed. COMPOSER_CACHE_DIR has to be pointed at the
# mount explicitly — the default lives under HOME and would be baked into the
# layer rather than cached outside it.
RUN --mount=type=cache,target=/tmp/composer-cache \
    COMPOSER_CACHE_DIR=/tmp/composer-cache \
    composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress --prefer-dist

COPY . /app

COPY --from=assets /app/public/build /app/public/build

# Deferred from the install above. `dump-autoload` also fires
# post-autoload-dump, so `package:discover` and `filament:upgrade` still run —
# and it needs no network, because vendor/ is already complete. The classmap is
# authoritative: every class exists at build time, so a miss never hits the disk.
RUN composer dump-autoload --no-dev --classmap-authoritative --no-interaction

FROM base

COPY --from=vendor /app /app

# Runs as an unprivileged user (UID 1000). The code stays owned by root; the user
# writes only storage/, bootstrap/cache (`optimize` at start), public/ (the Octane
# worker file and `storage:link`) and the Caddy state of FrankenPHP in /config and
# /data. The base image grants frankenphp a file capability to bind low ports;
# under cap_drop: [ALL] the kernel refuses to exec such a binary, and port 8000
# needs none, so it is removed.
RUN setcap -r /usr/local/bin/frankenphp \
    && groupadd --gid 1000 brevity \
    && useradd --uid 1000 --gid 1000 --no-create-home --home-dir /app --shell /usr/sbin/nologin brevity \
    && chown -R 1000:1000 storage bootstrap/cache public /config /data \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf '%s\n' \
        'expose_php = Off' \
        'opcache.enable = 1' \
        'opcache.memory_consumption = 128' \
        'opcache.max_accelerated_files = 20000' \
        'opcache.validate_timestamps = 0' \
        > "$PHP_INI_DIR/conf.d/zz-brevity.ini"

USER 1000:1000

# The zone of the container itself (logs of the system tools, `date`); the base image ships
# tzdata. The application and its database session take APP_TIMEZONE. A TZ key in the
# server .env overrides it through env_file.
ENV TZ=Europe/Moscow

# The application version, baked into the image. The git tag or commit is the
# source of truth: CI passes it as a build argument (.github/workflows/docker.yml), and
# .dockerignore keeps .git out of the image, so an environment variable is the
# only channel a running container has. The mounted /app/.env cannot override
# it — Laravel's dotenv is immutable and leaves an already-set process
# variable alone — so the version always describes the image, never the run.
# The `dev` default keeps a hand-built image honest instead of blank.
#
# VCS_REF and BUILD_DATE default to EMPTY rather than to a placeholder: only CI
# knows the commit and the build time, and an empty label reads as "not
# supplied", while a made-up one would read as a fact. So a hand-built image
# carries blank `revision` and `created` labels — that is the honest answer.
#
# Deliberately the last layer: a version bump then invalidates nothing above it.
ARG APP_VERSION=dev
ARG VCS_REF=
ARG BUILD_DATE=

# Sentry releases are global to the organization: the project prefix keeps equal
# version numbers of different applications apart (standards 5.4).
ENV APP_VERSION=${APP_VERSION} \
    SENTRY_RELEASE=brevity@${APP_VERSION}

# The static labels mirror composer.json — `description`, `license` and
# `support.source` — so the image and the package cannot end up describing two
# different projects. Update them together.
LABEL org.opencontainers.image.title="Brevity" \
      org.opencontainers.image.description="Self-hosted link shortener with rule-based routing, click analytics, outgoing callbacks and multi-domain support." \
      org.opencontainers.image.source="https://github.com/vaslv/brevity" \
      org.opencontainers.image.licenses="MIT" \
      org.opencontainers.image.version="${APP_VERSION}" \
      org.opencontainers.image.revision="${VCS_REF}" \
      org.opencontainers.image.created="${BUILD_DATE}"
