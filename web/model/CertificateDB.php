<?php

require_once __DIR__ . '/AbstractDB.php';

class CertificateDB extends AbstractDB {

    public static function getUser($fingerprint, $role) {
        $rows = parent::query(
            "SELECT u.id, u.first_name, u.last_name, u.email
             FROM certificates c JOIN users u ON u.id = c.user_id
             WHERE c.fingerprint_sha256 = :fingerprint AND c.revoked_at IS NULL
               AND u.role = :role AND u.active = 1",
            ['fingerprint' => $fingerprint, 'role' => $role]
        );
        return $rows[0] ?? null;
    }
}
