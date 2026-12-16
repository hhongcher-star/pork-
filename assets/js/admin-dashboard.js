const menuToggle = document.querySelector('.sidebar-toggle');
const sidebar = document.querySelector('.admin-sidebar');
if (menuToggle && sidebar) {
  const setSidebarOpen = open => {
    sidebar.classList.toggle('is-open', open);
    menuToggle.setAttribute('aria-expanded', String(open));
    menuToggle.setAttribute('aria-label', open ? '收起导航' : '展开导航');
  };
  menuToggle.addEventListener('click', () => setSidebarOpen(!sidebar.classList.contains('is-open')));
  document.querySelector('.sidebar-close')?.addEventListener('click', () => { setSidebarOpen(false); menuToggle.focus(); });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && sidebar.classList.contains('is-open')) { setSidebarOpen(false); menuToggle.focus(); }
  });
}

const orderSearch = document.querySelector('[data-order-search]');
const orderFilters = document.querySelectorAll('[data-filter]');
const orderRows = [...document.querySelectorAll('[data-order-row]')];
let orderFilter = '全部';
function filterOrders() {
  const query = (orderSearch?.value || '').trim().toLocaleLowerCase();
  let visible = 0;
  orderRows.forEach(row => {
    const match = (orderFilter === '全部' || row.dataset.status === orderFilter) && row.dataset.search.toLocaleLowerCase().includes(query);
    row.hidden = !match;
    if (match) visible++;
  });
  const count = document.querySelector('[data-order-count]');
  if (count) count.textContent = String(visible);
  const empty = orderSearch?.closest('.list-panel')?.querySelector('.empty-results');
  if (empty) empty.hidden = visible !== 0;
}
orderSearch?.addEventListener('input', filterOrders);
orderFilters.forEach(button => button.addEventListener('click', () => {
  orderFilter = button.dataset.filter;
  orderFilters.forEach(item => {
    const active = item === button;
    item.classList.toggle('active', active);
    item.setAttribute('aria-pressed', String(active));
  });
  filterOrders();
}));

const productSearch = document.querySelector('[data-product-search]');
const productRows = [...document.querySelectorAll('[data-product-row]')];
const productPagination = document.querySelector('[data-product-pagination]');
const productPrevious = document.querySelector('[data-product-previous]');
const productNext = document.querySelector('[data-product-next]');
const productPageInfo = document.querySelector('[data-product-page-info]');
const productPageSize = 10;
let productPage = 1;
function filterProducts() {
  const query = (productSearch?.value || '').trim().toLocaleLowerCase();
  const matches = productRows.filter(row => row.dataset.search.toLocaleLowerCase().includes(query));
  const pages = Math.max(1, Math.ceil(matches.length / productPageSize));
  productPage = Math.min(productPage, pages);
  const shown = new Set(matches.slice((productPage - 1) * productPageSize, productPage * productPageSize));
  productRows.forEach(row => {
    row.hidden = !shown.has(row);
  });
  const count = document.querySelector('[data-product-count]');
  if (count) count.textContent = String(matches.length);
  const empty = productSearch?.closest('.list-panel')?.querySelector('.empty-results');
  if (empty) empty.hidden = matches.length !== 0;
  if (productPagination && productPrevious && productNext && productPageInfo) {
    productPagination.hidden = pages <= 1;
    productPrevious.disabled = productPage === 1;
    productNext.disabled = productPage === pages;
    productPageInfo.textContent = `第 ${productPage} / ${pages} 页`;
  }
}
productSearch?.addEventListener('input', () => { productPage = 1; filterProducts(); });
productPrevious?.addEventListener('click', () => { if (productPage > 1) { productPage--; filterProducts(); productSearch?.closest('.list-panel')?.scrollIntoView({behavior:'smooth', block:'start'}); } });
productNext?.addEventListener('click', () => { productPage++; filterProducts(); productSearch?.closest('.list-panel')?.scrollIntoView({behavior:'smooth', block:'start'}); });
if (productPagination) filterProducts();

const categoryDialog = document.querySelector('#category-dialog');
const categoryLink = document.querySelector('[data-open-categories]');
if (categoryDialog && categoryLink && typeof categoryDialog.showModal === 'function') {
  categoryLink.addEventListener('click', event => { event.preventDefault(); categoryDialog.showModal(); });
  document.querySelector('[data-close-categories]')?.addEventListener('click', () => categoryDialog.close());
  categoryDialog.addEventListener('close', () => window.location.reload());
  const params = new URLSearchParams(window.location.search);
  if (params.has('manage_categories')) {
    params.delete('manage_categories');
    const query = params.toString();
    window.history.replaceState(null, '', window.location.pathname + (query ? '?' + query : '') + window.location.hash);
    categoryDialog.showModal();
  }
}

document.querySelectorAll('[data-select-all]').forEach(selectAll => {
  const form = selectAll.closest('form');
  const options = [...form.querySelectorAll('[data-category-product]')];
  selectAll.addEventListener('change', () => options.forEach(option => { option.checked = selectAll.checked; }));
  options.forEach(option => option.addEventListener('change', () => {
    selectAll.checked = options.length > 0 && options.every(item => item.checked);
    selectAll.indeterminate = options.some(item => item.checked) && !selectAll.checked;
  }));
});
document.querySelectorAll('form[data-confirm]').forEach(form => {
  let confirmed = false;
  form.addEventListener('submit', event => {
    if (confirmed) { confirmed = false; return; }
    let dialog = document.createElement('dialog');
    const supportsDialog = typeof dialog.showModal === 'function';
    if (!supportsDialog) dialog = document.createElement('div');
    event.preventDefault();
    const submitter = event.submitter;
    dialog.className = 'ui-confirm';
    if (!supportsDialog) { dialog.setAttribute('role', 'dialog'); dialog.setAttribute('aria-modal', 'true'); }
    dialog.setAttribute('aria-labelledby', 'ui-confirm-title');
    let overlay = null;
    const closeConfirm = () => { if (supportsDialog) dialog.close(); else overlay?.remove(); };
    const title = document.createElement('h2');
    title.id = 'ui-confirm-title'; title.textContent = '确认操作';
    const message = document.createElement('p');
    message.textContent = form.dataset.confirm || '确定继续吗？';
    const actions = document.createElement('div'); actions.className = 'ui-confirm-actions';
    const cancel = document.createElement('button'); cancel.type = 'button'; cancel.className = 'ui-confirm-cancel'; cancel.textContent = '取消';
    const proceed = document.createElement('button'); proceed.type = 'button'; proceed.className = 'ui-confirm-proceed'; proceed.textContent = '确认';
    cancel.addEventListener('click', closeConfirm);
    proceed.addEventListener('click', () => {
      closeConfirm();
      if (!form.noValidate && !submitter?.formNoValidate && !form.reportValidity()) return;
      confirmed = true;
      if (submitter && submitter.isConnected) form.requestSubmit(submitter); else form.requestSubmit();
    });
    actions.append(cancel, proceed); dialog.append(title, message, actions);
    if (supportsDialog) {
      document.body.appendChild(dialog);
      dialog.addEventListener('close', () => dialog.remove());
      dialog.showModal();
    } else {
      overlay = document.createElement('div'); overlay.className = 'ui-confirm-backdrop'; overlay.appendChild(dialog); document.body.appendChild(overlay);
      dialog.addEventListener('keydown', key => {
        if (key.key === 'Escape') { key.preventDefault(); closeConfirm(); submitter?.focus(); }
        if (key.key === 'Tab' && ((key.shiftKey && document.activeElement === cancel) || (!key.shiftKey && document.activeElement === proceed))) { key.preventDefault(); (key.shiftKey ? proceed : cancel).focus(); }
      });
    }
    cancel.focus();
  });
});

function initializePromoTier(row) {
  const preview = row.querySelector('[data-rule-preview]');
  const minimum = row.querySelector('input[type="number"]');
  const discountType = row.querySelector('[data-discount-type]');
  const discountField = row.querySelector('[data-discount-field]');
  const discount = discountField?.querySelector('input');
  const gift = row.querySelector('input[name="gift_name[]"]');
  const money = value => Number(value).toFixed(2);
  const update = () => {
    if (discountType && discount && discountField) {
      const free = discountType.value === 'free';
      discountField.hidden = free;
      discount.required = !free;
      if (free && discount.value === '') discount.value = '0';
      preview.textContent = minimum.value !== '' && (free || discount.value !== '')
        ? `客户商品满 RM ${money(minimum.value)}，${free ? '免运费' : `运费减 RM ${money(discount.value)}`}。`
        : '例如：商品满 RM 100，运费减 RM 5。';
    } else if (gift) {
      preview.textContent = minimum.value !== '' && gift.value.trim()
        ? `客户商品满 RM ${money(minimum.value)}，赠送 ${gift.value.trim()}。`
        : '例如：商品满 RM 200，赠送保冷袋。';
    }
  };
  row.addEventListener('input', update);
  row.addEventListener('change', update);
  update();
}
function addPromoTier(type) {
  const list = document.querySelector('[data-tier-list="' + type + '"]');
  const template = document.querySelector('#' + type + '-tier-template');
  if (!list || !template || list.querySelectorAll('[data-tier]').length >= 20) return;
  const row = template.content.firstElementChild.cloneNode(true);
  list.append(row);
  initializePromoTier(row);
}
document.querySelectorAll('[data-promo] [data-tier]').forEach(initializePromoTier);
document.querySelectorAll('[data-promo]').forEach(panel => {
  const toggle = panel.querySelector('[data-promo-toggle]');
  const state = panel.querySelector('[data-promo-state]');
  const content = panel.querySelector('[data-promo-content]');
  const off = panel.querySelector('[data-promo-off]');
  const update = () => {
    state.textContent = toggle.checked ? '已开启' : '已关闭';
    content.hidden = !toggle.checked;
    off.hidden = toggle.checked;
    content.querySelectorAll('input, select, button').forEach(control => { control.disabled = !toggle.checked; });
  };
  toggle.addEventListener('change', () => {
    if (toggle.checked && !content.querySelector('[data-tier]')) addPromoTier(panel.dataset.promo);
    update();
  });
  update();
});
document.querySelectorAll('[data-add-tier]').forEach(button => {
  button.addEventListener('click', () => {
    addPromoTier(button.dataset.addTier);
  });
});
document.addEventListener('click', event => {
  const button = event.target.closest('[data-remove-tier]');
  if (button) button.closest('[data-tier]')?.remove();
});
document.querySelector('[data-print-order]')?.addEventListener('click', () => window.print());
const shippingModes = document.querySelectorAll('input[name="shipping_mode"]');
const unifiedFees = document.querySelector('[data-shipping-fee-unified]');
const regionalFees = document.querySelector('[data-shipping-fee-regional]');
if (shippingModes.length && unifiedFees && regionalFees) {
  const updateShippingMode = () => {
    const regional = document.querySelector('input[name="shipping_mode"]:checked')?.value === 'regional';
    unifiedFees.hidden = regional;
    regionalFees.hidden = !regional;
    unifiedFees.querySelectorAll('input').forEach(input => { input.disabled = regional; });
    regionalFees.querySelectorAll('input').forEach(input => { input.disabled = !regional; });
  };
  shippingModes.forEach(input => input.addEventListener('change', updateShippingMode));
  updateShippingMode();
}

document.querySelectorAll('[data-settings-form]').forEach(form => {
  const status = form.querySelector('[data-settings-status]');
  const submit = form.querySelector('button[type="submit"]');
  if (!status || !submit || !window.fetch) return;
  let revision = 0;
  const markChanged = () => { revision++; if (status.textContent) status.textContent = '有修改尚未保存。'; status.classList.remove('is-error'); };
  form.addEventListener('input', markChanged);
  form.addEventListener('change', markChanged);
  form.addEventListener('click', event => { if (event.target.closest('[data-add-tier], [data-remove-tier]')) markChanged(); });
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const sentRevision = revision;
    const data = new FormData(form);
    submit.disabled = true;
    status.classList.remove('is-error');
    status.textContent = '正在保存…';
    try {
      const response = await fetch(form.action, {method:'POST', body:data, credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'}});
      const result = await response.json();
      if (!response.ok || !result.ok) throw new Error(result.message || '保存失败，请稍后重试。');
      status.textContent = revision === sentRevision ? result.message : '已保存提交时的内容；新的修改尚未保存。';
    } catch (error) {
      status.classList.add('is-error');
      status.textContent = error.message && !/JSON|Unexpected token/i.test(error.message) ? error.message : '保存失败，请检查网络后重试。';
    } finally { submit.disabled = false; }
  });
});

document.querySelectorAll('[data-image-picker]').forEach(picker => {
  const input = picker.querySelector('input[type="file"]');
  const name = picker.querySelector('[data-image-name]');
  input?.addEventListener('change', () => {
    const files = Array.from(input.files || []);
    name.textContent = files.length > 1 ? '已选择 ' + files.length + ' 张照片' : (files[0]?.name || '尚未选择照片');
  });
});

document.querySelectorAll('[data-recipe-editor]').forEach(editor => {
  const list = editor.querySelector('[data-recipe-list]');
  const add = editor.querySelector('[data-recipe-add]');
  const template = editor.querySelector('[data-recipe-template]');
  if (!list || !add || !template) return;
  let nextIndex = Number(editor.dataset.nextIndex) || 0;
  const updateAddButton = () => { add.disabled = list.querySelectorAll('[data-recipe-row]').length >= 12; };
  add.addEventListener('click', () => {
    if (add.disabled) return;
    const fragment = template.content.cloneNode(true);
    fragment.querySelectorAll('[name]').forEach(element => { element.name = element.name.replace('__INDEX__', String(nextIndex)); });
    nextIndex++;
    const nameInput = fragment.querySelector('input[name$="[name]"]');
    list.appendChild(fragment);
    updateAddButton();
    nameInput?.focus();
  });
  list.addEventListener('click', event => {
    const remove = event.target.closest('[data-recipe-remove]');
    if (!remove) return;
    const row = remove.closest('[data-recipe-row]');
    const preview = row?.querySelector('[data-recipe-preview]');
    if (preview?.dataset.objectUrl) URL.revokeObjectURL(preview.dataset.objectUrl);
    row?.remove();
    updateAddButton();
  });
  list.addEventListener('change', event => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || input.type !== 'file') return;
    const row = input.closest('[data-recipe-row]');
    const preview = row?.querySelector('[data-recipe-preview]');
    const filename = row?.querySelector('[data-recipe-filename]');
    if (!preview || !filename) return;
    if (preview.dataset.objectUrl) { URL.revokeObjectURL(preview.dataset.objectUrl); delete preview.dataset.objectUrl; }
    const file = input.files?.[0];
    filename.textContent = file ? file.name : 'JPG / PNG / WebP，最多 2 MB';
    const src = file ? URL.createObjectURL(file) : (preview.dataset.originalSrc || '');
    if (file) preview.dataset.objectUrl = src;
    preview.replaceChildren();
    if (src) { const img = document.createElement('img'); img.src = src; img.alt = '料理照片预览'; preview.appendChild(img); }
    else { const mark = document.createElement('span'); mark.setAttribute('aria-hidden', 'true'); mark.textContent = '✦'; preview.appendChild(mark); }
  });
  updateAddButton();
});

// Show only settings that apply to the selected sale mode.
const saleMode = document.querySelector('[data-sale-mode]');
if (saleMode) {
  const settings = [...saleMode.form.querySelectorAll('[data-sale-setting]')];
  const syncSaleSettings = () => {
    settings.forEach(field => {
      const visible = saleMode.value === 'both' || saleMode.value === field.dataset.saleSetting;
      field.hidden = !visible;
      const input = field.querySelector('input');
      if (input) {
        input.type = visible ? 'number' : 'hidden';
        if (input.name === 'weight_step_g') input.required = visible;
      }
    });
  };
  saleMode.addEventListener('change', syncSaleSettings);
  syncSaleSettings();
}
