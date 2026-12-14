<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli' || getenv('ZRNO_DB_NAME') !== 'zrno_test') {
    exit(1);
}
require_once __DIR__ . '/../web/model/CoffeeDB.php';

function verify(bool $condition, string $test): void
{
    if (!$condition) {
        throw new RuntimeException($test);
    }
    echo "OK  $test\n";
}

$db = DB::getInstance();
verify($db->query('SELECT DATABASE()')->fetchColumn() === 'zrno_test', 'Ločena baza za katalog.');
verify(CoffeeDB::getConnection() === $db, 'AbstractDB uporabi obstoječo povezavo PDO.');
$all = CoffeeDB::getAll();
verify(count($all) === 30 && count(array_filter(array_column($all, 'path'))) === 30,
    'Vsaka od 30 kav ima naslovno sliko.');
foreach ($all as $row) {
    verify(is_file(__DIR__ . '/../web/public/' . $row['path']), 'Obstaja fotografija za ' . $row['name']);
}
verify(count(CoffeeDB::getAll('lavazza -forte', '', 'default')) === 7, 'Iskanje z izključitvijo.');
$filtered = CoffeeDB::getAll('lavazza -forte', 'temno', 'high');
verify(array_column($filtered, 'price_eur') === ['26.40', '20.50'], 'Iskanje, praženje in vrstni red iz primera za zagovor.');
verify(count(CoffeeDB::getAll("L'OR", 'svetlo', 'low')) === 3, 'Iskanje z apostrofom in filtrom.');
verify(CoffeeDB::getAll('%', '', 'default') === [], 'Odstotek se obravnava kot besedilo.');
$prices = array_column(CoffeeDB::getAll('', '', 'low'), 'price_eur');
$sorted = $prices;
sort($sorted, SORT_NUMERIC);
verify($prices === $sorted, 'Cene naraščajo.');

$db->beginTransaction();
try {
    $slug = 'illy-classico-espresso-250';
    $id = CoffeeDB::get($slug)['id'];
    $db->prepare("INSERT INTO images (coffee_id, path, alt_text, position) VALUES (?, 'druga.jpg', 'Druga', 2)")
        ->execute([$id]);
    verify(count(CoffeeDB::getAll('illy', '', 'default')) === 1
        && CoffeeDB::get($slug)['images'][1]['path'] === 'druga.jpg', 'Več slik in ena kartica.');
    $db->prepare('UPDATE coffees SET active = 0 WHERE id = ?')->execute([$id]);
    verify(CoffeeDB::get($slug) === null && CoffeeDB::getAll('illy', '', 'default') === [],
        'Neaktivna kava je skrita na obeh straneh.');
} finally {
    $db->rollBack();
}
