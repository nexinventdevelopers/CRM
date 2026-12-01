/** Shared helpers for the front-end modules. */

const sprite = document.querySelector('meta[name="icon-sprite"]')?.content || '';

export function icon(name, cls = '') {
  return `<svg class="icon ${cls}" aria-hidden="true" focusable="false"><use href="${sprite}#${name}"></use></svg>`;
}

export const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

export const baseUrl = (path = '') => {
  const base = document.querySelector('meta[name="base-path"]')?.content || '';
  return `${base}/${String(path).replace(/^\//, '')}`;
};

/**
 * fetch() wrapper: sends the CSRF token, asks for JSON, throws on error with the server's message.
 */
export async function api(url, { method = 'GET', data = null } = {}) {
  const opts = {
    method,
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': csrf() },
    credentials: 'same-origin',
  };
  if (data) {
    opts.body = data instanceof FormData ? data : new URLSearchParams(data);
  }
  const res = await fetch(url, opts);
  let body = {};
  try { body = await res.json(); } catch { /* empty */ }
  if (!res.ok) {
    const err = new Error(body.message || `Request failed (${res.status})`);
    err.status = res.status;
    err.errors = body.errors || {};
    throw err;
  }
  return body;
}

export const debounce = (fn, ms = 250) => {
  let t;
  return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
};

export const formatMoney = (n, currency) => `${currency} ${Number(n || 0).toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
