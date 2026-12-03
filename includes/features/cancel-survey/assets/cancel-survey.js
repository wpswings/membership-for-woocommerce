/* Cancellation survey + retention offer. */
( function ( $ ) {
	'use strict';

	var cfg = window.mfwCancelSurvey || {};
	var $modal, ref = '';

	function show( step ) {
		$modal.find( '.mfw-cs-step' ).attr( 'hidden', true );
		$modal.find( '[data-step="' + step + '"]' ).removeAttr( 'hidden' );
	}

	function open( membershipRef ) {
		ref = membershipRef;
		$modal.find( 'form' )[ 0 ].reset();
		$modal.find( '.mfw-cs-other' ).attr( 'hidden', true );
		$modal.find( '.mfw-cs-error' ).text( '' );
		$modal.find( '.mfw-cs-skip' ).toggle( ! cfg.required );
		show( 'survey' );
		$modal.removeAttr( 'hidden' );
		$modal.find( 'input[type=radio]' ).first().trigger( 'focus' );
	}

	function close() {
		$modal.attr( 'hidden', true );
	}

	function post( action, data ) {
		return $.post( cfg.ajaxUrl, $.extend( { action: action, nonce: cfg.nonce }, data ) );
	}

	function handle( res ) {
		if ( ! res || ! res.success ) {
			$modal.find( '.mfw-cs-error' ).text( res && res.data && res.data.message ? res.data.message : cfg.i18n.error );
			show( 'survey' );
			return;
		}
		var d = res.data;
		if ( 'offer' === d.step ) {
			$modal.find( '.mfw-cs-offer-title' ).text( d.offer.title );
			$modal.find( '.mfw-cs-offer-text' ).text( d.offer.text );
			$modal.find( '.mfw-cs-accept' ).text( d.offer.accept );
			$modal.find( '.mfw-cs-decline' ).text( d.offer.decline );
			show( 'offer' );
		} else if ( 'redirect' === d.step ) {
			window.location.href = d.redirect;
		} else {
			$modal.find( '.mfw-cs-done-text' ).text( d.message );
			show( 'done' );
		}
	}

	function submit( reason ) {
		post( 'mfw_cancel_survey_submit', {
			ref: ref,
			reason: reason,
			other: $modal.find( '.mfw-cs-other' ).val()
		} ).done( handle ).fail( function () {
			handle( null );
		} );
	}

	$( function () {
		$modal = $( '#mfw-cancel-survey' );
		if ( ! $modal.length ) {
			return;
		}

		// Run before the legacy confirm()+AJAX handler bound on document (bubble phase).
		window.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest ? e.target.closest( '.memberhip-cancel-button, .mfw-cancel-trigger' ) : null;
			if ( ! btn ) {
				return;
			}
			e.preventDefault();
			e.stopImmediatePropagation();
			var id = btn.getAttribute( 'data-ref' ) || ( 'm' + btn.getAttribute( 'data-membership_id' ) );
			open( id );
		}, true );

		$modal.on( 'change', 'input[name=mfw_cs_reason]', function () {
			$modal.find( '.mfw-cs-other' ).attr( 'hidden', 'other' !== this.value );
		} );

		$modal.on( 'submit', 'form', function ( e ) {
			e.preventDefault();
			var reason = $modal.find( 'input[name=mfw_cs_reason]:checked' ).val() || '';
			if ( ! reason ) {
				$modal.find( '.mfw-cs-error' ).text( cfg.i18n.pickReason );
				return;
			}
			submit( reason );
		} );

		$modal.on( 'click', '.mfw-cs-skip', function () {
			submit( '' );
		} );

		$modal.on( 'click', '.mfw-cs-accept, .mfw-cs-decline', function () {
			post( 'mfw_cancel_offer_decide', { accept: $( this ).hasClass( 'mfw-cs-accept' ) ? 'yes' : 'no' } )
				.done( handle )
				.fail( function () {
					handle( null );
				} );
		} );

		$modal.on( 'click', '.mfw-cs-finish', function () {
			window.location.reload();
		} );

		$modal.on( 'click', '.mfw-cs-close', close );
		$modal.on( 'click', function ( e ) {
			if ( e.target === $modal[ 0 ] ) {
				close();
			}
		} );
		$( document ).on( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! $modal.attr( 'hidden' ) ) {
				close();
			}
		} );
	} );
} )( jQuery );
