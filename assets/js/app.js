document.addEventListener('DOMContentLoaded', () => {
  if (window.lucide) window.lucide.createIcons();
  const toggle = document.querySelector('.menu-toggle');
  const nav = document.querySelector('#main-nav');
  if (toggle && nav) {
    toggle.addEventListener('click', () => {
      const open = toggle.getAttribute('aria-expanded') === 'true';
      toggle.setAttribute('aria-expanded', String(!open));
      toggle.setAttribute('aria-label', open ? '打开菜单' : '关闭菜单');
      nav.classList.toggle('is-open', !open);
    });
    nav.querySelectorAll('a').forEach(link => link.addEventListener('click', () => { nav.classList.remove('is-open'); toggle.setAttribute('aria-expanded', 'false'); toggle.setAttribute('aria-label', '打开菜单'); }));
  }
});

document.addEventListener('DOMContentLoaded', () => {
  if (!window.matchMedia || !Element.prototype.animate) return;
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  if (reducedMotion.matches) return;
  const ease = 'cubic-bezier(.22, 1, .36, 1)';
  document.querySelectorAll('.hero-copy > *, .catalog-hero-inner > div > *, .about-hero-copy > *, .contact-hero-copy > *').forEach((element, index) => {
    element.animate([{opacity: 0, transform: 'translateY(12px)'}, {opacity: 1, transform: 'translateY(0)'}], {duration: 520, delay: Math.min(index * 65, 260), easing: ease, fill: 'backwards'});
  });
  if (!('IntersectionObserver' in window)) return;
  const targets = document.querySelectorAll('.benefit, .section-heading, .category-card, .product-card, .factory-content, .about-factory-copy, .about-advantage, .about-gallery-heading, .about-gallery a, .contact-intro, .contact-method, .contact-message');
  const observer = new IntersectionObserver(entries => {
    if (reducedMotion.matches) { observer.disconnect(); return; }
    entries.forEach(entry => {
      if (!entry.isIntersecting) return;
      const element = entry.target;
      observer.unobserve(element);
      const siblings = element.parentElement ? Array.from(element.parentElement.children) : [];
      const stagger = Math.min(Math.max(0, siblings.indexOf(element)) % 4 * 35, 105);
      element.animate([{opacity: 0, transform: 'translateY(14px)'}, {opacity: 1, transform: 'translateY(0)'}], {duration: 480, delay: stagger, easing: ease, fill: 'backwards'});
    });
  }, {threshold: 0.08});
  targets.forEach(element => observer.observe(element));
});

function initialiseWeightControls(root = document) {
  root.querySelectorAll('.product-cart-form, .cart-quantity').forEach(form => {
    if (form.dataset.weightReady === 'true') return;
    form.dataset.weightReady = 'true';
    const input = form.querySelector('input[name="quantity"]');
    const output = form.querySelector('output');
    const grams = form.querySelector('.weight-grams');
    const minus = form.querySelector('.weight-minus');
    const plus = form.querySelector('.weight-plus');
    let price = Number(form.dataset.priceSen);
    let packageUnit = form.dataset.unit === 'package';
    let scale = packageUnit ? 1 : 1000;
    if (form.dataset.dual === 'true') input.min = input.step = String(Number(form.dataset.stepGrams) / 1000);
    let stepSize = Math.round(Number(input.step) * scale);
    const readQuantity = () => {
      const amount = Number(input.value);
      const units = Math.round(amount * scale);
      if (!input.value || !Number.isFinite(amount) || Math.abs(units / scale - amount) > 0.0000001 || units < stepSize || units > 1000 * scale || units % stepSize !== 0) return null;
      return units;
    };
    const update = () => {
      const quantity = readQuantity();
      if (grams) grams.textContent = packageUnit ? (form.dataset.packageWeight && Number(form.dataset.packageWeight) ? form.dataset.packageWeight + ' g / 包' : '') : (quantity === null ? '— g' : quantity.toLocaleString('en-MY') + ' g');
      if (output) {
        const cents = quantity === null ? null : (packageUnit ? price * quantity : Math.floor((price * quantity + 500) / 1000));
        output.textContent = cents === null ? '—' : 'RM ' + (cents / 100).toLocaleString('en-MY', {minimumFractionDigits:2, maximumFractionDigits:2});
      }
      minus.disabled = quantity === null || quantity <= stepSize;
      plus.disabled = quantity === null || quantity + stepSize > 1000 * scale;
    };
    const step = direction => {
      const quantity = readQuantity();
      if (quantity === null) { input.reportValidity(); return; }
      const next = quantity + direction * stepSize;
      if (next < stepSize || next > 1000 * scale) return;
      input.value = String(next / scale);
      update();
      if (form.classList.contains('cart-quantity')) form.requestSubmit();
    };
    minus.addEventListener('click', () => step(-1));
    plus.addEventListener('click', () => step(1));
    const unitSelector = form.querySelector('[data-sale-unit]');
    unitSelector?.addEventListener('change', () => {
      packageUnit = unitSelector.value === 'package';
      scale = packageUnit ? 1 : 1000;
      stepSize = packageUnit ? 1 : Number(form.dataset.stepGrams);
      price = Number(packageUnit ? form.dataset.packagePrice : form.dataset.weightPrice);
      const increment = stepSize / scale;
      input.min = input.step = input.value = String(increment);
      const unit = form.querySelector('.weight-unit');
      if (unit) unit.textContent = packageUnit ? '包' : 'kg';
      const label = form.querySelector('.product-quantity label');
      if (label) label.textContent = packageUnit ? '数量' : '重量';
      update();
    });
    input.addEventListener('input', update);
    if (form.classList.contains('cart-quantity') && form.closest('.cart-view') && window.fetch) {
      const manualUpdate = form.querySelector('.cart-update');
      if (manualUpdate) manualUpdate.hidden = true;
      input.addEventListener('change', () => { if (input.reportValidity()) form.requestSubmit(); });
    }
    update();
  });
}
document.addEventListener('DOMContentLoaded', () => initialiseWeightControls());

document.addEventListener('DOMContentLoaded', () => {
  const region = document.querySelector('[data-shipping-region]');
  const retry = document.querySelector('[data-shipping-recalculate]');
  const status = document.querySelector('[data-shipping-status]');
  const form = region?.form;
  if (!form || !retry || !status) return;
  if (!window.fetch) { retry.hidden = false; return; }
  const submit = form.querySelector('[value="submit"]');
  const quote = form.querySelector('[name="quote"]');
  let currentRequest = 0;
  region.addEventListener('change', async () => {
    const requestId = ++currentRequest;
    submit.disabled = true;
    retry.hidden = true;
    status.textContent = '正在计算运费…';
    try {
      const data = new FormData(form);
      data.set('checkout_action', 'recalculate');
      const response = await fetch(form.action, { method: 'POST', body: data, credentials: 'same-origin' });
      if (!response.ok) throw new Error('Calculation failed');
      const result = new DOMParser().parseFromString(await response.text(), 'text/html');
      if (requestId !== currentRequest) return;
      const updatedSummary = result.querySelector('[data-checkout-summary]');
      const updatedTotals = result.querySelector('.receipt-totals');
      const updatedQuote = result.querySelector('.checkout-form [name="quote"]');
      if (!updatedSummary || !updatedTotals || !updatedQuote) throw new Error('Calculation unavailable');
      document.querySelector('[data-checkout-summary]').replaceWith(updatedSummary);
      document.querySelector('.receipt-totals').replaceWith(updatedTotals);
      quote.value = updatedQuote.value;
      status.textContent = region.value ? '运费已自动更新。' : '请选择配送地区。';
      submit.disabled = false;
    } catch (_) {
      if (requestId !== currentRequest) return;
      status.textContent = '暂时无法自动计算运费，请重试。';
      retry.hidden = false;
    }
  });
});

document.addEventListener('DOMContentLoaded', () => {
  const button = document.querySelector('[data-download-receipt]');
  const receipt = document.querySelector('.receipt');
  if (!button || !receipt) return;
  const status = document.querySelector('[data-checkout-status]');
  const asDataUrl = blob => new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = () => resolve(reader.result);
    reader.onerror = () => reject(reader.error);
    reader.readAsDataURL(blob);
  });
  button.addEventListener('click', async () => {
    button.disabled = true;
    try {
      const stylesheet = document.querySelector('link[rel="stylesheet"]');
      if (!stylesheet) throw new Error('Stylesheet unavailable');
      const response = await fetch(stylesheet.href);
      if (!response.ok) throw new Error('Stylesheet unavailable');
      const css = await response.text();
      const copy = receipt.cloneNode(true);
      await Promise.all(Array.from(copy.querySelectorAll('img')).map(async img => {
        const imageUrl = new URL(img.getAttribute('src'), document.baseURI);
        img.src = imageUrl.href;
        try {
          const imageResponse = await fetch(imageUrl.href);
          if (imageResponse.ok) img.src = await asDataUrl(await imageResponse.blob());
        } catch (_) { /* Keep the original image URL when it cannot be embedded. */ }
      }));
      const html = '<!doctype html><html lang="zh-Hans"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>采购清单 - 南马鲜肉批发</title><style>' + css + '\nbody{background:#f5f5f5;padding:24px}.receipt{max-width:750px;margin:0 auto}@media print{body{padding:0}}</style></head><body>' + copy.outerHTML + '</body></html>';
      const objectUrl = URL.createObjectURL(new Blob([html], {type: 'text/html;charset=utf-8'}));
      const link = document.createElement('a');
      link.href = objectUrl;
      link.download = 'southern-fresh-meat-receipt.html';
      document.body.appendChild(link);
      link.click();
      link.remove();
      setTimeout(() => URL.revokeObjectURL(objectUrl), 10000);
    } catch (_) {
      if (status) status.textContent = '采购清单下载失败，请检查网络后重试。';
    } finally {
      button.disabled = false;
    }
  });
});

document.addEventListener('DOMContentLoaded', () => {
  const forms = document.querySelectorAll('.product-cart-form[data-cart-api]');
  if (!forms.length || !window.fetch) return;
  const notice = document.createElement('div');
  notice.className = 'cart-toast';
  notice.setAttribute('role', 'status');
  notice.setAttribute('aria-live', 'polite');
  document.body.appendChild(notice);
  let noticeTimer;
  const showNotice = (message, isError = false) => {
    notice.textContent = message;
    notice.classList.toggle('is-error', isError);
    notice.classList.add('is-visible');
    clearTimeout(noticeTimer);
    noticeTimer = setTimeout(() => notice.classList.remove('is-visible'), 3200);
  };
  const updateCount = count => {
    document.querySelectorAll('.cart-count, .cart-float-count').forEach(badge => {
      badge.textContent = String(count);
      badge.classList.remove('cart-count-bump');
      void badge.offsetWidth;
      badge.classList.add('cart-count-bump');
    });
    document.querySelectorAll('.cart-nav-link, .cart-float').forEach(link => {
      link.setAttribute('aria-label', '购物车，' + count + ' 种商品');
    });
  };
  const flyToCart = form => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const image = form.closest('.product-card')?.querySelector('.product-photo img') || document.querySelector('.purchase-dialog[open] .purchase-image');
    const destination = document.querySelector('.cart-float') || document.querySelector('.cart-nav-link');
    if (!image || !destination || !image.animate) return;
    const imgRect = image.getBoundingClientRect();
    const btnRect = form.querySelector('.product-cart-button').getBoundingClientRect();
    const target = destination.getBoundingClientRect();
    const imgVisible = imgRect.bottom > 0 && imgRect.top < innerHeight;
    const x = imgVisible ? imgRect.left + imgRect.width / 2 : btnRect.left + btnRect.width / 2;
    const y = imgVisible ? imgRect.top + imgRect.height / 2 : btnRect.top + btnRect.height / 2;
    const clone = image.cloneNode();
    clone.className = 'cart-fly-image';
    clone.alt = '';
    clone.style.left = (x - 32) + 'px';
    clone.style.top = (y - 32) + 'px';
    document.body.appendChild(clone);
    const dx = target.left + target.width / 2 - x;
    const dy = target.top + target.height / 2 - y;
    const anim = clone.animate([{transform:'translate(0,0) scale(1)', opacity:1}, {transform:`translate(${dx * .55}px, ${dy * .55 - 55}px) scale(.7)`, opacity:1, offset:.55}, {transform:`translate(${dx}px, ${dy}px) scale(.15)`, opacity:.25}], {duration:650, easing:'ease-in-out', fill:'forwards'});
    anim.onfinish = () => clone.remove();
    anim.oncancel = () => clone.remove();
  };
  forms.forEach(form => form.addEventListener('submit', async event => {
    event.preventDefault();
    if (!form.reportValidity()) return;
    const button = form.querySelector('.product-cart-button');
    if (button.disabled) return;
    button.disabled = true;
    try {
      const response = await fetch(form.dataset.cartApi, {method:'POST', body:new FormData(form), credentials:'same-origin', headers:{'Accept':'application/json'}});
      const result = await response.json();
      if (!response.ok || !result.ok) throw new Error(result.message || '加入失败，请重试。');
      try { flyToCart(form); } catch (_) { /* Cart was saved even if the animation is unavailable. */ }
      updateCount(result.count);
      showNotice(form.dataset.productName + ' 已加入购物车');
      form.dispatchEvent(new CustomEvent('product:added', {bubbles: true}));
    } catch (error) {
      showNotice(error instanceof Error ? error.message : '网络异常，请重试。', true);
    } finally { button.disabled = false; }
  }));
});

document.addEventListener('DOMContentLoaded', () => {
  const view = document.querySelector('.cart-view[data-cart-api]');
  if (!view || !window.fetch) return;
  const status = document.querySelector('.cart-inline-status');
  let busy = false;
  let statusTimer;
  const announce = (message, error = false) => {
    status.hidden = false;
    status.textContent = message;
    status.classList.toggle('is-error', error);
    clearTimeout(statusTimer);
    if (!error) statusTimer = setTimeout(() => { status.hidden = true; }, 2200);
  };
  view.addEventListener('submit', async event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    event.preventDefault();
    if (busy || !form.reportValidity()) return;
    const payload = new FormData(form);
    const productId = payload.get('product_id');
    const action = payload.get('action');
    const focused = document.activeElement;
    const focusClass = focused?.classList.contains('weight-plus') ? 'weight-plus' : focused?.classList.contains('weight-minus') ? 'weight-minus' : null;
    const controls = [...view.querySelectorAll('button, input:not([type="hidden"])')].map(element => [element, element.disabled]);
    busy = true;
    view.setAttribute('aria-busy', 'true');
    controls.forEach(([element]) => { element.disabled = true; });
    status.hidden = true;
    try {
      const response = await fetch(view.dataset.cartApi, {method: 'POST', body: payload, credentials: 'same-origin', headers: {'Accept': 'application/json'}});
      const result = await response.json();
      if (!response.ok || !result.ok || typeof result.html !== 'string') throw new Error(result.message || '更新失败，请重试。');
      view.innerHTML = result.html;
      initialiseWeightControls(view);
      if (window.lucide) window.lucide.createIcons();
      document.querySelectorAll('.cart-count, .cart-float-count').forEach(badge => { badge.textContent = String(result.count); });
      document.querySelectorAll('.cart-nav-link, .cart-float').forEach(link => { link.setAttribute('aria-label', '购物车，' + result.count + ' 种商品'); });
      const heading = document.querySelector('.cart-heading-count');
      if (heading) heading.textContent = result.count + ' 种商品';
      document.querySelectorAll('.cart-notice').forEach(element => element.remove());
      if (action !== 'update') announce(result.message);
      if (action === 'update' && focusClass && typeof productId === 'string') {
        const targetForm = [...view.querySelectorAll('.cart-quantity')].find(item => item.querySelector('input[name="product_id"]')?.value === productId);
        targetForm?.querySelector('.' + focusClass)?.focus({preventScroll: true});
      }
    } catch (error) {
      announce(error instanceof Error ? error.message : '网络异常，请检查后重试。', true);
    } finally {
      controls.forEach(([element, wasDisabled]) => { if (element.isConnected) element.disabled = wasDisabled; });
      busy = false;
      view.setAttribute('aria-busy', 'false');
    }
  });
});

document.addEventListener('DOMContentLoaded', () => {
  const dialog = document.querySelector('.product-preview');
  if (!dialog || typeof dialog.showModal !== 'function') return;
  const image = dialog.querySelector('.product-preview-image');
  const title = dialog.querySelector('#product-preview-title');
  const close = dialog.querySelector('.product-preview-close');
  let opener = null;
  document.addEventListener('click', event => {
    const link = event.target.closest('[data-image-preview]');
    if (!link) return;
    event.preventDefault();
    opener = link;
    const name = link.dataset.productName || '商品';
    title.textContent = name;
    image.src = link.href;
    image.alt = name + '图片';
    dialog.showModal();
    document.body.classList.add('product-preview-open');
    close.focus();
  });
  close.addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
  dialog.addEventListener('close', () => {
    document.body.classList.remove('product-preview-open');
    image.removeAttribute('src');
    if (opener && opener.isConnected) opener.focus({preventScroll: true});
    opener = null;
  });
});

document.addEventListener('DOMContentLoaded', () => {
  const dialog = document.querySelector('.purchase-dialog');
  const cards = document.querySelectorAll('.product-card');
  if (!dialog || !cards.length || typeof dialog.showModal !== 'function') return;
  const slot = dialog.querySelector('.purchase-form-slot');
  const content = dialog.querySelector('.purchase-content');
  const image = dialog.querySelector('.purchase-image');
  const thumbnails = dialog.querySelector('.purchase-gallery-thumbnails');
  const previous = dialog.querySelector('.purchase-gallery-prev');
  const next = dialog.querySelector('.purchase-gallery-next');
  const count = dialog.querySelector('.purchase-gallery-count');
  const title = dialog.querySelector('#purchase-title');
  const description = dialog.querySelector('#purchase-description');
  const price = dialog.querySelector('.purchase-price');
  const dishesSection = dialog.querySelector('.purchase-dishes');
  const dishesList = dialog.querySelector('.purchase-dishes-list');
  const close = dialog.querySelector('.purchase-close');
  let activeForm = null;
  let originalParent = null;
  let originalNext = null;
  let opener = null;
  let gallery = [];
  let galleryIndex = 0;
  const showImage = index => {
    if (!gallery.length) return;
    galleryIndex = (index + gallery.length) % gallery.length;
    image.src = gallery[galleryIndex];
    image.alt = title.textContent + '照片 ' + (galleryIndex + 1);
    count.textContent = (galleryIndex + 1) + ' / ' + gallery.length;
    thumbnails.querySelectorAll('button').forEach((button, i) => {
      button.classList.toggle('is-active', i === galleryIndex);
      button.setAttribute('aria-pressed', String(i === galleryIndex));
    });
  };
  previous.addEventListener('click', () => showImage(galleryIndex - 1));
  next.addEventListener('click', () => showImage(galleryIndex + 1));
  document.documentElement.classList.add('purchase-enhanced');
  cards.forEach(card => { const button = card.querySelector('.product-select-button'); if (button) button.hidden = false; });
  document.addEventListener('click', event => {
    const trigger = event.target.closest('[data-open-purchase]');
    if (!trigger) return;
    const card = trigger.closest('.product-card');
    const form = card?.querySelector('.product-cart-form');
    const cardImage = card?.querySelector('.product-photo img');
    if (!form || !cardImage || dialog.open) return;
    event.preventDefault();
    opener = trigger;
    activeForm = form;
    originalParent = form.parentNode;
    originalNext = form.nextSibling;
    title.textContent = card.querySelector('.product-info h3')?.textContent || '商品';
    description.textContent = card.querySelector('.product-info p')?.textContent || '';
    let dishes;
    try { dishes = JSON.parse(card.dataset.productRecipes || 'null'); } catch (_) { dishes = null; }
    if (!Array.isArray(dishes)) dishes = (card.dataset.productDishes || '').split(/[，、,\n]+/).map(name => ({name: name.trim(), image: ''})).filter(item => item.name);
    dishes = dishes.filter(item => item && typeof item.name === 'string' && item.name.trim());
    dishesList.replaceChildren();
    dishes.forEach(dish => {
      const row = document.createElement('div');
      const media = document.createElement('div');
      const details = document.createElement('div');
      const name = document.createElement('strong');
      row.className = 'purchase-dish-row';
      media.className = 'purchase-dish-media';
      details.className = 'purchase-dish-details';
      const showPlaceholder = () => { media.textContent = '暂无照片'; media.classList.add('is-empty'); };
      if (typeof dish.image === 'string' && dish.image) {
        const photo = document.createElement('img');
        photo.src = dish.image;
        photo.alt = dish.name + '料理照片';
        photo.loading = 'lazy';
        photo.addEventListener('error', showPlaceholder, {once: true});
        media.appendChild(photo);
      } else { showPlaceholder(); }
      name.textContent = dish.name;
      details.appendChild(name);
      const credit = dish.credit;
      if (credit && typeof credit.author === 'string' && typeof credit.source === 'string' && /^https:\/\/commons\.wikimedia\.org\/wiki\/File:/.test(credit.source) && typeof credit.license_url === 'string' && /^https:\/\/creativecommons\.org\//.test(credit.license_url)) {
        const attribution = document.createElement('small');
        const source = document.createElement('a');
        const license = document.createElement('a');
        attribution.className = 'purchase-dish-credit';
        source.href = credit.source; source.target = '_blank'; source.rel = 'noopener noreferrer'; source.textContent = credit.author;
        license.href = credit.license_url; license.target = '_blank'; license.rel = 'noopener noreferrer'; license.textContent = credit.license || '许可';
        attribution.append('示意图：', source, ' · ', license, ' · 裁切展示');
        details.appendChild(attribution);
      }
      row.append(media, details);
      dishesList.appendChild(row);
    });
    dishesSection.hidden = dishes.length === 0;
    const cardPrice = card.querySelector('.product-unit-price');
    price.replaceChildren();
    if (cardPrice) price.appendChild(cardPrice.cloneNode(true));
    try { gallery = JSON.parse(card.dataset.productImages || '[]'); } catch (_) { gallery = []; }
    if (!Array.isArray(gallery)) gallery = [];
    gallery = gallery.filter(src => typeof src === 'string' && src !== '');
    if (!gallery.length) gallery = [cardImage.currentSrc || cardImage.src];
    thumbnails.replaceChildren();
    const hasMultiple = gallery.length > 1;
    previous.hidden = next.hidden = count.hidden = !hasMultiple;
    thumbnails.hidden = !hasMultiple;
    if (hasMultiple) gallery.forEach((src, index) => {
      const button = document.createElement('button');
      const thumb = document.createElement('img');
      button.type = 'button';
      button.setAttribute('aria-label', '查看第 ' + (index + 1) + ' 张照片');
      thumb.src = src;
      thumb.alt = '';
      button.appendChild(thumb);
      button.addEventListener('click', () => showImage(index));
      thumbnails.appendChild(button);
    });
    showImage(0);
    slot.appendChild(form);
    dialog.showModal();
    content.scrollTop = 0;
    document.body.classList.add('purchase-dialog-open');
    close.focus();
  });
  close.addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
  dialog.addEventListener('product:added', event => { if (event.target === activeForm && dialog.open) dialog.close(); });
  dialog.addEventListener('close', () => {
    document.body.classList.remove('purchase-dialog-open');
    if (activeForm && originalParent) originalParent.insertBefore(activeForm, originalNext);
    image.removeAttribute('src');
    thumbnails.replaceChildren();
    gallery = [];
    if (opener?.isConnected) opener.focus({preventScroll: true});
    activeForm = originalParent = originalNext = opener = null;
  });
});
