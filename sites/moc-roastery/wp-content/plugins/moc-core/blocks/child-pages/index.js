/**
 * Block moc/child-pages – server-rendered list of child pages; parent page and summary on/off in the sidebar.
 *
 * @package Moc_Core
 */
( function ( wp ) {
	'use strict';

	const ui = window.mocBlocksUI;
	const el = ui.el;
	const { __ } = wp.i18n;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, SelectControl, ToggleControl } = wp.components;
	const { useSelect } = wp.data;

	wp.blocks.registerBlockType( 'moc/child-pages', {
		edit( props ) {
			const a = props.attributes;
			const found = useSelect( function ( select ) {
				const editor = select( 'core/editor' );
				return {
					postId: editor && editor.getCurrentPostId ? editor.getCurrentPostId() : 0,
					pages: select( 'core' ).getEntityRecords( 'postType', 'page', { per_page: 100, status: 'publish', orderby: 'title', order: 'asc', _fields: 'id,title' } ),
				};
			}, [] );
			const options = [ { value: '0', label: __( 'This page', 'moc' ) } ].concat(
				( found.pages || [] ).map( ( page ) => ( { value: String( page.id ), label: page.title && page.title.rendered ? page.title.rendered : '#' + page.id } ) )
			);
			const query = found.postId ? { post_id: found.postId } : undefined;
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Child pages', 'moc' ) },
						el( SelectControl, {
							label: __( 'List the child pages of', 'moc' ),
							value: String( a.parentId || 0 ),
							options,
							onChange: ( v ) => props.setAttributes( { parentId: parseInt( v, 10 ) || 0 } ),
							__nextHasNoMarginBottom: true,
						} ),
						el( ToggleControl, {
							label: __( 'Show each page’s excerpt', 'moc' ),
							help: __( 'Pages › Edit › Excerpt of each child page.', 'moc' ),
							checked: !! a.showSummary,
							onChange: ( v ) => props.setAttributes( { showSummary: v } ),
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				el( ui.Preview, { block: 'moc/child-pages', attributes: { parentId: a.parentId, showSummary: a.showSummary }, urlQueryArgs: query } )
			);
		},
		save() {
			return null;
		},
	} );
} )( window.wp );
