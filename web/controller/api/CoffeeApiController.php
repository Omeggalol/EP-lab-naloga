<?php

require_once __DIR__ . '/../../model/CoffeeDB.php';

class CoffeeApiController {

    public static function handle($method, $path) {
        header('Content-Type: application/json; charset=UTF-8');

        if (!preg_match('~\Aapi/coffees(?:/([1-9][0-9]*))?\z~', $path, $matches)) {
            self::error(404, 'coffee_not_found', 'Kava ni na voljo.');
            return;
        }

        if ($method !== 'GET') {
            header('Allow: GET');
            self::error(405, 'method_not_allowed', 'Uporabi metodo GET.');
            return;
        }

        try {
            if (!isset($matches[1])) {
                echo json_encode(array_map([self::class, 'summary'], CoffeeDB::getAll()), JSON_UNESCAPED_UNICODE);
                return;
            }

            $coffee = CoffeeDB::getById($matches[1]);
            if ($coffee === null) {
                self::error(404, 'coffee_not_found', 'Kava ni na voljo.');
                return;
            }

            echo json_encode(self::summary($coffee) + [
                'description' => $coffee['description'],
                'images' => $coffee['images'],
            ], JSON_UNESCAPED_UNICODE);
        } catch (RuntimeException $error) {
            error_log('Zrno API: napaka pri dostopu do baze ' . $error->getCode());
            self::error(503, 'catalog_unavailable', 'Katalog trenutno ni dosegljiv.');
        }
    }

    private static function summary(array $coffee) {
        return [
            'id' => (int) $coffee['id'],
            'name' => $coffee['name'],
            'origin' => $coffee['origin'],
            'roast' => $coffee['roast'],
            'weightGrams' => (int) $coffee['weight_grams'],
            'priceEur' => (string) $coffee['price_eur'],
        ];
    }

    private static function error($status, $code, $message) {
        http_response_code($status);
        echo json_encode(['code' => $code, 'message' => $message], JSON_UNESCAPED_UNICODE);
    }
}
