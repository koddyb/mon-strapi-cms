<?php
/**
 * Désinstallation : retire uniquement les réglages internes de Tabula.
 * Les pages, médias, menus, variables et classes Elementor créés restent en place,
 * de même que le formulaire WPForms : ils font désormais partie du site.
 *
 * @package Tabula
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( [ 'tabula_setup_done', 'tabula_style', 'tabula_pages', 'tabula_media', 'tabula_animations', 'tabula_contact', 'tabula_contact_email', 'tabula_wpforms_contact', 'tabula_design_version', 'tabula_layout', 'tabula_auto_spacing', 'tabula_404', 'tabula_rewrite_version', 'tabula_home_hero', 'tabula_section_marks', 'tabula_shop', 'tabula_shop_setup_done', 'tabula_shop_model', 'tabula_shop_plan', 'tabula_shop_keep_projects', 'tabula_shop_samples_named', 'tabula_shop_links_fixed', 'tabula_pp', 'tabula_pp_astra', 'tabula_shop_below_done', 'tabula_newsletter_form' ] as $tabula_option ) {
	delete_option( $tabula_option );
}
delete_transient( 'tabula_activation_redirect' );
delete_transient( 'tabula_design_retry' );
delete_transient( 'tabula_upgrading' );
delete_post_meta_by_key( '_tabula_before_header' );
delete_site_transient( 'tabula_ecommerce_update_info' );
delete_site_option( 'tabula_ecommerce_auto_update_set' );
