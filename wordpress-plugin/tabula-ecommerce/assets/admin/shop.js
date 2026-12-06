/**
 * Tabula Ecommerce — onglets Boutique, Produits, Commandes, Fiche produit et étape « Votre boutique »
 * de l'assistant. Se branche sur l'interface Tabula (assets/admin/app.js) par window.TABULA_EXT.
 * JavaScript natif, sans dépendance. Les données restent celles de WooCommerce (API tabula/v1/shop).
 */
( function () {
	'use strict';

	var X = ( window.TABULA_EXT = window.TABULA_EXT || {} );
	var C = null;

	/* ------------------------------------------------------------------ *
	 * Utilitaires
	 * ------------------------------------------------------------------ */

	function e( s ) {
		return C.esc( s );
	}

	/*
	 * Redessin après la sortie d'un champ (« change ») : jamais entre l'appui et le relâchement de la
	 * souris, sinon le clic en cours (sur un interrupteur, « Enregistrer »…) serait perdu.
	 */
	var mouseDown = false;
	var pendingRender = false;
	document.addEventListener( 'mousedown', function () {
		mouseDown = true;
	}, true );
	document.addEventListener( 'mouseup', function () {
		mouseDown = false;
		if ( pendingRender ) {
			pendingRender = false;
			setTimeout( C.render, 0 ); // Après le « click ».
		}
	}, true );
	function softRender() {
		if ( mouseDown ) {
			pendingRender = true;
		} else {
			C.render();
		}
	}

	var PATHS = {
		plus: '<path d="M12 5v14M5 12h14"/>',
		bold: '<path d="M6 12h9a4 4 0 0 1 0 8H7a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h7a4 4 0 0 1 0 8"/>',
		italic: '<path d="M19 4h-9M14 20H5M15 4 9 20"/>',
		list: '<path d="M3 6h.01M3 12h.01M3 18h.01M8 6h13M8 12h13M8 18h13"/>',
		listnum: '<path d="M10 6h11M10 12h11M10 18h11M4 6h1v4M4 10h2M6 18H4c0-1 2-2 2-3s-1-1.5-2-1"/>',
		trash: '<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/>',
		copy: '<rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/>',
		eye: '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
		edit: '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
		back: '<path d="M19 12H5"/><path d="m12 19-7-7 7-7"/>',
		search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		box: '<path d="M21 8 12 3 3 8v8l9 5 9-5Z"/><path d="m3 8 9 5 9-5"/><path d="M12 13v8"/>',
		truck: '<path d="M3 6h11v10H3z"/><path d="M14 9h4l3 3v4h-7"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/>',
		card: '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
		bag: '<path d="M6 7h12l1 13H5Z"/><path d="M9 7a3 3 0 0 1 6 0"/>',
		euro: '<path d="M17 6.5A6.5 6.5 0 1 0 17 17.5"/><path d="M4 10h9M4 14h9"/>',
		chart: '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
		star: '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9Z"/>',
		alert: '<path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>',
		check: '<path d="M20 6 9 17l-5-5"/>',
		down: '<path d="m6 9 6 6 6-6"/>',
		tag: '<path d="M3 3h8l10 10-8 8L3 11Z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
		x: '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
		left: '<path d="m15 18-6-6 6-6"/>',
		right: '<path d="m9 18 6-6-6-6"/>',
		external: '<path d="M7 17 17 7"/><path d="M7 7h10v10"/>',
		image: '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/>',
		folder: '<path d="M3 6a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/>',
		desktop: '<rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/>',
		mobile: '<rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M11 18h2"/>',
		bank: '<path d="M3 10h18L12 4Z"/><path d="M5 10v8M9 10v8M15 10v8M19 10v8M3 20h18"/>',
		home: '<path d="M3 11 12 4l9 7"/><path d="M5 10v10h14V10"/>',
		mode: '<path d="M8 3 4 6l2 4 2-1v12h8V9l2 1 2-4-4-3a4 4 0 0 1-8 0Z"/>',
		beaute: '<path d="M9 3h6v4H9z"/><path d="M8 7h8v14H8z"/>',
		epicerie: '<path d="M5 8h14l-1.5 12h-11Z"/><path d="M9 8V5a3 3 0 0 1 6 0v3"/>',
		artisanat: '<path d="M12 3c4 4 6 7 6 10a6 6 0 0 1-12 0c0-3 2-6 6-10Z"/>',
		autre: '<circle cx="12" cy="12" r="9"/><path d="M8 12h.01M12 12h.01M16 12h.01"/>',
	};

	function si( name ) {
		return '<svg class="tb-i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + ( PATHS[ name ] || '' ) + '</svg>';
	}

	function api( path, body ) {
		return C.api( 'shop/' + path, body ? { method: 'POST', body: body } : {} );
	}

	function fail( err ) {
		C.toast( err.message, 'error' );
	}

	function qs( o ) {
		return Object.keys( o ).filter( function ( k ) {
			return o[ k ] !== '' && o[ k ] != null;
		} ).map( function ( k ) {
			return encodeURIComponent( k ) + '=' + encodeURIComponent( o[ k ] );
		} ).join( '&' );
	}

	/*
	 * Descriptions : petit éditeur (gras, italique, listes à puces ou numérotées) sur le HTML de
	 * WooCommerce, gardé aux balises de texte. Un texte sans paragraphes (saisi dans WooCommerce, mis
	 * en forme à l'affichage) est découpé en paragraphes à l'ouverture.
	 */
	var RT_TAGS = { P: 1, BR: 1, STRONG: 1, B: 1, EM: 1, I: 1, U: 1, UL: 1, OL: 1, LI: 1, A: 1, H2: 1, H3: 1, H4: 1, BLOCKQUOTE: 1 };

	function autop( html ) {
		html = String( html || '' ).trim();
		if ( ! html || /<(p|ul|ol|h\d|div|blockquote)[\s>]/i.test( html ) ) {
			return html;
		}
		return html.split( /\n\s*\n/ ).filter( Boolean ).map( function ( para ) {
			return '<p>' + para.trim().replace( /\n/g, '<br>' ) + '</p>';
		} ).join( '' );
	}

	function cleanHtml( html ) {
		var doc = new DOMParser().parseFromString( '<div>' + String( html || '' ) + '</div>', 'text/html' );
		var box = doc.body.firstChild;
		( function walk( node ) {
			Array.prototype.slice.call( node.childNodes ).forEach( function ( c ) {
				if ( 3 === c.nodeType ) {
					return;
				}
				if ( 1 !== c.nodeType || /^(SCRIPT|STYLE|IFRAME|OBJECT|EMBED|TEMPLATE|META|LINK)$/.test( c.tagName ) ) {
					c.remove();
					return;
				}
				walk( c );
				if ( ! RT_TAGS[ c.tagName ] ) {
					// Bloc (DIV de certains navigateurs à l'Entrée) → paragraphe ; SPAN, FONT… → leur contenu.
					if ( /^(DIV|SECTION|ARTICLE|H1|H5|H6)$/.test( c.tagName ) && ! c.closest( 'p, li' ) ) {
						var para = doc.createElement( 'p' );
						while ( c.firstChild ) {
							para.appendChild( c.firstChild );
						}
						c.replaceWith( para );
					} else {
						c.replaceWith.apply( c, Array.prototype.slice.call( c.childNodes ) );
					}
					return;
				}
				Array.prototype.slice.call( c.attributes ).forEach( function ( at ) {
					if ( ! ( 'A' === c.tagName && 'href' === at.name && /^(https?:|mailto:|tel:|\/|#)/i.test( at.value.trim() ) ) ) {
						c.removeAttribute( at.name );
					}
				} );
			} );
		}( box ) );
		var out = box.innerHTML.replace( /<p>(\s|&nbsp;|<br>)*<\/p>/g, '' ).replace( /(<br>)+(<\/(p|li)>)/g, '$2' ).trim();
		return box.textContent.trim() ? out : '';
	}

	function richField( label, key, html, placeholder, hint, tall ) {
		var btn = function ( cmd, icon, title ) {
			return '<button type="button" data-sh-rt-cmd="' + cmd + '" title="' + title + '" aria-label="' + title + '">' + si( icon ) + '</button>';
		};
		var empty = ! cleanHtml( html );
		return '<div class="tbs-f tbs-f-rt"><span id="tbs-rt-' + key + '" data-sh-rt-label>' + label + ( hint ? ' <em>' + hint + '</em>' : '' ) + '</span>' +
			'<div class="tbs-rt"><div class="tbs-rt-bar" role="toolbar" aria-label="Mise en forme">' +
			btn( 'bold', 'bold', 'Gras' ) + btn( 'italic', 'italic', 'Italique' ) + '<i></i>' +
			btn( 'insertUnorderedList', 'list', 'Liste à puces' ) + btn( 'insertOrderedList', 'listnum', 'Liste numérotée' ) + '</div>' +
			'<div class="tbs-rt-area' + ( tall ? ' is-tall' : '' ) + ( empty ? ' is-empty' : '' ) + '" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="tbs-rt-' + key + '" data-placeholder="' + e( placeholder ) + '" data-sh-rt="' + key + '">' + ( empty ? '' : cleanHtml( html ) ) + '</div></div></div>';
	}

	function rtState() {
		var sel = document.getSelection();
		C.root.querySelectorAll( '[data-sh-rt-cmd]' ).forEach( function ( b ) {
			var area = b.closest( '.tbs-rt' ).querySelector( '[data-sh-rt]' );
			var on = false;
			try {
				on = !! sel.anchorNode && area.contains( sel.anchorNode ) && document.queryCommandState( b.getAttribute( 'data-sh-rt-cmd' ) );
			} catch ( err ) {}
			b.classList.toggle( 'is-on', on );
		} );
	}

	/** Curseur à la fin du texte (clic sur le titre du champ ou sur la barre hors des boutons). */
	function rtFocusEnd( area ) {
		area.focus();
		var r = document.createRange();
		r.selectNodeContents( area );
		r.collapse( false );
		var sel = document.getSelection();
		sel.removeAllRanges();
		sel.addRange( r );
	}

	// Boutons de mise en forme : appliqués sans quitter le texte (la sélection reste en place).
	document.addEventListener( 'mousedown', function ( ev ) {
		var b = ev.target.closest && ev.target.closest( '[data-sh-rt-cmd]' );
		var zone = ! b && ev.target.closest && ev.target.closest( '.tbs-rt-bar, [data-sh-rt-label]' );
		if ( zone ) {
			ev.preventDefault();
			rtFocusEnd( zone.closest( '.tbs-f-rt' ).querySelector( '[data-sh-rt]' ) );
			rtState();
			return;
		}
		if ( ! b ) {
			return;
		}
		ev.preventDefault();
		var area = b.closest( '.tbs-rt' ).querySelector( '[data-sh-rt]' );
		if ( ! area.contains( document.getSelection().anchorNode ) ) {
			area.focus();
		}
		document.execCommand( 'defaultParagraphSeparator', false, 'p' );
		document.execCommand( b.getAttribute( 'data-sh-rt-cmd' ), false, null );
		area.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		rtState();
	} );
	document.addEventListener( 'selectionchange', function () {
		if ( C && C.root && C.root.querySelector( '[data-sh-rt]' ) ) {
			rtState();
		}
	} );
	document.addEventListener( 'focusin', function ( ev ) {
		if ( ev.target.matches && ev.target.matches( '[data-sh-rt]' ) ) {
			document.execCommand( 'defaultParagraphSeparator', false, 'p' );
		}
	} );
	// Texte collé (Word, page web) : gardé avec ses listes et son gras, sans styles ni polices.
	document.addEventListener( 'paste', function ( ev ) {
		var area = ev.target.closest && ev.target.closest( '[data-sh-rt]' );
		if ( ! area || ! ev.clipboardData ) {
			return;
		}
		ev.preventDefault();
		var html = ev.clipboardData.getData( 'text/html' );
		if ( html ) {
			document.execCommand( 'insertHTML', false, cleanHtml( html.replace( /<!--[\s\S]*?-->/g, '' ) ) );
		} else {
			document.execCommand( 'insertText', false, ev.clipboardData.getData( 'text/plain' ) );
		}
	} );

	function num( v ) {
		var n = parseFloat( String( v == null ? '' : v ).replace( /\s/g, '' ).replace( ',', '.' ) );
		return isNaN( n ) ? null : n;
	}

	function money( v ) {
		var n = num( v );
		return n == null ? '' : n.toLocaleString( 'fr-FR', { minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: 2 } ) + ' ' + cur();
	}

	/* ------------------------------------------------------------------ *
	 * Pays de la boutique et devise
	 * ------------------------------------------------------------------ */

	/** Pays de la boutique : tous les pays de WooCommerce (nom, devise, symbole), envoyés par le serveur. */
	function market( code ) {
		code = String( code || 'FR' );
		var list = ( C && C.S && C.S.status && C.S.status.shopMarkets ) || [];
		for ( var i = 0; i < list.length; i++ ) {
			if ( list[ i ].code === code ) {
				return list[ i ];
			}
		}
		return { code: code, name: code, place: '', currency: '', symbol: '', europe: false, factor: 1 };
	}

	/** Symbole de la devise de la boutique (réglages, produits, codes promo). */
	function cur() {
		return ( SH && SH.settings && SH.settings.currency ) || ( C && C.S && C.S.status && C.S.status.shopCurrency ) || ( SH && SH.status && SH.status.currency ) || market( shopPlanCountry() ).symbol || '€';
	}

	function shopPlanCountry() {
		return C && C.S && C.S.plan && C.S.plan.shop ? C.S.plan.shop.country : '';
	}

	/** Montants proposés dans l'ordre de grandeur de la devise (4,90 € → 49 DH), comme le serveur. */
	function scaleAmount( eur, factor ) {
		if ( ! factor || 1 === factor || ! eur ) {
			return eur;
		}
		var v = eur * factor;
		var step = v >= 10000 ? 500 : ( v >= 1000 ? 50 : ( v >= 100 ? 5 : ( factor >= 5 ? 1 : 0.1 ) ) );
		return Math.round( Math.round( v / step ) * step * 100 ) / 100;
	}

	var BASE_FEES = { flat: 4.9, free: 60, eu_flat: 12.9, world_flat: 24.9 };

	/** Sélecteur du pays : tous les pays, par ordre alphabétique ; celui du site est déjà choisi. */
	// Pays proposés en premier (public francophone), puis tous les pays de WooCommerce.
	var COUNTRY_TOP = [ 'FR', 'BE', 'CH', 'CA:QC', 'LU', 'MA', 'TN', 'DZ', 'SN', 'CI' ];

	function fold( s ) {
		return String( s || '' ).toLowerCase().normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' );
	}

	function countryOption( m, sel, top ) {
		return '<li role="option" id="tbs-cc-' + e( m.code.replace( ':', '-' ) ) + ( top ? '-top' : '' ) + '" class="tbs-cc-opt' + ( sel ? ' is-sel' : '' ) + '"' + ( top ? ' data-cc-top' : '' ) +
			' data-cc-pick="' + e( m.code ) + '" data-cc-key="' + e( fold( m.name + ' ' + m.code + ' ' + m.currency ) ) + '" aria-selected="' + ( sel ? 'true' : 'false' ) + '">' +
			'<span>' + e( m.name ) + '</span><em>' + e( m.symbol || '' ) + '</em>' + ( sel ? si( 'check' ) : '' ) + '</li>';
	}

	/** Menu déroulant du pays : bouton + liste avec recherche (pas de <select> natif, illisible avec 246 pays). */
	function countrySelect( sp ) {
		var list = ( ( C.S.status && C.S.status.shopMarkets ) || [] ).slice().sort( function ( a, b ) {
			return a.name.localeCompare( b.name, 'fr' );
		} );
		var m = market( sp.country );
		var top = COUNTRY_TOP.slice();
		var guess = C.S.status && C.S.status.shopGuess;
		// Le pays choisi et celui des réglages de WordPress en tête des suggestions.
		[ guess, sp.country ].forEach( function ( c ) {
			if ( c ) {
				top = [ c ].concat( top.filter( function ( x ) {
					return x !== c;
				} ) );
			}
		} );
		var tops = top.map( market ).filter( function ( x ) {
			return x.name !== x.code || x.code === 'FR';
		} );
		var hint = m.symbol ? 'Prix en ' + m.symbol + ( m.currency && m.currency !== m.symbol ? ' (' + m.currency + ')' : '' ) + ', adresses et formats du pays.' : 'Devise et formats du pays, réglés automatiquement.';
		return '<div class="tb-input tbs-country"><span id="tbs-cc-label">Pays de la boutique</span>' +
			'<div class="tbs-cc" data-cc>' +
			'<button type="button" class="tbs-cc-btn" data-cc-toggle aria-haspopup="listbox" aria-expanded="false" aria-labelledby="tbs-cc-label tbs-cc-value">' +
			'<span id="tbs-cc-value">' + e( m.name ) + '</span><em>' + e( m.symbol || '' ) + '</em>' + si( 'down' ) + '</button>' +
			'<div class="tbs-cc-pop" hidden>' +
			'<div class="tbs-cc-search">' + si( 'search' ) + '<input type="text" data-cc-q placeholder="Rechercher un pays" autocomplete="off" spellcheck="false" role="combobox" aria-expanded="true" aria-controls="tbs-cc-list" aria-autocomplete="list"></div>' +
			'<ul class="tbs-cc-list" id="tbs-cc-list" role="listbox" aria-labelledby="tbs-cc-label">' +
			'<li class="tbs-cc-group" data-cc-group role="presentation">Suggestions</li>' +
			tops.map( function ( x ) {
				return countryOption( x, x.code === sp.country, true );
			} ).join( '' ) +
			'<li class="tbs-cc-group" data-cc-group role="presentation">Tous les pays</li>' +
			list.map( function ( x ) {
				return countryOption( x, x.code === sp.country, false );
			} ).join( '' ) +
			'<li class="tbs-cc-empty" hidden role="presentation">Aucun pays trouvé.</li>' +
			'</ul></div></div><small class="tbs-muted">' + e( hint ) + '</small></div>';
	}

	function ccVisible( cc ) {
		return Array.prototype.filter.call( cc.querySelectorAll( '.tbs-cc-opt' ), function ( li ) {
			return ! li.hidden;
		} );
	}

	function ccActive( cc, li ) {
		cc.querySelectorAll( '.tbs-cc-opt.is-active' ).forEach( function ( x ) {
			x.classList.remove( 'is-active' );
		} );
		var q = cc.querySelector( '[data-cc-q]' );
		if ( li ) {
			li.classList.add( 'is-active' );
			li.scrollIntoView( { block: 'nearest' } );
			q.setAttribute( 'aria-activedescendant', li.id );
		} else {
			q.removeAttribute( 'aria-activedescendant' );
		}
	}

	function ccOpen( cc ) {
		var pop = cc.querySelector( '.tbs-cc-pop' );
		var q = cc.querySelector( '[data-cc-q]' );
		cc.classList.add( 'is-open' );
		pop.hidden = false;
		cc.querySelector( '[data-cc-toggle]' ).setAttribute( 'aria-expanded', 'true' );
		q.value = '';
		ccFilter( cc );
		q.focus();
		var list = cc.querySelector( '.tbs-cc-list' );
		list.scrollTop = 0;
		ccActive( cc, cc.querySelector( '.tbs-cc-opt[data-cc-top].is-sel' ) || ccVisible( cc )[ 0 ] );
		list.scrollTop = 0;
	}

	function ccClose( cc, focus ) {
		if ( ! cc || ! cc.classList.contains( 'is-open' ) ) {
			return;
		}
		cc.classList.remove( 'is-open' );
		cc.querySelector( '.tbs-cc-pop' ).hidden = true;
		var btn = cc.querySelector( '[data-cc-toggle]' );
		btn.setAttribute( 'aria-expanded', 'false' );
		if ( focus ) {
			btn.focus();
		}
	}

	function ccFilter( cc ) {
		var q = fold( cc.querySelector( '[data-cc-q]' ).value ).trim();
		cc.querySelectorAll( '[data-cc-group]' ).forEach( function ( g ) {
			g.hidden = !! q;
		} );
		// En recherche : les suggestions qui correspondent d'abord, sans doublon dans « Tous les pays ».
		var shown = 0;
		var seen = {};
		cc.querySelectorAll( '.tbs-cc-opt' ).forEach( function ( li ) {
			var key = li.getAttribute( 'data-cc-key' );
			var code = li.getAttribute( 'data-cc-pick' );
			var ok = ! q || key.split( ' ' ).some( function ( w ) {
				return w.indexOf( q ) === 0;
			} ) || ( q.length > 2 && key.indexOf( q ) !== -1 );
			if ( ok && q && seen[ code ] ) {
				ok = false;
			}
			if ( ok ) {
				seen[ code ] = true;
			}
			li.hidden = ! ok;
			shown += ok ? 1 : 0;
		} );
		cc.querySelector( '.tbs-cc-empty' ).hidden = shown > 0;
		ccActive( cc, ccVisible( cc )[ 0 ] );
		cc.querySelector( '.tbs-cc-list' ).scrollTop = 0;
	}

	/** Nouveau pays : les montants encore proposés par défaut suivent la devise (4,90 € → 49 DH). */
	function setCountry( code ) {
		var sp = shopPlan();
		if ( ! code || code === sp.country ) {
			return;
		}
		var from = market( sp.country ).factor || 1;
		var to = market( code ).factor || 1;
		Object.keys( BASE_FEES ).forEach( function ( k ) {
			if ( num( sp[ k ] ) === scaleAmount( BASE_FEES[ k ], from ) ) {
				sp[ k ] = scaleAmount( BASE_FEES[ k ], to );
			}
		} );
		sp.country = code;
		if ( ! market( code ).europe ) {
			sp.eu = false;
		}
		C.render();
		var btn = C.root.querySelector( '[data-cc-toggle]' );
		if ( btn ) {
			btn.focus();
		}
	}

	function spinner() {
		return '<div class="tb-boot"><span class="tb-spinner"></span></div>';
	}

	function toggle( attr, on, title, text ) {
		return '<div class="tb-option' + ( on ? ' is-on' : '' ) + '"><label class="tb-switch"><input type="checkbox" ' + attr + ( on ? ' checked' : '' ) + '><span></span></label><div><b>' + title + '</b>' + ( text ? '<small>' + text + '</small>' : '' ) + '</div></div>';
	}

	function field( label, inner, hint ) {
		return '<label class="tbs-f"><span>' + label + ( hint ? ' <em>' + hint + '</em>' : '' ) + '</span>' + inner + '</label>';
	}

	function media( multiple, done ) {
		if ( ! window.wp || ! window.wp.media ) {
			C.toast( 'La médiathèque n’est pas disponible.', 'error' );
			return;
		}
		var frame = window.wp.media( { title: multiple ? 'Photos du produit' : 'Choisir une image', button: { text: 'Utiliser' }, library: { type: 'image' }, multiple: multiple ? 'add' : false } );
		frame.on( 'select', function () {
			done( frame.state().get( 'selection' ).toJSON().map( function ( a ) {
				var sz = a.sizes || {};
				return { id: a.id, url: ( sz.medium || sz.thumbnail || a ).url };
			} ) );
		} );
		frame.open();
	}

	/* ------------------------------------------------------------------ *
	 * État de la boutique
	 * ------------------------------------------------------------------ */

	var SH = {
		overview: null,
		list: null,
		q: '',
		filter: '',
		cat: '',
		page: 1,
		cats: null,
		view: 'list', // list | edit | cats | coupons
		edit: null,
		catEdit: null,
		coupons: null,
		cpEdit: null,
		orders: null,
		ofilter: 'todo',
		oq: '',
		opage: 1,
		order: null,
		settings: null,
		draft: null,
		device: 'desktop',
		confirm: null,
	};

	var KINDS = [
		[ 'mode', 'Mode et accessoires', 'mode' ],
		[ 'maison', 'Maison et décoration', 'home' ],
		[ 'beaute', 'Beauté et bien-être', 'beaute' ],
		[ 'epicerie', 'Épicerie et boissons', 'epicerie' ],
		[ 'artisanat', 'Artisanat et créations', 'artisanat' ],
		[ 'autre', 'Autre chose', 'autre' ],
	];

	var STATUS_TONE = { pending: 'wait', 'on-hold': 'wait', processing: 'todo', completed: 'done', cancelled: 'off', refunded: 'off', failed: 'off' };

	function reloadOverview() {
		SH.overview = null;
	}

	/* ------------------------------------------------------------------ *
	 * Assistant : étape « Votre boutique »
	 * ------------------------------------------------------------------ */

	function shopPlan() {
		var p = C.S.plan;
		p.shop = p.shop || { country: 'FR', kind: 'maison', flat: 4.9, free: 60, pickup: false, eu: false, eu_flat: 12.9, eu_free: 0, world: false, world_flat: 24.9, bacs: false, cod: false, card: 'woopayments', samples: true };
		if ( ! p.shop.card ) {
			p.shop.card = false === p.shop.stripe ? 'none' : 'woopayments';
		}
		return p.shop;
	}

	/**
	 * Carte bancaire : WooPayments par défaut (tout se règle dans WordPress, le plus simple pour
	 * débuter), Stripe pour qui veut son propre compte Stripe, ou pas de carte pour l'instant.
	 */
	function cardChoice( sp ) {
		var on = 'none' !== sp.card;
		var text = 'stripe' === sp.card ?
			'Avec votre compte Stripe (extension officielle, gratuite). Vous le connecterez après la création, en un clic.' :
			'Avec WooPayments, le paiement intégré à WooCommerce : vous l’activez en quelques minutes après la création (identité et IBAN), tout se gère ensuite dans WordPress.';
		var choice = on ? '<div class="tb-chips tbs-card-choice" role="radiogroup" aria-label="Paiement par carte avec">' + [ [ 'woopayments', 'WooPayments · le plus simple' ], [ 'stripe', 'Stripe · votre compte' ] ].map( function ( c ) {
			var sel = sp.card === c[ 0 ];
			return '<button type="button" role="radio" aria-checked="' + ( sel ? 'true' : 'false' ) + '" class="' + ( sel ? 'is-on' : '' ) + '" data-shop-card="' + c[ 0 ] + '">' + c[ 1 ] + '</button>';
		} ).join( '' ) + '</div>' : '';
		return '<div class="tb-option' + ( on ? ' is-on' : '' ) + '"><label class="tb-switch"><input type="checkbox" data-shop-cardon' + ( on ? ' checked' : '' ) + '><span></span></label><div><b>Carte bancaire, Apple Pay et Google Pay</b><small>' + ( on ? text : 'Vous pourrez l’ajouter plus tard depuis Tabula › Boutique.' ) + '</small>' + choice + '</div></div>';
	}

	/**
	 * Livraison hors de France : Europe (Union européenne et Suisse) et reste du monde, chacune avec
	 * son prix. f( clé, libellé, valeur, exemple ) rend un champ ; t( clé, actif, titre, texte ) un interrupteur.
	 */
	/** Montant affiché dans un champ : « 4,90 », « 60 ». */
	function euros( v ) {
		if ( ! /^\s*\d+([.,]\d+)?\s*$/.test( String( v ) ) ) {
			return String( v ); // Formule de WooCommerce (« 10 + [qty] ») ou vide : telle quelle.
		}
		var n = parseFloat( String( v ).replace( ',', '.' ) );
		return ( n % 1 ? n.toFixed( 2 ) : String( n ) ).replace( '.', ',' );
	}

	function zones( sp, f, t ) {
		var num = euros;
		var m = market( sp.country );
		var c = m.symbol || 'devise locale';
		// Europe : seulement pour une boutique européenne (sinon, « reste du monde »).
		return ( m.europe ? t( 'eu', sp.eu, 'Livrer en Europe', 'Union européenne et Suisse, avec son propre prix.' ) +
			( sp.eu ? '<div class="tb-form-grid tbs-zone">' + f( 'eu_flat', 'Prix en Europe (' + c + ')', num( sp.eu_flat ), euros( scaleAmount( 12.9, m.factor ) ) ) + f( 'eu_free', 'Offerte dès (' + c + ', 0 = jamais)', num( sp.eu_free ), '0' ) + '</div>' : '' ) : '' ) +
			t( 'world', sp.world, 'Livrer dans le reste du monde', 'Tous les autres pays, à un prix unique.' ) +
			( sp.world ? '<div class="tb-form-grid tbs-zone">' + f( 'world_flat', 'Prix dans le reste du monde (' + c + ')', num( sp.world_flat ), euros( scaleAmount( 24.9, m.factor ) ) ) + '</div>' : '' );
	}

	/**
	 * Zones de livraison (Tabula › Réglages) : celles de WooCommerce, lues et enregistrées telles
	 * quelles. Chaque zone : nom, pays (avec un raccourci Union européenne), prix, offerte dès, retrait.
	 */
	function zoneEditor() {
		var Z = SH.settings.zones || { zones: [], world: { on: false, flat: '' } };
		var names = SH.settings.countries || {};
		var list = '<datalist id="tbs-countries">' + Object.keys( names ).map( function ( c ) {
			return '<option value="' + e( names[ c ] ) + '"></option>';
		} ).join( '' ) + '</datalist>';
		var zones = Z.zones.map( function ( z, i ) {
			var chips = z.countries.map( function ( c ) {
				return '<span class="tbs-chip">' + e( names[ c ] || c ) + '<button type="button" aria-label="Retirer ' + e( names[ c ] || c ) + '" data-zone-rm="' + i + ':' + c + '">×</button></span>';
			} ).join( '' );
			return '<div class="tbs-zone-card">' +
				'<div class="tbs-zone-head"><label class="tb-input"><span>Nom de la zone</span><input type="text" value="' + e( z.name ) + '" data-zone-f="' + i + ':name"></label>' +
				'<button type="button" class="tb-link tbs-zone-del" data-zone-del="' + i + '">Supprimer la zone</button></div>' +
				'<div class="tbs-zone-countries"><span class="tbs-zone-label">Pays livrés</span><div class="tbs-chips">' + ( chips || '<em>Aucun pays pour l’instant</em>' ) + '</div>' +
				( z.other ? '<small class="tbs-muted">+ ' + z.other + ' lieu' + ( z.other > 1 ? 'x' : '' ) + ' précis (départements, codes postaux) réglé' + ( z.other > 1 ? 's' : '' ) + ' dans WooCommerce, conservé' + ( z.other > 1 ? 's' : '' ) + '.</small>' : '' ) +
				'<div class="tbs-zone-add"><input type="text" list="tbs-countries" placeholder="Ajouter un pays…" data-zone-country="' + i + '"><button type="button" class="tb-btn tb-btn-ghost tb-btn-sm" data-zone-eu="' + i + '">+ Union européenne</button></div></div>' +
				'<div class="tb-form-grid">' +
				'<label class="tb-input"><span>Prix de la livraison (' + cur() + ')</span><input type="text" inputmode="decimal" value="' + e( euros( z.flat ) ) + '" placeholder="4,90" data-zone-f="' + i + ':flat"></label>' +
				'<label class="tb-input"><span>Livraison offerte dès (' + cur() + ', 0 = jamais)</span><input type="text" inputmode="decimal" value="' + e( euros( z.free ) ) + '" placeholder="0" data-zone-f="' + i + ':free"></label></div>' +
				toggle( 'data-zone-pickup="' + i + '"', z.pickup, 'Retrait sur place', 'Gratuit, à l’adresse de la boutique.' ) +
				'</div>';
		} ).join( '' );
		return list + zones +
			'<button type="button" class="tb-btn tb-btn-ghost tbs-zone-new" data-zone-add>' + si( 'plus' ) + 'Ajouter une zone</button>' +
			toggle( 'data-world-on', Z.world.on, 'Livrer dans le reste du monde', 'Tous les pays qui ne sont dans aucune zone ci-dessus, à un prix unique.' ) +
			( Z.world.on ? '<div class="tb-form-grid tbs-zone"><label class="tb-input"><span>Prix dans le reste du monde (' + cur() + ')</span><input type="text" inputmode="decimal" value="' + e( euros( Z.world.flat ) ) + '" placeholder="24,90" data-world-flat></label></div>' : '' ) +
			'<p class="tbs-help">Enregistré dans WooCommerce › Réglages › Expédition, où se font aussi les réglages avancés (départements, codes postaux, transporteurs).</p>';
	}

	function stepShop() {
		var sp = shopPlan();
		var kinds = '<div class="tbs-kinds" role="radiogroup" aria-label="Ce que vous vendez">' + KINDS.map( function ( k ) {
			var on = sp.kind === k[ 0 ];
			return '<button type="button" class="tbs-kind' + ( on ? ' is-on' : '' ) + '" role="radio" aria-checked="' + ( on ? 'true' : 'false' ) + '" data-shop-kind="' + k[ 0 ] + '">' + si( k[ 2 ] ) + '<span>' + k[ 1 ] + '</span></button>';
		} ).join( '' ) + '</div>';
		var legacy = C.S.status.legacySite ? '<div class="tb-notice">' + si( 'alert' ) + '<div><b>Ce site a déjà été créé avec Tabula</b><p>L’assistant va le transformer en boutique : nouvelles pages, nouveau style, WooCommerce réglé. Les anciennes pages Tabula (services, réalisations…) vont à la corbeille. Pour repartir d’une base propre, laissez « Remettre WordPress à zéro » coché à la dernière étape.</p></div></div>' : '';
		return legacy + '<div class="tb-panel"><div class="tb-intro"><h1>Votre boutique.</h1><p>Ce que vous vendez, comment vous livrez, comment vos clients paient. WooCommerce est installé et réglé pour votre pays : devise, adresses et formats, e-mails de commande à vos couleurs. Tout se modifie ensuite dans Tabula › Réglages.</p></div>' +
			'<div class="tb-field"><div class="tb-field-label">Vous vendez <span class="tb-hint">Catégories et produits d’exemple adaptés</span></div>' + kinds + '</div>' +
			'<div class="tb-field"><div class="tb-field-label">Pays et livraison</div>' + countrySelect( sp ) + '<div class="tb-form-grid">' +
			C.input( 'shop.flat', 'Prix ' + ( market( sp.country ).place || 'dans votre pays' ) + ' (' + ( market( sp.country ).symbol || 'devise locale' ) + ')', euros( sp.flat ), euros( scaleAmount( 4.9, market( sp.country ).factor ) ) ) +
			C.input( 'shop.free', 'Livraison offerte dès (' + ( market( sp.country ).symbol || 'devise locale' ) + ')', euros( sp.free ), euros( scaleAmount( 60, market( sp.country ).factor ) ) + ' (0 = jamais)' ) +
			'</div>' + toggle( 'data-shop-opt="pickup"', sp.pickup, 'Retrait sur place', 'Gratuit : vos clients viennent chercher leur commande à votre adresse.' ) +
			zones( sp, function ( k, l, v, ph ) { return C.input( 'shop.' + k, l, v, ph ); }, function ( k, on, ti, tx ) { return toggle( 'data-shop-opt="' + k + '"', on, ti, tx ); } ) + '</div>' +
			'<div class="tb-field"><div class="tb-field-label">Paiement</div>' +
			cardChoice( sp ) +
			toggle( 'data-shop-opt="bacs"', sp.bacs, 'Virement bancaire', 'Vos coordonnées bancaires s’affichent après la commande ; vous validez à réception.' ) +
			toggle( 'data-shop-opt="cod"', sp.cod, 'Paiement au retrait', 'Le client paie quand il récupère sa commande.' ) + '</div>' +
			'<div class="tb-field"><div class="tb-field-label">Pour démarrer</div>' +
			toggle( 'data-shop-opt="samples"', sp.samples, 'Ajouter 9 produits d’exemple', 'Pour voir la boutique remplie tout de suite. Remplacez-les ou supprimez-les en un clic depuis Tabula › Boutique.' ) + '</div>' +
			'</div>';
	}

	/* ------------------------------------------------------------------ *
	 * Onglet Boutique (vue d'ensemble)
	 * ------------------------------------------------------------------ */

	function tabShop() {
		if ( ! SH.overview ) {
			api( 'overview' ).then( function ( o ) {
				SH.overview = o;
				C.render();
			} ).catch( function ( err ) {
				SH.overview = { error: err.message };
				C.render();
			} );
			return spinner();
		}
		var o = SH.overview;
		if ( o.error ) {
			return '<div class="tb-notice">' + si( 'alert' ) + '<div><b>La boutique n’est pas prête</b><p>' + e( o.error ) + '</p></div><button type="button" class="tb-btn tb-btn-sm" data-rerun>Ouvrir l’assistant</button></div>' + C.tabHome( true );
		}
		var todo = [];
		// Carte installée mais pas encore activée : c'est elle qui débloque les commandes.
		var cardPending = o.card && o.card.installed && ! o.card.configured;
		if ( o.noPayment && ! cardPending ) {
			todo.push( [ 'alert', 'Aucun moyen de paiement actif', 'Vos clients ne peuvent pas commander : activez le virement ou le paiement par carte.', '<button type="button" class="tb-btn tb-btn-sm" data-tab="reglages">Régler le paiement</button>' ] );
		}
		if ( o.samples ) {
			todo.push( [ 'box', 'Remplacez les produits d’exemple', 'Ajoutez vos vrais produits, puis supprimez les exemples en un clic.', '<button type="button" class="tb-btn tb-btn-sm tb-btn-ghost" data-sh-samples>Supprimer les exemples</button>' ] );
		}
		if ( ! o.products ) {
			todo.push( [ 'plus', 'Ajoutez votre premier produit', 'Nom, prix, photos : la fiche produit se met en page toute seule.', '<button type="button" class="tb-btn tb-btn-sm" data-sh-new>Ajouter un produit</button>' ] );
		}
		if ( o.card && ! o.card.installed ) {
			todo.push( [ 'card', 'Acceptez la carte bancaire', 'Installez ' + e( o.card.label ) + ' (gratuit, sans abonnement) : carte, Apple Pay et Google Pay.', '<button type="button" class="tb-btn tb-btn-sm tb-btn-ghost" data-sh-stripe>Installer ' + e( o.card.label ) + '</button>' ] );
		} else if ( cardPending ) {
			todo.push( [ o.noPayment ? 'alert' : 'card', 'Activez le paiement par carte', ( o.noPayment ? 'Vos clients ne peuvent pas encore payer : ' : 'Dernière étape : ' ) + ( 'woopayments' === o.card.provider ? 'vérifiez votre identité et ajoutez votre IBAN, en quelques minutes, sans quitter WordPress.' : 'connectez votre compte Stripe.' ), '<a class="tb-btn tb-btn-sm' + ( o.noPayment ? '' : ' tb-btn-ghost' ) + '" href="' + e( o.card.settings ) + '">' + ( 'woopayments' === o.card.provider ? 'Activer WooPayments' : 'Connecter Stripe' ) + '</a>' ] );
		}
		if ( o.bankMissing ) {
			todo.push( [ 'bank', 'Ajoutez votre IBAN', 'Il s’affiche aux clients qui paient par virement.', '<button type="button" class="tb-btn tb-btn-sm tb-btn-ghost" data-tab="reglages">Ajouter</button>' ] );
		}
		( o.outOfStock || [] ).forEach( function ( p ) {
			todo.push( [ 'alert', 'Épuisé : ' + p.name, 'Le produit reste visible mais ne peut plus être commandé.', '<button type="button" class="tb-btn tb-btn-sm tb-btn-ghost" data-sh-edit="' + p.id + '">Réapprovisionner</button>' ] );
		} );
		var kpi = function ( ic, label, value, sub, action ) {
			return '<section class="tbs-kpi"><span class="tbs-kpi-ic">' + si( ic ) + '</span><small>' + label + '</small><b>' + e( value ) + '</b>' + ( sub ? '<em>' + sub + '</em>' : '' ) + ( action || '' ) + '</section>';
		};
		var best = ( o.best || [] ).length ? '<ul class="tbs-best">' + o.best.map( function ( b, i ) {
			return '<li><span class="tbs-rank">' + ( i + 1 ) + '</span>' + ( b.thumb ? '<img src="' + e( b.thumb ) + '" alt="">' : '<span class="tbs-ph">' + si( 'image' ) + '</span>' ) + '<b>' + e( b.name ) + '</b><small>' + b.sales + ' vente' + ( b.sales > 1 ? 's' : '' ) + '</small></li>';
		} ).join( '' ) + '</ul>' : '<p class="tbs-muted">Vos meilleures ventes apparaîtront ici après les premières commandes.</p>';
		var modelNote = C.S.status.shopModelOld ? '<div class="tb-notice">' + si( 'alert' ) + '<div><b>Le modèle de boutique a évolué</b><p>Recréez vos pages pour profiter des nouvelles sections et de la nouvelle mise en page. Vos produits, commandes et réglages sont conservés ; les pages actuelles vont à la corbeille.</p></div><button type="button" class="tb-btn tb-btn-sm" data-rerun>Recréer mes pages</button></div>' : '';
		return C.identityNotice() + modelNote + '<div class="tb-intro tbs-head"><div><h1>Votre boutique.</h1><p>Ventes, commandes à préparer et produits, en un coup d’œil.</p></div><div class="tbs-head-actions"><a class="tb-btn tb-btn-ghost" href="' + e( o.shopUrl ) + '" target="_blank" rel="noopener">' + si( 'eye' ) + 'Voir la boutique</a><button type="button" class="tb-btn" data-sh-new>' + si( 'plus' ) + 'Ajouter un produit</button></div></div>' +
			'<div class="tbs-kpis">' +
			kpi( 'euro', 'Ventes · 30 jours', o.revenue30, '7 derniers jours : ' + e( o.revenue7 ) ) +
			kpi( 'bag', 'Commandes · 30 jours', String( o.orders30 ), '7 derniers jours : ' + o.orders7 ) +
			kpi( 'chart', 'Panier moyen', o.average, '' ) +
			kpi( 'truck', 'À préparer', String( o.toShip ), o.toShip ? '' : 'Rien en attente', o.toShip ? '<button type="button" class="tb-link" data-sh-orders="todo">Voir ' + si( 'right' ) + '</button>' : '' ) +
			'</div>' +
			'<div class="tbs-cols">' +
			'<section class="tb-card"><h2>À faire</h2>' + ( todo.length ? '<ul class="tbs-todo">' + todo.map( function ( t ) {
				return '<li><span class="tbs-todo-ic">' + si( t[ 0 ] ) + '</span><div><b>' + e( t[ 1 ] ) + '</b><small>' + e( t[ 2 ] ) + '</small></div>' + t[ 3 ] + '</li>';
			} ).join( '' ) + '</ul>' : '<p class="tbs-muted">' + si( 'check' ) + ' Tout est en ordre.</p>' ) + '</section>' +
			'<section class="tb-card"><h2>Meilleures ventes</h2>' + best + '<p class="tbs-muted">' + o.products + ' produit' + ( o.products > 1 ? 's' : '' ) + ' en ligne' + ( o.drafts ? ', ' + o.drafts + ' brouillon' + ( o.drafts > 1 ? 's' : '' ) : '' ) + ' · Paiements : ' + e( ( o.payments || [] ).join( ', ' ) || ( cardPending ? 'carte à activer' : 'aucun moyen actif' ) ) + '</p></section>' +
			'</div>' + confirmBox();
	}

	/* ------------------------------------------------------------------ *
	 * Onglet Produits : liste
	 * ------------------------------------------------------------------ */

	function loadCats() {
		return api( 'categories' ).then( function ( c ) {
			SH.cats = c;
			return c;
		} );
	}

	function loadList() {
		api( 'products?' + qs( { q: SH.q, status: SH.filter, cat: SH.cat, page: SH.page } ) ).then( function ( r ) {
			SH.list = r;
			C.render();
		} ).catch( function ( err ) {
			SH.list = { items: [], total: 0, pages: 0, error: err.message };
			C.render();
		} );
	}

	function tabProducts() {
		if ( SH.view === 'edit' && SH.edit ) {
			return renderEditor();
		}
		if ( ! SH.cats ) {
			loadCats().then( C.render ).catch( fail );
			return spinner();
		}
		if ( SH.view === 'cats' ) {
			return renderCats();
		}
		if ( SH.view === 'coupons' ) {
			return renderCoupons();
		}
		if ( ! SH.list ) {
			loadList();
			return spinner();
		}
		var L = SH.list;
		var filters = [ [ '', 'Tous' ], [ 'publish', 'En ligne' ], [ 'draft', 'Brouillons' ], [ 'sale', 'En promotion' ], [ 'outofstock', 'Épuisés' ] ];
		var rows = L.items.length ? L.items.map( function ( p ) {
			return '<li class="tbs-prow">' +
				'<button type="button" class="tbs-prow-main" data-sh-edit="' + p.id + '">' + ( p.thumb ? '<img src="' + e( p.thumb ) + '" alt="">' : '<span class="tbs-ph">' + si( 'image' ) + '</span>' ) +
				'<span class="tbs-prow-name"><b>' + e( p.name ) + '</b><small>' + e( p.cats.join( ', ' ) || 'Sans catégorie' ) + ( p.type === 'variable' ? ' · Plusieurs versions' : '' ) + ( p.sample ? ' · Exemple' : '' ) + '</small></span></button>' +
				'<span class="tbs-prow-price' + ( p.onSale ? ' is-sale' : '' ) + '">' + e( p.price ) + ( p.regular ? ' <del>' + e( p.regular ) + '</del>' : '' ) + '</span>' +
				'<span class="tbs-pill is-' + ( p.stock === 'outofstock' ? 'off' : 'ok' ) + '">' + e( p.stockLabel ) + '</span>' +
				'<span class="tbs-pill is-' + ( p.status === 'publish' ? 'done' : 'wait' ) + '">' + ( p.status === 'publish' ? 'En ligne' : 'Brouillon' ) + '</span>' +
				'<span class="tbs-prow-act">' +
				'<a class="tbs-icon-btn" href="' + e( p.view ) + '" target="_blank" rel="noopener" title="Voir sur le site" aria-label="Voir sur le site">' + si( 'eye' ) + '</a>' +
				'<button type="button" class="tbs-icon-btn" data-sh-dup="' + p.id + '" title="Dupliquer" aria-label="Dupliquer">' + si( 'copy' ) + '</button>' +
				'<button type="button" class="tbs-icon-btn" data-sh-del="' + p.id + '" data-name="' + e( p.name ) + '" title="Mettre à la corbeille" aria-label="Mettre à la corbeille">' + si( 'trash' ) + '</button>' +
				'</span></li>';
		} ).join( '' ) : '<li class="tbs-empty">' + si( 'box' ) + '<b>' + ( SH.q || SH.filter || SH.cat ? 'Aucun produit ne correspond.' : 'Aucun produit pour l’instant.' ) + '</b>' + ( SH.q || SH.filter || SH.cat ? '' : '<button type="button" class="tb-btn" data-sh-new>' + si( 'plus' ) + 'Ajouter votre premier produit</button>' ) + '</li>';
		return prodNav() + '<div class="tb-intro tbs-head"><div><h1>Produits.</h1><p>' + L.total + ' produit' + ( L.total > 1 ? 's' : '' ) + '. L’essentiel pour vendre ; les réglages avancés restent dans WooCommerce.</p></div><div class="tbs-head-actions"><button type="button" class="tb-btn" data-sh-new>' + si( 'plus' ) + 'Ajouter un produit</button></div></div>' +
			'<div class="tbs-toolbar"><label class="tbs-search">' + si( 'search' ) + '<input type="search" placeholder="Rechercher un produit" value="' + e( SH.q ) + '" data-sh-search></label>' +
			'<div class="tb-chips">' + filters.map( function ( f ) {
				return '<button type="button" class="' + ( SH.filter === f[ 0 ] ? 'is-on' : '' ) + '" data-sh-filter="' + f[ 0 ] + '">' + f[ 1 ] + '</button>';
			} ).join( '' ) + '</div>' +
			'<select class="tbs-select" data-sh-cat><option value="">Toutes les catégories</option>' + SH.cats.map( function ( c ) {
				return '<option value="' + e( c.slug ) + '"' + ( SH.cat === c.slug ? ' selected' : '' ) + '>' + e( c.name ) + '</option>';
			} ).join( '' ) + '</select></div>' +
			'<ul class="tbs-plist">' + rows + '</ul>' +
			( L.pages > 1 ? '<div class="tbs-pager"><button type="button" class="tb-btn tb-btn-ghost tb-btn-sm" data-sh-page="-1"' + ( SH.page <= 1 ? ' disabled' : '' ) + '>' + si( 'left' ) + 'Précédents</button><span>Page ' + SH.page + ' sur ' + L.pages + '</span><button type="button" class="tb-btn tb-btn-ghost tb-btn-sm" data-sh-page="1"' + ( SH.page >= L.pages ? ' disabled' : '' ) + '>Suivants' + si( 'right' ) + '</button></div>' : '' ) +
			confirmBox();
	}

	/* ------------------------------------------------------------------ *
	 * Fiche d'édition d'un produit
	 * ------------------------------------------------------------------ */

	function blank() {
		return { id: 0, name: '', status: 'publish', short: '', description: '', regular: '', sale: '', saleFrom: '', saleTo: '', sku: '', manageStock: false, stockQty: '', stockStatus: 'instock', weight: '', featured: false, virtual: false, images: [], categories: [], options: [], variations: [], view: '', wcEdit: '' };
	}

	function openEditor( id ) {
		SH.view = 'edit';
		C.S.tab = 'produits';
		if ( ! id ) {
			SH.edit = { d: blank(), variants: false, schedule: false, vmap: {} };
			C.render();
			window.scrollTo( 0, 0 );
			return;
		}
		SH.edit = null;
		C.render();
		api( 'product/' + id ).then( function ( p ) {
			p.short = autop( p.short );
			p.description = autop( p.description );
			var vmap = {};
			var vs = p.variations || [];
			if ( vs.length && ! p.regular ) {
				// Prix de base : le plus fréquent des versions (les autres restent propres à leur version).
				var freq = {};
				vs.forEach( function ( v ) {
					freq[ v.regular ] = ( freq[ v.regular ] || 0 ) + 1;
				} );
				p.regular = Object.keys( freq ).sort( function ( x, y ) {
					return freq[ y ] - freq[ x ];
				} )[ 0 ] || '';
			}
			vs.forEach( function ( v ) {
				vmap[ v.attrs.join( '|' ) ] = { regular: v.regular === p.regular ? '' : v.regular, sale: v.sale, stock: v.stock == null ? '' : String( v.stock ), status: v.status, image: v.image || null };
			} );
			SH.edit = { d: p, variants: ( p.options || [] ).length > 0, schedule: !! ( p.saleFrom || p.saleTo ), vmap: vmap };
			C.render();
			window.scrollTo( 0, 0 );
		} ).catch( function ( err ) {
			fail( err );
			SH.view = 'list';
			C.render();
		} );
	}

	function combos( options ) {
		var out = [ [] ];
		options.forEach( function ( o ) {
			if ( ! o.values.length ) {
				return;
			}
			var next = [];
			out.forEach( function ( c ) {
				o.values.forEach( function ( v ) {
					next.push( c.concat( [ v ] ) );
				} );
			} );
			out = next;
		} );
		return out[ 0 ].length ? out.slice( 0, 60 ) : [];
	}

	function renderEditor() {
		if ( ! SH.edit ) {
			return spinner();
		}
		var E = SH.edit;
		var d = E.d;
		var isNew = ! d.id;
		var reg = num( d.regular );
		var sale = num( d.sale );
		var off = reg && sale && sale < reg ? Math.round( ( 1 - sale / reg ) * 100 ) : 0;

		var photos = '<div class="tbs-photos">' + d.images.map( function ( im, i ) {
			return '<figure class="tbs-photo' + ( i === 0 ? ' is-main' : '' ) + '"><img src="' + e( im.url ) + '" alt="">' + ( i === 0 ? '<span class="tbs-photo-tag">Photo principale</span>' : '' ) +
				'<span class="tbs-photo-act">' + ( i > 0 ? '<button type="button" data-sh-img-main="' + i + '" title="Mettre en photo principale" aria-label="Mettre en photo principale">' + si( 'star' ) + '</button>' : '' ) +
				'<button type="button" data-sh-img-del="' + i + '" title="Retirer" aria-label="Retirer la photo">' + si( 'x' ) + '</button></span></figure>';
		} ).join( '' ) + '<button type="button" class="tbs-photo-add" data-sh-img-add>' + si( 'plus' ) + '<span>' + ( d.images.length ? 'Ajouter' : 'Ajouter des photos' ) + '</span></button></div>' +
			'<p class="tbs-help">Format portrait (4:5) ou carré, 1200 px de large minimum. La 2e photo s’affiche au survol dans la boutique.</p>';

		var variants = toggle( 'data-sh-variants', E.variants, 'Ce produit existe en plusieurs versions', 'Taille, couleur, contenance… Deux options au plus, une version par combinaison.' );
		if ( E.variants ) {
			var opts = d.options.length ? d.options : [ { name: '', values: [] } ];
			d.options = opts;
			variants += '<div class="tbs-opts">' + opts.map( function ( o, i ) {
				return '<div class="tbs-opt"><input type="text" class="tbs-in" placeholder="' + ( i ? 'Ex. Couleur' : 'Ex. Taille' ) + '" value="' + e( o.name ) + '" data-sh-opt-name="' + i + '" aria-label="Nom de l’option">' +
					'<div class="tbs-tags">' + o.values.map( function ( v, j ) {
						return '<span class="tbs-tag">' + e( v ) + '<button type="button" data-sh-val-del="' + i + ':' + j + '" aria-label="Retirer ' + e( v ) + '">' + si( 'x' ) + '</button></span>';
					} ).join( '' ) + '<input type="text" class="tbs-tag-in" placeholder="' + ( o.values.length ? 'Ajouter…' : 'Valeurs : S, M, L puis Entrée' ) + '" data-sh-val-add="' + i + '"></div>' +
					'<button type="button" class="tbs-icon-btn" data-sh-opt-del="' + i + '" title="Supprimer l’option" aria-label="Supprimer l’option">' + si( 'trash' ) + '</button></div>';
			} ).join( '' ) + ( opts.length < 2 ? '<button type="button" class="tb-link" data-sh-opt-add>' + si( 'plus' ) + 'Ajouter une option</button>' : '' ) + '</div>';
			var list = combos( d.options );
			if ( list.length ) {
				variants += '<div class="tbs-vtable"><div class="tbs-vrow is-head"><span>Photo</span><span>Version</span><span>Prix</span><span>Promo</span><span>Stock</span></div>' + list.map( function ( c ) {
					var k = c.join( '|' );
					var v = E.vmap[ k ] || {};
					var im = v.image;
					return '<div class="tbs-vrow"><span class="tbs-vimg' + ( im ? ' has-img' : '' ) + '">' +
						'<button type="button" class="tbs-vimg-pick" data-sh-v-img="' + e( k ) + '" title="' + ( im ? 'Changer la photo' : 'Ajouter une photo' ) + ' de « ' + e( c.join( ' · ' ) ) + ' »" aria-label="' + ( im ? 'Changer la photo' : 'Ajouter une photo' ) + ' de « ' + e( c.join( ' · ' ) ) + ' »">' + ( im ? '<img src="' + e( im.url ) + '" alt="">' : si( 'image' ) ) + '</button>' +
						( im ? '<button type="button" class="tbs-vimg-del" data-sh-v-img-del="' + e( k ) + '" title="Retirer la photo" aria-label="Retirer la photo">' + si( 'x' ) + '</button>' : '' ) + '</span>' +
						'<b>' + e( c.join( ' · ' ) ) + '</b>' +
						'<input type="text" inputmode="decimal" class="tbs-in" placeholder="' + e( d.regular || '0,00' ) + '" value="' + e( v.regular || '' ) + '" data-sh-v="' + e( k ) + '" data-k="regular" aria-label="Prix">' +
						'<input type="text" inputmode="decimal" class="tbs-in" placeholder="—" value="' + e( v.sale || '' ) + '" data-sh-v="' + e( k ) + '" data-k="sale" aria-label="Prix promo">' +
						'<input type="number" min="0" class="tbs-in" placeholder="Illimité" value="' + e( v.stock || '' ) + '" data-sh-v="' + e( k ) + '" data-k="stock" aria-label="Stock"></div>';
				} ).join( '' ) + '</div><p class="tbs-help">Photo facultative : elle remplace la photo principale quand le client choisit cette version (une photo choisie pour une couleur va aussi aux autres tailles de cette couleur encore sans photo). Laissez le prix vide pour utiliser le prix du produit, le stock vide pour ne pas le suivre.</p>';
			}
		}

		var cats = '<div class="tbs-cats">' + ( SH.cats || [] ).filter( function ( c ) {
			return c.slug !== 'non-classe' && c.slug !== 'uncategorized';
		} ).map( function ( c ) {
			var on = d.categories.indexOf( c.id ) !== -1;
			return '<label class="tbs-check"><input type="checkbox" data-sh-catpick="' + c.id + '"' + ( on ? ' checked' : '' ) + '><span>' + e( c.name ) + '</span></label>';
		} ).join( '' ) + '</div><div class="tbs-inline"><input type="text" class="tbs-in" placeholder="Nouvelle catégorie" data-sh-newcat-name><button type="button" class="tb-btn tb-btn-ghost tb-btn-sm" data-sh-newcat>' + si( 'plus' ) + 'Créer</button></div>';

		var stock = E.variants ? '<p class="tbs-help">Le stock se règle version par version, dans « Versions ».</p>' :
			toggle( 'data-sh-pf-bool="manageStock"', d.manageStock, 'Suivre le stock', 'Le produit passe « Épuisé » tout seul quand il n’en reste plus.' ) +
			( d.manageStock ? field( 'Quantité en stock', '<input type="number" min="0" class="tbs-in" value="' + e( d.stockQty == null ? '' : d.stockQty ) + '" data-sh-pf="stockQty">' ) :
				'<div class="tbs-seg" role="radiogroup" aria-label="Disponibilité">' + [ [ 'instock', 'En stock' ], [ 'outofstock', 'Épuisé' ] ].map( function ( s ) {
					return '<button type="button" class="' + ( d.stockStatus === s[ 0 ] ? 'is-on' : '' ) + '" role="radio" aria-checked="' + ( d.stockStatus === s[ 0 ] ? 'true' : 'false' ) + '" data-sh-stock="' + s[ 0 ] + '">' + s[ 1 ] + '</button>';
				} ).join( '' ) + '</div>' );

		return '<div class="tbs-ed-top"><button type="button" class="tb-link" data-sh-view="list">' + si( 'back' ) + 'Produits</button>' +
			'<div class="tbs-ed-actions"><div class="tbs-seg" role="radiogroup" aria-label="Visibilité">' + [ [ 'publish', 'En ligne' ], [ 'draft', 'Brouillon' ] ].map( function ( s ) {
				return '<button type="button" class="' + ( d.status === s[ 0 ] ? 'is-on' : '' ) + '" role="radio" aria-checked="' + ( d.status === s[ 0 ] ? 'true' : 'false' ) + '" data-sh-status="' + s[ 0 ] + '">' + s[ 1 ] + '</button>';
			} ).join( '' ) + '</div><button type="button" class="tb-btn" data-sh-save>' + ( isNew ? 'Créer le produit' : 'Enregistrer' ) + '</button></div></div>' +
			'<h1 class="tbs-ed-title">' + ( isNew ? 'Nouveau produit' : e( d.name || 'Produit' ) ) + '</h1>' +
			'<div class="tbs-ed">' +
			'<div class="tbs-ed-main">' +
			'<section class="tb-card"><h2>Informations</h2>' +
			field( 'Nom du produit', '<input type="text" class="tbs-in tbs-in-lg" value="' + e( d.name ) + '" placeholder="Ex. Vase en grès, coloris sable" data-sh-pf="name">' ) +
			richField( 'Description courte', 'short', d.short, 'Une ou deux phrases à côté du prix : ce que c’est, pourquoi on va l’aimer.', 'à côté du prix' ) +
			richField( 'Description détaillée', 'description', d.description, 'Matières, dimensions, fabrication, conseils d’utilisation.', 'sous la fiche, dans « Description »', true ) +
			'</section>' +
			'<section class="tb-card"><h2>Photos</h2>' + photos + '</section>' +
			'<section class="tb-card"><h2>Versions</h2>' + variants + '</section>' +
			'</div>' +
			'<aside class="tbs-ed-side">' +
			'<section class="tb-card"><h2>Prix</h2><div class="tbs-pair">' +
			field( 'Prix (' + cur() + ')', '<input type="text" inputmode="decimal" class="tbs-in" value="' + e( d.regular ) + '" placeholder="0,00" data-sh-pf="regular">' ) +
			field( 'Prix promo (' + cur() + ')', '<input type="text" inputmode="decimal" class="tbs-in" value="' + e( d.sale ) + '" placeholder="Facultatif" data-sh-pf="sale">' ) +
			'</div>' + ( off ? '<p class="tbs-off">−' + off + ' % · affiché « ' + e( money( d.regular ) ) + ' » barré</p>' : '' ) +
			( d.sale ? ( E.schedule ? '<div class="tbs-pair">' + field( 'Début', '<input type="date" class="tbs-in" value="' + e( d.saleFrom ) + '" data-sh-pf="saleFrom">' ) + field( 'Fin', '<input type="date" class="tbs-in" value="' + e( d.saleTo ) + '" data-sh-pf="saleTo">' ) + '</div>' : '<button type="button" class="tb-link" data-sh-schedule>Programmer la promotion</button>' ) : '' ) +
			( E.variants ? '<p class="tbs-help">Prix de base de toutes les versions, modifiable version par version.</p>' : '' ) + '</section>' +
			'<section class="tb-card"><h2>Stock</h2>' + stock + '</section>' +
			'<section class="tb-card"><h2>Catégories</h2>' + cats + '</section>' +
			'<section class="tb-card"><h2>Options</h2>' +
			toggle( 'data-sh-pf-bool="featured"', d.featured, 'Mis en avant', 'Apparaît dans les sections « Sélection » et « Produit vedette ».' ) +
			toggle( 'data-sh-pf-bool="virtual"', d.virtual, 'Sans livraison', 'Produit numérique, carte cadeau, prestation.' ) +
			'<div class="tbs-pair">' + field( 'Référence', '<input type="text" class="tbs-in" value="' + e( d.sku ) + '" placeholder="Facultatif" data-sh-pf="sku">' ) +
			field( 'Poids (kg)', '<input type="text" inputmode="decimal" class="tbs-in" value="' + e( d.weight ) + '" placeholder="0,5" data-sh-pf="weight">' ) + '</div></section>' +
			( isNew ? '' : '<section class="tb-card tbs-links"><a href="' + e( d.view ) + '" target="_blank" rel="noopener">' + si( 'eye' ) + 'Voir sur le site</a><button type="button" data-sh-dup="' + d.id + '">' + si( 'copy' ) + 'Dupliquer</button>' +
				( d.wcEdit ? '<a href="' + e( d.wcEdit ) + '">' + si( 'external' ) + 'Réglages avancés (WooCommerce)</a>' : '' ) +
				'<button type="button" class="is-danger" data-sh-del="' + d.id + '" data-name="' + e( d.name ) + '">' + si( 'trash' ) + 'Mettre à la corbeille</button></section>' ) +
			'</aside></div>' + confirmBox();
	}

	function editorBody() {
		var E = SH.edit;
		var d = E.d;
		var body = {
			id: d.id,
			name: d.name,
			status: d.status,
			short: cleanHtml( d.short ),
			description: cleanHtml( d.description ),
			regular: d.regular,
			sale: d.sale,
			saleFrom: d.sale ? d.saleFrom : '',
			saleTo: d.sale ? d.saleTo : '',
			sku: d.sku,
			manageStock: d.manageStock,
			stockQty: d.stockQty,
			stockStatus: d.stockStatus,
			weight: d.weight,
			featured: d.featured,
			virtual: d.virtual,
			images: d.images.map( function ( im ) {
				return im.id;
			} ),
			categories: d.categories,
			options: [],
			variations: [],
		};
		if ( E.variants ) {
			body.options = d.options.filter( function ( o ) {
				return o.name.trim() && o.values.length;
			} );
			body.variations = combos( body.options ).map( function ( c ) {
				var v = E.vmap[ c.join( '|' ) ] || {};
				return { attrs: c, regular: v.regular || '', sale: v.sale || '', stock: v.stock === '' || v.stock == null ? null : v.stock, status: v.status || 'instock', image: v.image ? v.image.id : 0 };
			} );
		}
		return body;
	}

	function saveProduct( btn ) {
		var E = SH.edit;
		if ( ! E.d.name.trim() ) {
			C.toast( 'Donnez un nom au produit.', 'error' );
			var f = C.root.querySelector( '[data-sh-pf="name"]' );
			if ( f ) {
				f.focus();
			}
			return;
		}
		if ( E.variants && ! editorBody().options.length ) {
			C.toast( 'Ajoutez au moins une option avec ses valeurs, ou désactivez « plusieurs versions ».', 'error' );
			return;
		}
		btn.disabled = true;
		btn.textContent = 'Enregistrement…';
		api( 'product', editorBody() ).then( function ( r ) {
			C.toast( E.d.id ? 'Produit enregistré.' : 'Produit créé : il est déjà dans la boutique.' );
			SH.list = null;
			reloadOverview();
			openEditor( r.id );
		} ).catch( function ( err ) {
			fail( err );
			btn.disabled = false;
			btn.textContent = E.d.id ? 'Enregistrer' : 'Créer le produit';
		} );
	}

	/* ------------------------------------------------------------------ *
	 * Catégories
	 * ------------------------------------------------------------------ */

	function renderCats() {
		var ce = SH.catEdit;
		var form = ce ? '<section class="tb-card tbs-catform"><h2>' + ( ce.id ? 'Modifier la catégorie' : 'Nouvelle catégorie' ) + '</h2><div class="tbs-catform-in">' +
			'<button type="button" class="tbs-catimg" data-sh-catimg>' + ( ce.imageUrl ? '<img src="' + e( ce.imageUrl ) + '" alt="">' : si( 'image' ) + '<span>Image</span>' ) + '</button>' +
			'<div class="tbs-catform-fields">' + field( 'Nom', '<input type="text" class="tbs-in" value="' + e( ce.name ) + '" data-sh-ce="name" placeholder="Ex. Vases">' ) +
			field( 'Description', '<textarea class="tbs-in" rows="2" data-sh-ce="description" placeholder="Une phrase affichée en haut de la page de la catégorie.">' + e( ce.description ) + '</textarea>' ) + '</div></div>' +
			'<div class="tb-actions"><button type="button" class="tb-btn tb-btn-ghost" data-sh-ce-cancel>Annuler</button><button type="button" class="tb-btn" data-sh-ce-save>Enregistrer</button></div></section>' : '';
		return prodNav() + '<div class="tb-intro tbs-head"><div><h1>Catégories.</h1><p>Elles rangent la boutique (filtres, menus, sections « Catégories ») : une image et un nom courts suffisent.</p></div><div class="tbs-head-actions"><button type="button" class="tb-btn" data-sh-ce-new>' + si( 'plus' ) + 'Nouvelle catégorie</button></div></div>' +
			form +
			'<div class="tbs-catgrid">' + SH.cats.map( function ( c ) {
				return '<article class="tbs-catcard">' + ( c.image ? '<img src="' + e( c.image.url ) + '" alt="">' : '<span class="tbs-ph">' + si( 'image' ) + '</span>' ) +
					'<div><b>' + e( c.name ) + '</b><small>' + c.count + ' produit' + ( c.count > 1 ? 's' : '' ) + '</small></div>' +
					'<span class="tbs-prow-act"><button type="button" class="tbs-icon-btn" data-sh-ce-edit="' + c.id + '" aria-label="Modifier" title="Modifier">' + si( 'edit' ) + '</button><button type="button" class="tbs-icon-btn" data-sh-ce-del="' + c.id + '" data-name="' + e( c.name ) + '" aria-label="Supprimer" title="Supprimer">' + si( 'trash' ) + '</button></span></article>';
			} ).join( '' ) + '</div>' + confirmBox();
	}

	/* ------------------------------------------------------------------ *
	 * Onglet Produits : sous-navigation et codes promo
	 * ------------------------------------------------------------------ */

	function prodNav() {
		return '<nav class="tb-subnav" aria-label="Sections">' + [ [ 'list', 'Produits' ], [ 'cats', 'Catégories' ], [ 'coupons', 'Codes promo' ] ].map( function ( it ) {
			var on = SH.view === it[ 0 ];
			return '<button type="button" class="' + ( on ? 'is-on' : '' ) + '" data-sh-view="' + it[ 0 ] + '"' + ( on ? ' aria-current="page"' : '' ) + '>' + it[ 1 ] + '</button>';
		} ).join( '' ) + '</nav>';
	}

	function loadCoupons() {
		return api( 'coupons' ).then( function ( r ) {
			SH.coupons = r;
			return r;
		} );
	}

	function cpBlank() {
		return { id: 0, code: '', type: 'percent', amount: '', freeShip: false, until: '', limit: '', perUser: false, minimum: '', individual: false, excludeSale: false, categories: [], products: [], description: '', status: 'publish' };
	}

	function cpDate( ymd ) {
		var p = String( ymd || '' ).split( '-' );
		return p.length === 3 ? p[ 2 ] + '/' + p[ 1 ] + '/' + p[ 0 ] : '';
	}

	/** Réduction et conditions d'un code, en clair : « −15 % · dès 40 € · une fois par client ». */
	function cpSummary( c ) {
		var out = [];
		if ( +c.amount ) {
			out.push( 'percent' === c.type ? '−' + num( c.amount ).toLocaleString( 'fr-FR' ) + ' %' : '−' + money( c.amount ) + ( 'fixed_product' === c.type ? ' par article' : '' ) );
		}
		if ( c.freeShip ) {
			out.push( 'livraison offerte' );
		}
		if ( +c.minimum ) {
			out.push( 'dès ' + money( c.minimum ) + ' d’achat' );
		}
		if ( c.products && c.products.length ) {
			out.push( c.products.map( function ( x ) {
				return x.name;
			} ).join( ', ' ) );
		}
		if ( c.categories && c.categories.length ) {
			out.push( ( SH.cats || [] ).filter( function ( k ) {
				return c.categories.indexOf( k.id ) !== -1;
			} ).map( function ( k ) {
				return k.name;
			} ).join( ', ' ) );
		}
		if ( c.perUser ) {
			out.push( 'une fois par client' );
		}
		if ( c.excludeSale ) {
			out.push( 'hors promotions' );
		}
		if ( c.individual ) {
			out.push( 'non cumulable' );
		}
		var txt = out.join( ' · ' );
		return txt.charAt( 0 ).toUpperCase() + txt.slice( 1 );
	}

	function cpState( c ) {
		if ( c.expired ) {
			return [ 'off', 'Expiré' ];
		}
		if ( c.exhausted ) {
			return [ 'off', 'Épuisé' ];
		}
		return 'draft' === c.status ? [ 'wait', 'Désactivé' ] : [ 'done', 'Actif' ];
	}

	function cpForm() {
		var c = SH.cpEdit;
		var types = [ [ 'percent', 'Pourcentage' ], [ 'fixed_cart', 'Montant fixe' ] ].concat( 'fixed_product' === c.type ? [ [ 'fixed_product', 'Montant par article' ] ] : [] );
		var cats = SH.cats || [];
		return '<section class="tb-card tbs-cpform"><h2>' + ( c.id ? 'Modifier le code « ' + e( c.code ) + ' »' : 'Nouveau code promo' ) + '</h2>' +
			'<div class="tbs-cp-grid">' +
			field( 'Code', '<span class="tbs-cp-codein"><input type="text" class="tbs-in tbs-cp-codefield" value="' + e( c.code ) + '" data-sh-cp="code" placeholder="Ex. ETE15" autocomplete="off" spellcheck="false"><button type="button" class="tb-btn tb-btn-ghost tb-btn-sm" data-sh-cp-gen>Générer</button></span>', 'à saisir au panier' ) +
			'<div class="tbs-f"><span>Réduction</span><span class="tbs-cp-amount"><span class="tbs-seg" role="radiogroup" aria-label="Type de réduction">' + types.map( function ( t ) {
				return '<button type="button" class="' + ( c.type === t[ 0 ] ? 'is-on' : '' ) + '" aria-pressed="' + ( c.type === t[ 0 ] ) + '" data-sh-cp-type="' + t[ 0 ] + '">' + t[ 1 ] + '</button>';
			} ).join( '' ) + '</span><span class="tbs-unit"><input type="text" inputmode="decimal" class="tbs-in" value="' + e( c.amount ) + '" data-sh-cp="amount" placeholder="0" aria-label="Montant de la réduction"><em>' + ( 'percent' === c.type ? '%' : e( cur() ) ) + '</em></span></span></div>' +
			'</div>' +
			toggle( 'data-sh-cpb="freeShip"', c.freeShip, 'Livraison offerte', 'Les frais de port sont offerts avec ce code (en plus de la réduction, ou seuls).' ) +
			'<div class="tb-field-label tbs-gap">Conditions <span class="tb-hint">facultatives</span></div>' +
			'<div class="tbs-cp-grid3">' +
			field( 'Panier minimum (' + cur() + ')', '<input type="text" inputmode="decimal" class="tbs-in" value="' + e( c.minimum ) + '" data-sh-cp="minimum" placeholder="Aucun">' ) +
			field( 'Valable jusqu’au', '<input type="date" class="tbs-in" value="' + e( c.until ) + '" data-sh-cp="until">', 'inclus' ) +
			field( 'Utilisations au total', '<input type="number" min="0" step="1" class="tbs-in" value="' + e( c.limit || '' ) + '" data-sh-cp="limit" placeholder="Illimitées">' ) +
			'</div>' +
			'<div class="tbs-cp-opts">' +
			toggle( 'data-sh-cpb="perUser"', c.perUser, 'Une seule fois par client', 'Vérifié avec l’adresse e-mail de la commande.' ) +
			toggle( 'data-sh-cpb="individual"', c.individual, 'Non cumulable', 'Ne s’ajoute pas à un autre code promo.' ) +
			toggle( 'data-sh-cpb="excludeSale"', c.excludeSale, 'Hors articles en promotion', 'Ne s’applique pas aux produits soldés.' ) +
			'</div>' +
			( cats.length ? '<div class="tb-field-label tbs-gap">Catégories concernées <span class="tb-hint">toute la boutique si aucune n’est choisie</span></div><div class="tb-chips tbs-cp-cats">' + cats.map( function ( k ) {
				var on = c.categories.indexOf( k.id ) !== -1;
				return '<button type="button" class="' + ( on ? 'is-on' : '' ) + '" aria-pressed="' + on + '" data-sh-cp-cat="' + k.id + '">' + e( k.name ) + '</button>';
			} ).join( '' ) + '</div>' : '' ) +
			'<div class="tb-field-label tbs-gap">Produits concernés <span class="tb-hint">en plus des catégories choisies ; toute la boutique si rien n’est choisi</span></div>' +
			( c.products.length ? '<div class="tbs-cp-prods">' + c.products.map( function ( x ) {
				return '<span class="tbs-tag">' + e( x.name ) + '<button type="button" data-sh-cp-pdel="' + x.id + '" aria-label="Retirer ' + e( x.name ) + '">' + si( 'x' ) + '</button></span>';
			} ).join( '' ) + '</div>' : '' ) +
			'<div class="tbs-cp-psearch"><label class="tbs-search">' + si( 'search' ) + '<input type="search" placeholder="Rechercher un produit à ajouter" data-sh-cp-psearch autocomplete="off"></label><div class="tbs-cp-presults" id="tbs-cp-presults"></div></div>' +
			'<div class="tbs-cp-foot"><span class="tbs-seg" role="radiogroup" aria-label="État du code">' + [ [ 'publish', 'Actif' ], [ 'draft', 'Désactivé' ] ].map( function ( st ) {
				return '<button type="button" class="' + ( c.status === st[ 0 ] ? 'is-on' : '' ) + '" aria-pressed="' + ( c.status === st[ 0 ] ) + '" data-sh-cp-status="' + st[ 0 ] + '">' + st[ 1 ] + '</button>';
			} ).join( '' ) + '</span>' +
			( c.wcEdit ? '<a class="tb-link" href="' + e( c.wcEdit ) + '">Plus d’options dans WooCommerce ' + si( 'external' ) + '</a>' : '' ) +
			'<span class="tb-actions"><button type="button" class="tb-btn tb-btn-ghost" data-sh-cp-cancel>Annuler</button><button type="button" class="tb-btn" data-sh-cp-save>Enregistrer</button></span></div>' +
			'</section>';
	}

	function renderCoupons() {
		if ( ! SH.coupons ) {
			loadCoupons().then( C.render ).catch( function ( err ) {
				SH.coupons = { items: [], error: err.message };
				C.render();
			} );
			return prodNav() + spinner();
		}
		var R = SH.coupons;
		var rows = ( R.items || [] ).length ? R.items.map( function ( c ) {
			var st = cpState( c );
			return '<li class="tbs-cprow">' +
				'<button type="button" class="tbs-cprow-main" data-sh-cp-edit="' + c.id + '"><span class="tbs-cp-code">' + e( c.code ) + '</span>' +
				'<span class="tbs-prow-name"><b>' + e( cpSummary( c ) || 'Aucune réduction' ) + '</b><small>' + ( c.until ? ( c.expired ? 'Terminé le ' : 'Jusqu’au ' ) + cpDate( c.until ) : 'Sans date de fin' ) + ' · ' + ( c.limit ? c.used + ' / ' + c.limit + ' utilisations' : c.used + ' utilisation' + ( c.used > 1 ? 's' : '' ) ) + ( c.description ? ' · ' + e( c.description ) : '' ) + '</small></span></button>' +
				'<span class="tbs-pill is-' + st[ 0 ] + '">' + st[ 1 ] + '</span>' +
				'<span class="tbs-prow-act">' +
				'<button type="button" class="tbs-icon-btn" data-sh-cp-copy="' + e( c.code ) + '" title="Copier le code" aria-label="Copier le code">' + si( 'copy' ) + '</button>' +
				'<button type="button" class="tbs-icon-btn" data-sh-cp-edit="' + c.id + '" title="Modifier" aria-label="Modifier">' + si( 'edit' ) + '</button>' +
				'<button type="button" class="tbs-icon-btn" data-sh-cp-del="' + c.id + '" data-name="' + e( c.code ) + '" title="Supprimer" aria-label="Supprimer">' + si( 'trash' ) + '</button>' +
				'</span></li>';
		} ).join( '' ) : ( SH.cpEdit ? '' : '<li class="tbs-empty">' + si( 'tag' ) + '<b>Aucun code promo pour l’instant.</b><button type="button" class="tb-btn" data-sh-cp-new>' + si( 'plus' ) + 'Créer votre premier code</button></li>' );
		return prodNav() + '<div class="tb-intro tbs-head"><div><h1>Codes promo.</h1><p>Des réductions que vos clients saisissent au panier. Ce sont les codes promo de WooCommerce : les options rares (e-mails autorisés, produits exclus…) restent dans WooCommerce.</p></div><div class="tbs-head-actions"><button type="button" class="tb-btn" data-sh-cp-new>' + si( 'plus' ) + 'Nouveau code</button></div></div>' +
			( R.error ? '<div class="tb-notice">' + si( 'alert' ) + '<div><b>Codes promo indisponibles</b><p>' + e( R.error ) + '</p></div></div>' : '' ) +
			( R.enabled === false ? '<div class="tb-notice">' + si( 'alert' ) + '<div><b>Les codes promo sont désactivés dans WooCommerce</b><p>Le champ « Code promo » n’apparaît pas au panier. Il s’active dès que vous enregistrez un code.</p></div></div>' : '' ) +
			( SH.cpEdit ? cpForm() : '' ) +
			( rows ? '<ul class="tbs-plist tbs-cplist">' + rows + '</ul>' : '' ) + confirmBox();
	}

	/** Code lisible : sans 0/O ni 1/I. */
	function cpGenerate() {
		var abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
		var out = '';
		for ( var i = 0; i < 8; i++ ) {
			out += abc.charAt( Math.floor( Math.random() * abc.length ) );
		}
		return out;
	}

	/* ------------------------------------------------------------------ *
	 * Onglet Commandes
	 * ------------------------------------------------------------------ */

	function loadOrders() {
		api( 'orders?' + qs( { status: SH.ofilter, q: SH.oq, page: SH.opage } ) ).then( function ( r ) {
			SH.orders = r;
			C.render();
		} ).catch( function ( err ) {
			SH.orders = { items: [], total: 0, pages: 0, statuses: {}, error: err.message };
			C.render();
		} );
	}

	function pill( status, label ) {
		return '<span class="tbs-pill is-' + ( STATUS_TONE[ status ] || 'wait' ) + '">' + e( label ) + '</span>';
	}

	function tabOrders() {
		if ( SH.order ) {
			return renderOrder();
		}
		if ( ! SH.orders ) {
			loadOrders();
			return spinner();
		}
		var O = SH.orders;
		var filters = [ [ 'todo', 'À traiter' ], [ '', 'Toutes' ], [ 'pending', 'En attente de paiement' ], [ 'completed', 'Expédiées' ], [ 'cancelled', 'Annulées' ] ];
		var rows = O.items.length ? O.items.map( function ( o ) {
			return '<li><button type="button" class="tbs-orow" data-sh-order="' + o.id + '"><b>n° ' + e( o.number ) + '</b><span>' + e( o.date ) + '</span><span class="tbs-orow-who">' + e( o.customer ) + '</span><span>' + o.items + ' article' + ( o.items > 1 ? 's' : '' ) + '</span><b class="tbs-orow-total">' + e( o.total ) + '</b>' + pill( o.status, o.statusLabel ) + si( 'right' ) + '</button></li>';
		} ).join( '' ) : '<li class="tbs-empty">' + si( 'bag' ) + '<b>' + ( SH.ofilter === 'todo' ? 'Aucune commande à préparer.' : 'Aucune commande.' ) + '</b><small>Les nouvelles commandes apparaissent ici, et vous recevez un e-mail à chacune.</small></li>';
		return '<div class="tb-intro"><h1>Commandes.</h1><p>Préparez, expédiez, prévenez le client : le reste (e-mails, factures, stock) suit tout seul.</p></div>' +
			'<div class="tbs-toolbar"><label class="tbs-search">' + si( 'search' ) + '<input type="search" placeholder="N° de commande, nom, e-mail" value="' + e( SH.oq ) + '" data-sh-osearch></label><div class="tb-chips">' + filters.map( function ( f ) {
				return '<button type="button" class="' + ( SH.ofilter === f[ 0 ] ? 'is-on' : '' ) + '" data-sh-ofilter="' + f[ 0 ] + '">' + f[ 1 ] + '</button>';
			} ).join( '' ) + '</div></div>' +
			'<ul class="tbs-olist">' + rows + '</ul>' +
			( O.pages > 1 ? '<div class="tbs-pager"><button type="button" class="tb-btn tb-btn-ghost tb-btn-sm" data-sh-opage="-1"' + ( SH.opage <= 1 ? ' disabled' : '' ) + '>' + si( 'left' ) + 'Précédentes</button><span>Page ' + SH.opage + ' sur ' + O.pages + '</span><button type="button" class="tb-btn tb-btn-ghost tb-btn-sm" data-sh-opage="1"' + ( SH.opage >= O.pages ? ' disabled' : '' ) + '>Suivantes' + si( 'right' ) + '</button></div>' : '' );
	}

	function renderOrder() {
		var o = SH.order;
		if ( o.loading ) {
			return spinner();
		}
		var statuses = ( SH.orders && SH.orders.statuses ) || {};
		return '<div class="tbs-ed-top"><button type="button" class="tb-link" data-sh-order-back>' + si( 'back' ) + 'Commandes</button>' + ( o.wcEdit ? '<a class="tb-link" href="' + e( o.wcEdit ) + '">Ouvrir dans WooCommerce ' + si( 'external' ) + '</a>' : '' ) + '</div>' +
			'<div class="tbs-ohead"><h1 class="tbs-ed-title">Commande n° ' + e( o.number ) + '</h1>' + pill( o.status, o.statusLabel ) + '<span class="tbs-muted">' + e( o.date ) + ' · ' + e( o.payment || '' ) + '</span></div>' +
			'<div class="tbs-ed"><div class="tbs-ed-main">' +
			'<section class="tb-card"><h2>Articles</h2><ul class="tbs-items">' + o.itemsList.map( function ( it ) {
				return '<li>' + ( it.thumb ? '<img src="' + e( it.thumb ) + '" alt="">' : '<span class="tbs-ph">' + si( 'image' ) + '</span>' ) + '<div><b>' + e( it.name ) + '</b>' + ( it.meta ? '<small>' + e( it.meta ) + '</small>' : '' ) + '</div><span>× ' + it.qty + '</span><b>' + e( it.total ) + '</b></li>';
			} ).join( '' ) + '</ul><dl class="tbs-totals"><dt>Sous-total</dt><dd>' + e( o.subtotal ) + '</dd><dt>Livraison</dt><dd>' + e( o.shipping ) + '</dd>' + ( o.discount ? '<dt>Réduction</dt><dd>' + e( o.discount ) + '</dd>' : '' ) + '<dt class="is-total">Total</dt><dd class="is-total">' + e( o.total ) + '</dd></dl></section>' +
			( o.note ? '<section class="tb-card"><h2>Message du client</h2><p>' + e( o.note ) + '</p></section>' : '' ) +
			'<section class="tb-card"><h2>Suivi de la commande</h2>' +
			( o.status === 'processing' || o.status === 'on-hold' ? '<div class="tbs-ship-cta"><div><b>' + ( o.status === 'on-hold' ? 'Virement reçu ?' : 'Colis prêt ?' ) + '</b><small>' + ( o.status === 'on-hold' ? 'Passez la commande en « Payée, à préparer » : le client est prévenu.' : 'Indiquez le numéro de suivi ci-dessous puis marquez la commande comme expédiée : le client reçoit un e-mail.' ) + '</small></div><button type="button" class="tb-btn" data-sh-quick="' + ( o.status === 'on-hold' ? 'processing' : 'completed' ) + '">' + ( o.status === 'on-hold' ? 'Paiement reçu' : si( 'truck' ) + 'Marquer comme expédiée' ) + '</button></div>' : '' ) +
			'<div class="tbs-pair">' + field( 'Statut', '<select class="tbs-in" data-sh-ostatus>' + Object.keys( statuses ).map( function ( k ) {
				return '<option value="' + k + '"' + ( k === o.status ? ' selected' : '' ) + '>' + e( statuses[ k ] ) + '</option>';
			} ).join( '' ) + '</select>' ) + '<span></span></div>' +
			field( 'Note', '<textarea class="tbs-in" rows="2" placeholder="Ex. Colissimo, numéro de suivi 6A12345678901" data-sh-onote></textarea>' ) +
			'<label class="tbs-check"><input type="checkbox" data-sh-onotify checked><span>Envoyer la note au client par e-mail</span></label>' +
			'<div class="tb-actions"><button type="button" class="tb-btn" data-sh-oupdate>Mettre à jour</button></div>' +
			( o.notes.length ? '<ul class="tbs-notes">' + o.notes.map( function ( n ) {
				return '<li><small>' + e( n.date ) + ( n.customer ? ' · envoyée au client' : '' ) + '</small><p>' + e( n.text ) + '</p></li>';
			} ).join( '' ) + '</ul>' : '' ) + '</section>' +
			'</div><aside class="tbs-ed-side">' +
			'<section class="tb-card"><h2>Client</h2><p><b>' + e( o.customer ) + '</b><br><a href="mailto:' + e( o.email ) + '">' + e( o.email ) + '</a>' + ( o.phone ? '<br><a href="tel:' + e( o.phone ) + '">' + e( o.phone ) + '</a>' : '' ) + '</p></section>' +
			'<section class="tb-card"><h2>Livraison</h2><p class="tbs-addr">' + e( o.shipTo || '—' ) + '</p></section>' +
			'<section class="tb-card"><h2>Facturation</h2><p class="tbs-addr">' + e( o.billing || '—' ) + '</p></section>' +
			'</aside></div>';
	}

	function openOrder( id ) {
		SH.order = { loading: true };
		C.render();
		api( 'order/' + id ).then( function ( o ) {
			SH.order = o;
			C.render();
			window.scrollTo( 0, 0 );
		} ).catch( function ( err ) {
			fail( err );
			SH.order = null;
			C.render();
		} );
	}

	function updateOrder( body ) {
		api( 'order/' + SH.order.id, body ).then( function ( o ) {
			SH.order = o;
			SH.orders = null;
			reloadOverview();
			C.toast( 'Commande mise à jour.' );
			C.render();
		} ).catch( fail );
	}

	/* ------------------------------------------------------------------ *
	 * Onglet Fiche produit (apparence de la boutique, aperçu en direct)
	 * ------------------------------------------------------------------ */

	function loadSettings() {
		return api( 'settings' ).then( function ( s ) {
			SH.settings = s;
			SH.draft = JSON.parse( JSON.stringify( s.settings ) );
			return s;
		} );
	}

	var previewTimer = 0;

	function schedulePreview() {
		if ( ! document.getElementById( 'tbs-pp-frame' ) ) {
			return; // Plus d'aperçu de fiche : les réglages s'appliquent à l'enregistrement.
		}
		clearTimeout( previewTimer );
		previewTimer = setTimeout( function () {
			api( 'preview', { settings: SH.draft } ).then( function () {
				var f = document.getElementById( 'tbs-pp-frame' );
				if ( f && f.contentWindow ) {
					f.classList.add( 'is-loading' );
					f.contentWindow.location.reload();
				}
			} ).catch( fail );
		}, 350 );
	}

	function radios( key, value, items ) {
		return '<div class="tbs-cards">' + items.map( function ( it ) {
			var on = value === it[ 0 ];
			return '<button type="button" class="tbs-cardopt' + ( on ? ' is-on' : '' ) + '" aria-pressed="' + ( on ? 'true' : 'false' ) + '" data-sh-set="' + key + '" data-v="' + it[ 0 ] + '"><b>' + it[ 1 ] + '</b><small>' + it[ 2 ] + '</small></button>';
		} ).join( '' ) + '</div>';
	}

	function stoggle( key, on, title, text ) {
		return toggle( 'data-sh-setb="' + key + '"', on, title, text );
	}

	function tabFiche() {
		if ( ! SH.settings ) {
			loadSettings().then( C.render ).catch( function ( err ) {
				SH.settings = { error: err.message };
				C.render();
			} );
			return spinner();
		}
		if ( SH.settings.error ) {
			return '<div class="tb-notice">' + si( 'alert' ) + '<div><b>Réglages indisponibles</b><p>' + e( SH.settings.error ) + '</p></div></div>';
		}
		var s = SH.draft;
		var p = s.product;
		var icons = SH.settings.icons || [];
		var reass = p.reassurance.map( function ( r, i ) {
			var cur = icons.filter( function ( ic ) {
				return ic.id === r.icon;
			} )[ 0 ];
			return '<div class="tbs-reas"><span class="tbs-reas-ic">' + ( cur ? cur.svg : '' ) + '</span><select class="tbs-in" data-sh-reas="' + i + '" data-k="icon" aria-label="Icône">' + icons.map( function ( ic ) {
				return '<option value="' + e( ic.id ) + '"' + ( ic.id === r.icon ? ' selected' : '' ) + '>' + e( ic.label ) + '</option>';
			} ).join( '' ) + '</select><input type="text" class="tbs-in" value="' + e( r.title ) + '" placeholder="Titre" data-sh-reas="' + i + '" data-k="title" aria-label="Titre"><input type="text" class="tbs-in" value="' + e( r.text ) + '" placeholder="Précision" data-sh-reas="' + i + '" data-k="text" aria-label="Précision"><button type="button" class="tbs-icon-btn" data-sh-reas-del="' + i + '" aria-label="Retirer">' + si( 'x' ) + '</button></div>';
		} ).join( '' ) + ( p.reassurance.length < 4 ? '<button type="button" class="tb-link" data-sh-reas-add>' + si( 'plus' ) + 'Ajouter une garantie</button>' : '' );
		var blocs = SH.settings.blocs || [];
		var cz = C.T.admin + 'customize.php?autofocus[section]=';
		var sty = C.styleSummary();
		return '<div class="tb-intro"><h1>Apparence.</h1><p>Le style du site et l’allure de la boutique. La mise en page de la fiche produit et du catalogue (ordre des éléments, colonnes, barre d’achat collante…) se règle dans Astra, aux couleurs de votre charte ; Tabula règle ici ce qu’Astra ne fait pas.</p></div>' +
			'<div class="tbs-astra"><button type="button" class="tbs-astra-card tbs-style-card" data-sub="apparence:charte">' + styleSpecimen( sty ) + '<span><b>Couleurs et police</b><small>' + e( sty.title ) + ' · ' + e( sty.detail ) + '</small></span>' + si( 'right' ) + '</button>' +
			'<a class="tbs-astra-card" href="' + e( cz + 'section-woo-shop-single' ) + '">' + si( 'box' ) + '<span><b>Fiche produit</b><small>Ordre des éléments, résumé collant, options en boutons, stock, date de livraison, réassurance, accordéons, sections communes, barre d’achat collante.</small></span>' + si( 'external' ) + '</a>' +
			'<a class="tbs-astra-card" href="' + e( cz + 'woocommerce_product_catalog' ) + '">' + si( 'bag' ) + '<span><b>Catalogue</b><small>Colonnes, nombre de produits par page, contenu des cartes, style.</small></span>' + si( 'external' ) + '</a>' +
			'<a class="tbs-astra-card" href="' + e( C.T.admin + 'widgets.php' ) + '">' + si( 'search' ) + '<span><b>Filtres de la boutique</b><small>Catégories, prix, tailles, couleurs, note : widgets de la zone « WooCommerce Sidebar ». La barre se place ou se retire dans Personnaliser › WooCommerce › Catalogue.</small></span>' + si( 'external' ) + '</a></div>' +
			'<div class="tb-panel tbs-look">' +
			'<div class="tb-field"><div class="tb-field-label">Cartes produits des sections Tabula <span class="tb-hint">accueil, collections, carrousels</span></div>' +
			field( 'Format des photos', '<select class="tbs-in" data-sh-sett="card.ratio">' + [ [ '4/5', 'Portrait (4:5)' ], [ '3/4', 'Portrait haut (3:4)' ], [ '1/1', 'Carré' ], [ '4/3', 'Paysage (4:3)' ] ].map( function ( r ) {
				return '<option value="' + r[ 0 ] + '"' + ( r[ 0 ] === s.card.ratio ? ' selected' : '' ) + '>' + r[ 1 ] + '</option>';
			} ).join( '' ) + '</select>' ) +
			stoggle( 'card.hover', s.card.hover, '2e photo au survol', '' ) +
			stoggle( 'card.quick', s.card.quick, 'Bouton d’ajout rapide', 'Ajoute au panier sans ouvrir la fiche (produits sans options).' ) +
			stoggle( 'card.cat', s.card.cat, 'Catégorie au-dessus du nom', '' ) +
			stoggle( 'card.rating', s.card.rating, 'Note des avis', '' ) + '</div>' +
			'<div class="tb-field"><div class="tb-field-label">Annonce et panier</div>' +
			stoggle( 'announce.on', s.announce.on, 'Barre d’annonce en haut du site', 'Rangée du haut de l’en-tête : aussi réglable dans Personnaliser › En-tête.' ) +
			( s.announce.on ? field( 'Texte de l’annonce', '<input type="text" class="tbs-in" value="' + e( s.announce.text ) + '" data-sh-sett="announce.text">' ) : '' ) +
			stoggle( 'drawer', s.drawer, 'Mini-panier latéral', 'S’ouvre à chaque ajout, avec la jauge de livraison offerte.' ) + '</div>' +
			'<div class="tb-field"><div class="tb-field-label">Garanties du produit vedette <span class="tb-hint">sections « Produit vedette », 4 au plus</span></div>' + reass + '</div>' +
			'<div class="tb-field"><div class="tb-field-label">Sous chaque fiche produit</div>' +
			field( 'Section commune', '<select class="tbs-in" data-sh-setn="product.below"><option value="0">Aucune</option>' + blocs.map( function ( b ) {
				return '<option value="' + b.id + '"' + ( b.id === +p.below ? ' selected' : '' ) + '>' + e( b.title ) + '</option>';
			} ).join( '' ) + '</select>', 'une section Elementor affichée sous toutes les fiches' ) +
			( +p.below ? '<a class="tb-link" href="' + e( ( blocs.filter( function ( b ) {
				return b.id === +p.below;
			} )[ 0 ] || {} ).edit || '#' ) + '">' + si( 'edit' ) + 'Modifier cette section dans Elementor</a>' : '' ) + '</div>' +
			'<div class="tb-actions"><button type="button" class="tb-btn tb-btn-ghost" data-sh-set-reset>Annuler</button><button type="button" class="tb-btn" data-sh-set-save>Enregistrer</button></div></div>';
	}

	/** Vignette de la charte : « Aa » dans la police des titres, sur le fond du site, et ses couleurs. */
	function styleSpecimen( sty ) {
		var v = sty.vars || {};
		var css = '--sp-bg:' + ( v.bg || '#fff' ) + ';--sp-ink:' + ( v.ink || '#111' ) + ';--sp-line:' + ( v.line || 'rgba(0,0,0,.1)' ) + ';--sp-r:' + ( v.rc || '12px' ) +
			( v[ 'font-h' ] ? ';--sp-font:' + v[ 'font-h' ] + ';--sp-w:' + v.hw + ';--sp-ls:' + v.hls + ';--sp-case:' + v.hcase : '' );
		return '<span class="tbs-style-spec" style="' + e( css ) + '" aria-hidden="true"><span class="tbs-spec-aa">Aa</span><span class="tbs-spec-sw">' +
			[ v.acc || sty.accent, v.con, v.surface ].filter( Boolean ).map( function ( c ) {
				return '<i style="background:' + e( c ) + '"></i>';
			} ).join( '' ) + '</span></span>';
	}

	function setPath( obj, path, value ) {
		var parts = path.split( '.' );
		var o = obj;
		for ( var i = 0; i < parts.length - 1; i++ ) {
			o = o[ parts[ i ] ];
		}
		o[ parts[ parts.length - 1 ] ] = value;
	}

	/** Les réglages qui changent la liste des champs redessinent ; les autres ne touchent pas à l'aperçu. */
	var REDRAW = { 'product.layout': 1, 'product.accordions.shipping': 1, 'product.below': 1, 'announce.on': 1 };

	function setDraft( path, value ) {
		setPath( SH.draft, path, value );
		schedulePreview();
		if ( REDRAW[ path ] ) {
			keepFrame( C.render );
		}
	}

	/** Redessine l'onglet en gardant l'aperçu (l'iframe ne se recharge pas). */
	function keepFrame( fn ) {
		var frame = document.getElementById( 'tbs-pp-frame' );
		var y = window.scrollY;
		fn();
		var fresh = document.getElementById( 'tbs-pp-frame' );
		if ( frame && fresh && fresh !== frame ) {
			fresh.replaceWith( frame );
		}
		window.scrollTo( 0, y );
	}

	/* ------------------------------------------------------------------ *
	 * Réglages : livraison, paiement, coordonnées bancaires
	 * ------------------------------------------------------------------ */

	function settingsTop() {
		if ( ! SH.settings ) {
			loadSettings().then( C.render ).catch( function () {} );
			return spinner();
		}
		if ( SH.settings.error ) {
			return '';
		}
		var sh = SH.settings.shipping;
		var bank = SH.settings.bank || {};
		var card = SH.settings.card || {};
		return '<div class="tb-field-label">Livraison <span class="tb-hint">Les zones d’expédition de WooCommerce, en simple</span></div>' + zoneEditor() +
			'<div class="tb-field-label tbs-gap">Paiement</div>' +
			'<div class="tb-option' + ( card.configured ? ' is-on' : '' ) + '"><span class="tb-option-icon">' + si( 'card' ) + '</span><div><b>Carte bancaire (' + e( card.label || 'WooPayments' ) + ')</b><small>' + ( card.configured ? 'Actif : carte, Apple Pay et Google Pay.' : ( card.installed ? e( card.label ) + ' est installé : ' + ( 'woopayments' === card.provider ? 'activez-le (identité et IBAN) pour encaisser.' : 'connectez votre compte pour encaisser.' ) : 'Gratuit, sans abonnement : une commission par paiement.' ) ) + '</small></div>' +
			( card.configured ? '<a class="tb-btn tb-btn-ghost tb-btn-sm" href="' + e( card.settings ) + '">Réglages</a>' : ( card.installed ? '<a class="tb-btn tb-btn-sm" href="' + e( card.settings ) + '">' + ( 'woopayments' === card.provider ? 'Activer' : 'Connecter Stripe' ) + '</a>' : '<button type="button" class="tb-btn tb-btn-sm" data-sh-stripe>Installer ' + e( card.label || 'WooPayments' ) + '</button>' ) ) + '</div>' +
			toggle( 'data-sh-pay="bacs"', SH.settings.bacs, 'Virement bancaire', 'Vous validez la commande à réception du virement.' ) +
			( SH.settings.bacs ? '<div class="tb-form-grid tbs-bank">' +
				'<label class="tb-input"><span>Titulaire du compte</span><input type="text" value="' + e( bank.name ) + '" data-sh-bank="name"></label>' +
				'<label class="tb-input"><span>Banque</span><input type="text" value="' + e( bank.bank ) + '" data-sh-bank="bank"></label>' +
				'<label class="tb-input"><span>IBAN</span><input type="text" value="' + e( bank.iban ) + '" placeholder="FR76 …" data-sh-bank="iban"></label>' +
				'<label class="tb-input"><span>BIC</span><input type="text" value="' + e( bank.bic ) + '" data-sh-bank="bic"></label></div>' : '' ) +
			toggle( 'data-sh-pay="cod"', SH.settings.cod, 'Paiement au retrait', '' ) +
			'<div class="tb-actions"><button type="button" class="tb-btn" data-sh-ship-save>Enregistrer la livraison et le paiement</button></div>';
	}

	/* ------------------------------------------------------------------ *
	 * Confirmation (suppression)
	 * ------------------------------------------------------------------ */

	function confirmBox() {
		var c = SH.confirm;
		if ( ! c ) {
			return '';
		}
		return '<div class="tb-modal"><div class="tb-modal-box"><h2>' + e( c.title ) + '</h2><p>' + e( c.text ) + '</p><div class="tb-modal-actions"><button type="button" class="tb-btn tb-btn-ghost" data-sh-confirm-no>Annuler</button><button type="button" class="tb-btn tb-btn-danger" data-sh-confirm-yes>' + e( c.ok ) + '</button></div></div></div>';
	}

	function ask( title, text, ok, run ) {
		SH.confirm = { title: title, text: text, ok: ok, run: run };
		C.render();
	}

	/* ------------------------------------------------------------------ *
	 * Événements
	 * ------------------------------------------------------------------ */

	function goTab( tab ) {
		C.S.tab = tab;
		C.render();
		window.scrollTo( 0, 0 );
	}

	X.click = function ( t ) {
		var a = function ( name ) {
			return t.hasAttribute( name ) ? t.getAttribute( name ) : null;
		};
		var v;
		// Assistant.
		if ( ( v = a( 'data-shop-card' ) ) !== null ) {
			shopPlan().card = v;
			C.render();
			return true;
		}
		if ( ( v = a( 'data-shop-kind' ) ) !== null ) {
			shopPlan().kind = v;
			C.render();
			return true;
		}
		// Onglets : retour aux listes.
		if ( t.hasAttribute( 'data-tab' ) ) {
			var tab = t.getAttribute( 'data-tab' );
			if ( tab === 'produits' ) {
				SH.view = 'list';
			}
			if ( tab === 'commandes' ) {
				SH.order = null;
			}
			if ( tab === 'boutique' ) {
				reloadOverview();
			}
			if ( [ 'fiche', 'apparence', 'reglages', 'livraison' ].indexOf( tab ) !== -1 ) {
				SH.settings = null;
			}
			return false;
		}
		if ( t.hasAttribute( 'data-sh-done-new' ) ) {
			C.S.view = 'dashboard';
			C.load().then( function () {
				return loadCats();
			} ).then( function () {
				openEditor( 0 );
			} ).catch( fail );
			return true;
		}
		if ( t.hasAttribute( 'data-sh-new' ) ) {
			if ( ! SH.cats ) {
				loadCats().then( function () {
					openEditor( 0 );
				} ).catch( fail );
			} else {
				openEditor( 0 );
			}
			return true;
		}
		if ( ( v = a( 'data-sh-edit' ) ) !== null ) {
			( SH.cats ? Promise.resolve() : loadCats() ).then( function () {
				openEditor( parseInt( v, 10 ) );
			} ).catch( fail );
			return true;
		}
		if ( ( v = a( 'data-sh-view' ) ) !== null ) {
			SH.view = v;
			SH.catEdit = null;
			SH.cpEdit = null;
			if ( v === 'coupons' ) {
				SH.coupons = null;
			}
			if ( v === 'list' ) {
				SH.list = null;
			}
			C.render();
			window.scrollTo( 0, 0 );
			return true;
		}
		if ( ( v = a( 'data-sh-orders' ) ) !== null ) {
			SH.ofilter = v;
			SH.orders = null;
			SH.order = null;
			goTab( 'commandes' );
			return true;
		}
		if ( t.hasAttribute( 'data-sh-samples' ) ) {
			ask( 'Supprimer les produits d’exemple ?', 'Les 9 produits d’exemple sont supprimés définitivement. Vos propres produits ne sont pas touchés.', 'Supprimer les exemples', function () {
				api( 'samples/delete', {} ).then( function ( r ) {
					C.toast( r.deleted + ' produits d’exemple supprimés.' );
					reloadOverview();
					SH.list = null;
					C.render();
				} ).catch( fail );
			} );
			return true;
		}
		if ( t.hasAttribute( 'data-sh-stripe' ) ) {
			t.disabled = true;
			t.textContent = 'Installation…';
			api( 'card', {} ).then( function ( r ) {
				C.toast( ( r.card && r.card.label ? r.card.label : 'Le paiement par carte' ) + ' est installé : activez-le pour encaisser par carte.' );
				reloadOverview();
				SH.settings = null;
				if ( r.card && r.card.settings ) {
					window.location.href = r.card.settings;
				} else {
					C.render();
				}
			} ).catch( function ( err ) {
				fail( err );
				C.render();
			} );
			return true;
		}
		if ( t.hasAttribute( 'data-sh-confirm-no' ) ) {
			SH.confirm = null;
			C.render();
			return true;
		}
		if ( t.hasAttribute( 'data-sh-confirm-yes' ) ) {
			var run = SH.confirm && SH.confirm.run;
			SH.confirm = null;
			C.render();
			if ( run ) {
				run();
			}
			return true;
		}
		// Liste des produits.
		if ( ( v = a( 'data-sh-filter' ) ) !== null ) {
			SH.filter = v;
			SH.page = 1;
			SH.list = null;
			C.render();
			return true;
		}
		if ( ( v = a( 'data-sh-page' ) ) !== null ) {
			SH.page = Math.max( 1, SH.page + parseInt( v, 10 ) );
			SH.list = null;
			C.render();
			return true;
		}
		if ( ( v = a( 'data-sh-dup' ) ) !== null ) {
			api( 'product/' + v + '/duplicate', {} ).then( function ( r ) {
				C.toast( 'Copie créée en brouillon.' );
				SH.list = null;
				openEditor( r.id );
			} ).catch( fail );
			return true;
		}
		if ( ( v = a( 'data-sh-del' ) ) !== null ) {
			var pid = v;
			ask( 'Mettre « ' + ( t.getAttribute( 'data-name' ) || 'ce produit' ) + ' » à la corbeille ?', 'Il disparaît de la boutique. Vous pouvez le restaurer pendant 30 jours depuis Produits › Corbeille de WooCommerce.', 'Mettre à la corbeille', function () {
				api( 'product/' + pid + '/delete', {} ).then( function () {
					C.toast( 'Produit mis à la corbeille.' );
					SH.view = 'list';
					SH.list = null;
					reloadOverview();
					C.render();
				} ).catch( fail );
			} );
			return true;
		}
		// Fiche d'édition.
		var E = SH.edit;
		if ( E ) {
			if ( ( v = a( 'data-sh-status' ) ) !== null ) {
				E.d.status = v;
				C.render();
				return true;
			}
			if ( ( v = a( 'data-sh-stock' ) ) !== null ) {
				E.d.stockStatus = v;
				C.render();
				return true;
			}
			if ( t.hasAttribute( 'data-sh-schedule' ) ) {
				E.schedule = true;
				C.render();
				return true;
			}
			if ( t.hasAttribute( 'data-sh-img-add' ) ) {
				media( true, function ( list ) {
					list.forEach( function ( im ) {
						if ( ! E.d.images.some( function ( x ) {
							return x.id === im.id;
						} ) ) {
							E.d.images.push( im );
						}
					} );
					C.render();
				} );
				return true;
			}
			if ( ( v = a( 'data-sh-img-del' ) ) !== null ) {
				E.d.images.splice( parseInt( v, 10 ), 1 );
				C.render();
				return true;
			}
			if ( ( v = a( 'data-sh-img-main' ) ) !== null ) {
				var im = E.d.images.splice( parseInt( v, 10 ), 1 )[ 0 ];
				E.d.images.unshift( im );
				C.render();
				return true;
			}
			if ( t.hasAttribute( 'data-sh-opt-add' ) ) {
				E.d.options.push( { name: '', values: [] } );
				C.render();
				return true;
			}
			if ( ( v = a( 'data-sh-opt-del' ) ) !== null ) {
				E.d.options.splice( parseInt( v, 10 ), 1 );
				if ( ! E.d.options.length ) {
					E.variants = false;
				}
				C.render();
				return true;
			}
			if ( ( v = a( 'data-sh-v-img' ) ) !== null ) {
				var vk = v;
				media( false, function ( list ) {
					if ( ! list[ 0 ] ) {
						return;
					}
					E.vmap[ vk ] = E.vmap[ vk ] || {};
					E.vmap[ vk ].image = list[ 0 ];
					// Même couleur (ou coloris, motif…), autre taille : la photo suit, si la version n'en a pas encore.
					var attrs = vk.split( '|' );
					var opts = E.d.options.filter( function ( o ) {
						return o.name.trim() && o.values.length;
					} );
					opts.forEach( function ( o, oi ) {
						if ( opts.length < 2 || ! /couleur|coloris|teinte|motif|finition|parfum|color/i.test( o.name ) ) {
							return;
						}
						combos( opts ).forEach( function ( c ) {
							var ck = c.join( '|' );
							if ( c[ oi ] === attrs[ oi ] && ! ( E.vmap[ ck ] && E.vmap[ ck ].image ) ) {
								E.vmap[ ck ] = E.vmap[ ck ] || {};
								E.vmap[ ck ].image = list[ 0 ];
							}
						} );
					} );
					C.render();
				} );
				return true;
			}
			if ( ( v = a( 'data-sh-v-img-del' ) ) !== null ) {
				if ( E.vmap[ v ] ) {
					E.vmap[ v ].image = null;
				}
				C.render();
				return true;
			}
			if ( ( v = a( 'data-sh-val-del' ) ) !== null ) {
				var ij = v.split( ':' );
				E.d.options[ +ij[ 0 ] ].values.splice( +ij[ 1 ], 1 );
				C.render();
				return true;
			}
			if ( t.hasAttribute( 'data-sh-newcat' ) ) {
				var nf = C.root.querySelector( '[data-sh-newcat-name]' );
				var name = nf ? nf.value.trim() : '';
				if ( ! name ) {
					nf.focus();
					return true;
				}
				api( 'category', { name: name } ).then( function ( r ) {
					E.d.categories.push( r.id );
					return loadCats();
				} ).then( function () {
					C.render();
				} ).catch( fail );
				return true;
			}
			if ( t.hasAttribute( 'data-sh-save' ) ) {
				saveProduct( t );
				return true;
			}
		}
		// Catégories.
		if ( t.hasAttribute( 'data-sh-ce-new' ) ) {
			SH.catEdit = { id: 0, name: '', description: '', image: 0, imageUrl: '' };
			C.render();
			return true;
		}
		if ( ( v = a( 'data-sh-ce-edit' ) ) !== null ) {
			var c = SH.cats.filter( function ( x ) {
				return String( x.id ) === v;
			} )[ 0 ];
			SH.catEdit = { id: c.id, name: c.name, description: c.description || '', image: c.image ? c.image.id : 0, imageUrl: c.image ? c.image.url : '' };
			C.render();
			window.scrollTo( 0, 0 );
			return true;
		}
		if ( t.hasAttribute( 'data-sh-ce-cancel' ) ) {
			SH.catEdit = null;
			C.render();
			return true;
		}
		if ( t.hasAttribute( 'data-sh-catimg' ) ) {
			media( false, function ( list ) {
				if ( list[ 0 ] ) {
					SH.catEdit.image = list[ 0 ].id;
					SH.catEdit.imageUrl = list[ 0 ].url;
					C.render();
				}
			} );
			return true;
		}
		if ( t.hasAttribute( 'data-sh-ce-save' ) ) {
			var ce = SH.catEdit;
			if ( ! ce.name.trim() ) {
				C.toast( 'Donnez un nom à la catégorie.', 'error' );
				return true;
			}
			t.disabled = true;
			api( 'category', { id: ce.id, name: ce.name, description: ce.description, image: ce.image } ).then( function () {
				C.toast( 'Catégorie enregistrée.' );
				SH.catEdit = null;
				return loadCats();
			} ).then( function () {
				C.render();
			} ).catch( function ( err ) {
				fail( err );
				t.disabled = false;
			} );
			return true;
		}
		if ( ( v = a( 'data-sh-ce-del' ) ) !== null ) {
			var cid = v;
			ask( 'Supprimer la catégorie « ' + ( t.getAttribute( 'data-name' ) || '' ) + ' » ?', 'Les produits ne sont pas supprimés : ils restent dans la boutique, sans cette catégorie.', 'Supprimer', function () {
				api( 'category/' + cid + '/delete', {} ).then( loadCats ).then( function () {
					C.toast( 'Catégorie supprimée.' );
					C.render();
				} ).catch( fail );
			} );
			return true;
		}
		// Codes promo.
		if ( t.hasAttribute( 'data-sh-cp-new' ) ) {
			SH.cpEdit = cpBlank();
			C.render();
			window.scrollTo( 0, 0 );
			return true;
		}
		if ( ( v = a( 'data-sh-cp-edit' ) ) !== null ) {
			var cp = ( SH.coupons.items || [] ).filter( function ( x ) {
				return String( x.id ) === v;
			} )[ 0 ];
			if ( cp ) {
				SH.cpEdit = JSON.parse( JSON.stringify( cp ) );
				SH.cpEdit.amount = cp.amount ? String( cp.amount ).replace( '.', ',' ) : '';
				SH.cpEdit.minimum = cp.minimum === '' ? '' : String( cp.minimum ).replace( '.', ',' );
				SH.cpEdit.limit = cp.limit || '';
				C.render();
				window.scrollTo( 0, 0 );
			}
			return true;
		}
		if ( t.hasAttribute( 'data-sh-cp-cancel' ) ) {
			SH.cpEdit = null;
			C.render();
			return true;
		}
		if ( t.hasAttribute( 'data-sh-cp-gen' ) ) {
			SH.cpEdit.code = cpGenerate();
			C.render();
			return true;
		}
		if ( ( v = a( 'data-sh-cp-type' ) ) !== null ) {
			SH.cpEdit.type = v;
			C.render();
			return true;
		}
		if ( ( v = a( 'data-sh-cp-status' ) ) !== null ) {
			SH.cpEdit.status = v;
			C.render();
			return true;
		}
		if ( ( v = a( 'data-sh-cp-cat' ) ) !== null ) {
			var cid2 = parseInt( v, 10 );
			var list = SH.cpEdit.categories;
			SH.cpEdit.categories = list.indexOf( cid2 ) !== -1 ? list.filter( function ( x ) {
				return x !== cid2;
			} ) : list.concat( [ cid2 ] );
			C.render();
			return true;
		}
		if ( ( v = a( 'data-sh-cp-padd' ) ) !== null ) {
			var pid = parseInt( v, 10 );
			if ( ! SH.cpEdit.products.some( function ( x ) {
				return x.id === pid;
			} ) ) {
				SH.cpEdit.products = SH.cpEdit.products.concat( [ { id: pid, name: t.getAttribute( 'data-name' ) || '' } ] );
			}
			C.render();
			var box = C.root.querySelector( '[data-sh-cp-psearch]' );
			if ( box ) {
				box.focus();
			}
			return true;
		}
		if ( ( v = a( 'data-sh-cp-pdel' ) ) !== null ) {
			var pdel = parseInt( v, 10 );
			SH.cpEdit.products = SH.cpEdit.products.filter( function ( x ) {
				return x.id !== pdel;
			} );
			C.render();
			return true;
		}
		if ( ( v = a( 'data-sh-cp-copy' ) ) !== null ) {
			var code = v;
			( navigator.clipboard ? navigator.clipboard.writeText( code ) : Promise.reject() ).then( function () {
				C.toast( 'Code « ' + code + ' » copié.' );
			} ).catch( function () {
				C.toast( 'Code : ' + code );
			} );
			return true;
		}
		if ( t.hasAttribute( 'data-sh-cp-save' ) ) {
			var ce2 = SH.cpEdit;
			if ( ! String( ce2.code ).trim() ) {
				C.toast( 'Indiquez le code que vos clients saisiront.', 'error' );
				return true;
			}
			t.disabled = true;
			var body = JSON.parse( JSON.stringify( ce2 ) );
			body.amount = num( ce2.amount ) || 0;
			body.minimum = num( ce2.minimum ) == null ? '' : num( ce2.minimum );
			body.limit = parseInt( ce2.limit, 10 ) || 0;
			body.products = ( ce2.products || [] ).map( function ( x ) {
				return x.id;
			} );
			api( 'coupon', body ).then( function () {
				C.toast( 'Code promo enregistré.' );
				SH.cpEdit = null;
				return loadCoupons();
			} ).then( function () {
				C.render();
			} ).catch( function ( err ) {
				fail( err );
				t.disabled = false;
			} );
			return true;
		}
		if ( ( v = a( 'data-sh-cp-del' ) ) !== null ) {
			var cpid = v;
			ask( 'Supprimer le code « ' + ( t.getAttribute( 'data-name' ) || '' ) + ' » ?', 'Il ne fonctionnera plus au panier. Il reste récupérable quelques jours dans la corbeille de WooCommerce.', 'Supprimer', function () {
				api( 'coupon/' + cpid + '/delete', {} ).then( loadCoupons ).then( function () {
					C.toast( 'Code promo supprimé.' );
					if ( SH.cpEdit && String( SH.cpEdit.id ) === cpid ) {
						SH.cpEdit = null;
					}
					C.render();
				} ).catch( fail );
			} );
			return true;
		}
		// Commandes.
		if ( ( v = a( 'data-sh-ofilter' ) ) !== null ) {
			SH.ofilter = v;
			SH.opage = 1;
			SH.orders = null;
			C.render();
			return true;
		}
		if ( ( v = a( 'data-sh-opage' ) ) !== null ) {
			SH.opage = Math.max( 1, SH.opage + parseInt( v, 10 ) );
			SH.orders = null;
			C.render();
			return true;
		}
		if ( ( v = a( 'data-sh-order' ) ) !== null ) {
			openOrder( v );
			return true;
		}
		if ( t.hasAttribute( 'data-sh-order-back' ) ) {
			SH.order = null;
			C.render();
			return true;
		}
		if ( ( v = a( 'data-sh-quick' ) ) !== null ) {
			var noteQ = C.root.querySelector( '[data-sh-onote]' );
			t.disabled = true;
			updateOrder( { status: v, note: noteQ ? noteQ.value : '', notify: true } );
			return true;
		}
		if ( t.hasAttribute( 'data-sh-oupdate' ) ) {
			t.disabled = true;
			updateOrder( {
				status: C.root.querySelector( '[data-sh-ostatus]' ).value,
				note: C.root.querySelector( '[data-sh-onote]' ).value,
				notify: C.root.querySelector( '[data-sh-onotify]' ).checked,
			} );
			return true;
		}
		// Fiche produit.
		if ( ( v = a( 'data-sh-set' ) ) !== null ) {
			setDraft( v, t.getAttribute( 'data-v' ) );
			t.parentNode.querySelectorAll( '.tbs-cardopt' ).forEach( function ( b ) {
				b.classList.toggle( 'is-on', b === t );
				b.setAttribute( 'aria-pressed', b === t ? 'true' : 'false' );
			} );
			return true;
		}
		if ( ( v = a( 'data-sh-device' ) ) !== null ) {
			SH.device = v;
			var pp = C.root.querySelector( '.tbs-pp' );
			if ( pp ) {
				pp.className = 'tbs-pp is-' + v;
				fitFrame();
			}
			C.root.querySelectorAll( '[data-sh-device]' ).forEach( function ( b ) {
				var on = b.getAttribute( 'data-sh-device' ) === v;
				b.classList.toggle( 'is-on', on );
				b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			} );
			return true;
		}
		if ( t.hasAttribute( 'data-sh-reas-add' ) ) {
			SH.draft.product.reassurance.push( { icon: 'star', title: '', text: '' } );
			keepFrame( C.render );
			return true;
		}
		if ( ( v = a( 'data-sh-reas-del' ) ) !== null ) {
			SH.draft.product.reassurance.splice( parseInt( v, 10 ), 1 );
			schedulePreview();
			keepFrame( C.render );
			return true;
		}
		if ( t.hasAttribute( 'data-sh-set-reset' ) ) {
			SH.draft = JSON.parse( JSON.stringify( SH.settings.settings ) );
			schedulePreview();
			keepFrame( C.render );
			return true;
		}
		if ( t.hasAttribute( 'data-sh-set-save' ) ) {
			t.disabled = true;
			api( 'settings', { settings: SH.draft } ).then( function ( s ) {
				SH.settings = s;
				SH.draft = JSON.parse( JSON.stringify( s.settings ) );
				C.toast( 'Fiche produit enregistrée : tous vos produits en profitent.' );
				keepFrame( C.render );
			} ).catch( function ( err ) {
				fail( err );
				t.disabled = false;
			} );
			return true;
		}
		// Réglages : zones de livraison.
		var zv;
		if ( t.hasAttribute( 'data-zone-add' ) ) {
			SH.settings.zones.zones.push( { id: 0, name: 'Nouvelle zone', countries: [], other: 0, flat: '', free: 0, pickup: false } );
			C.render();
			return true;
		}
		if ( ( zv = t.getAttribute( 'data-zone-del' ) ) ) {
			SH.settings.zones.zones.splice( +zv, 1 );
			C.render();
			return true;
		}
		if ( ( zv = t.getAttribute( 'data-zone-rm' ) ) ) {
			var zr = zv.split( ':' );
			var zc = SH.settings.zones.zones[ +zr[ 0 ] ];
			zc.countries = zc.countries.filter( function ( c ) { return c !== zr[ 1 ]; } );
			C.render();
			return true;
		}
		if ( ( zv = t.getAttribute( 'data-zone-eu' ) ) ) {
			var ze = SH.settings.zones.zones[ +zv ];
			( SH.settings.eu || [] ).forEach( function ( c ) {
				if ( ze.countries.indexOf( c ) === -1 ) {
					ze.countries.push( c );
				}
			} );
			C.render();
			return true;
		}
		// Réglages : livraison et paiement.
		if ( t.hasAttribute( 'data-sh-ship-save' ) ) {
			var st = SH.settings;
			var pay = { bacs: st.bacs, cod: st.cod };
			t.disabled = true;
			api( 'settings', { settings: st.settings, shipping: st.shipping, zones: st.zones, payments: pay, bank: st.bank } ).then( function ( s ) {
				SH.settings = s;
				reloadOverview();
				C.toast( 'Livraison et paiement enregistrés.' );
				C.render();
			} ).catch( function ( err ) {
				fail( err );
				t.disabled = false;
			} );
			return true;
		}
		return false;
	};

	X.change = function ( t ) {
		var v;
		if ( SH.cpEdit && ( v = t.getAttribute( 'data-sh-cpb' ) ) ) {
			SH.cpEdit[ v ] = t.checked;
			softRender();
			return true;
		}
		if ( ( v = t.getAttribute( 'data-shop-opt' ) ) ) {
			shopPlan()[ v ] = t.checked;
			C.render();
			return true;
		}
		if ( t.hasAttribute( 'data-shop-cardon' ) ) {
			shopPlan().card = t.checked ? 'woopayments' : 'none';
			C.render();
			return true;
		}
		if ( t.hasAttribute( 'data-sh-cat' ) ) {
			SH.cat = t.value;
			SH.page = 1;
			SH.list = null;
			C.render();
			return true;
		}
		var E = SH.edit;
		if ( E && t.hasAttribute( 'data-sh-variants' ) ) {
			E.variants = t.checked;
			if ( E.variants && ! E.d.options.length ) {
				E.d.options = [ { name: '', values: [] } ];
			}
			C.render();
			return true;
		}
		if ( E && ( v = t.getAttribute( 'data-sh-pf-bool' ) ) ) {
			E.d[ v ] = t.checked;
			C.render();
			return true;
		}
		if ( E && ( v = t.getAttribute( 'data-sh-catpick' ) ) ) {
			var id = parseInt( v, 10 );
			E.d.categories = E.d.categories.filter( function ( c ) {
				return c !== id;
			} );
			if ( t.checked ) {
				E.d.categories.push( id );
			}
			return true;
		}
		if ( E && ( v = t.getAttribute( 'data-sh-pf' ) ) && ( v === 'sale' || v === 'regular' ) ) {
			softRender(); // Réduction affichée et placeholders des versions.
			return true;
		}
		if ( E && t.hasAttribute( 'data-sh-val-add' ) ) {
			addValues( t );
			return true;
		}
		if ( ( v = t.getAttribute( 'data-sh-setb' ) ) ) {
			setDraft( v, t.checked );
			var row = t.closest( '.tb-option' );
			if ( row ) {
				row.classList.toggle( 'is-on', t.checked );
			}
			return true;
		}
		if ( ( v = t.getAttribute( 'data-sh-setn' ) ) ) {
			setDraft( v, parseInt( t.value, 10 ) || 0 );
			return true;
		}
		if ( t.matches( 'select[data-sh-sett]' ) ) {
			setDraft( t.getAttribute( 'data-sh-sett' ), t.value );
			return true;
		}
		if ( t.matches( 'select[data-sh-reas]' ) ) {
			SH.draft.product.reassurance[ +t.getAttribute( 'data-sh-reas' ) ][ t.getAttribute( 'data-k' ) ] = t.value;
			schedulePreview();
			softRender(); // Aperçu de l'icône choisie.
			return true;
		}
		if ( t.hasAttribute( 'data-zone-pickup' ) ) {
			SH.settings.zones.zones[ +t.getAttribute( 'data-zone-pickup' ) ].pickup = t.checked;
			t.closest( '.tb-option' ).classList.toggle( 'is-on', t.checked );
			return true;
		}
		if ( t.hasAttribute( 'data-world-on' ) ) {
			SH.settings.zones.world.on = t.checked;
			C.render();
			return true;
		}
		if ( t.hasAttribute( 'data-zone-country' ) ) {
			var names = SH.settings.countries || {};
			var typed = t.value.trim().toLowerCase();
			var code = Object.keys( names ).filter( function ( c ) { return names[ c ].toLowerCase() === typed || c.toLowerCase() === typed; } )[ 0 ];
			if ( code ) {
				var zz = SH.settings.zones.zones[ +t.getAttribute( 'data-zone-country' ) ];
				if ( zz.countries.indexOf( code ) === -1 ) {
					zz.countries.push( code );
				}
				C.render();
			}
			return true;
		}
		if ( ( v = t.getAttribute( 'data-sh-shipb' ) ) ) {
			SH.settings.shipping[ v ] = t.checked;
			if ( 'eu' === v || 'world' === v ) {
				C.render();
			} else {
				t.closest( '.tb-option' ).classList.toggle( 'is-on', t.checked );
			}
			return true;
		}
		if ( ( v = t.getAttribute( 'data-sh-pay' ) ) ) {
			SH.settings[ v ] = t.checked;
			C.render();
			return true;
		}
		return false;
	};

	var searchTimer = 0;

	var cpTimer = 0;

	function cpSearch( q ) {
		var out = C.root.querySelector( '#tbs-cp-presults' );
		if ( ! out ) {
			return;
		}
		if ( q.trim().length < 2 ) {
			out.innerHTML = '';
			return;
		}
		api( 'products?' + qs( { q: q.trim(), page: 1 } ) ).then( function ( r ) {
			var box = C.root.querySelector( '#tbs-cp-presults' );
			if ( ! box || ! SH.cpEdit ) {
				return;
			}
			var taken = SH.cpEdit.products.map( function ( x ) {
				return x.id;
			} );
			var items = ( r.items || [] ).filter( function ( p ) {
				return taken.indexOf( p.id ) === -1;
			} ).slice( 0, 8 );
			box.innerHTML = items.length ? items.map( function ( p ) {
				return '<button type="button" class="tbs-cp-presult" data-sh-cp-padd="' + p.id + '" data-name="' + e( p.name ) + '">' + ( p.thumb ? '<img src="' + e( p.thumb ) + '" alt="">' : '<span class="tbs-ph">' + si( 'image' ) + '</span>' ) + '<span><b>' + e( p.name ) + '</b><small>' + e( p.price ) + '</small></span>' + si( 'plus' ) + '</button>';
			} ).join( '' ) : '<p class="tbs-muted">Aucun produit ne correspond.</p>';
		} ).catch( fail );
	}

	X.input = function ( t ) {
		var v;
		var E = SH.edit;
		if ( SH.cpEdit && t.hasAttribute( 'data-sh-cp-psearch' ) ) {
			clearTimeout( cpTimer );
			var q = t.value;
			cpTimer = setTimeout( function () {
				cpSearch( q );
			}, 220 );
			return;
		}
		if ( SH.cpEdit && ( v = t.getAttribute( 'data-sh-cp' ) ) ) {
			SH.cpEdit[ v ] = 'code' === v ? t.value.toUpperCase().replace( /\s+/g, '' ) : t.value;
			if ( 'code' === v && t.value !== SH.cpEdit.code ) {
				var pos = t.selectionStart;
				t.value = SH.cpEdit.code;
				t.setSelectionRange( pos, pos );
			}
			return;
		}
		if ( E && ( v = t.getAttribute( 'data-sh-rt' ) ) ) {
			E.d[ v ] = t.innerHTML;
			t.classList.toggle( 'is-empty', ! t.textContent.trim() && ! t.querySelector( 'li' ) );
			return;
		}
		if ( E && ( v = t.getAttribute( 'data-sh-pf' ) ) ) {
			E.d[ v ] = t.value;
			if ( v === 'name' ) {
				var h = C.root.querySelector( '.tbs-ed-title' );
				if ( h ) {
					h.textContent = t.value || ( E.d.id ? 'Produit' : 'Nouveau produit' );
				}
			}
			return;
		}
		if ( E && ( v = t.getAttribute( 'data-sh-opt-name' ) ) !== null ) {
			E.d.options[ +v ].name = t.value;
			return;
		}
		if ( E && ( v = t.getAttribute( 'data-sh-v' ) ) !== null ) {
			E.vmap[ v ] = E.vmap[ v ] || {};
			E.vmap[ v ][ t.getAttribute( 'data-k' ) ] = t.value;
			return;
		}
		if ( SH.catEdit && ( v = t.getAttribute( 'data-sh-ce' ) ) ) {
			SH.catEdit[ v ] = t.value;
			return;
		}
		if ( t.hasAttribute( 'data-sh-search' ) || t.hasAttribute( 'data-sh-osearch' ) ) {
			var orders = t.hasAttribute( 'data-sh-osearch' );
			clearTimeout( searchTimer );
			searchTimer = setTimeout( function () {
				if ( orders ) {
					SH.oq = t.value;
					SH.opage = 1;
					SH.orders = null;
				} else {
					SH.q = t.value;
					SH.page = 1;
					SH.list = null;
				}
				C.render();
				var f = C.root.querySelector( orders ? '[data-sh-osearch]' : '[data-sh-search]' );
				if ( f ) {
					f.focus();
					f.setSelectionRange( f.value.length, f.value.length );
				}
			}, 350 );
			return;
		}
		if ( t.matches( 'input[data-sh-sett], textarea[data-sh-sett]' ) ) {
			setPath( SH.draft, t.getAttribute( 'data-sh-sett' ), t.value );
			schedulePreview();
			return;
		}
		if ( t.matches( 'input[data-sh-reas]' ) ) {
			SH.draft.product.reassurance[ +t.getAttribute( 'data-sh-reas' ) ][ t.getAttribute( 'data-k' ) ] = t.value;
			schedulePreview();
			return;
		}
		if ( ( v = t.getAttribute( 'data-sh-ship' ) ) ) {
			SH.settings.shipping[ v ] = t.value;
			return;
		}
		if ( ( v = t.getAttribute( 'data-zone-f' ) ) ) {
			var zf = v.split( ':' );
			SH.settings.zones.zones[ +zf[ 0 ] ][ zf[ 1 ] ] = t.value;
			return;
		}
		if ( t.hasAttribute( 'data-world-flat' ) ) {
			SH.settings.zones.world.flat = t.value;
			return;
		}
		if ( ( v = t.getAttribute( 'data-sh-bank' ) ) ) {
			SH.settings.bank = SH.settings.bank || {};
			SH.settings.bank[ v ] = t.value;
		}
	};

	/** Valeurs d'une option : « S, M, L » puis Entrée (ou en quittant le champ). */
	function addValues( t ) {
		var E = SH.edit;
		var i = +t.getAttribute( 'data-sh-val-add' );
		var vals = t.value.split( /[,;]/ ).map( function ( x ) {
			return x.trim();
		} ).filter( Boolean );
		if ( ! vals.length ) {
			return;
		}
		vals.forEach( function ( val ) {
			if ( E.d.options[ i ].values.indexOf( val ) === -1 ) {
				E.d.options[ i ].values.push( val );
			}
		} );
		t.value = '';
		softRender();
		var f = mouseDown ? null : C.root.querySelector( '[data-sh-val-add="' + i + '"]' );
		if ( f ) {
			f.focus();
		}
	}

	/* ------------------------------------------------------------------ *
	 * Branchement sur l'interface Tabula
	 * ------------------------------------------------------------------ */

	X.homeTab = 'boutique';
	X.hideHome = true;
	X.introTitle = 'Créons votre boutique.';
	X.introText = 'Cinq questions, puis Tabula installe Astra, Elementor et WooCommerce, crée votre boutique (pages, panier, paiement, livraison) et votre charte graphique. Tout reste modifiable ensuite.';
	X.pageOrder = [ 'accueil', 'a-propos', 'contact', 'faq', 'blog', 'livraison', 'cgv', 'mentions', 'confidentialite' ];
	X.pageHints = {
		accueil: 'La vitrine : nouveautés, catégories, avis, réassurance.',
		boutique: 'Tous vos produits, avec filtres, tri et « voir plus ».',
		livraison: 'Délais, frais, retours : rassure avant l’achat.',
		faq: 'Les questions qu’on se pose avant d’acheter.',
		cgv: 'Obligatoires pour vendre en ligne (modèle à compléter).',
	};
	X.shop = {
		menageNote: function ( st ) {
			return st.shop && st.shop.active ? 'WooCommerce est déjà actif.' : 'WooCommerce sera installé et réglé pour votre pays (pages panier, commande et compte client comprises).';
		},
	};
	X.tabs = [
		{ id: 'boutique', label: 'Boutique', pos: 0, render: tabShop },
		{ id: 'produits', label: 'Produits', pos: 1, render: tabProducts },
		{ id: 'commandes', label: 'Commandes', pos: 2, render: tabOrders },
	];
	X.steps = [ { id: 'boutique', label: 'Votre boutique', after: 'site', render: stepShop } ];
	X.settingsTop = settingsTop;
	X.appearance = tabFiche;
	X.doneActions = function () {
		var card = shopPlan().card;
		var activate = 'woopayments' === card ? 'admin.php?page=wc-admin&path=/payments/connect' : ( 'stripe' === card ? 'admin.php?page=wc-settings&tab=checkout&section=stripe' : '' );
		return '<button type="button" class="tb-btn tb-btn-ghost" data-sh-done-new>' + si( 'plus' ) + 'Ajouter mes produits</button>' +
			( activate ? '<a class="tb-btn tb-btn-ghost" href="' + e( C.T.admin + activate ) + '">' + si( 'card' ) + 'Activer le paiement par carte</a>' : '' );
	};
	/** Aperçu « ordinateur » : la fiche est rendue à 1280 px puis réduite à la largeur du cadre. */
	function fitFrame() {
		var pp = C && C.root.querySelector( '.tbs-pp' );
		if ( pp ) {
			pp.style.setProperty( '--tbs-scale', String( Math.min( 1, pp.clientWidth / 1280 ) ) );
		}
	}

	X.init = function ( ctx ) {
		C = ctx;
		new MutationObserver( fitFrame ).observe( ctx.root, { childList: true, subtree: true } );
		window.addEventListener( 'resize', fitFrame );
		// Entrée dans les valeurs d'une option ; Échap ferme la confirmation.
		ctx.root.addEventListener( 'keydown', function ( ev ) {
			if ( ev.key === 'Enter' && ev.target.hasAttribute( 'data-sh-val-add' ) ) {
				ev.preventDefault();
				addValues( ev.target );
			} else if ( ev.key === 'Escape' && SH.confirm ) {
				SH.confirm = null;
				C.render();
			}
		} );
		// Menu déroulant du pays.
		ctx.root.addEventListener( 'click', function ( ev ) {
			var t = ev.target.closest && ev.target.closest( '[data-cc-toggle], [data-cc-pick]' );
			if ( ! t ) {
				return;
			}
			var cc = t.closest( '.tbs-cc' );
			if ( t.hasAttribute( 'data-cc-toggle' ) ) {
				if ( cc.classList.contains( 'is-open' ) ) {
					ccClose( cc );
				} else {
					ccOpen( cc );
				}
				return;
			}
			ccClose( cc, true );
			setCountry( t.getAttribute( 'data-cc-pick' ) );
		} );
		document.addEventListener( 'mousedown', function ( ev ) {
			var cc = ctx.root.querySelector( '.tbs-cc.is-open' );
			if ( cc && ! cc.contains( ev.target ) ) {
				ccClose( cc );
			}
		} );
		ctx.root.addEventListener( 'input', function ( ev ) {
			if ( ev.target.hasAttribute( 'data-cc-q' ) ) {
				ccFilter( ev.target.closest( '.tbs-cc' ) );
			}
		} );
		ctx.root.addEventListener( 'keydown', function ( ev ) {
			var cc = ev.target.closest && ev.target.closest( '.tbs-cc' );
			if ( ! cc ) {
				return;
			}
			if ( ev.target.hasAttribute( 'data-cc-toggle' ) && [ 'ArrowDown', 'ArrowUp' ].indexOf( ev.key ) !== -1 ) {
				ev.preventDefault();
				ccOpen( cc );
				return;
			}
			if ( ! ev.target.hasAttribute( 'data-cc-q' ) ) {
				return;
			}
			var vis = ccVisible( cc );
			var cur = cc.querySelector( '.tbs-cc-opt.is-active' );
			var i = vis.indexOf( cur );
			if ( ev.key === 'ArrowDown' || ev.key === 'ArrowUp' ) {
				ev.preventDefault();
				i = ev.key === 'ArrowDown' ? Math.min( vis.length - 1, i + 1 ) : Math.max( 0, i - 1 );
				ccActive( cc, vis[ i ] );
			} else if ( ev.key === 'Enter' ) {
				ev.preventDefault();
				if ( cur ) {
					ccClose( cc, true );
					setCountry( cur.getAttribute( 'data-cc-pick' ) );
				}
			} else if ( ev.key === 'Escape' ) {
				ev.stopPropagation();
				ccClose( cc, true );
			} else if ( ev.key === 'Tab' ) {
				ccClose( cc );
			}
		} );
		// Lien direct : admin.php?page=tabula#produits, #commandes…
		var hash = ( window.location.hash || '' ).replace( '#', '' );
		if ( [ 'boutique', 'produits', 'commandes', 'apparence', 'pages', 'reglages', 'fiche', 'style', 'bibliotheque', 'livraison', 'identite' ].indexOf( hash ) !== -1 ) {
			ctx.openTab( hash );
		}
		if ( hash === 'codes-promo' ) {
			ctx.S.tab = 'produits';
			SH.view = 'coupons';
		}
		if ( hash === 'nouveau-produit' ) {
			ctx.S.tab = 'produits';
			loadCats().then( function () {
				openEditor( 0 );
			} ).catch( function () {} );
		}
	};
}() );
