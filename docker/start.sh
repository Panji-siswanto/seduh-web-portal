#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-8080}"

sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/\${PORT}/${PORT}/g" /etc/apache2/sites-available/000-default.conf

mkdir -p \
    storage/framework/sessions \
    storage/framework/views \
    storage/framework/cache/data \
    storage/logs \
    storage/app/public \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

php artisan storage:link --force || true

if [[ -n "${DB_URL:-}" || -n "${DB_HOST:-}" ]]; then
    echo "Waiting for database and running migrations..."
    attempt=0
    until php artisan migrate --force --no-interaction; do
        attempt=$((attempt + 1))
        if [[ $attempt -ge 15 ]]; then
            echo "Database migration failed after ${attempt} attempts." >&2
            exit 1
        fi
        sleep 2
    done

    needs_seed=$(php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        try {
            $hasRoles = Illuminate\Support\Facades\Schema::hasTable("roles");
            $count = $hasRoles ? Illuminate\Support\Facades\DB::table("roles")->count() : 0;
            echo ($hasRoles && $count === 0) ? "yes" : "no";
        } catch (Throwable $e) {
            echo "no";
        }
    ')

    if [[ "$needs_seed" == "yes" ]]; then
        echo "Fresh database detected; running DatabaseSeeder..."
        php artisan db:seed --force --no-interaction
    fi

    if [[ "${DEMO_PRICING_MODE:-false}" == "true" ]]; then
        echo "DEMO_PRICING_MODE=true; applying DemoProductSeeder..."
        php artisan db:seed --class="Database\\Seeders\\Catalogue\\DemoProductSeeder" --force --no-interaction
    fi
fi

php artisan optimize:clear
php artisan optimize

rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
a2enmod mpm_prefork >/dev/null 2>&1 || true

exec apache2-foreground
