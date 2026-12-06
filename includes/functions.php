<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string { return BASE_PATH . '/' . ltrim($path, '/'); }
function csrf_token(): string { if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); } return $_SESSION['csrf_token']; }
function csrf_valid(?string $token): bool { return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token); }
function product_image_url(string $image): string {
    $images = [
        'pork-shoulder-photo' => 'https://upload.wikimedia.org/wikipedia/commons/6/6b/Pork_Shoulder%2C_Coppa_Cut_%286853905869%29.jpg',
        'pork-fat-photo' => 'https://upload.wikimedia.org/wikipedia/commons/4/46/Pork_suet_%281%29.jpg',
        'chicken-breast-photo' => 'https://images.pexels.com/photos/5769376/pexels-photo-5769376.jpeg?auto=compress&cs=tinysrgb&w=1200',
    ];
    return $images[$image] ?? url('assets/images/products/' . $image);
}
function categories(): array {
    return array_map(static fn(array $product): array => ['name' => $product['name'], 'image' => $product['image']], product_catalog());
}
/** Sample products: prices in sen per kilogram, pending business confirmation. */
function product_catalog(): array { return [
 ['id'=>'hind-leg','category'=>'fresh-pork','price_sen'=>2300,'name'=>'无皮后腿肉','subtitle'=>'精选鲜肉，适合多种烹调','image'=>'hind-leg-generated.jpg'],
 ['id'=>'shoulder','category'=>'fresh-pork','price_sen'=>2600,'name'=>'无皮梅头肉','subtitle'=>'肉质鲜嫩，适合餐饮采购','image'=>'pork-shoulder-photo'],
 ['id'=>'sliced-pork','category'=>'fresh-pork','price_sen'=>2500,'name'=>'新鲜肉片','subtitle'=>'便捷备料，满足日常所需','image'=>'sliced.jpg'],
 ['id'=>'trimmings','category'=>'fresh-pork','price_sen'=>1800,'name'=>'肉头','subtitle'=>'适合多种餐饮备料需求','image'=>'pork-trimmings-generated.jpg'],
 ['id'=>'pork-fat','category'=>'fat-offal','price_sen'=>900,'name'=>'猪油','subtitle'=>'适合加工及烹调使用','image'=>'pork-fat-photo'],
 ['id'=>'minced-pork','category'=>'fresh-pork','price_sen'=>2200,'name'=>'肉碎','subtitle'=>'多用途食材，适合批量采购','image'=>'minced.jpg'],
 ['id'=>'pork-bones','category'=>'bones','price_sen'=>1500,'name'=>'猪大骨','subtitle'=>'适合熬汤和餐饮备料','image'=>'bones.jpg'],
 ['id'=>'chicken-breast','category'=>'chicken','price_sen'=>1600,'name'=>'冷冻鸡胸','subtitle'=>'冷冻储存，方便采购','image'=>'chicken-breast-photo'],
 ['id'=>'frozen-food','category'=>'frozen','price_sen'=>1800,'name'=>'各类冷冻食品','subtitle'=>'多种冷冻食材，欢迎选购','image'=>'frozen-assortment-generated.jpg']
]; }
function product_groups(): array { return [
 'fresh-pork'=>['name'=>'鲜猪肉类','icon'=>'beef'],
 'bones'=>['name'=>'猪骨类','icon'=>'bone'],
 'fat-offal'=>['name'=>'猪油及副产品','icon'=>'circle-dot'],
 'chicken'=>['name'=>'冷冻鸡肉','icon'=>'drumstick'],
 'frozen'=>['name'=>'各类冷冻食品','icon'=>'snowflake']
]; }
function featured_products(): array {
    $catalog = array_column(product_catalog(), null, 'id');
    return [$catalog['hind-leg'], $catalog['shoulder'], $catalog['sliced-pork'], $catalog['minced-pork']];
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
    $newQuantity = $action === 'add' ? ($saved[$id] ?? 0) + $tenths : $tenths;
    if ($newQuantity > 10000) { return [false, '单个商品数量不能超过 1000 公斤。']; }
    $saved[$id] = $newQuantity;
    $_SESSION['cart'] = $saved;
    return [true, $action === 'add' ? '商品已加入购物车。' : '数量已更新。'];
}
