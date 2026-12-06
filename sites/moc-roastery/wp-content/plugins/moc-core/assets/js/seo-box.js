/**
 * SEO box (moc-core/includes/seo-fields.php): live "n / max characters" counter.
 *
 * @package Moc_Core
 */
( function () {
	'use strict';
	const sprintf = window.wp && window.wp.i18n ? window.wp.i18n.sprintf : null;
	const __ = window.wp && window.wp.i18n ? window.wp.i18n.__ : ( s ) => s;

	function update( field ) {
		const out = document.getElementById( field.getAttribute( 'data-moc-count' ) );
		if ( ! out ) {
			return;
		}
		const max = parseInt( out.getAttribute( 'data-max' ), 10 ) || 0;
		const n = Array.from( field.value ).length;
		/* translators: 1: characters typed, 2: maximum. */
		const text = __( '%1$d / %2$d characters', 'moc' );
		out.textContent = sprintf ? sprintf( text, n, max ) : n + ' / ' + max;
	}

	function init() {
		document.querySelectorAll( '[data-moc-count]:not([data-moc-ready])' ).forEach( function ( field ) {
			field.setAttribute( 'data-moc-ready', '1' );
			field.addEventListener( 'input', function () {
				update( field );
			} );
			update( field );
		} );
	}

	// The block editor adds the meta box area after the page has loaded.
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
	window.addEventListener( 'load', init );
} )();
