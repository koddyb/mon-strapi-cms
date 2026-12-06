<?php
/**
 * Page 404 de Tabula : contenu de la page Elementor « Page introuvable (404) »
 * (voir Tabula_Error_Page), entre l'en-tête et le pied de page du site.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

get_header();
echo Tabula_Error_Page::html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendu par Elementor.
get_footer();
