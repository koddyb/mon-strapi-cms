<?php
/**
 * Remise à zéro du contenu : articles, pages, médias, menus, widgets, modèles
 * Elementor et réglages du thème. Les comptes utilisateurs, les extensions et
 * les réglages généraux (adresse du site, langue…) sont conservés.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Reset {

	/** Types de contenus supprimés. */
	private static function post_types(): array {
		return [ 'post', 'page', 'attachment', 'nav_menu_item', 'wp_block', 'wp_navigation', 'wp_template', 'wp_template_part', 'wp_global_styles', 'elementor_library', 'e-landing-page', 'e-floating-buttons' ];
	}

	/** Combien d'éléments seraient supprimés (affiché avant confirmation). */
	public static function preview(): array {
		$count = function ( array $types, array $status = [ 'publish', 'draft', 'pending', 'private', 'future', 'inherit', 'trash', 'auto-draft' ] ) {
			global $wpdb;
			$in_types  = implode( ',', array_fill( 0, count( $types ), '%s' ) );
			$in_status = implode( ',', array_fill( 0, count( $status ), '%s' ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type IN ($in_types) AND post_status IN ($in_status)", array_merge( $types, $status ) ) );
		};
		return [
			'pages'    => $count( [ 'page' ] ),
			'posts'    => $count( [ 'post' ] ),
			'media'    => $count( [ 'attachment' ] ),
			'comments' => (int) wp_count_comments()->total_comments,
			'menus'    => count( wp_get_nav_menus() ),
			'templates' => $count( [ 'elementor_library', 'wp_block', 'wp_template', 'wp_template_part' ] ),
		];
	}

	/**
	 * Lance la remise à zéro par lots (pour rester sous les délais des hébergeurs).
	 *
	 * @return array{done: bool, deleted: int}
	 */
	/**
	 * @param int[] $keep Contenus à garder (le logo choisi dans l'assistant, par exemple).
	 */
	public static function run( int $batch = 150, array $keep = [] ): array {
		$kit_id  = (int) get_option( 'elementor_active_kit' );
		$deleted = 0;
		// Pages de WooCommerce (boutique, panier, commande, compte) : jamais supprimées, l'assistant les
		// remet en forme sur place (pas de doublon « panier-2 », réglages de WooCommerce intacts). La page
		// des CGV, elle, est une page Tabula recréée par l'assistant.
		foreach ( [ 'woocommerce_shop_page_id', 'woocommerce_cart_page_id', 'woocommerce_checkout_page_id', 'woocommerce_myaccount_page_id' ] as $opt ) {
			$keep[] = (int) get_option( $opt );
		}
		$exclude = array_values( array_filter( array_map( 'absint', array_merge( [ $kit_id ], $keep ) ) ) );

		$ids = get_posts( [
			'post_type'        => self::post_types(),
			'post_status'      => 'any',
			'numberposts'      => $batch,
			'fields'           => 'ids',
			'exclude'          => $exclude,
			'suppress_filters' => true,
		] );
		// Les brouillons automatiques et la corbeille ne remontent pas avec « any ».
		$extra = get_posts( [
			'post_type'        => self::post_types(),
			'post_status'      => [ 'trash', 'auto-draft', 'inherit' ],
			'numberposts'      => $batch,
			'fields'           => 'ids',
			'exclude'          => $exclude,
			'suppress_filters' => true,
		] );
		$ids = array_unique( array_merge( $ids, $extra ) );

		foreach ( $ids as $id ) {
			if ( 'attachment' === get_post_type( $id ) ) {
				wp_delete_attachment( $id, true );
			} else {
				// Ne jamais supprimer le kit Elementor actif (il porte les variables et classes globales).
				if ( 'elementor_library' === get_post_type( $id ) && 'kit' === get_post_meta( $id, '_elementor_template_type', true ) ) {
					continue;
				}
				wp_delete_post( $id, true );
			}
			$deleted++;
		}

		if ( count( $ids ) >= $batch ) {
			return [ 'done' => false, 'deleted' => $deleted ];
		}

		self::finish();
		return [ 'done' => true, 'deleted' => $deleted ];
	}

	/** Derniers nettoyages une fois les contenus supprimés. */
	private static function finish(): void {
		// Commentaires.
		$comments = get_comments( [ 'fields' => 'ids', 'number' => 0, 'status' => 'all' ] );
		foreach ( $comments as $cid ) {
			wp_delete_comment( $cid, true );
		}

		// Menus et termes (la catégorie par défaut est conservée).
		foreach ( wp_get_nav_menus() as $menu ) {
			wp_delete_nav_menu( $menu->term_id );
		}
		$default_cat = (int) get_option( 'default_category' );
		foreach ( [ 'category', 'post_tag' ] as $tax ) {
			$terms = get_terms( [ 'taxonomy' => $tax, 'hide_empty' => false, 'fields' => 'ids' ] );
			foreach ( is_array( $terms ) ? $terms : [] as $term_id ) {
				if ( 'category' === $tax && (int) $term_id === $default_cat ) {
					continue;
				}
				wp_delete_term( $term_id, $tax );
			}
		}

		// Widgets.
		$sidebars = [ 'wp_inactive_widgets' => [] ];
		foreach ( array_keys( (array) get_option( 'sidebars_widgets', [] ) ) as $sidebar ) {
			if ( 'array_version' !== $sidebar ) {
				$sidebars[ $sidebar ] = [];
			}
		}
		$sidebars['array_version'] = 3;
		update_option( 'sidebars_widgets', $sidebars );
		update_option( 'widget_block', [ '_multiwidget' => 1 ] );

		// Réglages du thème et d'Astra.
		remove_theme_mods();
		delete_option( 'astra-settings' );
		delete_option( 'astra-color-palettes' );

		// Lecture : retour aux derniers articles le temps de recréer les pages.
		update_option( 'show_on_front', 'posts' );
		update_option( 'page_on_front', 0 );
		update_option( 'page_for_posts', 0 );
		update_option( 'wp_page_for_privacy_policy', 0 );

		// Classes et variables Elementor qui ne viennent pas de Tabula.
		if ( Tabula_Design_System::is_available() ) {
			$ours = Tabula_Design_System::template_labels();
			$del  = [];
			foreach ( Tabula_Design_System::classes() as $label => $id ) {
				if ( ! in_array( $label, $ours, true ) ) {
					$del[] = $id;
				}
			}
			if ( $del ) {
				$keep = array_values( array_diff( Tabula_Design_System::classes_order(), $del ) );
				Tabula_Design_System::rest( 'PUT', '/elementor/v1/global-classes', [
					'context' => 'frontend',
					'items'   => (object) [],
					'order'   => $keep,
					'changes' => [ 'added' => [], 'deleted' => $del, 'modified' => [], 'order' => true ],
				] );
			}
			$keep_vars = array_merge( array_keys( Tabula_Presets::color_roles() ), array_keys( Tabula_Presets::font_roles() ) );
			$ops       = [];
			foreach ( Tabula_Design_System::variables() as $label => $v ) {
				if ( ! in_array( $label, $keep_vars, true ) ) {
					$ops[] = [ 'type' => 'delete', 'id' => $v['id'] ];
				}
			}
			if ( $ops ) {
				Tabula_Design_System::rest( 'POST', '/elementor/v1/variables/batch', [ 'watermark' => Tabula_Design_System::watermark(), 'operations' => $ops ] );
			}
		}

		// Mémoire de Tabula (les pages et médias n'existent plus).
		delete_option( Tabula_Pages::OPTION );
		delete_option( Tabula_Media::OPTION );

		flush_rewrite_rules();
		Tabula_Design_System::clear_cache();
	}
}
