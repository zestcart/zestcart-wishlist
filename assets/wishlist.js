/**
 * Wishlist hearts. Fills them in from the shopper's list (pages never print it, so cached pages
 * stay right), saves or removes on click, keeps header counts in step, and on the Wishlist page
 * takes a removed product off the list.
 *
 * Signed-in shoppers' lists are saved to their account through the REST API; guests' are kept in
 * a cookie, which moves into their account when they log in.
 */
( function () {
	var cfg = window.zcwlConfig;
	if ( ! cfg ) {
		return;
	}
	var i18n = window.wp && window.wp.i18n ? window.wp.i18n : { __: function ( s ) { return s; } };
	var __ = i18n.__;

	var readCookie = function () {
		var m = document.cookie.match( new RegExp( '(?:^|; )' + cfg.cookie + '=([^;]*)' ) );
		return m ? decodeURIComponent( m[ 1 ] ).split( '.' ).map( Number ).filter( function ( n ) { return n > 0; } ) : [];
	};
	var writeCookie = function ( list ) {
		var secure = window.location.protocol === 'https:' ? '; Secure' : '';
		document.cookie = cfg.cookie + '=' + list.join( '.' ) + '; path=/; max-age=' + ( list.length ? 31536000 : 0 ) + '; SameSite=Lax' + secure;
	};

	var items = cfg.signedIn ? cfg.items.slice() : readCookie();

	// One polite live region for "Saved to your wishlist" and errors.
	var live = document.createElement( 'div' );
	live.className = 'screen-reader-text';
	live.setAttribute( 'role', 'status' );
	document.body.appendChild( live );
	var say = function ( text ) {
		live.textContent = '';
		window.setTimeout( function () { live.textContent = text; }, 50 );
	};

	var paint = function () {
		document.querySelectorAll( '[data-zcwl]' ).forEach( function ( btn ) {
			var on = items.indexOf( Number( btn.getAttribute( 'data-zcwl' ) ) ) !== -1;
			btn.classList.toggle( 'is-active', on );
			var label = btn.querySelector( '[data-zcwl-label]' );
			if ( label ) {
				label.textContent = on ? __( 'In your wishlist', 'zestcart-wishlist' ) : __( 'Add to wishlist', 'zestcart-wishlist' );
			} else {
				btn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			}
		} );
		document.querySelectorAll( '[data-zcwl-count]' ).forEach( function ( el ) {
			el.textContent = String( items.length );
			el.hidden = ! items.length;
		} );
	};

	var set = function ( id, on ) {
		items = items.filter( function ( x ) { return x !== id; } );
		if ( on ) {
			items.unshift( id );
		}
		items = items.slice( 0, cfg.max );
	};

	// On the shopper's own Wishlist page, a removed product leaves the list.
	var dropCard = function ( btn ) {
		var own = btn.closest( '[data-zcwl-own]' );
		var card = btn.closest( '[data-zcwl-list] .zc-card' );
		if ( ! own || ! card ) {
			return;
		}
		card.remove();
		if ( ! own.querySelector( '[data-zcwl-list] .zc-card' ) ) {
			own.querySelectorAll( '[data-zcwl-list], [data-zcwl-share-box], [data-zcwl-registry-form], .zcwl-note' ).forEach( function ( el ) { el.hidden = true; } );
			var empty = own.querySelector( '[data-zcwl-empty]' );
			if ( empty ) {
				empty.hidden = false;
			}
		}
	};

	/* ---- Gift registry ---- */

	var post = function ( url, body, headers ) {
		return window.fetch( url, {
			method: 'POST',
			credentials: 'same-origin',
			headers: Object.assign( { 'Content-Type': 'application/json' }, headers || {} ),
			body: JSON.stringify( body ),
		} ).then( function ( r ) {
			return r.json().catch( function () { return {}; } ).then( function ( data ) {
				if ( ! r.ok ) {
					throw new Error( data && data.message ? data.message : '' );
				}
				return data;
			} );
		} );
	};

	// The owner changes how many of a product they'd like (saved a moment after they stop typing).
	var wantedTimers = {};
	document.addEventListener( 'input', function ( e ) {
		var input = e.target.closest( '[data-zcwl-wanted]' );
		if ( ! input || ! cfg.signedIn ) {
			return;
		}
		var id = Number( input.getAttribute( 'data-zcwl-wanted' ) );
		window.clearTimeout( wantedTimers[ id ] );
		wantedTimers[ id ] = window.setTimeout( function () {
			var n = Math.max( 1, Math.min( 99, parseInt( input.value, 10 ) || 1 ) );
			input.value = n;
			post( cfg.wanted, { product_id: id, wanted: n }, { 'X-WP-Nonce': cfg.nonce } )
				.then( function () { say( __( 'Saved', 'zestcart-wishlist' ) ); } )
				.catch( function ( err ) { say( ( err && err.message ) || __( 'Couldn’t save. Please try again.', 'zestcart-wishlist' ) ); } );
		}, 600 );
	} );

	// The owner names the occasion (or turns the registry off): saved, then the page reloads with the counts.
	var saveRegistry = function ( form, body ) {
		var status = form.querySelector( '.zcwl-registry__status' );
		form.classList.add( 'is-busy' );
		post( cfg.registry, body, { 'X-WP-Nonce': cfg.nonce } ).then( function () {
			window.location.reload();
		} ).catch( function ( err ) {
			form.classList.remove( 'is-busy' );
			if ( status ) {
				status.textContent = ( err && err.message ) || __( 'Couldn’t save. Please try again.', 'zestcart-wishlist' );
			}
		} );
	};
	document.addEventListener( 'submit', function ( e ) {
		var form = e.target.closest( '[data-zcwl-registry-form]' );
		if ( ! form ) {
			return;
		}
		e.preventDefault();
		var status = form.querySelector( '.zcwl-registry__status' );
		var title = form.elements.title.value.trim();
		if ( ! title ) {
			if ( status ) {
				status.textContent = __( 'Give the occasion a name.', 'zestcart-wishlist' );
			}
			form.elements.title.focus();
			return;
		}
		saveRegistry( form, { title: title, date: form.elements.date.value, note: form.elements.note.value } );
	} );

	// A friend buys something from a shared registry: it goes in their cart marked as a gift.
	var storeNonce = '';
	var buyGift = function ( btn ) {
		var headers = {};
		if ( cfg.nonce ) {
			headers[ 'X-WP-Nonce' ] = cfg.nonce;
		}
		btn.disabled = true;
		btn.classList.add( 'is-busy' );
		var ready = storeNonce
			? Promise.resolve()
			: window.fetch( cfg.store + 'cart', { credentials: 'same-origin', headers: headers } ).then( function ( r ) {
				storeNonce = r.headers.get( 'X-ZestCart-Nonce' ) || '';
			} );
		ready.then( function () {
			return post( cfg.store + 'cart/items', {
				product_id: Number( btn.getAttribute( 'data-zcwl-product' ) ),
				quantity: 1,
				data: { zcwl_for: btn.getAttribute( 'data-zcwl-gift' ) },
			}, Object.assign( { 'X-ZestCart-Nonce': storeNonce }, headers ) );
		} ).then( function () {
			btn.classList.remove( 'is-busy' );
			var link = document.createElement( 'a' );
			link.className = 'zcwl-gift__added';
			link.href = cfg.cart;
			link.textContent = __( 'In your cart · View cart', 'zestcart-wishlist' );
			btn.replaceWith( link );
			say( __( 'Added to your cart as a gift', 'zestcart-wishlist' ) );
		} ).catch( function ( err ) {
			btn.disabled = false;
			btn.classList.remove( 'is-busy' );
			say( ( err && err.message ) || __( 'Couldn’t add it. Please try again.', 'zestcart-wishlist' ) );
		} );
	};

	document.addEventListener( 'click', function ( e ) {
		var gift = e.target.closest( '[data-zcwl-gift]' );
		if ( gift ) {
			e.preventDefault();
			buyGift( gift );
			return;
		}
		var off = e.target.closest( '[data-zcwl-registry-off]' );
		if ( off ) {
			saveRegistry( off.closest( '[data-zcwl-registry-form]' ), { title: '', date: '', note: '' } );
			return;
		}
		var copy = e.target.closest( '[data-zcwl-copy]' );
		if ( copy ) {
			var url = copy.getAttribute( 'data-zcwl-copy' );
			var done = function () {
				var was = copy.textContent;
				copy.textContent = __( 'Copied', 'zestcart-wishlist' );
				say( __( 'Link copied', 'zestcart-wishlist' ) );
				window.setTimeout( function () { copy.textContent = was; }, 2000 );
			};
			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( url ).then( done );
			} else {
				var input = document.getElementById( 'zcwl-share-url' );
				if ( input ) {
					input.select();
					try {
						if ( document.execCommand( 'copy' ) ) {
							done();
						}
					} catch ( err ) {}
				}
			}
			return;
		}

		var btn = e.target.closest( '[data-zcwl]' );
		if ( ! btn ) {
			return;
		}
		e.preventDefault();
		if ( ! cfg.signedIn && ! cfg.guests ) {
			window.location.href = cfg.login;
			return;
		}
		var id = Number( btn.getAttribute( 'data-zcwl' ) );
		var on = items.indexOf( id ) === -1;
		var before = items.slice();
		set( id, on );
		paint();
		say( on ? __( 'Saved to your wishlist', 'zestcart-wishlist' ) : __( 'Removed from your wishlist', 'zestcart-wishlist' ) );
		if ( ! on ) {
			dropCard( btn );
		}

		if ( ! cfg.signedIn ) {
			writeCookie( items );
			return;
		}
		window.fetch( cfg.rest, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
			body: JSON.stringify( { product_id: id, saved: on } ),
		} ).then( function ( r ) {
			return r.json().then( function ( body ) {
				if ( ! r.ok ) {
					throw new Error( body && body.message ? body.message : '' );
				}
				items = body.items || items;
				paint();
			} );
		} ).catch( function ( err ) {
			items = before;
			paint();
			say( ( err && err.message ) || __( 'Couldn’t update your wishlist. Please try again.', 'zestcart-wishlist' ) );
		} );
	} );

	paint();
}() );
