<?php

require_once __DIR__ . '/AbstractDB.php';

class AdminDB extends AbstractDB {

    public static function getSellers() {
        return parent::query(
            "SELECT id, first_name, last_name, email, active
             FROM users WHERE role = 'seller' ORDER BY last_name, first_name, id"
        );
    }

    public static function getSeller($id) {
        $rows = parent::query(
            "SELECT u.id, u.first_name, u.last_name, u.email, HEX(c.fingerprint_sha256) AS fingerprint
             FROM users u LEFT JOIN certificates c ON c.user_id = u.id AND c.revoked_at IS NULL
             WHERE u.id = :id AND u.role = 'seller'",
            ['id' => $id]
        );
        return $rows[0] ?? null;
    }

    public static function setActive($id, $active) {
        parent::modify(
            "UPDATE users SET active = :active WHERE id = :id AND role = 'seller'",
            ['id' => $id, 'active' => $active]
        );
    }

    public static function updateProfile($id, $role, array $data) {
        parent::modify(
            "UPDATE users SET first_name = :first_name, last_name = :last_name, email = :email
             WHERE id = :id AND role = :role",
            ['id' => $id, 'role' => $role] + $data
        );
    }

    public static function changePassword($id, $role, $oldHash, $newHash) {
        $stmt = self::getConnection()->prepare(
            "UPDATE users SET password_hash = :newHash
             WHERE id = :id AND role = :role AND role IN ('admin', 'seller')
               AND active = 1 AND BINARY password_hash = :oldHash"
        );
        $stmt->execute(compact('id', 'role', 'oldHash', 'newHash'));
        return $stmt->rowCount() === 1;
    }

    // Račun in potrdilo vedno shranimo skupaj. Prazen odtis pri urejanju ohrani potrdilo.
    public static function saveSeller($id, array $data, $fingerprint, $password) {
        $db = self::getConnection();
        $db->beginTransaction();
        try {
            if ($id === null) {
                if (!is_string($password) || $password === '') {
                    throw new InvalidArgumentException('Manjka začetno geslo prodajalca.');
                }
                $id = parent::modify(
                    "INSERT INTO users (first_name, last_name, email, role, password_hash)
                     VALUES (:first_name, :last_name, :email, 'seller', :hash)",
                    $data + ['hash' => password_hash($password, PASSWORD_DEFAULT)]
                );
            } else {
                // Pred zamenjavo potrdila zaklenemo samo račun prodajalca.
                if (!parent::query("SELECT id FROM users WHERE id = :id AND role = 'seller' FOR UPDATE", ['id' => $id])) {
                    throw new RuntimeException('Račun prodajalca ne obstaja več.');
                }
                self::updateProfile($id, 'seller', $data);
            }
            if ($fingerprint !== null) {
                parent::modify(
                    "UPDATE certificates SET revoked_at = NOW()
                     WHERE user_id = :id AND revoked_at IS NULL",
                    ['id' => $id]
                );
                parent::modify(
                    "INSERT INTO certificates (user_id, fingerprint_sha256) VALUES (:id, :fingerprint)",
                    ['id' => $id, 'fingerprint' => $fingerprint]
                );
            }
            $db->commit();
        } catch (Throwable $error) {
            $db->rollBack();
            throw $error;
        }
    }
}
