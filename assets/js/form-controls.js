/* Shared, progressively enhanced controls for the storefront and the admin. */
(() => {
  const controls = new Map();
  let currentPopup = null;
  let controlId = 0;

  function closePopup(restoreFocus = false) {
    if (!currentPopup) return;
    const {popup, button} = currentPopup;
    popup.hidden = true;
    button.setAttribute('aria-expanded', 'false');
    button.removeAttribute('aria-activedescendant');
    currentPopup = null;
    if (restoreFocus && button.isConnected) button.focus({preventScroll: true});
  }
  function positionPopup() {
    if (!currentPopup) return;
    const {popup, button, kind, dialog} = currentPopup;
    if (!button.isConnected) { closePopup(); return; }
    const rect = button.getBoundingClientRect();
    if (rect.bottom <= 0 || rect.top >= window.innerHeight || rect.right <= 0 || rect.left >= window.innerWidth) { closePopup(); return; }
    const container = dialog ? dialog.getBoundingClientRect() : {left: 0, top: 0, right: window.innerWidth, bottom: window.innerHeight};
    const margin = dialog ? 8 : 12;
    const leftEdge = Math.max(0, container.left);
    const rightEdge = Math.min(window.innerWidth, container.right);
    const topEdge = Math.max(0, container.top);
    const bottomEdge = Math.min(window.innerHeight, container.bottom);
    const availableWidth = Math.max(0, rightEdge - leftEdge - margin * 2);
    const width = kind === 'date' ? Math.min(312, availableWidth) : Math.min(Math.max(rect.width, 175), availableWidth);
    popup.style.width = width + 'px';
    popup.style.maxHeight = Math.max(0, bottomEdge - topEdge - margin * 2) + 'px';
    const height = popup.offsetHeight;
    const below = bottomEdge - rect.bottom - margin;
    const above = rect.top - topEdge - margin;
    const preferredTop = below >= height + 6 || below >= above ? rect.bottom + 6 : rect.top - height - 6;
    const top = Math.max(topEdge + margin, Math.min(preferredTop, bottomEdge - height - margin));
    const left = Math.max(leftEdge + margin, Math.min(rect.left, rightEdge - width - margin));
    popup.style.top = (top - (dialog ? container.top : 0)) + 'px';
    popup.style.left = (left - (dialog ? container.left : 0)) + 'px';
  }
  function openPopup(popup, button, kind) {
    if (currentPopup?.button === button) { closePopup(); return false; }
    closePopup();
    // Modal dialogs sit above the document's normal stacking context.
    const dialog = button.closest('dialog[open]');
    (dialog || document.body).appendChild(popup);
    popup.hidden = false;
    button.setAttribute('aria-expanded', 'true');
    currentPopup = {popup, button, kind, dialog};
    positionPopup();
    return true;
  }
  function labelFor(control) {
    if (control.getAttribute('aria-label')) return control.getAttribute('aria-label');
    const label = control.labels?.[0];
    if (!label) return control.name || '请选择';
    const clone = label.cloneNode(true);
    clone.querySelectorAll('select,input,textarea,button,.ui-control').forEach(item => item.remove());
    return clone.textContent.trim().replace(/\s+/g, ' ') || control.name || '请选择';
  }
  function enhanceSelect(select) {
    if (controls.has(select) || select.multiple || select.size > 1 || select.closest('template')) return;
    const name = labelFor(select);
    const controlLabel = select.labels?.[0];
    const wrap = document.createElement('span');
    const button = document.createElement('button');
    const value = document.createElement('span');
    const arrow = document.createElement('span');
    const popup = document.createElement('div');
    const id = 'ui-select-list-' + (++controlId);
    wrap.className = 'ui-control ui-select';
    button.className = 'ui-control-button ui-select-button';
    button.type = 'button';
    button.setAttribute('role', 'combobox');
    button.setAttribute('aria-haspopup', 'listbox');
    button.setAttribute('aria-expanded', 'false');
    button.setAttribute('aria-controls', id);
    value.className = 'ui-control-value';
    arrow.className = 'ui-control-arrow';
    arrow.setAttribute('aria-hidden', 'true');
    button.append(value, arrow);
    popup.className = 'ui-popup ui-select-popup';
    popup.id = id;
    popup.setAttribute('role', 'listbox');
    popup.setAttribute('aria-label', name);
    popup.hidden = true;
    select.before(wrap);
    wrap.append(select, button);
    document.body.appendChild(popup);
    select.classList.add('ui-native-control');
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');
    let active = select.selectedIndex;
    function options() { return Array.from(select.options); }
    function sync() {
      const selected = select.selectedOptions[0];
      value.textContent = selected?.textContent.trim() || '请选择';
      button.setAttribute('aria-label', name + '，' + value.textContent);
      button.disabled = select.matches(':disabled');
      button.classList.toggle('is-placeholder', !select.value);
      if (select.validity.valid) button.removeAttribute('aria-invalid');
      if (currentPopup?.button === button && button.disabled) closePopup();
      if (currentPopup?.button === button) render();
    }
    function render() {
      popup.replaceChildren();
      options().forEach((item, index) => {
        const option = document.createElement('div');
        option.className = 'ui-select-option';
        option.id = id + '-' + index;
        option.setAttribute('role', 'option');
        option.setAttribute('aria-selected', String(item.selected));
        option.setAttribute('aria-disabled', String(item.disabled || item.parentElement?.disabled === true));
        option.textContent = item.textContent.trim();
        option.classList.toggle('is-active', index === active);
        option.addEventListener('click', () => choose(index));
        popup.appendChild(option);
      });
      if (popup.children[active]) button.setAttribute('aria-activedescendant', popup.children[active].id);
      positionPopup();
    }
    function move(step) {
      const all = options();
      if (!all.length) return;
      let index = active < 0 ? (step > 0 ? -1 : all.length) : active;
      for (let i = 0; i < all.length; i++) {
        index = (index + step + all.length) % all.length;
        if (!all[index].disabled && !all[index].parentElement?.disabled) { active = index; break; }
      }
      render();
      popup.children[active]?.scrollIntoView({block: 'nearest'});
    }
    function choose(index) {
      const item = options()[index];
      if (!item || item.disabled || item.parentElement?.disabled) return;
      const changed = select.selectedIndex !== index;
      select.selectedIndex = index;
      active = index;
      sync();
      closePopup(true);
      if (changed) {
        select.dispatchEvent(new Event('input', {bubbles: true}));
        select.dispatchEvent(new Event('change', {bubbles: true}));
      }
    }
    function show() { active = select.selectedIndex; if (openPopup(popup, button, 'select')) render(); }
    button.addEventListener('click', show);
    controlLabel?.addEventListener('click', event => {
      if (!(event.target instanceof Element) || event.target.closest('button,a,input,select,textarea,.ui-control')) return;
      event.preventDefault();
      if (!button.disabled) { button.focus(); show(); }
    });
    button.addEventListener('keydown', event => {
      if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        if (currentPopup?.button !== button) { active = select.selectedIndex; openPopup(popup, button, 'select'); }
        move(event.key === 'ArrowDown' ? 1 : -1);
      } else if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        if (currentPopup?.button === button) choose(active); else show();
      } else if (event.key === 'Escape' && currentPopup?.button === button) { event.preventDefault(); closePopup(true); }
      else if (event.key === 'Tab' && currentPopup?.button === button) closePopup();
    });
    select.addEventListener('change', sync);
    select.addEventListener('invalid', event => { event.preventDefault(); button.setAttribute('aria-invalid', 'true'); button.focus(); announceError('请选择一个选项。', button); });
    select.form?.addEventListener('reset', () => setTimeout(sync, 0));
    controls.set(select, {popup, button, sync});
    sync();
  }

  const isoDate = date => String(date.getFullYear()).padStart(4, '0') + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0');
  function enhanceDate(input) {
    if (controls.has(input) || input.closest('template')) return;
    const name = labelFor(input);
    const controlLabel = input.labels?.[0];
    const wrap = document.createElement('span');
    const button = document.createElement('button');
    const popup = document.createElement('div');
    const id = 'ui-date-calendar-' + (++controlId);
    wrap.className = 'ui-control ui-date';
    button.className = 'ui-control-button ui-date-button';
    button.type = 'button';
    button.setAttribute('aria-haspopup', 'dialog');
    button.setAttribute('aria-expanded', 'false');
    button.setAttribute('aria-controls', id);
    popup.className = 'ui-popup ui-calendar';
    popup.id = id;
    popup.setAttribute('role', 'dialog');
    popup.setAttribute('aria-label', name + '日历');
    popup.hidden = true;
    input.before(wrap);
    wrap.append(input, button);
    document.body.appendChild(popup);
    input.classList.add('ui-native-control');
    input.tabIndex = -1;
    input.setAttribute('aria-hidden', 'true');
    let visibleMonth = new Date();
    const allowed = value => (!input.min || value >= input.min) && (!input.max || value <= input.max);
    const display = () => {
      button.replaceChildren();
      const text = document.createElement('span');
      text.className = 'ui-control-value';
      text.textContent = input.value ? input.value.replace(/^(\d{4})-(\d{2})-(\d{2})$/, '$1年 $2月 $3日') : '选择日期（选填）';
      const icon = document.createElement('span');
      icon.className = 'ui-calendar-icon';
      icon.setAttribute('aria-hidden', 'true');
      button.append(text, icon);
      button.setAttribute('aria-label', name + '，' + text.textContent);
      button.disabled = input.matches(':disabled');
      button.classList.toggle('is-placeholder', !input.value);
      if (input.validity.valid) button.removeAttribute('aria-invalid');
    };
    function renderCalendar() {
      popup.replaceChildren();
      const header = document.createElement('div');
      const prev = document.createElement('button');
      const next = document.createElement('button');
      const heading = document.createElement('strong');
      header.className = 'ui-calendar-header';
      prev.type = next.type = 'button';
      prev.textContent = '‹'; next.textContent = '›';
      prev.setAttribute('aria-label', '上个月'); next.setAttribute('aria-label', '下个月');
      heading.textContent = visibleMonth.getFullYear() + '年 ' + (visibleMonth.getMonth() + 1) + '月';
      const lastPrev = isoDate(new Date(visibleMonth.getFullYear(), visibleMonth.getMonth(), 0));
      const firstNext = isoDate(new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() + 1, 1));
      prev.disabled = !!input.min && lastPrev < input.min;
      next.disabled = !!input.max && firstNext > input.max;
      const changeMonth = amount => { visibleMonth = new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() + amount, 1); renderCalendar(); (popup.querySelector('.ui-calendar-header ' + (amount < 0 ? 'button:first-child:not(:disabled)' : 'button:last-child:not(:disabled)')) || popup.querySelector('.ui-calendar-grid button:not(:disabled)'))?.focus(); };
      prev.addEventListener('click', () => changeMonth(-1));
      next.addEventListener('click', () => changeMonth(1));
      header.append(prev, heading, next);
      popup.appendChild(header);
      const week = document.createElement('div');
      week.className = 'ui-calendar-week';
      ['日','一','二','三','四','五','六'].forEach(day => { const item = document.createElement('span'); item.textContent = day; week.appendChild(item); });
      popup.appendChild(week);
      const grid = document.createElement('div');
      grid.className = 'ui-calendar-grid';
      const year = visibleMonth.getFullYear();
      const month = visibleMonth.getMonth();
      const start = new Date(year, month, 1).getDay();
      const days = new Date(year, month + 1, 0).getDate();
      for (let i = 0; i < start; i++) grid.appendChild(document.createElement('span'));
      for (let day = 1; day <= days; day++) {
        const date = new Date(year, month, day);
        const value = isoDate(date);
        const item = document.createElement('button');
        item.type = 'button';
        item.textContent = String(day);
        item.setAttribute('aria-label', value);
        item.disabled = !allowed(value);
        item.classList.toggle('is-selected', value === input.value);
        item.classList.toggle('is-today', value === isoDate(new Date()));
        item.addEventListener('click', () => {
          input.value = value;
          display();
          input.dispatchEvent(new Event('input', {bubbles: true}));
          input.dispatchEvent(new Event('change', {bubbles: true}));
          closePopup(true);
        });
        grid.appendChild(item);
      }
      popup.appendChild(grid);
      grid.addEventListener('keydown', event => {
        const steps = {ArrowLeft:-1, ArrowRight:1, ArrowUp:-7, ArrowDown:7};
        if (!(event.key in steps) || !(event.target instanceof HTMLButtonElement)) return;
        event.preventDefault();
        const targetDay = Number(event.target.textContent) + steps[event.key];
        const buttons = [...grid.querySelectorAll('button')];
        const target = buttons.find(item => Number(item.textContent) === targetDay && !item.disabled);
        target?.focus();
      });
      if (!input.required) {
        const clear = document.createElement('button');
        clear.type = 'button'; clear.className = 'ui-calendar-clear'; clear.textContent = '清除日期';
        clear.addEventListener('click', () => { input.value = ''; display(); input.dispatchEvent(new Event('input', {bubbles: true})); input.dispatchEvent(new Event('change', {bubbles: true})); closePopup(true); });
        popup.appendChild(clear);
      }
      positionPopup();
    }
    function showCalendar() {
      if (currentPopup?.button === button) { closePopup(); return; }
      const value = input.value || input.min || isoDate(new Date());
      const parts = value.split('-').map(Number);
      visibleMonth = new Date(parts[0], parts[1] - 1, 1);
      openPopup(popup, button, 'date');
      renderCalendar();
      (popup.querySelector('.is-selected:not(:disabled)') || popup.querySelector('.is-today:not(:disabled)') || popup.querySelector('.ui-calendar-grid button:not(:disabled)'))?.focus();
    }
    button.addEventListener('click', showCalendar);
    controlLabel?.addEventListener('click', event => {
      if (!(event.target instanceof Element) || event.target.closest('button,a,input,select,textarea,.ui-control')) return;
      event.preventDefault();
      if (!button.disabled) { button.focus(); showCalendar(); }
    });
    popup.addEventListener('keydown', event => {
      if (event.key === 'Escape') { event.preventDefault(); closePopup(true); }
      if (event.key === 'Tab') { const focusable = [...popup.querySelectorAll('button:not(:disabled)')]; if (focusable.length && ((event.shiftKey && document.activeElement === focusable[0]) || (!event.shiftKey && document.activeElement === focusable[focusable.length - 1]))) { event.preventDefault(); closePopup(true); } }
    });
    input.addEventListener('change', display);
    input.addEventListener('invalid', event => { event.preventDefault(); button.setAttribute('aria-invalid', 'true'); button.focus(); announceError('请选择有效日期。', button); });
    input.form?.addEventListener('reset', () => setTimeout(display, 0));
    controls.set(input, {popup, button, sync: display});
    display();
  }

  let errorTimer;
  function announceError(message, target) {
    let notice = document.querySelector('.ui-validation-notice');
    if (!notice) { notice = document.createElement('div'); notice.className = 'ui-validation-notice'; notice.setAttribute('role', 'alert'); document.body.appendChild(notice); }
    notice.textContent = message;
    notice.hidden = false;
    const rect = target.getBoundingClientRect();
    notice.style.left = Math.max(12, Math.min(rect.left, window.innerWidth - 245)) + 'px';
    notice.style.top = Math.max(12, Math.min(rect.bottom + 8, window.innerHeight - 65)) + 'px';
    clearTimeout(errorTimer);
    errorTimer = setTimeout(() => { notice.hidden = true; }, 4000);
  }
  let invalidShown = false;
  document.addEventListener('invalid', event => {
    const target = event.target;
    if (!(target instanceof HTMLElement) || controls.has(target)) return;
    event.preventDefault();
    if (invalidShown) return;
    invalidShown = true;
    target.setAttribute('aria-invalid', 'true');
    target.focus();
    const validity = target.validity;
    const message = validity?.valueMissing ? '请填写这个项目。' : validity?.typeMismatch ? '请输入正确格式。' : validity?.rangeUnderflow ? '输入的数值太小。' : validity?.rangeOverflow ? '输入的数值太大。' : validity?.stepMismatch ? '请输入有效的数值。' : '请检查输入内容。';
    announceError(message, target);
    setTimeout(() => { invalidShown = false; }, 0);
  }, true);
  document.addEventListener('input', event => { if (event.target instanceof HTMLElement) event.target.removeAttribute('aria-invalid'); });
  document.addEventListener('close', event => { if (currentPopup?.dialog === event.target) closePopup(); }, true);
  document.addEventListener('pointerdown', event => { if (currentPopup && !currentPopup.popup.contains(event.target) && !currentPopup.button.contains(event.target)) closePopup(); });
  document.addEventListener('keydown', event => { if (event.key === 'Escape' && currentPopup) { event.preventDefault(); closePopup(true); } });
  window.addEventListener('resize', positionPopup);
  window.addEventListener('scroll', positionPopup, true);

  function scan(root) {
    if (!(root instanceof Element) && root !== document) return;
    if (root instanceof Element && root.matches('select')) enhanceSelect(root);
    if (root instanceof Element && root.matches('input[type="date"]')) enhanceDate(root);
    root.querySelectorAll('select').forEach(enhanceSelect);
    root.querySelectorAll('input[type="date"]').forEach(enhanceDate);
  }
  scan(document);
  const observer = new MutationObserver(records => {
    let removed = false;
    records.forEach(record => {
      record.addedNodes.forEach(node => { if (node instanceof Element) scan(node); });
      if (record.removedNodes.length) removed = true;
      if (!(record.target instanceof Element)) return;
      const select = record.target.matches('select') ? record.target : record.target.closest('select');
      if (select && controls.has(select)) controls.get(select).sync();
      if (record.type === 'attributes' && record.target.matches('fieldset')) record.target.querySelectorAll('select, input[type="date"]').forEach(item => controls.get(item)?.sync());
    });
    if (removed) controls.forEach((control, original) => {
      if (!original.isConnected) { if (currentPopup?.button === control.button) closePopup(); control.popup.remove(); controls.delete(original); }
    });
  });
  observer.observe(document.body, {childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'selected']});
})();
