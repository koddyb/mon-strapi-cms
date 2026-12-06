<?php
/**
 * Routes REST de Tabula (interface d'administration et bibliothèque de l'éditeur).
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_REST {

	const NS = 'tabula/v1';

	public static function init(): void {
		add_action( 'rest_api_init', [ __CLASS__, 'routes' ] );
	}

	public static function can_manage(): bool {
		return current_user_can( 'manage_options' );
	}

	public static function can_edit(): bool {
		return current_user_can( 'edit_posts' );
	}

	public static function routes(): void {
		register_rest_route( self::NS, '/status', [
			'methods'             => 'GET',
			'callback'            => [ __CLASS__, 'status' ],
			'permission_callback' => [ __CLASS__, 'can_manage' ],
		] );
		register_rest_route( self::NS, '/setup/plan', [
			'methods'             => 'POST',
			'callback'            => [ __CLASS__, 'plan' ],
			'permission_callback' => [ __CLASS__, 'can_manage' ],
		] );
		register_rest_route( self::NS, '/setup/run', [
			'methods'             => 'POST',
			'callback'            => [ __CLASS__, 'run' ],
			// Capacités vérifiées étape par étape (Tabula_REST::run) : un site où les extensions sont déjà
			// installées et où l'installation est bloquée (DISALLOW_FILE_MODS) peut quand même créer ses pages.
			'permission_callback' => fn() => current_user_can( 'manage_options' ),
		] );
		register_rest_route( self::NS, '/style', [
			[
				'methods'             => 'GET',
				'callback'            => fn() => rest_ensure_response( [ 'style' => Tabula_Design_System::get_style(), 'resolved' => Tabula_Presets::resolve( Tabula_Design_System::get_style() ) ] ),
				'permission_callback' => [ __CLASS__, 'can_manage' ],
			],
			[
				'methods'             => 'POST',
				'callback'            => [ __CLASS__, 'save_style' ],
				'permission_callback' => [ __CLASS__, 'can_manage' ],
			],
		] );
		register_rest_route( self::NS, '/identity', [
			'methods'             => 'POST',
			'callback'            => [ __CLASS__, 'save_identity' ],
			'permission_callback' => [ __CLASS__, 'can_manage' ],
		] );
		register_rest_route( self::NS, '/logo/(?P<id>\d+)', [
			'methods'             => 'GET',
			'callback'            => function ( WP_REST_Request $r ) {
				$id = absint( $r['id'] );
				if ( ! $id || ! wp_attachment_is_image( $id ) ) {
					return new WP_Error( 'tabula_logo', __( 'Ce fichier n’est pas une image.', 'tabula' ), [ 'status' => 400 ] );
				}
				return rest_ensure_response( [ 'id' => $id, 'url' => Tabula_Brand::logo_url( $id ) ] + Tabula_Brand::logo_profile( $id ) );
			},
			'permission_callback' => [ __CLASS__, 'can_manage' ],
		] );
		register_rest_route( self::NS, '/settings', [
			'methods'             => 'POST',
			'callback'            => [ __CLASS__, 'save_settings' ],
			'permission_callback' => [ __CLASS__, 'can_manage' ],
		] );
		register_rest_route( self::NS, '/library', [
			'methods'             => 'GET',
			'callback'            => [ __CLASS__, 'library' ],
			'permission_callback' => [ __CLASS__, 'can_edit' ],
		] );
		register_rest_route( self::NS, '/library/block/(?P<id>[a-z0-9\-]+)', [
			'methods'             => 'GET',
			'callback'            => function ( WP_REST_Request $r ) {
				$els = Tabula_Library::block( $r['id'], self::media_opts() );
				if ( $els ) {
					Tabula_Headers::mark( $els, (string) $r['id'] );
					$els = Tabula_Library::hors_theme( $els ); // Telle que sur sa vignette, quel que soit le thème.
				}
				return $els ? rest_ensure_response( [ 'elements' => $els ] ) : new WP_Error( 'tabula_not_found', __( 'Bloc introuvable.', 'tabula' ), [ 'status' => 404 ] );
			},
			'permission_callback' => [ __CLASS__, 'can_edit' ],
		] );
		register_rest_route( self::NS, '/library/page/(?P<id>[a-z0-9\-]+)', [
			'methods'             => 'GET',
			'callback'            => function ( WP_REST_Request $r ) {
				$els = Tabula_Library::page( $r['id'], self::media_opts() );
				return $els ? rest_ensure_response( [ 'elements' => $els ] ) : new WP_Error( 'tabula_not_found', __( 'Page introuvable.', 'tabula' ), [ 'status' => 404 ] );
			},
			'permission_callback' => [ __CLASS__, 'can_edit' ],
		] );
		register_rest_route( self::NS, '/headers', [
			[
				'methods'             => 'GET',
				// ?saved=1 : appel juste après l'enregistrement de l'accueil (dit si le héros a changé).
				'callback'            => fn( WP_REST_Request $r ) => rest_ensure_response( Tabula_Headers::status( (bool) $r->get_param( 'saved' ), (bool) $r->get_param( 'opened' ) ) ),
				'permission_callback' => [ __CLASS__, 'can_manage' ],
			],
			[
				'methods'             => 'POST',
				'callback'            => function ( WP_REST_Request $r ) {
					$done = Tabula_Headers::apply( (array) $r->get_param( 'pages' ) );
					return is_wp_error( $done ) ? $done : rest_ensure_response( [ 'done' => $done, 'status' => Tabula_Headers::status() ] );
				},
				'permission_callback' => [ __CLASS__, 'can_manage' ],
			],
		] );
		register_rest_route( self::NS, '/pages', [
			'methods'             => 'POST',
			'callback'            => [ __CLASS__, 'create_page' ],
			'permission_callback' => fn() => current_user_can( 'publish_pages' ),
		] );
	}

	/** Images importées dans la médiathèque seulement pour qui peut y téléverser (sinon, adresse directe). */
	private static function media_opts(): array {
		return [ 'media' => current_user_can( 'upload_files' ) ? 'attach' : 'url' ];
	}

	/** État complet pour l'interface d'administration. */
	public static function status(): WP_REST_Response {
		$elementor = defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '';
		$pages     = [];
		foreach ( Tabula_Library::pages() as $id => $p ) {
			$pages[] = [
				'id'    => $id,
				'page'  => $p['page'],
				'set'   => $p['set'] ?? '',
				'label' => $p['label'],
				'title' => $p['title'],
				'desc'  => $p['desc'] ?? '',
				'thumb' => $p['thumb'],
			];
		}
		$sets = [];
		foreach ( Tabula_Library::sets() as $sid => $set ) {
			$sets[] = [ 'id' => $sid, 'label' => $set['label'], 'desc' => $set['desc'], 'thumb' => Tabula_Library::thumb_url( 'page-accueil-' . $sid ), 'style' => Tabula_Library::set_style( $sid ) ];
		}
		$created = [];
		foreach ( Tabula_Pages::map() as $type => $pid ) {
			if ( get_post( (int) $pid ) && 'trash' !== get_post_status( (int) $pid ) ) {
				$created[] = [
					'type'  => $type,
					'id'    => (int) $pid,
					'title' => get_the_title( (int) $pid ),
					'view'  => get_permalink( (int) $pid ),
					'edit'  => 'blog' === $type ? admin_url( 'edit.php' ) : ( 'boutique' === $type ? admin_url( 'admin.php?page=tabula#produits' ) : admin_url( 'post.php?post=' . (int) $pid . '&action=elementor' ) ),
				];
			}
		}
		// Boutique : la page « Fiche produit » (sections sous chaque fiche), voir = une fiche réelle.
		$fiche = class_exists( 'Tabula_Shop' ) && Tabula_Shop::active() ? (int) ( Tabula_Shop::settings()['product']['below'] ?? 0 ) : 0;
		if ( $fiche && 'page' === get_post_type( $fiche ) && in_array( get_post_status( $fiche ), [ 'publish', 'private' ], true ) ) {
			$sample    = wc_get_products( [ 'status' => 'publish', 'limit' => 1, 'return' => 'ids' ] );
			$created[] = [
				'type'  => 'fiche',
				'id'    => $fiche,
				'title' => get_post_field( 'post_title', $fiche ),
				'view'  => $sample ? get_permalink( $sample[0] ) : wc_get_page_permalink( 'shop' ),
				'edit'  => admin_url( 'post.php?post=' . $fiche . '&action=elementor' ),
			];
		}
		return rest_ensure_response( [
			'site'        => [ 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ), 'locale' => get_locale() ],
			'setupDone'   => (int) get_option( Tabula_Setup::OPTION_DONE, 0 ),
			'shopModelOld' => get_option( Tabula_Setup::OPTION_DONE ) && (int) get_option( 'tabula_shop_model', 0 ) < Tabula_Shop::MODEL,
			// Pays de la boutique (assistant) : pays proposés, pays deviné, devise réglée si WooCommerce est actif.
			'shopMarkets'  => Tabula_Shop_Setup::markets_for_admin(),
			'shopGuess'    => Tabula_Shop_Setup::guess_country(),
			'shopCurrency' => function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) : '',
			'legacySite'   => ! get_option( Tabula_Setup::OPTION_DONE ) && ( get_option( 'tabula_setup_done' ) || get_option( 'tabula_pages' ) ),
			'layout'      => (string) get_option( 'tabula_layout', 'base' ),
			'previews'    => class_exists( 'Tabula_Preview' ) ? Tabula_Preview::available() : [],
			'elementor'   => [ 'installed' => file_exists( WP_PLUGIN_DIR . '/elementor/elementor.php' ), 'active' => (bool) $elementor, 'version' => $elementor, 'v4' => Tabula::elementor_ready(), 'pro' => defined( 'ELEMENTOR_PRO_VERSION' ) ],
			'astra'       => [ 'installed' => wp_get_theme( 'astra' )->exists(), 'active' => Tabula_Astra::is_active() ],
			'canWrite'    => Tabula_Installer::can_write(),
			'plugins'     => Tabula_Installer::plugins_report(),
			'themes'      => array_values( array_map( fn( $t ) => $t->get( 'Name' ), array_filter( wp_get_themes(), fn( $t, $slug ) => ! in_array( $slug, [ get_stylesheet(), get_template(), 'astra', 'astra-child' ], true ), ARRAY_FILTER_USE_BOTH ) ) ),
			'resetCounts' => Tabula_Reset::preview(),
			'plan'        => Tabula_Setup::default_plan(),
			'style'       => Tabula_Design_System::get_style(),
			'resolved'    => Tabula_Presets::resolve( Tabula_Design_System::get_style() ),
			'palettes'    => Tabula_Presets::palettes_preview(),
			'typographies' => Tabula_Presets::typographies_preview(),
			'radii'       => array_map( fn( $r ) => $r['label'], Tabula_Presets::radii() ),
			'modes'       => array_map( fn( $m ) => $m['label'], Tabula_Presets::modes() ),
			'pageTypes'   => Tabula_Library::page_types(),
			'variants'    => $pages,
			'sets'        => $sets,
			'created'     => $created,
			'settings'    => [ 'contactEmail' => Tabula_Forms::recipient(), 'animations' => (bool) get_option( 'tabula_animations', true ), 'autoSpacing' => Tabula_Spacing::enabled() ],
			'identity'    => Tabula_Brand::status(),
			'form'        => [ 'active' => Tabula_Forms::active(), 'id' => Tabula_Forms::contact_form_id( false ), 'edit' => Tabula_Forms::edit_url() ],
			'counts'      => [ 'blocks' => count( Tabula_Library::blocks() ), 'pages' => count( Tabula_Library::pages() ) ],
		] );
	}

	public static function plan( WP_REST_Request $r ) {
		$plan = Tabula_Setup::sanitize_plan( (array) $r->get_param( 'plan' ) );
		if ( '' === trim( $plan['site']['name'] ) ) {
			return new WP_Error( 'tabula_name', __( 'Indiquez le nom de votre entreprise : il s’affiche dans l’en-tête et le pied de page.', 'tabula' ), [ 'status' => 400 ] );
		}
		return rest_ensure_response( [ 'plan' => $plan, 'steps' => Tabula_Setup::steps( $plan ) ] );
	}

	/** Nom, activité, logo et coordonnées : réglages WordPress, en-tête et pied de page. */
	public static function save_identity( WP_REST_Request $r ) {
		$name = sanitize_text_field( (string) $r->get_param( 'name' ) );
		if ( '' === trim( $name ) ) {
			return new WP_Error( 'tabula_name', __( 'Indiquez le nom de votre entreprise.', 'tabula' ), [ 'status' => 400 ] );
		}
		$tagline = sanitize_text_field( (string) $r->get_param( 'tagline' ) );
		$phone   = sanitize_text_field( (string) $r->get_param( 'phone' ) );
		$address = sanitize_text_field( (string) $r->get_param( 'address' ) );
		$logo    = absint( $r->get_param( 'logo' ) );

		update_option( 'blogname', $name );
		update_option( 'blogdescription', $tagline );
		update_option( 'tabula_contact', [ 'phone' => $phone, 'address' => $address ] );
		Tabula_Astra::identity( [
			'logo'    => $logo && wp_attachment_is_image( $logo ) ? $logo : 0,
			'tagline' => $tagline,
			'email'   => Tabula_Forms::recipient(),
			'phone'   => $phone,
			'address' => $address,
		] );
		return rest_ensure_response( [ 'ok' => true, 'identity' => Tabula_Brand::status() ] );
	}

	public static function run( WP_REST_Request $r ) {
		$plan = Tabula_Setup::sanitize_plan( (array) $r->get_param( 'plan' ) );
		$step = sanitize_key( (string) $r->get_param( 'step' ) );
		if ( 'reset' === $step && ( empty( $plan['reset'] ) || 'EFFACER' !== (string) $r->get_param( 'confirm' ) ) ) {
			return new WP_Error( 'tabula_confirm', __( 'Confirmation de la remise à zéro manquante.', 'tabula' ), [ 'status' => 400 ] );
		}
		$caps = [
			'reset'        => [ 'delete_others_pages', 'delete_others_posts' ],
			// Suppressions et traductions se font seulement si l'écriture des fichiers est permise
			// (Tabula_Installer::can_write) ; sinon l'étape passe sans rien supprimer.
			'plugins'      => [ 'activate_plugins', 'delete_plugins' ],
			'themes'       => [ 'delete_themes' ],
			'elementor'    => [ 'activate_plugins' ],
			'wpforms'      => [ 'activate_plugins' ],
			'woocommerce'  => [ 'activate_plugins' ],
			'astra'        => [ 'switch_themes' ],
		][ $step ] ?? [];
		foreach ( $caps as $cap ) {
			if ( ! current_user_can( $cap ) ) {
				return new WP_Error( 'tabula_cap', __( 'Votre compte n’a pas les droits nécessaires pour cette étape.', 'tabula' ), [ 'status' => 403 ] );
			}
		}
		$result = Tabula_Setup::run( $step, $plan );
		if ( is_wp_error( $result ) ) {
			$result->add_data( [ 'status' => 500 ] );
			return $result;
		}
		return rest_ensure_response( $result );
	}

	public static function save_style( WP_REST_Request $r ) {
		$style = Tabula_Presets::normalize( [
			'theme'   => (string) $r->get_param( 'theme' ),
			'mode'    => (string) $r->get_param( 'mode' ),
			'radius'  => (string) $r->get_param( 'radius' ),
			'palette' => (string) $r->get_param( 'palette' ),
			'accent'  => (string) $r->get_param( 'accent' ),
			'accent2' => (string) $r->get_param( 'accent2' ),
			'typo'    => (string) $r->get_param( 'typo' ),
			'entete'  => (string) $r->get_param( 'entete' ),
		] );
		$res = Tabula_Design_System::apply( $style );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return rest_ensure_response( [ 'style' => $style, 'resolved' => Tabula_Presets::resolve( $style ) ] );
	}

	public static function save_settings( WP_REST_Request $r ): WP_REST_Response {
		$email = sanitize_email( (string) $r->get_param( 'contactEmail' ) );
		if ( is_email( $email ) && Tabula_Forms::recipient() !== $email ) {
			Tabula_Forms::update_recipient( $email );
			// L'e-mail affiché dans le pied de page suit.
			$contact = (array) get_option( 'tabula_contact', [] );
			Tabula_Astra::identity( [ 'email' => $email, 'phone' => (string) ( $contact['phone'] ?? '' ), 'address' => (string) ( $contact['address'] ?? '' ) ] );
		}
		if ( null !== $r->get_param( 'animations' ) ) {
			update_option( 'tabula_animations', $r->get_param( 'animations' ) ? 1 : 0 );
		}
		if ( null !== $r->get_param( 'autoSpacing' ) ) {
			update_option( Tabula_Spacing::OPTION, $r->get_param( 'autoSpacing' ) ? 1 : 0 );
		}
		return rest_ensure_response( [ 'ok' => true ] );
	}

	/** Catalogue de la bibliothèque (vignettes, catégories, variantes de pages). */
	public static function library(): WP_REST_Response {
		$cats   = [];
		$counts = [];
		foreach ( Tabula_Library::blocks() as $b ) {
			$counts[ $b['cat'] ] = ( $counts[ $b['cat'] ] ?? 0 ) + 1;
		}
		foreach ( Tabula_Library::categories() as $slug => $label ) {
			if ( ! empty( $counts[ $slug ] ) ) {
				$cats[] = [ 'slug' => $slug, 'label' => $label, 'count' => $counts[ $slug ] ];
			}
		}
		$pages = [];
		foreach ( Tabula_Library::pages() as $id => $p ) {
			if ( 'erreur' === $p['page'] ) {
				continue; // La page 404 est unique, créée par Tabula.
			}
			$pages[] = [ 'id' => $id, 'page' => $p['page'], 'set' => $p['set'] ?? '', 'title' => $p['title'], 'label' => $p['label'], 'desc' => $p['desc'] ?? '', 'thumb' => $p['thumb'], 'count' => count( $p['blocks'] ) ];
		}
		return rest_ensure_response( [
			'categories' => $cats,
			'blocks'     => array_values( Tabula_Library::blocks() ),
			'pages'      => $pages,
			'pageTypes'  => Tabula_Library::page_types(),
			'levels'     => Tabula_Library::levels(),
		] );
	}

	public static function create_page( WP_REST_Request $r ) {
		$variant = sanitize_key( (string) $r->get_param( 'variant' ) );
		$title   = sanitize_text_field( (string) $r->get_param( 'title' ) );
		$def     = Tabula_Library::pages()[ $variant ] ?? null;
		if ( ! $def ) {
			return new WP_Error( 'tabula_variant', __( 'Variante inconnue.', 'tabula' ), [ 'status' => 400 ] );
		}
		$id = Tabula_Pages::create( $variant, [
			'title'    => $title ?: ( Tabula_Library::page_types()[ $def['page'] ] ?? $def['title'] ),
			'status'   => 'draft',
			'slug'     => '',
			'keep_map' => true,
		] );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		return rest_ensure_response( [ 'id' => $id, 'edit' => admin_url( 'post.php?post=' . $id . '&action=elementor' ), 'view' => get_permalink( $id ) ] );
	}
}
