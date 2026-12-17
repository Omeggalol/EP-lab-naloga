<?php

require_once __DIR__ . '/../../model/CartDB.php';
require_once __DIR__ . '/../../ViewHelper.php';

class CartController {

    public static function summary($customerId) {
        $items = CartDB::getAll($customerId);
        $total = 0;
        foreach ($items as $key => $item) {
            // Računamo v centih. Umaknjene kave lahko stranka še odstrani.
            $subtotal = $item['active'] ? $item['price_cents'] * $item['quantity'] : 0;
            $items[$key]['subtotal_cents'] = $subtotal;
            $total += $subtotal;
        }

        return ['items' => $items, 'totalCents' => $total];
    }

    public static function index($customer, $error = '') {
        $cart = self::summary($customer['id']);
        echo ViewHelper::render('view/shop/cart.php', $cart + [
            'customer' => $customer,
            'error' => $error,
            'notice' => $_SESSION['cart_notice'] ?? ''
        ]);
        unset($_SESSION['cart_notice']);
    }

    public static function change($customer) {
        $token = filter_input(INPUT_POST, 'csrf_token');
        if (!is_string($token) || !hash_equals($customer['cart_token'], $token)) {
            http_response_code(403);
            self::index($customer, 'Obrazec ni več veljaven. Poskusi znova.');
            return;
        }

        $post = filter_input_array(INPUT_POST, [
            'do' => FILTER_DEFAULT,
            'id' => [
                'filter' => FILTER_VALIDATE_INT,
                'options' => ['min_range' => 1]
            ],
            'quantity' => [
                'filter' => FILTER_VALIDATE_INT,
                'options' => ['min_range' => 1, 'max_range' => CartDB::MAX_QUANTITY]
            ]
        ]);

        $action = $post['do'] ?? '';
        $coffeeId = $post['id'] ?? null;
        $customerId = $customer['id'];
        if ($action !== 'purge_cart' && !$coffeeId) {
            http_response_code(422);
            self::index($customer, 'Izberi kavo iz kataloga.');
            return;
        }

        switch ($action) {
            case 'add_into_cart':
                if (!CartDB::add($customerId, $coffeeId)) {
                    http_response_code(422);
                    self::index($customer, 'Kava ni na voljo ali pa je v košarici že največja dovoljena količina.');
                    return;
                }
                $_SESSION['cart_notice'] = 'Kava je dodana v košarico.';
                break;
            case 'update_cart':
                if (!$post['quantity']) {
                    http_response_code(422);
                    self::index($customer, 'Vpiši celo število od 1 do ' . CartDB::MAX_QUANTITY . '.');
                    return;
                }
                $_SESSION['cart_notice'] = CartDB::update($customerId, $coffeeId, $post['quantity'])
                    ? 'Količina je posodobljena.' : 'Količina se ni spremenila.';
                break;
            case 'remove_from_cart':
                CartDB::remove($customerId, $coffeeId);
                $_SESSION['cart_notice'] = 'Kava je odstranjena iz košarice.';
                break;
            case 'purge_cart':
                CartDB::clear($customerId);
                break;
            default:
                http_response_code(422);
                self::index($customer, 'Neveljavno dejanje v košarici.');
                return;
        }

        ViewHelper::redirect(CART_URL);
    }
}
