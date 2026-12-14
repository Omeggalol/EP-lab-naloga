#!/usr/bin/env bash
# Prva namestitev na lokalnem MySQL. Obstoječe baze ne spreminjamo.
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077

config=web/config/local.php
if [[ -e "$config" ]]; then
    echo "Datoteka $config že obstaja. Povezavo lahko preveriš s php database/check.php." >&2
    exit 1
fi

php -r 'if (!extension_loaded("pdo_mysql")) { fwrite(STDERR, "Manjka razširitev pdo_mysql.\n"); exit(1); }'
mkdir -p web/config
password=$(php -r 'echo "Zr1!", bin2hex(random_bytes(24));')

# MySQL vpraša za skrbniško geslo v terminalu. Ob prvi napaki prekine uvoz.
{
    echo 'CREATE DATABASE zrno CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'
    echo 'USE zrno;'
    cat database/schema.sql database/seed.sql
    echo "CREATE USER 'zrno_app'@'localhost' IDENTIFIED BY '$password';"
    echo "GRANT SELECT, INSERT, UPDATE, DELETE ON zrno.* TO 'zrno_app'@'localhost';"
} | mysql --no-defaults --protocol=socket --default-character-set=utf8mb4 --user="${1:-root}" --password

set -o noclobber
cat > "$config" <<PHP
<?php
return ['user' => 'zrno_app', 'password' => '$password'];
PHP

echo 'Baza zrno je pripravljena. Preverjam povezavo iz PHP.'
unset ZRNO_DB_HOST ZRNO_DB_PORT ZRNO_DB_NAME ZRNO_DB_USER ZRNO_DB_PASSWORD
php database/check.php
