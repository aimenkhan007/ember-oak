import { test, expect } from '@playwright/test';
import { openDate } from './helpers.js';

async function fillGuest(page, name = 'Sam Ember') {
  await page.fill('#res-name', name);
  await page.fill('#res-email', 'sam@example.test');
  await page.fill('#res-phone', '555-0142');
}

test.describe('Reservations', () => {
  test('books a table and lands on the confirmation page', async ({ page, request }) => {
    const { date } = await openDate(request, 15);
    await page.goto('/reservations/');
    await page.fill('#res-date', date);
    await page.locator('#res-date').dispatchEvent('change');
    await page.selectOption('#res-party', '2');
    const radio = page.locator('[data-res-slots] input[name="time"]:not(:disabled)').first();
    await radio.check();
    await fillGuest(page);
    await page.locator('[data-res-submit]').click();
    await page.waitForURL(/manage-reservation\/\?token=/);
    await expect(page.locator('[data-res-confirm]')).toBeVisible();
    await expect(page.locator('[data-res-status]')).toContainText(/confirmed/i);
  });

  test('the last seat goes to one guest and the second booking is refused', async ({ request, page }) => {
    const { date, data } = await openDate(request, 22, 8);
    const time = data.slots.find((s) => s.available).time;
    await page.goto('/reservations/');
    const nonce = await page.locator('[data-res-form]').getAttribute('data-nonce');
    const wpNonce = await page.locator('[data-res-form]').getAttribute('data-wp-nonce');
    const book = (name) => page.request.post('/wp-json/eo/v1/reservations', {
      headers: { 'X-EO-Nonce': nonce, 'X-WP-Nonce': wpNonce },
      data: { date, time, party: 8, name, email: 'g@example.test', phone: '555-0100' },
    });
    // Capacity is 40: fill 32 seats, leaving room for exactly one party of 8.
    for (let i = 0; i < 4; i++) expect((await book(`Filler ${i}`)).status()).toBe(201);
    const [a, b] = await Promise.all([book('Guest A'), book('Guest B')]);
    const codes = [a.status(), b.status()].sort();
    expect(codes).toEqual([201, 409]);
    const after = await (await request.get(`/wp-json/eo/v1/availability?date=${date}&party=8`)).json();
    expect(after.slots.find((s) => s.time === time).available).toBe(false);
  });

  test('cancels a booking by token', async ({ page, request }) => {
    const { date } = await openDate(request, 30);
    await page.goto('/reservations/');
    await page.fill('#res-date', date);
    await page.locator('#res-date').dispatchEvent('change');
    await page.locator('[data-res-slots] input[name="time"]:not(:disabled)').last().check();
    await fillGuest(page, 'Cancel Me');
    await page.locator('[data-res-submit]').click();
    await page.waitForURL(/token=/);
    page.once('dialog', (d) => d.accept());
    await page.locator('[data-res-cancel] button[type="submit"]').click();
    await expect(page.locator('[data-res-status]')).toContainText(/cancel/i);
    const token = new URL(page.url()).searchParams.get('token');
    await page.goto(`/manage-reservation/?token=${token}`);
    await expect(page.locator('[data-res-status]')).toContainText(/cancel/i);
  });
});
