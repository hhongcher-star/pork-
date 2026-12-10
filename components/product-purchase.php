<dialog class="purchase-dialog" aria-labelledby="purchase-title" aria-describedby="purchase-description">
  <div class="purchase-panel">
    <div class="purchase-topline"><span class="purchase-brand"><img src="<?= e(url('assets/icons/pig.svg')) ?>" alt=""> 南马鲜肉批发</span><button class="purchase-close" type="button" aria-label="关闭选购窗口">×</button></div>
    <div class="purchase-heading"><span>FRESH SELECTION</span><h2>挑选新鲜好货</h2><p>选择需要的重量，加入您的采购清单。</p></div>
    <section class="purchase-gallery" aria-label="商品照片"><div class="purchase-gallery-main"><img class="purchase-image" alt=""><button type="button" class="purchase-gallery-prev" aria-label="上一张照片" hidden>‹</button><button type="button" class="purchase-gallery-next" aria-label="下一张照片" hidden>›</button><span class="purchase-gallery-count" aria-live="polite" hidden></span></div><div class="purchase-gallery-thumbnails" aria-label="选择商品照片"></div></section>
    <div class="purchase-product"><div class="purchase-product-info"><h3 id="purchase-title"></h3><p id="purchase-description"></p><div class="purchase-price"></div></div></div>
    <section class="purchase-dishes" hidden aria-label="适合料理"><div class="purchase-dishes-heading"><span class="purchase-dishes-icon" aria-hidden="true">✦</span><div><h3>适合料理</h3><p>这款食材可以这样做</p></div></div><div class="purchase-dishes-list"></div></section>
    <div class="purchase-form-slot"></div>
    <p class="purchase-footnote"><i data-lucide="shield-check" aria-hidden="true"></i> 新鲜直供 · 按重量选购</p>
  </div>
</dialog>
