<?php

require_once __DIR__ . '/DB.php';

abstract class AbstractDB {

    public static function getConnection() {
        return DB::getInstance();
    }

    // Parametri so poimenovani, npr. :slug v SQL in "slug" v polju.
    protected static function query($sql, array $params = []) {
        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static abstract function get($id);
    public static abstract function getAll();
}
