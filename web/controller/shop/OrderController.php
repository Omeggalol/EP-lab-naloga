<?php

require_once __DIR__ . '/../../model/OrderDB.php';
require_once __DIR__ . '/../../ViewHelper.php';

class OrderController {

    public static function index($customer) {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1]
        ]);
        if ($id === null) {
            echo ViewHelper::render('view/shop/order-list.php', [
                'customer' => $customer,
                'orders' => OrderDB::getAll($customer['id'])
            ]);
            return;
        }

        $order = $id === false ? null : OrderDB::get($customer['id'], $id);
        if ($order === null) {
            ViewHelper::error404($customer);
            return;
        }
        echo ViewHelper::render('view/shop/order-detail.php', [
            'customer' => $customer,
            'order' => $order
        ]);
    }

    // Spletna stran in API si v svoji seji zapomnita prikazani predračun.
    public static function prepareCheckout($customerId) {
        $preview = OrderDB::getPreview($customerId);
        if ($preview === null) {
            unset($_SESSION['checkout']);
            return null;
        }

        // Žeton pripada točno tistemu predračunu, ki ga je videla stranka.
        if ($preview !== ($_SESSION['checkout']['preview'] ?? null)) {
            $_SESSION['checkout'] = [
                'token' => bin2hex(random_bytes(32)),
                'preview' => $preview
            ];
        }
        return $_SESSION['checkout'];
    }

    public static function addForm($customer, $error = '') {
        $checkout = self::prepareCheckout($customer['id']);
        if ($checkout === null) {
            ViewHelper::redirect(CART_URL);
        }
        echo ViewHelper::render('view/shop/checkout.php', $checkout['preview'] + [
            'customer' => $customer,
            'token' => $checkout['token'],
            'error' => $error
        ]);
    }

    public static function takePreview($token) {
        if (!is_string($token) || !isset($_SESSION['checkout'])
            || !hash_equals($_SESSION['checkout']['token'], $token)) {
            return null;
        }
        $preview = $_SESSION['checkout']['preview'];
        unset($_SESSION['checkout']);
        return $preview;
    }

    public static function add($customer) {
        $preview = self::takePreview(filter_input(INPUT_POST, 'csrf_token'));
        if ($preview === null) {
            http_response_code(403);
            echo ViewHelper::render('view/shop/checkout-expired.php', ['customer' => $customer]);
            return;
        }

        $orderId = OrderDB::insert($customer['id'], $preview);
        if ($orderId === null) {
            http_response_code(409);
            self::addForm($customer, 'Podatki so se spremenili. Pred potrditvijo preveri nov predračun.');
            return;
        }

        $_SESSION['cart_notice'] = "Naročilo št. $orderId je oddano in čaka na obdelavo.";
        ViewHelper::redirect(CART_URL);
    }
}
