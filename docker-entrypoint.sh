#!/usr/bin/env sh
set -e

PORT="${PORT:-8000}"
sed -ri "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Render supplies its assigned hostname; use it unless APP_URL was set explicitly
if [ -z "${APP_URL:-}" ] && [ -n "${RENDER_EXTERNAL_HOSTNAME:-}" ]; then
    export APP_URL="https://${RENDER_EXTERNAL_HOSTNAME}"
fi

# SQLite runs on the container's ephemeral filesystem; create the file on boot
DB_FILE="${DB_DATABASE:-database/database.sqlite}"
mkdir -p "$(dirname "$DB_FILE")"
touch "$DB_FILE"
chown www-data:www-data "$DB_FILE"
chmod 664 "$DB_FILE"

php artisan optimize
php artisan migrate --force

if [ "${SEED_DEMO_DATA:-false}" = "true" ]; then
    USER_COUNT=$(php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo \App\Models\User::count();' 2>/dev/null || echo "0")
    if [ "$USER_COUNT" = "0" ]; then
        php artisan db:seed --force
    fi
fi

exec apache2-foreground
