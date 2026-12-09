<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$orderId = $_SESSION['last_order_id'] ?? null;
if (!is_int($orderId) || $orderId < 1) { header('Location: ' . url('products.php'), true, 303); exit; }
$pageTitle = '订单已提交';
require __DIR__ . '/includes/header.php';
?>
<main class="placeholder-page"><div class="container"><span class="section-kicker">ORDER RECEIVED</span><h1>订单已提交</h1><p>您的订单编号是 <strong>#<?= e((string)$orderId) ?></strong>。我们会联系您确认付款和配送安排，请留意来电。</p><div class="placeholder-actions"><a class="button button-primary" href="<?= e(url('products.php')) ?>">继续浏览商品</a><a class="button button-outline" href="<?= e(url('index.php')) ?>">返回首页</a></div></div></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
