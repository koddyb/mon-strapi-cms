<?php
/**
 * API de l'interface Tabula pour la boutique : produits, catégories, commandes, chiffres clés
 * et réglages. Une version essentielle de l'administration de WooCommerce : tout ce qu'il faut
 * pour vendre, rien de plus. Les données restent celles de WooCommerce.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Shop_API {

	public static function init(): void {
		add_action( 'rest_api_init', [ __CLASS__, 'routes' ] );
	}

	public static function can(): bool {
		return current_user_can( 'manage_woocommerce' ) || current_user_can( 'manage_options' );
	}

	public static function routes(): void {
		$ns  = Tabula_REST::NS;
		$can = [ __CLASS__, 'can' ];
		$r   = function ( string $path, string $methods, callable $cb ) use ( $ns, $can ) {
			register_rest_route( $ns, '/shop/' . $path, [ 'methods' => $methods, 'callback' => function ( WP_REST_Request $req ) use ( $cb ) {
				if ( ! Tabula_Shop::active() ) {
					return new WP_Error( 'tabula_no_wc', __( 'WooCommerce n’est pas actif : relancez l’assistant pour l’installer.', 'tabula' ), [ 'status' => 409 ] );
				}
				return $cb( $req );
			}, 'permission_callback' => $can ] );
		};
		$r( 'overview', 'GET', [ __CLASS__, 'overview' ] );
		$r( 'products', 'GET', [ __CLASS__, 'products' ] );
		$r( 'product/(?P<id>\d+)', 'GET', [ __CLASS__, 'product' ] );
		$r( 'product', 'POST', [ __CLASS__, 'save_product' ] );
		$r( 'product/(?P<id>\d+)/delete', 'POST', [ __CLASS__, 'delete_product' ] );
		$r( 'product/(?P<id>\d+)/duplicate', 'POST', [ __CLASS__, 'duplicate_product' ] );
		$r( 'categories', 'GET', [ __CLASS__, 'categories' ] );
		$r( 'category', 'POST', [ __CLASS__, 'save_category' ] );
		$r( 'category/(?P<id>\d+)/delete', 'POST', [ __CLASS__, 'delete_category' ] );
		$r( 'coupons', 'GET', [ __CLASS__, 'coupons' ] );
		$r( 'coupon', 'POST', [ __CLASS__, 'save_coupon' ] );
		$r( 'coupon/(?P<id>\d+)/delete', 'POST', [ __CLASS__, 'delete_coupon' ] );
		$r( 'orders', 'GET', [ __CLASS__, 'orders' ] );
		$r( 'order/(?P<id>\d+)', 'GET', [ __CLASS__, 'order' ] );
		$r( 'order/(?P<id>\d+)', 'POST', [ __CLASS__, 'update_order' ] );
		$r( 'settings', 'GET', [ __CLASS__, 'get_settings' ] );
		$r( 'settings', 'POST', [ __CLASS__, 'save_settings' ] );
		$r( 'preview', 'POST', [ __CLASS__, 'preview' ] );
		$r( 'samples/delete', 'POST', fn() => rest_ensure_response( [ 'deleted' => Tabula_Shop_Samples::delete() ] ) );
		$r( 'card', 'POST', [ __CLASS__, 'stripe' ] );
		$r( 'stripe', 'POST', [ __CLASS__, 'stripe' ] ); // Ancien nom.
	}

	/* ------------------------------------------------------------------ *
	 * Tableau de bord
	 * ------------------------------------------------------------------ */

	private static function paid_statuses(): array {
		return [ 'wc-processing', 'wc-completed', 'wc-on-hold' ];
	}

	public static function overview(): WP_REST_Response {
		$range = function ( int $days ) {
			$orders = wc_get_orders( [ 'status' => self::paid_statuses(), 'date_created' => '>' . ( time() - $days * DAY_IN_SECONDS ), 'limit' => -1, 'return' => 'objects' ] );
			$sum    = 0;
			foreach ( $orders as $o ) {
				$sum += (float) $o->get_total() - (float) $o->get_total_refunded();
			}
			return [ 'orders' => count( $orders ), 'revenue' => $sum ];
		};
		$d30  = $range( 30 );
		$d7   = $range( 7 );
		$todo = wc_get_orders( [ 'status' => [ 'wc-processing', 'wc-on-hold' ], 'limit' => -1, 'return' => 'ids' ] );
		$low  = wc_get_products( [ 'status' => 'publish', 'limit' => 6, 'stock_status' => [ 'outofstock' ], 'return' => 'objects' ] );
		$best = wc_get_products( [ 'status' => 'publish', 'limit' => 5, 'orderby' => 'meta_value_num', 'meta_key' => 'total_sales', 'order' => 'DESC', 'return' => 'objects' ] ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$counts = wp_count_posts( 'product' );
		$gateways = Tabula_Shop_Setup::live_gateways(); // Carte comprise seulement une fois activée.
		return rest_ensure_response( [
			'revenue30'  => Tabula_Shop::money( $d30['revenue'] ),
			'orders30'   => $d30['orders'],
			'revenue7'   => Tabula_Shop::money( $d7['revenue'] ),
			'orders7'    => $d7['orders'],
			'average'    => $d30['orders'] ? Tabula_Shop::money( $d30['revenue'] / $d30['orders'] ) : Tabula_Shop::money( 0 ),
			'toShip'     => count( $todo ),
			'products'   => (int) ( $counts->publish ?? 0 ),
			'drafts'     => (int) ( $counts->draft ?? 0 ),
			'outOfStock' => array_map( fn( $p ) => [ 'id' => $p->get_id(), 'name' => $p->get_name() ], $low ),
			'best'       => array_map( fn( $p ) => [ 'id' => $p->get_id(), 'name' => $p->get_name(), 'sales' => (int) $p->get_total_sales(), 'thumb' => self::thumb( $p->get_image_id() ) ], array_filter( $best, fn( $p ) => $p->get_total_sales() > 0 ) ),
			'samples'    => Tabula_Shop_Samples::has_samples(),
			'payments'   => array_values( $gateways ),
			'card'       => self::card_payments(),
			'noPayment'  => ! $gateways,
			'bankMissing' => in_array( 'bacs', array_keys( array_filter( WC()->payment_gateways()->payment_gateways(), fn( $g ) => 'yes' === $g->enabled ) ), true ) && '' === self::bank()['iban'],
			'shopUrl'    => wc_get_page_permalink( 'shop' ),
			'currency'   => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
		] );
	}

	/** Paiement par carte (WooPayments ou Stripe) : extension installée, active, compte connecté ? */
	private static function card_payments(): array {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$provider = Tabula_Shop_Setup::card_provider();
		[ , $file, $label ] = Tabula_Shop_Setup::CARD_PLUGINS[ $provider ];
		$wcpay      = 'woopayments' === $provider;
		$active     = is_plugin_active( $file ) || class_exists( $wcpay ? 'WC_Payments' : 'WC_Stripe' );
		$configured = $active && ( $wcpay ? Tabula_Shop_Setup::wcpay_ready() : Tabula_Shop_Setup::stripe_ready() );
		return [
			'provider'   => $provider,
			'label'      => $label,
			'installed'  => file_exists( WP_PLUGIN_DIR . '/' . $file ),
			'active'     => $active,
			'configured' => $configured,
			// Pas encore connecté : la page d'activation (WooPayments) ou de connexion (Stripe).
			'settings'   => $wcpay
				? admin_url( $configured ? 'admin.php?page=wc-settings&tab=checkout&section=woocommerce_payments' : 'admin.php?page=wc-admin&path=/payments/connect' )
				: admin_url( 'admin.php?page=wc-settings&tab=checkout&section=stripe' ),
		];
	}

	/** Installe l'extension de carte du plan (WooPayments par défaut, ou Stripe). */
	public static function stripe() {
		$r = Tabula_Shop_Setup::install_card();
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		return rest_ensure_response( [ 'card' => self::card_payments() ] );
	}

	/* ------------------------------------------------------------------ *
	 * Produits
	 * ------------------------------------------------------------------ */

	private static function thumb( $id, string $size = 'thumbnail' ): string {
		return $id ? (string) wp_get_attachment_image_url( (int) $id, $size ) : '';
	}

	private static function row( WC_Product $p ): array {
		$stock = $p->get_stock_status();
		if ( $p->managing_stock() ) {
			$stock_label = sprintf( /* translators: %d: quantity */ _n( '%d en stock', '%d en stock', (int) $p->get_stock_quantity(), 'tabula' ), (int) $p->get_stock_quantity() );
		} else {
			$stock_label = 'outofstock' === $stock ? __( 'Épuisé', 'tabula' ) : __( 'En stock', 'tabula' );
		}
		$cats = wp_get_post_terms( $p->get_id(), 'product_cat', [ 'fields' => 'names' ] );
		return [
			'id'      => $p->get_id(),
			'name'    => $p->get_name(),
			'thumb'   => self::thumb( $p->get_image_id() ),
			'price'   => ( $p->is_type( 'variable' ) && $p->get_variation_price( 'min' ) !== $p->get_variation_price( 'max' ) ? __( 'Dès', 'tabula' ) . ' ' : '' ) . Tabula_Shop::money( $p->is_type( 'variable' ) ? $p->get_variation_price( 'min' ) : $p->get_price() ),
			'regular' => $p->is_on_sale() ? Tabula_Shop::money( $p->is_type( 'variable' ) ? $p->get_variation_regular_price( 'min' ) : $p->get_regular_price() ) : '',
			'onSale'  => $p->is_on_sale(),
			'status'  => $p->get_status(),
			'stock'   => $stock,
			'stockLabel' => $stock_label,
			'type'    => $p->get_type(),
			'cats'    => is_array( $cats ) ? $cats : [],
			'view'    => $p->get_permalink(),
			'sample'  => (bool) get_post_meta( $p->get_id(), Tabula_Shop_Samples::META, true ),
			'featured' => $p->is_featured(),
		];
	}

	public static function products( WP_REST_Request $r ): WP_REST_Response {
		$args = [ 'limit' => 20, 'page' => max( 1, (int) $r->get_param( 'page' ) ), 'paginate' => true, 'orderby' => 'date', 'order' => 'DESC', 'status' => [ 'publish', 'draft', 'private' ], 'type' => [ 'simple', 'variable', 'external', 'grouped' ] ];
		$q    = sanitize_text_field( (string) $r->get_param( 'q' ) );
		if ( $q ) {
			$args['s'] = $q;
		}
		$cat = sanitize_title( (string) $r->get_param( 'cat' ) );
		if ( $cat ) {
			$args['category'] = [ $cat ];
		}
		$status = sanitize_key( (string) $r->get_param( 'status' ) );
		if ( in_array( $status, [ 'publish', 'draft' ], true ) ) {
			$args['status'] = $status;
		} elseif ( 'outofstock' === $status ) {
			$args['stock_status'] = 'outofstock';
		} elseif ( 'sale' === $status ) {
			$args['include'] = array_merge( [ 0 ], wc_get_product_ids_on_sale() );
		}
		$res = wc_get_products( $args );
		return rest_ensure_response( [
			'items' => array_map( [ __CLASS__, 'row' ], $res->products ),
			'total' => (int) $res->total,
			'pages' => (int) $res->max_num_pages,
		] );
	}

	public static function product( WP_REST_Request $r ) {
		$p = wc_get_product( (int) $r['id'] );
		if ( ! $p ) {
			return new WP_Error( 'tabula_product', __( 'Produit introuvable.', 'tabula' ), [ 'status' => 404 ] );
		}
		$imgs = array_values( array_filter( array_merge( [ $p->get_image_id() ], $p->get_gallery_image_ids() ) ) );
		$out  = [
			'id'          => $p->get_id(),
			'name'        => $p->get_name(),
			'status'      => $p->get_status(),
			'short'       => $p->get_short_description(),
			'description' => $p->get_description(),
			'regular'     => $p->get_regular_price(),
			'sale'        => $p->get_sale_price(),
			'saleFrom'    => $p->get_date_on_sale_from() ? $p->get_date_on_sale_from()->date( 'Y-m-d' ) : '',
			'saleTo'      => $p->get_date_on_sale_to() ? $p->get_date_on_sale_to()->date( 'Y-m-d' ) : '',
			'sku'         => $p->get_sku(),
			'manageStock' => $p->get_manage_stock(),
			'stockQty'    => $p->get_stock_quantity(),
			'stockStatus' => $p->get_stock_status(),
			'weight'      => $p->get_weight(),
			'featured'    => $p->is_featured(),
			'virtual'     => $p->is_virtual(),
			'images'      => array_map( fn( $id ) => [ 'id' => (int) $id, 'url' => self::thumb( $id, 'medium' ) ], $imgs ),
			'categories'  => array_map( 'intval', $p->get_category_ids() ),
			'view'        => $p->get_permalink(),
			'wcEdit'      => get_edit_post_link( $p->get_id(), 'raw' ),
			'options'     => [],
			'variations'  => [],
		];
		if ( $p->is_type( 'variable' ) ) {
			$parent = array_values( array_filter( $p->get_attributes(), fn( $a ) => $a->get_variation() ) );
			foreach ( $parent as $a ) {
				$out['options'][] = [
					'name'   => wc_attribute_label( $a->get_name() ),
					'values' => $a->is_taxonomy() ? wc_get_product_terms( $p->get_id(), $a->get_name(), [ 'fields' => 'names' ] ) : $a->get_options(),
					'tax'    => $a->is_taxonomy(),
				];
			}
			foreach ( $p->get_children() as $cid ) {
				$v = wc_get_product( $cid );
				if ( ! $v ) {
					continue;
				}
				$labels              = self::variation_labels( $v, $parent );
				$out['variations'][] = [
					'id'      => $v->get_id(),
					'attrs'   => $labels,
					'label'   => implode( ' · ', $labels ),
					'regular' => $v->get_regular_price(),
					'sale'    => $v->get_sale_price(),
					'stock'   => $v->managing_stock() ? $v->get_stock_quantity() : null,
					'status'  => $v->get_stock_status(),
					// Photo propre de la version (sans celle du produit, que WooCommerce renvoie par défaut).
					'image'   => $v->get_image_id( 'edit' ) ? [ 'id' => (int) $v->get_image_id( 'edit' ), 'url' => self::thumb( $v->get_image_id( 'edit' ) ) ] : null,
				];
			}
		}
		return rest_ensure_response( $out );
	}

	/** Identifiant d'un attribut global d'après le nom de l'option (« Couleur » → couleur). */
	public static function option_slug( string $label ): string {
		return substr( wc_sanitize_taxonomy_name( remove_accents( $label ) ), 0, 27 );
	}

	/**
	 * Option d'un produit en attribut global de WooCommerce (Produits › Attributs) : « Couleur »
	 * devient pa_couleur et ses valeurs des termes, partagés par tous les produits. Les filtres du
	 * catalogue (widget « Filtrer par attribut ») fonctionnent ainsi. Null si le nom est réservé par
	 * WordPress ou si l'attribut ne peut pas être créé : l'option reste alors propre au produit.
	 *
	 * @return array{id:int,tax:string,terms:int[],slugs:array<string,string>}|null
	 */
	public static function global_option( string $label, array $values ): ?array {
		if ( ! function_exists( 'wc_create_attribute' ) ) {
			return null;
		}
		$slug = self::option_slug( $label );
		if ( '' === $slug || wc_check_if_attribute_name_is_reserved( $slug ) ) {
			return null;
		}
		$id = wc_attribute_taxonomy_id_by_name( $slug );
		if ( ! $id ) {
			$id = wc_create_attribute( [ 'name' => $label, 'slug' => $slug, 'type' => 'select', 'order_by' => 'menu_order', 'has_archives' => false ] );
			if ( is_wp_error( $id ) || ! $id ) {
				return null;
			}
		}
		$tax = wc_attribute_taxonomy_name( $slug );
		if ( ! taxonomy_exists( $tax ) ) {
			// Attribut créé pendant cette requête : WooCommerce n'enregistre sa taxonomie qu'au chargement suivant.
			register_taxonomy( $tax, [ 'product' ], [ 'hierarchical' => false, 'show_ui' => false, 'query_var' => true, 'rewrite' => false, 'labels' => [ 'name' => $label ] ] );
		}
		$terms = [];
		$slugs = [];
		foreach ( array_values( $values ) as $i => $value ) {
			$t = get_term_by( 'name', $value, $tax );
			if ( ! $t ) {
				$r = wp_insert_term( $value, $tax );
				if ( is_wp_error( $r ) ) {
					$dup = (int) $r->get_error_data( 'term_exists' );
					$t   = $dup ? get_term( $dup, $tax ) : null;
				} else {
					update_term_meta( (int) $r['term_id'], 'order', $i ); // Ordre saisi (S, M, L…) pour les listes de choix.
					$t = get_term( (int) $r['term_id'], $tax );
				}
			}
			if ( ! $t || is_wp_error( $t ) ) {
				return null;
			}
			$terms[]         = (int) $t->term_id;
			$slugs[ $value ] = $t->slug;
		}
		Tabula_Shop_Setup::filter_widget( $slug, $label );
		return [ 'id' => (int) $id, 'tax' => $tax, 'terms' => $terms, 'slugs' => $slugs ];
	}

	/**
	 * Valeurs d'une version dans l'ordre des options du produit, en libellés (nom du terme pour
	 * un attribut global, valeur saisie pour une option propre au produit).
	 *
	 * @param WC_Product_Attribute[] $parent Options à versions du produit.
	 */
	private static function variation_labels( WC_Product $v, array $parent ): array {
		$attrs = $v->get_attributes();
		$out   = [];
		foreach ( $parent as $a ) {
			$key = sanitize_title( $a->get_name() );
			$val = (string) ( $attrs[ $key ] ?? '' );
			if ( $a->is_taxonomy() && '' !== $val ) {
				$t   = get_term_by( 'slug', $val, $a->get_name() );
				$val = $t ? $t->name : $val;
			}
			$out[] = $val;
		}
		return $out;
	}

	private static function price( $v ): string {
		$v = trim( str_replace( [ ' ', ' ', '€' ], '', (string) $v ) );
		$v = str_replace( ',', '.', $v );
		return '' === $v || ! is_numeric( $v ) ? '' : wc_format_decimal( $v );
	}

	/**
	 * Crée ou modifie un produit.
	 * Corps : id, name, status, short, description, regular, sale, saleFrom, saleTo, sku,
	 * manageStock, stockQty, stockStatus, weight, featured, virtual, images (IDs), categories (IDs),
	 * options [ { name, values[] } ] (2 au plus : produit à variantes), variations [ { attrs[], regular, sale, stock, status } ].
	 */
	public static function save_product( WP_REST_Request $r ) {
		$b    = (array) $r->get_json_params();
		$id   = absint( $b['id'] ?? 0 );
		$name = sanitize_text_field( $b['name'] ?? '' );
		if ( '' === $name ) {
			return new WP_Error( 'tabula_product', __( 'Donnez un nom au produit.', 'tabula' ), [ 'status' => 400 ] );
		}
		$options = [];
		foreach ( array_slice( (array) ( $b['options'] ?? [] ), 0, 2 ) as $opt ) {
			$on  = sanitize_text_field( $opt['name'] ?? '' );
			$val = array_values( array_unique( array_filter( array_map( 'sanitize_text_field', (array) ( $opt['values'] ?? [] ) ) ) ) );
			if ( $on && $val ) {
				$options[] = [ 'name' => $on, 'values' => array_slice( $val, 0, 30 ) ];
			}
		}
		$variable = (bool) $options;
		$current  = $id ? wc_get_product( $id ) : null;
		if ( $id && ! $current ) {
			return new WP_Error( 'tabula_product', __( 'Produit introuvable.', 'tabula' ), [ 'status' => 404 ] );
		}
		// Changement de type (simple ↔ variantes) : le produit est rechargé directement dans la bonne
		// classe. Recharger par wc_get_product() relirait le type en cache (cache d'objets des
		// hébergeurs) et laisserait un produit « simple » portant des versions invisibles.
		if ( $current && $variable !== $current->is_type( 'variable' ) ) {
			if ( ! $variable ) {
				foreach ( $current->get_children() as $child ) {
					wp_delete_post( $child, true );
				}
			}
			wp_set_object_terms( $id, $variable ? 'variable' : 'simple', 'product_type' );
			wp_cache_delete( WC_Cache_Helper::get_cache_prefix( 'product_' . $id ) . '_type_' . $id, 'products' );
			wc_delete_product_transients( $id );
			$current = $variable ? new WC_Product_Variable( $id ) : new WC_Product_Simple( $id );
		}
		$p = $current ?: ( $variable ? new WC_Product_Variable() : new WC_Product_Simple() );
		$p->set_name( $name );
		$p->set_status( in_array( $b['status'] ?? '', [ 'publish', 'draft' ], true ) ? $b['status'] : 'publish' );
		$p->set_short_description( wp_kses_post( $b['short'] ?? '' ) );
		$p->set_description( wp_kses_post( $b['description'] ?? '' ) );
		$p->set_featured( ! empty( $b['featured'] ) );
		$p->set_virtual( ! empty( $b['virtual'] ) );
		$sku = sanitize_text_field( $b['sku'] ?? '' );
		try {
			$p->set_sku( $sku );
		} catch ( WC_Data_Exception $e ) {
			return new WP_Error( 'tabula_sku', __( 'Cette référence est déjà utilisée par un autre produit.', 'tabula' ), [ 'status' => 400 ] );
		}
		$p->set_weight( self::price( $b['weight'] ?? '' ) );
		$imgs = array_values( array_filter( array_map( 'absint', (array) ( $b['images'] ?? [] ) ), fn( $i ) => wp_attachment_is_image( $i ) ) );
		$p->set_image_id( $imgs[0] ?? 0 );
		$p->set_gallery_image_ids( array_slice( $imgs, 1 ) );
		$p->set_category_ids( array_values( array_filter( array_map( 'absint', (array) ( $b['categories'] ?? [] ) ) ) ) );

		$regular = self::price( $b['regular'] ?? '' );
		$sale    = self::price( $b['sale'] ?? '' );
		if ( '' !== $sale && '' !== $regular && (float) $sale >= (float) $regular ) {
			return new WP_Error( 'tabula_price', __( 'Le prix promo doit être inférieur au prix normal.', 'tabula' ), [ 'status' => 400 ] );
		}
		$from = sanitize_text_field( $b['saleFrom'] ?? '' );
		$to   = sanitize_text_field( $b['saleTo'] ?? '' );

		if ( ! $variable ) {
			if ( '' === $regular ) {
				return new WP_Error( 'tabula_price', __( 'Indiquez le prix du produit.', 'tabula' ), [ 'status' => 400 ] );
			}
			$p->set_regular_price( $regular );
			$p->set_sale_price( $sale );
			$p->set_date_on_sale_from( $sale && $from ? $from : '' );
			$p->set_date_on_sale_to( $sale && $to ? $to . ' 23:59:59' : '' );
			$manage = ! empty( $b['manageStock'] );
			$p->set_manage_stock( $manage );
			if ( $manage ) {
				$p->set_stock_quantity( (int) ( $b['stockQty'] ?? 0 ) );
			} else {
				$p->set_stock_status( 'outofstock' === ( $b['stockStatus'] ?? '' ) ? 'outofstock' : 'instock' );
			}
			$id = $p->save();
			return rest_ensure_response( [ 'id' => $id, 'product' => self::row( wc_get_product( $id ) ) ] );
		}

		// Produit à variantes : chaque version doit avoir un prix (sinon WooCommerce la rend impossible à choisir).
		if ( '' === $regular ) {
			foreach ( (array) ( $b['variations'] ?? [] ) as $v ) {
				if ( '' === self::price( ( (array) $v )['regular'] ?? '' ) ) {
					return new WP_Error( 'tabula_price', __( 'Indiquez le prix du produit (ou un prix pour chaque version) : une version sans prix ne peut pas être choisie par vos clients.', 'tabula' ), [ 'status' => 400 ] );
				}
			}
			if ( ! (array) ( $b['variations'] ?? [] ) ) {
				return new WP_Error( 'tabula_price', __( 'Indiquez le prix du produit : il s’applique à toutes ses versions.', 'tabula' ), [ 'status' => 400 ] );
			}
		}
		// Versions déjà enregistrées, retrouvées par leurs libellés (« S|Sable ») : prix, stock et photo
		// sont gardés, y compris quand une option propre au produit devient un attribut global.
		// Lues avant de changer les options du produit : WooCommerce ne lit ensuite plus que les valeurs
		// des options actuelles (une version « couleur : Sable » paraîtrait vide une fois l'option globale).
		$existing = [];
		$children = $id && $current && $current->is_type( 'variable' ) ? $current->get_children() : [];
		foreach ( $children as $cid ) {
			$v = wc_get_product( $cid );
			if ( ! $v ) {
				continue;
			}
			$va    = $v->get_attributes();
			$parts = [];
			foreach ( $options as $opt ) {
				$tax   = wc_attribute_taxonomy_name( self::option_slug( $opt['name'] ) );
				$local = sanitize_title( $opt['name'] );
				if ( '' !== (string) ( $va[ $tax ] ?? '' ) ) {
					$t       = get_term_by( 'slug', (string) $va[ $tax ], $tax );
					$parts[] = $t ? $t->name : (string) $va[ $tax ];
				} elseif ( '' !== (string) ( $va[ $local ] ?? '' ) ) {
					$parts[] = (string) $va[ $local ];
				} else {
					$parts = null;
					break;
				}
			}
			$k = null === $parts ? '' : implode( '|', $parts );
			// Une seule version réutilisée par combinaison (les doublons sont supprimés plus bas).
			if ( '' !== $k && ! isset( $existing[ $k ] ) && count( $va ) === count( $options ) ) {
				$existing[ $k ] = $v;
			}
		}
		// Produit à variantes : options en attributs globaux (filtres du catalogue) — propres au produit
		// si le nom est réservé —, une variante par combinaison.
		$attrs = [];
		$keys  = [];
		$slugs = [];
		foreach ( $options as $i => $opt ) {
			$a = new WC_Product_Attribute();
			$g = self::global_option( $opt['name'], $opt['values'] );
			if ( $g ) {
				$a->set_id( $g['id'] );
				$a->set_name( $g['tax'] );
				$a->set_options( $g['terms'] );
				$keys[]  = $g['tax'];
				$slugs[] = $g['slugs'];
			} else {
				$a->set_name( $opt['name'] );
				$a->set_options( $opt['values'] );
				$keys[]  = sanitize_title( $opt['name'] );
				$slugs[] = null;
			}
			$a->set_position( $i );
			$a->set_visible( true );
			$a->set_variation( true );
			$attrs[] = $a;
		}
		$p->set_attributes( $attrs );
		$p->set_manage_stock( false );
		$id = $p->save();
		if ( 'variable' !== WC_Product_Factory::get_product_type( $id ) ) {
			wp_set_object_terms( $id, 'variable', 'product_type' );
		}

		$combos = [ [] ];
		foreach ( $options as $opt ) {
			$next = [];
			foreach ( $combos as $c ) {
				foreach ( $opt['values'] as $v ) {
					$next[] = array_merge( $c, [ $v ] );
				}
			}
			$combos = $next;
		}
		$combos = array_slice( $combos, 0, 60 );
		// Réglages envoyés par variante (même ordre de valeurs).
		$sent = [];
		foreach ( (array) ( $b['variations'] ?? [] ) as $v ) {
			$sent[ implode( '|', array_map( 'strval', (array) ( $v['attrs'] ?? [] ) ) ) ] = (array) $v;
		}
		$keep = [];
		foreach ( $combos as $combo ) {
			$attr_map = [];
			foreach ( $combo as $i => $val ) {
				$attr_map[ $keys[ $i ] ] = $slugs[ $i ] ? $slugs[ $i ][ $val ] : $val;
			}
			$k   = implode( '|', $combo );
			$cfg = $sent[ $k ] ?? [];
			$v   = $existing[ $k ] ?? new WC_Product_Variation();
			$v->set_parent_id( $id );
			$v->set_attributes( $attr_map );
			$vr = self::price( $cfg['regular'] ?? '' );
			$vs = self::price( $cfg['sale'] ?? '' );
			$v->set_regular_price( '' !== $vr ? $vr : $regular );
			$v->set_sale_price( '' !== $vs ? $vs : $sale );
			if ( isset( $cfg['stock'] ) && '' !== $cfg['stock'] && null !== $cfg['stock'] ) {
				$v->set_manage_stock( true );
				$v->set_stock_quantity( (int) $cfg['stock'] );
			} else {
				$v->set_manage_stock( false );
				$v->set_stock_status( 'outofstock' === ( $cfg['status'] ?? '' ) ? 'outofstock' : 'instock' );
			}
			if ( array_key_exists( 'image', $cfg ) ) {
				$v->set_image_id( ! empty( $cfg['image'] ) && wp_attachment_is_image( (int) $cfg['image'] ) ? (int) $cfg['image'] : 0 );
			}
			$v->set_status( 'publish' );
			$keep[] = $v->save();
		}
		foreach ( $children as $cid ) {
			if ( ! in_array( (int) $cid, $keep, true ) ) {
				wp_delete_post( (int) $cid, true );
			}
		}
		WC_Product_Variable::sync( $id );
		wc_delete_product_transients( $id );
		return rest_ensure_response( [ 'id' => $id, 'product' => self::row( wc_get_product( $id ) ) ] );
	}

	public static function delete_product( WP_REST_Request $r ) {
		$p = wc_get_product( (int) $r['id'] );
		if ( ! $p ) {
			return new WP_Error( 'tabula_product', __( 'Produit introuvable.', 'tabula' ), [ 'status' => 404 ] );
		}
		$p->delete( false ); // Corbeille : récupérable depuis Produits › Corbeille de WooCommerce.
		return rest_ensure_response( [ 'deleted' => true ] );
	}

	public static function duplicate_product( WP_REST_Request $r ) {
		$p = wc_get_product( (int) $r['id'] );
		if ( ! class_exists( 'WC_Admin_Duplicate_Product' ) ) {
			include_once WC_ABSPATH . 'includes/admin/class-wc-admin-duplicate-product.php';
		}
		if ( ! $p ) {
			return new WP_Error( 'tabula_product', __( 'Produit introuvable.', 'tabula' ), [ 'status' => 404 ] );
		}
		$copy = ( new WC_Admin_Duplicate_Product() )->product_duplicate( $p );
		$copy->set_name( sprintf( /* translators: %s: product */ __( '%s (copie)', 'tabula' ), $p->get_name() ) );
		$copy->save();
		return rest_ensure_response( [ 'id' => $copy->get_id(), 'product' => self::row( $copy ) ] );
	}

	/* ------------------------------------------------------------------ *
	 * Catégories
	 * ------------------------------------------------------------------ */

	public static function categories(): WP_REST_Response {
		$terms = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'name' ] );
		$out   = [];
		foreach ( is_array( $terms ) ? $terms : [] as $t ) {
			$img   = (int) get_term_meta( $t->term_id, 'thumbnail_id', true );
			$out[] = [ 'id' => $t->term_id, 'name' => $t->name, 'slug' => $t->slug, 'count' => (int) $t->count, 'parent' => (int) $t->parent, 'image' => $img ? [ 'id' => $img, 'url' => self::thumb( $img ) ] : null, 'description' => $t->description, 'view' => get_term_link( $t ) ];
		}
		return rest_ensure_response( $out );
	}

	public static function save_category( WP_REST_Request $r ) {
		$b    = (array) $r->get_json_params();
		$name = sanitize_text_field( $b['name'] ?? '' );
		if ( '' === $name ) {
			return new WP_Error( 'tabula_cat', __( 'Donnez un nom à la catégorie.', 'tabula' ), [ 'status' => 400 ] );
		}
		$args = [ 'description' => sanitize_textarea_field( $b['description'] ?? '' ), 'parent' => absint( $b['parent'] ?? 0 ) ];
		$id   = absint( $b['id'] ?? 0 );
		$res  = $id ? wp_update_term( $id, 'product_cat', $args + [ 'name' => $name ] ) : wp_insert_term( $name, 'product_cat', $args );
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'tabula_cat', $res->get_error_message(), [ 'status' => 400 ] );
		}
		$tid = (int) $res['term_id'];
		$img = absint( $b['image'] ?? 0 );
		$img && wp_attachment_is_image( $img ) ? update_term_meta( $tid, 'thumbnail_id', $img ) : delete_term_meta( $tid, 'thumbnail_id' );
		return rest_ensure_response( [ 'id' => $tid ] );
	}

	public static function delete_category( WP_REST_Request $r ) {
		$id = (int) $r['id'];
		if ( (int) get_option( 'default_product_cat' ) === $id ) {
			return new WP_Error( 'tabula_cat', __( 'La catégorie par défaut de WooCommerce ne peut pas être supprimée.', 'tabula' ), [ 'status' => 400 ] );
		}
		wp_delete_term( $id, 'product_cat' );
		return rest_ensure_response( [ 'deleted' => true ] );
	}

	/** Icônes proposées pour les garanties : nom en français et dessin (aperçu dans Apparence). */
	private static function reassurance_icons(): array {
		$names = [
			'truck'          => __( 'Camion (livraison)', 'tabula' ),
			'refresh-cw'     => __( 'Flèches (retours)', 'tabula' ),
			'lock'           => __( 'Cadenas (paiement sécurisé)', 'tabula' ),
			'shield-check'   => __( 'Bouclier (garantie)', 'tabula' ),
			'credit-card'    => __( 'Carte bancaire', 'tabula' ),
			'package'        => __( 'Colis', 'tabula' ),
			'leaf'           => __( 'Feuille (naturel)', 'tabula' ),
			'recycle'        => __( 'Recyclage', 'tabula' ),
			'heart'          => __( 'Cœur', 'tabula' ),
			'star'           => __( 'Étoile', 'tabula' ),
			'award'          => __( 'Médaille', 'tabula' ),
			'sparkles'       => __( 'Étincelles', 'tabula' ),
			'clock'          => __( 'Horloge (rapidité)', 'tabula' ),
			'map-pin'        => __( 'Repère (fabrication locale)', 'tabula' ),
			'phone'          => __( 'Téléphone (service client)', 'tabula' ),
			'message-circle' => __( 'Bulle (conseil)', 'tabula' ),
			'euro'           => __( 'Euro (prix)', 'tabula' ),
		];
		$out = [];
		foreach ( $names as $id => $label ) {
			$out[] = [ 'id' => $id, 'label' => $label, 'svg' => Tabula_Shop_Templates::icon( $id ) ];
		}
		return $out;
	}

	/* ------------------------------------------------------------------ *
	 * Codes promo (coupons WooCommerce)
	 * ------------------------------------------------------------------ */

	/** Types de réduction gérés ici ; les autres (extensions) restent modifiables dans WooCommerce. */
	const COUPON_TYPES = [ 'percent', 'fixed_cart', 'fixed_product' ];

	/**
	 * Un code promo pour l'interface. Dernier jour de validité : WooCommerce enregistre le jour où le
	 * code cesse de fonctionner (à 0 h), Tabula affiche la veille (« valable jusqu'au … inclus »).
	 */
	private static function coupon_row( WC_Coupon $c ): array {
		$exp  = $c->get_date_expires();
		$last = $exp ? gmdate( 'Y-m-d', $exp->getOffsetTimestamp() - DAY_IN_SECONDS ) : '';
		$used = (int) $c->get_usage_count();
		$max  = (int) $c->get_usage_limit();
		return [
			'id'          => $c->get_id(),
			'code'        => strtoupper( $c->get_code() ),
			'type'        => $c->get_discount_type(),
			'amount'      => (float) $c->get_amount(),
			'freeShip'    => $c->get_free_shipping(),
			'until'       => $last,
			'expired'     => $exp && time() >= $exp->getTimestamp(),
			'limit'       => $max,
			'used'        => $used,
			'exhausted'   => $max && $used >= $max,
			'perUser'     => (int) $c->get_usage_limit_per_user() === 1,
			'minimum'     => '' === $c->get_minimum_amount() ? '' : (float) $c->get_minimum_amount(),
			'individual'  => $c->get_individual_use(),
			'excludeSale' => $c->get_exclude_sale_items(),
			'categories'  => array_map( 'intval', $c->get_product_categories() ),
			'products'    => array_values( array_map( fn( $pid ) => [ 'id' => (int) $pid, 'name' => get_the_title( $pid ) ], array_filter( $c->get_product_ids(), fn( $pid ) => get_post( $pid ) ) ) ),
			'description' => $c->get_description(),
			'status'      => 'publish' === get_post_status( $c->get_id() ) ? 'publish' : 'draft',
			'wcEdit'      => admin_url( 'post.php?post=' . $c->get_id() . '&action=edit' ),
		];
	}

	public static function coupons(): WP_REST_Response {
		$ids = get_posts( [ 'post_type' => 'shop_coupon', 'post_status' => [ 'publish', 'draft', 'pending', 'future' ], 'numberposts' => 200, 'fields' => 'ids', 'orderby' => 'date', 'order' => 'DESC' ] );
		return rest_ensure_response( [
			'items'   => array_map( fn( $id ) => self::coupon_row( new WC_Coupon( (int) $id ) ), $ids ),
			'enabled' => 'yes' === get_option( 'woocommerce_enable_coupons' ),
			'wcList'  => admin_url( 'edit.php?post_type=shop_coupon' ),
		] );
	}

	public static function save_coupon( WP_REST_Request $r ) {
		$b    = (array) $r->get_json_params();
		$id   = absint( $b['id'] ?? 0 );
		$code = wc_format_coupon_code( (string) ( $b['code'] ?? '' ) );
		if ( '' === $code ) {
			return new WP_Error( 'tabula_coupon', __( 'Indiquez le code que vos clients saisiront.', 'tabula' ), [ 'status' => 400 ] );
		}
		global $wpdb;
		// Doublon, y compris parmi les codes désactivés (wc_get_coupon_id_by_code ne voit que les codes actifs).
		$dup = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE LOWER(post_title) = LOWER(%s) AND post_type = 'shop_coupon' AND post_status IN ('publish','draft','pending','future') AND ID <> %d LIMIT 1", $code, $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $dup ) {
			return new WP_Error( 'tabula_coupon', __( 'Ce code existe déjà : choisissez-en un autre.', 'tabula' ), [ 'status' => 400 ] );
		}
		$type   = in_array( $b['type'] ?? '', self::COUPON_TYPES, true ) ? $b['type'] : 'percent';
		$amount = max( 0, (float) str_replace( ',', '.', (string) ( $b['amount'] ?? 0 ) ) );
		$free   = ! empty( $b['freeShip'] );
		if ( 'percent' === $type && $amount > 100 ) {
			return new WP_Error( 'tabula_coupon', __( 'Une réduction en pourcentage ne dépasse pas 100 %.', 'tabula' ), [ 'status' => 400 ] );
		}
		if ( $amount <= 0 && ! $free ) {
			return new WP_Error( 'tabula_coupon', __( 'Indiquez le montant de la réduction, ou offrez la livraison.', 'tabula' ), [ 'status' => 400 ] );
		}
		$until = (string) ( $b['until'] ?? '' );
		if ( '' !== $until && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $until ) ) {
			return new WP_Error( 'tabula_coupon', __( 'Date de fin invalide.', 'tabula' ), [ 'status' => 400 ] );
		}
		$c = new WC_Coupon( $id );
		if ( $id && ! $c->get_id() ) {
			return new WP_Error( 'tabula_coupon', __( 'Ce code promo n’existe plus.', 'tabula' ), [ 'status' => 404 ] );
		}
		$min = trim( str_replace( ',', '.', (string) ( $b['minimum'] ?? '' ) ) );
		$c->set_code( $code );
		$c->set_discount_type( $type );
		$c->set_amount( $amount );
		$c->set_free_shipping( $free );
		// Valable jusqu'au jour indiqué inclus : WooCommerce attend le lendemain (fin à 0 h).
		$c->set_date_expires( '' === $until ? null : gmdate( 'Y-m-d', strtotime( $until . ' 12:00:00 UTC' ) + DAY_IN_SECONDS ) );
		$c->set_usage_limit( absint( $b['limit'] ?? 0 ) );
		$c->set_usage_limit_per_user( ! empty( $b['perUser'] ) ? 1 : 0 );
		$c->set_minimum_amount( '' === $min ? '' : wc_format_decimal( max( 0, (float) $min ) ) );
		$c->set_individual_use( ! empty( $b['individual'] ) );
		$c->set_exclude_sale_items( ! empty( $b['excludeSale'] ) );
		$c->set_product_categories( array_values( array_filter( array_map( 'absint', (array) ( $b['categories'] ?? [] ) ) ) ) );
		// Produits précis : le code ne s'applique qu'à eux (et aux catégories choisies, le cas échéant).
		$c->set_product_ids( array_values( array_filter( array_map( 'absint', (array) ( $b['products'] ?? [] ) ), fn( $pid ) => in_array( get_post_type( $pid ), [ 'product', 'product_variation' ], true ) ) ) );
		if ( array_key_exists( 'description', $b ) ) {
			$c->set_description( sanitize_textarea_field( (string) $b['description'] ) );
		}
		$c->save();
		wp_update_post( [ 'ID' => $c->get_id(), 'post_status' => 'draft' === ( $b['status'] ?? '' ) ? 'draft' : 'publish' ] );
		// Les codes promo doivent être activés dans WooCommerce pour que le champ s'affiche au panier.
		if ( 'yes' !== get_option( 'woocommerce_enable_coupons' ) ) {
			update_option( 'woocommerce_enable_coupons', 'yes' );
		}
		return rest_ensure_response( self::coupon_row( new WC_Coupon( $c->get_id() ) ) );
	}

	public static function delete_coupon( WP_REST_Request $r ) {
		$c = new WC_Coupon( (int) $r['id'] );
		if ( ! $c->get_id() ) {
			return new WP_Error( 'tabula_coupon', __( 'Ce code promo n’existe plus.', 'tabula' ), [ 'status' => 404 ] );
		}
		$c->delete( false ); // Corbeille : récupérable dans WooCommerce › Marketing › Codes promo.
		return rest_ensure_response( [ 'deleted' => true ] );
	}

	/* ------------------------------------------------------------------ *
	 * Commandes
	 * ------------------------------------------------------------------ */

	public static function statuses(): array {
		return [
			'pending'    => __( 'En attente de paiement', 'tabula' ),
			'on-hold'    => __( 'En attente (virement)', 'tabula' ),
			'processing' => __( 'Payée, à préparer', 'tabula' ),
			'completed'  => __( 'Expédiée', 'tabula' ),
			'cancelled'  => __( 'Annulée', 'tabula' ),
			'refunded'   => __( 'Remboursée', 'tabula' ),
			'failed'     => __( 'Échouée', 'tabula' ),
		];
	}

	private static function order_row( WC_Order $o ): array {
		$st = $o->get_status();
		return [
			'id'       => $o->get_id(),
			'number'   => $o->get_order_number(),
			'date'     => $o->get_date_created() ? wc_format_datetime( $o->get_date_created(), 'j M Y · H:i' ) : '',
			'customer' => trim( $o->get_formatted_billing_full_name() ) ?: $o->get_billing_email(),
			'email'    => $o->get_billing_email(),
			'total'    => Tabula_Shop::plain( wc_price( $o->get_total(), [ 'currency' => $o->get_currency() ] ) ),
			'items'    => (int) $o->get_item_count(),
			'status'   => $st,
			'statusLabel' => self::statuses()[ $st ] ?? wc_get_order_status_name( $st ),
			'payment'  => $o->get_payment_method_title(),
		];
	}

	public static function orders( WP_REST_Request $r ): WP_REST_Response {
		$status = sanitize_key( (string) $r->get_param( 'status' ) );
		$args   = [ 'limit' => 20, 'page' => max( 1, (int) $r->get_param( 'page' ) ), 'paginate' => true, 'orderby' => 'date', 'order' => 'DESC', 'type' => 'shop_order' ];
		if ( 'todo' === $status ) {
			$args['status'] = [ 'wc-processing', 'wc-on-hold' ];
		} elseif ( isset( self::statuses()[ $status ] ) ) {
			$args['status'] = [ 'wc-' . $status ];
		}
		$q = sanitize_text_field( (string) $r->get_param( 'q' ) );
		if ( $q ) {
			$args['s'] = $q;
		}
		$res = wc_get_orders( $args );
		return rest_ensure_response( [ 'items' => array_map( [ __CLASS__, 'order_row' ], $res->orders ), 'total' => (int) $res->total, 'pages' => (int) $res->max_num_pages, 'statuses' => self::statuses() ] );
	}

	public static function order( WP_REST_Request $r ) {
		$o = wc_get_order( (int) $r['id'] );
		if ( ! $o ) {
			return new WP_Error( 'tabula_order', __( 'Commande introuvable.', 'tabula' ), [ 'status' => 404 ] );
		}
		$items = [];
		foreach ( $o->get_items() as $it ) {
			$p       = $it->get_product();
			$items[] = [
				'name'  => $it->get_name(),
				'qty'   => (int) $it->get_quantity(),
				'total' => Tabula_Shop::plain( wc_price( $it->get_total(), [ 'currency' => $o->get_currency() ] ) ),
				'thumb' => $p ? self::thumb( $p->get_image_id() ) : '',
				'meta'  => Tabula_Shop::plain( wc_display_item_meta( $it, [ 'echo' => false, 'separator' => ' · ', 'before' => '', 'after' => '', 'label_before' => '', 'label_after' => ' : ' ] ) ),
			];
		}
		$notes = [];
		foreach ( wc_get_order_notes( [ 'order_id' => $o->get_id(), 'limit' => 10 ] ) as $n ) {
			$notes[] = [ 'text' => Tabula_Shop::plain( $n->content ), 'date' => wc_format_datetime( $n->date_created, 'j M · H:i' ), 'customer' => (bool) $n->customer_note ];
		}
		return rest_ensure_response( self::order_row( $o ) + [
			'itemsList' => $items,
			'subtotal'  => Tabula_Shop::plain( wc_price( $o->get_subtotal(), [ 'currency' => $o->get_currency() ] ) ),
			'shipping'  => Tabula_Shop::plain( $o->get_shipping_method() ) . ' — ' . Tabula_Shop::plain( wc_price( $o->get_shipping_total(), [ 'currency' => $o->get_currency() ] ) ),
			'discount'  => (float) $o->get_discount_total() > 0 ? '−' . Tabula_Shop::plain( wc_price( $o->get_discount_total(), [ 'currency' => $o->get_currency() ] ) ) : '',
			'phone'     => $o->get_billing_phone(),
			'billing'   => Tabula_Shop::plain( str_replace( '<br/>', "\n", $o->get_formatted_billing_address() ) ),
			'shipTo'    => Tabula_Shop::plain( str_replace( '<br/>', "\n", $o->get_formatted_shipping_address() ?: $o->get_formatted_billing_address() ) ),
			'note'      => $o->get_customer_note(),
			'notes'     => $notes,
			'wcEdit'    => $o->get_edit_order_url(),
		] );
	}

	/** Statut (avec e-mail au client selon WooCommerce) et note éventuelle (numéro de suivi…). */
	public static function update_order( WP_REST_Request $r ) {
		$o = wc_get_order( (int) $r['id'] );
		if ( ! $o ) {
			return new WP_Error( 'tabula_order', __( 'Commande introuvable.', 'tabula' ), [ 'status' => 404 ] );
		}
		$b      = (array) $r->get_json_params();
		$status = sanitize_key( $b['status'] ?? '' );
		$note   = sanitize_textarea_field( $b['note'] ?? '' );
		if ( $note ) {
			$o->add_order_note( $note, ! empty( $b['notify'] ) ? 1 : 0, true );
		}
		if ( $status && isset( self::statuses()[ $status ] ) && $status !== $o->get_status() ) {
			$o->update_status( $status, __( 'Statut modifié depuis Tabula.', 'tabula' ), true );
		}
		return self::order( $r );
	}

	/* ------------------------------------------------------------------ *
	 * Réglages de la boutique
	 * ------------------------------------------------------------------ */

	public static function get_settings(): WP_REST_Response {
		$s     = get_option( Tabula_Shop::OPTION, [] );
		$s     = Tabula_Shop::normalize( is_array( $s ) ? $s : [] );
		$s['announce'] = Tabula_Shop::settings()['announce']; // Lue dans l'en-tête d'Astra.
		$plan  = Tabula_Shop_Setup::sanitize_plan( (array) get_option( 'tabula_shop_plan', [] ) );
		$plan['free'] = Tabula_Shop_Setup::free_threshold();
		$sample = wc_get_products( [ 'status' => 'publish', 'limit' => 1, 'return' => 'ids', 'orderby' => 'date', 'order' => 'DESC' ] );
		$blocs  = Tabula_Shop_Templates::below_choices();
		return rest_ensure_response( [
			'settings'  => $s,
			'shipping'  => $plan,
			'zones'     => Tabula_Shop_Setup::zones(),
			'countries' => WC()->countries->get_countries(),
			'eu'        => array_values( array_diff( WC()->countries->get_european_union_countries(), [ substr( (string) get_option( 'woocommerce_default_country', 'FR' ), 0, 2 ) ] ) ),
			'currency'  => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
			'market'    => Tabula_Shop_Setup::market( (string) get_option( 'woocommerce_default_country', '' ) ),
			'bacs'      => 'yes' === ( ( (array) get_option( 'woocommerce_bacs_settings', [] ) )['enabled'] ?? '' ),
			'cod'       => 'yes' === ( ( (array) get_option( 'woocommerce_cod_settings', [] ) )['enabled'] ?? '' ),
			'bank'      => self::bank(),
			'card'      => self::card_payments(),
			'previewUrl' => $sample ? add_query_arg( 'tb_pp_preview', 1, get_permalink( $sample[0] ) ) : '',
			'blocs'     => array_map( fn( $id, $title ) => [ 'id' => $id, 'title' => $title, 'edit' => admin_url( 'post.php?post=' . $id . '&action=elementor' ) ], array_keys( $blocs ), $blocs ),
			'icons'     => self::reassurance_icons(),
		] );
	}

	/** Coordonnées bancaires affichées aux clients qui paient par virement. */
	private static function bank(): array {
		$acc = (array) ( ( (array) get_option( 'woocommerce_bacs_accounts', [] ) )[0] ?? [] );
		return [
			'name' => (string) ( $acc['account_name'] ?? '' ),
			'bank' => (string) ( $acc['bank_name'] ?? '' ),
			'iban' => (string) ( $acc['iban'] ?? '' ),
			'bic'  => (string) ( $acc['bic'] ?? '' ),
		];
	}

	public static function save_settings( WP_REST_Request $r ): WP_REST_Response {
		$b = (array) $r->get_json_params();
		if ( isset( $b['bank'] ) ) {
			$k = (array) $b['bank'];
			update_option( 'woocommerce_bacs_accounts', [ [
				'account_name'   => sanitize_text_field( $k['name'] ?? '' ),
				'account_number' => '',
				'bank_name'      => sanitize_text_field( $k['bank'] ?? '' ),
				'sort_code'      => '',
				'iban'           => strtoupper( preg_replace( '/[^A-Za-z0-9 ]/', '', (string) ( $k['iban'] ?? '' ) ) ),
				'bic'            => strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) ( $k['bic'] ?? '' ) ) ),
			] ] );
		}
		if ( ! isset( $b['settings'] ) ) {
			return self::get_settings();
		}
		$s = Tabula_Shop::save( (array) ( $b['settings'] ?? [] ) );
		if ( isset( $b['shipping'] ) ) {
			$plan = Tabula_Shop_Setup::sanitize_plan( array_merge( (array) get_option( 'tabula_shop_plan', [] ), (array) $b['shipping'] ) );
			if ( isset( $b['zones'] ) ) {
				Tabula_Shop_Setup::save_zones( (array) $b['zones'] ); // Zones simples → WooCommerce.
			} else {
				Tabula_Shop_Setup::shipping( $plan );
			}
			$pay = (array) ( $b['payments'] ?? [] );
			if ( $pay ) {
				$plan['bacs'] = ! empty( $pay['bacs'] );
				$plan['cod']  = ! empty( $pay['cod'] );
				Tabula_Shop_Setup::payments( $plan, false ); // La carte s'installe depuis son propre bouton.
			}
			update_option( 'tabula_shop_plan', $plan, false );
			Tabula_Shop_Cart::sync_announce(); // Nouveau seuil de livraison offerte : texte de l'annonce.
		}
		delete_transient( 'tabula_shop_draft_' . get_current_user_id() );
		return self::get_settings();
	}

	/** Réglages en essai : la fiche produit de l'aperçu les applique (administrateur seulement). */
	public static function preview( WP_REST_Request $r ): WP_REST_Response {
		$s = Tabula_Shop::normalize( (array) ( $r->get_json_params()['settings'] ?? [] ) );
		set_transient( 'tabula_shop_draft_' . get_current_user_id(), $s, HOUR_IN_SECONDS );
		return rest_ensure_response( [ 'ok' => true ] );
	}
}
