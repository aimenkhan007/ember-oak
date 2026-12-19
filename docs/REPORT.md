# Ember & Oak: build report

Demo restaurant, fictional brand. Independent demo inspired by restaurant and e-commerce sites I have built. Fictional restaurant and data.

**Environment:**
- macOS arm64, Node 24, Chrome/Chromium.
- WordPress 7.2 on PHP 8.3 with SQLite, through the WordPress Playground CLI. LocalWP was not used.
- WooCommerce 11.4.1.

**When:** the numbers in sections 2–5 were measured on 2026-12-18 and 2026-12-19, at commits `912b5c3` (tag `v1.0.0`) and `39552c6` (the pinned blueprint). Sections that hold earlier measurements say so.

**Code licence:** [MIT](../LICENSE). Photos and video are under the Pixabay Content License ([credits](../assets/credits.md)); the fonts are under the SIL OFL.

## 1. Versions

| Version | Where | State |
| --- | --- | --- |
| Local Playground | `pnpm serve` (theme and plugins mounted from the repo, `playground/blueprint.local.json`, test mode on) | All tests pass |
| Public Playground | [`blueprint.json`](../blueprint.json), [open in Playground](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/aimenkhan007/ember-oak/main/blueprint.json) | **Pinned:** theme and both plugins from git tag `v1.0.0`; WooCommerce **11.4.1** from `downloads.wordpress.org/plugin/woocommerce.11.4.1.zip`. Verified with the Playground CLI, and checked by hand in a real browser at playground.wordpress.net (see below) |
| Static preview | GitHub Pages, <https://aimenkhan007.github.io/ember-oak/> (branch `gh-pages`) | 36 read-only pages. Menu filters and the dish modal work; ordering, booking, gift cards and enquiries link to the Playground version |

**Browser check of the public link (2026-12-19, done by hand by the project owner, not automated):** the pinned blueprint opened at playground.wordpress.net, and the site loaded with WooCommerce and the menu. A dish was added to the cart and checked out with Pay at pickup, and a table was booked. No scores or timings were recorded for this check.

**Redeploying Pages:**
1. Run `pnpm serve`.
2. Run `STATIC_BASE_PATH=/ember-oak STATIC_SITE_URL=https://aimenkhan007.github.io/ember-oak/ node scripts/export-static.mjs http://127.0.0.1:9400 static-export-pages`.
3. Commit the folder (plus `.nojekyll`) to `gh-pages` and push.

## 2. Test results

| Check | Result |
| --- | --- |
| `pnpm lint` | ESLint clean; PHP syntax check **69 files, 0 errors** |
| PHPUnit, eo-reservations | **OK, 21 tests, 59 assertions**. Includes a race test: with the per-date lock, parallel bookings can't overbook; the no-lock control does |
| PHPUnit, eo-core | **OK, 6 tests, 16 assertions** (pickup slots: hours, prep buffer, 8 per slot) |
| Playwright, local Playground | **41 passed, 0 failed** |
| Playwright, pinned public blueprint (fresh instance) | **40 passed, 1 skipped**. The skipped test fills a pickup slot through the test-mode endpoint, which the public blueprint leaves off |
| Playwright, static export | **11 passed** |

The pinned public blueprint was fetched from GitHub `main` (`39552c6`) and booted with the Playground CLI. Before the clean run above, I confirmed on the Plugins screen:
- WooCommerce is 11.4.1.
- eo-core and eo-reservations are 1.0.0 and active.
- The `v1.0.0` header markup is served.

Two notes on earlier runs against that blueprint:
- **Rate limit:** a second full run on the same instance within 10 minutes got HTTP 429 on two reservation tests. That's the booking rate limit (10 per 10 minutes when test mode is off) working as designed; each run makes 8 bookings. The figure in the table is from a fresh instance.
- **Admin bar avatars:** the first run flagged the WordPress admin bar's Gravatar images (empty alt, from WordPress core; they only show to logged-in users). The alt-text test now skips `#wpadminbar`; theme images had no failures.

The Playwright suite (`tests/e2e`) covers:
- Menu course tabs (including arrow keys) and dietary filters.
- The dish modal: Tab trap, Shift+Tab, Escape, focus return.
- Add to cart with an add-on and a spice level, with the price checked in the modal, the drawer and the server cart.
- A Pay at pickup checkout with no card fields.
- A full pickup slot refused on the server.
- A reservation booked.
- The last seat going to one of two parallel requests (201 and 409).
- Cancel by token.
- A gift card issuing a `DEMO-XXXX-XXXX` code.
- An events enquiry.
- Admin screens: day view, CSV export, Email log, Settings.
- Reduced motion: no video, canvas, GSAP, Lenis or embers requests.
- With motion allowed, the hero MP4 loads.
- The demo notice and attribution line on 8 pages.
- axe on 4 pages.
- **New this session:**
  - Encoded ampersands: fails if `&amp;`, `&and` or `&#038;` appears in text nodes, joined element text, the title, alt or aria-label. Checked on 11 pages.
  - Alt text: fails if a content image lacks descriptive alt (or uses placeholder alt), or if menu dish photos share alt text. Checked on 5 pages.

**axe (WCAG 2.1 A/AA)**, re-run after the alt-text changes: **0 violations** on home, menu, reservations and checkout, both locally and on the pinned public blueprint.

## 3. Fixes this session

1. **Brand ampersand.** The header logo and footer were built as `Ember <span aria-hidden>&amp;</span><span class="screen-reader-text">and</span> Oak`. On screen that showed "Ember & Oak", but the element's text was **"Ember &and Oak"**. That's what copy-paste, reader mode, search snippets and unstyled pages show. Both now use a single "&" between the words, which screen readers already read as "and".
   - The new test fails on all 11 pages against the old markup and passes after the fix.
   - The README, report, static export and live Pages site have no `&amp;` or `&and` in visible text; the live site's logo reads "Ember & Oak".
2. **Alt text.** I described all 40 photos from the images themselves.
   - The descriptions live in `assets/shotlist.json` (the media pipeline's source) and `assets/img/manifest.json`.
   - Menu and order cards, the single dish page, the home gallery, story steps and the About photo now carry them. The old generated "<dish>, plated" alt is gone.
   - Some earlier alt text described the wrong scene (for example, `kitchen-1` is a pizza in a wood oven, not just flames) and is corrected.
   - Empty alt is kept only for decorative images: the page-hero background and home hero poster (both `aria-hidden`), the story "stage" (an `aria-hidden` duplicate of the story steps), the gift banner, and 64 px cart thumbnails next to the dish name.
3. **Licence.** Added an MIT `LICENSE`. The theme, plugin and composer licence fields were changed from GPL-2.0-or-later to MIT so they match; MIT is GPL-compatible, which WordPress requires.
4. **README.** It now opens with "Demo notes": everyone is logged in as admin, data resets, Pay at pickup only, emails disabled, all content fictional. A licence section was added.
5. **Pinning.**
   - Git tag `v1.0.0` points at `912b5c3`. I first pushed an annotated tag, but Playground's `git:directory` resolved it to the tag object and failed ("Could not find fa03a62…"), so I replaced it with a lightweight tag on the same commit.
   - `blueprint.json` uses `ref: v1.0.0, refType: tag` for the theme and both plugins.
   - WooCommerce is installed from the exact 11.4.1 ZIP (the `wordpress.org/plugins` resource has no version field). That ZIP sends `Access-Control-Allow-Origin: *`.
6. **Absolute canonicals on Pages.** The export ran with `STATIC_SITE_URL=https://aimenkhan007.github.io/ember-oak/`. The live `/menu/` canonical is `https://aimenkhan007.github.io/ember-oak/menu/`.

Earlier bugs found by testing (2026-12-18), all fixed:
- Every pickup slot looked full: `wc_get_orders()` ignored `meta_query` under Playground's SQLite setup.
- The hero video never played: it read the wrong dataset key.
- Logged-in visitors got a 403 when booking: a missing `X-WP-Nonce`.
- The nav toggle had no name on small screens.
- An empty embers canvas stayed under reduced motion.

## 4. JS and CSS budget (home under 150 KB gzipped)

`node scripts/js-budget.mjs` (gzip level 9, all static and dynamic imports):

| Page | Loaded up front | Everything it can load |
| --- | --- | --- |
| Home | 5.9 KB | **56.6 KB** (GSAP, ScrollTrigger and Lenis load only with motion allowed, after idle or near the story) |
| Menu | 4.6 KB | 4.6 KB |
| Other pages | 3.4 KB | 3.4 KB |

`main.css` is 39.8 kB, 8.8 kB gzipped. There's no jQuery on the front end.

## 5. Lighthouse 13.9.0, median of 3 runs

Scores are Performance / Accessibility / Best Practices / SEO. Mobile uses default simulated throttling; desktop uses the desktop preset.

**Live GitHub Pages** (<https://aimenkhan007.github.io/ember-oak/>, run 2026-12-18 13:31–13:33 UTC after the redeploy):

| Page | Mobile | LCP | Desktop | LCP |
| --- | --- | --- | --- | --- |
| Home | 100 / 100 / 100 / 100 | 1.3 s | 100 / 100 / 100 / 100 | 0.5 s |
| Menu | 100 / 100 / 100 / 100 | 1.6 s | 100 / 100 / 100 / 100 | 0.5 s |

- CLS was 0.001–0.002 and TBT 0 ms.
- The server responded in 120–130 ms.
- Reservations is not part of the static version (it needs PHP).

**Local Playground** (`http://127.0.0.1:9400`, run 2026-12-18 19:49–19:52 UTC at `39552c6`):

| Page | Mobile | LCP | Desktop | LCP |
| --- | --- | --- | --- | --- |
| Home | 97 / 100 / 100 / 100 | 2.3 s | 100 / 100 / 100 / 100 | 0.6 s |
| Menu | 91 / 100 / 100 / 100 | 3.3 s | 99 / 100 / 100 / 100 | 0.8 s |
| Reservations | 99 / 100 / 100 / 100 | 1.8 s | 100 / 100 / 100 / 100 | 0.5 s |

- CLS was 0–0.002 and TBT 0–20 ms.
- The server responded in 1.09–1.22 s, because Playground runs PHP in WebAssembly with SQLite. This is what holds mobile performance below 100 there.
- Menu mobile LCP is the page-hero photo (already `fetchpriority="high"`).

Summaries are in `docs/lighthouse/{pages-live,playground}/summary.json`. The full reports are git-ignored. The earlier local-static scores were removed because the live Pages run supersedes them.

## 6. E8: WooCommerce 11.4.1 inside Playground

**Works:**
- Pinned install from the ZIP.
- Classic shortcode cart and checkout.
- Guest sessions and wc-ajax add-to-cart with fragments.
- The "Pay at pickup" gateway (orders go to processing).
- Order meta and the thank-you page.
- Gift card codes.
- Admin order screens.

**Breaks or needs care:**
- `meta_query` on `wc_get_orders()` is silently ignored under Playground's SQLite setup, so don't rely on it.
- Pages take about 1–1.2 s to serve, and the first request after boot is slower.
- `"login": true` redirects every cookieless request to `/`, so tools that don't keep cookies loop. Playwright's `webServer` check hung on it; `E2E_EXTERNAL=1` skips that check.
- Every public visitor is the admin, so the cart and admin bar belong to the admin user.
- Customer emails are disabled. Admin emails (for example "New order") go to the Email log; nothing is sent.
- Data is lost when the instance stops.
- While booting the pinned blueprint, one attempt failed downloading `playground.wordpress.net/wp-cli.phar` ("fetch failed"). The URL returned 200 right after, and the retry booted fine.

## 7. Static export: Simply Static vs. the Node crawler

- **Simply Static 3.9.6 inside Playground** (measured 2026-12-18, not re-run this session; log in `docs/simply-static-trial.log`):
  - It completed: 2,135 URLs in 5 min 32 s.
  - The output was 108 MB, mostly `wp-includes`.
  - With default settings it kept absolute `http://127.0.0.1:9401` URLs.
  - It also exported cart, checkout and reservations, which can't work statically.
- **Node crawler (`scripts/export-static.mjs`)** is what's published:
  - 36 pages, 16 MB (measured this session).
  - Supports a base path and absolute canonicals.
  - `<html data-static-demo>` sends ordering, booking and forms to Playground.

## 8. Media (re-measured this session)

- **Credits:** 40 photos and 1 video from Pixabay under the Pixabay Content License, 41 rows in `assets/credits.md`. No AI images.
- **Renditions:** 123 WebP files. 0 are over 200 KB; the largest is 192 KB.
- **Hero video:** 10 s, no audio. 1080p is 4.72 MB and 720p is 2.19 MB.
- **Limits:**
  - Pixabay's API tops out at 1280 px, so the largest renditions are 1280 px (wide) and 800 px (square), not 1600 px.
  - There was no Pexels key.
  - Two dishes were renamed to fit the available photos.
  - Some dish photos are close matches rather than exact: `dish-lamb` shows grilled chops with herb butter, and `dish-cauliflower` shows mixed charred vegetables. The alt text describes what the photo actually shows.

## 9. Not done or not verified

- Only Chromium was tested; no Firefox or Safari.
- No manual screen-reader pass. Accessibility was checked with axe, Lighthouse, keyboard tests and the new alt and ampersand tests.
- No MySQL host; everything ran on SQLite.
- Web3Forms was not exercised; there's no key, so the events form uses the local endpoint and the Email log.
- Lighthouse was not run on the live Pages version of `/order/`, `/gift-cards/` or other pages; only home and menu, as requested.
