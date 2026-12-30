<?php

require_once __DIR__ . '/CartDB.php';

class OrderDB extends AbstractDB {

    public const STATUSES = [
        'pending' => 'Oddano',
        'confirmed' => 'Potrjeno',
        'cancelled' => 'Preklicano',
        'reversed' => 'Stornirano'
    ];

    public static function getAll($customerId) {
        return parent::query(
            "SELECT o.id, o.created_at, o.status,
                    COALESCE(SUM(i.quantity * i.unit_price_eur), 0) AS total_eur
             FROM orders o LEFT JOIN order_items i ON i.order_id = o.id
             WHERE o.customer_id = :customer_id
             GROUP BY o.id, o.created_at, o.status
             ORDER BY o.created_at DESC, o.id DESC",
            ['customer_id' => $customerId]
        );
    }

    public static function get($customerId, $orderId) {
        // Pred branjem postavk preverimo, ali naročilo pripada prijavljeni stranki.
        $rows = parent::query(
            "SELECT id, created_at, status, delivery_name, delivery_street,
                    delivery_house_number, delivery_postal_code, p.city AS delivery_city
             FROM orders o JOIN postal_codes p ON p.code = o.delivery_postal_code
             WHERE id = :id AND customer_id = :customer_id",
            ['id' => $orderId, 'customer_id' => $customerId]
        );
        if (!$rows) {
            return null;
        }

        $order = $rows[0];
        $order['items'] = parent::query(
            "SELECT coffee_id, coffee_name, quantity, unit_price_eur,
                    CAST(quantity * unit_price_eur * 100 AS UNSIGNED) AS subtotal_cents
             FROM order_items WHERE order_id = :id ORDER BY coffee_name, coffee_id",
            ['id' => $order['id']]
        );
        $order['total_cents'] = array_sum(array_column($order['items'], 'subtotal_cents'));
        return $order;
    }

    public static function getPreview($customerId, $lock = false) {
        $rows = parent::query(
            "SELECT u.id AS customer_id, CONCAT(u.first_name, ' ', u.last_name) AS delivery_name,
                    c.street AS delivery_street, c.house_number AS delivery_house_number,
                    p.code AS delivery_postal_code, p.city AS delivery_city
             FROM users u JOIN customers c ON c.user_id = u.id
             JOIN postal_codes p ON p.code = c.postal_code
             WHERE u.id = :id AND u.role = 'customer' AND u.active = 1" . ($lock ? ' FOR SHARE' : ''),
            ['id' => $customerId]
        );
        $cart = CartDB::summary($customerId, $lock);
        if (!$rows || !$cart['canCheckout']) {
            return null;
        }
        // Fotografija in povezava do kataloga nista del predračuna.
        foreach ($cart['items'] as $key => $item) {
            unset($cart['items'][$key]['path'], $cart['items'][$key]['slug']);
        }
        return ['delivery' => $rows[0], 'items' => $cart['items'], 'totalCents' => $cart['totalCents']];
    }

    public static function insert($customerId, array $preview) {
        $db = self::getConnection();
        $db->beginTransaction();
        try {
            // Med oddajo zaklenemo postavke in preverimo, ali predračun še velja.
            $current = self::getPreview($customerId, true);
            if ($current !== $preview) {
                $db->rollBack();
                return null;
            }

            // Privzeto stanje novega naročila v tabeli orders je pending.
            $delivery = $current['delivery'];
            unset($delivery['delivery_city']); // Kraj ob prikazu preberemo iz šifranta.
            $orderId = parent::modify(
                "INSERT INTO orders (customer_id, delivery_name, delivery_street, delivery_house_number,
                                     delivery_postal_code)
                 VALUES (:customer_id, :delivery_name, :delivery_street, :delivery_house_number,
                         :delivery_postal_code)",
                $delivery
            );
            foreach ($current['items'] as $item) {
                parent::modify(
                    "INSERT INTO order_items (order_id, coffee_id, coffee_name, unit_price_eur, quantity)
                     VALUES (:order_id, :coffee_id, :coffee_name, :unit_price_eur, :quantity)",
                    [
                        'order_id' => $orderId,
                        'coffee_id' => $item['coffee_id'],
                        'coffee_name' => $item['name'],
                        'unit_price_eur' => $item['price_eur'],
                        'quantity' => $item['quantity']
                    ]
                );
            }
            CartDB::clear($customerId);
            $db->commit();
            return $orderId;
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }
    }
}
