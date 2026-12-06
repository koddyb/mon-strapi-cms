<?php
/**
 * Administration : menu Tabula, assistant de création et tableau de bord.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Admin {

	const SLUG = 'tabula';

	public static function init(): void {
		add_action( 'admin_menu', [ __CLASS__, 'menu' ], 9 );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'assets' ] );
		add_action( 'admin_init', [ __CLASS__, 'activation_redirect' ] );
		add_action( 'admin_init', [ 'Tabula_Design_System', 'maybe_upgrade' ], 20 );
		add_filter( 'plugin_action_links_' . plugin_basename( TABULA_FILE ), [ __CLASS__, 'action_links' ] );
		add_action( 'admin_head', [ __CLASS__, 'hide_notices' ] );
	}

	public static function menu(): void {
		$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#a7aaad" fill-rule="evenodd" d="M6.5 1.7h7a4.8 4.8 0 0 1 4.8 4.8v7a4.8 4.8 0 0 1-4.8 4.8h-7a4.8 4.8 0 0 1-4.8-4.8v-7a4.8 4.8 0 0 1 4.8-4.8Zm0 1.6a3.2 3.2 0 0 0-3.2 3.2v7a3.2 3.2 0 0 0 3.2 3.2h7a3.2 3.2 0 0 0 3.2-3.2v-7a3.2 3.2 0 0 0-3.2-3.2h-7Z"/><path fill="#a7aaad" d="M5.7 7a.8.8 0 0 1 .8-.8h7a.8.8 0 0 1 0 1.6h-2.7V14a.8.8 0 0 1-1.6 0V7.8H6.5a.8.8 0 0 1-.8-.8Z"/></svg>' );
		add_menu_page( 'Tabula Ecommerce', 'Tabula', 'manage_options', self::SLUG, [ __CLASS__, 'render' ], $icon, 58 );
		add_submenu_page( self::SLUG, __( 'Tabula', 'tabula' ), __( 'Tableau de bord', 'tabula' ), 'manage_options', self::SLUG, [ __CLASS__, 'render' ] );
	}

	public static function is_screen(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && 'toplevel_page_' . self::SLUG === $screen->id;
	}

	public static function hide_notices(): void {
		if ( self::is_screen() ) {
			remove_all_actions( 'admin_notices' );
			remove_all_actions( 'all_admin_notices' );
		}
	}

	public static function assets( string $hook ): void {
		if ( 'toplevel_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'tabula-admin', TABULA_URL . 'assets/admin/app.css', [], Tabula::asset_version( 'assets/admin/app.css' ) );
		wp_enqueue_style( 'tabula-admin-fonts', self::fonts_url(), [], null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- feuille Google Fonts.
		wp_enqueue_media(); // Choix du logo dans la médiathèque.
		wp_enqueue_style( 'tabula-admin-shop', TABULA_URL . 'assets/admin/shop.css', [ 'tabula-admin' ], Tabula::asset_version( 'assets/admin/shop.css' ) );
		wp_enqueue_script( 'tabula-admin-shop', TABULA_URL . 'assets/admin/shop.js', [], Tabula::asset_version( 'assets/admin/shop.js' ), true );
		wp_enqueue_script( 'tabula-admin', TABULA_URL . 'assets/admin/app.js', [ 'tabula-admin-shop' ], Tabula::asset_version( 'assets/admin/app.js' ), true );
		wp_localize_script( 'tabula-admin', 'TABULA', [
			'rest'      => esc_url_raw( rest_url( Tabula_REST::NS . '/' ) ),
			'nonce'     => wp_create_nonce( 'wp_rest' ),
			'assets'    => TABULA_URL . 'assets/',
			'admin'     => admin_url(),
			'customize' => admin_url( 'customize.php' ),
			'version'   => TABULA_VERSION,
			'edition'   => 'Ecommerce',
		] );
	}

	/** Polices des typographies proposées (aperçus de l'assistant). */
	private static function fonts_url(): string {
		$weights = [];
		foreach ( Tabula_Presets::typographies() as $t ) {
			$weights[ $t['fonts']['tb-font-heading'] ][] = (int) $t['tokens']['h_weight'];
			$weights[ $t['fonts']['tb-font-label'] ][]   = 500;
		}
		$families = [];
		foreach ( $weights as $font => $list ) {
			$list = array_values( array_unique( $list ) );
			sort( $list );
			// Une police à graisse unique (ex. Instrument Serif) refuse une liste de graisses.
			$families[] = 'family=' . str_replace( ' ', '+', $font ) . ( [ 400 ] === $list || 'Instrument Serif' === $font ? '' : ':wght@' . implode( ';', $list ) );
		}
		return 'https://fonts.googleapis.com/css2?' . implode( '&', $families ) . '&display=swap';
	}

		public static function render(): void {
		echo '<div id="tabula-app" class="tb-app"><div class="tb-boot"><span class="tb-spinner"></span></div></div>';
	}

	public static function activation_redirect(): void {
		if ( ! get_transient( 'tabula_activation_redirect' ) ) {
			return;
		}
		delete_transient( 'tabula_activation_redirect' );
		if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG ) );
		exit;
	}

	public static function action_links( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Ouvrir Tabula', 'tabula' ) . '</a>' );
		return $links;
	}
}
