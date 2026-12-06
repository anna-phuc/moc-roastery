/**
 * Block moc/testimonial – one quote card (figure.quote): the words, name and city typed on the canvas.
 *
 * @package Moc_Core
 */
( function ( wp ) {
	'use strict';

	const ui = window.mocBlocksUI;
	const el = ui.el;
	const { __ } = wp.i18n;
	const { useBlockProps } = wp.blockEditor;

	wp.blocks.registerBlockType( 'moc/testimonial', {
		edit( props ) {
			const a = props.attributes;
			const set = props.setAttributes;
			return el(
				'figure',
				useBlockProps( { className: 'quote' } ),
				el( 'span', { className: 'mark', 'aria-hidden': 'true' }, '“' ),
				el(
					'blockquote',
					null,
					el( ui.Text, {
						tagName: 'p',
						value: a.quote,
						onChange: ( v ) => set( { quote: v } ),
						placeholder: __( 'What the customer said…', 'moc' ),
					} )
				),
				el(
					'figcaption',
					null,
					el( ui.Text, {
						tagName: 'strong',
						plain: true,
						value: a.name,
						onChange: ( v ) => set( { name: v } ),
						placeholder: __( 'Name', 'moc' ),
					} ),
					', ',
					el( ui.Text, {
						tagName: 'span',
						plain: true,
						value: a.place,
						onChange: ( v ) => set( { place: v } ),
						placeholder: __( 'City', 'moc' ),
					} )
				)
			);
		},
		save() {
			return null;
		},
	} );
} )( window.wp );
