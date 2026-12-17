#!/usr/bin/env bash
# Zažene se iz tests/database.sh --all. Uporabi samo začasno bazo in vtičnico.
set -euo pipefail
tmp=${1:?Manjka mapa testne baze}
socket="$tmp/mysql.sock"
[[ "${ZRNO_DB_NAME:-}" == zrno_http_test && "$tmp" == /tmp/zrno-test.* && -S "$socket" ]]
[[ "$EUID" != 0 ]] || { echo "Test zaženi kot navaden uporabnik." >&2; exit 1; }
mkdir -p "$tmp/web" "$tmp/sessions"
# Lokalna datoteka web/config/local.php se v testno okolje ne kopira.
cp -R web/{ViewHelper.php,controller,model,view,public,service} "$tmp/web/"
read -r httpp httpsp certp < <(python3 - <<'PY'
import socket
ports = [socket.socket() for _ in range(3)]
for sock in ports:
    sock.bind(('127.0.0.1', 0))
print(*(sock.getsockname()[1] for sock in ports))
PY
)
openssl req -x509 -newkey rsa:2048 -nodes -days 1 -subj /CN=localhost \
    -addext "subjectAltName=DNS:localhost,IP:127.0.0.1" -keyout "$tmp/test.key" -out "$tmp/test.crt" 2>"$tmp/openssl.log" \
    || { cat "$tmp/openssl.log" >&2; exit 1; }
# Začasna CA podpiše osebno potrdilo, zasebnih ključev projekta ne potrebujemo.
openssl req -x509 -newkey rsa:2048 -nodes -days 1 -subj /CN=TestCA \
    -keyout "$tmp/ca.key" -out "$tmp/test-ca.crt" 2>>"$tmp/openssl.log"
mkdir -p "$tmp/infra/apache"
cp "$tmp/test-ca.crt" "$tmp/infra/apache/zrno-ca.crt"
for name in client seller replacement; do
    openssl req -new -newkey rsa:2048 -nodes -subj "/CN=$name" \
        -keyout "$tmp/$name.key" -out "$tmp/$name.csr" 2>>"$tmp/openssl.log"
    openssl x509 -req -in "$tmp/$name.csr" -CA "$tmp/test-ca.crt" -CAkey "$tmp/ca.key" \
        -days 1 -out "$tmp/$name.crt"
done
cat > "$tmp/httpd.conf" <<CONF
ServerRoot "$tmp"
DefaultRuntimeDir "$tmp"
ServerName localhost
PidFile "$tmp/httpd.pid"
ErrorLog "$tmp/error.log"
LogLevel warn
Listen 127.0.0.1:$httpp
Listen 127.0.0.1:$httpsp
LoadModule mpm_prefork_module /usr/lib/apache2/modules/mod_mpm_prefork.so
LoadModule authz_core_module /usr/lib/apache2/modules/mod_authz_core.so
LoadModule dir_module /usr/lib/apache2/modules/mod_dir.so
LoadModule env_module /usr/lib/apache2/modules/mod_env.so
LoadModule rewrite_module /usr/lib/apache2/modules/mod_rewrite.so
LoadModule ssl_module /usr/lib/apache2/modules/mod_ssl.so
LoadModule socache_shmcb_module /usr/lib/apache2/modules/mod_socache_shmcb.so
LoadModule alias_module /usr/lib/apache2/modules/mod_alias.so
LoadModule mime_module /usr/lib/apache2/modules/mod_mime.so
TypesConfig /etc/mime.types
Include /etc/apache2/mods-enabled/php*.load
SSLSessionCache shmcb:$tmp/cache(512000)
DirectoryIndex index.php
DocumentRoot "$tmp/web/public"
php_admin_value pdo_mysql.default_socket "$socket"
php_admin_value session.save_path "$tmp/sessions"
php_admin_flag display_errors off
<FilesMatch "\\.php$">
  SetHandler application/x-httpd-php
</FilesMatch>
Alias /trgovina/ "$tmp/web/public/"
CONF
sed -e "s|\*:80>|127.0.0.1:$httpp>|g;s|\*:443>|127.0.0.1:$httpsp>|g;s|\*:8443>|127.0.0.1:$certp>|g;s|Listen 8443 https|Listen 127.0.0.1:$certp https|" \
    -e "s|/var/www/zrno|$tmp|g;s|/etc/apache2/ssl/zrno|$tmp/test|g;s|zrno.local|localhost|g" \
    -e "s|SetEnv ZRNO_HTTPS_HOST localhost$|SetEnv ZRNO_HTTPS_HOST localhost:$httpsp|" \
    -e "s|ZRNO_CERT_ORIGIN https://localhost:8443|ZRNO_CERT_ORIGIN https://localhost:$certp|;s|ZRNO_PUBLIC_ORIGIN https://localhost$|ZRNO_PUBLIC_ORIGIN https://localhost:$httpsp|" \
    infra/apache/{000-default.conf,default-ssl.conf} >> "$tmp/httpd.conf"
export ZRNO_HTTPS_HOST="localhost:$httpsp"
apache2 -f "$tmp/httpd.conf" -t
apache2 -f "$tmp/httpd.conf" -k start
stop_http() {
    test ! -f "$tmp/httpd.pid" || apache2 -f "$tmp/httpd.conf" -k stop || true
    sleep 0.3
    if grep -Ei 'PHP (Fatal|Warning|Deprecated|Notice)|\[[[:alnum:]_]+:error\]' "$tmp/error.log"; then
        echo 'Napake pri obdelavi zahtev v testnem Apacheju.' >&2
        exit 1
    fi
}
trap stop_http EXIT
sleep 0.4
python3 tests/https.py "$tmp" "$httpsp" "$httpp" "$certp"
