<?php require_once __DIR__ . '/../includes/recipe-photos.php'; ?>
<article class="product-card" data-product-dishes="<?= e($product['dishes'] ?? '') ?>" data-product-recipes="<?= e(json_encode(array_map(static function (array $recipe): array { $example = $recipe['image'] === '' ? recipe_web_photo($recipe['name']) : null; return ['name'=>$recipe['name'], 'image'=>$recipe['image'] !== '' ? product_image_url($recipe['image']) : ($example['image'] ?? ''), 'credit'=>$example]; }, $product['recipes'] ?? []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) ?>" data-product-images="<?= e(json_encode(array_map('product_image_url', $product['images'] ?? []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) ?>">
  <?php if ($product['image'] === 'product-placeholder.svg'): ?>
  <div class="product-photo"><img src="<?= e(product_image_url($product['image'])) ?>" alt="" loading="lazy"><span class="product-badge">精选推荐</span></div>
  <?php else: ?>
  <a class="product-photo" href="<?= e(product_image_url($product['image'])) ?>" target="_blank" rel="noopener noreferrer" data-open-purchase aria-label="选择<?= e($product['name']) ?>"><img src="<?= e(product_image_url($product['image'])) ?>" alt="" loading="lazy"><span class="product-badge">精选推荐</span></a>
  <?php endif; ?>
  <div class="product-body">
    <div class="product-info"><h3><?= e($product['name']) ?></h3><p><?= e($product['subtitle']) ?></p></div>
    <div class="product-unit-price"><strong><?= e(money_sen($product['price_sen'])) ?></strong><span> / kg</span><small><?= e(money_sen(line_total_sen($product['price_sen'], 1))) ?> / 100 g</small></div>
    <button class="product-select-button" type="button" data-open-purchase hidden><i data-lucide="shopping-basket" aria-hidden="true"></i><span>查看商品</span><i data-lucide="arrow-right" aria-hidden="true"></i></button>
    <form class="product-cart-form" action="<?= e(url('cart.php')) ?>" method="post" data-price-sen="<?= $product['price_sen'] ?>" data-cart-api="<?= e(url('api/cart.php')) ?>" data-product-name="<?= e($product['name']) ?>">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= e($product['id']) ?>">
      <div class="product-quantity"><label for="product-qty-<?= e($product['id']) ?>">重量</label><div class="weight-stepper"><button type="button" class="weight-minus" aria-label="<?= e($product['name']) ?>减少 100 克" disabled>−</button><input id="product-qty-<?= e($product['id']) ?>" name="quantity" type="number" min="0.1" max="1000" step="0.1" inputmode="decimal" value="1" required><span class="weight-unit">kg</span><button type="button" class="weight-plus" aria-label="<?= e($product['name']) ?>增加 100 克" disabled>＋</button></div></div><p class="weight-grams" aria-live="polite">1,000 g</p>
      <div class="product-subtotal"><span>小计</span><output aria-live="polite"><?= e(money_sen($product['price_sen'])) ?></output></div>
      <button class="product-cart-button" type="submit"><i data-lucide="shopping-cart" aria-hidden="true"></i> 加入购物车</button>
    </form>
    
  </div>
</article>
