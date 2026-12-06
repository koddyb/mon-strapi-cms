<?php
/**
 * Assistant de création du site : enchaîne des étapes courtes (une requête chacune)
 * pour rester fiable même sur un hébergement modeste.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Setup {

	// Tabula Ecommerce : repère propre (un site déjà passé par Tabula vitrine, ou par une ancienne
	// version, ouvre l'assistant boutique au lieu de se croire configuré).
	const OPTION_DONE = 'tabula_shop_setup_done';

	/** Ordre d'affichage des pages dans le menu. */
	public static function menu_order(): array {
		return [ 'accueil', 'boutique', 'a-propos', 'blog', 'contact' ];
	}

	/** Valeurs par défaut de l'assistant. */
	public static function default_plan(): array {
		return [
			'reset'          => false,
			'remove_plugins' => array_values( array_map( fn( $p ) => $p['slug'], array_filter( Tabula_Installer::plugins_report(), fn( $p ) => $p['suggested'] ) ) ),
			'remove_themes'  => true,
			'child_theme'    => false,
			'animations'     => true,
			'blog'           => false,
			'shop'           => Tabula_Shop_Setup::default_plan(),
			'style'          => Tabula_Presets::defaults(),
			'site'           => [
				// Jamais l'adresse technique que certains hébergeurs donnent comme nom au site.
				'name'    => Tabula_Brand::site_name() ?: 'VVTL',
				'tagline' => get_bloginfo( 'description' ) ?: __( 'Vélos, conseils et liberté.', 'tabula' ),
				'email'   => get_option( 'admin_email' ),
				'phone'   => (string) ( ( (array) get_option( 'tabula_contact', [] ) )['phone'] ?? '' ),
				'address' => (string) ( ( (array) get_option( 'tabula_contact', [] ) )['address'] ?? '' ),
				'logo'    => Tabula_Brand::logo_id(),
			],
			'layout'         => 'base',
			'pages'          => [
				'accueil'         => 'accueil-base',
				'boutique'        => 'boutique-base',
				'a-propos'        => 'a-propos-base',
				'contact'         => 'contact-base',
				// Questions fréquentes, Blog et Livraison et retours : proposés, décochés par défaut.
				'cgv'             => 'cgv-base',
				'mentions'        => 'mentions-base',
				'confidentialite' => 'confidentialite-base',
			],
		];
	}

	public static function sanitize_plan( array $raw ): array {
		$d    = self::default_plan();
		$plan = [
			'reset'          => ! empty( $raw['reset'] ),
			'remove_plugins' => array_values( array_filter( array_map( 'sanitize_key', (array) ( $raw['remove_plugins'] ?? [] ) ) ) ),
			'remove_themes'  => ! empty( $raw['remove_themes'] ),
			'child_theme'    => ! empty( $raw['child_theme'] ),
			'animations'     => ! isset( $raw['animations'] ) || ! empty( $raw['animations'] ),
			'blog'           => ! empty( $raw['blog'] ),
			'shop'           => Tabula_Shop_Setup::sanitize_plan( (array) ( $raw['shop'] ?? [] ) ),
			'style'          => Tabula_Presets::normalize( (array) ( $raw['style'] ?? [] ) ),
			'site'           => [],
			'layout'         => isset( Tabula_Library::sets()[ $raw['layout'] ?? '' ] ) ? $raw['layout'] : 'base',
			'pages'          => [],
		];
		foreach ( [ 'name', 'tagline', 'phone', 'address' ] as $k ) {
			$plan['site'][ $k ] = sanitize_text_field( $raw['site'][ $k ] ?? $d['site'][ $k ] );
		}
		$plan['site']['email'] = sanitize_email( $raw['site']['email'] ?? $d['site']['email'] );
		$logo                  = absint( $raw['site']['logo'] ?? $d['site']['logo'] );
		$plan['site']['logo']  = $logo && wp_attachment_is_image( $logo ) ? $logo : 0;

		$variants = Tabula_Library::pages();
		foreach ( Tabula_Library::page_types() as $type => $label ) {
			$v                      = sanitize_key( $raw['pages'][ $type ] ?? '' );
			$plan['pages'][ $type ] = ( $v && isset( $variants[ $v ] ) && $variants[ $v ]['page'] === $type ) ? $v : '';
		}
		return $plan;
	}

	/** Étapes à exécuter pour ce plan. */
	public static function steps( array $plan ): array {
		$steps = [];
		if ( $plan['reset'] ) {
			$steps[] = [ 'id' => 'reset', 'label' => __( 'Remise à zéro du contenu', 'tabula' ) ];
		}
		if ( $plan['remove_plugins'] ) {
			$steps[] = [ 'id' => 'plugins', 'label' => __( 'Suppression des extensions inutiles', 'tabula' ) ];
		}
		$steps[] = [ 'id' => 'elementor', 'label' => __( 'Installation d’Elementor', 'tabula' ) ];
		$steps[] = [ 'id' => 'astra', 'label' => __( 'Installation d’Astra', 'tabula' ) ];
		$steps[] = [ 'id' => 'wpforms', 'label' => __( 'Installation de WPForms', 'tabula' ) ];
		$steps[] = [ 'id' => 'woocommerce', 'label' => __( 'Installation de WooCommerce', 'tabula' ) ];
		if ( $plan['remove_themes'] ) {
			$steps[] = [ 'id' => 'themes', 'label' => __( 'Suppression des thèmes inutilisés', 'tabula' ) ];
		}
		if ( 'en_US' !== get_locale() ) {
			$steps[] = [ 'id' => 'translations', 'label' => __( 'Traductions des extensions', 'tabula' ) ];
		}
		$steps[] = [ 'id' => 'configure', 'label' => __( 'Réglages d’Elementor', 'tabula' ) ];
		$steps[] = [ 'id' => 'design', 'label' => __( 'Charte graphique (variables et classes)', 'tabula' ) ];
		$steps[] = [ 'id' => 'forms', 'label' => __( 'Formulaire de contact', 'tabula' ) ];
		$steps[] = [ 'id' => 'media', 'label' => __( 'Import des images', 'tabula' ) ];
		$steps[] = [ 'id' => 'pages', 'label' => __( 'Création des pages', 'tabula' ) ];
		$steps[] = [ 'id' => 'shop', 'label' => __( 'Réglages de la boutique (livraison, paiements, pages)', 'tabula' ) ];
		if ( $plan['shop']['samples'] ) {
			$steps[] = [ 'id' => 'products', 'label' => __( 'Produits d’exemple', 'tabula' ) ];
		}
		$steps[] = [ 'id' => 'menus', 'label' => __( 'Menus', 'tabula' ) ];
		$steps[] = [ 'id' => 'header', 'label' => __( 'En-tête et pied de page', 'tabula' ) ];
		$steps[] = [ 'id' => 'site', 'label' => __( 'Réglages du site', 'tabula' ) ];
		$steps[] = [ 'id' => 'finish', 'label' => __( 'Finalisation', 'tabula' ) ];
		return $steps;
	}

	/**
	 * Exécute une étape.
	 *
	 * @return array|WP_Error { message, again? }
	 */
	public static function run( string $step, array $plan ) {
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		wp_raise_memory_limit( 'admin' );

		switch ( $step ) {
			case 'reset':
				$r = Tabula_Reset::run( 150, [ $plan['site']['logo'] ] ); // Le logo choisi dans l'assistant reste.
				return [ 'message' => sprintf( /* translators: %d: items */ __( '%d éléments supprimés', 'tabula' ), $r['deleted'] ), 'again' => ! $r['done'] ];

			case 'plugins':
				$removed = Tabula_Installer::remove_plugins( $plan['remove_plugins'] );
				return [ 'message' => $removed ? implode( ', ', $removed ) : __( 'Rien à supprimer', 'tabula' ) ];

			case 'elementor':
				$r = Tabula_Installer::ensure_plugin( 'elementor', 'elementor/elementor.php' );
				return is_wp_error( $r ) ? $r : [ 'message' => __( 'Elementor est actif', 'tabula' ) ];

			case 'astra':
				$r = Tabula_Installer::ensure_astra( $plan['child_theme'] );
				return is_wp_error( $r ) ? $r : [ 'message' => $plan['child_theme'] ? __( 'Astra et son thème enfant sont actifs', 'tabula' ) : __( 'Astra est actif', 'tabula' ) ];

			case 'wpforms':
				$r = Tabula_Installer::ensure_plugin( 'wpforms-lite', Tabula_Forms::PLUGIN );
				if ( is_wp_error( $r ) ) {
					return $r;
				}
				Tabula_Forms::configure();
				return [ 'message' => __( 'WPForms est actif', 'tabula' ) ];

			case 'woocommerce':
				$r = Tabula_Shop_Setup::install();
				return is_wp_error( $r ) ? $r : [ 'message' => __( 'WooCommerce est actif', 'tabula' ) ];

			case 'shop':
				return Tabula_Shop_Setup::configure( $plan['shop'], $plan['site'] );

			case 'products':
				$n = Tabula_Shop_Samples::create( $plan['shop']['kind'] );
				return [ 'message' => $n ? sprintf( /* translators: %d: products */ _n( '%d produit d’exemple', '%d produits d’exemple', $n, 'tabula' ), $n ) : __( 'Produits d’exemple déjà présents', 'tabula' ) ];

			case 'forms':
				self::save_contact( $plan );
				$id = Tabula_Forms::contact_form_id();
				Tabula_Forms::sync(); // Formulaires déjà là (assistant relancé) : adresse de réception et envoi à jour.
				return $id
					? [ 'message' => __( 'Formulaire « Contact » créé dans WPForms', 'tabula' ) ]
					: new WP_Error( 'tabula_form', __( 'Le formulaire WPForms n’a pas pu être créé.', 'tabula' ) );

			case 'themes':
				$removed = Tabula_Installer::remove_unused_themes();
				return [ 'message' => $removed ? implode( ', ', $removed ) : __( 'Rien à supprimer', 'tabula' ) ];

			case 'translations':
				// Jamais bloquant : sans accès à wordpress.org, WordPress les installera plus tard.
				$n = Tabula_Installer::update_translations();
				return [ 'message' => $n ? sprintf( /* translators: %d: language packs */ _n( '%d traduction installée', '%d traductions installées', $n, 'tabula' ), $n ) : __( 'Traductions à jour', 'tabula' ) ];

			case 'configure':
				return self::configure_elementor();

			case 'design':
				update_option( 'tabula_animations', $plan['animations'] ? 1 : 0 );
				$r = Tabula_Design_System::apply( $plan['style'] );
				return is_wp_error( $r ) ? $r : [ 'message' => __( 'Variables et classes globales installées', 'tabula' ) ];

			case 'media':
				return self::import_media( $plan );

			case 'pages':
				return self::create_pages( $plan );

			case 'menus':
				return self::create_menus( $plan );

			case 'header':
				Tabula_Astra::setup( [
					'contact_url' => Tabula_Pages::url_for( 'contact' ),
					'email'       => $plan['site']['email'] ?: get_option( 'admin_email' ),
					'phone'       => $plan['site']['phone'],
					'address'     => $plan['site']['address'],
					'tagline'     => $plan['site']['tagline'],
					'layout'      => $plan['layout'],
					'logo'        => $plan['site']['logo'],
				] );
				return [ 'message' => __( 'En-tête et pied de page Astra réglés', 'tabula' ) ];

			case 'site':
				return self::site_settings( $plan );

			case 'finish':
				Tabula_Pages::relink(); // « Voir le produit » : produits d'exemple créés après les pages.
				Tabula_Design_System::clear_cache();
				flush_rewrite_rules();
				update_option( self::OPTION_DONE, time() );
				update_option( 'tabula_shop_model', Tabula_Shop::MODEL, false );
				update_option( 'tabula_layout', $plan['layout'], false ); // Modèle choisi : aperçu de Tabula › Style, pages proposées.
				return [ 'message' => __( 'Votre site est prêt', 'tabula' ), 'front' => home_url( '/' ) ];
		}
		return new WP_Error( 'tabula_step', __( 'Étape inconnue.', 'tabula' ) );
	}

	private static function configure_elementor() {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return new WP_Error( 'tabula_no_elementor', __( 'Elementor n’est pas chargé.', 'tabula' ) );
		}
		foreach ( [ 'e_atomic_elements', 'e_opt_in_v4', 'container', 'nested-elements', 'e_font_icon_svg' ] as $exp ) {
			update_option( 'elementor_experiment-' . $exp, 'active' );
		}
		$cpt = (array) get_option( 'elementor_cpt_support', [ 'page', 'post' ] );
		update_option( 'elementor_cpt_support', array_values( array_unique( array_merge( $cpt, [ 'page', 'post', 'tb_projet' ] ) ) ) );
		update_option( 'elementor_disable_color_schemes', 'yes' );
		update_option( 'elementor_disable_typography_schemes', 'yes' );
		update_option( 'elementor_font_display', 'swap' );
		update_option( 'elementor_local_google_fonts', '1' ); // Polices servies par le site (RGPD), pas par Google.
		update_option( 'elementor_load_fa4_shim', '' );
		update_option( 'elementor_onboarded', true );
		update_option( 'elementor_tracker_notice', '1' );
		delete_transient( 'elementor_activation_redirect' );

		$kits = \Elementor\Plugin::$instance->kits_manager;
		if ( ! $kits->get_active_id() && method_exists( $kits, 'create_default' ) ) {
			$id = $kits->create_default();
			if ( $id ) {
				update_option( 'elementor_active_kit', $id );
			}
		}
		// Les nouvelles pages Elementor prennent le modèle « Pleine largeur » (en-tête et pied de
		// page du thème), comme celles de Tabula : pas de titre WordPress ni de styles de contenu.
		$kit = $kits->get_active_kit();
		if ( $kit && $kit->get_id() && in_array( (string) $kit->get_settings( 'default_page_template' ), [ '', 'default' ], true ) ) {
			$kit->update_settings( [ 'default_page_template' => 'elementor_header_footer' ] );
		}
		Tabula_Design_System::ensure_capabilities();
		return [ 'message' => __( 'Éléments atomiques V4 activés', 'tabula' ) ];
	}

	/** Médias utilisés par les variantes choisies. */
	private static function import_media( array $plan ): array {
		$slugs = [];
		foreach ( array_filter( $plan['pages'] ) as $variant ) {
			$page = Tabula_Library::pages()[ $variant ] ?? null;
			foreach ( $page['blocks'] ?? [] as $block ) {
				$file = TABULA_DIR . 'library/blocks/' . sanitize_key( $block ) . '.json';
				if ( ! file_exists( $file ) ) {
					continue;
				}
				preg_match_all( '#tabula\.placeholder/(img|icon)/([a-z0-9\-]+)\.(?:png|svg)#', (string) file_get_contents( $file ), $m, PREG_SET_ORDER );
				foreach ( $m as $hit ) {
					$slugs[ $hit[1] . ':' . $hit[2] ] = true;
				}
			}
		}
		if ( ! empty( $plan['blog'] ) ) {
			$slugs['img:placeholder'] = true; // Image à la une des articles d'exemple.
		}
		$n = Tabula_Media::import_many( array_keys( $slugs ) );
		return [ 'message' => sprintf( /* translators: %d: files */ __( '%d fichiers dans la médiathèque', 'tabula' ), $n ) ];
	}

	/** Coordonnées du site (reprises dans les sections et le formulaire). */
	private static function save_contact( array $plan ): void {
		if ( is_email( $plan['site']['email'] ) ) {
			update_option( Tabula_Forms::OPTION_EMAIL, $plan['site']['email'] );
		}
		update_option( 'tabula_contact', [ 'phone' => $plan['site']['phone'], 'address' => $plan['site']['address'] ] );
	}

	private static function create_pages( array $plan ): array {
		self::save_contact( $plan );
		$titles  = Tabula_Library::page_types();
		$created = [];
		$failed  = [];
		$map     = Tabula_Pages::map();
		// Pages Tabula d'un autre modèle (site vitrine : Services, Réalisations, Tarifs…) : corbeille.
		foreach ( $map as $type => $pid ) {
			if ( ! isset( $titles[ $type ] ) && 'erreur' !== $type && get_post( (int) $pid ) ) {
				wp_trash_post( (int) $pid );
				unset( $map[ $type ] );
			}
		}
		update_option( Tabula_Pages::OPTION, $map, false );
		foreach ( $plan['pages'] as $type => $variant ) {
			if ( ! $variant ) {
				continue;
			}
			// Une page Tabula du même type existe déjà : on la remplace (corbeille).
			if ( ! empty( $map[ $type ] ) && get_post( (int) $map[ $type ] ) ) {
				wp_trash_post( (int) $map[ $type ] );
			}
			$existing = get_page_by_path( Tabula_Pages::slugs()[ $type ] ?? $type );
			if ( $existing && ( ! $map || (int) ( $map[ $type ] ?? 0 ) !== $existing->ID ) ) {
				// Page du même nom qui n'est pas une page Tabula : gardée en brouillon (hors menus, hors site).
				wp_update_post( [ 'ID' => $existing->ID, 'post_name' => $existing->post_name . '-ancienne', 'post_status' => 'draft' ] );
			}
			$id = Tabula_Pages::create( $variant, [ 'title' => $titles[ $type ], 'anim' => $plan['animations'] ] );
			if ( is_wp_error( $id ) ) {
				$failed[ $type ] = $titles[ $type ] . ' (' . $id->get_error_message() . ')';
			} else {
				$created[] = $titles[ $type ];
			}
		}
		// Réalisations : projets d'exemple (menu Projets), affichés par les grilles de projets.
		if ( ! empty( $plan['pages']['projets'] ) && class_exists( 'Tabula_Portfolio' ) ) {
			$n = Tabula_Portfolio::sample_projects();
			if ( $n ) {
				$created[] = sprintf( /* translators: %d: sample projects */ _n( '%d projet d’exemple', '%d projets d’exemple', $n, 'tabula' ), $n );
			}
		}
		// Blog : page des articles (liste affichée par Astra) et articles d'exemple.
		if ( ! empty( $plan['blog'] ) && Tabula_Blog::create_page( $plan['animations'] ) ) {
			$n         = Tabula_Blog::sample_posts();
			$created[] = $n ? sprintf( /* translators: %d: sample posts */ _n( 'Blog (%d article d’exemple)', 'Blog (%d articles d’exemple)', $n, 'tabula' ), $n ) : __( 'Blog', 'tabula' );
		}
		// Page 404 (affichée quand une adresse n'existe pas), en dernier : ses boutons pointent vers les autres pages.
		if ( class_exists( 'Tabula_Error_Page' ) && Tabula_Error_Page::create( $plan['animations'] ) ) {
			$created[] = __( 'Page 404', 'tabula' );
		}
		// Toutes les pages existent : les boutons posés avant leur page cible pointent maintenant vers elle
		// (ceux qui mènent à un produit attendent les produits d'exemple, reliés à la finalisation).
		Tabula_Pages::relink( false );
		// Une page manquante (accueil surtout) casserait le menu et la page d'accueil : l'étape échoue
		// visiblement (bouton « Réessayer ») au lieu de continuer.
		if ( $failed ) {
			return new WP_Error( 'tabula_pages', sprintf( /* translators: %s: pages */ __( 'Pages non créées : %s', 'tabula' ), implode( ', ', $failed ) ) );
		}
		return [ 'message' => $created ? implode( ', ', $created ) : __( 'Aucune page', 'tabula' ) ];
	}

	private static function create_menus( array $plan ): array {
		$map = Tabula_Pages::map();

		$make = function ( string $name, array $types ) use ( $map ) {
			$existing = wp_get_nav_menu_object( $name );
			if ( $existing ) {
				wp_delete_nav_menu( $existing->term_id );
			}
			$menu_id = wp_create_nav_menu( $name );
			if ( is_wp_error( $menu_id ) ) {
				return 0;
			}
			$pos = 1;
			foreach ( $types as $type ) {
				if ( empty( $map[ $type ] ) || 'publish' !== get_post_status( (int) $map[ $type ] ) ) {
					continue;
				}
				wp_update_nav_menu_item( $menu_id, 0, [
					'menu-item-title'     => get_the_title( (int) $map[ $type ] ),
					'menu-item-object'    => 'page',
					'menu-item-object-id' => (int) $map[ $type ],
					'menu-item-type'      => 'post_type',
					'menu-item-status'    => 'publish',
					'menu-item-position'  => $pos++,
				] );
			}
			return $menu_id;
		};

		$main   = $make( __( 'Menu principal', 'tabula' ), self::menu_order() );
		$footer = $make( __( 'Menu du pied de page', 'tabula' ), self::menu_order() );

		$locations                = (array) get_theme_mod( 'nav_menu_locations', [] );
		$locations['primary']     = $main;
		$locations['mobile_menu'] = $main;
		$locations['footer_menu'] = $footer;
		set_theme_mod( 'nav_menu_locations', $locations );

		return [ 'message' => __( 'Menu principal et menu du pied de page créés', 'tabula' ) ];
	}

	private static function site_settings( array $plan ): array {
		if ( $plan['site']['name'] ) {
			update_option( 'blogname', $plan['site']['name'] );
		}
		update_option( 'blogdescription', $plan['site']['tagline'] );
		self::save_contact( $plan );

		$map = Tabula_Pages::map();
		if ( ! empty( $map['accueil'] ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', (int) $map['accueil'] );
		}
		if ( ! empty( $map['confidentialite'] ) ) {
			update_option( 'wp_page_for_privacy_policy', (int) $map['confidentialite'] );
		}
		if ( ! get_option( 'permalink_structure' ) ) {
			update_option( 'permalink_structure', '/%postname%/' );
		}
		if ( ! get_option( 'timezone_string' ) && ! get_option( 'gmt_offset' ) ) {
			update_option( 'timezone_string', 'Europe/Paris' );
		}
		if ( 0 === strpos( get_locale(), 'fr' ) && in_array( get_option( 'date_format' ), [ 'F j, Y', '' ], true ) ) {
			update_option( 'date_format', 'j F Y' ); // « 3 octobre 2026 » plutôt que « octobre 3, 2026 ».
		}
		update_option( 'default_comment_status', 'closed' );
		update_option( 'default_ping_status', 'closed' );
		flush_rewrite_rules();
		return [ 'message' => __( 'Page d’accueil, permaliens et réglages appliqués', 'tabula' ) ];
	}
}
