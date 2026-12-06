<footer class="footer">
  <img class="footer-watermark" src="<?= e(url('assets/icons/pig.svg')) ?>" alt="" aria-hidden="true">
  <div class="container footer-grid">
    <div class="footer-about">
      <a class="brand footer-brand" href="<?= e(url('index.php')) ?>" aria-label="南马鲜肉批发 首页">
        <span class="footer-logo" aria-hidden="true"><img src="<?= e(url('assets/icons/pig.svg')) ?>" alt=""></span>
        <span><strong>南马鲜肉批发</strong><small>SOUTHERN FRESH MEAT WHOLESALE</small></span>
      </a>
      <span class="footer-registration">公司注册号：JM 0989636-W</span>
    </div>
    <div><h3>快速链接</h3><a href="<?= e(url('index.php')) ?>">首页</a><a href="<?= e(url('products.php')) ?>">产品分类</a><a href="<?= e(url('about.php')) ?>">关于我们</a></div>
    <div><h3>产品分类</h3><a href="<?= e(url('products.php?category=fresh-pork')) ?>">猪肉类</a><a href="<?= e(url('products.php?category=bones')) ?>">猪骨类</a><a href="<?= e(url('products.php?category=fat-offal')) ?>">猪油</a><a href="<?= e(url('products.php?category=chicken')) ?>">冷冻鸡肉</a><a href="<?= e(url('products.php?category=frozen')) ?>">各类冷冻食品</a></div>
    <div class="footer-contact"><h3>联系我们</h3><a href="<?= e(WHATSAPP_URL) ?>" target="_blank" rel="noopener noreferrer"><img class="whatsapp-icon" src="<?= e(url('assets/icons/whatsapp.svg')) ?>" alt="" aria-hidden="true"> 012-758 8058</a><p><i data-lucide="map-pin"></i> Johor, Malaysia</p></div>
  </div>
  <div class="container footer-bottom"><span>© <?= date('Y') ?> 南马鲜肉批发. All rights reserved.</span><span class="icon-credit">Photo: <a href="https://commons.wikimedia.org/wiki/File:Pork_Shoulder,_Coppa_Cut_(6853905869).jpg" target="_blank" rel="noopener noreferrer">Ryan Snyder</a> / <a href="https://creativecommons.org/licenses/by/2.0/" target="_blank" rel="noopener noreferrer">CC BY 2.0</a> · Pig icon: <a href="https://game-icons.net/1x1/skoll/pig.html" target="_blank" rel="noopener noreferrer">Skoll / Game-icons.net</a>, <a href="https://creativecommons.org/licenses/by/3.0/" target="_blank" rel="noopener noreferrer">CC BY 3.0</a></span></div>
</footer>
<?php include __DIR__ . '/../components/product-preview.php'; if (empty($hideFloatingCart)) { include __DIR__ . '/../components/cart-button.php'; } ?></body></html>
