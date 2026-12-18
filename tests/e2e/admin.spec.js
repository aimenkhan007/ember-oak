import { test, expect } from '@playwright/test';

test('admin: day view, CSV export and email log', async ({ page }) => {
  await page.goto('/wp-login.php');
  await page.fill('#user_login', 'admin');
  await page.fill('#user_pass', 'password');
  await page.click('#wp-submit');
  await page.waitForURL(/wp-admin/);

  // A booking made through the public API shows up in the day view and writes to the email log.
  await page.goto('/wp-admin/admin.php?page=eo-reservations');
  await expect(page.locator('#wpbody')).toContainText(/Day view|Reservations/);
  await expect(page.locator('body')).not.toContainText(/Fatal error|Warning:/);

  const [download] = await Promise.all([
    page.waitForEvent('download'),
    page.getByRole('link', { name: /Export all upcoming/ }).click(),
  ]);
  const csv = await (await download.createReadStream()).toArray();
  const text = Buffer.concat(csv).toString('utf8');
  expect(text.split('\n')[0]).toMatch(/date/i);
  expect(text.split('\n').length).toBeGreaterThan(2);

  await page.goto('/wp-admin/admin.php?page=eo-res-email-log');
  await expect(page.locator('#wpbody')).toContainText(/Email log/);
  await expect(page.locator('#wpbody table')).toContainText(/reservation|enquiry|Ember/i);

  await page.goto('/wp-admin/admin.php?page=eo-res-settings');
  await expect(page.locator('input[name="capacity"], input[name*="capacity"]').first()).toHaveValue('40');
});
