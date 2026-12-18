<?php

require_once __DIR__ . '/../../model/CoffeeDB.php';
require_once __DIR__ . '/../../model/RatingDB.php';
require_once __DIR__ . '/../../ViewHelper.php';

class CoffeeController {

    public static function index($customer = null, $staff = null, $method = 'GET') {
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
        // Samo podrobni prikaz kave sprejme tudi obrazec za oceno.
        $allowed = isset($data['coffee']) ? ['GET', 'HEAD', 'POST'] : ['GET', 'HEAD'];
        if (!in_array($method, $allowed, true)) {
            header('Allow: ' . implode(', ', $allowed));
            ViewHelper::error(405, 'Metoda za to stran ni dovoljena.');
            return;
        }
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
            $url = BASE_URL . '?' . http_build_query(['coffee' => $coffee['slug']] + $filters);
            if ($method === 'POST') {
                self::rate($customer, $coffee['id'], $url);
                return;
            }
            $myScore = null;
            $saved = false;
            if ($customer) {
                $_SESSION['rating_token'] ??= bin2hex(random_bytes(32));
                $myScore = RatingDB::get($customer['id'], $coffee['id']);
                $saved = ($_SESSION['rated_coffee'] ?? null) === $coffee['id'];
                unset($_SESSION['rated_coffee']);
            }
            echo ViewHelper::render('view/shop/detail.php', [
                'customer' => $customer, 'staff' => $staff,
                'coffee' => $coffee,
                'ratingUrl' => $url, 'myScore' => $myScore, 'saved' => $saved,
                'ratingToken' => $_SESSION['rating_token'] ?? null,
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

    private static function rate($customer, $coffeeId, $url) {
        // index.php naloži stranko iz seje samo pri HTTPS.
        if (!$customer) {
            ViewHelper::error(403, 'Za ocenjevanje se prijavi kot stranka prek HTTPS.');
            return;
        }
        $token = filter_input(INPUT_POST, 'csrf_token');
        if (!is_string($token) || !isset($_SESSION['rating_token'])
            || !hash_equals($_SESSION['rating_token'], $token)) {
            ViewHelper::error(403, 'Obrazec ni več veljaven. Znova odpri kavo.');
            return;
        }
        $score = filter_input(INPUT_POST, 'score');
        if (!in_array($score, ['1', '2', '3', '4', '5'], true)) {
            ViewHelper::error(422, 'Izberi oceno od 1 do 5.');
            return;
        }
        RatingDB::save($customer['id'], $coffeeId, (int) $score);
        $_SESSION['rated_coffee'] = $coffeeId;
        ViewHelper::redirect($url . '#ocena');
    }
}
