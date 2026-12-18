// Tries a Simply Static export inside Playground (run playground/serve.mjs with
// BLUEPRINT=playground/blueprint.simply-static.json PORT=9401 first). Logs what happens; see docs/REPORT.md.
import { chromium } from '@playwright/test';
import { writeFileSync } from 'node:fs';

const base = process.argv[2] || 'http://127.0.0.1:9401';
const browser = await chromium.launch();
const page = await browser.newPage();
const log = [];
const note = (m) => { console.log(m); log.push(m); };
try {
  await page.goto(`${base}/wp-login.php`);
  await page.fill('#user_login', 'admin');
  await page.fill('#user_pass', 'password');
  await page.click('#wp-submit');
  await page.waitForURL(/wp-admin/);
  await page.goto(`${base}/wp-admin/admin.php?page=simply-static-generate`);
  const nonce = await page.evaluate(() => window.wpApiSettings?.nonce);
  const api = async (path, method = 'GET', body) => page.evaluate(async ({ url, method, nonce, body }) => {
    const r = await fetch(url, { method, headers: { 'X-WP-Nonce': nonce, 'Content-Type': 'application/json' }, body: body ? JSON.stringify(body) : undefined });
    let j; try { j = await r.json(); if (typeof j === 'string') j = JSON.parse(j); } catch { j = null; }
    return { status: r.status, json: j };
  }, { url: `${base}/wp-json/simplystatic/v1/${path}`, method, nonce, body });

  const status = await api('system-status');
  note('system-status: ' + JSON.stringify(status.json).slice(0, 1500));
  const already = await api('is-running');
  const start = already.json?.running ? { skipped: 'already running' } : await api('start-export', 'POST', { type: 'export' });
  note('start-export: ' + JSON.stringify(start));
  const t0 = Date.now();
  let running = true;
  while (running && Date.now() - t0 < 8 * 60_000) {
    await page.waitForTimeout(10_000);
    const r = await api('is-running');
    running = !!(r.json && r.json.running);
    const act = await api('activity-log');
    note(`t+${Math.round((Date.now() - t0) / 1000)}s running=${JSON.stringify(r.json)} activity=${JSON.stringify(Object.values(act.json?.data || {}).slice(-2))}`);
    // Simply Static moves on through WP-Cron / async loopback requests; visiting a page nudges WP-Cron.
    await page.request.get(`${base}/wp-cron.php?doing_wp_cron`).catch(() => {});
  }
  const latest = await api('exports/latest');
  note('exports/latest: ' + JSON.stringify(latest.json).slice(0, 1500));
  const exportLog = await api('export-log');
  note('export-log: ' + JSON.stringify(exportLog.json).slice(0, 1500));
} catch (e) {
  note('error: ' + e.message);
} finally {
  writeFileSync('docs/simply-static-trial.log', log.join('\n') + '\n');
  await browser.close();
}
