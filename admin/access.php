<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');

$key = $_GET['key'] ?? null;
$expected = admin_entry_hash();
if (!is_string($key) || !preg_match('/^[a-f0-9]{64}$/D', $key) || !is_string($expected) || $expected === '' || !hash_equals($expected, hash('sha256', $key))) {
    http_response_code(404);
    exit('页面不存在。');
}
session_regenerate_id(true);
$_SESSION['admin_entry_hash'] = $expected;
header('Location: ' . url('admin/login.php'), true, 303);
exit;
