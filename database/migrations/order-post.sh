#!/usr/bin/env bash
# Zaženi v času, ko trgovina ne sprejema naročil.
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
mkdir -p dumps
backup=$(mktemp dumps/zrno-XXXXXXXX.sql)
echo "Vnesi geslo MySQL za varnostno kopijo v database/$backup."
mysqldump -u root -p --single-transaction --no-tablespaces zrno > "$backup"
echo 'Še enkrat vnesi geslo MySQL za spremembo tabele orders.'
mysql -u root -p zrno < migrations/order-post.sql
php -r '
require "../web/model/DB.php";
$db = DB::getInstance();
if ($db->query("SHOW COLUMNS FROM orders LIKE \"delivery_city\"")->fetch()) {
    exit(1);
}
echo "Naročila s povezano pošto: ", $db->query("SELECT COUNT(*) FROM orders o JOIN postal_codes p ON p.code=o.delivery_postal_code")->fetchColumn(), PHP_EOL;
'
