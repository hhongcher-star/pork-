<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !csrf_valid($token)) { http_response_code(403); exit('请求已过期，请刷新页面后重试。'); }
    [$ok, $message] = cart_apply($_POST['action'] ?? '', $_POST['product_id'] ?? '', $_POST['quantity'] ?? null, $_POST['sale_unit'] ?? null);
    $_SESSION[$ok ? 'cart_flash' : 'cart_error'] = $message;
    header('Location: ' . url('cart.php'), true, 303);
    exit;
}

$items = cart_items();
$totalTenths = array_sum(array_map('item_weight_g', $items));
$flash = $_SESSION['cart_flash'] ?? '';
$error = $_SESSION['cart_error'] ?? '';
unset($_SESSION['cart_flash'], $_SESSION['cart_error']);
$totalSen = 0;
foreach ($items as $item) { $totalSen += item_total_sen($item); }
$pageTitle = '购物车';
$hideFloatingCart = true;
require __DIR__ . '/includes/header.php';
?>
<main class="cart-page">
  <div class="container cart-container">
    <div class="cart-heading"><div><a class="cart-back" href="<?= e(url('products.php')) ?>"><i data-lucide="arrow-left" aria-hidden="true"></i> 继续选购</a><span class="section-kicker">YOUR CART</span><h1>我的购物车 <span class="cart-heading-count"><?= cart_count() ?> 种商品</span></h1><p>新鲜好货，已为您妥善收好。</p></div><div class="cart-heading-icon"><i data-lucide="shopping-basket" aria-hidden="true"></i></div></div>
    <?php if ($flash !== ''): ?><div class="cart-notice" role="status"><?= e($flash) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="cart-notice cart-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <div class="cart-inline-status" role="status" aria-live="polite" hidden></div>
    <div class="cart-view" data-cart-api="<?= e(url('api/cart.php')) ?>" aria-busy="false"><?php include __DIR__ . '/components/cart-content.php'; ?></div>
    <div class="cart-assurance"><div><i data-lucide="badge-check" aria-hidden="true"></i><span><strong>用心选品</strong><small>新鲜与品质，认真对待</small></span></div><div><i data-lucide="message-circle" aria-hidden="true"></i><span><strong>专人咨询</strong><small>批发需求，欢迎联系我们</small></span></div><div><i data-lucide="truck" aria-hidden="true"></i><span><strong>配送咨询</strong><small>配送安排以确认结果为准</small></span></div></div>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
