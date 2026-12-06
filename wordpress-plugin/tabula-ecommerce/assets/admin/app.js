/**
 * Tabula — interface d'administration (assistant + tableau de bord).
 * JavaScript natif, sans dépendance.
 */
( function () {
	'use strict';

	var T = window.TABULA || {};
	// Extensions de l'interface (Tabula Ecommerce : onglets et étape de la boutique, assets/admin/shop.js).
	var EXT = window.TABULA_EXT || {};
	EXT.tabs = EXT.tabs || [];
	EXT.steps = EXT.steps || [];
	var root = document.getElementById( 'tabula-app' );
	if ( ! root ) {
		return;
	}

	/* ------------------------------------------------------------------ *
	 * Utilitaires
	 * ------------------------------------------------------------------ */

	function api( path, opts ) {
		opts = opts || {};
		return fetch( T.rest + path, {
			method: opts.method || 'GET',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': T.nonce, 'Content-Type': 'application/json' },
			body: opts.body ? JSON.stringify( opts.body ) : undefined,
		} ).then( function ( r ) {
			return r.json().catch( function () {
				return {};
			} ).then( function ( json ) {
				if ( ! r.ok ) {
					var err = new Error( ( json && json.message ) || 'Erreur ' + r.status );
					err.data = json;
					throw err;
				}
				return json;
			} );
		} );
	}

	function esc( s ) {
		return String( s == null ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	function clone( o ) {
		return JSON.parse( JSON.stringify( o ) );
	}

	function icon( name ) {
		var paths = {
			check: '<path d="M20 6 9 17l-5-5"/>',
			plus: '<path d="M12 5v14M5 12h14"/>',
			arrow: '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
			back: '<path d="M19 12H5"/><path d="m12 19-7-7 7-7"/>',
			external: '<path d="M7 17 17 7"/><path d="M7 7h10v10"/>',
			x: '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
			sun: '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
			moon: '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>',
			edit: '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
			eye: '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
			grid: '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
			mail: '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
			alert: '<path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>',
			spark: '<path d="M12 3v4M12 17v4M3 12h4M17 12h4"/>',
			image: '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/>',
			desktop: '<rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/>',
			mobile: '<rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M11 18h2"/>',
			expand: '<path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/>',
			shrink: '<path d="M4 14h6v6M20 10h-6V4M14 10l7-7M3 21l7-7"/>',
			contrast: '<circle cx="12" cy="12" r="9"/><path d="M12 21a9 9 0 0 0 0-18v18z" fill="currentColor"/>',
		};
		return '<svg class="tb-i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + ( paths[ name ] || '' ) + '</svg>';
	}

	function luminance( hex ) {
		hex = hex.replace( '#', '' );
		var rgb = [ 0, 2, 4 ].map( function ( i ) {
			var c = parseInt( hex.substr( i, 2 ), 16 ) / 255;
			return c <= 0.03928 ? c / 12.92 : Math.pow( ( c + 0.055 ) / 1.055, 2.4 );
		} );
		return 0.2126 * rgb[ 0 ] + 0.7152 * rgb[ 1 ] + 0.0722 * rgb[ 2 ];
	}
	function hexRgb( h ) {
		h = String( h || '#000000' ).replace( '#', '' );
		return [ 0, 2, 4 ].map( function ( i ) {
			return parseInt( h.substr( i, 2 ), 16 ) || 0;
		} );
	}
	function mix( a, b, t ) {
		var pa = hexRgb( a );
		var pb = hexRgb( b );
		return '#' + [ 0, 1, 2 ].map( function ( i ) {
			return ( '0' + Math.round( pa[ i ] + ( pb[ i ] - pa[ i ] ) * t ).toString( 16 ) ).slice( -2 );
		} ).join( '' ).toUpperCase();
	}
	function rgba( h, a ) {
		return 'rgba(' + hexRgb( h ).join( ', ' ) + ', ' + a + ')';
	}
	function contrast( a, b ) {
		var la = luminance( a );
		var lb = luminance( b );
		return ( Math.max( la, lb ) + 0.05 ) / ( Math.min( la, lb ) + 0.05 );
	}
	function paletteOf( style ) {
		return ( S.status.palettes || [] ).filter( function ( p ) {
			return p.id === style.palette;
		} )[ 0 ];
	}
	/** Contraste perçu APCA (Lc) d'un texte sur un fond, comme Tabula_Presets::apca(). */
	function apca( text, bg ) {
		function y( hex ) {
			var c = hexRgb( hex ).map( function ( v ) {
				return Math.pow( v / 255, 2.4 );
			} );
			var v = 0.2126729 * c[ 0 ] + 0.7151522 * c[ 1 ] + 0.072175 * c[ 2 ];
			return v > 0.022 ? v : v + Math.pow( 0.022 - v, 1.414 );
		}
		var t = y( text );
		var b = y( bg );
		var c;
		if ( b > t ) {
			c = ( Math.pow( b, 0.56 ) - Math.pow( t, 0.57 ) ) * 1.14;
			return c < 0.1 ? 0 : ( c - 0.027 ) * 100;
		}
		c = ( Math.pow( b, 0.65 ) - Math.pow( t, 0.62 ) ) * 1.14;
		return c > -0.1 ? 0 : ( c + 0.027 ) * 100;
	}
	/** Texte des boutons : blanc ou encre, celui qui contraste le mieux (APCA). */
	function inkFor( hex, ink ) {
		return Math.abs( apca( '#FFFFFF', hex ) ) >= Math.abs( apca( ink, hex ) ) ? '#FFFFFF' : ink;
	}
	/** OKLCH ↔ sRGB, comme côté serveur. */
	function oklch( hex ) {
		var c = hexRgb( hex ).map( function ( v ) {
			v /= 255;
			return v <= 0.04045 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 );
		} );
		var l = Math.cbrt( 0.4122214708 * c[ 0 ] + 0.5363325363 * c[ 1 ] + 0.0514459929 * c[ 2 ] );
		var m = Math.cbrt( 0.2119034982 * c[ 0 ] + 0.6806995451 * c[ 1 ] + 0.1073969566 * c[ 2 ] );
		var s = Math.cbrt( 0.0883024619 * c[ 0 ] + 0.2817188376 * c[ 1 ] + 0.6299787005 * c[ 2 ] );
		var a = 1.9779984951 * l - 2.428592205 * m + 0.4505937099 * s;
		var b = 0.0259040371 * l + 0.7827717662 * m - 0.808675766 * s;
		return [ 0.2104542553 * l + 0.793617785 * m - 0.0040720468 * s, Math.hypot( a, b ), ( Math.atan2( b, a ) * 180 / Math.PI + 360 ) % 360 ];
	}
	function fromOklch( L, C, H ) {
		var a = C * Math.cos( H * Math.PI / 180 );
		var b = C * Math.sin( H * Math.PI / 180 );
		var l = Math.pow( L + 0.3963377774 * a + 0.2158037573 * b, 3 );
		var m = Math.pow( L - 0.1055613458 * a - 0.0638541728 * b, 3 );
		var s = Math.pow( L - 0.0894841775 * a - 1.291485548 * b, 3 );
		return [ 4.0767416621 * l - 3.3077115913 * m + 0.2309699292 * s, -1.2684380046 * l + 2.6097574011 * m - 0.3413193965 * s, -0.0041960863 * l - 0.7034186147 * m + 1.707614701 * s ].map( function ( v ) {
			return 255 * ( v <= 0.0031308 ? 12.92 * v : 1.055 * Math.pow( Math.max( v, 0 ), 1 / 2.4 ) - 0.055 );
		} );
	}
	/** Marque trop sombre pour un fond sombre : même teinte, éclaircie (blanc cassé si neutre). */
	function lift( hex ) {
		var o = oklch( hex );
		if ( o[ 1 ] < 0.02 ) {
			return mix( hex, '#FFFFFF', 0.9 );
		}
		var c = Math.min( 0.16, o[ 1 ] * 1.35 );
		var rgb = fromOklch( 0.76, c, o[ 2 ] );
		while ( c > 0 && ( Math.min.apply( null, rgb ) < -0.5 || Math.max.apply( null, rgb ) > 255.5 ) ) {
			c -= 0.002;
			rgb = fromOklch( 0.76, Math.max( c, 0 ), o[ 2 ] );
		}
		return '#' + rgb.map( function ( v ) {
			return ( '0' + Math.max( 0, Math.min( 255, Math.round( v ) ) ).toString( 16 ) ).slice( -2 );
		} ).join( '' ).toUpperCase();
	}
	/** Couleurs d'un style (palette proposée ou personnalisée), comme côté serveur (Tabula_Presets::colors). */
	function colorsFor( style ) {
		var p = paletteOf( style );
		if ( p ) {
			return p[ 'sombre' === style.mode ? 'sombre' : 'clair' ];
		}
		var n = { paper: '#FAFAF9', ink: '#0D0D0F', night: '#0B0B0D' };
		var a = style.accent || '#B8F03C';
		var a2 = style.accent2 || mix( a, '#FFFFFF', 0.3 );
		var c;
		var dink;
		if ( 'sombre' === style.mode ) {
			var bg = mix( n.night, a, 0.035 );
			if ( contrast( a, bg ) < 2.2 ) {
				a = lift( a );
				a2 = mix( a2, '#FFFFFF', 0.55 );
			}
			var ink = mix( n.paper, '#FFFFFF', 0.4 );
			var con = mix( a, bg, 0.86 );
			c = { 'tb-bg': bg, 'tb-surface': mix( bg, '#FFFFFF', 0.035 ), 'tb-card': mix( bg, '#FFFFFF', 0.055 ), 'tb-line': 'rgba(255, 255, 255, 0.1)', 'tb-ink': ink, 'tb-contrast': con, 'tb-contrast-2': mix( con, a2, 0.1 ), 'tb-contrast-card': mix( con, '#FFFFFF', 0.07 ), 'tb-on-contrast': ink };
			dink = n.night;
		} else {
			var con2 = mix( n.night, a, 0.07 );
			c = { 'tb-bg': '#FFFFFF', 'tb-surface': '#F5F5F4', 'tb-card': '#FFFFFF', 'tb-line': rgba( n.ink, 0.09 ), 'tb-ink': n.ink, 'tb-contrast': con2, 'tb-contrast-2': mix( con2, a2, 0.12 ), 'tb-contrast-card': mix( con2, '#FFFFFF', 0.07 ), 'tb-on-contrast': mix( n.paper, '#FFFFFF', 0.5 ) };
			dink = n.ink;
		}
		c[ 'tb-accent' ] = a;
		c[ 'tb-accent-2' ] = a2;
		c[ 'tb-accent-ink' ] = inkFor( a, dink );
		c[ 'tb-accent-dark' ] = contrast( a, c[ 'tb-contrast' ] ) >= 2.4 ? a : lift( a );
		c[ 'tb-accent-dark-ink' ] = inkFor( c[ 'tb-accent-dark' ], n.night );
		return c;
	}

	function typoOf( style ) {
		return ( S.status.typographies || [] ).filter( function ( t ) {
			return t.id === style.typo;
		} )[ 0 ] || ( S.status.typographies || [] )[ 0 ];
	}

	/** Variables CSS de l'aperçu (couleurs, typographie, arrondis). */
	function mockVars( style ) {
		var c = colorsFor( style );
		var r = radiusPx( style.radius );
		var t = typoOf( style );
		var v = {
			bg: c[ 'tb-bg' ], ink: c[ 'tb-ink' ], card: c[ 'tb-card' ], surface: c[ 'tb-surface' ], line: c[ 'tb-line' ],
			acc: c[ 'tb-accent' ], 'acc-ink': c[ 'tb-accent-ink' ], 'acc-dark': c[ 'tb-accent-dark' ] || c[ 'tb-accent' ], 'acc-dark-ink': c[ 'tb-accent-dark-ink' ] || c[ 'tb-accent-ink' ],
			con: c[ 'tb-contrast' ], con2: c[ 'tb-contrast-2' ] || c[ 'tb-contrast' ], 'on-con': c[ 'tb-on-contrast' ],
			rb: r.btn + 'px', rc: r.card + 'px', ri: r.img + 'px',
		};
		if ( t ) {
			v[ 'font-h' ] = '"' + t.fonts[ 'tb-font-heading' ] + '", sans-serif';
			v[ 'font-l' ] = '"' + t.fonts[ 'tb-font-label' ] + '", sans-serif';
			v.hw = t.tokens.h_weight;
			v.hls = t.tokens.h_ls_xl + 'em';
			v.hcase = t.tokens.h_case;
		}
		return v;
	}

	function toast( msg, kind ) {
		var el = document.createElement( 'div' );
		el.className = 'tb-toast' + ( kind ? ' is-' + kind : '' );
		el.textContent = msg;
		document.body.appendChild( el );
		setTimeout( function () {
			el.classList.add( 'is-in' );
		}, 10 );
		setTimeout( function () {
			el.classList.remove( 'is-in' );
			setTimeout( function () {
				el.remove();
			}, 300 );
		}, 3200 );
	}

	/* ------------------------------------------------------------------ *
	 * État
	 * ------------------------------------------------------------------ */

	var S = {
		status: null,
		view: 'loading',
		step: 0,
		plan: null,
		tab: EXT.homeTab || 'accueil',
		steps: [],
		results: {},
		running: false,
		pageFilter: '',
		libCat: '',
		sub: {}, // Sous-onglet affiché, par onglet (apparence, pages, réglages).
		library: null,
		draftStyle: null,
		confirm: null,
		identity: null,
		errors: {},
	};

	var HDR_LABEL = { transparent: 'En-tête transparent', plein: 'En-tête plein' };

	var PAGE_ORDER = EXT.pageOrder || [ 'accueil', 'a-propos', 'services', 'projets', 'tarifs', 'contact', 'mentions', 'confidentialite' ];
	var PAGE_HINT = {
		accueil: 'La page d’entrée du site.',
		'a-propos': 'Votre histoire, votre équipe.',
		services: 'Ce que vous proposez.',
		projets: 'Optionnelle : vos réalisations.',
		tarifs: 'Optionnelle : vos prix.',
		contact: 'Formulaire et coordonnées.',
		mentions: 'Obligatoire en France.',
		confidentialite: 'Recommandée (RGPD).',
	};
	Object.keys( EXT.pageHints || {} ).forEach( function ( k ) {
		PAGE_HINT[ k ] = EXT.pageHints[ k ];
	} );

	function load() {
		return api( 'status' ).then( function ( st ) {
			S.status = st;
			initPlan();
			// Remise à zéro cochée par défaut au premier lancement (décochable).
			S.plan.reset = ! st.setupDone;
			S.draftStyle = clone( st.style );
			S.identity = clone( st.identity || {} );
			S.errors = {};
			if ( ! S.view || S.view === 'loading' ) {
				S.view = st.setupDone ? 'dashboard' : 'wizard';
			}
			render();
		} ).catch( function ( e ) {
			root.innerHTML = '<div class="tb-shell"><div class="tb-card tb-error">' + icon( 'alert' ) + '<p>' + esc( e.message ) + '</p></div></div>';
		} );
	}

	/** Plan de l'assistant à partir de l'état du site (logo déjà choisi compris). */
	function initPlan() {
		var st = S.status;
		S.plan = clone( st.plan );
		S.plan.style = clone( st.style );
		var base = ( st.sets || [] ).filter( function ( x ) {
			return x.id === S.plan.layout;
		} )[ 0 ];
		if ( ! st.setupDone && base && base.style ) {
			Object.keys( base.style ).forEach( function ( k ) {
				S.plan.style[ k ] = base.style[ k ];
			} );
		}
		var id = st.identity || {};
		if ( S.plan.site.logo && S.plan.site.logo === id.logo ) {
			S.plan.site.logoUrl = id.logoUrl;
			S.plan.site.logoProfile = id.logoProfile;
		}
	}

	/** Site neuf : uniquement les contenus d'exemple de WordPress. */
	function isFreshSite( st ) {
		var c = st.resetCounts || {};
		return ( c.pages || 0 ) <= 2 && ( c.posts || 0 ) <= 1 && ( c.media || 0 ) === 0;
	}

	/* ------------------------------------------------------------------ *
	 * Rendu général
	 * ------------------------------------------------------------------ */

	function render() {
		var html = '';
		if ( S.view === 'wizard' ) {
			html = renderWizard();
		} else if ( S.view === 'run' ) {
			html = renderRun();
		} else if ( S.view === 'done' ) {
			html = renderDone();
		} else {
			html = renderDashboard();
		}
		var live = liveStep();
		var shell = '<div class="tb-shell' + ( live ? ' is-build' : '' ) + '">' + html + '</div>';
		if ( live && PV.el && root.contains( PV.el ) ) {
			// L'aperçu reste en place (pas de rechargement) : seuls les réglages sont redessinés.
			var tmp = document.createElement( 'div' );
			tmp.innerHTML = shell;
			[ '.tb-top', '#tb-live-main', '.tb-foot' ].forEach( function ( sel ) {
				var cur = root.querySelector( sel );
				var next = tmp.querySelector( sel );
				if ( cur && next ) {
					cur.replaceWith( next );
				}
			} );
			var modal = root.querySelector( '.tb-modal' );
			if ( modal ) {
				modal.remove();
			}
			if ( S.confirm ) {
				root.insertAdjacentHTML( 'beforeend', renderConfirm() );
			}
		} else {
			if ( PV.zoom ) {
				document.body.classList.remove( 'tb-live-zoomed' );
			}
			PV.el = null;
			root.innerHTML = shell + ( S.confirm ? renderConfirm() : '' );
			if ( live ) {
				mountLive();
			}
		}
		bindLive();
		if ( live ) {
			updateLive();
		}
	}

	function brand() {
		return '<div class="tb-brand"><span class="tb-logo">' +
			'<svg viewBox="0 0 28 28" fill="none"><rect x="1.5" y="1.5" width="25" height="25" rx="7" stroke="currentColor" stroke-width="2"/><path d="M8.5 9.5h11M14 9.5v10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>' +
			'</span><span class="tb-brand-name">Tabula' + ( T.edition ? ' <em>' + esc( T.edition ) + '</em>' : '' ) + '</span><span class="tb-version">' + esc( T.version ) + '</span></div>';
	}

	/* ------------------------------------------------------------------ *
	 * Aperçu miniature (style)
	 * ------------------------------------------------------------------ */

	function radiusPx( radius ) {
		return { aucun: { btn: 0, card: 0, img: 0 }, '8px': { btn: 8, card: 10, img: 12 }, rond: { btn: 999, card: 16, img: 18 } }[ radius ] || { btn: 999, card: 16, img: 18 };
	}

	function preview( style ) {
		var v = mockVars( style );
		var name = esc( ( S.plan && S.plan.site && S.plan.site.name ) || 'Votre site' );
		var css = Object.keys( v ).map( function ( k ) {
			return '--m-' + k + ':' + v[ k ];
		} ).join( ';' );
		var hdr = ' is-hdr-large' + ( 'plein' !== style.entete ? ' is-hdr-transparent' : '' );
		return '<div class="tb-mock' + hdr + '" style="' + esc( css ) + '">' +
			'<div class="tb-mock-head"><b>' + name + '</b><span class="tb-mock-nav"><i></i><i></i><i></i></span><span class="tb-mock-btn">Contact</span></div>' +
			'<div class="tb-mock-hero"><div class="tb-mock-text"><span class="tb-mock-eyebrow">Votre activité</span><strong>Votre promesse principale, claire</strong><span class="tb-mock-p"></span><span class="tb-mock-p short"></span>' +
			'<div class="tb-mock-actions"><span class="tb-mock-btn">Bouton principal</span><span class="tb-mock-btn ghost">Secondaire</span></div></div>' +
			'<div class="tb-mock-img" style="background-image:url(' + esc( T.assets ) + 'img/placeholder.png)"><span class="tb-mock-badge">★ 4,9/5</span></div></div>' +
			'<div class="tb-mock-cards"><span><i></i><b></b></span><span class="is-soft"><i></i><b></b></span><span class="is-dark"><b></b><em>Contact</em></span></div>' +
			'</div>';
	}

	function paletteField( style, prefix ) {
		var st = S.status;
		var custom = 'perso' === style.palette;
		var palettes = '<div class="tb-palettes">' + ( st.palettes || [] ).map( function ( p ) {
			var c = p[ 'sombre' === style.mode ? 'sombre' : 'clair' ];
			return '<button type="button" class="tb-palette' + ( style.palette === p.id ? ' is-on' : '' ) + '" data-palette="' + esc( p.id ) + '" data-prefix="' + prefix + '">' +
				'<span class="tb-palette-sw" style="background:' + c[ 'tb-bg' ] + '"><i style="background:linear-gradient(160deg,' + c[ 'tb-contrast' ] + ',' + ( c[ 'tb-contrast-2' ] || c[ 'tb-contrast' ] ) + ')"></i><i style="background:' + c[ 'tb-accent' ] + '"></i></span><em>' + esc( p.label ) + '</em></button>';
		} ).join( '' ) +
			'<button type="button" class="tb-palette tb-palette-custom' + ( custom ? ' is-on' : '' ) + '" data-palette="perso" data-prefix="' + prefix + '"><span class="tb-palette-sw"><i></i><i></i></span><em>Personnalisée</em></button>' +
			'</div>' +
			( custom ? '<div class="tb-custom-colors">' +
				'<label class="tb-color"><input type="color" value="' + esc( style.accent ) + '" data-color-input="' + prefix + ':accent"><span><b>Couleur de marque</b><small>Boutons et petits détails</small></span></label>' +
				'<label class="tb-color"><input type="color" value="' + esc( style.accent2 || style.accent ) + '" data-color-input="' + prefix + ':accent2"><span><b>Couleur alternative</b><small>Nuance discrète des sections sombres</small></span></label>' +
			'</div>' : '' );
		return '<div class="tb-field"><div class="tb-field-label">Couleurs <span class="tb-hint">Une couleur de marque, des neutres assortis</span></div>' + palettes + '</div>';
	}

	function modeField( style, prefix ) {
		return '<div class="tb-field"><div class="tb-field-label">Fond du site</div><div class="tb-choice-row">' +
			choice( prefix + 'mode', 'clair', style.mode === 'clair', icon( 'sun' ) + '<b>Fond clair</b><small>Fond blanc, textes foncés, quelques sections sombres</small>' ) +
			choice( prefix + 'mode', 'sombre', style.mode === 'sombre', icon( 'moon' ) + '<b>Fond sombre</b><small>Fond profond teinté de votre couleur, textes clairs</small>' ) +
			'</div></div>';
	}

	function typoField( style, prefix ) {
		var typos = '<div class="tb-typos">' + ( S.status.typographies || [] ).map( function ( t ) {
			var on = style.typo === t.id;
			return '<label class="tb-typo' + ( on ? ' is-on' : '' ) + '"><input type="radio" name="' + prefix + 'typo" value="' + esc( t.id ) + '"' + ( on ? ' checked' : '' ) + ' data-style-radio="' + prefix + 'typo">' +
				'<span class="tb-typo-sample" style="font-family:&quot;' + esc( t.fonts[ 'tb-font-heading' ] ) + '&quot;,sans-serif;font-weight:' + esc( t.tokens.h_weight ) + ';letter-spacing:' + esc( t.tokens.h_ls_l ) + 'em;text-transform:' + esc( t.tokens.h_case ) + '">Ag</span>' +
				'<span class="tb-typo-text"><b>' + esc( t.label ) + '</b><small>' + esc( t.fonts[ 'tb-font-heading' ] ) + ' · ' + esc( t.desc ) + '</small></span></label>';
		} ).join( '' ) + '</div>';
		return '<div class="tb-field"><div class="tb-field-label">Typographie <span class="tb-hint">Une police et un style par titre</span></div>' + typos + '</div>';
	}

	/** Arrondis : trois styles, montrés par une mini-carte (image, texte, bouton) plutôt que par des valeurs. */
	function radiusField( style, prefix ) {
		return '<div class="tb-field"><div class="tb-field-label">Arrondis <span class="tb-hint">Boutons, cartes et images</span></div><div class="tb-choice-row is-three tb-radii">' +
			[ [ 'aucun', 'Droit', 0, 0, 0 ], [ '8px', 'Doux', 7, 5, 4 ], [ 'rond', 'Rond', 14, 9, 99 ] ].map( function ( r ) {
				return choice( prefix + 'radius', r[ 0 ], style.radius === r[ 0 ],
					'<span class="tb-radius-sample" aria-hidden="true" style="--rc:' + r[ 2 ] + 'px;--ri:' + r[ 3 ] + 'px;--rb:' + r[ 4 ] + 'px"><i class="tb-rs-img"></i><i class="tb-rs-line"></i><i class="tb-rs-line is-short"></i><i class="tb-rs-btn"></i></span><b>' + r[ 1 ] + '</b>' );
			} ).join( '' ) + '</div></div>';
	}

	/** Tous les réglages du style (Tabula › Style). */
	function styleControls( style, prefix ) {
		return themeField( style, prefix ) + paletteField( style, prefix ) + typoField( style, prefix ) + radiusField( style, prefix ) +
			'<details class="tb-advanced"><summary>Réglages avancés : en-tête</summary>' + headerControls( style, prefix ) + '</details>';
	}

	/** Modèles de site : chacun apporte sa mise en page, son en-tête et sa typographie. */
	function setField() {
		var p = S.plan;
		return '<div class="tb-field"><div class="tb-field-label">Modèle de site <span class="tb-hint">Mise en page, en-tête et typographie de tout le site</span></div><div class="tb-layouts">' + ( S.status.sets || [] ).map( function ( l ) {
			return '<button type="button" class="tb-layout' + ( p.layout === l.id ? ' is-on' : '' ) + '" data-layout="' + esc( l.id ) + '">' + thumb( l.thumb, l.label ) + '<span class="tb-variant-label">' + esc( l.label ) + '</span><span class="tb-variant-desc">' + esc( l.desc ) + '</span></button>';
		} ).join( '' ) + '</div></div>';
	}

	/** En-tête : largeur, fond sur la première section, comportement au défilement. */
	/** En-tête : toujours en pleine largeur et toujours visible ; seul le fond se choisit. */
	function headerControls( style, prefix ) {
		var mode = style.entete === 'plein' ? 'plein' : 'transparent';
		return '<div class="tb-field"><div class="tb-field-label">Fond de l’en-tête <span class="tb-hint">Le blog et les articles gardent un en-tête plein</span></div><div class="tb-choice-row">' +
			choice( prefix + 'entete', 'transparent', mode === 'transparent', '<b>Transparent</b><small>Posé sur la première section ; texte en blanc sur une photo ou un fond sombre</small>' ) +
			choice( prefix + 'entete', 'plein', mode === 'plein', '<b>En-tête plein</b><small>Sur le fond de la page, au-dessus des sections</small>' ) +
			'</div></div>';
	}

	function choice( name, value, on, inner ) {
		return '<label class="tb-choice' + ( on ? ' is-on' : '' ) + '"><input type="radio" name="' + name + '" value="' + value + '"' + ( on ? ' checked' : '' ) + ' data-style-radio="' + name + '"><span class="tb-choice-in">' + inner + '</span><span class="tb-choice-check">' + icon( 'check' ) + '</span></label>';
	}

	/* ------------------------------------------------------------------ *
	 * Assistant
	 * ------------------------------------------------------------------ */

	var WIZ = [
		{ id: 'site', label: 'Votre entreprise' },
		{ id: 'theme', label: 'Thème' },
		{ id: 'style', label: 'Couleurs et police' },
		{ id: 'pages', label: 'Pages' },
		{ id: 'menage', label: 'Nettoyage' },
	];
	EXT.steps.forEach( function ( st ) {
		var at = WIZ.map( function ( w ) {
			return w.id;
		} ).indexOf( st.after );
		WIZ.splice( at < 0 ? WIZ.length - 1 : at + 1, 0, { id: st.id, label: st.label, ext: st } );
	} );
	// Étapes avec l'aperçu réel de la page d'accueil à droite.
	var LIVE = { theme: true, style: true };

	function renderWizard() {
		var st = S.status;
		var p = S.plan;
		var head = '<header class="tb-top">' + brand() +
			'<ol class="tb-steps">' + WIZ.map( function ( w, i ) {
				return '<li class="' + ( i === S.step ? 'is-on' : '' ) + ( i < S.step ? ' is-done' : '' ) + '"><button type="button" data-goto="' + i + '"><span>' + ( i < S.step ? icon( 'check' ) : i + 1 ) + '</span>' + w.label + '</button></li>';
			} ).join( '' ) + '</ol>' +
			( st.setupDone ? '<button type="button" class="tb-link" data-view="dashboard">Fermer ' + icon( 'x' ) + '</button>' : '<span></span>' ) +
			'</header>';

		var body = '';
		var id = WIZ[ S.step ].id;

		if ( id === 'site' ) {
			body = '<div class="tb-panel"><div class="tb-intro"><h1>' + esc( EXT.introTitle || 'Créons votre site.' ) + '</h1><p>' + esc( EXT.introText || 'Quatre questions, puis Tabula installe Astra et Elementor, crée vos pages et votre charte graphique. Tout reste modifiable ensuite dans Elementor.' ) + '</p></div>' +
				'<div class="tb-form-grid">' +
				input( 'site.name', 'Nom de votre entreprise', p.site.name, 'Ex. Maison Brune', 'text', false, S.errors[ 'site.name' ] ) +
				input( 'site.tagline', 'Activité en quelques mots', p.site.tagline, 'Ex. Paysagiste à Bordeaux' ) +
				input( 'site.email', 'E-mail de contact', p.site.email, 'bonjour@exemple.fr', 'email' ) +
				input( 'site.phone', 'Téléphone', p.site.phone, '04 00 00 00 00' ) +
				input( 'site.address', 'Adresse', p.site.address, '12 rue Exemple, 69002 Lyon', 'text', true ) +
				logoField( 'plan' ) +
				'</div><p class="tb-note">Ces informations alimentent l’en-tête, le pied de page, les sections Contact et le formulaire WPForms (les messages arrivent sur cet e-mail). Vous pourrez les modifier plus tard dans Tabula › Réglages.</p></div>';
		} else if ( id === 'theme' ) {
			body = buildLayout( '<div class="tb-intro"><h1>Choisissez votre thème.</h1><p>Le même site, avec plus ou moins de contraste. Faites défiler l’aperçu : c’est votre future page d’accueil. Les couleurs et la police se choisissent à l’étape suivante, et le thème se change à tout moment dans Tabula › Style.</p></div>' + themeField( p.style, 'plan' ) );
		} else if ( id === 'style' ) {
			body = buildLayout( '<div class="tb-intro"><h1>Vos couleurs et votre police.</h1><p>Choisissez une palette, une typographie et des arrondis : l’aperçu se met à jour aussitôt.</p></div>' +
				paletteField( p.style, 'plan' ) + typoField( p.style, 'plan' ) + radiusField( p.style, 'plan' ) );
		} else if ( WIZ[ S.step ].ext ) {
			body = WIZ[ S.step ].ext.render();
		} else if ( id === 'pages' ) {
			body = '<div class="tb-panel"><div class="tb-intro"><h1>Vos pages.</h1><p>Choisissez les pages à créer. Chaque page suit un parcours pensé pour transformer vos visiteurs en clients.</p></div>' +
				'<div class="tb-field"><div class="tb-field-label">Pages à créer <span class="tb-hint">Textes et images de substitution, à remplacer dans Elementor</span></div><div class="tb-pages">' + PAGE_ORDER.map( pageRow ).join( '' ) + ( PAGE_ORDER.indexOf( 'blog' ) < 0 ? blogRow() : '' ) + '</div></div></div>';
		} else {
			body = renderMenage();
		}

		var foot = '<footer class="tb-foot">' +
			( S.step > 0 ? '<button type="button" class="tb-btn tb-btn-ghost" data-prev>' + icon( 'back' ) + 'Retour</button>' : '<span></span>' ) +
			( S.step < WIZ.length - 1 ?
				'<button type="button" class="tb-btn" data-next>Continuer' + icon( 'arrow' ) + '</button>' :
				'<button type="button" class="tb-btn tb-btn-go" data-launch' + ( S.starting ? ' disabled' : '' ) + '>' + ( p.reset ? 'Réinitialiser et créer mon site' : 'Créer mon site' ) + icon( 'arrow' ) + '</button>' ) +
			'</footer>';

		return head + '<main class="tb-main">' + body + '</main>' + foot;
	}

	/** Réglages à gauche, aperçu réel à droite (l'aperçu n'est jamais redessiné, seulement mis à jour). */
	function buildLayout( side ) {
		return '<div class="tb-build"><div class="tb-build-side" id="tb-live-main">' + side + '</div><aside class="tb-build-view" id="tb-live-aside"></aside></div>';
	}

	var THEME_LABEL = { light: 'Light', contraste: 'Contraste', sombre: 'Sombre' };

	/** Les trois thèmes : même site, répartition des fonds différente (schéma des sections). */
	function themeField( style, prefix ) {
		var themes = [
			[ 'light', 'Light', 'Uniquement des fonds blancs et gris clair.', 'sun' ],
			[ 'contraste', 'Contraste', 'Héros sombre, puis fonds blancs, gris et sombres en alternance.', 'contrast' ],
			[ 'sombre', 'Sombre', 'Tout le site sur fond sombre.', 'moon' ],
		];
		var cur = style.theme || 'contraste';
		return '<div class="tb-field"><div class="tb-field-label">Thème</div><div class="tb-themes" role="radiogroup" aria-label="Thème">' + themes.map( function ( t ) {
			var on = cur === t[ 0 ];
			return '<button type="button" class="tb-theme' + ( on ? ' is-on' : '' ) + '" role="radio" aria-checked="' + ( on ? 'true' : 'false' ) + '" data-theme-pick="' + t[ 0 ] + '" data-prefix="' + prefix + '">' +
				'<span class="tb-theme-icon" aria-hidden="true">' + icon( t[ 3 ] ) + '</span>' +
				'<span class="tb-theme-text"><b>' + t[ 1 ] + '</b><small>' + t[ 2 ] + '</small></span>' +
				'<span class="tb-tpl-check">' + icon( 'check' ) + '</span></button>';
		} ).join( '' ) + '</div></div>';
	}

	/** Les modèles de site : mise en page et en-tête de tout le site. */
	function structureField() {
		var p = S.plan;
		return '<div class="tb-tpls" role="radiogroup" aria-label="Structure du site">' + ( S.status.sets || [] ).map( function ( l ) {
			var st = l.style || {};
			var tags = [ HDR_LABEL[ st.entete ] || HDR_LABEL.transparent ];
			if ( st.mode === 'sombre' ) {
				tags.push( 'Fond sombre' );
			}
			var on = p.layout === l.id;
			return '<button type="button" class="tb-tpl' + ( on ? ' is-on' : '' ) + '" role="radio" aria-checked="' + ( on ? 'true' : 'false' ) + '" data-layout="' + esc( l.id ) + '">' +
				'<span class="tb-tpl-head"><b>' + esc( l.label ) + '</b><span class="tb-tpl-check">' + icon( 'check' ) + '</span></span>' +
				'<span class="tb-tpl-desc">' + esc( l.desc ) + '</span>' +
				'<span class="tb-tpl-tags">' + tags.map( function ( t ) {
					return '<em>' + esc( t ) + '</em>';
				} ).join( '' ) + '</span></button>';
		} ).join( '' ) + '</div>';
	}

	/*
	 * Aperçu réel : la page d'accueil du modèle (assets/previews/<modèle>.html), recolorée et
	 * mise en police en direct avec les valeurs calculées par Tabula (route « preview »).
	 */
	var PV = { el: null, frame: null, ready: false, tpl: '', device: 'desktop', zoom: false, cache: {}, want: '', last: null, timer: 0 };

	function liveStep() {
		return ( S.view === 'wizard' && !! LIVE[ WIZ[ S.step ].id ] ) || ( S.view === 'dashboard' && S.tab === 'apparence' && 'charte' === appearanceView() );
	}

	function mountLive() {
		var aside = root.querySelector( '#tb-live-aside' );
		if ( ! aside ) {
			return;
		}
		aside.innerHTML = '<div class="tb-live is-loading">' +
			'<div class="tb-live-bar"><span class="tb-live-title">Aperçu de votre page d’accueil</span>' +
			'<div class="tb-live-tools"><div class="tb-seg" role="group" aria-label="Appareil">' +
			'<button type="button" class="' + ( PV.device === 'desktop' ? 'is-on' : '' ) + '" data-live-device="desktop" aria-pressed="' + ( PV.device === 'desktop' ) + '">' + icon( 'desktop' ) + '<span>Ordinateur</span></button>' +
			'<button type="button" class="' + ( PV.device === 'mobile' ? 'is-on' : '' ) + '" data-live-device="mobile" aria-pressed="' + ( PV.device === 'mobile' ) + '">' + icon( 'mobile' ) + '<span>Mobile</span></button></div>' +
			'<button type="button" class="tb-live-zoom" data-live-zoom>' + icon( 'expand' ) + '<span>Agrandir</span></button></div></div>' +
			'<div class="tb-live-stage"><div class="tb-live-screen"><iframe title="Aperçu de votre page d’accueil" tabindex="-1"></iframe></div>' +
			'<div class="tb-live-wait">Préparation de l’aperçu…</div></div></div>';
		PV.el = aside.firstChild;
		PV.frame = PV.el.querySelector( 'iframe' );
		PV.ready = false;
		PV.tpl = '';
		PV.zoom = false;
		PV.frame.addEventListener( 'load', function () {
			PV.ready = true;
			try {
				PV.frame.contentDocument.addEventListener( 'click', function ( ev ) {
					ev.preventDefault();
				}, true );
			} catch ( err ) {}
			if ( PV.last ) {
				paintLive( PV.last );
			}
		} );
	}

	function liveTarget() {
		var dash = S.view === 'dashboard';
		var st = dash ? S.draftStyle : S.plan.style;
		var tpl = dash ? ( S.status.layout || 'base' ) : ( S.plan.layout || 'base' );
		if ( ( S.status.previews || [] ).indexOf( tpl ) < 0 ) {
			tpl = 'base';
		}
		return {
			tpl: tpl,
			body: {
				theme: st.theme, palette: st.palette, accent: st.accent, accent2: st.accent2, mode: st.mode, typo: st.typo,
				radius: st.radius, entete: st.entete,
				graphite: ! dash && WIZ[ S.step ].id === 'theme',
			},
		};
	}

	function updateLive() {
		if ( ! PV.el ) {
			return;
		}
		var t = liveTarget();
		if ( PV.tpl !== t.tpl ) {
			PV.tpl = t.tpl;
			PV.ready = false;
			PV.el.classList.add( 'is-loading' );
			PV.frame.src = T.assets + 'previews/' + t.tpl + '.html?v=' + encodeURIComponent( T.version );
		}
		layoutLive();
		var key = JSON.stringify( t.body );
		PV.want = key;
		if ( PV.cache[ key ] ) {
			paintLive( PV.cache[ key ] );
			return;
		}
		clearTimeout( PV.timer );
		PV.timer = setTimeout( function () {
			api( 'preview', { method: 'POST', body: t.body } ).then( function ( res ) {
				PV.cache[ key ] = res;
				if ( PV.want === key ) {
					paintLive( res );
				}
			} ).catch( function () {} );
		}, 40 );
	}

	function paintLive( res ) {
		PV.last = res;
		if ( ! PV.ready || ! PV.frame.contentDocument ) {
			return;
		}
		var d = PV.frame.contentDocument;
		var h = d.documentElement;
		Object.keys( res.vars ).forEach( function ( k ) {
			h.style.setProperty( k, res.vars[ k ] );
		} );
		[ 'desktop', 'tablet', 'mobile', 'extra' ].forEach( function ( bp ) {
			var el = d.getElementById( 'tb-live-' + bp );
			if ( el ) {
				el.textContent = ( res.css && res.css[ bp ] ) || '';
			}
		} );
		// En-tête transparent (posé sur le héros) ou plein, comme sur le site.
		if ( d.body ) {
			d.body.classList.toggle( 'tb-hdr-transparent', !! res.transparent );
			d.body.classList.add( 'tb-at-top' );
			d.body.classList.remove( 'tb-scrolled' );
		}
		liveDevice();
		var link = d.getElementById( 'tb-live-fonts' );
		if ( ! link ) {
			link = d.createElement( 'link' );
			link.rel = 'stylesheet';
			link.id = 'tb-live-fonts';
			d.head.appendChild( link );
		}
		if ( res.fonts && link.getAttribute( 'href' ) !== res.fonts ) {
			link.setAttribute( 'href', res.fonts );
		}
		var name = ( ( S.view === 'dashboard' ? ( S.status.identity || {} ).name : S.plan && S.plan.site && S.plan.site.name ) || '' ).trim();
		if ( name ) {
			d.querySelectorAll( '[data-tb-name]' ).forEach( function ( e ) {
				e.textContent = name;
			} );
		}
		PV.el.classList.remove( 'is-loading' );
	}

	/** Page affichée à sa vraie largeur (1440 px ou 390 px), réduite pour tenir dans l'espace. */
	function layoutLive() {
		if ( ! PV.el ) {
			return;
		}
		var stage = PV.el.querySelector( '.tb-live-stage' );
		var screen = PV.el.querySelector( '.tb-live-screen' );
		var mobile = PV.device === 'mobile';
		var w = stage.clientWidth;
		var hgt = stage.clientHeight - ( mobile ? 32 : 0 );
		var vw = mobile ? 390 : 1440;
		var scale = mobile ? Math.min( 1, w / vw, hgt / 760 ) : w / vw;
		screen.style.width = Math.round( vw * scale ) + 'px';
		screen.style.height = hgt + 'px';
		PV.frame.style.width = vw + 'px';
		PV.frame.style.height = Math.ceil( hgt / scale ) + 'px';
		PV.frame.style.transform = 'scale(' + scale + ')';
		PV.el.classList.toggle( 'is-mobile', mobile );
		liveDevice();
	}

	/**
	 * Classes qu'Astra pose en JavaScript selon la largeur (absentes de l'aperçu, capturé sur
	 * ordinateur) : sans « ast-header-break-point », l'en-tête mobile garde une bordure par défaut.
	 */
	function liveDevice() {
		var d = PV.ready && PV.frame && PV.frame.contentDocument;
		if ( d && d.body ) {
			var mobile = PV.device === 'mobile';
			d.body.classList.toggle( 'ast-header-break-point', mobile );
			d.body.classList.toggle( 'ast-desktop', ! mobile );
		}
	}

	window.addEventListener( 'resize', function () {
		if ( PV.el && document.body.contains( PV.el ) ) {
			layoutLive();
		}
	} );
	document.addEventListener( 'keydown', function ( ev ) {
		if ( ev.key === 'Escape' && PV.zoom ) {
			toggleZoom( false );
		}
	} );

	function toggleZoom( on ) {
		PV.zoom = on;
		PV.el.classList.toggle( 'is-zoom', on );
		PV.el.parentNode.classList.toggle( 'is-zoom', on ); // Hors de la colonne collante, au-dessus du menu d'administration.
		document.body.classList.toggle( 'tb-live-zoomed', on );
		var btn = PV.el.querySelector( '[data-live-zoom]' );
		btn.innerHTML = icon( on ? 'shrink' : 'expand' ) + '<span>' + ( on ? 'Réduire' : 'Agrandir' ) + '</span>';
		layoutLive();
	}

	function input( path, label, value, ph, type, wide, error ) {
		return '<label class="tb-input' + ( wide ? ' is-wide' : '' ) + ( error ? ' has-error' : '' ) + '"><span>' + esc( label ) + '</span><input type="' + ( type || 'text' ) + '" value="' + esc( value || '' ) + '" placeholder="' + esc( ph || '' ) + '" data-bind="' + path + '"' + ( error ? ' aria-invalid="true"' : '' ) + '>' +
			( error ? '<small class="tb-input-error">' + esc( error ) + '</small>' : '' ) + '</label>';
	}

	/**
	 * Logo facultatif, choisi dans la médiathèque : aperçu dans l'en-tête et dans le pied de page
	 * sombre (en blanc s'il est foncé sur fond transparent, remplacé par le nom s'il est sur fond opaque).
	 */
	/** Logo facultatif : une zone pour l'ajouter depuis la médiathèque, puis le logo choisi. */
	function logoField( target ) {
		var d = target === 'plan' ? S.plan.site : S.identity;
		var url = d.logoUrl || '';
		if ( ! url ) {
			return '<div class="tb-logo-field is-wide"><span class="tb-logo-label">Logo <em>facultatif</em></span>' +
				'<button type="button" class="tb-logo-drop" data-logo-pick="' + target + '">' + icon( 'image' ) +
				'<span><b>Ajouter votre logo</b><small>PNG ou SVG, idéalement à fond transparent. Sans logo, le nom de votre entreprise s’affiche.</small></span></button></div>';
		}
		return '<div class="tb-logo-field is-wide"><span class="tb-logo-label">Logo <em>facultatif</em></span>' +
			'<div class="tb-logo-drop is-filled"><img src="' + esc( url ) + '" alt="Votre logo">' +
			'<span class="tb-logo-drop-actions"><button type="button" class="tb-link" data-logo-pick="' + target + '">Changer</button>' +
			'<button type="button" class="tb-link" data-logo-remove="' + target + '">Retirer</button></span></div></div>';
	}

	function pickLogo( target ) {
		if ( ! window.wp || ! window.wp.media ) {
			toast( 'La médiathèque de WordPress n’a pas pu s’ouvrir.', 'error' );
			return;
		}
		var frame = window.wp.media( { title: 'Choisir votre logo', library: { type: 'image' }, multiple: false, button: { text: 'Utiliser ce logo' } } );
		frame.on( 'select', function () {
			var a = frame.state().get( 'selection' ).first().toJSON();
			var d = target === 'plan' ? S.plan.site : S.identity;
			var size = a.sizes && ( a.sizes.medium || a.sizes.full );
			d.logo = a.id;
			d.logoUrl = size ? size.url : a.url;
			d.logoProfile = null;
			render();
			api( 'logo/' + a.id ).then( function ( pr ) {
				if ( d.logo === pr.id ) {
					d.logoProfile = { transparent: !! pr.transparent, dark: !! pr.dark };
					render();
				}
			} ).catch( function ( err ) {
				toast( err.message, 'error' );
			} );
		} );
		frame.open();
	}

	/** Étape 1 : le nom de l'entreprise est indispensable (il remplace l'adresse du site). */
	function validateSite() {
		if ( ( S.plan.site.name || '' ).trim() ) {
			return true;
		}
		S.errors[ 'site.name' ] = 'Indiquez le nom de votre entreprise : il s’affiche dans l’en-tête et le pied de page, à la place de l’adresse du site.';
		S.step = 0;
		render();
		var el = root.querySelector( '[data-bind="site.name"]' );
		if ( el ) {
			el.focus();
		}
		return false;
	}

	/** Blog : page des articles (liste automatique) et trois articles d'exemple. */
	function blogRow() {
		var on = !! S.plan.blog;
		return '<div class="tb-page-row' + ( on ? ' is-on' : '' ) + '">' +
			'<div class="tb-page-head"><label class="tb-switch"><input type="checkbox" data-opt="blog"' + ( on ? ' checked' : '' ) + '><span></span></label>' +
			'<div><b>Blog</b><small>Optionnel : vos articles, listés automatiquement et mis en forme selon votre style (trois articles d’exemple).</small></div></div>' +
			'</div>';
	}

	function pageRow( type ) {
		if ( 'blog' === type ) {
			return blogRow(); // Le blog a sa propre ligne (page des articles et articles d'exemple).
		}
		var st = S.status;
		var label = st.pageTypes[ type ];
		var variant = type + '-' + S.plan.layout;
		var exists = st.variants.some( function ( v ) {
			return v.id === variant;
		} );
		if ( ! exists ) {
			return '';
		}
		var on = !! S.plan.pages[ type ];
		return '<div class="tb-page-row' + ( on ? ' is-on' : '' ) + '">' +
			'<div class="tb-page-head"><label class="tb-switch"><input type="checkbox" data-page-toggle="' + type + '"' + ( on ? ' checked' : '' ) + '><span></span></label>' +
			'<div><b>' + esc( label ) + '</b><small>' + esc( PAGE_HINT[ type ] || '' ) + '</small></div></div>' +
			'</div>';
	}

	function thumb( url, label ) {
		return url ? '<span class="tb-thumb"><img src="' + esc( url ) + '" alt="" loading="lazy"></span>' : '<span class="tb-thumb is-empty"><span>' + esc( label ) + '</span></span>';
	}

	function renderMenage() {
		var st = S.status;
		var p = S.plan;
		var c = st.resetCounts;
		var counts = [ [ c.pages, 'page' ], [ c.posts, 'article' ], [ c.media, 'média' ], [ c.comments, 'commentaire' ], [ c.menus, 'menu' ], [ c.templates, 'modèle' ] ].filter( function ( x ) {
			return x[ 0 ] > 0;
		} ).map( function ( x ) {
			return x[ 0 ] + ' ' + x[ 1 ] + ( x[ 0 ] > 1 ? 's' : '' );
		} ).join( ', ' ) || 'aucun contenu';
		var heavy = ! isFreshSite( st );

		var plugins = st.plugins.filter( function ( pl ) {
			return 'tabula' !== pl.slug && 'tabula-ecommerce' !== pl.slug;
		} ).map( function ( pl ) {
			var checked = p.remove_plugins.indexOf( pl.slug ) !== -1;
			return '<label class="tb-check-row' + ( pl.protected ? ' is-locked' : '' ) + '"><input type="checkbox" data-plugin="' + esc( pl.slug ) + '"' + ( checked ? ' checked' : '' ) + ( pl.protected ? ' disabled' : '' ) + '>' +
				'<span class="tb-check-box">' + icon( 'check' ) + '</span><span class="tb-check-text"><b>' + esc( pl.name ) + '</b><small>' + ( pl.protected ? 'Conservée' : ( pl.suggested ? 'Recommandé : supprimer' : ( pl.active ? 'Active' : 'Inactive' ) ) ) + '</small></span></label>';
		} ).join( '' );

		return '<div class="tb-panel"><div class="tb-intro"><h1>Faire place nette.</h1><p>Tabula repart d’une base propre : Astra, Elementor et vos pages, rien de plus.</p></div>' +
			'<div class="tb-option' + ( p.reset ? ' is-on' : '' ) + ( p.reset && heavy ? ' is-danger' : '' ) + '"><label class="tb-switch"><input type="checkbox" data-opt="reset"' + ( p.reset ? ' checked' : '' ) + '><span></span></label>' +
			'<div><b>Remettre WordPress à zéro</b><small>Supprime le contenu existant : ' + esc( counts ) + '. Les utilisateurs, extensions et réglages généraux sont conservés.</small>' +
			( heavy ? '<small class="tb-warn">' + icon( 'alert' ) + 'Ce site contient déjà du contenu. Faites une sauvegarde avant de continuer.</small>' : '' ) + '</div></div>' +
			'<div class="tb-option is-on"><span class="tb-option-icon">' + icon( 'check' ) + '</span><div><b>Installer et activer Astra, Elementor' + ( EXT.shop ? ', WPForms et WooCommerce' : ' et WPForms' ) + '</b><small>' +
			( st.astra.active ? 'Astra est déjà actif. ' : 'Astra sera installé depuis wordpress.org. ' ) + ( st.elementor.active ? 'Elementor ' + esc( st.elementor.version ) + ' est déjà actif. ' : 'Elementor sera installé depuis wordpress.org. ' ) + ( st.form && st.form.active ? 'WPForms est déjà actif.' : 'WPForms Lite (formulaire de contact) sera installé et configuré.' ) + ( EXT.shop ? ' ' + EXT.shop.menageNote( st ) : '' ) + '</small></div></div>' +
			'<div class="tb-option' + ( p.remove_plugins.length ? ' is-on' : '' ) + '"><span class="tb-option-icon">' + icon( 'grid' ) + '</span><div><b>Extensions à supprimer</b><small>Les extensions recommandées sont cochées. Les autres sont conservées.</small><div class="tb-check-list">' + ( plugins || '<small>Aucune extension installée.</small>' ) + '</div></div></div>' +
			'<div class="tb-option' + ( p.remove_themes ? ' is-on' : '' ) + '"><label class="tb-switch"><input type="checkbox" data-opt="remove_themes"' + ( p.remove_themes ? ' checked' : '' ) + '><span></span></label><div><b>Supprimer les thèmes inutilisés</b><small>' + ( st.themes.length ? esc( st.themes.join( ', ' ) ) : 'Aucun thème à supprimer.' ) + '</small></div></div>' +
			'<div class="tb-option' + ( p.child_theme ? ' is-on' : '' ) + '"><label class="tb-switch"><input type="checkbox" data-opt="child_theme"' + ( p.child_theme ? ' checked' : '' ) + '><span></span></label><div><b>Créer un thème enfant Astra</b><small>Utile si vous comptez ajouter du code personnalisé.</small></div></div>' +
			'<div class="tb-option' + ( p.animations ? ' is-on' : '' ) + '"><label class="tb-switch"><input type="checkbox" data-opt="animations"' + ( p.animations ? ' checked' : '' ) + '><span></span></label><div><b>Animations d’apparition</b><small>Fondus discrets au défilement, natifs Elementor.</small></div></div>' +
			( ! st.canWrite && ( ! st.elementor.installed || ! st.astra.installed ) ? '<div class="tb-option is-danger"><span class="tb-option-icon">' + icon( 'alert' ) + '</span><div><b>Accès aux fichiers limité</b><small>WordPress ne peut pas installer d’extensions sur ce serveur : installez Astra et Elementor manuellement, puis relancez l’assistant.</small></div></div>' : '' ) +
			'</div>';
	}

	/* ------------------------------------------------------------------ *
	 * Exécution
	 * ------------------------------------------------------------------ */

	function launch() {
		if ( S.plan.reset ) {
			S.confirm = { heavy: ! isFreshSite( S.status ), text: '' };
			render();
			return;
		}
		start();
	}

	function renderConfirm() {
		var heavy = S.confirm.heavy;
		return '<div class="tb-modal"><div class="tb-modal-box"><h2>Remettre WordPress à zéro ?</h2>' +
			'<p>Les pages, articles, médias, menus et modèles actuels seront supprimés définitivement. Les comptes utilisateurs et les réglages généraux sont conservés.</p>' +
			( heavy ? '<label class="tb-input"><span>Tapez <b>EFFACER</b> pour confirmer</span><input type="text" data-confirm-text autocomplete="off"></label>' : '' ) +
			'<div class="tb-modal-actions"><button type="button" class="tb-btn tb-btn-ghost" data-confirm-cancel>Annuler</button><button type="button" class="tb-btn tb-btn-danger" data-confirm-ok' + ( heavy ? ' disabled' : '' ) + '>Tout effacer et continuer</button></div></div></div>';
	}

	function start() {
		// Un seul lancement (double clic, serveur lent) : sinon la remise à zéro et les étapes tournent deux fois.
		if ( S.starting || S.running ) {
			return;
		}
		S.starting = true;
		S.confirm = null;
		render();
		api( 'setup/plan', { method: 'POST', body: { plan: S.plan } } ).then( function ( res ) {
			S.starting = false;
			S.plan = res.plan;
			S.steps = res.steps;
			S.results = {};
			S.view = 'run';
			S.running = true;
			render();
			runStep( 0 );
		} ).catch( function ( e ) {
			S.starting = false;
			render();
			toast( e.message, 'error' );
		} );
	}

	function runStep( i ) {
		if ( i >= S.steps.length ) {
			S.running = false;
			S.view = 'done';
			render();
			return;
		}
		var step = S.steps[ i ];
		S.results[ step.id ] = { state: 'running' };
		render();
		api( 'setup/run', { method: 'POST', body: { step: step.id, plan: S.plan, confirm: S.plan.reset ? 'EFFACER' : '' } } ).then( function ( res ) {
			if ( res.again ) {
				// Suppression par lots ; au-delà de 60 lots, quelque chose bloque : étape arrêtée avec un message.
				S.again = ( S.again || 0 ) + 1;
				if ( S.again > 60 ) {
					throw new Error( 'La suppression n’avance plus (un contenu protégé bloque peut-être la remise à zéro).' );
				}
				S.results[ step.id ] = { state: 'running', message: res.message };
				render();
				runStep( i );
				return;
			}
			S.again = 0;
			S.results[ step.id ] = { state: 'done', message: res.message };
			if ( res.front ) {
				S.front = res.front;
			}
			runStep( i + 1 );
		} ).catch( function ( e ) {
			S.again = 0; // « Réessayer » repart avec 60 lots.
			S.results[ step.id ] = { state: 'error', message: e.message, index: i };
			S.running = false;
			render();
		} );
	}

	function renderRun() {
		var total = S.steps.length;
		var done = S.steps.filter( function ( s ) {
			return S.results[ s.id ] && S.results[ s.id ].state === 'done';
		} ).length;
		var failed = S.steps.filter( function ( s ) {
			return S.results[ s.id ] && S.results[ s.id ].state === 'error';
		} )[ 0 ];
		return '<header class="tb-top">' + brand() + '<span></span><span></span></header><main class="tb-main"><div class="tb-panel tb-run">' +
			'<div class="tb-intro"><h1>' + ( failed ? 'Une étape a échoué.' : 'Création de votre site…' ) + '</h1><p>' + ( failed ? 'Vous pouvez réessayer ou passer à la suite.' : 'Ne fermez pas cette page : cela prend généralement moins de deux minutes.' ) + '</p></div>' +
			'<div class="tb-progress"><span style="width:' + Math.round( ( done / total ) * 100 ) + '%"></span></div>' +
			'<ol class="tb-run-list">' + S.steps.map( function ( s ) {
				var r = S.results[ s.id ] || {};
				return '<li class="is-' + ( r.state || 'wait' ) + '"><span class="tb-run-dot">' + ( r.state === 'done' ? icon( 'check' ) : ( r.state === 'error' ? icon( 'x' ) : '' ) ) + '</span><b>' + esc( s.label ) + '</b><small>' + esc( r.message || '' ) + '</small></li>';
			} ).join( '' ) + '</ol>' +
			( failed ? '<div class="tb-run-actions"><button type="button" class="tb-btn" data-retry="' + S.results[ failed.id ].index + '">Réessayer</button><button type="button" class="tb-btn tb-btn-ghost" data-skip="' + S.results[ failed.id ].index + '">Passer cette étape</button></div>' : '' ) +
			'</div></main>';
	}

	function renderDone() {
		return '<header class="tb-top">' + brand() + '<span></span><span></span></header><main class="tb-main"><div class="tb-panel tb-done">' +
			'<div class="tb-done-mark">' + icon( 'check' ) + '</div><h1>' + ( EXT.shop ? 'Votre boutique est prête.' : 'Votre site est prêt.' ) + '</h1><p>Toutes les pages sont construites en Elementor V4 natif, avec vos variables et classes globales. Ajoutez des sections depuis le bouton Tabula de l’éditeur.</p>' +
			'<div class="tb-done-actions"><a class="tb-btn" href="' + esc( S.front || '/' ) + '" target="_blank" rel="noopener">Voir le site' + icon( 'external' ) + '</a>' +
			( EXT.doneActions ? EXT.doneActions() : '' ) +
			'<button type="button" class="tb-btn tb-btn-ghost" data-view="dashboard">Ouvrir le tableau de bord</button></div>' +
			'</div></main>';
	}

	/* ------------------------------------------------------------------ *
	 * Tableau de bord
	 * ------------------------------------------------------------------ */

	var TABS = [ [ 'accueil', 'Accueil' ], [ 'apparence', 'Apparence' ], [ 'pages', 'Pages' ], [ 'reglages', 'Réglages' ] ];

	/** Anciens onglets devenus des sous-onglets (liens internes, adresses #style, #bibliotheque…). */
	var TAB_ALIAS = { style: [ 'apparence', 'charte' ], fiche: [ 'apparence', 'boutique' ], bibliotheque: [ 'pages', 'sections' ], livraison: [ 'reglages', 'livraison' ], identite: [ 'reglages', 'identite' ] };

	function openTab( id ) {
		var al = TAB_ALIAS[ id ];
		S.tab = al ? al[ 0 ] : id;
		if ( al ) {
			S.sub[ al[ 0 ] ] = al[ 1 ];
		} else {
			delete S.sub[ id ]; // Un clic sur l'onglet ramène à sa vue principale.
		}
		if ( S.status && S.tab === 'apparence' && 'charte' === appearanceView() ) {
			S.draftStyle = clone( S.status.style ); // Au chargement, load() le prépare.
		}
	}

	/**
	 * Apparence : la page de la boutique d'abord (réglée souvent) ; couleurs et police s'ouvrent depuis
	 * sa carte « Couleurs et police » (réglées une fois). Sans extension, l'éditeur de style directement.
	 */
	function appearanceView() {
		return ! EXT.appearance || 'charte' === S.sub.apparence ? 'charte' : 'boutique';
	}

	/** Résumé du style appliqué : couleurs calculées, police des titres et réglages en clair. */
	function styleSummary() {
		var s = S.status.style;
		var t = typoOf( s );
		var v = mockVars( s );
		// Couleurs réellement appliquées (thème compris) ; celles des palettes sont un aperçu générique.
		var rc = ( S.status.resolved || {} ).colors || {};
		[ [ 'bg', 'tb-bg' ], [ 'ink', 'tb-ink' ], [ 'surface', 'tb-surface' ], [ 'line', 'tb-line' ], [ 'con', 'tb-contrast' ], [ 'acc', 'tb-accent' ] ].forEach( function ( k ) {
			if ( rc[ k[ 1 ] ] ) {
				v[ k[ 0 ] ] = rc[ k[ 1 ] ];
			}
		} );
		return {
			accent: s.accent,
			vars: v,
			font: t ? t.fonts[ 'tb-font-heading' ] : '',
			title: paletteOf( s ) ? paletteOf( s ).label : 'Palette personnalisée',
			detail: ( THEME_LABEL[ s.theme ] || 'Contraste' ) + ( t ? ' · ' + t.label + ' (' + t.fonts[ 'tb-font-heading' ] + ')' : '' ) + ' · ' + S.status.radii[ s.radius ] + ' · ' + ( HDR_LABEL[ s.entete ] || HDR_LABEL.transparent ),
		};
	}

	/** Sous-onglet courant d'un onglet (le premier par défaut). */
	function subOf( tab, items ) {
		var cur = S.sub[ tab ];
		return items.some( function ( it ) {
			return it[ 0 ] === cur;
		} ) ? cur : items[ 0 ][ 0 ];
	}

	/** Barre de sous-onglets, sous la navigation principale. */
	function subnav( tab, items ) {
		var cur = subOf( tab, items );
		return '<nav class="tb-subnav" aria-label="Sections">' + items.map( function ( it ) {
			return '<button type="button" class="' + ( it[ 0 ] === cur ? 'is-on' : '' ) + '" data-sub="' + tab + ':' + it[ 0 ] + '"' + ( it[ 0 ] === cur ? ' aria-current="page"' : '' ) + '>' + esc( it[ 1 ] ) + '</button>';
		} ).join( '' ) + '</nav>';
	}

	var PAGES_SUB = [ [ 'vos', 'Vos pages' ], [ 'ajouter', 'Ajouter une page' ], [ 'sections', 'Sections' ] ];
	var SETTINGS_SUB = ( EXT.settingsTop ? [ [ 'livraison', 'Livraison et paiement' ] ] : [] ).concat( [ [ 'identite', 'Identité et contact' ], [ 'avance', 'Options' ] ] );
	if ( EXT.hideHome ) {
		TABS.shift();
	}
	EXT.tabs.forEach( function ( t ) {
		TABS.splice( t.pos || 0, 0, [ t.id, t.label ] );
	} );

	function renderDashboard() {
		var head = '<header class="tb-top">' + brand() + '<nav class="tb-tabs">' + TABS.map( function ( t ) {
			return '<button type="button" class="' + ( S.tab === t[ 0 ] ? 'is-on' : '' ) + '" data-tab="' + t[ 0 ] + '">' + t[ 1 ] + '</button>';
		} ).join( '' ) + '</nav><a class="tb-link" href="' + esc( S.status.site.url ) + '" target="_blank" rel="noopener">Voir le site ' + icon( 'external' ) + '</a></header>';
		var ext = EXT.tabs.filter( function ( x ) {
			return x.id === S.tab;
		} )[ 0 ];
		var body = ext ? ext.render() : ( {
			accueil: tabHome,
			apparence: tabAppearance,
			pages: tabPages,
			reglages: tabSettings,
		}[ S.tab ] || tabHome )();
		return head + '<main class="tb-main">' + body + '</main>';
	}

	function identityNotice() {
		var ident = S.status.identity || {};
		return ident.nameIsHost ? '<div class="tb-notice">' + icon( 'alert' ) + '<div><b>Votre site porte le nom de son adresse</b><p>« ' + esc( ident.rawName ) + ' » s’affiche dans l’en-tête et le pied de page. Indiquez le nom de votre entreprise, et ajoutez votre logo si vous en avez un.</p></div><button type="button" class="tb-btn tb-btn-sm" data-tab="identite">Modifier l’identité</button></div>' : '';
	}

	/** Pages créées par Tabula, avec liens Modifier / Voir. */
	function pagesList() {
		var st = S.status;
		return st.created.length ? st.created.map( function ( p ) {
			return '<li><b>' + esc( p.title ) + ( 'fiche' === p.type ? ' <small class="tb-list-note">sections sous chaque produit</small>' : '' ) + '</b><span><a href="' + esc( p.edit ) + '">' + icon( 'edit' ) + 'Modifier</a><a href="' + esc( p.view ) + '" target="_blank" rel="noopener">' + icon( 'eye' ) + 'Voir</a></span></li>';
		} ).join( '' ) : '<li class="is-empty">Aucune page Tabula pour le moment.</li>';
	}

	function tabHome( embed ) {
		var st = S.status;
		var created = st.created.length ? st.created.map( function ( p ) {
			return '<li><b>' + esc( p.title ) + ( 'fiche' === p.type ? ' <small class="tb-list-note">sections sous chaque produit</small>' : '' ) + '</b><span><a href="' + esc( p.edit ) + '">' + icon( 'edit' ) + 'Modifier</a><a href="' + esc( p.view ) + '" target="_blank" rel="noopener">' + icon( 'eye' ) + 'Voir</a></span></li>';
		} ).join( '' ) : '<li class="is-empty">Aucune page Tabula pour le moment.</li>';
		var s = st.style;
		var ident = st.identity || {};
		return ( embed ? '' : '<div class="tb-intro"><h1>Bonjour.</h1><p>' + ( ident.name ? 'Votre site « ' + esc( ident.name ) + ' » est construit' : 'Votre site est construit' ) + ' avec Tabula : ' + st.counts.blocks + ' sections et ' + st.counts.pages + ' modèles de pages à votre disposition.</p></div>' ) +
			( ident.nameIsHost ? '<div class="tb-notice">' + icon( 'alert' ) + '<div><b>Votre site porte le nom de son adresse</b><p>« ' + esc( ident.rawName ) + ' » s’affiche dans l’en-tête et le pied de page. Indiquez le nom de votre entreprise, et ajoutez votre logo si vous en avez un.</p></div><button type="button" class="tb-btn tb-btn-sm" data-tab="reglages">Modifier l’identité</button></div>' : '' ) +
			'<div class="tb-dash-grid">' +
			'<section class="tb-card"><h2>Vos pages</h2><ul class="tb-list">' + created + '</ul><button type="button" class="tb-btn tb-btn-ghost" data-tab="pages">Ajouter une page</button></section>' +
			'<section class="tb-card"><h2>Style</h2><div class="tb-style-sum"><span class="tb-dot-sw" style="--sw:' + esc( s.accent ) + '"></span><div><b>' + esc( paletteOf( s ) ? paletteOf( s ).label : 'Palette personnalisée' ) + '</b><small>' + ( ( THEME_LABEL[ s.theme ] || 'Contraste' ) ) + ' · ' + esc( st.radii[ s.radius ] ) + ( typoOf( s ) ? ' · ' + esc( typoOf( s ).label ) : '' ) + ' · ' + esc( HDR_LABEL[ s.entete ] || HDR_LABEL.transparent ) + '</small></div></div><button type="button" class="tb-btn tb-btn-ghost" data-tab="style">Modifier le style</button></section>' +
			'<section class="tb-card"><h2>Bibliothèque de sections</h2><p>Dans l’éditeur Elementor, cliquez sur le bouton <span class="tb-inline-btn">T</span> à côté du « + » pour insérer une section prête à l’emploi.</p><button type="button" class="tb-btn tb-btn-ghost" data-tab="bibliotheque">Parcourir les sections</button></section>' +
			( st.form && st.form.active ?
				'<section class="tb-card"><h2>Formulaire de contact</h2><p>Créé avec WPForms et intégré à vos sections Contact. Les messages sont envoyés à <b>' + esc( st.settings.contactEmail ) + '</b>.</p><a class="tb-btn tb-btn-ghost" href="' + esc( st.form.edit ) + '">' + icon( 'mail' ) + 'Modifier le formulaire</a></section>' :
				'<section class="tb-card"><h2>Formulaire de contact</h2><p>WPForms n’est pas actif : les sections Contact affichent un message à la place du formulaire. Relancez l’assistant pour l’installer.</p><button type="button" class="tb-btn tb-btn-ghost" data-rerun>Ouvrir l’assistant</button></section>' ) +
			'</div>';
	}

	function tabStyle() {
		return buildLayout( '<div class="tb-intro"><h1>Couleurs et police.</h1><p>Testez vos couleurs, votre fond et votre police sur la page d’accueil de votre modèle, puis appliquez : toutes les sections, l’en-tête et le pied de page suivent en une fois.</p></div>' +
			styleControls( S.draftStyle, 'dash' ) +
			'<p class="tb-note">L’en-tête reste toujours visible en haut de l’écran, sur toute la largeur.</p>' +
			'<div class="tb-actions"><button type="button" class="tb-btn" data-apply-style>Appliquer au site</button></div>' );
	}

	function tabAppearance() {
		if ( 'boutique' === appearanceView() ) {
			return EXT.appearance();
		}
		return ( EXT.appearance ? '<div class="tb-back"><button type="button" class="tb-link" data-sub="apparence:boutique">' + icon( 'back' ) + 'Apparence</button></div>' : '' ) + tabStyle();
	}

	function tabPages() {
		var sub = subOf( 'pages', PAGES_SUB );
		var nav = subnav( 'pages', PAGES_SUB );
		if ( 'sections' === sub ) {
			return nav + tabLibrary();
		}
		if ( 'vos' === sub ) {
			return nav + '<div class="tb-intro"><h1>Vos pages.</h1><p>Les pages créées par Tabula : modifiez-les dans Elementor, ou ajoutez-en une à partir d’un modèle.</p></div>' +
				'<section class="tb-card tb-pages-card"><ul class="tb-list">' + pagesList() + '</ul><button type="button" class="tb-btn tb-btn-ghost" data-sub="pages:ajouter">' + icon( 'plus' ) + 'Ajouter une page</button></section>';
		}
		return nav + addPage();
	}

	function addPage() {
		var st = S.status;
		var types = Object.keys( st.pageTypes );
		var list = st.variants.filter( function ( v ) {
			return ! S.pageFilter || v.page === S.pageFilter;
		} );
		return '<div class="tb-intro"><h1>Ajouter une page.</h1><p>Choisissez un modèle : la page est créée en brouillon, prête à être modifiée dans Elementor.</p></div>' +
			'<div class="tb-chips"><button type="button" class="' + ( ! S.pageFilter ? 'is-on' : '' ) + '" data-page-filter="">Toutes</button>' + types.map( function ( t ) {
				return '<button type="button" class="' + ( S.pageFilter === t ? 'is-on' : '' ) + '" data-page-filter="' + t + '">' + esc( st.pageTypes[ t ] ) + '</button>';
			} ).join( '' ) + '</div>' +
			'<div class="tb-gallery">' + list.map( function ( v ) {
				return '<article class="tb-tile">' + thumb( v.thumb, v.label ) + '<div class="tb-tile-body"><b>' + esc( v.title ) + '</b><small>' + esc( v.desc ) + '</small><button type="button" class="tb-btn tb-btn-ghost tb-btn-sm" data-create="' + v.id + '">Créer cette page</button></div></article>';
			} ).join( '' ) + '</div>';
	}

	function tabLibrary() {
		if ( ! S.library ) {
			if ( S.libError ) {
				return '<div class="tb-boot"><p>' + esc( S.libError ) + '</p><button type="button" class="tb-btn tb-btn-ghost" data-lib-retry>Réessayer</button></div>';
			}
			if ( ! S.libLoading ) { // Une seule requête, même si l'écran se redessine pendant le chargement.
				S.libLoading = true;
				api( 'library' ).then( function ( lib ) {
					S.library = lib;
					S.libCat = S.libCat || ( lib.categories[ 0 ] && lib.categories[ 0 ].slug );
				} ).catch( function ( err ) {
					S.libError = 'Bibliothèque indisponible : ' + err.message;
				} ).then( function () {
					S.libLoading = false;
					render();
				} );
			}
			return '<div class="tb-boot"><span class="tb-spinner"></span></div>';
		}
		var lib = S.library;
		var blocks = lib.blocks.filter( function ( b ) {
			return b.cat === S.libCat;
		} );
		return '<div class="tb-intro"><h1>Sections.</h1><p>' + lib.blocks.length + ' sections cohérentes entre elles, à insérer depuis l’éditeur Elementor (bouton Tabula à côté du « + »). Les aperçus sont au style par défaut : une fois insérée, chaque section prend celui de votre site.</p></div>' +
			'<div class="tb-lib"><nav class="tb-lib-nav">' + lib.categories.map( function ( c ) {
				return '<button type="button" class="' + ( S.libCat === c.slug ? 'is-on' : '' ) + '" data-lib-cat="' + c.slug + '">' + esc( c.label ) + '<span>' + c.count + '</span></button>';
			} ).join( '' ) + '</nav><div class="tb-lib-grid">' + blocks.map( function ( b ) {
				return '<figure class="tb-lib-item">' + thumb( b.thumb, b.title ) + '<figcaption>' + esc( b.title ) + '</figcaption></figure>';
			} ).join( '' ) + '</div></div>';
	}

	function tabSettings() {
		var st = S.status;
		var id = S.identity || {};
		var sub = subOf( 'reglages', SETTINGS_SUB );
		var nav = subnav( 'reglages', SETTINGS_SUB );
		if ( 'livraison' === sub ) {
			return nav + '<div class="tb-panel"><div class="tb-intro"><h1>Livraison et paiement.</h1></div>' + EXT.settingsTop() + '</div>';
		}
		if ( 'identite' === sub ) {
			return nav + '<div class="tb-panel"><div class="tb-intro"><h1>Identité et contact.</h1><p>Nom, logo et coordonnées s’affichent dans l’en-tête, le pied de page et les sections Contact.</p></div>' +
				'<div class="tb-form-grid">' +
				input( 'identity.name', 'Nom de votre entreprise', id.name, 'Ex. Maison Brune', 'text', false, S.errors[ 'identity.name' ] ) +
				input( 'identity.tagline', 'Activité en quelques mots', id.tagline, 'Ex. Paysagiste à Bordeaux' ) +
				input( 'identity.phone', 'Téléphone', id.phone, '04 00 00 00 00' ) +
				input( 'identity.address', 'Adresse', id.address, '12 rue Exemple, 69002 Lyon' ) +
				logoField( 'identity' ) +
				'<label class="tb-input is-wide"><span>E-mail qui reçoit les messages du formulaire de contact</span><input type="email" value="' + esc( st.settings.contactEmail ) + '" data-setting="contactEmail"></label>' +
				'</div>' +
				'<div class="tb-actions"><button type="button" class="tb-btn" data-save-identity>Enregistrer</button></div>' +
				'<hr class="tb-sep">' +
				'<div class="tb-dash-grid">' +
				( st.form && st.form.active ?
					'<section class="tb-card"><h2>Formulaire de contact</h2><p>Créé avec WPForms et intégré à vos sections Contact : champs, message de confirmation et notifications se règlent dans WPForms.</p><a class="tb-btn tb-btn-ghost" href="' + esc( st.form.edit ) + '">' + icon( 'mail' ) + 'Modifier le formulaire</a></section>' :
					'<section class="tb-card"><h2>Formulaire de contact</h2><p>WPForms n’est pas actif : les sections Contact affichent un message à la place du formulaire. Relancez l’assistant pour l’installer.</p><button type="button" class="tb-btn tb-btn-ghost" data-rerun>Ouvrir l’assistant</button></section>' ) +
				'<section class="tb-card"><h2>En-tête et pied de page</h2><p>Nom, logo et coordonnées se règlent ci-dessus. Pour aller plus loin (menu, bouton, mise en page), ouvrez le personnalisateur d’Astra.</p><a class="tb-btn tb-btn-ghost" href="' + esc( T.customize ) + '">Personnaliser</a></section>' +
				'</div></div>';
		}
		return nav + '<div class="tb-panel"><div class="tb-intro"><h1>Options.</h1></div>' +
			'<div class="tb-option' + ( st.settings.animations ? ' is-on' : '' ) + '"><label class="tb-switch"><input type="checkbox" data-setting-toggle="animations"' + ( st.settings.animations ? ' checked' : '' ) + '><span></span></label><div><b>Animations d’apparition</b><small>S’applique aux sections ajoutées ensuite.</small></div></div>' +
			'<div class="tb-option' + ( st.settings.autoSpacing ? ' is-on' : '' ) + '"><label class="tb-switch"><input type="checkbox" data-setting-toggle="autoSpacing"' + ( st.settings.autoSpacing ? ' checked' : '' ) + '><span></span></label><div><b>Espacement automatique entre sections</b><small>Deux sections au même fond qui se suivent gardent un seul espace entre elles, au lieu de cumuler leurs marges. Appliqué dans l’éditeur Elementor, à l’ajout, au déplacement ou au changement de fond d’une section.</small></div></div>' +
			'<div class="tb-actions"><button type="button" class="tb-btn" data-save-settings>Enregistrer</button></div>' +
			'<hr class="tb-sep">' +
			'<div class="tb-dash-grid">' +
			'<section class="tb-card"><h2>Relancer l’assistant</h2><p>Recréer les pages, changer de mise en page ou repartir de zéro.</p><button type="button" class="tb-btn tb-btn-ghost" data-rerun>Ouvrir l’assistant</button></section>' +
			'<section class="tb-card"><h2>Charte Elementor</h2><p>Réinstalle les variables et classes « tb-… » si elles ont été supprimées ou modifiées par erreur.</p><button type="button" class="tb-btn tb-btn-ghost" data-reapply>Réappliquer la charte</button></section>' +
			'</div></div>';
	}

	/* ------------------------------------------------------------------ *
	 * Événements
	 * ------------------------------------------------------------------ */

	function setPath( obj, path, value ) {
		var parts = path.split( '.' );
		var o = obj;
		for ( var i = 0; i < parts.length - 1; i++ ) {
			o = o[ parts[ i ] ];
		}
		o[ parts[ parts.length - 1 ] ] = value;
	}

	function styleTarget( prefix ) {
		return prefix === 'plan' ? S.plan.style : S.draftStyle;
	}

	function bindLive() {
		root.querySelectorAll( '[data-bind]' ).forEach( function ( el ) {
			el.addEventListener( 'input', function () {
				var path = el.getAttribute( 'data-bind' );
				if ( path.indexOf( 'identity.' ) === 0 ) {
					S.identity[ path.slice( 9 ) ] = el.value;
				} else {
					setPath( S.plan, path, el.value );
				}
				if ( S.errors[ path ] && el.value.trim() ) {
					delete S.errors[ path ];
					var box = el.closest( '.tb-input' );
					box.classList.remove( 'has-error' );
					el.removeAttribute( 'aria-invalid' );
					var msg = box.querySelector( '.tb-input-error' );
					if ( msg ) {
						msg.remove();
					}
				}
			} );
		} );
		root.querySelectorAll( '[data-color-input]' ).forEach( function ( el ) {
			var parts = el.getAttribute( 'data-color-input' ).split( ':' );
			el.addEventListener( 'input', function () {
				if ( parts[ 0 ] === 'plan' ) {
					S.plan.colorsTouched = true;
				}
				var style = styleTarget( parts[ 0 ] );
				style[ parts[ 1 ] ] = el.value.toUpperCase();
				// Aperçu en direct, sans reconstruire la page (le sélecteur reste ouvert).
				var v = mockVars( style );
				var mock = root.querySelector( '.tb-mock' );
				if ( mock ) {
					Object.keys( v ).forEach( function ( k ) {
						mock.style.setProperty( '--m-' + k, v[ k ] );
					} );
				}
			} );
			el.addEventListener( 'change', render );
		} );
		var ct = root.querySelector( '[data-confirm-text]' );
		if ( ct ) {
			ct.focus();
			ct.addEventListener( 'input', function () {
				root.querySelector( '[data-confirm-ok]' ).disabled = ct.value.trim().toUpperCase() !== 'EFFACER';
			} );
		}
	}

	root.addEventListener( 'change', function ( e ) {
		var t = e.target;
		if ( EXT.change && EXT.change( t, e ) ) {
			return;
		}
		if ( t.matches( '[data-style-radio]' ) ) {
			var name = t.getAttribute( 'data-style-radio' );
			var prefix = name.indexOf( 'plan' ) === 0 ? 'plan' : 'dash';
			var key = name.replace( prefix, '' );
			styleTarget( prefix )[ key ] = t.value;
			if ( prefix === 'plan' && key === 'mode' ) {
				S.plan.colorsTouched = true;
			}
			render();
		} else if ( t.matches( '[data-page-toggle]' ) ) {
			var type = t.getAttribute( 'data-page-toggle' );
			S.plan.pages[ type ] = t.checked ? type + '-' + S.plan.layout : '';
			render();
		} else if ( t.matches( '[data-opt]' ) ) {
			S.plan[ t.getAttribute( 'data-opt' ) ] = t.checked;
			render();
		} else if ( t.matches( '[data-plugin]' ) ) {
			var slug = t.getAttribute( 'data-plugin' );
			S.plan.remove_plugins = S.plan.remove_plugins.filter( function ( s ) {
				return s !== slug;
			} );
			if ( t.checked ) {
				S.plan.remove_plugins.push( slug );
			}
			render();
		} else if ( t.matches( '[data-setting-toggle]' ) ) {
			S.status.settings[ t.getAttribute( 'data-setting-toggle' ) ] = t.checked;
		}
	} );

	root.addEventListener( 'click', function ( e ) {
		var t = e.target.closest( 'button, a' );
		if ( ! t ) {
			return;
		}
		if ( t.hasAttribute( 'data-live-device' ) ) {
			PV.device = t.getAttribute( 'data-live-device' );
			PV.el.querySelectorAll( '[data-live-device]' ).forEach( function ( x ) {
				var on = x.getAttribute( 'data-live-device' ) === PV.device;
				x.classList.toggle( 'is-on', on );
				x.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			} );
			layoutLive();
			return;
		}
		if ( t.hasAttribute( 'data-live-zoom' ) ) {
			toggleZoom( ! PV.zoom );
			return;
		}
		if ( t.hasAttribute( 'data-theme-pick' ) ) {
			var tt = styleTarget( t.getAttribute( 'data-prefix' ) );
			tt.theme = t.getAttribute( 'data-theme-pick' );
			tt.mode = tt.theme === 'sombre' ? 'sombre' : 'clair';
			render();
			return;
		}
		if ( EXT.click && EXT.click( t, e ) ) {
			return;
		}
		if ( t.hasAttribute( 'data-next' ) ) {
			if ( S.step === 0 && ! validateSite() ) {
				return;
			}
			if ( WIZ[ S.step ].ext && WIZ[ S.step ].ext.validate && ! WIZ[ S.step ].ext.validate() ) {
				return;
			}
			S.step = Math.min( S.step + 1, WIZ.length - 1 );
			render();
			window.scrollTo( 0, 0 );
		} else if ( t.hasAttribute( 'data-prev' ) ) {
			S.step = Math.max( S.step - 1, 0 );
			render();
		} else if ( t.hasAttribute( 'data-goto' ) ) {
			var to = parseInt( t.getAttribute( 'data-goto' ), 10 );
			if ( to > 0 && ! validateSite() ) {
				return;
			}
			S.step = to;
			render();
		} else if ( t.hasAttribute( 'data-launch' ) ) {
			if ( ! validateSite() ) {
				return;
			}
			launch();
		} else if ( t.hasAttribute( 'data-logo-pick' ) ) {
			pickLogo( t.getAttribute( 'data-logo-pick' ) );
		} else if ( t.hasAttribute( 'data-logo-remove' ) ) {
			var dl = t.getAttribute( 'data-logo-remove' ) === 'plan' ? S.plan.site : S.identity;
			dl.logo = 0;
			dl.logoUrl = '';
			dl.logoProfile = null;
			render();
		} else if ( t.hasAttribute( 'data-save-identity' ) ) {
			if ( ! ( S.identity.name || '' ).trim() ) {
				S.errors[ 'identity.name' ] = 'Indiquez le nom de votre entreprise.';
				render();
				return;
			}
			t.disabled = true;
			api( 'identity', { method: 'POST', body: { name: S.identity.name, tagline: S.identity.tagline || '', phone: S.identity.phone || '', address: S.identity.address || '', logo: S.identity.logo || 0 } } ).then( function () {
				return api( 'settings', { method: 'POST', body: { contactEmail: S.status.settings.contactEmail, animations: S.status.settings.animations, autoSpacing: S.status.settings.autoSpacing } } );
			} ).then( function () {
				toast( 'Identité enregistrée : en-tête et pied de page mis à jour.' );
				return load();
			} ).catch( function ( err ) {
				toast( err.message, 'error' );
				t.disabled = false;
			} );
		} else if ( t.hasAttribute( 'data-confirm-cancel' ) ) {
			S.confirm = null;
			render();
		} else if ( t.hasAttribute( 'data-confirm-ok' ) ) {
			start();
		} else if ( t.hasAttribute( 'data-palette' ) ) {
			if ( t.getAttribute( 'data-prefix' ) === 'plan' ) {
				S.plan.colorsTouched = true;
			}
			var target = styleTarget( t.getAttribute( 'data-prefix' ) );
			var id = t.getAttribute( 'data-palette' );
			var pal = ( S.status.palettes || [] ).filter( function ( x ) {
				return x.id === id;
			} )[ 0 ];
			target.palette = id;
			if ( pal ) {
				target.accent = pal.accent;
				target.accent2 = pal.accent2;
			} else if ( ! target.accent2 ) {
				target.accent2 = target.accent;
			}
			render();
		} else if ( t.hasAttribute( 'data-layout' ) ) {
			S.plan.layout = t.getAttribute( 'data-layout' );
			Object.keys( S.plan.pages ).forEach( function ( type ) {
				if ( S.plan.pages[ type ] ) {
					S.plan.pages[ type ] = type + '-' + S.plan.layout;
				}
			} );
			var set = ( S.status.sets || [] ).filter( function ( x ) {
				return x.id === S.plan.layout;
			} )[ 0 ];
			if ( set && set.style ) {
				Object.keys( set.style ).forEach( function ( k ) {
					var color = k === 'palette' || k === 'accent' || k === 'accent2' || k === 'mode';
					if ( ! color || ! S.plan.colorsTouched ) {
						S.plan.style[ k ] = set.style[ k ];
					}
				} );
			}
			render();
		} else if ( t.hasAttribute( 'data-retry' ) ) {
			S.running = true;
			runStep( parseInt( t.getAttribute( 'data-retry' ), 10 ) );
		} else if ( t.hasAttribute( 'data-skip' ) ) {
			var i = parseInt( t.getAttribute( 'data-skip' ), 10 );
			S.results[ S.steps[ i ].id ] = { state: 'done', message: 'Étape ignorée' };
			S.running = true;
			runStep( i + 1 );
		} else if ( t.hasAttribute( 'data-view' ) ) {
			S.view = t.getAttribute( 'data-view' );
			load();
		} else if ( t.hasAttribute( 'data-tab' ) ) {
			openTab( t.getAttribute( 'data-tab' ) );
			render();
			window.scrollTo( 0, 0 );
		} else if ( t.hasAttribute( 'data-sub' ) ) {
			var sp = t.getAttribute( 'data-sub' ).split( ':' );
			S.sub[ sp[ 0 ] ] = sp[ 1 ];
			if ( 'apparence' === sp[ 0 ] && 'charte' === sp[ 1 ] ) {
				S.draftStyle = clone( S.status.style );
			}
			render();
			window.scrollTo( 0, 0 );
		} else if ( t.hasAttribute( 'data-apply-style' ) ) {
			t.disabled = true;
			t.textContent = 'Application…';
			api( 'style', { method: 'POST', body: S.draftStyle } ).then( function () {
				toast( 'Style appliqué à tout le site.' );
				return load();
			} ).catch( function ( err ) {
				toast( err.message, 'error' );
				render();
			} );
		} else if ( t.hasAttribute( 'data-page-filter' ) ) {
			S.pageFilter = t.getAttribute( 'data-page-filter' );
			render();
		} else if ( t.hasAttribute( 'data-create' ) ) {
			var v = t.getAttribute( 'data-create' );
			t.disabled = true;
			t.textContent = 'Création…';
			api( 'pages', { method: 'POST', body: { variant: v } } ).then( function ( res ) {
				window.location.href = res.edit;
			} ).catch( function ( err ) {
				toast( err.message, 'error' );
				render();
			} );
		} else if ( t.hasAttribute( 'data-lib-cat' ) ) {
			S.libCat = t.getAttribute( 'data-lib-cat' );
			render();
		} else if ( t.hasAttribute( 'data-save-settings' ) ) {
			api( 'settings', { method: 'POST', body: { contactEmail: S.status.settings.contactEmail, animations: S.status.settings.animations, autoSpacing: S.status.settings.autoSpacing } } ).then( function () {
				toast( 'Réglages enregistrés.' );
				load();
			} ).catch( function ( err ) {
				toast( err.message, 'error' );
			} );
		} else if ( t.hasAttribute( 'data-rerun' ) ) {
			S.view = 'wizard';
			S.step = 0;
			initPlan();
			S.plan.reset = false;
			S.errors = {};
			render();
		} else if ( t.hasAttribute( 'data-reapply' ) ) {
			t.disabled = true;
			api( 'style', { method: 'POST', body: S.status.style } ).then( function () {
				toast( 'Charte réappliquée.' );
				load();
			} ).catch( function ( err ) {
				toast( err.message, 'error' );
				t.disabled = false;
			} );
		} else if ( t.hasAttribute( 'data-lib-retry' ) ) {
			S.libError = '';
			render();
		}
	} );

	root.addEventListener( 'input', function ( e ) {
		if ( e.target.matches( '[data-setting]' ) ) {
			S.status.settings[ e.target.getAttribute( 'data-setting' ) ] = e.target.value;
		}
		if ( EXT.input ) {
			EXT.input( e.target, e );
		}
	} );

	EXT.ctx = { S: S, T: T, api: api, esc: esc, icon: icon, toast: toast, render: render, load: load, input: input, tabHome: tabHome, identityNotice: identityNotice, openTab: openTab, styleSummary: styleSummary, root: root };
	if ( EXT.init ) {
		EXT.init( EXT.ctx );
	}

	load();
}() );
