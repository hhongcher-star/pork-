<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-guide.php';
header('Cache-Control: no-store');
require_admin_entry();
if (is_admin()) { header('Location: ' . url('admin/index.php')); exit; }
$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !csrf_valid($token)) { $error = '页面已过期，请刷新后重试。'; }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190 || $password === '' || strlen($password) > 4096) { $error = '请输入有效的邮箱和密码。'; }
    else {
        try {
            if (admin_login($email, $password)) { header('Location: ' . url('admin/index.php')); exit; }
            $error = '邮箱或密码不正确，或尝试次数过多。请稍后再试。';
        } catch (Throwable $exception) {
            error_log('Admin login unavailable: ' . $exception->getMessage());
            $error = '登录服务暂时不可用，请联系网站管理员。';
        }
    }
}
?>
<!doctype html>
<html lang="zh-Hans">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>后台登录 | 南马鲜肉批发</title><link rel="icon" type="image/svg+xml" href="<?= e(url('assets/icons/favicon.svg') . '?v=' . substr(hash_file('sha256', __DIR__ . '/../assets/icons/favicon.svg'), 0, 12)) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/admin.css') . '?v=' . substr(hash_file('sha256', __DIR__ . '/../assets/css/admin.css'), 0, 12)) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/admin-guide.css') . '?v=' . substr(hash_file('sha256', __DIR__ . '/../assets/css/admin-guide.css'), 0, 12)) ?>"></head>
<body class="login-page">
  <main class="login-shell">
    <section class="login-aside" aria-label="南马鲜肉批发管理后台">
      <a class="aside-brand" href="<?= e(url('index.php')) ?>"><img src="<?= e(url('assets/icons/pig.svg')) ?>" alt=""><span><strong>南马鲜肉批发</strong><small>SOUTHERN FRESH MEAT WHOLESALE</small></span></a>
      <div class="aside-copy"><span class="aside-kicker">MANAGEMENT PORTAL <i></i></span><h1>用心经营，<br>从这里开始<span>。</span></h1><p>欢迎来到南马鲜肉批发管理后台。<br>登录您的管理员账户，开启工作。</p></div>
      <div class="aside-bottom"><span>南马鲜肉批发</span><span>管理后台 / ADMIN PORTAL</span></div>
    </section>
    <section class="login-main">
      <a class="back-link" href="<?= e(url('index.php')) ?>"><span aria-hidden="true">←</span> 返回网站首页</a>
      <div class="login-content">
        <div class="mobile-brand"><img src="<?= e(url('assets/icons/pig.svg')) ?>" alt=""><strong>南马鲜肉批发</strong></div>
        <div class="login-label"><span></span> ADMIN PORTAL</div><h2>管理员登录</h2><p class="login-intro">欢迎回来，请输入您的账户信息。</p><div class="login-guide-entry"><?php render_admin_guide_button(); ?></div>
        <?php if ($error !== ''): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="<?= e(url('admin/login.php')) ?>">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <div class="field"><label for="email">邮箱地址</label><input id="email" name="email" type="email" value="<?= e($email) ?>" placeholder="请输入管理员邮箱" autocomplete="username" maxlength="190" required></div>
          <div class="field"><label for="password">密码</label><div class="password-wrap"><input id="password" name="password" type="password" placeholder="请输入密码" autocomplete="current-password" required><button class="show-password" type="button" aria-label="显示密码" aria-pressed="false">显示</button></div></div>
          <button class="submit-button" type="submit">登录后台 <span aria-hidden="true">→</span></button>
        </form>
        <p class="login-help">无法登录？请联系网站管理员。</p>
      </div>
      <footer class="login-footer">© <?= date('Y') ?> 南马鲜肉批发 <span>·</span> 管理后台</footer>
    </section>
  </main>
  <?php render_admin_guide_dialog(); ?>
  <script src="<?= e(url('assets/js/admin-guide.js') . '?v=' . substr(hash_file('sha256', __DIR__ . '/../assets/js/admin-guide.js'), 0, 12)) ?>" defer></script>
  <script src="<?= e(url('assets/js/admin-login.js') . '?v=' . substr(hash_file('sha256', __DIR__ . '/../assets/js/admin-login.js'), 0, 12)) ?>" defer></script>
</body></html>
