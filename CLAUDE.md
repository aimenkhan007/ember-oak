# Ember & Oak: working rules

Ember & Oak is a **demo restaurant, fictional brand**. These rules apply to every change.

- Fictional restaurant and data only: name, address, phone, staff, dishes and reviews are invented.
- Every page shows the notice "Demo restaurant, fictional brand". Sample reviews are labelled sample content.
- No real payments and no card fields anywhere. Orders use the "Pay at pickup" method; gift cards use demo codes with no value.
- No outgoing emails. Mail is short-circuited and written to the Email log screen.
- No copied images, text or logos from any real restaurant or client site. Media comes only from Pixabay, Pexels, Unsplash or Coverr, with a line in `assets/credits.md`.
- Free tools only.
- Respect `prefers-reduced-motion`: no video, particles, pinning, smooth scroll or magnetic effects under it.
- Keyboard accessible: every control reachable and operable without a mouse, visible focus.
- Text contrast at least 4.5:1.
- One phase at a time (E0 to E8). Run `pnpm lint` and the tests before finishing a phase.
- Report real numbers only: test counts, bundle sizes and Lighthouse scores come from real runs.
- Attribution line, used exactly: "Independent demo inspired by restaurant and e-commerce sites I have built. Fictional restaurant and data."

## Layout

- `wordpress/wp-content/themes/ember-oak`: custom theme (classic PHP templates + theme.json). JS/CSS source in `src/`, Vite output in `dist/` (committed so Playground can run it without a build).
- `wordpress/wp-content/plugins/eo-core`: Dish post type, seeding, WooCommerce pickup customisation, gift cards, SEO and schema.
- `wordpress/wp-content/plugins/eo-reservations`: reservations table, availability logic, REST API, admin screens, email log.
- `playground/`: local Playground CLI blueprint and server script. `blueprint.json` at the root is the public browser blueprint.
- `scripts/`: media pipeline, PHP lint and PHPUnit runners, static export, Lighthouse, JS budget.
- `tests/e2e`: Playwright tests.

## Commands

- `pnpm build`: build theme assets.
- `pnpm serve`: start WordPress Playground CLI on http://127.0.0.1:9400 with the theme and plugins mounted and demo content seeded.
- `pnpm lint`: ESLint + PHP syntax check.
- `pnpm test:php`: PHPUnit (pure PHP, no WordPress) through Playground's PHP runtime.
- `pnpm test:e2e`: Playwright (starts the Playground server itself).
