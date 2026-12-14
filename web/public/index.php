<?php

declare(strict_types=1);

// Lokalni Apache ne dovoljuje izvedljivega pomnilnika za PCRE JIT.
ini_set('pcre.jit', '0');

require_once __DIR__ . '/../controller/shop/CoffeeController.php';

$path = trim($_SERVER['PATH_INFO'] ?? '', '/');
$routes = [
    '' => [CoffeeController::class, 'home'],
];

header('Content-Type: text/html; charset=UTF-8');

if (!isset($routes[$path])) {
    http_response_code(404);
    echo 'Stran ne obstaja.';
    return;
}

try {
    $routes[$path]();
} catch (RuntimeException $error) {
    http_response_code(503);
    error_log("Zrno: napaka pri dostopu do baze " . $error->getCode());
    echo "Katalog trenutno ni dosegljiv. Poskusi znova pozneje.";
}
