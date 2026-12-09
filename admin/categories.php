<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$db = database();
$adminEmbedded = isset($_GET['dialog']) && $_GET['dialog'] === '1';
$categoryUrl = url('admin/categories.php' . ($adminEmbedded ? '?dialog=1' : ''));
$error = '';
$newName = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !csrf_valid($token)) { http_response_code(403); exit('请求已过期，请刷新后重试。'); }
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $id = is_string($_POST['category_id'] ?? null) ? $_POST['category_id'] : '';
    $target = is_string($_POST['target_id'] ?? null) ? $_POST['target_id'] : '';
    $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
    if ($action === 'create') { $newName = $name; }
    try {
        if (!in_array($action, ['create','rename','move','delete'], true)) { throw new DomainException('请求无效。'); }
        if ($action !== 'create' && (!ctype_digit($id) || (int)$id < 1)) { throw new DomainException('请选择有效的分类。'); }
        $db->beginTransaction();
        if ($action === 'create' || $action === 'rename') {
            if (!preg_match('/^.{1,120}$/us', $name)) { throw new DomainException('分类名称不能为空，最多 120 个字。'); }
            $stmt = $db->prepare('SELECT id FROM categories WHERE name_zh = ? AND id <> ? LIMIT 1');
            $stmt->execute([$name, $action === 'rename' ? $id : 0]);
            if ($stmt->fetch()) { throw new DomainException('这个分类名称已存在，请使用其他名称。'); }
            if ($action === 'create') {
                $db->prepare('INSERT INTO categories (name_zh, slug) VALUES (?, ?)')->execute([$name, 'cat-' . bin2hex(random_bytes(12))]);
                $message = '分类已新增。';
            } else {
                $stmt = $db->prepare('SELECT id FROM categories WHERE id = ? FOR UPDATE'); $stmt->execute([$id]);
                if (!$stmt->fetch()) { throw new DomainException('该分类已不存在。'); }
                $db->prepare('UPDATE categories SET name_zh = ? WHERE id = ?')->execute([$name, $id]);
                $message = '分类名称已更新。';
            }
        } else {
            if ($target !== '' && (!ctype_digit($target) || (int)$target < 1 || $target === $id)) { throw new DomainException('请选择其他有效分类。'); }
            if ($action === 'move' && $target === '') { throw new DomainException('请选择要转移到的分类。'); }
            $ids = $target !== '' ? [$id, $target] : [$id];
            $stmt = $db->prepare('SELECT id FROM categories WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY id FOR UPDATE');
            $stmt->execute($ids);
            if (count($stmt->fetchAll()) !== count($ids)) { throw new DomainException('分类已发生变化，请刷新后重试。'); }
            if ($action === 'move') {
                $selected = $_POST['products'] ?? [];
                if (!is_array($selected) || !$selected || count($selected) > 500) { throw new DomainException('请选择 1 至 500 个商品。'); }
                foreach ($selected as $value) { if (!is_string($value) || !ctype_digit($value) || (int)$value < 1) { throw new DomainException('商品选择无效。'); } }
                $selected = array_values(array_unique($selected));
                $placeholders = implode(',', array_fill(0, count($selected), '?'));
                $stmt = $db->prepare("SELECT id FROM products WHERE category_id = ? AND id IN ($placeholders) FOR UPDATE");
                $stmt->execute(array_merge([$id], $selected));
                if (count($stmt->fetchAll()) !== count($selected)) { throw new DomainException('部分商品已变更，请刷新后重新选择。'); }
                $stmt = $db->prepare("UPDATE products SET category_id = ? WHERE category_id = ? AND id IN ($placeholders)");
                $stmt->execute(array_merge([$target, $id], $selected));
                $message = '已转移 ' . count($selected) . ' 个商品。';
            } else {
                $stmt = $db->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
                $stmt->execute([$id]); $count = (int)$stmt->fetchColumn();
                if ($count > 0 && $target === '') { throw new DomainException('分类下还有商品，请先选择目标分类或批量转移商品。'); }
                if ($count > 0) { $db->prepare('UPDATE products SET category_id = ? WHERE category_id = ?')->execute([$target, $id]); }
                $db->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
                $message = $count > 0 ? '分类已删除，' . $count . ' 个商品已转移。' : '空分类已删除。';
            }
        }
        $db->commit();
        $_SESSION['admin_flash'] = $message;
        header('Location: ' . $categoryUrl, true, 303); exit;
    } catch (Throwable $exception) {
        if ($db->inTransaction()) { $db->rollBack(); }
        $error = $exception instanceof DomainException ? $exception->getMessage() : '操作失败，请稍后重试。';
        if (!$exception instanceof DomainException) { error_log('Category management failed: ' . $exception->getMessage()); }
    }
}
$categories = $db->query('SELECT c.id, c.name_zh, COUNT(p.id) AS product_count FROM categories c LEFT JOIN products p ON p.category_id = c.id GROUP BY c.id, c.name_zh ORDER BY c.id')->fetchAll();
$productRows = $db->query('SELECT id, category_id, name_zh, image_path, active FROM products ORDER BY id')->fetchAll();
$byCategory = [];
foreach ($productRows as $item) { $byCategory[(int)$item['category_id']][] = $item; }
$adminPage = 'categories'; $adminTitle = '分类管理';
require __DIR__ . '/../includes/admin-header.php';
?>
<div class="page-heading"><div><div class="page-kicker">CATEGORIES <span></span></div><h1>分类管理</h1><p>查看分类里的商品，快速转移或调整分类。</p></div><?php if (!$adminEmbedded): ?><a class="secondary-button admin-action" href="<?= e(url('admin/products.php')) ?>">返回商品管理</a><?php endif; ?></div>
<?php if ($error !== ''): ?><p class="admin-flash admin-error" role="alert"><?= e($error) ?></p><?php endif; ?>
<?php if (!empty($_SESSION['admin_flash'])): ?><p class="admin-flash" role="status"><?= e($_SESSION['admin_flash']) ?></p><?php unset($_SESSION['admin_flash']); endif; ?>
<section class="panel category-create"><div><h2>新增分类</h2><p>新增后可在商品编辑页面选择。</p></div><form method="post" action="<?= e($categoryUrl) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="create"><label class="sr-only" for="new-category">分类名称</label><input id="new-category" name="name" maxlength="120" placeholder="输入分类名称" value="<?= e($newName) ?>" required><button class="primary-button" type="submit">＋ 新增分类</button></form></section>
<div class="category-list-heading"><h2>现有分类 <span><?= count($categories) ?></span></h2><p>商品数量包含已下架商品。</p></div>
<div class="category-list">
<?php foreach ($categories as $category): $categoryId = (string)$category['id']; $items = $byCategory[(int)$categoryId] ?? []; $others = array_values(array_filter($categories, static fn(array $other): bool => (string)$other['id'] !== $categoryId)); ?>
  <section class="panel category-panel"><div class="category-card-heading"><div class="category-name-wrap"><span class="settings-icon"><?= admin_icon('categories') ?></span><div><h3><?= e($category['name_zh']) ?></h3><p><?= count($items) ?> 个商品</p></div></div><details class="category-rename"><summary>修改名称</summary><form method="post" action="<?= e($categoryUrl) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="rename"><input type="hidden" name="category_id" value="<?= e($categoryId) ?>"><input name="name" maxlength="120" value="<?= e($category['name_zh']) ?>" aria-label="分类名称" required><button type="submit">保存</button></form></details></div>
    <details class="category-detail"><summary>查看商品与调整分类 <span class="when-closed">展开 ›</span><span class="when-open">收起 ⌃</span></summary><div class="category-detail-content">
      <?php if ($items && $others): ?><form method="post" action="<?= e($categoryUrl) ?>" class="category-move"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="move"><input type="hidden" name="category_id" value="<?= e($categoryId) ?>"><div class="category-select-heading"><strong>选择要转移的商品</strong><label><input type="checkbox" data-select-all> 全选</label></div><div class="category-products"><?php foreach ($items as $item): ?><label><input type="checkbox" name="products[]" value="<?= e((string)$item['id']) ?>" data-category-product><img src="<?= e(product_image_url($item['image_path'] ?: 'product-placeholder.svg')) ?>" alt=""><span><?= e($item['name_zh']) ?></span><?php if (!$item['active']): ?><small>已下架</small><?php endif; ?></label><?php endforeach; ?></div><div class="category-transfer"><label>转移到 <select name="target_id" required><option value="">选择目标分类</option><?php foreach ($others as $other): ?><option value="<?= e((string)$other['id']) ?>"><?= e($other['name_zh']) ?></option><?php endforeach; ?></select></label><button type="submit" class="secondary-button admin-action">转移选中商品</button></div></form>
      <?php elseif ($items): ?><p class="settings-note">这个分类下有 <?= count($items) ?> 个商品。请先新增其他分类，才能转移商品。</p><div class="category-products"><?php foreach ($items as $item): ?><div><img src="<?= e(product_image_url($item['image_path'] ?: 'product-placeholder.svg')) ?>" alt=""><span><?= e($item['name_zh']) ?><?= !$item['active'] ? '（已下架）' : '' ?></span></div><?php endforeach; ?></div>
      <?php else: ?><p class="settings-note">这个分类还没有商品。</p><?php endif; ?>
      <form method="post" action="<?= e($categoryUrl) ?>" class="category-delete" data-confirm="<?= $items ? '确认将此分类下的全部商品转移后删除分类吗？' : '确认删除这个空分类吗？' ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="category_id" value="<?= e($categoryId) ?>"><div><strong>删除分类</strong><p><?= $items ? '删除前，必须把此分类下全部商品转移到其他分类。' : '这是空分类，可直接删除。' ?></p></div><?php if ($items && $others): ?><label><span class="sr-only">转移全部商品到</span><select name="target_id" required><option value="">选择目标分类</option><?php foreach ($others as $other): ?><option value="<?= e((string)$other['id']) ?>"><?= e($other['name_zh']) ?></option><?php endforeach; ?></select></label><?php endif; ?><button type="submit"<?= $items && !$others ? ' disabled' : '' ?>><?= $items ? '转移并删除' : '删除分类' ?></button></form>
    </div></details>
  </section>
<?php endforeach; ?>
<?php if (!$categories): ?><div class="panel empty-results">暂无分类，请先新增分类。</div><?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
