#!/usr/bin/env bash
# Seed content for Mộc Roastery. Idempotent: attributes, terms and categories are matched by slug,
# products by SKU + meta `moc_seed_key`; only missing items are created, changed values are updated.
# Nothing is deleted.
# Usage (from anywhere): bash sites/moc-roastery/seed/seed.sh
# Requires: seed/setup.sh has run (WooCommerce + moc-core active).
set -euo pipefail

SLUG="moc-roastery"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
SEED_DIR="$ROOT/sites/$SLUG/seed"

wp() { bash "$ROOT/scripts/wp.sh" "$SLUG" "$@"; }

echo "== Mộc Roastery seed =="

wp plugin is-active woocommerce || { echo "WooCommerce is not active – run seed/setup.sh first" >&2; exit 1; }
wp plugin is-active moc-core || { echo "moc-core is not active – run seed/setup.sh first" >&2; exit 1; }

# 1) Global attributes (Origin, Roast, Flavor notes, Brew method) + terms, product categories (T04)
wp eval-file "$SEED_DIR/seed-products.php" "$SEED_DIR/data/products.json" taxonomies

# 2) Fictional author linh.pham + image library (seed/images: product illustrations exported from
#    design/assets/products by seed/tools/export-product-images.mjs, photos credited in README.md)
wp eval-file "$SEED_DIR/seed-media.php" "$SEED_DIR/data/images.json" "$SEED_DIR/images"

# 3) Products: 8 variable coffees (9 variations each), 2 drip bags, 2 gear items, 1 grouped combo (T05, T06)
wp eval-file "$SEED_DIR/seed-products.php" "$SEED_DIR/data/products.json" products

# 4) Pages (seed/data/pages/*.md + WooCommerce pages adopted), front page, privacy page, menus (T07)
wp eval-file "$SEED_DIR/seed-pages.php" "$SEED_DIR/data"

# 5) Attribute archives are public, pages may have new slugs: rebuild rewrite rules.
wp rewrite flush --quiet

echo "✓ Seed done"
