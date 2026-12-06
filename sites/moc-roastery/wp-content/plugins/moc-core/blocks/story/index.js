/**
 * Block moc/story – photo beside text (section.section--alt › .wrap.split), edited on the canvas.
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
	const { PanelBody } = wp.components;

	wp.blocks.registerBlockType( 'moc/story', {
		edit( props ) {
			const a = props.attributes;
			const set = props.setAttributes;
			const [ anchor, setAnchor ] = useState( null );
			const media = ui.useMediaUrl( a.mediaId, 'large' );
			const onSelectMedia = function ( m ) {
				set( { mediaId: m && m.id ? m.id : 0, mediaAlt: m && m.alt ? m.alt : '' } );
			};
			return el(
				'section',
				useBlockProps( { className: 'section section--alt' } ),
				el( ui.LinkTools, {
					links: [ { label: __( 'Button link', 'moc' ), url: a.buttonUrl, anchor, onChange: ( url ) => set( { buttonUrl: url } ) } ],
				} ),
				el( ui.MediaTools, {
					id: a.mediaId,
					url: media.url,
					label: __( 'Replace photo', 'moc' ),
					addLabel: __( 'Add photo', 'moc' ),
					onSelect: onSelectMedia,
					onRemove: () => set( { mediaId: 0, mediaAlt: '' } ),
				} ),
				a.mediaId
					? el(
						InspectorControls,
						null,
						el( PanelBody, { title: __( 'Photo', 'moc' ) }, el( ui.AltControl, { value: a.mediaAlt, fallback: media.alt, onChange: ( v ) => set( { mediaAlt: v } ) } ) )
					)
					: null,
				el(
					'div',
					{ className: 'wrap split' },
					el( ui.MediaFigure, {
						id: a.mediaId,
						url: media.url,
						loading: media.loading,
						alt: a.mediaAlt || media.alt,
						label: __( 'Story photo', 'moc' ),
						className: 'split__img',
						onSelect: onSelectMedia,
					} ),
					el(
						'div',
						null,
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
							placeholder: __( 'Heading…', 'moc' ),
						} ),
						el( ui.Text, {
							tagName: 'p',
							className: 'lead',
							value: a.lead,
							onChange: ( v ) => set( { lead: v } ),
							placeholder: __( 'First paragraph (larger text)…', 'moc' ),
						} ),
						el( ui.Text, {
							tagName: 'p',
							value: a.text,
							onChange: ( v ) => set( { text: v } ),
							placeholder: __( 'Second paragraph…', 'moc' ),
						} ),
						el(
							'span',
							{ className: 'btn btn--secondary', ref: setAnchor },
							el( ui.Text, {
								tagName: 'span',
								plain: true,
								value: a.buttonText,
								onChange: ( v ) => set( { buttonText: v } ),
								placeholder: __( 'Button text…', 'moc' ),
							} )
						)
					)
				)
			);
		},
		save() {
			return null;
		},
	} );
} )( window.wp );
