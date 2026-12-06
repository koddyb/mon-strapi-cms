<?php
/**
 * Création des pages Elementor V4 (accueil, à propos, services…) à partir des variantes.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Pages {

	const OPTION = 'tabula_pages'; // type de page => ID.

	/** Slugs WordPress par type de page. */
	public static function slugs(): array {
		return [
			'accueil'         => 'accueil',
			'boutique'        => 'boutique',
			'livraison'       => 'livraison-et-retours',
			'faq'             => 'questions-frequentes',
			'cgv'             => 'conditions-generales-de-vente',
			'a-propos'        => 'a-propos',
			'services'        => 'services',
			'projets'         => 'realisations',
			'contact'         => 'contact',
			'tarifs'          => 'tarifs',
			'blog'            => 'blog',
			'mentions'        => 'mentions-legales',
			'confidentialite' => 'politique-de-confidentialite',
		];
	}

	public static function map(): array {
		$map = get_option( self::OPTION, [] );
		return is_array( $map ) ? $map : [];
	}

	/**
	 * URL d'une page Tabula (ou d'une ancre locale si la page n'existe pas).
	 */
	public static function url_for( string $type ): string {
		$type = sanitize_key( $type );
		if ( '' === $type || 'home' === $type ) {
			return home_url( '/' );
		}
		if ( 0 === strpos( $type, 'anchor-' ) ) {
			return '#' . substr( $type, 7 );
		}
		// Boutique triée (tri natif de WooCommerce) : nouveautés, meilleures ventes, mieux notés.
		$sorts = [ 'nouveautes' => 'date', 'meilleures-ventes' => 'popularity', 'mieux-notes' => 'rating' ];
		if ( isset( $sorts[ $type ] ) ) {
			$shop = self::url_for( 'boutique' );
			return '#' === $shop[0] ? '#' . $type : add_query_arg( 'orderby', $sorts[ $type ], $shop );
		}
		// « Voir le produit » : le produit mis en avant (sinon le plus récent).
		if ( 'produit' === $type ) {
			$id = self::product_id();
			return $id ? (string) get_permalink( $id ) : '#produit';
		}
		$map = self::map();
		if ( ! empty( $map[ $type ] ) && 'publish' === get_post_status( (int) $map[ $type ] ) ) {
			return get_permalink( (int) $map[ $type ] );
		}
		$woo = [ 'boutique' => 'shop', 'panier' => 'cart', 'commande' => 'checkout', 'compte' => 'myaccount' ];
		if ( isset( $woo[ $type ] ) && function_exists( 'wc_get_page_id' ) && wc_get_page_id( $woo[ $type ] ) > 0 ) {
			return get_permalink( wc_get_page_id( $woo[ $type ] ) );
		}
		$slug = self::slugs()[ $type ] ?? $type;
		$page = get_page_by_path( $slug );
		if ( $page && 'publish' === $page->post_status ) {
			return get_permalink( $page );
		}
		return '#' . $type;
	}

	/** Produit publié mis en avant, sinon le plus récent (0 sans produit). */
	private static function product_id(): int {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return 0;
		}
		$args = [ 'status' => 'publish', 'visibility' => 'catalog', 'limit' => 1, 'return' => 'ids', 'orderby' => 'date', 'order' => 'DESC' ];
		$ids  = wc_get_products( $args + [ 'featured' => true ] ) ?: wc_get_products( $args );
		return (int) ( $ids[0] ?? 0 );
	}

	/** Une page Tabula publiée (brouillon créé depuis Tabula › Pages, par exemple) : les boutons qui l'attendaient la rejoignent. */
	public static function on_publish( $new, $old, $post ): void {
		if ( 'publish' !== $new || 'publish' === $old || ! $post || 'page' !== $post->post_type ) {
			return;
		}
		if ( in_array( (int) $post->ID, array_map( 'intval', self::map() ), true ) || in_array( $post->post_name, self::slugs(), true ) ) {
			self::relink();
		}
	}

	/**
	 * Relie les boutons des pages Tabula : un lien posé avant que sa page existe (« #faq », les pages
	 * sont créées l'une après l'autre) devient l'adresse de la page ; une page absente du site (non
	 * cochée dans l'assistant) renvoie vers Contact, sinon vers l'accueil. Les vraies ancres
	 * (« #formulaire ») ne sont pas touchées. Un lien vers un produit (créés après les pages) attend
	 * la fin de l'assistant ($final), puis renvoie vers la boutique s'il n'y a aucun produit.
	 *
	 * @return int Liens corrigés.
	 */
	public static function relink( bool $final = true ): int {
		$shop  = [ 'produit', 'nouveautes', 'meilleures-ventes', 'mieux-notes' ];
		$types = array_merge( array_keys( self::slugs() ), [ 'home', 'panier', 'commande', 'compte' ], $shop );
		$fixed = 0;
		$walk  = function ( $v ) use ( &$walk, $types, $shop, $final, &$fixed ) {
			if ( ! is_array( $v ) ) {
				return $v;
			}
			if ( 'url' === ( $v['$$type'] ?? '' ) && is_string( $v['value'] ?? null ) && preg_match( '/^#([a-z0-9-]+)$/', $v['value'], $m ) && in_array( $m[1], $types, true ) ) {
				$url = self::url_for( $m[1] );
				if ( '#' === $url[0] ) {
					$for = in_array( $m[1], $shop, true );
					if ( $for && ! $final ) {
						return $v;
					}
					$url = self::url_for( $for ? 'boutique' : 'contact' );
					$url = '#' === $url[0] ? home_url( '/' ) : $url;
				}
				$v['value'] = $url;
				++$fixed;
				return $v;
			}
			foreach ( $v as $k => $c ) {
				$v[ $k ] = $walk( $c );
			}
			return $v;
		};
		foreach ( self::map() as $id ) {
			$raw = (string) get_post_meta( (int) $id, '_elementor_data', true );
			if ( '' === $raw || false === strpos( $raw, '"#' ) ) {
				continue;
			}
			$data = json_decode( $raw, true );
			if ( ! is_array( $data ) ) {
				continue;
			}
			$before = $fixed;
			$data   = $walk( $data );
			if ( $fixed > $before ) {
				update_post_meta( (int) $id, '_elementor_data', wp_slash( (string) wp_json_encode( $data ) ) );
				delete_post_meta( (int) $id, '_elementor_element_cache' );
			}
		}
		return $fixed;
	}

	/**
	 * Adresses de pages renommées (pages de WooCommerce créées en anglais puis traduites : /shop/ →
	 * /boutique/) remplacées dans les boutons des pages Tabula. Adresse entière seulement.
	 *
	 * @param array $moves ancienne adresse => nouvelle.
	 * @return int Pages corrigées.
	 */
	public static function replace_urls( array $moves ): int {
		$from = [];
		$to   = [];
		foreach ( $moves as $old => $new ) {
			if ( $old && $new && $old !== $new ) {
				$from[] = (string) wp_json_encode( (string) $old );
				$to[]   = (string) wp_json_encode( (string) $new );
			}
		}
		$n = 0;
		foreach ( $from ? self::map() : [] as $id ) {
			$raw = (string) get_post_meta( (int) $id, '_elementor_data', true );
			$new = '' === $raw ? $raw : str_replace( $from, $to, $raw );
			if ( $new !== $raw ) {
				update_post_meta( (int) $id, '_elementor_data', wp_slash( $new ) );
				delete_post_meta( (int) $id, '_elementor_element_cache' );
				++$n;
			}
		}
		return $n;
	}

	/**
	 * Crée (ou remplace) une page Elementor à partir d'une variante de la bibliothèque.
	 *
	 * @return int|WP_Error
	 */
	public static function create( string $variant, array $args = [] ) {
		if ( ! Tabula::elementor_ready() ) {
			return new WP_Error( 'tabula_no_elementor', __( 'Elementor 4 doit être installé et activé pour créer cette page.', 'tabula' ) );
		}
		$def = Tabula_Library::pages()[ $variant ] ?? null;
		if ( ! $def ) {
			return new WP_Error( 'tabula_variant', __( 'Variante de page inconnue.', 'tabula' ) );
		}
		$args = wp_parse_args( $args, [
			'title'  => $def['page_title'] ?? $def['title'],
			'status' => 'publish',
			'type'   => $def['page'],
			'slug'   => self::slugs()[ $def['page'] ] ?? '',
			'anim'   => (bool) get_option( 'tabula_animations', true ),
		] );

		$elements = Tabula_Library::page( $variant, [ 'anim' => $args['anim'] ] );
		if ( ! $elements ) {
			return new WP_Error( 'tabula_empty', __( 'Cette variante ne contient aucun bloc.', 'tabula' ) );
		}

		$post_id = wp_insert_post( [
			'post_type'    => 'page',
			'post_status'  => $args['status'],
			'post_title'   => $args['title'],
			'post_name'    => $args['slug'],
			'post_content' => '',
		], true );
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}

		self::save_elementor( $post_id, $elements );
		self::apply_layout_meta( $post_id );
		update_post_meta( $post_id, '_tabula_variant', $variant );

		if ( $args['type'] && empty( $args['keep_map'] ) ) {
			$map                  = self::map();
			$map[ $args['type'] ] = $post_id;
			update_option( self::OPTION, $map, true ); // Lue à chaque page (404, liens).
		}
		return $post_id;
	}

	/**
	 * Enregistre les éléments via l'API Document d'Elementor (CSS, cache, révisions gérés).
	 */
	public static function save_elementor( int $post_id, array $elements ): void {
		update_post_meta( $post_id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $post_id, '_elementor_template_type', 'wp-page' );
		update_post_meta( $post_id, '_wp_page_template', 'elementor_header_footer' );
		if ( defined( 'ELEMENTOR_VERSION' ) ) {
			update_post_meta( $post_id, '_elementor_version', ELEMENTOR_VERSION );
		}

		$document = \Elementor\Plugin::$instance->documents->get( $post_id, false );
		if ( $document ) {
			$document->save( [
				'elements' => $elements,
				'settings' => [ 'hide_title' => 'yes', 'template' => 'elementor_header_footer' ],
			] );
		} else {
			update_post_meta( $post_id, '_elementor_data', wp_slash( wp_json_encode( $elements ) ) );
		}
		delete_post_meta( $post_id, '_elementor_element_cache' );
	}

	/** Réglages Astra : pleine largeur, sans titre ni barre latérale. */
	public static function apply_layout_meta( int $post_id ): void {
		$meta = [
			'site-post-title'            => 'disabled',
			'ast-title-bar-display'      => 'disabled',
			'ast-featured-img'           => 'disabled',
			'site-content-layout'        => 'page-builder',
			'ast-site-content-layout'    => 'full-width-container',
			'site-content-style'         => 'unboxed',
			'site-sidebar-layout'        => 'no-sidebar',
			'_astra_content_layout_flag' => 'disabled',
		];
		foreach ( $meta as $k => $v ) {
			update_post_meta( $post_id, $k, $v );
		}
	}
}
