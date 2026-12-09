<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
http_response_code(503);
header('Content-Type: text/plain; charset=utf-8');
echo '管理后台尚未开放。';
