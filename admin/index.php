<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-data.php';
require_admin();
$orders = admin_orders(4);
$counts = admin_order_counts();
$productCount = count(product_catalog(true));
$period = is_string($_GET['period'] ?? null) && in_array($_GET['period'], ['week','month','year'], true) ? $_GET['period'] : 'week';
$offsetValue = $_GET['offset'] ?? '0';
$offset = is_string($offsetValue) && preg_match('/^\d{1,4}$/D', $offsetValue) ? (int)$offsetValue : 0;
$stats = admin_dashboard_statistics($period, $offset);
$offset = $stats['offset'];
$maxAmount = max(1, ...array_column($stats['buckets'], 'amount'));
$periodNames = ['week'=>'近 7 天', 'month'=>'本月', 'year'=>'今年'];
$previousNames = ['week'=>'上一段', 'month'=>'上个月', 'year'=>'上一年'];
$nextNames = ['week'=>'下一段', 'month'=>'下个月', 'year'=>'下一年'];
$maximumOffset = ['week'=>2600, 'month'=>600, 'year'=>50][$period];
$adminPage = 'dashboard'; $adminTitle = 'Dashboard';
require __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-heading"><div><div class="page-kicker">OVERVIEW <span></span></div><h1>工作台概览</h1><p>欢迎回来，这是您的业务概况。</p></div><div class="heading-badge"><span>●</span> 管理中心</div></div>
<div class="stats-grid">
  <article class="stat-card"><div class="stat-top"><span>订单总数</span><span class="stat-icon red"><?= admin_icon('cart') ?></span></div><strong><?= (int)$counts['total'] ?> <small>单</small></strong><p>累计提交订单</p></article>
  <article class="stat-card"><div class="stat-top"><span>待处理订单</span><span class="stat-icon amber"><?= admin_icon('clock') ?></span></div><strong><?= (int)$counts['pending'] ?> <small>单</small></strong><p>请及时查看订单</p></article>
  <article class="stat-card"><div class="stat-top"><span>订单总额</span><span class="stat-icon green"><?= admin_icon('money') ?></span></div><strong><small>RM</small> <?= e(number_format((float)$counts['amount'], 2)) ?></strong><p>已提交订单金额，非收款额</p></article>
  <article class="stat-card"><div class="stat-top"><span>商品数量</span><span class="stat-icon brown"><?= admin_icon('products') ?></span></div><strong><?= $productCount ?> <small>款</small></strong><p>包含已下架商品</p></article>
</div>
<div class="dashboard-grid">
  <section class="panel overview-panel"><div class="panel-header"><div><h2>订单概览</h2><p>按订单日期统计，金额包含运费</p></div></div><nav class="dashboard-periods" aria-label="统计时间范围"><?php foreach ($periodNames as $key=>$label): ?><a href="<?= e(url('admin/index.php?period=' . $key)) ?>"<?= $period === $key ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach; ?></nav><div class="dashboard-range"><span><?= e($stats['range_label']) ?></span><div><?php if ($offset < $maximumOffset): ?><a href="<?= e(url('admin/index.php?period=' . $period . '&offset=' . ($offset + 1))) ?>"><?= e($previousNames[$period]) ?></a><?php endif; ?><?php if ($offset > 0): ?><a href="<?= e(url('admin/index.php?period=' . $period . '&offset=' . ($offset - 1))) ?>"><?= e($nextNames[$period]) ?></a><?php endif; ?></div></div><div class="chart-title"><span>订单总额</span><strong>RM <?= e(number_format($stats['amount'], 2)) ?></strong><small>非实际收款额</small></div><div class="chart" data-period="<?= e($period) ?>" aria-label="<?= e($stats['range_label']) ?> 订单金额"><div class="chart-line"></div><div class="chart-line"></div><div class="chart-line"></div><div class="chart-line"></div><div class="chart-bars"><?php foreach ($stats['buckets'] as $bucket): ?><div role="img" aria-label="<?= e($bucket['start'] . ' 至 ' . (new DateTimeImmutable($bucket['end']))->modify('-1 day')->format('Y-m-d') . '：RM ' . number_format($bucket['amount'], 2)) ?>" title="<?= e($bucket['start'] . ' 至 ' . (new DateTimeImmutable($bucket['end']))->modify('-1 day')->format('Y-m-d') . '：RM ' . number_format($bucket['amount'], 2)) ?>"><i style="height:<?= $bucket['amount'] > 0 ? max(3, (int)round($bucket['amount'] / $maxAmount * 90)) : 0 ?>%"></i><span><?= e($bucket['label']) ?></span></div><?php endforeach; ?></div></div></section>
  <section class="panel quick-panel"><div class="panel-header"><div><h2>快捷操作</h2><p>常用管理功能</p></div></div><a class="quick-link" href="<?= e(url('admin/orders.php')) ?>"><span class="quick-icon red"><?= admin_icon('orders') ?></span><span><strong>查看订单</strong><small>查看并跟进客户订单</small></span><?= admin_icon('arrow') ?></a><a class="quick-link" href="<?= e(url('admin/products.php')) ?>"><span class="quick-icon amber"><?= admin_icon('products') ?></span><span><strong>管理商品</strong><small>查看商品和价格</small></span><?= admin_icon('arrow') ?></a><div class="quick-note"><span>✦</span><div><strong>一切尽在掌握</strong><p>在这里轻松管理您的日常业务。</p></div></div></section>
</div>
<section class="panel bestsellers-panel"><div class="panel-header"><div><h2>商品购买排行 <span>TOP 10</span></h2><p><?= e($stats['range_label']) ?> · 按购买该商品的订单数排序</p></div></div><?php if (!$stats['products']): ?><p class="bestsellers-empty">这个时间段还没有商品订单。</p><?php else: ?><ol class="bestsellers-list"><?php foreach ($stats['products'] as $rank=>$item): ?><li><span class="bestseller-rank"><?= $rank + 1 ?></span><strong><?= e($item['name']) ?></strong><span class="bestseller-stats"><b><?= (int)$item['order_count'] ?> 笔订单</b><small><?= e(rtrim(rtrim((string)$item['quantity'], '0'), '.')) ?> kg（已知重量）</small></span></li><?php endforeach; ?></ol><?php endif; ?><p class="bestsellers-note">统计已提交订单，订单数不等于购买人数；包括待处理、处理中及已完成订单。</p></section>
<section class="panel recent-panel"><div class="panel-header"><div><h2>最近订单</h2><p>最新订单一览</p></div><a class="panel-link" href="<?= e(url('admin/orders.php')) ?>">查看全部 <?= admin_icon('arrow') ?></a></div><?php require __DIR__ . '/../includes/admin-order-table.php'; ?></section>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
