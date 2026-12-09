<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-data.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    $id = $_POST['order_id'] ?? '';
    $status = $_POST['status'] ?? '';
    if (!is_string($token) || !csrf_valid($token)) { http_response_code(403); exit('请求已过期，请刷新后重试。'); }
    if (!is_string($id) || !ctype_digit($id) || !is_string($status) || !in_array($status, ['pending','processing','completed'], true)) { http_response_code(422); exit('请求无效。'); }
    $stmt = database()->prepare('UPDATE orders SET status = ? WHERE id = ?');
    $stmt->execute([$status, $id]);
    $_SESSION['admin_flash'] = '订单状态已保存。';
    header('Location: ' . url('admin/orders.php'), true, 303); exit;
}
$orders = admin_orders(); $counts = admin_order_counts();
$adminPage = 'orders'; $adminTitle = '订单管理';
require __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-heading"><div><div class="page-kicker">ORDERS <span></span></div><h1>订单管理</h1><p>查看和跟进您的客户订单。</p></div></div>
<?php if (!empty($_SESSION['admin_flash'])): ?><p class="admin-flash" role="status"><?= e($_SESSION['admin_flash']) ?></p><?php unset($_SESSION['admin_flash']); endif; ?>
<div class="order-summary"><article><span>全部订单</span><strong><?= (int)$counts['total'] ?> <small>单</small></strong></article><article><span>待处理</span><strong><?= (int)$counts['pending'] ?> <small>单</small></strong></article><article><span>处理中</span><strong><?= (int)$counts['processing'] ?> <small>单</small></strong></article><article><span>已完成</span><strong><?= (int)$counts['completed'] ?> <small>单</small></strong></article></div>
<section class="panel list-panel"><div class="panel-header"><div><h2>订单列表</h2><p>共 <?= count($orders) ?> 笔订单</p></div></div><div class="list-tools"><div class="filter-tabs" role="group" aria-label="筛选订单状态"><button class="active" type="button" data-filter="全部" aria-pressed="true">全部</button><button type="button" data-filter="待处理" aria-pressed="false">待处理</button><button type="button" data-filter="处理中" aria-pressed="false">处理中</button><button type="button" data-filter="已完成" aria-pressed="false">已完成</button></div><label class="search-box"><?= admin_icon('search') ?><span class="sr-only">搜索订单</span><input type="search" data-order-search placeholder="搜索订单或客户"></label></div><?php require __DIR__ . '/../includes/admin-order-table.php'; ?><div class="table-foot">显示订单 <span data-order-count><?= count($orders) ?></span> 笔</div></section>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
