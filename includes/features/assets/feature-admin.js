/* Membership Features settings page. */
( function ( $ ) {
	'use strict';
	$( function () {
		if ( $.fn.wpColorPicker ) {
			$( '.mfw-feature-color' ).wpColorPicker();
		}
		// "More" tabs menu (same markup as the plugin settings).
		$( document ).on( 'click', '.mfw-feature-wrap .mfw-redesign-main__more-toggle', function ( e ) {
			var $item = $( this ).closest( '.mfw-redesign-main__more' );
			e.preventDefault();
			$item.toggleClass( 'open' );
			$item.closest( '.mfw-redesign-main__navbar' ).toggleClass( 'mfw-redesign-main__navbar--more-open', $item.hasClass( 'open' ) );
			$( this ).attr( 'aria-expanded', $item.hasClass( 'open' ) ? 'true' : 'false' );
		} );
		$( document ).on( 'click', function ( e ) {
			if ( ! $( e.target ).closest( '.mfw-feature-wrap .mfw-redesign-main__more' ).length ) {
				$( '.mfw-feature-wrap .mfw-redesign-main__more' ).removeClass( 'open' ).find( '.mfw-redesign-main__more-toggle' ).attr( 'aria-expanded', 'false' );
				$( '.mfw-feature-wrap .mfw-redesign-main__navbar' ).removeClass( 'mfw-redesign-main__navbar--more-open' );
			}
		} );
		$( document ).on( 'click', '[data-mfw-confirm]', function ( e ) {
			if ( ! window.confirm( $( this ).data( 'mfw-confirm' ) ) ) {
				e.preventDefault();
			}
		} );
	} );
} )( jQuery );
