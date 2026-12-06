<?php
/**
 * Grilles dynamiques : projets (portfolio) et articles du blog.
 *
 * Deux widgets Elementor natifs (catégorie « Tabula » du panneau) : « Grille de projets » et
 * « Grille d'articles ». Ils listent automatiquement les contenus publiés ; leurs réglages
 * (nombre, colonnes, catégorie, filtres, bouton « Voir plus », format d'image…) se font dans
 * le panneau d'Elementor. Les filtres par catégorie et le bouton « Voir plus » chargent les
 * cartes suivantes sur place (route REST tabula/v1/grid).
 * Les cartes reprennent les variables de la charte (couleurs, polices, arrondis).
 *
 * Le même rendu est disponible en shortcode, hors Elementor :
 * [tabula_projets nombre="6" colonnes="3" filtres="oui" plus="oui"] et [tabula_articles nombre="3"].
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Grids {

	const RATIOS = [ '16/9', '3/2', '4/3', '1/1', '4/5' ];
	const ORDERS = [ 'date', 'menu', 'title', 'rand' ];

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'assets' ], 5 );
		add_action( 'elementor/frontend/after_register_styles', [ __CLASS__, 'assets' ] );
		add_action( 'elementor/frontend/after_register_scripts', [ __CLASS__, 'assets' ] );
		add_action( 'elementor/elements/categories_registered', [ __CLASS__, 'category' ] );
		add_action( 'elementor/widgets/register', [ __CLASS__, 'widgets' ] );
		add_action( 'rest_api_init', [ __CLASS__, 'routes' ] );
		add_shortcode( 'tabula_projets', fn( $a ) => self::shortcode( 'projets', $a ) );
		add_shortcode( 'tabula_articles', fn( $a ) => self::shortcode( 'articles', $a ) );
	}

	public static function assets(): void {
		if ( ! wp_style_is( 'tabula-grids', 'registered' ) ) {
			wp_register_style( 'tabula-grids', TABULA_URL . 'assets/front/grids.css', [], TABULA_VERSION );
		}
		if ( ! wp_script_is( 'tabula-grids', 'registered' ) ) {
			wp_register_script( 'tabula-grids', TABULA_URL . 'assets/front/grids.js', [], TABULA_VERSION, [ 'in_footer' => true, 'strategy' => 'defer' ] );
			// Adresse de la route fixée ici (jamais lue dans la page, où un auteur pourrait la changer).
			wp_localize_script( 'tabula-grids', 'TABULA_GRIDS', [ 'rest' => esc_url_raw( rest_url( Tabula_REST::NS . '/grid' ) ) ] );
		}
	}

	public static function category( $manager ): void {
		$manager->add_category( 'tabula', [ 'title' => __( 'Tabula', 'tabula' ), 'icon' => 'eicon-apps' ] );
	}

	public static function widgets( $manager ): void {
		require_once TABULA_DIR . 'includes/widgets/class-grid-widgets.php';
		$manager->register( new Tabula_Widget_Projects() );
		$manager->register( new Tabula_Widget_Posts() );
	}

	/** Cartes suivantes (« Voir plus ») et filtres : contenus publics, lecture seule. */
	public static function routes(): void {
		register_rest_route( Tabula_REST::NS, '/grid', [
			'methods'             => 'GET',
			'callback'            => [ __CLASS__, 'rest' ],
			'permission_callback' => '__return_true',
		] );
	}

	public static function rest( WP_REST_Request $r ): WP_REST_Response {
		$kind = 'articles' === $r->get_param( 'kind' ) ? 'articles' : 'projets';
		$o    = self::clean( (array) $r->get_params() );
		$page = max( 1, min( 100, (int) $r->get_param( 'page' ) ) );
		$o['count'] = min( 24, $o['count'] ); // Route publique : lots de 24 au plus.
		[ $posts, $pages ] = self::query( $kind, $o, $page );
		$html = '';
		foreach ( $posts as $post ) {
			$html .= self::card( $post, $kind, $o );
		}
		if ( ! $posts ) {
			$html = '<p class="tb-grid-none">' . esc_html( 'projets' === $kind ? __( 'Aucun projet dans cette catégorie pour l’instant.', 'tabula' ) : __( 'Aucun article dans cette catégorie pour l’instant.', 'tabula' ) ) . '</p>';
		}
		return rest_ensure_response( [ 'html' => $html, 'more' => $page < $pages ] );
	}

	/** Réglages autorisés (venus du widget, d'un shortcode ou de la route REST). */
	private static function clean( array $o ): array {
		$bool = fn( $v ) => in_array( $v, [ true, 1, '1', 'true', 'yes', 'oui' ], true );
		return [
			'count'        => max( 1, min( 48, (int) ( $o['count'] ?? 6 ) ) ),
			'category'     => sanitize_title( (string) ( $o['category'] ?? '' ) ),
			'order'        => in_array( $o['order'] ?? '', self::ORDERS, true ) ? $o['order'] : 'date',
			'style'        => 'simple' === ( $o['style'] ?? '' ) ? 'simple' : 'card',
			'ratio'        => in_array( $o['ratio'] ?? '', self::RATIOS, true ) ? $o['ratio'] : '',
			'show_cat'     => ! isset( $o['show_cat'] ) || $bool( $o['show_cat'] ),
			'show_excerpt' => ! isset( $o['show_excerpt'] ) || $bool( $o['show_excerpt'] ),
			'show_date'    => ! isset( $o['show_date'] ) || $bool( $o['show_date'] ),
			'exclude'      => absint( $o['exclude'] ?? 0 ),
		];
	}

	private static function shortcode( string $kind, $atts ): string {
		$a = shortcode_atts( [ 'nombre' => 'projets' === $kind ? 6 : 3, 'colonnes' => 3, 'categorie' => '', 'filtres' => 'non', 'plus' => 'non', 'style' => 'carte', 'format' => '' ], (array) $atts );
		self::assets();
		wp_enqueue_style( 'tabula-grids' );
		wp_enqueue_script( 'tabula-grids' );
		return self::render( $kind, [
			'count'    => (int) $a['nombre'],
			'cols'     => (int) $a['colonnes'],
			'category' => (string) $a['categorie'],
			'filters'  => 'oui' === $a['filtres'],
			'more'     => 'oui' === $a['plus'],
			'style'    => 'simple' === $a['style'] ? 'simple' : 'card',
			'ratio'    => (string) $a['format'],
		] );
	}

	/** Contenus d'une page de la grille : [ articles, nombre de pages ]. */
	private static function query( string $kind, array $o, int $page = 1 ): array {
		$projects = 'projets' === $kind;
		$args     = [
			'post_type'           => $projects ? Tabula_Portfolio::TYPE : 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => $o['count'],
			'paged'               => $page,
			'ignore_sticky_posts' => true,
			'has_password'        => false, // Contenus protégés par mot de passe : jamais dans une grille publique.
		];
		$args += [
			'date'  => [ 'orderby' => 'date', 'order' => 'DESC' ],
			'menu'  => [ 'orderby' => [ 'menu_order' => 'ASC', 'date' => 'DESC' ] ],
			'title' => [ 'orderby' => 'title', 'order' => 'ASC' ],
			'rand'  => [ 'orderby' => 'rand' ],
		][ $o['order'] ];
		if ( $o['category'] ) {
			$args['tax_query'] = [ [ 'taxonomy' => $projects ? Tabula_Portfolio::TAX : 'category', 'field' => 'slug', 'terms' => $o['category'] ] ]; // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		if ( $o['exclude'] ) {
			$args['post__not_in'] = [ $o['exclude'] ];
		}
		$q = new WP_Query( $args );
		update_post_thumbnail_cache( $q ); // Images des cartes en une requête, pas deux par carte.
		return [ $q->posts, (int) $q->max_num_pages ];
	}

	/**
	 * Rendu d'une grille.
	 *
	 * @param string $kind « projets » ou « articles ».
	 * @param array  $o    count, cols (shortcode), category (slug), order (date|menu|title|rand),
	 *                     filters, more (« Voir plus »), more_text, style (card|simple), ratio,
	 *                     show_cat, show_excerpt, show_date, exclude (ID), editor (message si vide).
	 */
	public static function render( string $kind, array $o ): string {
		$projects = 'projets' === $kind;
		$extra    = [
			'cols'      => (int) ( $o['cols'] ?? 0 ),
			'filters'   => ! empty( $o['filters'] ),
			'more'      => ! empty( $o['more'] ),
			'more_text' => (string) ( $o['more_text'] ?? '' ),
			'editor'    => ! empty( $o['editor'] ),
		];
		$o = self::clean( $o );
		if ( ! $o['exclude'] && is_singular( $projects ? Tabula_Portfolio::TYPE : 'post' ) ) {
			$o['exclude'] = (int) get_queried_object_id();
		}
		[ $posts, $pages ] = self::query( $kind, $o );

		if ( ! $posts ) {
			if ( ! $extra['editor'] ) {
				return '';
			}
			$add = admin_url( $projects ? 'post-new.php?post_type=' . Tabula_Portfolio::TYPE : 'post-new.php' );
			return '<div class="tb-grid-empty">' . esc_html( $projects ? __( 'Aucun projet publié pour l’instant : la grille se remplira toute seule.', 'tabula' ) : __( 'Aucun article publié pour l’instant : la grille se remplira toute seule.', 'tabula' ) )
				. ' <a href="' . esc_url( $add ) . '" target="_blank" rel="noopener">' . esc_html( $projects ? __( 'Ajouter un projet', 'tabula' ) : __( 'Écrire un article', 'tabula' ) ) . '</a></div>';
		}

		$cards = '';
		foreach ( $posts as $post ) {
			$cards .= self::card( $post, $kind, $o );
		}

		$filters = '';
		if ( $extra['filters'] && ! $o['category'] ) {
			$terms = get_terms( [ 'taxonomy' => $projects ? Tabula_Portfolio::TAX : 'category', 'hide_empty' => true, 'orderby' => 'name' ] );
			$terms = is_array( $terms ) ? array_filter( $terms, fn( $t ) => 'uncategorized' !== $t->slug && 'non-classe' !== $t->slug ) : [];
			if ( count( $terms ) > 1 ) {
				$filters = '<div class="tb-grid-filters" role="group" aria-label="' . esc_attr( $projects ? __( 'Filtrer les projets', 'tabula' ) : __( 'Filtrer les articles', 'tabula' ) ) . '">'
					. '<button type="button" class="is-on" data-filter="" aria-pressed="true">' . esc_html__( 'Tous', 'tabula' ) . '</button>';
				foreach ( $terms as $t ) {
					$filters .= '<button type="button" data-filter="' . esc_attr( $t->slug ) . '" aria-pressed="false">' . esc_html( $t->name ) . '</button>';
				}
				$filters .= '</div>';
			}
		}

		$foot = '';
		if ( $extra['more'] ) {
			$text = $extra['more_text'] ?: __( 'Voir plus', 'tabula' );
			$foot = '<div class="tb-grid-foot"' . ( $pages > 1 ? '' : ' hidden' ) . '><button type="button" class="tb-grid-btn" data-more>' . esc_html( $text ) . '</button></div>';
		}

		$state = $filters || $foot ? ' data-grid="' . esc_attr( (string) wp_json_encode( [ 'kind' => $kind ] + $o ) ) . '"' : '';
		$cols  = $extra['cols'];
		return '<div class="tb-grid tb-grid--' . $kind . ( 'simple' === $o['style'] ? ' tb-grid--simple' : '' ) . '"'
			. ( $cols ? ' data-cols="' . max( 1, min( 4, $cols ) ) . '"' : '' ) . $state . '>'
			. $filters . '<div class="tb-grid-items" aria-live="polite">' . $cards . '</div>' . $foot . '</div>';
	}

	private static function card( WP_Post $post, string $kind, array $o ): string {
		$projects = 'projets' === $kind;
		$terms    = get_the_terms( $post, $projects ? Tabula_Portfolio::TAX : 'category' );
		$terms    = is_array( $terms ) ? $terms : [];
		$url      = get_permalink( $post );
		$img      = has_post_thumbnail( $post )
			? get_the_post_thumbnail( $post, 'large', [ 'class' => 'tb-gcard-img', 'loading' => 'lazy', 'alt' => '', 'sizes' => '(max-width: 767px) 100vw, (max-width: 1024px) 50vw, 33vw' ] )
			: '<span class="tb-gcard-img tb-gcard-img--empty"></span>';
		$meta = [];
		if ( $o['show_cat'] && $terms ) {
			$meta[] = '<span class="tb-gcard-cat">' . esc_html( $terms[0]->name ) . '</span>';
		}
		if ( ! $projects && $o['show_date'] ) {
			$meta[] = '<time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( '', $post ) ) . '</time>';
		}
		$excerpt = '';
		if ( $o['show_excerpt'] ) {
			$text    = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 22 );
			$excerpt = $text ? '<p class="tb-gcard-text">' . esc_html( $text ) . '</p>' : '';
		}
		return '<article class="tb-gcard">'
			. '<div class="tb-gcard-media"' . ( $o['ratio'] ? ' style="aspect-ratio:' . esc_attr( $o['ratio'] ) . '"' : '' ) . '>' . $img . '</div>'
			. '<div class="tb-gcard-body">'
			. ( $meta ? '<p class="tb-gcard-meta">' . implode( '<span aria-hidden="true"> · </span>', $meta ) . '</p>' : '' )
			. '<h3 class="tb-gcard-title"><a href="' . esc_url( $url ) . '">' . esc_html( get_the_title( $post ) ) . '</a></h3>'
			. $excerpt
			. '<span class="tb-gcard-more" aria-hidden="true">' . esc_html( $projects ? __( 'Voir le projet', 'tabula' ) : __( 'Lire l’article', 'tabula' ) ) . '</span>'
			. '</div></article>';
	}
}
