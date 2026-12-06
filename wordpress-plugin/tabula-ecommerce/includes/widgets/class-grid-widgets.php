<?php
/**
 * Widgets Elementor « Grille de projets » et « Grille d'articles » (catégorie Tabula).
 *
 * Chargé seulement quand Elementor enregistre ses widgets (Tabula_Grids::widgets).
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

abstract class Tabula_Grid_Widget extends Widget_Base {

	/** « projets » ou « articles ». */
	abstract protected function kind(): string;

	public function get_categories(): array {
		return [ 'tabula' ];
	}

	public function get_style_depends(): array {
		return [ 'tabula-grids' ];
	}

	public function get_script_depends(): array {
		return [ 'tabula-grids' ];
	}

	/** Contenu toujours à jour (nouveaux projets, nouveaux articles) : pas de mise en cache du rendu. */
	protected function is_dynamic_content(): bool {
		return true;
	}

	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	/** Catégories proposées dans le panneau. */
	private function category_options(): array {
		$tax   = 'projets' === $this->kind() ? Tabula_Portfolio::TAX : 'category';
		$out   = [ '' => __( 'Toutes', 'tabula' ) ];
		$terms = get_terms( [ 'taxonomy' => $tax, 'hide_empty' => false ] );
		foreach ( is_array( $terms ) ? $terms : [] as $t ) {
			$out[ $t->slug ] = $t->name;
		}
		return $out;
	}

	protected function register_controls(): void {
		$projects = 'projets' === $this->kind();

		$this->start_controls_section( 'section_content', [ 'label' => $projects ? __( 'Projets', 'tabula' ) : __( 'Articles', 'tabula' ) ] );
		$this->add_control( 'count', [
			'label'   => $projects ? __( 'Nombre de projets', 'tabula' ) : __( 'Nombre d’articles', 'tabula' ),
			'type'    => Controls_Manager::NUMBER,
			'min'     => 1,
			'max'     => 48,
			'default' => $projects ? 6 : 3,
		] );
		$this->add_control( 'category', [
			'label'   => __( 'Catégorie', 'tabula' ),
			'type'    => Controls_Manager::SELECT,
			'options' => $this->category_options(),
			'default' => '',
		] );
		$this->add_control( 'order', [
			'label'   => __( 'Ordre', 'tabula' ),
			'type'    => Controls_Manager::SELECT,
			'options' => $projects
				? [ 'date' => __( 'Les plus récents d’abord', 'tabula' ), 'menu' => __( 'Ordre choisi (Attributs › Ordre)', 'tabula' ), 'title' => __( 'Par titre', 'tabula' ), 'rand' => __( 'Au hasard', 'tabula' ) ]
				: [ 'date' => __( 'Les plus récents d’abord', 'tabula' ), 'title' => __( 'Par titre', 'tabula' ), 'rand' => __( 'Au hasard', 'tabula' ) ],
			'default' => 'date',
		] );
		$this->add_control( 'filters', [
			'label'       => __( 'Filtres par catégorie', 'tabula' ),
			'type'        => Controls_Manager::SWITCHER,
			'label_on'    => __( 'Oui', 'tabula' ),
			'label_off'   => __( 'Non', 'tabula' ),
			'default'     => '',
			'description' => __( 'Des boutons au-dessus de la grille pour n’afficher qu’une catégorie (si « Catégorie » vaut « Toutes »).', 'tabula' ),
		] );
		$this->add_control( 'more', [
			'label'       => __( 'Bouton « Voir plus »', 'tabula' ),
			'type'        => Controls_Manager::SWITCHER,
			'label_on'    => __( 'Oui', 'tabula' ),
			'label_off'   => __( 'Non', 'tabula' ),
			'default'     => '',
			'separator'   => 'before',
			'description' => $projects ? __( 'Affiche les projets suivants sous la grille, sans quitter la page.', 'tabula' ) : __( 'Affiche les articles suivants sous la grille, sans quitter la page.', 'tabula' ),
		] );
		$this->add_control( 'more_text', [
			'label'       => __( 'Texte du bouton', 'tabula' ),
			'type'        => Controls_Manager::TEXT,
			'placeholder' => __( 'Voir plus', 'tabula' ),
			'condition'   => [ 'more' => 'yes' ],
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_layout', [ 'label' => __( 'Mise en page', 'tabula' ) ] );
		$this->add_responsive_control( 'columns', [
			'label'          => __( 'Colonnes', 'tabula' ),
			'type'           => Controls_Manager::SELECT,
			'options'        => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4' ],
			'default'        => '3',
			'tablet_default' => '2',
			'mobile_default' => '1',
			'selectors'      => [ '{{WRAPPER}} .tb-grid' => '--tb-cols: {{VALUE}};' ],
		] );
		$this->add_control( 'style', [
			'label'   => __( 'Présentation', 'tabula' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [ 'card' => __( 'Cartes', 'tabula' ), 'simple' => __( 'Épurée (image et texte)', 'tabula' ) ],
			'default' => 'card',
		] );
		$this->add_control( 'ratio', [
			'label'   => __( 'Format des images', 'tabula' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [ '16/9' => __( 'Paysage 16:9', 'tabula' ), '3/2' => __( 'Paysage 3:2', 'tabula' ), '4/3' => __( 'Paysage 4:3', 'tabula' ), '1/1' => __( 'Carré', 'tabula' ), '4/5' => __( 'Portrait 4:5', 'tabula' ) ],
			'default' => $projects ? '4/3' : '16/9',
		] );
		$this->add_control( 'show_cat', [
			'label'     => __( 'Afficher la catégorie', 'tabula' ),
			'type'      => Controls_Manager::SWITCHER,
			'label_on'  => __( 'Oui', 'tabula' ),
			'label_off' => __( 'Non', 'tabula' ),
			'default'   => 'yes',
		] );
		if ( ! $projects ) {
			$this->add_control( 'show_date', [
				'label'     => __( 'Afficher la date', 'tabula' ),
				'type'      => Controls_Manager::SWITCHER,
				'label_on'  => __( 'Oui', 'tabula' ),
				'label_off' => __( 'Non', 'tabula' ),
				'default'   => 'yes',
			] );
		}
		$this->add_control( 'show_excerpt', [
			'label'     => __( 'Afficher le résumé', 'tabula' ),
			'type'      => Controls_Manager::SWITCHER,
			'label_on'  => __( 'Oui', 'tabula' ),
			'label_off' => __( 'Non', 'tabula' ),
			'default'   => 'yes',
		] );
		$this->end_controls_section();

		$this->start_controls_section( 'section_style', [ 'label' => __( 'Cartes', 'tabula' ), 'tab' => Controls_Manager::TAB_STYLE ] );
		$this->add_responsive_control( 'gap', [
			'label'      => __( 'Espace entre les cartes', 'tabula' ),
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'rem' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'selectors'  => [ '{{WRAPPER}} .tb-grid-items' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );
		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'title_typography',
			'label'    => __( 'Typographie des titres', 'tabula' ),
			'selector' => '{{WRAPPER}} .tb-gcard-title',
		] );
		$this->add_control( 'title_color', [
			'label'     => __( 'Couleur des titres', 'tabula' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .tb-gcard-title' => 'color: {{VALUE}};' ],
		] );
		$this->end_controls_section();
	}

	protected function render(): void {
		$s      = $this->get_settings_for_display();
		$on     = fn( $k ) => 'yes' === ( $s[ $k ] ?? '' );
		$editor = class_exists( '\Elementor\Plugin' ) && ( \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode() );
		echo Tabula_Grids::render( $this->kind(), [ // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendu échappé dans Tabula_Grids.
			'count'        => (int) ( $s['count'] ?? 6 ),
			'category'     => (string) ( $s['category'] ?? '' ),
			'order'        => (string) ( $s['order'] ?? 'date' ),
			'filters'      => $on( 'filters' ),
			'style'        => (string) ( $s['style'] ?? 'card' ),
			'ratio'        => (string) ( $s['ratio'] ?? '' ),
			'show_cat'     => $on( 'show_cat' ),
			'show_excerpt' => $on( 'show_excerpt' ),
			'show_date'    => $on( 'show_date' ),
			'more'         => $on( 'more' ),
			'more_text'    => (string) ( $s['more_text'] ?? '' ),
			'editor'       => $editor,
		] );
	}
}

final class Tabula_Widget_Projects extends Tabula_Grid_Widget {

	protected function kind(): string {
		return 'projets';
	}

	public function get_name(): string {
		return 'tabula-projects';
	}

	public function get_title(): string {
		return __( 'Grille de projets', 'tabula' );
	}

	public function get_icon(): string {
		return 'eicon-gallery-grid';
	}

	public function get_keywords(): array {
		return [ 'projet', 'projets', 'portfolio', 'réalisations', 'grille', 'tabula' ];
	}
}

final class Tabula_Widget_Posts extends Tabula_Grid_Widget {

	protected function kind(): string {
		return 'articles';
	}

	public function get_name(): string {
		return 'tabula-posts';
	}

	public function get_title(): string {
		return __( 'Grille d’articles', 'tabula' );
	}

	public function get_icon(): string {
		return 'eicon-posts-grid';
	}

	public function get_keywords(): array {
		return [ 'article', 'articles', 'blog', 'actualités', 'grille', 'tabula' ];
	}
}
