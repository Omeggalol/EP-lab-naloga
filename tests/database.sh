#!/usr/bin/env bash
# Ločena instanca brez omrežja. Vsi podatki in vtičnica so v zasebni mapi.
set -euo pipefail
cd "$(dirname "$0")/.."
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
        --skip-networking --mysqlx=OFF --skip-log-bin --secure-file-priv=NULL --log-error="$tmp/mysql.log")
"${server[@]}" --initialize-insecure || { cat "$tmp/mysql.log" >&2; exit 1; }
"${server[@]}" --daemonize || { cat "$tmp/mysql.log" >&2; exit 1; }

mysql "${client[@]}" -e 'CREATE DATABASE zrno_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
mysql "${client[@]}" --default-character-set=utf8mb4 zrno_test < database/schema.sql
mysql "${client[@]}" --default-character-set=utf8mb4 zrno_test < database/seed.sql

export ZRNO_DB_HOST=localhost ZRNO_DB_NAME=zrno_test ZRNO_DB_USER=root ZRNO_DB_PASSWORD=''
php -d "pdo_mysql.default_socket=$socket" database/check.php
php -d "pdo_mysql.default_socket=$socket" tests/database.php
php -d "pdo_mysql.default_socket=$socket" database/seed-images.php
php -d "pdo_mysql.default_socket=$socket" database/seed-images.php
php -d "pdo_mysql.default_socket=$socket" tests/catalog.php
php -d "pdo_mysql.default_socket=$socket" -d "session.save_path=$tmp" tests/register.php
php -d "pdo_mysql.default_socket=$socket" -d "session.save_path=$tmp" tests/login.php
php -d "pdo_mysql.default_socket=$socket" -d "session.save_path=$tmp" tests/api-login.php
php -d "pdo_mysql.default_socket=$socket" -d "session.save_path=$tmp" tests/profile.php
php -d "pdo_mysql.default_socket=$socket" -d "session.save_path=$tmp" tests/api-profile.php
php -d "pdo_mysql.default_socket=$socket" -d "session.save_path=$tmp" tests/password.php
php -d "pdo_mysql.default_socket=$socket" -d "session.save_path=$tmp" tests/cart.php
php -d "pdo_mysql.default_socket=$socket" -d "session.save_path=$tmp" tests/checkout.php
php -d "pdo_mysql.default_socket=$socket" -d "session.save_path=$tmp" tests/orders.php
php -d "pdo_mysql.default_socket=$socket" -d "session.save_path=$tmp" tests/api-cart.php
php -d "pdo_mysql.default_socket=$socket" -d "session.save_path=$tmp" tests/api-orders.php
