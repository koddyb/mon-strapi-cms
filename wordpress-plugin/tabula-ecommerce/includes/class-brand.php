<?php
/**
 * Identité du site : nom de l'entreprise et logo, dans l'en-tête et le pied de page.
 *
 * Le logo est celui d'Astra (Apparence › Personnaliser › Identité du site) : le changer
 * là-bas ou dans Tabula met à jour l'en-tête et le pied de page. Sur un fond sombre, un
 * logo foncé à fond transparent s'affiche en blanc ; un logo sur fond opaque laisse place
 * au nom de l'entreprise.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Brand {

	const PROFILE_META = '_tabula_logo_profile';

	public static function init(): void {
		add_shortcode( 'tabula_marque', [ __CLASS__, 'shortcode' ] );
		add_filter( 'wp_nav_menu_args', [ __CLASS__, 'footer_menu_label' ] );
	}

	/** Le nom est exactement l'adresse du site (réglage par défaut de certains hébergeurs). */
	public static function is_site_address( string $name ): bool {
		$name = strtolower( trim( $name ) );
		$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		if ( '' === $name || '' === $host ) {
			return false;
		}
		$name = preg_replace( '#^https?://#', '', rtrim( $name, '/' ) );
		$bare = preg_replace( '/^www\./', '', $host );
		return in_array( $name, [ $host, $bare, 'www.' . $bare ], true );
	}

	/** Le nom ressemble à une adresse web (« mon-site-123.hebergeur.com »). */
	public static function looks_like_address( string $name ): bool {
		$name = strtolower( trim( $name ) );
		return self::is_site_address( $name ) || (bool) preg_match( '#^(https?://)?[a-z0-9-]+(\.[a-z0-9-]+)+/?$#', $name );
	}

	/** Nom de l'entreprise à proposer : jamais une adresse technique. */
	public static function site_name(): string {
		$name = (string) get_bloginfo( 'name' );
		return self::looks_like_address( $name ) ? '' : $name;
	}

	public static function logo_id(): int {
		$id = (int) get_theme_mod( 'custom_logo' );
		return $id && wp_attachment_is_image( $id ) ? $id : 0;
	}

	/** Vignette du logo pour l'administration. */
	public static function logo_url( int $id ): string {
		$src = $id ? wp_get_attachment_image_src( $id, 'medium' ) : false;
		return $src ? (string) $src[0] : '';
	}

	/**
	 * Fond transparent ? Encre foncée ? Lu une fois avec GD, puis gardé en mémoire
	 * (recalculé si le fichier change).
	 *
	 * @return array{transparent: bool, dark: bool}
	 */
	public static function logo_profile( int $id ): array {
		$file = (string) get_attached_file( $id );
		$key  = $file && file_exists( $file ) ? md5( $file . '|' . filemtime( $file ) ) : '';
		$meta = get_post_meta( $id, self::PROFILE_META, true );
		if ( is_array( $meta ) && $key && ( $meta['key'] ?? '' ) === $key ) {
			return [ 'transparent' => ! empty( $meta['transparent'] ), 'dark' => ! empty( $meta['dark'] ) ];
		}

		$profile = [ 'transparent' => false, 'dark' => false ];
		$mime    = (string) get_post_mime_type( $id );
		if ( 'image/svg+xml' === $mime ) {
			// Un logo vectoriel est presque toujours une encre sur fond transparent.
			$profile = [ 'transparent' => true, 'dark' => true ];
		} elseif ( $key && function_exists( 'imagecreatefromstring' ) && in_array( $mime, [ 'image/png', 'image/webp', 'image/gif', 'image/avif' ], true ) ) {
			// Analyse sur la taille « medium » quand elle existe : l'original peut peser des centaines
			// de Mo une fois décompressé en mémoire.
			$sized = image_get_intermediate_size( $id, 'medium' );
			$probe = is_array( $sized ) && ! empty( $sized['path'] ) ? trailingslashit( wp_get_upload_dir()['basedir'] ) . $sized['path'] : $file;
			$probe = file_exists( $probe ) ? $probe : $file;
			$img   = filesize( $probe ) < 4 * MB_IN_BYTES ? @imagecreatefromstring( (string) file_get_contents( $probe ) ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			if ( $img ) {
				$w     = imagesx( $img );
				$h     = imagesy( $img );
				$steps = 32;
				$clear = 0;
				$ink   = 0;
				$lum   = 0.0;
				for ( $i = 0; $i < $steps; $i++ ) {
					for ( $j = 0; $j < $steps; $j++ ) {
						$c = imagecolorsforindex( $img, imagecolorat( $img, (int) round( ( $w - 1 ) * $i / ( $steps - 1 ) ), (int) round( ( $h - 1 ) * $j / ( $steps - 1 ) ) ) );
						if ( $c['alpha'] >= 100 ) { // GD : 0 = opaque, 127 = transparent.
							$clear++;
						} elseif ( $c['alpha'] <= 40 ) {
							$lum += ( 0.2126 * $c['red'] + 0.7152 * $c['green'] + 0.0722 * $c['blue'] ) / 255;
							$ink++;
						}
					}
				}
				imagedestroy( $img );
				$profile = [
					'transparent' => $clear >= $steps * $steps * 0.2,
					'dark'        => $ink > 0 && $lum / $ink < 0.5,
				];
			}
		}
		update_post_meta( $id, self::PROFILE_META, $profile + [ 'key' => $key ] );
		return $profile;
	}

	/** Le logo doit passer en blanc sur un fond sombre. */
	public static function logo_needs_white( int $id ): bool {
		$p = self::logo_profile( $id );
		return $p['transparent'] && $p['dark'];
	}

	/**
	 * [tabula_marque] : logo (ou nom de l'entreprise) relié à l'accueil.
	 * fond="sombre" (par défaut, pied de page) ou fond="clair".
	 */
	public static function shortcode( $atts = [] ): string {
		$atts = shortcode_atts( [ 'fond' => 'sombre' ], (array) $atts, 'tabula_marque' );
		// Thème Light : le pied de page est clair, le logo garde ses couleurs (sinon il passerait en blanc).
		$dark = 'clair' !== $atts['fond'] && 'light' !== ( Tabula_Design_System::get_style()['theme'] ?? '' );
		$name = (string) get_bloginfo( 'name' );
		$home = esc_url( home_url( '/' ) );
		$id   = self::logo_id();
		if ( $id ) {
			$p = self::logo_profile( $id );
			// Sur fond sombre, un logo à fond opaque ferait une vignette : le nom est plus net.
			if ( ! $dark || $p['transparent'] ) {
				$img = wp_get_attachment_image( $id, 'full', false, [
					'class'   => 'tb-brand-logo' . ( $dark && $p['transparent'] && $p['dark'] ? ' tb-brand-logo-white' : '' ),
					'alt'     => $name,
					'sizes'   => '(max-width: 600px) 180px, 220px',
					'loading' => 'lazy',
				] );
				if ( $img ) {
					return '<a class="tb-brand" href="' . $home . '" rel="home">' . $img . '</a>';
				}
			}
		}
		return '<a class="tb-brand tb-brand-name" href="' . $home . '" rel="home">' . esc_html( $name ) . '</a>';
	}

	/** Libellé « Navigation » au-dessus du menu du pied de page, comme « Contact ». */
	public static function footer_menu_label( $args ) {
		if ( is_array( $args ) && 'footer_menu' === ( $args['theme_location'] ?? '' ) && get_option( 'tabula_setup_done' ) && isset( $args['items_wrap'] ) ) {
			$args['items_wrap'] = '<p class="tb-footer-label">' . str_replace( '%', '%%', esc_html__( 'Navigation', 'tabula' ) ) . '</p>' . $args['items_wrap'];
		}
		return $args;
	}

	/**
	 * Styles de l'identité (ajoutés à la feuille d'Astra) : taille du logo, logo en blanc
	 * sur fond sombre, nom en police des titres, libellés du pied de page.
	 */
	public static function css( string $heading_font, bool $dark_site, string $heading_weight = '600' ): string {
		$font = ( $heading_font ? 'font-family:' . $heading_font . ';' : '' ) . 'font-weight:' . ( preg_match( '/^\d{3}$/', $heading_weight ) ? $heading_weight : '600' ) . ';';
		// Logo discret, comme sur les sites de référence : 34 px de haut au plus (30 px sur mobile),
		// 150 px de large au plus pour un logo horizontal.
		$css  = '.site-header .custom-logo-link img{width:auto;height:auto;max-height:34px;max-width:150px;}'
			. '@media (max-width:921px){.site-header .custom-logo-link img{max-height:30px;max-width:130px;}}'
			. '.site-header .site-title{letter-spacing:-0.01em;}'
			. '.tb-brand{display:inline-block;color:inherit;text-decoration:none;}'
			. '.tb-brand:hover,.tb-brand:focus{color:inherit;}'
			. '.tb-brand-name{' . $font . 'font-size:22px;line-height:1.2;letter-spacing:-0.01em;}'
			. '.tb-brand-logo{display:block;width:auto;height:auto;max-height:40px;max-width:170px;}'
			. '.tb-brand-logo-white{filter:brightness(0) invert(1);}'
			. '.tb-footer-label{margin:0 0 14px;font-size:13px;line-height:1.4;letter-spacing:.08em;text-transform:uppercase;opacity:.6;}'
			. '.site-footer .footer-bar-navigation .tb-footer-label{color:var(--ast-global-color-8);}'
			. '.tb-footer-tagline{margin:14px 0 0;max-width:340px;opacity:.7;}'
			. '.tb-footer-contact p{margin:0 0 6px;}'
			. '.tb-footer-contact p:last-child{margin-bottom:0;}';
		$logo = self::logo_id();
		if ( $dark_site && $logo && self::logo_needs_white( $logo ) ) {
			$css .= '.site-header .custom-logo-link img{filter:brightness(0) invert(1);}';
		}
		return $css;
	}

	/** Ce que l'administration affiche et modifie. */
	public static function status(): array {
		$contact = (array) get_option( 'tabula_contact', [] );
		$logo    = self::logo_id();
		$raw     = (string) get_bloginfo( 'name' );
		return [
			'name'        => self::site_name(),
			'rawName'     => $raw,
			'nameIsHost'  => self::looks_like_address( $raw ),
			'tagline'     => (string) get_bloginfo( 'description' ),
			'phone'       => (string) ( $contact['phone'] ?? '' ),
			'address'     => (string) ( $contact['address'] ?? '' ),
			'logo'        => $logo,
			'logoUrl'     => self::logo_url( $logo ),
			'logoProfile' => $logo ? self::logo_profile( $logo ) : null,
		];
	}
}
