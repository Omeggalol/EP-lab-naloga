<?php

require_once __DIR__ . '/ApiController.php';
require_once __DIR__ . '/../shop/OrderController.php';

class CartApiController extends ApiController {

    public const METHODS = [
        'api/cart' => ['GET', 'DELETE'],
        'api/checkout' => ['GET'],
        'api/orders' => ['POST']
    ];

    public static function handle($method, $path, $https, $body) {
        $allowed = self::METHODS[$path] ?? ['PUT', 'DELETE'];
        $data = self::requestData($method, $allowed, $https, $body);
        if ($data === null) {
            return;
        }

        try {
            CustomerController::startSession();
            $customer = CustomerController::currentCustomer();
            if ($customer === null) {
                self::error(401, 'not_logged_in', 'Prijava je potrebna.');
                return;
            }

            if ($path === 'api/checkout') {
                self::checkout($customer['id']);
            } elseif ($path === 'api/orders') {
                self::order($customer['id'], $data);
            } elseif ($method === 'GET') {
                self::cart($customer);
            } else {
                self::change($customer, $method, $path, $data);
            }
        } catch (RuntimeException $error) {
            error_log('Zrno API: napaka pri nakupu ' . $error->getCode());
            self::error(503, 'shop_unavailable', 'Nakup trenutno ni mogoč.');
        }
    }

    private static function cart($customer) {
        $cart = CartDB::summary($customer['id']);
        echo json_encode(self::summary($cart) + [
            'canCheckout' => $cart['canCheckout'],
            'cartToken' => $customer['cart_token']
        ], JSON_UNESCAPED_UNICODE);
    }

    private static function change($customer, $method, $path, $data) {
        // Android lahko pri DELETE brez telesa pošlje žeton v glavi.
        $token = $data->cartToken ?? $_SERVER['HTTP_X_CART_TOKEN'] ?? null;
        if (!is_string($token) || !hash_equals($customer['cart_token'], $token)) {
            self::error(403, 'invalid_token', 'Znova odpri košarico.');
            return;
        }

        if ($path === 'api/cart') {
            CartDB::clear($customer['id']);
        } else {
            if (!preg_match('~\Aapi/cart/items/([1-9][0-9]*)\z~', $path, $match)
                || !filter_var($match[1], FILTER_VALIDATE_INT)) {
                self::error(404, 'coffee_not_found', 'Kava ni na voljo.');
                return;
            }
            $coffeeId = (int) $match[1];
            if ($method === 'DELETE') {
                CartDB::remove($customer['id'], $coffeeId);
            } else {
                $quantity = $data->quantity ?? null;
                if (!is_int($quantity) || $quantity < 1 || $quantity > CartDB::MAX_QUANTITY) {
                    self::error(422, 'invalid_quantity', 'Količina mora biti celo število od 1 do ' . CartDB::MAX_QUANTITY . '.');
                    return;
                }
                if (!CartDB::setQuantity($customer['id'], $coffeeId, $quantity)) {
                    self::error(404, 'coffee_not_found', 'Kava ni na voljo.');
                    return;
                }
            }
        }
        self::cart($customer);
    }

    private static function checkout($customerId) {
        $checkout = OrderController::prepareCheckout($customerId);
        if ($checkout === null) {
            self::error(409, 'cannot_checkout', 'Košarica je prazna ali vsebuje umaknjeno kavo.');
            return;
        }
        $preview = $checkout['preview'];
        $address = $preview['delivery'];
        echo json_encode(self::summary($preview) + [
            'delivery' => [
                'name' => $address['delivery_name'],
                'street' => $address['delivery_street'],
                'houseNumber' => $address['delivery_house_number'],
                'postalCode' => $address['delivery_postal_code'],
                'city' => $address['delivery_city']
            ],
            'checkoutToken' => $checkout['token']
        ], JSON_UNESCAPED_UNICODE);
    }

    private static function order($customerId, $data) {
        $preview = OrderController::takePreview($data->checkoutToken ?? null);
        if ($preview === null) {
            self::error(403, 'invalid_token', 'Znova odpri predračun.');
            return;
        }
        $orderId = OrderDB::insert($customerId, $preview);
        if ($orderId === null) {
            self::error(409, 'checkout_changed', 'Podatki so se spremenili. Preveri nov predračun.');
            return;
        }
        http_response_code(201);
        echo json_encode([
            'id' => (int) $orderId, 'status' => 'pending',
            'totalEur' => self::euros($preview['totalCents'])
        ]);
    }

    // Košarica in predračun imata enako obliko postavk.
    private static function summary($cart) {
        $items = [];
        foreach ($cart['items'] as $item) {
            $items[] = [
                'coffeeId' => (int) $item['coffee_id'],
                'name' => $item['name'],
                'weightGrams' => (int) $item['weight_grams'],
                'active' => (bool) $item['active'],
                'quantity' => (int) $item['quantity'],
                'priceEur' => $item['price_eur'],
                'subtotalEur' => self::euros($item['subtotal_cents'])
            ];
        }
        return ['items' => $items, 'totalEur' => self::euros($cart['totalCents'])];
    }

    private static function euros($cents) {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }
}
