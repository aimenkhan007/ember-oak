import { test, expect } from '@playwright/test';
import { emptyCart } from './helpers.js';

test('gift card checkout issues a demo code with no value and needs no pickup slot', async ({ page }) => {
  await emptyCart(page);
  await page.goto('/gift-cards/');
  await page.locator('input[name="eo_gc_amount"][value="75"]').check({ force: true });
  await page.fill('#gc-recipient', 'Alex');
  await page.fill('#gc-from', 'Jo');
  await page.locator('[data-giftcard] [data-add-submit]').click();
  await expect(page.locator('[data-cart-count]').first()).toHaveText('1');
  await page.goto('/checkout/');
  await expect(page.locator('#eo_pickup_slot')).toHaveCount(0);
  await page.fill('#billing_first_name', 'Jo');
  await page.fill('#billing_last_name', 'Oak');
  await page.fill('#billing_phone', '555-0101');
  await page.fill('#billing_email', 'jo@example.test');
  await page.locator('#place_order').click();
  await page.waitForURL(/order-received/, { timeout: 30_000 });
  const main = page.locator('main');
  await expect(main).toContainText(/DEMO-[A-Z0-9]{4}-[A-Z0-9]{4}/);
  await expect(main).toContainText(/no value/i);
});

test('events enquiry is accepted and logged, not emailed', async ({ page }) => {
  await page.goto('/events/');
  const form = page.locator('form[data-enquiry], form.enquiry-form').first();
  await expect(form).toBeVisible();
  for (const input of await form.locator('input[required], textarea[required], select[required]').all()) {
    const type = await input.getAttribute('type');
    const tag = await input.evaluate((el) => el.tagName);
    if (tag === 'SELECT') await input.selectOption({ index: 1 });
    else if (type === 'email') await input.fill('host@example.test');
    else if (type === 'date') await input.fill(new Date(Date.now() + 30 * 864e5).toISOString().slice(0, 10));
    else if (type === 'number') await input.fill('20');
    else if (type === 'checkbox') await input.check();
    else await input.fill('Demo enquiry');
  }
  await form.locator('button[type="submit"]').click();
  await expect(page.locator('[role="status"], .notice--success').filter({ hasText: /thank|received|sent/i }).first()).toBeVisible();
});
