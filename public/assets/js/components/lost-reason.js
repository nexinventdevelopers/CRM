/** Ask why a deal was lost using the #lost-modal dialog. Resolves to the reason, or null if cancelled. */
export function askLostReason() {
  const modal = document.getElementById('lost-modal');
  return new Promise((resolve) => {
    modal.querySelector('[name=lost_other]').value = '';
    modal.returnValue = '';
    modal.showModal();
    const cancel = modal.querySelector('[data-lost-cancel]');
    const onCancel = () => modal.close('cancel');
    cancel.addEventListener('click', onCancel, { once: true });
    modal.addEventListener('close', () => {
      cancel.removeEventListener('click', onCancel);
      if (modal.returnValue !== 'ok') return resolve(null);
      const other = modal.querySelector('[name=lost_other]').value.trim();
      const preset = modal.querySelector('[name=lost_preset]:checked')?.value || '';
      resolve(other || preset);
    }, { once: true });
  });
}
