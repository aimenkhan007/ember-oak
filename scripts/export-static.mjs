// Static export of the public pages (fallback for Simply Static, see docs/REPORT.md).
// Crawls a running site (default: Playground on :9400), saves pages as /path/index.html, rewrites the
// origin to root-relative URLs and marks <html data-static-demo="..."> so the theme points ordering,
// booking and forms at the live Playground demo.
// Usage: node scripts/export-static.mjs [baseUrl] [outDir]
import { mkdirSync, writeFileSync, rmSync, cpSync, existsSync } from 'node:fs';
import path from 'node:path';

const base = (process.argv[2] || 'http://127.0.0.1:9400').replace(/\/$/, '');
const out = path.resolve(process.argv[3] || 'static-export');
const PLAYGROUND = 'https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/aimenkhan007/ember-oak/main/blueprint.json';
const theme = 'wordpress/wp-content/themes/ember-oak';

// Pages that need PHP (cart, checkout, bookings) stay in the Playground version.
const SKIP = /^\/(wp-admin|wp-login\.php|wp-json|xmlrpc\.php|feed|comments|cart|checkout|my-account|reservations|manage-reservation|order-status|gift-card-print|wp-content\/plugins\/woocommerce\/.*\.php)(\/|$)|\/feed\/?$|[?&](add-to-cart|replytocom|s)=/;

const origin = new URL(base).origin;
const escapedOrigin = origin.replace(/\//g, '\\/');
const pages = new Set(['/', '/menu/', '/order/', '/gift-cards/', '/events/', '/about/', '/contact/', '/pattern-library/']);
const assets = new Set();
const done = new Set();
const stats = { pages: 0, assets: 0, skipped: 0, errors: [] };

rmSync(out, { recursive: true, force: true });
mkdirSync(out, { recursive: true });

function collect(html, fromCss = false) {
  const found = [];
  if (fromCss) {
    for (const m of html.matchAll(/url\(\s*['"]?([^'")]+)['"]?\s*\)/g)) found.push(m[1]);
  } else {
    for (const m of html.matchAll(/\s(?:href|src|poster|data-full)=["']([^"']+)["']/g)) found.push(m[1]);
    for (const m of html.matchAll(/\ssrcset=["']([^"']+)["']/g)) m[1].split(',').forEach((c) => found.push(c.trim().split(/\s+/)[0]));
    for (const m of html.matchAll(/url\(\s*['"]?([^'")]+)['"]?\s*\)/g)) found.push(m[1]);
  }
  return found;
}

// Hosting under a subpath (GitHub Pages project site): STATIC_BASE_PATH=/ember-oak.
const BASE_PATH = (process.env.STATIC_BASE_PATH || '').replace(/\/$/, '');
// Canonical, og:url and sitemap need absolute URLs: set STATIC_SITE_URL to the host the export is deployed to.
const SITE = (process.env.STATIC_SITE_URL || '').replace(/\/$/, '');
function rewrite(text) {
  if (SITE) {
    text = text.replace(new RegExp(`(<link rel="canonical" href="|<meta property="og:(?:url|image)" content="|<meta name="twitter:image" content=")${origin.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}`, 'g'), `$1${SITE}`);
  }
  return text.split(origin).join(BASE_PATH).split(escapedOrigin).join(BASE_PATH.replace(/\//g, '\\/'));
}

function queue(raw, from) {
  if (!raw || raw.startsWith('data:') || raw.startsWith('#') || raw.startsWith('mailto:') || raw.startsWith('tel:')) return;
  let url;
  try { url = new URL(raw, from); } catch { return; }
  if (url.origin !== origin) return;
  const p = url.pathname + (url.search || '');
  if (SKIP.test(p)) { stats.skipped++; return; }
  if (url.search) return; // Query-string pages are dynamic.
  const ext = path.extname(url.pathname);
  if (!ext || ext === '.html') pages.add(url.pathname.endsWith('/') ? url.pathname : url.pathname + '/');
  else if (!url.pathname.includes('/themes/ember-oak/dist/') && !url.pathname.includes('/themes/ember-oak/assets/')) assets.add(url.pathname);
}

async function savePage(p) {
  const res = await fetch(base + p, { redirect: 'manual' });
  if (res.status >= 300 && res.status < 400) {
    const to = res.headers.get('location');
    if (to) queue(to, base + p);
    return;
  }
  if (!res.ok) { stats.errors.push(`${res.status} ${p}`); return; }
  let html = await res.text();
  collect(html).forEach((u) => queue(u, base + p));
  html = rewrite(html)
    .replace(/<html\b/, `<html data-static-demo="${PLAYGROUND}"`)
    .replace(/<link rel=["'](?:https:\/\/api\.w\.org\/|EditURI|alternate)["'][^>]*>\s*/g, '')
    .replace(new RegExp(`<link rel=["']dns-prefetch["'] href=["']//${new URL(base).hostname}["'][^>]*>\\s*`, 'g'), '');
  const file = path.join(out, p, 'index.html');
  mkdirSync(path.dirname(file), { recursive: true });
  writeFileSync(file, html);
  stats.pages++;
}

async function saveAsset(p) {
  const res = await fetch(base + p);
  if (!res.ok) { stats.errors.push(`${res.status} ${p}`); return; }
  const type = res.headers.get('content-type') || '';
  const file = path.join(out, p);
  mkdirSync(path.dirname(file), { recursive: true });
  if (/css|javascript|xml|text/.test(type)) {
    let text = await res.text();
    if (type.includes('css')) collect(text, true).forEach((u) => queue(u, base + p));
    writeFileSync(file, rewrite(text));
  } else {
    writeFileSync(file, Buffer.from(await res.arrayBuffer()));
  }
  stats.assets++;
}

// Dish pages come from the sitemap.
try {
  const sm = await (await fetch(`${base}/wp-sitemap-posts-eo_dish-1.xml`)).text();
  for (const m of sm.matchAll(/<loc>([^<]+)<\/loc>/g)) queue(m[1], base);
} catch { /* sitemap optional */ }

while (true) {
  const nextPage = [...pages].find((p) => !done.has(p));
  const nextAsset = [...assets].find((p) => !done.has(p));
  const next = nextPage || nextAsset;
  if (!next) break;
  done.add(next);
  try {
    await (nextPage ? savePage(next) : saveAsset(next));
  } catch (e) {
    stats.errors.push(`${e.message} ${next}`);
  }
}

// Theme build output and media, copied whole (dynamic chunks and the video are not linked in HTML).
for (const dir of ['dist', 'assets/img', 'assets/video', 'assets/fonts']) {
  const src = path.join(theme, dir);
  if (existsSync(src)) cpSync(src, path.join(out, 'wp-content/themes/ember-oak', dir), { recursive: true });
}

// 404 page and robots.txt.
const nf = await fetch(`${base}/this-page-does-not-exist-eo/`);
writeFileSync(path.join(out, '404.html'), rewrite(await nf.text()).replace(/<html\b/, `<html data-static-demo="${PLAYGROUND}"`).replace(new RegExp(`<link rel=["']dns-prefetch["'] href=["']//${new URL(base).hostname}["'][^>]*>\\s*`, 'g'), ''));
writeFileSync(path.join(out, 'robots.txt'), 'User-agent: *\nAllow: /\n');

console.log(`Static export: ${stats.pages} pages, ${stats.assets} crawled assets (+ theme dist and media), ${stats.skipped} dynamic links left to Playground.`);
if (stats.errors.length) console.log('Errors:\n  ' + stats.errors.join('\n  '));
writeFileSync(path.join(out, 'export-report.json'), JSON.stringify(stats, null, 2));
