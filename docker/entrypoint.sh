#!/bin/sh
set -eu
cd /var/www/html
umask 077
mkdir -p /var/lib/library
# A named volume keeps encryption/session signatures stable across container rebuilds.
if [ ! -s /var/lib/library/app-key ]; then
    php -r 'echo "base64:".base64_encode(random_bytes(32)), PHP_EOL;' > /var/lib/library/app-key
fi
printf 'APP_KEY=%s\n' "$(cat /var/lib/library/app-key)" > .env
chown www-data:www-data .env
umask 022
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
php artisan package:discover --ansi
php artisan migrate --force --no-interaction
if [ "${LIBRARY_DEMO:-0}" = 1 ]; then
    php artisan db:seed --class='Database\Seeders\DemoCatalogSeeder' --force --no-interaction
fi
exec docker-php-entrypoint "$@"
