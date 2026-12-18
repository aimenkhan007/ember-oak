// WooCommerce cart over ?wc-ajax= endpoints, no jQuery. Fragments replace the drawer and the count.
import { eo, staticDemoUrl } from './env.js';
import { openDialog } from './dialog.js';

function endpoint(name) {
  return (eo().ajaxUrl || '/?wc-ajax=%%endpoint%%').replace('%%endpoint%%', name);
}

export function applyFragments(fragments = {}) {
  for (const [selector, html] of Object.entries(fragments)) {
    if (selector === 'eo:nonce') { eo().cartNonce = html; continue; }
    document.querySelectorAll(selector).forEach((el) => { el.outerHTML = html; });
  }
  const count = document.querySelector('[data-cart-count]')?.textContent || '0';
  document.querySelectorAll('[data-cart-count-mirror]').forEach((el) => { el.textContent = count; });
  document.dispatchEvent(new CustomEvent('eo:cart-updated'));
}

export async function addToCart(formData) {
  if (staticDemoUrl()) { window.location.assign(staticDemoUrl()); return false; }
  formData.delete('add-to-cart'); // Otherwise WooCommerce's form handler would add the item a second time.
  const res = await fetch(endpoint('add_to_cart'), { method: 'POST', body: formData, credentials: 'same-origin' });
  const json = await res.json().catch(() => ({ error: true }));
  if (!res.ok || json.error) throw new Error('add_failed');
  applyFragments(json.fragments);
  return true;
}

export async function setQuantity(key, quantity) {
  const body = new FormData();
  body.set('key', key);
  body.set('quantity', String(quantity));
  body.set('nonce', eo().cartNonce || '');
  const res = await fetch(endpoint('eo_cart_update'), { method: 'POST', body, credentials: 'same-origin' });
  const json = await res.json();
  applyFragments(json.fragments);
}

export function openCart(opener) {
  if (staticDemoUrl()) { window.location.assign(staticDemoUrl()); return; }
  const drawer = document.getElementById('cart-drawer');
  if (!drawer) return;
  openDialog(drawer, { opener });
  document.querySelectorAll('[data-cart-toggle]').forEach((b) => b.setAttribute('aria-expanded', 'true'));
}

// Live price on dish and gift card forms.
export function formTotal(form) {
  const qty = Math.max(1, parseInt(form.querySelector('[name="quantity"]')?.value || '1', 10));
  const base = parseFloat(form.dataset.basePrice || '0');
  const extras = [...form.querySelectorAll('input[data-price]:checked')].reduce((sum, el) => sum + parseFloat(el.dataset.price), 0);
  return (base + extras) * qty;
}

export function money(n) {
  const sym = eo().currency || '$';
  return sym + (Number.isInteger(n) ? n.toFixed(0) : n.toFixed(2));
}

// Submit handler for every [data-add-form] (dish forms, gift card form).
export function wireAddForm(form, { onAdded } = {}) {
  if (form._wired) return;
  form._wired = true;
  const total = form.querySelector('[data-form-total]');
  const status = form.querySelector('[data-form-status]');
  const update = () => { if (total) total.textContent = money(formTotal(form)); };
  form.addEventListener('change', update);
  form.addEventListener('input', update);
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!form.reportValidity()) return;
    const btn = form.querySelector('[type="submit"]');
    btn?.setAttribute('aria-busy', 'true');
    if (status) status.textContent = 'Adding…';
    try {
      const ok = await addToCart(new FormData(form));
      if (!ok) return;
      if (status) status.textContent = 'Added to your order.';
      onAdded ? onAdded(form) : openCart(btn);
    } catch {
      if (status) status.textContent = 'Sorry, that could not be added. Please check the options and try again.';
    } finally {
      btn?.removeAttribute('aria-busy');
    }
  });
}
