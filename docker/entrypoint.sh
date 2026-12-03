#!/bin/sh
set -eu

PORT="${PORT:-10000}"

case "$PORT" in
    ''|*[!0-9]*)
        echo "Invalid PORT value: $PORT" >&2
        exit 1
        ;;
esac

# Apache listens on the port Render assigns to the web service.
if grep -q '^Listen 80$' /etc/apache2/ports.conf; then
    sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
else
    echo "Listen ${PORT}" >> /etc/apache2/ports.conf
fi

sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Create missing tables from database/postgresql.sql (or mysql.sql) before
# Apache starts. Statements use IF NOT EXISTS, so existing data is kept.
# Render can take a few seconds to accept connections, so retry briefly.
echo "Checking database schema..." >&2
attempt=1
max_attempts=15
until php /var/www/html/tools/db-init.php; do
    if [ "$attempt" -ge "$max_attempts" ]; then
        echo "Database schema check failed after ${max_attempts} attempts. Starting Apache anyway." >&2
        break
    fi
    attempt=$((attempt + 1))
    sleep 2
done

exec "$@"
