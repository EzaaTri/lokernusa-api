#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"

sed -ri "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

mkdir -p storage/app/public storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

php artisan storage:link || true
php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
  echo "Running database migrations..."
  php artisan migrate --force
fi

if [ "${RUN_SEEDER:-false}" = "true" ]; then
  echo "Running database seeders..."
  php artisan db:seed --force
fi

if [ "${QUEUE_CONNECTION:-sync}" = "database" ]; then
  echo "Starting background queue worker..."
  (
    while true; do
      php artisan queue:work --sleep=3 --tries=3 --timeout=30 --max-time=3600
      sleep 2
    done
  ) &
fi

exec apache2-foreground
