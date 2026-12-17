FROM php:8.4-apache-bookworm AS php

RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev libonig-dev libpq-dev libsqlite3-dev libzip-dev unzip \
    && docker-php-ext-install -j2 bcmath intl mbstring opcache pdo_pgsql pdo_sqlite zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

FROM php AS dependencies
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-progress --no-interaction --prefer-dist --no-scripts

FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
COPY --from=dependencies /var/www/html/vendor ./vendor
RUN npm run build

FROM php AS runtime
ARG HIJAUKU_REVISION=development
# Public build identity, independent of mutable image tags and runtime configuration.
RUN case "$HIJAUKU_REVISION" in development) ;; *) printf '%s\n' "$HIJAUKU_REVISION" | grep -Eq '^[0-9a-f]{40}$' || exit 1;; esac \
    && printf 'Header always set X-Hijauku-Revision "%s"\n' "$HIJAUKU_REVISION" > /etc/apache2/conf-available/hijauku-revision.conf \
    && a2enconf hijauku-revision
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY . .
COPY --from=dependencies /var/www/html/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
COPY deploy/apache.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/php.ini /usr/local/etc/php/conf.d/hijauku.ini
COPY --chmod=755 deploy/start.sh /usr/local/bin/hijauku-start

RUN mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer dump-autoload --no-dev --optimize --no-scripts --no-interaction \
    && php artisan package:discover --no-interaction \
    && php artisan filament:assets --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache \
    && rm /usr/local/bin/composer

CMD ["hijauku-start"]
