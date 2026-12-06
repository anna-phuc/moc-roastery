/**
 * Mộc Roastery – inline format "Value from Site settings" for the block editor (moc-core, includes/setting-tokens.php).
 *
 * Toolbar button "Insert value from Site settings" (gear icon) in every text field that allows it (moc/* blocks,
 * paragraphs, headings, list items, table cells): inserts the free shipping minimum (WooCommerce › Shipping) or a
 * value of Settings › Mộc Roastery as a token. The editor shows the value itself on a light background (not a
 * code); the token cannot be typed into, it is deleted like one character. Click it to see where the value comes
 * from. The front end always prints the current value. No build step: plain wp.* globals.
 *
 * @package Moc_Core
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.richText || ! wp.blockEditor || ! wp.components || ! wp.element ) {
		return;
	}
	const el = wp.element.createElement;
	const { Fragment } = wp.element;
	const { __, sprintf } = wp.i18n;
	const { BlockControls } = wp.blockEditor;
	const { ToolbarGroup, ToolbarDropdownMenu, Popover } = wp.components;
	const NAME = 'moc/setting-token';
	const tokens = window.mocSettingTokens || [];

	const settings = {
		title: __( 'Value from Site settings', 'moc' ),
		tagName: 'span',
		className: 'moc-token',
		attributes: { token: 'data-moc-token' },
		contentEditable: false,
	};

	/**
	 * Text as HTML.
	 *
	 * @param {string} text Text.
	 * @return {string} Escaped HTML.
	 */
	function escapeHtml( text ) {
		return String( text ).replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' ).replace( /"/g, '&quot;' );
	}

	/**
	 * Token by key.
	 *
	 * @param {string} key Key.
	 * @return {Object|null} Token.
	 */
	function find( key ) {
		for ( let i = 0; i < tokens.length; i++ ) {
			if ( tokens[ i ].key === key ) {
				return tokens[ i ];
			}
		}
		return null;
	}

	/**
	 * Where a value is changed.
	 *
	 * @param {Object} token Token.
	 * @return {string} Link text.
	 */
	function editLabel( token ) {
		return 0 === token.key.indexOf( 'free_shipping_threshold' )
			? __( 'Edit shipping zone', 'moc' )
			: __( 'Edit in Site settings', 'moc' );
	}

	/**
	 * Popover shown while a token is selected.
	 *
	 * @param {Object} props Format edit props.
	 * @return {Element} Popover.
	 */
	function Info( props ) {
		const anchor = wp.richText.useAnchor
			? wp.richText.useAnchor( { editableContentElement: props.contentRef && props.contentRef.current, settings } )
			: undefined;
		const key = props.activeObjectAttributes && props.activeObjectAttributes.token;
		const token = find( key );
		return el(
			Popover,
			{ anchor, placement: 'bottom', focusOnMount: false, className: 'moc-token-popover' },
			el(
				'div',
				{ style: { padding: '12px', width: '280px' } },
				el( 'p', { style: { margin: '0 0 6px' } }, el( 'strong', null, token ? token.label : __( 'Value from Site settings', 'moc' ) ), token && token.value ? ': ' + token.value : '' ),
				el( 'p', { style: { margin: '0 0 6px' } }, __( 'Updates automatically from Site settings. To remove it, press Backspace or Delete next to it.', 'moc' ) ),
				token && token.url ? el( 'a', { href: token.url, target: '_blank', rel: 'noopener noreferrer' }, editLabel( token ) ) : null
			)
		);
	}

	/**
	 * Toolbar button + popover.
	 *
	 * @param {Object} props Format edit props.
	 * @return {Element} UI.
	 */
	function Edit( props ) {
		const controls = tokens.map( function ( token ) {
			return {
				title: sprintf(
					/* translators: 1: name of the value, 2: current value. */
					__( '%1$s: %2$s', 'moc' ),
					token.label,
					token.value || __( 'not set', 'moc' )
				),
				isDisabled: ! token.value,
				onClick() {
					props.onChange(
						wp.richText.insertObject( props.value, {
							type: NAME,
							attributes: { token: token.key },
							innerHTML: escapeHtml( token.value ),
						} )
					);
				},
			};
		} );
		return el(
			Fragment,
			null,
			el(
				BlockControls,
				{ group: 'other' },
				el(
					ToolbarGroup,
					null,
					el( ToolbarDropdownMenu, {
						icon: 'admin-settings',
						label: __( 'Insert value from Site settings', 'moc' ),
						controls,
					} )
				)
			),
			props.isObjectActive ? el( Info, props ) : null
		);
	}

	wp.richText.registerFormatType( NAME, Object.assign( {}, settings, { edit: Edit } ) );
} )( window.wp );
