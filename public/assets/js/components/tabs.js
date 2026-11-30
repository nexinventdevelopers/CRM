/**
 * Accessible tabs.
 *   <div data-tabs>
 *     <div class="tabs" role="tablist">
 *       <button class="tab" role="tab" aria-controls="tab-overview" aria-selected="true">Overview</button>
 *     </div>
 *     <div class="tab-panel" id="tab-overview" role="tabpanel">…</div>
 *   </div>
 * ← → Home End move between tabs. The active tab is kept in the URL hash.
 */
export function initTabs() {
  document.querySelectorAll('[data-tabs]').forEach((root) => {
    const tabs = [...root.querySelectorAll('[role="tab"]')];
    const select = (tab, focus = false, updateHash = true) => {
      tabs.forEach((t) => {
        const on = t === tab;
        t.setAttribute('aria-selected', String(on));
        t.tabIndex = on ? 0 : -1;
        document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
      });
      if (focus) tab.focus();
      // Only on user action: setting the hash during load makes the browser jump to the panel.
      if (updateHash) history.replaceState(null, '', `#${tab.getAttribute('aria-controls')}`);
    };
    tabs.forEach((t, i) => {
      t.addEventListener('click', () => select(t));
      t.addEventListener('keydown', (e) => {
        const map = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 };
        if (map[e.key] === undefined) return;
        e.preventDefault();
        select(tabs[(map[e.key] + tabs.length) % tabs.length], true);
      });
    });
    const fromHash = tabs.find((t) => `#${t.getAttribute('aria-controls')}` === location.hash);
    select(fromHash || tabs.find((t) => t.getAttribute('aria-selected') === 'true') || tabs[0], false, false);
  });
}
