/**
 * Tabula — espacement automatique entre sections, dans l'éditeur Elementor.
 *
 * Deux sections Tabula qui se suivent avec le même fond uni (ni photo, ni dégradé, ni filet
 * entre elles) partagent un seul espace : la plus grande de leurs deux marges intérieures
 * reste, l'autre passe à zéro. Les marqueurs sont des classes globales (tb-flush-top,
 * tb-flush-bottom) enregistrées avec la page : le site public est identique à l'éditeur.
 * tb-flush-top-light et tb-flush-bottom-light font de même pour le thème Light seulement, où
 * les sections sombres deviennent gris clair comme leurs voisines grises.
 *
 * Recalculé après chaque changement (ajout, déplacement, suppression, changement de fond,
 * annuler / rétablir), d'après le rendu réel des sections : un fond ou une marge modifiés à la
 * main dans Elementor sont donc pris en compte. Même règle que Tabula_Spacing::join(), qui
 * recalcule aussi les marqueurs à chaque affichage de la page sur le site.
 */
( function () {
	'use strict';

	var C = ( window.TABULA_EDITOR || {} ).spacing || {};
	var TOP = C.top;
	var BOTTOM = C.bottom;
	// Thème Light : les sections sombres y deviennent gris clair, comme leurs voisines grises.
	var LTOP = C.light_top || '';
	var LBOTTOM = C.light_bottom || '';
	var MARKERS = [ TOP, BOTTOM, LTOP, LBOTTOM ].filter( Boolean );
	var ENABLED = !! C.enabled;
	var timer = null;
	var observer = null;
	var running = false;

	if ( ! TOP || ! BOTTOM ) {
		return;
	}

	function previewDoc() {
		var frame = window.elementor && window.elementor.$preview && window.elementor.$preview[ 0 ];
		return frame ? frame.contentDocument : null;
	}

	function classesOf( container ) {
		var value = container.settings && container.settings.get( 'classes' );
		return value && Array.isArray( value.value ) ? value.value.slice() : [];
	}

	/**
	 * Styles des marqueurs dans l'aperçu : Elementor n'imprime que les classes déjà utilisées
	 * par la page ; une fois l'éditeur prêt, on lui demande de charger les nôtres.
	 */
	function preload() {
		var gc = window.elementorV2 && window.elementorV2.editorGlobalClasses;
		if ( gc && 'function' === typeof gc.loadExistingClasses ) {
			Promise.resolve( gc.loadExistingClasses( MARKERS ) ).catch( function () {} );
		}
	}

	/** Couleur calculée d'une variable de la charte dans l'aperçu (comparable à getComputedStyle). */
	var charterCache = {};
	function charter( win, name ) {
		if ( undefined === charterCache[ name ] ) {
			var probe = win.document.createElement( 'div' );
			probe.style.backgroundColor = 'var(' + name + ')';
			win.document.body.appendChild( probe );
			charterCache[ name ] = win.getComputedStyle( probe ).backgroundColor;
			probe.remove();
		}
		return charterCache[ name ];
	}

	var NAMES = [ 'tb-flush-top', 'tb-flush-bottom', 'tb-flush-top-light', 'tb-flush-bottom-light' ];

	/** Mesure une section telle qu'elle serait sans les marqueurs Tabula (marges d'origine). */
	function measure( container, win ) {
		var el = container.view && container.view.el;
		if ( ! el || ! el.isConnected ) {
			return null;
		}
		var had = NAMES.filter( function ( n ) {
			return el.classList.contains( n );
		} );
		had.forEach( function ( n ) {
			el.classList.remove( n );
		} );
		var cs = win.getComputedStyle( el );
		var m = {
			container: container,
			tabula: el.classList.contains( 'tb-section' ),
			shown: 'none' !== cs.display,
			top: parseFloat( cs.paddingTop ) || 0,
			bottom: parseFloat( cs.paddingBottom ) || 0,
			// Fond uni : une couleur seule. Photo, image ou dégradé font une bande à part.
			bg: 'none' === cs.backgroundImage ? cs.backgroundColor : null,
			light: null,
			lineTop: parseFloat( cs.borderTopWidth ) || 0,
			lineBottom: parseFloat( cs.borderBottomWidth ) || 0,
			want: { top: false, bottom: false, ltop: false, lbottom: false },
		};
		// Fond en thème Light : sections grises et sombres au même gris clair ; photo à part, et
		// section sombre restée hors thème (tb-hors-theme) aussi.
		if ( m.tabula && ! el.classList.contains( 'tb-on-photo' ) ) {
			if ( el.classList.contains( 'tb-bg-contrast' ) ) {
				m.light = el.classList.contains( 'tb-hors-theme' ) ? null : 'surface';
			} else {
				m.light = m.bg && m.bg === charter( win, '--tb-surface' ) ? 'surface' : m.bg;
			}
		}
		had.forEach( function ( n ) {
			el.classList.add( n );
		} );
		return m;
	}

	function update() {
		timer = null;
		charterCache = {}; // Couleurs relues à chaque passage (thème ou palette changés).
		var doc = previewDoc();
		var root = window.elementor && window.elementor.getPreviewContainer && window.elementor.getPreviewContainer();
		if ( ! doc || ! root || ! root.children ) {
			return;
		}
		running = true;
		try {
			var win = doc.defaultView;
			var list = Array.prototype.slice.call( root.children ).map( function ( c ) {
				return measure( c, win );
			} ).filter( function ( m ) {
				return m && m.shown;
			} );

			if ( ENABLED ) {
				for ( var i = 1; i < list.length; i++ ) {
					var a = list[ i - 1 ];
					var b = list[ i ];
					var same = a.bg && a.bg === b.bg;
					var light = ! same && LTOP && LBOTTOM && a.light && a.light === b.light;
					if ( a.tabula && b.tabula && ( same || light ) && ! a.lineBottom && ! b.lineTop ) {
						var keyTop = light ? 'ltop' : 'top';
						var keyBottom = light ? 'lbottom' : 'bottom';
						// La plus petite des deux marges disparaît : il reste la plus grande, réglée
						// sur la section ou venue de la classe. Une marge nulle (panneau ou photo
						// posé sur le bord) laisse simplement celle de la voisine.
						if ( a.bottom <= b.top ) {
							if ( a.bottom > 0 ) {
								a.want[ keyBottom ] = true;
							}
						} else if ( b.top > 0 ) {
							b.want[ keyTop ] = true;
						}
					}
				}
			}

			var added = false;
			var changed = false;
			list.forEach( function ( m ) {
				var current = classesOf( m.container );
				var next = current.filter( function ( id ) {
					return MARKERS.indexOf( id ) < 0;
				} );
				[ [ 'top', TOP ], [ 'bottom', BOTTOM ], [ 'ltop', LTOP ], [ 'lbottom', LBOTTOM ] ].forEach( function ( w ) {
					if ( m.want[ w[ 0 ] ] && w[ 1 ] ) {
						next.push( w[ 1 ] );
						added = added || current.indexOf( w[ 1 ] ) < 0;
					}
				} );
				if ( next.join( ' ' ) !== current.join( ' ' ) ) {
					changed = true;
					// Commande interne d'Elementor : pas d'étape en plus dans l'historique.
					window.$e.internal( 'document/elements/set-settings', {
						container: m.container,
						settings: { classes: { $$type: 'classes', value: next } },
					} );
				}
			} );
			if ( added ) {
				preload(); // Un marqueur pas encore utilisé par la page : ses styles dans l'aperçu.
			}
			if ( changed ) {
				// La commande interne ne signale pas de modification : sans ça, « Publier » resterait grisé
				// et l'espacement vu dans l'éditeur ne serait jamais enregistré.
				window.$e.internal( 'document/save/set-is-modified', { status: true } );
			}
		} catch ( e ) {
			// Jamais bloquant pour l'éditeur.
		}
		running = false;
		if ( observer ) {
			observer.takeRecords(); // Nos propres changements ne relancent pas le calcul.
		}
	}

	function schedule() {
		if ( running ) {
			return;
		}
		clearTimeout( timer );
		timer = setTimeout( update, 300 );
	}

	function watch() {
		var doc = previewDoc();
		if ( ! doc || ! doc.body ) {
			return;
		}
		if ( observer ) {
			observer.disconnect();
		}
		// Seuls comptent les sections (ajout, déplacement, suppression, classes d'une section) et les
		// styles réécrits : le survol ou la sélection d'un élément interne ne relance pas le calcul.
		observer = new MutationObserver( function ( records ) {
			for ( var i = 0; i < records.length; i++ ) {
				var t = records[ i ].target;
				if ( 'attributes' !== records[ i ].type || ( t.classList && t.classList.contains( 'elementor-element' ) && t.parentElement && ! t.parentElement.closest( '.elementor-element' ) ) ) {
					schedule();
					return;
				}
			}
		} );
		// Sections ajoutées, déplacées ou supprimées ; classes changées ; styles locaux (fond) réécrits.
		observer.observe( doc.body, { childList: true, subtree: true, attributes: true, attributeFilter: [ 'class' ] } );
		if ( doc.head ) {
			observer.observe( doc.head, { childList: true, subtree: true, characterData: true } );
		}
		preload();
		schedule();
	}

	var started = false;

	function init() {
		if ( started || ! window.elementor || 'function' !== typeof window.elementor.on ) {
			return;
		}
		started = true;
		window.elementor.on( 'preview:loaded', watch );
		// Enregistrement juste après une modification (moins de 300 ms) : le calcul en attente passe avant.
		if ( window.$e && window.$e.commands && 'function' === typeof window.$e.commands.on ) {
			window.$e.commands.on( 'run:before', function ( component, command ) {
				if ( timer && ( 'document/save/update' === command || 'document/save/publish' === command ) ) {
					clearTimeout( timer );
					update();
				}
			} );
		}
		if ( previewDoc() && previewDoc().readyState === 'complete' ) {
			watch();
		}
	}

	if ( window.jQuery ) {
		window.jQuery( window ).on( 'elementor:init', init );
	}
	init();
}() );
