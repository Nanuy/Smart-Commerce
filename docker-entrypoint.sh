#!/bin/bash
set -e

# Render.com menyuntikkan PORT secara dinamis — konfigurasikan Apache
PORT="${PORT:-10000}"
sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Generate APP_KEY jika belum ada
if [ -z "$APP_KEY" ]; then
    echo "Generating APP_KEY..."
    php artisan key:generate --force
fi

# Jalankan migrasi database (TiDB Cloud / MySQL)
echo "Running migrations..."
php artisan migrate --force

# Cache config & route untuk production
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Starting Apache on port ${PORT}..."
exec apache2-foreground
