<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

require_once __DIR__ . '/../web/model/DB.php';

try {
    $db = DB::getInstance();
    $coffees = $db->query('SELECT name, price_eur FROM coffees WHERE active = 1 ORDER BY id')->fetchAll();
    echo 'Povezava PDO deluje. Število aktivnih kav je ' . count($coffees) . ".\n";
    foreach ($coffees as $coffee) {
        echo $coffee['name'] . ' – ' . $coffee['price_eur'] . " EUR\n";
    }
} catch (PDOException $error) {
    fwrite(STDERR, 'Preveri povezavo in uvoz sheme. Koda MySQL ' . $error->getCode() . ".\n");
    exit(1);
} catch (RuntimeException $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
