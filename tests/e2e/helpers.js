import { expect } from '@playwright/test';

/** First open reservation date at least `ahead` days out (skips closed days). */
export async function openDate(request, ahead = 20, party = 2) {
  for (let i = ahead; i < ahead + 10; i++) {
    const d = new Date(Date.now() + i * 864e5).toISOString().slice(0, 10);
    const res = await request.get(`/wp-json/eo/v1/availability?date=${d}&party=${party}`);
    const data = await res.json();
    if (data.open && data.slots.some((s) => s.available)) return { date: d, data };
  }
  throw new Error('No open date found');
}

export async function addDishFromMenu(page, nameRe = /Margherita/i) {
  await page.goto('/menu/');
  await page.getByRole('link', { name: nameRe }).first().click();
  const modal = page.locator('#dish-modal');
  await expect(modal).toBeVisible();
  return modal;
}

/** Empty the cart (needed when sessions share a logged-in cart, e.g. the public blueprint's auto-login). */
export async function emptyCart(page) {
  for (let i = 0; i < 30; i++) {
    await page.goto('/cart/');
    const remove = page.locator('a.remove').first();
    if (!(await remove.count())) return;
    await remove.click();
    await page.waitForLoadState('load');
  }
}
