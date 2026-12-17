<?php

require_once __DIR__ . '/OrderDB.php';
require_once __DIR__ . '/CoffeeDB.php';

class SellerDB extends AbstractDB {

    public static function getCustomers() {
        return parent::query(
            "SELECT u.id, u.first_name, u.last_name, u.email, u.active
             FROM users u JOIN customers c ON c.user_id = u.id
             WHERE u.role = 'customer' ORDER BY u.last_name, u.first_name, u.id"
        );
    }

    public static function getCustomer($id) {
        $rows = parent::query(
            "SELECT u.id, u.first_name, u.last_name, u.email, c.street, c.house_number, c.postal_code
             FROM users u JOIN customers c ON c.user_id = u.id
             WHERE u.id = :id AND u.role = 'customer'",
            ['id' => $id]
        );
        return $rows[0] ?? null;
    }

    public static function setCustomerActive($id, $active) {
        parent::modify(
            "UPDATE users SET active = :active WHERE id = :id AND role = 'customer'",
            ['id' => $id, 'active' => $active]
        );
    }

    public static function getCoffees() {
        return parent::query(
            "SELECT id, name, weight_grams, price_eur, active, origin FROM coffees ORDER BY name, id"
        );
    }

    public static function getCoffee($id) {
        $rows = parent::query("SELECT * FROM coffees WHERE id = :id", ['id' => $id]);
        return $rows[0] ?? null;
    }

    public static function setCoffeeActive($id, $active) {
        parent::modify("UPDATE coffees SET active = :active WHERE id = :id",
            ['id' => $id, 'active' => $active]);
    }

    public static function saveCoffee($id, array $data) {
        try {
            if ($id === null) {
                parent::modify(
                    "INSERT INTO coffees (slug, name, description, origin, roast, weight_grams, price_eur)
                     VALUES (:slug, :name, :description, :origin, :roast, :weight_grams, :price_eur)", $data
                );
            } else {
                // Povezave do obstoječe kave ostanejo veljavne tudi po preimenovanju.
                parent::modify(
                    "UPDATE coffees SET name = :name, description = :description, origin = :origin,
                        roast = :roast, weight_grams = :weight_grams, price_eur = :price_eur
                     WHERE id = :id", ['id' => $id] + $data
                );
            }
            return true;
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 1062) {
                return false;
            }
            throw $error;
        }
    }

    public static function getOrders($status) {
        $sql = "SELECT o.id, o.created_at, o.status, o.delivery_name,
                       COALESCE(SUM(i.quantity * i.unit_price_eur), 0) AS total_eur
                FROM orders o LEFT JOIN order_items i ON i.order_id = o.id";
        $params = [];
        if ($status !== '') {
            $sql .= " WHERE o.status = :status";
            $params['status'] = $status;
        }
        $sql .= " GROUP BY o.id, o.created_at, o.status, o.delivery_name
                  ORDER BY (o.status = 'pending') DESC, o.created_at DESC, o.id DESC";
        return parent::query($sql, $params);
    }

    public static function getOrder($id) {
        $rows = parent::query("SELECT customer_id FROM orders WHERE id = :id", ['id' => $id]);
        return $rows ? OrderDB::get($rows[0]['customer_id'], $id) : null;
    }

    // Pogoj v UPDATE prepreči, da bi drugi prodajalec prepisal prvo odločitev.
    public static function changeOrderStatus($id, $status) {
        $previous = ['confirmed' => 'pending', 'cancelled' => 'pending', 'reversed' => 'confirmed'];
        if (!isset($previous[$status])) {
            return false;
        }
        $stmt = self::getConnection()->prepare(
            "UPDATE orders SET status = :status WHERE id = :id AND status = :previous"
        );
        $stmt->execute(['id' => $id, 'status' => $status, 'previous' => $previous[$status]]);
        return $stmt->rowCount() === 1;
    }
}
