/**
 * Mộc Roastery blocks – editor helpers shared by every block (no build step: plain wp.* globals).
 *
 * window.mocBlocksUI:
 * - Icon        – an icon of the theme sprite, drawn inline (the editor canvas has no sprite).
 * - Text        – RichText typed directly on the canvas, with a clear placeholder.
 * - LinkTools   – toolbar buttons that open a link popover (LinkControl, like the core Button block).
 * - useMediaUrl – URL of an attachment from the Media Library (core data store).
 * - MediaTools  – toolbar: Replace (Media Library / upload) and Remove image.
 * - MediaFigure – the image itself; click it to choose another one; a placeholder when empty.
 * - MediaButton – canvas button that opens the Media Library (background photos behind text).
 * - AltControl  – sidebar field for the alternative text.
 * - Preview     – ServerSideRender of a dynamic part (product grid, forms), not clickable.
 * - SettingsNote – sidebar notice with a link to the screen where shared content is edited.
 *
 * @package Moc_Core
 */
( function ( wp ) {
	'use strict';

	const el = wp.element.createElement;
	const { Fragment, useState } = wp.element;
	const { __, sprintf } = wp.i18n;
	const be = wp.blockEditor;
	const { RichText, BlockControls, MediaUpload, MediaUploadCheck, MediaPlaceholder, MediaReplaceFlow } = be;
	const LinkControl = be.LinkControl || be.__experimentalLinkControl;
	const URLInput = be.URLInput;
	const { Popover, ToolbarGroup, ToolbarButton, TextareaControl, Spinner, Disabled, Notice } = wp.components;
	const ServerSideRender = wp.serverSideRender;
	const data = window.mocBlocksData || { icons: {}, iconNames: [] };

	/**
	 * Theme icon.
	 *
	 * @param {Object} props { name, className }.
	 * @return {Element|null} SVG.
	 */
	function Icon( props ) {
		const icon = data.icons && data.icons[ props.name ];
		if ( ! icon ) {
			return null;
		}
		return el( 'svg', {
			className: 'icon ' + ( props.className || 'icon--sm' ),
			'aria-hidden': 'true',
			focusable: 'false',
			viewBox: icon.viewBox,
			// Markup of the theme's own sprite file (template-parts/icons.php), not user input.
			dangerouslySetInnerHTML: { __html: icon.body },
		} );
	}

	/**
	 * Text edited on the canvas.
	 *
	 * @param {Object} props RichText props + `plain` (no formatting, e.g. button labels).
	 * @return {Element} RichText.
	 */
	function Text( props ) {
		const rest = Object.assign( {}, props );
		const plain = !! rest.plain;
		delete rest.plain;
		return el(
			RichText,
			Object.assign(
				{
					// moc/setting-token: "Insert value from Site settings" (assets/js/setting-token.js).
					allowedFormats: plain ? [] : [ 'core/bold', 'core/italic', 'core/link', 'moc/setting-token' ],
					withoutInteractiveFormatting: plain,
					disableLineBreaks: true,
				},
				rest
			)
		);
	}

	/**
	 * Toolbar link buttons; each opens a link popover anchored to its button on the canvas.
	 *
	 * @param {Object} props { links: [ { label, url, onChange, anchor } ] }.
	 * @return {Element} Toolbar.
	 */
	function LinkTools( props ) {
		const [ open, setOpen ] = useState( -1 );
		const links = props.links || [];
		const current = open >= 0 ? links[ open ] : null;
		let editor = null;
		if ( current ) {
			editor = LinkControl
				? el( LinkControl, {
					value: { url: current.url || '' },
					settings: [],
					onChange( value ) {
						current.onChange( value && value.url ? value.url : '' );
					},
					onRemove() {
						current.onChange( '' );
						setOpen( -1 );
					},
				} )
				: el( 'div', { style: { padding: '8px', minWidth: '280px' } }, el( URLInput, {
					value: current.url || '',
					label: current.label,
					onChange( url ) {
						current.onChange( url );
					},
				} ) );
		}
		return el(
			Fragment,
			null,
			el(
				BlockControls,
				{ group: 'other' },
				el(
					ToolbarGroup,
					null,
					links.map( function ( link, i ) {
						return el( ToolbarButton, {
							key: i,
							icon: 'admin-links',
							label: link.label,
							showTooltip: true,
							isPressed: open === i,
							onClick() {
								setOpen( open === i ? -1 : i );
							},
						} );
					} )
				)
			),
			current &&
				el(
					Popover,
					{
						anchor: current.anchor || undefined,
						placement: 'bottom',
						focusOnMount: 'firstElement',
						onClose() {
							setOpen( -1 );
						},
					},
					editor
				)
		);
	}

	/**
	 * URL of a Media Library image (a size when available).
	 *
	 * @param {number} id   Attachment ID.
	 * @param {string} size Size slug.
	 * @return {Object} { url, loading }.
	 */
	function useMediaUrl( id, size ) {
		return wp.data.useSelect(
			function ( select ) {
				if ( ! id ) {
					return { url: '', loading: false };
				}
				const media = select( 'core' ).getMedia( id );
				if ( ! media ) {
					return { url: '', loading: true };
				}
				const sizes = media.media_details && media.media_details.sizes;
				const url = sizes && size && sizes[ size ] ? sizes[ size ].source_url : media.source_url;
				return { url, loading: false, alt: media.alt_text || '' };
			},
			[ id, size ]
		);
	}

	/**
	 * Toolbar: Replace image / Remove image.
	 *
	 * @param {Object} props { id, url, label, onSelect, onRemove }.
	 * @return {Element} Toolbar.
	 */
	function MediaTools( props ) {
		return el(
			BlockControls,
			{ group: 'other' },
			el( MediaReplaceFlow, {
				mediaId: props.id || undefined,
				mediaURL: props.url || undefined,
				allowedTypes: [ 'image' ],
				accept: 'image/*',
				name: props.id ? props.label || __( 'Replace image', 'moc' ) : props.addLabel || __( 'Add image', 'moc' ),
				onSelect: props.onSelect,
			} ),
			props.id
				? el(
					ToolbarGroup,
					null,
					el( ToolbarButton, {
						icon: 'trash',
						label: __( 'Remove image', 'moc' ),
						showTooltip: true,
						onClick: props.onRemove,
					} )
				)
				: null
		);
	}

	/**
	 * The image on the canvas (click to replace) or a placeholder to pick one.
	 *
	 * @param {Object} props { id, url, loading, alt, label, tagName, className, imgClassName, onSelect }.
	 * @return {Element} Figure.
	 */
	function MediaFigure( props ) {
		const tag = props.tagName || 'figure';
		if ( ! props.id ) {
			return el(
				tag,
				{ className: props.className },
				el( MediaPlaceholder, {
					icon: 'format-image',
					labels: { title: props.label, instructions: __( 'Upload a photo or pick one from the Media Library.', 'moc' ) },
					accept: 'image/*',
					allowedTypes: [ 'image' ],
					onSelect: props.onSelect,
				} )
			);
		}
		if ( props.loading || ! props.url ) {
			return el( tag, { className: props.className }, el( Spinner ) );
		}
		return el(
			tag,
			{ className: props.className },
			el(
				MediaUploadCheck,
				{ fallback: el( 'img', { className: props.imgClassName, src: props.url, alt: props.alt || '' } ) },
				el( MediaUpload, {
					allowedTypes: [ 'image' ],
					value: props.id,
					onSelect: props.onSelect,
					render( obj ) {
						const name = sprintf(
							/* translators: %s: name of the photo, e.g. Hero photo. */
							__( '%s – click to choose another image from the Media Library', 'moc' ),
							props.label || __( 'Image', 'moc' )
						);
						return el( 'img', {
							className: props.imgClassName,
							src: props.url,
							alt: props.alt || '',
							role: 'button',
							tabIndex: 0,
							'aria-label': name,
							'aria-haspopup': 'dialog',
							// The editor sets pointer-events: none on `.wp-block img:not([draggable])`; with the
							// attribute the photo itself takes the click (BE-MOC-R3-01: click the photo → Media Library).
							draggable: 'false',
							title: __( 'Click to replace the image', 'moc' ),
							style: { cursor: 'pointer' },
							onClick: obj.open,
							onKeyDown( event ) {
								if ( 'Enter' === event.key || ' ' === event.key ) {
									event.preventDefault();
									obj.open();
								}
							},
						} );
					},
				} )
			)
		);
	}

	/**
	 * Button on the canvas for a background photo (behind text, so the photo itself cannot be clicked):
	 * opens the Media Library.
	 *
	 * @param {Object} props { id, label, onSelect }.
	 * @return {Element|null} Button.
	 */
	function MediaButton( props ) {
		return el(
			MediaUploadCheck,
			null,
			el( MediaUpload, {
				allowedTypes: [ 'image' ],
				value: props.id || undefined,
				onSelect: props.onSelect,
				render( obj ) {
					return el(
						'button',
						{
							type: 'button',
							className: 'moc-media-button',
							'aria-label': props.label,
							'aria-haspopup': 'dialog',
							onClick: obj.open,
						},
						props.label
					);
				},
			} )
		);
	}

	/**
	 * Sidebar field: alternative text of the block's image.
	 *
	 * @param {Object} props { value, fallback, onChange }.
	 * @return {Element} Textarea.
	 */
	function AltControl( props ) {
		return el( TextareaControl, {
			label: __( 'Alternative text', 'moc' ),
			help: __( 'Describe the photo for people who cannot see it. Empty = the text saved in the Media Library.', 'moc' ),
			value: props.value || '',
			placeholder: props.fallback || '',
			onChange: props.onChange,
			__nextHasNoMarginBottom: true,
		} );
	}

	/**
	 * Server-rendered preview of a dynamic part (not clickable in the editor).
	 *
	 * @param {Object} props { block, attributes, urlQueryArgs, wrapperId }.
	 * @return {Element} Preview.
	 */
	function Preview( props ) {
		const preview = el( Disabled, null, el( ServerSideRender, {
			block: props.block,
			attributes: props.attributes || {},
			urlQueryArgs: props.urlQueryArgs,
			skipBlockSupportAttributes: true,
		} ) );
		// The theme styles the product cards under #content (as on the front end).
		return props.wrapperId ? el( 'div', { id: props.wrapperId }, preview ) : preview;
	}

	/**
	 * Sidebar notice: shared content edited on another screen.
	 *
	 * @param {Object} props { text, url, linkText }.
	 * @return {Element} Notice.
	 */
	function SettingsNote( props ) {
		return el(
			Notice,
			{ status: 'info', isDismissible: false },
			el( 'p', null, props.text ),
			props.url ? el( 'p', null, el( 'a', { href: props.url, target: '_blank', rel: 'noopener noreferrer' }, props.linkText || __( 'Open settings', 'moc' ) ) ) : null
		);
	}

	window.mocBlocksUI = {
		el,
		data,
		Icon,
		Text,
		LinkTools,
		useMediaUrl,
		MediaTools,
		MediaFigure,
		MediaButton,
		AltControl,
		Preview,
		SettingsNote,
	};
} )( window.wp );
