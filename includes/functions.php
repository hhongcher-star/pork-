<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/sales-units.php';
function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string {
    $path = ltrim($path, '/');
    if (preg_match('/^(index|products|product-details|about|contact|cart|checkout|order-success|login|register|my-orders)\.php(?=[?#]|$)/D', $path, $match)) {
        $path = ($match[1] === 'index' ? '' : $match[1]) . substr($path, strlen($match[0]));
    }
    return BASE_PATH . '/' . $path;
}
function csrf_token(): string { if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); } return $_SESSION['csrf_token']; }
function csrf_valid(?string $token): bool { return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token); }
function product_image_url(string $image): string {
    if (preg_match('/^upload:([a-f0-9]{32}\.(?:jpg|png|webp))$/D', $image, $match)) { return url('product-image.php?f=' . rawurlencode($match[1])); }
    if (preg_match('/^cloudinary:([A-Za-z0-9_-]{1,63}):([a-f0-9]{32}\.(?:jpg|png|webp))$/D', $image, $match)) { return 'https://res.cloudinary.com/' . $match[1] . '/image/upload/southern-fresh-meat/' . $match[2]; }
    $images = [
        'pork-shoulder-photo' => 'https://upload.wikimedia.org/wikipedia/commons/6/6b/Pork_Shoulder%2C_Coppa_Cut_%286853905869%29.jpg',
        'pork-fat-photo' => 'https://upload.wikimedia.org/wikipedia/commons/4/46/Pork_suet_%281%29.jpg',
        'chicken-breast-photo' => 'https://images.pexels.com/photos/5769376/pexels-photo-5769376.jpeg?auto=compress&cs=tinysrgb&w=1200',
    ];
    return $images[$image] ?? url('assets/images/products/' . $image);
}
/** Existing products keep their original cover when no gallery exists yet. */
function product_image_gallery(?string $cover, $encoded): array {
    $images = [];
    if (is_string($cover) && $cover !== '' && $cover !== 'product-placeholder.svg') { $images[] = $cover; }
    $saved = is_string($encoded) ? json_decode($encoded, true) : null;
    if (is_array($saved) && array_is_list($saved)) {
        foreach ($saved as $image) {
            if (is_string($image) && $image !== '' && $image !== 'product-placeholder.svg' && strlen($image) <= 255 && !in_array($image, $images, true)) { $images[] = $image; }
        }
    }
    return $images;
}
function categories(): array {
    $groups = product_groups();
    $categories = [];
    foreach (product_catalog() as $product) {
        $slug = $product['category'];
        if (isset($groups[$slug]) && !isset($categories[$slug])) {
            $categories[$slug] = ['slug'=>$slug, 'name'=>$groups[$slug]['name'], 'image'=>$product['image']];
        }
    }
    return array_values($categories);
}
/** Suggestions for the original catalogue; shop owners can override these. */
function default_product_dishes(?string $slug): string {
    $suggestions = [
        'hind-leg' => '家常炒肉、卤肉、炖肉',
        'shoulder' => '叉烧、煎肉、烤肉',
        'sliced-pork' => '火锅、姜葱炒肉、肉片汤',
        'trimmings' => '肉酱、肉饼、炒肉',
        'pork-fat' => '熬猪油、猪油渣、拌饭',
        'minced-pork' => '肉丸、肉饼、肉碎豆腐',
        'pork-bones' => '玉米骨汤、莲藕骨汤、药材汤',
        'chicken-breast' => '香煎鸡胸、鸡肉沙拉、鸡肉炒菜',
        'frozen-food' => '火锅配料、汤面配料',
    ];
    return $suggestions[$slug ?? ''] ?? '';
}

/** Keep earlier text-only suggestions until an owner adds recipe photos. */
function product_recipes($encoded, string $legacy): array {
    $saved = is_string($encoded) ? json_decode($encoded, true) : null;
    if (is_array($saved) && array_is_list($saved)) {
        $result = [];
        foreach ($saved as $item) {
            if (!is_array($item) || !is_string($item['name'] ?? null) || trim($item['name']) === '') { continue; }
            $image = is_string($item['image'] ?? null) && strlen($item['image']) <= 255 ? $item['image'] : '';
            $result[] = ['name' => $item['name'], 'image' => $image];
        }
        return $result;
    }
    $names = preg_split('/[，、,\r\n]+/u', $legacy) ?: [];
    $result = [];
    foreach ($names as $name) { if (trim($name) !== '') { $result[] = ['name'=>trim($name), 'image'=>'']; } }
    return $result;
}

/** Prices are read from the database for every request, never from the client. */
function product_catalog(bool $includeInactive = false): array {
    $sql = "SELECT p.id AS db_id, p.category_id, COALESCE(p.slug, CONCAT('p-', p.id)) AS code, c.slug AS category, p.name_zh, p.description, p.image_path, p.price_per_kg, p.sale_unit, p.package_price, p.weight_step_g, p.package_weight_g, p.active, dishes.setting_value AS dishes, gallery.setting_value AS gallery, recipes.setting_value AS recipes FROM products p JOIN categories c ON c.id = p.category_id LEFT JOIN settings dishes ON dishes.setting_key = CONCAT('product_dishes_', p.id) LEFT JOIN settings gallery ON gallery.setting_key = CONCAT('product_gallery_', p.id) LEFT JOIN settings recipes ON recipes.setting_key = CONCAT('product_recipes_', p.id)";
    if (!$includeInactive) { $sql .= " WHERE p.active = 1 AND ((p.sale_unit = 'weight' AND p.price_per_kg IS NOT NULL) OR (p.sale_unit = 'package' AND p.package_price IS NOT NULL) OR (p.sale_unit = 'both' AND p.price_per_kg IS NOT NULL AND p.package_price IS NOT NULL))"; }
    $sql .= ' ORDER BY p.id';
    $rows = database()->query($sql)->fetchAll();
    return array_map(static fn(array $p): array => [
        'id' => $p['code'], 'db_id' => (int)$p['db_id'], 'category_id' => (int)$p['category_id'], 'category' => $p['category'],
        'price_sen' => ($p['sale_unit'] === 'package' ? $p['package_price'] : $p['price_per_kg']) === null ? null : (int)round((float)($p['sale_unit'] === 'package' ? $p['package_price'] : $p['price_per_kg']) * 100), 'weight_price_sen'=>$p['price_per_kg'] === null ? null : (int)round((float)$p['price_per_kg'] * 100), 'package_price_sen'=>$p['package_price'] === null ? null : (int)round((float)$p['package_price'] * 100),
        'sale_unit'=>$p['sale_unit'], 'weight_step_g'=>(int)$p['weight_step_g'], 'package_weight_g'=>$p['package_weight_g'] === null ? null : (int)$p['package_weight_g'],
        'name' => $p['name_zh'], 'subtitle' => $p['description'] ?? '', 'dishes' => $p['dishes'] ?? default_product_dishes($p['code']),
        'recipes' => product_recipes($p['recipes'], $p['dishes'] ?? default_product_dishes($p['code'])),
        'image' => $p['image_path'] ?: 'product-placeholder.svg', 'images' => product_image_gallery($p['image_path'], $p['gallery']), 'active' => (bool)$p['active'],
    ], $rows);
}
function product_groups(): array {
    $icons = ['fresh-pork'=>'beef', 'bones'=>'bone', 'fat-offal'=>'circle-dot', 'chicken'=>'drumstick', 'frozen'=>'snowflake'];
    $groups = [];
    foreach (database()->query('SELECT slug, name_zh FROM categories ORDER BY id') as $row) {
        $groups[$row['slug']] = ['name'=>$row['name_zh'], 'icon'=>$icons[$row['slug']] ?? 'package'];
    }
    return $groups;
}
function featured_products(): array {
    $catalog = array_column(product_catalog(), null, 'id');
    $featured = [];
    foreach (['hind-leg', 'shoulder', 'sliced-pork', 'minced-pork'] as $id) {
        if (isset($catalog[$id])) { $featured[$id] = $catalog[$id]; }
    }
    foreach ($catalog as $id=>$product) {
        if (count($featured) >= 4) { break; }
        $featured[$id] = $product;
    }
    return array_values($featured);
}

/** Quantities are stored in grams or whole packages with their sale unit. */
function cart_items(): array {
    $catalog = array_column(product_catalog(), null, 'id');
    $saved = $_SESSION['cart'] ?? [];
    if (!is_array($saved)) { return []; }
    $items = [];
    foreach ($saved as $key => $entry) {
        if (is_int($entry)) { $entry = ['unit'=>'weight', 'quantity'=>$entry * 100]; }
        $id = explode('|', (string)$key, 2)[0];
        $product = $catalog[$id] ?? null;
        $unit = is_array($entry) ? ($entry['unit'] ?? null) : null;
        if (!$product || !in_array($unit, ['weight','package'], true) || ($product['sale_unit'] !== 'both' && $unit !== $product['sale_unit']) || !is_int($entry['quantity'] ?? null)) { continue; }
        $quantity = $entry['quantity'];
        if ($quantity < 1 || ($unit === 'weight' && ($product['weight_price_sen'] === null || $quantity > 1000000 || $quantity % $product['weight_step_g'] !== 0)) || ($unit === 'package' && ($product['package_price_sen'] === null || $quantity > 1000))) { continue; }
        $product['sale_unit'] = $unit;
        $product['price_sen'] = $unit === 'weight' ? $product['weight_price_sen'] : $product['package_price_sen'];
        $items[$id . '|' . $unit] = $product + ['quantity'=>$quantity];
    }
    if (count($items) !== count($saved)) { $_SESSION['cart_error'] = '部分商品已变更，已从购物车移除。'; }
    $_SESSION['cart'] = array_map(static fn(array $item): array => ['unit'=>$item['sale_unit'], 'quantity'=>$item['quantity']], $items);
    return $items;
}
function cart_count(): int { return count(cart_items()); }
function format_kg(int $grams): string { return rtrim(rtrim(number_format($grams / 1000, 3, '.', ''), '0'), '.') ?: '0'; }
function money_sen(int $sen): string { return 'RM ' . number_format($sen / 100, 2, '.', ','); }
function line_total_sen(int $priceSen, int $tenths): int { return intdiv($priceSen * $tenths + 5, 10); }
function item_total_sen(array $item): int { return sale_total_sen($item['price_sen'], $item['quantity'], $item['sale_unit']); }
function item_weight_g(array $item): int { return $item['sale_unit'] === 'weight' ? $item['quantity'] : $item['quantity'] * ($item['package_weight_g'] ?? 0); }
function item_quantity_label(array $item): string { return $item['sale_unit'] === 'package' ? $item['quantity'] . ' 包' : format_kg($item['quantity']) . ' kg'; }
function item_price_unit(array $item): string { return $item['sale_unit'] === 'package' ? '包' : 'kg'; }
function cart_apply($action, $id, $quantity, $requestedUnit = null): array {
    if (!is_string($action) || !is_string($id)) { return [false, '请求无效，请重试。']; }
    $catalog = array_column(product_catalog(), null, 'id');
    cart_items(); $saved = $_SESSION['cart'];
    if ($action === 'clear') { $_SESSION['cart'] = []; return [true, '购物车已清空。']; }
    [$productId, $keyUnit] = array_pad(explode('|', $id, 2), 2, null);
    $product = $catalog[$productId] ?? null;
    if (!$product) { return [false, '找不到该商品，请重新选择。']; }
    $unit = $action === 'add' ? ($requestedUnit ?: ($product['sale_unit'] === 'both' ? 'weight' : $product['sale_unit'])) : ($keyUnit ?: $product['sale_unit']);
    if (!in_array($unit, ['weight','package'], true) || ($product['sale_unit'] !== 'both' && $product['sale_unit'] !== $unit)) { return [false, '商品销售方式已变更。']; }
    $key = $productId . '|' . $unit;
    if ($action === 'remove') { unset($saved[$key]); $_SESSION['cart'] = $saved; return [true, '商品已移除。']; }
    if (!in_array($action, ['add','update'], true) || !is_string($quantity)) { return [false, '请求无效，请重试。']; }
    $amount = sale_quantity($quantity, $unit, $product['weight_step_g']);
    if ($amount === null) { return [false, '请输入有效数量，并按商品规定的单位增减。']; }
    if ($action === 'update' && !isset($saved[$key])) { return [false, '商品不在购物车中。']; }
    if ($action === 'add' && !isset($saved[$key]) && count($saved) >= 100) { return [false, '购物车最多可添加 100 种商品。']; }
    $amount += $action === 'add' ? ($saved[$key]['quantity'] ?? 0) : 0;
    if ($amount > ($unit === 'weight' ? 1000000 : 1000)) { return [false, '商品数量超出上限。']; }
    $saved[$key] = ['unit'=>$unit, 'quantity'=>$amount]; $_SESSION['cart'] = $saved;
    return [true, $action === 'add' ? '商品已加入购物车。' : '数量已更新。'];
}
