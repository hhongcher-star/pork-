<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/orders.php';
$error = '';
$form = ['name'=>'', 'phone'=>'', 'address'=>'', 'date'=>'', 'region'=>''];
$rules = shipping_rules();
$todayIso = (new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')))->format('Y-m-d');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $key => $unused) { $form[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : ''; }
    if (!$rules['regions_enabled']) { $form['region'] = ''; }
    $token = $_POST['csrf_token'] ?? null;
    $action = is_string($_POST['checkout_action'] ?? null) ? $_POST['checkout_action'] : 'submit';
    $dateValue = $form['date'] !== '' ? DateTimeImmutable::createFromFormat('!Y-m-d', $form['date']) : null;
    if (!is_string($token) || !csrf_valid($token)) { $error = '页面已过期，请刷新后重试。'; }
    elseif (!in_array($action, ['submit','recalculate'], true)) { $error = '请求无效，请重试。'; }
    elseif ($rules['regions_enabled'] && !in_array($form['region'], ['west','east'], true)) { $error = '请选择西马或东马配送地区。'; }
    elseif ($action === 'recalculate') { /* Recalculate without requiring customer details. */ }
    elseif (!preg_match('/^.{1,160}$/us', $form['name']) || !preg_match('/^[+0-9 ()-]{6,30}$/D', $form['phone']) || strlen(preg_replace('/\D/', '', $form['phone'])) < 6 || !preg_match('/^.{1,1000}$/us', $form['address'])) { $error = '请填写姓名、有效电话号码和配送地址。'; }
    elseif ($form['date'] !== '' && (!$dateValue || $dateValue->format('Y-m-d') !== $form['date'] || $form['date'] < $todayIso)) { $error = '请选择今天或之后的配送日期。'; }
    else {
        try {
            $quote = is_string($_POST['quote'] ?? null) ? $_POST['quote'] : '';
            submit_guest_order($form['name'], $form['phone'], $form['address'], $form['date'] !== '' ? $form['date'] : null, $form['region'], $quote);
            header('Location: ' . url('order-success.php'), true, 303); exit;
        } catch (DomainException $exception) { $error = $exception->getMessage(); }
        catch (Throwable $exception) { error_log('Order submission failed: ' . $exception->getMessage()); $error = '订单暂时无法提交，请稍后重试。'; }
    }
}
$items = cart_items();
$quote = hash_hmac('sha256', cart_quote($items, $rules, $form['region']), csrf_token());
$totalTenths = array_sum(array_map('item_weight_g', $items));
$totalSen = 0;
foreach ($items as $item) { $totalSen += item_total_sen($item); }
$amounts = !$rules['regions_enabled'] || in_array($form['region'], ['west','east'], true) ? shipping_calculate($totalSen, $rules, $form['region']) : null;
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
                <div class="receipt-item-product"><img src="<?= e(product_image_url($item['image'])) ?>" alt="" loading="lazy"><div class="receipt-item-description"><h2><?= e($item['name']) ?></h2><small><?= $item['sale_unit'] === 'package' ? e($item['package_weight_g'] !== null ? $item['package_weight_g'] . ' g / 包' : '') : e(number_format($item['quantity']) . ' g') ?></small></div></div>
                <div class="receipt-item-price"><span class="receipt-mobile-label">单价</span><?= e(money_sen($item['price_sen'])) ?> / <?= e(item_price_unit($item)) ?></div>
                <div class="receipt-item-weight"><span class="receipt-mobile-label">数量</span><?= e(item_quantity_label($item)) ?></div>
                <div class="receipt-item-amount"><span class="receipt-mobile-label">金额</span><strong><?= e(money_sen(item_total_sen($item))) ?></strong></div>
              </article>
            <?php endforeach; ?>
          </div>
          <div class="receipt-totals"><div><span><i data-lucide="tag" aria-hidden="true"></i> 商品种类</span><strong><?= count($items) ?> 种</strong></div><div><span><i data-lucide="scale" aria-hidden="true"></i> 已知总重量</span><strong><?= e(format_kg($totalTenths)) ?> kg</strong></div><div><span>商品合计</span><strong><?= e(money_sen($totalSen)) ?></strong></div><div><span>实付运费<?= $amounts && $amounts['free'] ? '（已免运费）' : '' ?></span><strong><?= $amounts ? e(money_sen($amounts['shipping_sen'])) : '选择地区后计算' ?></strong></div><?php if ($amounts && $amounts['discount_sen'] > 0): ?><div><span>其中已省运费</span><strong><?= e(money_sen($amounts['discount_sen'])) ?></strong></div><?php endif; ?><?php if ($amounts && $amounts['gift'] !== null): ?><div><span>满额赠礼</span><strong><?= e($amounts['gift']) ?></strong></div><?php endif; ?><div class="receipt-grand-total"><span>订单合计</span><strong><?= $amounts ? e(money_sen($amounts['total_sen'])) : '待计算' ?></strong></div></div>
          <div class="receipt-end"><img class="receipt-watermark" src="<?= e(url('assets/icons/pig.svg')) ?>" alt="" aria-hidden="true"><span>感谢您选择南马鲜肉批发</span><small>采购清单 · 南马鲜肉批发</small><small>此清单尚未提交订单。</small></div>
        </section>
        <aside class="checkout-actions"><span class="section-kicker">ORDER SUMMARY</span><h2>确认您的采购清单</h2><p>填写资料后提交订单，我们会联系您确认付款及配送安排。</p><div data-checkout-summary><div class="checkout-charge"><span>商品合计</span><strong><?= e(money_sen($totalSen)) ?></strong></div><div class="checkout-charge"><span>实付运费<?= $amounts && $amounts['free'] ? '（已免运费）' : '' ?></span><strong><?= $amounts ? e(money_sen($amounts['shipping_sen'])) : '选择地区后计算' ?></strong></div><?php if ($amounts && $amounts['discount_sen'] > 0): ?><div class="checkout-charge"><span>其中已省运费</span><strong><?= e(money_sen($amounts['discount_sen'])) ?></strong></div><?php endif; ?><?php if ($amounts && $amounts['gift'] !== null): ?><div class="checkout-charge"><span>满额赠礼</span><strong><?= e($amounts['gift']) ?></strong></div><?php endif; ?><div class="checkout-actions-total"><span>订单合计</span><strong><?= $amounts ? e(money_sen($amounts['total_sen'])) : '待计算' ?></strong></div></div>
          <?php if ($error !== ''): ?><p class="checkout-form-error" role="alert"><?= e($error) ?></p><?php endif; ?>
          <form class="checkout-form" method="post" action="<?= e(url('checkout.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="quote" value="<?= e($quote) ?>">
            <?php if ($rules['regions_enabled']): ?><label>配送地区<select name="region" data-shipping-region required><option value="">请选择配送地区</option><option value="west"<?= $form['region'] === 'west' ? ' selected' : '' ?>>西马</option><option value="east"<?= $form['region'] === 'east' ? ' selected' : '' ?>>东马</option></select></label>
            <button class="checkout-recalculate" type="submit" name="checkout_action" value="recalculate" formnovalidate data-shipping-recalculate hidden>重新计算运费</button><noscript><button class="checkout-recalculate" type="submit" name="checkout_action" value="recalculate" formnovalidate>计算配送运费</button></noscript><span class="checkout-shipping-status" data-shipping-status role="status" aria-live="polite"></span><?php endif; ?>
            <label>联系人姓名<input name="name" value="<?= e($form['name']) ?>" maxlength="160" autocomplete="name" required></label>
            <label>联系电话<input name="phone" type="tel" value="<?= e($form['phone']) ?>" maxlength="30" autocomplete="tel" required></label>
            <label>配送地址<textarea name="address" rows="3" maxlength="1000" autocomplete="street-address" required><?= e($form['address']) ?></textarea></label>
            <label>期望配送日期（选填）<input name="date" type="date" min="<?= e($todayIso) ?>" value="<?= e($form['date']) ?>"></label>
            <button class="checkout-confirm" type="submit" name="checkout_action" value="submit">提交订单 <i data-lucide="arrow-right" aria-hidden="true"></i></button>
          </form>
          <button class="checkout-download" type="button" data-download-receipt><i data-lucide="download" aria-hidden="true"></i> 下载采购清单</button><p class="checkout-download-hint">清单可打开后打印或另存为 PDF。</p><a class="checkout-edit" href="<?= e(url('cart.php')) ?>">返回修改购物车</a><p class="checkout-status" role="status" data-checkout-status>提交后由我们联系您确认，暂不在线付款。</p></aside>
      </div>
    <?php endif; ?>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
