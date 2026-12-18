#!/usr/bin/env bash
# Privzeto nova namestitev. Po uvozu v Workbenchu uporabi --existing.
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077

existing=false
apache=false
while [[ ${1:-} == --* ]]; do
    case "$1" in
        --existing) existing=true ;;
        --apache) apache=true ;;
        *) echo "Uporaba: bash database/setup.sh [--existing] [--apache] [uporabnik_mysql]" >&2; exit 1 ;;
    esac
    shift
done

config=web/config/local.php
if [[ -e "$config" ]]; then
    echo "Datoteka $config že obstaja. Povezavo lahko preveriš s php database/check.php." >&2
    exit 1
fi

php -r 'if (!extension_loaded("pdo_mysql")) { fwrite(STDERR, "Manjka razširitev pdo_mysql.\n"); exit(1); }'
mkdir -p web/config
if $apache; then
    if ! command -v setfacl >/dev/null || ! id www-data >/dev/null 2>&1; then
        echo 'Za --apache potrebuješ setfacl in uporabnika www-data.' >&2
        exit 1
    fi
    setfacl -m u:www-data:--x web/config
    mkdir -p -m 0750 web/public/uploads
    setfacl -m u:www-data:rwx web/public/uploads
fi
password=$(php -r 'echo "Zr1!", bin2hex(random_bytes(24));')

# MySQL vpraša za skrbniško geslo v terminalu. Ob prvi napaki prekine uvoz.
{
    if $existing; then
        # Pred ustvarjanjem računa preveri dostop do obstoječega kataloga.
        echo 'USE zrno;'
        echo 'SELECT id, name, price_eur, active FROM coffees LIMIT 0;'
    else
        echo 'CREATE DATABASE zrno CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'
        echo 'USE zrno;'
        cat database/schema.sql database/seed.sql
    fi
    echo "CREATE USER 'zrno_app'@'localhost' IDENTIFIED BY '$password';"
    echo "GRANT SELECT, INSERT, UPDATE, DELETE ON zrno.* TO 'zrno_app'@'localhost';"
} | mysql --no-defaults --protocol=socket --default-character-set=utf8mb4 --user="${1:-root}" --password

set -o noclobber
cat > "$config" <<PHP
<?php
return ['user' => 'zrno_app', 'password' => '$password'];
PHP
if $apache; then
    setfacl -m u:www-data:r-- "$config"
fi

echo 'Baza zrno je pripravljena. Preverjam povezavo iz PHP.'
unset ZRNO_DB_HOST ZRNO_DB_PORT ZRNO_DB_NAME ZRNO_DB_USER ZRNO_DB_PASSWORD
php database/check.php
if ! $existing; then
    php database/seed-images.php
fi
