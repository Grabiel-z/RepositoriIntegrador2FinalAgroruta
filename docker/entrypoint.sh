#!/bin/sh
set -e

# Ensure storage and bootstrap/cache directories exist
mkdir -p /app/storage/framework/cache/data \
         /app/storage/framework/sessions \
         /app/storage/framework/views \
         /app/storage/logs \
         /app/storage/app/public \
         /app/bootstrap/cache

# Fix directory permissions for the web server
chmod -R 775 /app/storage /app/bootstrap/cache

# If .env does not exist, copy from .env.example
if [ ! -f /app/.env ]; then
    echo "==> Creating .env from .env.example..."
    cp /app/.env.example /app/.env
fi

# Ensure composer dependencies are installed if vendor is missing or incomplete
if [ ! -d /app/vendor ] || [ ! -f /app/vendor/autoload.php ]; then
    echo "==> Installing Composer dependencies inside container..."
    composer install --no-interaction --prefer-dist --optimize-autoloader
fi

# If APP_KEY is missing or empty, generate it
if ! grep -q "^APP_KEY=base64:" /app/.env; then
    echo "==> Generating Application Key..."
    php artisan key:generate --force
fi

# Ensure storage symlink exists
php artisan wayfinder:generate --with-form --no-interaction

if [ ! -L /app/public/storage ]; then
    php artisan storage:link --force 2>/dev/null || true
fi

# Clear any stale cached configuration in dev
php artisan config:clear 2>/dev/null || true
php artisan route:clear 2>/dev/null || true
php artisan view:clear 2>/dev/null || true

echo "==> AgroRuta FrankenPHP + Octane is ready."
exec "$@"
