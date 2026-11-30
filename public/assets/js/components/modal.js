/**
 * Modals built on <dialog>.
 *   <button data-modal-open="log-interaction">…</button>
 *   <dialog class="modal" id="log-interaction">… <button data-modal-close>…</button></dialog>
 *
 * Confirm dialogs: add data-confirm="Delete this contact?" to any <form>.
 * Optional: data-confirm-title, data-confirm-button.
 */
export function openModal(id) {
  const dlg = document.getElementById(id);
  if (!dlg) return;
  dlg.showModal();
  const first = dlg.querySelector('[autofocus], input:not([type=hidden]), textarea, .select-trigger');
  first?.focus();
  return dlg;
}

export function confirmDialog({ title = 'Are you sure?', message = '', button = 'Delete', tone = 'danger' } = {}) {
  const dlg = document.getElementById('confirm-modal');
  dlg.querySelector('[data-confirm-title]').textContent = title;
  dlg.querySelector('[data-confirm-message]').textContent = message;
  const ok = dlg.querySelector('[data-confirm-ok]');
  ok.textContent = button;
  ok.className = `btn ${tone === 'danger' ? 'btn-danger' : 'btn-primary'}`;
  dlg.showModal();
  ok.focus();
  return new Promise((resolve) => {
    const done = (v) => { dlg.close(); ok.removeEventListener('click', yes); dlg.removeEventListener('close', no); resolve(v); };
    const yes = () => done(true);
    const no = () => resolve(false);
    ok.addEventListener('click', yes, { once: true });
    dlg.addEventListener('close', no, { once: true });
  });
}

export function initModals() {
  document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-modal-open]');
    if (opener) {
      e.preventDefault();
      const dlg = openModal(opener.dataset.modalOpen);
      // Pre-fill fields from data-prefill-* attributes, e.g. data-prefill-lead_id="3"
      if (dlg) {
        Object.entries(opener.dataset).forEach(([k, v]) => {
          if (!k.startsWith('prefill')) return;
          const name = k.slice(7).replace(/^./, (c) => c.toLowerCase()).replace(/[A-Z]/g, (c) => `_${c.toLowerCase()}`);
          const field = dlg.querySelector(`[name="${name}"]`);
          if (field) { field.value = v; field.dispatchEvent(new Event('change', { bubbles: true })); }
        });
      }
      return;
    }
    if (e.target.closest('[data-modal-close]')) {
      e.target.closest('dialog')?.close();
      return;
    }
    // Click on the backdrop closes
    if (e.target.tagName === 'DIALOG' && e.target.classList.contains('modal')) {
      const r = e.target.getBoundingClientRect();
      if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) e.target.close();
    }
  });

  document.addEventListener('submit', async (e) => {
    const form = e.target;
    if (!form.dataset.confirm || form.dataset.confirmed) return;
    e.preventDefault();
    const ok = await confirmDialog({
      title: form.dataset.confirmTitle || 'Are you sure?',
      message: form.dataset.confirm,
      button: form.dataset.confirmButton || 'Delete',
      tone: form.dataset.confirmTone || 'danger',
    });
    if (ok) { form.dataset.confirmed = '1'; form.requestSubmit ? form.requestSubmit() : form.submit(); }
  });
}
