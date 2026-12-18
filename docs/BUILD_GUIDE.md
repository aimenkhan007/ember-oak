# Ember & Oak Build Guide (WordPress + WooCommerce)

Transcribed from the original PDF brief (Dec 12, 2026, Digital X) so the repo carries the plan.

## Plan and design brief

Ember & Oak is a fictional wood-fired restaurant. The site sells the feeling first, a warm dark room with fire in it, then makes the next step easy: book a table, order pickup, buy a gift card. It is built as a WordPress custom theme with WooCommerce and one small custom plugin for reservations.

### Audience and goal

Diners aged 25 to 45 who decide on their phone, often an hour before eating. The page must show the menu, the vibe and a Book a table button within 5 seconds, and the booking must take under a minute.

### Look and feel

- **Palette:** charcoal `#14110F`, deep oak `#2A1D14`, ember orange `#E4572E`, warm gold `#D9A441`, cream `#F3E9DC`. Body text cream on charcoal (check 4.5:1), buttons ember with charcoal text.
- **Type:** DM Serif Display for headings, Manrope for body, self-hosted. Large headlines, generous spacing.
- **Signature effects (each one earns its place):**
  1. A short looping hero video of fire and food, with a still poster for slow connections and reduced motion.
  2. Glowing ember particles drawn on a small canvas behind the hero text (Three.js or plain canvas, under 40 KB, paused when off screen).
  3. A scroll-pinned story section, From fire to plate, in four steps that change as you scroll (GSAP ScrollTrigger).
  4. Dish cards that lift and reveal ingredients on hover or focus.
  5. A magnetic Book a table button and a smooth page transition.
- **Rules:** every effect turns off under `prefers-reduced-motion`, nothing plays sound, the page stays fast on a mid-range phone, and keyboard users can reach every control.

### Pages and features

| Page | What is on it |
| --- | --- |
| Home | Hero video and embers, Book a table and Order pickup buttons, pinned story, menu highlights, gallery, hours and location, sample reviews (labelled), gift card banner |
| Menu | Categories, dietary filters (vegetarian, vegan, gluten-free, spicy), dish cards with a detail modal, Add to order buttons |
| Order pickup | WooCommerce cart drawer, modifiers (spice level, sides), pickup time slots with capacity, order notes, order confirmation |
| Reservations | Date, party size, time slots from live availability, special requests, confirmation page with a manage link |
| Gift cards | A WooCommerce product with amounts, a message and a generated demo code |
| Events and private dining | Capacity, sample packages, enquiry form |
| About, Contact | Story, hours, map link, parking, accessibility notes |

### Ground rules

- Fictional restaurant, address, staff and reviews. Label every page Demo restaurant, fictional brand. Sample reviews are marked as sample content.
- No real payment, ever: orders use a Pay at pickup method and gift cards use a demo code. No card details are collected anywhere.
- No copied text, photos or logos from any real restaurant or from your client sites.
- Attribution line: "Independent demo inspired by restaurant and e-commerce sites I have built. Fictional restaurant and data."
- Skills shown: custom WordPress theme, WooCommerce customisation, a custom plugin with its own database table and REST API, availability logic, GSAP and canvas effects, schema and local SEO, accessibility, performance.

## Images and video

Free sources: Pexels and Unsplash (free for commercial use without attribution), Pixabay (own free licence), Coverr (free stock video). Read each licence on download. Do not use images with identifiable faces in a way that suggests they work at the restaurant; avoid visible brand names and logos. Mark AI images in `credits.md`.

### Shot list

| Slot | Count | Size | Search words | Notes |
| --- | --- | --- | --- | --- |
| Hero video | 1 | 1920x1080, 8 to 12 s, under 6 MB | wood fired oven flames, pizza oven fire, chef grilling flames | Slow, no faces, no logos. Also export a still poster JPG |
| Dining room | 3 | 2400x1600 | dark restaurant interior warm light, candlelit dining table, restaurant bar moody | Empty or softly blurred room |
| Kitchen and fire | 3 | 2400x1600 | open kitchen fire, charred vegetables on grill, hands plating food | Hands only, no faces |
| Starters | 4 | 1600x1600 | burrata tomato plate, charred octopus, grilled flatbread dip, roasted cauliflower | One consistent dark background if possible |
| Mains | 6 | 1600x1600 | grilled steak sliced, wood fired pizza, roasted whole fish, lamb chops, mushroom risotto, grilled chicken thighs | Overhead or 45 degree angle |
| Sides and desserts | 4 | 1600x1600 | roasted potatoes rosemary, grilled corn, chocolate dessert dark, tart with berries | |
| Drinks | 2 | 1600x1600 | cocktail dark bar, red wine glass candlelight | |
| Story steps | 4 | 1600x1000 | wood logs stacked, fire embers close up, cast iron pan, plated dish | Used in the scroll-pinned story |
| Gift card and events | 2 | 1600x1000 | restaurant table set for event, gift card with ribbon | |
| Open Graph image | 1 | 1200x630 | made from the hero poster plus the logo | Claude Code makes it |

About 30 images and 1 video. Compress to WebP at 80 percent quality, 3 sizes each, no image over 200 KB on a phone.

Rules for collection: no recognisable faces, no visible brand names or logos, no text in the image, consistent warm dark look. WebP in 3 sizes (480, 960, 1600 wide), video H.264 under 6 MB at 1080p with a JPG poster, `assets/credits.md` with source URL, photographer, licence and date for every file. Never download from sites other than Pexels, Unsplash, Pixabay or Coverr, never use an image whose licence is unclear. Do not commit originals larger than 5 MB.

## Build phases

One phase at a time. Repo name: `ember-oak`.

- **E0 setup:** repo structure (`wordpress/wp-content/themes/ember-oak`, `wordpress/wp-content/plugins/eo-reservations`, `wordpress/wp-content/plugins/eo-core`, `assets/`, `docs/`), CLAUDE.md with the rules, .gitignore, credits file, README stub. Commit.
- **E1 theme foundation:** custom theme, no page builder. theme.json palette, self-hosted DM Serif Display and Manrope, fluid type and spacing. Header with Book a table button and Order pickup link, accessible mobile drawer, footer with hours and demo notice, skip link, focus styles, 404, search and page templates. Small Vite build. Hidden pattern library page (buttons, cards, form fields, headings).
- **E2 menu content model:** Dish CPT in eo-core, course and dietary taxonomies, meta for price, spice level, short story, ingredients. 28 fictional dishes seeded by WP-CLI or JSON importer, mirrored as WooCommerce simple products linked to the Dish posts. Menu page with category tabs, dietary filter chips, dish cards, detail modal that traps focus and closes with Escape.
- **E3 cinematic home page:** hero video with poster, ember canvas (<40 KB, paused off screen, off for reduced motion), Book a table and Order pickup buttons. Pinned story From fire to plate (GSAP ScrollTrigger and Lenis). Menu highlights carousel (swipe, arrow keys), gallery with lightbox, hours and location, sample reviews, gift card banner. Lazy-load below the fold, poster-only on Save-Data, home JS under 150 KB gzipped (report the real number).
- **E4 WooCommerce pickup ordering:** pickup only, no shipping, no billing address, no card gateways; single Pay at pickup method ("Demo only, no payment taken"). Cart drawer, modifiers (spice level, priced add-ons), required pickup time (15-minute slots, opening hours, prep buffer, 8 orders per slot enforced on the server). One-page checkout, order confirmation page, simple order status page. Disable all customer emails (noted in README). Style WooCommerce, notices included.
- **E5 reservations plugin:** custom table with dbDelta (date, time, party size, name, email, phone, notes, status, token). Settings for opening hours, slot length, seating capacity, max party size. Pure PHP availability class with PHPUnit tests (capacity, party sizes, closed days, last seating, two bookings racing for the last seats; transaction or unique lock so overbooking is impossible). REST endpoints for availability and booking with nonces, rate limiting and validation. Accessible front-end form, confirmation page with manage link that can cancel by token. Admin day view, status changes, CSV export. No real emails; visible Email log screen.
- **E6 gift cards and events:** Gift card product with preset amounts, recipient name and message; demo code on order completion and a printable gift card page, clearly marked as having no value. Events and private dining page with sample packages and an enquiry form posting to a free form endpoint (Web3Forms or Formspree) set by an environment variable, with honeypot and demo notice.
- **E7 SEO, schema and speed:** titles, meta descriptions, Open Graph images, sitemap, robots. Restaurant JSON-LD (name, cuisine, hours, hasMenu, reservation URL, marked as demo, no fake ratings), Menu and MenuItem markup, breadcrumbs, FAQ schema. Image optimisation (srcset, WebP, lazy loading, dimensions), preload two fonts, defer GSAP and particles. Lighthouse mobile and desktop for home, menu, reservations; report real scores.
- **E8 tests, export and polish:** Playwright tests for menu filters, dish modal keyboard behaviour, adding a dish with modifiers to the cart, pickup slot capacity, a successful reservation, last seat taken (second booking refused), cancel by token, reduced motion (no video, no particles), axe checks on home, menu, reservation and checkout. Static export with Simply Static for marketing pages. WordPress Playground blueprint (blueprint.json) installing the theme, WooCommerce and both plugins with demo content. Report what works in each version.

## Publishing and honest limits

| Version | What works | Where it lives |
| --- | --- | --- |
| Static export | Home, menu, story, gift card and events pages; ordering and booking link to the Playground version | Cloudflare Pages or Vercel, free |
| WordPress Playground | The real WordPress: cart, pickup slots, reservations, admin screens; data resets on reload | Linked as "Try the full demo" |
| Code | Theme, plugins, tests, README | Public GitHub repo |
| Walkthrough video | 30 to 45 s: hero, menu filter, order with modifiers, reserve, last seat refused | Portfolio and LinkedIn |

Limits: demo restaurant, fictional brand; no payments, no real emails, no real bookings; Playground resets on reload; reviews are sample content; images are stock with credits in the repo.

### Checklist

- [ ] Name Ember & Oak checked for real restaurants in the target area
- [ ] Every image and video has a licence line in assets/credits.md
- [ ] No real payment fields, no card numbers, emails disabled
- [ ] Every page says Demo restaurant, fictional brand; reviews labelled sample
- [ ] Test counts and Lighthouse scores come from real runs
- [ ] Video, particles and animations off under reduced motion
- [ ] Attribution line used exactly as in the Plan
