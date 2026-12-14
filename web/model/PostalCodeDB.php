<?php

require_once __DIR__ . '/AbstractDB.php';

class PostalCodeDB extends AbstractDB {

    public static function getAll() {
        return parent::query('SELECT code, city FROM postal_codes ORDER BY code');
    }

    public static function get($code) {
        $rows = parent::query('SELECT code, city FROM postal_codes WHERE code = :code',
            ['code' => $code]);
        return $rows[0] ?? null;
    }
}
