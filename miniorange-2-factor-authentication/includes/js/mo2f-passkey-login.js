/**
 * "Log in with a passkey" button on wp-login.php and the WooCommerce login form.
 *
 * Expects a localized `mo2fPasskeyLogin` object: { ajaxUrl, nonce, workingText, cancelledText, errorText }.
 */
( function( window, document ) {
	'use strict';

	var config = window.mo2fPasskeyLogin || {};

	function supported() {
		return !! ( window.PublicKeyCredential && window.isSecureContext !== false && navigator.credentials && typeof navigator.credentials.get === 'function' && window.fetch && window.FormData && window.Promise );
	}

	function base64UrlToBuffer( value ) {
		var base64 = String( value || '' ).replace( /-/g, '+' ).replace( /_/g, '/' );
		var binary = window.atob( base64 + '==='.slice( ( base64.length + 3 ) % 4 ) );
		var bytes = new Uint8Array( binary.length );
		for ( var i = 0; i < binary.length; i++ ) {
			bytes[ i ] = binary.charCodeAt( i );
		}
		return bytes.buffer;
	}

	function bufferToBase64Url( buffer ) {
		var bytes = new Uint8Array( buffer );
		var binary = '';
		for ( var i = 0; i < bytes.byteLength; i++ ) {
			binary += String.fromCharCode( bytes[ i ] );
		}
		return window.btoa( binary ).replace( /\+/g, '-' ).replace( /\//g, '_' ).replace( /=+$/, '' );
	}

	function userError( message ) {
		var error = new Error( message );
		error.mo2fUser = true;
		return error;
	}

	function post( data ) {
		var body = new FormData();
		body.append( 'action', 'mo_two_factor_ajax' );
		body.append( 'nonce', config.nonce );
		Object.keys( data ).forEach( function( key ) {
			body.append( key, data[ key ] );
		} );
		return window.fetch( config.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } ).then( function( response ) {
			return response.json();
		} );
	}

	function responseError( response ) {
		return userError( response && typeof response.data === 'string' && response.data ? response.data : config.errorText );
	}

	function showStatus( wrap, message ) {
		var status = wrap.querySelector( '.mo2f-passkey-login-status' );
		if ( status ) {
			status.textContent = message || '';
			status.style.display = message ? 'block' : 'none';
		}
	}

	function start( wrap, button ) {
		var form = wrap.closest( 'form' );
		var userField = form ? form.querySelector( 'input[name="log"], input[name="username"]' ) : null;
		var remember = form ? form.querySelector( 'input[name="rememberme"]' ) : null;
		var redirectField = form ? form.querySelector( 'input[name="redirect_to"], input[name="redirect"]' ) : null;
		var redirectTo = redirectField && redirectField.value ? redirectField.value : ( wrap.getAttribute( 'data-redirect' ) || '' );
		var requestId = '';

		button.disabled = true;
		showStatus( wrap, config.workingText );

		post( {
			mo_2f_two_factor_ajax: 'mo2f_passkey_login_options',
			mo2f_passkey_identifier: userField ? userField.value.trim() : '',
		} ).then( function( response ) {
			if ( ! response || ! response.success || ! response.data || ! response.data.publicKey ) {
				throw responseError( response );
			}
			requestId = response.data.requestId;
			var publicKey = response.data.publicKey;
			publicKey.challenge = base64UrlToBuffer( publicKey.challenge );
			if ( Array.isArray( publicKey.allowCredentials ) ) {
				publicKey.allowCredentials.forEach( function( credential ) {
					credential.id = base64UrlToBuffer( credential.id );
				} );
			}
			return navigator.credentials.get( { publicKey: publicKey } ).catch( function() {
				throw userError( config.cancelledText );
			} );
		} ).then( function( assertion ) {
			var payload = {
				id: assertion.id,
				rawId: bufferToBase64Url( assertion.rawId ),
				type: assertion.type,
				response: {
					clientDataJSON: bufferToBase64Url( assertion.response.clientDataJSON ),
					authenticatorData: bufferToBase64Url( assertion.response.authenticatorData ),
					signature: bufferToBase64Url( assertion.response.signature ),
					userHandle: assertion.response.userHandle ? bufferToBase64Url( assertion.response.userHandle ) : '',
				},
			};
			return post( {
				mo_2f_two_factor_ajax: 'mo2f_passkey_login_verify',
				mo2f_passkey_request_id: requestId,
				mo2f_passkey_assertion: JSON.stringify( payload ),
				mo2f_passkey_remember: remember && remember.checked ? 'true' : 'false',
				redirect_to: redirectTo,
			} );
		} ).then( function( response ) {
			if ( response && response.success && response.data && response.data.redirect ) {
				window.location.href = response.data.redirect;
				return;
			}
			throw responseError( response );
		} ).catch( function( error ) {
			button.disabled = false;
			showStatus( wrap, error && error.mo2fUser ? error.message : config.errorText );
		} );
	}

	function init() {
		var wraps = document.querySelectorAll( '.mo2f-passkey-login' );
		for ( var i = 0; i < wraps.length; i++ ) {
			var wrap = wraps[ i ];
			if ( ! supported() ) {
				wrap.parentNode.removeChild( wrap );
				continue;
			}
			var form = wrap.closest( 'form' );
			var submit = form ? form.querySelector( 'p.submit' ) : null;
			if ( 'wp-login' === wrap.getAttribute( 'data-context' ) && submit && submit.parentNode === form ) {
				form.appendChild( wrap );
			}
			wrap.style.display = 'block';
			var button = wrap.querySelector( '.mo2f-passkey-login-button' );
			if ( button ) {
				button.addEventListener( 'click', start.bind( null, wrap, button ) );
			}
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}( window, document ) );
