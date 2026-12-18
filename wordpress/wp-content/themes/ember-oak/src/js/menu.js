// Menu: course tabs (roving tabindex), dietary filter chips, dish detail modal, Add to order.
import { openDialog, closeDialog } from './lib/dialog.js';
import { addToCart, openCart, wireAddForm } from './lib/cart.js';

const modal = document.querySelector('[data-dish-modal]');

function openDish(card, opener, focusForm = false) {
  if (!modal) return;
  const tpl = card.querySelector('template[data-dish-detail]');
  const body = modal.querySelector('[data-modal-body]');
  const media = modal.querySelector('[data-modal-media]');
  body.replaceChildren(tpl.content.cloneNode(true));
  media.replaceChildren();
  const img = card.querySelector('.dish-card__media img');
  if (img) {
    const clone = img.cloneNode();
    clone.loading = 'eager';
    clone.sizes = '(min-width: 760px) 460px, 100vw';
    clone.alt = '';
    media.append(clone);
  }
  const title = body.querySelector('.dish-detail__title');
  if (title) title.id = 'dish-modal-title';
  const form = body.querySelector('[data-add-form]');
  if (form) wireAddForm(form, { onAdded: () => { closeDialog(modal); openCart(opener); } });
  const target = focusForm ? body.querySelector('input:not([type="hidden"])') : modal.querySelector('[data-modal-close]');
  openDialog(modal, { opener, focus: target });
}

document.addEventListener('click', async (e) => {
  const open = e.target.closest('[data-dish-open]');
  if (open && modal) {
    e.preventDefault();
    openDish(open.closest('[data-dish]'), open);
    return;
  }
  const add = e.target.closest('[data-add-to-order]');
  if (!add) return;
  const card = add.closest('[data-dish]');
  if (add.dataset.hasModifiers === '1') {
    openDish(card, add, true);
    return;
  }
  const fd = new FormData();
  fd.set('product_id', add.dataset.product);
  fd.set('quantity', '1');
  add.setAttribute('aria-busy', 'true');
  try {
    if (await addToCart(fd)) openCart(add);
  } catch {
    add.textContent = 'Try again';
  } finally {
    add.removeAttribute('aria-busy');
  }
});

// ---------- Tabs and filters ----------
const menu = document.querySelector('[data-menu]');
if (menu) {
  const tabs = [...menu.querySelectorAll('[role="tab"]')];
  const panel = menu.querySelector('[data-menu-panel]');
  const chips = [...menu.querySelectorAll('[data-diet-filter]')];
  const sections = [...menu.querySelectorAll('[data-course-section]')];
  const cards = [...menu.querySelectorAll('[data-dish]')];
  const count = menu.querySelector('[data-menu-count]');
  const empty = menu.querySelector('[data-menu-empty]');
  const clears = [...menu.querySelectorAll('[data-filters-clear]')];
  let course = 'all';

  const apply = () => {
    const diets = chips.filter((c) => c.checked).map((c) => c.value);
    let shown = 0;
    cards.forEach((card) => {
      const tags = card.dataset.diet.split(' ');
      const ok = (course === 'all' || card.dataset.course === course) && diets.every((d) => tags.includes(d));
      card.classList.toggle('is-hidden', !ok);
      card.hidden = !ok;
      if (ok) shown++;
    });
    sections.forEach((s) => { s.hidden = !s.querySelector('[data-dish]:not([hidden])'); });
    empty.hidden = shown > 0;
    clears[0].hidden = diets.length === 0;
    const what = diets.length ? ` (${diets.join(', ')})` : '';
    count.textContent = shown === cards.length ? `Showing all ${shown} dishes` : `Showing ${shown} of ${cards.length} dishes${what}`;
  };

  const select = (tab, focus = true) => {
    tabs.forEach((t) => {
      const on = t === tab;
      t.setAttribute('aria-selected', on ? 'true' : 'false');
      t.tabIndex = on ? 0 : -1;
    });
    panel.setAttribute('aria-labelledby', tab.id);
    course = tab.dataset.course;
    if (focus) tab.focus();
    apply();
  };

  tabs.forEach((tab, i) => {
    tab.addEventListener('click', () => select(tab));
    tab.addEventListener('keydown', (e) => {
      const map = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 };
      if (!(e.key in map)) return;
      e.preventDefault();
      select(tabs[(map[e.key] + tabs.length) % tabs.length]);
    });
  });
  chips.forEach((c) => c.addEventListener('change', apply));
  clears.forEach((b) => b.addEventListener('click', () => {
    chips.forEach((c) => { c.checked = false; });
    apply();
    chips[0]?.focus();
  }));

  // Deep link: /menu/#mains selects that course.
  const fromHash = tabs.find((t) => `#${t.dataset.course}` === window.location.hash);
  if (fromHash) select(fromHash, false);
}
