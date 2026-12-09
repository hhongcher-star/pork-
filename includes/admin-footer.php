<?php if (!empty($adminEmbedded)): ?>
</main><?php render_admin_guide_dialog(); ?></body></html>
<?php else: ?>
    </main>
    <footer class="admin-footer"><span>© <?= date('Y') ?> 南马鲜肉批发</span><span>MANAGEMENT PORTAL</span></footer>
  </div>
</div>
<?php $adminAddingProduct = $adminPage === 'products' && $adminTitle === '新增商品'; ?>
<nav class="admin-bottom-nav" aria-label="手机后台导航">
  <a href="<?= e(url('admin/index.php')) ?>"<?= $adminPage === 'dashboard' ? ' class="is-active" aria-current="page"' : '' ?>><?= admin_icon('grid') ?><span>工作台</span></a>
  <a href="<?= e(url('admin/orders.php')) ?>"<?= $adminPage === 'orders' ? ' class="is-active" aria-current="page"' : '' ?>><?= admin_icon('orders') ?><span>订单</span></a>
  <a class="mobile-nav-add<?= $adminAddingProduct ? ' is-active' : '' ?>" href="<?= e(url('admin/product-form.php')) ?>"<?= $adminAddingProduct ? ' aria-current="page"' : '' ?>><span class="mobile-add-icon"><?= admin_icon('plus') ?></span><span>新增商品</span></a>
  <a href="<?= e(url('admin/products.php')) ?>"<?= $adminPage === 'products' && !$adminAddingProduct ? ' class="is-active" aria-current="page"' : '' ?>><?= admin_icon('products') ?><span>商品</span></a>
  <a href="<?= e(url('admin/settings.php')) ?>"<?= $adminPage === 'settings' ? ' class="is-active" aria-current="page"' : '' ?>><?= admin_icon('delivery') ?><span>运费</span></a>
</nav>
<?php render_admin_guide_dialog(); ?>
</body></html>
<?php endif; ?>
