// Native <dialog> helpers: open as modal, trap Tab, close on Escape/backdrop, return focus.
const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

export function focusables(root) {
  return [...root.querySelectorAll(FOCUSABLE)].filter((el) => el.offsetParent !== null || el === document.activeElement);
}

export function openDialog(dialog, { opener, focus } = {}) {
  if (!dialog || dialog.open) return;
  dialog._opener = opener || document.activeElement;
  dialog.showModal();
  document.documentElement.classList.add('has-dialog');
  const target = focus || focusables(dialog)[0];
  target?.focus();
  if (!dialog._wired) {
    dialog._wired = true;
    dialog.addEventListener('keydown', (e) => {
      if (e.key !== 'Tab') return;
      const items = focusables(dialog);
      if (!items.length) return;
      const first = items[0];
      const last = items[items.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    });
    dialog.addEventListener('click', (e) => { if (e.target === dialog) closeDialog(dialog); });
    dialog.addEventListener('close', () => {
      document.documentElement.classList.remove('has-dialog');
      dialog.dispatchEvent(new CustomEvent('eo:closed'));
      const back = dialog._opener;
      if (back && document.contains(back)) back.focus();
    });
  }
}

export function closeDialog(dialog) {
  if (dialog?.open) dialog.close();
}
