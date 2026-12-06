<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';
header('Location: ' . BASE_PATH . '/about.php', true, 302);
exit;
