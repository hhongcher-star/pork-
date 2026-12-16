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
    $stmt = $db->prepare('SELECT id, category_id, slug, name_zh, description, image_path, price_per_kg, sale_unit, package_price, weight_step_g, package_weight_g, active FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) { http_response_code(404); exit('找不到商品。'); }
}
$dishes = '';
$gallery = [];
$savedRecipes = false;
if ($editing) {
    $stmt = $db->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
    $stmt->execute(['product_dishes_' . $id]);
    $savedDishes = $stmt->fetchColumn();
    $dishes = $savedDishes === false ? default_product_dishes($product['slug']) : (string)$savedDishes;
    $stmt->execute(['product_gallery_' . $id]);
    $gallery = product_image_gallery($product['image_path'], $stmt->fetchColumn());
    $stmt->execute(['product_recipes_' . $id]);
    $savedRecipes = $stmt->fetchColumn();
}
$recipes = product_recipes($savedRecipes, $dishes);
$displayRecipes = [];
foreach ($recipes as $index => $recipe) { $displayRecipes[] = $recipe + ['existing'=>(string)$index]; }
$recipesVersion = hash('sha256', json_encode($recipes, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
$galleryVersion = hash('sha256', json_encode($gallery, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
$form = [
    'name'=>$product['name_zh'] ?? '', 'description'=>$product['description'] ?? '',
    'price'=>$product['price_per_kg'] ?? '', 'category_id'=>(string)($product['category_id'] ?? ''),
    'active'=>(string)($product['active'] ?? '1'),
    'package_price'=>(string)($product['package_price'] ?? ''), 'sale_unit'=>$product['sale_unit'] ?? 'weight', 'weight_step_g'=>(string)($product['weight_step_g'] ?? '100'), 'package_weight_g'=>(string)($product['package_weight_g'] ?? ''),
];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    http_response_code(413);
    $error = '照片总大小超过服务器限制，请减少一次选择的照片，分批保存。';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !csrf_valid($token)) { http_response_code(403); exit('请求已过期，请刷新后重试。'); }
    foreach ($form as $key => $unused) { $form[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : ''; }
    if ($form['sale_unit'] === 'package' && (!ctype_digit($form['weight_step_g']) || (int)$form['weight_step_g'] < 1 || (int)$form['weight_step_g'] > 1000000)) { $form['weight_step_g'] = '100'; }
    if ($form['sale_unit'] === 'weight' && $form['package_weight_g'] !== '' && (!ctype_digit($form['package_weight_g']) || (int)$form['package_weight_g'] < 1 || (int)$form['package_weight_g'] > 1000000)) { $form['package_weight_g'] = ''; }
    if (isset($_POST['recipes_present']) && is_array($_POST['recipes'] ?? null)) {
        $displayRecipes = [];
        foreach (array_slice($_POST['recipes'], 0, max(12, count($recipes)), true) as $entry) {
            if (!is_array($entry) || !is_string($entry['name'] ?? null)) { continue; }
            $existing = is_string($entry['existing'] ?? null) && ctype_digit($entry['existing']) && isset($recipes[(int)$entry['existing']]) ? $entry['existing'] : '';
            $displayRecipes[] = ['name'=>$entry['name'], 'image'=>$existing === '' ? '' : $recipes[(int)$existing]['image'], 'existing'=>$existing];
        }
    }
    if (!preg_match('/^.{1,160}$/us', $form['name']) || !preg_match('/^.{0,500}$/us', $form['description']) ||
        (!in_array($form['sale_unit'], ['weight','both'], true) ? false : !preg_match('/^(?:0|[1-9]\d{0,7})(?:\.\d{1,2})?$/D', $form['price'])) || (!in_array($form['sale_unit'], ['package','both'], true) ? false : !preg_match('/^(?:0|[1-9]\d{0,7})(?:\.\d{1,2})?$/D', $form['package_price'])) ||
        !ctype_digit($form['category_id']) || (int)$form['category_id'] < 1 || !in_array($form['active'], ['0','1'], true) || !in_array($form['sale_unit'], ['weight','package','both'], true) || !ctype_digit($form['weight_step_g']) || (int)$form['weight_step_g'] < 1 || (int)$form['weight_step_g'] > 1000000 || ($form['package_weight_g'] !== '' && (!ctype_digit($form['package_weight_g']) || (int)$form['package_weight_g'] < 1 || (int)$form['package_weight_g'] > 1000000))) {
        $error = '请填写商品名称、分类和有效价格；简介最多 500 字。';
    } else {
        $newImages = [];
        try {
            if ($editing && (!is_string($_POST['gallery_version'] ?? null) || !hash_equals($galleryVersion, $_POST['gallery_version']))) { throw new DomainException('商品照片已被更新，请刷新页面后重新编辑。'); }
            if (!isset($_POST['recipes_present']) || ($editing && (!is_string($_POST['recipes_version'] ?? null) || !hash_equals($recipesVersion, $_POST['recipes_version'])))) { throw new DomainException('料理资料已被更新，请刷新页面后重新编辑。'); }
            $postedRecipes = $_POST['recipes'] ?? [];
            if (!is_array($postedRecipes) || count($postedRecipes) > max(12, count($recipes))) { throw new DomainException('每个商品最多添加 12 道料理。'); }
            $updatedRecipes = [];
            $recipeDisplayRows = [];
            $recipeUploads = [];
            $usedRecipes = [];
            foreach ($postedRecipes as $row => $entry) {
                if (!is_array($entry) || !is_string($entry['name'] ?? null) || !is_string($entry['existing'] ?? null) || (!is_int($row) && (!is_string($row) || !ctype_digit($row)))) { throw new DomainException('料理资料有误，请刷新后重试。'); }
                $name = trim($entry['name']);
                $existing = $entry['existing'];
                if ($existing !== '' && (!ctype_digit($existing) || !isset($recipes[(int)$existing]) || isset($usedRecipes[(int)$existing]))) { throw new DomainException('料理资料有误，请刷新后重试。'); }
                if ($existing !== '') { $usedRecipes[(int)$existing] = true; }
                $file = ['error'=>$_FILES['recipe_images']['error'][$row] ?? UPLOAD_ERR_NO_FILE, 'tmp_name'=>$_FILES['recipe_images']['tmp_name'][$row] ?? null, 'size'=>$_FILES['recipe_images']['size'][$row] ?? null];
                if ($name === '' && $file['error'] === UPLOAD_ERR_NO_FILE) { continue; }
                if (!preg_match('/^.{1,200}$/us', $name)) { throw new DomainException('请为每道料理填写名称，最多 200 字。'); }
                $updatedRecipes[] = ['name'=>$name, 'image'=>$existing === '' ? '' : $recipes[(int)$existing]['image']];
                $recipeDisplayRows[] = ['name'=>$name, 'image'=>$existing === '' ? '' : $recipes[(int)$existing]['image'], 'existing'=>$existing];
                $recipeUploads[] = $file;
            }
            $displayRecipes = $recipeDisplayRows;
            $remove = $_POST['remove_images'] ?? [];
            if (!is_array($remove)) { throw new DomainException('商品照片选择无效，请刷新后重试。'); }
            $removedIndexes = [];
            foreach ($remove as $index) {
                if (!is_string($index) || !ctype_digit($index) || !isset($gallery[(int)$index])) { throw new DomainException('商品照片选择无效，请刷新后重试。'); }
                $removedIndexes[(int)$index] = true;
            }
            $kept = [];
            foreach ($gallery as $index => $image) { if (!isset($removedIndexes[$index])) { $kept[] = $image; } }
            $coverIndex = $_POST['cover_image'] ?? '';
            if (!is_string($coverIndex) || ($coverIndex !== '' && (!ctype_digit($coverIndex) || !isset($gallery[(int)$coverIndex])))) { throw new DomainException('主图选择无效，请刷新后重试。'); }
            if ($coverIndex !== '' && !isset($removedIndexes[(int)$coverIndex])) {
                $chosenCover = $gallery[(int)$coverIndex];
                $kept = array_values(array_filter($kept, static fn(string $item): bool => $item !== $chosenCover));
                array_unshift($kept, $chosenCover);
            }
            $files = $_FILES['images'] ?? null;
            $uploads = [];
            if (is_array($files) && is_array($files['error'] ?? null)) {
                foreach ($files['error'] as $index => $uploadError) {
                    if ($uploadError === UPLOAD_ERR_NO_FILE) { continue; }
                    $uploads[] = ['error'=>$uploadError, 'tmp_name'=>$files['tmp_name'][$index] ?? null, 'size'=>$files['size'][$index] ?? null];
                }
            }
            if (count($kept) + count($uploads) > 6) { throw new DomainException('每个商品最多 6 张照片，请减少选择的照片。'); }
            foreach ($uploads as $file) {
                $saved = save_product_image($file);
                if ($saved !== null) { $newImages[] = $saved; }
            }
            $updatedGallery = array_merge($kept, $newImages);
            foreach ($recipeUploads as $index => $file) {
                $saved = save_product_image($file);
                if ($saved !== null) { $newImages[] = $saved; $updatedRecipes[$index]['image'] = $saved; }
            }
            $cover = $updatedGallery[0] ?? 'product-placeholder.svg';
            $db->beginTransaction();
            $stmt = $db->prepare('SELECT id FROM categories WHERE id = ? FOR UPDATE');
            $stmt->execute([$form['category_id']]);
            if (!$stmt->fetch()) { throw new DomainException('该分类已不存在，请重新选择。'); }
            if ($editing) {
                $stmt = $db->prepare('SELECT id, slug, image_path FROM products WHERE id = ? FOR UPDATE');
                $stmt->execute([$id]);
                $lockedProduct = $stmt->fetch();
                if (!$lockedProduct) { throw new DomainException('该商品已不存在。'); }
                $stmt = $db->prepare('SELECT setting_value FROM settings WHERE setting_key = ? FOR UPDATE');
                $stmt->execute(['product_gallery_' . $id]);
                $lockedGallery = product_image_gallery($lockedProduct['image_path'], $stmt->fetchColumn());
                $lockedVersion = hash('sha256', json_encode($lockedGallery, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
                if (!hash_equals($galleryVersion, $lockedVersion)) { throw new DomainException('商品照片已被更新，请刷新页面后重新编辑。'); }
                $stmt->execute(['product_dishes_' . $id]);
                $lockedDishes = $stmt->fetchColumn();
                $stmt->execute(['product_recipes_' . $id]);
                $lockedRecipes = product_recipes($stmt->fetchColumn(), $lockedDishes === false ? default_product_dishes($lockedProduct['slug']) : (string)$lockedDishes);
                $lockedRecipesVersion = hash('sha256', json_encode($lockedRecipes, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
                if (!hash_equals($recipesVersion, $lockedRecipesVersion)) { throw new DomainException('料理资料已被更新，请刷新页面后重新编辑。'); }
                $sql = 'UPDATE products SET name_zh = ?, description = ?, price_per_kg = ?, category_id = ?, active = ?, image_path = ?, sale_unit = ?, package_price = ?, weight_step_g = ?, package_weight_g = ? WHERE id = ?';
                $params = [$form['name'], $form['description'], $form['price'] === '' ? null : $form['price'], $form['category_id'], $form['active'], $cover, $form['sale_unit'], $form['package_price'] === '' ? null : $form['package_price'], $form['weight_step_g'], $form['package_weight_g'] === '' ? null : $form['package_weight_g'], $id];
                $db->prepare($sql)->execute($params);
            } else {
                $stmt = $db->prepare('INSERT INTO products (name_zh, description, price_per_kg, category_id, active, image_path, sale_unit, package_price, weight_step_g, package_weight_g) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$form['name'], $form['description'], $form['price'] === '' ? null : $form['price'], $form['category_id'], $form['active'], $cover, $form['sale_unit'], $form['package_price'] === '' ? null : $form['package_price'], $form['weight_step_g'], $form['package_weight_g'] === '' ? null : $form['package_weight_g']]);
                $id = $db->lastInsertId();
            }
            $db->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)')->execute(['product_dishes_' . $id, implode('、', array_column($updatedRecipes, 'name'))]);
            $db->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)')->execute(['product_recipes_' . $id, json_encode($updatedRecipes, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
            $db->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)')->execute(['product_gallery_' . $id, json_encode($updatedGallery, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
            $db->commit();
            $_SESSION['admin_flash'] = $editing ? '商品资料已保存，并同步到前台。' : '商品已新增，并同步到前台。';
            header('Location: ' . url('admin/products.php'), true, 303); exit;
        } catch (Throwable $exception) {
            if ($db->inTransaction()) { $db->rollBack(); }
            foreach ($newImages as $newImage) {
                try { discard_new_product_image($newImage); }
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
  <input type="hidden" name="gallery_version" value="<?= e($galleryVersion) ?>">
  <input type="hidden" name="recipes_version" value="<?= e($recipesVersion) ?>">
  <input type="hidden" name="recipes_present" value="1">
  <div class="editor-grid"><label class="settings-field">商品名称<input name="name" value="<?= e($form['name']) ?>" maxlength="160" required></label><label class="settings-field">商品分类<select name="category_id" required><option value="">请选择分类</option><?php foreach ($categories as $category): ?><option value="<?= e((string)$category['id']) ?>"<?= $form['category_id'] === (string)$category['id'] ? ' selected' : '' ?>><?= e($category['name_zh']) ?></option><?php endforeach; ?></select></label><label class="settings-field" data-sale-setting="weight">重量价格 <span>RM / kg</span><input name="price" type="number" min="0" max="99999999.99" step="0.01" value="<?= e((string)$form['price']) ?>"></label><label class="settings-field">展示状态<select name="active"><option value="1"<?= $form['active'] === '1' ? ' selected' : '' ?>>展示中</option><option value="0"<?= $form['active'] === '0' ? ' selected' : '' ?>>已下架</option></select></label></div>
  <div class="editor-grid"><label class="settings-field">销售方式<select name="sale_unit" data-sale-mode><option value="weight"<?= $form['sale_unit'] === 'weight' ? ' selected' : '' ?>>按重量</option><option value="package"<?= $form['sale_unit'] === 'package' ? ' selected' : '' ?>>按包装</option><option value="both"<?= $form['sale_unit'] === 'both' ? ' selected' : '' ?>>同时提供两种</option></select></label><label class="settings-field" data-sale-setting="package">包装价格 <span>RM / 包</span><input name="package_price" type="number" min="0" max="99999999.99" step="0.01" value="<?= e($form['package_price']) ?>"></label><label class="settings-field" data-sale-setting="weight">重量增减单位（克）<input name="weight_step_g" type="number" min="1" max="1000000" step="1" value="<?= e($form['weight_step_g']) ?>" required></label><label class="settings-field" data-sale-setting="package">每包重量（克，选填）<input name="package_weight_g" type="number" min="1" max="1000000" step="1" value="<?= e($form['package_weight_g']) ?>"></label></div>
  <label class="settings-field">商品简介 <span>选填</span><textarea name="description" rows="3" maxlength="500"><?= e($form['description']) ?></textarea></label>
  <section class="recipe-editor" aria-labelledby="recipe-editor-title" data-recipe-editor data-next-index="<?= max(1, count($displayRecipes)) ?>">
    <div class="recipe-editor-heading"><div><span>COOKING IDEAS</span><h2 id="recipe-editor-title">适合料理</h2><p>为这款商品推荐料理，添加名称和照片后会显示在商品窗口。</p></div></div>
    <div class="recipe-editor-list" data-recipe-list>
      <?php if (!$displayRecipes) { $displayRecipes = [['name'=>'', 'image'=>'', 'existing'=>'']]; } ?>
      <?php foreach ($displayRecipes as $row => $recipe): ?><div class="recipe-editor-row" data-recipe-row>
        <div class="recipe-editor-image" data-recipe-preview data-original-src="<?= e($recipe['image'] !== '' ? product_image_url($recipe['image']) : '') ?>"><?php if ($recipe['image'] !== ''): ?><img src="<?= e(product_image_url($recipe['image'])) ?>" alt="料理照片"><?php else: ?><span aria-hidden="true">✦</span><?php endif; ?></div>
        <div class="recipe-editor-fields"><label>料理名称<input name="recipes[<?= $row ?>][name]" value="<?= e($recipe['name']) ?>" maxlength="200" placeholder="例如：玉米骨汤"></label><input type="hidden" name="recipes[<?= $row ?>][existing]" value="<?= e($recipe['existing']) ?>"><label class="recipe-image-picker"><input type="file" name="recipe_images[<?= $row ?>]" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" aria-label="选择料理照片"><span><?= $recipe['image'] !== '' ? '更换照片' : '＋ 添加照片' ?></span><small data-recipe-filename>JPG / PNG / WebP，最多 2 MB</small></label></div>
        <button class="recipe-remove" type="button" data-recipe-remove aria-label="移除这道料理">×</button>
      </div><?php endforeach; ?>
    </div>
    <template data-recipe-template><div class="recipe-editor-row" data-recipe-row><div class="recipe-editor-image" data-recipe-preview><span aria-hidden="true">✦</span></div><div class="recipe-editor-fields"><label>料理名称<input name="recipes[__INDEX__][name]" maxlength="200" placeholder="例如：玉米骨汤"></label><input type="hidden" name="recipes[__INDEX__][existing]" value=""><label class="recipe-image-picker"><input type="file" name="recipe_images[__INDEX__]" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" aria-label="选择料理照片"><span>＋ 添加照片</span><small data-recipe-filename>JPG / PNG / WebP，最多 2 MB</small></label></div><button class="recipe-remove" type="button" data-recipe-remove aria-label="移除这道料理">×</button></div></template>
    <button class="recipe-add" type="button" data-recipe-add>＋ 添加料理</button><p class="recipe-editor-note">最多添加 12 道料理，照片选填；不更换照片时会保留原图。</p>
  </section>
  <section class="product-gallery-editor" aria-labelledby="gallery-editor-title">
    <div class="product-gallery-editor-heading"><div><h2 id="gallery-editor-title">商品照片</h2><p>最多 6 张，每张不超过 2 MB，可分批添加。选择主图，会显示在商品列表。</p></div><span><?= count($gallery) ?> / 6</span></div>
    <?php if ($gallery): ?><div class="product-gallery-existing"><?php foreach ($gallery as $index => $image): ?><div class="product-gallery-item"><img src="<?= e(product_image_url($image)) ?>" alt="<?= e($form['name']) ?>照片 <?= $index + 1 ?>"><div class="product-gallery-controls"><label><input type="radio" name="cover_image" value="<?= $index ?>"<?= $index === 0 ? ' checked' : '' ?>> 主图</label><label><input type="checkbox" name="remove_images[]" value="<?= $index ?>"> 移除</label></div></div><?php endforeach; ?></div><?php endif; ?>
    <div class="settings-field product-upload-field"><span class="product-upload-title">添加照片 <small>JPG / PNG / WebP，可一次选择多张</small></span><label class="product-upload" data-image-picker><input name="images[]" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple aria-label="选择商品照片"><span class="product-upload-button">＋ 选择照片</span><span class="product-upload-filename" data-image-name aria-live="polite">尚未选择照片</span></label></div>
    <p class="settings-note">保存后可将新照片设为主图。移除只会从商品中移除照片。</p>
  </section>
  <div class="settings-save"><a class="secondary-button admin-action" href="<?= e(url('admin/products.php')) ?>">取消</a><button class="primary-button" type="submit"<?= !$categories ? ' disabled' : '' ?>><?= $editing ? '保存修改' : '新增商品' ?></button></div>
</form>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
