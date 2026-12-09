const guide = document.querySelector('#admin-guide-dialog');
const guideOpener = document.querySelector('[data-guide-open]');
if (guide && guideOpener) {
  const steps = [...guide.querySelectorAll('[data-guide-step]')];
  const count = guide.querySelector('[data-guide-count]');
  const progress = guide.querySelector('[data-guide-progress]');
  const previous = guide.querySelector('[data-guide-previous]');
  const next = guide.querySelector('[data-guide-next]');
  const spotlight = document.querySelector('[data-guide-spotlight]');
  const toggle = document.querySelector('[data-guide-toggle]');
  const toggleLabel = toggle.querySelector('[data-guide-toggle-label]');
  const unavailable = guide.querySelector('[data-guide-unavailable]');
  let index = 0;
  let active = false;
  let minimized = false;
  let target = null;
  let frame = 0;

  const findTarget = () => {
    const step = steps[index];
    const selectors = (step.dataset.guideTarget || '').split('|').filter(Boolean);
    for (const selector of selectors) {
      for (const candidate of document.querySelectorAll(selector)) {
        if (step.hasAttribute('data-guide-reveal')) {
          const details = candidate.closest('details');
          if (details && !details.open) details.open = true;
        }
        const rect = candidate.getBoundingClientRect();
        if (rect.width > 0 && rect.height > 0 && getComputedStyle(candidate).visibility !== 'hidden') return candidate;
      }
    }
    return null;
  };
  const position = () => {
    frame = 0;
    if (!active || minimized || !target || !target.isConnected) { spotlight.hidden = true; return; }
    const rect = target.getBoundingClientRect();
    const left = Math.max(4, rect.left - 5);
    const top = Math.max(4, rect.top - 5);
    const right = Math.min(window.innerWidth - 4, rect.right + 5);
    const bottom = Math.min(window.innerHeight - 4, rect.bottom + 5);
    if (right <= left || bottom <= top) { spotlight.hidden = true; return; }
    spotlight.classList.toggle('label-inside', top < 34);
    spotlight.style.left = left + 'px';
    spotlight.style.top = top + 'px';
    spotlight.style.width = (right - left) + 'px';
    spotlight.style.height = (bottom - top) + 'px';
    spotlight.hidden = false;
    guide.classList.toggle('is-top', rect.top + rect.height / 2 > window.innerHeight * .57);
  };
  const schedulePosition = () => { if (!frame) frame = requestAnimationFrame(position); };
  const pointToStep = () => {
    target = findTarget();
    unavailable.hidden = !!target;
    if (target) {
      target.scrollIntoView({block: 'start', inline: 'nearest', behavior: 'auto'});
      window.scrollBy(0, -76);
    }
    schedulePosition();
  };
  const update = (point = true) => {
    steps.forEach((step, i) => { step.hidden = i !== index; });
    count.textContent = `${index + 1} / ${steps.length}`;
    progress.style.width = `${(index + 1) / steps.length * 100}%`;
    previous.disabled = index === 0;
    next.textContent = index === steps.length - 1 ? '完成' : '下一步 →';
    if (point && active && !minimized) pointToStep();
  };
  const setMinimized = value => {
    minimized = value;
    guide.hidden = value;
    spotlight.hidden = true;
    toggle.setAttribute('aria-expanded', String(!value));
    toggleLabel.textContent = value ? '恢复教学' : '收起教学';
    toggle.firstElementChild.textContent = value ? '+' : '−';
    if (!value) { pointToStep(); guide.focus({preventScroll: true}); }
  };
  const close = () => {
    active = false;
    minimized = false;
    guide.hidden = true;
    spotlight.hidden = true;
    toggle.hidden = true;
    toggle.setAttribute('aria-expanded', 'false');
    target = null;
    if (guideOpener.isConnected) guideOpener.focus({preventScroll: true});
  };
  guideOpener.addEventListener('click', () => {
    if (active) { if (minimized) setMinimized(false); else guide.focus({preventScroll: true}); return; }
    active = true;
    index = 0;
    toggle.hidden = false;
    guide.hidden = false;
    toggle.setAttribute('aria-expanded', 'true');
    toggleLabel.textContent = '收起教学';
    toggle.firstElementChild.textContent = '−';
    update();
    guide.focus({preventScroll: true});
  });
  guide.querySelector('[data-guide-close]').addEventListener('click', close);
  toggle.addEventListener('click', () => setMinimized(!minimized));
  previous.addEventListener('click', () => { if (index > 0) { index--; update(); } });
  next.addEventListener('click', () => { if (index < steps.length - 1) { index++; update(); } else { close(); } });
  document.addEventListener('keydown', event => { if (event.key === 'Escape' && active) { event.preventDefault(); event.stopPropagation(); close(); } });
  window.addEventListener('scroll', schedulePosition, true);
  window.addEventListener('resize', schedulePosition);
  update(false);
}
