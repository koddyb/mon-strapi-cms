<?php
/**
 * Mon compte › Mes adresses : une carte par adresse (icône, adresse ou état vide, bouton).
 * Remplace myaccount/my-address.php de WooCommerce.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

$tb_types = [ 'billing' => [ __( 'Adresse de facturation', 'tabula' ), 'credit-card' ] ];
if ( ! wc_ship_to_billing_address_only() && wc_shipping_enabled() ) {
	$tb_types = [ 'shipping' => [ __( 'Adresse de livraison', 'tabula' ), 'package' ] ] + $tb_types;
}
?>
<p class="tb-acc-sub"><?php esc_html_e( 'Ces adresses sont proposées automatiquement à la commande.', 'tabula' ); ?></p>
<div class="tb-acc-addresses">
	<?php foreach ( $tb_types as $tb_key => [ $tb_title, $tb_ic ] ) : ?>
		<?php $tb_addr = wc_get_account_formatted_address( $tb_key ); ?>
		<section class="tb-acc-address<?php echo $tb_addr ? '' : ' is-empty'; ?>">
			<span class="tb-acc-card-ic"><?php echo Tabula_Shop_Templates::icon( $tb_ic ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<h2><?php echo esc_html( $tb_title ); ?></h2>
			<?php if ( $tb_addr ) : ?>
				<address><?php echo wp_kses_post( $tb_addr ); ?></address>
			<?php else : ?>
				<p><?php esc_html_e( 'Aucune adresse enregistrée pour l’instant.', 'tabula' ); ?></p>
			<?php endif; ?>
			<a class="tb-btn-shop<?php echo $tb_addr ? ' tb-btn-shop--ghost' : ''; ?>" href="<?php echo esc_url( wc_get_endpoint_url( 'edit-address', $tb_key ) ); ?>"><?php echo $tb_addr ? esc_html__( 'Modifier', 'tabula' ) : esc_html__( 'Ajouter une adresse', 'tabula' ); ?></a>
			<?php do_action( 'woocommerce_my_account_after_my_address', $tb_key ); ?>
		</section>
	<?php endforeach; ?>
</div>
