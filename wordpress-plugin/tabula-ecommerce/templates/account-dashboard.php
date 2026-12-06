<?php
/**
 * Mon compte › Mon espace : bonjour, dernière commande et raccourcis.
 * Remplace myaccount/dashboard.php de WooCommerce (ses actions sont conservées).
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

$tb_user   = wp_get_current_user();
$tb_name   = $tb_user->first_name ?: $tb_user->display_name;
$tb_orders = wc_get_orders( [ 'customer_id' => get_current_user_id(), 'limit' => 1, 'return' => 'objects', 'orderby' => 'date', 'order' => 'DESC' ] );
$tb_count  = (int) wc_get_customer_order_count( get_current_user_id() );
$tb_last   = $tb_orders ? $tb_orders[0] : null;
$tb_cards  = [
	[ 'package', __( 'Mes commandes', 'tabula' ), $tb_count ? sprintf( /* translators: %d: orders */ _n( '%d commande', '%d commandes', $tb_count, 'tabula' ), $tb_count ) : __( 'Aucune commande pour l’instant', 'tabula' ), wc_get_account_endpoint_url( 'orders' ) ],
	[ 'map-pin', __( 'Mes adresses', 'tabula' ), __( 'Livraison et facturation', 'tabula' ), wc_get_account_endpoint_url( 'edit-address' ) ],
	[ 'user', __( 'Mes informations', 'tabula' ), __( 'Nom, e-mail, mot de passe', 'tabula' ), wc_get_account_endpoint_url( 'edit-account' ) ],
];
?>
<div class="tb-acc-dash">
	<p class="tb-acc-hello"><?php echo esc_html( sprintf( /* translators: %s: first name */ __( 'Bonjour %s', 'tabula' ), $tb_name ) ); ?></p>
	<p class="tb-acc-sub"><?php esc_html_e( 'Retrouvez ici vos commandes, vos adresses et vos informations.', 'tabula' ); ?></p>

	<?php if ( $tb_last ) : ?>
		<a class="tb-acc-last" href="<?php echo esc_url( $tb_last->get_view_order_url() ); ?>">
			<span class="tb-acc-last-label"><?php esc_html_e( 'Dernière commande', 'tabula' ); ?></span>
			<b><?php echo esc_html( sprintf( /* translators: %s: order number */ __( 'Commande n° %s', 'tabula' ), $tb_last->get_order_number() ) ); ?></b>
			<span><?php echo esc_html( wc_format_datetime( $tb_last->get_date_created() ) ); ?> · <?php echo wp_kses_post( $tb_last->get_formatted_order_total() ); ?></span>
			<em class="tb-acc-status is-<?php echo esc_attr( $tb_last->get_status() ); ?>"><?php echo esc_html( wc_get_order_status_name( $tb_last->get_status() ) ); ?></em>
			<?php echo Tabula_Shop_Templates::icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</a>
	<?php endif; ?>

	<div class="tb-acc-cards">
		<?php foreach ( $tb_cards as [ $tb_ic, $tb_t, $tb_s, $tb_u ] ) : ?>
			<a class="tb-acc-card" href="<?php echo esc_url( $tb_u ); ?>">
				<span class="tb-acc-card-ic"><?php echo Tabula_Shop_Templates::icon( $tb_ic ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<b><?php echo esc_html( $tb_t ); ?></b>
				<small><?php echo esc_html( $tb_s ); ?></small>
			</a>
		<?php endforeach; ?>
	</div>

	<a class="tb-btn-shop" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Continuer mes achats', 'tabula' ); ?></a>
</div>
<?php
do_action( 'woocommerce_account_dashboard' );
do_action( 'woocommerce_before_my_account' ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- action d'origine.
do_action( 'woocommerce_after_my_account' ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
