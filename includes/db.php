<?php
declare(strict_types=1);

/**
 * includes/db.php  -  shared PDO connection (owner: M1).
 *
 * USE EITHER WAY (both give the same connection, it is only opened once):
 *     $pdo = require __DIR__ . '/../includes/db.php';     // adjust the path
 *   or
 *     require_once __DIR__ . '/../includes/db.php';
 *     $pdo = db();
 *
 * Do NOT write  $pdo = require_once ...  (PHP returns true the 2nd time).
 *
 * Settings come from includes/config.php (copy includes/config.example.php).
 * config.php is NOT in Git. Lookup order:
 *   1. file named in the SR_CONFIG_FILE environment variable
 *   2. <above the web root>/sr-config/config.php   (best for the live host)
 *   3. includes/config.php                          (XAMPP / simple setup)
 *
 * If the database is down or the password is wrong, you might see a short
 * 503 page (or JSON for /api/ calls). The real reason goes to a
 * private log, never to the browser.
 */

if (!function_exists('sr_db_config_path')) {

    function sr_db_config_path(): ?string
    {
        $candidates = [
            getenv('SR_CONFIG_FILE') ?: null,
            dirname(__DIR__, 2) . '/sr-config/config.php',
            __DIR__ . '/config.php',
        ];
        foreach ($candidates as $path) {
            if ($path !== null && is_file($path)) {
                return $path;
            }
        }
        return null;
    }

    function sr_db_log(string $message, ?string $logFile): void
    {
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
        if ($logFile !== null && $logFile !== '' && @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX) !== false) {
            return;
        }
        error_log('[SarawakianRoots] ' . $message);   // PHP error log (not shown to visitors)
    }

    function sr_db_fail(string $reason, ?string $logFile = null): void
    {
        sr_db_log($reason, $logFile);                 // reason only, never a stack trace
        $wantsJson = str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
        if (!headers_sent()) {
            http_response_code(503);
            header('Retry-After: 30');
            header($wantsJson ? 'Content-Type: application/json; charset=utf-8'
                              : 'Content-Type: text/html; charset=utf-8');
        }
        $msg = 'We could not reach the database. Please try again in a moment.';
        echo $wantsJson
            ? json_encode(['error' => $msg])
            : '<!doctype html><meta charset="utf-8"><title>Temporarily unavailable</title>'
              . '<body style="font-family:sans-serif;max-width:32rem;margin:4rem auto;padding:0 1rem">'
              . '<h1>Temporarily unavailable</h1><p>' . $msg . '</p></body>';
        exit;
    }

    function sr_db_connect(): PDO
    {
        static $pdo = null;
        if ($pdo instanceof PDO) {
            return $pdo;
        }

        $path = sr_db_config_path();
        if ($path === null) {
            sr_db_fail('Missing config.php. Copy includes/config.example.php to includes/config.php.');
        }
        $config  = require $path;
        $logFile = is_array($config) ? ($config['log_file'] ?? null) : null;
        if (!is_array($config)) {
            sr_db_fail('config.php must return an array.');
        }

        if (!empty($config['timezone'])) {
            date_default_timezone_set((string)$config['timezone']);
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['db_host'] ?? '127.0.0.1',
            (int)($config['db_port'] ?? 3306),
            $config['db_name'] ?? 'sarawakian_roots',
            $config['db_charset'] ?? 'utf8mb4'
        );

        try {
            $pdo = new PDO($dsn, (string)($config['db_user'] ?? 'root'), (string)($config['db_pass'] ?? ''), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_TIMEOUT            => 5,
            ]);
            $tz = (string)($config['db_time_zone'] ?? '');
            if ($tz !== '' && preg_match('/^[+-]\d{2}:\d{2}$/', $tz)) {
                $pdo->exec("SET time_zone = '" . $tz . "'");
            }
        } catch (Throwable $e) {
            $pdo = null;
            sr_db_fail('DB connection failed: ' . $e->getMessage(), $logFile);   // message only
        }
        return $pdo;
    }

    function db(): PDO
    {
        return sr_db_connect();
    }
}

return sr_db_connect();