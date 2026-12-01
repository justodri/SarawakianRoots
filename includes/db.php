<?php
declare(strict_types=1);

$configPath = __DIR__ . '/config.php';
if (!file_exists($configPath)) {
    throw new RuntimeException('Missing includes/config.php. Copy includes/config.example.php to includes/config.php first.');
}

$config = require $configPath;

if (!empty($config['timezone'])) {
    date_default_timezone_set($config['timezone']);
}

$host    = $config['db_host'] ?? '127.0.0.1';
$port    = (int)($config['db_port'] ?? 3306);
$dbname  = $config['db_name'] ?? 'sarawakian_roots';
$user    = $config['db_user'] ?? 'root';
$pass    = $config['db_pass'] ?? '';
$charset = $config['db_charset'] ?? 'utf8mb4';

$dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $dbname, $charset);

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$pdo = new PDO($dsn, $user, $pass, $options);

if (!empty($config['db_time_zone'])) {
    $stmt = $pdo->prepare('SET time_zone = :tz');
    $stmt->execute([':tz' => $config['db_time_zone']]);
}

return $pdo;