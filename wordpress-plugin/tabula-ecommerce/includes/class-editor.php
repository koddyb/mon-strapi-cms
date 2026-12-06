<?php
/**
 * Bibliothèque Tabula dans l'éditeur Elementor : un bouton à côté du « + » et du
 * dossier des modèles, qui ouvre la bibliothèque de sections et de pages.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Editor {

	public static function init(): void {
		add_action( 'elementor/editor/after_enqueue_scripts', [ __CLASS__, 'scripts' ] );
		add_action( 'elementor/editor/after_enqueue_styles', [ __CLASS__, 'styles' ] );
		add_action( 'elementor/preview/enqueue_styles', [ __CLASS__, 'preview_styles' ] );
		add_filter( 'body_class', [ __CLASS__, 'preview_body_class' ] );
	}

	/**
	 * Aperçu de l'éditeur : classe tb-editor-preview sur <body>, posée par le serveur. Elementor
	 * retire parfois sa propre classe elementor-editor-active de l'aperçu (ouverture des Réglages
	 * du site…) : les règles propres à l'éditeur (en-tête qui défile avec la page, poignées des
	 * sections au premier plan) ne doivent pas en dépendre.
	 */
	public static function preview_body_class( $classes ) {
		if ( self::is_preview() ) {
			$classes[] = 'tb-editor-preview';
		}
		return $classes;
	}

	/** Page affichée dans l'aperçu de l'éditeur Elementor. */
	public static function is_preview(): bool {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		$plugin = \Elementor\Plugin::$instance;
		return isset( $plugin->preview ) && $plugin->preview->is_preview_mode();
	}

	public static function scripts(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		wp_enqueue_script( 'tabula-library', TABULA_URL . 'assets/editor/library.js', [ 'jquery', 'elementor-editor' ], Tabula::asset_version( 'assets/editor/library.js' ), true );
		wp_enqueue_script( 'tabula-spacing', TABULA_URL . 'assets/editor/spacing.js', [ 'elementor-editor' ], Tabula::asset_version( 'assets/editor/spacing.js' ), true );
		wp_localize_script( 'tabula-library', 'TABULA_EDITOR', [
			'rest'      => esc_url_raw( rest_url( Tabula_REST::NS . '/' ) ),
			'nonce'     => wp_create_nonce( 'wp_rest' ),
			'dashboard' => admin_url( 'admin.php?page=' . Tabula_Admin::SLUG ),
			'frontPage' => Tabula_Headers::home_id(),
			'canManage' => current_user_can( 'manage_options' ),
			'pagesUrl'  => admin_url( 'admin.php?page=' . Tabula_Admin::SLUG . '#pages' ),
			'atomic'    => class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->experiments->is_feature_active( 'e_atomic_elements' ),
			'spacing'   => [ 'enabled' => Tabula_Spacing::enabled() ] + Tabula_Spacing::class_ids(),
		] );
	}

	public static function styles(): void {
		wp_enqueue_style( 'tabula-library', TABULA_URL . 'assets/editor/library.css', [], Tabula::asset_version( 'assets/editor/library.css' ) );
	}

	public static function preview_styles(): void {
		wp_enqueue_style( 'tabula-library-preview', TABULA_URL . 'assets/editor/preview.css', [], Tabula::asset_version( 'assets/editor/preview.css' ) );
	}
}
