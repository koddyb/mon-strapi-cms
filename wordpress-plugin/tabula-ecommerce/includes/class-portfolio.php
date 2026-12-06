<?php
/**
 * Projets : un portfolio géré comme le blog (menu « Projets » dans l'administration).
 *
 * Chaque projet a un titre, une image à la une, un résumé (extrait), une ou plusieurs
 * catégories et un contenu libre (éditeur de blocs, ou Elementor si on le souhaite). Les
 * projets s'affichent dans les sections « Grille de projets » (widget Elementor de Tabula)
 * et chacun a sa propre page, mise en forme par Astra, suivie de deux autres projets.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Portfolio {

	const TYPE        = 'tb_projet';
	const TAX         = 'tb_projet_cat';
	const SAMPLE_META = '_tabula_sample';
	const REWRITE     = 'tabula_rewrite_version';

	public static function init(): void {
		add_action( 'init', [ __CLASS__, 'register' ], 5 );
		add_action( 'init', [ __CLASS__, 'maybe_flush' ], 99 );
		add_filter( 'astra_get_option_array', [ __CLASS__, 'astra_defaults' ], 10, 3 );
	}

	public static function register(): void {
		register_post_type( self::TYPE, [
			'labels'        => [
				'name'                  => __( 'Projets', 'tabula' ),
				'singular_name'         => __( 'Projet', 'tabula' ),
				'menu_name'             => __( 'Projets', 'tabula' ),
				'all_items'             => __( 'Tous les projets', 'tabula' ),
				'add_new'               => __( 'Ajouter un projet', 'tabula' ),
				'add_new_item'          => __( 'Ajouter un projet', 'tabula' ),
				'edit_item'             => __( 'Modifier le projet', 'tabula' ),
				'new_item'              => __( 'Nouveau projet', 'tabula' ),
				'view_item'             => __( 'Voir le projet', 'tabula' ),
				'search_items'          => __( 'Rechercher un projet', 'tabula' ),
				'not_found'             => __( 'Aucun projet', 'tabula' ),
				'not_found_in_trash'    => __( 'Aucun projet dans la corbeille', 'tabula' ),
				'featured_image'        => __( 'Image du projet', 'tabula' ),
				'set_featured_image'    => __( 'Choisir l’image du projet', 'tabula' ),
				'remove_featured_image' => __( 'Retirer l’image du projet', 'tabula' ),
				'use_featured_image'    => __( 'Utiliser comme image du projet', 'tabula' ),
				'item_published'        => __( 'Projet publié.', 'tabula' ),
				'item_updated'          => __( 'Projet mis à jour.', 'tabula' ),
			],
			'public'        => true,
			'has_archive'   => false, // La liste des projets est la page Réalisations (section Grille de projets).
			'rewrite'       => [ 'slug' => 'projet', 'with_front' => false ],
			'menu_position' => 6,
			'menu_icon'     => 'dashicons-portfolio',
			'show_in_rest'  => true,
			'supports'      => [ 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'revisions' ],
			'template'      => [
				[ 'core/paragraph', [ 'placeholder' => __( 'Présentez le projet : le client, son besoin et ce que vous avez réalisé.', 'tabula' ) ] ],
			],
		] );

		register_taxonomy( self::TAX, self::TYPE, [
			'labels'            => [
				'name'          => __( 'Catégories de projets', 'tabula' ),
				'singular_name' => __( 'Catégorie de projet', 'tabula' ),
				'menu_name'     => __( 'Catégories', 'tabula' ),
				'all_items'     => __( 'Toutes les catégories', 'tabula' ),
				'add_new_item'  => __( 'Ajouter une catégorie', 'tabula' ),
				'edit_item'     => __( 'Modifier la catégorie', 'tabula' ),
				'search_items'  => __( 'Rechercher une catégorie', 'tabula' ),
				'not_found'     => __( 'Aucune catégorie', 'tabula' ),
			],
			'hierarchical'       => true,
			'public'             => true,
			'publicly_queryable' => false, // Les catégories servent aux filtres des grilles, pas à des pages.
			'show_admin_column'  => true,
			'show_in_rest'       => true,
			'rewrite'            => false,
		] );
	}

	/** Adresses des projets prises en compte après l'installation ou une mise à jour de Tabula. */
	public static function maybe_flush(): void {
		if ( get_option( self::REWRITE ) !== TABULA_VERSION ) {
			flush_rewrite_rules( false );
			update_option( self::REWRITE, TABULA_VERSION, false );
		}
	}

	/**
	 * Page d'un projet (Astra) : même mise en forme que les articles du blog — titre, image au
	 * format 16:9, colonne de lecture — tant que rien n'a été réglé dans le personnalisateur.
	 */
	public static function astra_defaults( $options, $option, $default ) {
		if ( ! is_array( $options ) || false === strpos( (string) $option, self::TYPE ) ) {
			return $options;
		}
		static $saved = null;
		if ( null === $saved ) {
			$saved = (array) get_option( 'astra-settings', [] );
		}
		$type = self::TYPE;
		$map  = [
			"single-{$type}-sidebar-layout"                                       => 'no-sidebar',
			"single-{$type}-ast-content-layout"                                   => 'narrow-width-container',
			"ast-dynamic-single-{$type}-structure"                                => [ "ast-dynamic-single-{$type}-title", "ast-dynamic-single-{$type}-image" ],
			"ast-dynamic-single-{$type}-article-featured-image-position-layout-1" => 'none',
			"ast-dynamic-single-{$type}-article-featured-image-ratio-type"        => 'predefined',
			"ast-dynamic-single-{$type}-article-featured-image-ratio-pre-scale"   => '16/9',
		];
		if ( isset( $map[ $option ] ) && ! isset( $saved[ $option ] ) ) {
			$options[ $option ] = $map[ $option ];
		}
		return $options;
	}

	/**
	 * Six projets d'exemple (textes et images à remplacer), uniquement s'il n'y a aucun projet.
	 *
	 * @return int Nombre de projets créés.
	 */
	public static function sample_projects(): int {
		self::register();
		$existing = get_posts( [ 'post_type' => self::TYPE, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ] );
		if ( $existing ) {
			return 0;
		}
		$pro   = self::term( __( 'Professionnels', 'tabula' ) );
		$part  = self::term( __( 'Particuliers', 'tabula' ) );
		$image = Tabula_Media::attachment( 'img', 'placeholder' );
		$items = [
			[ __( 'Titre de votre premier projet', 'tabula' ), $part, 4 ],
			[ __( 'Titre de votre deuxième projet', 'tabula' ), $pro, 12 ],
			[ __( 'Titre de votre troisième projet', 'tabula' ), $part, 21 ],
			[ __( 'Titre de votre quatrième projet', 'tabula' ), $pro, 33 ],
			[ __( 'Titre de votre cinquième projet', 'tabula' ), $part, 47 ],
			[ __( 'Titre de votre sixième projet', 'tabula' ), $pro, 60 ],
		];
		$n = 0;
		foreach ( $items as $i => [ $title, $term, $days ] ) {
			$date = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
			$id   = wp_insert_post( [
				'post_type'     => self::TYPE,
				'post_status'   => 'publish',
				'post_title'    => $title,
				'post_excerpt'  => __( 'Résumez le projet en une phrase : pour qui, et le résultat obtenu.', 'tabula' ),
				'post_content'  => self::sample_content( $image ),
				'post_date_gmt' => $date,
				'post_date'     => get_date_from_gmt( $date ),
				'menu_order'    => $i,
			], true );
			if ( is_wp_error( $id ) ) {
				continue;
			}
			if ( $term ) {
				wp_set_object_terms( $id, [ $term ], self::TAX );
			}
			if ( $image ) {
				set_post_thumbnail( $id, $image );
			}
			update_post_meta( $id, self::SAMPLE_META, 1 );
			$n++;
		}
		return $n;
	}

	private static function term( string $name ): int {
		$term = term_exists( $name, self::TAX );
		if ( ! $term ) {
			$term = wp_insert_term( $name, self::TAX );
		}
		return is_wp_error( $term ) ? 0 : (int) ( is_array( $term ) ? $term['term_id'] : $term );
	}

	/** Contenu d'exemple en blocs : le besoin, la réponse, le résultat. */
	private static function sample_content( int $image ): string {
		$p   = fn( string $t ) => "<!-- wp:paragraph -->\n<p>" . esc_html( $t ) . "</p>\n<!-- /wp:paragraph -->\n\n";
		$h2  = fn( string $t ) => "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( $t ) . "</h2>\n<!-- /wp:heading -->\n\n";
		$img = '';
		if ( $image ) {
			$url = (string) wp_get_attachment_image_url( $image, 'large' );
			$img = '<!-- wp:image {"id":' . $image . ',"sizeSlug":"large","linkDestination":"none"} -->' . "\n"
				. '<figure class="wp-block-image size-large"><img src="' . esc_url( $url ) . '" alt="' . esc_attr__( 'Image à remplacer', 'tabula' ) . '" class="wp-image-' . $image . '"/></figure>' . "\n<!-- /wp:image -->\n\n";
		}
		return $p( __( 'Présentez le projet en deux ou trois phrases : le client, son activité, et ce qu’il attendait de vous.', 'tabula' ) )
			. $h2( __( 'Le besoin', 'tabula' ) )
			. $p( __( 'Décrivez la situation de départ et la difficulté à résoudre. Un détail concret aide vos visiteurs à s’y reconnaître.', 'tabula' ) )
			. $img
			. $h2( __( 'Notre réponse', 'tabula' ) )
			. $p( __( 'Expliquez ce que vous avez proposé et comment vous avez travaillé : les étapes, les choix, les délais.', 'tabula' ) )
			. $h2( __( 'Le résultat', 'tabula' ) )
			. $p( __( 'Terminez par le résultat obtenu, chiffré si possible, et ajoutez si vous le pouvez une phrase du client.', 'tabula' ) );
	}
}
