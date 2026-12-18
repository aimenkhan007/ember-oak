import { test, expect } from '@playwright/test';
import { addDishFromMenu, emptyCart } from './helpers.js';

async function fillBilling(page) {
  await page.fill('#billing_first_name', 'Robin');
  await page.fill('#billing_last_name', 'Ash');
  await page.fill('#billing_phone', '555-0100');
  await page.fill('#billing_email', 'robin@example.test');
}

test.describe('Pickup checkout', () => {
  test('places a Pay at pickup order with no card fields', async ({ page }) => {
    await emptyCart(page);
    const modal = await addDishFromMenu(page);
    await modal.locator('[data-add-submit]').click();
    await expect(page.locator('[data-cart-count]').first()).toHaveText('1');
    await page.goto('/checkout/');
    await expect(page.locator('input[autocomplete^="cc-"], input[name*="card"]')).toHaveCount(0);
    await expect(page.locator('main')).toContainText('Demo only, no payment taken');
    await fillBilling(page);
    const slot = page.locator('#eo_pickup_slot');
    const first = slot.locator('option:not([disabled]):not([value=""])').first();
    await slot.selectOption(await first.getAttribute('value'));
    await page.locator('#place_order').click();
    await page.waitForURL(/order-received/, { timeout: 30_000 });
    await expect(page.locator('main')).toContainText(/pickup/i);
  });

  test('a full pickup slot is refused on the server', async ({ page, request }) => {
    const probe = await request.get('/wp-json/eo/v1/test/pickup-slots');
    test.skip(!probe.ok(), 'needs test mode (eo_test_mode=1), which only the local blueprint turns on');
    await emptyCart(page);
    const modal = await addDishFromMenu(page);
    await modal.locator('[data-add-submit]').click();
    await expect(page.locator('[data-cart-count]').first()).toHaveText('1');
    await page.goto('/checkout/');
    await fillBilling(page);
    const slot = page.locator('#eo_pickup_slot');
    // Choose the last open slot (least likely to be touched by other tests), then fill it behind the user's back.
    const value = await slot.locator('option:not([disabled]):not([value=""])').last().getAttribute('value');
    await slot.selectOption(value);
    const before = await (await request.get('/wp-json/eo/v1/test/pickup-slots')).json();
    const remaining = before.find((s) => s.value === value).remaining;
    const fill = await request.post('/wp-json/eo/v1/test/fill-pickup-slot', { data: { slot: value, count: remaining } });
    expect((await fill.json()).count).toBeGreaterThanOrEqual(8);

    await page.locator('#place_order').click();
    await expect(page.locator('.woocommerce-error, .woocommerce-NoticeGroup-checkout, [role="alert"]').first()).toContainText(/full|choose another/i);
    expect(page.url()).not.toMatch(/order-received/);

    // After reload the slot is no longer offered.
    await page.reload();
    const opt = page.locator(`#eo_pickup_slot option[value="${value}"]`);
    if (await opt.count()) await expect(opt).toBeDisabled();
  });
});
