<?php
/**
 * Installation et activation d'Elementor et d'Astra depuis wordpress.org,
 * nettoyage des extensions et thèmes inutiles.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Installer {

	/** Extensions jamais proposées à la suppression. */
	public static function protected_plugins(): array {
		// Tabula Ecommerce lui-même, quel que soit le nom de son dossier (tabula-ecommerce-main, tabula-ecommerce-1.4.1…).
		$self = dirname( plugin_basename( TABULA_FILE ) );
		$list = [ 'tabula', 'tabula-ecommerce', $self, 'woocommerce', 'elementor', 'elementor-pro', 'wpforms-lite', 'wpforms', 'sqlite-database-integration', 'novamira', 'woocommerce-payments', 'woocommerce-gateway-stripe', 'woocommerce-paypal-payments' ]; // Paiement : jamais supprimé par le ménage.
		return array_values( array_unique( (array) apply_filters( 'tabula/protected_plugins', $list ) ) );
	}

	/** Extensions « de base » préinstallées par WordPress ou l'hébergeur : toujours proposées à la suppression. */
	public static function bloat_plugins(): array {
		return [
			'akismet', 'hello', 'hello-dolly',
			'hostinger', 'hostinger-ai-assistant', 'hostinger-easy-onboarding', 'hostinger-affiliate-plugin', 'hostinger-reach',
			'optinmonster', 'creative-mail-by-constant-contact',
			'bluehost-wordpress-plugin', 'mojo-marketplace-wp-plugin', 'wp-plugin-bluehost', 'wp-plugin-hostgator',
			'starter-templates', 'astra-sites',
		];
	}

	/** Extensions souvent préinstallées mais parfois utilisées : proposées seulement si elles sont inactives. */
	public static function bloat_if_inactive(): array {
		return [ 'jetpack', 'jetpack-boost', 'google-analytics-for-wordpress', 'monsterinsights', 'ultimate-addons-for-gutenberg', 'aioseo-pro' ];
	}

	private static function load_admin(): void {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		require_once ABSPATH . 'wp-admin/includes/theme.php';
		require_once ABSPATH . 'wp-admin/includes/theme-install.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
	}

	/** Le système de fichiers est-il accessible sans identifiants FTP ? */
	public static function can_write(): bool {
		self::load_admin();
		if ( ( defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS ) || ! current_user_can( 'install_plugins' ) ) {
			return false;
		}
		// Accès direct, ou FTP/SSH avec identifiants déjà fournis dans wp-config.php.
		return true === WP_Filesystem();
	}

	/** Slug de dossier => fichier principal des extensions installées. */
	public static function installed_plugins(): array {
		self::load_admin();
		$out = [];
		foreach ( get_plugins() as $file => $data ) {
			$slug = false !== strpos( $file, '/' ) ? dirname( $file ) : basename( $file, '.php' );
			if ( 'hello.php' === $file ) {
				$slug = 'hello';
			}
			$out[ $slug ] = [
				'file'   => $file,
				'name'   => $data['Name'],
				'active' => is_plugin_active( $file ),
			];
		}
		return $out;
	}

	/** Liste pour l'assistant : chaque extension avec la recommandation de suppression. */
	public static function plugins_report(): array {
		$report = [];
		foreach ( self::installed_plugins() as $slug => $p ) {
			$is_protected = in_array( $slug, self::protected_plugins(), true ) || false !== stripos( $slug, 'novamira' ) || false !== stripos( $slug, 'mcp' );
			$report[]     = [
				'slug'      => $slug,
				'name'      => wp_strip_all_tags( $p['name'] ),
				'active'    => $p['active'],
				'protected' => $is_protected,
				'suggested' => ! $is_protected && ( in_array( $slug, self::bloat_plugins(), true ) || ( ! $p['active'] && in_array( $slug, self::bloat_if_inactive(), true ) ) ),
			];
		}
		return $report;
	}

	/**
	 * Installe (si besoin) et active une extension de wordpress.org.
	 *
	 * @return true|WP_Error
	 */
	public static function ensure_plugin( string $slug, string $main_file ) {
		self::load_admin();
		$plugins = get_plugins();
		if ( ! isset( $plugins[ $main_file ] ) ) {
			if ( ! self::can_write() ) {
				return new WP_Error( 'tabula_fs', __( 'WordPress ne peut pas écrire dans le dossier des extensions (accès FTP requis).', 'tabula' ) );
			}
			$api = plugins_api( 'plugin_information', [ 'slug' => $slug, 'fields' => [ 'sections' => false ] ] );
			if ( is_wp_error( $api ) ) {
				return $api;
			}
			$upgrader = new Plugin_Upgrader( new WP_Ajax_Upgrader_Skin() );
			$result   = $upgrader->install( $api->download_link );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			if ( ! $result ) {
				$errors = $upgrader->skin->get_errors();
				return is_wp_error( $errors ) && $errors->has_errors() ? $errors : new WP_Error( 'tabula_install', __( 'Installation impossible.', 'tabula' ) );
			}
			wp_clean_plugins_cache();
		}
		if ( ! is_plugin_active( $main_file ) ) {
			$activated = activate_plugin( $main_file, '', false, true );
			if ( is_wp_error( $activated ) ) {
				return $activated;
			}
		}
		return true;
	}

	/**
	 * Installe (si besoin) et active Astra.
	 *
	 * @return true|WP_Error
	 */
	public static function ensure_astra( bool $child = false ) {
		self::load_admin();
		if ( ! wp_get_theme( 'astra' )->exists() ) {
			if ( ! self::can_write() ) {
				return new WP_Error( 'tabula_fs', __( 'WordPress ne peut pas écrire dans le dossier des thèmes (accès FTP requis).', 'tabula' ) );
			}
			$api = themes_api( 'theme_information', [ 'slug' => 'astra', 'fields' => [ 'sections' => false ] ] );
			if ( is_wp_error( $api ) ) {
				return $api;
			}
			$upgrader = new Theme_Upgrader( new WP_Ajax_Upgrader_Skin() );
			$result   = $upgrader->install( $api->download_link );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
			if ( ! $result ) {
				return new WP_Error( 'tabula_install', __( 'Installation d’Astra impossible.', 'tabula' ) );
			}
			wp_clean_themes_cache();
		}

		if ( $child && true === self::create_child_theme() && wp_get_theme( 'astra-child' )->exists() ) {
			if ( 'astra-child' !== get_stylesheet() ) {
				switch_theme( 'astra-child' );
			}
		} elseif ( 'astra' !== get_template() ) {
			// Un thème enfant d'Astra déjà actif est conservé.
			switch_theme( 'astra' );
		}
		return true;
	}

	/** Thème enfant minimal, pour les personnalisations en code. */
	public static function create_child_theme() {
		$dir = get_theme_root() . '/astra-child';
		if ( is_file( $dir . '/style.css' ) ) {
			return true;
		}
		if ( ! self::can_write() ) {
			return new WP_Error( 'tabula_child', __( 'Écriture des fichiers désactivée sur ce site : thème enfant non créé.', 'tabula' ) );
		}
		if ( ! wp_mkdir_p( $dir ) ) {
			return new WP_Error( 'tabula_child', __( 'Impossible de créer le thème enfant.', 'tabula' ) );
		}
		// Nom du site sur une ligne, sans fin de commentaire (il est écrit dans l'en-tête de style.css).
		$name  = trim( str_replace( [ '*/', "\r", "\n" ], ' ', wp_strip_all_tags( (string) get_bloginfo( 'name' ) ) ) );
		$style = "/*\nTheme Name: Astra enfant\nTemplate: astra\nDescription: Thème enfant créé par Tabula pour " . $name . ".\nVersion: 1.0.0\nText Domain: astra-child\n*/\n";
		$funcs = "<?php\n// Personnalisations du thème enfant.\nadd_action( 'wp_enqueue_scripts', function () {\n\twp_enqueue_style( 'astra-child', get_stylesheet_uri(), [ 'astra-theme-css' ], wp_get_theme()->get( 'Version' ) );\n}, 20 );\n";
		// Écriture vérifiée : un thème enfant sans style.css ne doit jamais être activé.
		if ( false === file_put_contents( $dir . '/style.css', $style ) || false === file_put_contents( $dir . '/functions.php', $funcs ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
			return new WP_Error( 'tabula_child', __( 'Impossible d’écrire les fichiers du thème enfant.', 'tabula' ) );
		}
		wp_clean_themes_cache();
		return true;
	}

	/**
	 * Désactive et supprime les extensions choisies (jamais les protégées).
	 *
	 * @return array Noms supprimés.
	 */
	public static function remove_plugins( array $slugs ): array {
		self::load_admin();
		$installed = self::installed_plugins();
		$files     = [];
		$names     = [];
		foreach ( $slugs as $slug ) {
			$slug = sanitize_key( $slug );
			if ( ! isset( $installed[ $slug ] ) || in_array( $slug, self::protected_plugins(), true ) || false !== stripos( $slug, 'novamira' ) || false !== stripos( $slug, 'mcp' ) ) {
				continue;
			}
			$files[] = $installed[ $slug ]['file'];
			$names[] = wp_strip_all_tags( $installed[ $slug ]['name'] );
		}
		if ( ! $files ) {
			return [];
		}
		deactivate_plugins( $files, true );
		// Multisite : les fichiers sont partagés par tout le réseau, on se contente de désactiver.
		if ( self::can_write() && ! is_multisite() ) {
			delete_plugins( $files );
		}
		return $names;
	}

	/**
	 * Supprime les thèmes inactifs (sauf Astra, son enfant et le thème actif).
	 *
	 * @return array Noms supprimés.
	 */
	public static function remove_unused_themes(): array {
		self::load_admin();
		// Multisite : les thèmes sont partagés par tout le réseau.
		if ( ! self::can_write() || is_multisite() ) {
			return [];
		}
		$keep  = array_unique( [ get_stylesheet(), get_template(), 'astra', 'astra-child' ] );
		$names = [];
		// Noms relevés avant suppression (après, WordPress chercherait des traductions déjà effacées).
		$themes = [];
		foreach ( wp_get_themes() as $slug => $theme ) {
			if ( ! in_array( $slug, $keep, true ) ) {
				$themes[ $slug ] = $theme->get( 'Name' );
			}
		}
		foreach ( $themes as $slug => $name ) {
			if ( true === delete_theme( $slug ) ) {
				$names[] = $name;
			}
		}
		return $names;
	}

	/**
	 * Télécharge les traductions manquantes (langue du site) d'Elementor, Astra et WPForms.
	 * Hors de l'administration, WordPress ne le fait qu'au prochain passage de ses tâches planifiées.
	 *
	 * @return int Nombre de paquets de langue installés.
	 */
	public static function update_translations(): int {
		if ( 'en_US' === get_locale() || ! self::can_write() ) {
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/update.php';
		wp_clean_plugins_cache( true );
		wp_clean_themes_cache( true );
		wp_update_plugins();
		wp_update_themes();
		$updates = wp_get_translation_updates();
		if ( ! $updates ) {
			return 0;
		}
		$upgrader = new Language_Pack_Upgrader( new Automatic_Upgrader_Skin() );
		$result   = $upgrader->bulk_upgrade( $updates );
		return is_array( $result ) ? count( array_filter( $result, static fn ( $r ) => $r && ! is_wp_error( $r ) ) ) : 0;
	}
}
