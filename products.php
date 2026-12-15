<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$groups = product_groups();
$catalog = product_catalog();
$get = static function (string $key): string { return isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : ''; };
$category = $get('category');
$min = $get('min');
$max = $get('max');
$sort = $get('sort');
$sort = in_array($sort, ['price-low', 'price-high'], true) ? $sort : '';
$pricePattern = '/^(?:0|[1-9]\d{0,7})(?:\.\d{1,2})?$/D';
$filterError = '';
if (($min !== '' && !preg_match($pricePattern, $min)) || ($max !== '' && !preg_match($pricePattern, $max))) {
    $filterError = '请输入有效的价格范围。';
} elseif ($min !== '' && $max !== '' && (float)$min > (float)$max) {
    $filterError = '最低价格不能高于最高价格。';
}
$minSen = $filterError === '' && $min !== '' ? (int)round((float)$min * 100) : null;
$maxSen = $filterError === '' && $max !== '' ? (int)round((float)$max * 100) : null;
$availablePrices = static function (array $product): array {
    $prices = [];
    if (in_array($product['sale_unit'], ['weight', 'both'], true) && $product['weight_price_sen'] !== null) { $prices[] = $product['weight_price_sen']; }
    if (in_array($product['sale_unit'], ['package', 'both'], true) && $product['package_price_sen'] !== null) { $prices[] = $product['package_price_sen']; }
    return $prices;
};
$products = array_values(array_filter($catalog, static function (array $product) use ($category, $minSen, $maxSen, $availablePrices): bool {
    if ($category !== '' && $product['category'] !== $category && $product['name'] !== $category) { return false; }
    foreach ($availablePrices($product) as $price) {
        if (($minSen === null || $price >= $minSen) && ($maxSen === null || $price <= $maxSen)) { return true; }
    }
    return false;
}));
if ($sort !== '') { usort($products, static function (array $a, array $b) use ($sort, $availablePrices): int { $order = min($availablePrices($a)) <=> min($availablePrices($b)); return $sort === 'price-low' ? $order : -$order; }); }
$title = $category === '' ? '全部产品' : ($groups[$category]['name'] ?? $category);
$selectedGroup = isset($groups[$category]) ? $category : '';
if ($category !== '' && $selectedGroup === '') { foreach ($catalog as $entry) { if ($entry['name'] === $category) { $selectedGroup = $entry['category']; break; } } }
$pageTitle = '产品分类';
require __DIR__ . '/includes/header.php';
?>
<main class="catalog-page">
  <section class="catalog-hero"><div class="container catalog-hero-inner"><div><span class="catalog-kicker">FRESHNESS FOR YOUR BUSINESS</span><h1>产品分类</h1><p>各类鲜猪肉与冷冻食品，<br>满足餐饮业与批发客户的需求。</p><a href="#catalog" class="catalog-hero-link">探索全部产品 <i data-lucide="arrow-down" aria-hidden="true"></i></a></div></div></section>
  <div class="container catalog-main" id="catalog">
    <nav class="catalog-breadcrumb" aria-label="当前位置"><a href="<?= e(url('index.php')) ?>">首页</a><i data-lucide="chevron-right" aria-hidden="true"></i><span>产品分类</span></nav>
    <div class="catalog-layout">
      <aside class="catalog-sidebar" aria-label="商品分类与筛选">
        <div class="catalog-categories"><h2>产品分类</h2><div class="catalog-categories-list"><a class="<?= $category === '' ? 'is-active' : '' ?>" href="<?= e(url('products.php#catalog')) ?>"<?= $category === '' ? ' aria-current="page"' : '' ?>><i data-lucide="layout-grid" aria-hidden="true"></i><span>全部产品</span></a><?php foreach ($groups as $slug => $group): ?><a class="<?= $selectedGroup === $slug ? 'is-active' : '' ?>" href="<?= e(url('products.php?category=' . rawurlencode($slug) . '#catalog')) ?>"<?= $selectedGroup === $slug ? ' aria-current="page"' : '' ?>><i data-lucide="<?= e($group['icon']) ?>" aria-hidden="true"></i><span><?= e($group['name']) ?></span></a><?php endforeach; ?></div></div>
        <?php include __DIR__ . '/components/catalog-filter.php'; ?>
      </aside>
      <section class="catalog-results" aria-labelledby="catalog-title"><div class="catalog-toolbar"><div><span class="section-kicker">OUR COLLECTION</span><h2 id="catalog-title"><?= e($title) ?></h2><p>共 <?= count($products) ?> 件商品</p></div><form class="catalog-sort" method="get" action="<?= e(url('products.php')) ?>#catalog"><label for="catalog-sort">排序</label><?php if ($category !== ''): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?><?php if ($min !== ''): ?><input type="hidden" name="min" value="<?= e($min) ?>"><?php endif; ?><?php if ($max !== ''): ?><input type="hidden" name="max" value="<?= e($max) ?>"><?php endif; ?><select id="catalog-sort" name="sort"><option value="">默认排序</option><option value="price-low"<?= $sort === 'price-low' ? ' selected' : '' ?>>最低单价从低到高</option><option value="price-high"<?= $sort === 'price-high' ? ' selected' : '' ?>>最低单价从高到低</option></select><button type="submit">应用</button></form></div>
      <details class="catalog-mobile-filter"<?= $min !== '' || $max !== '' || $sort !== '' || $filterError !== '' ? ' open' : '' ?>><summary><i data-lucide="sliders-horizontal" aria-hidden="true"></i> 价格筛选与排序</summary><?php include __DIR__ . '/components/catalog-filter.php'; ?><form class="catalog-sort catalog-mobile-sort" method="get" action="<?= e(url('products.php')) ?>#catalog"><?php if ($category !== ''): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?><?php if ($min !== ''): ?><input type="hidden" name="min" value="<?= e($min) ?>"><?php endif; ?><?php if ($max !== ''): ?><input type="hidden" name="max" value="<?= e($max) ?>"><?php endif; ?><label class="sr-only" for="catalog-mobile-sort">排序方式</label><select id="catalog-mobile-sort" name="sort" aria-label="排序方式"><option value="">默认排序</option><option value="price-low"<?= $sort === 'price-low' ? ' selected' : '' ?>>最低单价从低到高</option><option value="price-high"<?= $sort === 'price-high' ? ' selected' : '' ?>>最低单价从高到低</option></select><button type="submit">应用</button></form></details>
      <?php if ($products): ?><div class="product-grid catalog-grid"><?php foreach ($products as $product) { include __DIR__ . '/components/product-card.php'; } ?></div><?php else: ?><div class="catalog-empty"><i data-lucide="search-x" aria-hidden="true"></i><h3>没有找到符合条件的商品</h3><p>试试其他分类或调整价格范围。</p><a class="button button-primary" href="<?= e(url('products.php#catalog')) ?>">查看全部产品</a></div><?php endif; ?>
      </section>
    </div>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
