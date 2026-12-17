<?php

require_once __DIR__ . '/../../model/CoffeeDB.php';
require_once __DIR__ . '/../../ViewHelper.php';

class CoffeeController {

    public static function index($customer = null, $staff = null) {
        $rules = [
            'q' => [
                'filter' => FILTER_VALIDATE_REGEXP,
                'options' => ['regexp' => '/\A.{0,100}\z/u']
            ],
            'roast' => FILTER_UNSAFE_RAW,
            'sort' => FILTER_UNSAFE_RAW,
            'coffee' => [
                'filter' => FILTER_VALIDATE_REGEXP,
                'options' => ['regexp' => '/\A[a-zA-Z0-9_-]{1,120}\z/']
            ]
        ];
        $data = filter_input_array(INPUT_GET, $rules);
        $query = $data['q'] ?? '';
        $roast = $data['roast'] ?? '';
        $sort = $data['sort'] ?? 'default';

        if ($query === false
            || ($roast !== '' && !isset(CoffeeDB::ROASTS[$roast]))
            || !isset(CoffeeDB::SORTS[$sort])) {
            ViewHelper::error(400, 'Neveljavni iskalni pogoji.');
            return;
        }

        // Iste pogoje ohranimo v povezavi do kave in nazaj na seznam.
        $query = trim($query);
        $filters = [];
        if ($query !== '') {
            $filters['q'] = $query;
        }
        if ($roast !== '') {
            $filters['roast'] = $roast;
        }
        if ($sort !== 'default') {
            $filters['sort'] = $sort;
        }

        if (isset($data['coffee'])) {
            $slug = $data['coffee'];
            $coffee = $slug === false ? null : CoffeeDB::get($slug);
            if ($coffee === null) {
                ViewHelper::error404();
                return;
            }
            echo ViewHelper::render('view/shop/detail.php', [
                'customer' => $customer, 'staff' => $staff,
                'coffee' => $coffee,
                'back' => $filters ? '?' . http_build_query($filters) : './'
            ]);
        } else {
            echo ViewHelper::render('view/shop/list.php', [
                'customer' => $customer, 'staff' => $staff,
                'coffees' => CoffeeDB::getAll($query, $roast, $sort),
                'filters' => $filters,
                'query' => $query,
                'roast' => $roast,
                'sort' => $sort
            ]);
        }
    }
}
