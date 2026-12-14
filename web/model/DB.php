<?php

declare(strict_types=1);

final class DB
{
    private static ?PDO $connection = null;

    public static function getInstance(): PDO
    {
        if (self::$connection === null) {
            $host = getenv('ZRNO_DB_HOST') ?: '127.0.0.1';
            $port = getenv('ZRNO_DB_PORT') ?: '3306';
            $database = getenv('ZRNO_DB_NAME') ?: 'zrno';
            $user = getenv('ZRNO_DB_USER');
            $password = getenv('ZRNO_DB_PASSWORD');

            if ($user === false || $user === '' || $password === false) {
                throw new RuntimeException('Nastavi ZRNO_DB_USER in ZRNO_DB_PASSWORD.');
            }

            self::$connection = new PDO(
                "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
                $user,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ],
            );
        }

        return self::$connection;
    }
}
