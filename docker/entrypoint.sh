#!/bin/sh
set -e

# Generate a throwaway key if none was provided (fine for a demo, set APP_KEY in real deployments).
if [ -z "$APP_KEY" ]; then
    export APP_KEY="$(php artisan key:generate --show)"
fi

php artisan config:cache
php artisan migrate --force

if [ "$SEED_DEMO_DATA" = "true" ]; then
    php artisan db:seed --force
fi

exec "$@"
