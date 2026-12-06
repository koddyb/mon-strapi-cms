<?php
/**
 * Rendu des produits : cartes, grilles, carrousels, catégories et produit vedette.
 *
 * Trois widgets Elementor (catégorie « Tabula ») : « Produits », « Catégories de produits »,
 * « Produit vedette ». Le même rendu existe en shortcode :
 * [tabula_produits nombre="8" source="recents|promo|vedettes|ventes|categorie|choix" categorie="" colonnes="4" filtres="oui" plus="oui" carrousel="non"]
 * [tabula_categories nombre="6" colonnes="3"] [tabula_produit id="12"]
 * Les filtres, le tri et « Voir plus » rechargent les cartes sur place (route REST tabula/v1/products).
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Shop_Render {

	const SOURCES = [ 'recent', 'sale', 'featured', 'best', 'category', 'ids', 'auto', 'rated' ];
	const RATIOS  = [ '1/1', '4/5', '3/4', '4/3' ];

	public static function init(): void {
		add_action( 'elementor/widgets/register', [ __CLASS__, 'widgets' ] );
		add_action( 'rest_api_init', [ __CLASS__, 'routes' ] );
		add_shortcode( 'tabula_produits', [ __CLASS__, 'sc_products' ] );
		add_shortcode( 'tabula_categories', [ __CLASS__, 'sc_categories' ] );
		add_shortcode( 'tabula_produit', [ __CLASS__, 'sc_product' ] );
	}

	public static function widgets( $manager ): void {
		require_once TABULA_DIR . 'includes/widgets/class-shop-widgets.php';
		$manager->register( new Tabula_Widget_Products() );
		$manager->register( new Tabula_Widget_Product_Cats() );
		$manager->register( new Tabula_Widget_Product() );
	}

	public static function routes(): void {
		register_rest_route( Tabula_REST::NS, '/products', [
			'methods'             => 'GET',
			'callback'            => [ __CLASS__, 'rest' ],
			'permission_callback' => '__return_true',
		] );
	}

	public static function rest( WP_REST_Request $r ): WP_REST_Response {
		$o    = self::clean( (array) $r->get_params() );
		$page = max( 1, (int) $r->get_param( 'page' ) );
		[ $ids, $pages ] = self::query( $o, $page );
		$html = '';
		foreach ( $ids as $id ) {
			$p = wc_get_product( $id );
			if ( $p ) {
				$html .= self::card( $p, $o );
			}
		}
		if ( ! $ids ) {
			$html = '<p class="tb-pgrid-none">' . esc_html__( 'Aucun produit pour le moment dans cette sélection.', 'tabula' ) . '</p>';
		}
		return rest_ensure_response( [ 'html' => $html, 'more' => $page < $pages ] );
	}

	/** Réglages autorisés (widget, shortcode, REST). */
	public static function clean( array $o ): array {
		$bool  = fn( $v ) => in_array( $v, [ true, 1, '1', 'true', 'yes', 'oui' ], true );
		$card  = Tabula_Shop::settings()['card'];
		$ids   = array_values( array_filter( array_map( 'absint', is_array( $o['ids'] ?? '' ) ? $o['ids'] : explode( ',', (string) ( $o['ids'] ?? '' ) ) ) ) );
		$order = $o['orderby'] ?? '';
		return [
			'source'   => in_array( $o['source'] ?? '', self::SOURCES, true ) ? $o['source'] : 'recent',
			'count'    => max( 1, min( 48, (int) ( $o['count'] ?? 8 ) ) ),
			'category' => sanitize_title( (string) ( $o['category'] ?? '' ) ),
			'ids'      => $ids,
			'orderby'  => in_array( $order, [ 'date', 'price', 'price-desc', 'popularity', 'rating', 'menu', 'rand' ], true ) ? $order : '',
			'ratio'    => in_array( $o['ratio'] ?? '', self::RATIOS, true ) ? $o['ratio'] : $card['ratio'],
			'style'    => in_array( $o['style'] ?? '', [ 'card', 'simple', 'overlay', 'row' ], true ) ? $o['style'] : 'simple',
			'show_cat' => isset( $o['show_cat'] ) ? $bool( $o['show_cat'] ) : $card['cat'],
			'rating'   => isset( $o['rating'] ) ? $bool( $o['rating'] ) : $card['rating'],
			'quick'    => isset( $o['quick'] ) ? $bool( $o['quick'] ) : $card['quick'],
			'hover'    => isset( $o['hover'] ) ? $bool( $o['hover'] ) : $card['hover'],
			'exclude'  => absint( $o['exclude'] ?? 0 ),
		];
	}

	/** Produits d'une page de la grille : [ IDs, nombre de pages ]. */
	public static function query( array $o, int $page = 1 ): array {
		$args = [
			'status'     => 'publish',
			'visibility' => 'catalog',
			'limit'      => $o['count'],
			'page'       => $page,
			'paginate'   => true,
			'return'     => 'ids',
		];
		$source = $o['source'];
		if ( 'auto' === $source ) {
			$term = is_product_taxonomy() ? get_queried_object() : null;
			if ( $term instanceof WP_Term && 'product_cat' === $term->taxonomy && ! $o['category'] ) {
				$o['category'] = $term->slug;
			}
			$source = $o['category'] ? 'category' : 'recent';
		}
		switch ( $source ) {
			case 'sale':
				$args['include'] = array_merge( [ 0 ], wc_get_product_ids_on_sale() );
				break;
			case 'featured':
				$args['featured'] = true;
				break;
			case 'best':
				// Tous les produits, les plus vendus d'abord (une boutique qui démarre affiche quand même une rangée complète).
				$args['orderby'] = 'popularity';
				break;
			case 'rated':
				$args['orderby'] = 'rating';
				break;
			case 'ids':
				$args['include'] = $o['ids'] ?: [ 0 ];
				$args['orderby'] = 'include';
				break;
		}
		if ( $o['category'] && 'ids' !== $source ) {
			$args['category'] = [ $o['category'] ];
		}
		$orders = [
			'date'       => [ 'date', 'DESC' ],
			'price'      => [ 'price', 'ASC' ],
			'price-desc' => [ 'price', 'DESC' ],
			'popularity' => [ 'popularity', 'DESC' ],
			'rating'     => [ 'rating', 'DESC' ],
			'menu'       => [ 'menu_order', 'ASC' ],
			'rand'       => [ 'rand', 'DESC' ],
		];
		if ( $o['orderby'] && isset( $orders[ $o['orderby'] ] ) ) {
			[ $args['orderby'], $args['order'] ] = $orders[ $o['orderby'] ];
			unset( $args['meta_key'] );
		} elseif ( empty( $args['orderby'] ) ) {
			$args['orderby'] = [ 'menu_order' => 'ASC', 'date' => 'DESC' ];
		}
		if ( $o['exclude'] ) {
			$args['exclude'] = [ $o['exclude'] ];
		}
		$r = wc_get_products( $args );
		return [ (array) $r->products, (int) $r->max_num_pages ];
	}

	/* ------------------------------------------------------------------ *
	 * Cartes
	 * ------------------------------------------------------------------ */

	public static function badges( $product ): string {
		if ( ! $product instanceof WC_Product ) {
			return '';
		}
		$out = [];
		if ( ! $product->is_in_stock() ) {
			$out[] = '<span class="tb-badge tb-badge--out">' . esc_html__( 'Épuisé', 'tabula' ) . '</span>';
		} elseif ( $product->is_on_sale() ) {
			$pct = self::discount( $product );
			$out[] = '<span class="tb-badge tb-badge--sale">' . esc_html( $pct ? '−' . $pct . ' %' : __( 'Promo', 'tabula' ) ) . '</span>';
		}
		$created = $product->get_date_created();
		if ( $created && $created->getTimestamp() > time() - 30 * DAY_IN_SECONDS && $product->is_in_stock() ) {
			$out[] = '<span class="tb-badge tb-badge--new">' . esc_html__( 'Nouveau', 'tabula' ) . '</span>';
		}
		return $out ? '<span class="tb-badges">' . implode( '', $out ) . '</span>' : '';
	}

	/** Remise en pourcentage (la plus forte des variations). */
	public static function discount( WC_Product $product ): int {
		$pairs = [];
		if ( $product->is_type( 'variable' ) ) {
			foreach ( $product->get_available_variations( 'objects' ) as $v ) {
				$pairs[] = [ (float) $v->get_regular_price(), (float) $v->get_sale_price() ];
			}
		} else {
			$pairs[] = [ (float) $product->get_regular_price(), (float) $product->get_sale_price() ];
		}
		$max = 0;
		foreach ( $pairs as [ $reg, $sale ] ) {
			if ( $reg > 0 && $sale > 0 && $sale < $reg ) {
				$max = max( $max, (int) round( ( 1 - $sale / $reg ) * 100 ) );
			}
		}
		return $max;
	}

	/** Bouton d'ajout rapide (produit simple) ou lien vers les options. */
	public static function quick_button( WC_Product $product ): string {
		$simple = $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() && ! $product->is_sold_individually();
		if ( $simple ) {
			return '<button type="button" class="tb-pcard-add" data-tb-add="' . esc_attr( $product->get_id() ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: product */ __( 'Ajouter « %s » au panier', 'tabula' ), $product->get_name() ) ) . '">'
				. Tabula_Shop_Templates::icon( 'plus' ) . '<span>' . esc_html__( 'Ajouter', 'tabula' ) . '</span></button>';
		}
		if ( ! $product->is_in_stock() ) {
			return '';
		}
		return '<a class="tb-pcard-add" href="' . esc_url( $product->get_permalink() ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: product */ __( 'Choisir les options de « %s »', 'tabula' ), $product->get_name() ) ) . '">'
			. Tabula_Shop_Templates::icon( 'arrow-right' ) . '<span>' . esc_html__( 'Choisir', 'tabula' ) . '</span></a>';
	}

	public static function card( WC_Product $product, array $o = [] ): string {
		$o     = $o ?: self::clean( [] );
		$url   = $product->get_permalink();
		$img   = $product->get_image_id();
		$gal   = $product->get_gallery_image_ids();
		$sizes = '(max-width: 767px) 50vw, (max-width: 1024px) 33vw, 25vw';
		$main  = $img ? wp_get_attachment_image( $img, 'woocommerce_thumbnail', false, [ 'class' => 'tb-pcard-img', 'loading' => 'lazy', 'alt' => $product->get_name(), 'sizes' => $sizes ] ) : '<span class="tb-pcard-img tb-pcard-img--empty"></span>';
		$alt   = $o['hover'] && $gal ? wp_get_attachment_image( $gal[0], 'woocommerce_thumbnail', false, [ 'class' => 'tb-pcard-img tb-pcard-img--alt', 'loading' => 'lazy', 'alt' => '', 'sizes' => $sizes ] ) : '';
		$terms = $o['show_cat'] ? get_the_terms( $product->get_id(), 'product_cat' ) : [];
		$cat   = is_array( $terms ) && $terms && 'non-classe' !== $terms[0]->slug && 'uncategorized' !== $terms[0]->slug ? '<span class="tb-pcard-cat">' . esc_html( $terms[0]->name ) . '</span>' : '';
		$rate  = '';
		if ( $o['rating'] && $product->get_average_rating() > 0 ) {
			$rate = '<span class="tb-pcard-rate" aria-label="' . esc_attr( sprintf( /* translators: %s: rating */ __( 'Noté %s sur 5', 'tabula' ), wc_format_localized_decimal( round( (float) $product->get_average_rating(), 1 ) ) ) ) . '">'
				. Tabula_Shop_Templates::icon( 'star' ) . esc_html( wc_format_localized_decimal( round( (float) $product->get_average_rating(), 1 ) ) ) . '<small>(' . (int) $product->get_review_count() . ')</small></span>';
		}
		$row = 'row' === $o['style'];
		return '<article class="tb-pcard tb-pcard--' . esc_attr( $o['style'] ) . ( $alt && ! $row ? ' has-alt' : '' ) . '">'
			. '<div class="tb-pcard-media" style="aspect-ratio:' . esc_attr( $row ? '1/1' : $o['ratio'] ) . '">'
			. '<a class="tb-pcard-link" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . $main . ( $row ? '' : $alt ) . '</a>'
			. ( $row ? '' : self::badges( $product ) )
			. ( $o['quick'] && ! $row ? self::quick_button( $product ) : '' )
			. '</div>'
			. '<div class="tb-pcard-body">'
			. ( $cat || $rate ? '<p class="tb-pcard-meta">' . $cat . $rate . '</p>' : '' )
			. '<h3 class="tb-pcard-title"><a href="' . esc_url( $url ) . '">' . esc_html( $product->get_name() ) . '</a></h3>'
			. '<p class="tb-pcard-foot"><span class="tb-pcard-price">' . wp_kses_post( $product->get_price_html() ) . '</span></p>'
			. '</div>'
			. ( $o['quick'] && $row ? self::quick_button( $product ) : '' )
			. '</article>';
	}

	/* ------------------------------------------------------------------ *
	 * Grilles et carrousels
	 * ------------------------------------------------------------------ */

	/** Colonnes par écran (ordinateur, tablette, mobile) en variables CSS : --tb-pc-d / -t / -m. */
	public static function cols_style( string $k, array $o, int $d, int $t, int $m ): string {
		$v = function ( $x, int $def ) {
			$x = (int) $x;
			return $x > 0 ? min( 6, $x ) : $def;
		};
		$cd = $v( $o['cols'] ?? 0, $d );
		return '--tb-' . $k . 'c-d:' . $cd . ';--tb-' . $k . 'c-t:' . $v( $o['cols_tablet'] ?? 0, min( $cd, $t ) ) . ';--tb-' . $k . 'c-m:' . $v( $o['cols_mobile'] ?? 0, min( $cd, $m ) );
	}

	/**
	 * @param array $o Réglages (clean) + cols, layout (grid|carousel), filters, sort, more, more_text, editor.
	 */
	public static function grid( array $o ): string {
		$extra = [
			'cols'      => self::cols_style( 'p', $o, 4, 3, 2 ),
			'layout'    => 'carousel' === ( $o['layout'] ?? '' ) ? 'carousel' : 'grid',
			'filters'   => ! empty( $o['filters'] ),
			'sort'      => ! empty( $o['sort'] ),
			'more'      => ! empty( $o['more'] ),
			'more_text' => (string) ( $o['more_text'] ?? '' ),
			'editor'    => ! empty( $o['editor'] ),
		];
		$o = self::clean( $o );
		if ( ! $o['exclude'] && is_product() ) {
			$o['exclude'] = (int) get_queried_object_id();
		}
		if ( 'auto' === $o['source'] && is_product_taxonomy() && get_queried_object() instanceof WP_Term && 'product_cat' === get_queried_object()->taxonomy ) {
			$o['category'] = get_queried_object()->slug;
		}
		[ $ids, $pages ] = self::query( $o );
		if ( ! $ids ) {
			if ( ! $extra['editor'] ) {
				return '';
			}
			return '<div class="tb-pgrid-empty">' . esc_html__( 'Aucun produit dans cette sélection pour l’instant : la grille se remplira toute seule.', 'tabula' )
				. ' <a href="' . esc_url( admin_url( 'admin.php?page=tabula#produits' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Ajouter un produit', 'tabula' ) . '</a></div>';
		}
		$cards = '';
		foreach ( $ids as $id ) {
			$p = wc_get_product( $id );
			if ( $p ) {
				$cards .= self::card( $p, $o );
			}
		}
		$carousel = 'carousel' === $extra['layout'];
		$bar      = '';
		if ( ( $extra['filters'] || $extra['sort'] ) && ! $carousel ) {
			$chips = '';
			if ( $extra['filters'] && ! $o['category'] && 'ids' !== $o['source'] ) {
				$terms = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'orderby' => 'menu_order' ] );
				$terms = is_array( $terms ) ? array_filter( $terms, fn( $t ) => ! in_array( $t->slug, [ 'non-classe', 'uncategorized' ], true ) ) : [];
				if ( count( $terms ) > 1 ) {
					$chips = '<div class="tb-pgrid-chips" role="group" aria-label="' . esc_attr__( 'Filtrer par catégorie', 'tabula' ) . '"><button type="button" class="is-on" data-filter="" aria-pressed="true">' . esc_html__( 'Tout', 'tabula' ) . '</button>';
					foreach ( $terms as $t ) {
						$chips .= '<button type="button" data-filter="' . esc_attr( $t->slug ) . '" aria-pressed="false">' . esc_html( $t->name ) . '</button>';
					}
					$chips .= '</div>';
				}
			}
			$sort = '';
			if ( $extra['sort'] ) {
				$sort = '<label class="tb-pgrid-sort"><span>' . esc_html__( 'Trier', 'tabula' ) . '</span><select data-sort>'
					. '<option value="">' . esc_html__( 'Notre sélection', 'tabula' ) . '</option>'
					. '<option value="date">' . esc_html__( 'Nouveautés', 'tabula' ) . '</option>'
					. '<option value="popularity">' . esc_html__( 'Meilleures ventes', 'tabula' ) . '</option>'
					. '<option value="price">' . esc_html__( 'Prix croissant', 'tabula' ) . '</option>'
					. '<option value="price-desc">' . esc_html__( 'Prix décroissant', 'tabula' ) . '</option>'
					. '</select></label>';
			}
			if ( $chips || $sort ) {
				$bar = '<div class="tb-pgrid-bar">' . $chips . $sort . '</div>';
			}
		}
		$foot = '';
		if ( $extra['more'] && ! $carousel ) {
			$foot = '<div class="tb-pgrid-foot"' . ( $pages > 1 ? '' : ' hidden' ) . '><button type="button" class="tb-pgrid-btn" data-more>' . esc_html( $extra['more_text'] ?: __( 'Voir plus de produits', 'tabula' ) ) . '</button></div>';
		}
		$nav = $carousel ? '<div class="tb-pgrid-nav"><button type="button" data-prev aria-label="' . esc_attr__( 'Produits précédents', 'tabula' ) . '">' . Tabula_Shop_Templates::icon( 'arrow-right' ) . '</button><button type="button" data-next aria-label="' . esc_attr__( 'Produits suivants', 'tabula' ) . '">' . Tabula_Shop_Templates::icon( 'arrow-right' ) . '</button></div>' : '';
		$state = $bar || $foot ? ' data-pgrid="' . esc_attr( (string) wp_json_encode( $o ) ) . '"' : '';
		return '<div class="tb-pgrid tb-pgrid--' . $extra['layout'] . '" style="' . $extra['cols'] . '"' . $state . '>'
			. $bar . '<div class="tb-pgrid-items" aria-live="polite">' . $cards . '</div>' . $nav . $foot . '</div>';
	}

	/* ------------------------------------------------------------------ *
	 * Catégories
	 * ------------------------------------------------------------------ */

	/**
	 * @param array $o count, cols, style (photo|card|list), ratio, ids (term IDs), show_count, editor.
	 */
	public static function categories( array $o ): string {
		$style = in_array( $o['style'] ?? '', [ 'photo', 'card', 'list' ], true ) ? $o['style'] : 'photo';
		$args  = [ 'taxonomy' => 'product_cat', 'hide_empty' => false, 'parent' => 0, 'number' => max( 1, min( 24, (int) ( $o['count'] ?? 6 ) ) ), 'orderby' => 'menu_order', 'exclude' => array_filter( [ (int) get_option( 'default_product_cat' ) ] ) ];
		$ids   = array_filter( array_map( 'absint', is_array( $o['ids'] ?? '' ) ? $o['ids'] : explode( ',', (string) ( $o['ids'] ?? '' ) ) ) );
		if ( $ids ) {
			$args = [ 'taxonomy' => 'product_cat', 'hide_empty' => false, 'include' => $ids, 'orderby' => 'include' ];
		}
		$terms = get_terms( $args );
		$terms = is_array( $terms ) ? array_values( array_filter( $terms, fn( $t ) => ! in_array( $t->slug, [ 'non-classe', 'uncategorized' ], true ) ) ) : [];
		if ( ! $terms ) {
			return ! empty( $o['editor'] ) ? '<div class="tb-pgrid-empty">' . esc_html__( 'Aucune catégorie de produits pour l’instant.', 'tabula' ) . '</div>' : '';
		}
		$ratio = in_array( $o['ratio'] ?? '', [ '1/1', '4/5', '3/4', '4/3', '3/2' ], true ) ? $o['ratio'] : '4/5';
		$count = ! isset( $o['show_count'] ) || in_array( $o['show_count'], [ true, 1, '1', 'yes', 'oui' ], true );
		$items = '';
		foreach ( $terms as $t ) {
			$thumb = (int) get_term_meta( $t->term_id, 'thumbnail_id', true ) ?: Tabula_Media::attachment( 'img', 'placeholder' );
			$img   = $thumb ? wp_get_attachment_image( $thumb, 'large', false, [ 'class' => 'tb-ccard-img', 'loading' => 'lazy', 'alt' => '' ] ) : '<span class="tb-ccard-img tb-ccard-img--empty"></span>';
			$n     = $count ? '<small>' . esc_html( sprintf( /* translators: %d: products */ _n( '%d produit', '%d produits', (int) $t->count, 'tabula' ), (int) $t->count ) ) . '</small>' : '';
			if ( 'list' === $style ) {
				$items .= '<a class="tb-ccard" href="' . esc_url( get_term_link( $t ) ) . '"><b>' . esc_html( $t->name ) . '</b>' . $n . Tabula_Shop_Templates::icon( 'arrow-right' ) . '</a>';
				continue;
			}
			$items .= '<a class="tb-ccard" href="' . esc_url( get_term_link( $t ) ) . '"><span class="tb-ccard-media" style="aspect-ratio:' . esc_attr( $ratio ) . '">' . $img . '</span>'
				. '<span class="tb-ccard-body"><b>' . esc_html( $t->name ) . '</b>' . $n . '<em>' . esc_html__( 'Découvrir', 'tabula' ) . Tabula_Shop_Templates::icon( 'arrow-right' ) . '</em></span></a>';
		}
		// Pas de case vide : jamais plus de colonnes que de catégories.
		$o['cols'] = min( max( 1, (int) ( $o['cols'] ?? 3 ) ), count( $terms ) );
		$cols      = self::cols_style( 'c', $o, 3, 2, 2 );
		return '<div class="tb-cgrid tb-cgrid--' . $style . '" style="' . $cols . '">' . $items . '</div>';
	}

	/* ------------------------------------------------------------------ *
	 * Produit vedette
	 * ------------------------------------------------------------------ */

	/**
	 * @param array $o id (0 = produit mis en avant le plus récent), side (left|right), desc, button, editor.
	 */
	/** Garanties sous le bouton du produit vedette (réglages Tabula › Fiche produit). */
	public static function reassurance(): string {
		$items = Tabula_Shop::settings()['product']['reassurance'];
		if ( ! $items ) {
			return '';
		}
		$out = '<ul class="tb-reassure">';
		foreach ( $items as $it ) {
			$out .= '<li>' . Tabula_Shop_Templates::icon( $it['icon'] ) . '<span><b>' . esc_html( $it['title'] ) . '</b>' . ( $it['text'] ? '<small>' . esc_html( $it['text'] ) . '</small>' : '' ) . '</span></li>';
		}
		return $out . '</ul>';
	}

	public static function product( array $o ): string {
		$id = absint( $o['id'] ?? 0 );
		if ( ! $id ) {
			$f  = wc_get_products( [ 'status' => 'publish', 'featured' => true, 'limit' => 1, 'return' => 'ids' ] );
			$id = $f ? (int) $f[0] : (int) ( wc_get_products( [ 'status' => 'publish', 'limit' => 1, 'return' => 'ids' ] )[0] ?? 0 );
		}
		$p = $id ? wc_get_product( $id ) : null;
		// Un produit non publié (brouillon, privé, en attente) ne s'affiche qu'à ceux qui peuvent le modifier.
		if ( $p && 'publish' !== $p->get_status() && ! current_user_can( 'edit_post', $p->get_id() ) ) {
			$p = null;
		}
		if ( ! $p ) {
			return ! empty( $o['editor'] ) ? '<div class="tb-pgrid-empty">' . esc_html__( 'Aucun produit publié pour l’instant.', 'tabula' ) . '</div>' : '';
		}
		$imgs = array_filter( array_merge( [ $p->get_image_id() ], array_slice( $p->get_gallery_image_ids(), 0, 3 ) ) );
		$main = $imgs ? wp_get_attachment_image( reset( $imgs ), 'large', false, [ 'class' => 'tb-feat-img', 'loading' => 'lazy', 'alt' => $p->get_name(), 'data-feat-main' => '1' ] ) : '<span class="tb-feat-img tb-pcard-img--empty"></span>';
		$thumbs = '';
		if ( count( $imgs ) > 1 ) {
			foreach ( $imgs as $i => $img ) {
				$thumbs .= '<button type="button" class="' . ( 0 === $i ? 'is-on' : '' ) . '" data-feat-src="' . esc_url( (string) wp_get_attachment_image_url( $img, 'large' ) ) . '">' . wp_get_attachment_image( $img, 'thumbnail', false, [ 'alt' => '', 'loading' => 'lazy' ] ) . '</button>';
			}
			$thumbs = '<div class="tb-feat-thumbs">' . $thumbs . '</div>';
		}
		$desc   = ! isset( $o['desc'] ) || ! empty( $o['desc'] ) ? '<div class="tb-feat-desc">' . wp_kses_post( wpautop( $p->get_short_description() ?: wp_trim_words( wp_strip_all_tags( $p->get_description() ), 36 ) ) ) . '</div>' : '';
		$button = $p->is_type( 'simple' ) && $p->is_purchasable() && $p->is_in_stock()
			? '<button type="button" class="tb-feat-btn" data-tb-add="' . esc_attr( $p->get_id() ) . '">' . esc_html( $o['button'] ?? '' ?: __( 'Ajouter au panier', 'tabula' ) ) . '</button>'
			: '<a class="tb-feat-btn" href="' . esc_url( $p->get_permalink() ) . '">' . esc_html( $o['button'] ?? '' ?: __( 'Voir le produit', 'tabula' ) ) . '</a>';
		$terms = get_the_terms( $p->get_id(), 'product_cat' );
		$cat   = is_array( $terms ) && $terms ? '<a class="tb-feat-cat" href="' . esc_url( get_term_link( $terms[0] ) ) . '">' . esc_html( $terms[0]->name ) . '</a>' : '';
		$rate  = $p->get_average_rating() > 0 ? '<span class="tb-pcard-rate">' . Tabula_Shop_Templates::icon( 'star' ) . esc_html( wc_format_localized_decimal( round( (float) $p->get_average_rating(), 1 ) ) ) . '<small>(' . (int) $p->get_review_count() . ' ' . esc_html__( 'avis', 'tabula' ) . ')</small></span>' : '';
		$re = self::reassurance();
		return '<div class="tb-feat' . ( 'right' === ( $o['side'] ?? '' ) ? ' tb-feat--right' : '' ) . '">'
			. '<div class="tb-feat-media"><a href="' . esc_url( $p->get_permalink() ) . '" tabindex="-1" aria-hidden="true">' . $main . '</a>' . self::badges( $p ) . $thumbs . '</div>'
			. '<div class="tb-feat-body">' . $cat
			. '<h3 class="tb-feat-title"><a href="' . esc_url( $p->get_permalink() ) . '">' . esc_html( $p->get_name() ) . '</a></h3>'
			. $rate . '<p class="tb-feat-price">' . wp_kses_post( $p->get_price_html() ) . '</p>' . $desc
			. '<div class="tb-feat-actions">' . $button . '<a class="tb-feat-more" href="' . esc_url( $p->get_permalink() ) . '">' . esc_html__( 'Tous les détails', 'tabula' ) . '</a></div>'
			. $re . '</div></div>';
	}

	/* ------------------------------------------------------------------ *
	 * Shortcodes
	 * ------------------------------------------------------------------ */

	public static function sc_products( $atts ): string {
		$a   = shortcode_atts( [ 'nombre' => 8, 'source' => 'recents', 'categorie' => '', 'ids' => '', 'colonnes' => 4, 'filtres' => 'non', 'tri' => 'non', 'plus' => 'non', 'carrousel' => 'non', 'format' => '' ], (array) $atts );
		$src = [ 'recents' => 'recent', 'promo' => 'sale', 'vedettes' => 'featured', 'ventes' => 'best', 'categorie' => 'category', 'choix' => 'ids', 'notes' => 'rated', 'auto' => 'auto' ][ $a['source'] ] ?? 'recent';
		return self::grid( [
			'source'   => $src,
			'count'    => (int) $a['nombre'],
			'category' => (string) $a['categorie'],
			'ids'      => (string) $a['ids'],
			'cols'     => (int) $a['colonnes'],
			'filters'  => 'oui' === $a['filtres'],
			'sort'     => 'oui' === $a['tri'],
			'more'     => 'oui' === $a['plus'],
			'layout'   => 'oui' === $a['carrousel'] ? 'carousel' : 'grid',
			'ratio'    => (string) $a['format'],
		] );
	}

	public static function sc_categories( $atts ): string {
		$a = shortcode_atts( [ 'nombre' => 6, 'colonnes' => 3, 'style' => 'photo' ], (array) $atts );
		return self::categories( [ 'count' => (int) $a['nombre'], 'cols' => (int) $a['colonnes'], 'style' => (string) $a['style'] ] );
	}

	public static function sc_product( $atts ): string {
		$a = shortcode_atts( [ 'id' => 0 ], (array) $atts );
		return self::product( [ 'id' => (int) $a['id'] ] );
	}
}
