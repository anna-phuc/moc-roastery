/**
 * Block moc/newsletter – photo band (section.moc-parallax.band): text typed on the canvas, background photo from
 * the toolbar, the sign-up form as a server-rendered preview.
 *
 * @package Moc_Core
 */
( function ( wp ) {
	'use strict';

	const ui = window.mocBlocksUI;
	const el = ui.el;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, ToggleControl, TextControl } = wp.components;

	wp.blocks.registerBlockType( 'moc/newsletter', {
		edit( props ) {
			const a = props.attributes;
			const set = props.setAttributes;
			const media = ui.useMediaUrl( a.mediaId, 'large' );
			return el(
				'section',
				useBlockProps( { className: 'moc-parallax band' } ),
				el( ui.MediaTools, {
					id: a.mediaId,
					url: media.url,
					label: __( 'Replace background photo', 'moc' ),
					addLabel: __( 'Add background photo', 'moc' ),
					onSelect: ( m ) => set( { mediaId: m && m.id ? m.id : 0 } ),
					onRemove: () => set( { mediaId: 0 } ),
				} ),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Newsletter band', 'moc' ) },
						el( ui.SettingsNote, {
							text: __( 'Eyebrow, heading and text are typed on the page. The sign-up form is shared by the whole site: sign-ups are saved in Inquiries, the thank-you message is edited in Settings › Mộc Roastery › Forms.', 'moc' ),
							url: ui.data.settingsUrl,
							linkText: __( 'Edit in Site settings', 'moc' ),
						} ),
						el( ToggleControl, {
							label: __( 'Show the sign-up form', 'moc' ),
							checked: !! a.showForm,
							onChange: ( v ) => set( { showForm: v } ),
							__nextHasNoMarginBottom: true,
						} ),
						el( TextControl, {
							label: __( 'Anchor (for links like /#newsletter)', 'moc' ),
							value: a.anchor,
							onChange: ( v ) => set( { anchor: v.replace( /[^A-Za-z0-9_-]/g, '' ) } ),
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				a.mediaId && media.url ? el( 'img', { className: 'moc-parallax__bg', src: media.url, alt: '' } ) : null,
				el( ui.MediaButton, {
					id: a.mediaId,
					label: a.mediaId ? __( 'Change background photo', 'moc' ) : __( 'Add background photo', 'moc' ),
					onSelect: ( m ) => set( { mediaId: m && m.id ? m.id : 0 } ),
				} ),
				el(
					'div',
					{ className: 'wrap band__inner' },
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
							value: a.text,
							onChange: ( v ) => set( { text: v } ),
							placeholder: __( 'Short text…', 'moc' ),
						} )
					),
					a.showForm ? el( 'div', null, el( ui.Preview, { block: 'moc/newsletter-form' } ) ) : null
				)
			);
		},
		save() {
			return null;
		},
	} );
} )( window.wp );
