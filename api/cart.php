<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); header('Allow: POST'); echo json_encode(['ok' => false, 'message' => '请求方式无效。'], JSON_UNESCAPED_UNICODE); exit; }
$token = $_POST['csrf_token'] ?? null;
if (!is_string($token) || !csrf_valid($token)) { http_response_code(403); echo json_encode(['ok' => false, 'message' => '页面已过期，请刷新后重试。'], JSON_UNESCAPED_UNICODE); exit; }
$action = $_POST['action'] ?? '';
if (!is_string($action) || !in_array($action, ['add', 'update', 'remove', 'clear'], true)) { http_response_code(400); echo json_encode(['ok' => false, 'message' => '请求无效，请重试。'], JSON_UNESCAPED_UNICODE); exit; }
[$ok, $message] = cart_apply($action, $_POST['product_id'] ?? '', $_POST['quantity'] ?? null, $_POST['sale_unit'] ?? null);
if (!$ok) { http_response_code(422); echo json_encode(['ok' => false, 'message' => $message], JSON_UNESCAPED_UNICODE); exit; }
$result = ['ok' => true, 'message' => $message, 'count' => cart_count()];
if ($action !== 'add') {
    $items = cart_items();
    $totalTenths = array_sum(array_map('item_weight_g', $items));
    $totalSen = 0;
    foreach ($items as $item) { $totalSen += item_total_sen($item); }
    ob_start();
    include __DIR__ . '/../components/cart-content.php';
    $result['html'] = ob_get_clean();
}
echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
