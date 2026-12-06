<?php
/**
 * Bibliothèque de blocs et de pages Tabula (JSON Elementor V4 natif).
 *
 * Les fichiers de library/ contiennent des marqueurs (variables, classes, médias,
 * liens) qui sont résolus pour le site courant au moment de l'insertion.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Library {

	const PH_IMG  = 'https://tabula.placeholder/img/';
	const PH_ICON = 'https://tabula.placeholder/icon/';
	const PH_PAGE = 'https://tabula.placeholder/page/';

	private static ?array $blocks = null;
	private static ?array $pages  = null;

	/* ------------------------------------------------------------------
	 * Catalogue
	 * ------------------------------------------------------------------ */

	public static function categories(): array {
		if ( defined( 'TABULA_EDITION' ) && 'ecommerce' === TABULA_EDITION ) {
			// Dans l'ordre où on compose une page : le haut de page, ce qu'on vend, pourquoi l'acheter,
			// la marque, puis l'aide, l'inscription et les pages de contenu.
			return [
				'hero'             => __( 'En-têtes d’accueil (héros)', 'tabula' ),
				'page-header'      => __( 'Titres de page', 'tabula' ),
				'shop-products'    => __( 'Produits', 'tabula' ),
				'shop-collections' => __( 'Catégories & collections', 'tabula' ),
				'shop-promo'       => __( 'Promotions & offres', 'tabula' ),
				'shop-benefits'    => __( 'Bénéfices & comparatifs', 'tabula' ),
				'shop-trust'       => __( 'Réassurance', 'tabula' ),
				'testimonials'     => __( 'Avis clients', 'tabula' ),
				'about'            => __( 'Marque & engagement', 'tabula' ),
				'shop-ambiance'    => __( 'Photos plein cadre', 'tabula' ),
				'shop-looks'       => __( 'Lookbook & galeries', 'tabula' ),
				'process'          => __( 'Étapes', 'tabula' ),
				'faq'              => __( 'Questions fréquentes', 'tabula' ),
				'newsletter'       => __( 'Newsletter', 'tabula' ),
				'contact'          => __( 'Contact', 'tabula' ),
				'blog'             => __( 'Articles', 'tabula' ),
				'content'          => __( 'Contenu & pages légales', 'tabula' ),
			];
		}
		return [
			'hero'         => __( 'En-têtes (hero)', 'tabula' ),
			'shop-products'    => __( 'Produits', 'tabula' ),
			'shop-collections' => __( 'Catégories & collections', 'tabula' ),
			'shop-promo'       => __( 'Promotions & offres', 'tabula' ),
			'shop-trust'       => __( 'Réassurance', 'tabula' ),
			'shop-looks'       => __( 'Lookbook & galeries', 'tabula' ),
			'newsletter'       => __( 'Newsletter', 'tabula' ),
			'page-header'  => __( 'Titres de page', 'tabula' ),
			'logos'        => __( 'Logos & confiance', 'tabula' ),
			'benefits'     => __( 'Bénéfices', 'tabula' ),
			'about'        => __( 'À propos', 'tabula' ),
			'services'     => __( 'Services', 'tabula' ),
			'process'      => __( 'Méthode', 'tabula' ),
			'stats'        => __( 'Chiffres clés', 'tabula' ),
			'projects'     => __( 'Réalisations', 'tabula' ),
			'testimonials' => __( 'Témoignages', 'tabula' ),
			'team'         => __( 'Équipe', 'tabula' ),
			'pricing'      => __( 'Tarifs', 'tabula' ),
			'faq'          => __( 'FAQ', 'tabula' ),
			'cta'          => __( 'Appels à l’action', 'tabula' ),
			'contact'      => __( 'Contact', 'tabula' ),
			'blog'         => __( 'Articles', 'tabula' ),
			'content'      => __( 'Contenu & texte', 'tabula' ),
		];
	}

	public static function blocks(): array {
		if ( null === self::$blocks ) {
			$file = TABULA_DIR . 'library/blocks.json';
			$list = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : [];
			// Adresses et proportions des ~1 000 aperçus : calculées une fois par version (pas ~4 000 lectures
			// de fichiers à chaque insertion de section).
			$key    = 'tabula_thumbs_' . md5( TABULA_VERSION . '|' . ( file_exists( $file ) ? filemtime( $file ) : 0 ) );
			$thumbs = get_transient( $key );
			$fresh  = ! is_array( $thumbs );
			$thumbs = $fresh ? [] : $thumbs;
			$thumb  = function ( string $name ) use ( &$thumbs ) {
				if ( ! isset( $thumbs[ $name ] ) ) {
					$thumbs[ $name ] = [ self::thumb_url( $name ), self::thumb_ratio( $name ) ];
				}
				return $thumbs[ $name ];
			};
			self::$blocks = [];
			foreach ( (array) $list as $b ) {
				[ $b['thumb'], $b['thumbRatio'] ] = $thumb( 'block-' . $b['id'] );
				// Versions claire / sombre de la section : leur aperçu (le JSON est dans library/variants/).
				$b['thumbs']      = [];
				$b['thumbRatios'] = [];
				foreach ( (array) ( $b['variants'] ?? [] ) as $tone ) {
					[ $b['thumbs'][ $tone ], $b['thumbRatios'][ $tone ] ] = $thumb( 'block-' . $b['id'] . '--' . $tone );
				}
				self::$blocks[ $b['id'] ] = $b;
			}
			if ( $fresh ) {
				set_transient( $key, $thumbs, WEEK_IN_SECONDS );
			}
		}
		return self::$blocks;
	}

	public static function pages(): array {
		if ( null === self::$pages ) {
			$file        = TABULA_DIR . 'library/pages.json';
			$list        = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : [];
			self::$pages = [];
			foreach ( (array) $list as $p ) {
				$p['thumb']               = self::thumb_url( 'page-' . $p['id'] );
				self::$pages[ $p['id'] ] = $p;
			}
		}
		return self::$pages;
	}

	/**
	 * Modèles de site : la mise en page de toutes les pages, et le style qui va avec
	 * (typographie, arrondis, en-tête, couleurs proposées). Dans l'assistant, on choisit un
	 * modèle puis ses couleurs ; le reste se règle ensuite dans Tabula › Style.
	 * Seuls les modèles dont les pages sont présentes sont proposés.
	 */
	public static function sets(): array {
		$st  = fn( string $palette, string $typo, string $radius, string $mode = 'clair' ) => [
			'palette' => $palette, 'mode' => $mode, 'typo' => $typo, 'radius' => $radius, 'entete' => 'transparent',
		];
		$all = [
			// Modèle de base unique : les thèmes Light, Contraste et Sombre ne changent que les fonds.
			'base'      => [ 'label' => __( 'Base', 'tabula' ), 'desc' => __( 'Le modèle Tabula : héros à images, bénéfices, présentation, services, témoignages, questions et appel à l’action.', 'tabula' ), 'style' => $st( 'ocean', 'moderne', 'rond' ) + [ 'theme' => 'contraste' ] ],
		];
		if ( defined( 'TABULA_EDITION' ) && 'ecommerce' === TABULA_EDITION ) {
			$all = [ 'base' => [ 'label' => __( 'VVTL — Vélos', 'tabula' ), 'desc' => __( 'La boutique VVTL : vélos et accessoires classés par usage, sélection de produits, conseils, avis et newsletter.', 'tabula' ), 'style' => [ 'palette' => 'vvtl', 'mode' => 'clair', 'typo' => 'moderne', 'radius' => '8px', 'entete' => 'plein', 'theme' => 'light' ] ] ];
		}
		$pages = self::pages();
		return array_filter( $all, fn( $id ) => isset( $pages[ 'accueil-' . $id ] ), ARRAY_FILTER_USE_KEY );
	}

	/** Style complet d'un modèle de site (couleurs de la palette proposée comprises). */
	public static function set_style( string $set ): array {
		$sets = self::sets();
		return Tabula_Presets::normalize( $sets[ $set ]['style'] ?? $sets['base']['style'] ?? [] );
	}

	/** Niveaux des sections. */
	public static function levels(): array {
		return [
			'simple'  => __( 'Simple', 'tabula' ),
			'creatif' => __( 'Créative', 'tabula' ),
			'avance'  => __( 'Avancée', 'tabula' ),
		];
	}

		/** Types de pages proposés par l'assistant (slug => libellé). */
	public static function page_types(): array {
		return [
			'accueil'       => __( 'Accueil', 'tabula' ),
			'boutique'      => __( 'Boutique', 'tabula' ),
			'a-propos'      => __( 'À propos', 'tabula' ),
			'contact'       => __( 'Contact', 'tabula' ),
			'livraison'     => __( 'Livraison et retours', 'tabula' ),
			'faq'           => __( 'Questions fréquentes', 'tabula' ),
			'cgv'           => __( 'Conditions générales de vente', 'tabula' ),
			'mentions'      => __( 'Mentions légales', 'tabula' ),
			'confidentialite' => __( 'Politique de confidentialité', 'tabula' ),
			'blog'          => __( 'Blog', 'tabula' ),
		];
	}

	/** Proportions d'un aperçu (largeur / hauteur) : sa place est réservée avant le chargement. */
	public static function thumb_ratio( string $name ): float {
		$file = TABULA_DIR . 'assets/thumbs/' . $name . '.webp';
		$size = file_exists( $file ) ? @getimagesize( $file ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return $size && $size[1] ? round( $size[0] / $size[1], 4 ) : 0.0;
	}

	public static function thumb_url( string $name ): string {
		$file = TABULA_DIR . 'assets/thumbs/' . $name . '.webp';
		return file_exists( $file ) ? TABULA_URL . 'assets/thumbs/' . $name . '.webp?v=' . filemtime( $file ) : '';
	}

	/**
	 * @param string $tone Version voulue : '' (telle quelle), 'light' ou 'dark' (si la section la propose).
	 */
	public static function block_elements_raw( string $id, string $tone = '' ): ?array {
		$id   = sanitize_key( $id );
		$file = TABULA_DIR . 'library/blocks/' . $id . '.json';
		if ( in_array( $tone, (array) ( self::blocks()[ $id ]['variants'] ?? [] ), true ) ) {
			$file = TABULA_DIR . 'library/variants/' . $id . '.' . $tone . '.json';
		}
		if ( ! isset( self::blocks()[ $id ] ) || ! file_exists( $file ) ) {
			return null;
		}
		$data = json_decode( (string) file_get_contents( $file ), true );
		return is_array( $data ) ? $data : null;
	}

	/* ------------------------------------------------------------------
	 * Préparation pour le site courant
	 * ------------------------------------------------------------------ */

	/** Identifiant de la classe tb-hors-theme sur ce site ('' tant qu'elle n'est pas installée). */
	public static function hors_theme_id(): string {
		return (string) ( Tabula_Design_System::classes()['tb-hors-theme'] ?? '' );
	}

	/**
	 * Thème Light ou Sombre : la section insérée depuis la bibliothèque garde les couleurs de sa
	 * vignette (classe tb-hors-theme, à retirer dans Elementor pour qu'elle suive le thème).
	 */
	public static function hors_theme( array $els ): array {
		$id = self::hors_theme_id();
		if ( ! $id || empty( $els[0] ) || 'contraste' === Tabula_Presets::normalize( Tabula_Design_System::get_style() )['theme'] ) {
			return $els;
		}
		$classes                       = (array) ( $els[0]['settings']['classes']['value'] ?? [] );
		$els[0]['settings']['classes'] = [ '$$type' => 'classes', 'value' => array_values( array_unique( array_merge( $classes, [ $id ] ) ) ) ];
		return $els;
	}

	/**
	 * Éléments prêts à être insérés (identifiants neufs, marqueurs résolus).
	 *
	 * @param array $opts media: 'attach' (médiathèque) | 'url' ; anim: bool.
	 */
	public static function block( string $id, array $opts = [] ): ?array {
		$raw = self::block_elements_raw( $id, (string) ( $opts['tone'] ?? '' ) );
		if ( null === $raw ) {
			return null;
		}
		return self::prepare( $raw, $opts );
	}

	/** Éléments d'une variante de page (blocs concaténés). */
	public static function page( string $variant, array $opts = [] ): ?array {
		$page = self::pages()[ $variant ] ?? null;
		if ( ! $page ) {
			return null;
		}
		// Page composée : sections du modèle de base (fichier, index, textes) et blocs de la bibliothèque.
		if ( ! empty( $page['parts'] ) ) {
			$out = [];
			foreach ( (array) $page['parts'] as $part ) {
				if ( isset( $part['block'] ) ) {
					$els = self::block( (string) $part['block'], $opts );
				} else {
					$file = TABULA_DIR . 'library/base/' . sanitize_key( (string) ( $part['base'] ?? '' ) ) . '.json';
					$raw  = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
					$sec  = is_array( $raw ) ? ( $raw[ (int) ( $part['index'] ?? 0 ) ] ?? null ) : null;
					$els  = $sec ? self::prepare( [ $sec ], $opts ) : null;
				}
				if ( ! $els ) {
					continue;
				}
				foreach ( (array) ( $part['texts'] ?? [] ) as $title => $text ) {
					$done = false;
					foreach ( $els as &$el ) {
						$el = self::override_text( $el, (string) $title, (string) $text, $done );
					}
					unset( $el );
				}
				$out = array_merge( $out, $els );
			}
			return $out ? Tabula_Spacing::join( $out ) : null;
		}
		// Modèle de base : page complète (library/base/<type>.json), sections éventuellement remplacées.
		if ( ! empty( $page['source'] ) ) {
			$file = TABULA_DIR . 'library/base/' . sanitize_key( $page['source'] ) . '.json';
			$raw  = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
			if ( ! is_array( $raw ) ) {
				return null;
			}
			$out = [];
			foreach ( $raw as $index => $section ) {
				$swap = $page['replace'][ $index ] ?? ( $page['replace'][ (string) $index ] ?? '' );
				$els  = $swap ? self::block( (string) $swap, $opts ) : self::prepare( [ $section ], $opts );
				if ( $els ) {
					$out = array_merge( $out, $els );
				}
			}
			return Tabula_Spacing::join( $out );
		}
		$out = [];
		foreach ( $page['blocks'] as $index => $block_id ) {
			$els = self::block( $block_id, $opts );
			if ( ! $els ) {
				continue;
			}
			if ( ! empty( $page['overrides'][ $index ] ) ) {
				foreach ( $page['overrides'][ $index ] as $title => $text ) {
					$done = false;
					foreach ( $els as &$el ) {
						$el = self::override_text( $el, (string) $title, (string) $text, $done );
					}
					unset( $el );
				}
			}
			$out = array_merge( $out, $els );
		}
		// Deux sections au même fond uni qui se suivent : un seul espace entre elles.
		return Tabula_Spacing::join( $out );
	}

	/**
	 * Remplace le texte du premier élément portant ce titre dans le Navigateur.
	 */
	private static function override_text( array $el, string $title, string $text, bool &$done ): array {
		if ( $done ) {
			return $el;
		}
		if ( ( $el['editor_settings']['title'] ?? '' ) === $title ) {
			foreach ( [ 'title', 'paragraph', 'text' ] as $key ) {
				if ( isset( $el['settings'][ $key ]['value'] ) ) {
					$el['settings'][ $key ]['value'] = $text;
					$done                            = true;
					return $el;
				}
			}
		}
		if ( ! empty( $el['elements'] ) ) {
			foreach ( $el['elements'] as &$child ) {
				$child = self::override_text( $child, $title, $text, $done );
			}
		}
		return $el;
	}

	public static function prepare( array $elements, array $opts = [] ): array {
		$opts = wp_parse_args( $opts, [
			'media' => 'attach',
			'anim'  => (bool) get_option( 'tabula_animations', true ),
		] );

		Tabula_Design_System::ensure();

		$json     = Tabula_Design_System::resolve_refs( wp_json_encode( $elements, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
		$json     = self::personalize( $json );
		$elements = json_decode( $json, true );

		foreach ( $elements as &$el ) {
			$el = self::walk_element( $el, $opts );
		}
		return $elements;
	}

	/**
	 * Remplace les coordonnées d'exemple des sections par celles du site
	 * (e-mail de contact, téléphone, adresse saisis dans l'assistant).
	 */
	private static function personalize( string $json ): string {
		$contact = (array) get_option( 'tabula_contact', [] );
		$email   = Tabula_Forms::recipient();
		$phone   = trim( (string) ( $contact['phone'] ?? '' ) );
		$address = trim( (string) ( $contact['address'] ?? '' ) );
		$enc     = fn( string $v ) => substr( (string) wp_json_encode( $v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ), 1, -1 );
		$map     = [];

		if ( is_email( $email ) ) {
			$map['mailto:bonjour@exemple.fr'] = 'mailto:' . $email;
			$map['bonjour@exemple.fr']        = esc_html( $email );
		}
		if ( '' !== $phone ) {
			$digits = preg_replace( '/[^0-9+]/', '', $phone );
			if ( preg_match( '/^0[1-9][0-9]{8}$/', $digits ) ) {
				$digits = '+33' . substr( $digits, 1 );
			}
			$map['tel:+33400000000'] = 'tel:' . $digits;
			$map['04 00 00 00 00']   = esc_html( $phone );
		}
		if ( '' !== $address ) {
			$map['12 rue Exemple, 69002 Lyon'] = esc_html( $address );
			$map['12 rue Exemple, Lyon']       = esc_html( $address );
		}
		if ( ! $map ) {
			return $json;
		}
		$from = array_map( $enc, array_keys( $map ) );
		$to   = array_map( $enc, array_values( $map ) );
		return str_replace( $from, $to, $json );
	}

	private static function walk_element( array $el, array $opts ): array {
		// Formulaire de contact : celui créé par Tabula dans WPForms (ou un message si WPForms est absent).
		if ( 'wpforms' === ( $el['widgetType'] ?? '' ) ) {
			$newsletter = '%%wpforms_newsletter%%' === (string) ( ( (array) ( $el['settings'] ?? [] ) )['form_id'] ?? '' );
			$form       = $newsletter ? Tabula_Forms::newsletter_form_id() : Tabula_Forms::contact_form_id();
			if ( ! $form ) {
				return Tabula_Forms::fallback_element();
			}
			$el['settings']            = (array) ( $el['settings'] ?? [] );
			$el['settings']['form_id'] = (string) $form;
		}
		$el['id'] = self::new_id();
		$el       = self::label_media( $el );

		// Styles locaux : nouveaux identifiants, références mises à jour.
		$rename = [];
		if ( ! empty( $el['styles'] ) && is_array( $el['styles'] ) ) {
			$styles = [];
			foreach ( $el['styles'] as $old => $style ) {
				$new            = 'e-' . $el['id'] . '-' . substr( bin2hex( random_bytes( 2 ) ), 0, 4 );
				$rename[ $old ] = $new;
				$style['id']    = $new;
				$styles[ $new ] = $style;
			}
			$el['styles'] = $styles;
		}
		if ( isset( $el['settings']['classes']['value'] ) && is_array( $el['settings']['classes']['value'] ) ) {
			$list = [];
			foreach ( $el['settings']['classes']['value'] as $cid ) {
				if ( '__tabula_missing__' === $cid ) {
					continue;
				}
				$list[] = $rename[ $cid ] ?? $cid;
			}
			$el['settings']['classes']['value'] = $list;
		}

		if ( empty( $opts['anim'] ) ) {
			unset( $el['interactions'] );
		}

		if ( isset( $el['settings'] ) ) {
			$el['settings'] = self::resolve_values( $el['settings'], $opts );
		}
		if ( isset( $el['styles'] ) ) {
			$el['styles'] = self::resolve_values( $el['styles'], $opts );
		}

		if ( ! empty( $el['elements'] ) ) {
			foreach ( $el['elements'] as &$child ) {
				$child = self::walk_element( $child, $opts );
			}
		}
		return $el;
	}

	/**
	 * Nom des calques dans la Structure d'Elementor : les éléments à personnaliser y sont
	 * repérables d'un coup d'œil (« Image · Visuel », « Héros · image de fond », « Icône · Coche »).
	 * Les noms qui le disent déjà (« Image 2 », « Logo 3 », « Icône ») restent tels quels.
	 */
	private static function label_media( array $el ): array {
		$title = trim( (string) ( $el['editor_settings']['title'] ?? '' ) );
		$type  = (string) ( $el['widgetType'] ?? '' );
		$label = $title;
		if ( 'e-image' === $type ) {
			if ( ! preg_match( '/^(image|photo|portrait|avatar|logo)/iu', $title ) ) {
				$label = '' === $title ? __( 'Image', 'tabula' ) : sprintf( /* translators: %s: nom du calque */ __( 'Image · %s', 'tabula' ), $title );
			}
		} elseif ( 'icon' === $type || ( 'e-svg' === $type && ! preg_match( '#/(decor|ui)-[a-z0-9-]+\.svg#', (string) wp_json_encode( $el['settings'] ?? [] ) ) ) ) {
			if ( ! preg_match( '/^ic[ôo]ne/iu', $title ) ) {
				$label = '' === $title ? __( 'Icône', 'tabula' ) : sprintf( /* translators: %s: nom du calque */ __( 'Icône · %s', 'tabula' ), $title );
			}
		} elseif ( 'e-image' !== $type && self::has_background_photo( $el ) && false === stripos( $title, 'image de fond' ) ) {
			$label = sprintf( /* translators: %s: nom du calque */ __( '%s · image de fond', 'tabula' ), '' === $title ? __( 'Conteneur', 'tabula' ) : $title );
		}
		if ( $label !== $title ) {
			$el['editor_settings']          = (array) ( $el['editor_settings'] ?? [] );
			$el['editor_settings']['title'] = $label;
		}
		return $el;
	}

	/** Fond en image réglé sur l'élément (photo à remplacer, pas un motif décoratif). */
	private static function has_background_photo( array $el ): bool {
		$json = (string) wp_json_encode( $el['styles'] ?? [], JSON_UNESCAPED_SLASHES );
		if ( false === strpos( $json, 'background-image-overlay' ) ) {
			return false;
		}
		preg_match_all( '#"url":\{"\$\$type":"url","value":"([^"]+)"#', $json, $m );
		foreach ( $m[1] as $url ) {
			if ( ! preg_match( '#/motif-[a-z0-9-]+\.png$#', $url ) ) {
				return true;
			}
		}
		return false !== strpos( $json, 'image-attachment-id' );
	}

	/** Remplace récursivement les marqueurs de médias et de liens. */
	private static function resolve_values( $value, array $opts ) {
		if ( ! is_array( $value ) ) {
			return $value;
		}

		$type = $value['$$type'] ?? null;
		if ( ( 'image-src' === $type || 'svg-src' === $type ) && isset( $value['value']['url']['value'] ) ) {
			$url = (string) $value['value']['url']['value'];
			if ( 0 === strpos( $url, self::PH_IMG ) || 0 === strpos( $url, self::PH_ICON ) ) {
				$is_icon = 0 === strpos( $url, self::PH_ICON );
				$key     = basename( $url, $is_icon ? '.svg' : '.png' );
				$att     = 'attach' === $opts['media'] ? Tabula_Media::attachment( $is_icon ? 'icon' : 'img', $key ) : 0;
				if ( $att ) {
					return [
						'$$type' => $type,
						'value'  => [
							'id'  => [ '$$type' => 'image-attachment-id', 'value' => $att ],
							'url' => null,
						],
					];
				}
				$value['value']['url']['value'] = $is_icon ? Tabula_Media::icon_url( $key ) : Tabula_Media::image_url( $key );
				return $value;
			}
		}

		if ( 'url' === $type && is_string( $value['value'] ?? null ) && 0 === strpos( $value['value'], self::PH_PAGE ) ) {
			$value['value'] = Tabula_Pages::url_for( substr( $value['value'], strlen( self::PH_PAGE ) ) );
			return $value;
		}

		foreach ( $value as $k => $v ) {
			if ( is_array( $v ) ) {
				$value[ $k ] = self::resolve_values( $v, $opts );
			}
		}
		return $value;
	}

	public static function new_id(): string {
		return substr( bin2hex( random_bytes( 4 ) ), 0, 7 );
	}
}
