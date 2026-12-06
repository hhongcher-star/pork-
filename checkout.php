<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$items = cart_items();
$totalTenths = array_sum(array_column($items, 'tenths'));
$totalSen = 0;
foreach ($items as $item) { $totalSen += line_total_sen($item['price_sen'], $item['tenths']); }
$today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')))->format('d/m/Y');
$pageTitle = '结账清单';
$hideFloatingCart = true;
require __DIR__ . '/includes/header.php';
?>
<main class="checkout-page">
  <div class="checkout-container">
    <a class="checkout-back" href="<?= e(url('cart.php')) ?>"><i data-lucide="arrow-left" aria-hidden="true"></i> 返回购物车</a>
    <div class="checkout-heading"><span class="section-kicker">CHECKOUT</span><h1>结账清单</h1><p>确认商品、重量及金额。</p></div>
    <?php if (!$items): ?>
      <section class="checkout-empty"><span class="checkout-empty-icon"><i data-lucide="shopping-bag" aria-hidden="true"></i></span><h2>购物车还是空的</h2><p>先选择商品，再回来查看结账清单。</p><a class="button button-primary" href="<?= e(url('products.php')) ?>">浏览商品 <i data-lucide="arrow-right" aria-hidden="true"></i></a></section>
    <?php else: ?>
      <div class="checkout-layout">
        <section class="receipt" aria-labelledby="receipt-title">
          <div class="receipt-head"><div class="receipt-brand"><img src="<?= e(url('assets/icons/pig.svg')) ?>" alt=""><div><strong>南马鲜肉批发</strong><span>SOUTHERN FRESH MEAT WHOLESALE</span></div></div><div class="receipt-meta"><strong id="receipt-title">采购清单</strong><span>结账明细</span></div></div>
          <div class="receipt-info"><div><i data-lucide="file-text" aria-hidden="true"></i><span>公司注册号</span><strong>JM 0989636-W</strong></div><div><i data-lucide="calendar-days" aria-hidden="true"></i><span>日期</span><strong><?= e($today) ?></strong></div></div>
          <div class="receipt-line-heading" aria-hidden="true"><span>商品</span><span>单价</span><span>数量</span><span>金额</span></div>
          <div class="receipt-items">
            <?php foreach ($items as $item): ?>
              <article class="receipt-item">
                <div class="receipt-item-product"><img src="<?= e(product_image_url($item['image'])) ?>" alt="" loading="lazy"><div class="receipt-item-description"><h2><?= e($item['name']) ?></h2><small><?= number_format($item['tenths'] * 100) ?> g</small></div></div>
                <div class="receipt-item-price"><span class="receipt-mobile-label">单价</span><?= e(money_sen($item['price_sen'])) ?> / kg</div>
                <div class="receipt-item-weight"><span class="receipt-mobile-label">数量</span><?= e(format_kg($item['tenths'])) ?> kg</div>
                <div class="receipt-item-amount"><span class="receipt-mobile-label">金额</span><strong><?= e(money_sen(line_total_sen($item['price_sen'], $item['tenths']))) ?></strong></div>
              </article>
            <?php endforeach; ?>
          </div>
          <div class="receipt-totals"><div><span><i data-lucide="tag" aria-hidden="true"></i> 商品种类</span><strong><?= count($items) ?> 种</strong></div><div><span><i data-lucide="scale" aria-hidden="true"></i> 总重量</span><strong><?= e(format_kg($totalTenths)) ?> kg</strong></div><div class="receipt-grand-total"><span>商品合计</span><strong><?= e(money_sen($totalSen)) ?></strong></div></div>
          <div class="receipt-end"><img class="receipt-watermark" src="<?= e(url('assets/icons/pig.svg')) ?>" alt="" aria-hidden="true"><span>感谢您选择南马鲜肉批发</span><small>采购清单 · 南马鲜肉批发</small><small>此清单尚未提交订单。</small></div>
        </section>
        <aside class="checkout-actions"><span class="section-kicker">ORDER SUMMARY</span><h2>确认您的采购清单</h2><p>请检查商品、重量和金额，并下载收据留存。</p><div class="checkout-actions-total"><span>商品合计</span><strong><?= e(money_sen($totalSen)) ?></strong></div><div class="checkout-buttons"><button class="checkout-confirm" type="button" disabled><i data-lucide="credit-card" aria-hidden="true"></i> 结算</button><button class="checkout-download" type="button" data-download-receipt><i data-lucide="download" aria-hidden="true"></i> 下载收据</button></div><p class="checkout-download-hint">收据将保存为 HTML 文件，可打开后打印或另存为 PDF。</p><a class="checkout-edit" href="<?= e(url('cart.php')) ?>">返回修改购物车</a><p class="checkout-status" role="status" data-checkout-status><i data-lucide="info" aria-hidden="true"></i> 结算功能尚未接入，清单尚未提交订单。</p></aside>
      </div>
    <?php endif; ?>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
