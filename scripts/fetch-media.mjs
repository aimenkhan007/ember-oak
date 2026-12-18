#!/usr/bin/env node
/**
 * Media collection for Ember & Oak (Pixabay API only).
 *
 *   node scripts/fetch-media.mjs candidates [slotKey=query ...]   search + contact sheets
 *   node scripts/fetch-media.mjs download                         download picks + write credits
 *
 * Rules (docs/BUILD_GUIDE.md): only Pixabay/Pexels/Unsplash/Coverr, no faces, no logos, no text,
 * warm dark look, never an unclear licence. Originals stay in assets/originals (git-ignored).
 */
import fs from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import sharp from 'sharp';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const assets = path.join(root, 'assets');
const sheetsDir = path.join(assets, 'contact-sheets');
const thumbsDir = path.join(sheetsDir, 'thumbs');
const originals = path.join(assets, 'originals');
const LICENCE = 'Pixabay Content License (https://pixabay.com/service/license-summary/)';
const BLOCKED_TAGS = /\b(person|people|woman|women|man|men|girl|boy|child|children|kid|face|portrait|model|lady|couple|family|text|logo|brand|selfie|bride|groom)\b/i;
const PER_SLOT = 6;

async function loadKey() {
  if (process.env.PIXABAY_API_KEY) return process.env.PIXABAY_API_KEY;
  const env = await fs.readFile(path.join(root, '.env'), 'utf8').catch(() => '');
  const m = env.match(/^PIXABAY_API_KEY=(.+)$/m);
  if (!m) throw new Error('PIXABAY_API_KEY missing (env or .env)');
  return m[1].trim().replace(/^["']|["']$/g, '');
}

async function getJSON(url) {
  for (let attempt = 0; attempt < 3; attempt++) {
    const res = await fetch(url);
    if (res.status === 429) { await new Promise((r) => setTimeout(r, 5000)); continue; }
    if (!res.ok) throw new Error(`HTTP ${res.status} for ${url.replace(/key=[^&]+/, 'key=***')}`);
    return res.json();
  }
  throw new Error('rate limited');
}

async function download(url, file) {
  const u = new URL(url);
  if (!/(^|\.)pixabay\.com$/.test(u.hostname)) throw new Error(`refusing non-Pixabay host ${u.hostname}`);
  const res = await fetch(url);
  if (!res.ok) throw new Error(`HTTP ${res.status} downloading ${url}`);
  await fs.writeFile(file, Buffer.from(await res.arrayBuffer()));
}

async function searchImages(key, slot) {
  const orientation = slot.kind === 'square' ? 'all' : 'horizontal';
  const url = `https://pixabay.com/api/?key=${key}&q=${encodeURIComponent(slot.q)}&image_type=photo&safesearch=true&per_page=60&orientation=${orientation}`;
  const data = await getJSON(url);
  return data.hits
    .filter((h) => !BLOCKED_TAGS.test(h.tags))
    .filter((h) => h.imageWidth >= 1280)
    .slice(0, PER_SLOT)
    .map((h) => ({
      id: h.id, pageURL: h.pageURL, tags: h.tags, user: h.user, userId: h.user_id,
      preview: h.webformatURL, large: h.largeImageURL, width: h.imageWidth, height: h.imageHeight,
    }));
}

async function searchVideos(key, q) {
  const url = `https://pixabay.com/api/videos/?key=${key}&q=${encodeURIComponent(q)}&safesearch=true&per_page=40`;
  const data = await getJSON(url);
  return data.hits
    .filter((h) => !BLOCKED_TAGS.test(h.tags))
    .filter((h) => h.videos.large && h.videos.large.width >= 1920)
    .slice(0, PER_SLOT)
    .map((h) => ({
      id: h.id, pageURL: h.pageURL, tags: h.tags, user: h.user, userId: h.user_id, duration: h.duration,
      preview: h.videos.medium.thumbnail || h.videos.large.thumbnail, large: h.videos.large.url,
      width: h.videos.large.width, height: h.videos.large.height, size: h.videos.large.size,
    }));
}

const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

async function buildSheets(cands) {
  await fs.mkdir(thumbsDir, { recursive: true });
  const keys = Object.keys(cands);
  const W = 260, H = 190, PAD = 6, LABEL = 26, perSheet = 4;
  let html = '<!doctype html><meta charset="utf-8"><title>Ember & Oak contact sheet</title><style>body{font:14px system-ui;background:#14110F;color:#F3E9DC}figure{display:inline-block;margin:4px;width:260px;vertical-align:top}img{width:260px;height:190px;object-fit:cover}a{color:#D9A441}</style><h1>Contact sheet (Pixabay)</h1>';
  for (let s = 0; s * perSheet < keys.length; s++) {
    const group = keys.slice(s * perSheet, s * perSheet + perSheet);
    const composites = [];
    const rowH = H + LABEL + PAD;
    for (const [row, key] of group.entries()) {
      composites.push({ input: Buffer.from(`<svg width="${PER_SLOT * (W + PAD)}" height="${LABEL}"><text x="4" y="19" font-family="Helvetica" font-size="18" fill="#F3E9DC">${esc(key)}</text></svg>`), top: row * rowH, left: 0 });
      html += `<h2>${esc(key)}</h2>`;
      for (const [i, c] of cands[key].entries()) {
        const file = path.join(thumbsDir, `${key}-${c.id}.jpg`);
        try { await fs.access(file); } catch { await download(c.preview, file); }
        const buf = await sharp(file).resize(W, H, { fit: 'cover' }).jpeg().toBuffer();
        const left = i * (W + PAD), top = row * rowH + LABEL;
        composites.push({ input: buf, top, left });
        composites.push({ input: Buffer.from(`<svg width="40" height="30"><rect width="40" height="30" fill="#000" opacity=".7"/><text x="12" y="22" font-family="Helvetica" font-size="20" fill="#fff">${i + 1}</text></svg>`), top, left });
        html += `<figure><img src="thumbs/${key}-${c.id}.jpg" alt=""><figcaption>${i + 1}. by ${esc(c.user)} · ${c.width}×${c.height} · <a href="${esc(c.pageURL)}">source</a> · <a href="https://pixabay.com/service/license-summary/">licence</a></figcaption></figure>`;
      }
    }
    await sharp({ create: { width: PER_SLOT * (W + PAD), height: group.length * rowH, channels: 3, background: '#222' } })
      .composite(composites).jpeg({ quality: 80 }).toFile(path.join(sheetsDir, `sheet-${String(s + 1).padStart(2, '0')}.jpg`));
  }
  await fs.writeFile(path.join(sheetsDir, 'index.html'), html);
}

async function candidates(overrides) {
  const key = await loadKey();
  const shot = JSON.parse(await fs.readFile(path.join(assets, 'shotlist.json'), 'utf8'));
  const file = path.join(assets, 'candidates.json');
  const existing = JSON.parse(await fs.readFile(file, 'utf8').catch(() => '{}'));
  const only = Object.keys(overrides);
  const out = only.length ? existing : {};
  for (const slot of shot.slots) {
    if (only.length && !only.includes(slot.key)) continue;
    const q = overrides[slot.key] || slot.q;
    out[slot.key] = await searchImages(key, { ...slot, q });
    console.log(`${slot.key.padEnd(20)} "${q}" -> ${out[slot.key].length}`);
  }
  if (!only.length || only.includes('hero')) {
    out.hero = await searchVideos(key, overrides.hero || shot.video.q);
    console.log(`hero video -> ${out.hero.length}`);
  }
  await fs.writeFile(file, JSON.stringify(out, null, 2));
  await buildSheets(only.length ? Object.fromEntries(only.map((k) => [k, out[k]])) : out);
  console.log('contact sheets in assets/contact-sheets');
}

async function downloadPicks() {
  const picks = JSON.parse(await fs.readFile(path.join(assets, 'picks.json'), 'utf8'));
  const cands = JSON.parse(await fs.readFile(path.join(assets, 'candidates.json'), 'utf8'));
  await fs.mkdir(originals, { recursive: true });
  const today = new Date().toISOString().slice(0, 10);
  const rows = [];
  const media = {};
  for (const [slot, n] of Object.entries(picks.picks)) {
    const c = cands[slot][n - 1];
    if (!c) throw new Error(`no candidate ${n} for ${slot}`);
    const ext = slot === 'hero' ? 'mp4' : 'jpg';
    const file = path.join(originals, `${slot}.${ext}`);
    try { await fs.access(file); } catch { await download(c.large, file); }
    const author = `${c.user} (https://pixabay.com/users/${c.user}-${c.userId}/)`;
    rows.push(`| \`${slot}\` | ${slot === 'hero' ? 'video' : 'photo'} | ${c.pageURL} | ${author} | Pixabay Content License | ${today} |`);
    media[slot] = { id: c.id, source: c.pageURL, author: c.user, licence: LICENCE, downloaded: today };
    console.log('downloaded', slot);
  }
  const md = `# Media credits

All media was downloaded from **Pixabay** through the official Pixabay API and is used under the
[Pixabay Content License](https://pixabay.com/service/license-summary/) (free for commercial use, no attribution
required; credited here anyway). Licence checked on ${today}. No AI-generated images are used.

Selection rules applied: no recognisable faces, no visible brand names or logos, no text in the image, warm dark look.
Originals are kept out of git (\`assets/originals/\`); the theme ships WebP derivatives in
\`wordpress/wp-content/themes/ember-oak/assets/img\` and the compressed hero video in \`assets/video\`.
The Open Graph image (\`og-default.jpg\`) is generated from the hero poster plus the text logo by \`scripts/process-media.mjs\`.

| File (slot) | Type | Source URL | Author | Licence | Downloaded |
| --- | --- | --- | --- | --- | --- |
${rows.join('\n')}
`;
  await fs.writeFile(path.join(assets, 'credits.md'), md);
  await fs.writeFile(path.join(assets, 'media.json'), JSON.stringify(media, null, 2));
  console.log(`credits written for ${rows.length} files`);
}

const [mode, ...args] = process.argv.slice(2);
const overrides = Object.fromEntries(args.map((a) => a.split('=')).filter((p) => p.length === 2));
if (mode === 'candidates') await candidates(overrides);
else if (mode === 'download') await downloadPicks();
else console.log('usage: fetch-media.mjs candidates|download');
