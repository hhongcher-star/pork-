<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string { return BASE_PATH . '/' . ltrim($path, '/'); }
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
    $sql = "SELECT p.id AS db_id, p.category_id, COALESCE(p.slug, CONCAT('p-', p.id)) AS code, c.slug AS category, p.name_zh, p.description, p.image_path, p.price_per_kg, p.active, dishes.setting_value AS dishes, gallery.setting_value AS gallery, recipes.setting_value AS recipes FROM products p JOIN categories c ON c.id = p.category_id LEFT JOIN settings dishes ON dishes.setting_key = CONCAT('product_dishes_', p.id) LEFT JOIN settings gallery ON gallery.setting_key = CONCAT('product_gallery_', p.id) LEFT JOIN settings recipes ON recipes.setting_key = CONCAT('product_recipes_', p.id)";
    if (!$includeInactive) { $sql .= ' WHERE p.active = 1 AND p.price_per_kg IS NOT NULL'; }
    $sql .= ' ORDER BY p.id';
    $rows = database()->query($sql)->fetchAll();
    return array_map(static fn(array $p): array => [
        'id' => $p['code'], 'db_id' => (int)$p['db_id'], 'category_id' => (int)$p['category_id'], 'category' => $p['category'],
        'price_sen' => $p['price_per_kg'] === null ? null : (int)round((float)$p['price_per_kg'] * 100),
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

/** Return only known products and validated quantities, stored as tenths of a kilogram. */
function cart_items(): array {
    $catalog = array_column(product_catalog(), null, 'id');
    $saved = $_SESSION['cart'] ?? [];
    if (!is_array($saved)) { return []; }
    $items = [];
    foreach ($saved as $id => $tenths) {
        if (isset($catalog[$id]) && is_int($tenths) && $tenths >= 1 && $tenths <= 10000) {
            $items[$id] = $catalog[$id] + ['tenths' => $tenths];
        }
    }
    if (count($items) !== count($saved)) {
        $_SESSION['cart'] = array_map(static fn(array $item): int => $item['tenths'], $items);
        $_SESSION['cart_error'] = '部分商品已下架或不可购买，已从购物车移除。';
    }
    return $items;
}
function cart_count(): int { return count(cart_items()); }
function format_kg(int $tenths): string { return $tenths % 10 === 0 ? (string) intdiv($tenths, 10) : number_format($tenths / 10, 1, '.', ''); }
function parse_kg($value): ?int {
    if (!is_string($value) || !preg_match('/^(?:0|[1-9]\d{0,3})(?:\.\d)?$/D', $value)) { return null; }
    $tenths = (int) round((float) $value * 10);
    return $tenths >= 1 && $tenths <= 10000 ? $tenths : null;
}

function money_sen(int $sen): string { return 'RM ' . number_format($sen / 100, 2, '.', ','); }
function line_total_sen(int $priceSen, int $tenths): int { return intdiv($priceSen * $tenths + 5, 10); }

/** Modify a cart using only server-side catalogue data and validated quantities. */
function cart_apply($action, $id, $quantity): array {
    if (!is_string($action) || !is_string($id)) { return [false, '请求无效，请重试。']; }
    $catalog = array_column(product_catalog(), null, 'id');
    $saved = [];
    foreach (cart_items() as $key => $item) { $saved[$key] = $item['tenths']; }
    if ($action === 'clear') { $_SESSION['cart'] = []; return [true, '购物车已清空。']; }
    if (!isset($catalog[$id])) { return [false, '找不到该商品，请重新选择。']; }
    if ($action === 'remove') { unset($saved[$id]); $_SESSION['cart'] = $saved; return [true, '商品已移除。']; }
    if ($action !== 'add' && $action !== 'update') { return [false, '请求无效，请重试。']; }
    $tenths = parse_kg($quantity);
    if ($tenths === null) { return [false, '请输入 0.1 至 1000 公斤的数量，最多保留一位小数。']; }
    if ($action === 'update' && !isset($saved[$id])) { return [false, '商品不在购物车中，请重新选择。']; }
    if ($action === 'add' && !isset($saved[$id]) && count($saved) >= 100) { return [false, '购物车最多可添加 100 种商品。']; }
    $newQuantity = $action === 'add' ? ($saved[$id] ?? 0) + $tenths : $tenths;
    if ($newQuantity > 10000) { return [false, '单个商品数量不能超过 1000 公斤。']; }
    $saved[$id] = $newQuantity;
    $_SESSION['cart'] = $saved;
    return [true, $action === 'add' ? '商品已加入购物车。' : '数量已更新。'];
}
