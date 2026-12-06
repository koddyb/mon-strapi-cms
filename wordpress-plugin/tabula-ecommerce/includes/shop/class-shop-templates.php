<?php
/**
 * Pages de la boutique dessinées avec la charte :
 * - catalogue et catégories : la page « Boutique » (Elementor, modifiable) sert de gabarit ;
 * - cartes produit identiques partout (boucles WooCommerce, widgets, shortcodes) ;
 * - fiche produit : galerie, réassurance, accordéons, avis, produits associés, barre d'achat
 *   collante, et des sections Elementor communes sous chaque fiche (« Sous les fiches produits ») ;
 * - panier, commande, compte : en-tête avec étapes, mise en page soignée.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Shop_Templates {

	const BLOC_TYPE = 'tb_bloc';

	public static function init(): void {
		add_action( 'init', [ __CLASS__, 'register_bloc' ] );
		add_filter( 'display_post_states', [ __CLASS__, 'post_states' ], 10, 2 );
		add_filter( 'woocommerce_breadcrumb_defaults', [ __CLASS__, 'breadcrumb' ] );
		add_action( 'wp', [ __CLASS__, 'single_hooks' ] );
		add_filter( 'the_content', [ __CLASS__, 'page_head' ], 5 );
		add_action( 'woocommerce_cart_is_empty', [ __CLASS__, 'empty_cart' ], 20 );
		// Filtres du catalogue sur mobile : bouton « Filtrer » près du tri, barre latérale en panneau.
		add_action( 'woocommerce_before_shop_loop', [ __CLASS__, 'filters_button' ], 35 );
		add_action( 'astra_sidebars_before', [ __CLASS__, 'filters_head' ] );
		// Catalogue avec filtres : fil d'Ariane et titre en pleine largeur, au-dessus des filtres.
		add_action( 'astra_content_top', [ __CLASS__, 'catalogue_head' ] );
		// Filtres : nombres sans parenthèses ; tailles et autres valeurs courtes en pastilles.
		add_filter( 'woocommerce_layered_nav_count', [ __CLASS__, 'filter_count' ], 10, 2 );
		add_filter( 'wp_list_categories', [ __CLASS__, 'category_counts' ], 10, 2 );
		add_filter( 'woocommerce_layered_nav_term_html', [ __CLASS__, 'filter_term' ], 10, 2 );
	}

	/**
	 * Fil d'Ariane et titre du catalogue (ou de la catégorie) posés avant la barre latérale et les
	 * produits : ils occupent toute la largeur, les filtres s'alignent sur la ligne « résultats / tri ».
	 * Ce sont les gabarits de WooCommerce, seulement déplacés (titre, description de catégorie et
	 * réglages restent les siens).
	 */
	public static function catalogue_head(): void {
		if ( ! self::has_filters() ) {
			return;
		}
		$crumb  = has_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb' );
		$header = function_exists( 'woocommerce_product_taxonomy_archive_header' ) ? has_action( 'woocommerce_shop_loop_header', 'woocommerce_product_taxonomy_archive_header' ) : false;
		if ( false === $crumb && false === $header ) {
			return;
		}
		echo '<div class="tb-shop-head">';
		if ( false !== $crumb ) {
			remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', $crumb );
			woocommerce_breadcrumb();
		}
		if ( false !== $header ) {
			remove_action( 'woocommerce_shop_loop_header', 'woocommerce_product_taxonomy_archive_header', $header );
			woocommerce_product_taxonomy_archive_header();
		}
		echo '</div>';
	}

	public static function filter_count( $html, $count ) {
		return '<span class="count">' . absint( $count ) . '</span>';
	}

	/** Liste des catégories (widget « Catégories de produits ») : nombres sans parenthèses. */
	public static function category_counts( $output, $args ) {
		if ( 'product_cat' !== ( is_array( $args ) ? ( $args['taxonomy'] ?? '' ) : '' ) ) {
			return $output;
		}
		return preg_replace( '/<span class="count">\((\d+)\)<\/span>/', '<span class="count">$1</span>', (string) $output );
	}

	/** Valeurs toutes courtes (S, M, XL, 38…) : affichées en pastilles plutôt qu'en liste. */
	public static function filter_term( $html, $term ) {
		static $short = [];
		$tax = $term instanceof WP_Term ? $term->taxonomy : '';
		if ( ! $tax ) {
			return $html;
		}
		if ( ! isset( $short[ $tax ] ) ) {
			$names          = get_terms( [ 'taxonomy' => $tax, 'hide_empty' => false, 'fields' => 'names', 'number' => 60 ] );
			$short[ $tax ]  = is_array( $names ) && $names && max( array_map( 'mb_strlen', $names ) ) <= 4;
		}
		return $short[ $tax ] ? preg_replace( '/^<a /', '<a class="tb-chip" ', ltrim( (string) $html ), 1 ) : $html;
	}

	/** La barre latérale de filtres s'affiche-t-elle sur cette page du catalogue ? */
	public static function has_filters(): bool {
		if ( ! ( is_shop() || is_product_taxonomy() ) || ! is_active_sidebar( 'astra-woo-shop-sidebar' ) ) {
			return false;
		}
		$layout = function_exists( 'astra_page_layout' ) ? (string) astra_page_layout() : 'no-sidebar';
		return in_array( $layout, [ 'left-sidebar', 'right-sidebar' ], true );
	}

	public static function filters_button(): void {
		if ( self::has_filters() ) {
			echo '<button type="button" class="tb-filters-open" aria-controls="secondary" aria-expanded="false">' . self::icon( 'sliders-horizontal' ) . esc_html__( 'Filtrer', 'tabula' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	public static function filters_head(): void {
		if ( self::has_filters() ) {
			echo '<div class="tb-filters-head"><b>' . esc_html__( 'Filtres', 'tabula' ) . '</b><button type="button" class="tb-filters-close" aria-label="' . esc_attr__( 'Fermer les filtres', 'tabula' ) . '">' . self::icon( 'x' ) . '</button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/* ------------------------------------------------------------------ *
	 * Sections Elementor réutilisables (« Sous les fiches produits »)
	 * ------------------------------------------------------------------ */

	public static function register_bloc(): void {
		register_post_type( self::BLOC_TYPE, [
			'labels'              => [ 'name' => __( 'Sections communes', 'tabula' ), 'singular_name' => __( 'Section commune', 'tabula' ) ],
			'public'              => true,
			'publicly_queryable'  => true,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => false,
			'show_in_nav_menus'   => false,
			'show_in_rest'        => true,
			'rewrite'             => false,
			'supports'            => [ 'title', 'editor', 'elementor' ],
		] );
		// Elementor peut éditer ces sections (Réglages › Types de contenu).
		$cpt = (array) get_option( 'elementor_cpt_support', [ 'page', 'post' ] );
		if ( ! in_array( self::BLOC_TYPE, $cpt, true ) ) {
			$cpt[] = self::BLOC_TYPE;
			update_option( 'elementor_cpt_support', $cpt );
		}
	}

	/** Page privée « Fiche produit » : sections affichées sous chaque fiche, modifiables avec Elementor. */
	const PRODUCT_PAGE = '_tabula_product_page';

	public static function mark_product_page( int $id ): void {
		update_post_meta( $id, self::PRODUCT_PAGE, 1 );
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $id, '_elementor_template_type', 'wp-page' );
		update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
		if ( defined( 'ELEMENTOR_VERSION' ) ) {
			update_post_meta( $id, '_elementor_version', ELEMENTOR_VERSION );
		}
	}

	/** Pages et sections communes proposées sous les fiches (Personnaliser, Tabula › Apparence). */
	public static function below_choices(): array {
		$posts = array_merge(
			get_posts( [ 'post_type' => 'page', 'post_status' => [ 'publish', 'private' ], 'numberposts' => 10, 'meta_key' => self::PRODUCT_PAGE, 'meta_value' => '1' ] ), // phpcs:ignore WordPress.DB.SlowDBQuery
			get_posts( [ 'post_type' => self::BLOC_TYPE, 'post_status' => 'publish', 'numberposts' => 30, 'orderby' => 'title', 'order' => 'ASC' ] )
		);
		$out = [];
		foreach ( $posts as $p ) {
			$out[ $p->ID ] = $p->post_title;
		}
		return $out;
	}

	/** Liste des pages : « Fiche produit » expliquée, comme les pages de WooCommerce. */
	public static function post_states( $states, $post ) {
		if ( $post instanceof WP_Post && 'page' === $post->post_type && get_post_meta( $post->ID, self::PRODUCT_PAGE, true ) ) {
			$states['tabula_product'] = __( 'Sections sous chaque fiche produit', 'tabula' );
		}
		return $states;
	}

	/** Rendu d'une section commune (styles V4 compris). */
	public static function bloc_html( int $id ): string {
		if ( ! $id || ! in_array( get_post_status( $id ), [ 'publish', 'private' ], true ) || ! class_exists( '\Elementor\Plugin' ) ) {
			return '';
		}
		do_action( 'elementor/post/render', $id );
		return (string) \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $id, true );
	}

	/* ------------------------------------------------------------------ *
	 * Catalogue (page Boutique et catégories) : gabarit natif, en-tête de la charte
	 * ------------------------------------------------------------------ */

	/* ------------------------------------------------------------------ *
	 * Cartes produit
	 * ------------------------------------------------------------------ */

	/* ------------------------------------------------------------------ *
	 * Fiche produit
	 * ------------------------------------------------------------------ */

	/** Réglages dépendant de la fiche : galerie empilée (sans diaporama), avis, sections communes. */
	/**
	 * Fiche produit : gabarit natif d'Astra, réglé dans Apparence › Personnaliser › WooCommerce
	 * (structure, barre d'achat collante, fil d'Ariane, texte de livraison…). Tabula n'ajoute que
	 * la section commune facultative sous la fiche (Tabula › Fiche produit).
	 */
	public static function single_hooks(): void {
		if ( ! is_product() ) {
			return;
		}
		$p = Tabula_Shop::settings()['product'];
		// Juste sous la fiche (après les avis), avant les produits similaires.
		add_action( 'woocommerce_after_single_product_summary', [ __CLASS__, 'below' ], 12 );
		if ( $p['below'] ) {
			add_action( 'wp_enqueue_scripts', function () use ( $p ) {
				do_action( 'elementor/post/render', (int) $p['below'] );
			}, 1 );
		}
	}

	public static function below(): void {
		$id = (int) Tabula_Shop::settings()['product']['below'];
		$html = self::bloc_html( $id );
		if ( $html ) {
			echo '<div class="tb-pp-below">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendu par Elementor.
		}
	}

	public static function breadcrumb( $d ) {
		$d['delimiter']   = '<span class="tb-bc-sep" aria-hidden="true">/</span>';
		$d['wrap_before'] = '<nav class="woocommerce-breadcrumb tb-bc" aria-label="' . esc_attr__( 'Fil d’Ariane', 'tabula' ) . '">';
		$d['home']        = __( 'Accueil', 'tabula' );
		return $d;
	}

	/* ------------------------------------------------------------------ *
	 * Panier, commande, compte
	 * ------------------------------------------------------------------ */

	/** Titre et étapes en tête des pages panier et commande ; titre du compte. */
	/** Fil d'Ariane de la charte (même ligne au-dessus du titre sur toutes les pages boutique). */
	public static function crumbs(): string {
		ob_start();
		woocommerce_breadcrumb();
		return (string) ob_get_clean();
	}

	public static function page_head( $content ) {
		if ( ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		if ( is_cart() || ( is_checkout() && ! is_wc_endpoint_url( 'order-received' ) ) ) {
			$step  = is_cart() ? 1 : 2;
			$steps = [ 1 => __( 'Panier', 'tabula' ), 2 => __( 'Livraison et paiement', 'tabula' ), 3 => __( 'Confirmation', 'tabula' ) ];
			$ol    = '';
			foreach ( $steps as $i => $label ) {
				$ol .= '<li class="' . ( $i < $step ? 'is-done' : ( $i === $step ? 'is-on' : '' ) ) . '"><i>' . $i . '</i>' . esc_html( $label ) . '</li>';
			}
			$title = is_cart() ? __( 'Votre panier', 'tabula' ) : __( 'Finaliser la commande', 'tabula' );
			return '<header class="tb-wc-head"><div class="tb-wc-head-t">' . self::crumbs() . '<h1>' . esc_html( $title ) . '</h1></div><ol class="tb-wc-steps">' . $ol . '</ol></header>' . $content;
		}
		if ( is_wc_endpoint_url( 'order-received' ) ) {
			// Commande passée : les trois étapes sont faites (la dernière, en cours, garde son libellé foncé).
			return '<header class="tb-wc-head"><ol class="tb-wc-steps"><li class="is-done"><i>1</i>' . esc_html__( 'Panier', 'tabula' ) . '</li><li class="is-done"><i>2</i>' . esc_html__( 'Livraison et paiement', 'tabula' ) . '</li><li class="is-done is-on" aria-current="step"><i>3</i>' . esc_html__( 'Confirmation', 'tabula' ) . '</li></ol></header>' . $content;
		}
		if ( is_account_page() ) {
			return '<header class="tb-wc-head"><div class="tb-wc-head-t">' . self::crumbs() . '<h1>' . esc_html( is_user_logged_in() ? __( 'Mon compte', 'tabula' ) : __( 'Connexion', 'tabula' ) ) . '</h1></div></header>' . $content;
		}
		return $content;
	}

	/** Panier vide : retour à la boutique et quelques produits. */
	public static function empty_cart(): void {
		if ( ! wc_get_products( [ 'status' => 'publish', 'visibility' => 'catalog', 'limit' => 1, 'return' => 'ids' ] ) ) {
			return; // Boutique encore vide : pas de titre au-dessus d'une grille vide.
		}
		echo '<div class="tb-cart-empty-more"><h2>' . esc_html__( 'Nos produits du moment', 'tabula' ) . '</h2>'
			. Tabula_Shop_Render::grid( [ 'source' => 'recent', 'count' => 4, 'cols' => 4 ] ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/* ------------------------------------------------------------------ *
	 * Prévisualisation des réglages (Tabula › Fiche produit)
	 * ------------------------------------------------------------------ */

	/** Réglages en cours d'essai dans l'interface (aperçu), pour l'administrateur seulement. */
	public static function draft(): array {
		if ( empty( $_GET['tb_pp_preview'] ) || ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return [];
		}
		$d = get_transient( 'tabula_shop_draft_' . get_current_user_id() );
		return is_array( $d ) ? $d : [];
	}

	/* ------------------------------------------------------------------ *
	 * Icônes (Lucide, fichiers du plugin)
	 * ------------------------------------------------------------------ */

	public static function icon_exists( string $name ): bool {
		return '' !== $name && file_exists( TABULA_DIR . 'assets/icons/' . $name . '.svg' );
	}

	public static function icon( string $name ): string {
		static $cache = [];
		if ( ! isset( $cache[ $name ] ) ) {
			$file           = TABULA_DIR . 'assets/icons/' . ( self::icon_exists( $name ) ? $name : 'check' ) . '.svg';
			$svg            = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$svg            = preg_replace( '/<svg\b[^>]*>/', '<svg class="tb-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">', $svg, 1 );
			$cache[ $name ] = $svg;
		}
		return $cache[ $name ];
	}
}
