<?php

require_once __DIR__ . '/AbstractDB.php';

class CustomerDB extends AbstractDB {

    // Pri prijavi poiščemo račun po e-pošti.
    public static function getByEmail($email) {
        $rows = parent::query(
            "SELECT u.id, u.password_hash
             FROM users u JOIN customers c ON c.user_id = u.id
             WHERE u.email = :email AND u.role = 'customer' AND u.active = 1",
            ['email' => $email]
        );
        return $rows[0] ?? null;
    }

    public static function getPasswordHash($id) {
        $rows = parent::query(
            "SELECT u.password_hash
             FROM users u JOIN customers c ON c.user_id = u.id
             WHERE u.id = :id AND u.role = 'customer' AND u.active = 1",
            ['id' => $id]
        );
        return $rows[0]['password_hash'] ?? null;
    }

    public static function updatePassword($id, $currentHash, $newPassword) {
        // Če se je geslo od preverjanja že spremenilo, ga ne prepišemo.
        $stmt = self::getConnection()->prepare(
            "UPDATE users u JOIN customers c ON c.user_id = u.id
             SET u.password_hash = :new_hash
             WHERE u.id = :id AND u.role = 'customer' AND u.active = 1
               AND CAST(u.password_hash AS BINARY) = :current_hash"
        );
        $stmt->execute([
            'id' => $id,
            'current_hash' => $currentHash,
            'new_hash' => password_hash($newPassword, PASSWORD_DEFAULT)
        ]);
        return $stmt->rowCount() === 1;
    }

    public static function get($id) {
        $rows = parent::query(
            "SELECT u.id, u.first_name
             FROM users u JOIN customers c ON c.user_id = u.id
             WHERE u.id = :id AND u.role = 'customer' AND u.active = 1",
            ['id' => $id]
        );
        return $rows[0] ?? null;
    }

    public static function getProfile($id) {
        $rows = parent::query(
            "SELECT u.first_name, u.last_name, u.email, c.street, c.house_number, c.postal_code
             FROM users u JOIN customers c ON c.user_id = u.id
             WHERE u.id = :id AND u.role = 'customer' AND u.active = 1",
            ['id' => $id]
        );
        return $rows[0] ?? null;
    }

    // Obrazec pošlje vsa polja, PATCH pa samo spremembe. COALESCE pri
    // manjkajočem polju ohrani trenutno vrednost v bazi.
    public static function update($id, array $data, $includeInactive = false) {
        // Prodajalec lahko popravi tudi podatke deaktivirane stranke.
        $active = $includeInactive ? '' : ' AND u.active = 1';
        try {
            parent::modify(
                "UPDATE users u JOIN customers c ON c.user_id = u.id
                 SET u.first_name = COALESCE(:first_name, u.first_name),
                     u.last_name = COALESCE(:last_name, u.last_name),
                     u.email = COALESCE(:email, u.email),
                     c.street = COALESCE(:street, c.street),
                     c.house_number = COALESCE(:house_number, c.house_number),
                     c.postal_code = COALESCE(:postal_code, c.postal_code)
                 WHERE u.id = :id AND u.role = 'customer'" . $active,
                [
                    'id' => $id,
                    'first_name' => $data['first_name'] ?? null,
                    'last_name' => $data['last_name'] ?? null,
                    'email' => $data['email'] ?? null,
                    'street' => $data['street'] ?? null,
                    'house_number' => $data['house_number'] ?? null,
                    'postal_code' => $data['postal_code'] ?? null
                ]
            );
            return true;
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 1062) {
                return false; // E-poštni naslov že pripada drugemu računu.
            }
            throw $error;
        }
    }

    // Vrne ID nove stranke ali null, če je e-poštni naslov že zaseden.
    public static function insert(array $data) {
        $hash = password_hash($data['password'], PASSWORD_DEFAULT);
        $db = self::getConnection();
        $db->beginTransaction();
        try {
            $id = parent::modify(
                "INSERT INTO users (email, password_hash, first_name, last_name, role)
                 VALUES (:email, :password_hash, :first_name, :last_name, 'customer')",
                [
                    'email' => $data['email'],
                    'password_hash' => $hash,
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name']
                ]
            );
            parent::modify(
                'INSERT INTO customers (user_id, street, house_number, postal_code)
                 VALUES (:user_id, :street, :house_number, :postal_code)',
                [
                    'user_id' => $id,
                    'street' => $data['street'],
                    'house_number' => $data['house_number'],
                    'postal_code' => $data['postal_code']
                ]
            );
            $db->commit();
            return $id;
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            // UNIQUE na users.email velja tudi ob dveh sočasnih registracijah.
            if (!isset($id) && $error instanceof PDOException && ($error->errorInfo[1] ?? null) === 1062) {
                return null;
            }
            throw $error;
        }
    }
}
