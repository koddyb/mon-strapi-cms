<?php
/**
 * Blog : page « Blog » construite avec Elementor (grille d'articles) et trois articles d'exemple.
 *
 * Les articles s'écrivent dans l'éditeur de blocs de WordPress. La grille d'articles et la
 * page de chaque article suivent la charte (couleurs, polices, arrondis) grâce aux réglages
 * natifs d'Astra que Tabula renseigne.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Blog {

	const SAMPLE_META = '_tabula_sample';

	/**
	 * Crée (ou reprend) la page Blog, construite avec Elementor : titre de page, grille de tous
	 * les articles (filtres par catégorie, bouton « Voir plus ») et appel à l'action.
	 *
	 * @param bool $animations Animations d'apparition des sections.
	 * @return int ID de la page (0 en cas d'échec).
	 */
	public static function create_page( bool $animations = true ): int {
		$map = Tabula_Pages::map();
		$old = (int) ( $map['blog'] ?? 0 );
		if ( $old && get_post( $old ) ) {
			wp_trash_post( $old );
		}
		$existing = get_page_by_path( Tabula_Pages::slugs()['blog'] );
		if ( $existing ) {
			wp_update_post( [ 'ID' => $existing->ID, 'post_name' => $existing->post_name . '-ancienne' ] );
		}
		$id = isset( Tabula_Library::pages()['blog-base'] )
			? Tabula_Pages::create( 'blog-base', [ 'title' => __( 'Blog', 'tabula' ), 'type' => 'blog', 'slug' => Tabula_Pages::slugs()['blog'], 'anim' => $animations ] )
			: new WP_Error( 'tabula_blog', 'blog-base' );
		if ( is_wp_error( $id ) ) {
			return 0;
		}
		// La liste des articles est dans la page (widget « Grille d'articles ») : WordPress n'a
		// plus de page des articles à lui (sinon il remplacerait le contenu de la page).
		if ( in_array( (int) get_option( 'page_for_posts' ), [ $old, (int) $id ], true ) ) {
			update_option( 'page_for_posts', 0 );
		}
		return (int) $id;
	}

	/**
	 * Trois articles d'exemple (textes et image à remplacer), uniquement si le site n'a aucun article.
	 *
	 * @return int Nombre d'articles créés.
	 */
	public static function sample_posts(): int {
		$existing = get_posts( [
			'post_type'   => 'post',
			'post_status' => [ 'publish', 'draft', 'future', 'pending', 'private' ],
			'numberposts' => 1,
			'fields'      => 'ids',
		] );
		if ( $existing ) {
			return 0;
		}

		$advice = self::category( __( 'Conseils', 'tabula' ) );
		$news   = self::category( __( 'Actualités', 'tabula' ) );
		$image  = Tabula_Media::attachment( 'img', 'placeholder' );
		$posts  = [
			[ __( 'Titre de votre premier article : une promesse claire', 'tabula' ), $advice, 3 ],
			[ __( 'Titre de votre deuxième article : répondez à une question fréquente', 'tabula' ), $advice, 10 ],
			[ __( 'Titre de votre troisième article : une actualité de votre entreprise', 'tabula' ), $news, 17 ],
		];

		$n = 0;
		foreach ( $posts as [ $title, $cat, $days ] ) {
			$date = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
			$id   = wp_insert_post( [
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'post_title'     => $title,
				'post_excerpt'   => __( 'Une ou deux phrases qui résument l’article et donnent envie de le lire.', 'tabula' ),
				'post_content'   => self::sample_content(),
				'post_category'  => array_filter( [ $cat ] ),
				'post_date_gmt'  => $date,
				'post_date'      => get_date_from_gmt( $date ),
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			], true );
			if ( is_wp_error( $id ) ) {
				continue;
			}
			if ( $image ) {
				set_post_thumbnail( $id, $image );
			}
			update_post_meta( $id, self::SAMPLE_META, 1 );
			$n++;
		}
		return $n;
	}

	/** Catégorie (créée si besoin). */
	private static function category( string $name ): int {
		$term = term_exists( $name, 'category' );
		if ( ! $term ) {
			$term = wp_insert_term( $name, 'category' );
		}
		return is_wp_error( $term ) ? 0 : (int) ( is_array( $term ) ? $term['term_id'] : $term );
	}

	/** Contenu d'exemple en blocs : il montre la mise en forme et indique quoi écrire. */
	private static function sample_content(): string {
		$p  = fn( string $t ) => "<!-- wp:paragraph -->\n<p>" . esc_html( $t ) . "</p>\n<!-- /wp:paragraph -->\n\n";
		$h2 = fn( string $t ) => "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( $t ) . "</h2>\n<!-- /wp:heading -->\n\n";
		$li = fn( string $t ) => "<!-- wp:list-item -->\n<li>" . esc_html( $t ) . "</li>\n<!-- /wp:list-item -->\n";

		return $p( __( 'Ajoutez ici l’introduction de votre article : en deux ou trois phrases, dites à qui il s’adresse et ce que le lecteur va apprendre.', 'tabula' ) )
			. $h2( __( 'Un intertitre clair pour la première partie', 'tabula' ) )
			. $p( __( 'Développez votre premier point avec des phrases courtes et des exemples concrets. Un article utile répond à une question que vos clients se posent vraiment.', 'tabula' ) )
			. "<!-- wp:list -->\n<ul class=\"wp-block-list\">"
			. $li( __( 'Un premier conseil pratique', 'tabula' ) )
			. $li( __( 'Un deuxième conseil pratique', 'tabula' ) )
			. $li( __( 'Un troisième conseil pratique', 'tabula' ) )
			. "</ul>\n<!-- /wp:list -->\n\n"
			. $h2( __( 'Une deuxième partie', 'tabula' ) )
			. "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\">" . $p( __( 'Ajoutez ici une citation, un chiffre marquant ou l’avis d’un client.', 'tabula' ) ) . "</blockquote>\n<!-- /wp:quote -->\n\n"
			. $p( __( 'Terminez par ce que le lecteur doit retenir, puis invitez-le à vous contacter s’il a besoin d’aide.', 'tabula' ) );
	}
}
