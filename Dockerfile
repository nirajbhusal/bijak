# Bijak in one container: PHP application server (FrankenPHP) with built assets.
# Every stage starts from a ready-made image, so the build needs only Composer and npm downloads.

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs --no-interaction
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY --from=vendor /app ./
RUN npm run build

# Ships with FrankenPHP, the PostgreSQL driver and OPcache; listens on 8080 as an unprivileged user.
FROM serversideup/php:8.3-frankenphp
# The PDF export (mPDF) needs the GD extension.
USER root
RUN install-php-extensions gd
USER www-data
COPY --chown=www-data:www-data --from=vendor /app /var/www/html
COPY --chown=www-data:www-data --from=assets /app/public/build /var/www/html/public/build
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/bijak-entrypoint
RUN rm -f bootstrap/cache/*.php && mkdir -p storage/app
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr PHP_OPCACHE_ENABLE=1
VOLUME /var/www/html/storage/app
EXPOSE 8080
ENTRYPOINT ["bijak-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile", "--adapter", "caddyfile"]
