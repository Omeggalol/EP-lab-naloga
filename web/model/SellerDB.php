<?php

require_once __DIR__ . '/OrderDB.php';
require_once __DIR__ . '/CoffeeDB.php';
require_once __DIR__ . '/../service/CoffeeImages.php';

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

    public static function getCoffeeImages($id) {
        return parent::query(
            'SELECT id, path, alt_text, position FROM images WHERE coffee_id = :id ORDER BY position',
            ['id' => $id]
        );
    }

    public static function saveCoffee($id, array $data, array $images = [], array $remove = []) {
        $db = self::getConnection();
        $stored = [];
        $obsolete = [];
        $db->beginTransaction();
        try {
            if ($id === null) {
                $id = parent::modify(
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
            if ($images || $remove) {
                $obsolete = self::saveImages($id, $data['name'], $images, $remove);
                foreach ($images as $image) {
                    CoffeeImages::store($image);
                    $stored[] = $image['path'];
                }
            }
            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            foreach ($stored as $path) {
                CoffeeImages::discard($path);
            }
            if ($error instanceof PDOException && ($error->errorInfo[1] ?? null) === 1062 && isset($data['slug'])) {
                return false;
            }
            throw $error;
        }
        foreach ($obsolete as $path) {
            CoffeeImages::discard($path);
        }
        return true;
    }

    private static function saveImages($coffeeId, $name, $images, $remove) {
        $current = self::getCoffeeImages($coffeeId);
        $paths = array_column($current, 'path', 'id');
        $positions = array_column($current, 'position', 'id');
        $obsolete = [];
        foreach ($remove as $imageId) {
            if ((!is_string($imageId) && !is_int($imageId)) || !isset($paths[$imageId])) {
                throw new InvalidArgumentException('Izbrana slika ne pripada tej kavi.');
            }
            parent::modify(
                'DELETE FROM images WHERE id = :id AND coffee_id = :coffee',
                ['id' => $imageId, 'coffee' => $coffeeId]
            );
            $obsolete[] = $paths[$imageId];
            unset($paths[$imageId], $positions[$imageId]);
        }
        $position = $positions ? max($positions) : 0;
        foreach ($images as $image) {
            $params = ['coffee' => $coffeeId, 'path' => $image['path'], 'alt' => 'Embalaža kave ' . $name];
            if ($image['id'] === null) {
                parent::modify(
                    'INSERT INTO images (coffee_id, path, alt_text, position)
                     VALUES (:coffee, :path, :alt, :position)',
                    $params + ['position' => ++$position]
                );
            } else {
                // Prodajalec lahko zamenja samo sliko izbrane kave. Položaj ostane isti.
                if (!isset($paths[$image['id']])) {
                    throw new InvalidArgumentException('Izbrana slika ne pripada tej kavi ali je označena za odstranitev.');
                }
                parent::modify(
                    'UPDATE images SET path = :path, alt_text = :alt WHERE id = :id AND coffee_id = :coffee',
                    $params + ['id' => $image['id']]
                );
                $obsolete[] = $paths[$image['id']];
            }
        }
        return $obsolete;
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
