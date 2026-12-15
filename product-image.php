<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/product-images.php';
$name = $_GET['f'] ?? '';
if (!is_string($name) || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $name, $match)) { http_response_code(404); exit; }
try { $path = product_upload_directory() . DIRECTORY_SEPARATOR . $name; }
catch (Throwable $exception) { http_response_code(404); exit; }
if (!is_file($path) || !is_readable($path)) { http_response_code(404); exit; }
$mime = ['jpg'=>'image/jpeg', 'png'=>'image/png', 'webp'=>'image/webp'][$match[1]];
header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-cache, must-revalidate');
header('Content-Length: ' . filesize($path));
readfile($path);
