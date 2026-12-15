<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-data.php';
require_admin();
header('Cache-Control: no-store');
$id = $_GET['id'] ?? '';
if (!is_string($id) || !ctype_digit($id) || (int)$id < 1) { http_response_code(400); exit('订单编号无效。'); }
$db = database();
$stmt = $db->prepare('SELECT id, customer_name, phone, delivery_address, delivery_date, delivery_region, status, shipping_base_fee, shipping_discount, shipping_fee, gift_description, total, created_at FROM orders WHERE id = ?');
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order) { http_response_code(404); exit('找不到该订单。'); }
$stmt = $db->prepare('SELECT product_name, quantity_kg, unit_price, sale_unit, package_count, package_weight_g FROM order_items WHERE order_id = ? ORDER BY id');
$stmt->execute([$id]);
$items = $stmt->fetchAll();
$totalSen = (int)round((float)$order['total'] * 100);
$shippingSen = (int)round((float)$order['shipping_fee'] * 100);
$subtotalSen = $totalSen - $shippingSen;
$region = ['west'=>'西马', 'east'=>'东马'][$order['delivery_region']] ?? '未记录';
$adminPage = 'orders'; $adminTitle = '订单收据'; $adminPrintView = true;
require __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-heading receipt-page-heading"><div><div class="page-kicker">ORDER RECEIPT <span></span></div><h1>订单收据</h1><p>查看订单提交时的商品和金额。</p></div><div class="heading-actions"><a class="secondary-button admin-action" href="<?= e(url('admin/orders.php')) ?>">返回订单列表</a><button class="primary-button admin-action" type="button" data-print-order>打印 / 保存 PDF</button></div></div>
<article class="admin-receipt">
  <header class="admin-receipt-head"><div class="admin-receipt-brand"><img src="<?= e(url('assets/icons/pig.svg')) ?>" alt=""><div><strong>南马鲜肉批发</strong><small>SOUTHERN FRESH MEAT WHOLESALE</small></div></div><div class="admin-receipt-title"><span>ORDER RECEIPT</span><h2>订单收据</h2><p>订单编号 #<?= e((string)$order['id']) ?></p></div></header>
  <div class="admin-receipt-meta"><div><span>下单时间</span><strong><?= e($order['created_at']) ?></strong></div><div><span>订单状态</span><strong><?= e(admin_status_label($order['status'])) ?></strong></div><div><span>付款安排</span><strong>联系客户确认</strong></div></div>
  <section class="admin-receipt-customer"><h3>客户与配送资料</h3><div class="admin-receipt-customer-grid"><div><span>联系人</span><strong><?= e($order['customer_name']) ?></strong></div><div><span>联系电话</span><strong><?= e($order['phone']) ?></strong></div><div><span>配送地区</span><strong><?= e($region) ?></strong></div><div><span>期望配送日期</span><strong><?= e($order['delivery_date'] ?: '待确认') ?></strong></div><div class="admin-receipt-address"><span>配送地址</span><strong><?= nl2br(e($order['delivery_address'])) ?></strong></div></div></section>
  <section class="admin-receipt-items"><h3>商品明细</h3><div class="receipt-table-scroll"><table><thead><tr><th>商品</th><th>单价</th><th>数量</th><th>小计</th></tr></thead><tbody>
    <?php foreach ($items as $item):
      $priceSen = (int)round((float)$item['unit_price'] * 100);
      $thousandths = (int)round((float)$item['quantity_kg'] * 1000);
      $lineSen = $item['sale_unit'] === 'package' ? $priceSen * (int)$item['package_count'] : intdiv($priceSen * $thousandths + 500, 1000);
      $weight = rtrim(rtrim((string)$item['quantity_kg'], '0'), '.');
    ?><tr><td><?= e($item['product_name']) ?></td><td><?= e(money_sen($priceSen)) ?> / <?= $item['sale_unit'] === 'package' ? '包' : 'kg' ?></td><td><?= $item['sale_unit'] === 'package' ? e((string)$item['package_count']) . ' 包' : e($weight === '' ? '0' : $weight) . ' kg' ?><?= $item['sale_unit'] === 'package' && $item['package_weight_g'] !== null ? '（每包 ' . e((string)$item['package_weight_g']) . ' g）' : '' ?></td><td><?= e(money_sen($lineSen)) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php if (!$items): ?><p class="admin-receipt-empty">此订单没有商品明细。</p><?php endif; ?></section>
  <div class="admin-receipt-bottom"><div class="admin-receipt-message"><?php if (!empty($order['gift_description'])): ?><p><strong>满额赠礼</strong><br><?= e($order['gift_description']) ?></p><?php endif; ?><p>付款及配送安排由我们与客户确认。<br>本收据仅展示订单资料，不代表已付款。</p></div><div class="admin-receipt-totals"><div><span>商品合计</span><strong><?= e(money_sen($subtotalSen)) ?></strong></div><?php if ($order['shipping_base_fee'] !== null && $order['shipping_discount'] !== null && (float)$order['shipping_discount'] > 0): ?><div><span>原运费</span><strong><?= e(money_sen((int)round((float)$order['shipping_base_fee'] * 100))) ?></strong></div><div><span>已减运费</span><strong>− <?= e(money_sen((int)round((float)$order['shipping_discount'] * 100))) ?></strong></div><?php endif; ?><div><span>实付运费</span><strong><?= e(money_sen($shippingSen)) ?></strong></div><div class="admin-receipt-total"><span>订单合计</span><strong><?= e(money_sen($totalSen)) ?></strong></div></div></div>
  <footer class="admin-receipt-end">感谢您选择南马鲜肉批发 <span>·</span> 订单资料以提交时的记录为准</footer>
</article>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
