<?php
/**
 * Plugin Name:       Mộc Roastery Core
 * Description:       Site logic for Mộc Roastery: safe WooCommerce defaults for the local SQLite install, product brew-guide meta, shortcodes, shop filters, forms and Inquiries. Kept out of the theme so data and behaviour survive a theme switch.
 * Version:           0.10.0
 * Requires at least: 6.5
 * Requires PHP:      8.2
 * Author:            Mộc Roastery (portfolio demo)
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       moc
 * Domain Path:       /languages
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

define( 'MOC_CORE_VERSION', '0.10.0' );
define( 'MOC_CORE_FILE', __FILE__ );
define( 'MOC_CORE_DIR', plugin_dir_path( __FILE__ ) );

require_once MOC_CORE_DIR . 'includes/woo-safe.php';
require_once MOC_CORE_DIR . 'includes/store.php';
require_once MOC_CORE_DIR . 'includes/site-settings.php';
require_once MOC_CORE_DIR . 'includes/shortcode-best-sellers.php';
require_once MOC_CORE_DIR . 'includes/prices.php';
require_once MOC_CORE_DIR . 'includes/shop-filter.php';
require_once MOC_CORE_DIR . 'includes/meta-boxes.php';
require_once MOC_CORE_DIR . 'includes/brew-guide-tab.php';
require_once MOC_CORE_DIR . 'includes/free-shipping-bar.php';
require_once MOC_CORE_DIR . 'includes/setting-tokens.php';
require_once MOC_CORE_DIR . 'includes/blocks.php';
require_once MOC_CORE_DIR . 'includes/seo-fields.php';
require_once MOC_CORE_DIR . 'includes/inquiry.php';
require_once MOC_CORE_DIR . 'includes/form-helpers.php';
require_once MOC_CORE_DIR . 'includes/form-bot-guard.php';
require_once MOC_CORE_DIR . 'includes/form-controls.php';
require_once MOC_CORE_DIR . 'includes/form-contact.php';
require_once MOC_CORE_DIR . 'includes/form-newsletter.php';
require_once MOC_CORE_DIR . 'includes/static-demo.php';
require_once MOC_CORE_DIR . 'includes/seo.php';
require_once MOC_CORE_DIR . 'includes/author-privacy.php';
require_once MOC_CORE_DIR . 'includes/hardening.php';

/**
 * Load plugin translations.
 *
 * @return void
 */
function moc_core_load_textdomain() {
	load_plugin_textdomain( 'moc', false, dirname( plugin_basename( MOC_CORE_FILE ) ) . '/languages' );
}
add_action( 'init', 'moc_core_load_textdomain' );
