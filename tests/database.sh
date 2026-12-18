#!/usr/bin/env bash
# Ločena instanca brez omrežja. Vsi podatki in vtičnica so v zasebni mapi.
set -euo pipefail
cd "$(dirname "$0")/.."
if [[ $# -gt 1 || ( $# -eq 1 && $1 != --all ) ]]; then
    echo 'Uporaba: bash tests/database.sh [--all]' >&2
    exit 2
fi
tmp=$(mktemp -d /tmp/zrno-test.XXXXXXXX)
socket="$tmp/mysql.sock"
client=(--no-defaults --protocol=socket --socket="$socket" --user=root)

cleanup() {
    if [[ -S "$socket" ]]; then
        mysqladmin "${client[@]}" shutdown
    fi
    rm -rf -- "$tmp"
}
trap cleanup EXIT

server=(mysqld --no-defaults --datadir="$tmp/data" --socket="$socket" --pid-file="$tmp/mysql.pid"
        --performance-schema=OFF --innodb-buffer-pool-size=32M --max-connections=20
        --skip-networking --mysqlx=OFF --skip-log-bin --secure-file-priv=NULL --log-error="$tmp/mysql.log")
"${server[@]}" --initialize-insecure || { cat "$tmp/mysql.log" >&2; exit 1; }
"${server[@]}" --daemonize || { cat "$tmp/mysql.log" >&2; exit 1; }

mysql "${client[@]}" -e 'CREATE DATABASE zrno_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
mysql "${client[@]}" --default-character-set=utf8mb4 zrno_test < database/schema.sql
mysql "${client[@]}" --default-character-set=utf8mb4 zrno_test < database/seed.sql

export ZRNO_DB_HOST=localhost ZRNO_DB_NAME=zrno_test ZRNO_DB_USER=root ZRNO_DB_PASSWORD=''
php -d "pdo_mysql.default_socket=$socket" database/check.php
php -d "pdo_mysql.default_socket=$socket" tests/database.php | tee "$tmp/database.out"
php -d "pdo_mysql.default_socket=$socket" database/seed-images.php
php -d "pdo_mysql.default_socket=$socket" database/seed-images.php
for suite in catalog captcha register login api-login profile api-profile password cart checkout orders api-cart api-orders ratings; do
    php -d "pdo_mysql.default_socket=$socket" -d "session.save_path=$tmp" "tests/$suite.php" | tee "$tmp/$suite.out"
done
echo "Uspešnih preverjanj PHP in baze $(grep -h '^OK  ' "$tmp"/*.out | wc -l)."

if [[ ${1:-} == --all ]]; then
    # Spletni preizkusi dobijo sveže podatke na isti začasni instanci MySQL.
    export ZRNO_DB_NAME=zrno_http_test
    mysql "${client[@]}" -e 'CREATE DATABASE zrno_http_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    mysql "${client[@]}" --default-character-set=utf8mb4 zrno_http_test < database/schema.sql
    mysql "${client[@]}" --default-character-set=utf8mb4 zrno_http_test < database/seed.sql
    php -d "pdo_mysql.default_socket=$socket" database/seed-images.php
    bash tests/https.sh "$tmp"
fi
