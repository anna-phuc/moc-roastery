/**
 * Block moc/newsletter-form – server-rendered preview of the sign-up form.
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

	wp.blocks.registerBlockType( 'moc/newsletter-form', {
		edit() {
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Newsletter form', 'moc' ) },
						el( ui.SettingsNote, {
							text: __( 'Sign-ups are saved in Inquiries (type: newsletter). The form works the same on every page; the success message is edited in Settings › Mộc Roastery.', 'moc' ),
							url: ui.data.settingsUrl,
							linkText: __( 'Edit in Site settings', 'moc' ),
						} )
					)
				),
				el( ui.Preview, { block: 'moc/newsletter-form' } )
			);
		},
		save() {
			return null;
		},
	} );
} )( window.wp );
