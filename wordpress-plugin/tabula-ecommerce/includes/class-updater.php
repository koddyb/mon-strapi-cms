<?php
/**
 * Mises à jour auto-hébergées : Tabula Ecommerce n'est pas sur wordpress.org. WordPress (5.8+) lit l'en-tête
 * « Update URI » de l'extension et demande les mises à jour à ce serveur, via le filtre
 * update_plugins_{hôte}. Tabula Ecommerce y lit un fichier info.json (inactif tant que l'en-tête
 * vaut « false » : aucune mise à jour demandée à wordpress.org ni ailleurs) :
 *
 *   <Update URI>/info.json
 *   { "slug": "tabula-ecommerce", "version": "1.4.7", "download_url": "https://<même hôte>/…/tabula-ecommerce-1.4.7.zip",
 *     "sha256": "…", "requires": "6.5", "tested": "6.9", "requires_php": "8.0",
 *     "last_updated": "…", "upgrade_notice": "…", "sections": { "description": "…", "changelog": "…" },
 *     "icons": { "1x": "…", "2x": "…" }, "banners": { "low": "…", "high": "…" } }
 *
 * Le zip contient un seul dossier racine « tabula-ecommerce/ ». Réponse gardée 12 h (1 h après une erreur),
 * relue au clic sur « Vérifier à nouveau » (Tableau de bord › Mises à jour).
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Updater {

	const CACHE   = 'tabula_ecommerce_update_info';
	const SLUG    = 'tabula-ecommerce';
	const TTL_OK  = 12 * HOUR_IN_SECONDS;
	const TTL_ERR = HOUR_IN_SECONDS;

	public static function init(): void {
		$host = self::host();
		if ( '' === $host ) {
			return;
		}
		add_filter( 'update_plugins_' . $host, [ __CLASS__, 'check' ], 10, 4 );
		add_filter( 'plugins_api', [ __CLASS__, 'info' ], 20, 3 );
		add_filter( 'upgrader_source_selection', [ __CLASS__, 'fix_folder' ], 10, 4 );
		add_filter( 'upgrader_pre_download', [ __CLASS__, 'verify_package' ], 10, 4 );
		add_action( 'upgrader_process_complete', [ __CLASS__, 'after_update' ], 10, 2 );
		add_action( 'load-update-core.php', [ __CLASS__, 'force_check' ] );
		add_action( 'admin_init', [ __CLASS__, 'enable_auto_updates' ] );
	}

	/**
	 * Mises à jour automatiques de WordPress activées une seule fois pour Tabula Ecommerce (correctifs
	 * reçus sans attendre). Le propriétaire du site garde la main : « Désactiver les mises à jour auto »
	 * dans Extensions est respecté, l'extension ne les réactive jamais.
	 */
	public static function enable_auto_updates(): void {
		if ( get_site_option( 'tabula_ecommerce_auto_update_set' ) || ! current_user_can( 'update_plugins' ) ) {
			return;
		}
		$list = (array) get_site_option( 'auto_update_plugins', [] );
		if ( ! in_array( self::basename(), $list, true ) ) {
			$list[] = self::basename();
			update_site_option( 'auto_update_plugins', array_values( $list ) );
		}
		update_site_option( 'tabula_ecommerce_auto_update_set', 1 );
	}

	/** Adresse « Update URI » de l'en-tête de l'extension (sans barre finale). */
	public static function update_uri(): string {
		static $uri = null;
		if ( null === $uri ) {
			$data = get_file_data( TABULA_FILE, [ 'uri' => 'Update URI' ] );
			$uri  = untrailingslashit( trim( (string) ( $data['uri'] ?? '' ) ) );
			$uri  = 'https' === wp_parse_url( $uri, PHP_URL_SCHEME ) ? $uri : '';
		}
		return $uri;
	}

	private static function host(): string {
		return (string) wp_parse_url( self::update_uri(), PHP_URL_HOST );
	}

	private static function basename(): string {
		return plugin_basename( TABULA_FILE );
	}

	/** Métadonnées de la dernière version (null si le serveur ne répond pas correctement). */
	public static function fetch(): ?array {
		$cached = get_site_transient( self::CACHE );
		if ( is_array( $cached ) && array_key_exists( 'data', $cached ) ) {
			return is_array( $cached['data'] ) ? $cached['data'] : null;
		}
		$res  = wp_safe_remote_get( self::update_uri() . '/info.json', [
			'timeout'    => 10,
			'headers'    => [ 'Accept' => 'application/json' ],
			'user-agent' => 'TabulaEcommerce/' . TABULA_VERSION, // Ni l'adresse du site, ni rien d'autre.
		] );
		$data = null;
		if ( ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res ) ) {
			$d = json_decode( (string) wp_remote_retrieve_body( $res ), true );
			if ( is_array( $d )
				&& self::SLUG === ( $d['slug'] ?? '' )
				&& preg_match( '/^\d+\.\d+\.\d+(-[0-9A-Za-z.]+)?$/', (string) ( $d['version'] ?? '' ) )
				&& 'https' === wp_parse_url( (string) ( $d['download_url'] ?? '' ), PHP_URL_SCHEME )
				&& self::host() === wp_parse_url( (string) $d['download_url'], PHP_URL_HOST ) ) {
				$data = $d;
			}
		}
		set_site_transient( self::CACHE, [ 'data' => $data ], $data ? self::TTL_OK : self::TTL_ERR );
		return $data;
	}

	/**
	 * Réponse au filtre update_plugins_{hôte} : WordPress compare lui-même les versions et range
	 * Tabula parmi les mises à jour disponibles (ou à jour).
	 */
	public static function check( $update, $plugin_data, $plugin_file, $locales ) {
		if ( self::basename() !== $plugin_file ) {
			return $update;
		}
		$d = self::fetch();
		if ( ! $d ) {
			return $update;
		}
		return [
			'id'             => self::update_uri(),
			'slug'           => self::SLUG,
			'version'        => (string) $d['version'],
			'url'            => (string) ( $d['homepage'] ?? self::update_uri() ),
			'package'        => (string) $d['download_url'],
			'tested'         => (string) ( $d['tested'] ?? '' ),
			'requires'       => (string) ( $d['requires'] ?? '' ),
			'requires_php'   => (string) ( $d['requires_php'] ?? '' ),
			'icons'          => (array) ( $d['icons'] ?? [] ),
			'banners'        => (array) ( $d['banners'] ?? [] ),
			'upgrade_notice' => (string) ( $d['upgrade_notice'] ?? '' ),
		];
	}

	/** Fenêtre « Voir les détails de la version ». */
	public static function info( $res, $action, $args ) {
		if ( 'plugin_information' !== $action || self::SLUG !== ( $args->slug ?? '' ) ) {
			return $res;
		}
		$d = self::fetch();
		if ( ! $d ) {
			return $res;
		}
		return (object) [
			'name'          => (string) ( $d['name'] ?? 'Tabula Ecommerce' ),
			'slug'          => self::SLUG,
			'version'       => (string) $d['version'],
			'author'        => (string) ( $d['author'] ?? 'PixelHub Studio' ),
			'homepage'      => (string) ( $d['homepage'] ?? self::update_uri() ),
			'requires'      => (string) ( $d['requires'] ?? '' ),
			'tested'        => (string) ( $d['tested'] ?? '' ),
			'requires_php'  => (string) ( $d['requires_php'] ?? '' ),
			'last_updated'  => (string) ( $d['last_updated'] ?? '' ),
			'download_link' => (string) $d['download_url'],
			'sections'      => array_map( 'wp_kses_post', array_map( 'strval', (array) ( $d['sections'] ?? [] ) ) ),
			'banners'       => (array) ( $d['banners'] ?? [] ),
			'icons'         => (array) ( $d['icons'] ?? [] ),
		];
	}

	/** Archive dont le dossier racine n'est pas « tabula-ecommerce » : renommé, sinon l'extension serait désactivée. */
	public static function fix_folder( $source, $remote_source, $upgrader, $extra = [] ) {
		if ( is_wp_error( $source ) || self::basename() !== ( $extra['plugin'] ?? '' ) ) {
			return $source;
		}
		$folder = dirname( self::basename() );
		if ( basename( untrailingslashit( $source ) ) === $folder ) {
			return $source;
		}
		global $wp_filesystem;
		$target = trailingslashit( $remote_source ) . $folder . '/';
		return $wp_filesystem && $wp_filesystem->move( $source, $target, true ) ? $target : new WP_Error( 'tabula_folder', __( 'Archive de Tabula Ecommerce invalide.', 'tabula' ) );
	}

	/** Archive vérifiée (empreinte sha256 publiée dans info.json) avant installation. */
	public static function verify_package( $reply, $package, $upgrader, $hook_extra = [] ) {
		if ( false !== $reply ) {
			return $reply;
		}
		$d = self::fetch();
		if ( ! $d || $package !== ( $d['download_url'] ?? '' ) ) {
			return $reply;
		}
		if ( empty( $d['sha256'] ) ) { // Empreinte obligatoire : sans elle, l'archive n'est pas installée.
			return new WP_Error( 'tabula_hash', __( 'L’archive de mise à jour de Tabula Ecommerce n’a pas d’empreinte de contrôle. Réessayez plus tard.', 'tabula' ) );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$file = download_url( $package, 300 );
		if ( is_wp_error( $file ) ) {
			return $file;
		}
		if ( ! hash_equals( strtolower( (string) $d['sha256'] ), (string) hash_file( 'sha256', $file ) ) ) {
			wp_delete_file( $file );
			return new WP_Error( 'tabula_hash', __( 'L’archive de mise à jour de Tabula Ecommerce est corrompue. Réessayez plus tard.', 'tabula' ) );
		}
		return $file;
	}

	public static function after_update( $upgrader, $extra ): void {
		if ( 'update' === ( $extra['action'] ?? '' ) && 'plugin' === ( $extra['type'] ?? '' ) && in_array( self::basename(), (array) ( $extra['plugins'] ?? [] ), true ) ) {
			delete_site_transient( self::CACHE );
		}
	}

	/** « Vérifier à nouveau » sur l'écran des mises à jour : relit info.json. */
	public static function force_check(): void {
		if ( isset( $_GET['force-check'] ) && current_user_can( 'update_plugins' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			delete_site_transient( self::CACHE );
		}
	}
}
