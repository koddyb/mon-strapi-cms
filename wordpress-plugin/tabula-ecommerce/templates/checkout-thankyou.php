<?php
/**
 * Commande reçue (remplace checkout/thankyou.php de WooCommerce) : confirmation claire, résumé en
 * une ligne, puis le détail de la commande et les adresses (gabarits WooCommerce, mis en forme par
 * la charte). Les actions de WooCommerce sont toutes conservées (instructions de paiement, suivi…).
 *
 * @package Tabula
 * @var WC_Order|false $order
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="woocommerce-order tb-ty">
	<?php
	if ( $order ) :
		do_action( 'woocommerce_before_thankyou', $order->get_id() );

		if ( $order->has_status( 'failed' ) ) :
			$failed = apply_filters( 'woocommerce_thankyou_order_failed_text', esc_html__( 'Unfortunately your order cannot be processed as the originating bank/merchant has declined your transaction. Please attempt your purchase again.', 'woocommerce' ), $order );
			?>
			<p class="woocommerce-notice woocommerce-notice--error woocommerce-thankyou-order-failed"><?php echo wp_kses_post( is_string( $failed ) ? $failed : '' ); ?></p>
			<p class="woocommerce-notice woocommerce-notice--error woocommerce-thankyou-order-failed-actions">
				<a href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>" class="button pay"><?php esc_html_e( 'Pay', 'woocommerce' ); ?></a>
				<?php if ( is_user_logged_in() ) : ?>
					<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" class="button pay"><?php esc_html_e( 'My account', 'woocommerce' ); ?></a>
				<?php endif; ?>
			</p>
		<?php else : ?>
			<header class="tb-ty-head">
				<div class="tb-ty-head-t">
					<p class="tb-ty-num">
						<?php
						/* translators: %s: order number */
						printf( esc_html__( 'Commande n° %s', 'tabula' ), esc_html( $order->get_order_number() ) );
						?>
					</p>
					<?php wc_get_template( 'checkout/order-received.php', [ 'order' => $order ] ); ?>
					<?php if ( $order->get_billing_email() ) : ?>
						<p class="tb-ty-lead">
							<?php
							/* translators: %s: customer e-mail */
							printf( wp_kses( __( 'Un e-mail de confirmation vient d’être envoyé à %s.', 'tabula' ), [] ), '<b>' . esc_html( $order->get_billing_email() ) . '</b>' );
							?>
						</p>
					<?php endif; ?>
				</div>
			</header>

			<ul class="woocommerce-order-overview woocommerce-thankyou-order-details order_details tb-ty-overview">
				<li class="woocommerce-order-overview__order order">
					<span><?php esc_html_e( 'Commande', 'tabula' ); ?></span>
					<strong><?php echo esc_html( $order->get_order_number() ); ?></strong>
				</li>
				<li class="woocommerce-order-overview__date date">
					<span><?php esc_html_e( 'Date', 'tabula' ); ?></span>
					<strong><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></strong>
				</li>
				<li class="woocommerce-order-overview__total total">
					<span><?php esc_html_e( 'Total', 'tabula' ); ?></span>
					<strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong>
				</li>
				<?php if ( $order->get_payment_method_title() ) : ?>
					<li class="woocommerce-order-overview__payment-method method">
						<span><?php esc_html_e( 'Paiement', 'tabula' ); ?></span>
						<strong><?php echo wp_kses_post( $order->get_payment_method_title() ); ?></strong>
					</li>
				<?php endif; ?>
			</ul>
		<?php endif; ?>

		<div class="tb-ty-body">
			<?php do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() ); ?>
			<?php do_action( 'woocommerce_thankyou', $order->get_id() ); ?>
		</div>

		<?php if ( ! $order->has_status( 'failed' ) ) : ?>
			<p class="tb-ty-actions">
				<a class="button tb-ty-continue" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Continuer mes achats', 'tabula' ); ?></a>
				<?php if ( is_user_logged_in() && $order->get_user_id() === get_current_user_id() ) : ?>
					<a class="tb-ty-link" href="<?php echo esc_url( $order->get_view_order_url() ); ?>"><?php esc_html_e( 'Suivre ma commande', 'tabula' ); ?></a>
				<?php else : ?>
					<a class="tb-ty-link" href="<?php echo esc_url( Tabula_Pages::url_for( 'contact' ) ); ?>"><?php esc_html_e( 'Une question ? Écrivez-nous', 'tabula' ); ?></a>
				<?php endif; ?>
			</p>
		<?php endif; ?>
	<?php else : ?>
		<?php wc_get_template( 'checkout/order-received.php', [ 'order' => false ] ); ?>
	<?php endif; ?>
</div>
