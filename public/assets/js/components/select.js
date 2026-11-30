/**
 * Custom select — progressively enhances a native <select>.
 *
 *   <div class="select" data-select [data-searchable] [data-clearable]>
 *     <select class="select-native" name="company_id">
 *       <option value="">Choose a company…</option>
 *       <option value="1" data-color="#4d68ee" data-meta="Nairobi">Acme</option>
 *     </select>
 *   </div>
 *
 * The native select stays in the DOM (hidden) so forms submit normally and
 * everything still works without JavaScript. Supports single + multiple,
 * optgroups, search, keyboard navigation (↑ ↓ Home End Enter Esc, type-ahead)
 * and ARIA listbox semantics.
 */
import { icon } from '../util.js';

let uid = 0;
const instances = new Set();

export class CustomSelect {
  constructor(root) {
    this.root = root;
    this.native = root.querySelector('select');
    this.multiple = this.native.multiple;
    this.id = `sel-${++uid}`;
    this.activeIndex = -1;
    this.typeBuffer = '';
    this.searchable = root.hasAttribute('data-searchable') || this.native.options.length > 9;
    this.clearable = root.hasAttribute('data-clearable');
    if (this.multiple) root.setAttribute('data-multiple', '');
    this.build();
    this.sync();
    instances.add(this);
    root._select = this;
  }

  build() {
    const r = this.root;
    r.classList.add('is-enhanced');
    this.native.tabIndex = -1;
    this.native.setAttribute('aria-hidden', 'true');

    this.trigger = document.createElement('button');
    this.trigger.type = 'button';
    this.trigger.className = 'select-trigger';
    this.trigger.setAttribute('aria-haspopup', 'listbox');
    this.trigger.setAttribute('aria-expanded', 'false');
    this.trigger.setAttribute('aria-controls', `${this.id}-list`);
    // Re-point the <label for=…> at the visible trigger
    if (this.native.id) {
      const label = document.querySelector(`label[for="${this.native.id}"]`);
      if (label) {
        this.trigger.id = `${this.native.id}-trigger`;
        label.htmlFor = this.trigger.id;
        this.trigger.setAttribute('aria-labelledby', label.id || (label.id = `${this.native.id}-label`));
      }
    }
    if (this.native.disabled) { this.trigger.disabled = true; r.classList.add('is-disabled'); }

    this.popover = document.createElement('div');
    this.popover.className = 'select-popover';
    if (this.searchable) {
      this.popover.innerHTML = `<div class="select-search">${icon('search')}<input type="text" placeholder="Search…" aria-label="Search options" autocomplete="off"></div>`;
      this.search = this.popover.querySelector('input');
      this.search.addEventListener('input', () => this.filter(this.search.value));
      this.search.addEventListener('keydown', (e) => this.onKey(e));
    }
    this.list = document.createElement('ul');
    this.list.className = 'select-list';
    this.list.id = `${this.id}-list`;
    this.list.setAttribute('role', 'listbox');
    if (this.multiple) this.list.setAttribute('aria-multiselectable', 'true');
    this.popover.appendChild(this.list);
    r.append(this.trigger, this.popover);

    this.renderOptions();

    this.trigger.addEventListener('click', () => this.toggle());
    this.trigger.addEventListener('keydown', (e) => this.onKey(e));
    this.list.addEventListener('mousedown', (e) => e.preventDefault());
    this.list.addEventListener('click', (e) => {
      const li = e.target.closest('.select-option');
      if (li && li.getAttribute('aria-disabled') !== 'true') this.choose(Number(li.dataset.index));
    });
    this.list.addEventListener('mousemove', (e) => {
      const li = e.target.closest('.select-option');
      if (li) this.setActive(this.visibleOptions().indexOf(li), false);
    });
    this.native.addEventListener('change', () => this.sync());
    // Re-render if options change (e.g. dependent selects)
    new MutationObserver(() => { this.renderOptions(); this.sync(); }).observe(this.native, { childList: true, subtree: true });
  }

  get placeholder() {
    const first = this.native.options[0];
    return first && first.value === '' ? first.textContent : (this.native.dataset.placeholder || 'Select…');
  }

  renderOptions() {
    this.list.innerHTML = '';
    let lastGroup = null;
    [...this.native.options].forEach((opt, i) => {
      if (opt.value === '' && !this.multiple) return; // placeholder option
      const group = opt.parentElement.tagName === 'OPTGROUP' ? opt.parentElement.label : null;
      if (group && group !== lastGroup) {
        const g = document.createElement('li');
        g.className = 'select-group';
        g.setAttribute('role', 'presentation');
        g.textContent = group;
        this.list.appendChild(g);
        lastGroup = group;
      }
      const li = document.createElement('li');
      li.className = 'select-option';
      li.id = `${this.id}-opt-${i}`;
      li.setAttribute('role', 'option');
      li.dataset.index = i;
      li.dataset.label = opt.textContent.toLowerCase();
      if (opt.disabled) li.setAttribute('aria-disabled', 'true');
      const color = opt.dataset.color ? `<span class="swatch" style="background:${opt.dataset.color}"></span>` : '';
      const meta = opt.dataset.meta ? `<span class="opt-meta">${escapeHtml(opt.dataset.meta)}</span>` : '';
      li.innerHTML = `${color}<span class="truncate">${escapeHtml(opt.textContent)}</span>${meta}${icon('check', 'check')}`;
      this.list.appendChild(li);
    });
    this.empty = document.createElement('li');
    this.empty.className = 'select-empty';
    this.empty.textContent = 'No matches';
    this.empty.hidden = true;
    this.list.appendChild(this.empty);
  }

  sync() {
    const selected = [...this.native.options].filter((o) => o.selected && o.value !== '');
    this.list.querySelectorAll('.select-option').forEach((li) => {
      li.setAttribute('aria-selected', String(this.native.options[li.dataset.index].selected && this.native.options[li.dataset.index].value !== ''));
    });

    let html;
    if (this.multiple) {
      html = selected.length
        ? `<span class="select-chips">${selected.map((o) => `<span class="chip">${escapeHtml(o.textContent)}<button type="button" tabindex="-1" data-remove="${o.index}" aria-label="Remove ${escapeHtml(o.textContent)}">${icon('x')}</button></span>`).join('')}</span>`
        : `<span class="select-value is-placeholder">${escapeHtml(this.placeholder)}</span>`;
    } else {
      const o = selected[0];
      const swatch = o?.dataset.color ? `<span class="swatch" style="background:${o.dataset.color}"></span>` : '';
      html = o
        ? `${swatch}<span class="select-value">${escapeHtml(o.textContent)}</span>`
        : `<span class="select-value is-placeholder">${escapeHtml(this.placeholder)}</span>`;
    }
    const clear = this.clearable && selected.length && !this.multiple ? `<span class="select-clear" role="button" aria-label="Clear selection" data-clear>${icon('x', 'icon-sm')}</span>` : '';
    this.trigger.innerHTML = `${html}${clear}${icon('chevron-down', 'select-chevron')}`;

    this.trigger.querySelectorAll('[data-remove]').forEach((b) => b.addEventListener('click', (e) => {
      e.stopPropagation();
      this.native.options[b.dataset.remove].selected = false;
      this.emit();
    }));
    this.trigger.querySelector('[data-clear]')?.addEventListener('click', (e) => {
      e.stopPropagation();
      this.native.value = '';
      this.emit();
    });
  }

  emit() {
    this.native.dispatchEvent(new Event('change', { bubbles: true }));
    this.native.dispatchEvent(new Event('input', { bubbles: true }));
  }

  visibleOptions() {
    return [...this.list.querySelectorAll('.select-option')].filter((li) => !li.hidden);
  }

  filter(term) {
    const t = term.trim().toLowerCase();
    let shown = 0;
    this.list.querySelectorAll('.select-option').forEach((li) => {
      li.hidden = t !== '' && !li.dataset.label.includes(t);
      if (!li.hidden) shown++;
    });
    this.list.querySelectorAll('.select-group').forEach((g) => { g.hidden = t !== ''; });
    this.empty.hidden = shown > 0;
    this.setActive(0);
  }

  setActive(i, scroll = true) {
    const opts = this.visibleOptions();
    opts.forEach((o) => o.classList.remove('is-active'));
    if (!opts.length) { this.activeIndex = -1; return; }
    this.activeIndex = Math.max(0, Math.min(i, opts.length - 1));
    const el = opts[this.activeIndex];
    el.classList.add('is-active');
    (this.search || this.trigger).setAttribute('aria-activedescendant', el.id);
    if (scroll) el.scrollIntoView({ block: 'nearest' });
  }

  open() {
    if (this.isOpen || this.trigger.disabled) return;
    instances.forEach((s) => s !== this && s.close());
    this.isOpen = true;
    // Flip upwards when there isn't room below
    const rect = this.root.getBoundingClientRect();
    this.root.classList.toggle('drop-up', window.innerHeight - rect.bottom < 300 && rect.top > 300);
    this.root.classList.add('is-open');
    this.trigger.setAttribute('aria-expanded', 'true');
    const selected = this.visibleOptions().findIndex((li) => li.getAttribute('aria-selected') === 'true');
    this.setActive(selected >= 0 ? selected : 0);
    if (this.search) { this.search.value = ''; this.filter(''); this.setActive(Math.max(0, selected)); requestAnimationFrame(() => this.search.focus()); }
    document.addEventListener('mousedown', this.outside = (e) => { if (!this.root.contains(e.target)) this.close(); });
  }

  close(focus = false) {
    if (!this.isOpen) return;
    this.isOpen = false;
    this.root.classList.remove('is-open');
    this.trigger.setAttribute('aria-expanded', 'false');
    document.removeEventListener('mousedown', this.outside);
    if (focus) this.trigger.focus();
  }

  toggle() { this.isOpen ? this.close() : this.open(); }

  choose(index) {
    const opt = this.native.options[index];
    if (this.multiple) {
      opt.selected = !opt.selected;
    } else {
      this.native.value = opt.value;
      this.close(true);
    }
    this.emit();
  }

  onKey(e) {
    const opts = this.visibleOptions();
    switch (e.key) {
      case 'ArrowDown':
        e.preventDefault();
        this.isOpen ? this.setActive(this.activeIndex + 1) : this.open();
        break;
      case 'ArrowUp':
        e.preventDefault();
        this.isOpen ? this.setActive(this.activeIndex - 1) : this.open();
        break;
      case 'Home': if (this.isOpen) { e.preventDefault(); this.setActive(0); } break;
      case 'End': if (this.isOpen) { e.preventDefault(); this.setActive(opts.length - 1); } break;
      case 'Enter':
      case ' ':
        if (e.key === ' ' && e.target === this.search) return;
        e.preventDefault();
        if (this.isOpen && opts[this.activeIndex]) this.choose(Number(opts[this.activeIndex].dataset.index));
        else this.open();
        break;
      case 'Escape':
        if (this.isOpen) { e.preventDefault(); e.stopPropagation(); this.close(true); }
        break;
      case 'Tab':
        this.close();
        break;
      default:
        // Type-ahead on the trigger
        if (!this.search && e.key.length === 1 && !e.metaKey && !e.ctrlKey) {
          clearTimeout(this.typeTimer);
          this.typeBuffer += e.key.toLowerCase();
          this.typeTimer = setTimeout(() => { this.typeBuffer = ''; }, 600);
          const i = opts.findIndex((li) => li.dataset.label.startsWith(this.typeBuffer));
          if (i >= 0) {
            if (this.isOpen) this.setActive(i);
            else if (!this.multiple) { this.native.value = this.native.options[opts[i].dataset.index].value; this.emit(); }
          }
        }
    }
  }
}

function escapeHtml(s) {
  return String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

export function initSelects(scope = document) {
  scope.querySelectorAll('[data-select]:not(.is-enhanced)').forEach((el) => new CustomSelect(el));
}
