# Stage 1: Composer dependencies (no-dev)
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

# Stage 2: Frontend assets (Tailwind v4 + Vite)
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.* ./
COPY resources ./resources
COPY app ./app
COPY public ./public
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# Stage 3: Production Runtime (FrankenPHP + PHP 8.4 Alpine, non-root)
FROM dunglas/frankenphp:1-php8.4-alpine AS runtime

# Add pdo_sqlite only if you intend to test SQLite inside the container.
RUN install-php-extensions pdo_pgsql pgsql intl bcmath exif gd zip opcache \
    && apk add --no-cache libcap \
    && setcap -r /usr/local/bin/frankenphp \
    && apk del libcap

RUN addgroup -g 10001 -S appgroup \
    && adduser -u 10001 -S -G appgroup -h /app appuser

ENV APP_ENV=production \
    APP_DEBUG=false \
    XDG_CONFIG_HOME=/tmp/caddy/config \
    XDG_DATA_HOME=/tmp/caddy/data \
    GOMEMLIMIT=400MiB

WORKDIR /app

COPY docker/php.ini /usr/local/etc/php/conf.d/99-francis.ini
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/entrypoint.sh

COPY --chown=root:appgroup . /app
COPY --from=vendor --chown=root:appgroup /app/vendor /app/vendor
COPY --from=assets --chown=root:appgroup /app/public/build /app/public/build

# Remove build-time docker directory from web app folder
RUN rm -rf /app/docker \
    && rm -f /app/bootstrap/cache/*.php \
    && mkdir -p /app/storage/logs \
                /app/storage/framework/cache/data \
                /app/storage/framework/sessions \
                /app/storage/framework/views \
                /app/storage/app/public \
                /app/storage/app/private \
                /app/bootstrap/cache \
                /tmp/caddy/config \
                /tmp/caddy/data \
    && chown -R appuser:appgroup /app/storage /app/bootstrap/cache /tmp/caddy \
    && chmod -R 775 /app/storage /app/bootstrap/cache /tmp/caddy

# Verify platform requirements against the real PHP 8.4 runtime extensions
COPY --from=composer:2 /usr/bin/composer /tmp/composer
RUN php /tmp/composer check-platform-reqs --no-dev && rm -f /tmp/composer

USER appuser

RUN php artisan package:discover --ansi

EXPOSE 10000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
