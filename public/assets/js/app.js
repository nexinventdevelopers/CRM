/**
 * App entry point — boots every component on the page.
 * Loaded as an ES module; no build step.
 */
import { api, baseUrl, debounce, icon } from './util.js';
import { initSelects } from './components/select.js';
import { initDatePickers } from './components/datepicker.js';
import { initDropdowns } from './components/dropdown.js';
import { initModals } from './components/modal.js';
import { initTabs } from './components/tabs.js';
import { initToasts, toast } from './components/toast.js';

window.CRM = { toast, api };

initSelects();
initDatePickers();
initDropdowns();
initModals();
initTabs();
initToasts();
initTheme();
initSidebar();
initSearch();
initCounters();
initTaskToggles();
initSelectAll();
initAutoSubmit();
initSubmitLoading();

/* Theme ---------------------------------------------------------- */
function initTheme() {
  document.querySelectorAll('[data-theme-toggle]').forEach((btn) => btn.addEventListener('click', () => {
    const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = next;
    try { localStorage.setItem('crm-theme', next); } catch { /* private mode */ }
    window.dispatchEvent(new CustomEvent('themechange', { detail: next }));
  }));
}

/* Mobile sidebar -------------------------------------------------- */
function initSidebar() {
  const app = document.querySelector('.app');
  document.querySelector('[data-nav-toggle]')?.addEventListener('click', () => app.classList.toggle('nav-open'));
  app?.addEventListener('click', (e) => {
    if (app.classList.contains('nav-open') && !e.target.closest('.sidebar') && !e.target.closest('[data-nav-toggle]')) app.classList.remove('nav-open');
  });
}

/* Global search (⌘K / Ctrl+K / "/") ------------------------------- */
function initSearch() {
  const input = document.querySelector('[data-global-search]');
  if (!input) return;
  const box = input.closest('.topbar-search').querySelector('.search-results');
  let results = [];
  let active = -1;

  const render = () => {
    if (!results.length) {
      box.innerHTML = `<div class="select-empty">No results for “${input.value.replace(/</g, '&lt;')}”</div>`;
    } else {
      box.innerHTML = results.map((r, i) => `<a class="search-result ${i === active ? 'is-active' : ''}" href="${r.url}">${icon(r.icon)}<span class="grow"><span class="truncate">${r.title.replace(/</g, '&lt;')}</span><small>${(r.subtitle || '').replace(/</g, '&lt;')}</small></span><span class="badge badge-muted">${r.type}</span></a>`).join('');
    }
    box.classList.add('is-open');
  };

  const run = debounce(async () => {
    const q = input.value.trim();
    if (q.length < 2) { box.classList.remove('is-open'); return; }
    try {
      results = (await api(`${baseUrl('search')}?q=${encodeURIComponent(q)}`)).results;
      active = results.length ? 0 : -1;
      render();
    } catch { /* ignore */ }
  }, 200);

  input.addEventListener('input', run);
  input.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(active + 1, results.length - 1); render(); }
    if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(active - 1, 0); render(); }
    if (e.key === 'Enter' && results[active]) { e.preventDefault(); location.href = results[active].url; }
    if (e.key === 'Escape') { box.classList.remove('is-open'); input.blur(); }
  });
  document.addEventListener('click', (e) => { if (!e.target.closest('.topbar-search')) box.classList.remove('is-open'); });
  document.addEventListener('keydown', (e) => {
    const typing = ['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName) || document.activeElement.isContentEditable;
    if ((e.key === 'k' && (e.metaKey || e.ctrlKey)) || (e.key === '/' && !typing)) { e.preventDefault(); input.focus(); input.select(); }
  });
}

/* Character counters: <textarea maxlength="500" data-counter> ---- */
function initCounters() {
  document.querySelectorAll('[data-counter]').forEach((el) => {
    const max = Number(el.getAttribute('maxlength'));
    const out = el.closest('.field')?.querySelector('.char-count');
    if (!out || !max) return;
    const update = () => {
      out.textContent = `${el.value.length} / ${max}`;
      out.classList.toggle('is-over', el.value.length >= max);
    };
    el.addEventListener('input', update);
    update();
  });
}

/* Task checkboxes toggle via AJAX -------------------------------- */
function initTaskToggles() {
  document.addEventListener('change', async (e) => {
    const box = e.target.closest('[data-task-toggle]');
    if (!box) return;
    const row = box.closest('.task');
    box.disabled = true;
    try {
      const res = await api(box.dataset.taskToggle, { method: 'POST' });
      row?.classList.toggle('is-done', res.status === 'done');
      toast(res.message);
      document.querySelectorAll('[data-overdue-count]').forEach((el) => {
        el.textContent = res.overdue;
        el.hidden = !res.overdue;
      });
    } catch (err) {
      box.checked = !box.checked;
      toast(err.message, 'error');
    } finally {
      box.disabled = false;
    }
  });
}

/* Table "select all" with indeterminate state -------------------- */
function initSelectAll() {
  document.querySelectorAll('[data-select-all]').forEach((all) => {
    const table = all.closest('table');
    const boxes = () => [...table.querySelectorAll('tbody .check-input')];
    const bar = all.dataset.selectAll ? document.querySelector(all.dataset.selectAll) : null;
    const sync = () => {
      const n = boxes().filter((b) => b.checked).length;
      all.checked = n > 0 && n === boxes().length;
      all.indeterminate = n > 0 && n < boxes().length;
      if (bar) { bar.hidden = n === 0; bar.querySelector('[data-selected-count]').textContent = n; }
    };
    all.addEventListener('change', () => { boxes().forEach((b) => { b.checked = all.checked; }); sync(); });
    table.addEventListener('change', (e) => { if (e.target.matches('tbody .check-input')) sync(); });
    sync();
  });
}

/* Filter forms submit on change ---------------------------------- */
function initAutoSubmit() {
  document.querySelectorAll('form[data-autosubmit]').forEach((form) => {
    const submit = debounce(() => form.requestSubmit(), 350);
    form.addEventListener('change', (e) => { if (e.target.matches('select, input[type=radio], input[type=checkbox], input[type=hidden]')) form.requestSubmit(); });
    form.querySelectorAll('input[type=search]').forEach((i) => i.addEventListener('input', submit));
  });
}

/* Loading state on submit buttons -------------------------------- */
function initSubmitLoading() {
  document.addEventListener('submit', (e) => {
    if (e.defaultPrevented || e.target.dataset.confirm && !e.target.dataset.confirmed) return;
    const btn = e.submitter || e.target.querySelector('[type=submit]');
    if (btn && btn.classList.contains('btn') && !e.target.hasAttribute('data-autosubmit')) {
      btn.classList.add('is-loading');
      setTimeout(() => btn.classList.remove('is-loading'), 6000);
    }
  });
}
