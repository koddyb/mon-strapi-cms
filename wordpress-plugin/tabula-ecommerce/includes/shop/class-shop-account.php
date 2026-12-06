<?php
/**
 * Mon compte : navigation claire (icônes, libellés à la première personne), tableau de bord
 * utile (dernière commande, raccourcis), connexion et inscription en deux cartes. Les gabarits
 * de WooCommerce sont gardés (champs, sécurité, extensions) ; seul le tableau de bord est remplacé.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Shop_Account {

	public static function init(): void {
		add_filter( 'woocommerce_account_menu_items', [ __CLASS__, 'menu' ], 20 );
		add_filter( 'wc_get_template', [ __CLASS__, 'template' ], 10, 2 );
		add_filter( 'woocommerce_thankyou_order_received_text', fn() => __( 'Merci pour votre commande !', 'tabula' ) );
		// Page Commande : une ligne discrète pour le code promo (pas un bandeau d'alerte).
		add_filter( 'woocommerce_checkout_coupon_message', fn() => esc_html__( 'Vous avez un code promo ?', 'tabula' ) . ' <a href="#" role="button" aria-label="' . esc_attr__( 'Saisir un code promo', 'tabula' ) . '" aria-controls="woocommerce-checkout-form-coupon" aria-expanded="false" class="showcoupon">' . esc_html__( 'Ajouter un code', 'tabula' ) . '</a>' );
		add_action( 'woocommerce_register_form_start', [ __CLASS__, 'benefits' ], 1 );
		add_action( 'woocommerce_login_form_start', [ __CLASS__, 'login_intro' ], 1 );
		add_action( 'woocommerce_before_edit_account_form', fn() => print( '<h2 class="tb-acc-title">' . esc_html__( 'Mes informations', 'tabula' ) . '</h2>' ), 1 );
		// Icône compte de l'en-tête (élément natif d'Astra) : vers la page « Mon compte », connecté ou non.
		add_filter( 'astra_get_option_header-account-login-link', [ __CLASS__, 'header_link' ] );
		add_filter( 'astra_get_option_header-account-logout-link', [ __CLASS__, 'header_link' ] );
	}

	/**
	 * Astra gratuit n'a aucun lien une fois connecté (icône inerte) et envoie vers wp-login.php sinon :
	 * la page Mon compte de WooCommerce les remplace. Un lien choisi dans Personnaliser est respecté.
	 */
	public static function header_link( $value ) {
		$url = is_array( $value ) ? (string) ( $value['url'] ?? '' ) : '';
		if ( '' !== $url && 0 !== strpos( $url, wp_login_url() ) && 0 !== strpos( $url, esc_url( wp_login_url() ) ) ) {
			return $value;
		}
		$page = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'myaccount' ) : 0;
		if ( $page <= 0 || 'publish' !== get_post_status( $page ) ) {
			return $value;
		}
		return [ 'url' => get_permalink( $page ), 'new_tab' => false, 'link_rel' => '' ];
	}

	public static function menu( array $items ): array {
		$labels = [
			'dashboard'       => __( 'Mon espace', 'tabula' ),
			'orders'          => __( 'Mes commandes', 'tabula' ),
			'downloads'       => __( 'Mes téléchargements', 'tabula' ),
			'edit-address'    => __( 'Mes adresses', 'tabula' ),
			'payment-methods' => __( 'Moyens de paiement', 'tabula' ),
			'edit-account'    => __( 'Mes informations', 'tabula' ),
			'customer-logout' => __( 'Se déconnecter', 'tabula' ),
		];
		foreach ( $labels as $k => $label ) {
			if ( isset( $items[ $k ] ) ) {
				$items[ $k ] = $label;
			}
		}
		// Téléchargements : seulement si la boutique vend des produits téléchargeables.
		if ( isset( $items['downloads'] ) && ! wc_get_products( [ 'downloadable' => true, 'limit' => 1, 'return' => 'ids' ] ) ) {
			unset( $items['downloads'] );
		}
		return $items;
	}

	public static function template( $located, $name ) {
		if ( 'myaccount/dashboard.php' === $name ) {
			return TABULA_DIR . 'templates/account-dashboard.php';
		}
		if ( 'myaccount/my-address.php' === $name ) {
			return TABULA_DIR . 'templates/account-addresses.php';
		}
		// Commande reçue : confirmation, résumé, détail et adresses mis en page par Tabula.
		if ( 'checkout/thankyou.php' === $name ) {
			return TABULA_DIR . 'templates/checkout-thankyou.php';
		}
		return $located;
	}

	public static function login_intro(): void {
		echo '<p class="tb-acc-intro">' . esc_html__( 'Déjà client ? Connectez-vous pour suivre vos commandes et commander plus vite.', 'tabula' ) . '</p>';
	}

	public static function benefits(): void {
		$items = [
			[ 'package', __( 'Suivez vos commandes et leur livraison', 'tabula' ) ],
			[ 'map-pin', __( 'Vos adresses enregistrées pour commander en un clic', 'tabula' ) ],
			[ 'heart', __( 'Les offres réservées aux clients', 'tabula' ) ],
		];
		echo '<p class="tb-acc-intro">' . esc_html__( 'Nouveau client ? Créez votre compte en quelques secondes.', 'tabula' ) . '</p><ul class="tb-acc-benefits">';
		foreach ( $items as [ $ic, $t ] ) {
			echo '<li>' . Tabula_Shop_Templates::icon( $ic ) . '<span>' . esc_html( $t ) . '</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</ul>';
	}
}
