<?php
/**
 * Page 404 : une page Elementor « Page introuvable (404) », créée avec les autres pages et
 * affichée automatiquement quand une adresse n'existe pas (le code 404 est conservé).
 *
 * Elle se modifie comme les autres pages (Pages › Page introuvable › Modifier avec Elementor),
 * n'apparaît pas dans les menus ni dans le plan du site, et n'est pas indexée.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Error_Page {

	const TYPE    = 'erreur';
	const VARIANT = 'erreur-base';
	const SLUG    = 'page-introuvable';
	const OPTION  = 'tabula_404'; // « done » : créée une fois (une page supprimée n'est pas recréée).

	/** Contenu Elementor de la page, rendu avant l'en-tête pour que ses styles soient dans <head>. */
	private static string $html = '';

	public static function init(): void {
		add_filter( 'template_include', [ __CLASS__, 'template' ], 99 );
		add_filter( 'astra_get_content_layout', [ __CLASS__, 'layout' ] );
		add_filter( 'astra_page_layout', [ __CLASS__, 'sidebar' ] );
		add_filter( 'wp_robots', [ __CLASS__, 'robots' ] );
		add_filter( 'wp_sitemaps_posts_query_args', [ __CLASS__, 'sitemap' ], 10, 2 );
		add_action( 'admin_init', [ __CLASS__, 'maybe_create' ] );
		add_filter( 'body_class', [ __CLASS__, 'body_class' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'assets' ], 25 );
	}

	public static function body_class( $classes ) {
		if ( self::applies() ) {
			$classes[] = 'tb-error-page';
		}
		return $classes;
	}

	/** Le contenu occupe toute la largeur, comme sur une page Elementor (le conteneur d'Astra est en flex). */
	public static function assets(): void {
		if ( self::applies() && wp_style_is( 'tabula', 'enqueued' ) ) {
			wp_add_inline_style( 'tabula', 'body.tb-error-page .site-content>.ast-container{display:block;max-width:none;padding:0}body.tb-error-page .site-content>.ast-container>.elementor{width:100%}' );
		}
	}

	/** ID de la page 404 publiée (0 sinon). */
	public static function id(): int {
		$id = (int) ( Tabula_Pages::map()[ self::TYPE ] ?? 0 );
		return $id && 'publish' === get_post_status( $id ) ? $id : 0;
	}

	/**
	 * Crée (ou remplace) la page 404 à partir du modèle de base.
	 *
	 * @return int ID de la page (0 en cas d'échec).
	 */
	public static function create( bool $animations = true ): int {
		if ( ! isset( Tabula_Library::pages()[ self::VARIANT ] ) ) {
			return 0;
		}
		$old = (int) ( Tabula_Pages::map()[ self::TYPE ] ?? 0 );
		if ( $old && get_post( $old ) ) {
			wp_trash_post( $old );
		}
		$existing = get_page_by_path( self::SLUG );
		if ( $existing ) {
			wp_update_post( [ 'ID' => $existing->ID, 'post_name' => $existing->post_name . '-ancienne' ] );
		}
		$id = Tabula_Pages::create( self::VARIANT, [
			'title' => __( 'Page introuvable (404)', 'tabula' ),
			'type'  => self::TYPE,
			'slug'  => self::SLUG,
			'anim'  => $animations,
		] );
		update_option( self::OPTION, 'done', false );
		return is_wp_error( $id ) ? 0 : (int) $id;
	}

	/** Sites créés avant la page 404 : elle est ajoutée une fois, depuis l'administration. */
	public static function maybe_create(): void {
		if ( 'done' === get_option( self::OPTION ) || wp_doing_ajax() || ! current_user_can( 'manage_options' )
			|| ! get_option( Tabula_Setup::OPTION_DONE ) || ! class_exists( '\Elementor\Plugin' ) ) {
			return;
		}
		if ( self::id() ) {
			update_option( self::OPTION, 'done', false );
			return;
		}
		self::create( (bool) get_option( 'tabula_animations', true ) );
	}

	private static function applies(): bool {
		return is_404() && self::id() && Tabula_Astra::is_active() && ! wp_is_block_theme() && class_exists( '\Elementor\Plugin' ) && ! empty( \Elementor\Plugin::$instance->frontend );
	}

	public static function template( $template ) {
		if ( ! self::applies() ) {
			return $template;
		}
		$frontend = \Elementor\Plugin::$instance->frontend;
		// Styles V4 (classes globales, styles locaux) : Elementor ne les publie que pour les
		// contenus annoncés par cette action (la page demandée, d'habitude).
		do_action( 'elementor/post/render', self::id() );
		self::$html = (string) $frontend->get_builder_content_for_display( self::id(), true );
		if ( '' === self::$html ) {
			return $template;
		}
		add_action( 'wp_enqueue_scripts', [ $frontend, 'enqueue_styles' ], 20 );
		return TABULA_DIR . 'templates/404.php';
	}

	/** Contenu de la page, pour templates/404.php. */
	public static function html(): string {
		return self::$html;
	}

	/** Astra : contenu pleine largeur, sans barre latérale (comme les pages Elementor). */
	public static function layout( $layout ) {
		return self::applies() ? 'page-builder' : $layout;
	}

	public static function sidebar( $layout ) {
		return self::applies() ? 'no-sidebar' : $layout;
	}

	/** La page elle-même n'a pas à apparaître dans les moteurs de recherche. */
	public static function robots( array $robots ): array {
		if ( ! is_page() ) {
			return $robots;
		}
		$id = self::id();
		if ( $id && is_page( $id ) ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}

	public static function sitemap( array $args, string $post_type ): array {
		$id = self::id();
		if ( 'page' === $post_type && $id ) {
			$args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? [] ), [ $id ] );
		}
		return $args;
	}
}
