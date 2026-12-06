<?php
/**
 * "Brew guide" product tab, built from the `moc_brew_*` meta (see meta-boxes.php).
 *
 * The tab is added only when the product has at least one brew value, and sits second,
 * after Description (priority 15). Every value is escaped on output.
 *
 * @package Moc_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Brew values of a product (empty strings removed).
 *
 * @param int $product_id Product ID.
 * @return array<string, string> Meta key => value.
 */
function moc_core_brew_values( $product_id ) {
	$values = array();
	foreach ( array_keys( moc_core_brew_fields() ) as $key ) {
		$value = get_post_meta( $product_id, $key, true );
		if ( is_string( $value ) && '' !== trim( $value ) ) {
			$values[ $key ] = trim( $value );
		}
	}
	return $values;
}

/**
 * Add the tab when there is something to show.
 *
 * @param array $tabs Product tabs.
 * @return array
 */
function moc_core_brew_guide_tab( $tabs ) {
	global $product;
	if ( ! $product instanceof WC_Product || ! moc_core_brew_values( $product->get_id() ) ) {
		return $tabs;
	}
	$tabs['moc_brew_guide'] = array(
		'title'    => __( 'Brew guide', 'moc' ),
		'priority' => 15,
		'callback' => 'moc_core_brew_guide_tab_content',
	);
	return $tabs;
}
add_filter( 'woocommerce_product_tabs', 'moc_core_brew_guide_tab', 20 );

/**
 * Tab panel: four spec tiles, the grind, and the numbered steps.
 *
 * @return void
 */
function moc_core_brew_guide_tab_content() {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$values = moc_core_brew_values( $product->get_id() );
	$specs  = array(
		'moc_brew_method' => array( __( 'Method', 'moc' ), 'droplet' ),
		'moc_brew_ratio'  => array( __( 'Ratio', 'moc' ), 'scale' ),
		'moc_brew_temp'   => array( __( 'Water', 'moc' ), 'flame' ),
		'moc_brew_time'   => array( __( 'Time', 'moc' ), 'timer' ),
	);

	echo '<h2>' . esc_html__( 'How we brew it', 'moc' ) . '</h2>';

	$tiles = array_intersect_key( $specs, $values );
	if ( $tiles ) {
		echo '<dl class="moc-brew-specs specs">';
		foreach ( $tiles as $key => $spec ) {
			printf(
				'<div><dt><svg class="icon icon--sm" aria-hidden="true" focusable="false"><use href="#i-%1$s"></use></svg>%2$s</dt><dd>%3$s</dd></div>',
				esc_attr( $spec[1] ),
				esc_html( $spec[0] ),
				esc_html( $values[ $key ] )
			);
		}
		echo '</dl>';
	}

	if ( isset( $values['moc_brew_grind'] ) ) {
		printf( '<p class="moc-brew-grind"><strong>%1$s</strong> %2$s</p>', esc_html__( 'Grind:', 'moc' ), esc_html( $values['moc_brew_grind'] ) );
	}

	if ( isset( $values['moc_brew_steps'] ) ) {
		$steps = array_filter( array_map( 'trim', explode( "\n", $values['moc_brew_steps'] ) ), 'strlen' );
		if ( $steps ) {
			echo '<ol class="moc-brew-steps steps">';
			foreach ( $steps as $step ) {
				echo '<li><p>' . esc_html( $step ) . '</p></li>';
			}
			echo '</ol>';
		}
	}
}
