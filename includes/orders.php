<?php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/shipping.php';

/** Stable quote for detecting changes before a customer submits. */
function cart_quote(array $items, array $rules, string $region): string {
    $quote = [];
    foreach ($items as $item) {
        $quote[] = [$item['id'], $item['name'], $item['price_sen'], $item['tenths']];
    }
    return hash('sha256', json_encode([$quote, $rules, $region], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
}

/** Lock product rows, validate the displayed quote and save one complete order. */
function submit_guest_order(string $name, string $phone, string $address, ?string $date, string $region, string $quote): int {
    $saved = $_SESSION['cart'] ?? [];
    if (!is_array($saved) || !$saved || count($saved) > 100) { throw new DomainException('购物车为空，请先选择商品。'); }
    $db = database();
    $db->beginTransaction();
    try {
        $rows = $db->query("SELECT id, COALESCE(slug, CONCAT('p-', id)) AS code, name_zh, price_per_kg, active FROM products ORDER BY id FOR UPDATE")->fetchAll();
        $catalog = [];
        foreach ($rows as $row) { $catalog[$row['code']] = $row; }
        $items = [];
        foreach ($saved as $code => $tenths) {
            $p = $catalog[$code] ?? null;
            if (!$p || !$p['active'] || $p['price_per_kg'] === null || !is_int($tenths) || $tenths < 1 || $tenths > 10000) {
                throw new DomainException('购物车中的商品已变更，请返回购物车检查。');
            }
            $items[] = ['id'=>$code, 'db_id'=>(int)$p['id'], 'name'=>$p['name_zh'], 'price_sen'=>(int)round((float)$p['price_per_kg'] * 100), 'tenths'=>$tenths];
        }
        $rules = shipping_rules($db, true);
        $expectedQuote = hash_hmac('sha256', cart_quote($items, $rules, $region), csrf_token());
        if ($quote === '' || !hash_equals($expectedQuote, $quote)) { throw new DomainException('商品、配送地区或运费优惠已更新，请重新检查订单金额后提交。'); }
        $subtotal = 0;
        foreach ($items as $item) { $subtotal += line_total_sen($item['price_sen'], $item['tenths']); }
        $amounts = shipping_calculate($subtotal, $rules, $region);
        if ($amounts['total_sen'] > 999999999999) { throw new DomainException('订单金额超出上限，请调整数量。'); }
        $stmt = $db->prepare("INSERT INTO orders (customer_name, phone, delivery_address, delivery_date, status, payment_method, delivery_region, shipping_base_fee, shipping_discount, shipping_fee, gift_description, total) VALUES (?, ?, ?, ?, 'pending', 'to_confirm', ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $phone, $address, $date, $region === '' ? null : $region, number_format($amounts['base_sen'] / 100, 2, '.', ''), number_format($amounts['discount_sen'] / 100, 2, '.', ''), number_format($amounts['shipping_sen'] / 100, 2, '.', ''), $amounts['gift'], number_format($amounts['total_sen'] / 100, 2, '.', '')]);
        $id = (int)$db->lastInsertId();
        $insert = $db->prepare('INSERT INTO order_items (order_id, product_id, product_name, quantity_kg, unit_price) VALUES (?, ?, ?, ?, ?)');
        foreach ($items as $item) {
            $insert->execute([$id, $item['db_id'], $item['name'], number_format($item['tenths'] / 10, 1, '.', ''), number_format($item['price_sen'] / 100, 2, '.', '')]);
        }
        $db->commit();
        unset($_SESSION['cart']);
        $_SESSION['last_order_id'] = $id;
        return $id;
    } catch (Throwable $exception) {
        if ($db->inTransaction()) { $db->rollBack(); }
        throw $exception;
    }
}
