#!/usr/bin/env bash
# Configure Mộc Roastery on the local site. Idempotent: every step checks the current state first
# and only changes what differs. Nothing is deleted.
# Usage (from anywhere): bash sites/moc-roastery/seed/setup.sh
set -euo pipefail

SLUG="moc-roastery"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"

wp() { bash "$ROOT/scripts/wp.sh" "$SLUG" "$@"; }

# set_opt <name> <value>: update an option only when it differs.
set_opt() {
  local current
  current="$(wp option get "$1" 2>/dev/null || true)"
  if [ "$current" != "$2" ]; then
    wp option update "$1" "$2" --quiet
    echo "• option $1 = '$2'"
  fi
}

# add_opt <name> <value>: create an option that does not exist yet (an existing value goes through set_opt).
add_opt() {
  if ! wp option get "$1" >/dev/null 2>&1; then
    wp option add "$1" "$2" --quiet
    echo "• option $1 added = '$2'"
  else
    set_opt "$1" "$2"
  fi
}

# set_const <NAME> <raw value> <value as printed by `wp config get`>
set_const() {
  local current
  current="$(wp config get "$1" --type=constant 2>/dev/null || true)"
  if [ "$current" != "$3" ]; then
    wp config set "$1" "$2" --raw --type=constant --quiet
    echo "• wp-config $1 = $2"
  fi
}

# ensure_plugin <slug>: install from wordpress.org when missing, then activate.
ensure_plugin() {
  wp plugin is-installed "$1" || wp plugin install "$1"
  wp plugin is-active "$1" || wp plugin activate "$1"
}

# draft_by_slug <post_type> <slug>: move a default sample item to draft (never delete).
draft_by_slug() {
  local id
  id="$(wp post list --post_type="$1" --name="$2" --post_status=publish --format=ids)"
  if [ -n "$id" ]; then
    wp post update "$id" --post_status=draft --quiet
    echo "• $1 '$2' (#$id) -> draft"
  fi
}

echo "== Mộc Roastery setup =="

# 1) Plugins. sqlite-database-integration backs the database (never deactivate it: that removes db.php).
#    WooCommerce is activated from the CLI, so its onboarding wizard is not opened.
ensure_plugin sqlite-database-integration
ensure_plugin woocommerce
wp plugin is-active moc-core || wp plugin activate moc-core

# 1b) Allowed free plugins (plan/cross-site-requirements.md item 7): installed beforehand by the
#     orchestrator/user, here only activated (never installed, never configured for cloud/remote use).
#     updraftplus = backup (manual, local only), two-factor = optional 2FA per user (not enforced),
#     limit-login-attempts-reloaded = local lockout mode, wp-super-cache = page cache (T25, step 12).
activate_only() {
  if ! wp plugin is-installed "$1"; then
    echo "! plugin $1 is not installed – install it from wordpress.org (user/orchestrator step), then re-run"
    return 0
  fi
  wp plugin is-active "$1" || wp plugin activate "$1"
}
#     UpdraftPlus: manual backups stored locally (wp-content/updraft), no remote storage, no report e-mail.
#     Options are set BEFORE activation on a fresh site, so the onboarding wizard is not started;
#     updraftplus_start_onboarding = 0 switches off a wizard that an earlier activation had queued.
set_opt updraft_interval "manual"
set_opt updraft_interval_database "manual"
set_opt updraft_retain "2"
set_opt updraft_retain_db "2"
set_opt updraft_service "none"
add_opt updraft_email ""
if wp option get updraftplus_start_onboarding >/dev/null 2>&1; then
  set_opt updraftplus_start_onboarding "0"
fi
activate_only updraftplus
activate_only two-factor
activate_only limit-login-attempts-reloaded
#     Limit Login Attempts Reloaded: local app (no cloud), default thresholds, lockouts only logged –
#     no lockout or digest e-mails. Two Factor: nothing to set; no user has a provider, so nobody is forced.
set_opt limit_login_active_app "local"
set_opt limit_login_lockout_notify "log"
set_opt limit_login_digest_daily "0"
set_opt limit_login_digest_weekly "0"
set_opt limit_login_digest_monthly "0"

# 1c) Payment gateways (T23): Stripe in test mode, PayPal Payments in sandbox + manual connection.
#     Installed by the orchestrator from wordpress.org; here only activated. No key is read or written:
#     the owner pastes test/sandbox credentials in WooCommerce → Settings → Payments (handoff/RELEASE.md).
#     Without credentials neither gateway shows at checkout; Cash on delivery stays the default.
activate_only woocommerce-gateway-stripe
activate_only woocommerce-paypal-payments
wp eval-file "$ROOT/sites/$SLUG/seed/setup-payments.php"

# 2) Parent theme Storefront + child theme moc-child
wp theme is-installed storefront || wp theme install storefront
[ "$(wp theme list --status=active --field=name --skip-update-check)" = "moc-child" ] || wp theme activate moc-child

# 3) Language, time, site identity (en_US = empty WPLANG)
set_opt WPLANG ""
set_opt timezone_string "Asia/Ho_Chi_Minh"
set_opt date_format "F j, Y"
set_opt time_format "g:i a"
set_opt start_of_week "1"
set_opt blogname "Mộc Roastery"
set_opt blogdescription "Small-batch Vietnamese coffee, roasted in Da Lat"

# 4) Users: no public registration
set_opt users_can_register "0"

# 5) Discussion: no comments or pings (cross-site requirement 6)
set_opt default_comment_status "closed"
set_opt default_ping_status "closed"
set_opt default_pingback_flag "0"

# 6) Permalinks /%postname%/ (+ rebuild rules so /shop/ and /product/<slug>/ resolve)
if [ "$(wp option get permalink_structure)" != "/%postname%/" ]; then
  wp rewrite structure '/%postname%/' --quiet
  echo "• permalink_structure = /%postname%/"
fi
wp rewrite flush --quiet

# 7) Default sample content -> draft (kept, not deleted)
draft_by_slug post hello-world
draft_by_slug page sample-page

# 8) wp-config hardening/debug flags (value as printed by `wp config get`)
set_const DISALLOW_FILE_EDIT true 1
set_const WP_DEBUG true 1
set_const WP_DEBUG_LOG true 1
set_const WP_DEBUG_DISPLAY false ""

# 9) WooCommerce safe mode for SQLite (T02): orders in posts storage (HPOS off, no sync),
#    store visible (no "coming soon"), no tracking, no marketplace suggestions, no remote logging.
#    WooCommerce Admin/Analytics are switched off in code (moc-core/includes/woo-safe.php).
if [ "$(wp option get woocommerce_custom_orders_table_enabled 2>/dev/null || true)" != "no" ]; then
  wp wc hpos disable
  echo "• HPOS disabled (posts storage)"
fi
set_opt woocommerce_custom_orders_table_enabled "no"
set_opt woocommerce_custom_orders_table_data_sync_enabled "no"
set_opt woocommerce_coming_soon "no"
set_opt woocommerce_allow_tracking "no"
set_opt woocommerce_show_marketplace_suggestions "no"
set_opt woocommerce_feature_remote_logging_enabled "no"
#    T25: no order attribution tracking (sourcebuster.js + cookies on every page view).
set_opt woocommerce_feature_order_attribution_enabled "no"

# 10) WooCommerce pages (Shop, Cart, Checkout, My account): create only the missing ones.
missing_pages=0
for opt in woocommerce_shop_page_id woocommerce_cart_page_id woocommerce_checkout_page_id woocommerce_myaccount_page_id; do
  pid="$(wp option get "$opt" 2>/dev/null || true)"
  if [ -z "$pid" ] || [ "$pid" = "0" ] || [ "$(wp post get "$pid" --field=post_status 2>/dev/null || true)" != "publish" ]; then
    missing_pages=1
  fi
done
if [ "$missing_pages" = "1" ]; then
  wp wc tool run install_pages --user=moc-owner
fi

# 11) Store configuration (classic cart/checkout, payments, …) – PHP, idempotent
wp eval-file "$ROOT/sites/$SLUG/seed/setup-woo.php"

# 12) WP Super Cache (T25): simple/PHP mode (php -S has no mod_rewrite), 30-minute pages, no cache for
#     logged-in users, URLs with a query (form results, add-to-cart, filters), cart/checkout/my-account,
#     or visitors with a WooCommerce cart/session cookie; add-on that bypasses the cache for the static
#     export. Settings live in wp-content/wp-cache-config.php, so a PHP file sets them (idempotent).
activate_only wp-super-cache
if wp plugin is-active wp-super-cache; then
  wp eval-file "$ROOT/sites/$SLUG/seed/plugins-config.php"
fi

echo "✓ Setup done: $(wp option get home)"
