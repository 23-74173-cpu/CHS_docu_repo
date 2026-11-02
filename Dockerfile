FROM node:22-bookworm-slim AS frontend

WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts
COPY . .
RUN npm run build

FROM dunglas/frankenphp:php8.5-bookworm AS app

RUN install-php-extensions gd pdo_mysql zip pcntl
# Upload/queue/memory limits aligned with the 20 MB document business limit.
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-uim.ini
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --optimize-autoloader

COPY . .
COPY --from=frontend /app/public/build ./public/build
RUN composer dump-autoload --no-dev --optimize \
    && mkdir -p storage/app/private/documents storage/app/public bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/start-web.sh docker/start-worker.sh docker/start-scheduler.sh /usr/local/bin/
RUN chmod +x /usr/local/bin/start-web.sh /usr/local/bin/start-worker.sh /usr/local/bin/start-scheduler.sh

EXPOSE 8080
CMD ["/usr/local/bin/start-web.sh"]
