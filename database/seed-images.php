<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

require_once __DIR__ . '/../web/model/DB.php';

$db = DB::getInstance();
// ID-ji se med namestitvami razlikujejo. Ime datoteke je enako polju slug.
$add = $db->prepare(
    "INSERT INTO images (coffee_id, path, alt_text, position)
     SELECT c.id, ?, CONCAT('Embalaža kave ', c.name), 1
     FROM coffees c LEFT JOIN images i ON i.coffee_id = c.id
     WHERE c.slug = ? AND i.id IS NULL"
);
$added = 0;
$db->beginTransaction();
try {
    foreach (glob(__DIR__ . '/../web/public/assets/images/coffees/*.jpg') as $file) {
        $add->execute(['assets/images/coffees/' . basename($file), basename($file, '.jpg')]);
        $added += $add->rowCount();
    }
    $db->commit();
} catch (Throwable $error) {
    $db->rollBack();
    throw $error;
}
echo "Število dodanih slik: $added\n";
