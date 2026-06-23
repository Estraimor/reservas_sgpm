<?php
declare(strict_types=1);

final class DB
{
    private static ?PDO $pdo = null;

    public static function conn(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $cfg = self::loadEnvFile(__DIR__ . '/../.env');

        $host    = $cfg['DB_HOST']    ?? 'localhost';
        $db      = $cfg['DB_NAME']    ?? '';
        $user    = $cfg['DB_USER']    ?? '';
        $pass    = $cfg['DB_PASS']    ?? '';
        $charset = $cfg['DB_CHARSET'] ?? 'utf8mb4';

        $dsn = "mysql:host={$host};dbname={$db};charset={$charset}";

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        self::$pdo = new PDO($dsn, $user, $pass, $options);
        self::$pdo->exec("SET time_zone = '-03:00'");

        return self::$pdo;
    }

    private static function loadEnvFile(string $path): array
    {
        $out = [];

        if (!is_readable($path)) {
            http_response_code(500);
            exit('Falta el archivo .env (copia .env.example a .env)');
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) continue;

            $pos = strpos($line, '=');
            if ($pos === false) continue;

            $key = trim(substr($line, 0, $pos));
            $val = trim(substr($line, $pos + 1));
            $val = trim($val, "\"'");

            $out[$key] = $val;
        }

        return $out;
    }
}
