/**
 * Quote / invoice editor: add, remove and reorder line items; live totals.
 * The server recalculates everything on save — this is only for instant feedback.
 */
import { formatMoney } from '../util.js';

const form = document.querySelector('[data-document-form]');
const lines = form.querySelector('[data-lines]');
const template = document.getElementById('line-template');
const currency = form.dataset.currency;
const out = (sel) => form.querySelector(sel);

function recalc() {
  let subtotal = 0;
  lines.querySelectorAll('[data-line]').forEach((row) => {
    const qty = parseFloat(row.querySelector('[data-qty]').value) || 0;
    const price = parseFloat(row.querySelector('[data-price]').value) || 0;
    const total = Math.round(qty * price * 100) / 100;
    subtotal += total;
    row.querySelector('[data-line-total]').textContent = formatMoney(total, currency);
  });
  const rate = parseFloat(out('[data-tax-rate]').value) || 0;
  const tax = Math.round(subtotal * rate) / 100;
  out('[data-subtotal]').textContent = formatMoney(subtotal, currency);
  out('[data-tax]').textContent = formatMoney(tax, currency);
  out('[data-total]').textContent = formatMoney(subtotal + tax, currency);
  lines.querySelectorAll('[data-remove-line]').forEach((b) => { b.disabled = lines.children.length === 1; });
}

function addLine(focus = true) {
  const row = template.content.firstElementChild.cloneNode(true);
  lines.appendChild(row);
  if (focus) row.querySelector('input').focus();
  recalc();
}

form.addEventListener('input', (e) => { if (e.target.closest('[data-line]') || e.target.matches('[data-tax-rate]')) recalc(); });
form.querySelector('[data-add-line]').addEventListener('click', () => addLine());
lines.addEventListener('click', (e) => {
  const btn = e.target.closest('[data-remove-line]');
  if (btn && lines.children.length > 1) { btn.closest('[data-line]').remove(); recalc(); }
});
// Enter in the last price field adds a new line instead of submitting
lines.addEventListener('keydown', (e) => {
  if (e.key === 'Enter' && e.target.matches('[data-price]')) {
    e.preventDefault();
    if (e.target.closest('[data-line]') === lines.lastElementChild) addLine(); else e.target.closest('[data-line]').nextElementSibling.querySelector('input').focus();
  }
});

window.addEventListener('load', () => {
  if (window.Sortable) Sortable.create(lines, { handle: '.drag', animation: 150, ghostClass: 'is-ghost' });
});
recalc();
