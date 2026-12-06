<?php
/**
 * Values from Site settings inside text typed in the block editor (QC-BACKEND BE-MOC-R3-01, minor-fix brief A5).
 *
 * Text fields of the blocks (RichText: moc/* blocks, paragraphs, table cells…) can hold a "token": an inline
 * value that always follows its one source –
 * - the free shipping minimum = "Minimum order amount" of WooCommerce's Free shipping method (lowest of all
 *   zones, or one zone), see free-shipping-bar.php;
 * - handling time, email, address, opening hours = Settings › Mộc Roastery (`moc_site_settings`).
 *
 * Saved as `<span class="moc-token" data-moc-token="free_shipping_threshold">$50</span>`:
 * - in the editor the format "Value from Site settings" (assets/js/setting-token.js) inserts it from the toolbar
 *   button "Insert value from Site settings"; the editor shows the value (light background, tooltip) and the
 *   value is refreshed each time the editor loads the post (REST, context=edit), so it is never a raw code;
 * - on the front end the span is replaced by the CURRENT value (escaped) on every render, so the page markup is
 *   exactly what the old shortcodes printed. The old shortcodes ([moc_free_shipping_threshold]…) keep working.
 * - classic editors (WooCommerce product description and short description, product category description – a
 *   visual editor replaces the plain textarea): the Visual / Code tabs show the current value (the_editor_content),
 *   TinyMCE gets the same light background (mce_css); front end through the_content, woocommerce_short_description
 *   and the category description filters.
 * Changing a value empties the page cache (site-settings.php, free-shipping-bar.php).
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Prefix of the per-zone free shipping keys: free_shipping_threshold_zone_<zone ID>.
 */
const MOC_CORE_TOKEN_ZONE_PREFIX = 'free_shipping_threshold_zone_';

/**
 * Every value that can be inserted: key => label + current value (plain text, '' when there is none).
 *
 * @return array<string, array{label: string, value: string}>
 */
function moc_core_setting_tokens() {
	$money  = function_exists( 'wc_price' ) && function_exists( 'moc_core_free_shipping_threshold' );
	$lowest = $money ? moc_core_free_shipping_threshold() : 0.0;
	$tokens = array(
		'free_shipping_threshold' => array(
			'label' => __( 'Free shipping minimum', 'moc' ),
			'value' => $lowest > 0 ? moc_core_format_amount( $lowest ) : '',
		),
	);
	if ( $money && function_exists( 'moc_core_free_shipping_zone_minimums' ) ) {
		foreach ( moc_core_free_shipping_zone_minimums() as $zone_id => $zone ) {
			$amount = (float) moc_core_free_shipping_threshold( (int) $zone_id );
			$tokens[ MOC_CORE_TOKEN_ZONE_PREFIX . (int) $zone_id ] = array(
				/* translators: %s: shipping zone name, e.g. United States. */
				'label' => sprintf( __( 'Free shipping minimum – %s', 'moc' ), '' !== $zone['name'] ? $zone['name'] : __( 'Other locations', 'moc' ) ),
				'value' => $amount > 0 ? moc_core_format_amount( $amount ) : '',
			);
		}
	}
	$tokens['handling_time'] = array(
		'label' => __( 'Handling time', 'moc' ),
		'value' => moc_core_handling_time(),
	);
	$tokens['email']         = array(
		'label' => __( 'Email', 'moc' ),
		'value' => sanitize_email( (string) moc_core_setting( 'email' ) ),
	);
	$tokens['address']       = array(
		'label' => __( 'Address', 'moc' ),
		'value' => moc_core_address_line(),
	);
	$tokens['hours']         = array(
		'label' => __( 'Opening hours', 'moc' ),
		'value' => trim( (string) moc_core_setting( 'hours' ) ),
	);
	return $tokens;
}

/**
 * Current value of one token.
 *
 * @param string $key Token key.
 * @return string|null Plain text; null for an unknown key (e.g. a shipping zone that no longer offers free shipping).
 */
function moc_core_setting_token_value( $key ) {
	$tokens = moc_core_setting_tokens();
	return is_string( $key ) && isset( $tokens[ $key ] ) ? $tokens[ $key ]['value'] : null;
}

/**
 * Token markup with the current value, as the editor saves it (used by the seed and the default block content).
 *
 * @param string $key Token key.
 * @return string HTML ('' for an unknown key).
 */
function moc_core_setting_token_html( $key ) {
	$value = moc_core_setting_token_value( $key );
	if ( null === $value ) {
		return '';
	}
	return '<span class="moc-token" data-moc-token="' . esc_attr( $key ) . '">' . esc_html( $value ) . '</span>';
}

/**
 * Regex of a token in HTML. Groups: 1 = attributes, 2 = shown text.
 *
 * @return string
 */
function moc_core_setting_token_regex() {
	return '#<span\b([^>]*\bdata-moc-token="[a-z0-9_]+"[^>]*)>(.*?)</span>#s';
}

/**
 * Key of a token from its attributes ('' when it is not a token).
 *
 * @param string $attrs Attributes of the span (HTML or JSON-escaped).
 * @return string
 */
function moc_core_setting_token_key( $attrs ) {
	// Class "moc-token" (HTML or JSON-escaped quotes) and the key.
	if ( ! preg_match( '/\bclass=(?:"|\\\\u0022)(?:[^"\\\\]*\s)?moc-token(?=[\s"\\\\])/', $attrs ) || ! preg_match( '/data-moc-token=(?:"|\\\\u0022)([a-z0-9_]+)(?:"|\\\\u0022)/', $attrs, $m ) ) {
		return '';
	}
	return $m[1];
}

/**
 * Front end: every token becomes its current value (escaped text, no span). Unknown keys keep the text saved last.
 *
 * @param string $html HTML.
 * @return string
 */
function moc_core_render_setting_tokens( $html ) {
	if ( ! is_string( $html ) || false === strpos( $html, 'moc-token' ) ) {
		return is_string( $html ) ? $html : '';
	}
	return (string) preg_replace_callback(
		moc_core_setting_token_regex(),
		static function ( $m ) {
			$key = moc_core_setting_token_key( $m[1] );
			if ( '' === $key ) {
				return $m[0];
			}
			$value = moc_core_setting_token_value( $key );
			return null === $value ? esc_html( wp_strip_all_tags( $m[2] ) ) : esc_html( $value );
		},
		$html
	);
}

/**
 * Editor: the text inside every token is set to the current value; the token itself is kept. Works on post
 * content: tokens in block HTML (paragraphs…) and tokens inside the JSON attributes of the moc/* blocks
 * (`\u003cspan class=\u0022moc-token\u0022 …\u003e$50\u003c/span\u003e`). Everything else stays byte for byte.
 *
 * @param string $content Post content.
 * @return string
 */
function moc_core_refresh_setting_tokens( $content ) {
	if ( ! is_string( $content ) || false === strpos( $content, 'moc-token' ) ) {
		return is_string( $content ) ? $content : '';
	}
	$content = (string) preg_replace_callback(
		moc_core_setting_token_regex(),
		static function ( $m ) {
			$value = moc_core_setting_token_value( moc_core_setting_token_key( $m[1] ) );
			return null === $value || '' === $value ? $m[0] : '<span' . $m[1] . '>' . esc_html( $value ) . '</span>';
		},
		$content
	);
	return (string) preg_replace_callback(
		'#\\\\u003cspan\b((?:(?!\\\\u003e).)*?data-moc-token=\\\\u0022[a-z0-9_]+\\\\u0022(?:(?!\\\\u003e).)*?)\\\\u003e(.*?)\\\\u003c/span\\\\u003e#s',
		static function ( $m ) {
			$value = moc_core_setting_token_value( moc_core_setting_token_key( $m[1] ) );
			if ( null === $value || '' === $value ) {
				return $m[0];
			}
			// Same escaping as serialize_block_attributes(): {"v":"…"} → the part between the quotes.
			$json = serialize_block_attributes( array( 'v' => esc_html( $value ) ) );
			return '\\u003cspan' . $m[1] . '\\u003e' . substr( $json, 6, -2 ) . '\\u003c/span\\u003e';
		},
		$content
	);
}

/**
 * Front end: tokens in any block (paragraph, heading, list item, table…). The moc/* blocks replace their own
 * tokens in moc_core_block_rich().
 *
 * @param string $block_content Rendered block.
 * @return string
 */
function moc_core_render_block_setting_tokens( $block_content ) {
	return moc_core_render_setting_tokens( $block_content );
}
add_filter( 'render_block', 'moc_core_render_block_setting_tokens', 10, 1 );

/*
 * Front end: tokens in text typed in the classic editors – product description (the_content of the Description
 * tab, after blocks and shortcodes; a second pass over block output finds nothing left), product short
 * description and product category descriptions.
 */
add_filter( 'the_content', 'moc_core_render_setting_tokens', 12, 1 );
add_filter( 'woocommerce_short_description', 'moc_core_render_setting_tokens', 12, 1 );
add_filter( 'woocommerce_taxonomy_archive_description_raw', 'moc_core_render_setting_tokens', 10, 1 );
add_filter( 'term_description', 'moc_core_render_setting_tokens', 9, 1 );

/*
 * Classic editor (WooCommerce product description / short description, category description below): the
 * Visual and Code tabs show the current value inside each token. Runs before format_for_editor() (10).
 */
add_filter( 'the_editor_content', 'moc_core_refresh_setting_tokens', 5, 1 );

/**
 * Classic editor (TinyMCE): same light background and tooltip as in the block editor.
 *
 * @param string $mce_css Comma-separated stylesheet URLs.
 * @return string
 */
function moc_core_setting_token_mce_css( $mce_css ) {
	$file = MOC_CORE_DIR . 'assets/css/setting-token-editor.css';
	$url  = add_query_arg( 'ver', MOC_CORE_VERSION . '.' . (string) filemtime( $file ), plugins_url( 'assets/css/setting-token-editor.css', MOC_CORE_FILE ) );
	return '' === trim( (string) $mce_css ) ? $url : $mce_css . ',' . $url;
}
add_filter( 'mce_css', 'moc_core_setting_token_mce_css' );

/**
 * Term descriptions keep tokens: WordPress filters them with the short tag list (no span) on every save.
 *
 * @param array  $tags    Allowed tags.
 * @param string $context Context (the filter name for wp_filter_kses()).
 * @return array
 */
function moc_core_setting_token_term_kses( $tags, $context ) {
	if ( 'pre_term_description' === $context && is_array( $tags ) ) {
		$span         = isset( $tags['span'] ) && is_array( $tags['span'] ) ? $tags['span'] : array();
		$tags['span'] = array_merge(
			$span,
			array(
				'class'          => true,
				'data-moc-token' => true,
			)
		);
	}
	return $tags;
}
add_filter( 'wp_kses_allowed_html', 'moc_core_setting_token_term_kses', 10, 2 );

/**
 * Edit category screen: the Description box is a visual editor (Visual / Code tabs) instead of the plain
 * textarea, so tokens show their value. The editor posts the field "description"; the plain box is hidden and
 * disabled (see moc_core_term_description_editor_assets()), without JavaScript the later field wins.
 *
 * @param WP_Term $term Term being edited.
 * @return void
 */
function moc_core_term_description_editor( $term ) {
	if ( ! $term instanceof WP_Term || ! current_user_can( 'edit_term', $term->term_id ) ) {
		return;
	}
	// The form's term is in the "edit" context (description already escaped for the textarea): use the raw one.
	$description = get_term_field( 'description', $term->term_id, $term->taxonomy, 'raw' );
	$description = is_string( $description ) ? $description : '';
	?>
	<tr class="form-field moc-term-description-wrap">
		<th scope="row"><label for="moc_term_description"><?php esc_html_e( 'Description', 'moc' ); ?></label></th>
		<td>
			<?php
			wp_editor(
				$description,
				'moc_term_description',
				array(
					'textarea_name' => 'description',
					'textarea_rows' => 8,
					'media_buttons' => false,
					'teeny'         => true,
					'tinymce'       => array( 'toolbar1' => 'bold,italic,link,unlink,undo,redo' ),
					'quicktags'     => array( 'buttons' => 'strong,em,link' ),
				)
			);
			?>
			<p class="description"><?php esc_html_e( 'Shown at the top of the category page. Highlighted values (such as the handling time) update automatically from Site settings.', 'moc' ); ?></p>
		</td>
	</tr>
	<?php
}
add_action( 'product_cat_edit_form_fields', 'moc_core_term_description_editor', 5, 1 );

/**
 * Edit category screen: hide and disable the plain Description textarea replaced by the visual editor.
 *
 * @param string $hook_suffix Admin page.
 * @return void
 */
function moc_core_term_description_editor_assets( $hook_suffix ) {
	$screen = get_current_screen();
	if ( 'term.php' !== $hook_suffix || ! $screen || 'product_cat' !== $screen->taxonomy ) {
		return;
	}
	wp_add_inline_style( 'wp-admin', '.term-php .term-description-wrap{display:none}' );
	wp_add_inline_script( 'common', 'document.addEventListener("DOMContentLoaded",function(){var d=document.querySelector(".term-description-wrap textarea#description");if(d){d.disabled=true;}});' );
}
add_action( 'admin_enqueue_scripts', 'moc_core_term_description_editor_assets' );

/**
 * Editor: the post content sent to the block editor shows the current values (REST, context=edit).
 *
 * @param WP_REST_Response $response Response.
 * @param WP_Post          $post     Post.
 * @param WP_REST_Request  $request  Request.
 * @return WP_REST_Response
 */
function moc_core_rest_refresh_setting_tokens( $response, $post, $request ) {
	unset( $post );
	if ( ! $response instanceof WP_REST_Response || ! $request instanceof WP_REST_Request || 'edit' !== $request->get_param( 'context' ) ) {
		return $response;
	}
	$data = $response->get_data();
	if ( is_array( $data ) && isset( $data['content']['raw'] ) && is_string( $data['content']['raw'] ) && false !== strpos( $data['content']['raw'], 'moc-token' ) ) {
		$data['content']['raw'] = moc_core_refresh_setting_tokens( $data['content']['raw'] );
		$response->set_data( $data );
	}
	return $response;
}
foreach ( array( 'post', 'page', 'product', 'wp_block' ) as $moc_core_token_type ) {
	add_filter( 'rest_prepare_' . $moc_core_token_type, 'moc_core_rest_refresh_setting_tokens', 10, 3 );
}
unset( $moc_core_token_type );

/**
 * Editor script of the format "Value from Site settings" + the list of values (current values, links to the
 * screens where they are changed).
 *
 * @return void
 */
function moc_core_setting_token_editor_assets() {
	$file = MOC_CORE_DIR . 'assets/js/setting-token.js';
	wp_enqueue_script(
		'moc-core-setting-token',
		plugins_url( 'assets/js/setting-token.js', MOC_CORE_FILE ),
		array( 'wp-rich-text', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
		MOC_CORE_VERSION . '.' . (string) filemtime( $file ),
		true
	);
	$shipping = admin_url( 'admin.php?page=wc-settings&tab=shipping' );
	$settings = admin_url( 'options-general.php?page=moc-settings' );
	$items    = array();
	foreach ( moc_core_setting_tokens() as $key => $token ) {
		$zone = 0 === strpos( $key, MOC_CORE_TOKEN_ZONE_PREFIX ) ? (int) substr( $key, strlen( MOC_CORE_TOKEN_ZONE_PREFIX ) ) : -1;
		if ( 'free_shipping_threshold' === $key ) {
			$url = $shipping;
		} elseif ( $zone >= 0 ) {
			$url = add_query_arg( 'zone_id', $zone, $shipping );
		} else {
			$url = $settings;
		}
		$items[] = array(
			'key'   => $key,
			'label' => $token['label'],
			'value' => $token['value'],
			'url'   => $url,
		);
	}
	wp_add_inline_script( 'moc-core-setting-token', 'window.mocSettingTokens = ' . wp_json_encode( $items ) . ';', 'before' );
	wp_set_script_translations( 'moc-core-setting-token', 'moc', MOC_CORE_DIR . 'languages' );
}
add_action( 'enqueue_block_editor_assets', 'moc_core_setting_token_editor_assets' );

/**
 * Editor canvas (iframe): light background + tooltip of the tokens. Not loaded on the front end.
 *
 * @return void
 */
function moc_core_setting_token_canvas_style() {
	if ( ! is_admin() ) {
		return;
	}
	$file = MOC_CORE_DIR . 'assets/css/setting-token-editor.css';
	wp_enqueue_style( 'moc-core-setting-token', plugins_url( 'assets/css/setting-token-editor.css', MOC_CORE_FILE ), array(), MOC_CORE_VERSION . '.' . (string) filemtime( $file ) );
	$tip = wp_strip_all_tags( __( 'Updates automatically from Site settings', 'moc' ) );
	wp_add_inline_style( 'moc-core-setting-token', ':root{--moc-token-tip:"' . addcslashes( $tip, "\"\\\n\r" ) . '";}' );
}
add_action( 'enqueue_block_assets', 'moc_core_setting_token_canvas_style' );
