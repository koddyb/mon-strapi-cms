/* Tabula — grilles de projets et d'articles : filtres par catégorie et bouton « Voir plus ». */
( function () {
	function load( grid, reset ) {
		var state = JSON.parse( grid.getAttribute( 'data-grid' ) || '{}' );
		var page = reset ? 1 : ( parseInt( grid.getAttribute( 'data-page' ) || '1', 10 ) + 1 );
		var params = new URLSearchParams();
		Object.keys( state ).forEach( function ( k ) {
			params.set( k, typeof state[ k ] === 'boolean' ? ( state[ k ] ? '1' : '0' ) : state[ k ] );
		} );
		params.set( 'category', grid.getAttribute( 'data-cat' ) || state.category || '' );
		params.set( 'page', page );
		var rest = window.TABULA_GRIDS && window.TABULA_GRIDS.rest;
		if ( ! rest ) {
			return Promise.resolve();
		}
		var items = grid.querySelector( '.tb-grid-items' );
		var foot = grid.querySelector( '.tb-grid-foot' );
		grid.classList.add( 'is-loading' );
		return fetch( rest + ( rest.indexOf( '?' ) < 0 ? '?' : '&' ) + params.toString(), { credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( res ) {
				var tmp = document.createElement( 'div' );
				tmp.innerHTML = res.html || '';
				if ( reset ) {
					items.innerHTML = '';
				}
				Array.prototype.slice.call( tmp.children ).forEach( function ( card, i ) {
					card.classList.add( 'is-new' );
					card.style.animationDelay = ( i * 60 ) + 'ms';
					items.appendChild( card );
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

	document.addEventListener( 'click', function ( e ) {
		var more = e.target.closest( '.tb-grid [data-more]' );
		if ( more ) {
			e.preventDefault();
			load( more.closest( '.tb-grid' ), false );
			return;
		}
		var btn = e.target.closest( '.tb-grid-filters button' );
		if ( ! btn ) {
			return;
		}
		var grid = btn.closest( '.tb-grid' );
		grid.querySelectorAll( '.tb-grid-filters button' ).forEach( function ( b ) {
			var on = b === btn;
			b.classList.toggle( 'is-on', on );
			b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		} );
		grid.setAttribute( 'data-cat', btn.getAttribute( 'data-filter' ) || '' );
		load( grid, true );
	} );
}() );
