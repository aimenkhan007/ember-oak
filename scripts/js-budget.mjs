// JS budget: gzip size of every script the home page can load (entry modules plus all static and
// dynamic imports they reach). Budget from the build guide: under 150 KB gzipped.
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { gzipSync } from 'node:zlib';
import path from 'node:path';

const dist = path.resolve('wordpress/wp-content/themes/ember-oak/dist');
const BUDGET = 150 * 1024;
const pages = { home: ['main.js', 'home.js'], menu: ['main.js', 'menu.js'], other: ['main.js'] };

function walk(file, seen, dynamicOnly) {
  if (seen.has(file)) return;
  seen.set(file, dynamicOnly);
  const src = readFileSync(path.join(dist, file), 'utf8');
  const dir = path.dirname(file);
  for (const m of src.matchAll(/(?:import\s*\(\s*|from\s*|import\s*)["'`](\.{1,2}\/[^"'`]+\.js)["'`]/g)) {
    const isDynamic = m[0].startsWith('import(') || /^import\s*\(/.test(m[0]);
    walk(path.normalize(path.join(dir, m[1])), seen, dynamicOnly || isDynamic);
  }
}

const out = {};
let failed = false;
for (const [page, entries] of Object.entries(pages)) {
  const seen = new Map();
  entries.forEach((e) => walk(e, seen, false));
  let initial = 0, total = 0;
  const files = [];
  for (const [f, dyn] of seen) {
    const gz = gzipSync(readFileSync(path.join(dist, f)), { level: 9 }).length;
    total += gz;
    if (!dyn) initial += gz;
    files.push({ file: f, gzip: gz, loadedLater: dyn });
  }
  out[page] = { initialGzip: initial, totalGzip: total, files };
  console.log(`${page.padEnd(6)} initial ${(initial / 1024).toFixed(1)} KB gz · everything it can load ${(total / 1024).toFixed(1)} KB gz`);
  if (page === 'home' && total > BUDGET) failed = true;
}
mkdirSync('docs', { recursive: true });
writeFileSync('docs/js-budget.json', JSON.stringify(out, null, 2) + '\n');
console.log(failed ? 'FAIL: home JS over 150 KB gzipped' : 'OK: home JS under 150 KB gzipped (worst case, all effects loaded)');
process.exit(failed ? 1 : 0);
