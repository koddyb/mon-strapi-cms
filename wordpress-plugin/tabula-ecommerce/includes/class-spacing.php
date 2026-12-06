<?php
/**
 * Espacement automatique entre sections.
 *
 * Règle : deux sections Tabula qui se suivent avec le même fond uni (sans photo, dégradé ni
 * filet entre elles) n'additionnent pas leurs marges intérieures. L'espace qui les sépare est
 * celui de la plus grande des deux, comme deux marges CSS qui se rejoignent, qu'elles viennent
 * de la classe ou de la section elle-même (titre de page, panneau encadré, bande) : partout le
 * même écart entre deux sections. Dès que le fond change, chaque section garde ses marges : la
 * couleur sert alors de séparation.
 *
 * Les marqueurs sont deux classes globales Elementor, tb-flush-top et tb-flush-bottom :
 * - recalculés à chaque affichage d'une page (render()), quelle que soit la façon dont elle a
 *   été construite (assistant, bibliothèque, éditeur, import, copier-coller) ;
 * - posés aussi dans les données des pages complètes (assistant, bibliothèque) ;
 * - tenus à jour dans l'éditeur par assets/editor/spacing.js (ajout, déplacement,
 *   suppression, changement de fond, annuler / rétablir).
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Spacing {

	const OPTION = 'tabula_auto_spacing';

	public static function init(): void {
		add_filter( 'elementor/frontend/builder_content_data', [ __CLASS__, 'render' ], 10, 2 );
	}

	public static function enabled(): bool {
		return (bool) get_option( self::OPTION, 1 );
	}

	/**
	 * Affichage d'une page : marqueurs recalculés d'après les sections telles qu'elles sont
	 * enregistrées. Même résultat à chaque affichage (compatible avec le cache d'Elementor).
	 */
	public static function render( $data, $post_id = 0 ) {
		if ( ! is_array( $data ) || count( $data ) < 2 ) {
			return $data;
		}
		$ids = self::class_ids();
		if ( ! $ids['top'] || ! $ids['bottom'] ) {
			return $data;
		}
		foreach ( $data as $el ) {
			if ( in_array( (string) $ids['section'], (array) ( $el['settings']['classes']['value'] ?? [] ), true ) ) {
				return self::rejoin( $data ); // Au moins une section Tabula.
			}
		}
		return $data;
	}

	/**
	 * Identifiants des classes globales (vides si la charte n'est pas installée). Les marqueurs
	 * « light » ne servent qu'au thème Light, où les sections sombres deviennent gris clair
	 * comme leurs voisines : Tabula_Front::light_css() les active.
	 */
	public static function class_ids(): array {
		$classes = self::classes();
		return [
			'top'          => (string) ( $classes['tb-flush-top'] ?? '' ),
			'bottom'       => (string) ( $classes['tb-flush-bottom'] ?? '' ),
			'light_top'    => (string) ( $classes['tb-flush-top-light'] ?? '' ),
			'light_bottom' => (string) ( $classes['tb-flush-bottom-light'] ?? '' ),
			'section'      => (string) ( $classes['tb-section'] ?? '' ),
		];
	}

	/**
	 * Classes globales (libellé => identifiant), lues aussi pour les visiteurs : la liste
	 * de Tabula_Design_System::classes() passe par l'API REST d'Elementor, réservée aux éditeurs.
	 */
	private static function classes(): array {
		if ( class_exists( '\Elementor\Modules\GlobalClasses\Global_Classes_Repository' ) ) {
			try {
				$labels = (array) \Elementor\Modules\GlobalClasses\Global_Classes_Repository::make()->all_labels();
				if ( $labels ) {
					return array_flip( array_map( 'strval', $labels ) );
				}
			} catch ( \Throwable $e ) {
				// Version d'Elementor différente : liste de la charte ci-dessous.
			}
		}
		return Tabula_Design_System::classes();
	}

	/**
	 * CSS des marqueurs : ils retirent aussi une marge réglée sur la section (style local),
	 * d'où un sélecteur plus fort que celui des styles d'Elementor.
	 */
	public static function css(): string {
		return 'body .elementor .tb-flush-top{padding-top:0px;padding-block-start:0px;}body .elementor .tb-flush-bottom{padding-bottom:0px;padding-block-end:0px;}';
	}

	/** CSS du thème Light : les marqueurs « light » retirent la marge, comme tb-flush-*. */
	public static function light_css(): string {
		return 'body .elementor .tb-flush-top-light{padding-top:0px;padding-block-start:0px;}body .elementor .tb-flush-bottom-light{padding-bottom:0px;padding-block-end:0px;}';
	}

	/**
	 * Pose les marqueurs entre les sections d'une suite d'éléments déjà préparés
	 * (classes résolues en identifiants du site).
	 *
	 * @param array $elements Sections de premier niveau, dans l'ordre.
	 */
	public static function join( array $elements ): array {
		if ( ! self::enabled() || count( $elements ) < 2 ) {
			return $elements;
		}
		$ids = self::class_ids();
		if ( ! $ids['top'] || ! $ids['bottom'] ) {
			return $elements;
		}
		$labels = array_flip( self::classes() ); // identifiant => libellé.
		$info   = array_map( fn( $el ) => self::describe( $el, $labels ), $elements );
		$light  = $ids['light_top'] && $ids['light_bottom'];

		for ( $i = 1, $n = count( $elements ); $i < $n; $i++ ) {
			$a = $info[ $i - 1 ];
			$b = $info[ $i ];
			if ( $a['bg'] && $a['bg'] === $b['bg'] ) {
				$pair = [ $ids['top'], $ids['bottom'] ];
			} elseif ( $light && $a['light'] && $a['light'] === $b['light'] ) {
				$pair = [ $ids['light_top'], $ids['light_bottom'] ]; // Même fond en thème Light seulement.
			} else {
				continue;
			}
			// La plus petite des deux marges disparaît : il reste la plus grande, réglée sur la
			// section ou venue de la classe. Une marge nulle (panneau ou photo posé sur le bord)
			// laisse simplement celle de la voisine.
			if ( $a['bottom'] <= $b['top'] ) {
				if ( $a['bottom'] > 0 ) {
					$elements[ $i - 1 ] = self::mark( $elements[ $i - 1 ], $pair[1] );
				}
			} elseif ( $b['top'] > 0 ) {
				$elements[ $i ] = self::mark( $elements[ $i ], $pair[0] );
			}
		}
		return $elements;
	}

	/** Recalcule tous les marqueurs d'une page (après le remplacement d'une section). */
	public static function rejoin( array $elements ): array {
		$ids     = self::class_ids();
		$markers = array_filter( [ $ids['top'], $ids['bottom'], $ids['light_top'], $ids['light_bottom'] ] );
		foreach ( $elements as &$el ) {
			if ( isset( $el['settings']['classes']['value'] ) && is_array( $el['settings']['classes']['value'] ) ) {
				$el['settings']['classes']['value'] = array_values( array_diff( $el['settings']['classes']['value'], $markers ) );
			}
		}
		unset( $el );
		return self::join( $elements );
	}

	/**
	 * Après une mise à jour de Tabula : les marqueurs enregistrés dans les pages créées par
	 * l'assistant suivent la règle du moment (l'affichage les recalcule déjà ; ici, c'est pour
	 * que l'éditeur montre la même chose).
	 */
	public static function upgrade_pages(): void {
		if ( ! self::enabled() || ! class_exists( '\Elementor\Plugin' ) ) {
			return;
		}
		foreach ( Tabula_Pages::map() as $type => $id ) {
			$id = (int) $id;
			if ( ! $id || 'blog' === $type || ! get_post( $id ) || 'builder' !== get_post_meta( $id, '_elementor_edit_mode', true ) ) {
				continue;
			}
			$raw  = get_post_meta( $id, '_elementor_data', true );
			$data = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
			if ( ! is_array( $data ) || count( $data ) < 2 ) {
				continue;
			}
			$joined = self::rejoin( self::unpin( self::chip_icons( $data ) ) );
			if ( $joined === $data ) {
				continue;
			}
			$document = \Elementor\Plugin::$instance->documents->get( $id, false );
			if ( $document ) {
				$document->save( [ 'elements' => $joined ] );
				delete_post_meta( $id, '_elementor_element_cache' );
			}
		}
	}

	/**
	 * Icônes posées sur une pastille (grise ou cerclée, chevrons des questions fréquentes) :
	 * depuis 1.5.18, à la couleur du texte au lieu de la marque. Seules les icônes restées à la
	 * couleur posée par Tabula changent ; une couleur choisie à la main est gardée.
	 */
	public static function chip_icons( array $elements, bool $chip = false ): array {
		static $ids = null;
		if ( null === $ids ) {
			$classes = self::classes();
			$ids     = array_filter( array_map( fn( $l ) => (string) ( $classes[ $l ] ?? '' ), [ 'tb-icon-tile', 'tb-icon-circle', 'tb-faq-icon', 'tb-tile-soft', 'tb-tile-dark' ] ) );
		}
		foreach ( $elements as &$el ) {
			if ( ! is_array( $el ) ) {
				continue;
			}
			if ( $chip && 'icon' === ( $el['widgetType'] ?? '' ) && isset( $el['settings']['primary_color'] ) ) {
				$el['settings']['primary_color'] = str_replace( [ 'var(--tb-accent-text)', 'var(--tb-accent-dark-text)' ], 'currentColor', (string) $el['settings']['primary_color'] );
			}
			if ( ! empty( $el['elements'] ) ) {
				$here           = $chip || array_intersect( (array) ( $el['settings']['classes']['value'] ?? [] ), $ids );
				$el['elements'] = self::chip_icons( $el['elements'], (bool) $here );
			}
		}
		unset( $el );
		return $elements;
	}

	/**
	 * Anciens modèles de pages (1.5.17 et avant) : les textes posés sous le titre de page
	 * (livraison, CGV, catalogue) avaient leur marge haute réglée à zéro, pour se coller au
	 * titre. Sous un autre titre (photo plein cadre), le texte touchait la photo. Cette marge
	 * nulle est retirée : l'espacement automatique fait désormais ce travail.
	 */
	public static function unpin( array $elements ): array {
		foreach ( $elements as &$el ) {
			foreach ( (array) ( $el['styles'] ?? [] ) as $sid => $style ) {
				foreach ( (array) ( $style['variants'] ?? [] ) as $k => $variant ) {
					$v = $variant['props']['padding']['value'] ?? null;
					if ( ! empty( $variant['meta']['state'] ) || ! in_array( $variant['meta']['breakpoint'] ?? 'desktop', [ '', 'desktop' ], true )
						|| ! is_array( $v ) || [ 'block-start' ] !== array_keys( $v ) || 0.0 !== self::px( $v['block-start'] ) ) {
						continue;
					}
					unset( $el['styles'][ $sid ]['variants'][ $k ]['props']['padding'] );
				}
			}
		}
		unset( $el );
		return $elements;
	}

	/**
	 * Fond (null s'il n'est pas uni ou inconnu) et marges hautes et basses d'une section
	 * sur ordinateur (px).
	 */
	private static function describe( array $el, array $labels ): array {
		$names = [];
		foreach ( (array) ( $el['settings']['classes']['value'] ?? [] ) as $id ) {
			if ( isset( $labels[ $id ] ) ) {
				$names[] = $labels[ $id ];
			}
		}
		$out = [ 'bg' => null, 'light' => null, 'top' => 152.0, 'bottom' => 152.0 ];
		if ( ! in_array( 'tb-section', $names, true ) ) {
			return $out; // Section construite à la main : on n'y touche pas.
		}
		// Marges sur ordinateur (px) : normale, resserrée, nulle, ou réglée sur la section.
		$base          = in_array( 'tb-section-flush', $names, true ) ? 0.0 : ( in_array( 'tb-section-tight', $names, true ) ? 88.0 : 152.0 );
		$local         = self::local_padding( $el );
		$out['top']    = $local['top'] ?? $base;
		$out['bottom'] = $local['bottom'] ?? $base;
		// Fond réglé sur la section : s'il s'agit simplement du blanc ou du gris de la charte
		// (variable), la section compte comme une section blanche ou grise.
		$local = self::has_local_background( $el ) ? self::local_background( $el ) : '';
		if ( 'tb-surface' === $local ) {
			$names[] = 'tb-bg-surface';
		}
		// Photo ou autre fond réglé sur la section : une bande à part entière, ses marges restent.
		if ( in_array( 'tb-on-photo', $names, true ) || ! in_array( $local, [ '', 'tb-surface', 'tb-bg' ], true ) ) {
			return $out;
		}
		// Section hors thème (thème Light ou Sombre) : elle garde les fonds de sa vignette.
		$theme = (string) ( Tabula_Design_System::get_style()['theme'] ?? '' );
		$fixed = 'contraste' !== $theme && in_array( 'tb-hors-theme', $names, true );
		// Section sombre (dégradé) : une bande à part, sauf en thème Light où elle devient gris clair.
		if ( in_array( 'tb-bg-contrast', $names, true ) ) {
			$out['light'] = $fixed ? null : 'surface';
			return $out;
		}
		$out['bg']    = in_array( 'tb-bg-surface', $names, true ) ? 'surface' : 'base';
		$out['light'] = $out['bg'];
		if ( $fixed && 'sombre' === $theme ) {
			$out['bg'] = 'clair-' . $out['bg']; // Blanc ou gris clair au milieu des fonds sombres.
		}
		return $out;
	}

	/**
	 * Marges haute et basse réglées sur la section elle-même, estimées sur ordinateur (px ; null
	 * si la section garde celle de sa classe, ou si la valeur est illisible). Un côté réglé
	 * seulement sur tablette ou mobile laisse la marge d'ordinateur de la classe.
	 */
	private static function local_padding( array $el ): array {
		$out = [ 'top' => null, 'bottom' => null ];
		foreach ( (array) ( $el['styles'] ?? [] ) as $style ) {
			foreach ( (array) ( $style['variants'] ?? [] ) as $variant ) {
				$pad = $variant['props']['padding'] ?? null;
				if ( ! $pad || ! empty( $variant['meta']['state'] ) || ! in_array( $variant['meta']['breakpoint'] ?? 'desktop', [ '', 'desktop' ], true ) ) {
					continue;
				}
				$v = $pad['value'] ?? null;
				if ( is_array( $v ) && ! isset( $v['$$type'] ) && ! isset( $v['size'] ) ) {
					foreach ( [ 'top' => 'block-start', 'bottom' => 'block-end' ] as $side => $key ) {
						if ( isset( $v[ $key ] ) ) {
							$out[ $side ] = self::px( $v[ $key ] );
						}
					}
				} else {
					$out['top'] = $out['bottom'] = self::px( $pad ); // Même marge sur les quatre côtés.
				}
			}
		}
		return $out;
	}

	/** Taille Elementor estimée en px sur ordinateur (le maximum d'un clamp()). */
	private static function px( $size ): ?float {
		$v = is_array( $size ) ? ( $size['value'] ?? null ) : null;
		if ( ! is_array( $v ) || ! isset( $v['size'] ) ) {
			return null;
		}
		$unit = (string) ( $v['unit'] ?? 'px' );
		$raw  = (string) $v['size'];
		if ( 'custom' === $unit ) {
			// clamp(min, idéal, max) : la valeur atteinte sur grand écran est le maximum.
			$parts = preg_split( '/,(?![^(]*\))/', preg_replace( '/^\s*clamp\((.*)\)\s*$/', '$1', $raw ) );
			$raw   = trim( (string) end( $parts ) );
			if ( ! preg_match( '/^(-?[\d.]+)\s*(px|rem|em)?$/', $raw, $m ) ) {
				return null;
			}
			return (float) $m[1] * ( in_array( $m[2] ?? 'px', [ 'rem', 'em' ], true ) ? 16 : 1 );
		}
		return (float) $raw * ( in_array( $unit, [ 'rem', 'em' ], true ) ? 16 : 1 );
	}

	/**
	 * Fond local réduit à une variable de couleur de la charte : son libellé (tb-surface, tb-bg…),
	 * « autre » pour tout le reste (image, dégradé, couleur libre, plusieurs réglages).
	 */
	private static function local_background( array $el ): string {
		static $labels = null;
		$found = [];
		foreach ( (array) ( $el['styles'] ?? [] ) as $style ) {
			foreach ( (array) ( $style['variants'] ?? [] ) as $variant ) {
				if ( ! empty( $variant['props']['background-color'] ) ) {
					return 'autre';
				}
				$bg = $variant['props']['background'] ?? null;
				if ( ! $bg ) {
					continue;
				}
				$value = (array) ( $bg['value'] ?? [] );
				$color = $value['color'] ?? null;
				if ( array_diff( array_keys( $value ), [ 'color' ] ) || 'global-color-variable' !== ( $color['$$type'] ?? '' ) ) {
					return 'autre';
				}
				$found[] = (string) ( $color['value'] ?? '' );
			}
		}
		if ( 1 !== count( array_unique( $found ) ) ) {
			return 'autre';
		}
		if ( null === $labels ) {
			$labels = self::variable_labels();
		}
		return $labels[ $found[0] ] ?? 'autre';
	}

	/**
	 * Variables de couleur (identifiant => libellé), lues aussi pour les visiteurs dans le kit
	 * d'Elementor : la liste de Tabula_Design_System::variables() passe par l'API REST.
	 */
	private static function variable_labels(): array {
		$out = [];
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->kits_manager ) ) {
			$kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
			$raw = $kit ? $kit->get_meta( '_elementor_global_variables' ) : null;
			$raw = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
			foreach ( (array) ( $raw['data'] ?? [] ) as $id => $var ) {
				if ( empty( $var['deleted'] ) && isset( $var['label'] ) ) {
					$out[ (string) $id ] = (string) $var['label'];
				}
			}
		}
		if ( ! $out ) {
			foreach ( Tabula_Design_System::variables() as $label => $var ) {
				$out[ (string) ( $var['id'] ?? '' ) ] = (string) $label;
			}
		}
		return $out;
	}

	private static function has_local_background( array $el ): bool {
		foreach ( (array) ( $el['styles'] ?? [] ) as $style ) {
			foreach ( (array) ( $style['variants'] ?? [] ) as $variant ) {
				if ( ! empty( $variant['props']['background'] ) || ! empty( $variant['props']['background-color'] ) ) {
					return true;
				}
			}
		}
		return false;
	}

	private static function mark( array $el, string $class_id ): array {
		$list = (array) ( $el['settings']['classes']['value'] ?? [] );
		if ( ! in_array( $class_id, $list, true ) ) {
			$list[] = $class_id;
		}
		$el['settings']['classes'] = [ '$$type' => 'classes', 'value' => array_values( $list ) ];
		return $el;
	}
}
