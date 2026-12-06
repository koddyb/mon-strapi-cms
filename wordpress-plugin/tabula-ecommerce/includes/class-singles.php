<?php
/**
 * Pages d'article et de projet : un modèle Tabula appliqué automatiquement à chaque article
 * du blog et à chaque projet (templates/single.php).
 *
 * Bandeau de titre aux couleurs du thème (comme les titres de page), grande image, colonne de
 * lecture, puis « À lire aussi » ou « Autres projets ». Le contenu s'écrit dans l'éditeur de
 * blocs ; un article construit avec Elementor garde sa mise en page sous le bandeau.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Singles {

	public static function init(): void {
		add_filter( 'template_include', [ __CLASS__, 'template' ], 99 );
		add_filter( 'astra_get_content_layout', [ __CLASS__, 'layout' ] );
		add_filter( 'astra_page_layout', [ __CLASS__, 'sidebar' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'assets' ], 30 );
		add_filter( 'body_class', [ __CLASS__, 'body_class' ] );
	}

	/** Article du blog ou projet affiché avec le modèle Tabula. */
	public static function applies(): bool {
		// Modèle prévu pour Astra (get_header/get_footer classiques) : jamais avec un thème bloc.
		if ( ! get_option( Tabula_Setup::OPTION_DONE ) || ! is_singular( [ 'post', Tabula_Portfolio::TYPE ] ) || ! Tabula_Astra::is_active() || wp_is_block_theme() ) {
			return false;
		}
		$template = (string) get_page_template_slug( get_queried_object_id() );
		return ! in_array( $template, [ 'elementor_canvas', 'elementor_header_footer' ], true );
	}

	public static function template( $template ) {
		return self::applies() ? TABULA_DIR . 'templates/single.php' : $template;
	}

	/** Astra : contenu pleine largeur et sans barre latérale (le modèle gère ses largeurs). */
	public static function layout( $layout ) {
		return self::applies() ? 'page-builder' : $layout;
	}

	public static function sidebar( $layout ) {
		return self::applies() ? 'no-sidebar' : $layout;
	}

	public static function body_class( $classes ) {
		if ( self::applies() ) {
			$classes[] = 'tb-single-page';
		}
		return $classes;
	}

	public static function assets(): void {
		if ( ! self::applies() ) {
			return;
		}
		Tabula_Grids::assets();
		wp_enqueue_style( 'tabula-grids' );
		wp_enqueue_script( 'tabula-grids' );
		wp_enqueue_style( 'tabula-single', TABULA_URL . 'assets/front/single.css', [ 'tabula-grids' ], TABULA_VERSION );
		wp_add_inline_style( 'tabula-single', self::variables_css() );
	}

	/**
	 * Couleurs et polices de la charte sur ces pages (hors Elementor, les variables ne sont pas
	 * publiées par Elementor) : mêmes valeurs que les sections.
	 */
	private static function variables_css(): string {
		$r   = Tabula_Presets::resolve( Tabula_Design_System::get_style() );
		$css = '';
		foreach ( $r['colors'] as $role => $value ) {
			$css .= '--' . $role . ':' . $value . ';';
		}
		// Liens dans le texte des articles : contraste du texte courant (4,5:1), la marque des
		// icônes et étoiles restant la couleur des boutons.
		$css .= '--tb-accent-link:' . Tabula_Presets::readable( $r['colors']['tb-accent'], $r['colors']['tb-bg'], 4.5 ) . ';';
		foreach ( $r['fonts'] as $role => $family ) {
			$css .= '--' . $role . ':"' . str_replace( '"', '', (string) $family ) . '";';
		}
		return 'body.tb-single-page{' . $css . '}';
	}

	/** Temps de lecture estimé (200 mots par minute). */
	public static function reading_time( WP_Post $post ): int {
		$words = str_word_count( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ) );
		return max( 1, (int) round( $words / 200 ) );
	}

	/** Adresse de la liste (page Blog ou Réalisations). */
	public static function list_url( string $type ): string {
		$map = Tabula_Pages::map();
		$key = Tabula_Portfolio::TYPE === $type ? 'projets' : 'blog';
		$id  = (int) ( $map[ $key ] ?? 0 );
		if ( $id && 'publish' === get_post_status( $id ) ) {
			return (string) get_permalink( $id );
		}
		if ( 'post' === $type && get_option( 'page_for_posts' ) ) {
			return (string) get_permalink( (int) get_option( 'page_for_posts' ) );
		}
		return '';
	}

	/** L'article est-il construit avec Elementor ? */
	public static function built_with_elementor( int $id ): bool {
		return 'builder' === get_post_meta( $id, '_elementor_edit_mode', true ) && class_exists( '\Elementor\Plugin' );
	}
}
