<?php
/**
 * Plugin Name:       VVTL — Boutique vélo (adaptation de Tabula Ecommerce)
 * Description:       Extension WordPress pour préparer la boutique vélo VVTL avec WooCommerce, Elementor et Astra. Inclut un catalogue d’exemple dédié aux vélos et accessoires, une palette VVTL et les outils de gestion Tabula Ecommerce.
 * Version:           1.5.24
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Author:            PixelHub Studio
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tabula
 * Domain Path:       /languages
 * Plugin URI:        https://tabulawp.com/ecommerce
 * Update URI:        false
 * WC requires at least: 8.5
 * WC tested up to:   11.2
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

// Tabula et Tabula Ecommerce partagent le même cœur : un seul des deux peut être actif.
if ( defined( 'TABULA_VERSION' ) ) {
	add_action( 'admin_notices', function () {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Tabula Ecommerce ne peut pas fonctionner en même temps que Tabula : désactivez l’une des deux extensions (Tabula Ecommerce contient déjà tout Tabula).', 'tabula' ) . '</p></div>';
	} );
	return;
}

define( 'TABULA_VERSION', '1.5.24' );
define( 'TABULA_EDITION', 'ecommerce' );
define( 'TABULA_FILE', __FILE__ );
define( 'TABULA_DIR', plugin_dir_path( __FILE__ ) );
define( 'TABULA_URL', plugin_dir_url( __FILE__ ) );
define( 'TABULA_MIN_ELEMENTOR', '4.0.0' );

foreach ( [
	'presets',
	'design-system',
	'media',
	'library',
	'pages',
	'blog',
	'brand',
	'spacing',
	'header',
	'icons',
	'preview',
	'portfolio',
	'grids',
	'singles',
	'error-page',
	'astra',
	'installer',
	'reset',
	'setup',
	'forms',
	'rest',
	'admin',
	'editor',
	'front',
	'headers',
	'updater',
	'shop/class-shop',
] as $tabula_file ) {
	$tabula_path = TABULA_DIR . 'includes/' . ( false !== strpos( $tabula_file, '/' ) ? $tabula_file : 'class-' . $tabula_file ) . '.php';
	if ( file_exists( $tabula_path ) ) {
		require_once $tabula_path;
	}
}
unset( $tabula_file, $tabula_path );

/**
 * Point d'entrée : branche chaque module sur WordPress.
 */
final class Tabula {

	public static function boot(): void {
		// Traductions chargées sur init (recommandation de WordPress 6.7+).
		add_action( 'init', fn() => load_plugin_textdomain( 'tabula', false, dirname( plugin_basename( TABULA_FILE ) ) . '/languages' ), 1 );
		// Une page Tabula publiée (créée plus tard, restaurée…) : les boutons restés en « #page » la retrouvent.
		add_action( 'transition_post_status', [ 'Tabula_Pages', 'on_publish' ], 10, 3 );

		foreach ( [ 'Tabula_Updater', 'Tabula_Spacing', 'Tabula_Forms', 'Tabula_REST', 'Tabula_Admin', 'Tabula_Editor', 'Tabula_Front', 'Tabula_Astra', 'Tabula_Brand', 'Tabula_Header', 'Tabula_Icons', 'Tabula_Preview', 'Tabula_Portfolio', 'Tabula_Grids', 'Tabula_Singles', 'Tabula_Error_Page', 'Tabula_Shop' ] as $module ) {
			if ( class_exists( $module ) && method_exists( $module, 'init' ) ) {
				$module::init();
			}
		}
	}

	public static function activate(): void {
		add_option( 'tabula_animations', 1 );
		set_transient( 'tabula_activation_redirect', 1, 60 );
	}

	/** Version d'un fichier pour le cache des navigateurs : celle de Tabula + date du fichier. */
	public static function asset_version( string $path ): string {
		$file = TABULA_DIR . $path;
		return TABULA_VERSION . ( file_exists( $file ) ? '.' . filemtime( $file ) : '' );
	}

	/** Désactivation : les adresses /projet/ du portfolio disparaissent des règles de réécriture. */
	public static function deactivate(): void {
		delete_option( 'tabula_rewrite_version' );
		flush_rewrite_rules( false );
	}

	/** Elementor 4+ avec éléments atomiques ? */
	public static function elementor_ready(): bool {
		return defined( 'ELEMENTOR_VERSION' )
			&& version_compare( ELEMENTOR_VERSION, TABULA_MIN_ELEMENTOR, '>=' )
			&& Tabula_Design_System::is_available();
	}

	public static function astra_active(): bool {
		return 'astra' === get_template();
	}
}

register_activation_hook( __FILE__, [ 'Tabula', 'activate' ] );
register_deactivation_hook( __FILE__, [ 'Tabula', 'deactivate' ] );
// Compatible avec les tables de commandes de WooCommerce (HPOS) et le panier en blocs.
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
} );
add_action( 'plugins_loaded', [ 'Tabula', 'boot' ] );
