<?php

declare(strict_types=1);

require_once __DIR__ . '/../../model/CoffeeDB.php';

final class CoffeeController
{
    public static function home(): void
    {
        $query = $_GET['q'] ?? '';
        $roast = $_GET['roast'] ?? '';
        $sort = $_GET['sort'] ?? 'default';

        if (!is_string($query) || !preg_match('/\A.{0,100}\z/u', $query)
            || !is_string($roast) || ($roast !== '' && !isset(CoffeeDB::ROASTS[$roast]))
            || !is_string($sort) || !isset(CoffeeDB::SORTS[$sort])) {
            http_response_code(400);
            echo 'Neveljavni iskalni pogoji.';
            return;
        }

        $query = trim($query);
        $filters = array_filter(['q' => $query, 'roast' => $roast, 'sort' => $sort === 'default' ? '' : $sort],
            static fn(string $value): bool => $value !== '');
        $back = './' . ($filters ? '?' . http_build_query($filters) : '');
        $slug = $_GET['coffee'] ?? null;
        if ($slug === null) {
            $coffees = CoffeeDB::getAll($query, $roast, $sort);
        } else {
            $coffee = is_string($slug) && strlen($slug) <= 120 ? CoffeeDB::get($slug) : null;
            if ($coffee === null) {
                http_response_code(404);
            }
        }
        require __DIR__ . '/../../view/shop/home.php';
    }
}
