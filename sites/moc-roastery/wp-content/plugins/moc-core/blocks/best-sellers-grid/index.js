/**
 * Block moc/best-sellers-grid – product cards (server-rendered preview), number of products in the sidebar.
 *
 * @package Moc_Core
 */
( function ( wp ) {
	'use strict';

	const ui = window.mocBlocksUI;
	const el = ui.el;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, RangeControl } = wp.components;

	wp.blocks.registerBlockType( 'moc/best-sellers-grid', {
		edit( props ) {
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Products', 'moc' ) },
						el( RangeControl, {
							label: __( 'Number of products', 'moc' ),
							value: props.attributes.count,
							min: 1,
							max: 12,
							onChange: ( v ) => props.setAttributes( { count: v || 4 } ),
							__nextHasNoMarginBottom: true,
						} ),
						el( ui.SettingsNote, {
							text: __( 'The products, photos and prices come from WooCommerce and update automatically.', 'moc' ),
							url: ui.data.productsUrl,
							linkText: __( 'Edit products', 'moc' ),
						} )
					)
				),
				el( ui.Preview, { block: 'moc/best-sellers-grid', attributes: { count: props.attributes.count }, wrapperId: 'content' } )
			);
		},
		save() {
			return null;
		},
	} );
} )( window.wp );
