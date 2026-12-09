<?php
declare(strict_types=1);

/** Load optional settings from a file outside the site's public document root. */
function sfm_private_config(): array {
    static $config = null;
    if ($config !== null) { return $config; }
    $config = [];
    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $explicit = getenv('SFM_CONFIG_FILE');
    if ($explicit !== false && $explicit !== '') {
        $path = $explicit;
    } elseif ($documentRoot !== false) {
        $path = dirname($documentRoot) . DIRECTORY_SEPARATOR . 'southern-fresh-config.php';
    } else { return $config; }
    if (!is_file($path)) { return $config; }
    $resolved = realpath($path);
    if ($resolved === false) { throw new RuntimeException('Private configuration path is invalid.'); }
    $normalize = static fn(string $p): string => rtrim(str_replace('\\', '/', PHP_OS_FAMILY === 'Windows' ? strtolower($p) : $p), '/');
    if ($documentRoot !== false && ($normalize($resolved) === $normalize($documentRoot) || str_starts_with($normalize($resolved), $normalize($documentRoot) . '/'))) {
        throw new RuntimeException('Private configuration must be outside the web document root.');
    }
    $loaded = require $resolved;
    if (!is_array($loaded)) { throw new RuntimeException('Private configuration is invalid.'); }
    return $config = $loaded;
}
