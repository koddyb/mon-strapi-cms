<?php
/**
 * Installation et réglages de WooCommerce pour une boutique française, sans l'assistant
 * de WooCommerce : devise, formats, livraison, paiements, pages, e-mails aux couleurs.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Shop_Setup {

	const PLUGIN = 'woocommerce/woocommerce.php';

	/** Types de boutique proposés par l'assistant (produits d'exemple et catégories). */
	public static function kinds(): array {
		return [
			'velos'     => __( 'Vélos et accessoires', 'tabula' ),
			'mode'      => __( 'Mode et accessoires', 'tabula' ),
			'maison'    => __( 'Maison et décoration', 'tabula' ),
			'beaute'    => __( 'Beauté et bien-être', 'tabula' ),
			'epicerie'  => __( 'Épicerie et boissons', 'tabula' ),
			'artisanat' => __( 'Artisanat et créations', 'tabula' ),
			'autre'     => __( 'Autre', 'tabula' ),
		];
	}

	/**
	 * Pays proposés en premier (public francophone) : nom, préposition (« en France », « au Maroc »),
	 * devise, symbole et format des prix à la française, pays européen (zone « Europe »). Les autres
	 * pays prennent la devise et les formats de WooCommerce. « CA:QC » : boutique au Québec, qui livre le Canada.
	 */
	const MARKETS = [
		'FR'    => [ 'France', 'en France', 'EUR', '€', 'right_space', ' ', ',', 2, true ],
		'BE'    => [ 'Belgique', 'en Belgique', 'EUR', '€', 'right_space', ' ', ',', 2, true ],
		'CH'    => [ 'Suisse', 'en Suisse', 'CHF', 'CHF', 'right_space', '’', '.', 2, true ],
		'LU'    => [ 'Luxembourg', 'au Luxembourg', 'EUR', '€', 'right_space', ' ', ',', 2, true ],
		'MC'    => [ 'Monaco', 'à Monaco', 'EUR', '€', 'right_space', ' ', ',', 2, true ],
		'CA:QC' => [ 'Québec (Canada)', 'au Canada', 'CAD', '$', 'right_space', ' ', ',', 2, false ],
		'MA'    => [ 'Maroc', 'au Maroc', 'MAD', 'DH', 'right_space', ' ', ',', 2, false ],
		'DZ'    => [ 'Algérie', 'en Algérie', 'DZD', 'DA', 'right_space', ' ', ',', 2, false ],
		'TN'    => [ 'Tunisie', 'en Tunisie', 'TND', 'DT', 'right_space', ' ', ',', 3, false ],
		'SN'    => [ 'Sénégal', 'au Sénégal', 'XOF', 'FCFA', 'right_space', ' ', ',', 0, false ],
		'CI'    => [ 'Côte d’Ivoire', 'en Côte d’Ivoire', 'XOF', 'FCFA', 'right_space', ' ', ',', 0, false ],
		'CM'    => [ 'Cameroun', 'au Cameroun', 'XAF', 'FCFA', 'right_space', ' ', ',', 0, false ],
	];

	/** Symboles à la française pour les devises que WooCommerce écrit en alphabet arabe ou en « CFA ». */
	const SYMBOLS = [ 'MAD' => 'DH', 'DZD' => 'DA', 'TND' => 'DT', 'XOF' => 'FCFA', 'XAF' => 'FCFA', 'CDF' => 'FC', 'GNF' => 'FG', 'MGA' => 'Ar', 'HTG' => 'G', 'BIF' => 'FBu', 'RWF' => 'FRw', 'DJF' => 'Fdj', 'KMF' => 'FC', 'XPF' => 'F CFP', 'MRU' => 'UM', 'LBP' => 'L.L.' ];

	/** Pays francophones : prix présentés à la française (« 1 234,50 FC »), même hors de la liste ci-dessus. */
	const FRANCOPHONE = [ 'BJ', 'BF', 'BI', 'CF', 'CG', 'CD', 'DJ', 'GA', 'GN', 'GQ', 'HT', 'KM', 'MG', 'ML', 'MR', 'NE', 'RW', 'TD', 'TG', 'VU', 'SC', 'MU', 'LB', 'RE', 'GP', 'MQ', 'GF', 'YT', 'PM', 'BL', 'MF', 'NC', 'PF', 'WF', 'TF' ];

	/** Ordre de grandeur des prix par devise : frais de livraison proposés et produits d'exemple. */
	const FACTORS = [
		'EUR' => 1, 'CHF' => 1, 'CAD' => 1.5, 'USD' => 1.1, 'GBP' => 0.9, 'MAD' => 10, 'DZD' => 150, 'TND' => 3.5, 'XOF' => 650, 'XAF' => 650,
		'XPF' => 120, 'HTG' => 140, 'CDF' => 3000, 'GNF' => 9000, 'MGA' => 5000, 'MUR' => 50, 'RWF' => 1500, 'BIF' => 3000, 'DJF' => 190, 'KMF' => 490,
		'JPY' => 160, 'CNY' => 8, 'INR' => 90, 'BRL' => 6, 'MXN' => 20, 'AUD' => 1.6, 'NZD' => 1.8, 'SEK' => 11, 'NOK' => 11.5, 'DKK' => 7.5,
		'PLN' => 4.3, 'CZK' => 25, 'HUF' => 400, 'RON' => 5, 'BGN' => 2, 'TRY' => 35, 'AED' => 4, 'SAR' => 4, 'QAR' => 4, 'EGP' => 50,
		'NGN' => 1600, 'ZAR' => 20, 'KES' => 140, 'GHS' => 15, 'ILS' => 4, 'THB' => 38, 'SGD' => 1.45, 'HKD' => 8.5, 'KRW' => 1450, 'ARS' => 1000,
		'CLP' => 1000, 'COP' => 4300, 'PEN' => 4, 'UAH' => 45, 'RUB' => 100, 'LBP' => 95000, 'VND' => 27000, 'IDR' => 17000, 'PHP' => 63, 'MYR' => 5,
	];

	/** Pays d'Europe (Union européenne et voisins) : la zone « Europe » leur est proposée. */
	const EUROPE = [ 'AT', 'BE', 'BG', 'CY', 'CZ', 'DE', 'DK', 'EE', 'ES', 'FI', 'FR', 'GR', 'HR', 'HU', 'IE', 'IT', 'LT', 'LU', 'LV', 'MT', 'NL', 'PL', 'PT', 'RO', 'SE', 'SI', 'SK', 'CH', 'MC', 'LI', 'NO', 'IS', 'AD' ];

	/**
	 * Tous les pays de WooCommerce (nom en français, devise, symbole, format, unités), connus avant même
	 * l'installation de WooCommerce : includes/shop/countries-data.php, généré depuis WooCommerce.
	 */
	public static function countries(): array {
		static $list = null;
		if ( null === $list ) {
			$list = (array) include __DIR__ . '/countries-data.php';
		}
		return $list;
	}

	/** Code pays accepté : un pays de WooCommerce, ou « CA:QC » (Québec). */
	public static function valid_country( string $code ): string {
		$code = strtoupper( trim( $code ) );
		if ( isset( self::MARKETS[ $code ] ) || isset( self::countries()[ $code ] ) ) {
			return $code;
		}
		// Région d'un pays (« US:CA », réglage de WooCommerce) : gardée telle quelle.
		return preg_match( '/^([A-Z]{2}):[A-Z0-9-]{1,6}$/', $code, $m ) && isset( self::countries()[ $m[1] ] ) ? $code : '';
	}

	/**
	 * Pays du site d'après les réglages de WordPress (Réglages › Général) : WordPress n'a pas de
	 * champ « pays », mais son fuseau horaire (« Casablanca », « Bruxelles »…) et sa langue
	 * (« fr_BE », « de_CH »…) le disent. Une boutique WooCommerce déjà réglée garde son pays.
	 */
	public static function guess_country(): string {
		$fr = 0 === strpos( get_locale(), 'fr' );
		// 1. Pays déjà réglé dans WooCommerce (autre que sa valeur d'origine, les États-Unis).
		$wc = (string) get_option( 'woocommerce_default_country', '' );
		if ( $wc && 'US' !== substr( $wc, 0, 2 ) ) {
			if ( 'CA' === substr( $wc, 0, 2 ) ) {
				return $fr ? 'CA:QC' : 'CA';
			}
			$wc = isset( self::MARKETS[ $wc ] ) ? $wc : substr( $wc, 0, 2 );
			if ( self::valid_country( $wc ) ) {
				return $wc;
			}
		}
		// 2. Fuseau horaire nommé d'après une ville : PHP connaît son pays (tous les pays).
		$tz = (string) get_option( 'timezone_string' );
		if ( $tz ) {
			try {
				$cc = strtoupper( (string) ( ( new DateTimeZone( $tz ) )->getLocation()['country_code'] ?? '' ) );
			} catch ( Exception $e ) {
				$cc = '';
			}
			if ( 'CA' === $cc ) {
				return $fr ? 'CA:QC' : 'CA'; // Site en français au Canada : le Québec.
			}
			if ( $cc && isset( self::countries()[ $cc ] ) ) {
				return $cc;
			}
		}
		// 3. Langue du site avec sa région (« fr_BE », « de_CH », « en_GB »…).
		if ( preg_match( '/^[a-z]{2,3}_([A-Z]{2})/', get_locale(), $m ) ) {
			if ( 'CA' === $m[1] ) {
				return $fr ? 'CA:QC' : 'CA';
			}
			if ( isset( self::countries()[ $m[1] ] ) ) {
				return $m[1];
			}
		}
		return 'FR';
	}

	/**
	 * Tout ce qu'il faut savoir du pays de la boutique : code WooCommerce (« CA:QC »), pays, nom,
	 * préposition, devise, symbole, format, zone de livraison du pays, Europe ou non, ordre de grandeur des prix.
	 */
	public static function market( string $code = '' ): array {
		$code    = self::valid_country( $code ?: (string) ( get_option( 'tabula_shop_plan', [] )['country'] ?? '' ) ) ?: 'FR';
		$country = substr( $code, 0, 2 );
		$data    = self::countries()[ $country ] ?? [ $country, 'EUR', '€', 'right_space', ' ', ',', 2, 'kg', 'cm' ];
		[ $name, $cur, $sym, $pos, $th, $dec, $nd ] = $data;
		$place = '';
		$eu    = in_array( $country, self::EUROPE, true );
		if ( in_array( $country, self::FRANCOPHONE, true ) ) {
			[ $pos, $th, $dec ] = [ 'right_space', ' ', ',' ];
		}
		if ( isset( self::MARKETS[ $code ] ) ) { // Pays francophones : formats et symboles à la française.
			[ $name, $place, $cur, $sym, $pos, $th, $dec, $nd, $eu ] = self::MARKETS[ $code ];
		}
		$sym = self::SYMBOLS[ $cur ] ?? $sym;
		return [
			'code'      => $code,
			'country'   => $country,
			'name'      => $name,
			'zone'      => 'CA:QC' === $code ? 'Canada' : $name,
			'place'     => $place,
			'currency'  => $cur,
			'symbol'    => $sym,
			'pos'       => $pos,
			'thousand'  => $th,
			'decimal'   => $dec,
			'decimals'  => (int) $nd,
			'europe'    => (bool) $eu,
			'factor'    => (float) ( self::FACTORS[ $cur ] ?? 1 ),
			'weight'    => (string) ( $data[7] ?? 'kg' ),
			'dimension' => (string) ( $data[8] ?? 'cm' ),
		];
	}

	/** Montant pensé en euros, dans l'ordre de grandeur d'une autre devise, arrondi proprement. */
	public static function scale( float $eur, string $currency ): float {
		$f = (float) ( self::FACTORS[ $currency ] ?? 1 );
		if ( 1.0 === $f || $eur <= 0 ) {
			return $eur;
		}
		$v = $eur * $f;
		$step = $v >= 10000 ? 500 : ( $v >= 1000 ? 50 : ( $v >= 100 ? 5 : ( $f >= 5 ? 1 : 0.1 ) ) );
		return round( round( $v / $step ) * $step, 2 );
	}

	/** Tous les pays pour l'assistant (le Québec à part : formats québécois, livraison dans tout le Canada). */
	public static function markets_for_admin(): array {
		$out = [];
		foreach ( array_merge( array_keys( self::countries() ), [ 'CA:QC' ] ) as $code ) {
			$m     = self::market( $code );
			$out[] = [ 'code' => $code, 'name' => 'CA:QC' === $code ? 'Canada — Québec' : $m['name'], 'place' => $m['place'], 'currency' => $m['currency'], 'symbol' => $m['symbol'], 'europe' => $m['europe'], 'factor' => $m['factor'] ];
		}
		return $out;
	}

	public static function default_plan( string $country = '' ): array {
		$country = self::valid_country( $country ) ?: self::guess_country();
		$cur     = self::market( $country )['currency'];
		return [
			'country'  => $country, // Pays de la boutique : devise, formats, zone de livraison.
			'kind'     => 'velos',
			'flat'     => self::scale( 4.90, $cur ),
			'free'     => self::scale( 60, $cur ),
			'pickup'   => false,
			'eu'       => false, // Europe : Union européenne et Suisse.
			'eu_flat'  => self::scale( 12.90, $cur ),
			'eu_free'  => 0,
			'world'    => false, // Reste du monde.
			'world_flat' => self::scale( 24.90, $cur ),
			'bacs'     => false, // Virement : à activer au besoin (Tabula › Réglages).
			'cod'      => false,
			'card'     => 'woopayments', // Carte bancaire : WooPayments (le plus simple), Stripe ou aucune.
			'samples'  => true,
		];
	}

	public static function sanitize_plan( array $raw ): array {
		// Anciens plans sans pays : la France (réglage d'origine), jamais un pays deviné après coup.
		$country = self::valid_country( (string) ( $raw['country'] ?? '' ) ) ?: ( $raw ? 'FR' : '' );
		$d       = self::default_plan( $country );
		return [
			'country' => $d['country'],
			'kind'    => isset( self::kinds()[ $raw['kind'] ?? '' ] ) ? $raw['kind'] : $d['kind'],
			'flat'    => max( 0, round( (float) str_replace( ',', '.', (string) ( $raw['flat'] ?? $d['flat'] ) ), 2 ) ),
			'free'    => max( 0, round( (float) str_replace( ',', '.', (string) ( $raw['free'] ?? $d['free'] ) ), 2 ) ),
			'pickup'  => ! empty( $raw['pickup'] ),
			'eu'      => ! empty( $raw['eu'] ),
			'eu_flat' => self::amount( $raw['eu_flat'] ?? $d['eu_flat'] ),
			'eu_free' => self::amount( $raw['eu_free'] ?? $d['eu_free'] ),
			'world'   => ! empty( $raw['world'] ),
			'world_flat' => self::amount( $raw['world_flat'] ?? $d['world_flat'] ),
			'bacs'    => isset( $raw['bacs'] ) ? ! empty( $raw['bacs'] ) : $d['bacs'],
			'cod'     => ! empty( $raw['cod'] ),
			// Anciens plans : « stripe » (vrai / faux) avant le choix du fournisseur.
			'card'    => in_array( $raw['card'] ?? '', [ 'woopayments', 'stripe', 'none' ], true ) ? $raw['card'] : ( isset( $raw['stripe'] ) ? ( $raw['stripe'] ? 'stripe' : 'none' ) : $d['card'] ),
			'samples' => ! isset( $raw['samples'] ) || ! empty( $raw['samples'] ),
		];
	}

	/** Montant saisi (« 4,90 ») en nombre positif à deux décimales. */
	private static function amount( $v ): float {
		return max( 0, round( (float) str_replace( ',', '.', (string) $v ), 2 ) );
	}

	/** Installe et active WooCommerce (étape « woocommerce » de l'assistant). */
	public static function install() {
		$r = Tabula_Installer::ensure_plugin( 'woocommerce', self::PLUGIN );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		// L'assistant de WooCommerce ne s'ouvre pas : Tabula s'occupe des réglages.
		update_option( 'woocommerce_onboarding_profile', [ 'skipped' => true, 'completed' => true ] );
		update_option( 'woocommerce_task_list_hidden', 'yes' );
		update_option( 'woocommerce_extended_task_list_hidden', 'yes' );
		update_option( 'woocommerce_show_marketplace_suggestions', 'no' );
		update_option( 'woocommerce_allow_tracking', 'no' );
		delete_transient( '_wc_activation_redirect' );
		return true;
	}

	/** Extensions de paiement par carte (wordpress.org) : dossier => fichier principal. */
	const CARD_PLUGINS = [
		'woopayments' => [ 'woocommerce-payments', 'woocommerce-payments/woocommerce-payments.php', 'WooPayments' ],
		'stripe'      => [ 'woocommerce-gateway-stripe', 'woocommerce-gateway-stripe/woocommerce-gateway-stripe.php', 'Stripe' ],
	];

	/**
	 * Paiement par carte : WooPayments (paiement intégré à WooCommerce, activé ensuite en quelques
	 * minutes depuis WordPress) ou l'extension officielle Stripe (compte Stripe à connecter).
	 */
	public static function install_card( string $provider = '' ) {
		$provider = isset( self::CARD_PLUGINS[ $provider ] ) ? $provider : self::card_provider();
		[ $slug, $file ] = self::CARD_PLUGINS[ $provider ];
		return Tabula_Installer::ensure_plugin( $slug, $file );
	}

	/** Ancien nom (Tabula › Boutique « Installer Stripe »). */
	public static function install_stripe() {
		return self::install_card( 'stripe' );
	}

	/** Fournisseur de la carte bancaire : celui du plan, sinon celui qui est actif (WooPayments d'abord). */
	public static function card_provider(): string {
		$card = self::sanitize_plan( (array) get_option( 'tabula_shop_plan', [] ) )['card'];
		if ( isset( self::CARD_PLUGINS[ $card ] ) ) {
			return $card;
		}
		return class_exists( 'WC_Stripe' ) && ! class_exists( 'WC_Payments' ) ? 'stripe' : 'woopayments';
	}

	/**
	 * Réglages de la boutique (étape « shop »).
	 *
	 * @param array $shop Plan boutique (sanitize_plan).
	 * @param array $site Identité (name, email, address).
	 */
	public static function configure( array $shop, array $site ): array {
		// Adresses en français : /produit/…, /categorie/….
		update_option( 'woocommerce_permalinks', array_merge( (array) get_option( 'woocommerce_permalinks', [] ), [ 'product_base' => 'produit', 'category_base' => 'categorie', 'tag_base' => 'etiquette' ] ) );
		update_option( 'rewrite_rules', '' );
		if ( ! Tabula_Shop::active() ) {
			return [ 'message' => __( 'WooCommerce n’est pas actif', 'tabula' ) ];
		}
		$done = [];

		// Pays de la boutique : devise et formats (« 1 234,50 € », « 1’234.50 CHF », « 25 000 FCFA »).
		$m    = self::market( (string) ( $shop['country'] ?? '' ) );
		$opts = [
			'woocommerce_default_country'             => $m['code'],
			'woocommerce_currency'                    => $m['currency'],
			'woocommerce_currency_pos'                => $m['pos'],
			'woocommerce_price_thousand_sep'          => $m['thousand'],
			'woocommerce_price_decimal_sep'           => $m['decimal'],
			'woocommerce_price_num_decimals'          => $m['decimals'],
			'woocommerce_weight_unit'                 => $m['weight'],
			'woocommerce_dimension_unit'              => $m['dimension'],
			'woocommerce_allowed_countries'           => 'specific',
			'woocommerce_specific_allowed_countries'  => [ $m['country'] ], // Puis selon les zones livrées (shipping()).
			'woocommerce_ship_to_countries'           => '',
			'woocommerce_calc_taxes'                  => 'no',
			'woocommerce_prices_include_tax'          => 'yes',
			'woocommerce_enable_guest_checkout'       => 'yes',
			'woocommerce_enable_checkout_login_reminder' => 'yes',
			'woocommerce_enable_signup_and_login_from_checkout' => 'yes',
			'woocommerce_enable_myaccount_registration' => 'yes',
			'woocommerce_registration_generate_password' => 'yes',
			'woocommerce_enable_reviews'              => 'no', // Avis clients désactivés au départ (WooCommerce › Réglages › Produits).
			'woocommerce_review_rating_verification_required' => 'no',
			'woocommerce_enable_ajax_add_to_cart'     => 'yes',
			'woocommerce_cart_redirect_after_add'     => 'no',
			'woocommerce_manage_stock'                => 'yes',
			'woocommerce_notify_low_stock_amount'     => 3,
			'woocommerce_coming_soon'                 => 'no',
			'woocommerce_store_pages_only'            => 'no',
			'woocommerce_catalog_columns'             => 3,
			'woocommerce_thumbnail_cropping'          => 'custom',
			'woocommerce_thumbnail_cropping_custom_width'  => 4,
			'woocommerce_thumbnail_cropping_custom_height' => 5,
			'woocommerce_single_image_width'          => 900,
			'woocommerce_thumbnail_image_width'       => 600,
		];
		foreach ( $opts as $k => $v ) {
			update_option( $k, $v );
		}
		if ( ! empty( $site['address'] ) ) {
			update_option( 'woocommerce_store_address', $site['address'] );
		}
		update_option( 'woocommerce_email_from_name', $site['name'] ?: get_bloginfo( 'name' ) );
		if ( ! empty( $site['email'] ) && is_email( $site['email'] ) ) {
			update_option( 'woocommerce_email_from_address', $site['email'] );
		}
		self::email_colors();
		$done[] = __( 'devise et formats', 'tabula' );

		$done[] = self::shipping( $shop );
		$done[] = self::payments( $shop );
		self::shop_pages();
		$done[] = self::filters();
		$done[] = self::below_sections();
		$done[] = self::welcome_coupon();
		update_option( 'tabula_shop_plan', $shop, false );
		return [ 'message' => ucfirst( implode( ', ', array_filter( $done ) ) ) ];
	}

	/**
	 * Code BIENVENUE10 annoncé par la section « Offre de bienvenue » du modèle de base : −10 %, une fois
	 * par client, non cumulable. Modifiable ou supprimable dans Tabula › Produits › Codes promo.
	 */
	public static function welcome_coupon(): string {
		global $wpdb;
		$exists = $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE LOWER(post_title) = 'bienvenue10' AND post_type = 'shop_coupon' AND post_status <> 'auto-draft' LIMIT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $exists || ! class_exists( 'WC_Coupon' ) ) {
			return '';
		}
		$c = new WC_Coupon();
		$c->set_code( 'bienvenue10' );
		$c->set_discount_type( 'percent' );
		$c->set_amount( 10 );
		$c->set_usage_limit_per_user( 1 );
		$c->set_individual_use( true );
		$c->set_description( __( 'Offre de bienvenue (section « Offre de bienvenue » du site).', 'tabula' ) );
		$c->save();
		update_option( 'woocommerce_enable_coupons', 'yes' );
		return $c->get_id() ? __( 'code promo BIENVENUE10', 'tabula' ) : '';
	}

	/** Sections de la bibliothèque posées par défaut sous toutes les fiches produits. */
	const BELOW = [ 'benefice-pourquoi-numeros', 'temoin-liste', 'aide-carte-centre' ];

	/**
	 * Sections communes sous les fiches produits (« Pourquoi nous », avis clients, questions fréquentes) :
	 * une section commune Elementor créée une fois et choisie dans les réglages, modifiable dans
	 * Elementor et remplaçable dans Personnaliser › WooCommerce › Produit (ou Tabula › Apparence).
	 */
	public static function below_sections(): string {
		$s   = Tabula_Shop::settings();
		$cur = (int) ( $s['product']['below'] ?? 0 );
		if ( ( $cur && in_array( get_post_status( $cur ), [ 'publish', 'private' ], true ) ) || ! Tabula::elementor_ready() ) {
			return '';
		}
		$els = [];
		foreach ( self::BELOW as $block ) {
			$els = array_merge( $els, (array) Tabula_Library::block( $block, [ 'media' => 'attach' ] ) );
		}
		if ( ! $els ) {
			return '';
		}
		// Page privée « Fiche produit » : rangée dans Pages, modifiable avec Elementor, invisible des
		// visiteurs à son adresse ; son contenu s'affiche sous chaque fiche produit.
		$id = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'private', 'post_title' => __( 'Fiche produit', 'tabula' ) ] );
		if ( ! $id || is_wp_error( $id ) ) {
			return '';
		}
		Tabula_Shop_Templates::mark_product_page( (int) $id );
		if ( defined( 'ELEMENTOR_VERSION' ) ) {
			update_post_meta( $id, '_elementor_version', ELEMENTOR_VERSION );
		}
		// Déjà sur une fiche : le bouton du comparatif mène à toute la boutique.
		$els      = (array) json_decode( str_replace( '"Voir le produit"', '"' . esc_js( __( 'Voir toute la boutique', 'tabula' ) ) . '"', (string) wp_json_encode( $els, JSON_UNESCAPED_UNICODE ) ), true );
		$els      = Tabula_Spacing::join( $els );
		$document = \Elementor\Plugin::$instance->documents->get( $id, false );
		if ( $document ) {
			$document->save( [ 'elements' => $els ] );
		} else {
			update_post_meta( $id, '_elementor_data', wp_slash( (string) wp_json_encode( $els ) ) );
		}
		$s['product']['below'] = (int) $id;
		Tabula_Shop::save( $s );
		update_option( 'tabula_shop_below_done', 1, false );
		return __( 'sections sous les fiches produits', 'tabula' );
	}

	/** Boutiques créées avant : les sections communes sont posées une fois (si aucune n'est choisie). */
	public static function below_upgrade(): void {
		if ( ! get_option( Tabula_Setup::OPTION_DONE ) || ! Tabula_Shop::active() ) {
			return;
		}
		if ( ! get_option( 'tabula_shop_below_done' ) ) {
			update_option( 'tabula_shop_below_done', 1, false );
			self::below_sections();
		}
		// 1.5.6 : la section commune créée par Tabula devient la page privée « Fiche produit » (même
		// contenu, mêmes retouches), pour la retrouver dans Pages.
		if ( ! get_option( 'tabula_shop_below_page' ) ) {
			update_option( 'tabula_shop_below_page', 1, false );
			$id = (int) ( Tabula_Shop::settings()['product']['below'] ?? 0 );
			if ( $id && Tabula_Shop_Templates::BLOC_TYPE === get_post_type( $id ) && __( 'Sous les fiches produits', 'tabula' ) === get_the_title( $id ) ) {
				set_post_type( $id, 'page' );
				wp_update_post( [ 'ID' => $id, 'post_status' => 'private', 'post_title' => __( 'Fiche produit', 'tabula' ) ] );
				Tabula_Shop_Templates::mark_product_page( $id );
			}
		}
	}

	/**
	 * Filtres du catalogue : widgets natifs de WooCommerce dans la barre latérale « WooCommerce »
	 * d'Astra (Apparence › Widgets), posés une seule fois quand elle est vide : filtres actifs,
	 * catégories, prix, attributs globaux (taille, couleur… créés dans Produits › Attributs), note.
	 */
	public static function filters(): string {
		$sidebars = (array) get_option( 'sidebars_widgets', [] );
		if ( ! empty( $sidebars['astra-woo-shop-sidebar'] ) ) {
			return '';
		}
		$sidebars['astra-woo-shop-sidebar'] = [];
		$add = function ( string $base, array $settings ) use ( &$sidebars ) {
			$all = (array) get_option( 'widget_' . $base, [] );
			$n   = 1 + max( array_merge( [ 1 ], array_filter( array_keys( $all ), 'is_int' ) ) );
			$all[ $n ]          = $settings;
			$all['_multiwidget'] = 1;
			update_option( 'widget_' . $base, $all );
			$sidebars['astra-woo-shop-sidebar'][] = $base . '-' . $n;
		};
		$add( 'woocommerce_layered_nav_filters', [ 'title' => __( 'Filtres actifs', 'tabula' ) ] );
		$add( 'woocommerce_product_categories', [ 'title' => __( 'Catégories', 'tabula' ), 'orderby' => 'order', 'dropdown' => 0, 'count' => 1, 'hierarchical' => 1, 'show_children_only' => 0, 'hide_empty' => 1, 'max_depth' => '' ] );
		$add( 'woocommerce_price_filter', [ 'title' => __( 'Prix', 'tabula' ) ] );
		foreach ( wc_get_attribute_taxonomies() as $tax ) {
			$add( 'woocommerce_layered_nav', [ 'title' => $tax->attribute_label, 'attribute' => $tax->attribute_name, 'display_type' => 'list', 'query_type' => 'and' ] );
		}
		$add( 'woocommerce_rating_filter', [ 'title' => __( 'Note', 'tabula' ) ] );
		update_option( 'sidebars_widgets', $sidebars );
		return __( 'filtres de la boutique', 'tabula' );
	}

	/**
	 * Tri « Ordre des catégories » du widget Catégories : WooCommerce le demande avec meta_key 'order',
	 * ce qui écarte toute catégorie jamais glissée dans Produits › Catégories (« Aucune catégorie de produit »).
	 * menu_order garde le même ordre sans écarter celles qui n'en ont pas (listées en tête, par nom).
	 */
	public static function cats_widget_order( $args ) {
		if ( is_array( $args ) && 'meta_value_num' === ( $args['orderby'] ?? '' ) && 'order' === ( $args['meta_key'] ?? '' ) ) {
			unset( $args['meta_key'] );
			$args['orderby'] = 'menu_order';
		}
		return $args;
	}

	/** Chaque nouvelle catégorie reçoit un ordre, à la suite des autres (WooCommerce ne l'enregistre qu'au glisser-déposer). */
	public static function cat_order( $term_id ): void {
		$term_id = (int) $term_id;
		if ( '' !== get_term_meta( $term_id, 'order', true ) ) {
			return;
		}
		$max = -1;
		foreach ( get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false, 'fields' => 'ids', 'exclude' => [ $term_id ] ] ) as $id ) {
			$o = get_term_meta( $id, 'order', true );
			if ( '' !== $o ) {
				$max = max( $max, (int) $o );
			}
		}
		update_term_meta( $term_id, 'order', $max + 1 );
	}

	/** Une fois par site : un ordre pour les catégories déjà créées sans (par nom, après les autres). */
	public static function cats_order_upgrade(): void {
		if ( get_option( 'tabula_cats_order' ) ) {
			return;
		}
		$ids = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false, 'fields' => 'ids', 'orderby' => 'name', 'meta_query' => [ [ 'key' => 'order', 'compare' => 'NOT EXISTS' ] ] ] ); // phpcs:ignore WordPress.DB.SlowDBQuery
		foreach ( is_array( $ids ) ? $ids : [] as $id ) {
			self::cat_order( $id );
		}
		update_option( 'tabula_cats_order', 1, false );
	}

	/**
	 * Filtre d'un attribut global (taille, couleur…) ajouté à la barre latérale du catalogue, avant
	 * le filtre par note, s'il n'y est pas déjà. Rien si la barre est vide : les filtres ont été
	 * retirés volontairement (Apparence › Widgets).
	 */
	public static function filter_widget( string $attribute, string $label ): void {
		$sidebars = (array) get_option( 'sidebars_widgets', [] );
		$list     = (array) ( $sidebars['astra-woo-shop-sidebar'] ?? [] );
		if ( ! $list ) {
			return;
		}
		$all = (array) get_option( 'widget_woocommerce_layered_nav', [] );
		foreach ( $list as $wid ) {
			if ( preg_match( '/^woocommerce_layered_nav-(\d+)$/', (string) $wid, $m ) && ( $all[ (int) $m[1] ]['attribute'] ?? '' ) === $attribute ) {
				return;
			}
		}
		$n         = 1 + max( array_merge( [ 1 ], array_filter( array_keys( $all ), 'is_int' ) ) );
		$all[ $n ] = [ 'title' => $label, 'attribute' => $attribute, 'display_type' => 'list', 'query_type' => 'and' ];
		$all['_multiwidget'] = 1;
		update_option( 'widget_woocommerce_layered_nav', $all );
		$at = count( $list );
		foreach ( $list as $i => $wid ) {
			if ( 0 === strpos( (string) $wid, 'woocommerce_rating_filter-' ) ) {
				$at = $i;
				break;
			}
		}
		array_splice( $list, $at, 0, [ 'woocommerce_layered_nav-' . $n ] );
		$sidebars['astra-woo-shop-sidebar'] = array_values( $list );
		update_option( 'sidebars_widgets', $sidebars );
	}

	/**
	 * Expéditeur des e-mails de WooCommerce au moment de l'envoi : une adresse d'un autre domaine que
	 * le site (Gmail, Outlook… saisie dans l'assistant) devient « noreply@ » + domaine du site, sinon
	 * les messages partis du serveur échouent aux contrôles SPF/DMARC et finissent en indésirables.
	 * Une adresse du domaine du site (contact@maboutique.fr) est gardée telle quelle.
	 */
	public static function email_from( $from ) {
		$sender = Tabula_Forms::sender();
		if ( 0 !== strpos( $sender, 'noreply@' ) ) {
			return $from; // Site local : rien à protéger.
		}
		$domain = substr( $sender, 8 );
		$own    = strtolower( (string) substr( (string) strrchr( (string) $from, '@' ), 1 ) );
		if ( $own === $domain || ( '' !== $own && substr( $own, -strlen( '.' . $domain ) ) === '.' . $domain ) ) {
			return $from;
		}
		return $sender;
	}

	/**
	 * Expéditeur remplacé par noreply@ : les clients qui répondent à un e-mail (confirmation de
	 * commande, expédition…) écrivent à l'adresse de la boutique (« Répondre à »). Les e-mails pour
	 * la boutique gardent la réponse au client que WooCommerce y met déjà.
	 */
	public static function email_headers( $headers, $id = '', $object = null, $email = null ) {
		$reply = (string) get_option( 'woocommerce_email_from_address' );
		if ( ! is_string( $headers ) || ! is_email( $reply ) || self::email_from( $reply ) === $reply ) {
			return $headers;
		}
		$name = wp_specialchars_decode( (string) get_option( 'woocommerce_email_from_name', get_bloginfo( 'name' ) ), ENT_QUOTES );
		$line = 'Reply-To: ' . ( $name ? '"' . str_replace( '"', '', $name ) . '" ' : '' ) . '<' . $reply . '>';
		// WooCommerce fait déjà répondre « à l'expéditeur » sur les e-mails clients : devenu noreply@,
		// cette réponse va à la boutique. Une réponse au client (e-mails pour la boutique) reste.
		if ( preg_match( '/^Reply-To:.*$/mi', $headers, $m ) ) {
			return false !== stripos( $m[0], Tabula_Forms::sender() ) ? str_replace( $m[0], $line, $headers ) : $headers;
		}
		return $headers . $line . "\r\n";
	}

	/** E-mails de commande aux couleurs de la charte, avec le logo. */
	public static function email_colors(): void {
		$r = Tabula_Presets::resolve( Tabula_Design_System::get_style() )['colors'];
		$base = $r['tb-accent'] ?? '#111111';
		// Fond de l'en-tête : la couleur de marque si le texte blanc y reste lisible, sinon la couleur de texte.
		if ( self::luminance( $base ) > 0.45 ) {
			$base = $r['tb-ink'] ?? '#111111';
		}
		update_option( 'woocommerce_email_base_color', $base );
		update_option( 'woocommerce_email_background_color', '#F4F4F2' );
		update_option( 'woocommerce_email_body_background_color', '#FFFFFF' );
		update_option( 'woocommerce_email_text_color', $r['tb-ink'] ?? '#1A1A1A' );
		$logo = Tabula_Brand::logo_id();
		update_option( 'woocommerce_email_header_image', $logo ? (string) wp_get_attachment_image_url( $logo, 'medium' ) : '' );
		update_option( 'woocommerce_email_footer_text', '{site_title}' );
	}

	private static function luminance( string $hex ): float {
		$hex = ltrim( $hex, '#' );
		if ( 6 !== strlen( $hex ) ) {
			return 0;
		}
		$c = array_map( function ( $i ) use ( $hex ) {
			$v = hexdec( substr( $hex, $i, 2 ) ) / 255;
			return $v <= 0.03928 ? $v / 12.92 : ( ( $v + 0.055 ) / 1.055 ) ** 2.4;
		}, [ 0, 2, 4 ] );
		return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
	}

	/** Zone « France » : forfait, livraison offerte dès un montant, retrait sur place. */
	/**
	 * Zones d'expédition de WooCommerce : France, Europe (Union européenne et Suisse) et
	 * reste du monde, chacune avec son prix ; les pays de vente suivent les zones livrées.
	 */
	public static function shipping( array $shop ): string {
		if ( ! class_exists( 'WC_Shipping_Zone' ) ) {
			return '';
		}
		$shop = array_merge( self::default_plan(), $shop );
		$find = function ( string $name ) {
			foreach ( WC_Shipping_Zones::get_zones() as $z ) {
				if ( $name === $z['zone_name'] ) {
					return new WC_Shipping_Zone( $z['id'] );
				}
			}
			return null;
		};
		// Méthodes d'une zone remplacées par celles du plan.
		$methods = function ( WC_Shipping_Zone $zone, float $flat, float $free, bool $pickup ) {
			foreach ( $zone->get_shipping_methods() as $m ) {
				$zone->delete_shipping_method( $m->instance_id );
			}
			$add = function ( string $type, array $settings ) use ( $zone ) {
				$id = $zone->add_shipping_method( $type );
				if ( $id ) {
					update_option( 'woocommerce_' . $type . '_' . $id . '_settings', $settings );
				}
			};
			$add( 'flat_rate', [ 'title' => __( 'Livraison à domicile', 'tabula' ), 'tax_status' => 'none', 'cost' => wc_format_decimal( $flat ) ] );
			// Livraison offerte dès le seuil ou avec un code promo « livraison offerte » ; sans seuil,
			// seulement avec un tel code (le mode n'apparaît pas autrement).
			$add( 'free_shipping', [ 'title' => __( 'Livraison offerte', 'tabula' ), 'requires' => $free > 0 ? 'either' : 'coupon', 'min_amount' => $free > 0 ? wc_format_decimal( $free ) : '', 'ignore_discounts' => 'no' ] );
			if ( $pickup ) {
				$add( 'local_pickup', [ 'title' => __( 'Retrait sur place', 'tabula' ), 'tax_status' => 'none', 'cost' => '' ] );
			}
		};

		// Zone du pays de la boutique (« France », « Belgique », « Canada »…), retrouvée par son numéro,
		// puis par son ancien nom « France ». Ses lieux ne changent que si le pays a changé : des
		// départements ou codes postaux réglés dans WooCommerce sont gardés.
		$m    = self::market( (string) $shop['country'] );
		$home = null;
		$hid  = (int) get_option( 'tabula_shop_home_zone', 0 );
		if ( $hid ) {
			$z    = WC_Shipping_Zones::get_zone( $hid );
			$home = $z instanceof WC_Shipping_Zone && $z->get_id() ? $z : null;
		}
		$home = $home ?: ( $find( 'France' ) ?: $find( $m['zone'] ) );
		$new  = ! $home;
		if ( $new ) {
			$home = new WC_Shipping_Zone();
		}
		$codes = array_map( fn( $l ) => $l->code, array_filter( $home->get_zone_locations(), fn( $l ) => 'country' === $l->type || 'state' === $l->type ) );
		$covers = (bool) array_filter( $codes, fn( $c ) => substr( (string) $c, 0, 2 ) === $m['country'] );
		$home->set_zone_name( $m['zone'] );
		$home->set_zone_order( 0 );
		if ( $new || ! $covers ) {
			$home->set_locations( [ [ 'code' => $m['country'], 'type' => 'country' ] ] );
		}
		$home->save();
		update_option( 'tabula_shop_home_zone', $home->get_id(), false );
		$methods( $home, (float) $shop['flat'], (float) $shop['free'], ! empty( $shop['pickup'] ) );

		// Europe : proposée aux boutiques européennes (Union européenne et Suisse, sauf le pays de la boutique).
		$europe       = $m['europe'] && ! empty( $shop['eu'] );
		$eu_countries = array_values( array_diff( array_merge( WC()->countries->get_european_union_countries(), [ 'CH' ] ), [ $m['country'], 'MC' ] ) );
		$eu           = $find( 'Europe' );
		if ( $europe ) {
			if ( ! $eu ) {
				$eu = new WC_Shipping_Zone();
				$eu->set_zone_name( 'Europe' );
				$eu->set_zone_order( 1 );
			}
			$eu->set_locations( array_map( fn( $c ) => [ 'code' => $c, 'type' => 'country' ], $eu_countries ) );
			$eu->save();
			$methods( $eu, (float) $shop['eu_flat'], (float) $shop['eu_free'], false );
		} elseif ( $eu ) {
			$eu->delete();
		}

		// Reste du monde : la zone « pays non couverts » de WooCommerce.
		$world = new WC_Shipping_Zone( 0 );
		if ( ! empty( $shop['world'] ) ) {
			$methods( $world, (float) $shop['world_flat'], 0, false );
		} else {
			foreach ( $world->get_shipping_methods() as $mt ) {
				$world->delete_shipping_method( $mt->instance_id );
			}
		}

		// Pays de vente : ceux qu'on livre.
		if ( ! empty( $shop['world'] ) ) {
			update_option( 'woocommerce_allowed_countries', 'all' );
		} else {
			update_option( 'woocommerce_allowed_countries', 'specific' );
			update_option( 'woocommerce_specific_allowed_countries', array_values( array_unique( array_merge( [ $m['country'] ], $europe ? $eu_countries : [] ) ) ) );
		}
		update_option( 'woocommerce_ship_to_countries', '' );
		WC_Cache_Helper::get_transient_version( 'shipping', true );
		return __( 'livraison', 'tabula' );
	}

	/**
	 * Zones d'expédition de WooCommerce, en simple (Tabula › Réglages) : nom, pays, prix, livraison
	 * offerte, retrait ; « reste du monde » = zone des pays non couverts. Les lieux plus fins
	 * (départements, codes postaux) et les autres modes d'envoi restent tels que réglés dans WooCommerce.
	 */
	public static function zones(): array {
		if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
			return [ 'zones' => [], 'world' => [ 'on' => false, 'flat' => '' ] ];
		}
		$read = function ( WC_Shipping_Zone $zone ): array {
			$r = [ 'flat' => '', 'free' => 0, 'pickup' => false, 'has_flat' => false ];
			foreach ( $zone->get_shipping_methods( true ) as $m ) {
				if ( 'flat_rate' === $m->id && ! $r['has_flat'] ) {
					$r['flat']     = (string) $m->get_option( 'cost' );
					$r['has_flat'] = true;
				} elseif ( 'free_shipping' === $m->id && ! $r['free'] && in_array( $m->get_option( 'requires' ), [ 'min_amount', 'either' ], true ) ) {
					$r['free'] = (float) $m->get_option( 'min_amount' );
				} elseif ( 'local_pickup' === $m->id ) {
					$r['pickup'] = true;
				}
			}
			return $r;
		};
		$out = [];
		foreach ( WC_Shipping_Zones::get_zones() as $z ) {
			$zone      = new WC_Shipping_Zone( $z['id'] );
			$countries = [];
			$other     = 0;
			foreach ( $zone->get_zone_locations() as $l ) {
				if ( 'country' === $l->type ) {
					$countries[] = $l->code;
				} else {
					++$other;
				}
			}
			$m     = $read( $zone );
			$out[] = [ 'id' => (int) $z['id'], 'name' => (string) $z['zone_name'], 'countries' => $countries, 'other' => $other, 'flat' => $m['flat'], 'free' => $m['free'], 'pickup' => $m['pickup'] ];
		}
		$w = $read( new WC_Shipping_Zone( 0 ) );
		return [ 'zones' => $out, 'world' => [ 'on' => $w['has_flat'], 'flat' => $w['flat'] ] ];
	}

	/** Enregistre les zones simples dans WooCommerce, puis les pays de vente. */
	public static function save_zones( array $data ): void {
		if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
			return;
		}
		$valid = array_keys( WC()->countries->get_countries() );
		$keep  = [];
		$all   = [];
		foreach ( array_values( (array) ( $data['zones'] ?? [] ) ) as $i => $z ) {
			$z    = (array) $z;
			$zone = ! empty( $z['id'] ) ? WC_Shipping_Zones::get_zone( (int) $z['id'] ) : null;
			$zone = $zone instanceof WC_Shipping_Zone && $zone->get_id() ? $zone : new WC_Shipping_Zone();
			$zone->set_zone_name( sanitize_text_field( (string) ( $z['name'] ?? '' ) ) ?: __( 'Zone de livraison', 'tabula' ) );
			$zone->set_zone_order( $i );
			// Lieux plus fins réglés dans WooCommerce : gardés ; pays : ceux choisis ici.
			$locs = [];
			foreach ( $zone->get_zone_locations() as $l ) {
				if ( 'country' !== $l->type ) {
					$locs[] = [ 'code' => $l->code, 'type' => $l->type ];
				}
			}
			foreach ( array_unique( array_map( 'strtoupper', array_map( 'strval', (array) ( $z['countries'] ?? [] ) ) ) ) as $c ) {
				if ( in_array( $c, $valid, true ) ) {
					$locs[] = [ 'code' => $c, 'type' => 'country' ];
					$all[]  = $c;
				}
			}
			$zone->set_locations( $locs );
			$zone->save();
			self::zone_methods( $zone, true, (string) ( $z['flat'] ?? '' ), self::amount( $z['free'] ?? 0 ), ! empty( $z['pickup'] ) );
			$keep[] = $zone->get_id();
		}
		foreach ( WC_Shipping_Zones::get_zones() as $z ) {
			if ( ! in_array( (int) $z['id'], $keep, true ) ) {
				WC_Shipping_Zones::delete_zone( (int) $z['id'] );
			}
		}
		$world = (array) ( $data['world'] ?? [] );
		self::zone_methods( new WC_Shipping_Zone( 0 ), ! empty( $world['on'] ), (string) ( $world['flat'] ?? '' ), 0, false );
		if ( ! empty( $world['on'] ) ) {
			update_option( 'woocommerce_allowed_countries', 'all' );
		} else {
			update_option( 'woocommerce_allowed_countries', 'specific' );
			update_option( 'woocommerce_specific_allowed_countries', array_values( array_unique( $all ) ) );
		}
		update_option( 'woocommerce_ship_to_countries', '' );
		WC_Cache_Helper::get_transient_version( 'shipping', true );
	}

	/**
	 * Modes d'envoi gérés par Tabula dans une zone : livraison à domicile (prix), livraison offerte
	 * (seuil), retrait. Modifiés sur place (titres et autres réglages gardés), ajoutés ou retirés ;
	 * les autres modes de la zone ne bougent pas.
	 */
	private static function zone_methods( WC_Shipping_Zone $zone, bool $on, string $cost, float $free, bool $pickup ): void {
		$by = [];
		foreach ( $zone->get_shipping_methods() as $m ) {
			$by[ $m->id ][] = $m;
		}
		$cost = trim( $cost );
		$cost = preg_match( '/^\d+([.,]\d+)?$/', $cost ) ? wc_format_decimal( str_replace( ',', '.', $cost ) ) : $cost;
		$set  = function ( string $type, bool $want, array $opts, array $defaults ) use ( $zone, $by ) {
			$m = $by[ $type ][0] ?? null;
			if ( ! $want ) {
				if ( $m ) {
					$zone->delete_shipping_method( $m->instance_id );
				}
				return;
			}
			if ( $m ) {
				$key = $m->get_instance_option_key();
				update_option( $key, array_merge( (array) get_option( $key, [] ), $opts ) );
				return;
			}
			$id = $zone->add_shipping_method( $type );
			if ( $id ) {
				update_option( 'woocommerce_' . $type . '_' . $id . '_settings', array_merge( $defaults, $opts ) );
			}
		};
		$set( 'flat_rate', $on, [ 'cost' => $cost ], [ 'title' => __( 'Livraison à domicile', 'tabula' ), 'tax_status' => 'none' ] );
		// Dès le seuil ou avec un code promo « livraison offerte » ; sans seuil, avec un tel code seulement.
		$set( 'free_shipping', $on, [ 'requires' => $free > 0 ? 'either' : 'coupon', 'min_amount' => $free > 0 ? wc_format_decimal( $free ) : '' ], [ 'title' => __( 'Livraison offerte', 'tabula' ), 'ignore_discounts' => 'no' ] );
		$set( 'local_pickup', $on && $pickup, [], [ 'title' => __( 'Retrait sur place', 'tabula' ), 'tax_status' => 'none', 'cost' => '' ] );
	}

	/** Seuil de livraison offerte de la zone France (0 = aucun). */
	public static function free_threshold(): float {
		if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
			return 0;
		}
		$zones = WC_Shipping_Zones::get_zones();
		$home  = (int) get_option( 'tabula_shop_home_zone', 0 );
		usort( $zones, fn( $a, $b ) => (int) ( $home ? $home !== (int) $a['id'] : 'France' !== $a['zone_name'] ) - (int) ( $home ? $home !== (int) $b['id'] : 'France' !== $b['zone_name'] ) );
		foreach ( $zones as $z ) {
			foreach ( $z['shipping_methods'] as $m ) {
				if ( 'free_shipping' === $m->id && 'yes' === $m->enabled && in_array( $m->requires, [ 'min_amount', 'either' ], true ) ) {
					return (float) $m->min_amount;
				}
			}
		}
		return 0;
	}

	/**
	 * Moyens de paiement sans compte externe ; la carte bancaire passe par WooPayments ou Stripe
	 * (installé ici, activé ensuite par le commerçant).
	 *
	 * @param bool $install Installer l'extension de carte du plan (assistant), pas depuis les réglages.
	 */
	public static function payments( array $shop, bool $install = true ): string {
		// Sans carte bancaire ni autre moyen, le virement reste proposé (sinon personne ne peut payer).
		// Avec WooPayments ou Stripe, la boutique attend l'activation de la carte (rappel dans Tabula).
		if ( empty( $shop['bacs'] ) && empty( $shop['cod'] ) && 'none' === ( $shop['card'] ?? 'none' ) && ! self::card_ready() ) {
			$shop['bacs'] = true;
		}
		$set = function ( string $id, bool $on, array $extra = [] ) {
			$s            = (array) get_option( 'woocommerce_' . $id . '_settings', [] );
			$s['enabled'] = $on ? 'yes' : 'no';
			update_option( 'woocommerce_' . $id . '_settings', array_merge( $s, $extra ) );
		};
		$set( 'bacs', $shop['bacs'], [
			'title'        => __( 'Virement bancaire', 'tabula' ),
			'description'  => __( 'Effectuez le virement sur notre compte. Indiquez le numéro de commande en référence : la commande est expédiée dès réception du paiement.', 'tabula' ),
			'instructions' => __( 'Merci pour votre commande. Elle sera expédiée dès réception de votre virement.', 'tabula' ),
		] );
		$set( 'cheque', false );
		$set( 'cod', $shop['cod'], [
			'title'       => __( 'Paiement au retrait', 'tabula' ),
			'description' => __( 'Réglez votre commande en la récupérant.', 'tabula' ),
		] );
		if ( $install && isset( self::CARD_PLUGINS[ $shop['card'] ?? '' ] ) ) {
			$r = self::install_card( $shop['card'] );
			if ( is_wp_error( $r ) ) {
				/* translators: %s: payment extension name */
				return sprintf( __( 'paiements (%s à installer plus tard)', 'tabula' ), self::CARD_PLUGINS[ $shop['card'] ][2] );
			}
		}
		return __( 'paiements', 'tabula' );
	}

	/** Paiement par carte prêt : WooPayments ou Stripe actif et connecté. */
	public static function card_ready(): bool {
		return self::wcpay_ready() || self::stripe_ready();
	}

	/** WooPayments : compte connecté (identité vérifiée par Stripe, depuis WooCommerce › Paiements). */
	public static function wcpay_ready(): bool {
		if ( ! class_exists( 'WC_Payments' ) || ! method_exists( 'WC_Payments', 'get_account_service' ) ) {
			return false;
		}
		$account = WC_Payments::get_account_service();
		return $account && method_exists( $account, 'is_stripe_connected' ) && $account->is_stripe_connected();
	}

	/** Stripe : extension active et compte connecté. */
	public static function stripe_ready(): bool {
		$st = (array) get_option( 'woocommerce_stripe_settings', [] );
		return class_exists( 'WC_Stripe' ) && 'yes' === ( $st['enabled'] ?? '' ) && ( ! empty( $st['publishable_key'] ) || ! empty( $st['test_publishable_key'] ) || get_option( 'wcstripe_oauth_connected' ) );
	}

	/** Moyens de paiement réellement proposés au client. */
	public static function live_gateways(): array {
		if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			return [];
		}
		$out = [];
		foreach ( WC()->payment_gateways()->payment_gateways() as $id => $g ) {
			$card = 0 === strpos( $id, 'stripe' ) ? self::stripe_ready() : ( 0 === strpos( $id, 'woocommerce_payments' ) ? self::wcpay_ready() : true );
			if ( 'yes' === $g->enabled && $card ) {
				$out[ $id ] = wp_strip_all_tags( $g->get_title() );
			}
		}
		return $out;
	}

	/**
	 * Pages panier, commande et compte : versions « classiques » de WooCommerce, entièrement
	 * reprises par la charte (le panier en blocs ne suit pas les variables du site).
	 */
	public static function shop_pages(): void {
		// Adresses actuelles des pages de WooCommerce (créées à l'installation, parfois en anglais :
		// /shop/, /cart/…) : les boutons des pages déjà créées suivront leur nouveau nom.
		$before = [];
		foreach ( [ 'shop', 'cart', 'checkout', 'myaccount' ] as $key ) {
			$id = (int) get_option( 'woocommerce_' . $key . '_page_id' );
			if ( $id && get_post( $id ) && 'trash' !== get_post_status( $id ) ) {
				$before[ $id ] = (string) get_permalink( $id );
			}
		}
		$pages = [
			'cart'      => [ __( 'Panier', 'tabula' ), 'panier', '[woocommerce_cart]' ],
			'checkout'  => [ __( 'Commande', 'tabula' ), 'commande', '[woocommerce_checkout]' ],
			'myaccount' => [ __( 'Mon compte', 'tabula' ), 'mon-compte', '[woocommerce_my_account]' ],
		];
		foreach ( $pages as $key => [ $title, $slug, $content ] ) {
			$id   = (int) get_option( 'woocommerce_' . $key . '_page_id' );
			$post = $id ? get_post( $id ) : null;
			if ( $post && 'trash' !== $post->post_status ) {
				wp_update_post( [ 'ID' => $id, 'post_title' => $title, 'post_name' => $slug, 'post_content' => $content, 'post_status' => 'publish' ] );
			} else {
				$id = wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => $content, 'comment_status' => 'closed' ] );
				update_option( 'woocommerce_' . $key . '_page_id', $id );
			}
			// Mise en page Astra : pleine largeur, sans barre latérale ni titre (Tabula pose le sien).
			update_post_meta( $id, 'site-sidebar-layout', 'no-sidebar' );
			update_post_meta( $id, 'site-content-layout', 'page-builder' );
			update_post_meta( $id, 'ast-site-content-layout', 'full-width-container' );
			update_post_meta( $id, 'site-post-title', 'disabled' );
			delete_post_meta( $id, '_elementor_edit_mode' );
		}
		// Catalogue : la page Boutique native de WooCommerce (gabarit d'Astra, mis en forme par la
		// charte), sans contenu Elementor. Une ancienne page Boutique Elementor est mise à la corbeille.
		$map  = Tabula_Pages::map();
		$shop = (int) get_option( 'woocommerce_shop_page_id' );
		if ( ! $shop || 'trash' === get_post_status( $shop ) || ! get_post( $shop ) ) {
			$shop = (int) wp_insert_post( [ 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => __( 'Boutique', 'tabula' ), 'post_name' => 'boutique' ] );
		}
		if ( ! empty( $map['boutique'] ) && (int) $map['boutique'] !== $shop && 'page' === get_post_type( (int) $map['boutique'] ) ) {
			wp_trash_post( (int) $map['boutique'] );
		}
		wp_update_post( [ 'ID' => $shop, 'post_title' => __( 'Boutique', 'tabula' ), 'post_name' => 'boutique', 'post_content' => '', 'post_status' => 'publish' ] );
		foreach ( [ '_elementor_edit_mode', '_elementor_data', '_elementor_template_type', '_elementor_page_settings', '_elementor_element_cache' ] as $k ) {
			delete_post_meta( $shop, $k );
		}
		update_option( 'woocommerce_shop_page_id', $shop );
		if ( '' === (string) get_post_meta( $shop, '_tabula_shop_intro', true ) ) {
			update_post_meta( $shop, '_tabula_shop_intro', __( 'Présentez en une phrase ce que l’on trouve dans votre boutique et ce qui rend vos produits différents.', 'tabula' ) );
		}
		$map['boutique'] = $shop;
		update_option( Tabula_Pages::OPTION, $map, false );
		if ( ! empty( $map['cgv'] ) ) {
			update_option( 'woocommerce_terms_page_id', (int) $map['cgv'] );
		}
		update_option( 'woocommerce_checkout_terms_and_conditions_checkbox_text', __( 'J’ai lu et j’accepte les [terms]', 'tabula' ) );
		update_option( 'woocommerce_checkout_privacy_policy_text', __( 'Vos données personnelles servent à traiter votre commande et à faciliter votre expérience sur ce site, comme expliqué dans notre [privacy_policy].', 'tabula' ) );
		update_option( 'woocommerce_registration_privacy_policy_text', __( 'Vos données personnelles servent à gérer votre compte, comme expliqué dans notre [privacy_policy].', 'tabula' ) );
		$moves = [];
		foreach ( $before as $id => $url ) {
			$moves[ $url ] = (string) get_permalink( $id );
		}
		Tabula_Pages::replace_urls( $moves );
		update_option( 'tabula_shop_links_fixed', 1, false );
		flush_rewrite_rules();
	}

	/**
	 * Boutiques créées avant la correction : les boutons posés quand la page Boutique s'appelait
	 * encore /shop/ (ou le panier /cart/…) mènent à une page introuvable ; ils rejoignent les pages
	 * actuelles (une seule fois).
	 */
	public static function fix_woo_links(): void {
		if ( get_option( 'tabula_shop_links_fixed' ) || ! Tabula_Shop::active() || ! get_option( Tabula_Setup::OPTION_DONE ) ) {
			return;
		}
		update_option( 'tabula_shop_links_fixed', 1, false );
		$moves = [];
		foreach ( [ 'shop' => 'shop', 'cart' => 'cart', 'checkout' => 'checkout', 'myaccount' => 'my-account' ] as $key => $slug ) {
			$id  = (int) get_option( 'woocommerce_' . $key . '_page_id' );
			$url = $id ? (string) get_permalink( $id ) : '';
			if ( $url && ! get_page_by_path( $slug ) ) {
				$moves[ home_url( '/' . $slug . '/' ) ] = $url;
			}
		}
		Tabula_Pages::replace_urls( $moves );
	}

	/**
	 * En-tête d'une boutique : recherche, compte et panier à droite (éléments natifs d'Astra),
	 * plus de bouton « Nous contacter ».
	 */
	public static function astra_settings( array $s, array $ctx ): array {
		$s['header-desktop-items']['primary']['primary_right'] = [ 'search', 'account', 'woo-cart' ];
		$s['header-desktop-items']['popup']['popup_content']   = [ 'mobile-menu' ];
		$s['header-mobile-items']['primary']['primary_right']  = [ 'search', 'woo-cart', 'mobile-trigger' ];
		$s['header-mobile-items']['popup']['popup_content']    = [ 'mobile-menu' ];
		// Annonce au-dessus de l'en-tête : un élément HTML natif d'Astra (Personnaliser › En-tête).
		if ( $ctx ) {
			$text = Tabula_Shop::announce_auto();
			$s    = Tabula_Shop_Cart::announce_settings( $s, true, $text );
			update_option( Tabula_Shop_Cart::ANNOUNCE_AUTO, $text, false );
			update_option( 'tabula_announce_native', 1, true );
		}
		$s['woo-header-cart-icon']              = 'bag';
		$s['woo-header-cart-click-action']      = 'redirect';
		$s['woo-header-cart-total-display']     = false;
		$s['woo-header-cart-title-display']     = false;
		$s['woo-header-cart-icon-style']        = 'none';
		$s['header-woo-cart-icon-color']        = 'var(--ast-global-color-2)';
		$s['woo-header-cart-badge-display']     = true;
		$s['header-account-type']               = 'default';
		$s['header-account-login-style']        = 'icon';
		$s['header-account-logout-style']       = 'icon';
		$s['header-account-icon-type']          = 'account-1';
		$s['header-account-action-type']        = 'link';
		$s['header-account-icon-color']         = 'var(--ast-global-color-2)';
		$s['header-search-icon-color']          = [ 'desktop' => 'var(--ast-global-color-2)', 'tablet' => 'var(--ast-global-color-2)', 'mobile' => 'var(--ast-global-color-2)' ];
		$s['header-search-box-type']            = 'slide-search';
		// Pages WooCommerce : pleine largeur, sans barre latérale.
		$s['woocommerce-content-layout']        = 'normal-width-container';
		$s['site-sidebar-layout']               = $s['site-sidebar-layout'] ?? 'no-sidebar';
		$s['woocommerce-sidebar-layout']        = 'no-sidebar';
		$s['single-product-sidebar-layout']     = 'no-sidebar';
		// Catalogue et catégories : filtres dans une barre latérale à gauche (widgets natifs).
		$s['archive-product-sidebar-layout']    = 'left-sidebar';
		$s['site-sidebar-width']                = 24;
		$s['shop-grids']                        = [ 'desktop' => 3, 'tablet' => 2, 'mobile' => 2 ];
		$s['shop-no-of-products']               = '12';
		// Fiche produit et catalogue : gabarits natifs d'Astra, réglables dans Personnaliser ›
		// WooCommerce. Tabula ne pose que de bonnes valeurs de départ.
		$s['shop-style']                                 = 'shop-page-modern-style';
		$s['single-product-breadcrumb-disable']          = false;
		$s['single-product-sticky-add-to-cart']          = true;
		$s['single-product-sticky-add-to-cart-position'] = 'bottom';
		$s['single-product-plus-minus-button']           = true;
		$s['single-product-enable-shipping']             = false; // « Livraison offerte dès… » : dans la réassurance sous le bouton (Fiche produit (Tabula)).
		$s['single-product-shipping-text']               = sprintf( /* translators: %s: amount */ __( '· Livraison offerte dès %s', 'tabula' ), Tabula_Shop::money_short( self::free_threshold() ?: 60 ) );
		$s['single-product-payment-text']                = __( 'Paiement 100 % sécurisé', 'tabula' );
		// Fiche produit pensée pour la conversion : note au-dessus du titre, logos de paiement sous le
		// bouton, bouton d'achat pleine largeur (réglables dans Personnaliser › WooCommerce › Produit) ;
		// stock, livraison, réassurance et accordéons : section « Fiche produit (Tabula) ».
		$s['single-product-structure']                   = [ 'category', 'ratings', 'title', 'price', 'short_desc', 'add_cart', 'single-product-payments' ];
		$s['single-product-cart-button-width']           = [ 'desktop' => 100, 'tablet' => 100, 'mobile' => 100 ];
		$s['single-product-payment-icon-color']          = 'inherit';
		$s['single-product-payment-list']                = [ 'items' => array_map( fn( $i, $k ) => [ 'id' => 'item-' . ( $k + 1 ), 'enabled' => true, 'source' => 'icon', 'icon' => $i[0], 'image' => '', 'label' => $i[1] ], [ [ 'cc-visa', 'Visa' ], [ 'cc-mastercard', 'Mastercard' ], [ 'cc-amex', 'Amex' ], [ 'cc-apple-pay', 'Apple Pay' ] ], [ 0, 1, 2, 3 ] ) ]; // Moyens de Stripe (installé par l'assistant).
		$s['woo-enable-cart-button-text']                = true;
		$s['woo-cart-button-text']                       = __( 'Passer la commande', 'tabula' );
		return $s;
	}
}
