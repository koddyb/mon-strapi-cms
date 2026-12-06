<?php
/**
 * Bibliothèque d'icônes Lucide (plus de 2 000 icônes au trait, licence ISC) ajoutée à la
 * fenêtre d'icônes native d'Elementor, à côté de Font Awesome.
 *
 * - Dans l'éditeur, la fenêtre affiche les icônes avec la police officielle de Lucide, avec un
 *   libellé français (assets/lucide/tabula-lucide-search.json, via assets/editor/icons.js) : la
 *   recherche trouve « maison », « téléphone » comme « telephone », et les noms anglais.
 * - Sur le site, chaque icône est rendue en SVG (net à toutes les tailles, sans police à
 *   charger) ; sa couleur et sa taille suivent les réglages du widget.
 *
 * Fichiers générés par dev-tabula/tools/icons/build-lucide.py (assets/lucide, includes/lucide-icons.php).
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Icons {

	const LIBRARY = 'tabula-lucide';
	const VERSION = '1.56.0';

	private static ?array $paths = null;

	public static function init(): void {
		add_filter( 'elementor/icons_manager/additional_tabs', [ __CLASS__, 'tab' ] );
		add_action( 'elementor/editor/after_enqueue_scripts', [ __CLASS__, 'editor' ] );
	}

	/** Libellés français (et sans accents) des icônes dans la fenêtre d'icônes. */
	public static function editor(): void {
		wp_enqueue_script( 'tabula-icons', TABULA_URL . 'assets/editor/icons.js', [ 'elementor-editor' ], Tabula::asset_version( 'assets/editor/icons.js' ), true );
		wp_localize_script( 'tabula-icons', 'TABULA_ICONS', [
			'library' => self::LIBRARY,
			'labels'  => TABULA_URL . 'assets/lucide/tabula-lucide-search.json?v=' . rawurlencode( Tabula::asset_version( 'assets/lucide/tabula-lucide-search.json' ) ),
		] );
	}

	/** Onglet « Lucide » de la fenêtre d'icônes. */
	public static function tab( $tabs ) {
		$tabs                  = is_array( $tabs ) ? $tabs : [];
		$tabs[ self::LIBRARY ] = [
			'name'            => self::LIBRARY,
			'label'           => __( 'Lucide (Tabula)', 'tabula' ),
			'url'             => TABULA_URL . 'assets/lucide/tabula-lucide.css',
			'enqueue'         => [],
			'prefix'          => 'tbi-',
			'displayPrefix'   => 'tbi',
			'labelIcon'       => 'tbi tbi-sparkles-étincelles-magie',
			'ver'             => self::VERSION . '-' . TABULA_VERSION,
			'fetchJson'       => TABULA_URL . 'assets/lucide/tabula-lucide.json?v=' . rawurlencode( TABULA_VERSION ),
			'native'          => false,
			'render_callback' => [ __CLASS__, 'render' ],
		];
		// Sur le site, les icônes sont rendues en SVG : la police et sa feuille (126 Ko) ne servent qu'à
		// l'éditeur et à son aperçu. Sans « url », Elementor ne les charge pas pour les visiteurs.
		if ( ! is_admin() && ! isset( $_GET['elementor-preview'] ) && ! Tabula_Editor::is_preview() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			unset( $tabs[ self::LIBRARY ]['url'] );
		}
		return $tabs;
	}

	/**
	 * Rendu d'une icône en SVG au trait. Valeur Elementor : « tbi tbi-<nom> ».
	 *
	 * @param array  $icon       value, library.
	 * @param array  $attributes Attributs HTML transmis par le widget.
	 * @param string $tag        Balise d'origine (non utilisée : SVG).
	 */
	public static function render( $icon, $attributes = [], $tag = 'i' ): string {
		$value = is_array( $icon ) ? (string) ( $icon['value'] ?? '' ) : '';
		$key   = '';
		foreach ( preg_split( '/\s+/', $value ) as $class ) {
			if ( 0 === strpos( $class, 'tbi-' ) ) {
				$key = substr( $class, 4 );
			}
		}
		$paths = self::paths();
		if ( '' === $key || ! isset( $paths[ $key ] ) ) {
			return '';
		}
		$attributes = is_array( $attributes ) ? $attributes : [];
		$classes    = (array) ( $attributes['class'] ?? [] );
		unset( $attributes['class'] );
		$classes = array_merge( [ 'e-font-icon-svg', 'tbi-svg', 'tbi-' . $key ], array_map( 'strval', $classes ) );

		$attrs = '';
		foreach ( $attributes as $name => $val ) {
			$attrs .= ' ' . esc_attr( (string) $name ) . '="' . esc_attr( is_array( $val ) ? implode( ' ', $val ) : (string) $val ) . '"';
		}
		if ( ! isset( $attributes['aria-hidden'] ) && ! isset( $attributes['aria-label'] ) ) {
			$attrs .= ' aria-hidden="true"';
		}
		return '<svg' . $attrs . ' class="' . esc_attr( implode( ' ', array_filter( $classes ) ) ) . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">'
			. $paths[ $key ] // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- tracés générés à partir des fichiers officiels.
			. '</svg>';
	}

	/** Tracés SVG (chargés seulement quand une icône Lucide est affichée). */
	private static function paths(): array {
		if ( null === self::$paths ) {
			$file        = TABULA_DIR . 'includes/lucide-icons.php';
			self::$paths = file_exists( $file ) ? (array) require $file : [];
		}
		return self::$paths;
	}
}
