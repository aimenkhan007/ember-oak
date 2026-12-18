/* Ember & Oak reservations: live availability, keyboard-friendly time radios, REST booking, cancel by token.
   Progressive enhancement: without JS the form posts to admin-post.php and still works. */
(() => {
  'use strict';

  const t12 = (s) => s;
  const qs = (el, s) => el.querySelector(s);

  function setFieldErrors(form, fields) {
    form.querySelectorAll('[data-field-error]').forEach((p) => {
      const name = p.dataset.fieldError;
      const msg = (fields && fields[name]) || '';
      p.textContent = msg;
      const input = form.querySelector(`[name="${name}"]`);
      if (input) {
        input.setAttribute('aria-invalid', msg ? 'true' : 'false');
        input.closest('.field')?.classList.toggle('field--error', !!msg);
      }
    });
  }

  function initForm(form) {
    const rest = form.dataset.rest;
    // Both nonces: WordPress drops cookie auth on REST calls without X-WP-Nonce, and the eo_reserve nonce
    // was made for the logged-in user, so logged-in visitors would otherwise get a 403.
    const nonce = form.dataset.nonce;
    const date = qs(form, '[data-res-date]');
    const party = qs(form, '[data-res-party]');
    const slots = qs(form, '[data-res-slots]');
    const status = qs(form, '[data-res-slots-status]');
    const error = qs(form, '[data-res-error]');
    const submit = qs(form, '[data-res-submit]');
    let controller;

    async function load() {
      controller?.abort();
      controller = new AbortController();
      status.textContent = 'Checking availability…';
      slots.setAttribute('aria-busy', 'true');
      try {
        const res = await fetch(`${rest}availability?date=${encodeURIComponent(date.value)}&party=${encodeURIComponent(party.value)}`, { signal: controller.signal, headers: { Accept: 'application/json' } });
        const data = await res.json();
        render(data);
      } catch (e) {
        if (e.name !== 'AbortError') status.textContent = 'Could not load times. Please try again.';
      } finally {
        slots.removeAttribute('aria-busy');
      }
    }

    function render(data) {
      const previous = form.querySelector('input[name="time"]:checked')?.value;
      slots.replaceChildren();
      const list = data.slots || [];
      list.forEach((s, i) => {
        const id = `res-time-${i}`;
        const label = document.createElement('label');
        label.className = 'slot' + (s.available ? '' : ' slot--full');
        label.htmlFor = id;
        const input = document.createElement('input');
        input.type = 'radio';
        input.name = 'time';
        input.id = id;
        input.value = s.time;
        input.required = true;
        input.disabled = !s.available;
        if (s.available && s.time === previous) input.checked = true;
        const span = document.createElement('span');
        span.textContent = t12(s.label);
        label.append(input, span);
        if (!s.available) {
          const sr = document.createElement('span');
          sr.className = 'screen-reader-text';
          sr.textContent = ' (unavailable)';
          label.append(sr);
        }
        slots.append(label);
      });
      const open = list.filter((s) => s.available).length;
      status.textContent = data.message || `${open} time${open === 1 ? '' : 's'} available for ${data.party} on this date.`;
      submit.disabled = open === 0;
    }

    date.addEventListener('change', load);
    party.addEventListener('change', load);
    load();

    form.addEventListener('submit', async (ev) => {
      ev.preventDefault();
      error.hidden = true;
      setFieldErrors(form, {});
      if (!form.querySelector('input[name="time"]:checked')) {
        setFieldErrors(form, { time: 'Please choose a time.' });
        slots.querySelector('input:not(:disabled)')?.focus();
        return;
      }
      if (!form.reportValidity()) return;
      const body = Object.fromEntries(new FormData(form).entries());
      delete body.action;
      delete body._eo_nonce;
      submit.disabled = true;
      submit.setAttribute('aria-busy', 'true');
      try {
        const res = await fetch(`${rest}reservations`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-EO-Nonce': nonce, 'X-WP-Nonce': form.dataset.wpNonce, Accept: 'application/json' },
          body: JSON.stringify(body),
        });
        const data = await res.json();
        if (res.ok) {
          window.location.assign(data.confirm_url);
          return;
        }
        error.textContent = data.message || 'Something went wrong.';
        error.hidden = false;
        setFieldErrors(form, data.data && data.data.fields);
        error.focus?.();
        if (res.status === 409) load(); // The time was just taken: refresh the list.
      } catch {
        error.textContent = 'Network error. Please try again.';
        error.hidden = false;
      } finally {
        submit.disabled = false;
        submit.removeAttribute('aria-busy');
      }
    });
    error.tabIndex = -1;
  }

  function initManage(box) {
    const confirm = qs(box, '[data-res-confirm]');
    if (confirm) confirm.focus();
    const copy = qs(box, '[data-res-copy]');
    const link = qs(box, '[data-res-link]');
    const msg = qs(box, '[data-res-msg]');
    copy?.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(link.value);
        msg.textContent = 'Link copied.';
      } catch {
        link.select();
        msg.textContent = 'Select the link and copy it.';
      }
    });
    const cancel = qs(box, '[data-res-cancel]');
    cancel?.addEventListener('submit', async (ev) => {
      ev.preventDefault();
      if (!window.confirm('Cancel this reservation?')) return;
      const res = await fetch(`${box.dataset.rest}reservations/${box.dataset.token}/cancel`, {
        method: 'POST',
        headers: { 'X-EO-Nonce': box.dataset.nonce, 'X-WP-Nonce': box.dataset.wpNonce, Accept: 'application/json' },
      });
      const data = await res.json();
      if (res.ok) {
        qs(box, '[data-res-status]').textContent = 'Cancelled';
        cancel.remove();
        confirm?.remove();
        msg.textContent = 'Your reservation has been cancelled.';
      } else {
        msg.textContent = data.message || 'Could not cancel.';
      }
    });
  }

  document.querySelectorAll('[data-res-form]').forEach(initForm);
  document.querySelectorAll('[data-res-manage]').forEach(initManage);
})();
