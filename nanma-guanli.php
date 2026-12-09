<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
session_regenerate_id(true);
$_SESSION['admin_entry_open'] = true;
header('Location: ' . url('admin/login.php'), true, 303);
exit;
