# Ember & Oak

## Demo notes

- **All content is fictional:** the restaurant, address, phone, staff, dishes and reviews are invented. Sample reviews are labelled as sample content.
- **Every visitor is logged in as admin** in the Playground demo, so you can open the admin screens (Reservations, Email log, WooCommerce orders).
- **Data resets when the tab closes.** Each Playground visit is a fresh, private copy of the site.
- **Payments are "Pay at pickup" only.** There are no card fields and no payment is taken. Gift cards use demo codes with no value.
- **Emails are disabled.** Nothing is sent; every message is written to Reservations → Email log instead.

**Demo restaurant, fictional brand.** A wood-fired restaurant website: a custom WordPress theme, WooCommerce
pickup ordering and a custom reservations plugin.

> Independent demo inspired by restaurant and e-commerce sites I have built. Fictional restaurant and data.

## Try it

- **In the browser (WordPress Playground):**
  <https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/aimenkhan007/ember-oak/main/blueprint.json>
  It installs WooCommerce, the theme and both plugins from this repo, then seeds the demo content. The first load takes a minute or two.
- **Static preview (GitHub Pages):** <https://aimenkhan007.github.io/ember-oak/>
  This is a read-only copy: menu, dishes and pages work, while ordering, booking, gift cards and enquiries link to the Playground version.
- **Locally:** `pnpm install && pnpm serve` opens <http://127.0.0.1:9400> (Playground CLI, no LocalWP, MySQL or PHP install needed). Admin login: `admin` / `password`.

## What's inside

| Path | What it is |
| --- | --- |
| `wordpress/wp-content/themes/ember-oak` | Classic PHP theme plus `theme.json`. JS and CSS source in `src/`, Vite output in `dist/` (committed so Playground runs without a build). |
| `wordpress/wp-content/plugins/eo-core` | Dish post type, menu data, seeding, WooCommerce pickup checkout (15-minute slots, 8 orders per slot), modifiers, demo gift cards, events enquiry, SEO and schema. |
| `wordpress/wp-content/plugins/eo-reservations` | Reservations table, availability with a per-date lock against double booking, REST API, cancel by token, admin day view, CSV export, Email log. |
| `playground/` | Local Playground CLI blueprint and serve script. |
| `blueprint.json` | Public browser blueprint. |
| `scripts/` | Media pipeline, PHP lint, PHPUnit runner, static export, Lighthouse, JS budget. |
| `tests/e2e`, `tests/static` | Playwright suites for the WordPress site and the static export. |

## Demo safeguards

- No real payments and no card fields: the only payment method is "Pay at pickup", labelled "Demo only, no payment taken".
- Gift cards issue `DEMO-XXXX-XXXX` codes with no value.
- **Customer emails are disabled and no email is sent.** Every `wp_mail()` call is short-circuited and written to **Reservations → Email log**.
- Media comes only from Pixabay under the Pixabay Content License; see `assets/credits.md`.
- `prefers-reduced-motion` turns off the video, embers, scroll animation, smooth scroll and magnetic buttons.

## Commands

```sh
pnpm build            # theme assets (Vite)
pnpm serve            # Playground CLI on :9400 with the theme and plugins mounted and demo content seeded
pnpm lint             # ESLint + PHP syntax check
pnpm test:php         # PHPUnit through Playground's PHP runtime
pnpm test:e2e         # Playwright (starts the Playground server itself)
pnpm budget           # gzip size of the JS each page can load
pnpm export:static    # crawl the running site into static-export/
pnpm test:static      # Playwright checks for the static export
pnpm lighthouse       # node scripts/lighthouse.mjs <baseUrl> <label>
```

## Honest limits

See [docs/REPORT.md](docs/REPORT.md) for real test counts, Lighthouse scores and what doesn't work. In short:

- Playground runs PHP in WebAssembly with SQLite, so server response time is 1–2.5 s.
- The public Playground site resets when the tab closes.
- The static export is a read-only preview: ordering, booking, gift cards and enquiries link back to the Playground version.

## License

Code is released under the [MIT License](LICENSE). Photos and video are under the Pixabay Content License and are credited in [assets/credits.md](assets/credits.md). The fonts are under the SIL Open Font License (see the theme's `assets/fonts`).
