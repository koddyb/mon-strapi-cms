<?php
/**
 * Widgets Elementor de la boutique (catégorie « Tabula ») : Produits, Catégories de produits,
 * Produit vedette. Chargé par Tabula_Shop_Render::widgets().
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

abstract class Tabula_Shop_Widget extends Widget_Base {

	public function get_categories(): array {
		return [ 'tabula' ];
	}

	public function get_style_depends(): array {
		return [ 'tabula-shop' ];
	}

	public function get_script_depends(): array {
		return [ 'tabula-shop' ];
	}

	protected function is_dynamic_content(): bool {
		return true;
	}

	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	protected function yes_no( string $key, string $label, string $default = 'yes', string $desc = '' ): void {
		$this->add_control( $key, [
			'label'       => $label,
			'type'        => Controls_Manager::SWITCHER,
			'label_on'    => __( 'Oui', 'tabula' ),
			'label_off'   => __( 'Non', 'tabula' ),
			'default'     => $default,
			'description' => $desc,
		] );
	}

	protected static function product_cats(): array {
		$out   = [ '' => __( 'Toutes', 'tabula' ) ];
		$terms = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false ] );
		foreach ( is_array( $terms ) ? $terms : [] as $t ) {
			$out[ $t->slug ] = $t->name;
		}
		return $out;
	}

	protected static function products_list(): array {
		$out = [];
		if ( ! function_exists( 'wc_get_products' ) ) {
			return $out;
		}
		foreach ( wc_get_products( [ 'status' => 'publish', 'limit' => 200, 'orderby' => 'title', 'order' => 'ASC' ] ) as $p ) {
			$out[ (string) $p->get_id() ] = $p->get_name();
		}
		return $out;
	}

	protected function in_editor(): bool {
		return class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode();
	}
}

/** Grille ou carrousel de produits. */
class Tabula_Widget_Products extends Tabula_Shop_Widget {

	public function get_name(): string {
		return 'tabula-products';
	}

	public function get_title(): string {
		return __( 'Produits', 'tabula' );
	}

	public function get_icon(): string {
		return 'eicon-products';
	}

	public function get_keywords(): array {
		return [ 'produits', 'boutique', 'woocommerce', 'grille', 'carrousel', 'tabula' ];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => __( 'Produits', 'tabula' ) ] );
		$this->add_control( 'source', [
			'label'   => __( 'Produits affichés', 'tabula' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [
				'recent'   => __( 'Les plus récents', 'tabula' ),
				'best'     => __( 'Meilleures ventes', 'tabula' ),
				'sale'     => __( 'En promotion', 'tabula' ),
				'featured' => __( 'Mis en avant', 'tabula' ),
				'rated'    => __( 'Les mieux notés', 'tabula' ),
				'category' => __( 'D’une catégorie', 'tabula' ),
				'ids'      => __( 'Choisis à la main', 'tabula' ),
				'auto'     => __( 'Selon la page (catalogue, catégorie)', 'tabula' ),
			],
			'default' => 'recent',
		] );
		$this->add_control( 'category', [
			'label'     => __( 'Catégorie', 'tabula' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => self::product_cats(),
			'default'   => '',
			'condition' => [ 'source!' => 'ids' ],
		] );
		$this->add_control( 'ids', [
			'label'       => __( 'Produits', 'tabula' ),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'options'     => self::products_list(),
			'label_block' => true,
			'condition'   => [ 'source' => 'ids' ],
		] );
		$this->add_control( 'count', [
			'label'   => __( 'Nombre de produits', 'tabula' ),
			'type'    => Controls_Manager::NUMBER,
			'min'     => 1,
			'max'     => 48,
			'default' => 8,
		] );
		$this->add_control( 'layout', [
			'label'     => __( 'Présentation', 'tabula' ),
			'type'      => Controls_Manager::SELECT,
			'options'   => [ 'grid' => __( 'Grille', 'tabula' ), 'carousel' => __( 'Carrousel', 'tabula' ) ],
			'default'   => 'grid',
			'separator' => 'before',
		] );
		$this->yes_no( 'filters', __( 'Filtres par catégorie', 'tabula' ), '', __( 'Des boutons au-dessus de la grille (si « Catégorie » vaut « Toutes »).', 'tabula' ) );
		$this->yes_no( 'sort', __( 'Menu de tri', 'tabula' ), '' );
		$this->yes_no( 'more', __( 'Bouton « Voir plus »', 'tabula' ), '' );
		$this->add_control( 'more_text', [
			'label'       => __( 'Texte du bouton', 'tabula' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => __( 'Voir plus de produits', 'tabula' ),
			'condition'   => [ 'more' => 'yes' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_card', [ 'label' => __( 'Cartes', 'tabula' ) ] );
		$this->add_responsive_control( 'columns', [
			'label'          => __( 'Colonnes', 'tabula' ),
			'type'           => Controls_Manager::SELECT,
			'options'        => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5' ],
			'default'        => '4',
			'tablet_default' => '3',
			'mobile_default' => '2',
		] );
		$this->add_control( 'style', [
			'label'   => __( 'Style des cartes', 'tabula' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [ 'simple' => __( 'Épuré (photo et texte)', 'tabula' ), 'card' => __( 'Carte', 'tabula' ), 'overlay' => __( 'Texte sur la photo', 'tabula' ), 'row' => __( 'Liste compacte (vignette et texte)', 'tabula' ) ],
			'default' => 'simple',
		] );
		$this->add_control( 'ratio', [
			'label'   => __( 'Format des photos', 'tabula' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [ '' => __( 'Celui de la boutique', 'tabula' ), '4/5' => __( 'Portrait (4:5)', 'tabula' ), '3/4' => __( 'Portrait haut (3:4)', 'tabula' ), '1/1' => __( 'Carré', 'tabula' ), '4/3' => __( 'Paysage (4:3)', 'tabula' ) ],
			'default' => '',
		] );
		$this->yes_no( 'show_cat', __( 'Catégorie', 'tabula' ) );
		$this->yes_no( 'rating', __( 'Note des avis', 'tabula' ) );
		$this->yes_no( 'quick', __( 'Bouton « Ajouter »', 'tabula' ) );
		$this->yes_no( 'hover', __( '2e photo au survol', 'tabula' ) );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s = $this->get_settings_for_display();
		echo Tabula_Shop_Render::grid( [ // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendu échappé.
			'source'    => $s['source'] ?? 'recent',
			'category'  => $s['category'] ?? '',
			'ids'       => (array) ( $s['ids'] ?? [] ),
			'count'     => (int) ( $s['count'] ?? 8 ),
			'cols'        => (int) ( $s['columns'] ?? 4 ),
			'cols_tablet' => (int) ( $s['columns_tablet'] ?? 0 ),
			'cols_mobile' => (int) ( $s['columns_mobile'] ?? 0 ),
			'layout'    => $s['layout'] ?? 'grid',
			'filters'   => 'yes' === ( $s['filters'] ?? '' ),
			'sort'      => 'yes' === ( $s['sort'] ?? '' ),
			'more'      => 'yes' === ( $s['more'] ?? '' ),
			'more_text' => $s['more_text'] ?? '',
			'style'     => $s['style'] ?? 'simple',
			'ratio'     => $s['ratio'] ?? '',
			'show_cat'  => 'yes' === ( $s['show_cat'] ?? 'yes' ),
			'rating'    => 'yes' === ( $s['rating'] ?? 'yes' ),
			'quick'     => 'yes' === ( $s['quick'] ?? 'yes' ),
			'hover'     => 'yes' === ( $s['hover'] ?? 'yes' ),
			'editor'    => $this->in_editor(),
		] );
	}
}

/** Catégories de produits (photo, carte ou liste). */
class Tabula_Widget_Product_Cats extends Tabula_Shop_Widget {

	public function get_name(): string {
		return 'tabula-product-cats';
	}

	public function get_title(): string {
		return __( 'Catégories de produits', 'tabula' );
	}

	public function get_icon(): string {
		return 'eicon-product-categories';
	}

	public function get_keywords(): array {
		return [ 'catégories', 'collections', 'boutique', 'woocommerce', 'tabula' ];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => __( 'Catégories', 'tabula' ) ] );
		$opts  = [];
		$terms = get_terms( [ 'taxonomy' => 'product_cat', 'hide_empty' => false ] );
		foreach ( is_array( $terms ) ? $terms : [] as $t ) {
			$opts[ (string) $t->term_id ] = $t->name;
		}
		$this->add_control( 'ids', [
			'label'       => __( 'Catégories (vide = les principales)', 'tabula' ),
			'type'        => Controls_Manager::SELECT2,
			'multiple'    => true,
			'options'     => $opts,
			'label_block' => true,
		] );
		$this->add_control( 'count', [ 'label' => __( 'Nombre', 'tabula' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 24, 'default' => 4 ] );
		$this->add_control( 'style', [
			'label'   => __( 'Présentation', 'tabula' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [ 'photo' => __( 'Texte sur la photo', 'tabula' ), 'card' => __( 'Photo et texte dessous', 'tabula' ), 'list' => __( 'Liste avec flèches', 'tabula' ) ],
			'default' => 'photo',
		] );
		$this->add_responsive_control( 'columns', [
			'label'          => __( 'Colonnes', 'tabula' ),
			'type'           => Controls_Manager::SELECT,
			'options'        => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6' ],
			'default'        => '4',
			'tablet_default' => '2',
			'mobile_default' => '2',
		] );
		$this->add_control( 'ratio', [
			'label'   => __( 'Format des photos', 'tabula' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [ '4/5' => __( 'Portrait (4:5)', 'tabula' ), '3/4' => __( 'Portrait haut (3:4)', 'tabula' ), '1/1' => __( 'Carré', 'tabula' ), '4/3' => __( 'Paysage (4:3)', 'tabula' ), '3/2' => __( 'Paysage large (3:2)', 'tabula' ) ],
			'default' => '4/5',
		] );
		$this->yes_no( 'show_count', __( 'Nombre de produits', 'tabula' ) );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s = $this->get_settings_for_display();
		echo Tabula_Shop_Render::categories( [ // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			'ids'        => (array) ( $s['ids'] ?? [] ),
			'count'      => (int) ( $s['count'] ?? 4 ),
			'style'      => $s['style'] ?? 'photo',
			'cols'        => (int) ( $s['columns'] ?? 4 ),
			'cols_tablet' => (int) ( $s['columns_tablet'] ?? 0 ),
			'cols_mobile' => (int) ( $s['columns_mobile'] ?? 0 ),
			'ratio'      => $s['ratio'] ?? '4/5',
			'show_count' => 'yes' === ( $s['show_count'] ?? 'yes' ),
			'editor'     => $this->in_editor(),
		] );
	}
}

/** Un produit mis en valeur : galerie, prix, description, bouton d'achat, réassurance. */
class Tabula_Widget_Product extends Tabula_Shop_Widget {

	public function get_name(): string {
		return 'tabula-product';
	}

	public function get_title(): string {
		return __( 'Produit vedette', 'tabula' );
	}

	public function get_icon(): string {
		return 'eicon-single-product';
	}

	public function get_keywords(): array {
		return [ 'produit', 'vedette', 'boutique', 'woocommerce', 'tabula' ];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [ 'label' => __( 'Produit', 'tabula' ) ] );
		$this->add_control( 'id', [
			'label'       => __( 'Produit', 'tabula' ),
			'type'        => Controls_Manager::SELECT2,
			'options'     => [ '' => __( 'Le dernier produit mis en avant', 'tabula' ) ] + self::products_list(),
			'label_block' => true,
			'default'     => '',
		] );
		$this->add_control( 'side', [
			'label'   => __( 'Photo', 'tabula' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [ 'left' => __( 'À gauche', 'tabula' ), 'right' => __( 'À droite', 'tabula' ) ],
			'default' => 'left',
		] );
		$this->yes_no( 'desc', __( 'Description courte', 'tabula' ) );
		$this->add_control( 'button', [ 'label' => __( 'Texte du bouton', 'tabula' ), 'type' => Controls_Manager::TEXT, 'placeholder' => __( 'Ajouter au panier', 'tabula' ) ] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s = $this->get_settings_for_display();
		echo Tabula_Shop_Render::product( [ // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			'id'     => (int) ( $s['id'] ?? 0 ),
			'side'   => $s['side'] ?? 'left',
			'desc'   => 'yes' === ( $s['desc'] ?? 'yes' ),
			'button' => $s['button'] ?? '',
			'editor' => $this->in_editor(),
		] );
	}
}
