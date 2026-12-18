# Ember & Oak: build report

Demo restaurant, fictional brand. Independent demo inspired by restaurant and e-commerce sites I have built. Fictional restaurant and data.

All numbers below come from real runs on 2026-12-18. The machine was macOS arm64, Node 24 and Chrome. WordPress (latest) ran on PHP 8.3 with SQLite through the WordPress Playground CLI. LocalWP was not used.

## Versions

| Version | How to run | State |
| --- | --- | --- |
| Local Playground | `pnpm serve` (theme and plugins mounted from the repo, `playground/blueprint.local.json`) | Everything works; the full test suite passes |
| Public Playground | `blueprint.json` (installs from this GitHub repo via `git:directory`) | Booted with the Playground CLI from GitHub `main`; 24 of 25 e2e tests pass, 1 skipped (needs test mode). **Not tested at playground.wordpress.net in a real browser tab** |
| Static export | `pnpm export:static` then `pnpm serve:static` (port 9500) | 36 read-only pages; menu filters and the dish modal work; ordering, booking and forms link to the Playground version |

The static export is published on **GitHub Pages: <https://aimenkhan007.github.io/ember-oak/>**, served from the `gh-pages` branch.
After deploy, a browser check found:

- 8 pages loaded with 0 failed requests and 0 console errors.
- The dish modal opens.
- The hero video loads from Pages.
- Unknown paths return the theme's 404 page.

To redeploy:

1. Run `pnpm serve`.
2. Run `STATIC_BASE_PATH=/ember-oak STATIC_SITE_URL=https://aimenkhan007.github.io/ember-oak node scripts/export-static.mjs http://127.0.0.1:9400 static-export-pages`.
3. Commit the folder's contents (plus `.nojekyll`) to `gh-pages` and push.

Lighthouse was run on the local static server, not on Pages.

## Test results

| Check | Result |
| --- | --- |
| `pnpm lint` | ESLint clean; PHP syntax check **69 files, 0 errors** |
| PHPUnit, eo-reservations | **OK, 21 tests, 59 assertions**. Includes a race test: with the per-date lock two parallel bookings can't overbook; the no-lock control does overbook (12 seats) |
| PHPUnit, eo-core | **OK, 6 tests, 16 assertions** (pickup slots: hours, prep buffer, 8-per-slot capacity) |
| Playwright, local Playground | **25 passed, 0 failed** |
| Playwright, public blueprint (CLI, code from GitHub) | **24 passed, 1 skipped** (full-slot test needs `eo_test_mode`, which only the local blueprint sets) |
| Playwright, static export | **10 passed** |

The Playwright suite (`tests/e2e`) covers:

- Menu course tabs (including arrow keys) and dietary filters.
- The dish modal: Tab trap, Shift+Tab, Escape and focus return.
- Adding a dish with an add-on and a spice level, with the price checked in the modal, the drawer and the server-side cart.
- A Pay at pickup checkout with no card fields.
- A full pickup slot refused on the server: the slot is filled to 8 after the user picks it.
- A reservation booked, and the last seat given to one of two parallel requests (201 and 409).
- Cancel by token.
- A gift card issuing a `DEMO-XXXX-XXXX` code without asking for a pickup slot.
- An events enquiry.
- The admin day view, CSV export, Email log and Settings.
- Reduced motion: no video request, no canvas, no GSAP, Lenis or embers chunks.
- With motion allowed, the hero MP4 loads.
- The demo notice and attribution line on 8 pages.
- axe (WCAG 2.1 A/AA) on home, menu, reservations and checkout: 0 violations.

## JS budget (home under 150 KB gzipped)

`node scripts/js-budget.mjs`, gzip level 9, counting every module the page can load including dynamic imports:

| Page | Loaded up front | Everything it can load |
| --- | --- | --- |
| Home | 5.9 KB | **56.6 KB** (GSAP 27.5, ScrollTrigger 17.6, Lenis 6.6 load only when motion is allowed, after idle or near the story section) |
| Menu | 4.6 KB | 4.6 KB |
| Other pages | 3.4 KB | 3.4 KB |

CSS: `main.css` 39.8 KB, 8.8 KB gzipped. There is no jQuery on the front end; WooCommerce scripts load only on cart and checkout.

## Lighthouse (Lighthouse 13, median of 3 runs)

Scores are Performance / Accessibility / Best Practices / SEO. Mobile uses Lighthouse's default simulated throttling; desktop uses the desktop preset.

**Playground (local CLI server)**

| Page | Mobile | LCP | Desktop | LCP |
| --- | --- | --- | --- | --- |
| Home | 94 / 100 / 100 / 92 | 2.4 s | 98 / 100 / 100 / 100 | 0.6 s |
| Menu | 92 / 100 / 100 / 100 | 3.2 s | 99 / 100 / 100 / 100 | 0.8 s |
| Reservations | 99 / 100 / 100 / 100 | 1.8 s | 100 / 100 / 100 / 100 | 0.5 s |

CLS was 0 to 0.002 and TBT 0 to 70 ms everywhere.

Two scores are pulled down by Playground itself:

- **Server response time:** Playground took 1.3–2.4 s to send each page, because it runs PHP in WebAssembly with SQLite.
- **Home mobile SEO 92:** Lighthouse timed out fetching `robots.txt` from the busy Playground server in that run. In the earlier single-run pass it fetched fine and scored 100.

**Static export**

| Page | Mobile | LCP | Desktop | LCP |
| --- | --- | --- | --- | --- |
| Home | 99 / 100 / 100 / 92 | 2.2 s | 100 / 100 / 100 / 92 | 0.6 s |
| Menu | 92 / 100 / 100 / 92 | 3.3 s | 100 / 100 / 100 / 92 | 0.8 s |
| Reservations | not part of the static version | | | |

On the static export, the SEO score is 92 because the canonical URL is relative once the Playground origin is stripped. Setting `STATIC_SITE_URL=https://your-host pnpm export:static` makes the canonical and `og:url` absolute (checked in the HTML output; Lighthouse was not re-run with it).

Menu mobile LCP (3.2–3.3 s) is the page-hero photo. It already has `fetchpriority="high"`, and at 412 px and 1.75× the browser correctly picks the 960 px rendition.

Summaries are in `docs/lighthouse/*/summary.json`. The full JSON reports are git-ignored; re-run them with `node scripts/lighthouse.mjs <baseUrl> <label>`.

The Lighthouse numbers were measured before the last commit (`578450c`). That commit only adds a request header to the reservation JS and changes tests.

## Bugs found by testing and fixed

1. **Every pickup slot looked full** once there were 8 active orders anywhere. Under Playground's database setup, `wc_get_orders()` ignored the `meta_query` and returned every order. Slot counts are now checked in PHP over orders created in the last 4 days (slots go up to 3 days ahead).
2. **The hero video never played.** The video was set to `data-src-1080`, but the script read `dataset.src1080` instead of `dataset['src-1080']`, so it got `undefined`. Lighthouse caught it as a 404 for `/undefined`. The attributes are renamed, and an e2e test now checks that the MP4 loads.
3. **Logged-in visitors got a 403 when booking a table.** WordPress treats a cookie REST request without `X-WP-Nonce` as logged out, so the user-bound `eo_reserve` nonce failed. The form now sends both nonces. This was found by running the suite against the public blueprint, which auto-logs in as admin.
4. On small screens the nav toggle had no accessible name, because its visible label is hidden there. It now has an `aria-label`.
5. Under reduced motion an empty embers `<canvas>` stayed in the page. It is now removed.

## E8: WooCommerce inside Playground: what works and what breaks

**Works:**
- WooCommerce from wordpress.org installs and activates in both blueprints.
- Classic shortcode cart and checkout work.
- Guest sessions and the wc-ajax add-to-cart with fragments work.
- The custom "Pay at pickup" gateway works and sets orders to processing.
- Order meta and the thank-you page work.
- Gift card codes are generated on processing.
- Admin order screens load.

**Breaks or needs care:**
- `meta_query` on `wc_get_orders()` was silently ignored (bug 1 above). Code that filters orders by meta should not rely on it under Playground's SQLite setup.
- Server response is slow (1–2.5 s a page; the first request after boot is slower). The checkout AJAX round trip takes a few seconds.
- With `"login": true` (public blueprint), every request without a cookie is redirected to `/` to log in. Tools that don't keep cookies loop. Playwright's `webServer` readiness check hung on it; `E2E_EXTERNAL=1` skips that check.
- Every visitor to the public blueprint is the admin, so the cart belongs to the admin user, and admin-only behaviour applies.
- Customer emails are disabled. Admin emails such as "New order" are written to the Email log; nothing is sent.
- Data lives in the Playground instance and is lost when it stops.

## Static export: Simply Static vs. the Node crawler

- **Simply Static 3.9.6 inside Playground:** it ran to completion (`scripts/try-simply-static.mjs`, log in `docs/simply-static-trial.log`).
  - It crawled 2,135 URLs in 5 min 32 s: 2,102 returned 200, 30 returned 301, 1 returned 302 and 2 returned 404.
  - The ZIP was 35 MB, unpacking to 2,121 files and 108 MB, of which 89 MB is `wp-includes`.
  - With default settings every page still pointed at `http://127.0.0.1:9401` (a destination URL setting is needed).
  - It also exported pages that can't work statically (cart, checkout, reservations, my-account).
- **Node crawler (`scripts/export-static.mjs`):** this is the version tested and measured.
  - 36 pages, 16 MB including the hero video.
  - Root-relative URLs, and `<html data-static-demo>` so the theme sends ordering and booking links to the Playground version.
  - Forms show a "static preview" message instead of failing.

## Media

- **Images:** 41 source images from Pixabay, via the API, under the Pixabay Content License. They are credited in `assets/credits.md`. No AI images are used.
- **Renditions:** 126 WebP files at q80, falling back to q60, all at most 200 KB. 0 were over the limit.
- **Hero video:** Pixabay video 17177 (oven flames), cut to 10 s with no audio. The 1080p file is 4.51 MB and the 720p file 2.09 MB. There is a WebP poster.
- **Limits:**
  - The Pixabay API's `largeImageURL` tops out at 1280 px, so the largest renditions are 1280 px (wide) and about 800 px (square), not the 1600 px the guide suggests.
  - There was no Pexels API key, so Pexels was not searched.
  - Two dishes were renamed to fit the available photos: "Ember-Charred Vegetables" and "Pan of Charred Greens".
  - One dining photo (`dining-2`) is a candlelit table tagged as festive on Pixabay.
- **Swapping an image:** edit `assets/picks.json`, then run `pnpm media:fetch download && pnpm media:process`. Credits regenerate automatically.

## Not done or not verified

- Not opened at playground.wordpress.net in a real browser tab. The public blueprint was verified only with the Playground CLI, pulling the same `git:directory` resources from GitHub. The browser version fetches through Playground's CORS proxy, which was not tested.
- Only Chromium was tested; no Firefox or Safari runs.
- No manual screen-reader pass. Accessibility was checked with axe, Lighthouse and the keyboard tests above.
- No MySQL host. Everything ran on SQLite. The locks use unique-key inserts so they should also work on MySQL, but that was not run.
- Web3Forms is supported for the events form when `EO_WEB3FORMS_KEY` is set. No key was used; the form posts to the local endpoint and the Email log.
