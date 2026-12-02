/**
 * Front-end two-factor setup ([mo2f_2fa_setup] shortcode / My Account tab).
 */
( function( $, window, document ) {
	'use strict';

	var c = window.mo2fFeSetup || {};
	var codes = [];

	function msg( text ) {
		$( '#mo2f_fe_msg' ).text( text || '' );
	}

	function errorText( r ) {
		if ( r && typeof r.data === 'string' && r.data ) {
			return $( '<div>' ).html( r.data ).text();
		}
		if ( r && r.data && r.data.status === 'MO2F_ACCOUNT_LOCKED' ) {
			return c.i18n.locked;
		}
		return c.i18n.error;
	}

	function post( data, button ) {
		data.action = 'mo_two_factor_ajax';
		data.nonce = c.nonce;
		data.mo2f_session_id = c.sessionId;
		if ( button ) {
			button.prop( 'disabled', true );
		}
		return $.post( c.ajaxurl, data ).always( function() {
			if ( button ) {
				button.prop( 'disabled', false );
			}
		} ).fail( function() {
			msg( c.i18n.error );
		} );
	}

	function showPanel( method ) {
		$( '.mo2f-fe-panel' ).attr( 'hidden', true );
		$( '.mo2f-fe-panel[data-method="' + method + '"]' ).removeAttr( 'hidden' );
		msg( '' );
	}

	function goNext() {
		if ( c.redirect ) {
			window.location.href = c.redirect;
		} else {
			window.location.reload();
		}
	}

	function complete() {
		msg( c.i18n.busy );
		$.post( c.ajaxurl, { action: 'mo2f_fe_setup_complete', nonce: c.feNonce } ).done( function( r ) {
			if ( ! r || ! r.success ) {
				msg( errorText( r ) );
				return;
			}
			msg( '' );
			codes = r.data.codes || [];
			$( '#mo2f_fe_status, #mo2f_fe_setup_area' ).attr( 'hidden', true );
			var done = $( '#mo2f_fe_done' );
			done.find( '.mo2f-fe-done-text' ).text( c.i18n.done.replace( '%s', r.data.method || '' ) );
			if ( codes.length ) {
				var list = $( '#mo2f_fe_codes' ).empty();
				$.each( codes, function( i, code ) {
					$( '<li>' ).text( code ).appendTo( list );
				} );
				$( '#mo2f_fe_codes_emailed' ).attr( 'hidden', ! r.data.emailed );
				$( '#mo2f_fe_codes_wrap' ).removeAttr( 'hidden' );
				done.removeAttr( 'hidden' );
			} else {
				done.removeAttr( 'hidden' );
				setTimeout( goNext, 1500 );
			}
		} ).fail( function() {
			msg( c.i18n.error );
		} );
	}

	function handle( r ) {
		if ( r && r.success ) {
			complete();
		} else {
			msg( errorText( r ) );
		}
	}

	window.mo2fFeSetupComplete = complete;
	window.mo_option_hide = function() {
		var selects = $( '.mo2f-fe-kba select.mo2f_kba_ques' );
		var chosen = selects.map( function() {
			return $( this ).val();
		} ).get().filter( Boolean );
		selects.each( function() {
			var own = $( this ).val();
			$( this ).find( 'option' ).each( function() {
				var v = $( this ).val();
				$( this ).prop( 'hidden', '' !== v && v !== own && chosen.indexOf( v ) !== -1 );
			} );
		} );
	};
	if ( typeof window.mo2f_show_message !== 'function' ) {
		window.mo2f_show_message = msg;
	}

	$( function() {
		$( '#mo2f_configure_kba tbody tr' ).each( function( i ) {
			var n = i + 1;
			$( this ).find( '#mo2f_kbaquestion_' + n ).attr( 'aria-label', c.i18n.question.replace( '%d', n ) );
			$( this ).find( '#mo2f_kba_ans' + n ).attr( 'aria-label', c.i18n.answer.replace( '%d', n ) );
		} );

		var qr = $( '#mo2f_fe_qr' );
		if ( qr.length && $.fn.qrcode ) {
			qr.qrcode( { render: 'image', size: 180, text: qr.data( 'qrcode' ) } );
		}

		$( 'input[name="mo2f_fe_method"]' ).on( 'change', function() {
			showPanel( $( this ).val() );
		} );
		var checked = $( 'input[name="mo2f_fe_method"]:checked' );
		if ( checked.length ) {
			showPanel( checked.val() );
		}

		$( '#mo2f_fe_change' ).on( 'click', function() {
			$( '#mo2f_fe_setup_area' ).removeAttr( 'hidden' );
			$( this ).closest( 'p' ).attr( 'hidden', true );
		} );
		$( '#mo2f_fe_cancel' ).on( 'click', function() {
			$( '#mo2f_fe_setup_area' ).attr( 'hidden', true );
			$( '#mo2f_fe_change' ).closest( 'p' ).removeAttr( 'hidden' );
			msg( '' );
		} );

		$( '#mo2f_fe_verify' ).on( 'click', function() {
			msg( c.i18n.busy );
			post( {
				mo_2f_two_factor_ajax: 'mo2f_validate_otp_for_configuration',
				mo2f_otp_based_method: c.methods.ga,
				otp_token: $.trim( $( '#mo2f_fe_code' ).val() ),
				ga_secret: $( '#mo2f_fe_secret' ).data( 'secret' ),
				redirect_to: ''
			}, $( this ) ).done( handle );
		} );

		$( '#mo2f_fe_email_send' ).on( 'click', function() {
			msg( c.i18n.sending );
			post( {
				mo_2f_two_factor_ajax: 'mo2f_send_otp_for_configuration',
				mo2f_otp_based_method: c.methods.email,
				mo2f_phone_email_telegram: $.trim( $( '#mo2f_fe_email' ).val() )
			}, $( this ) ).done( function( r ) {
				if ( r && r.success ) {
					msg( $( '<div>' ).html( r.data ).text() );
					$( '#mo2f_fe_email_verify_row' ).removeAttr( 'hidden' );
					$( '#mo2f_fe_email_code' ).trigger( 'focus' );
				} else {
					msg( errorText( r ) );
				}
			} );
		} );

		$( '#mo2f_fe_email_verify' ).on( 'click', function() {
			msg( c.i18n.busy );
			post( {
				mo_2f_two_factor_ajax: 'mo2f_validate_otp_for_configuration',
				mo2f_otp_based_method: c.methods.email,
				mo2f_phone_email_telegram: $.trim( $( '#mo2f_fe_email' ).val() ),
				otp_token: $.trim( $( '#mo2f_fe_email_code' ).val() ),
				redirect_to: ''
			}, $( this ) ).done( handle );
		} );

		$( '#mo2f_fe_kba_save' ).on( 'click', function() {
			var data = {
				mo_2f_two_factor_ajax: 'mo2f_set_kba',
				session_id: c.sessionId,
				redirect_to: ''
			};
			for ( var i = 1; i <= c.kbaCount; i++ ) {
				data[ 'mo2f_kbaquestion_' + i ] = $( '#mo2f_kbaquestion_' + i ).val();
				data[ 'mo2f_kba_ans' + i ] = $( '#mo2f_kba_ans' + i ).val();
			}
			msg( c.i18n.busy );
			post( data, $( this ) ).done( handle );
		} );

		if ( $( '#mo2f_fe_passkey_add' ).length ) {
			if ( typeof window.mo2fPasskeySupported === 'function' && ! window.mo2fPasskeySupported() ) {
				$( '#mo2f_fe_passkey_unsupported' ).removeAttr( 'hidden' );
				$( '#mo2f_fe_passkey_add' ).prop( 'disabled', true );
			}
			$( '#mo2f_fe_passkey_add' ).on( 'click', function() {
				msg( '' );
				if ( typeof window.mo2fPasskeyStartRegistration === 'function' ) {
					window.mo2fPasskeyStartRegistration();
				}
			} );
		}

		$( '#mo2f_fe_codes_copy' ).on( 'click', function() {
			var btn = $( this ), text = codes.join( '\n' );
			var copied = function() {
				btn.text( c.i18n.copied );
				setTimeout( function() {
					btn.text( c.i18n.copy );
				}, 2000 );
			};
			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( text ).then( copied );
			} else {
				var tmp = $( '<textarea>' ).val( text ).appendTo( 'body' ).trigger( 'select' );
				document.execCommand( 'copy' );
				tmp.remove();
				copied();
			}
		} );

		$( '#mo2f_fe_codes_download' ).on( 'click', function() {
			var text = c.i18n.codesHead + '\r\n' + c.i18n.codesNote + '\r\n\r\n' + codes.join( '\r\n' ) + '\r\n';
			var url = URL.createObjectURL( new Blob( [ text ], { type: 'text/plain' } ) );
			var a = $( '<a>' ).attr( { href: url, download: 'backup-codes.txt' } ).appendTo( 'body' );
			a[ 0 ].click();
			a.remove();
			setTimeout( function() {
				URL.revokeObjectURL( url );
			}, 1000 );
		} );

		$( '#mo2f_fe_codes_print' ).on( 'click', function() {
			var win = window.open( '', '_blank', 'width=480,height=640' );
			if ( ! win ) {
				return;
			}
			var doc = win.document;
			doc.title = c.i18n.codesHead;
			var h = doc.createElement( 'h2' );
			h.textContent = c.i18n.codesHead;
			doc.body.appendChild( h );
			var p = doc.createElement( 'p' );
			p.textContent = c.i18n.codesNote;
			doc.body.appendChild( p );
			var ol = doc.createElement( 'ol' );
			ol.style.fontFamily = 'monospace';
			ol.style.fontSize = '16px';
			codes.forEach( function( code ) {
				var li = doc.createElement( 'li' );
				li.textContent = code;
				ol.appendChild( li );
			} );
			doc.body.appendChild( ol );
			win.focus();
			win.print();
		} );

		$( '#mo2f_fe_continue' ).on( 'click', goNext );
	} );
}( jQuery, window, document ) );
