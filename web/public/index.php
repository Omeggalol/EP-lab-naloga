<?php

declare(strict_types=1);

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

$routes[$path]();
