<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$id = $_GET['id'] ?? '';
if (!is_string($id) || !ctype_digit($id) || (int)$id < 1) { http_response_code(400); exit('商品编号无效。'); }
$db = database();
$stmt = $db->prepare('SELECT p.id, p.name_zh, p.image_path, c.name_zh AS category FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) { http_response_code(404); exit('找不到该商品，可能已被删除。'); }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !csrf_valid($token)) { http_response_code(403); exit('请求已过期，请刷新页面后重试。'); }
    try {
        $db->beginTransaction();
        $stmt = $db->prepare('DELETE FROM products WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() !== 1) { throw new DomainException('该商品已不存在，请返回商品列表。'); }
        $db->prepare('DELETE FROM settings WHERE setting_key IN (?, ?, ?)')->execute(['product_dishes_' . $id, 'product_gallery_' . $id, 'product_recipes_' . $id]);
        $db->commit();
        $_SESSION['admin_flash'] = '商品已删除，历史订单记录保留。';
        header('Location: ' . url('admin/products.php'), true, 303); exit;
    } catch (Throwable $exception) {
        if ($db->inTransaction()) { $db->rollBack(); }
        $error = $exception instanceof DomainException ? $exception->getMessage() : '暂时无法删除商品，请稍后重试。';
        if (!$exception instanceof DomainException) { error_log('Product deletion failed: ' . $exception->getMessage()); }
    }
}
$stmt = $db->prepare('SELECT COUNT(DISTINCT order_id) FROM order_items WHERE product_id = ?');
$stmt->execute([$id]);
$orderCount = (int)$stmt->fetchColumn();
$adminPage = 'products'; $adminTitle = '删除商品';
require __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-heading"><div><div class="page-kicker">PRODUCTS <span></span></div><h1>删除商品</h1><p>请确认要删除的商品。</p></div><a class="secondary-button admin-action" href="<?= e(url('admin/products.php')) ?>">返回商品列表</a></div>
<?php if ($error !== ''): ?><p class="admin-flash admin-error" role="alert"><?= e($error) ?></p><?php endif; ?>
<section class="panel delete-product-panel">
  <div class="delete-product-details"><img src="<?= e(product_image_url($product['image_path'] ?: 'product-placeholder.svg')) ?>" alt=""><div><strong><?= e($product['name_zh']) ?></strong><p><?= e($product['category']) ?></p></div></div>
  <h2>确定删除这个商品吗？</h2>
  <p>删除后商品会从商品列表和前台移除，无法恢复。<?= $orderCount > 0 ? '该商品出现在 ' . $orderCount . ' 笔历史订单中，订单内的商品名称、价格和数量会保留。' : '已有订单的商品记录不会删除。' ?></p>
  <form class="delete-product-actions" method="post" action="<?= e(url('admin/delete-product.php?id=' . $id)) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><a class="secondary-button admin-action" href="<?= e(url('admin/products.php')) ?>">取消</a><button type="submit" class="danger-button">确认删除</button></form>
</section>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
