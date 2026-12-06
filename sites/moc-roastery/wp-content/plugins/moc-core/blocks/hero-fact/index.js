/**
 * Block moc/hero-fact – one <li> of the hero facts: icon + text typed on the canvas. Icon chosen in the sidebar.
 *
 * @package Moc_Core
 */
( function ( wp ) {
	'use strict';

	const ui = window.mocBlocksUI;
	const el = ui.el;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, SelectControl } = wp.components;

	const LABELS = {
		flame: __( 'Flame (roasting)', 'moc' ),
		truck: __( 'Truck (shipping)', 'moc' ),
		leaf: __( 'Leaf (farms)', 'moc' ),
		check: __( 'Check mark', 'moc' ),
		coffee: __( 'Coffee cup', 'moc' ),
		clock: __( 'Clock', 'moc' ),
		droplet: __( 'Water drop', 'moc' ),
		'map-pin': __( 'Map pin', 'moc' ),
		scale: __( 'Scale', 'moc' ),
		timer: __( 'Timer', 'moc' ),
		tag: __( 'Price tag', 'moc' ),
		thermometer: __( 'Thermometer', 'moc' ),
		lock: __( 'Lock', 'moc' ),
		mail: __( 'Envelope', 'moc' ),
	};

	wp.blocks.registerBlockType( 'moc/hero-fact', {
		edit( props ) {
			const a = props.attributes;
			const names = ui.data.iconNames && ui.data.iconNames.length ? ui.data.iconNames : Object.keys( LABELS );
			return el(
				'li',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Icon', 'moc' ) },
						el( SelectControl, {
							label: __( 'Icon', 'moc' ),
							value: a.icon,
							options: names.map( ( name ) => ( { value: name, label: LABELS[ name ] || name } ) ),
							onChange: ( v ) => props.setAttributes( { icon: v } ),
							__nextHasNoMarginBottom: true,
						} ),
						/moc-token/.test( a.text || '' )
							? el( ui.SettingsNote, {
								text: __( 'The highlighted value comes from the shop settings and updates automatically. Insert another one with the toolbar button “Insert value from Site settings”.', 'moc' ),
								url: /free_shipping_threshold/.test( a.text || '' ) ? ui.data.shippingUrl : ui.data.settingsUrl,
								linkText: /free_shipping_threshold/.test( a.text || '' ) ? __( 'Edit shipping zone', 'moc' ) : __( 'Edit in Site settings', 'moc' ),
							} )
							: null
					)
				),
				el( ui.Icon, { name: a.icon } ),
				el( ui.Text, {
					tagName: 'span',
					value: a.text,
					onChange: ( v ) => props.setAttributes( { text: v } ),
					placeholder: __( 'Short fact, e.g. Roasted to order…', 'moc' ),
					allowedFormats: [ 'core/bold', 'core/italic', 'moc/setting-token' ],
				} )
			);
		},
		save() {
			return null;
		},
	} );
} )( window.wp );
