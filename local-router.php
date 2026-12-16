<?php
declare(strict_types=1);

// Router for the PHP development server; Apache uses .htaccess instead.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (is_string($path) && preg_match('~^/(products|product-details|about|contact|cart|checkout|order-success|login|register|my-orders)/?$~D', $path, $match)) {
    $_SERVER['SCRIPT_NAME'] = '/' . $match[1] . '.php';
    require __DIR__ . '/' . $match[1] . '.php';
    return true;
}
return false;
