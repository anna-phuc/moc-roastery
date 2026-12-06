/**
 * Block moc/contact-form – server-rendered preview of the contact form; topics and messages are shared content
 * edited in Settings › Mộc Roastery.
 *
 * @package Moc_Core
 */
( function ( wp ) {
	'use strict';

	const ui = window.mocBlocksUI;
	const el = ui.el;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody } = wp.components;

	wp.blocks.registerBlockType( 'moc/contact-form', {
		edit() {
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Contact form', 'moc' ) },
						el( ui.SettingsNote, {
							text: __( 'This form is shared by the whole site. Topics, the reply-time promise and the thank-you message are edited in Settings › Mộc Roastery; messages are saved in Inquiries.', 'moc' ),
							url: ui.data.settingsUrl,
							linkText: __( 'Edit in Site settings', 'moc' ),
						} )
					)
				),
				el( ui.Preview, { block: 'moc/contact-form' } )
			);
		},
		save() {
			return null;
		},
	} );
} )( window.wp );
