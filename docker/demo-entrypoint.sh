#!/bin/sh
set -eu

if [ "${APP_ENV:-}" != "demo" ] || [ "${DB_HOST:-}" != "db" ] || [ "${DB_DATABASE:-}" != "persuratan" ]; then
    echo "Demo reset disabled: unexpected environment or database." >&2
    exit 1
fi

demo_clock() {
    php -r 'date_default_timezone_set("Asia/Makassar"); echo date("Y-m-d H");'
}

php artisan migrate --force --no-interaction
php artisan db:seed --class='Database\Seeders\DemoSeeder' --force --no-interaction

marker=/var/www/html/storage/demo-last-reset
if [ ! -f "$marker" ]; then
    demo_clock | cut -d' ' -f1 > "$marker"
fi

reset_due() {
    [ "$2" -ge 3 ] && [ "$1" != "$3" ]
}

(
    if reset_due 2027-01-02 02 2027-01-01 ||
       ! reset_due 2027-01-02 03 2027-01-01 ||
       reset_due 2027-01-02 03 2027-01-02; then
        echo "Demo scheduler self-test failed." >&2
        exit 1
    fi
    echo "Demo scheduler self-test passed. Monitoring Asia/Makassar; reset at 03:00 WITA."
    while :; do
        stamp=$(demo_clock)
        day=${stamp% *}
        hour=${stamp##* }
        last=$(cat "$marker" 2>/dev/null || true)
        if reset_due "$day" "$hour" "$last"; then
            echo "Starting daily demo database reset for $day (WITA)."
            if php artisan migrate:fresh --seed --seeder='Database\Seeders\DemoSeeder' --force --no-interaction; then
                echo "$day" > "$marker"
                echo "Daily demo database reset completed."
            else
                echo "Daily demo database reset failed; retrying." >&2
            fi
        fi
        sleep 60
    done
) &

exec apache2-foreground
