<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_admin_entry();
$token = $_POST['csrf_token'] ?? null;
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($token) || !csrf_valid($token)) { http_response_code(403); exit('请求无效。'); }
unset($_SESSION['admin_id'], $_SESSION['admin_email'], $_SESSION['csrf_token']);
session_regenerate_id(true);
header('Location: ' . url('admin/login.php'));
exit;
