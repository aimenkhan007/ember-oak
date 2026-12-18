// Checks for the static export (run: pnpm test:static after pnpm export:static).
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

test.use({ baseURL: process.env.STATIC_URL || 'http://127.0.0.1:9500' });

for (const p of ['/', '/menu/', '/order/', '/gift-cards/', '/events/', '/about/', '/contact/']) {
  test(`static ${p} renders with no console errors and shows the demo notice`, async ({ page }) => {
    const errors = [];
    page.on('console', (m) => { if (m.type() === 'error') errors.push(m.text()); });
    page.on('response', (r) => { if (r.status() >= 400) errors.push(`${r.status()} ${r.url()}`); });
    await page.goto(p);
    await expect(page.getByText('Demo restaurant, fictional brand').first()).toBeVisible();
    await page.waitForLoadState('networkidle');
    expect(errors).toEqual([]);
  });
}

test('static: menu filters and dish modal still work', async ({ page }) => {
  await page.goto('/menu/');
  const total = await page.locator('[data-dish]').count();
  await page.locator('.course-tab:not([data-course="all"])').first().click();
  expect(await page.locator('[data-dish]:visible').count()).toBeLessThan(total);
  await page.locator('[data-dish-open]:visible').first().click();
  await expect(page.locator('#dish-modal')).toBeVisible();
});

test('static: ordering explains itself and links to Playground', async ({ page }) => {
  await page.goto('/menu/');
  await page.locator('[data-dish-open]').first().click();
  await page.locator('#dish-modal [data-add-submit]').click();
  const msg = page.locator('#dish-modal [data-static-msg]');
  await expect(msg).toContainText('static preview');
  await expect(msg.locator('a')).toHaveAttribute('href', /playground\.wordpress\.net/);
  await expect(page.locator('a[href="/reservations/"]')).toHaveCount(0);
});

test('static: axe on home and menu', async ({ page }) => {
  await page.emulateMedia({ reducedMotion: 'reduce' });
  for (const p of ['/', '/menu/']) {
    await page.goto(p);
    const r = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze();
    expect(r.violations.map((v) => v.id)).toEqual([]);
  }
});

test('static: no encoded ampersands in text and the brand reads "Ember & Oak"', async ({ page }) => {
  for (const p of ['/', '/menu/', '/about/']) {
    await page.goto(p);
    const brand = await page.locator('.brand').first().evaluate((e) => e.textContent.replace(/\s+/g, ' ').trim());
    expect(brand).toBe('Ember & Oak');
    const bad = await page.evaluate(() => {
      const w = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, { acceptNode: (n) => (n.parentElement?.closest('script, style, template') ? 2 : 1) });
      const hits = [];
      for (let n = w.nextNode(); n; n = w.nextNode()) if (/&amp;|&and\b|&#0?38;/.test(n.nodeValue)) hits.push(n.nodeValue.trim());
      return hits;
    });
    expect(bad).toEqual([]);
  }
});
