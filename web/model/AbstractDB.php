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

    // Po INSERT takoj preberemo ID na isti povezavi.
    protected static function modify($sql, array $params = []) {
        $db = self::getConnection();
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $db->lastInsertId();
    }
}
