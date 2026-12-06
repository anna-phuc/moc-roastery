/**
 * Block moc/best-sellers – section head typed on the canvas; the product cards are a server-rendered preview
 * (moc/best-sellers-grid), the number of products is set in the sidebar.
 *
 * @package Moc_Core
 */
( function ( wp ) {
	'use strict';

	const ui = window.mocBlocksUI;
	const el = ui.el;
	const { __ } = wp.i18n;
	const { useState } = wp.element;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, RangeControl } = wp.components;

	wp.blocks.registerBlockType( 'moc/best-sellers', {
		edit( props ) {
			const a = props.attributes;
			const set = props.setAttributes;
			const [ anchor, setAnchor ] = useState( null );
			return el(
				'section',
				useBlockProps( { className: 'section home-best' } ),
				el( ui.LinkTools, {
					links: [ { label: __( 'Link of "View all"', 'moc' ), url: a.linkUrl, anchor, onChange: ( url ) => set( { linkUrl: url } ) } ],
				} ),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Products', 'moc' ) },
						el( RangeControl, {
							label: __( 'Number of products', 'moc' ),
							help: __( 'Best sellers first (by number of sales).', 'moc' ),
							value: a.count,
							min: 1,
							max: 12,
							onChange: ( v ) => set( { count: v || 4 } ),
							__nextHasNoMarginBottom: true,
						} ),
						el( ui.SettingsNote, {
							text: __( 'The products, photos and prices come from WooCommerce and update automatically.', 'moc' ),
							url: ui.data.productsUrl,
							linkText: __( 'Edit products', 'moc' ),
						} )
					)
				),
				el(
					'div',
					{ className: 'wrap' },
					el(
						'div',
						{ className: 'section-head' },
						el(
							'div',
							{ className: 'section-head__title' },
							el( ui.Text, {
								tagName: 'span',
								className: 'eyebrow',
								value: a.eyebrow,
								onChange: ( v ) => set( { eyebrow: v } ),
								placeholder: __( 'Small label…', 'moc' ),
							} ),
							el( ui.Text, {
								tagName: 'h2',
								className: 'wp-block-heading',
								value: a.heading,
								onChange: ( v ) => set( { heading: v } ),
								placeholder: __( 'Section heading…', 'moc' ),
							} )
						),
						el(
							'span',
							{ className: 'link-arrow', ref: setAnchor },
							el( ui.Text, {
								tagName: 'span',
								plain: true,
								value: a.linkText,
								onChange: ( v ) => set( { linkText: v } ),
								placeholder: __( 'Link text…', 'moc' ),
							} ),
							el( ui.Icon, { name: 'arrow-right' } )
						)
					),
					el( ui.Preview, { block: 'moc/best-sellers-grid', attributes: { count: a.count }, wrapperId: 'content' } )
				)
			);
		},
		save() {
			return null;
		},
	} );
} )( window.wp );
