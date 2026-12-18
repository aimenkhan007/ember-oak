// Lighthouse (mobile + desktop) for home, menu and reservations.
// Usage: node scripts/lighthouse.mjs [baseUrl] [label]   e.g. http://127.0.0.1:9400 playground
import lighthouse from 'lighthouse';
import desktopConfig from 'lighthouse/core/config/desktop-config.js';
import * as chromeLauncher from 'chrome-launcher';
import { mkdirSync, writeFileSync } from 'node:fs';

const base = (process.argv[2] || 'http://127.0.0.1:9400').replace(/\/$/, '');
const label = process.argv[3] || 'playground';
const paths = { home: '/', menu: '/menu/', reservations: '/reservations/' };
const runs = Number(process.env.LH_RUNS || 1);
const outDir = `docs/lighthouse/${label}`;
mkdirSync(outDir, { recursive: true });

const chrome = await chromeLauncher.launch({ chromeFlags: ['--headless=new', '--no-sandbox'] });
const rows = [];
try {
  for (const [name, p] of Object.entries(paths)) {
    const probe = await fetch(base + p, { method: 'GET' });
    if (!probe.ok) { console.log(`${name.padEnd(13)} skipped: ${probe.status} (not part of this version)`); rows.push({ page: name, skipped: probe.status }); continue; }
    for (const formFactor of ['mobile', 'desktop']) {
      const results = [];
      for (let i = 0; i < runs; i++) {
        const config = formFactor === 'desktop' ? desktopConfig : undefined;
        const r = await lighthouse(base + p, { port: chrome.port, output: 'json', logLevel: 'error' }, config);
        results.push(r.lhr);
      }
      // Median run by performance score.
      results.sort((a, b) => a.categories.performance.score - b.categories.performance.score);
      const lhr = results[Math.floor(results.length / 2)];
      const score = (k) => Math.round(lhr.categories[k].score * 100);
      const a = lhr.audits;
      const row = {
        page: name, formFactor,
        performance: score('performance'), accessibility: score('accessibility'),
        bestPractices: score('best-practices'), seo: score('seo'),
        lcp: a['largest-contentful-paint'].displayValue, cls: a['cumulative-layout-shift'].displayValue,
        tbt: a['total-blocking-time'].displayValue, fcp: a['first-contentful-paint'].displayValue,
        ttfb: a['server-response-time']?.displayValue || '',
        failing: Object.values(a).filter((x) => x.score !== null && x.score < 0.9 && x.scoreDisplayMode !== 'informative' && x.scoreDisplayMode !== 'notApplicable' && x.scoreDisplayMode !== 'manual').map((x) => x.id),
        lighthouseVersion: lhr.lighthouseVersion, fetchTime: lhr.fetchTime, runs,
      };
      rows.push(row);
      writeFileSync(`${outDir}/${name}-${formFactor}.json`, JSON.stringify(lhr));
      console.log(`${name.padEnd(13)} ${formFactor.padEnd(8)} P${row.performance} A${row.accessibility} BP${row.bestPractices} SEO${row.seo}  LCP ${row.lcp}  CLS ${row.cls}  TBT ${row.tbt}  TTFB ${row.ttfb}`);
      if (row.failing.length) console.log('   below 0.9:', row.failing.join(', '));
    }
  }
} finally {
  await chrome.kill();
}
writeFileSync(`${outDir}/summary.json`, JSON.stringify(rows, null, 2) + '\n');
