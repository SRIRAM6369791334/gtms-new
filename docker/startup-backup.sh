#!/bin/sh
# Run inside the Alpine web container before migrations.
set -eu
set -o pipefail
umask 077

dir=/var/www/html/database/backups
if ! grep -Fq " $dir " /proc/self/mountinfo; then
    echo "Persistent backup mount missing: $dir" >&2
    exit 1
fi

dump=$(command -v mariadb-dump || command -v mysqldump)
tmp=$(mktemp "$dir/gtms_start_$(date -u +%Y%m%dT%H%M%SZ)_XXXXXX")
trap 'rm -f "$tmp"' EXIT
trap 'exit 1' HUP INT TERM
echo "Starting GTMS database backup..."
MYSQL_PWD="$DB_PASSWORD" "$dump" --host="$DB_HOST" --port="${DB_PORT:-3306}" \
    --user="$DB_USERNAME" --single-transaction --quick --no-tablespaces \
    --skip-lock-tables "$DB_DATABASE" | gzip -c > "$tmp"
gzip -t "$tmp"
gzip -dc "$tmp" | grep -c '^CREATE TABLE ' > /dev/null
mv "$tmp" "$tmp.sql.gz"
echo "Startup backup SUCCESS: ${tmp##*/}.sql.gz"
