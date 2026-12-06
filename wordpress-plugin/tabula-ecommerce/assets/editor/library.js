/**
 * Tabula — bibliothèque de sections et de pages dans l'éditeur Elementor.
 *
 * Ajoute un bouton à côté du « + » et du dossier des modèles dans chaque zone
 * « Glissez un widget ici », puis insère les éléments V4 natifs à l'endroit choisi.
 */
( function ( $ ) {
	'use strict';

	var C = window.TABULA_EDITOR || {};

	var LOGO = '<svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><rect x="2" y="2" width="16" height="16" rx="4.5" stroke="currentColor" stroke-width="1.8"/><path d="M6.4 7h7.2M10 7v7.2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>';
	var ICON_SEARCH = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>';
	var ICON_CLOSE = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>';
	var ICON_PLUS = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>';

	var state = {
		tab: 'sections',
		cat: 'all',
		type: 'all',
		level: 'all',
		set: 'all',
		q: '',
		ctx: null,
		busy: false,
	};
	var LEVELS = { simple: 'Simple', creatif: 'Créative', avance: 'Avancée' };
	var catalog = null;
	var $modal = null;

	/* ------------------------------------------------------------------ */

	function api( path ) {
		return fetch( C.rest + path, {
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': C.nonce },
		} ).then( function ( r ) {
			return r.json().catch( function () {
				return {};
			} ).then( function ( json ) {
				if ( ! r.ok ) {
					throw new Error( ( json && json.message ) || 'Erreur ' + r.status );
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

	function norm( s ) {
		return String( s || '' ).toLowerCase().normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' );
	}

	function loadCatalog() {
		if ( ! catalog ) {
			catalog = api( 'library' ).then( function ( lib ) {
				lib.byId = {};
				( lib.blocks || [] ).forEach( function ( b ) {
					lib.byId[ b.id ] = b;
				} );
				return lib;
			} ).catch( function ( e ) {
				catalog = null;
				throw e;
			} );
		}
		return catalog;
	}

	/* ------------------------------------------------------------------ *
	 * Titres des pages assortis au héros de l'accueil
	 * ------------------------------------------------------------------ */

	/**
	 * À l'enregistrement de la page d'accueil (jamais pendant les essais : seulement quand on
	 * enregistre), si son héros a un titre de page assorti que les autres pages n'ont pas encore,
	 * Tabula propose de l'appliquer, page par page. Une même proposition refusée ne revient pas.
	 */
	var watching = false;

	function watchSave() {
		if ( watching || ! window.$e || ! $e.commands || 'function' !== typeof $e.commands.on || ! C.canManage || ! C.frontPage ) {
			return;
		}
		watching = true;
		// Ouverture de l'accueil : son héros actuel sert de point de départ (s'il n'a jamais été retenu).
		var openedOnce = false;
		var opened = function ( doc ) {
			if ( ! openedOnce && doc && +doc.id === +C.frontPage ) {
				openedOnce = true;
				api( 'headers' + ( C.rest.indexOf( '?' ) !== -1 ? '&' : '?' ) + 'opened=1' ).catch( function () {} );
			}
		};
		if ( window.elementor && 'function' === typeof elementor.on ) {
			elementor.on( 'document:loaded', opened );
		}
		opened( window.elementor && elementor.documents && elementor.documents.getCurrent && elementor.documents.getCurrent() );
		var checking = false;
		$e.commands.on( 'run:after', function ( component, command, args, result ) {
			// « Enregistrer » (save/default, Ctrl+S) passe lui-même par save/update ou save/publish : on ne suit que ces deux-là.
			if ( 'document/save/update' !== command && 'document/save/publish' !== command ) {
				return;
			}
			var doc = ( args && args.document ) || ( window.elementor && elementor.documents && elementor.documents.getCurrent() );
			if ( checking || ! doc || +doc.id !== +C.frontPage || ( args && 'autosave' === args.status ) ) {
				return;
			}
			checking = true;
			Promise.resolve( result ).then( function () {
				// Le serveur compare le héros enregistré au précédent (et retient le nouveau).
				return api( 'headers' + ( C.rest.indexOf( '?' ) !== -1 ? '&' : '?' ) + 'saved=1' );
			} ).then( function ( h ) {
				if ( ! h ) {
					return;
				}
				// Nouvelle section en tête de l'accueil qui ne vient pas de la bibliothèque : on le dit.
				if ( h.other ) {
					notify( 'Nouvelle section en haut de l’accueil : elle ne vient pas des héros de la bibliothèque, aucun titre de page à assortir.' );
					return;
				}
				if ( ! h.changed ) {
					return;
				}
				if ( ! h.header ) {
					notify( 'Nouveau héros « ' + h.heroTitle + ' » : il n’a pas de titre de page équivalent.' );
					return;
				}
				var todo = ( h.pages || [] ).filter( function ( p ) {
					return p.ok && ! p.same;
				} );
				if ( todo.length ) {
					headersDialog( h );
				} else {
					notify( 'Nouveau héros « ' + h.heroTitle + ' » : les titres de vos pages sont déjà assortis.' );
				}
			} ).catch( function () {} ).then( function () {
				checking = false;
			} );
		} );
	}

	function headersDialog( h ) {
		var $d = $( '.tbh' );
		if ( ! $d.length ) {
			$d = $( '<div class="tbh" role="dialog" aria-modal="true" aria-label="Assortir les titres des pages"></div>' ).appendTo( document.body );
			$d.on( 'click', '[data-tbh-close]', function () {
				$d.prop( 'hidden', true );
			} );
			$d.on( 'click', '[data-tbh-apply]', function () {
				var ids = $d.find( 'input:checked' ).map( function () {
					return +this.value;
				} ).get();
				if ( ! ids.length ) {
					return;
				}
				var $b = $( this ).prop( 'disabled', true ).text( 'Application…' );
				fetch( C.rest + 'headers', {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'X-WP-Nonce': C.nonce, 'Content-Type': 'application/json' },
					body: JSON.stringify( { pages: ids } ),
				} ).then( function ( r ) {
					return r.json().then( function ( j ) {
						if ( ! r.ok ) {
							throw new Error( ( j && j.message ) || 'Erreur ' + r.status );
						}
						return j;
					} );
				} ).then( function ( res ) {
					$d.prop( 'hidden', true );
					notify( res.done && res.done.length ? 'Titre mis à jour : ' + res.done.join( ', ' ) : 'Aucune page modifiée' );
				} ).catch( function ( e ) {
					$b.prop( 'disabled', false ).text( 'Appliquer' );
					window.alert( 'Impossible d’appliquer : ' + e.message );
				} );
			} );
			$( document ).on( 'keydown.tabulah', function ( e ) {
				if ( 'Escape' === e.key && ! $d.prop( 'hidden' ) ) {
					e.stopPropagation(); // Pas l'action Échap d'Elementor en plus.
					$d.find( '[data-tbh-close]' ).first().trigger( 'click' );
				}
			} );
		}
		var pages = h.pages.filter( function ( p ) {
			return p.ok && ! p.same;
		} );
		$d.attr( 'data-key', h.hero + '>' + h.header ).html(
			'<div class="tbh-backdrop" data-tbh-close></div>' +
			'<div class="tbh-box">' +
				'<div class="tbh-head"><span class="tbl-logo">' + LOGO + '</span><b>Assortir les titres de vos pages ?</b>' +
				'<button type="button" class="tbh-x" data-tbh-close aria-label="Fermer">' + ICON_CLOSE + '</button></div>' +
				'<div class="tbh-body">' +
					( h.headerThumb ? '<img class="tbh-thumb" src="' + esc( h.headerThumb ) + '" alt="">' : '' ) +
					'<p>Votre accueil a un nouveau héros : <b>' + esc( h.heroTitle ) + '</b>' + ( 'dark' === h.tone ? ' (fond sombre)' : '' ) + '. Le titre de page de la même famille est <b>' + esc( h.headerTitle ) + '</b>' + ( false === h.sameTone ? ' (il n’existe pas sur ce fond : il garde le sien).' : ', dans le même fond.' ) + '</p>' +
					'<p class="tbh-hint">Il remplace le titre des pages cochées. Vos textes (libellé, titre, introduction) et votre photo sont gardés ; chaque page conserve une révision.</p>' +
					'<div class="tbh-pages">' + pages.map( function ( p ) {
						return '<label><input type="checkbox" value="' + p.id + '" checked><span>' + esc( p.title ) + '</span></label>';
					} ).join( '' ) + '</div>' +
				'</div>' +
				'<div class="tbh-foot"><button type="button" class="tbh-btn tbh-ghost" data-tbh-close>Pas maintenant</button><button type="button" class="tbh-btn" data-tbh-apply>Appliquer</button></div>' +
			'</div>'
		).prop( 'hidden', false );
		setTimeout( function () {
			$d.find( '[data-tbh-apply]' ).trigger( 'focus' );
		}, 30 );
	}

	$( window ).on( 'elementor:init', function () {
		setTimeout( watchSave, 0 );
	} );
	if ( window.$e && window.elementor ) {
		watchSave();
	}

	function notify( message ) {
		try {
			if ( window.elementor && elementor.notifications && elementor.notifications.showToast ) {
				elementor.notifications.showToast( { message: message } );
			}
		} catch ( e ) {}
	}

	/* ------------------------------------------------------------------ *
	 * Bouton dans la zone d'ajout
	 * ------------------------------------------------------------------ */

	var registered = false;

	function register() {
		if ( registered || ! window.elementor || ! elementor.hooks || ! window.Marionette ) {
			return;
		}
		registered = true;

		var TabulaBehavior = Marionette.Behavior.extend( {
			events: {
				'click .e-tabula-button': 'onTabulaClick',
			},
			onRender: function () {
				var view = this.view;
				var $btn = $( '<button>', {
					type: 'button',
					class: 'elementor-add-section-area-button e-tabula-button',
					title: 'Bibliothèque Tabula',
					'aria-label': 'Bibliothèque Tabula',
					'data-tooltip': 'Bibliothèque Tabula',
				} ).html( LOGO );
				// Après les autres comportements : le bouton se place juste après le dossier.
				Promise.resolve().then( function () {
					if ( view.isDestroyed || view.$el.find( '.e-tabula-button' ).length ) {
						return;
					}
					var $anchor = view.$el.find( '.elementor-add-template-button' ).first();
					if ( ! $anchor.length ) {
						$anchor = view.$el.find( '.elementor-add-section-button' ).first();
					}
					$anchor.after( $btn );
				} );
			},
			onTabulaClick: function ( event ) {
				event.preventDefault();
				event.stopPropagation();
				var at = this.view.getOption( 'at' );
				open( { at: 'number' === typeof at ? at : undefined, view: this.view } );
			},
		} );

		elementor.hooks.addFilter( 'views/add-section/behaviors', function ( behaviors ) {
			behaviors.tabula = { behaviorClass: TabulaBehavior };
			return behaviors;
		} );
	}

	$( window ).on( 'elementor:loaded', register );
	$( window ).on( 'elementor:init', function () {
		register();
		// Précharge le catalogue pour une ouverture instantanée.
		setTimeout( function () {
			loadCatalog().catch( function () {} );
		}, 2500 );
	} );
	if ( window.elementor && elementor.hooks ) {
		register();
	}

	/* ------------------------------------------------------------------ *
	 * Fenêtre de la bibliothèque
	 * ------------------------------------------------------------------ */

	function build() {
		if ( $modal ) {
			return;
		}
		$modal = $(
			'<div class="tbl" role="dialog" aria-modal="true" aria-label="Bibliothèque Tabula" hidden>' +
				'<div class="tbl-backdrop" data-tbl-close></div>' +
				'<div class="tbl-box">' +
					'<header class="tbl-head">' +
						'<div class="tbl-brand"><span class="tbl-logo">' + LOGO + '</span><b>Tabula</b></div>' +
						'<nav class="tbl-tabs" role="tablist">' +
							'<button type="button" role="tab" data-tbl-tab="sections">Sections</button>' +
							'<button type="button" role="tab" data-tbl-tab="pages">Pages complètes</button>' +
						'</nav>' +
							'<label class="tbl-search">' + ICON_SEARCH + '<input type="search" placeholder="Rechercher…" autocomplete="off" spellcheck="false"></label>' +
						'<button type="button" class="tbl-close" data-tbl-close aria-label="Fermer">' + ICON_CLOSE + '</button>' +
					'</header>' +
					'<div class="tbl-body">' +
						'<aside class="tbl-side"></aside>' +
						'<main class="tbl-main"></main>' +
					'</div>' +
				'</div>' +
			'</div>'
		);
		$( document.body ).append( $modal );

		$modal.on( 'click', '[data-tbl-close]', function () {
			close();
		} );
		$modal.on( 'click', '[data-tbl-tab]', function () {
			state.tab = $( this ).attr( 'data-tbl-tab' );
			state.q = '';
			$modal.find( '.tbl-search input' ).val( '' );
			render();
		} );
		$modal.on( 'click', '[data-tbl-cat]', function () {
			state.cat = $( this ).attr( 'data-tbl-cat' );
			render();
			$modal.find( '.tbl-main' ).scrollTop( 0 );
		} );
		$modal.on( 'click', '[data-tbl-type]', function () {
			state.type = $( this ).attr( 'data-tbl-type' );
			render();
			$modal.find( '.tbl-main' ).scrollTop( 0 );
		} );
		$modal.on( 'click', '[data-tbl-level]', function () {
			state.level = $( this ).attr( 'data-tbl-level' );
			renderMain();
			$modal.find( '.tbl-main' ).scrollTop( 0 );
		} );
		$modal.on( 'click', '[data-tbl-set]', function () {
			state.set = $( this ).attr( 'data-tbl-set' );
			renderMain();
			$modal.find( '.tbl-main' ).scrollTop( 0 );
		} );
		$modal.on( 'input', '.tbl-search input', function () {
			state.q = this.value;
			renderMain();
		} );
		$modal.on( 'click', '[data-tbl-insert]', function () {
			insert( $( this ) );
		} );
		$( document ).on( 'keydown.tabula', function ( e ) {
			if ( 'Escape' === e.key && $modal && ! $modal.prop( 'hidden' ) ) {
				e.stopPropagation();
				if ( ! state.busy ) {
					close();
				}
			}
		} );
	}

	function open( ctx ) {
		if ( state.busy ) {
			return; // Insertion en cours : sa position ne doit pas changer.
		}
		build();
		state.ctx = ctx || {};
		state.opener = document.activeElement;
		$modal.prop( 'hidden', false );
		$( document.body ).addClass( 'tbl-open' );
		renderLoading();
		loadCatalog().then( function () {
			render();
			setTimeout( function () {
				$modal.find( '.tbl-search input' ).trigger( 'focus' );
			}, 30 );
		} ).catch( function ( e ) {
			$modal.find( '.tbl-side' ).empty();
			$modal.find( '.tbl-main' ).html( '<div class="tbl-empty"><b>La bibliothèque n’a pas pu être chargée.</b><span>' + esc( e.message ) + '</span></div>' );
		} );
	}

	function close( force ) {
		if ( ! $modal || ( state.busy && ! force ) ) {
			return;
		}
		$modal.prop( 'hidden', true );
		$( document.body ).removeClass( 'tbl-open' );
		try {
			if ( state.opener && state.opener.focus ) {
				state.opener.focus();
			}
		} catch ( e ) {}
	}

	function renderLoading() {
		$modal.find( '[data-tbl-tab]' ).each( function () {
			$( this ).toggleClass( 'is-on', $( this ).attr( 'data-tbl-tab' ) === state.tab ).attr( 'aria-selected', $( this ).attr( 'data-tbl-tab' ) === state.tab );
		} );
		$modal.find( '.tbl-side' ).html( '' );
		$modal.find( '.tbl-main' ).html( '<div class="tbl-loading"><span></span></div>' );
	}

	function render() {
		loadCatalog().then( function ( lib ) {
			$modal.find( '[data-tbl-tab]' ).each( function () {
				var on = $( this ).attr( 'data-tbl-tab' ) === state.tab;
				$( this ).toggleClass( 'is-on', on ).attr( 'aria-selected', on );
			} );
			$modal.find( '.tbl-search input' ).attr( 'placeholder', 'sections' === state.tab ? 'Rechercher une section…' : 'Rechercher une page…' );
			$modal.find( '.tbl-side' ).html( 'sections' === state.tab ? sideSections( lib ) : sidePages( lib ) );
			renderMain();
		} );
	}

	function sideSections( lib ) {
		var html = '<button type="button" data-tbl-cat="all" class="' + ( 'all' === state.cat ? 'is-on' : '' ) + '">Toutes les sections<span>' + lib.blocks.length + '</span></button>';
		lib.categories.forEach( function ( c ) {
			html += '<button type="button" data-tbl-cat="' + esc( c.slug ) + '" class="' + ( state.cat === c.slug ? 'is-on' : '' ) + '">' + esc( c.label ) + '<span>' + c.count + '</span></button>';
		} );
		return html + '<p class="tbl-side-note">Toutes les sections partagent les mêmes variables et classes : elles s’assemblent dans n’importe quel ordre et prennent le style de votre site (les aperçus sont au style par défaut).</p>';
	}

	function sidePages( lib ) {
		var counts = {};
		lib.pages.forEach( function ( p ) {
			counts[ p.page ] = ( counts[ p.page ] || 0 ) + 1;
		} );
		var html = '<button type="button" data-tbl-type="all" class="' + ( 'all' === state.type ? 'is-on' : '' ) + '">Toutes les pages<span>' + lib.pages.length + '</span></button>';
		Object.keys( lib.pageTypes ).forEach( function ( t ) {
			if ( counts[ t ] ) {
				html += '<button type="button" data-tbl-type="' + esc( t ) + '" class="' + ( state.type === t ? 'is-on' : '' ) + '">' + esc( lib.pageTypes[ t ] ) + '<span>' + counts[ t ] + '</span></button>';
			}
		} );
		return html + '<p class="tbl-side-note">Une page complète ajoute toutes ses sections à la suite, à l’endroit choisi.</p>';
	}

	function renderMain() {
		loadCatalog().then( function ( lib ) {
			var q = norm( state.q.trim() );
			var html = '';
			if ( 'sections' === state.tab ) {
				var labels = {};
				lib.categories.forEach( function ( c ) {
					labels[ c.slug ] = c.label;
				} );
				var inCat = lib.blocks.filter( function ( b ) {
					if ( q ) {
						return norm( b.title + ' ' + ( b.tags || [] ).join( ' ' ) + ' ' + labels[ b.cat ] + ' ' + ( LEVELS[ b.level ] || '' ) ).indexOf( q ) !== -1;
					}
					return 'all' === state.cat || b.cat === state.cat;
				} );
				var blocks = inCat.filter( function ( b ) {
					return 'all' === state.level || b.level === state.level;
				} );
				html += levelBar( inCat );
				if ( ! blocks.length ) {
					html += empty();
				} else if ( q || 'all' !== state.cat ) {
					html += '<div class="tbl-grid">' + blocks.map( function ( b ) {
						return blockItem( b, labels );
					} ).join( '' ) + '</div>';
				} else {
					lib.categories.forEach( function ( c ) {
						var list = blocks.filter( function ( b ) {
							return b.cat === c.slug;
						} );
						if ( list.length ) {
							html += '<section class="tbl-group"><h3>' + esc( c.label ) + '<span>' + list.length + '</span></h3><div class="tbl-grid">' + list.map( function ( b ) {
								return blockItem( b, labels );
							} ).join( '' ) + '</div></section>';
						}
					} );
				}
			} else {
				var inType = lib.pages.filter( function ( p ) {
					if ( q ) {
						return norm( p.title + ' ' + p.desc ).indexOf( q ) !== -1;
					}
					return 'all' === state.type || p.page === state.type;
				} );
				var pages = inType.filter( function ( p ) {
					return 'all' === state.set || p.set === state.set;
				} );
				html = setBar( lib, inType ) + ( pages.length ? '<div class="tbl-pages">' + pages.map( pageItem ).join( '' ) + '</div>' : empty() );
			}
			$modal.find( '.tbl-main' ).html( html );
			masonry();
		} );
	}

	/**
	 * Aperçus en colonnes sans trous (maçonnerie), dans l'ordre de lecture : chaque carte va dans la
	 * colonne la moins haute, de gauche à droite. Les hauteurs sont connues avant le chargement des
	 * images (proportions réservées) : la disposition ne bouge pas pendant le chargement.
	 */
	var GAP = 16;
	var MIN_COL = 280;
	function masonry() {
		if ( ! $modal || $modal.prop( 'hidden' ) ) {
			return;
		}
		$modal.find( '.tbl-grid' ).each( function () {
			layout( this );
		} );
	}

	function layout( grid ) {
		var items = grid.tbItems || ( grid.tbItems = Array.prototype.slice.call( grid.querySelectorAll( '.tbl-item' ) ) );
		var width = grid.clientWidth;
		if ( ! width || ! items.length ) {
			return;
		}
		var n = Math.max( 1, Math.floor( ( width + GAP ) / ( MIN_COL + GAP ) ) );
		if ( grid.tbCols === n ) {
			return;
		}
		grid.tbCols = n;
		// Mesure à la largeur d'une colonne, dans la grille simple.
		grid.classList.remove( 'is-masonry' );
		grid.style.gridTemplateColumns = 'repeat(' + n + ', minmax(0, 1fr))';
		items.forEach( function ( item ) {
			grid.appendChild( item );
		} );
		$( grid ).children( '.tbl-col' ).remove();
		if ( n < 2 ) {
			return;
		}
		var heights = items.map( function ( item ) {
			return item.offsetHeight;
		} );
		var cols = [];
		var sums = [];
		for ( var i = 0; i < n; i++ ) {
			cols.push( $( '<div class="tbl-col"></div>' )[ 0 ] );
			sums.push( 0 );
		}
		items.forEach( function ( item, i ) {
			// Colonne la moins haute ; à quelques pixels près, la plus à gauche (ordre de lecture).
			var k = 0;
			for ( var c = 1; c < n; c++ ) {
				if ( sums[ c ] < sums[ k ] - 8 ) {
					k = c;
				}
			}
			cols[ k ].appendChild( item );
			sums[ k ] += heights[ i ] + GAP;
		} );
		grid.style.gridTemplateColumns = '';
		cols.forEach( function ( col ) {
			grid.appendChild( col );
		} );
		grid.classList.add( 'is-masonry' );
	}

	var relayout = null;
	$( window ).on( 'resize', function () {
		clearTimeout( relayout );
		relayout = setTimeout( masonry, 120 );
	} );

	function levelBar( list ) {
		var counts = { all: list.length };
		list.forEach( function ( b ) {
			counts[ b.level ] = ( counts[ b.level ] || 0 ) + 1;
		} );
		var html = '<div class="tbl-filter" role="group" aria-label="Niveau"><button type="button" data-tbl-level="all" class="' + ( 'all' === state.level ? 'is-on' : '' ) + '">Tous les niveaux<span>' + counts.all + '</span></button>';
		Object.keys( LEVELS ).forEach( function ( k ) {
			html += '<button type="button" data-tbl-level="' + k + '" class="' + ( state.level === k ? 'is-on' : '' ) + '"><i class="tbl-dot is-' + k + '"></i>' + LEVELS[ k ] + '<span>' + ( counts[ k ] || 0 ) + '</span></button>';
		} );
		return html + '<p>Simple : l’essentiel, vite rempli · Créative : un geste fort · Avancée : composition riche</p></div>';
	}

	/** Filtre des pages par style de site. */
	function setBar( lib, list ) {
		var sets = {};
		list.forEach( function ( p ) {
			if ( p.set ) {
				sets[ p.set ] = sets[ p.set ] || { label: p.label, count: 0 };
				sets[ p.set ].count++;
			}
		} );
		var html = '<div class="tbl-filter" role="group" aria-label="Style"><button type="button" data-tbl-set="all" class="' + ( 'all' === state.set ? 'is-on' : '' ) + '">Tous les styles<span>' + list.length + '</span></button>';
		Object.keys( sets ).forEach( function ( k ) {
			html += '<button type="button" data-tbl-set="' + esc( k ) + '" class="' + ( state.set === k ? 'is-on' : '' ) + '">' + esc( sets[ k ].label ) + '<span>' + sets[ k ].count + '</span></button>';
		} );
		return html + '</div>';
	}

	/** Aperçu : sa place est réservée (proportions connues) et un fond animé patiente pendant le chargement. */
	function thumb( url, label, ratio ) {
		var style = ratio ? ' style="aspect-ratio:' + ratio + '"' : '';
		return url ?
			'<span class="tbl-thumb is-loading"' + style + '><img src="' + esc( url ) + '" alt="" loading="lazy" decoding="async" onload="this.parentNode.classList.remove(\'is-loading\')" onerror="this.parentNode.classList.remove(\'is-loading\')"></span>' :
			'<span class="tbl-thumb is-empty"><span>' + esc( label ) + '</span></span>';
	}

	function blockItem( b, labels ) {
		return '<button type="button" class="tbl-item' + ( b.dark ? ' is-dark' : '' ) + '" data-tbl-insert data-kind="block" data-id="' + esc( b.id ) + '" data-title="' + esc( b.title ) + '">' +
			thumb( b.thumb, b.title, b.thumbRatio ) +
			'<span class="tbl-meta"><b>' + esc( b.title ) + '</b><small>' + esc( labels[ b.cat ] || '' ) + ( LEVELS[ b.level ] ? ' · <i class="tbl-dot is-' + esc( b.level ) + '"></i>' + LEVELS[ b.level ] : '' ) + '</small></span>' +
			'<span class="tbl-add">' + ICON_PLUS + '<em>Insérer</em></span>' +
			'</button>';
	}

	function pageItem( p ) {
		return '<button type="button" class="tbl-item tbl-page" data-tbl-insert data-kind="page" data-id="' + esc( p.id ) + '" data-title="' + esc( p.title ) + '">' +
			thumb( p.thumb, p.title ) +
			'<span class="tbl-meta"><b>' + esc( p.title ) + '</b><small>' + esc( p.desc ) + '</small><small class="tbl-count">' + p.count + ' sections</small></span>' +
			'<span class="tbl-add">' + ICON_PLUS + '<em>Insérer la page</em></span>' +
			'</button>';
	}

	function empty() {
		return '<div class="tbl-empty"><b>Aucun résultat</b><span>Essayez un autre mot : « photo », « avis », « tarifs », « équipe »…</span></div>';
	}

	/* ------------------------------------------------------------------ *
	 * Insertion
	 * ------------------------------------------------------------------ */

	/** Identifiants des classes globales utilisées (hors styles locaux des éléments). */
	function globalClassIds( elements ) {
		var ids = {};
		( function walk( list ) {
			( list || [] ).forEach( function ( el ) {
				var cls = el.settings && el.settings.classes && el.settings.classes.value;
				if ( Array.isArray( cls ) ) {
					cls.forEach( function ( id ) {
						if ( ! ( el.styles && el.styles[ id ] ) ) {
							ids[ id ] = true;
						}
					} );
				}
				walk( el.elements );
			} );
		}( elements ) );
		return Object.keys( ids );
	}

	/**
	 * L'éditeur ne charge que les classes déjà présentes dans la page :
	 * on charge celles de la section avant de l'insérer, pour un rendu immédiat.
	 */
	function preloadClasses( elements ) {
		var gc = window.elementorV2 && window.elementorV2.editorGlobalClasses;
		var ids = globalClassIds( elements );
		if ( ! ids.length || ! gc || 'function' !== typeof gc.loadExistingClasses ) {
			return Promise.resolve();
		}
		return Promise.resolve( gc.loadExistingClasses( ids ) ).catch( function () {} );
	}

	function insert( $item ) {
		if ( state.busy ) {
			return;
		}
		if ( ! C.atomic ) {
			window.alert( 'Les éléments Elementor V4 ne sont pas activés sur ce site. Lancez l’assistant Tabula pour les activer.' );
			return;
		}
		state.busy = true;
		var ctx = state.ctx || {}; // Position figée au clic.
		$item.addClass( 'is-loading' );
		$modal.addClass( 'is-busy' );

		var kind = $item.attr( 'data-kind' );
		var id = $item.attr( 'data-id' );
		var title = $item.attr( 'data-title' );

		api( 'library/' + ( 'page' === kind ? 'page' : 'block' ) + '/' + encodeURIComponent( id ) ).then( function ( res ) {
			return preloadClasses( ( res && res.elements ) || [] ).then( function () {
				return res;
			} );
		} ).then( function ( res ) {
			var elements = ( res && res.elements ) || [];
			if ( ! elements.length ) {
				throw new Error( 'Section vide.' );
			}
			var container = elementor.getPreviewContainer();
			var at = 'number' === typeof ctx.at ? ctx.at : undefined;
			var first = null;

			var logId = $e.internal( 'document/history/start-log', {
				type: 'import',
				title: 'Tabula · ' + title,
			} );
			try {
				elements.forEach( function ( model, i ) {
					var created = $e.run( 'document/elements/create', {
						container: container,
						model: model,
						options: { at: undefined === at ? undefined : at + i },
					} );
					if ( ! first ) {
						first = Array.isArray( created ) ? created[ 0 ] : created;
					}
				} );
			} finally {
				$e.internal( 'document/history/end-log', { id: logId } );
			}

			var view = ctx.view;
			if ( view && undefined !== at && ! view.isDestroyed ) {
				view.destroy();
			}
			close( true ); // Insertion terminée.
			notify( 'page' === kind ? 'Page « ' + title + ' » ajoutée' : 'Section « ' + title + ' » ajoutée' );

			if ( first && first.view && first.view.$el ) {
				setTimeout( function () {
					try {
						elementor.helpers.scrollToView( first.view.$el, 200 );
					} catch ( e ) {
						first.view.$el[ 0 ].scrollIntoView( { behavior: 'smooth', block: 'start' } );
					}
				}, 60 );
			}
		} ).catch( function ( e ) {
			window.alert( 'Insertion impossible : ' + e.message );
		} ).then( function () {
			state.busy = false;
			$item.removeClass( 'is-loading' );
			if ( $modal ) {
				$modal.removeClass( 'is-busy' );
			}
		} );
	}
}( jQuery ) );
