FROM dunglas/frankenphp:php8.4-bookworm AS base

WORKDIR /app

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-agroruta.ini

# Install system dependencies and PHP extensions required by Laravel, MySQL & Octane
RUN install-php-extensions \
    pdo_mysql \
    bcmath \
    pcntl \
    intl \
    zip \
    opcache \
    redis \
    gd \
    exif

# Install Composer from official image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Install Linux utilities for watch/dev mode
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    curl \
    ca-certificates \
    procps \
    && rm -rf /var/lib/apt/lists/*

# Environment variables
ENV SERVER_NAME=":8000"
ENV OCTANE_SERVER="frankenphp"
ENV COMPOSER_ALLOW_SUPERUSER=1

# Copy entrypoint script
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Copy application files
COPY . /app

# Ensure storage and bootstrap/cache permissions
RUN mkdir -p /app/storage /app/bootstrap/cache \
    && chmod -R 775 /app/storage /app/bootstrap/cache

# Expose ports: 8000 (app), 2019 (admin/metrics)
EXPOSE 8000 2019

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

CMD ["php", "artisan", "octane:start", "--server=frankenphp", "--host=0.0.0.0", "--port=8000", "--admin-port=2019", "--watch"]

# The optional Compose test runner contains every runtime used by the demo.
FROM base AS monitoring-tests

COPY --from=node:22-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22-bookworm-slim /usr/local/lib/node_modules/corepack /usr/local/lib/node_modules/corepack
RUN ln -s ../lib/node_modules/corepack/dist/corepack.js /usr/local/bin/corepack \
    && corepack enable && corepack prepare pnpm@12.9.1 --activate
COPY --from=grafana/k6:latest@sha256:3e4186aea62e11a45560bfc51e19eeafe82fc07ce069c78aff44b7ff893d9a5e /usr/bin/k6 /usr/local/bin/k6
COPY --from=prom/prometheus:v3.15.1@sha256:fa3302279710be2f21a8301ec17a8b4f2301fd829bd113839b3b6b02b6f191a2 /bin/promtool /usr/local/bin/promtool
RUN apt-get update && apt-get install -y --no-install-recommends python3 \
    && rm -rf /var/lib/apt/lists/*

# Keep the normal application image as the default build target.
FROM base AS app
