/**
 * Block moc/testimonials – heading typed on the canvas; the quotes are child blocks (moc/testimonial) laid out
 * directly in the .quotes grid: add with "+", remove / duplicate / move with the block toolbar.
 *
 * @package Moc_Core
 */
( function ( wp ) {
	'use strict';

	const ui = window.mocBlocksUI;
	const el = ui.el;
	const { __ } = wp.i18n;
	const { useBlockProps, useInnerBlocksProps, InnerBlocks } = wp.blockEditor;

	const TEMPLATE = [
		[ 'moc/testimonial', { quote: __( 'The Da Lat Honey tastes like orange blossom in a V60.', 'moc' ), name: 'Hannah L.', place: 'Portland' } ],
		[ 'moc/testimonial', { quote: __( 'Fresh, roasted date on the bag, arrived in four days.', 'moc' ), name: 'Marco R.', place: 'Berlin' } ],
		[ 'moc/testimonial', { quote: __( 'Finally a phin blend that is dark without the bitterness.', 'moc' ), name: 'Thu P.', place: 'Ho Chi Minh City' } ],
	];

	wp.blocks.registerBlockType( 'moc/testimonials', {
		edit( props ) {
			const a = props.attributes;
			const set = props.setAttributes;
			const quotesProps = useInnerBlocksProps(
				{ className: 'quotes' },
				{
					allowedBlocks: [ 'moc/testimonial' ],
					template: TEMPLATE,
					orientation: 'horizontal',
					renderAppender: InnerBlocks.ButtonBlockAppender,
				}
			);
			return el(
				'section',
				useBlockProps( { className: 'section' } ),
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
						)
					),
					el( 'div', quotesProps )
				)
			);
		},
		save() {
			return el( InnerBlocks.Content );
		},
	} );
} )( window.wp );
