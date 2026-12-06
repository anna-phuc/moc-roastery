/**
 * Block moc/free-shipping-bar – a sample of the bar in the editor (the real bar depends on each visitor's cart
 * and is empty while the cart is empty, so a server preview would show nothing).
 *
 * @package Moc_Core
 */
( function ( wp ) {
	'use strict';

	const ui = window.mocBlocksUI;
	const el = ui.el;
	const { __, sprintf } = wp.i18n;
	const { createInterpolateElement } = wp.element;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody } = wp.components;

	wp.blocks.registerBlockType( 'moc/free-shipping-bar', {
		edit() {
			const away = ui.data.sampleAway || '$20';
			return el(
				'div',
				useBlockProps( { className: 'moc-fsbar-slot moc-fsbar-slot--page' } ),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Free shipping bar', 'moc' ) },
						el( ui.SettingsNote, {
							text: ui.data.threshold
								? sprintf(
									/* translators: %s: free shipping minimum, e.g. $50. */
									__( 'Free shipping minimum: %s. Change it in WooCommerce › Settings › Shipping › (zone) › Free shipping › Minimum order amount.', 'moc' ),
									ui.data.threshold
								)
								: __( 'No Free shipping method with a minimum order amount is enabled, so the bar stays hidden. Set one in WooCommerce › Settings › Shipping.', 'moc' ),
							url: ui.data.shippingUrl,
							linkText: __( 'Edit shipping zone', 'moc' ),
						} )
					)
				),
				el(
					'div',
					{ className: 'moc-fsbar fsbar fsbar--page' },
					el(
						'p',
						null,
						el( ui.Icon, { name: 'truck' } ),
						el(
							'span',
							null,
							createInterpolateElement(
								/* translators: %s: amount still needed, e.g. $20. */
								sprintf( __( "You're <strong>%s</strong> away from free shipping.", 'moc' ), away ),
								{ strong: el( 'strong' ) }
							)
						)
					),
					el( 'div', { className: 'fsbar__track' }, el( 'div', { className: 'fsbar__fill', style: { width: '60%' } } ) )
				),
				el( 'p', { className: 'moc-block-note' }, __( 'Preview with a sample cart. Visitors see their own cart total; the bar is hidden while the cart is empty.', 'moc' ) )
			);
		},
		save() {
			return null;
		},
	} );
} )( window.wp );
