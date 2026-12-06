<?php
/**
 * Astra : réglages natifs du thème (palette, polices, largeur, en-tête et pied de page)
 * alignés sur la charte Tabula. Tout reste modifiable dans Apparence › Personnaliser.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Astra {

	const OPTION = 'astra-settings';

	/** Pied de page : la marque sur la moitié gauche, navigation et coordonnées à droite. */
	const FOOTER_LAYOUT = [ 'desktop' => '3-lheavy', 'tablet' => '2-equal', 'mobile' => 'full' ];
	const FOOTER_LINE   = 'var(--tb-contrast-line, rgba(255, 255, 255, 0.12))';

	public static function init(): void {
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'link_palette' ], 30 );
		add_action( 'init', [ __CLASS__, 'upgrade_buttons' ], 20 );
	}

	/**
	 * Texte des boutons d'Astra (fiche produit, catalogue, formulaires) : celui de la charte.
	 * Laissé vide, Astra le choisit lui-même et met du noir sur une marque moyennement claire
	 * (orange, par exemple), alors que tous les autres boutons ont un texte blanc.
	 */
	public static function button_ink( array &$s, string $fallback ): void {
		$ink                 = 'var(--tb-accent-ink,' . $fallback . ')';
		$s['button-color']   = $ink;
		$s['button-h-color'] = $ink;
	}

	/** Sites créés avant 1.5.20 : texte des boutons d'Astra renseigné dès la première page vue. */
	public static function upgrade_buttons(): void {
		if ( get_option( 'tabula_astra_button_ink' ) || ! self::is_active() || ! get_option( Tabula_Setup::OPTION_DONE ) ) {
			return;
		}
		update_option( 'tabula_astra_button_ink', 1, true );
		$s = get_option( self::OPTION, [] );
		if ( ! is_array( $s ) || ! empty( $s['button-color'] ) ) {
			return; // Couleur choisie dans Personnaliser : on n'y touche pas.
		}
		$c = Tabula_Presets::resolve( Tabula_Design_System::get_style() )['colors'];
		self::button_ink( $s, $c['tb-accent-ink'] );
		update_option( self::OPTION, $s );
		self::clear_cache();
	}

	public static function is_active(): bool {
		return 'astra' === get_template();
	}

	/**
	 * Relie la palette Astra aux variables Elementor : une couleur changée dans
	 * Elementor › Variables se répercute aussitôt sur l'en-tête et le pied de page.
	 * (Les mêmes valeurs sont aussi enregistrées dans Astra, pour le cas où Tabula serait désactivé.)
	 * Les pages sans Elementor (blog, articles, recherche, 404) n'ont pas ces variables :
	 * chaque lien porte donc la couleur enregistrée dans Astra comme valeur de repli.
	 */
	public static function link_palette(): void {
		if ( ! self::is_active() || ! wp_style_is( 'astra-theme-css', 'enqueued' ) ) {
			return;
		}
		$saved   = get_option( self::OPTION, [] );
		$palette = is_array( $saved ) ? (array) ( $saved['global-color-palette']['palette'] ?? [] ) : [];
		$map     = [ 0 => 'tb-accent', 1 => 'tb-accent-hover', 2 => 'tb-ink', 4 => 'tb-bg', 5 => 'tb-surface', 6 => 'tb-contrast', 8 => 'tb-on-contrast' ];
		$css     = ':root{';
		foreach ( $map as $slot => $var ) {
			$fallback = isset( $palette[ $slot ] ) && is_string( $palette[ $slot ] ) && preg_match( '/^#[0-9a-f]{3,8}$/i', $palette[ $slot ] ) ? ',' . $palette[ $slot ] : '';
			if ( ! $fallback ) {
				continue; // Sans valeur sûre, on laisse la couleur d'Astra telle quelle.
			}
			$css .= sprintf( '--ast-global-color-%d:var(--%s%s);', $slot, $var, $fallback );
		}
		$css .= '}';

		// En-tête et pied de page alignés sur la grille des sections (1240 px, marges fluides).
		$css .= ':root{--tb-content:1240px;--tb-gutter:clamp(1.25rem,0.6rem + 2.8vw,3rem);}'
			. '.site-header .site-primary-header-wrap.ast-container{max-width:calc(var(--tb-content) + 2 * var(--tb-gutter));padding-left:var(--tb-gutter);padding-right:var(--tb-gutter);}'
			. '#masthead #ast-mobile-header .ast-primary-header-bar{padding-left:var(--tb-gutter);padding-right:var(--tb-gutter);}'
			. '.site-footer .ast-builder-grid-row-container{padding-left:var(--tb-gutter);padding-right:var(--tb-gutter);}'
			. '.site-footer .ast-builder-grid-row-container .ast-builder-grid-row{max-width:var(--tb-content);}'
			// Pages sans Elementor (blog, recherche, 404) : même grille que l'en-tête ; articles en colonne étroite.
			. '.ast-plain-container .site-content>.ast-container,body .ast-archive-entry-banner[data-post-type]>.ast-container{max-width:calc(var(--tb-content) + 2 * var(--tb-gutter));padding-left:var(--tb-gutter);padding-right:var(--tb-gutter);}'
			. '@media (max-width:921px){.ast-narrow-container .site-content>.ast-container{padding-left:var(--tb-gutter);padding-right:var(--tb-gutter);}}'
			// Images à la une (cartes du blog, articles) : recadrées au format choisi, jamais étirées.
			. '.post-thumb-img-content img,.ast-single-post .post-thumb-img-content img,.ast-article-single .wp-post-image{object-fit:cover;object-position:center;height:auto;}'
			// Bouton du menu mobile : pas de pointillés après un clic (le contour clavier reste).
			. '#masthead .ast-button-wrap .menu-toggle:focus:not(:focus-visible){outline:0;border-style:none;}'
			// Menu mobile déroulant : bien détaché du contenu qu'il recouvre.
			. '.ast-mobile-header-wrap .ast-mobile-header-content{border-bottom:1px solid var(--ast-global-color-7);box-shadow:0 28px 40px -28px rgba(0,0,0,.3);}'
			// Colonnes du pied de page empilées (tablette, mobile) : un peu d'air entre les blocs.
			. '@media (max-width:921px){.site-footer .site-primary-footer-wrap .ast-builder-grid-row{row-gap:28px;}}';
		$resolved = Tabula_Presets::resolve( Tabula_Design_System::get_style() );
		$css     .= Tabula_Brand::css(
			is_array( $saved ) ? (string) ( $saved['headings-font-family'] ?? '' ) : '',
			$resolved['dark'],
			is_array( $saved ) ? (string) ( $saved['headings-font-weight'] ?? '600' ) : '600'
		);
		$css     .= self::footer_css( $resolved );
		if ( get_option( Tabula_Setup::OPTION_DONE ) ) {
			$css .= Tabula_Header::css( $resolved['colors'], $resolved['tokens'], $resolved['dark'] );
		}
		wp_add_inline_style( 'astra-theme-css', $css );
	}

	/** Mélange deux couleurs hexadécimales (t = part de $b). */
	private static function mix( string $a, string $b, float $t ): string {
		$pa = array_map( 'hexdec', str_split( ltrim( $a, '#' ), 2 ) );
		$pb = array_map( 'hexdec', str_split( ltrim( $b, '#' ), 2 ) );
		$c  = [];
		foreach ( [ 0, 1, 2 ] as $i ) {
			$c[] = (int) round( $pa[ $i ] + ( $pb[ $i ] - $pa[ $i ] ) * $t );
		}
		return sprintf( '#%02X%02X%02X', ...$c );
	}

	private static function radius_fields( int $r ): array {
		$v = (string) $r;
		$d = [ 'top' => $v, 'right' => $v, 'bottom' => $v, 'left' => $v ];
		return [ 'desktop' => $d, 'tablet' => $d, 'mobile' => $d, 'desktop-unit' => 'px', 'tablet-unit' => 'px', 'mobile-unit' => 'px' ];
	}

	private static function responsive( string $value ): array {
		return [ 'desktop' => $value, 'tablet' => '', 'mobile' => '' ];
	}

	public static function bg( string $color ): array {
		$one = [
			'background-color'      => $color,
			'background-image'      => '',
			'background-repeat'     => 'repeat',
			'background-position'   => 'center center',
			'background-size'       => 'auto',
			'background-attachment' => 'scroll',
			'overlay-type'          => '',
			'overlay-color'         => '',
			'overlay-opacity'       => '',
			'overlay-gradient'      => '',
		];
		$empty = array_merge( $one, [ 'background-color' => '' ] );
		return [ 'desktop' => $one, 'tablet' => $empty, 'mobile' => $empty ];
	}

	/**
	 * Couleurs, polices et arrondis (appelé à chaque changement de style).
	 */
	public static function sync_style( array $resolved ): void {
		if ( ! self::is_active() ) {
			return;
		}
		$c   = $resolved['colors'];
		$f   = $resolved['fonts'];
		$r   = $resolved['tokens'];
		$ink = $c['tb-ink'];
		$bg  = $c['tb-bg'];

		$palette = [
			$c['tb-accent'],
			$c['tb-accent-hover'],
			$ink,
			self::mix( $ink, $bg, 0.24 ),
			$bg,
			$c['tb-surface'],
			$c['tb-contrast'],
			self::mix( $ink, $bg, 0.86 ),
			$c['tb-on-contrast'],
		];

		update_option( 'astra-color-palettes', [
			'currentPalette' => 'palette_1',
			'palettes'       => [
				'palette_1' => $palette,
				'palette_2' => $palette,
				'palette_3' => $palette,
				'palette_4' => $palette,
			],
			'flag'           => false,
		] );

		$s                                 = get_option( self::OPTION, [] );
		$s                                 = is_array( $s ) ? $s : [];
		$s['global-color-palette']         = [ 'palette' => $palette, 'flag' => false ];
		$s['body-font-family']             = "'" . $f['tb-font-body'] . "', sans-serif";
		$s['body-font-weight']             = '400';
		$s['body-font-variant']            = '400';
		$s['headings-font-family']         = "'" . $f['tb-font-heading'] . "', sans-serif";
		$s['headings-font-weight']         = (string) ( $resolved['tokens']['h_weight'] ?? '500' );
		$s['headings-text-transform']      = 'uppercase' === ( $resolved['tokens']['h_case'] ?? '' ) ? 'uppercase' : '';
		$s['ast-dynamic-archive-post-title-font-weight'] = $s['headings-font-weight'];
		$s['font-weight-site-title']                     = $s['headings-font-weight'];
		$s['ast-dynamic-single-post-title-font-weight']  = $s['headings-font-weight'];
		$s['font-size-body']               = [ 'desktop' => 16, 'tablet' => '', 'mobile' => '', 'desktop-unit' => 'px', 'tablet-unit' => 'px', 'mobile-unit' => 'px' ];
		$s['button-radius-fields']         = self::radius_fields( (int) $r['r_btn'] );
		$s['post-card-border-radius']      = self::radius_fields( (int) $r['r_md'] );
		$s['header-button1-border-radius-fields'] = self::radius_fields( (int) $r['r_btn'] );
		$s['header-button1-back-color']    = self::responsive( 'var(--ast-global-color-0)' );
		$s['header-button1-back-h-color']  = self::responsive( 'var(--ast-global-color-1)' );
		// Texte du bouton relié à la variable de la charte (valeur calculée en repli).
		$s['header-button1-text-color']    = self::responsive( 'var(--tb-accent-ink,' . $c['tb-accent-ink'] . ')' );
		$s['header-button1-text-h-color']  = self::responsive( 'var(--tb-accent-ink,' . $c['tb-accent-ink'] . ')' );
		$s['header-button1-border-color']  = self::responsive( 'var(--ast-global-color-0)' );
		self::button_ink( $s, $c['tb-accent-ink'] );
		Tabula_Header::astra_settings( $s, $resolved['style'] ?? [] );
		update_option( self::OPTION, $s );

		self::clear_cache();
	}

	/**
	 * Mise en page complète : largeur, en-tête, pied de page.
	 *
	 * @param array $ctx contact_url, phone, email, address, tagline.
	 */
	public static function setup( array $ctx = [] ): void {
		if ( ! self::is_active() ) {
			return;
		}
		$ctx = wp_parse_args( $ctx, [
			'contact_url' => home_url( '/contact/' ),
			'button'      => __( 'Nous contacter', 'tabula' ),
			'email'       => get_option( 'admin_email' ),
			'phone'       => '',
			'address'     => '',
			'tagline'     => get_bloginfo( 'description' ),
			'layout'      => 'base',
			'logo'        => Tabula_Brand::logo_id(),
		] );

		$s = get_option( self::OPTION, [] );
		$s = is_array( $s ) ? $s : [];

		// Polices Google hébergées sur le site (RGPD) et préchargées.
		$admin                        = get_option( 'astra_admin_settings', [] );
		$admin                        = is_array( $admin ) ? $admin : [];
		$admin['self_hosted_gfonts']  = true;
		$admin['preload_local_fonts'] = true;
		update_option( 'astra_admin_settings', $admin );

		// Conteneur et mise en page par défaut.
		$s['site-content-width']             = 1280;
		$s['site-layout']                    = 'ast-full-width-layout';
		$s['ast-site-content-layout']        = 'normal-width-container';
		$s['site-content-style']             = 'unboxed';
		$s['site-sidebar-layout']            = 'no-sidebar';
		$s['single-page-ast-content-layout'] = 'full-width-container';
		$s['single-page-sidebar-layout']     = 'no-sidebar';
		$s['scroll-to-top-enable']           = false;
		$s['link-color']                     = 'var(--ast-global-color-2)';

		// Blog : grille d'articles (image, catégorie, titre, date, extrait) et articles en colonne étroite.
		$s['blog-layout']                      = 'blog-layout-4';
		$s['blog-post-structure']              = [ 'image', 'category', 'title', 'title-meta', 'excerpt' ];
		$s['blog-meta']                        = [ 'date' ];
		$s['blog-post-per-page']               = 9;
		$s['blog-hover-effect']                = 'zoom-in';
		$s['blog-image-ratio-type']            = 'predefined';
		$s['blog-image-ratio-pre-scale']       = '16/9';
		$s['archive-post-sidebar-layout']      = 'no-sidebar';
		$s['single-post-sidebar-layout']       = 'no-sidebar';
		$s['single-post-ast-content-layout']   = 'narrow-width-container';
		$s['ast-dynamic-single-post-metadata'] = [ 'date' ];

		// Article : image à la une sous le titre, au format 16:9.
		$s['ast-dynamic-single-post-structure']                                = [ 'ast-dynamic-single-post-title', 'ast-dynamic-single-post-meta', 'ast-dynamic-single-post-image' ];
		$s['ast-dynamic-single-post-article-featured-image-position-layout-1'] = 'none';
		$s['ast-dynamic-single-post-article-featured-image-ratio-type']        = 'predefined';
		$s['ast-dynamic-single-post-article-featured-image-ratio-pre-scale']   = '16/9';

		// Page Blog : titre et phrase d'introduction au-dessus de la grille (bannière native d'Astra).
		$align = 'douceur' === $ctx['layout'] ? 'center' : 'left';
		$s['ast-dynamic-archive-post-banner-on-blog']       = true;
		$s['ast-dynamic-archive-post-layout']               = 'layout-2';
		$s['ast-dynamic-archive-post-structure']            = [ 'ast-dynamic-archive-post-title', 'ast-dynamic-archive-post-description' ];
		$s['ast-dynamic-archive-post-custom-description']   = __( 'Présentez votre blog en une phrase : les sujets que vous abordez et pour qui.', 'tabula' );
		$s['ast-dynamic-archive-post-horizontal-alignment'] = [ 'desktop' => $align, 'tablet' => $align, 'mobile' => $align ];
		$s['ast-dynamic-archive-post-banner-width-type']    = 'fullwidth';
		$s['ast-dynamic-archive-post-banner-image-type']    = 'custom';
		$s['ast-dynamic-archive-post-banner-custom-bg']     = self::bg( 'var(--ast-global-color-4)' );
		$s['ast-dynamic-archive-post-banner-height']        = [ 'desktop' => '', 'tablet' => '', 'mobile' => '' ];
		$s['ast-dynamic-archive-post-banner-padding']       = [
			'desktop'      => [ 'top' => 72, 'right' => '', 'bottom' => 0, 'left' => '' ],
			'tablet'       => [ 'top' => 56, 'right' => '', 'bottom' => 0, 'left' => '' ],
			'mobile'       => [ 'top' => 40, 'right' => '', 'bottom' => 0, 'left' => '' ],
			'desktop-unit' => 'px',
			'tablet-unit'  => 'px',
			'mobile-unit'  => 'px',
		];
		$s['ast-dynamic-archive-post-title-font-size']      = [ 'desktop' => 56, 'tablet' => 44, 'mobile' => 36, 'desktop-unit' => 'px', 'tablet-unit' => 'px', 'mobile-unit' => 'px' ];
		$s['ast-dynamic-archive-post-text-font-size']       = [ 'desktop' => 18, 'tablet' => 17, 'mobile' => 16, 'desktop-unit' => 'px', 'tablet-unit' => 'px', 'mobile-unit' => 'px' ];
		$s['ast-dynamic-archive-post-banner-title-color']   = 'var(--ast-global-color-2)';
		$s['ast-dynamic-archive-post-banner-text-color']    = 'var(--ast-global-color-3)';
		$s['ast-dynamic-archive-post-elements-gap']         = 16;

		// En-tête : logo / titre à gauche, menu au centre, bouton à droite.
		$s['header-desktop-items'] = [
			'popup'   => [ 'popup_content' => [ 'mobile-menu', 'button-1' ] ],
			'above'   => [ 'above_left' => [], 'above_left_center' => [], 'above_center' => [], 'above_right_center' => [], 'above_right' => [] ],
			'primary' => [ 'primary_left' => [ 'logo' ], 'primary_left_center' => [], 'primary_center' => [ 'menu-1' ], 'primary_right_center' => [], 'primary_right' => [ 'button-1' ] ],
			'below'   => [ 'below_left' => [], 'below_left_center' => [], 'below_center' => [], 'below_right_center' => [], 'below_right' => [] ],
		];
		$s['header-mobile-items'] = [
			'popup'   => [ 'popup_content' => [ 'mobile-menu', 'button-1' ] ],
			'above'   => [ 'above_left' => [], 'above_center' => [], 'above_right' => [] ],
			'primary' => [ 'primary_left' => [ 'logo' ], 'primary_center' => [], 'primary_right' => [ 'mobile-trigger' ] ],
			'below'   => [ 'below_left' => [], 'below_center' => [], 'below_right' => [] ],
		];
		$s['hb-header-height']            = [ 'desktop' => 84, 'tablet' => 72, 'mobile' => 68 ];
		$s['hb-header-main-layout-width'] = 'content';
		$s['hb-header-main-sep']          = 1;
		$s['hb-header-main-sep-color']    = 'var(--ast-global-color-7)';
		$s['hb-header-bg-obj-responsive'] = self::bg( 'var(--ast-global-color-4)' );
		$s['hb-header-main-menu-align']   = 'inline';

		// Logo ou nom de l'entreprise (jamais l'adresse du site), en police des titres.
		$s['display-site-tagline-responsive'] = [ 'desktop' => 0, 'tablet' => 0, 'mobile' => 0 ];
		$s['font-size-site-title']            = [ 'desktop' => 21, 'tablet' => 20, 'mobile' => 19, 'desktop-unit' => 'px', 'tablet-unit' => 'px', 'mobile-unit' => 'px' ];
		$s['header-color-site-title']         = 'var(--ast-global-color-2)';
		$s['header-color-h-site-title']       = 'var(--ast-global-color-2)';

		$s['header-menu1-font-size']          = [ 'desktop' => 15, 'tablet' => '', 'mobile' => '', 'desktop-unit' => 'px', 'tablet-unit' => 'px', 'mobile-unit' => 'px' ];
		$s['header-menu1-font-weight']        = '500';
		$s['header-menu1-menu-hover-animation'] = '';
		self::menu_colors( $s );

		$s['header-button1-text']        = $ctx['button'];
		$s['header-button1-link-option'] = [ 'url' => $ctx['contact_url'], 'new_tab' => false, 'link_rel' => '' ];
		$s['header-button1-font-size']   = [ 'desktop' => 15, 'tablet' => '', 'mobile' => '', 'desktop-unit' => 'px', 'tablet-unit' => 'px', 'mobile-unit' => 'px' ];
		$s['header-button1-font-weight'] = '500';
		$s['header-button1-padding']     = [
			'desktop'      => [ 'top' => '13', 'right' => '22', 'bottom' => '13', 'left' => '22' ],
			'tablet'       => [ 'top' => '', 'right' => '', 'bottom' => '', 'left' => '' ],
			'mobile'       => [ 'top' => '', 'right' => '', 'bottom' => '', 'left' => '' ],
			'desktop-unit' => 'px',
			'tablet-unit'  => 'px',
			'mobile-unit'  => 'px',
		];

		$s['mobile-header-toggle-btn-style'] = 'minimal';
		$s['mobile-header-toggle-btn-color'] = 'var(--ast-global-color-2)';
		self::mobile_menu( $s );

		// Pied de page contrasté : présentation, menu, coordonnées, puis mentions.
		$s['footer-desktop-items'] = [
			'above'   => [ 'above_1' => [], 'above_2' => [], 'above_3' => [], 'above_4' => [], 'above_5' => [] ],
			'primary' => [ 'primary_1' => [ 'html-1' ], 'primary_2' => [ 'menu' ], 'primary_3' => [ 'html-2' ], 'primary_4' => [], 'primary_5' => [] ],
			'below'   => [ 'below_1' => [ 'copyright' ], 'below_2' => [], 'below_3' => [], 'below_4' => [], 'below_5' => [] ],
		];
		$s['hb-footer-column']           = '3';
		$s['hb-footer-layout']           = self::FOOTER_LAYOUT;
		$s['hb-footer-layout-width']     = 'content';
		$s['hb-footer-bg-obj-responsive'] = self::bg( 'var(--ast-global-color-6)' );
		$s['hb-footer-main-sep']         = 0;
		$s['hbb-footer-column']          = '1';
		$s['hbb-footer-layout']          = [ 'desktop' => 'full', 'tablet' => 'full', 'mobile' => 'full' ];
		$s['hbb-footer-layout-width']    = 'content';
		$s['hbb-footer-bg-obj-responsive'] = self::bg( 'var(--ast-global-color-6)' );
		$s['hbb-footer-separator']       = 1;
		$s['hbb-footer-top-border-color'] = self::FOOTER_LINE;
		$s['hbb-footer-height']          = 80;


		self::identity_settings( $s, $ctx );
		foreach ( [ 1, 2 ] as $i ) {
			$s[ 'footer-html-' . $i . 'color' ]        = self::responsive( 'var(--ast-global-color-8)' );
			$s[ 'footer-html-' . $i . 'link-color' ]   = self::responsive( 'var(--ast-global-color-8)' );
			$s[ 'footer-html-' . $i . 'link-h-color' ] = self::responsive( 'var(--ast-global-color-0)' );
			$s[ 'footer-html-' . $i . '-alignment' ]   = [ 'desktop' => 'left', 'tablet' => 'left', 'mobile' => 'left' ];
		}
		$s['footer-copyright-editor']     = self::copyright_html();
		$s['footer-copyright-color']      = 'var(--ast-global-color-8)';
		$s['footer-copyright-alignment']  = [ 'desktop' => 'left', 'tablet' => 'left', 'mobile' => 'left' ];
		$s['footer-menu-color-responsive']   = self::responsive( 'var(--ast-global-color-8)' );
		$s['footer-menu-h-color-responsive'] = self::responsive( 'var(--ast-global-color-0)' );
		$s['footer-menu-a-color-responsive'] = self::responsive( 'var(--ast-global-color-8)' );
		$s['footer-menu-layout']             = [ 'desktop' => 'vertical', 'tablet' => 'vertical', 'mobile' => 'vertical' ];
		$s['footer-menu-alignment']          = [ 'desktop' => 'flex-start', 'tablet' => 'flex-start', 'mobile' => 'flex-start' ];
		// Astra décale les liens de 20 px sur tablette et mobile : alignés sur le reste du pied de page.
		$s['footer-main-menu-spacing'] = [
			'desktop'      => [ 'top' => '', 'right' => '', 'bottom' => '', 'left' => '' ],
			'tablet'       => [ 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0' ],
			'mobile'       => [ 'top' => '', 'right' => '', 'bottom' => '', 'left' => '' ],
			'desktop-unit' => 'px',
			'tablet-unit'  => 'px',
			'mobile-unit'  => 'px',
		];

		/** Réglages Astra posés à la création du site (la boutique y ajoute panier, compte et recherche). */
		$s = (array) apply_filters( 'tabula_astra_settings', $s, $ctx );
		update_option( self::OPTION, $s );
		self::sync_style( Tabula_Presets::resolve( Tabula_Design_System::get_style() ) );
	}

	/**
	 * Identité modifiée (Tabula › Réglages) : logo ou nom dans l'en-tête, présentation et
	 * coordonnées dans le pied de page.
	 *
	 * @param array $ctx logo, tagline, email, phone, address.
	 */
	public static function identity( array $ctx ): void {
		$ctx = wp_parse_args( $ctx, [
			'logo'    => Tabula_Brand::logo_id(),
			'tagline' => get_bloginfo( 'description' ),
			'email'   => Tabula_Forms::recipient(),
			'phone'   => '',
			'address' => '',
		] );
		if ( ! self::is_active() ) {
			self::set_logo( (int) $ctx['logo'] );
			return;
		}
		$s = get_option( self::OPTION, [] );
		$s = is_array( $s ) ? $s : [];
		self::identity_settings( $s, $ctx, false );
		update_option( self::OPTION, $s );
		self::clear_cache();
	}

	/** Logo du thème (Apparence › Personnaliser › Identité du site). */
	private static function set_logo( int $logo ): int {
		if ( $logo && wp_attachment_is_image( $logo ) ) {
			set_theme_mod( 'custom_logo', $logo );
			return $logo;
		}
		remove_theme_mod( 'custom_logo' );
		return 0;
	}

	/**
	 * @param bool $force Réécrire le pied de page même s'il a été personnalisé (création du site).
	 */
	private static function identity_settings( array &$s, array $ctx, bool $force = true ): void {
		$logo = self::set_logo( (int) ( $ctx['logo'] ?? 0 ) );
		// Avec un logo, le nom n'est plus écrit à côté (il reste le texte alternatif du logo).
		$s['display-site-title-responsive']    = $logo ? [ 'desktop' => 0, 'tablet' => 0, 'mobile' => 0 ] : [ 'desktop' => 1, 'tablet' => 1, 'mobile' => 1 ];
		$s['ast-header-responsive-logo-width'] = [ 'desktop' => 150, 'tablet' => 130, 'mobile' => 130 ];
		// Un pied de page écrit à la main (Apparence › Personnaliser) n'est pas écrasé.
		$html1 = (string) ( $s['footer-html-1'] ?? '' );
		$html2 = (string) ( $s['footer-html-2'] ?? '' );
		if ( $force || '' === $html1 || false !== strpos( $html1, '[tabula_marque]' ) || 0 === strpos( $html1, '<p style="font-size:22px;font-weight:600;margin:0 0 12px;">[site_title]</p>' ) ) {
			$s['footer-html-1'] = self::brand_html( (string) ( $ctx['tagline'] ?? '' ) );
		}
		if ( $force || '' === $html2 || false !== strpos( $html2, 'tb-footer-contact' ) || 0 === strpos( $html2, '<p style="margin:0 0 8px;opacity:.6;font-size:13px;letter-spacing:.08em;text-transform:uppercase;">' ) ) {
			$s['footer-html-2'] = self::contact_html( (string) ( $ctx['email'] ?? '' ), (string) ( $ctx['phone'] ?? '' ), (string) ( $ctx['address'] ?? '' ) );
		}
	}

	/** Pied de page, 1re colonne : logo (ou nom), activité et bouton vers la page Contact. */
	private static function brand_html( string $tagline ): string {
		return '<div class="tb-footer-brand">[tabula_marque]</div>'
			. '<p class="tb-footer-tagline">' . esc_html( $tagline ? $tagline : __( 'Décrivez votre activité en une phrase.', 'tabula' ) ) . '</p>'
			. '<p class="tb-footer-action"><a class="tb-footer-cta" href="' . esc_url( Tabula_Pages::url_for( 'contact' ) ) . '">' . esc_html__( 'Nous contacter', 'tabula' ) . '</a></p>';
	}

	/**
	 * Pied de page : marque sur la moitié gauche (nom, activité, lien vers Contact), navigation
	 * et coordonnées à droite avec des libellés à la couleur de marque, barre du bas aérée.
	 * Couleurs de la charte avec leurs valeurs calculées en repli (pages sans Elementor).
	 */
	private static function footer_css( array $resolved ): string {
		$c    = $resolved['colors'];
		$acc  = 'var(--tb-accent-dark-text,' . $c['tb-accent-dark-text'] . ')';
		// Boutique : titres de colonnes et lien du pied de page neutres (la marque reste sur les icônes).
		$shop = defined( 'TABULA_EDITION' ) && 'ecommerce' === TABULA_EDITION;
		$lab  = $shop ? 'color-mix(in srgb,var(--tb-on-contrast,#fff) 55%,transparent)' : $acc;
		$cta  = $shop ? 'var(--tb-on-contrast,#fff)' : $acc;
		$line = 'var(--tb-contrast-line,' . $c['tb-contrast-line'] . ')';
		$icon = function ( string $paths ): string {
			$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $paths . '</svg>';
			return 'url("data:image/svg+xml,' . rawurlencode( $svg ) . '")';
		};
		$icons = [
			'mail'  => $icon( '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>' ),
			'phone' => $icon( '<path d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384"/>' ),
			'pin'   => $icon( '<path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>' ),
		];
		// Filet en haut : le pied de page reste détaché d'une dernière section de même fond
		// (inutile, et visible comme un trait, sous une dernière section photo). Peint sur le fond
		// du pied de page : une bordure, même transparente, laissait voir le fond blanc de la page.
		$css = '#colophon>:first-child{box-shadow:inset 0 1px 0 ' . $line . ';}'
			. 'body:has(#content :is(.elementor[data-elementor-type="wp-page"],.elementor[data-elementor-type="wp-page"]>.elementor-section-wrap)>.elementor-element.tb-on-photo:last-child) #colophon>:first-child{box-shadow:none;}'
			. '#colophon .site-primary-footer-wrap{padding-top:clamp(56px,2.5rem + 3vw,96px);padding-bottom:clamp(48px,2rem + 2.5vw,80px);}'
			. '#colophon .site-primary-footer-wrap .ast-builder-grid-row{column-gap:clamp(2rem,1rem + 3vw,5rem);row-gap:40px;}'
			// Marque
			. '.site-footer .tb-footer-brand .tb-brand-name{font-size:clamp(24px,1.2rem + .6vw,30px);}'
			. '.site-footer .tb-footer-tagline{margin:14px 0 0;max-width:340px;font-size:15px;line-height:1.6;opacity:.72;}'
			. '.site-footer .tb-footer-action{margin:28px 0 0;}'
			. '#colophon .tb-footer-cta{display:inline-flex;align-items:center;gap:10px;padding:0 0 6px;border-bottom:1px solid color-mix(in srgb,' . $cta . ' 45%,transparent);color:' . $cta . ';font-size:15px;font-weight:500;line-height:1.3;text-decoration:none;}'
			. '#colophon .tb-footer-cta::after{content:"\2192";transition:transform .3s ease;}'
			. '#colophon .tb-footer-cta:hover,#colophon .tb-footer-cta:focus{color:' . $cta . ';border-bottom-color:' . $cta . ';}'
			. '#colophon .tb-footer-cta:hover::after{transform:translateX(4px);}'
			// Libellés « Navigation » et « Contact »
			. '#colophon .tb-footer-label{margin:0 0 20px;font-size:12px;font-weight:500;line-height:1.4;letter-spacing:.12em;text-transform:uppercase;color:' . $lab . ';opacity:1;}'
			// Navigation
			. '.site-footer #astra-footer-menu{display:flex;flex-direction:column;gap:12px;}'
			. '.site-footer #astra-footer-menu .menu-item{margin:0;}'
			. '.site-footer #astra-footer-menu .menu-link{padding:0;line-height:1.5;opacity:.82;transition:opacity .2s ease;}'
			. '.site-footer #astra-footer-menu .menu-link:hover,.site-footer #astra-footer-menu .current-menu-item>.menu-link{opacity:1;}'
			// Coordonnées, avec une petite icône à la couleur de marque
			. '.site-footer .tb-footer-contact .tb-fc{display:flex;align-items:flex-start;gap:12px;margin:0 0 14px;line-height:1.5;}'
			. '.site-footer .tb-footer-contact .tb-fc:last-child{margin-bottom:0;}'
			. '.site-footer .tb-footer-contact .tb-fc::before{content:"";flex:0 0 16px;width:16px;height:16px;margin-top:3px;background-color:' . $acc . ';-webkit-mask:var(--tb-fc-icon) center/contain no-repeat;mask:var(--tb-fc-icon) center/contain no-repeat;}'
			. '.site-footer .tb-fc-mail{--tb-fc-icon:' . $icons['mail'] . ';}'
			. '.site-footer .tb-fc-phone{--tb-fc-icon:' . $icons['phone'] . ';}'
			. '.site-footer .tb-fc-pin{--tb-fc-icon:' . $icons['pin'] . ';opacity:.72;}'
			. '.site-footer .tb-footer-contact a{overflow-wrap:anywhere;opacity:.82;transition:opacity .2s ease;}'
			. '.site-footer .tb-footer-contact a:hover{opacity:1;}'
			// Barre du bas : mentions à gauche, liens légaux à droite
			. '#colophon .site-below-footer-wrap{border-top-color:' . $line . ';}'
			. '.site-below-footer-wrap .site-footer-section,.site-below-footer-wrap .ast-footer-copyright{width:100%;}'
			. '.site-below-footer-wrap .ast-footer-copyright p{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px 32px;margin:0;font-size:14px;}'
			. '.site-below-footer-wrap .tb-copy{opacity:.72;}'
			. '.site-below-footer-wrap .tb-legal{display:inline-flex;flex-wrap:wrap;gap:8px 28px;}'
			. '.site-below-footer-wrap .tb-legal a{text-decoration:none;opacity:.72;transition:opacity .2s ease;}'
			. '.site-below-footer-wrap .tb-legal a:hover{opacity:1;}'
			// Tablette : la marque sur toute la largeur, navigation et contact côte à côte ; mobile : empilés.
			. '@media (max-width:921px){#colophon .site-primary-footer-wrap .site-footer-primary-section-1{grid-column:1/-1;}#colophon .site-primary-footer-wrap .ast-builder-grid-row{row-gap:40px;}}'
			. '@media (max-width:544px){.site-footer #astra-footer-menu{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));column-gap:24px;}.site-below-footer-wrap .ast-footer-copyright p{flex-direction:column;align-items:flex-start;}}';
		return $css;
	}

	/** Barre du bas : mentions à gauche, liens légaux à droite (couleur héritée, lisible en clair comme en sombre). */
	private static function copyright_html(): string {
		return '<span class="tb-copy">© [current_year] [site_title]. ' . esc_html__( 'Tous droits réservés.', 'tabula' ) . '</span>'
			. '<span class="tb-legal"><a href="' . esc_url( Tabula_Pages::url_for( 'mentions' ) ) . '" style="color:inherit;">' . esc_html__( 'Mentions légales', 'tabula' ) . '</a>'
			. '<a href="' . esc_url( Tabula_Pages::url_for( 'confidentialite' ) ) . '" style="color:inherit;">' . esc_html__( 'Confidentialité', 'tabula' ) . '</a></span>';
	}

	/** Pied de page, colonne Contact : seulement les coordonnées renseignées. */
	private static function contact_html( string $email, string $phone, string $address ): string {
		$lines = [];
		if ( is_email( $email ) ) {
			$lines[] = '<p class="tb-fc tb-fc-mail"><a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a></p>';
		}
		if ( '' !== trim( $phone ) ) {
			$lines[] = '<p class="tb-fc tb-fc-phone"><a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a></p>';
		}
		if ( '' !== trim( $address ) ) {
			$lines[] = '<p class="tb-fc tb-fc-pin">' . esc_html( $address ) . '</p>';
		}
		return '<div class="tb-footer-contact"><p class="tb-footer-label">' . esc_html__( 'Contact', 'tabula' ) . '</p>' . implode( '', $lines ) . '</div>';
	}

	/** Menu : liens discrets, page en cours et survol à l'encre pleine. */
	private static function menu_colors( array &$s ): void {
		$s['header-menu1-color-responsive']   = self::responsive( 'var(--ast-global-color-3)' );
		$s['header-menu1-h-color-responsive'] = self::responsive( 'var(--ast-global-color-2)' );
		$s['header-menu1-a-color-responsive'] = self::responsive( 'var(--ast-global-color-2)' );
	}

	/** Menu mobile déroulant : même fond que la page (bouton compris), page en cours sur fond gris pâle. */
	private static function mobile_menu( array &$s ): void {
		$s['off-canvas-background']                    = self::bg( 'var(--ast-global-color-4)' )['desktop'];
		$s['header-mobile-menu-bg-obj-responsive']     = self::bg( 'var(--ast-global-color-4)' );
		$s['header-mobile-menu-color-responsive']      = self::responsive( 'var(--ast-global-color-2)' );
		$s['header-mobile-menu-h-color-responsive']    = self::responsive( 'var(--ast-global-color-2)' );
		$s['header-mobile-menu-h-bg-color-responsive'] = self::responsive( 'var(--ast-global-color-5)' );
		$s['header-mobile-menu-a-color-responsive']    = self::responsive( 'var(--ast-global-color-2)' );
		$s['header-mobile-menu-a-bg-color-responsive'] = self::responsive( 'var(--ast-global-color-5)' );
	}

	/**
	 * Après une mise à jour de Tabula : l'en-tête et le pied de page réglés par une version
	 * précédente profitent des améliorations, sans toucher à ce qui a été personnalisé.
	 */
	public static function upgrade(): void {
		if ( ! self::is_active() || ! get_option( Tabula_Setup::OPTION_DONE ) ) {
			return;
		}
		$s = get_option( self::OPTION, [] );
		if ( ! is_array( $s ) ) {
			return;
		}
		$changed = false;

		// Pied de page généré par Tabula 2.1 ou avant : logo, libellés, coordonnées renseignées.
		if ( 0 === strpos( (string) ( $s['footer-html-1'] ?? '' ), '<p style="font-size:22px;font-weight:600;margin:0 0 12px;">[site_title]</p>' ) ) {
			$contact = (array) get_option( 'tabula_contact', [] );
			$phone   = (string) ( $contact['phone'] ?? '' );
			$address = (string) ( $contact['address'] ?? '' );
			// Les coordonnées d'exemple ne s'affichent plus dans le pied de page.
			$phone   = '04 00 00 00 00' === $phone ? '' : $phone;
			$address = __( '12 rue Exemple, 69002 Lyon', 'tabula' ) === $address ? '' : $address;
			self::identity_settings( $s, [
				'logo'    => Tabula_Brand::logo_id(),
				'tagline' => (string) get_bloginfo( 'description' ),
				'email'   => Tabula_Forms::recipient(),
				'phone'   => $phone,
				'address' => $address,
			], false );
			$changed = true;
		}
		// Pied de page Tabula (3.0 à 3.4) : nouvelle mise en page, lien vers Contact, coordonnées avec icônes.
		if ( false !== strpos( (string) ( $s['footer-html-1'] ?? '' ), '[tabula_marque]' ) && self::FOOTER_LAYOUT !== ( $s['hb-footer-layout'] ?? null ) ) {
			$s['hb-footer-layout']            = self::FOOTER_LAYOUT;
			$s['hbb-footer-top-border-color'] = self::FOOTER_LINE;
			$s['hbb-footer-height']           = 80;
			if ( false !== strpos( (string) ( $s['footer-copyright-editor'] ?? '' ), '[current_year] [site_title]' ) ) {
				$s['footer-copyright-editor'] = self::copyright_html();
			}
			if ( false === strpos( (string) $s['footer-html-1'], 'tb-footer-cta' ) ) {
				$s['footer-html-1'] = self::brand_html( (string) get_bloginfo( 'description' ) );
			}
			$html2 = (string) ( $s['footer-html-2'] ?? '' );
			if ( false !== strpos( $html2, 'tb-footer-contact' ) && false === strpos( $html2, 'tb-fc' ) ) {
				$contact             = (array) get_option( 'tabula_contact', [] );
				$s['footer-html-2']  = self::contact_html( Tabula_Forms::recipient(), (string) ( $contact['phone'] ?? '' ), (string) ( $contact['address'] ?? '' ) );
			}
			$changed = true;
		}
		// Menu mobile sans fond réglé (bande blanche sous le menu).
		if ( ! isset( $s['off-canvas-background'] ) ) {
			self::mobile_menu( $s );
			$changed = true;
		}
		// Couleurs du menu encore à leurs valeurs Tabula d'origine.
		if ( 'var(--ast-global-color-2)' === ( $s['header-menu1-color-responsive']['desktop'] ?? '' ) && 'var(--ast-global-color-3)' === ( $s['header-menu1-h-color-responsive']['desktop'] ?? '' ) ) {
			self::menu_colors( $s );
			$changed = true;
		}
		if ( $changed ) {
			update_option( self::OPTION, $s );
			self::clear_cache();
		}
	}

	public static function clear_cache(): void {
		if ( class_exists( 'Astra_Cache_Base' ) && method_exists( 'Astra_Cache_Base', 'refresh_cache' ) ) {
			( new Astra_Cache_Base( 'astra' ) )->refresh_cache();
		}
		delete_option( 'astra-cached-css' );
		do_action( 'astra_customizer_save' );
	}
}
