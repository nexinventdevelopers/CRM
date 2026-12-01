/**
 * Custom date / datetime picker.
 *
 *   <div class="datepicker" data-datepicker>
 *     <input type="date" name="due_date" value="2026-12-01" class="input">            ← date
 *     <input type="datetime-local" name="due_at" value="2026-12-01T09:00" class="input"> ← date + time
 *   </div>
 *
 * Without JS the native input works as-is. With JS the native input becomes a
 * hidden field and a calendar popover takes over: keyboard navigation
 * (arrows, PageUp/PageDown, Home/End, Enter, Esc), quick shortcuts and a time select.
 */
import { icon } from '../util.js';
import { CustomSelect } from './select.js';

const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
const MONTHS_SHORT = MONTHS.map((m) => m.slice(0, 3));
const DOW = ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'];
const DOW_LONG = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
const instances = new Set();

const pad = (n) => String(n).padStart(2, '0');
const ymd = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const sameDay = (a, b) => a && b && ymd(a) === ymd(b);
const addDays = (d, n) => { const x = new Date(d); x.setDate(x.getDate() + n); return x; };
const fmtTime = (hm) => {
  const [h, m] = hm.split(':').map(Number);
  return `${((h + 11) % 12) + 1}:${pad(m)} ${h < 12 ? 'am' : 'pm'}`;
};

export class DatePicker {
  constructor(root) {
    this.root = root;
    this.native = root.querySelector('input');
    this.withTime = this.native.type === 'datetime-local';
    this.required = this.native.required;
    const v = this.native.value;
    this.value = v ? new Date(v.length === 10 ? `${v}T00:00` : v) : null;
    this.time = v && this.withTime ? v.slice(11, 16) : (this.native.dataset.defaultTime || '09:00');
    this.view = new Date(this.value || new Date());
    this.view.setDate(1);
    this.focusDate = this.value || new Date();
    this.build();
    instances.add(this);
  }

  build() {
    const { native, root } = this;
    root.classList.add('is-enhanced');
    this.display = document.createElement('input');
    this.display.type = 'text';
    this.display.readOnly = true;
    this.display.className = native.className || 'input';
    this.display.placeholder = native.placeholder || (this.withTime ? 'Pick date & time' : 'Pick a date');
    this.display.id = native.id;
    this.display.setAttribute('aria-haspopup', 'dialog');
    this.display.setAttribute('aria-expanded', 'false');
    if (native.disabled) this.display.disabled = true;
    native.removeAttribute('id');
    native.type = 'hidden';

    const wrap = document.createElement('div');
    wrap.className = 'input-wrap';
    wrap.innerHTML = icon('calendar');
    wrap.appendChild(this.display);
    root.insertBefore(wrap, native);

    this.pop = document.createElement('div');
    this.pop.className = 'dp-popover';
    this.pop.setAttribute('role', 'dialog');
    this.pop.setAttribute('aria-label', 'Choose date');
    root.appendChild(this.pop);

    this.display.addEventListener('click', () => this.toggle());
    this.display.addEventListener('keydown', (e) => {
      if (['Enter', ' ', 'ArrowDown'].includes(e.key)) { e.preventDefault(); this.open(true); }
      if (e.key === 'Escape') this.close();
      if ((e.key === 'Backspace' || e.key === 'Delete') && !this.required) { this.setValue(null); }
    });
    this.pop.addEventListener('mousedown', (e) => { if (!e.target.closest('.select')) e.preventDefault(); });
    this.pop.addEventListener('keydown', (e) => this.onKey(e));
    this.updateDisplay();
  }

  render() {
    const y = this.view.getFullYear();
    const m = this.view.getMonth();
    const start = new Date(y, m, 1);
    const offset = (start.getDay() + 6) % 7; // Monday-first
    const gridStart = addDays(start, -offset);
    const today = new Date();
    let days = '';
    for (let i = 0; i < 42; i++) {
      const d = addDays(gridStart, i);
      const cls = ['dp-day'];
      if (d.getMonth() !== m) cls.push('is-outside');
      if (sameDay(d, today)) cls.push('is-today');
      if (sameDay(d, this.value)) cls.push('is-selected');
      if (sameDay(d, this.focusDate)) cls.push('is-focused');
      days += `<button type="button" class="${cls.join(' ')}" data-date="${ymd(d)}" tabindex="${sameDay(d, this.focusDate) ? 0 : -1}" aria-label="${DOW_LONG[d.getDay()]} ${d.getDate()} ${MONTHS[d.getMonth()]} ${d.getFullYear()}" ${sameDay(d, this.value) ? 'aria-pressed="true"' : ''}>${d.getDate()}</button>`;
    }

    let time = '';
    if (this.withTime) {
      const opts = [];
      for (let h = 6; h <= 21; h++) for (const mm of [0, 30]) opts.push(`${pad(h)}:${pad(mm)}`);
      if (!opts.includes(this.time)) opts.push(this.time), opts.sort();
      time = `<div class="dp-time"><label>${icon('clock', 'icon-sm')} Time</label>
        <div class="select select-sm" data-searchable><select class="select-native" aria-label="Time">${opts.map((t) => `<option value="${t}" ${t === this.time ? 'selected' : ''}>${fmtTime(t)}</option>`).join('')}</select></div></div>`;
    }

    this.pop.innerHTML = `
      <div class="dp-head">
        <span class="dp-title" aria-live="polite">${MONTHS[m]} ${y}</span>
        <div class="dp-nav">
          <button type="button" data-nav="-1" aria-label="Previous month">${icon('chevron-left', 'icon-sm')}</button>
          <button type="button" data-nav="1" aria-label="Next month">${icon('chevron-right', 'icon-sm')}</button>
        </div>
      </div>
      <div class="dp-grid" role="grid">${DOW.map((d) => `<span class="dp-dow">${d}</span>`).join('')}${days}</div>
      ${time}
      <div class="dp-shortcuts">
        <button type="button" data-shortcut="0">Today</button>
        <button type="button" data-shortcut="1">Tomorrow</button>
        <button type="button" data-shortcut="7">Next week</button>
        ${this.required ? '' : '<button type="button" data-shortcut="clear">Clear</button>'}
      </div>`;

    this.pop.querySelectorAll('[data-nav]').forEach((b) => b.addEventListener('click', () => this.shiftMonth(Number(b.dataset.nav))));
    this.pop.querySelectorAll('.dp-day').forEach((b) => b.addEventListener('click', () => this.pick(new Date(`${b.dataset.date}T00:00`))));
    this.pop.querySelectorAll('[data-shortcut]').forEach((b) => b.addEventListener('click', () => {
      if (b.dataset.shortcut === 'clear') { this.setValue(null); this.close(true); return; }
      this.pick(addDays(new Date(), Number(b.dataset.shortcut)));
    }));
    const timeSel = this.pop.querySelector('.dp-time .select');
    if (timeSel) {
      new CustomSelect(timeSel);
      timeSel.querySelector('select').addEventListener('change', (e) => {
        this.time = e.target.value;
        if (this.value) this.setValue(this.value);
      });
    }
  }

  shiftMonth(n) {
    this.view.setMonth(this.view.getMonth() + n);
    this.focusDate = new Date(this.view.getFullYear(), this.view.getMonth(), Math.min(this.focusDate.getDate(), 28));
    this.render();
    this.focusDay();
  }

  focusDay() {
    this.pop.querySelector('.dp-day[tabindex="0"]')?.focus();
  }

  moveFocus(days) {
    this.focusDate = addDays(this.focusDate, days);
    if (this.focusDate.getMonth() !== this.view.getMonth() || this.focusDate.getFullYear() !== this.view.getFullYear()) {
      this.view = new Date(this.focusDate.getFullYear(), this.focusDate.getMonth(), 1);
    }
    this.render();
    this.focusDay();
  }

  onKey(e) {
    if (e.target.closest('.select')) return; // let the time select handle its own keys
    const map = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };
    if (map[e.key] !== undefined && e.target.classList.contains('dp-day')) { e.preventDefault(); this.moveFocus(map[e.key]); return; }
    if (e.key === 'PageUp') { e.preventDefault(); this.shiftMonth(-1); }
    if (e.key === 'PageDown') { e.preventDefault(); this.shiftMonth(1); }
    if (e.key === 'Home') { e.preventDefault(); this.moveFocus(-((this.focusDate.getDay() + 6) % 7)); }
    if (e.key === 'End') { e.preventDefault(); this.moveFocus(6 - ((this.focusDate.getDay() + 6) % 7)); }
    if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); this.close(true); }
  }

  pick(date) {
    this.setValue(date);
    if (!this.withTime) this.close(true);
    else { this.view = new Date(date.getFullYear(), date.getMonth(), 1); this.focusDate = date; this.render(); this.focusDay(); }
  }

  setValue(date) {
    this.value = date;
    this.native.value = date ? (this.withTime ? `${ymd(date)}T${this.time}` : ymd(date)) : '';
    this.native.dispatchEvent(new Event('change', { bubbles: true }));
    this.updateDisplay();
  }

  updateDisplay() {
    if (!this.value) { this.display.value = ''; return; }
    const d = this.value;
    const base = `${DOW_LONG[d.getDay()]}, ${d.getDate()} ${MONTHS_SHORT[d.getMonth()]} ${d.getFullYear()}`;
    this.display.value = this.withTime ? `${base} · ${fmtTime(this.time)}` : base;
  }

  open(focus = false) {
    if (this.isOpen || this.display.disabled) return;
    instances.forEach((p) => p !== this && p.close());
    this.isOpen = true;
    this.focusDate = this.value || new Date();
    this.view = new Date(this.focusDate.getFullYear(), this.focusDate.getMonth(), 1);
    this.render();
    const r = this.root.getBoundingClientRect();
    this.root.classList.toggle('drop-up', window.innerHeight - r.bottom < 400 && r.top > 400);
    this.root.classList.toggle('align-right', window.innerWidth - r.left < 310);
    this.root.classList.add('is-open');
    this.display.setAttribute('aria-expanded', 'true');
    if (focus) requestAnimationFrame(() => this.focusDay());
    document.addEventListener('mousedown', this.outside = (e) => { if (!this.root.contains(e.target)) this.close(); });
  }

  close(focus = false) {
    if (!this.isOpen) return;
    this.isOpen = false;
    this.root.classList.remove('is-open');
    this.display.setAttribute('aria-expanded', 'false');
    document.removeEventListener('mousedown', this.outside);
    if (focus) this.display.focus();
  }

  toggle() { this.isOpen ? this.close() : this.open(); }
}

export function initDatePickers(scope = document) {
  scope.querySelectorAll('[data-datepicker]:not(.is-enhanced)').forEach((el) => new DatePicker(el));
}
