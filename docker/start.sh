#!/bin/sh
set -e

if [ ! -f database/database.sqlite ]; then
    touch database/database.sqlite
fi

if [ ! -f .env ]; then
    printf 'APP_KEY=\n' > .env
fi

if [ -z "$APP_KEY" ]; then
    php artisan key:generate --force
fi

if [ "$DB_CONNECTION" = "mysql" ]; then
    echo "Waiting for MySQL at ${DB_HOST}:${DB_PORT:-3306}..."
    for i in $(seq 1 30); do
        php -r '
            try {
                new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT") ?: 3306), getenv("DB_USERNAME"), getenv("DB_PASSWORD"));
                exit(0);
            } catch (Throwable $e) {
                exit(1);
            }
        ' && break
        sleep 2
    done
fi

php artisan migrate --force
php artisan storage:link || true
php artisan config:cache
php artisan route:cache

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
