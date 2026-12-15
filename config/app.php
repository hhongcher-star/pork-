<?php
declare(strict_types=1);
// Change BASE_PATH only when the site is installed in a subdirectory, e.g. /meat.
const BASE_PATH = '';
const SITE_NAME = '南马鲜肉批发';
const WHATSAPP_URL = 'https://wa.me/60127588058';
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Lax']);
    session_start();
}
// Dynamic pages contain session-specific carts and must not be reused by caches.
header('Cache-Control: private, no-store, max-age=0');
