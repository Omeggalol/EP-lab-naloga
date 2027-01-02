<?php

require_once __DIR__ . '/AbstractDB.php';

class CertificateDB extends AbstractDB {

    public static function byEmail($email) {
        $rows = parent::query(
            "SELECT id, role, password_hash FROM users
             WHERE email = :email AND role IN ('admin', 'seller') AND active = 1",
            ['email' => $email]
        );
        return $rows[0] ?? null;
    }

    public static function getUser($fingerprint, $role = null) {
        $rows = parent::query(
            "SELECT u.id, u.first_name, u.last_name, u.email, u.role, SHA2(u.password_hash, 256) AS password_version
             FROM certificates c JOIN users u ON u.id = c.user_id
             WHERE c.fingerprint_sha256 = :fingerprint AND c.revoked_at IS NULL
               AND u.role IN ('admin', 'seller') AND u.active = 1",
            ['fingerprint' => $fingerprint]
        );
        $user = $rows[0] ?? null;
        if ($role !== null && $user !== null && $user['role'] !== $role) {
            return null;
        }
        return $user;
    }
}
