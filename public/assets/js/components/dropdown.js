/**
 * Dropdown menus.
 *   <div class="dropdown" data-dropdown>
 *     <button class="btn" data-dropdown-trigger aria-haspopup="menu">Actions</button>
 *     <div class="dropdown-menu" role="menu">
 *       <a class="dropdown-item" role="menuitem" href="…">Edit</a>
 *     </div>
 *   </div>
 * Click or ↓ to open, ↑ ↓ to move, Esc to close, click outside to dismiss.
 */
let openMenu = null;

const items = (dd) => [...dd.querySelectorAll('.dropdown-menu .dropdown-item:not([disabled])')];

function open(dd, focusFirst = false) {
  if (openMenu && openMenu !== dd) close(openMenu);
  const trigger = dd.querySelector('[data-dropdown-trigger]');
  const r = dd.getBoundingClientRect();
  dd.classList.toggle('drop-up', window.innerHeight - r.bottom < 260 && r.top > 260);
  dd.classList.add('is-open');
  trigger.setAttribute('aria-expanded', 'true');
  openMenu = dd;
  if (focusFirst) items(dd)[0]?.focus();
}

function close(dd, focusTrigger = false) {
  dd.classList.remove('is-open');
  const trigger = dd.querySelector('[data-dropdown-trigger]');
  trigger.setAttribute('aria-expanded', 'false');
  if (openMenu === dd) openMenu = null;
  if (focusTrigger) trigger.focus();
}

export function initDropdowns() {
  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-dropdown-trigger]');
    if (trigger) {
      const dd = trigger.closest('[data-dropdown]');
      dd.classList.contains('is-open') ? close(dd) : open(dd);
      return;
    }
    if (openMenu && (!openMenu.contains(e.target) || e.target.closest('.dropdown-item'))) close(openMenu);
  });

  document.addEventListener('keydown', (e) => {
    const trigger = e.target.closest?.('[data-dropdown-trigger]');
    if (trigger && (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') && !trigger.closest('[data-dropdown]').classList.contains('is-open')) {
      e.preventDefault();
      open(trigger.closest('[data-dropdown]'), true);
      return;
    }
    if (!openMenu) return;
    const list = items(openMenu);
    const i = list.indexOf(document.activeElement);
    if (e.key === 'Escape') { e.preventDefault(); close(openMenu, true); }
    else if (e.key === 'ArrowDown') { e.preventDefault(); list[(i + 1) % list.length]?.focus(); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); list[(i - 1 + list.length) % list.length]?.focus(); }
    else if (e.key === 'Tab') close(openMenu);
  });

  document.querySelectorAll('[data-dropdown-trigger]').forEach((t) => {
    t.setAttribute('aria-haspopup', 'menu');
    t.setAttribute('aria-expanded', 'false');
  });
}
