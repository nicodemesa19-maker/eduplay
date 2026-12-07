#!/bin/bash
set -e

cd /var/www/html

# Wait a moment for any services
sleep 2

# Run migrations
php artisan migrate --force --no-interaction

# Seed games if needed
php artisan db:seed --class=GamesTableSeeder --force --no-interaction || true

# Storage symlink (needs to exist at runtime)
php artisan storage:link || true

# Cache configuration for better performance
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Start Apache
exec apache2-foreground