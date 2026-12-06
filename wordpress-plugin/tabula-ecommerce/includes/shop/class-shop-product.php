<?php
/**
 * Fiche produit pensée pour la conversion, entièrement réglable dans Apparence › Personnaliser ›
 * WooCommerce › Produit (la section d'Astra : un seul menu pour toute la fiche). Le gabarit reste celui d'Astra et de WooCommerce :
 * Tabula ajoute seulement des éléments au résumé (après le bouton d'achat, à l'endroit où l'ordre
 * d'Astra le place) et une mise en page, chacun avec son interrupteur et ses textes.
 *
 * - résumé qui suit le défilement, galerie à vignettes dessous ou à gauche ;
 * - listes de la description courte en coches, options (taille, couleur…) en boutons ;
 * - stock (« En stock », « Plus que 3 en stock »), estimation de livraison datée ;
 * - réassurance (3 icônes et textes), informations en accordéons sous le bouton d'achat, avis en
 *   pleine largeur sous la fiche.
 *
 * L'ordre des éléments (titre, note, prix…), les logos de paiement, la barre d'achat collante et la
 * largeur du bouton restent les réglages d'Astra (Personnaliser › WooCommerce › Produit).
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Shop_Product {

	const OPTION  = 'tabula_pp';

	/** Icônes proposées pour la réassurance (fichiers de assets/icons). */
	const ICONS = [ 'truck', 'refresh-cw', 'lock', 'shield-check', 'credit-card', 'gift', 'package', 'clock', 'leaf', 'recycle', 'heart', 'award', 'star', 'thumbs-up', 'badge-check', 'headphones', 'message-circle', 'store', 'sparkles', 'sprout', 'map-pin', 'euro' ];

	public static function init(): void {
		add_filter( 'astra_customizer_configurations', [ __CLASS__, 'astra_configs' ], 40 ); // Après Astra (30) : ses réglages sont reclassés.
		// Les listes d'Astra comparent du texte : la section commune (un nombre) lui est passée en texte.
		add_filter( 'customize_sanitize_js_' . Tabula_Shop::OPTION . '[product][below]', [ __CLASS__, 'sanitize_id' ] );
		add_action( 'wp', [ __CLASS__, 'hooks' ] );
		add_filter( 'body_class', [ __CLASS__, 'body_class' ] );
		add_action( 'admin_init', [ __CLASS__, 'upgrade' ] );
	}

	/**
	 * Boutiques créées avant cette fiche : les valeurs de départ d'Astra pour la fiche produit (note
	 * au-dessus du titre, logos de paiement, bouton pleine largeur) sont posées une fois, seulement si
	 * l'ordre des éléments est encore celui d'origine (jamais par-dessus un réglage fait à la main).
	 */
	public static function upgrade(): void {
		if ( get_option( 'tabula_pp_astra' ) || ! get_option( Tabula_Setup::OPTION_DONE ) || ! Tabula_Astra::is_active() ) {
			return;
		}
		update_option( 'tabula_pp_astra', 1, false );
		$s    = (array) get_option( Tabula_Astra::OPTION, [] );
		$cur  = $s['single-product-structure'] ?? null;
		$orig = [ 'category', 'title', 'ratings', 'price', 'short_desc', 'add_cart', 'meta' ];
		if ( null !== $cur && array_values( (array) $cur ) !== $orig ) {
			return;
		}
		$new = Tabula_Shop_Setup::astra_settings( [], [] );
		foreach ( [ 'single-product-structure', 'single-product-cart-button-width', 'single-product-payment-icon-color', 'single-product-payment-list', 'single-product-enable-shipping' ] as $k ) {
			$s[ $k ] = $new[ $k ];
		}
		update_option( Tabula_Astra::OPTION, $s );
		Tabula_Astra::clear_cache();
	}

	public static function defaults(): array {
		$free = Tabula_Shop_Setup::free_threshold() ?: 60;
		return [
			'sticky'           => true,
			'gallery'          => 'bottom',
			'checklist'        => true,
			'pills'            => true,
			'stock'            => true,
			'stock_low'        => 5,
			'delivery'         => true,
			'delivery_cutoff'  => 13,
			'delivery_min'     => 2,
			'delivery_max'     => 4,
			'trust'            => true,
			'trust_1_icon'     => 'truck',
			/* translators: %s: amount */
			'trust_1_text'     => sprintf( __( 'Livraison offerte dès %s', 'tabula' ), Tabula_Shop::money_short( $free ) ),
			'trust_2_icon'     => 'refresh-cw',
			'trust_2_text'     => __( 'Retours gratuits sous 30 jours', 'tabula' ),
			'trust_3_icon'     => 'lock',
			'trust_3_text'     => __( 'Paiement 100 % sécurisé', 'tabula' ),
			'accordions'       => true,
			'shipping_title'   => __( 'Livraison et retours', 'tabula' ),
			/* translators: %s: amount */
			'shipping_text'    => sprintf( __( 'Expédition sous 24 à 48 h, livraison en 2 à 4 jours ouvrés. Livraison offerte dès %s d’achat. Vous avez 30 jours pour changer d’avis : le retour est gratuit et le remboursement part dès réception.', 'tabula' ), Tabula_Shop::money_short( $free ) ),
		];
	}

	public static function get(): array {
		$saved = get_option( self::OPTION, [] );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : [] );
	}

	/* ------------------------------------------------------------------ *
	 * Personnaliser : dans la section « Produit » d'Astra (un seul menu pour la fiche produit)
	 * ------------------------------------------------------------------ */

	/**
	 * Réglages ajoutés à la section « Produit » d'Astra (Personnaliser › WooCommerce › Produit), avec
	 * ses propres contrôles : interrupteurs, listes, textes, options qui n'apparaissent que si leur
	 * interrupteur est activé. Valeurs dans l'option tabula_pp ; sections communes dans tabula_shop.
	 */
	public static function astra_configs( $configs ) {
		if ( ! class_exists( 'Astra_Builder_Helper' ) ) {
			return $configs;
		}
		// Valeur actuelle comme « défaut » (comme Astra : ses contrôles s'initialisent avec).
		$d       = self::get();
		$section = 'section-woo-shop-single';
		$general = Astra_Builder_Helper::$general_tab_config;
		$prio    = 18;
		$when    = fn( string $key ) => [ 'setting' => self::OPTION . '[' . $key . ']', 'operator' => '==', 'value' => true ];
		$add     = function ( string $key, string $control, string $title, array $extra = [] ) use ( &$configs, $d, $section, $general, &$prio ) {
			// Noms de fonctions (Astra enregistre ces réglages en base : pas de fonction anonyme).
			$sanitize = [
				'ast-toggle-control' => [ __CLASS__, 'sanitize_bool' ],
				'number'             => 'absint',
				'ast-select'         => 'sanitize_key',
				'text'               => 'sanitize_text_field',
				'textarea'           => 'sanitize_textarea_field',
			][ $control ];
			$cond      = $extra['when'] ?? null;
			unset( $extra['when'] );
			$configs[] = array_merge( [
				'name'              => self::OPTION . '[' . $key . ']',
				'default'           => $d[ $key ],
				'type'              => 'control',
				'control'           => $control,
				'section'           => $section,
				'title'             => $title,
				'priority'          => $prio++,
				'transport'         => 'refresh',
				'sanitize_callback' => $sanitize,
				'context'           => $cond ? [ $general, $cond ] : [ $general ],
			], $extra );
		};
		$heading = function ( string $id, string $title, string $help = '' ) use ( &$configs, $section, $general, &$prio ) {
			$configs[] = [
				'name'     => 'tabula-pp-' . $id,
				'type'     => 'control',
				'control'  => 'ast-heading',
				'section'  => $section,
				'title'    => $title,
				'priority' => $prio++,
				'settings' => [],
				'context'  => [ $general ],
				'divider'  => [ 'ast_class' => 'ast-top-section-divider' ],
			];
			if ( $help ) {
				$configs[] = [
					'name'     => 'tabula-pp-' . $id . '-help',
					'type'     => 'control',
					'control'  => 'ast-description',
					'section'  => $section,
					'priority' => $prio++,
					'label'    => '',
					'help'     => $help,
					'context'  => [ $general ],
				];
			}
		};
		$icons = self::icon_labels();
		$tip   = fn( string $text ) => [ 'description' => $text ];

		// Une seule section, dans l'ordre de la fiche : galerie, éléments du résumé et leurs réglages,
		// sous le bouton d'achat, barre collante, sections sous la fiche. Les réglages d'Astra sont
		// reclassés et renommés plus bas (même priorités).
		$prio = 20;
		$heading( 'layout', __( 'Galerie et résumé', 'tabula' ) );
		$add( 'gallery', 'ast-select', __( 'Vignettes de la galerie', 'tabula' ), [ 'choices' => [ 'bottom' => __( 'Sous la photo', 'tabula' ), 'left' => __( 'À gauche de la photo', 'tabula' ) ], 'renderAs' => 'text', 'responsive' => false ] );
		$add( 'sticky', 'ast-toggle-control', __( 'Résumé fixe au défilement', 'tabula' ), $tip( __( 'Sur ordinateur, le titre, le prix et le bouton restent visibles pendant qu’on parcourt les photos.', 'tabula' ) ) );

		$prio = 32;
		$configs[] = [
			'name'     => 'tabula-pp-structure-help',
			'type'     => 'control',
			'control'  => 'ast-description',
			'section'  => $section,
			'priority' => $prio++,
			'label'    => '',
			'help'     => esc_html__( 'Glissez pour changer l’ordre. L’œil masque un élément, la flèche ouvre ses réglages.', 'tabula' ),
			'context'  => [ $general ],
		];

		$prio = 43;
		$add( 'checklist', 'ast-toggle-control', __( 'Coches dans la description courte', 'tabula' ), $tip( __( 'Les listes à puces de la description courte s’affichent avec des coches.', 'tabula' ) ) );
		$prio = 45;
		$add( 'pills', 'ast-toggle-control', __( 'Options en boutons', 'tabula' ), $tip( __( 'Taille, couleur… en boutons au lieu de listes déroulantes.', 'tabula' ) ) );

		$prio = 50;
		$heading( 'convert', __( 'Sous le bouton d’achat', 'tabula' ) );
		$add( 'stock', 'ast-toggle-control', __( 'Indicateur de stock', 'tabula' ), $tip( __( '« En stock », ou « Plus que 3 en stock » quand il en reste peu.', 'tabula' ) ) );
		$add( 'stock_low', 'number', __( 'Stock faible à partir de', 'tabula' ), [ 'when' => $when( 'stock' ), 'input_attrs' => [ 'min' => 1, 'max' => 99 ] ] );
		$add( 'delivery', 'ast-toggle-control', __( 'Date de livraison estimée', 'tabula' ), $tip( __( '« Livré entre le … et le … », calculé avec l’heure limite et les délais ci-dessous (jours ouvrés).', 'tabula' ) ) );
		$add( 'delivery_cutoff', 'number', __( 'Heure limite d’expédition le jour même', 'tabula' ), [ 'when' => $when( 'delivery' ), 'input_attrs' => [ 'min' => 0, 'max' => 23 ] ] );
		$add( 'delivery_min', 'number', __( 'Délai minimum (jours ouvrés)', 'tabula' ), [ 'when' => $when( 'delivery' ), 'input_attrs' => [ 'min' => 0, 'max' => 30 ] ] );
		$add( 'delivery_max', 'number', __( 'Délai maximum (jours ouvrés)', 'tabula' ), [ 'when' => $when( 'delivery' ), 'input_attrs' => [ 'min' => 0, 'max' => 60 ] ] );
		$add( 'trust', 'ast-toggle-control', __( 'Réassurance', 'tabula' ), $tip( __( 'Trois icônes avec un texte court : livraison, retours, paiement…', 'tabula' ) ) );
		foreach ( [ 1, 2, 3 ] as $n ) {
			/* translators: %d: item number */
			$add( "trust_{$n}_icon", 'ast-select', sprintf( __( 'Réassurance %d : icône', 'tabula' ), $n ), [ 'when' => $when( 'trust' ), 'choices' => $icons ] );
			/* translators: %d: item number */
			$add( "trust_{$n}_text", 'text', sprintf( __( 'Réassurance %d : texte', 'tabula' ), $n ), [ 'when' => $when( 'trust' ) ] );
		}
		$add( 'accordions', 'ast-toggle-control', __( 'Accordéons au lieu des onglets', 'tabula' ), $tip( __( 'Description, informations et livraison dans des accordéons sous le bouton, au lieu des onglets sous la fiche.', 'tabula' ) ) );
		$add( 'shipping_title', 'text', __( 'Accordéon livraison : titre (vide = masqué)', 'tabula' ), [ 'when' => $when( 'accordions' ) ] );
		$add( 'shipping_text', 'textarea', __( 'Accordéon livraison : texte', 'tabula' ), [ 'when' => $when( 'accordions' ) ] );

		// Réglages d'Astra de la même section : place dans l'ordre ci-dessus et intitulé plus clair.
		$astra = [
			'single-product-breadcrumb-disable'           => [ 23, __( 'Fil d’Ariane', 'tabula' ) ],
			'woo-single-product-structure-divider'        => [ 30, __( 'Éléments du résumé', 'tabula' ) ],
			'single-product-structure'                    => [ 31, '' ],
			'woo-single-product-structure-fields-divider' => [ 40, __( 'Réglages des éléments', 'tabula' ) ],
			'single-product-enable-shipping'              => [ 41, __( 'Mention à côté du prix', 'tabula' ) ],
			'single-product-shipping-text'                => [ 42, __( 'Texte de la mention', 'tabula' ) ],
			'single-product-variation-tabs-layout'        => [ 44, __( 'Disposition des options', 'tabula' ) ],
			'single-product-sticky-add-to-cart-divider'   => [ 70, __( 'Barre d’achat collante', 'tabula' ) ],
			'single-product-sticky-add-to-cart'           => [ 71, __( 'Afficher la barre d’achat au défilement', 'tabula' ) ],
			'single-product-sticky-add-to-cart-position'  => [ 72, __( 'Position', 'tabula' ) ],
			'woo-single-product-sticky-color-divider'     => [ 82, __( 'Couleurs de la barre d’achat collante', 'tabula' ) ], // Onglet Design.
		];
		foreach ( $configs as $i => $c ) {
			$name = preg_replace( '/^' . preg_quote( ASTRA_THEME_SETTINGS, '/' ) . '\[(.+)\]$/', '$1', (string) ( $c['name'] ?? '' ) );
			if ( isset( $astra[ $name ] ) && $section === ( $c['section'] ?? '' ) ) {
				$configs[ $i ]['priority'] = $astra[ $name ][0];
				if ( $astra[ $name ][1] ) {
					$configs[ $i ]['title'] = $astra[ $name ][1];
				}
			}
		}

		$prio = 80;
		// Sections communes (Elementor) sous toutes les fiches : même réglage que Tabula › Apparence.
		$choices = [ '0' => __( 'Aucune', 'tabula' ) ];
		foreach ( Tabula_Shop_Templates::below_choices() as $bid => $btitle ) {
			$choices[ (string) $bid ] = $btitle;
		}
		$below = (int) ( Tabula_Shop::settings()['product']['below'] ?? 0 );
		$help  = $below && in_array( get_post_status( $below ), [ 'publish', 'private' ], true )
			? '<a href="' . esc_url( admin_url( 'post.php?post=' . $below . '&action=elementor' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Modifier ces sections dans Elementor', 'tabula' ) . '</a>'
			: esc_html__( 'Des sections Elementor affichées sous toutes les fiches (pourquoi nous, avis, questions…).', 'tabula' );
		$heading( 'below', __( 'Sous chaque fiche produit', 'tabula' ), $help );
		$configs[] = [
			'name'              => Tabula_Shop::OPTION . '[product][below]',
			'default'           => (string) $below,
			'type'              => 'control',
			'control'           => 'ast-select',
			'section'           => $section,
			'title'             => __( 'Sections communes', 'tabula' ),
			'choices'           => $choices,
			'priority'          => $prio++,
			'transport'         => 'refresh',
			'sanitize_callback' => [ __CLASS__, 'sanitize_id' ],
			'context'           => [ $general ],
		];
		return $configs;
	}

	/** Icônes de réassurance, nommées par ce qu'elles évoquent (liste du Customizer). */
	public static function icon_labels(): array {
		$labels = [
			'truck'          => __( 'Camion (livraison)', 'tabula' ),
			'refresh-cw'     => __( 'Flèches (retours)', 'tabula' ),
			'lock'           => __( 'Cadenas (paiement sécurisé)', 'tabula' ),
			'shield-check'   => __( 'Bouclier (garantie)', 'tabula' ),
			'credit-card'    => __( 'Carte bancaire', 'tabula' ),
			'gift'           => __( 'Cadeau', 'tabula' ),
			'package'        => __( 'Colis', 'tabula' ),
			'clock'          => __( 'Horloge (rapidité)', 'tabula' ),
			'leaf'           => __( 'Feuille (naturel)', 'tabula' ),
			'recycle'        => __( 'Recyclage', 'tabula' ),
			'heart'          => __( 'Cœur', 'tabula' ),
			'award'          => __( 'Médaille (qualité)', 'tabula' ),
			'star'           => __( 'Étoile (avis)', 'tabula' ),
			'thumbs-up'      => __( 'Pouce levé', 'tabula' ),
			'badge-check'    => __( 'Badge validé', 'tabula' ),
			'headphones'     => __( 'Casque (service client)', 'tabula' ),
			'message-circle' => __( 'Bulle (contact)', 'tabula' ),
			'store'          => __( 'Boutique (retrait)', 'tabula' ),
			'sparkles'       => __( 'Étincelles (nouveauté)', 'tabula' ),
			'sprout'         => __( 'Pousse (bio)', 'tabula' ),
			'map-pin'        => __( 'Repère (fabriqué en France)', 'tabula' ),
			'euro'           => __( 'Euro (prix)', 'tabula' ),
		];
		return array_intersect_key( $labels, array_flip( self::ICONS ) ) + array_combine( self::ICONS, self::ICONS );
	}

	public static function sanitize_bool( $v ): bool {
		return (bool) $v;
	}

	public static function sanitize_id( $v ): string {
		return (string) absint( $v );
	}

	/* ------------------------------------------------------------------ *
	 * Fiche produit
	 * ------------------------------------------------------------------ */

	public static function body_class( $classes ) {
		if ( function_exists( 'is_product' ) && is_product() ) {
			$o = self::get();
			foreach ( [ 'sticky', 'checklist', 'pills', 'stock' ] as $k ) {
				if ( ! empty( $o[ $k ] ) ) {
					$classes[] = 'tb-ppo-' . $k; // « option active » (les éléments eux-mêmes sont en tb-pp-*).
				}
			}
			$classes[] = 'tb-ppo-thumbs-' . ( 'left' === $o['gallery'] ? 'left' : 'bottom' );
		}
		return $classes;
	}

	public static function hooks(): void {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		$o = self::get();
		// Après le bouton d'achat, là où l'ordre d'Astra le place (sinon après le formulaire).
		$after = has_action( 'woocommerce_single_product_summary' ) && class_exists( 'Astra_Woocommerce' ) ? 'astra_woo_single_add_to_cart_after' : 'woocommerce_after_add_to_cart_form';
		add_action( $after, [ __CLASS__, 'extras' ], 20 );
		if ( ! empty( $o['sticky'] ) ) {
			// Galerie et résumé dans une enveloppe : le résumé ne colle que le long de la galerie.
			add_action( 'woocommerce_before_single_product_summary', [ __CLASS__, 'top_open' ], 1 );
			add_action( 'woocommerce_after_single_product_summary', [ __CLASS__, 'top_close' ], 1 );
		}
		if ( ! empty( $o['accordions'] ) ) {
			remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );
			add_action( 'woocommerce_after_single_product_summary', [ __CLASS__, 'reviews' ], 10 );
		}
	}

	public static function top_open(): void {
		echo '<div class="tb-pp-top">';
	}

	public static function top_close(): void {
		echo '</div>';
	}

	/** Stock, livraison, réassurance et accordéons, sous le bouton d'achat. */
	public static function extras(): void {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		$o    = self::get();
		$html = '';
		if ( ! empty( $o['stock'] ) && $product->is_in_stock() ) {
			$qty  = $product->managing_stock() ? (int) $product->get_stock_quantity() : null;
			$low  = null !== $qty && $qty > 0 && $qty <= max( 1, (int) $o['stock_low'] );
			/* translators: %d: quantity left */
			$text = $low ? sprintf( _n( 'Plus que %d en stock', 'Plus que %d en stock', $qty, 'tabula' ), $qty ) : __( 'En stock', 'tabula' );
			$html .= '<p class="tb-pp-stock' . ( $low ? ' is-low' : '' ) . '"><i aria-hidden="true"></i>' . esc_html( $text ) . '</p>';
		}
		if ( ! empty( $o['delivery'] ) && $product->is_in_stock() && $product->needs_shipping() ) {
			$html .= self::delivery( $o );
		}
		if ( ! empty( $o['trust'] ) ) {
			$items = '';
			foreach ( [ 1, 2, 3 ] as $n ) {
				$text = trim( (string) $o[ "trust_{$n}_text" ] );
				if ( '' !== $text ) {
					$items .= '<li>' . Tabula_Shop_Templates::icon( (string) $o[ "trust_{$n}_icon" ] ) . '<span>' . esc_html( $text ) . '</span></li>';
				}
			}
			if ( $items ) {
				$html .= '<ul class="tb-pp-trust">' . $items . '</ul>';
			}
		}
		if ( ! empty( $o['accordions'] ) ) {
			$html .= self::accordions( $o );
		}
		if ( $html ) {
			echo '<div class="tb-pp-extras">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé ci-dessus.
		}
	}

	/** « Commandé aujourd'hui avant 13 h, livré entre le jeu. 30 oct. et le lun. 3 nov. » */
	private static function delivery( array $o ): string {
		$now   = current_datetime();
		$start = $now;
		$late  = (int) $now->format( 'G' ) >= min( 23, (int) $o['delivery_cutoff'] );
		$add   = function ( DateTimeImmutable $d, int $days ): DateTimeImmutable {
			while ( $days > 0 ) {
				$d = $d->modify( '+1 day' );
				if ( (int) $d->format( 'N' ) < 6 ) {
					--$days;
				}
			}
			return $d;
		};
		if ( $late || (int) $now->format( 'N' ) >= 6 ) {
			$start = $add( $now, 1 ); // Expédié le prochain jour ouvré.
		}
		$min  = (int) $o['delivery_min'];
		$max  = max( $min, (int) $o['delivery_max'] );
		$from = $add( $start, $min );
		$to   = $add( $start, $max );
		$fmt  = fn( DateTimeImmutable $d ) => wp_date( 'D j F', $d->getTimestamp() );
		$when = $min === $max
			/* translators: %s: date */
			? sprintf( __( 'Livré le %s', 'tabula' ), '<b>' . esc_html( $fmt( $from ) ) . '</b>' )
			/* translators: 1: first date, 2: last date */
			: sprintf( __( 'Livré entre le %1$s et le %2$s', 'tabula' ), '<b>' . esc_html( $fmt( $from ) ) . '</b>', '<b>' . esc_html( $fmt( $to ) ) . '</b>' );
		$cut  = ( ! $late && (int) $now->format( 'N' ) < 6 )
			/* translators: %d: hour */
			? ' <span>' . esc_html( sprintf( __( '(commandé avant %d h)', 'tabula' ), (int) $o['delivery_cutoff'] ) ) . '</span>'
			: '';
		return '<p class="tb-pp-delivery">' . Tabula_Shop_Templates::icon( 'truck' ) . '<span>' . $when . $cut . '</span></p>';
	}

	/** Onglets de WooCommerce (description, informations, ceux des extensions) en accordéons natifs. */
	private static function accordions( array $o ): string {
		$tabs = apply_filters( 'woocommerce_product_tabs', [] );
		unset( $tabs['reviews'] ); // En pleine largeur sous la fiche.
		$out = '';
		foreach ( $tabs as $key => $tab ) {
			if ( empty( $tab['callback'] ) || ! is_callable( $tab['callback'] ) ) {
				continue;
			}
			ob_start();
			call_user_func( $tab['callback'], $key, $tab );
			$body = (string) ob_get_clean();
			// Le titre « Description » répété par WooCommerce dans le contenu : inutile sous le libellé.
			$body = preg_replace( '/^\s*<h2[^>]*>.*?<\/h2>/s', '', $body, 1 );
			if ( '' === trim( wp_strip_all_tags( $body ) ) ) {
				continue;
			}
			$title = wp_strip_all_tags( (string) apply_filters( 'woocommerce_product_' . $key . '_tab_title', $tab['title'] ?? '', $key ) );
			$out  .= '<details class="tb-pp-acc"><summary>' . esc_html( $title ) . '</summary><div class="tb-pp-acc-body">' . $body . '</div></details>';
		}
		$title = trim( (string) $o['shipping_title'] );
		if ( '' !== $title && '' !== trim( (string) $o['shipping_text'] ) ) {
			$out .= '<details class="tb-pp-acc"><summary>' . esc_html( $title ) . '</summary><div class="tb-pp-acc-body">' . wpautop( esc_html( (string) $o['shipping_text'] ) ) . '</div></details>';
		}
		return $out ? '<div class="tb-pp-accs">' . $out . '</div>' : '';
	}

	/** Avis en pleine largeur sous la fiche (mode accordéons). */
	public static function reviews(): void {
		$tabs = apply_filters( 'woocommerce_product_tabs', [] );
		if ( empty( $tabs['reviews']['callback'] ) || ! is_callable( $tabs['reviews']['callback'] ) ) {
			return;
		}
		global $product;
		$count = $product instanceof WC_Product ? (int) $product->get_review_count() : 0;
		$avg   = $product instanceof WC_Product ? (float) $product->get_average_rating() : 0;
		echo '<section class="tb-pp-reviews" id="reviews-section"><header class="tb-pp-reviews-head"><h2>' . esc_html__( 'Avis clients', 'tabula' ) . '</h2>';
		if ( $count ) {
			/* translators: 1: average rating, 2: number of reviews */
			// Un div (Astra enveloppe les étoiles d'un div : interdit dans un paragraphe).
			echo '<div class="tb-pp-reviews-note">' . wc_get_rating_html( $avg, $count ) . '<span>' . esc_html( sprintf( _n( '%1$s/5 sur %2$d avis', '%1$s/5 sur %2$d avis', $count, 'tabula' ), number_format_i18n( $avg, 1 ), $count ) ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</header>';
		call_user_func( $tabs['reviews']['callback'], 'reviews', $tabs['reviews'] );
		echo '</section>';
	}
}
