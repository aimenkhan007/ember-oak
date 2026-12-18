import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { addDishFromMenu, emptyCart } from './helpers.js';

test.describe('Reduced motion', () => {
  test.use({ reducedMotion: 'reduce' });
  test('home has no video source and no particles', async ({ page }) => {
    const effects = [];
    page.on('request', (r) => { if (/chunks\/(embers|gsap|ScrollTrigger|lenis)-|\.mp4/.test(r.url())) effects.push(r.url()); });
    await page.goto('/');
    await page.waitForTimeout(4500); // past the idle timers that would load effects
    const video = page.locator('video');
    if (await video.count()) {
      expect(await video.evaluate((v) => v.currentSrc || v.querySelector('source[src]')?.src || '')).toBe('');
    }
    await expect(page.locator('canvas')).toHaveCount(0);
    expect(await page.evaluate(() => document.documentElement.classList.contains('lenis'))).toBe(false);
    expect(effects).toEqual([]);
  });
});

test.describe('Every page shows the demo notice', () => {
  for (const path of ['/', '/menu/', '/order/', '/reservations/', '/gift-cards/', '/events/', '/about/', '/contact/']) {
    test(path, async ({ page }) => {
      await page.goto(path);
      await expect(page.getByText('Demo restaurant, fictional brand').first()).toBeVisible();
      await expect(page.locator('footer')).toContainText('Independent demo inspired by restaurant and e-commerce sites I have built. Fictional restaurant and data.');
    });
  }
});

test.describe('axe', () => {
  const check = async (page) => {
    const r = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
    const summary = r.violations.map((v) => `${v.id} (${v.nodes.length}): ${v.nodes.slice(0, 3).map((n) => n.target.join(' ')).join(' | ')}`);
    expect(summary, summary.join('\n')).toEqual([]);
  };
  for (const path of ['/', '/menu/', '/reservations/']) {
    test(path, async ({ page }) => {
      await page.emulateMedia({ reducedMotion: 'reduce' });
      await page.goto(path);
      await page.waitForLoadState('networkidle');
      await check(page);
    });
  }
  test('/checkout/', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await emptyCart(page);
    const modal = await addDishFromMenu(page);
    await modal.locator('[data-add-submit]').click();
    await expect(page.locator('[data-cart-count]').first()).toHaveText('1');
    await page.goto('/checkout/');
    await page.waitForLoadState('networkidle');
    await check(page);
  });
});

test('with motion allowed the hero video loads a real MP4', async ({ page }) => {
  const mp4 = page.waitForResponse((r) => /hero-(720|1080)\.mp4/.test(r.url()), { timeout: 15_000 });
  await page.goto('/');
  const res = await mp4;
  expect([200, 206]).toContain(res.status());
  await expect(page.locator('[data-video-toggle]')).toBeVisible();
  const src = await page.locator('[data-hero-video]').evaluate((v) => v.currentSrc);
  expect(src).toMatch(/hero-(720|1080)\.mp4$/);
});
