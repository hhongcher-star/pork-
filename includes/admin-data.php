<?php
declare(strict_types=1);
function admin_status_label(string $status): string {
    return ['pending'=>'待处理', 'processing'=>'处理中', 'completed'=>'已完成'][$status] ?? '待处理';
}
function admin_status_class(string $status): string {
    return ['pending'=>'pending', 'processing'=>'processing', 'completed'=>'completed'][$status] ?? 'pending';
}
function admin_orders(?int $limit = null): array {
    $db = database();
    $sql = 'SELECT id, customer_name, phone, delivery_address, delivery_date, delivery_region, status, shipping_base_fee, shipping_discount, shipping_fee, gift_description, total, created_at FROM orders ORDER BY id DESC';
    if ($limit !== null) { $sql .= ' LIMIT ' . max(1, min($limit, 1000)); }
    $orders = $db->query($sql)->fetchAll();
    if (!$orders) { return []; }
    $ids = array_map(static fn(array $order): int => (int)$order['id'], $orders);
    $stmt = $db->prepare('SELECT order_id, product_name, quantity_kg, unit_price, sale_unit, package_count, package_weight_g FROM order_items WHERE order_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY id');
    $stmt->execute($ids);
    $items = [];
    foreach ($stmt as $item) { $items[(int)$item['order_id']][] = $item; }
    foreach ($orders as &$order) { $order['items'] = $items[(int)$order['id']] ?? []; }
    return $orders;
}
function admin_order_counts(): array {
    $row = database()->query("SELECT COUNT(*) AS total, COALESCE(SUM(status='pending'),0) AS pending, COALESCE(SUM(status='processing'),0) AS processing, COALESCE(SUM(status='completed'),0) AS completed, COALESCE(SUM(total),0) AS amount FROM orders")->fetch();
    return $row ?: ['total'=>0,'pending'=>0,'processing'=>0,'completed'=>0,'amount'=>0];
}

/** Order totals and product popularity for a Malaysia-time reporting period. */
function admin_dashboard_statistics(string $period, int $offset = 0, ?DateTimeImmutable $today = null): array {
    if (!in_array($period, ['week', 'month', 'year'], true)) { $period = 'week'; }
    $offset = max(0, min($offset, ['week'=>2600, 'month'=>600, 'year'=>50][$period]));
    $today = ($today ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')))
        ->setTimezone(new DateTimeZone('Asia/Kuala_Lumpur'))->setTime(0, 0);
    if ($period === 'week') {
        $start = $today->modify('-' . (6 + $offset * 7) . ' days');
        $end = $start->modify('+7 days');
    } elseif ($period === 'month') {
        $start = $today->modify('first day of this month')->modify('-' . $offset . ' months');
        $end = $start->modify('+1 month');
    } else {
        $start = $today->setDate((int)$today->format('Y') - $offset, 1, 1);
        $end = $start->modify('+1 year');
    }
    $buckets = [];
    for ($cursor = $start; $cursor < $end;) {
        $next = $cursor->modify($period === 'week' ? '+1 day' : ($period === 'month' ? '+7 days' : '+1 month'));
        if ($next > $end) { $next = $end; }
        $label = $period === 'week' ? $cursor->format('m-d') : ($period === 'year' ? (int)$cursor->format('n') . '月' : (int)$cursor->format('j') . '–' . (int)$next->modify('-1 day')->format('j') . '日');
        $buckets[] = ['start'=>$cursor->format('Y-m-d'), 'end'=>$next->format('Y-m-d'), 'label'=>$label, 'amount'=>0.0];
        $cursor = $next;
    }
    $db = database();
    // MySQL TIMESTAMP values are converted using the connection's time zone.
    $db->exec("SET time_zone = '+08:00'");
    $range = [$start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')];
    $stmt = $db->prepare('SELECT DATE(created_at) AS day, SUM(total) AS amount FROM orders WHERE created_at >= ? AND created_at < ? GROUP BY DATE(created_at)');
    $stmt->execute($range);
    foreach ($stmt as $row) {
        foreach ($buckets as &$bucket) {
            if ($row['day'] >= $bucket['start'] && $row['day'] < $bucket['end']) { $bucket['amount'] += (float)$row['amount']; break; }
        }
        unset($bucket);
    }
    $stmt = $db->prepare("SELECT COALESCE(MAX(p.name_zh), MAX(i.product_name)) AS name, COUNT(DISTINCT i.order_id) AS order_count, SUM(i.quantity_kg) AS quantity FROM order_items i JOIN orders o ON o.id = i.order_id LEFT JOIN products p ON p.id = i.product_id WHERE o.created_at >= ? AND o.created_at < ? GROUP BY CASE WHEN i.product_id IS NULL THEN CONCAT('deleted:', i.product_name) ELSE CONCAT('product:', i.product_id) END ORDER BY order_count DESC, quantity DESC, name ASC LIMIT 10");
    $stmt->execute($range);
    $lastDay = $end->modify('-1 day');
    return ['period'=>$period, 'offset'=>$offset, 'start'=>$start, 'end'=>$end,
        'range_label'=>$start->format('Y-m-d') . ' 至 ' . $lastDay->format('Y-m-d'),
        'buckets'=>$buckets, 'amount'=>array_sum(array_column($buckets, 'amount')), 'products'=>$stmt->fetchAll()];
}
