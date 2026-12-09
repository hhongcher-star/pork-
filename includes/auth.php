<?php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../config/database.php';
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');

function is_admin(): bool { return isset($_SESSION['admin_id']) && is_int($_SESSION['admin_id']); }
/** A private entry link adds a separate barrier before the existing login. */
function admin_entry_hash(): ?string {
    $configured = getenv('SFM_ADMIN_ENTRY_HASH');
    if ($configured === false || $configured === '') { $configured = sfm_private_config()['SFM_ADMIN_ENTRY_HASH'] ?? null; }
    if (($configured === null || $configured === '') && PHP_SAPI === 'cli-server' && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
        $localFile = __DIR__ . '/../config/local-preview.php';
        if (is_file($localFile)) {
            $local = require $localFile;
            if (is_array($local)) { $configured = $local['SFM_ADMIN_ENTRY_HASH'] ?? null; }
        }
    }
    if ($configured === null || $configured === '') {
        // Keep this computer's loopback-only PHP preview usable without deployment secrets.
        if (PHP_SAPI === 'cli-server' && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { return null; }
        return '';
    }
    return is_string($configured) && preg_match('/^[a-f0-9]{64}$/D', $configured) ? $configured : '';
}
function require_admin_entry(): void {
    // A short, memorable entry grants access to the normal password login.
    if (($_SESSION['admin_entry_open'] ?? false) === true) { return; }
    $expected = admin_entry_hash();
    if ($expected === null) { return; }
    $access = $_SESSION['admin_entry_hash'] ?? null;
    if ($expected === '' || !is_string($access) || !hash_equals($expected, $access)) {
        http_response_code(404);
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
        exit('页面不存在。');
    }
}
function require_admin(): void {
    require_admin_entry();
    if (!is_admin()) { header('Location: ' . url('admin/login.php')); exit; }
}

/** Throttle by direct client address across sessions and account names. */
function admin_login(string $email, string $password): bool {
    $db = database();
    $ip = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $db->beginTransaction();
    try {
        $stmt = $db->prepare('INSERT INTO admin_login_attempts (ip_hash, attempts, window_started) VALUES (?, 0, NOW()) ON DUPLICATE KEY UPDATE ip_hash = VALUES(ip_hash)');
        $stmt->execute([$ip]);
        $stmt = $db->prepare('SELECT attempts, window_started < DATE_SUB(NOW(), INTERVAL 15 MINUTE) AS expired FROM admin_login_attempts WHERE ip_hash = ? FOR UPDATE');
        $stmt->execute([$ip]);
        $limit = $stmt->fetch();
        if ((int) $limit['expired'] === 1) {
            $db->prepare('UPDATE admin_login_attempts SET attempts = 0, window_started = NOW() WHERE ip_hash = ?')->execute([$ip]);
            $limit['attempts'] = 0;
        }
        if ((int) $limit['attempts'] >= 5) { $db->commit(); return false; }
        $stmt = $db->prepare('SELECT id, password_hash FROM admins WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $admin = $stmt->fetch();
        $hash = $admin['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $valid = password_verify($password, $hash) && $admin !== false;
        if ($valid) { $db->prepare('DELETE FROM admin_login_attempts WHERE ip_hash = ?')->execute([$ip]); }
        else { $db->prepare('UPDATE admin_login_attempts SET attempts = attempts + 1 WHERE ip_hash = ?')->execute([$ip]); }
        $db->commit();
        if ($valid) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $admin['id'];
            $_SESSION['admin_email'] = $email;
            unset($_SESSION['csrf_token']);
        }
        return $valid;
    } catch (Throwable $exception) {
        if ($db->inTransaction()) { $db->rollBack(); }
        throw $exception;
    }
}
