#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"

# Configure Apache to listen on Render's assigned PORT
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p database storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
touch database/database.sqlite

chown -R www-data:www-data storage bootstrap/cache database
chmod -R 775 storage bootstrap/cache database

php artisan config:clear
php artisan migrate --force
php artisan db:seed --force

# Import default customer dataset on first boot when customers table is empty
CUSTOMER_COUNT="$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo \App\Models\Customer::count();" 2>/dev/null || echo "0")"
if [ "${CUSTOMER_COUNT}" = "0" ]; then
    CSV_PATH="${SPK_DEFAULT_CSV:-Asets/Customer_50_Variatif.csv}"
    if [ -f "${CSV_PATH}" ]; then
        echo "Importing initial customer dataset from ${CSV_PATH}..."
        php artisan spk:import-csv "${CSV_PATH}" --replace
    fi
fi

chown -R www-data:www-data database storage bootstrap/cache

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
