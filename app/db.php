<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = $GLOBALS['config']['db'];
        // Zugangsdaten direkt aus der von cyon erzeugten .env-Datei lesen (Passwort nie im Code).
        if (!empty($c['env_file']) && is_readable($c['env_file'])) {
            $env = [];
            foreach (file($c['env_file'], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                if (preg_match('/^\s*([A-Z_]+)\s*=\s*(.*)\s*$/', $line, $mm)) {
                    $env[$mm[1]] = trim($mm[2], "\"'");
                }
            }
            $c['dsn'] = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $env['CYON_DB_HOST'] ?? 'localhost', $env['CYON_DB_NAME'] ?? '');
            $c['user'] = $env['CYON_DB_USER'] ?? null;
            $c['password'] = $env['CYON_DB_PASSWORD'] ?? null;
        }
        $pdo = new PDO($c['dsn'], $c['user'] ?? null, $c['password'] ?? null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function uuid(): string
{
    $b = random_bytes(16);
    $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
    $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
}
