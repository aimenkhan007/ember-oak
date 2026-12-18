// Runtime data printed by the theme as JSON, plus motion and data-saving preferences.
let data;
export function eo() {
  if (!data) {
    const el = document.getElementById('eo-data');
    data = el ? JSON.parse(el.textContent) : {};
  }
  return data;
}

const rmQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
export const reducedMotion = () => rmQuery.matches;
export const onReducedMotionChange = (fn) => rmQuery.addEventListener('change', () => fn(rmQuery.matches));

export function saveData() {
  const c = navigator.connection;
  return !!(c && (c.saveData || /(^|-)2g|3g/.test(c.effectiveType || '')));
}

// A static export points ordering and booking at the Playground demo.
export const staticDemoUrl = () => document.documentElement.dataset.staticDemo || '';
