<?php
declare(strict_types=1);
require_once __DIR__ . '/private-config.php';
// Hosting defaults are used only when no environment or private setting is provided.
function database(): PDO {
    static $connection = null;
    if ($connection instanceof PDO) { return $connection; }
    // An optional local preview configuration applies only to PHP's built-in
    // server and loopback requests. Server environment variables take priority.
    $local = [];
    $localFile = __DIR__ . '/local-preview.php';
    if (PHP_SAPI === 'cli-server' && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) && is_file($localFile)) {
        $local = require $localFile;
        if (!is_array($local)) { $local = []; }
    }
    $private = sfm_private_config();
    $host = getenv('DB_HOST') !== false ? getenv('DB_HOST') : ($local['DB_HOST'] ?? $private['DB_HOST'] ?? 'localhost');
    $name = getenv('DB_NAME') !== false ? getenv('DB_NAME') : ($local['DB_NAME'] ?? $private['DB_NAME'] ?? 'u751690829_port');
    $user = getenv('DB_USER') !== false ? getenv('DB_USER') : ($local['DB_USER'] ?? $private['DB_USER'] ?? 'u751690829_port');
    $pass = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : ($local['DB_PASSWORD'] ?? $private['DB_PASSWORD'] ?? 'Sfm!IgZoLANyNIs9Xy9bPe');
    if ($name === '' || $user === '') { throw new RuntimeException('Database environment variables are not configured.'); }
    return $connection = new PDO("mysql:host={$host};dbname={$name};charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
}
