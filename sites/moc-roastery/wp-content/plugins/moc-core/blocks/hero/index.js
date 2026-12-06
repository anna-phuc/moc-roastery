/**
 * Block moc/hero – edited on the canvas with the front-end markup (section.hero › .hero__grid › .hero__copy + figure).
 * Facts are child blocks (moc/hero-fact). Rendered in PHP (includes/blocks.php); save() keeps only the facts.
 *
 * @package Moc_Core
 */
( function ( wp ) {
	'use strict';

	const ui = window.mocBlocksUI;
	const el = ui.el;
	const { __ } = wp.i18n;
	const { useState } = wp.element;
	const { useBlockProps, useInnerBlocksProps, InnerBlocks, InspectorControls } = wp.blockEditor;
	const { PanelBody, ToggleControl, SelectControl } = wp.components;

	const TEMPLATE = [
		[ 'moc/hero-fact', { icon: 'flame', text: __( 'Roasted to order, never from a shelf', 'moc' ) } ],
		// The free shipping minimum as a value from Site settings (includes/blocks.php, factShipping).
		[ 'moc/hero-fact', { icon: 'truck', text: ui.data.factShipping || __( 'Free shipping on every order over the minimum', 'moc' ) } ],
		[ 'moc/hero-fact', { icon: 'leaf', text: __( 'Bought directly from the farms we visit', 'moc' ) } ],
	];

	wp.blocks.registerBlockType( 'moc/hero', {
		edit( props ) {
			const a = props.attributes;
			const set = props.setAttributes;
			const [ primaryAnchor, setPrimaryAnchor ] = useState( null );
			const [ secondaryAnchor, setSecondaryAnchor ] = useState( null );
			const media = ui.useMediaUrl( a.mediaId, 'large' );
			const level = 2 === a.level ? 2 : 1;
			const blockProps = useBlockProps( { className: 'hero' } );
			const factsProps = useInnerBlocksProps(
				{ className: 'hero__facts' },
				{
					allowedBlocks: [ 'moc/hero-fact' ],
					template: TEMPLATE,
					orientation: 'vertical',
					renderAppender: props.isSelected ? InnerBlocks.ButtonBlockAppender : false,
				}
			);
			const onSelectMedia = function ( m ) {
				set( { mediaId: m && m.id ? m.id : 0, mediaAlt: m && m.alt ? m.alt : '' } );
			};

			return el(
				'section',
				blockProps,
				el( ui.LinkTools, {
					links: [
						{ label: __( 'Link of the first button', 'moc' ), url: a.primaryUrl, anchor: primaryAnchor, onChange: ( url ) => set( { primaryUrl: url } ) },
						{ label: __( 'Link of the second button', 'moc' ), url: a.secondaryUrl, anchor: secondaryAnchor, onChange: ( url ) => set( { secondaryUrl: url } ) },
					],
				} ),
				el( ui.MediaTools, {
					id: a.mediaId,
					url: media.url,
					label: __( 'Replace photo', 'moc' ),
					addLabel: __( 'Add photo', 'moc' ),
					onSelect: onSelectMedia,
					onRemove: () => set( { mediaId: 0, mediaAlt: '' } ),
				} ),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Hero settings', 'moc' ) },
						el( SelectControl, {
							label: __( 'Heading level', 'moc' ),
							help: __( 'H1 on the home page. Choose H2 when the page already has a title.', 'moc' ),
							value: String( level ),
							options: [
								{ label: 'H1', value: '1' },
								{ label: 'H2', value: '2' },
							],
							onChange: ( v ) => set( { level: parseInt( v, 10 ) } ),
							__nextHasNoMarginBottom: true,
						} ),
						el( ToggleControl, {
							label: __( 'Load the photo first', 'moc' ),
							help: __( 'On for a hero at the top of the page: the photo is fetched first and never lazy-loaded (faster page).', 'moc' ),
							checked: !! a.priority,
							onChange: ( v ) => set( { priority: v } ),
							__nextHasNoMarginBottom: true,
						} ),
						a.mediaId ? el( ui.AltControl, { value: a.mediaAlt, fallback: media.alt, onChange: ( v ) => set( { mediaAlt: v } ) } ) : null
					)
				),
				el(
					'div',
					{ className: 'hero__grid' },
					el(
						'div',
						{ className: 'hero__copy' },
						el( ui.Text, {
							tagName: 'span',
							className: 'eyebrow',
							value: a.eyebrow,
							onChange: ( v ) => set( { eyebrow: v } ),
							placeholder: __( 'Small label above the heading…', 'moc' ),
							'aria-label': __( 'Label above the heading', 'moc' ),
						} ),
						el( ui.Text, {
							tagName: 'h' + level,
							className: 'wp-block-heading',
							value: a.heading,
							onChange: ( v ) => set( { heading: v } ),
							placeholder: __( 'Heading…', 'moc' ),
						} ),
						el( ui.Text, {
							tagName: 'p',
							className: 'lead',
							value: a.lead,
							onChange: ( v ) => set( { lead: v } ),
							placeholder: __( 'Short introduction…', 'moc' ),
						} ),
						el(
							'div',
							{ className: 'btn-row' },
							el(
								'span',
								{ className: 'btn btn--primary', ref: setPrimaryAnchor },
								el( ui.Text, {
									tagName: 'span',
									plain: true,
									value: a.primaryText,
									onChange: ( v ) => set( { primaryText: v } ),
									placeholder: __( 'Button text…', 'moc' ),
									'aria-label': __( 'First button text', 'moc' ),
								} ),
								el( ui.Icon, { name: 'arrow-right' } )
							),
							el(
								'span',
								{ className: 'btn btn--secondary', ref: setSecondaryAnchor },
								el( ui.Text, {
									tagName: 'span',
									plain: true,
									value: a.secondaryText,
									onChange: ( v ) => set( { secondaryText: v } ),
									placeholder: __( 'Second button…', 'moc' ),
									'aria-label': __( 'Second button text', 'moc' ),
								} )
							)
						),
						el( 'ul', factsProps )
					),
					el( ui.MediaFigure, {
						id: a.mediaId,
						url: media.url,
						loading: media.loading,
						alt: a.mediaAlt || media.alt,
						label: __( 'Hero photo', 'moc' ),
						className: 'hero__media',
						imgClassName: 'hero__img hero',
						onSelect: onSelectMedia,
					} )
				)
			);
		},
		save() {
			return el( InnerBlocks.Content );
		},
	} );
} )( window.wp );
