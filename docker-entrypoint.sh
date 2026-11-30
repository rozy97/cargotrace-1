#!/usr/bin/env sh
set -e

PORT="${PORT:-8000}"
sed -ri "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Derive the public URL from whichever platform hosting us supplies it
if [ -z "${APP_URL:-}" ]; then
    if [ -n "${RENDER_EXTERNAL_HOSTNAME:-}" ]; then
        export APP_URL="https://${RENDER_EXTERNAL_HOSTNAME}"
    elif [ -n "${RAILWAY_PUBLIC_DOMAIN:-}" ]; then
        export APP_URL="https://${RAILWAY_PUBLIC_DOMAIN}"
    fi
fi

# SQLite runs on the container's ephemeral filesystem; create the file on boot.
# Managed databases (MySQL/Postgres) need no local file.
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-database/database.sqlite}"
    mkdir -p "$(dirname "$DB_FILE")"
    touch "$DB_FILE"
    chown www-data:www-data "$DB_FILE"
    chmod 664 "$DB_FILE"
fi

# Railway exposes MySQL connection parts directly too; use them if DB_URL was
# not resolved (e.g. a mistyped service reference).
if [ "${DB_CONNECTION:-sqlite}" = "mysql" ] && [ -z "${DB_URL:-}" ] && [ -n "${MYSQLHOST:-}" ]; then
    export DB_HOST="${MYSQLHOST}"
    export DB_PORT="${MYSQLPORT:-3306}"
    export DB_DATABASE="${MYSQLDATABASE:-railway}"
    export DB_USERNAME="${MYSQLUSER:-root}"
    export DB_PASSWORD="${MYSQLPASSWORD:-}"
fi

if [ "${DB_CONNECTION:-sqlite}" = "mysql" ] && [ -z "${DB_URL:-}" ] && [ -z "${DB_HOST:-}" ] && [ -z "${MYSQLHOST:-}" ]; then
    echo "ERROR: DB_CONNECTION=mysql but no database variables reached this container." >&2
    echo "Railway: set them on the WEB service, then review and deploy the staged changes." >&2
    exit 1
fi

echo "DB_CONNECTION=${DB_CONNECTION:-sqlite} DB_HOST=${DB_HOST:-unset} DB_URL=${DB_URL:+set}"

php artisan optimize

# The database may still be starting (or waking from sleep) when the app boots.
for attempt in $(seq 1 30); do
    if php artisan migrate --force; then
        break
    fi
    if [ "$attempt" = "30" ]; then
        echo "Database migration failed after 30 attempts" >&2
        exit 1
    fi
    sleep 2
done

if [ "${SEED_DEMO_DATA:-false}" = "true" ]; then
    USER_COUNT=$(php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo \App\Models\User::count();' 2>/dev/null || echo "0")
    if [ "$USER_COUNT" = "0" ]; then
        php artisan db:seed --force
    fi
fi

exec apache2-foreground
