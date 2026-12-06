<?php
/**
 * Produits d'exemple : de quoi voir la boutique remplie dès la création (textes à remplacer,
 * images de remplacement), rangés dans des catégories adaptées au type de boutique.
 * Supprimables en un clic (Tabula › Produits).
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Shop_Samples {

	const META = '_tabula_sample';

	/** Catégories et attribut de variation par type de boutique. */
	public static function catalog( string $kind ): array {
		$sets = [
			'velos'     => [ [ __( 'Vélos électriques', 'tabula' ), __( 'Vélos urbains', 'tabula' ), __( 'VTT et gravel', 'tabula' ) ], __( 'Taille du cadre', 'tabula' ), [ 'S', 'M', 'L', 'XL' ] ],
			'mode'      => [ [ __( 'Vêtements', 'tabula' ), __( 'Accessoires', 'tabula' ), __( 'Chaussures', 'tabula' ) ], __( 'Taille', 'tabula' ), [ 'S', 'M', 'L', 'XL' ] ],
			'maison'    => [ [ __( 'Salon', 'tabula' ), __( 'Cuisine', 'tabula' ), __( 'Décoration', 'tabula' ) ], __( 'Couleur', 'tabula' ), [ __( 'Sable', 'tabula' ), __( 'Terracotta', 'tabula' ), __( 'Noir', 'tabula' ) ] ],
			'beaute'    => [ [ __( 'Soins du visage', 'tabula' ), __( 'Corps', 'tabula' ), __( 'Coffrets', 'tabula' ) ], __( 'Contenance', 'tabula' ), [ '30 ml', '50 ml', '100 ml' ] ],
			'epicerie'  => [ [ __( 'Épicerie salée', 'tabula' ), __( 'Épicerie sucrée', 'tabula' ), __( 'Boissons', 'tabula' ) ], __( 'Format', 'tabula' ), [ '250 g', '500 g', '1 kg' ] ],
			'artisanat' => [ [ __( 'Céramique', 'tabula' ), __( 'Bijoux', 'tabula' ), __( 'Papeterie', 'tabula' ) ], __( 'Couleur', 'tabula' ), [ __( 'Naturel', 'tabula' ), __( 'Bleu', 'tabula' ), __( 'Vert', 'tabula' ) ] ],
			'autre'     => [ [ __( 'Nouveautés', 'tabula' ), __( 'Best-sellers', 'tabula' ), __( 'Coffrets', 'tabula' ) ], __( 'Option', 'tabula' ), [ __( 'Option 1', 'tabula' ), __( 'Option 2', 'tabula' ), __( 'Option 3', 'tabula' ) ] ],
		];
		return $sets[ $kind ] ?? $sets['autre'];
	}

	/**
	 * Noms des 9 produits d'exemple, dans l'ordre des catégories ci-dessus (1re, 2e, 3e, 1re…) :
	 * des noms génériques du métier, à remplacer, plutôt que « Nom de votre premier produit ».
	 * Les 4e et 9e produits ont des variations (taille, couleur, contenance, format…).
	 */
	public static function names( string $kind ): array {
		$sets = [
			'velos'     => [ __( 'Vélo électrique urbain', 'tabula' ), __( 'Vélo de ville léger', 'tabula' ), __( 'VTT semi-rigide', 'tabula' ), __( 'Vélo gravel polyvalent', 'tabula' ), __( 'Casque de vélo urbain', 'tabula' ), __( 'Antivol en U renforcé', 'tabula' ), __( 'Vélo cargo électrique', 'tabula' ), __( 'Éclairage avant et arrière', 'tabula' ), __( 'Vélo de route endurance', 'tabula' ) ],
			'mode'      => [ __( 'T-shirt en coton bio', 'tabula' ), __( 'Sac cabas en toile', 'tabula' ), __( 'Baskets en cuir blanc', 'tabula' ), __( 'Chemise en lin', 'tabula' ), __( 'Bonnet en laine', 'tabula' ), __( 'Sandales en cuir', 'tabula' ), __( 'Pull col rond', 'tabula' ), __( 'Ceinture en cuir', 'tabula' ), __( 'Chaussons en laine', 'tabula' ) ],
			'maison'    => [ __( 'Coussin en lin lavé', 'tabula' ), __( 'Tasse en grès émaillé', 'tabula' ), __( 'Vase en céramique', 'tabula' ), __( 'Plaid en laine', 'tabula' ), __( 'Planche à découper en chêne', 'tabula' ), __( 'Bougie parfumée', 'tabula' ), __( 'Lampe à poser', 'tabula' ), __( 'Torchon en lin', 'tabula' ), __( 'Cadre photo en bois', 'tabula' ) ],
			'beaute'    => [ __( 'Sérum hydratant', 'tabula' ), __( 'Huile pour le corps', 'tabula' ), __( 'Coffret découverte', 'tabula' ), __( 'Crème de jour', 'tabula' ), __( 'Gommage doux', 'tabula' ), __( 'Coffret rituel du soir', 'tabula' ), __( 'Nettoyant moussant', 'tabula' ), __( 'Lait corps nourrissant', 'tabula' ), __( 'Coffret soin essentiel', 'tabula' ) ],
			'epicerie'  => [ __( 'Tapenade d’olives noires', 'tabula' ), __( 'Confiture de fraises', 'tabula' ), __( 'Thé vert au jasmin', 'tabula' ), __( 'Pâtes artisanales', 'tabula' ), __( 'Miel de fleurs', 'tabula' ), __( 'Jus de pomme pressé', 'tabula' ), __( 'Sel aux herbes', 'tabula' ), __( 'Biscuits sablés', 'tabula' ), __( 'Café en grains', 'tabula' ) ],
			'artisanat' => [ __( 'Bol en grès', 'tabula' ), __( 'Boucles d’oreilles dorées', 'tabula' ), __( 'Carnet relié main', 'tabula' ), __( 'Assiette plate', 'tabula' ), __( 'Bracelet perlé', 'tabula' ), __( 'Carte postale illustrée', 'tabula' ), __( 'Vase soliflore', 'tabula' ), __( 'Collier pendentif', 'tabula' ), __( 'Trousse en tissu', 'tabula' ) ],
			'autre'     => [ __( 'Produit signature', 'tabula' ), __( 'Best-seller de la maison', 'tabula' ), __( 'Coffret cadeau', 'tabula' ), __( 'Édition limitée', 'tabula' ), __( 'Kit de démarrage', 'tabula' ), __( 'Coffret découverte', 'tabula' ), __( 'Nouveauté de saison', 'tabula' ), __( 'Accessoire indispensable', 'tabula' ), __( 'Coffret premium', 'tabula' ) ],
		];
		return $sets[ $kind ] ?? $sets['autre'];
	}

	/**
	 * Boutiques créées avant ces noms : les produits d'exemple encore nommés « Nom de votre …
	 * produit » (jamais renommés par l'utilisateur) prennent le nom du métier (une seule fois).
	 */
	public static function rename_legacy(): void {
		if ( get_option( 'tabula_shop_samples_named' ) || ! Tabula_Shop::active() ) {
			return;
		}
		update_option( 'tabula_shop_samples_named', 1, false );
		$plan  = Tabula_Shop_Setup::sanitize_plan( (array) get_option( 'tabula_shop_plan', [] ) );
		$names = self::names( $plan['kind'] );
		$ids   = get_posts( [ 'post_type' => 'product', 'post_status' => 'any', 'numberposts' => 20, 'fields' => 'ids', 'meta_key' => self::META ] ); // phpcs:ignore WordPress.DB.SlowDBQuery
		foreach ( $ids as $id ) {
			$p = wc_get_product( $id );
			$i = $p ? (int) $p->get_menu_order() : -1;
			if ( $p && isset( $names[ $i ] ) && preg_match( '/^Nom de votre \S+ produit$/u', $p->get_name() ) ) {
				$p->set_name( $names[ $i ] );
				$p->save();
			}
		}
		wc_delete_product_transients();
	}

	public static function has_samples(): bool {
		return (bool) get_posts( [ 'post_type' => 'product', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => self::META ] ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	/**
	 * Images disparues (médiathèque vidée par « Remettre WordPress à zéro », fichier supprimé) : les
	 * produits d'exemple reprennent les images de remplacement, les autres n'affichent plus une image
	 * cassée (WooCommerce montre alors son image par défaut).
	 */
	public static function repair_images(): int {
		if ( ! Tabula_Shop::active() ) {
			return 0;
		}
		$ok    = fn( $id ) => $id && 'attachment' === get_post_type( (int) $id );
		$ph    = fn( string $key ) => Tabula_Media::attachment( 'img', $key );
		$fixed = 0;
		$ids   = get_posts( [ 'post_type' => [ 'product', 'product_variation' ], 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ] );
		foreach ( $ids as $pid ) {
			$thumb = (int) get_post_meta( $pid, '_thumbnail_id', true );
			$gal   = array_values( array_filter( array_map( 'intval', explode( ',', (string) get_post_meta( $pid, '_product_image_gallery', true ) ) ) ) );
			$good  = array_values( array_filter( $gal, $ok ) );
			$bad   = $thumb && ! $ok( $thumb );
			if ( ! $bad && count( $good ) === count( $gal ) ) {
				continue;
			}
			$sample = 'product' === get_post_type( $pid ) && get_post_meta( $pid, self::META, true );
			if ( $bad ) {
				if ( $sample ) {
					update_post_meta( $pid, '_thumbnail_id', $ph( 'placeholder' ) );
				} else {
					delete_post_meta( $pid, '_thumbnail_id' );
				}
			}
			if ( count( $good ) !== count( $gal ) ) {
				if ( $sample && ! $good ) {
					$good = array_values( array_filter( [ $ph( 'placeholder-bg' ), $ph( 'placeholder-portrait' ) ] ) );
				}
				update_post_meta( $pid, '_product_image_gallery', implode( ',', $good ) );
			}
			++$fixed;
		}
		foreach ( (array) get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false, 'fields' => 'ids' ] ) as $tid ) {
			$t = (int) get_term_meta( (int) $tid, 'thumbnail_id', true );
			if ( $t && ! $ok( $t ) ) {
				update_term_meta( (int) $tid, 'thumbnail_id', $ph( 'placeholder' ) );
				++$fixed;
			}
		}
		if ( $fixed ) {
			wc_delete_product_transients();
		}
		return $fixed;
	}

	/** Boutiques déjà concernées : réparées une fois après la mise à jour de Tabula. */
	public static function maybe_repair(): void {
		if ( TABULA_VERSION !== get_option( 'tabula_shop_img_repair' ) && get_option( Tabula_Setup::OPTION_DONE ) ) {
			update_option( 'tabula_shop_img_repair', TABULA_VERSION, false );
			self::repair_images();
		}
	}

	/** Crée 9 produits d'exemple (une seule fois). */
	public static function create( string $kind ): int {
		if ( ! Tabula_Shop::active() ) {
			return 0;
		}
		self::repair_images(); // Assistant relancé après « Remettre à zéro » : exemples gardés, images refaites.
		if ( self::has_samples() ) {
			return 0;
		}
		[ $cats, $attr_name, $options ] = self::catalog( $kind );
		$image = Tabula_Media::attachment( 'img', 'placeholder' );
		$terms = [];
		foreach ( $cats as $i => $name ) {
			$t = term_exists( $name, 'product_cat' );
			if ( ! $t ) {
				$t = wp_insert_term( $name, 'product_cat', [ 'description' => __( 'Présentez cette catégorie en une phrase : ce qu’on y trouve et pour qui.', 'tabula' ) ] );
			}
			if ( ! is_wp_error( $t ) ) {
				$terms[ $i ] = (int) $t['term_id'];
				update_term_meta( $terms[ $i ], 'order', $i );
				if ( $image ) {
					update_term_meta( $terms[ $i ], 'thumbnail_id', $image );
				}
			}
		}
		$names = self::names( $kind );
		// [ prix, prix promo, catégorie, mis en avant, variable ]
		$items = 'velos' === $kind
			? [ [ 1499, 0, 0, true, false ], [ 699, 0, 1, true, false ], [ 999, 0, 2, true, false ], [ 1299, 0, 2, true, true ], [ 79, 0, 1, false, false ], [ 49, 0, 2, false, false ], [ 2399, 0, 0, true, false ], [ 39, 0, 1, false, false ], [ 1799, 0, 2, true, true ] ]
			: [ [ 39, 0, 0, true, false ], [ 59, 45, 1, true, false ], [ 24, 0, 2, false, false ], [ 79, 0, 0, true, true ], [ 32, 0, 1, false, false ], [ 49, 39, 2, false, false ], [ 89, 0, 0, false, false ], [ 19, 0, 1, false, false ], [ 65, 0, 2, true, true ] ];
		$n = 0;
		$cur = get_woocommerce_currency(); // Prix d'exemple dans l'ordre de grandeur de la devise (39 € → 390 DH).
		foreach ( $items as $i => [ $price, $sale, $cat, $featured, $variable ] ) {
			$price = Tabula_Shop_Setup::scale( (float) $price, $cur );
			$sale  = $sale ? Tabula_Shop_Setup::scale( (float) $sale, $cur ) : 0;
			$p = $variable ? new WC_Product_Variable() : new WC_Product_Simple();
			$p->set_name( $names[ $i ] );
			$p->set_status( 'publish' );
			// Une phrase puis trois points forts (affichés en coches sur la fiche produit).
			$p->set_short_description( 'velos' === $kind
				? '<p>' . __( 'Présentez le vélo ou l’accessoire et indiquez à qui il convient.', 'tabula' ) . '</p><ul><li>' . __( 'Précisez les usages et caractéristiques utiles', 'tabula' ) . '</li><li>' . __( 'Ajoutez les tailles et options disponibles', 'tabula' ) . '</li><li>' . __( 'Indiquez vos conditions de garantie et de service', 'tabula' ) . '</li></ul>'
				: '<p>' . __( 'Décrivez le produit en une ou deux phrases : ce qu’il est, ce qu’il apporte, pourquoi on va l’aimer.', 'tabula' ) . '</p><ul><li>' . __( 'Premier point fort du produit', 'tabula' ) . '</li><li>' . __( 'Deuxième point fort, concret', 'tabula' ) . '</li><li>' . __( 'Fabriqué avec soin, garanti 2 ans', 'tabula' ) . '</li></ul>' );
			$p->set_description( 'velos' === $kind
				? '<p>' . __( 'Complétez la fiche avec les informations vérifiées du produit : taille du cadre, composants, poids, autonomie si le vélo est électrique, conseils d’entretien et conditions de garantie.', 'tabula' ) . '</p>'
				: '<p>' . __( 'Racontez le produit en détail : sa fabrication, ses matières, ses dimensions et ses conseils d’utilisation. Les clients lisent cette partie avant d’acheter : soyez précis et concret.', 'tabula' ) . '</p>' );
			$p->set_featured( $featured );
			$p->set_menu_order( $i );
			if ( isset( $terms[ $cat ] ) ) {
				$p->set_category_ids( [ $terms[ $cat ] ] );
			}
			if ( $image ) {
				$p->set_image_id( $image );
				// Trois images différentes : la galerie et ses vignettes se voient dès la création.
				$p->set_gallery_image_ids( array_values( array_filter( [ Tabula_Media::attachment( 'img', 'placeholder-bg' ), Tabula_Media::attachment( 'img', 'placeholder-portrait' ) ] ) ) );
			}
			$p->set_sku( 'EX-' . str_pad( (string) ( $i + 1 ), 3, '0', STR_PAD_LEFT ) );
			if ( $variable ) {
				// Option en attribut global (Produits › Attributs) : le filtre du catalogue fonctionne.
				$g = Tabula_Shop_API::global_option( $attr_name, $options );
				$a = new WC_Product_Attribute();
				if ( $g ) {
					$a->set_id( $g['id'] );
					$a->set_name( $g['tax'] );
					$a->set_options( $g['terms'] );
				} else {
					$a->set_name( $attr_name );
					$a->set_options( $options );
				}
				$a->set_visible( true );
				$a->set_variation( true );
				$p->set_attributes( [ $a ] );
				$id = $p->save();
				foreach ( $options as $opt ) {
					$v = new WC_Product_Variation();
					$v->set_parent_id( $id );
					$v->set_attributes( $g ? [ $g['tax'] => $g['slugs'][ $opt ] ] : [ sanitize_title( $attr_name ) => $opt ] );
					$v->set_regular_price( (string) $price );
					$v->set_status( 'publish' );
					$v->save();
				}
				WC_Product_Variable::sync( $id );
			} else {
				$p->set_regular_price( (string) $price );
				if ( $sale ) {
					$p->set_sale_price( (string) $sale );
				}
				$p->set_manage_stock( false );
				$p->set_stock_status( 'instock' );
				$id = $p->save();
			}
			if ( $id ) {
				update_post_meta( $id, self::META, 1 );
				$n++;
			}
		}
		wc_delete_product_transients();
		return $n;
	}

	/** Supprime les produits d'exemple (et leurs catégories devenues vides). */
	public static function delete(): int {
		$ids = get_posts( [ 'post_type' => 'product', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => self::META ] ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$n    = 0;
		$gone = [];
		foreach ( $ids as $id ) {
			$p = wc_get_product( $id );
			if ( $p ) {
				$gone[ (string) get_permalink( $id ) ] = '';
				foreach ( $p->get_children() as $child ) {
					wp_delete_post( $child, true );
				}
				$p->delete( true );
				$n++;
			}
		}
		wc_delete_product_transients();
		// Boutons qui menaient à un produit supprimé (« Voir le produit ») : vers la boutique.
		Tabula_Pages::replace_urls( array_map( fn() => Tabula_Pages::url_for( 'boutique' ), $gone ) );
		return $n;
	}
}
