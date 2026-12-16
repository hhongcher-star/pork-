<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/admin-data.php';
header('Cache-Control: no-store');
require_admin();
require_once __DIR__ . '/admin-guide.php';
$adminPage = $adminPage ?? 'dashboard';
$adminTitle = $adminTitle ?? 'Dashboard';
$adminStylesVersion = substr(hash_file('sha256', __DIR__ . '/../assets/css/admin-dashboard.css'), 0, 12);
$adminScriptVersion = substr(hash_file('sha256', __DIR__ . '/../assets/js/admin-dashboard.js'), 0, 12);
$guideStylesVersion = substr(hash_file('sha256', __DIR__ . '/../assets/css/admin-guide.css'), 0, 12);
$guideScriptVersion = substr(hash_file('sha256', __DIR__ . '/../assets/js/admin-guide.js'), 0, 12);
$icons = [
 'grid'=>'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
 'orders'=>'<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4.5h6M9 10h6M9 14h6M9 18h4"/>',
 'products'=>'<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4 7.5 8 4.5 8-4.5M12 12v9"/>',
 'categories'=>'<path d="M3 6h7l2 2h9v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6Z"/><path d="M3 11h18"/>',
 'delivery'=>'<path d="M3 6h11v10H3zM14 9h4l3 3v4h-7z"/><circle cx="7.5" cy="18" r="1.5"/><circle cx="17.5" cy="18" r="1.5"/>',
 'arrow'=>'<path d="M5 12h14M14 7l5 5-5 5"/>',
 'cart'=>'<circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/><path d="M2 3h2l2.5 11.5h12L21 7H5"/>',
 'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
 'money'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 9h18M7 15h3"/>',
 'search'=>'<circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/>',
 'edit'=>'<path d="m15 5 4 4M4 20l4-.8L19 8a2.8 2.8 0 0 0-4-4L4.8 15 4 20Z"/>',
 'delete'=>'<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5"/>',
 'logout'=>'<path d="M10 17v3H5V4h5v3M14 8l4 4-4 4M8 12h10"/>',
 'menu'=>'<path d="M4 7h16M4 12h16M4 17h16"/>',
 'close'=>'<path d="M6 6l12 12M18 6 6 18"/>',
 'plus'=>'<path d="M12 5v14M5 12h14"/>',
];
function admin_icon(string $name): string {
    global $icons;
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($icons[$name] ?? '') . '</svg>';
}
if (!empty($adminEmbedded)):
?>
<!doctype html><html lang="zh-Hans"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title><?= e($adminTitle) ?> | 南马鲜肉批发</title><link rel="icon" type="image/svg+xml" href="<?= e(url('assets/icons/favicon.svg') . '?v=' . substr(hash_file('sha256', __DIR__ . '/../assets/icons/favicon.svg'), 0, 12)) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/admin.css') . '?v=' . substr(hash_file('sha256', __DIR__ . '/../assets/css/admin.css'), 0, 12)) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/admin-dashboard.css') . '?v=' . $adminStylesVersion) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/admin-guide.css') . '?v=' . $guideStylesVersion) ?>"><script src="<?= e(url('assets/js/admin-guide.js') . '?v=' . $guideScriptVersion) ?>" defer></script><script src="<?= e(url('assets/js/admin-dashboard.js') . '?v=' . $adminScriptVersion) ?>" defer></script><link rel="stylesheet" href="<?= e(url('assets/css/form-controls.css') . '?v=' . substr(hash_file('sha256', __DIR__ . '/../assets/css/form-controls.css'), 0, 12)) ?>"><script src="<?= e(url('assets/js/form-controls.js') . '?v=' . substr(hash_file('sha256', __DIR__ . '/../assets/js/form-controls.js'), 0, 12)) ?>" defer></script></head><body class="admin-body"><main class="category-embedded-content"><div class="admin-guide-embedded"><?php render_admin_guide_button(); ?></div>
<?php else: ?>
<!doctype html>
<html lang="zh-Hans"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title><?= e($adminTitle) ?> | 南马鲜肉批发</title><link rel="icon" type="image/svg+xml" href="<?= e(url('assets/icons/favicon.svg') . '?v=' . substr(hash_file('sha256', __DIR__ . '/../assets/icons/favicon.svg'), 0, 12)) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/admin.css') . '?v=' . substr(hash_file('sha256', __DIR__ . '/../assets/css/admin.css'), 0, 12)) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/admin-dashboard.css') . '?v=' . $adminStylesVersion) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/admin-guide.css') . '?v=' . $guideStylesVersion) ?>"><script src="<?= e(url('assets/js/admin-guide.js') . '?v=' . $guideScriptVersion) ?>" defer></script><script src="<?= e(url('assets/js/admin-dashboard.js') . '?v=' . $adminScriptVersion) ?>" defer></script><link rel="stylesheet" href="<?= e(url('assets/css/form-controls.css') . '?v=' . substr(hash_file('sha256', __DIR__ . '/../assets/css/form-controls.css'), 0, 12)) ?>"><script src="<?= e(url('assets/js/form-controls.js') . '?v=' . substr(hash_file('sha256', __DIR__ . '/../assets/js/form-controls.js'), 0, 12)) ?>" defer></script></head>
<body class="admin-body<?= !empty($adminPrintView) ? ' admin-print-receipt' : '' ?>">
<div class="admin-layout">
  <aside class="admin-sidebar" id="admin-sidebar">
    <div class="sidebar-brand-row"><a class="admin-brand" href="<?= e(url('admin/index.php')) ?>"><img src="<?= e(url('assets/icons/pig.svg')) ?>" alt=""><span><strong>南马鲜肉批发</strong><small>MANAGEMENT PORTAL</small></span></a><button class="sidebar-close" type="button" aria-label="收起导航"><?= admin_icon('close') ?></button></div>
    <div class="sidebar-label">管理中心 <span>WORKSPACE</span></div>
    <nav class="admin-nav" aria-label="后台导航">
      <a href="<?= e(url('admin/index.php')) ?>"<?= $adminPage === 'dashboard' ? ' class="active" aria-current="page"' : '' ?>><?= admin_icon('grid') ?><span>Dashboard</span><span class="nav-arrow">›</span></a>
      <a href="<?= e(url('admin/orders.php')) ?>"<?= $adminPage === 'orders' ? ' class="active" aria-current="page"' : '' ?>><?= admin_icon('orders') ?><span>订单管理</span><span class="nav-arrow">›</span></a>
      <a href="<?= e(url('admin/products.php')) ?>"<?= $adminPage === 'products' ? ' class="active" aria-current="page"' : '' ?>><?= admin_icon('products') ?><span>商品管理</span><span class="nav-arrow">›</span></a>
      <a href="<?= e(url('admin/settings.php')) ?>"<?= $adminPage === 'settings' ? ' class="active" aria-current="page"' : '' ?>><?= admin_icon('delivery') ?><span>运费设置</span><span class="nav-arrow">›</span></a>
    </nav>
    <div class="sidebar-bottom"><div class="sidebar-help"><span>✳</span><div><strong>让每天的工作更简单</strong><p>您的业务管理空间</p></div></div><a class="store-link" href="<?= e(url('index.php')) ?>">返回网站首页 <?= admin_icon('arrow') ?></a></div>
  </aside>
  <div class="admin-main">
    <header class="admin-topbar"><div class="topbar-left"><button class="sidebar-toggle" type="button" aria-label="展开导航" aria-expanded="false" aria-controls="admin-sidebar"><?= admin_icon('menu') ?></button><span>管理中心</span><span class="crumb-divider">/</span><strong><?= e($adminTitle) ?></strong></div><div class="topbar-right"><?php render_admin_guide_button(); ?><div class="account"><span class="avatar">管</span><span class="account-text"><strong>管理员</strong><small><?= e($_SESSION['admin_email'] ?? '') ?></small></span></div><form method="post" action="<?= e(url('admin/logout.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="logout-button" type="submit" title="退出登录" aria-label="退出登录"><?= admin_icon('logout') ?></button></form></div></header>
    <main class="admin-content">
<?php endif; ?>
