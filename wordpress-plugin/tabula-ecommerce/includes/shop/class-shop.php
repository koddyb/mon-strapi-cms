<?php
/**
 * Tabula Ecommerce : la couche boutique (WooCommerce) posée sur le cœur de Tabula.
 *
 * - Installation et réglages de WooCommerce adaptés à une boutique française (Tabula_Shop_Setup).
 * - Pages boutique, produit, panier, commande et compte dessinées avec la charte (Tabula_Shop_Templates).
 * - Mini-panier latéral, barre d'annonce, icônes d'en-tête (Tabula_Shop_Cart).
 * - Widgets Elementor de produits et de catégories, shortcodes (Tabula_Shop_Render).
 * - Gestion simplifiée des produits et des commandes depuis Tabula (Tabula_Shop_API).
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

foreach ( [ 'setup', 'templates', 'product', 'cart', 'render', 'api', 'samples', 'account' ] as $tabula_shop_file ) {
	require_once __DIR__ . '/class-shop-' . $tabula_shop_file . '.php';
}
unset( $tabula_shop_file );

final class Tabula_Shop {

	/** Version du modèle de boutique (pages, sections) : le tableau de bord propose de recréer les pages quand elle change. */
	const MODEL = 7;

	const OPTION = 'tabula_shop';

	public static function init(): void {
		// Les réalisations (portfolio de Tabula) restent disponibles mais quittent le menu, sauf si le site en a déjà.
		add_filter( 'register_post_type_args', function ( $args, $type ) {
			if ( 'tb_projet' === $type && ! get_option( 'tabula_shop_keep_projects' ) ) {
				$args['show_in_menu'] = false;
			}
			return $args;
		}, 10, 2 );
		// WooCommerce n'ouvre ni son assistant ni sa page d'accueil : Tabula s'occupe des réglages.
		add_filter( 'woocommerce_prevent_automatic_wizard_redirect', '__return_true' );
		// Symboles à la française : « DH », « DA », « DT », « FCFA » (WooCommerce écrit l'alphabet arabe ou « CFA »).
		add_filter( 'woocommerce_currency_symbol', fn( $s, $c ) => Tabula_Shop_Setup::SYMBOLS[ $c ] ?? $s, 10, 2 );
		add_filter( 'woocommerce_enable_setup_wizard', '__return_false' );
		add_action( 'admin_init', fn() => delete_transient( '_wc_activation_redirect' ), 1 );
		add_action( 'admin_init', [ 'Tabula_Shop_Samples', 'rename_legacy' ] ); // Anciens noms « Nom de votre … produit ».
		add_action( 'admin_init', [ 'Tabula_Shop_Setup', 'fix_woo_links' ] ); // Boutons vers /shop/ (page renommée).
		add_action( 'admin_init', [ 'Tabula_Shop_Setup', 'below_upgrade' ], 20 ); // Sections communes sous les fiches.
		add_action( 'admin_init', [ 'Tabula_Shop_Samples', 'maybe_repair' ] ); // Images de produits disparues (remise à zéro).
		// Aperçu de la fiche produit dans Tabula : sans la barre d'administration.
		if ( ! empty( $_GET['tb_pp_preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			add_filter( 'show_admin_bar', '__return_false' );
		}
		// Routes d'administration disponibles même avant l'installation de WooCommerce (l'assistant l'installe).
		Tabula_Shop_API::init();
		add_filter( 'tabula_astra_settings', [ 'Tabula_Shop_Setup', 'astra_settings' ], 10, 2 );
		if ( ! self::active() ) {
			return;
		}
		Tabula_Shop_Templates::init();
		Tabula_Shop_Product::init();
		Tabula_Shop_Cart::init();
		Tabula_Shop_Account::init();
		Tabula_Shop_Render::init();
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'assets' ], 30 );
		add_filter( 'body_class', [ __CLASS__, 'body_class' ] );
		// E-mails de commande : expéditeur sur le domaine du site, réponses vers l'adresse de la boutique.
		add_filter( 'woocommerce_email_from_address', [ 'Tabula_Shop_Setup', 'email_from' ], 20 );
		add_filter( 'woocommerce_email_headers', [ 'Tabula_Shop_Setup', 'email_headers' ], 20, 4 );
		// Widget « Catégories » du catalogue trié par ordre : chaque catégorie en a un, et celles qui n'en ont pas restent listées.
		add_action( 'created_product_cat', [ 'Tabula_Shop_Setup', 'cat_order' ] );
		add_action( 'admin_init', [ 'Tabula_Shop_Setup', 'cats_order_upgrade' ] );
		add_filter( 'woocommerce_product_categories_widget_args', [ 'Tabula_Shop_Setup', 'cats_widget_order' ] );
		add_filter( 'woocommerce_product_categories_widget_dropdown_args', [ 'Tabula_Shop_Setup', 'cats_widget_order' ] );
	}

	/** WooCommerce est-il chargé ? */
	public static function active(): bool {
		return class_exists( 'WooCommerce' ) && function_exists( 'WC' );
	}

	/* ------------------------------------------------------------------ *
	 * Réglages de la boutique
	 * ------------------------------------------------------------------ */

	/** Ancien texte par défaut du bandeau (remplacé par celui qui suit le seuil de livraison offerte). */
	const OLD_ANNOUNCE = 'Livraison offerte dès 60 € d’achat · Retours gratuits sous 30 jours';

	public static function defaults(): array {
		static $free = null;
		$free = $free ?? Tabula_Shop_Setup::free_threshold();
		$m     = Tabula_Shop_Setup::market( (string) get_option( 'woocommerce_default_country', '' ) );
		$place = 'FR' === $m['code'] ? __( 'en France métropolitaine', 'tabula' ) : $m['place']; // « au Maroc », « en Suisse »… ; vide pour les autres pays.
		return [
			'announce'      => [ 'on' => true, 'text' => self::announce_auto( $free ) ],
			'drawer'        => true,
			'card'          => [ 'ratio' => '4/5', 'hover' => true, 'quick' => true, 'cat' => true, 'rating' => true ],
			'product'       => [
				'layout'      => 'classique',
				'gallery'     => 'vignettes',
				'sticky'      => true,
				'reassurance' => [
					[ 'icon' => 'truck', 'title' => __( 'Livraison offerte', 'tabula' ), 'text' => $free > 0 ? sprintf( __( 'Dès %s d’achat, expédition sous 48 h', 'tabula' ), self::money_short( $free ) ) : __( 'Expédition sous 48 h', 'tabula' ) ],
					[ 'icon' => 'refresh-cw', 'title' => __( 'Retours gratuits', 'tabula' ), 'text' => __( '30 jours pour changer d’avis', 'tabula' ) ],
					[ 'icon' => 'lock', 'title' => __( 'Paiement sécurisé', 'tabula' ), 'text' => __( 'Vos données sont chiffrées', 'tabula' ) ],
				],
				'accordions'  => [ 'description' => true, 'details' => true, 'shipping' => true ],
				'shipping'    => sprintf( __( 'Commande expédiée sous 48 h ouvrées. Livraison en 2 à 4 jours%s. Retours gratuits sous 30 jours : écrivez-nous, nous vous envoyons une étiquette.', 'tabula' ), $place ? ' ' . $place : '' ),
				'related'     => 4,
				'reviews'     => true,
				'below'       => 0,
			],
		];
	}

	/** Texte de la barre d'annonce par défaut : il suit le seuil de livraison offerte. */
	public static function announce_auto( ?float $free = null ): string {
		$free = $free ?? Tabula_Shop_Setup::free_threshold();
		if ( $free > 0 ) {
			/* translators: %s: amount */
			return sprintf( __( 'Livraison offerte dès %s d’achat', 'tabula' ), self::money_short( $free ) );
		}
		$m = Tabula_Shop_Setup::market( (string) get_option( 'woocommerce_default_country', '' ) );
		return trim( sprintf( __( 'Livraison en 2 à 4 jours %s', 'tabula' ), $m['place'] ) );
	}

	public static function settings(): array {
		$s = get_option( self::OPTION, [] );
		$s = is_array( $s ) ? $s : [];
		if ( self::OLD_ANNOUNCE === ( $s['announce']['text'] ?? '' ) ) {
			unset( $s['announce']['text'] ); // Texte jamais modifié : il suit maintenant le seuil.
		}
		$d = self::defaults();
		$out = array_replace_recursive( $d, $s );
		// Barre d'annonce : enregistrée dans l'en-tête d'Astra (élément HTML 1).
		$out['announce'] = Tabula_Astra::is_active() ? Tabula_Shop_Cart::announce_state() : [ 'on' => false, 'text' => $d['announce']['text'] ];
		// Listes : la valeur enregistrée remplace celle par défaut (pas de fusion élément par élément).
		if ( isset( $s['product']['reassurance'] ) && is_array( $s['product']['reassurance'] ) ) {
			$out['product']['reassurance'] = array_values( $s['product']['reassurance'] );
		}
		$draft = Tabula_Shop_Templates::draft();
		return $draft ? self::normalize( array_replace_recursive( $out, $draft ) ) : $out;
	}

	/** Réglages venus de l'interface : valeurs connues seulement. */
	public static function normalize( array $raw ): array {
		$d    = self::defaults();
		$bool = fn( $v ) => in_array( $v, [ true, 1, '1', 'true', 'yes', 'oui' ], true );
		$p    = (array) ( $raw['product'] ?? [] );
		$c    = (array) ( $raw['card'] ?? [] );
		$a    = (array) ( $raw['announce'] ?? [] );
		$re   = [];
		foreach ( array_slice( (array) ( $p['reassurance'] ?? $d['product']['reassurance'] ), 0, 4 ) as $item ) {
			$item = (array) $item;
			$title = sanitize_text_field( $item['title'] ?? '' );
			if ( '' === $title ) {
				continue;
			}
			$re[] = [
				'icon'  => Tabula_Shop_Templates::icon_exists( sanitize_key( $item['icon'] ?? '' ) ) ? sanitize_key( $item['icon'] ) : 'check',
				'title' => $title,
				'text'  => sanitize_text_field( $item['text'] ?? '' ),
			];
		}
		$acc = (array) ( $p['accordions'] ?? [] );
		return [
			'announce' => [
				'on'   => isset( $a['on'] ) ? $bool( $a['on'] ) : $d['announce']['on'],
				'text' => sanitize_text_field( $a['text'] ?? $d['announce']['text'] ),
			],
			'drawer'   => isset( $raw['drawer'] ) ? $bool( $raw['drawer'] ) : true,
			'card'     => [
				'ratio'  => in_array( $c['ratio'] ?? '', [ '1/1', '4/5', '3/4', '4/3' ], true ) ? $c['ratio'] : $d['card']['ratio'],
				'hover'  => isset( $c['hover'] ) ? $bool( $c['hover'] ) : true,
				'quick'  => isset( $c['quick'] ) ? $bool( $c['quick'] ) : true,
				'cat'    => isset( $c['cat'] ) ? $bool( $c['cat'] ) : true,
				'rating' => isset( $c['rating'] ) ? $bool( $c['rating'] ) : true,
			],
			'product'  => [
				'layout'      => in_array( $p['layout'] ?? '', [ 'classique', 'large', 'empile' ], true ) ? $p['layout'] : 'classique',
				'gallery'     => in_array( $p['gallery'] ?? '', [ 'vignettes', 'cote' ], true ) ? $p['gallery'] : 'vignettes',
				'sticky'      => isset( $p['sticky'] ) ? $bool( $p['sticky'] ) : true,
				'reassurance' => $re,
				'accordions'  => [
					'description' => isset( $acc['description'] ) ? $bool( $acc['description'] ) : true,
					'details'     => isset( $acc['details'] ) ? $bool( $acc['details'] ) : true,
					'shipping'    => isset( $acc['shipping'] ) ? $bool( $acc['shipping'] ) : true,
				],
				'shipping'    => sanitize_textarea_field( $p['shipping'] ?? $d['product']['shipping'] ),
				'related'     => max( 0, min( 8, (int) ( $p['related'] ?? 4 ) ) ),
				'reviews'     => isset( $p['reviews'] ) ? $bool( $p['reviews'] ) : true,
				'below'       => absint( $p['below'] ?? 0 ),
			],
		];
	}

	public static function save( array $raw ): array {
		$s = self::normalize( $raw );
		if ( isset( $raw['announce'] ) ) {
			Tabula_Shop_Cart::save_announce( $s['announce'] ); // Dans l'en-tête d'Astra.
		}
		$keep = $s;
		unset( $keep['announce'] );
		update_option( self::OPTION, $keep, false );
		return $s;
	}

	/* ------------------------------------------------------------------ *
	 * Front
	 * ------------------------------------------------------------------ */

	/** Pages de la boutique rendues par WooCommerce (hors Elementor). */
	public static function is_shop_context(): bool {
		return function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() );
	}

	public static function body_class( $classes ) {
		$classes[] = 'tb-shop-on';
		// Panier, commande et compte : mis en page par Tabula. Catalogue et fiche produit : gabarits
		// natifs d'Astra (réglages dans Personnaliser), seulement habillés par la charte.
		if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
			$classes[] = 'tb-shop';
		}
		return $classes;
	}

	public static function assets(): void {
		wp_enqueue_style( 'tabula-shop', TABULA_URL . 'assets/front/shop.css', [], TABULA_VERSION );
		wp_add_inline_style( 'tabula-shop', self::variables_css() . Tabula_Front::radius_css() );
		wp_enqueue_script( 'tabula-shop', TABULA_URL . 'assets/front/shop.js', [ 'jquery' ], TABULA_VERSION, [ 'in_footer' => true ] );
		$s = self::settings();
		wp_localize_script( 'tabula-shop', 'TABULA_SHOP', [
			'store'   => rest_url( 'wc/store/v1/' ),
			// Adresse des grilles fixée ici (jamais lue dans la page, où un auteur pourrait la changer).
			'products' => esc_url_raw( rest_url( Tabula_REST::NS . '/products' ) ),
			'nonce'   => wp_create_nonce( 'wc_store_api' ),
			'fragments' => WC_AJAX::get_endpoint( 'get_refreshed_fragments' ),
			'drawer'  => (bool) $s['drawer'],
			'cartUrl' => wc_get_cart_url(),
			'i18n'    => [
				'added'  => __( 'Ajouté au panier', 'tabula' ),
				'choose' => __( 'Choisissez une option', 'tabula' ),
				'error'  => __( 'Impossible d’ajouter ce produit pour le moment.', 'tabula' ),
			],
		] );
	}

	/**
	 * Variables de la charte sur toutes les pages : les pages WooCommerce ne sont pas des pages
	 * Elementor, elles n'ont donc pas les variables globales d'Elementor.
	 */
	public static function variables_css(): string {
		$r   = Tabula_Presets::resolve( Tabula_Design_System::get_style() );
		$css = '';
		foreach ( $r['colors'] as $role => $value ) {
			$css .= '--' . $role . ':' . $value . ';';
		}
		foreach ( $r['fonts'] as $role => $family ) {
			$css .= '--' . $role . ':"' . str_replace( '"', '', (string) $family ) . '";';
		}
		// Proportion des photos produit (Tabula › Boutique) : cartes, catalogue et galerie de la fiche.
		$css .= '--tb-card-ratio:' . str_replace( '/', ' / ', (string) self::settings()['card']['ratio'] ) . ';';
		return ':root{' . $css . '}';
	}

	/** Prix lisible : « 29,90 € ». */
	public static function money( $amount ): string {
		return self::plain( wc_price( (float) $amount ) );
	}

	/** Montant dans un texte (« dès 60 € ») : sans centimes quand il est rond. */
	public static function money_short( $amount ): string {
		$amount = (float) $amount;
		return floor( $amount ) === $amount ? self::plain( wc_price( $amount, [ 'decimals' => 0 ] ) ) : self::money( $amount );
	}

	/** HTML de WooCommerce (prix, adresses) en texte simple, entités décodées. */
	public static function plain( $html ): string {
		return trim( html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' ) );
	}
}
