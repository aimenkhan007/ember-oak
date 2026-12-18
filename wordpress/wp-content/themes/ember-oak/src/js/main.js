// Global behaviour on every page (kept small): drawers, cart, magnetic button, forms.
import '../css/main.css';
import { reducedMotion, staticDemoUrl } from './lib/env.js';
import { openDialog, closeDialog } from './lib/dialog.js';
import { openCart, setQuantity, wireAddForm } from './lib/cart.js';

// Navigation drawer.
const navDrawer = document.getElementById('nav-drawer');
document.querySelectorAll('[data-nav-toggle]').forEach((btn) => {
  btn.addEventListener('click', () => { openDialog(navDrawer, { opener: btn }); btn.setAttribute('aria-expanded', 'true'); });
});
document.querySelectorAll('[data-drawer]').forEach((d) => {
  d.addEventListener('eo:closed', () => {
    document.querySelectorAll(`[aria-controls="${d.id}"]`).forEach((b) => b.setAttribute('aria-expanded', 'false'));
  });
});
document.addEventListener('click', (e) => {
  const close = e.target.closest('[data-drawer-close], [data-modal-close]');
  if (close) closeDialog(close.closest('dialog'));
  const toggle = e.target.closest('[data-cart-toggle]');
  if (toggle) openCart(toggle);
});

// Cart drawer quantity buttons (event delegation survives fragment swaps).
document.addEventListener('click', async (e) => {
  const btn = e.target.closest('[data-cart-qty]');
  if (!btn) return;
  const line = btn.closest('[data-cart-key]');
  const content = btn.closest('[data-cart-content]');
  content?.setAttribute('aria-busy', 'true');
  const status = document.getElementById('cart-status');
  await setQuantity(line.dataset.cartKey, parseInt(btn.dataset.cartQty, 10));
  if (status) status.textContent = 'Order updated.';
  document.querySelector('#cart-drawer [data-cart-content] button, #cart-drawer [data-cart-content] a')?.focus();
});
const cartDrawer = document.getElementById('cart-drawer');
if (cartDrawer && !document.getElementById('cart-status')) {
  const s = document.createElement('p');
  s.id = 'cart-status';
  s.className = 'screen-reader-text';
  s.setAttribute('role', 'status');
  cartDrawer.append(s);
}

// Add-to-order forms outside the dish modal (single dish page, gift cards).
document.querySelectorAll('[data-add-form]').forEach((f) => wireAddForm(f));

// Magnetic "Book a table" buttons: fine pointers only, never under reduced motion.
if (!reducedMotion() && matchMedia('(hover: hover) and (pointer: fine)').matches) {
  document.querySelectorAll('[data-magnetic]').forEach((el) => {
    let raf = 0;
    el.addEventListener('pointermove', (e) => {
      const r = el.getBoundingClientRect();
      const x = (e.clientX - r.left - r.width / 2) / r.width;
      const y = (e.clientY - r.top - r.height / 2) / r.height;
      cancelAnimationFrame(raf);
      raf = requestAnimationFrame(() => { el.style.transform = `translate(${x * 10}px, ${y * 8}px)`; });
    });
    el.addEventListener('pointerleave', () => { cancelAnimationFrame(raf); el.style.transform = ''; });
  });
}

// Events enquiry form: Web3Forms when configured, otherwise the local demo endpoint.
document.querySelectorAll('[data-enquiry]').forEach((form) => {
  const status = form.querySelector('[data-enquiry-status]');
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!form.reportValidity()) return;
    const data = Object.fromEntries(new FormData(form).entries());
    data.botcheck = form.querySelector('[name="botcheck"]').checked ? '1' : '';
    status.textContent = 'Sending…';
    try {
      const res = await fetch(form.action, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(data) });
      const json = await res.json();
      status.textContent = res.ok && json.success !== false ? (json.message || 'Thank you, we will reply soon.') : (json.message || 'Please check the form.');
      if (res.ok) form.reset();
    } catch {
      status.textContent = 'Network error. Please try again.';
    }
  });
});

// Gift card preview and character counters.
const gc = document.querySelector('[data-giftcard]');
if (gc) {
  const amount = document.querySelector('[data-gc-preview-amount]');
  const to = document.querySelector('[data-gc-preview-to]');
  gc.addEventListener('input', () => {
    const a = gc.querySelector('[name="eo_gc_amount"]:checked');
    if (a) amount.textContent = `$${a.value}`;
    const name = gc.querySelector('[data-gc-recipient]').value.trim();
    to.textContent = name ? `For ${name}` : 'For someone special';
  });
}
document.querySelectorAll('[data-char-count]').forEach((hint) => {
  const field = document.querySelector(`[aria-describedby~="${hint.id}"]`);
  const max = parseInt(hint.dataset.charCount, 10);
  field?.addEventListener('input', () => { hint.textContent = `${max - field.value.length} characters left.`; });
});
document.querySelectorAll('[data-print]').forEach((b) => b.addEventListener('click', () => window.print()));

// Static export: booking and ordering live in the Playground version.
if (staticDemoUrl()) {
  const url = staticDemoUrl();
  document.querySelectorAll('a[href*="/reservations/"], a[href*="/checkout/"], a[href*="/cart/"], a[href*="/order-status/"], a[href*="/manage-reservation/"]').forEach((a) => { a.href = url; });
  // Forms need PHP: explain instead of failing. Capture phase runs before the forms' own handlers.
  document.addEventListener('submit', (e) => {
    const form = e.target;
    e.preventDefault();
    e.stopImmediatePropagation();
    let msg = form.querySelector('[data-static-msg]');
    if (!msg) {
      msg = document.createElement('p');
      msg.className = 'notice';
      msg.dataset.staticMsg = '';
      msg.setAttribute('role', 'status');
      const link = document.createElement('a');
      link.href = url;
      link.textContent = 'open the live WordPress demo';
      msg.append('This is the static preview, so ordering, gift cards and enquiries are switched off. To try them, ', link, '.');
      form.append(msg);
    }
    msg.querySelector('a').focus();
  }, true);
  document.querySelectorAll('[data-cart-toggle]').forEach((b) => b.setAttribute('hidden', ''));
}
