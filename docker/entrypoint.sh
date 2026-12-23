#!/bin/sh
set -e
cd /var/www/html

# Keep one application key for the life of the install, stored on the data volume.
if [ -z "$APP_KEY" ]; then
    if [ ! -s storage/app/app.key ]; then
        mkdir -p storage/app
        php -r 'echo "base64:".base64_encode(random_bytes(32));' > storage/app/app.key
    fi
    APP_KEY="$(cat storage/app/app.key)"
    export APP_KEY
fi

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
php artisan package:discover --ansi

echo "Waiting for the database..."
tries=0
until php artisan migrate --force; do
    tries=$((tries + 1))
    if [ "$tries" -ge 30 ]; then
        echo "The database did not become ready." >&2
        exit 1
    fi
    sleep 2
done

# A demo install loads its sample data on first start; a normal install shows the setup screen.
if [ "$APP_DEMO" = "true" ]; then
    php artisan bijak:demo || true
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

# Sends queued bills to the IRD and, on a demo install, resets the data every night.
php artisan schedule:work &

exec docker-php-serversideup-entrypoint "$@"
