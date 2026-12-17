<?php

require_once __DIR__ . '/AbstractDB.php';

class CartDB extends AbstractDB {

    // Stolpec cart_items.quantity je SMALLINT UNSIGNED.
    public const MAX_QUANTITY = 65535;

    public static function getAll($customerId, $lock = false) {
        return parent::query(
            "SELECT ci.coffee_id, ci.quantity, c.name, c.slug, c.weight_grams, c.active, c.price_eur,
                    CAST(c.price_eur * 100 AS UNSIGNED) AS price_cents,
                    (SELECT path FROM images WHERE coffee_id = c.id ORDER BY position LIMIT 1) AS path
             FROM cart_items ci JOIN coffees c ON c.id = ci.coffee_id
             WHERE ci.customer_id = :customer_id
             ORDER BY c.name, c.id" . ($lock ? ' FOR UPDATE' : ''),
            ['customer_id' => $customerId]
        );
    }

    // Košarica in predračun uporabljata isti izračun v centih.
    public static function summary($customerId, $lock = false) {
        $items = self::getAll($customerId, $lock);
        $total = 0;
        $canCheckout = !empty($items);
        foreach ($items as $key => $item) {
            if (!$item['active']) {
                $canCheckout = false;
            }
            $subtotal = $item['active'] ? $item['price_cents'] * $item['quantity'] : 0;
            $items[$key]['subtotal_cents'] = $subtotal;
            $total += $subtotal;
        }
        return ['items' => $items, 'totalCents' => $total, 'canCheckout' => $canCheckout];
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

    // PUT nastavi končno količino. Ponovitev iste zahteve ne doda novega kosa.
    public static function setQuantity($customerId, $coffeeId, $quantity) {
        $stmt = self::getConnection()->prepare(
            "INSERT INTO cart_items (customer_id, coffee_id, quantity)
             SELECT :customer_id, id, :quantity FROM coffees WHERE id = :coffee_id AND active = 1
             ON DUPLICATE KEY UPDATE quantity = :new_quantity"
        );
        $stmt->execute([
            'customer_id' => $customerId, 'coffee_id' => $coffeeId,
            'quantity' => $quantity, 'new_quantity' => $quantity
        ]);
        if ($stmt->rowCount() > 0) {
            return true;
        }
        // MySQL vrne 0 tudi, ko je količina že prava.
        return !empty(parent::query(
            'SELECT id FROM coffees WHERE id = :id AND active = 1', ['id' => $coffeeId]
        ));
    }

    public static function remove($customerId, $coffeeId) {
        $stmt = self::getConnection()->prepare(
            'DELETE FROM cart_items WHERE customer_id = :customer_id AND coffee_id = :coffee_id'
        );
        $stmt->execute(['customer_id' => $customerId, 'coffee_id' => $coffeeId]);
        return $stmt->rowCount() > 0;
    }

    public static function clear($customerId) {
        parent::modify('DELETE FROM cart_items WHERE customer_id = :customer_id', ['customer_id' => $customerId]);
    }
}
