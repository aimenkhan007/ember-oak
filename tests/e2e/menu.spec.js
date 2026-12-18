import { test, expect } from '@playwright/test';
import { addDishFromMenu, emptyCart } from './helpers.js';

test.describe('Menu', () => {
  test('course tabs and dietary filters narrow the list', async ({ page }) => {
    await page.goto('/menu/');
    const cards = page.locator('[data-dish]');
    const total = await cards.count();
    expect(total).toBeGreaterThanOrEqual(20);

    const tab = page.locator('.course-tab:not([data-course="all"])').first();
    const course = await tab.getAttribute('data-course');
    await tab.click();
    await expect(tab).toHaveAttribute('aria-selected', 'true');
    const visible = page.locator('[data-dish]:visible');
    const n = await visible.count();
    expect(n).toBeGreaterThan(0);
    expect(n).toBeLessThan(total);
    for (const c of await visible.all()) await expect(c).toHaveAttribute('data-course', course);

    // Keyboard: arrow keys move between tabs.
    await tab.focus();
    await page.keyboard.press('ArrowRight');
    await expect(page.locator('.course-tab[aria-selected="true"]')).not.toHaveAttribute('data-course', course);

    await page.locator('.course-tab[data-course="all"]').click();
    const diet = page.locator('[data-diet-filter], input[name="diet"], input[data-diet]').first();
    await diet.check();
    const value = await diet.getAttribute('value');
    const dv = page.locator('[data-dish]:visible');
    expect(await dv.count()).toBeLessThan(total);
    for (const c of await dv.all()) expect((await c.getAttribute('data-diet')).split(' ')).toContain(value);
    await page.locator('[data-filters-clear]:visible').first().click();
    await expect(page.locator('[data-dish]:visible')).toHaveCount(total);
  });

  test('dish modal traps focus, closes on Escape and returns focus', async ({ page }) => {
    await page.goto('/menu/');
    const trigger = page.locator('[data-dish-open]').first();
    await trigger.focus();
    await page.keyboard.press('Enter');
    const modal = page.locator('#dish-modal');
    await expect(modal).toBeVisible();
    for (let i = 0; i < 25; i++) {
      await page.keyboard.press('Tab');
      const inside = await page.evaluate(() => !!document.activeElement?.closest('#dish-modal'));
      expect(inside, `focus escaped the modal after ${i + 1} Tab presses`).toBe(true);
    }
    await page.keyboard.press('Shift+Tab');
    expect(await page.evaluate(() => !!document.activeElement?.closest('#dish-modal'))).toBe(true);
    await page.keyboard.press('Escape');
    await expect(modal).toBeHidden();
    await expect(trigger).toBeFocused();
  });

  test('add a dish with modifiers to the cart', async ({ page }) => {
    await emptyCart(page);
    const modal = await addDishFromMenu(page);
    const base = await modal.locator('[data-add-form]').getAttribute('data-base-price');
    const addon = modal.locator('input[name="eo_addons[]"]').first();
    const addonPrice = await addon.getAttribute('data-price');
    await addon.check();
    const spice = modal.locator('input[name="eo_spice"]').last();
    if (await spice.count()) await spice.check();
    const sum = Number(base) + Number(addonPrice);
    const expected = Number.isInteger(sum) ? `$${sum}` : `$${sum.toFixed(2)}`;
    await expect(modal.locator('[data-form-total]')).toContainText(expected);
    await modal.locator('[data-add-submit]').click();
    await expect(page.locator('[data-cart-count]').first()).toHaveText('1');
    const drawer = page.locator('#cart-drawer');
    await expect(drawer).toBeVisible();
    await expect(drawer).toContainText(/Margherita/i);
    await expect(drawer).toContainText(expected);

    // The server priced the add-on too: the cart page shows the same line total.
    await page.goto('/cart/');
    await expect(page.locator('main')).toContainText(sum.toFixed(2));
  });
});
