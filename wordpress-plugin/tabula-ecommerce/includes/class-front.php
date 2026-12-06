<?php
/**
 * Côté site : petite feuille Tabula (sélection, formulaire WPForms) et réglage global des
 * animations natives d'Elementor (distance, courbe, absence de clignotement).
 * Aussi chargé dans l'aperçu de l'éditeur Elementor.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Front {

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue' ], 20 );
		add_action( 'wp_head', [ __CLASS__, 'prehide' ], 8 );
		add_action( 'wp_head', [ __CLASS__, 'generator' ], 1 );
		add_action( 'wp_footer', [ __CLASS__, 'tune_interactions' ], 5 );
	}

	/** Signature du site, comme WordPress ou Elementor : « fait avec Tabula Ecommerce » (aucune donnée envoyée). */
	public static function generator(): void {
		echo '<meta name="generator" content="Tabula Ecommerce ' . esc_attr( TABULA_VERSION ) . '">' . "\n";
	}

	public static function enqueue(): void {
		wp_enqueue_style( 'tabula', TABULA_URL . 'assets/front/tabula.css', [], Tabula::asset_version( 'assets/front/tabula.css' ) );
		wp_add_inline_style( 'tabula', self::radius_css() );
		wp_add_inline_style( 'tabula', Tabula_Spacing::css() ); // Espacement automatique entre sections.
		$style = Tabula_Design_System::get_style();
		// Sections ajoutées depuis la bibliothèque en thème Light ou Sombre : couleurs de leur vignette.
		wp_add_inline_style( 'tabula', Tabula_Presets::hors_theme_css( $style ) );
		$logo = 'filter:grayscale(100%) brightness(0) invert(1);';
		if ( 'light' === ( $style['theme'] ?? '' ) ) {
			wp_add_inline_style( 'tabula', Tabula_Spacing::light_css() ); // Sections sombres devenues gris clair.
			// Sauf celles restées sombres (hors thème) : logos clients en blanc, comme ailleurs.
			wp_add_inline_style( 'tabula', '.tb-hors-theme:is(.tb-bg-contrast,.tb-on-photo) .tb-logo-img,.tb-hors-theme :is(.tb-bg-contrast,.tb-card-contrast,.tb-card-glass-dark,.tb-on-photo) .tb-logo-img{' . $logo . '}' );
		} else {
			// Logos clients sur fond sombre : en blanc (toujours monochromes et atténués), sinon un logo
			// foncé disparaît. Pas en thème Light, où ces sections deviennent gris clair.
			wp_add_inline_style( 'tabula', ':is(.tb-bg-contrast,.tb-card-contrast,.tb-card-glass-dark,.tb-on-photo) .tb-logo-img{' . $logo . '}' );
		}
		self::fonts();
	}

	/**
	 * Polices de la charte sur toutes les pages : Elementor ne les charge que sur ses pages, or
	 * l'en-tête (logo texte), les articles, les projets, les archives et la page 404 s'en servent
	 * aussi. Elementor les imprime dans <head> (même mécanisme, hébergement local compris).
	 */
	private static function fonts(): void {
		if ( ! get_option( Tabula_Setup::OPTION_DONE ) || ! class_exists( '\Elementor\Plugin' ) || empty( \Elementor\Plugin::$instance->frontend ) ) {
			return;
		}
		$fonts = Tabula_Presets::resolve( Tabula_Design_System::get_style() )['fonts'];
		foreach ( array_unique( array_map( 'strval', $fonts ) ) as $family ) {
			if ( '' !== $family ) {
				\Elementor\Plugin::$instance->frontend->enqueue_font( $family );
			}
		}
	}

	/** Rayons du style choisi, pour les éléments rendus hors Elementor (formulaire). */
	public static function radius_css(): string {
		$r  = Tabula_Presets::resolve( Tabula_Design_System::get_style() )['tokens'];
		$px = fn( $v ) => ( (int) $v ) . 'px';
		// Graisse, espacement et casse des titres de la typographie (cartes des grilles).
		return sprintf(
			':root{--tb-r-btn:%s;--tb-r-sm:%s;--tb-r-md:%s;--tb-r-lg:%s;--tb-r-pill:%s;--tb-h-weight:%s;--tb-h-ls:%sem;--tb-h-case:%s;--tb-h-scale:%s;}',
			$px( $r['r_btn'] ),
			$px( $r['r_sm'] ),
			$px( $r['r_md'] ),
			$px( $r['r_lg'] ),
			$px( $r['r_pill'] ),
			preg_match( '/^\d{3}$/', (string) ( $r['h_weight_s'] ?? '' ) ) ? $r['h_weight_s'] : '600',
			(float) ( $r['h_ls_m'] ?? -0.01 ),
			in_array( $r['h_case'] ?? 'none', [ 'none', 'uppercase' ], true ) ? $r['h_case'] : 'none',
			// Taille des titres selon la typographie (une police large ou grasse paraît plus grande).
			(float) ( $r['h_scale'] ?? 1 )
		);
	}

	/**
	 * Animations d'entrée : les éléments qui apparaissent en fondu sont masqués dès le
	 * premier affichage (sinon ils clignotent avant l'animation). Sans JavaScript ou avec
	 * le mouvement réduit, ils restent visibles.
	 */
	public static function prehide(): void {
		$error = is_404() && class_exists( 'Tabula_Error_Page' ) ? Tabula_Error_Page::id() : 0; // Page 404 de Tabula.
		if ( ( ! is_singular() && ! $error ) || ! class_exists( '\Elementor\Plugin' ) || is_customize_preview() ) {
			return;
		}
		$plugin = \Elementor\Plugin::$instance;
		if ( ( isset( $plugin->preview ) && $plugin->preview->is_preview_mode() ) || ( isset( $plugin->editor ) && $plugin->editor->is_edit_mode() ) ) {
			return;
		}
		$post_id = $error ?: (int) get_queried_object_id();
		$cache   = get_post_meta( $post_id, 'elementor-interactions-cache', true );
		if ( ! is_array( $cache ) || ! $cache ) {
			return;
		}
		$ids = [];
		foreach ( $cache as $element_id => $items ) {
			foreach ( (array) $items as $item ) {
				$anim   = $item['value']['animation']['value'] ?? [];
				$effect = $anim['effect']['value'] ?? '';
				$type   = $anim['type']['value'] ?? 'in';
				if ( 'fade' === $effect && 'in' === $type ) {
					$ids[] = preg_replace( '/[^a-z0-9]/i', '', (string) $element_id );
					break;
				}
			}
		}
		if ( ! $ids ) {
			return;
		}
		$selector = implode( ',', array_map( fn( $id ) => '[data-interaction-id="' . $id . '"]', array_filter( $ids ) ) );
		// Filet de sécurité pour la première section (visible dès l'arrivée) : si le script des animations
		// est retardé (optimiseur « delay JS ») ou en erreur, elle réapparaît seule au bout de 2,5 s.
		$top  = [];
		$data = json_decode( (string) get_post_meta( $post_id, '_elementor_data', true ), true );
		$walk = function ( array $e ) use ( &$walk, &$top ) {
			$top[] = preg_replace( '/[^a-z0-9]/i', '', (string) ( $e['id'] ?? '' ) );
			foreach ( (array) ( $e['elements'] ?? [] ) as $c ) {
				is_array( $c ) && $walk( $c );
			}
		};
		if ( is_array( $data ) && ! empty( $data[0] ) && is_array( $data[0] ) ) {
			$walk( $data[0] );
		}
		$first = array_intersect( array_filter( $ids ), $top );
		$safe  = $first ? implode( ',', array_map( fn( $id ) => '[data-interaction-id="' . $id . '"]', $first ) ) . '{animation:tb-reveal 0s 2.5s forwards}@keyframes tb-reveal{to{opacity:1}}' : '';
		echo '<style id="tabula-prehide">@media (prefers-reduced-motion:no-preference){' . $selector . '{opacity:0}' . $safe . '}</style>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- identifiants filtrés.
			. '<noscript><style>' . $selector . '{opacity:1!important}</style></noscript>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Réglage global des animations natives : montée courte, courbe douce, et aucun
	 * déplacement pour les visiteurs qui ont demandé moins de mouvement.
	 */
	public static function tune_interactions(): void {
		if ( ! wp_script_is( 'elementor-interactions', 'enqueued' ) ) {
			return;
		}
		$js = 'window.ElementorInteractionsConfig=window.ElementorInteractionsConfig||{};'
			. '(function(c){var r=window.matchMedia&&window.matchMedia("(prefers-reduced-motion: reduce)").matches;'
			. 'c.slideDistance=r?0:34;c.scaleStart=r?1:0.94;c.defaultEasing=[0.22,1,0.36,1];})'
			. '(window.ElementorInteractionsConfig.constants=window.ElementorInteractionsConfig.constants||{});';
		wp_add_inline_script( 'elementor-interactions', $js, 'before' );
	}
}
