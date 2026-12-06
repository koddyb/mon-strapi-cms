<?php
/**
 * Panier toujours à portée : mini-panier latéral (ouvert à chaque ajout, quantités modifiables,
 * jauge de livraison offerte), compteur de l'en-tête et barre d'annonce au-dessus de l'en-tête
 * (rangée « Au-dessus de l'en-tête » d'Astra avec son élément HTML 1 : réglable dans
 * Personnaliser › En-tête comme le reste de l'en-tête).
 *
 * Les ajouts et modifications passent par la Store API de WooCommerce (wc/store/v1) ; le contenu
 * du panneau est rafraîchi par les fragments de WooCommerce.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Shop_Cart {

	public static function init(): void {
		add_action( 'wp_footer', [ __CLASS__, 'drawer' ], 5 );
		add_filter( 'woocommerce_add_to_cart_fragments', [ __CLASS__, 'fragments' ] );
		add_action( 'wp_footer', [ __CLASS__, 'announce_height' ], 20 );
		// Barre d'annonce passée dans l'en-tête d'Astra dès la première page vue après la mise à
		// jour (pas seulement à la visite d'un administrateur : sinon elle disparaît en attendant).
		add_action( 'init', [ __CLASS__, 'upgrade' ], 20 );
		add_filter( 'option_' . Tabula_Astra::OPTION, [ __CLASS__, 'draft_announce' ] );
		add_action( 'woocommerce_before_cart_table', [ __CLASS__, 'progress_block' ] );
		add_action( 'woocommerce_review_order_before_payment', [ __CLASS__, 'checkout_reassure' ] );
		add_filter( 'body_class', [ __CLASS__, 'body_class' ] );
		add_filter( 'woocommerce_package_rates', [ __CLASS__, 'free_first' ], 100 );
		add_filter( 'gettext_woocommerce', [ __CLASS__, 'labels' ], 10, 2 );
	}

	/** Code promo : bouton raccourci (« Appliquer », le champ dit déjà « Code promo ») et « Retirer » sans crochets. */
	public static function labels( $translation, $text ) {
		if ( 'Apply coupon' === $text ) {
			return __( 'Appliquer', 'tabula' );
		}
		return '[Remove]' === $text ? __( 'Retirer', 'tabula' ) : $translation;
	}

	/** Livraison offerte atteinte : la livraison payante n'est plus proposée (le retrait reste possible). */
	public static function free_first( $rates ) {
		$free = array_filter( (array) $rates, fn( $r ) => 'free_shipping' === $r->get_method_id() );
		if ( ! $free ) {
			return $rates;
		}
		return array_filter( (array) $rates, fn( $r ) => 'flat_rate' !== $r->get_method_id() );
	}

	public static function body_class( $c ) {
		if ( Tabula_Astra::is_active() && self::announce_state()['on'] ) {
			$c[] = 'tb-has-announce';
		}
		return $c;
	}

	/* ------------------------------------------------------------------ *
	 * Barre d'annonce : élément HTML 1 d'Astra, au centre de la rangée du haut
	 * ------------------------------------------------------------------ */

	/** Élément d'Astra qui porte l'annonce. */
	const ANNOUNCE_EL = 'html-1';

	/** Dernier texte posé automatiquement (il suit le seuil de livraison offerte tant qu'il n'est pas modifié). */
	const ANNOUNCE_AUTO = 'tabula_announce_auto';

	/** Barre affichée (élément placé dans une rangée de l'en-tête) et son texte, d'après les réglages d'Astra. */
	public static function announce_state( ?array $s = null ): array {
		$s = $s ?? (array) get_option( Tabula_Astra::OPTION, [] );
		$text = self::announce_text( $s );
		return [ 'on' => self::placed( $s ) && '' !== $text, 'text' => $text ];
	}

	private static function announce_text( array $s ): string {
		return trim( html_entity_decode( wp_strip_all_tags( (string) ( $s[ 'header-' . self::ANNOUNCE_EL ] ?? '' ) ), ENT_QUOTES, 'UTF-8' ) );
	}

	/** L'élément HTML 1 est-il posé quelque part dans l'en-tête (ordinateur ou mobile) ? */
	private static function placed( array $s ): bool {
		foreach ( [ 'header-desktop-items', 'header-mobile-items' ] as $key ) {
			foreach ( (array) ( $s[ $key ] ?? [] ) as $row => $zones ) {
				if ( 'popup' === $row ) {
					continue;
				}
				foreach ( (array) $zones as $items ) {
					if ( in_array( self::ANNOUNCE_EL, (array) $items, true ) ) {
						return true;
					}
				}
			}
		}
		return false;
	}

	/**
	 * Réglages d'Astra avec la barre affichée ou retirée. Affichée : élément HTML 1 au centre de la
	 * rangée du haut (ordinateur et mobile), sauf s'il est déjà placé ailleurs ; fond et texte aux
	 * couleurs du pied de page, posés seulement s'ils n'ont jamais été réglés. Le texte n'est
	 * réécrit que s'il a changé (un lien ajouté dans Personnaliser reste en place).
	 */
	public static function announce_settings( array $s, bool $on, string $text ): array {
		$text = trim( $text );
		if ( ! $on || '' === $text ) {
			foreach ( [ 'header-desktop-items', 'header-mobile-items' ] as $key ) {
				foreach ( (array) ( $s[ $key ] ?? [] ) as $row => $zones ) {
					foreach ( (array) $zones as $zone => $items ) {
						if ( is_array( $items ) && in_array( self::ANNOUNCE_EL, $items, true ) ) {
							$s[ $key ][ $row ][ $zone ] = array_values( array_diff( $items, [ self::ANNOUNCE_EL ] ) );
						}
					}
				}
			}
			return $s;
		}
		if ( ! self::placed( $s ) ) {
			foreach ( [ 'header-desktop-items', 'header-mobile-items' ] as $key ) {
				$zone                                 = (array) ( $s[ $key ]['above']['above_center'] ?? [] );
				$zone[]                               = self::ANNOUNCE_EL;
				$s[ $key ]['above']['above_center'] = $zone;
			}
		}
		if ( self::announce_text( $s ) !== $text ) {
			$s[ 'header-' . self::ANNOUNCE_EL ] = esc_html( $text );
		}
		$color = [ 'desktop' => 'var(--ast-global-color-8)', 'tablet' => '', 'mobile' => '' ];
		$style = [
			'hba-header-height'                  => [ 'desktop' => 38, 'tablet' => 38, 'mobile' => 38 ],
			'hba-header-separator'               => 0,
			'hba-header-bg-obj-responsive'       => Tabula_Astra::bg( 'var(--ast-global-color-6)' ),
			'header-html-1color'                 => $color,
			'header-html-1link-color'            => $color,
			'header-html-1link-h-color'          => $color,
			'font-size-section-hb-html-1'        => [ 'desktop' => 13, 'tablet' => 13, 'mobile' => 13, 'desktop-unit' => 'px', 'tablet-unit' => 'px', 'mobile-unit' => 'px' ],
		];
		foreach ( $style as $k => $v ) {
			if ( ! isset( $s[ $k ] ) ) {
				$s[ $k ] = $v;
			}
		}
		return $s;
	}

	/** Barre modifiée depuis Tabula › Apparence : enregistrée dans les réglages d'Astra. */
	public static function save_announce( array $a ): void {
		if ( ! Tabula_Astra::is_active() ) {
			return;
		}
		remove_filter( 'option_' . Tabula_Astra::OPTION, [ __CLASS__, 'draft_announce' ] );
		$s   = (array) get_option( Tabula_Astra::OPTION, [] );
		$new = self::announce_settings( $s, ! empty( $a['on'] ), (string) ( $a['text'] ?? '' ) );
		if ( $new !== $s ) {
			update_option( Tabula_Astra::OPTION, $new );
			Tabula_Astra::clear_cache();
		}
	}

	/**
	 * Seuil de livraison offerte changé : le texte posé automatiquement suit (« Livraison offerte
	 * dès 80 € d'achat ») ; un texte modifié à la main n'est jamais remplacé.
	 */
	public static function sync_announce(): void {
		$last = (string) get_option( self::ANNOUNCE_AUTO, '' );
		if ( '' === $last || ! Tabula_Astra::is_active() ) {
			return;
		}
		$s = (array) get_option( Tabula_Astra::OPTION, [] );
		if ( self::announce_text( $s ) !== $last ) {
			delete_option( self::ANNOUNCE_AUTO ); // Texte modifié à la main : il ne suit plus le seuil.
			return;
		}
		$auto = Tabula_Shop::announce_auto();
		if ( $auto === $last || '' === $auto ) {
			return;
		}
		$s[ 'header-' . self::ANNOUNCE_EL ] = esc_html( $auto );
		update_option( Tabula_Astra::OPTION, $s );
		update_option( self::ANNOUNCE_AUTO, $auto, false );
		Tabula_Astra::clear_cache();
	}

	/**
	 * Boutiques créées avant 1.5.18 (barre ajoutée par Tabula au-dessus de l'en-tête) : la barre
	 * passe dans l'en-tête d'Astra, avec le même texte (une seule fois).
	 */
	public static function upgrade(): void {
		if ( get_option( 'tabula_announce_native' ) || ! get_option( Tabula_Setup::OPTION_DONE ) || ! Tabula_Astra::is_active() || ! Tabula_Shop::active() ) {
			return;
		}
		update_option( 'tabula_announce_native', 1, true ); // Lue à chaque page : chargée d'avance.
		$raw  = (array) get_option( Tabula_Shop::OPTION, [] );
		$old  = (array) ( $raw['announce'] ?? [] );
		$auto = Tabula_Shop::announce_auto();
		$text = isset( $old['text'] ) && Tabula_Shop::OLD_ANNOUNCE !== $old['text'] ? trim( (string) $old['text'] ) : $auto;
		$on   = ! isset( $old['on'] ) || ! empty( $old['on'] );
		$s    = (array) get_option( Tabula_Astra::OPTION, [] );
		if ( self::placed( $s ) ) {
			return; // Élément HTML 1 déjà utilisé dans l'en-tête : on n'y touche pas.
		}
		if ( $on && '' !== $text ) {
			update_option( Tabula_Astra::OPTION, self::announce_settings( $s, true, $text ) );
			Tabula_Astra::clear_cache();
		}
		if ( $text === $auto ) {
			update_option( self::ANNOUNCE_AUTO, $auto, false );
		}
	}

	/** Aperçu de Tabula › Apparence : la barre en essai remplace celle enregistrée. */
	public static function draft_announce( $s ) {
		if ( ! is_array( $s ) || empty( $_GET['tb_pp_preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return $s;
		}
		$d = Tabula_Shop_Templates::draft();
		return isset( $d['announce'] ) ? self::announce_settings( $s, ! empty( $d['announce']['on'] ), (string) ( $d['announce']['text'] ?? '' ) ) : $s;
	}

	/**
	 * En-tête collant : la barre défile avec la page, seule la barre principale reste en haut.
	 * Hauteur réelle de la barre (texte sur deux lignes sur mobile, réglée dans Personnaliser).
	 */
	public static function announce_height(): void {
		if ( ! Tabula_Astra::is_active() || ! self::announce_state()['on'] ) {
			return;
		}
		echo '<script>(function(){var r=document.documentElement;function m(){var h=0;document.querySelectorAll("#masthead .ast-above-header-bar").forEach(function(e){h=Math.max(h,e.offsetHeight);});r.style.setProperty("--tb-ann-h",h+"px");}m();window.addEventListener("resize",m);})();</script>' . "\n";
	}

	/** Jauge « Plus que 12,40 € pour la livraison offerte ». */
	public static function progress(): string {
		$min = Tabula_Shop_Setup::free_threshold();
		if ( $min <= 0 || ! WC()->cart ) {
			return '';
		}
		$total = (float) WC()->cart->get_displayed_subtotal();
		$left  = max( 0, $min - $total );
		$pct   = min( 100, (int) round( $total / $min * 100 ) );
		$text  = $left > 0
			? sprintf( /* translators: %s: amount */ __( 'Plus que %s pour la livraison offerte', 'tabula' ), '<b>' . wc_price( $left ) . '</b>' )
			: __( 'Bonne nouvelle : la livraison vous est offerte', 'tabula' );
		return '<div class="tb-ship' . ( $left > 0 ? '' : ' is-done' ) . '"><p>' . Tabula_Shop_Templates::icon( 'truck' ) . '<span>' . wp_kses_post( $text ) . '</span></p><span class="tb-ship-bar"><i style="width:' . $pct . '%"></i></span></div>';
	}

	public static function progress_block(): void {
		echo self::progress(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public static function checkout_reassure(): void {
		echo '<p class="tb-secure">' . Tabula_Shop_Templates::icon( 'lock' ) . esc_html__( 'Paiement sécurisé : vos données sont chiffrées et ne sont jamais conservées par la boutique.', 'tabula' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/** Contenu du panneau (rafraîchi après chaque modification). */
	public static function body(): string {
		$cart = WC()->cart;
		if ( ! $cart || $cart->is_empty() ) {
			return '<div class="tb-drawer-body"><div class="tb-drawer-empty">' . Tabula_Shop_Templates::icon( 'shopping-bag' ) . '<p>' . esc_html__( 'Votre panier est vide.', 'tabula' ) . '</p><a class="tb-btn-shop" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Découvrir la boutique', 'tabula' ) . '</a></div></div>';
		}
		$items = '';
		foreach ( $cart->get_cart() as $key => $item ) {
			$p = $item['data'];
			if ( ! $p instanceof WC_Product || ! $p->exists() || $item['quantity'] <= 0 ) {
				continue;
			}
			$link  = $p->is_visible() ? $p->get_permalink( $item ) : '';
			$img   = $p->get_image( 'woocommerce_gallery_thumbnail', [ 'class' => 'tb-di-img', 'alt' => '' ] );
			$meta  = wc_get_formatted_cart_item_data( $item, true );
			$items .= '<li class="tb-di" data-key="' . esc_attr( $key ) . '">'
				. ( $link ? '<a href="' . esc_url( $link ) . '" tabindex="-1">' . $img . '</a>' : $img )
				. '<div class="tb-di-body"><p class="tb-di-name">' . ( $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $p->get_name() ) . '</a>' : esc_html( $p->get_name() ) ) . '</p>'
				. ( $meta ? '<p class="tb-di-meta">' . esc_html( str_replace( "\n", ' · ', trim( $meta ) ) ) . '</p>' : '' )
				. '<div class="tb-di-row"><span class="tb-qty"><button type="button" data-qty="-1" aria-label="' . esc_attr__( 'Retirer un', 'tabula' ) . '">−</button><span>' . (int) $item['quantity'] . '</span><button type="button" data-qty="1" aria-label="' . esc_attr__( 'Ajouter un', 'tabula' ) . '">+</button></span>'
				. '<b class="tb-di-price">' . wp_kses_post( $cart->get_product_subtotal( $p, $item['quantity'] ) ) . '</b></div>'
				. '<button type="button" class="tb-di-del" data-del aria-label="' . esc_attr( sprintf( /* translators: %s: product */ __( 'Retirer « %s » du panier', 'tabula' ), $p->get_name() ) ) . '">' . esc_html__( 'Retirer', 'tabula' ) . '</button>'
				. '</div></li>';
		}
		return '<div class="tb-drawer-body">' . self::progress() . '<ul class="tb-drawer-items">' . $items . '</ul>'
			. '<div class="tb-drawer-foot"><p class="tb-drawer-sub"><span>' . esc_html__( 'Sous-total', 'tabula' ) . '</span><b>' . wp_kses_post( $cart->get_cart_subtotal() ) . '</b></p>'
			. '<p class="tb-drawer-note">' . esc_html__( 'Livraison et codes promo à l’étape suivante.', 'tabula' ) . '</p>'
			. '<a class="tb-btn-shop" href="' . esc_url( wc_get_checkout_url() ) . '">' . esc_html__( 'Commander', 'tabula' ) . '</a>'
			. '<a class="tb-btn-shop tb-btn-shop--ghost" href="' . esc_url( wc_get_cart_url() ) . '">' . esc_html__( 'Voir le panier', 'tabula' ) . '</a></div></div>';
	}

	public static function count(): int {
		return WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
	}

	public static function fragments( $f ) {
		$f['div.tb-drawer-body'] = self::body();
		$f['span.tb-drawer-count'] = '<span class="tb-drawer-count">' . self::count() . '</span>';
		return $f;
	}

	public static function drawer(): void {
		if ( ! Tabula_Shop::settings()['drawer'] || is_cart() || is_checkout() ) {
			return;
		}
		echo '<div class="tb-drawer" data-tb-drawer hidden><div class="tb-drawer-veil" data-close></div>'
			. '<aside class="tb-drawer-panel" role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Votre panier', 'tabula' ) . '">'
			. '<header class="tb-drawer-head"><p>' . esc_html__( 'Votre panier', 'tabula' ) . ' <span class="tb-drawer-count">' . self::count() . '</span></p><button type="button" class="tb-drawer-x" data-close aria-label="' . esc_attr__( 'Fermer le panier', 'tabula' ) . '">' . Tabula_Shop_Templates::icon( 'x' ) . '</button></header>'
			. self::body() // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			. '</aside></div>';
	}
}
