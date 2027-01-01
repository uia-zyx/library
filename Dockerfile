# The historical Composer lock only supports this PHP line. Local demo only;
# migrating the framework/dependency stack is required before public hosting.
FROM node:20-bullseye-slim AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY resources ./resources
COPY webpack.mix.js ./webpack.mix.js
COPY public ./public
RUN npm run production

FROM composer:2.2.26 AS composer-bin
FROM php:7.4.33-apache-bullseye
ENV COMPOSER_ALLOW_SUPERUSER=1
# The base image already contains the CA bundle; Composer can extract dist ZIPs
# using the native ZipArchive extension below. Do not fetch redundant packages.
RUN test -s /etc/ssl/certs/ca-certificates.crt \
 && apt-get -o Acquire::Retries=3 update \
 && apt-get -o Acquire::Retries=3 install -y --no-install-recommends libzip-dev \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql zip \
 && php -r 'foreach (["pdo_mysql", "mbstring", "dom", "xml", "zip", "curl", "fileinfo"] as $ext) { if (!extension_loaded($ext)) { fwrite(STDERR, "Missing PHP extension: $ext\n"); exit(1); } }' \
 && a2enmod rewrite headers \
 && rm -rf /var/lib/apt/lists/*
COPY --from=composer-bin /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --prefer-dist --no-dev --no-interaction --no-progress --no-scripts --optimize-autoloader \
 && composer check-platform-reqs --no-dev
COPY . .
COPY --from=frontend /app/public /var/www/html/public
RUN composer dump-autoload --no-dev --no-scripts --optimize \
 && mkdir -p storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache /var/lib/library \
 && chown -R www-data:www-data storage bootstrap/cache \
 && chmod 0755 docker/entrypoint.sh
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/library.ini /usr/local/etc/php/conf.d/library.ini
ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]
CMD ["apache2-foreground"]
