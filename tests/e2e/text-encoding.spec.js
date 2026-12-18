import { test, expect } from '@playwright/test';

// Fails if a double-encoded or broken ampersand reaches the page ("&amp;" shown as text, or "Ember &and Oak"
// from a visually hidden "and" glued to "&"). Uses text nodes (textContent), which is what copy-paste,
// reader mode, search snippets and unstyled pages show, plus title, alt and aria-label.
const PAGES = ['/', '/menu/', '/order/', '/reservations/', '/gift-cards/', '/events/', '/about/', '/contact/', '/pattern-library/', '/dish/cedar-smoked-salmon/', '/this-page-does-not-exist/'];
const BAD = /&amp;|&and\b|&#0?38;/i;

for (const path of PAGES) {
  test(`no encoded ampersands in visible text: ${path}`, async ({ page }) => {
    await page.goto(path);
    const found = await page.evaluate((src) => {
      const bad = new RegExp(src, 'i');
      const hits = [];
      const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, {
        acceptNode: (n) => (n.parentElement?.closest('script, style, template, noscript') ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT),
      });
      for (let n = walker.nextNode(); n; n = walker.nextNode()) if (bad.test(n.nodeValue)) hits.push(n.nodeValue.trim());
      // Joined text of each element catches glued fragments like "&" + "and".
      document.querySelectorAll('body *:not(script):not(style):not(template)').forEach((el) => {
        if (el.children.length && el.children.length < 8) {
          const t = el.textContent.replace(/\s+/g, ' ');
          if (bad.test(t) && t.length < 200) hits.push(t.trim());
        }
      });
      if (bad.test(document.title)) hits.push(`title: ${document.title}`);
      document.querySelectorAll('[alt], [aria-label], [title]').forEach((el) => {
        for (const a of ['alt', 'aria-label', 'title']) { const v = el.getAttribute(a); if (v && bad.test(v)) hits.push(`${a}: ${v}`); }
      });
      return [...new Set(hits)];
    }, BAD.source);
    expect(found, found.join('\n')).toEqual([]);
  });
}

// Alt text: dish photos and gallery images describe the photo; empty alt only for decorative images
// (inside aria-hidden containers: page hero, story stage, gift banner) and cart thumbnails next to the dish name.
for (const path of ['/', '/menu/', '/order/', '/dish/cedar-smoked-salmon/', '/about/']) {
  test(`images have alt text, empty only when decorative: ${path}`, async ({ page }) => {
    await page.goto(path);
    const problems = await page.evaluate(() => [...document.querySelectorAll('img')].flatMap((img) => {
      const alt = img.getAttribute('alt');
      if (img.closest('dialog:not([open])')) return []; // not rendered until opened
      if (img.closest('#wpadminbar')) return []; // WordPress core admin bar (logged-in visitors), not theme content
      const decorative = !!img.closest('[aria-hidden="true"], .cart-line__img');
      if (alt === null) return [`missing alt: ${img.currentSrc || img.src}`];
      if (!decorative && alt.trim().length < 8) return [`empty or too short alt on content image: ${img.src}`];
      if (/plated$|\.webp|^image|^photo/i.test(alt)) return [`placeholder-like alt "${alt}"`];
      return [];
    }));
    expect(problems, problems.join('\n')).toEqual([]);
    if (path === '/menu/') {
      const alts = await page.locator('.dish-card__media img').evaluateAll((imgs) => imgs.map((i) => i.alt));
      expect(alts.length).toBeGreaterThan(20);
      expect(new Set(alts).size).toBe(alts.length); // each dish photo described individually
    }
  });
}
