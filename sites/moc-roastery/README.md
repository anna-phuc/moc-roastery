# Mộc Roastery

A small-batch Vietnamese specialty coffee shop (roasted in Da Lat), built on WordPress + WooCommerce with a
hand-coded Storefront child theme (`moc-child`) and a small logic plugin (`moc-core`).
Portfolio demo website – not a real business.

- Local URL: http://localhost:8881
- Static preview (Vercel): https://moc-roastery.vercel.app/ – catalogue and content; the contact and newsletter forms are a demo there (they validate and confirm but send and store nothing); cart, checkout, My Account and search run in the full WordPress build (see *Run it locally* in the [repository README](../../README.md)).

## Screenshots

| Home (desktop) | Home (mobile) | Product page (mobile) |
| --- | --- | --- |
| ![Home, desktop](docs/screenshots/home-desktop.jpg) | ![Home, mobile](docs/screenshots/home-mobile.jpg) | ![Product page, mobile](docs/screenshots/product-mobile.jpg) |

| Shop filtered: Coffee Beans + Light roast | Product page (desktop) | Contact form |
| --- | --- | --- |
| ![Shop with filters](docs/screenshots/shop-filter-desktop.jpg) | ![Product page, desktop](docs/screenshots/product-desktop.jpg) | ![Contact page](docs/screenshots/contact-desktop.jpg) |

Screenshots of the full WordPress build (local, reduced motion). Case study: `docs/CASE-STUDY.md`.

## Facts

- Stack: WordPress 7.x, PHP 8.2 (the binary bundled with the LocalWP app), SQLite (Database Integration plugin),
  WooCommerce 11 (posts storage for orders, HPOS off), Storefront 4.6 (parent theme). No page builder, no Docker, no Git
  inside the build.
- Prefix `moc_` (functions `moc_core_*` in the plugin, `moc_child_*` in the theme), text domain `moc`.
  Language en_US, currency USD, taxes off.
- Comments and product reviews are switched off (cross-site requirement 6).
- Shop data: 13 published products (8 variable coffees with 9 variations each, 2 drip bags – one sold out –,
  2 gear items, 1 gift combo sold as one simple product at $78 – grouped at first, changed in change request CR-01.8 so the page has a single quantity box), 4 categories, 4 global attributes (Origin, Roast, Flavor notes, Brew method),
  coupons `MOC10` (10 % off) and `FREESHIP`, shipping US flat $6 / International $15, free from $50.

## Layout

```
sites/moc-roastery/
  wp-content/themes/moc-child/     child theme (templates, CSS/JS, WooCommerce display hooks, template overrides)
  wp-content/plugins/moc-core/     logic plugin (safe WooCommerce defaults, product meta, shortcodes, filters, forms, SEO)
  seed/setup.sh                    configuration (plugins, theme, permalinks, locale, timezone, site name, HPOS off)
  seed/setup-woo.php               store configuration (currency, shipping zones, payments, coupons, cart/checkout pages, emails)
  seed/setup-payments.php          Stripe test mode / PayPal sandbox defaults (no keys)
  seed/plugins-config.php          WP Super Cache settings (wp-content/wp-cache-config.php)
  seed/seed.sh                     content (attributes, categories, author, images, products, pages, menus)
  seed/lib.php                     shared helpers of the PHP seed files
  seed/seed-media.php              fictional author linh.pham + image library (seed/images, data/images.json)
  seed/seed-products.php           attributes, categories and the 13 products
  seed/seed-pages.php              15 pages (data/pages/*.md), front page, privacy page, menus (data/site.json)
  seed/data/                       products.json, pages/*.md, images.json, site.json
  seed/images/                     photos (Unsplash) and product illustrations (WebP exported from SVG)
  seed/tools/export-product-images.mjs  re-exports the product illustrations from design/assets/products
  tools/minify-css.mjs             builds moc-child/assets/css/main.min.css from main.css
  composer.json, phpcs.xml.dist    coding-standards tooling (development only; vendor/ is git-ignored)
  qa/                              QC evidence (screenshots, JSON lines) written by the Playwright specs in /qa/tests
  design/                          tokens, wireframes, images and icons from the design stage
  handoff/                         PLAN, design, build log, QC, security and review reports, RELEASE (owner's steps)
```

## Install from scratch (local)

Run from the project root (the folder that contains `scripts/`):

```bash
bash scripts/setup-site.sh moc-roastery     # WordPress + SQLite in runtime/moc-roastery, admin user in sites/moc-roastery/.env
bash scripts/serve.sh moc-roastery          # keep running in its own terminal tab (http://localhost:8881)
bash sites/moc-roastery/seed/setup.sh       # plugins, theme, options, store configuration, page cache
bash sites/moc-roastery/seed/seed.sh        # attributes, categories, products, pages, menus
```

All scripts are idempotent: running them again changes nothing that is already correct and never deletes data
(sample content is moved to draft, not deleted). `setup.sh` only activates the allowed plugins; on a fresh machine
WooCommerce and Storefront come from wordpress.org, the other plugins listed below must already be in
`runtime/moc-roastery/wp-content/plugins/` (the project installs them once from wordpress.org).
Emails are written to `runtime/mail/moc-roastery/*.eml` and never leave the machine (mu-plugin `no-outbound-mail.php`).

Check after installing: `bash qa/scripts/check-php-log.sh moc-roastery` (no PHP warning/notice),
`bash scripts/wp.sh moc-roastery post list --post_type=product --post_status=publish --format=count` → 13,
and the pages `/`, `/shop/`, `/product/da-lat-honey-arabica/`, `/cart/`, `/contact/` answer 200.

## Plugins

Only WooCommerce-related plugins, the platform plugins and the four plugins allowed for every site are active
(`plan/cross-site-requirements.md` §7). Everything else (SEO, forms, filters, redirects, front-end tuning) is
hand-coded in `moc-core` / `moc-child`.

| Plugin | Role | Local settings (set by `seed/setup.sh`) |
| --- | --- | --- |
| WooCommerce 11.3 | shop, cart, checkout, orders, emails | classic cart/checkout shortcodes, posts order storage, WooCommerce Admin/marketplace/tracking off (`moc-core/includes/woo-safe.php`), order attribution off |
| WooCommerce Stripe Gateway 11.2 | card payments | test mode, no keys (hidden at checkout until the owner adds test keys) |
| WooCommerce PayPal Payments 4.2 | PayPal | sandbox + manual connection, no credentials; front-end assets only once connected |
| SQLite Database Integration | database driver | never deactivate (it provides `db.php`) |
| UpdraftPlus 1.26 | backup | manual backups only, stored in `wp-content/updraft/`, no remote storage, no e-mail, keep 2 |
| Two Factor 0.17 | 2FA | active; nobody is forced to use it (each user can enable it in their profile) |
| Limit Login Attempts Reloaded 3.4 | login limits | local mode (no cloud app), default limits, lockouts only logged, no digest e-mails |
| WP Super Cache 3.1.5 | page cache | see "Page cache" below |

`akismet` and `hello` (WordPress defaults) are inactive and unused.

## Payments (test mode only)

Cash on Delivery (default) and Cheque work without any keys. `seed/setup-payments.php` puts Stripe in test mode
(`testmode` = yes, disabled while it has no keys) and PayPal in sandbox + manual connection. No script reads `.env`
or writes a key. Until the owner adds credentials, neither gateway appears at checkout.

To try them (owner, by hand – see `handoff/RELEASE.md`):
1. Stripe: in your own Stripe account switch to *Test mode* → Developers → API keys; copy `pk_test_…` and
   `sk_test_…` into wp-admin → WooCommerce → Settings → Payments → Stripe (test keys), enable it, then pay
   with card `4242 4242 4242 4242`, any future expiry date, any CVC.
2. PayPal: in developer.paypal.com create a sandbox app; paste the sandbox client ID and secret in
   WooCommerce → Settings → Payments → PayPal (Sandbox, manual connection); pay with a sandbox buyer account.
Never paste live keys.

## Hand-coded parts

The five parts the brief asks for, plus the rest of the shop experience:

| Feature | Where |
| --- | --- |
| 1. Roast level and up to three flavor notes on every product card (global attributes), "Sold out" badge, "From" price | `moc-child/woocommerce/content-product.php`, `inc/product-card.php` |
| 2. Free-shipping progress bar in the cart and the mini-cart (threshold = the Free shipping method's minimum order amount in WooCommerce, by shipping zone; refreshed with the cart fragments; paid rates hidden once free shipping applies) | `moc-core/includes/free-shipping-bar.php` |
| 3. "Brew guide" product tab from custom product fields (`moc_brew_*` meta, nonce/capability-checked meta box) | `moc-core/includes/brew-guide-tab.php`, `meta-boxes.php` |
| 4. Shop filters (product type, roast, origin, brew method, price range, availability): plain GET form that works without JavaScript, AJAX grid update with history when JavaScript runs, chips, sort, grid/list view, pagination | `moc-core/includes/shop-filter.php`, `moc-child/template-parts/shop-filter.php`, `assets/js/shop-filter.js`, `shop-view.js`, `selects.js` |
| 5. `[moc_best_sellers limit="4"]` – best sellers ranked by WooCommerce `total_sales` | `moc-core/includes/shortcode-best-sellers.php` |
| Templates: header with mini-cart dropdown (custom logo or site title), footer (menus "Footer – Learn column" and "Footer (policies)"), home page = content of Pages › Home (blocks, see below), 404, compact checkout header, thank-you page, error notices | `moc-child/header.php`, `footer.php`, `front-page.php`, `inc/template-functions.php`, `woocommerce/` |
| Home page sections as editable blocks (category "Mộc Roastery"), the business settings page, SEO title/description box | `moc-core/includes/blocks.php`, `blocks/`, `includes/site-settings.php`, `includes/seo-fields.php` |
| Lean checkout (field order and labels, delivery notes, order summary), My account tweaks, branded multipart order emails | `moc-child/inc/checkout.php`, `assets/js/checkout.js`, `seed/setup-woo.php` |
| Product page: option selects, one quantity box with −/+ buttons, sticky "Add to cart" bar on phones, related products | `moc-child/inc/product.php`, `inc/motion.php`, `assets/js/product.js`, `shop-ui.js` |
| Contact form and one-row newsletter form: nonce, honeypot, signed time stamp fetched from an uncached endpoint (works on cached pages), rate limit per hashed IP, PRG redirect, e-mail to the site admin, stored as private Inquiries in wp-admin | `moc-core/includes/form-helpers.php`, `form-contact.php`, `form-newsletter.php`, `inquiry.php`, `assets/js/form-stamp.js` |
| SEO (no SEO plugin): one meta description per view, canonical for shop and taxonomy archives, Open Graph, robots rules (`noindex` for form results, cart, checkout, account), JSON-LD `Organization` + `brand` added to WooCommerce's own `Product`/`BreadcrumbList`, leaner core sitemap (no users, no inquiries, no noindex pages) | `moc-core/includes/seo.php` |
| Motion: card hover, scroll reveal, back to top, parallax banner; all off with `prefers-reduced-motion`; never on the hero/LCP | `moc-child/inc/motion.php`, `assets/js/motion.js`, `main.css` section 15/22 |
| Hardening: XML-RPC off, no generator tag, author archives 404 unless the author has public posts, lost-password answer never reveals whether an account exists | `moc-core/includes/hardening.php`, `author-privacy.php` |
| Price sort by the price shown on the card ("From" = lowest variation) | `moc-core/includes/prices.php` |

Naming: plugin functions `moc_core_*`, theme functions `moc_child_*`, hooks/options/meta `moc_*`; the theme calls
plugin functions only behind `function_exists()`/`shortcode_exists()`.

## Editing content in wp-admin

Everything a shop owner changes day to day is edited in wp-admin – no code. Saving a value empties the page
cache (WP Super Cache), so the change shows at once.

| What | Where |
| --- | --- |
| Home page: hero (heading, text, buttons, three facts, photo), best sellers (heading, text, link, number of products), "How we roast" text and photo, customer quotes, newsletter band text and photo | **Pages › Home** (block editor). Click a text and type – the editor shows the page with the site's own fonts and colours. Links: select the button → the link icon. Photos: select the block → Replace (toolbar); the image description (alt text) is in the right sidebar. |
| Logo | **Appearance › Customize › Site Identity › Logo** (a wide PNG/SVG-like image, shown up to 240 px wide in the header and footer). Without a logo the bean mark + **Site Title** is shown (first word large, the rest small). |
| Shop name in the header/footer, emails and page titles | **Settings › General › Site Title** |
| "Learn" column of the footer (title and links) | **Appearance › Menus** › menu "Learn", location *Footer – Learn column*. The menu name is the column title. If no menu is assigned, the old fixed list is shown. |
| Policy links at the bottom of the footer | **Appearance › Menus** › location *Footer (policies)* |
| Short text under the "Shop" title | **Pages › Shop › Excerpt** (sidebar › Excerpt). Empty = no text. |
| Brew Guides list (title + one-line summary of each guide) | Automatic: every child page of *Brew Guides*, in the order of **Page Attributes › Order**; the summary is each guide's **Excerpt**. Block *Child pages list* (or `[moc_child_pages]`). |
| Search-engine title and description of a page, post or product | Box **"Search engine title and description"** under the editor (empty = automatic; counters show 70 / 160 characters). Same meta key `moc_meta_description` as before. |
| Filter group names on the Shop page (Roast, Origin, Brew method…) | **Products › Attributes** › edit the attribute name |
| Announcement bar (on/off, message, second message, optional link) | **Settings › Mộc Roastery** › Announcement bar |
| Order handling time ("48 hours"), thank-you message, empty cart message | **Settings › Mộc Roastery** › Orders |
| Contact form topics (one per line, 1–12; the first is preselected), reply promise, contact success message, newsletter success message | **Settings › Mộc Roastery** › Forms. Empty text field = the default sentence. |
| Contact email, street address, city, country, opening hours (Contact page and search-engine data), footer introduction | **Settings › Mộc Roastery** › Contact and footer |
| Free shipping minimum ($50) – announcement bar, hero, product pages, cart bar, Shipping & Returns, meta descriptions | **WooCommerce › Settings › Shipping** › (zone) › Free shipping › Minimum order amount. This is the only place; the old option `moc_free_shipping_threshold` is no longer used. |
| Main menu, products, categories, other pages | Appearance › Menus, Products, Pages (unchanged) |

**Blocks** (inserter › category "Mộc Roastery", since moc-core 0.9.0; dynamic blocks printed by PHP with the theme's
markup, so the front page looks exactly as before):

| Block | Edit on the canvas | Sidebar |
| --- | --- | --- |
| *Hero (heading, buttons, photo)* (+ *Hero fact* ×3 inside) | heading, text, 2 buttons, facts, photo | heading level; "Load the photo first" (on only for the hero at the top of the page – it is the page's largest image); alt text; fact icon |
| *Best sellers section* (+ *Best-selling products* grid) | eyebrow, heading, link | number of products (1–12); the product grid is a live preview (ranked by sales) |
| *Photo and story* | eyebrow, heading, lead, text, button, photo | alt text |
| *Customer quotes* (+ *Customer quote* inside) | each quote, name, place; add/remove quotes with + and the block toolbar | – |
| *Newsletter band* | eyebrow, heading, text, background photo | show/hide the form; the form texts come from Settings › Mộc Roastery |
| *Contact form*, *Newsletter sign-up form*, *Free shipping progress bar*, *Child pages list* | preview | where the texts and threshold are edited |

The hero contains the page's H1 – use it only at the top of a page that does not print its own title. Text fields
accept the inline shortcodes below (shown as typed in the editor; the sidebar shows the result). The old block
patterns are no longer registered (files kept in `moc-core/patterns-archived/`); `moc-child/inc/blocks.php` is no
longer loaded.

**Translating** (text domain `moc`): templates `moc-core/languages/moc.pot` and `moc-child/languages/moc.pot`.
Open one in Poedit (or Loco Translate), translate, save as `moc-<locale>.po/.mo`, e.g. `moc-vi.mo`, into
`wp-content/languages/plugins/` (plugin) and `wp-content/languages/themes/` (theme). Rebuild the templates after
changing strings: `bash scripts/wp.sh moc-roastery i18n make-pot <plugin or theme dir> <dir>/languages/moc.pot
--skip-block-json --exclude=patterns-archived,vendor,languages`. Block titles/descriptions from `block.json` are not
in the .pot (`--skip-block-json` avoids a network download) – add them in Poedit by hand if needed. Texts typed in
blocks, settings and menus are content: translate them in wp-admin.

**Seed and edits made in wp-admin**: `seed/seed.sh` never overwrites a page edited in wp-admin – a page whose seed
file changed but that was edited after the last seed is reported as "kept (edited in wp-admin)". To reset the seeded
pages to the seed files anyway: `bash scripts/wp.sh moc-roastery eval-file sites/moc-roastery/seed/seed-pages.php
sites/moc-roastery/seed/data force`. The home page content is in `seed/data/pages/home.json` (block attributes); the
Shop lead is the `excerpt` of `page-shop` in `seed/data/site.json`.

**Shortcodes** (Shortcode block, or inside any paragraph, list or table cell):

| Shortcode | Prints |
| --- | --- |
| `[moc_free_shipping_threshold]` / `[moc_free_shipping_threshold zone="Rest of world"]` | Free shipping minimum, e.g. "$50" (lowest of all zones, or one zone) |
| `[moc_free_shipping_bar]` | The free shipping progress bar (only when the cart has items) |
| `[moc_handling_time]` | "48 hours" |
| `[moc_email]` (`link="1"` for a mailto link), `[moc_address]`, `[moc_hours]` | Contact details from Settings › Mộc Roastery |
| `[moc_best_sellers limit="4"]`, `[moc_newsletter_form]`, `[moc_contact_form]` | Best sellers, newsletter form, contact form |

The inline shortcodes (threshold, handling time, email, address, hours) also work in the announcement messages and
in page meta descriptions (custom field `moc_meta_description`). If free shipping by order amount is switched off,
`[moc_free_shipping_threshold]` prints nothing and the cart bar disappears – rewrite the announcement message and
the hero fact that mention it.

## Page cache and front-end weight (T25)

WP Super Cache 3.1.5 in simple/PHP mode (`seed/plugins-config.php`; `php -S` has no mod_rewrite): pages live
30 minutes (≤ 1 hour, so the nonces and signed time stamps of cached forms stay valid) and are stored and sent
gzip-compressed. Never cached: logged-in users, URLs with a query string (form results `?moc_status=`,
`?add-to-cart=`, filters, sorting), `/cart/`, `/checkout/`, `/my-account/` (WooCommerce also sends no-cache
headers there), and any visitor who carries a WooCommerce cart/session cookie. Requests with `X-Static-Export: 1`
bypass the cache only on a local install (`moc-core/includes/wpsc-static-export.php`). New inquiries do not empty
the cache. Check: load a page twice, `curl -s -D - -o /dev/null http://localhost:8881/shop/ | grep -i x-wp-super-cache`.

Front end (`moc-child/inc/performance.php`, `functions.php`), with the page looking exactly the same:
- the theme stylesheet is minified (`tools/minify-css.mjs`) and printed inline in `<head>`, so it travels inside
  the compressed cached page (the local PHP server sends `.css` files uncompressed);
  on a host that compresses and caches static files, `add_filter( 'moc_child_inline_main_css', '__return_false' );`
  switches back to a `<link>`; `SCRIPT_DEBUG` always uses the readable `main.css`;
- Storefront's icon-font CSS (80 KB + an 80 KB font, used only for breadcrumb chevrons, pagination arrows, the
  gallery zoom icon and the password eye) loads after the page `load` event and the first paint, at its normal place in the cascade;
  the boxes it sizes are repeated in `main.css`, so nothing moves when it arrives; visitors without JavaScript
  get it as a normal stylesheet;
- no emoji script, no jquery-migrate, jQuery and WooCommerce scripts deferred, no cart-fragments request on every
  page view, no Storefront header-cart/handheld/brands scripts, no order-attribution tracking, PayPal assets only
  once PayPal is connected, Storefront block styles only on pages with blocks;
- images: width/height on every image, `srcset`/`sizes`, WebP product images; the LCP image is eager with
  `fetchpriority="high"`; other product-gallery slides and cards that fade in on scroll load lazily; the product
  gallery shows its first image before WooCommerce's slider script runs (with room kept for the thumbnail row);
- two font files preloaded (Playfair Display + Be Vietnam Pro latin), all fonts self-hosted with `font-display: swap`.

Local Lighthouse (mobile, simulated slow 4G, `php -S` without compression) – see `handoff/BUILD-LOG.md` T25 for
every run: `/shop/` Performance ≥ 80 (gate), Accessibility/SEO/Best practices 100. PageSpeed on real hosting is a
manual step after deployment (`handoff/RELEASE.md`).

## Development tools

- **Coding standards (PHPCS + WPCS 3, PHPCompatibilityWP)** – from `sites/moc-roastery/`, with the PHP 8.2 and
  Composer bundled with LocalWP (`source scripts/env.sh` from the project root sets `$WPP_PHP`):

  ```bash
  source ../../scripts/env.sh
  "$WPP_PHP" /Applications/Local.app/Contents/Resources/extraResources/bin/composer/composer.phar install
  "$WPP_PHP" vendor/bin/phpcs      # rule set: phpcs.xml.dist (WordPress, text domain moc, prefixes moc_core / moc_child)
  "$WPP_PHP" vendor/bin/phpcbf     # automatic fixes
  ```

  `composer install` only downloads development packages from packagist.org into `vendor/` (git-ignored, outside
  the theme and plugin folders, never deployed). The theme and plugin pass with 0 errors and 0 warnings; each
  `phpcs:ignore` comment states why. WooCommerce template overrides in `moc-child/woocommerce/` keep WooCommerce's
  own hooks, variable names and `woocommerce` text domain (as in the original templates), so `phpcs.xml.dist` skips
  only the prefix and text-domain checks in that folder.
- **Minified CSS** – edit `moc-child/assets/css/main.css`, then run `node sites/moc-roastery/tools/minify-css.mjs`
  from the project root. The theme uses `main.min.css` only when it is at least as new as `main.css` and
  `SCRIPT_DEBUG` is off, so a forgotten rebuild falls back to the readable file instead of stale CSS.
- **Tests (Playwright, `qa/`)** – `cd qa && SITE=moc-roastery npx playwright test -c playwright.moc-layout.config.ts`
  (QC layout suite), `-c playwright.moc-cache.config.ts` (forms and cart on cached pages),
  `-c playwright.moc-checkout.config.ts` (orders; `MOC_PLACE_ORDER=1` needed to place real test orders).

## Security basics

- `DISALLOW_FILE_EDIT` is `true` (set and checked by `seed/setup.sh`); no user is called `admin`; public pages are
  owned by the fictional author `linh.pham`, so no admin login appears in `/author/…` URLs, the REST users list or
  the sitemap (`/?author=N` and authors without public posts return 404).
- Forms: nonce, honeypot, signed time trap (≥ 3 s), server-side validation, rate limit per hashed IP, escaped
  output, sanitized input; Inquiries are private (only administrators can read them, nobody can create them by hand).
- Login limits (Limit Login Attempts Reloaded) and optional 2FA (Two Factor) are active. On real hosting: turn on
  2FA for the administrator, use a strong password, schedule off-site backups, block `readme.html`, `license.txt`,
  `xmlrpc.php`, dotfiles, `*.log`, `*.sql`, `*.zip`, `wp-config.php`, and turn `WP_DEBUG_LOG` off (`handoff/RELEASE.md`).
- No API key, password or secret is stored in the code or the seed; `.env` (admin account) is git-ignored.

## Static copy (Vercel) – limits

The public copy is a static export of this WordPress site (`bash scripts/static-export.sh moc-roastery`, run after
review) in `static/moc-roastery/`. It looks the same, but nothing that needs PHP works there: cart, checkout,
My account, the AJAX shop filters (the filter form reloads to the unfiltered page), contact and newsletter forms,
search and the WordPress admin. "Add to cart" buttons are only for show, and the cart, checkout and account links
open the 404 page (with the same "static preview" banner). Latest export (review, relative base): 51 HTML pages
(home, shop + page 2, 13 products, 4 categories, attribute archives, brew guides, 7 info pages, 404), 0 `localhost` links.
Lighthouse mobile of the static copy behind a gzip server: home 92, shop 97, product page 94 (SEO 85 until the copy
is exported again with `STATIC_BASE_URL`, which makes canonical and robots absolute).

## Image credits

All seeded images live in `seed/images/` and are imported once by `seed/seed.sh` (alt texts in `seed/data/images.json`).

Photos (`seed/images/photos/`, copied from `design/assets/`): Unsplash License (https://unsplash.com/license),
free for commercial use; resized to ≤ 1400 px, each under 250 KB. No recognisable people, logos or watermarks.

| File | Photographer | Source |
| --- | --- | --- |
| hero-pour-over.jpg | Marie G. | https://unsplash.com/photos/hot-water-pouring-into-a-pour-over-coffee-filter-a0v-gPTSopg |
| roasting-beans-scoop.jpg | Tim Mossholder | https://unsplash.com/photos/coffee-roasting-in-playa-del-carmen-YC6RVdoTtIk |
| beans-closeup.jpg | Mike Kenneally | https://unsplash.com/photos/coffee-bean-lot-TD4DBagg2wE |
| coffee-cherries-harvest.jpg | The Manh | https://unsplash.com/photos/hands-harvesting-ripe-coffee-cherries-from-branches-qlT4S7j_reg |
| pour-over-brewer.jpg | Nadia Valko | https://unsplash.com/photos/pouring-hot-water-over-coffee-grounds-in-a-pour-over-brewer-F0XGFD9Z1Uk |
| steaming-cup-wood.jpg | Charmil Gandhi | https://unsplash.com/photos/steaming-cup-of-coffee-on-a-wooden-table-MK60jE_6zXU |
| beans-in-sack.jpg | Tina Guina | https://unsplash.com/photos/shallow-focus-photography-of-coffee-beans-in-sack-obV_LM0KjxY |
| beans-wooden-table.jpg | Anastasiia Chepinska | https://unsplash.com/photos/brown-coffee-beans-on-brown-wooden-table-lcfH0p6emhw |
| espresso-portafilter.jpg | Nathan Dumlao | https://unsplash.com/photos/espresso-pouring-from-portafilter-So7cyDtlmls |

Product images (`seed/images/products/*.webp`, 800×800): hand-drawn SVG illustrations made for this project
(`design/assets/products/`, no real packaging or brand), exported to WebP with
`node sites/moc-roastery/seed/tools/export-product-images.mjs` (system Chrome via Playwright from `qa/node_modules`,
labels set in the self-hosted fonts). The two drip-box images are label/colour variants of `drip-box.svg`.

Fonts: Playfair Display and Be Vietnam Pro, SIL Open Font License 1.1 (self-hosted). Icons: Lucide (ISC);
Storefront's bundled Font Awesome Free 5 (fonts SIL OFL 1.1, CSS MIT) for a few small glyphs.
Full design-stage list: `design/assets/CREDITS.md`.
