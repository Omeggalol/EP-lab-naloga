<?php

if (PHP_SAPI !== 'cli' || getenv('ZRNO_DB_NAME') !== 'zrno_test') {
    exit(1);
}
require_once __DIR__ . '/../web/model/RatingDB.php';
require_once __DIR__ . '/../web/model/CustomerDB.php';
require_once __DIR__ . '/../web/model/CoffeeDB.php';

function verifyRating($ok, $message) {
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "OK  $message\n";
}

$db = DB::getInstance();
$profile = [
    'first_name' => 'Živa', 'last_name' => 'Test', 'street' => 'Testna ulica',
    'house_number' => '3', 'postal_code' => '1000', 'password' => 'Test ocen 123'
];
$first = CustomerDB::insert($profile + ['email' => 'ocena1@example.test']);
$second = CustomerDB::insert($profile + ['email' => 'ocena2@example.test']);
$slug = 'illy-classico-espresso-250';
$coffee = CoffeeDB::get($slug);
$id = $coffee['id'];
verifyRating($coffee['rating_count'] === 0 && $coffee['average_score'] === null
    && RatingDB::get($first, $id) === null, 'Kava brez glasov nima povprečja ali osebne ocene.');

$db->beginTransaction();
try {
    RatingDB::save($first, $id, 1);
    RatingDB::save($first, $id, 1);
    verifyRating(CoffeeDB::get($slug)['rating_count'] === 1 && RatingDB::get($first, $id) === 1,
        'Ponovitev iste ocene ohrani eno vrstico.');
    RatingDB::save($second, $id, 5);
    verifyRating((float) CoffeeDB::get($slug)['average_score'] === 3.0, 'Glasova 1 in 5 data povprečje 3.');
    RatingDB::save($first, $id, 4);
    verifyRating(RatingDB::get($second, $id) === 5 && RatingDB::get($first, $id) === 4,
        'Sprememba lastne ocene ne spremeni tuje.');
    $db->prepare("INSERT INTO images (coffee_id, path, alt_text, position) VALUES (?, 'druga.jpg', 'Druga', 2)")
        ->execute([$id]);
    $list = CoffeeDB::getAll('illy');
    $detail = CoffeeDB::get($slug);
    verifyRating(count($list) === 1 && count($detail['images']) === 2 && $list[0]['rating_count'] === 2
        && $detail['rating_count'] === 2 && (float) $list[0]['average_score'] === 4.5
        && $list[0]['average_score'] === $detail['average_score'],
        'Katalog in podrobnosti kažeta isto povprečje tudi pri več slikah.');
    verifyRating(CoffeeDB::get('lavazza-qualita-oro-1000')['rating_count'] === 0,
        'Ocene pripadajo samo izbrani kavi.');
    $db->prepare('UPDATE users SET active = 0 WHERE id = ?')->execute([$second]);
    RatingDB::save($second, $id, 2);
    verifyRating(RatingDB::get($second, $id) === 5, 'Deaktivirana stranka ne more spremeniti ocene.');
    $db->prepare('UPDATE coffees SET active = 0 WHERE id = ?')->execute([$id]);
    RatingDB::save($first, $id, 3);
    verifyRating(RatingDB::get($first, $id) === 4, 'Umaknjeni kavi ni mogoče spremeniti ocene.');
    RatingDB::save($first, 999999, 3);
    verifyRating(RatingDB::get($first, 999999) === null, 'Neobstoječa kava ne prejme ocene.');
} finally {
    $db->rollBack();
}
