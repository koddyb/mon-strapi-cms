/* Tabula Ecommerce — panier latéral, ajout rapide, grilles de produits (filtres, tri, voir plus, carrousel). */
( function ( $ ) {
	var T = window.TABULA_SHOP || {};
	var drawer = document.querySelector( '[data-tb-drawer]' );

	function store( path, body ) {
		return fetch( T.store + path, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', Nonce: T.nonce },
			body: JSON.stringify( body || {} ),
		} ).then( function ( r ) {
			var n = r.headers.get( 'Nonce' );
			if ( n ) {
				T.nonce = n;
			}
			return r.json().then( function ( j ) {
				if ( ! r.ok ) {
					throw new Error( ( j && j.message ) || T.i18n.error );
				}
				return j;
			} );
		} );
	}

	/** Contenu du panier (fragments WooCommerce : panneau, compteurs, mini-panier d'Astra). */
	function refresh() {
		return fetch( T.fragments, { method: 'POST', credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( res ) {
				if ( res && res.fragments ) {
					Object.keys( res.fragments ).forEach( function ( sel ) {
						document.querySelectorAll( sel ).forEach( function ( el ) {
							var tmp = document.createElement( 'div' );
							tmp.innerHTML = res.fragments[ sel ];
							if ( tmp.firstElementChild ) {
								el.replaceWith( tmp.firstElementChild );
							}
						} );
					} );
					if ( $ ) {
						$( document.body ).trigger( 'wc_fragments_refreshed' );
					}
				}
			} );
	}

	function open() {
		if ( ! drawer ) {
			window.location.href = T.cartUrl;
			return;
		}
		drawer.hidden = false;
		document.documentElement.classList.add( 'tb-drawer-open' );
		requestAnimationFrame( function () {
			drawer.classList.add( 'is-open' );
		} );
		var x = drawer.querySelector( '.tb-drawer-x' );
		if ( x ) {
			x.focus();
		}
	}

	function close() {
		if ( ! drawer ) {
			return;
		}
		drawer.classList.remove( 'is-open' );
		document.documentElement.classList.remove( 'tb-drawer-open' );
		setTimeout( function () {
			drawer.hidden = true;
		}, 280 );
	}

	function add( id, qty, variation, btn ) {
		if ( btn ) {
			btn.classList.add( 'is-loading' );
			btn.disabled = true;
		}
		var body = { id: id, quantity: qty || 1 };
		if ( variation && variation.length ) {
			body.variation = variation;
		}
		return store( 'cart/add-item', body )
			.then( refresh )
			.then( function () {
				if ( T.drawer ) {
					open();
				} else if ( btn ) {
					btn.classList.add( 'is-added' );
				}
			} )
			.catch( function ( e ) {
				window.alert( e.message || T.i18n.error );
			} )
			.then( function () {
				if ( btn ) {
					btn.classList.remove( 'is-loading' );
					btn.disabled = false;
				}
			} );
	}

	document.addEventListener( 'click', function ( e ) {
		// Ajout rapide (cartes, produit vedette).
		var addBtn = e.target.closest( 'button[data-tb-add]' );
		if ( addBtn ) {
			e.preventDefault();
			add( parseInt( addBtn.getAttribute( 'data-tb-add' ), 10 ), 1, null, addBtn );
			return;
		}
		// Icône panier de l'en-tête : ouvre le panneau.
		var cartLink = e.target.closest( '.ast-site-header-cart a, .ast-header-woo-cart a, a.cart-container' );
		if ( cartLink && drawer && T.drawer ) {
			e.preventDefault();
			open();
			return;
		}
		if ( e.target.closest( '[data-tb-drawer] [data-close]' ) ) {
			close();
			return;
		}
		// Quantités et suppression dans le panneau.
		var item = e.target.closest( '.tb-di' );
		if ( item ) {
			var key = item.getAttribute( 'data-key' );
			var q = e.target.closest( '[data-qty]' );
			var del = e.target.closest( '[data-del]' );
			if ( q || del ) {
				item.classList.add( 'is-loading' );
				var cur = parseInt( item.querySelector( '.tb-qty span' ).textContent, 10 ) || 1;
				var next = del ? 0 : cur + parseInt( q.getAttribute( 'data-qty' ), 10 );
				( next <= 0 ? store( 'cart/remove-item', { key: key } ) : store( 'cart/update-item', { key: key, quantity: next } ) )
					.then( refresh )
					.catch( function ( err ) {
						window.alert( err.message );
						item.classList.remove( 'is-loading' );
					} );
			}
			return;
		}
		// Produit vedette : vignettes de la galerie.
		var th = e.target.closest( '.tb-feat-thumbs button' );
		if ( th ) {
			var feat = th.closest( '.tb-feat' );
			var main = feat.querySelector( '[data-feat-main]' );
			if ( main ) {
				main.removeAttribute( 'srcset' );
				main.src = th.getAttribute( 'data-feat-src' );
			}
			feat.querySelectorAll( '.tb-feat-thumbs button' ).forEach( function ( b ) {
				b.classList.toggle( 'is-on', b === th );
			} );
			return;
		}
		// Grilles : voir plus, filtres.
		var more = e.target.closest( '.tb-pgrid [data-more]' );
		if ( more ) {
			e.preventDefault();
			load( more.closest( '.tb-pgrid' ), false );
			return;
		}
		var chip = e.target.closest( '.tb-pgrid-chips button' );
		if ( chip ) {
			var grid = chip.closest( '.tb-pgrid' );
			grid.querySelectorAll( '.tb-pgrid-chips button' ).forEach( function ( b ) {
				var on = b === chip;
				b.classList.toggle( 'is-on', on );
				b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			} );
			grid.setAttribute( 'data-cat', chip.getAttribute( 'data-filter' ) || '' );
			load( grid, true );
			return;
		}
		// Carrousel.
		var nav = e.target.closest( '.tb-pgrid-nav button' );
		if ( nav ) {
			var track = nav.closest( '.tb-pgrid' ).querySelector( '.tb-pgrid-items' );
			var card = track.firstElementChild;
			var step = card ? card.getBoundingClientRect().width + 20 : 300;
			track.scrollBy( { left: nav.hasAttribute( 'data-prev' ) ? -step : step, behavior: 'smooth' } );
		}
	} );

	document.addEventListener( 'change', function ( e ) {
		var sel = e.target.closest( '.tb-pgrid [data-sort]' );
		if ( sel ) {
			var grid = sel.closest( '.tb-pgrid' );
			grid.setAttribute( 'data-order', sel.value );
			load( grid, true );
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && drawer && ! drawer.hidden ) {
			close();
		}
	} );

	// Panier : une quantité tapée met le panier à jour d'elle-même (les boutons − et + d'Astra le
	// font déjà), le bouton « Mettre à jour le panier » est donc masqué.
	var cartTimer;
	if ( document.querySelector( '.woocommerce-cart-form' ) ) {
		document.body.classList.add( 'tb-cart-js' );
	}
	document.addEventListener( 'input', function ( e ) {
		var qty = e.target.closest( '.woocommerce-cart-form input.qty' );
		if ( ! qty ) {
			return;
		}
		clearTimeout( cartTimer );
		cartTimer = setTimeout( function () {
			var btn = qty.form && qty.form.querySelector( '[name="update_cart"]' );
			if ( btn && document.body.contains( qty ) && '' !== qty.value ) {
				btn.disabled = false;
				btn.click();
			}
		}, 700 );
	} );

	function load( grid, reset ) {
		var state = JSON.parse( grid.getAttribute( 'data-pgrid' ) || '{}' );
		var page = reset ? 1 : ( parseInt( grid.getAttribute( 'data-page' ) || '1', 10 ) + 1 );
		var params = new URLSearchParams();
		Object.keys( state ).forEach( function ( k ) {
			var v = state[ k ];
			params.set( k, Array.isArray( v ) ? v.join( ',' ) : ( typeof v === 'boolean' ? ( v ? '1' : '0' ) : v ) );
		} );
		if ( grid.hasAttribute( 'data-cat' ) ) {
			params.set( 'category', grid.getAttribute( 'data-cat' ) );
			if ( grid.getAttribute( 'data-cat' ) && 'auto' === state.source ) {
				params.set( 'source', 'category' );
			}
		}
		if ( grid.hasAttribute( 'data-order' ) ) {
			params.set( 'orderby', grid.getAttribute( 'data-order' ) );
		}
		params.set( 'page', page );
		var items = grid.querySelector( '.tb-pgrid-items' );
		var foot = grid.querySelector( '.tb-pgrid-foot' );
		// Adresse fixée par le serveur, jamais lue dans la page (un auteur pourrait la changer).
		// Repli pour une page encore en cache : même API REST que le panier.
		var rest = T.products || ( T.store ? T.store.replace( /wc\/store\/v1\/?$/, 'tabula/v1/products' ) : '' );
		if ( ! rest ) {
			return;
		}
		grid.classList.add( 'is-loading' );
		fetch( rest + ( rest.indexOf( '?' ) < 0 ? '?' : '&' ) + params.toString(), { credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( res ) {
				var tmp = document.createElement( 'div' );
				tmp.innerHTML = res.html || '';
				if ( reset ) {
					items.innerHTML = '';
				}
				Array.prototype.slice.call( tmp.children ).forEach( function ( c, i ) {
					c.classList.add( 'is-new' );
					c.style.animationDelay = ( i * 50 ) + 'ms';
					items.appendChild( c );
				} );
				grid.setAttribute( 'data-page', page );
				if ( foot ) {
					foot.hidden = ! res.more;
				}
			} )
			.catch( function () {} )
			.then( function () {
				grid.classList.remove( 'is-loading' );
			} );
	}

	// Carrousels : flèches masquées s'il n'y a rien à faire défiler, grisées en bout de course.
	function navState( grid ) {
		var track = grid.querySelector( '.tb-pgrid-items' );
		var nav = grid.querySelector( '.tb-pgrid-nav' );
		if ( ! track || ! nav ) {
			return;
		}
		var max = track.scrollWidth - track.clientWidth;
		nav.hidden = max < 4;
		var prev = nav.querySelector( '[data-prev]' );
		var next = nav.querySelector( '[data-next]' );
		if ( prev ) {
			prev.disabled = track.scrollLeft < 4;
		}
		if ( next ) {
			next.disabled = track.scrollLeft > max - 4;
		}
	}
	function navAll() {
		document.querySelectorAll( '.tb-pgrid--carousel' ).forEach( navState );
	}
	document.addEventListener( 'scroll', function ( e ) {
		var g = e.target && e.target.closest && e.target.closest( '.tb-pgrid--carousel' );
		if ( g ) {
			navState( g );
		}
	}, true );
	window.addEventListener( 'resize', navAll );
	window.addEventListener( 'load', navAll );
	navAll();

	// Ajouts faits par WooCommerce (boutons natifs en AJAX) : ouvre aussi le panneau.
	if ( $ ) {
		$( document.body ).on( 'added_to_cart', function () {
			refresh().then( function () {
				if ( T.drawer ) {
					open();
				}
			} );
		} );
	}

	// Fiche produit : ajout sans rechargement, panneau ouvert. Le formulaire est envoyé tel quel à
	// WooCommerce (variantes, attributs « tous », quantités, extensions) : seul le rechargement de la
	// page est évité. En cas de refus (option manquante, stock), envoi classique pour afficher le message.
	document.addEventListener( 'submit', function ( e ) {
		var form = e.target.closest( 'form.cart' );
		if ( ! form || ! T.drawer || ! drawer || form.hasAttribute( 'data-tb-native' ) || form.closest( '.product-type-external' ) ) {
			return;
		}
		var btn = e.submitter || form.querySelector( '[type="submit"]' );
		if ( btn && btn.classList.contains( 'disabled' ) ) {
			return;
		}
		e.preventDefault();
		var data = new FormData( form );
		if ( btn && btn.name && ! data.has( btn.name ) ) {
			data.append( btn.name, btn.value );
		}
		var before = parseInt( ( document.querySelector( '.tb-drawer-count' ) || {} ).textContent || '0', 10 );
		if ( btn ) {
			btn.classList.add( 'loading' );
		}
		fetch( form.getAttribute( 'action' ) || window.location.href, { method: 'POST', credentials: 'same-origin', body: data } )
			.then( refresh )
			.then( function () {
				var after = parseInt( ( document.querySelector( '.tb-drawer-count' ) || {} ).textContent || '0', 10 );
				if ( after > before ) {
					open();
					if ( btn ) {
						btn.classList.remove( 'loading' );
					}
					return;
				}
				form.setAttribute( 'data-tb-native', '1' );
				form.requestSubmit ? form.requestSubmit( btn || undefined ) : form.submit();
			} )
			.catch( function () {
				form.setAttribute( 'data-tb-native', '1' );
				form.submit();
			} );
	} );

	/* Filtres du catalogue sur mobile : la barre latérale s'ouvre en panneau (« Filtrer »). */
	function filters( open ) {
		document.body.classList.toggle( 'tb-filters-is-open', open );
		document.querySelectorAll( '.tb-filters-open' ).forEach( function ( b ) {
			b.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		} );
	}
	document.addEventListener( 'click', function ( e ) {
		if ( e.target.closest( '.tb-filters-open' ) ) {
			filters( true );
		} else if ( e.target.closest( '.tb-filters-close' ) || ( document.body.classList.contains( 'tb-filters-is-open' ) && ! e.target.closest( '#secondary' ) ) ) {
			filters( false );
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && document.body.classList.contains( 'tb-filters-is-open' ) ) {
			filters( false );
		}
	} );

	/*
	 * Fiche produit (Personnaliser › Fiche produit (Tabula) › « Options en boutons ») : chaque liste
	 * d'options de WooCommerce reste en place (masquée) et pilote tout ; des boutons la recopient.
	 * Valeur choisie affichée à côté du libellé (« Couleur : Sable »).
	 */
	function pills( form ) {
		form.querySelectorAll( 'table.variations select' ).forEach( function ( sel ) {
			if ( sel.dataset.tbPills ) {
				return;
			}
			sel.dataset.tbPills = '1';
			sel.classList.add( 'tb-vsel' );
			var wrap = document.createElement( 'div' );
			wrap.className = 'tb-vpills';
			wrap.setAttribute( 'role', 'group' );
			var label = form.querySelector( 'label[for="' + sel.id + '"]' );
			if ( label ) {
				wrap.setAttribute( 'aria-label', label.textContent.trim() );
			}
			var chosen = document.createElement( 'span' );
			chosen.className = 'tb-vchosen';
			if ( label ) {
				label.appendChild( chosen );
			}
			var build = function () {
				wrap.textContent = '';
				Array.prototype.forEach.call( sel.options, function ( o ) {
					if ( ! o.value ) {
						return;
					}
					var b = document.createElement( 'button' );
					b.type = 'button';
					b.className = 'tb-vpill' + ( o.value === sel.value ? ' is-on' : '' );
					b.textContent = o.textContent;
					b.setAttribute( 'data-value', o.value );
					b.setAttribute( 'aria-pressed', o.value === sel.value ? 'true' : 'false' );
					b.disabled = o.disabled;
					wrap.appendChild( b );
				} );
				var cur = sel.options[ sel.selectedIndex ];
				chosen.textContent = sel.value && cur ? ' : ' + cur.textContent : '';
			};
			sel.parentNode.insertBefore( wrap, sel.nextSibling );
			build();
			wrap.addEventListener( 'click', function ( e ) {
				var b = e.target.closest( '.tb-vpill' );
				if ( ! b || b.disabled ) {
					return;
				}
				sel.value = sel.value === b.getAttribute( 'data-value' ) ? '' : b.getAttribute( 'data-value' );
				if ( $ ) {
					$( sel ).trigger( 'change' );
				} else {
					sel.dispatchEvent( new Event( 'change', { bubbles: true } ) );
				}
			} );
			sel.addEventListener( 'change', build );
			if ( $ ) {
				$( form ).on( 'woocommerce_update_variation_values reset_data', function () {
					setTimeout( build, 0 );
				} );
			}
		} );
	}
	if ( document.body.classList.contains( 'tb-ppo-pills' ) ) {
		document.querySelectorAll( 'form.variations_form' ).forEach( pills );
	}
}( window.jQuery ) );
