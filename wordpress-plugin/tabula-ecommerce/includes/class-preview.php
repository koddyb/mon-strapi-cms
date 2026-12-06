<?php
/**
 * Aperçu réel des modèles dans l'assistant et dans Tabula › Style.
 *
 * Chaque modèle de site a sa page d'accueil enregistrée telle qu'Elementor l'affiche
 * (assets/previews/<modèle>.html, avec des textes d'exemple). Cette page est entièrement
 * pilotée par les variables de la charte : l'aperçu la recolore et change ses polices en
 * direct, avec les mêmes calculs que le site (couleurs dérivées, mode sombre, réglages de
 * chaque typographie), avant même qu'Elementor soit installé.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Preview {

	/** Fond « graphite » de l'étape Structure : noir, gris et blanc, pour comparer les mises en page. */
	const GRAPHITE = [ 'accent' => '#1E1F21', 'accent2' => '#6E7175' ];

	private static ?array $classes = null;

	public static function init(): void {
		add_action( 'rest_api_init', [ __CLASS__, 'routes' ] );
	}

	public static function routes(): void {
		register_rest_route( Tabula_REST::NS, '/preview', [
			'methods'             => 'POST',
			'callback'            => fn( WP_REST_Request $r ) => rest_ensure_response( self::payload( (array) $r->get_json_params() ) ),
			'permission_callback' => [ 'Tabula_REST', 'can_manage' ],
		] );
	}

	/** Pages d'aperçu disponibles (une par modèle de site). */
	public static function available(): array {
		$out = [];
		foreach ( glob( TABULA_DIR . 'assets/previews/*.html' ) ?: [] as $file ) {
			$out[] = basename( $file, '.html' );
		}
		return $out;
	}

	/**
	 * Variables, réglages typographiques et polices à appliquer à une page d'aperçu.
	 *
	 * @param array $style Style demandé (palette, couleurs, fond, typographie, arrondis) ;
	 *                     « graphite » => true donne la version noir et blanc.
	 */
	public static function payload( array $style ): array {
		if ( ! empty( $style['graphite'] ) ) {
			$style = array_merge( $style, [ 'palette' => 'perso', 'typo' => 'moderne' ], self::GRAPHITE );
		}
		$style = Tabula_Presets::normalize( $style );
		$r     = Tabula_Presets::resolve( $style );
		$vars  = [];
		foreach ( $r['colors'] as $role => $value ) {
			$vars[ '--' . $role ] = $value;
		}
		foreach ( $r['fonts'] as $role => $family ) {
			$vars[ '--' . $role ] = $family;
		}
		// Palette d'Astra (menu, en-tête, pied de page), calculée comme sur le site.
		$c   = $r['colors'];
		$ast = [ $c['tb-accent'], $c['tb-accent-hover'], $c['tb-ink'], Tabula_Presets::mix( $c['tb-ink'], $c['tb-bg'], 0.24 ), $c['tb-bg'], $c['tb-surface'], $c['tb-contrast'], Tabula_Presets::mix( $c['tb-ink'], $c['tb-bg'], 0.86 ), $c['tb-on-contrast'] ];
		foreach ( $ast as $slot => $value ) {
			$vars[ '--ast-global-color-' . $slot ] = $value;
		}
		$t = $r['tokens'];
		$vars['--tb-h-scale'] = (string) (float) ( $t['h_scale'] ?? 1 ); // Taille des titres selon la typographie.
		foreach ( [ 'btn' => 'r_btn', 'sm' => 'r_sm', 'md' => 'r_md', 'lg' => 'r_lg', 'pill' => 'r_pill' ] as $name => $token ) {
			if ( isset( $t[ $token ] ) ) {
				$vars[ '--tb-r-' . $name ] = (int) $t[ $token ] . 'px';
			}
		}
		$heading = self::family( $r['fonts']['tb-font-heading'] ?? 'Inter Tight' );
		$body    = self::family( $r['fonts']['tb-font-body'] ?? 'Inter' );
		$css          = self::token_css( $t );
		// Textes rendus par Astra (menu, nom du site, pied de page) : mêmes polices que les sections.
		$css['extra'] = 'body,button,input,select,textarea,.site-header,.site-footer,.main-header-menu .menu-link{font-family:' . $body . ';}'
			. '.site-title,.site-title a,.tb-brand-name{font-family:' . $heading . ';font-weight:' . esc_attr( (string) ( $t['h_weight'] ?? '600' ) ) . ';}'
			. Tabula_Spacing::css()
			. ( 'light' === $style['theme'] ? Tabula_Spacing::light_css()
				// Thème Light : la première section est gris clair, le menu de l'en-tête transparent reste à l'encre.
				. '#masthead .ast-primary-header-bar{--ast-global-color-2:' . $ast[2] . '!important;--ast-global-color-3:' . $ast[3] . '!important;}' : '' );
		return [
			'vars'  => $vars,
			'css'   => $css,
			'fonts' => self::fonts_url( array_values( array_unique( array_values( $r['fonts'] ) ) ) ),
			'dark'  => (bool) $r['dark'],
			'transparent' => Tabula_Header::normalize( $style )['transparent'],
		];
	}

	/**
	 * Réglages propres à chaque typographie et à chaque arrondi (graisse, interlignage,
	 * espacement des lettres, casse, taille des chiffres, rayons), recalculés à partir des
	 * définitions des classes, avec les mêmes sélecteurs qu'Elementor.
	 */
	private static function token_css( array $tokens ): array {
		$media = [ 'tablet' => '@media (max-width:1024px)', 'mobile' => '@media (max-width:767px)' ];
		$out   = [ 'desktop' => '', 'tablet' => '', 'mobile' => '' ];
		foreach ( self::classes() as $class ) {
			foreach ( (array) ( $class['variants'] ?? [] ) as $variant ) {
				$bp    = $variant['meta']['breakpoint'] ?? 'desktop';
				$state = $variant['meta']['state'] ?? null;
				if ( ! isset( $out[ $bp ] ) || ( $state && 'hover' !== $state ) ) {
					continue;
				}
				$decl = '';
				foreach ( (array) ( $variant['props'] ?? [] ) as $prop => $value ) {
					$css = self::token_value( $value, $tokens );
					if ( null !== $css ) {
						$decl .= $prop . ':' . $css . ';';
					}
				}
				if ( $decl ) {
					$out[ $bp ] .= '.elementor .' . $class['label'] . ( $state ? ':hover' : '' ) . '{' . $decl . '}';
				}
			}
		}
		// Chaque part se place juste après la feuille des classes d'Elementor du même écran, avant
		// les styles propres aux éléments (qui gardent la priorité, comme sur le site).
		return [
			'desktop' => $out['desktop'],
			'tablet'  => $out['tablet'] ? $media['tablet'] . '{' . $out['tablet'] . '}' : '',
			'mobile'  => $out['mobile'] ? $media['mobile'] . '{' . $out['mobile'] . '}' : '',
		];
	}

	/** Valeur CSS d'une propriété qui dépend d'un jeton (null sinon). */
	private static function token_value( $value, array $tokens ): ?string {
		if ( ! is_array( $value ) ) {
			return null;
		}
		$type = $value['$$type'] ?? '';
		$v    = $value['value'] ?? null;
		if ( 'string' === $type && is_string( $v ) && preg_match( '/^%%([a-z_]+)%%$/', $v, $m ) && isset( $tokens[ $m[1] ] ) ) {
			return (string) $tokens[ $m[1] ];
		}
		if ( 'size' === $type && is_array( $v ) && is_string( $v['size'] ?? null ) && preg_match( '/^%%([a-z_]+)%%$/', $v['size'], $m ) && isset( $tokens[ $m[1] ] ) ) {
			$unit = (string) ( $v['unit'] ?? '' );
			return $tokens[ $m[1] ] . ( 'custom' === $unit ? '' : $unit );
		}
		return null;
	}

	private static function classes(): array {
		if ( null === self::$classes ) {
			$file          = TABULA_DIR . 'library/design/classes.json';
			$all           = file_exists( $file ) ? (array) json_decode( (string) file_get_contents( $file ), true ) : [];
			self::$classes = array_values( array_filter( $all, fn( $c ) => false !== strpos( (string) wp_json_encode( $c ), '%%' ) ) );
		}
		return self::$classes;
	}

	/** Pile de polices pour le CSS. */
	private static function family( string $name ): string {
		$serif = in_array( $name, [ 'Instrument Serif', 'Fraunces' ], true );
		$mono  = 'JetBrains Mono' === $name;
		return '"' . str_replace( '"', '', $name ) . '",' . ( $mono ? 'monospace' : ( $serif ? 'serif' : 'sans-serif' ) );
	}

	/** Feuille Google Fonts des polices de l'aperçu (dans l'administration seulement). */
	private static function fonts_url( array $families ): string {
		$parts = [];
		foreach ( $families as $name ) {
			$name    = trim( (string) $name );
			$parts[] = 'family=' . str_replace( ' ', '+', $name ) . ( 'Instrument Serif' === $name ? '' : ':wght@300;400;500;600;700' );
		}
		return $parts ? 'https://fonts.googleapis.com/css2?' . implode( '&', $parts ) . '&display=swap' : '';
	}
}
