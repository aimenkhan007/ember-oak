#!/usr/bin/env node
/**
 * Turn assets/originals into theme-ready media:
 *  - WebP at quality 80 in 3 widths per image (Pixabay API originals are 1280 px on the long side,
 *    so the largest rendition is 1280 for wide images and ~800 for square crops)
 *  - hero video: 10 s, H.264, no audio, 1080p and 720p, faststart, plus JPG/WebP poster
 *  - Open Graph image 1200x630 from the poster plus the text logo
 *  - assets/img/manifest.json with widths, aspect ratio and alt text
 */
import fs from 'node:fs/promises';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import sharp from 'sharp';
import ffmpeg from 'ffmpeg-static';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const originals = path.join(root, 'assets/originals');
const theme = path.join(root, 'wordpress/wp-content/themes/ember-oak');
const imgOut = path.join(theme, 'assets/img');
const videoOut = path.join(theme, 'assets/video');
const MAX_BYTES = 200 * 1024;

const shot = JSON.parse(await fs.readFile(path.join(root, 'assets/shotlist.json'), 'utf8'));
const dishes = JSON.parse(await fs.readFile(path.join(root, 'wordpress/wp-content/plugins/eo-core/data/dishes.json'), 'utf8'));
const dishAlt = Object.fromEntries(dishes.dishes.map((d) => [d.image, `${d.name}, plated`]));

const KINDS = {
  square: { ratio: 1, widths: [400, 640, 800] },
  wide: { ratio: 3 / 2, widths: [480, 960, 1280] },
  story: { ratio: 16 / 10, widths: [480, 960, 1280] },
};

async function writeWebp(pipeline, file) {
  for (const quality of [80, 74, 68, 60]) {
    const buf = await pipeline.clone().webp({ quality, effort: 5 }).toBuffer();
    if (buf.length <= MAX_BYTES || quality === 60) {
      await fs.writeFile(file, buf);
      return { bytes: buf.length, quality };
    }
  }
}

await fs.mkdir(imgOut, { recursive: true });
await fs.mkdir(videoOut, { recursive: true });
const manifest = {};
const report = [];

for (const slot of shot.slots) {
  const src = path.join(originals, `${slot.key}.jpg`);
  const kind = KINDS[slot.kind];
  const meta = await sharp(src).metadata();
  // Largest crop of the right ratio that fits the original.
  const fitsWidth = Math.round(meta.width / kind.ratio) <= meta.height;
  const cw = fitsWidth ? meta.width : Math.round(meta.height * kind.ratio);
  const widths = kind.widths.filter((w) => w <= cw);
  if (widths.length < kind.widths.length) widths.push(cw);
  const uniq = [...new Set(widths)].slice(0, 3);
  for (const w of uniq) {
    const h = Math.round(w / kind.ratio);
    const p = sharp(src).resize(w, h, { fit: 'cover', position: sharp.strategy.attention });
    const r = await writeWebp(p, path.join(imgOut, `${slot.key}-${w}.webp`));
    report.push(`${slot.key}-${w}.webp ${(r.bytes / 1024).toFixed(0)} KB q${r.quality}`);
  }
  manifest[slot.key] = { alt: slot.alt || dishAlt[slot.key] || '', widths: uniq, ratio: kind.ratio };
}

// Hero video: 10 seconds from 4 s in, no audio, H.264 High, faststart.
const hero = path.join(originals, 'hero.mp4');
const common = ['-y', '-ss', '4', '-t', '10', '-i', hero, '-an', '-c:v', 'libx264', '-preset', 'slow', '-pix_fmt', 'yuv420p', '-movflags', '+faststart', '-profile:v', 'high'];
execFileSync(ffmpeg, [...common, '-vf', 'scale=1920:1080,fps=25', '-crf', '27', '-maxrate', '4M', '-bufsize', '8M', path.join(videoOut, 'hero-1080.mp4')], { stdio: 'ignore' });
execFileSync(ffmpeg, [...common, '-vf', 'scale=1280:720,fps=25', '-crf', '28', '-maxrate', '2M', '-bufsize', '4M', path.join(videoOut, 'hero-720.mp4')], { stdio: 'ignore' });
const posterJpg = path.join(videoOut, 'hero-poster.jpg');
execFileSync(ffmpeg, ['-y', '-ss', '4', '-i', hero, '-frames:v', '1', '-vf', 'scale=1920:1080', '-q:v', '3', posterJpg], { stdio: 'ignore' });
for (const w of [640, 1280, 1920]) {
  const r = await writeWebp(sharp(posterJpg).resize(w), path.join(imgOut, `hero-poster-${w}.webp`));
  report.push(`hero-poster-${w}.webp ${(r.bytes / 1024).toFixed(0)} KB q${r.quality}`);
}
manifest['hero-poster'] = { alt: shot.video.alt, widths: [640, 1280, 1920], ratio: 16 / 9 };
for (const f of ['hero-1080.mp4', 'hero-720.mp4', 'hero-poster.jpg']) {
  const s = await fs.stat(path.join(videoOut, f));
  report.push(`${f} ${(s.size / 1024 / 1024).toFixed(2)} MB`);
}

// Open Graph image: poster + text logo + demo label.
const og = Buffer.from(`<svg width="1200" height="630" xmlns="http://www.w3.org/2000/svg">
  <defs><linearGradient id="g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#14110F" stop-opacity=".15"/><stop offset="1" stop-color="#14110F" stop-opacity=".85"/></linearGradient></defs>
  <rect width="1200" height="630" fill="url(#g)"/>
  <text x="70" y="470" font-family="Georgia, 'Times New Roman', serif" font-size="104" fill="#F3E9DC">Ember <tspan fill="#E4572E">&amp;</tspan> Oak</text>
  <text x="74" y="540" font-family="Helvetica, Arial, sans-serif" font-size="30" fill="#D9A441">Wood-fired kitchen · Demo restaurant, fictional brand</text>
</svg>`);
await sharp(posterJpg).resize(1200, 630, { fit: 'cover' }).composite([{ input: og }]).jpeg({ quality: 82, mozjpeg: true }).toFile(path.join(imgOut, 'og-default.jpg'));

// Favicon (text monogram, no external logo).
await fs.writeFile(path.join(imgOut, 'favicon.svg'), `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="#14110F"/><path d="M32 10c6 9 14 15 14 27a14 14 0 0 1-28 0c0-7 4-11 7-15 1 5 3 7 6 8-2-7-1-14 1-20z" fill="#E4572E"/><circle cx="32" cy="40" r="6" fill="#D9A441"/></svg>`);

await fs.writeFile(path.join(imgOut, 'manifest.json'), JSON.stringify(manifest, null, 1));
await fs.writeFile(path.join(root, 'assets/media-report.txt'), report.join('\n') + '\n');
const over = report.filter((l) => /webp (\d+) KB/.test(l) && Number(l.match(/webp (\d+) KB/)[1]) > 200);
console.log(`${Object.keys(manifest).length} images processed; ${over.length} renditions over 200 KB`);
console.log(report.filter((l) => l.includes('hero')).join('\n'));
