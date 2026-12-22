#!/bin/sh
set -e

mkdir -p var/uploads/attachments var/uploads/avatars var/cache var/log
chown -R www-data:www-data var

if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
fi

if [ -n "${DATABASE_URL:-}" ]; then
    echo "Waiting for database..."
    until php bin/console dbal:run-sql "SELECT 1" --quiet >/dev/null 2>&1; do
        sleep 2
    done

    php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

    if [ "${APP_ENV:-dev}" = "dev" ] && [ "${LOAD_FIXTURES:-0}" = "1" ]; then
        php bin/console doctrine:fixtures:load --no-interaction || true
    fi
fi

if [ ! -f public/assets/manifest.json ]; then
    php bin/console importmap:install --no-interaction || true
    php bin/console asset-map:compile || true
fi

chown -R www-data:www-data var

exec "$@"
