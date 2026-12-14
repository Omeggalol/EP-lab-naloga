<?php

// Lokalni Apache ne dovoljuje izvedljivega pomnilnika za PCRE JIT.
ini_set('pcre.jit', '0');
require_once __DIR__ . '/../controller/shop/CoffeeController.php';

header('Content-Type: text/html; charset=UTF-8');
define('BASE_URL', rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/');
$path = trim($_SERVER['PATH_INFO'] ?? '', '/');

$urls = [
    '' => function () {
        CoffeeController::index();
    }
];

try {
    if (isset($urls[$path])) {
        $urls[$path]();
    } else {
        ViewHelper::error404();
    }
} catch (RuntimeException $error) {
    http_response_code(503);
    error_log('Zrno: napaka pri dostopu do baze ' . $error->getCode());
    echo 'Katalog trenutno ni dosegljiv. Poskusi znova pozneje.';
}
