/**
 * Pipeline board: drag-and-drop with SortableJS (self-hosted).
 * Moving a card POSTs the new stage + column order; the UI updates optimistically
 * and rolls back if the server refuses. Dropping into "Lost" asks for a reason.
 */
import { api } from '../util.js';
import { toast } from '../components/toast.js';
import { askLostReason } from '../components/lost-reason.js';

const board = document.querySelector('[data-board]');
const moveUrl = (id) => board.dataset.moveUrl.replace('__ID__', id);
const currency = board.dataset.currency;

function refreshColumn(body) {
  const section = body.closest('.column');
  const cards = [...body.querySelectorAll('.deal')];
  section.querySelector('[data-count]').textContent = cards.length;
  const total = cards.reduce((sum, c) => sum + Number(c.dataset.value), 0);
  section.querySelector('[data-total]').textContent = `${currency} ${total.toLocaleString('en-KE')}`;
}

async function save(evt) {
  const card = evt.item;
  const to = evt.to;
  const from = evt.from;
  const crossColumn = to !== from;
  if (!crossColumn && evt.oldIndex === evt.newIndex) return;

  let lostReason = '';
  if (crossColumn && to.dataset.closed === '1' && to.dataset.won === '0') {
    lostReason = await askLostReason();
    if (lostReason === null) { // cancelled → put it back
      from.insertBefore(card, from.children[evt.oldIndex] || null);
      [to, from].forEach(refreshColumn);
      return;
    }
  }

  [to, from].forEach(refreshColumn);
  card.classList.add('is-saving');
  const data = new URLSearchParams();
  data.append('stage_id', to.dataset.stage);
  [...to.querySelectorAll('.deal')].forEach((c) => data.append('order[]', c.dataset.id));
  if (lostReason) data.append('lost_reason', lostReason);

  try {
    const res = await api(moveUrl(card.dataset.id), { method: 'POST', data });
    if (crossColumn) toast(res.message, to.dataset.won === '1' ? 'success' : 'info');
    card.querySelector('.deal-lost')?.remove();
    if (lostReason) {
      const note = document.createElement('div');
      note.className = 'deal-lost';
      note.textContent = lostReason;
      (card.querySelector('.deal-company') || card.querySelector('.deal-title')).after(note);
    }
  } catch (err) {
    from.insertBefore(card, from.children[evt.oldIndex] || null); // oldIndex counts all children
    [to, from].forEach(refreshColumn);
    toast(err.message, 'error');
  } finally {
    card.classList.remove('is-saving');
  }
}

board.querySelectorAll('.column-body').forEach((body) => {
  Sortable.create(body, {
    group: 'pipeline',
    animation: 160,
    easing: 'cubic-bezier(.2,.8,.2,1)',
    draggable: '.deal',
    filter: '.is-locked',
    preventOnFilter: false,
    ghostClass: 'is-ghost',
    chosenClass: 'is-chosen',
    dragClass: 'is-drag',
    forceFallback: true,       // consistent custom drag image across browsers
    fallbackOnBody: true,
    delayOnTouchOnly: true,
    delay: 120,
    onStart: () => document.body.style.cursor = 'grabbing',
    onEnd: (evt) => { document.body.style.cursor = ''; save(evt); },
    onMove: (evt) => {
      board.querySelectorAll('.column').forEach((c) => c.classList.remove('is-over'));
      evt.to.closest('.column').classList.add('is-over');
    },
    onUnchoose: () => board.querySelectorAll('.column').forEach((c) => c.classList.remove('is-over')),
  });
});

// Keyboard support: focus a card and press ← / → to move it between stages.
board.addEventListener('keydown', (e) => {
  const card = e.target.closest('.deal');
  if (!card || !['ArrowLeft', 'ArrowRight'].includes(e.key) || card.classList.contains('is-locked')) return;
  e.preventDefault();
  const bodies = [...board.querySelectorAll('.column-body')];
  const from = card.parentElement;
  const to = bodies[bodies.indexOf(from) + (e.key === 'ArrowRight' ? 1 : -1)];
  if (!to) return;
  const oldIndex = [...from.children].indexOf(card);
  to.insertBefore(card, to.querySelector('.deal'));
  card.focus();
  save({ item: card, to, from, oldIndex, newIndex: 0 });
});

document.querySelectorAll('.deal.is-locked').forEach((c) => c.setAttribute('title', 'Only the owner or an admin can move this deal'));
