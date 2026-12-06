<?php
/**
 * Système de design Elementor V4 : variables globales (couleurs, polices) et
 * classes globales « tb-* », installées dans le kit actif d'Elementor.
 *
 * Toutes les écritures passent par l'API REST d'Elementor (les mêmes routes que
 * l'éditeur), afin de rester 100 % natif et validé par Elementor lui-même.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Design_System {

	const OPTION_STYLE   = 'tabula_style';
	const OPTION_VERSION = 'tabula_design_version';

	/** Types de variables V4. */
	const VAR_COLOR = 'global-color-variable';
	const VAR_FONT  = 'global-font-variable';

	private static ?array $templates = null;

	/* ------------------------------------------------------------------
	 * Disponibilité
	 * ------------------------------------------------------------------ */

	public static function is_available(): bool {
		return did_action( 'elementor/loaded' )
			&& class_exists( '\Elementor\Plugin' )
			&& isset( \Elementor\Plugin::$instance->experiments )
			&& \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_atomic_elements' );
	}

	public static function get_style(): array {
		$style = get_option( self::OPTION_STYLE, [] );
		return Tabula_Presets::normalize( is_array( $style ) && $style ? $style : Tabula_Presets::defaults() );
	}

	/* ------------------------------------------------------------------
	 * Lecture de l'existant
	 * ------------------------------------------------------------------ */

	/**
	 * Variables actives : libellé => [ id, type, value ].
	 */
	public static function variables(): array {
		$res = self::rest( 'GET', '/elementor/v1/variables/list' );
		if ( is_wp_error( $res ) ) {
			return [];
		}
		$list = $res['data']['variables'] ?? $res['variables'] ?? [];
		$out  = [];
		foreach ( (array) $list as $id => $var ) {
			if ( ! empty( $var['deleted'] ) || ! isset( $var['label'] ) ) {
				continue;
			}
			$out[ $var['label'] ] = [
				'id'    => $id,
				'type'  => $var['type'] ?? '',
				'value' => $var['value'] ?? '',
			];
		}
		return $out;
	}

	public static function watermark(): int {
		$res = self::rest( 'GET', '/elementor/v1/variables/list' );
		if ( is_wp_error( $res ) ) {
			return 0;
		}
		return (int) ( $res['data']['watermark'] ?? $res['watermark'] ?? 0 );
	}

	/**
	 * Classes globales : libellé => id.
	 */
	public static function classes(): array {
		$res = self::rest( 'GET', '/elementor/v1/global-classes', [ 'context' => 'frontend' ] );
		if ( is_wp_error( $res ) ) {
			return [];
		}
		$out = [];
		foreach ( (array) ( $res['data'] ?? [] ) as $item ) {
			$item = (array) $item;
			if ( isset( $item['id'], $item['label'] ) ) {
				$out[ $item['label'] ] = $item['id'];
			}
		}
		return $out;
	}

	/** Ordre de priorité actuel (identifiants). */
	public static function classes_order(): array {
		return array_values( self::classes() );
	}

	/* ------------------------------------------------------------------
	 * Installation / mise à jour
	 * ------------------------------------------------------------------ */

	/**
	 * Applique un style complet : variables, classes, kit V3, Astra.
	 *
	 * @return true|WP_Error
	 */
	public static function apply( array $style ) {
		if ( ! self::is_available() ) {
			return new WP_Error( 'tabula_no_v4', __( 'Elementor 4 (éléments atomiques) est requis.', 'tabula' ) );
		}
		$style    = Tabula_Presets::normalize( $style );
		$resolved = Tabula_Presets::resolve( $style );

		$vars = self::install_variables( $resolved );
		if ( is_wp_error( $vars ) ) {
			return $vars;
		}

		$classes = self::install_classes( $resolved );
		if ( is_wp_error( $classes ) ) {
			return $classes;
		}

		self::sync_kit( $resolved );
		update_option( self::OPTION_STYLE, $style, true ); // Lue à chaque page du site.
		update_option( self::OPTION_VERSION, TABULA_VERSION, false );

		if ( class_exists( 'Tabula_Astra' ) ) {
			Tabula_Astra::sync_style( $resolved );
		}

		self::clear_cache();
		do_action( 'tabula/style_applied', $style, $resolved );
		return true;
	}

	/**
	 * Après une mise à jour de Tabula, réinstalle une fois les variables et classes
	 * (définitions revues) avec le style enregistré du site.
	 */
	public static function maybe_upgrade(): void {
		if ( TABULA_VERSION === get_option( self::OPTION_VERSION ) || ! get_option( self::OPTION_STYLE ) ) {
			return;
		}
		if ( wp_doing_ajax() || ! current_user_can( 'manage_options' ) || ! self::is_available() || get_transient( 'tabula_design_retry' ) ) {
			return;
		}
		// Pas pendant l'ouverture de l'éditeur Elementor (chargement alourdi) : à la prochaine page d'admin.
		if ( 'elementor' === ( $_GET['action'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		// Un seul passage à la fois (deux onglets) ; si la requête est coupée, nouvel essai dans 10 min.
		if ( get_transient( 'tabula_upgrading' ) ) {
			return;
		}
		set_transient( 'tabula_upgrading', 1, 10 * MINUTE_IN_SECONDS );
		set_transient( 'tabula_design_retry', 1, 10 * MINUTE_IN_SECONDS );
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}
		Tabula_Astra::upgrade();
		if ( class_exists( 'Tabula_Shop' ) && Tabula_Shop::active() ) {
			Tabula_Shop_Cart::upgrade(); // Barre d'annonce dans l'en-tête d'Astra.
			Tabula_Shop_Cart::sync_announce();
		}
		if ( class_exists( 'Tabula_Media' ) ) {
			Tabula_Media::refresh_all(); // Images de substitution revues (opaques).
		}
		if ( is_wp_error( self::apply( self::get_style() ) ) ) {
			delete_transient( 'tabula_upgrading' );
			set_transient( 'tabula_design_retry', 1, HOUR_IN_SECONDS ); // Nouvel essai plus tard, pas à chaque page.
			return;
		}
		update_option( self::OPTION_VERSION, '', false ); // Terminé seulement après les pages.
		Tabula_Spacing::upgrade_pages(); // Classes d'espacement installées : pages Tabula mises à jour.
		Tabula_Pages::relink(); // Boutons restés en « #page » sur les sites déjà créés.
		if ( class_exists( 'Tabula_Forms' ) && Tabula_Forms::active() ) {
			Tabula_Forms::sync(); // Notifications des formulaires : expéditeur noreply, objet, réponse au visiteur.
		}
		if ( function_exists( 'wp_set_options_autoload' ) ) { // Options lues à chaque page : chargées d'avance.
			wp_set_options_autoload( [ self::OPTION_STYLE, Tabula_Pages::OPTION, 'tabula_rewrite_version' ], true );
		}
		update_option( self::OPTION_VERSION, TABULA_VERSION, false );
		delete_transient( 'tabula_upgrading' );
		delete_transient( 'tabula_design_retry' );
	}

	/**
	 * Vérifie que toutes les variables et classes Tabula existent ; les recrée sinon.
	 */
	public static function ensure(): void {
		// Lecture et écriture passent par l'API REST d'Elementor : utilisateur éditeur requis.
		if ( ! self::is_available() || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$vars    = self::variables();
		$classes = self::classes();
		$missing = false;
		foreach ( array_merge( array_keys( Tabula_Presets::color_roles() ), array_keys( Tabula_Presets::font_roles() ) ) as $label ) {
			if ( ! isset( $vars[ $label ] ) ) {
				$missing = true;
				break;
			}
		}
		if ( ! $missing ) {
			foreach ( self::templates() as $tpl ) {
				if ( ! isset( $classes[ $tpl['label'] ] ) ) {
					$missing = true;
					break;
				}
			}
		}
		// Réécrire la charte (kit Elementor, réglages Astra) reste réservé aux administrateurs.
		if ( $missing && current_user_can( 'manage_options' ) ) {
			self::apply( self::get_style() );
		}
	}

	/**
	 * Crée ou met à jour les variables couleur et police.
	 *
	 * @return array|WP_Error Carte libellé => id.
	 */
	public static function install_variables( array $resolved ) {
		$existing = self::variables();
		$ops      = [];

		$wanted = [];
		foreach ( $resolved['colors'] as $label => $hex ) {
			$wanted[ $label ] = [ self::VAR_COLOR, $hex ];
		}
		foreach ( $resolved['fonts'] as $label => $family ) {
			$wanted[ $label ] = [ self::VAR_FONT, $family ];
		}

		foreach ( $wanted as $label => [ $type, $value ] ) {
			if ( isset( $existing[ $label ] ) ) {
				if ( (string) $existing[ $label ]['value'] !== (string) $value ) {
					$ops[] = [
						'type'     => 'update',
						'id'       => $existing[ $label ]['id'],
						'variable' => [ 'label' => $label, 'value' => $value ],
					];
				}
			} else {
				$ops[] = [
					'type'     => 'create',
					'variable' => [ 'type' => $type, 'label' => $label, 'value' => $value ],
				];
			}
		}

		if ( $ops ) {
			$res = self::rest( 'POST', '/elementor/v1/variables/batch', [
				'watermark'  => self::watermark(),
				'operations' => $ops,
			] );
			if ( is_wp_error( $res ) ) {
				return $res;
			}
			if ( isset( $res['success'] ) && false === $res['success'] ) {
				return new WP_Error( 'tabula_variables', $res['message'] ?? __( 'Échec de l’enregistrement des variables Elementor.', 'tabula' ) );
			}
		}

		return array_map( fn( $v ) => $v['id'], self::variables() );
	}

	/**
	 * Crée ou met à jour les classes globales à partir des modèles.
	 *
	 * @return true|WP_Error
	 */
	public static function install_classes( array $resolved ) {
		$templates = self::templates();
		if ( ! $templates ) {
			return new WP_Error( 'tabula_templates', __( 'Modèles de classes introuvables.', 'tabula' ) );
		}

		self::ensure_capabilities();

		$var_ids  = array_map( fn( $v ) => $v['id'], self::variables() );
		$existing = self::classes();
		$order    = self::classes_order();

		$items    = [];
		$added    = [];
		$modified = [];
		$ours     = [];

		foreach ( $templates as $tpl ) {
			$label = $tpl['label'];
			$id    = $existing[ $label ] ?? self::new_class_id( array_merge( array_values( $existing ), $ours ) );
			$json  = self::fill_tokens( wp_json_encode( $tpl['variants'] ), $resolved['tokens'] );
			$json  = self::replace_variable_refs( $json, $var_ids );

			$items[ $id ] = [
				'id'       => $id,
				'label'    => $label,
				'type'     => 'class',
				'variants' => json_decode( $json, true ),
			];
			if ( isset( $existing[ $label ] ) ) {
				$modified[] = $id;
			} else {
				$added[] = $id;
			}
			$ours[] = $id;
		}

		// Ordre : classes du site (hors Tabula) d'abord, puis Tabula dans l'ordre de priorité voulu.
		$others    = array_values( array_diff( $order, $ours ) );
		$new_order = array_merge( $others, $ours );

		$res = self::rest( 'PUT', '/elementor/v1/global-classes', [
			'context' => 'frontend',
			'items'   => $items,
			'order'   => $new_order,
			'changes' => [
				'added'    => $added,
				'deleted'  => [],
				'modified' => $modified,
				'order'    => $new_order !== $order,
			],
		] );

		if ( is_wp_error( $res ) ) {
			return $res;
		}
		return true;
	}

	/**
	 * Couleurs et polices globales V3 du kit alignées sur la charte
	 * (pour les widgets classiques), et suppression des polices Roboto par défaut.
	 */
	public static function sync_kit( array $resolved ): void {
		$kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
		if ( ! $kit || ! $kit->get_id() ) {
			return;
		}
		$c = $resolved['colors'];
		$f = $resolved['fonts'];
		$w = $resolved['tokens']['h_weight'] ?? '600';

		$kit->update_settings( [
			'system_colors'              => [
				[ '_id' => 'primary', 'title' => __( 'Principale', 'tabula' ), 'color' => $c['tb-accent'] ],
				[ '_id' => 'secondary', 'title' => __( 'Titres', 'tabula' ), 'color' => $c['tb-ink'] ],
				[ '_id' => 'text', 'title' => __( 'Texte', 'tabula' ), 'color' => $c['tb-ink'] ],
				[ '_id' => 'accent', 'title' => __( 'Accent', 'tabula' ), 'color' => $c['tb-accent'] ],
			],
			'system_typography'          => [
				[ '_id' => 'primary', 'title' => __( 'Titres', 'tabula' ), 'typography_typography' => 'custom', 'typography_font_family' => $f['tb-font-heading'], 'typography_font_weight' => $w ],
				[ '_id' => 'secondary', 'title' => __( 'Sous-titres', 'tabula' ), 'typography_typography' => 'custom', 'typography_font_family' => $f['tb-font-heading'], 'typography_font_weight' => '500' ],
				[ '_id' => 'text', 'title' => __( 'Texte', 'tabula' ), 'typography_typography' => 'custom', 'typography_font_family' => $f['tb-font-body'], 'typography_font_weight' => '400' ],
				[ '_id' => 'accent', 'title' => __( 'Boutons', 'tabula' ), 'typography_typography' => 'custom', 'typography_font_family' => $f['tb-font-body'], 'typography_font_weight' => '500' ],
			],
			'body_background_background' => 'classic',
			'body_background_color'      => $c['tb-bg'],
			'body_color'                 => $c['tb-ink'],
			'container_width'            => [ 'unit' => 'px', 'size' => 1240, 'sizes' => [] ],
		] );

		update_option( 'elementor_disable_color_schemes', 'yes' );
		update_option( 'elementor_disable_typography_schemes', 'yes' );
	}

	/* ------------------------------------------------------------------
	 * Résolution des marqueurs dans les données des blocs
	 * ------------------------------------------------------------------ */

	/**
	 * Remplace {{var:libellé}} et {{class:libellé}} par les identifiants du site.
	 */
	public static function resolve_refs( string $json ): string {
		$var_ids   = array_map( fn( $v ) => $v['id'], self::variables() );
		$class_ids = self::classes();

		$json = self::replace_variable_refs( $json, $var_ids );

		// Classes : une référence absente est retirée de la liste plutôt que laissée orpheline.
		$json = preg_replace_callback( '/"\{\{class:([a-z0-9\-]+)\}\}"/', function ( $m ) use ( $class_ids ) {
			return isset( $class_ids[ $m[1] ] ) ? '"' . $class_ids[ $m[1] ] . '"' : '"__tabula_missing__"';
		}, $json );

		return $json;
	}

	private static function replace_variable_refs( string $json, array $var_ids ): string {
		return preg_replace_callback( '/\{\{var:([a-z0-9\-]+)\}\}/', function ( $m ) use ( $var_ids ) {
			return $var_ids[ $m[1] ] ?? $m[1];
		}, $json );
	}

	private static function fill_tokens( string $json, array $tokens ): string {
		return preg_replace_callback( '/"%%([a-z_]+)%%"/', function ( $m ) use ( $tokens ) {
			if ( ! array_key_exists( $m[1], $tokens ) ) {
				return '0';
			}
			return wp_json_encode( $tokens[ $m[1] ] );
		}, $json );
	}

	/* ------------------------------------------------------------------
	 * Utilitaires
	 * ------------------------------------------------------------------ */

	public static function templates(): array {
		if ( null === self::$templates ) {
			$file            = TABULA_DIR . 'library/design/classes.json';
			$data            = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : [];
			self::$templates = is_array( $data ) ? $data : [];
		}
		return self::$templates;
	}

	/**
	 * Les capacités « classes globales » d'Elementor sont créées par une migration
	 * lancée au premier admin_init : on la déclenche si elle n'a pas encore tourné.
	 */
	public static function ensure_capabilities(): void {
		$updater = '\Elementor\Modules\GlobalClasses\Database\Global_Classes_Database_Updater';
		$cap     = 'elementor_global_classes_update_class';
		$role    = get_role( 'administrator' );
		if ( $role && ! $role->has_cap( $cap ) ) {
			if ( class_exists( $updater ) ) {
				( new $updater() )->up();
			}
			$role = get_role( 'administrator' );
			if ( $role && ! $role->has_cap( $cap ) ) {
				foreach ( [ $cap, 'elementor_global_classes_remove_class', 'elementor_global_classes_apply_class' ] as $c ) {
					$role->add_cap( $c );
				}
			}
		}
		// L'utilisateur courant charge ses capacités en mémoire : on les rafraîchit.
		$user = wp_get_current_user();
		if ( $user && $user->exists() ) {
			$user->get_role_caps();
		}
	}

	public static function template_labels(): array {
		return array_column( self::templates(), 'label' );
	}

	private static function new_class_id( array $taken ): string {
		do {
			$id = 'g-' . substr( bin2hex( random_bytes( 4 ) ), 0, 7 );
		} while ( in_array( $id, $taken, true ) );
		return $id;
	}

	public static function clear_cache(): void {
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
		if ( function_exists( 'wp_cache_flush_runtime' ) ) {
			wp_cache_flush_runtime();
		}
		do_action( 'litespeed_purge_all' );
	}

	/**
	 * Appel interne à l'API REST (même pipeline de validation que l'éditeur).
	 *
	 * @return array|WP_Error
	 */
	public static function rest( string $method, string $route, array $params = [] ) {
		// Lectures gardées le temps de la requête (la création des pages relit variables et classes
		// des centaines de fois) ; toute écriture vide ce cache.
		static $cache = [];
		if ( 'GET' !== $method ) {
			$cache = [];
		} else {
			$key = $route . '?' . wp_json_encode( $params );
			if ( isset( $cache[ $key ] ) ) {
				return $cache[ $key ];
			}
		}
		$result = self::rest_raw( $method, $route, $params );
		if ( 'GET' === $method && ! is_wp_error( $result ) ) {
			$cache[ $key ] = $result;
		}
		return $result;
	}

	private static function rest_raw( string $method, string $route, array $params = [] ) {
		$request = new WP_REST_Request( $method, $route );
		if ( 'GET' === $method ) {
			$request->set_query_params( $params );
		} else {
			$request->set_header( 'Content-Type', 'application/json' );
			$request->set_body( wp_json_encode( $params ) );
			$request->set_body_params( $params );
		}
		$response = rest_do_request( $request );
		if ( $response->is_error() ) {
			$error = $response->as_error();
			return $error instanceof WP_Error ? $error : new WP_Error( 'tabula_rest', 'REST error' );
		}
		$data = $response->get_data();
		return is_array( $data ) ? $data : ( is_object( $data ) ? (array) $data : [] );
	}
}
