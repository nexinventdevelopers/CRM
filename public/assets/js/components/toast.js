/** Toast notifications: toast('Saved', 'success' | 'error' | 'warning' | 'info') */
import { icon } from '../util.js';

const ICONS = { success: 'check-circle', error: 'alert-circle', warning: 'alert', info: 'info' };

function stack() {
  let s = document.querySelector('.toast-stack');
  if (!s) {
    s = document.createElement('div');
    s.className = 'toast-stack';
    s.setAttribute('aria-live', 'polite');
    s.setAttribute('role', 'status');
    document.body.appendChild(s);
  }
  return s;
}

export function toast(message, type = 'success', timeout = 4200) {
  const el = document.createElement('div');
  el.className = `toast is-${type}`;
  el.innerHTML = `<span class="toast-icon">${icon(ICONS[type] || 'info')}</span><span class="toast-msg"></span><button type="button" class="btn btn-ghost btn-icon btn-sm" aria-label="Dismiss">${icon('x', 'icon-sm')}</button>`;
  el.querySelector('.toast-msg').textContent = message;
  const remove = () => { el.classList.add('is-leaving'); setTimeout(() => el.remove(), 200); };
  el.querySelector('button').addEventListener('click', remove);
  stack().appendChild(el);
  if (timeout) setTimeout(remove, timeout);
}

export function initToasts() {
  const flash = document.body.dataset.toast;
  if (flash) {
    try { const t = JSON.parse(flash); toast(t.message, t.type); } catch { /* ignore */ }
  }
}
