<?php $currentPage = basename($_SERVER['SCRIPT_NAME'] ?? ''); ?>
<header class="site-header">
  <div class="container nav-inner">
    <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="南马鲜肉批发 首页">
      <span class="header-logo" aria-hidden="true"><img src="<?= e(url('assets/icons/pig.svg')) ?>" alt=""></span>
      <span><strong>南马鲜肉批发</strong><small>SOUTHERN FRESH MEAT WHOLESALE</small></span>
    </a>
    <nav class="main-nav" id="main-nav" aria-label="主导航">
      <a href="<?= e(url('index.php')) ?>"<?= $currentPage === 'index.php' ? ' class="active" aria-current="page"' : '' ?>>首页</a>
      <a href="<?= e(url('products.php')) ?>"<?= $currentPage === 'products.php' ? ' class="active" aria-current="page"' : '' ?>>产品分类</a>
      <a href="<?= e(url('about.php')) ?>"<?= $currentPage === 'about.php' ? ' class="active" aria-current="page"' : '' ?>>关于我们</a>
    </nav>
    <div class="nav-actions">
      <a href="<?= e(url('products.php')) ?>" aria-label="浏览产品"><i data-lucide="search"></i></a>
      <a class="cart-nav-link" href="<?= e(url('cart.php')) ?>" aria-label="购物车，<?= cart_count() ?> 种商品"><i data-lucide="shopping-cart"></i><span class="cart-count"><?= cart_count() ?></span></a>
      <button class="menu-toggle" type="button" aria-label="打开菜单" aria-expanded="false" aria-controls="main-nav"><i data-lucide="menu"></i></button>
    </div>
  </div>
</header>
