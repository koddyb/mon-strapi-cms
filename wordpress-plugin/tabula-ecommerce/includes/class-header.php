<?php
/**
 * En-tête du site (Astra) : toujours en pleine largeur et toujours visible (collé en haut de
 * l'écran). Un seul réglage, choisi avec le style :
 *
 * - Transparent (par défaut) : l'en-tête se pose sur la première section des pages Elementor ;
 *   le texte passe en blanc si cette section est sombre ou en photo. Le fond revient dès que
 *   la page défile.
 * - En-tête plein : sur le fond de la page, au-dessus des sections.
 *
 * Astra gratuit n'a pas d'en-tête collant : quelques lignes de CSS et de JavaScript s'en
 * chargent. Hauteur et largeur passent par les réglages natifs d'Astra, le reste par des
 * classes posées sur <body> (tb-hdr-*).
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Header {

	/** Bord des éléments pleine largeur : en-tête et cadre des sections encadrées. */
	const EDGE = 'clamp(1.25rem, 0.5rem + 2.4vw, 2.75rem)';

	/** Hauteur de la barre (px) : ordinateur, tablette, mobile. */
	const HEIGHT = [ 84, 72, 68 ];

	/** Fond de l'en-tête : les deux seuls choix. */
	public static function modes(): array {
		return [
			'transparent' => __( 'Transparent', 'tabula' ),
			'plein'       => __( 'En-tête plein', 'tabula' ),
		];
	}

	public static function defaults(): array {
		return [ 'header' => 'large', 'entete' => 'transparent', 'transparent' => true, 'sticky' => 'toujours' ];
	}

	/**
	 * Réglages d'en-tête d'un style. Largeur et défilement sont fixes ; seul le fond se choisit
	 * (les réglages d'avant 3.6 — largeur, capsule, défilement — sont ignorés).
	 */
	public static function normalize( array $style ): array {
		$mode = isset( self::modes()[ $style['entete'] ?? '' ] ) ? $style['entete'] : 'transparent';
		// Boutique : en-tête plein, identique sur toutes les pages (fiche produit, panier, catalogue…).
		if ( defined( 'TABULA_EDITION' ) && 'ecommerce' === TABULA_EDITION ) {
			$mode = 'plein';
		}
		return [
			'header'      => 'large',
			'entete'      => $mode,
			'transparent' => 'transparent' === $mode,
			'sticky'      => 'toujours',
		];
	}

	public static function current(): array {
		return self::normalize( Tabula_Design_System::get_style() );
	}

	public static function init(): void {
		add_filter( 'body_class', [ __CLASS__, 'body_class' ], 20 );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'script' ], 40 );
		add_action( 'wp_body_open', [ __CLASS__, 'at_top' ], 1 );
	}

	/**
	 * En haut de page : l'en-tête transparent ne l'est que tant que cette classe est présente.
	 * Posée avant l'affichage de l'en-tête (pas de clignotement) ; sans JavaScript, l'en-tête
	 * garde donc un fond plein et reste toujours lisible.
	 */
	public static function at_top(): void {
		if ( ! Tabula_Astra::is_active() || ! get_option( Tabula_Setup::OPTION_DONE ) || ! self::current()['transparent'] ) {
			return;
		}
		echo '<script>(window.pageYOffset||0)<=8&&document.body.classList.add("tb-at-top");</script>' . "\n";
	}

	/**
	 * L'en-tête transparent se pose sur les pages construites avec Elementor en pleine largeur
	 * (pages Tabula comprises) et sur la page 404 de Tabula. Blog, articles, recherche gardent
	 * un en-tête plein : leur titre commence tout en haut.
	 */
	public static function transparent_here(): bool {
		if ( is_404() ) {
			return class_exists( 'Tabula_Error_Page' ) && Tabula_Error_Page::id() > 0;
		}
		if ( ! is_singular() || is_attachment() || ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		$id = (int) get_queried_object_id();
		if ( ! $id || 'builder' !== get_post_meta( $id, '_elementor_edit_mode', true ) ) {
			return false;
		}
		return 'elementor_header_footer' === get_page_template_slug( $id );
	}

	public static function body_class( $classes ) {
		if ( ! Tabula_Astra::is_active() || ! get_option( Tabula_Setup::OPTION_DONE ) ) {
			return $classes;
		}
		$classes[] = 'tb-hdr-large';
		$classes[] = 'tb-hdr-sticky';
		if ( self::current()['transparent'] && self::transparent_here() ) {
			$classes[] = 'tb-hdr-transparent';
		}
		return $classes;
	}

	/** Petit script : état « défilé » (fond de l'en-tête), décalage sous la barre d'admin. */
	public static function script(): void {
		if ( ! Tabula_Astra::is_active() || ! get_option( Tabula_Setup::OPTION_DONE ) || self::in_editor_preview() ) {
			return;
		}
		$js = '(function(){var d=document,b=d.body,h=d.getElementById("masthead");if(!h||!b)return;'
			. 'var bar=d.getElementById("wpadminbar"),busy=false;'
			. 'function tick(){busy=false;var y=window.pageYOffset||0;'
			. 'b.classList.toggle("tb-scrolled",y>8);b.classList.toggle("tb-at-top",y<=8);'
			// Barre d'admin : l'en-tête collant se cale dessous tant qu'elle est visible.
			. 'if(bar){b.style.setProperty("--tb-hdr-top",Math.max(0,bar.getBoundingClientRect().bottom)+"px");}}'
			. 'function ask(){if(!busy){busy=true;window.requestAnimationFrame(tick);}}'
			. 'window.addEventListener("scroll",ask,{passive:true});window.addEventListener("resize",ask);tick();})();';
		wp_register_script( 'tabula-header', false, [], TABULA_VERSION, true );
		wp_enqueue_script( 'tabula-header' );
		wp_add_inline_script( 'tabula-header', $js );
	}

	/**
	 * Réglages natifs d'Astra de l'en-tête (appelé avec le style).
	 */
	public static function astra_settings( array &$s, array $style ): void {
		$s['hb-header-height']            = [ 'desktop' => self::HEIGHT[0], 'tablet' => self::HEIGHT[1], 'mobile' => self::HEIGHT[2] ];
		$s['hb-header-main-layout-width'] = 'full';
		// Filet sous l'en-tête (masqué tant qu'il est transparent). Boutique : pas de filet, une ombre
		// discrète apparaît seulement au défilement (aucun trait au-dessus du héros).
		$s['hb-header-main-sep']          = defined( 'TABULA_EDITION' ) && 'ecommerce' === TABULA_EDITION ? 0 : 1;
	}

	/**
	 * Feuille de l'en-tête (ajoutée à celle d'Astra).
	 *
	 * @param array $c      Couleurs résolues du style (valeurs de repli hors Elementor).
	 * @param array $tokens Jetons (arrondis).
	 */
	public static function css( array $c, array $tokens, bool $dark_site ): string {
		$height = self::HEIGHT;
		$light  = 'light' === ( Tabula_Design_System::get_style()['theme'] ?? '' );

		// Hauteur totale de l'en-tête : décalage de la première section et des ancres.
		$css = sprintf(
			':root{--tb-hdr-space:%1$dpx;}@media (max-width:921px){:root{--tb-hdr-space:%2$dpx;}}@media (max-width:544px){:root{--tb-hdr-space:%3$dpx;}}',
			$height[0] + 1,
			$height[1],
			$height[2]
		);
		$css .= '.admin-bar{--tb-adminbar:32px;--tb-hdr-top:32px;}@media (max-width:782px){.admin-bar{--tb-adminbar:46px;--tb-hdr-top:46px;}}';

		// Bouton de l'en-tête : même relief que le bouton principal des sections (reflet clair en
		// haut, ombre légère, petite montée au survol).
		$css .= '.ast-header-button-1 .ast-custom-button,.ast-mobile-header-content .ast-header-button-1 .ast-custom-button{box-shadow:0 1px 2px rgba(0,0,0,.08),inset 0 1px 0 rgba(255,255,255,.18);transition:transform .3s ease,background-color .3s ease,border-color .3s ease;}'
			. '.ast-header-button-1 .ast-custom-button:hover{transform:translateY(-1px);}';

		// Logo : pas de pointillés après un clic (le contour clavier reste).
		$css .= '.site-header .custom-logo-link:focus:not(:focus-visible),.site-header .tb-brand:focus:not(:focus-visible),.site-header .site-title a:focus:not(:focus-visible){outline:0;}';

		// Pleine largeur : la barre s'étend d'un bord à l'autre, logo et bouton au même bord que
		// les sections encadrées (héros en panneau avec une marge tout autour).
		$css .= 'body.tb-hdr-large #masthead .site-primary-header-wrap{max-width:none;padding-left:' . self::EDGE . ';padding-right:' . self::EDGE . ';}'
			. 'body.tb-hdr-large #masthead #ast-mobile-header .ast-primary-header-bar{padding-left:' . self::EDGE . ';padding-right:' . self::EDGE . ';}';

		// Toujours visible : collé en haut de la fenêtre (sous la barre d'admin le cas échéant).
		$css .= 'body.tb-hdr-sticky #masthead{position:sticky;top:var(--tb-hdr-top,0px);z-index:99;}'
			. 'html{scroll-padding-top:calc(var(--tb-hdr-space) + var(--tb-hdr-top,0px) + 16px);}'
			. 'body.tb-hdr-sticky #masthead .ast-primary-header-bar{transition:background-color .3s ease,border-color .3s ease,box-shadow .3s ease;}'
			. 'body.tb-hdr-sticky.tb-scrolled #masthead .ast-primary-header-bar{background-color:color-mix(in srgb,var(--ast-global-color-4) 90%,transparent);-webkit-backdrop-filter:saturate(1.5) blur(16px);backdrop-filter:saturate(1.5) blur(16px);box-shadow:0 12px 32px -24px rgba(0,0,0,.32);}';

		// Transparent : posé sur la première section, qui s'agrandit d'autant (son fond passe dessous).
		// Dans l'éditeur, les sections sont enveloppées d'un .elementor-section-wrap.
		$section = '#content :is(.elementor[data-elementor-type="wp-page"],.elementor[data-elementor-type="wp-page"]>.elementor-section-wrap)>.elementor-element:first-child';
		$first   = 'body.tb-hdr-transparent ' . $section;
		$css    .= 'body.tb-hdr-transparent #masthead{position:absolute;top:var(--tb-adminbar,0px);left:0;right:0;z-index:99;}'
			. 'body.tb-hdr-transparent.tb-hdr-sticky #masthead{position:fixed;top:var(--tb-hdr-top,0px);}'
			. $first . '{border-top:var(--tb-hdr-space) solid transparent;background-origin:border-box;}';
		// Transparent tout en haut de la page (classe posée par le script) et menu mobile fermé ;
		// dès que la page défile, l'en-tête collant reprend un fond assorti au site.
		$open = 'body.tb-hdr-transparent.tb-at-top:not(.ast-main-header-nav-open)';
		$css .= $open . ' #masthead .ast-primary-header-bar{background-color:transparent;border-bottom-color:transparent;box-shadow:none;-webkit-backdrop-filter:none;backdrop-filter:none;}';
		// Première section sombre ou en photo (site clair) : textes, menu et logo en blanc tant que
		// l'en-tête est transparent. En thème Light, les sections « sombres » sont gris clair :
		// seules les photos (et les sections sombres restées hors thème) font passer le texte en blanc.
		if ( ! $dark_site ) {
			$over = $open . ':has(' . $section . ( $light ? ':is(.tb-on-photo,.tb-bg-contrast.tb-hors-theme)' : ':is(.tb-on-photo,.tb-bg-contrast)' ) . ')';
			// Bouton de l'en-tête : la marque version « fond sombre » (une marque foncée comme Sapin
			// ou Marine serait invisible sur la section sombre).
			$css .= $over . ' #masthead .ast-header-button-1 .ast-custom-button{background-color:var(--tb-accent-dark,' . $c['tb-accent-dark'] . ');border-color:var(--tb-accent-dark,' . $c['tb-accent-dark'] . ');color:var(--tb-accent-dark-ink,' . $c['tb-accent-dark-ink'] . ');}'
				. $over . ' #masthead .ast-header-button-1 .ast-custom-button:hover{background-color:var(--tb-accent-dark-hover,' . $c['tb-accent-dark-hover'] . ');border-color:var(--tb-accent-dark-hover,' . $c['tb-accent-dark-hover'] . ');}';
			$css .= $over . ' #masthead .ast-primary-header-bar{--ast-global-color-2:#FFFFFF;--ast-global-color-3:rgba(255,255,255,.78);}'
				. $over . ' #masthead .ast-primary-header-bar .sub-menu{--ast-global-color-2:' . $c['tb-ink'] . ';--ast-global-color-3:' . self::mix_hex( $c['tb-ink'], $c['tb-bg'], 0.24 ) . ';}';
			$logo = Tabula_Brand::logo_id();
			if ( $logo && Tabula_Brand::logo_needs_white( $logo ) ) {
				$css .= $over . ' #masthead .custom-logo-link img{filter:brightness(0) invert(1);}';
			}
		} else {
			// Site sombre : première section claire restée hors thème, textes et menu foncés.
			$ink  = Tabula_Presets::colors( array_merge( Tabula_Design_System::get_style(), [ 'theme' => 'contraste' ] ) )['tb-ink'];
			$over = $open . ':has(' . $section . '.tb-hors-theme:not(.tb-on-photo,.tb-bg-contrast))';
			$css .= $over . ' #masthead .ast-primary-header-bar{--ast-global-color-2:' . $ink . ';--ast-global-color-3:' . self::mix_hex( $ink, '#FFFFFF', 0.24 ) . ';}';
		}

		// Première section encadrée (un panneau arrondi posé avec une petite marge tout autour) :
		// le panneau commence juste sous l'en-tête, logo et bouton alignés sur ses bords.
		$fr   = 'body:has(' . $section . '>.tb-panel)';
		$css .= '#content :is(.elementor[data-elementor-type="wp-page"],.elementor[data-elementor-type="wp-page"]>.elementor-section-wrap)>.elementor-element:first-child:has(>.tb-panel){padding-top:0;padding-block-start:0;}'
			. $fr . ' #masthead .ast-primary-header-bar{background-color:var(--ast-global-color-4);}'
			. $fr . '.tb-hdr-transparent.tb-at-top:not(.ast-main-header-nav-open) #masthead .ast-primary-header-bar{background-color:transparent;}';

		// Éditeur Elementor : l'en-tête reste en haut de l'aperçu sans recouvrir les sections que l'on modifie.
		// La classe tb-editor-preview est posée par Tabula_Editor (celle d'Elementor n'est pas fiable).
		// L'en-tête ne capte pas les clics : la poignée de la première section, dessous, reste cliquable.
		$ed   = 'body:is(.tb-editor-preview,.elementor-editor-active)';
		$css .= $ed . '.tb-hdr-sticky #masthead{position:relative;top:auto;transform:none;}'
			. $ed . '.tb-hdr-transparent #masthead,' . $ed . '.tb-hdr-transparent.tb-hdr-sticky #masthead{position:absolute;top:0;}'
			. $ed . ' #masthead{pointer-events:none;}'
			// Sans transparence (première section non Elementor, menu ouvert…) : fond plein.
			. $ed . ':not(.tb-at-top) #masthead .ast-primary-header-bar{background-color:var(--ast-global-color-4);}';
		return $css;
	}

	/** Aperçu de l'éditeur Elementor : pas de script de défilement. */
	private static function in_editor_preview(): bool {
		return Tabula_Editor::is_preview();
	}

	private static function mix_hex( string $a, string $b, float $t ): string {
		return preg_match( '/^#[0-9a-f]{6}$/i', $a ) && preg_match( '/^#[0-9a-f]{6}$/i', $b ) ? Tabula_Presets::mix( $a, $b, $t ) : $a;
	}
}
