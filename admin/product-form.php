<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/product-images.php';
require_admin();
$id = $_GET['id'] ?? '';
if (!is_string($id) || ($id !== '' && (!ctype_digit($id) || (int)$id < 1))) { http_response_code(400); exit('商品编号无效。'); }
$editing = $id !== '';
$db = database();
$product = null;
if ($editing) {
    $stmt = $db->prepare('SELECT id, category_id, slug, name_zh, description, image_path, price_per_kg, active FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) { http_response_code(404); exit('找不到商品。'); }
}
$dishes = '';
if ($editing) {
    $stmt = $db->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
    $stmt->execute(['product_dishes_' . $id]);
    $savedDishes = $stmt->fetchColumn();
    $dishes = $savedDishes === false ? default_product_dishes($product['slug']) : (string)$savedDishes;
}
$form = [
    'name'=>$product['name_zh'] ?? '', 'description'=>$product['description'] ?? '', 'dishes'=>$dishes,
    'price'=>$product['price_per_kg'] ?? '', 'category_id'=>(string)($product['category_id'] ?? ''),
    'active'=>(string)($product['active'] ?? '1'),
];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !csrf_valid($token)) { http_response_code(403); exit('请求已过期，请刷新后重试。'); }
    foreach ($form as $key => $unused) { $form[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : ''; }
    if (!preg_match('/^.{1,160}$/us', $form['name']) || !preg_match('/^.{0,500}$/us', $form['description']) || !preg_match('/^.{0,200}$/us', $form['dishes']) ||
        !preg_match('/^(?:0|[1-9]\d{0,7})(?:\.\d{1,2})?$/D', $form['price']) ||
        !ctype_digit($form['category_id']) || (int)$form['category_id'] < 1 || !in_array($form['active'], ['0','1'], true)) {
        $error = '请填写商品名称、分类和有效价格；简介最多 500 字，适合料理最多 200 字。';
    } else {
        $newImage = null;
        try {
            $newImage = save_product_image(is_array($_FILES['image'] ?? null) ? $_FILES['image'] : []);
            $db->beginTransaction();
            $stmt = $db->prepare('SELECT id FROM categories WHERE id = ? FOR UPDATE');
            $stmt->execute([$form['category_id']]);
            if (!$stmt->fetch()) { throw new DomainException('该分类已不存在，请重新选择。'); }
            if ($editing) {
                $stmt = $db->prepare('SELECT id FROM products WHERE id = ? FOR UPDATE');
                $stmt->execute([$id]);
                if (!$stmt->fetch()) { throw new DomainException('该商品已不存在。'); }
                $sql = 'UPDATE products SET name_zh = ?, description = ?, price_per_kg = ?, category_id = ?, active = ?';
                $params = [$form['name'], $form['description'], $form['price'], $form['category_id'], $form['active']];
                if ($newImage !== null) { $sql .= ', image_path = ?'; $params[] = 'upload:' . $newImage; }
                $sql .= ' WHERE id = ?'; $params[] = $id;
                $db->prepare($sql)->execute($params);
            } else {
                $stmt = $db->prepare('INSERT INTO products (name_zh, description, price_per_kg, category_id, active, image_path) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$form['name'], $form['description'], $form['price'], $form['category_id'], $form['active'], $newImage !== null ? 'upload:' . $newImage : 'product-placeholder.svg']);
                $id = $db->lastInsertId();
            }
            $db->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)')->execute(['product_dishes_' . $id, $form['dishes']]);
            $db->commit();
            $_SESSION['admin_flash'] = $editing ? '商品资料已保存，并同步到前台。' : '商品已新增，并同步到前台。';
            header('Location: ' . url('admin/products.php'), true, 303); exit;
        } catch (Throwable $exception) {
            if ($db->inTransaction()) { $db->rollBack(); }
            if ($newImage !== null) {
                try { @unlink(product_upload_directory() . DIRECTORY_SEPARATOR . $newImage); }
                catch (Throwable $ignored) { error_log('Could not remove incomplete product upload.'); }
            }
            $error = $exception instanceof DomainException ? $exception->getMessage() : '保存失败，请检查图片存储配置后重试。';
            if (!$exception instanceof DomainException) { error_log('Product save failed: ' . $exception->getMessage()); }
        }
    }
}
$categories = $db->query('SELECT id, name_zh FROM categories ORDER BY id')->fetchAll();
$adminPage = 'products'; $adminTitle = $editing ? '编辑商品' : '新增商品';
require __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-heading"><div><div class="page-kicker">PRODUCT DETAILS <span></span></div><h1><?= $editing ? '编辑商品' : '新增商品' ?></h1><p>填写商品资料，保存后同步到前台。</p></div><a class="secondary-button admin-action" href="<?= e(url('admin/products.php')) ?>">返回商品列表</a></div>
<?php if ($error !== ''): ?><p class="admin-flash admin-error" role="alert"><?= e($error) ?></p><?php endif; ?>
<?php if (!$categories): ?><p class="admin-flash admin-error">请先<a class="inline-link" href="<?= e(url('admin/products.php?manage_categories=1')) ?>">新增分类</a>，再添加商品。</p><?php endif; ?>
<form class="panel product-editor" method="post" enctype="multipart/form-data" action="<?= e(url('admin/product-form.php' . ($editing ? '?id=' . rawurlencode($id) : ''))) ?>">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <div class="editor-grid"><label class="settings-field">商品名称<input name="name" value="<?= e($form['name']) ?>" maxlength="160" required></label><label class="settings-field">商品分类<select name="category_id" required><option value="">请选择分类</option><?php foreach ($categories as $category): ?><option value="<?= e((string)$category['id']) ?>"<?= $form['category_id'] === (string)$category['id'] ? ' selected' : '' ?>><?= e($category['name_zh']) ?></option><?php endforeach; ?></select></label><label class="settings-field">价格 <span>RM / kg</span><input name="price" type="number" min="0" max="99999999.99" step="0.01" value="<?= e((string)$form['price']) ?>" required></label><label class="settings-field">展示状态<select name="active"><option value="1"<?= $form['active'] === '1' ? ' selected' : '' ?>>展示中</option><option value="0"<?= $form['active'] === '0' ? ' selected' : '' ?>>已下架</option></select></label></div>
  <label class="settings-field">商品简介 <span>选填</span><textarea name="description" rows="3" maxlength="500"><?= e($form['description']) ?></textarea></label>
  <label class="settings-field">适合料理 <span>选填，不同料理用顿号或逗号分开</span><textarea name="dishes" rows="2" maxlength="200" placeholder="例如：玉米骨汤、莲藕骨汤、药材汤"><?= e($form['dishes']) ?></textarea></label>
  <div class="product-image-field"><div><?php if ($product && !empty($product['image_path'])): ?><img src="<?= e(product_image_url($product['image_path'])) ?>" alt="目前的商品图片"><?php endif; ?></div><div class="settings-field product-upload-field"><span class="product-upload-title">商品照片 <small>选填，JPG / PNG / WebP，最多 2 MB</small></span><label class="product-upload" data-image-picker><input name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" aria-label="选择商品照片"><span class="product-upload-button">＋ 选择照片</span><span class="product-upload-filename" data-image-name aria-live="polite">尚未选择照片</span></label></div></div>
  <p class="settings-note"><?= $editing ? '不选择新照片时保留原图。' : '不上传照片时会使用默认图片。' ?></p>
  <div class="settings-save"><a class="secondary-button admin-action" href="<?= e(url('admin/products.php')) ?>">取消</a><button class="primary-button" type="submit"<?= !$categories ? ' disabled' : '' ?>><?= $editing ? '保存修改' : '新增商品' ?></button></div>
</form>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
