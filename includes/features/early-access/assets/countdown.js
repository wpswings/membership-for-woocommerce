/* Early access countdown. */
( function () {
	'use strict';
	function pad( n ) {
		return n < 10 ? '0' + n : String( n );
	}
	function tick( node ) {
		var diff = Math.max( 0, parseInt( node.getAttribute( 'data-launch' ), 10 ) * 1000 - Date.now() );
		var s = Math.floor( diff / 1000 );
		var d = Math.floor( s / 86400 );
		var h = Math.floor( ( s % 86400 ) / 3600 );
		var m = Math.floor( ( s % 3600 ) / 60 );
		node.textContent = diff > 0 ? d + 'd ' + pad( h ) + 'h ' + pad( m ) + 'm ' + pad( s % 60 ) + 's' : '';
		if ( diff <= 0 ) {
			window.setTimeout( function () {
				window.location.reload();
			}, 1500 );
			return false;
		}
		return true;
	}
	document.querySelectorAll( '.mfw-ea-countdown' ).forEach( function ( node ) {
		if ( tick( node ) ) {
			var timer = window.setInterval( function () {
				if ( ! tick( node ) ) {
					window.clearInterval( timer );
				}
			}, 1000 );
		}
	} );
} )();
