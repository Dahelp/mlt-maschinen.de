<?php

declare(strict_types=1);

namespace Mlt;

use PDO;

final class Database
{
    private static ?PDO $connection = null;
    public static function connection(): PDO
    {
        if (self::$connection === null) {
            self::$connection = new PDO("sqlite:" . Config::storage() . "/catalog.sqlite", null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            self::$connection->exec(
                "PRAGMA foreign_keys=ON; PRAGMA journal_mode=WAL; PRAGMA busy_timeout=5000;",
            );
        }
        return self::$connection;
    }
    public static function all(string $sql, array $params = []): array
    {
        $s = self::connection()->prepare($sql);
        $s->execute($params);
        return $s->fetchAll();
    }
    public static function one(string $sql, array $params = []): ?array
    {
        return self::all($sql, $params)[0] ?? null;
    }
    public static function execute(string $sql, array $params = []): int
    {
        $s = self::connection()->prepare($sql);
        $s->execute($params);
        return $s->rowCount();
    }
    public static function id(): int
    {
        return (int) self::connection()->lastInsertId();
    }
}
