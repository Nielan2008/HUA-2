<?php
declare(strict_types=1);

// Nooit foutdetails (paden, SQL) aan bezoekers tonen; wel loggen voor de beheerder.
ini_set('display_errors', '0');
header_remove('X-Powered-By');   // geen PHP-versie prijsgeven aan aanvallers
ini_set('log_errors', '1');
set_exception_handler(function (Throwable $e): void {
    error_log('HUA: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) http_response_code(500);
    echo 'Er ging iets mis. Probeer het later opnieuw of neem contact op met de beheerder.';
});

function config(string $key)
{
    static $cfg = null;
    if ($cfg === null) {
        $file = __DIR__ . '/config.php';
        // Nooit stil terugvallen op config.example.php (root zonder wachtwoord, mail alleen in een log).
        if (!is_file($file)) throw new RuntimeException('config.php ontbreekt: kopieer config.example.php naar config.php en vul hem in.');
        $cfg = require $file;
    }
    return $cfg[$key] ?? null;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . config('db_host') . ';dbname=' . config('db_name') . ';charset=utf8mb4',
            config('db_user'),
            config('db_pass'),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }
    return $pdo;
}

function query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function setting(string $key, string $lang = ''): string
{
    $v = query('SELECT value FROM settings WHERE `key` = ? AND lang = ?', [$key, $lang])->fetchColumn();
    return $v === false ? '' : (string)$v;
}

function save_setting(string $key, string $lang, string $value): void
{
    query('INSERT INTO settings (`key`, lang, value) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$key, $lang, $value]);
}
