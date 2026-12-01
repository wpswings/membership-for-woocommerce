/* Membership Features settings page. */
( function ( $ ) {
	'use strict';
	$( function () {
		if ( $.fn.wpColorPicker ) {
			$( '.mfw-feature-color' ).wpColorPicker();
		}
		$( document ).on( 'click', '[data-mfw-confirm]', function ( e ) {
			if ( ! window.confirm( $( this ).data( 'mfw-confirm' ) ) ) {
				e.preventDefault();
			}
		} );
	} );
} )( jQuery );
