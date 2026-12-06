/**
 * Icônes Lucide (Tabula) dans la fenêtre d'icônes d'Elementor : libellés en français.
 *
 * Elementor affiche et cherche chaque icône par son nom (« house maison accueil »). Ces noms sont
 * figés (ils servent de classes aux icônes déjà posées) ; on remplace seulement le libellé affiché
 * et cherché : « Maison accueil · house », plus les mots sans accents (« telephone », « fleche »,
 * « coeur ») pour qu'une recherche tapée sans accents trouve aussi l'icône.
 */
( function () {
	'use strict';
	const cfg = window.TABULA_ICONS || {};
	let labels = null;

	const apply = ( lib ) => {
		if ( ! labels || ! lib || cfg.library !== lib.name || ! lib.icons || Array.isArray( lib.icons ) ) {
			return;
		}
		Object.keys( lib.icons ).forEach( ( key ) => {
			const icon = lib.icons[ key ];
			if ( icon && 'object' === typeof icon && labels[ key ] ) {
				icon.name = labels[ key ];
			}
		} );
	};

	const applyAll = () => ( window.elementor?.config?.icons?.libraries || [] ).forEach( apply );

	// La bibliothèque est mise en forme par Elementor au premier affichage de la fenêtre, puis enregistrée :
	// on complète les libellés à ce moment-là.
	const hook = () => {
		const store = window.elementor?.iconManager?.store;
		if ( ! store || 'function' !== typeof store.save ) {
			return false;
		}
		if ( ! store.tbLabels ) {
			const save = store.save.bind( store );
			store.save = ( lib ) => {
				apply( lib );
				return save( lib );
			};
			store.tbLabels = true;
		}
		return true;
	};

	const start = () => {
		let tries = 0;
		const retry = () => ! hook() && ++tries < 40 && setTimeout( retry, 250 );
		retry();
		if ( cfg.labels ) {
			fetch( cfg.labels )
				.then( ( r ) => r.json() )
				.then( ( data ) => {
					labels = data;
					applyAll();
				} )
				.catch( () => {} );
		}
	};

	if ( window.elementor?.iconManager ) {
		start();
	} else {
		window.addEventListener( 'elementor/init', start );
	}
} )();
