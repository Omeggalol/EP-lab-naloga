<?php

require_once __DIR__ . '/AbstractDB.php';

class CartDB extends AbstractDB {

    // Stolpec cart_items.quantity je SMALLINT UNSIGNED.
    public const MAX_QUANTITY = 65535;

    public static function getAll($customerId) {
        return parent::query(
            "SELECT ci.coffee_id, ci.quantity, c.name, c.slug, c.weight_grams, c.active,
                    CAST(c.price_eur * 100 AS UNSIGNED) AS price_cents,
                    (SELECT path FROM images WHERE coffee_id = c.id ORDER BY position LIMIT 1) AS path
             FROM cart_items ci JOIN coffees c ON c.id = ci.coffee_id
             WHERE ci.customer_id = :customer_id
             ORDER BY c.name, c.id",
            ['customer_id' => $customerId]
        );
    }

    public static function add($customerId, $coffeeId) {
        // Ključ (customer_id, coffee_id) združi ponovne klike v eno postavko.
        $stmt = self::getConnection()->prepare(
            "INSERT INTO cart_items (customer_id, coffee_id, quantity)
             SELECT :customer_id, id, 1 FROM coffees WHERE id = :coffee_id AND active = 1
             ON DUPLICATE KEY UPDATE quantity = IF(quantity < :maximum, quantity + 1, quantity)"
        );
        $stmt->execute([
            'customer_id' => $customerId, 'coffee_id' => $coffeeId, 'maximum' => self::MAX_QUANTITY
        ]);
        return $stmt->rowCount() > 0;
    }

    public static function update($customerId, $coffeeId, $quantity) {
        $stmt = self::getConnection()->prepare(
            "UPDATE cart_items ci JOIN coffees c ON c.id = ci.coffee_id
             SET ci.quantity = :quantity
             WHERE ci.customer_id = :customer_id AND ci.coffee_id = :coffee_id AND c.active = 1"
        );
        $stmt->execute(['customer_id' => $customerId, 'coffee_id' => $coffeeId, 'quantity' => $quantity]);
        return $stmt->rowCount() > 0;
    }

    public static function remove($customerId, $coffeeId) {
        parent::modify(
            'DELETE FROM cart_items WHERE customer_id = :customer_id AND coffee_id = :coffee_id',
            ['customer_id' => $customerId, 'coffee_id' => $coffeeId]
        );
    }

    public static function clear($customerId) {
        parent::modify('DELETE FROM cart_items WHERE customer_id = :customer_id', ['customer_id' => $customerId]);
    }
}
