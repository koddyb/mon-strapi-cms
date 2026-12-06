<?php
/**
 * Titres des pages assortis au héros de l'accueil.
 *
 * Règles (demandées par l'auteur) :
 * - seul l'accueil compte : quand on l'enregistre dans Elementor et que son héros (la section tout en
 *   haut) a CHANGÉ depuis l'enregistrement précédent, Tabula propose d'assortir le titre des autres
 *   pages ; un nouvel enregistrement sans changement ne propose rien, les autres pages jamais ;
 * - le titre proposé est l'équivalent du héros (library/blocks.json « header » : même alignement, même
 *   construction), dans le même fond que le héros tel qu'il est sur l'accueil (sombre, photo ou clair) ;
 * - le contenu déjà écrit est repris (libellé, titre, introduction, photo) ; une révision est gardée.
 *
 * Le modèle d'une section est reconnu à sa structure : types d'éléments, noms des calques et classes
 * de la charte (hors classes de fond), comparée à celle des héros et titres de la bibliothèque, dans
 * toutes leurs versions. Si plusieurs modèles correspondent et ne mènent pas au même titre, rien n'est
 * proposé : mieux vaut ne rien proposer que proposer un titre sans rapport.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Headers {

	const MARK   = 'tbsrc-'; // Repère d'une préversion (lu seulement).
	const OPTION = 'tabula_home_hero'; // Dernier héros enregistré sur l'accueil : « id:ton ».
	const MARKS  = 'tabula_section_marks'; // Héros et titres posés depuis la bibliothèque : identifiant d'élément => « bloc:ton ».

	/**
	 * Retient le modèle d'un héros ou d'un titre de page au moment où il est posé (bibliothèque ou
	 * « Appliquer ») : il reste reconnu même après avoir été modifié (bouton retiré, image changée…).
	 */
	public static function mark( array $els, string $id, string $tone = '' ): void {
		$b = Tabula_Library::blocks()[ $id ] ?? [];
		if ( empty( $els[0]['id'] ) || ! in_array( $b['cat'] ?? '', [ 'hero', 'page-header' ], true ) ) {
			return;
		}
		$marks = (array) get_option( self::MARKS, [] );
		unset( $marks[ $els[0]['id'] ] );
		$marks[ (string) $els[0]['id'] ] = $id . ':' . ( $tone ?: ( 'photo' === ( $b['tone'] ?? '' ) ? 'dark' : (string) ( $b['tone'] ?? 'light' ) ) );
		update_option( self::MARKS, array_slice( $marks, -300, null, true ), false );
	}

	/** Modèle retenu pour cet élément (posé depuis la bibliothèque), '' sinon. */
	private static function marked( array $el ): string {
		$m  = (string) ( ( (array) get_option( self::MARKS, [] ) )[ (string) ( $el['id'] ?? '' ) ] ?? '' );
		$id = $m ? strstr( $m, ':', true ) : '';
		return $id && isset( Tabula_Library::blocks()[ $id ] ) ? $id : '';
	}

	/** Classes qui ne disent que le fond (elles changent d'une version claire à une sombre). */
	const TONE_CLASSES = [ 'tb-bg-surface', 'tb-bg-contrast', 'tb-card-contrast', 'tb-card-surface', 'tb-card-glass', 'tb-card-glass-dark', 'tb-btn-dark', 'tb-btn-light', 'tb-btn-contrast', 'tb-text-accent-dark', 'tb-tag-accent-dark', 'tb-tile-dark', 'tb-dot-dark', 'tb-on-photo', 'tb-flush-top', 'tb-flush-bottom', 'tb-flush-top-light', 'tb-flush-bottom-light' ];

	/** Page d'accueil : celle des Réglages › Lecture si elle est définie, sinon celle créée par l'assistant. */
	public static function home_id(): int {
		$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
		return $front ?: (int) ( Tabula_Pages::map()['accueil'] ?? 0 );
	}

	/** Pages concernées (créées par l'assistant), hors accueil et page 404. */
	private static function targets(): array {
		$out  = [];
		$home = self::home_id();
		foreach ( Tabula_Pages::map() as $type => $id ) {
			if ( in_array( $type, [ 'accueil', 'erreur' ], true ) || (int) $id === $home || ! get_post( (int) $id ) || 'trash' === get_post_status( (int) $id ) ) {
				continue;
			}
			// Boutique, panier, commande, compte : pages WooCommerce sans Elementor (titre natif d'Astra).
			if ( ! self::data( (int) $id ) ) {
				continue;
			}
			$out[ $type ] = (int) $id;
		}
		return $out;
	}

	private static function data( int $id ): array {
		$raw  = get_post_meta( $id, '_elementor_data', true );
		$data = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
		return is_array( $data ) ? $data : [];
	}

	/** Modèles possibles d'une section (héros ou titre de page de la bibliothèque), par structure. */
	private static function candidates( array $el ): array {
		foreach ( (array) ( $el['settings']['classes']['value'] ?? [] ) as $c ) {
			if ( is_string( $c ) && 0 === strpos( $c, self::MARK ) ) {
				return [ substr( $c, strlen( self::MARK ) ) ];
			}
		}
		$sig = self::signature( $el );
		$out = [];
		foreach ( self::signatures() as $id => $sigs ) {
			if ( in_array( $sig, $sigs, true ) ) {
				$out[] = $id;
			}
		}
		return $out;
	}

	/** Modèle d'une section, '' si inconnu ou ambigu. */
	public static function source( array $el ): string {
		$ids = self::candidates( $el );
		return 1 === count( $ids ) ? $ids[0] : '';
	}

	/**
	 * Structure d'une section : types d'éléments, noms des calques et classes de la charte (sans
	 * identifiants, styles ni classes de fond).
	 */
	private static function signature( array $el ): string {
		static $labels = null;
		if ( null === $labels ) {
			$labels = array_flip( Tabula_Design_System::classes() ); // identifiant => libellé.
		}
		$walk = function ( array $e ) use ( &$walk, $labels ): array {
			$t = trim( (string) ( $e['editor_settings']['title'] ?? '' ) );
			// Noms ajoutés à l'insertion (Structure d'Elementor) : retirés pour comparer.
			$t = preg_replace( [ '/^(Image|Icône) · /u', '/ · image de fond$/u' ], '', $t );
			$t = preg_match( '/^Ic[ôo]ne/u', $t ) || 'None' === $t ? 'Icône' : $t;
			$c = [];
			foreach ( (array) ( $e['settings']['classes']['value'] ?? [] ) as $cid ) {
				$cid   = (string) $cid;
				$label = preg_match( '/^\{\{class:([a-z0-9-]+)\}\}$/', $cid, $m ) ? $m[1] : ( $labels[ $cid ] ?? '' );
				if ( $label && ! in_array( $label, self::TONE_CLASSES, true ) ) {
					$c[] = $label;
				}
			}
			sort( $c );
			return [ (string) ( $e['widgetType'] ?? $e['elType'] ?? '' ), $t, $c, self::decor( $e ), array_map( $walk, (array) ( $e['elements'] ?? [] ) ) ];
		};
		return md5( (string) wp_json_encode( $walk( $el ) ) );
	}

	/** Nom du fond décoratif d'un élément SVG (decor-rubans…), '' sinon. */
	private static function decor( array $e ): string {
		if ( 'e-svg' !== ( $e['widgetType'] ?? '' ) ) {
			return '';
		}
		static $by_id = null;
		if ( null === $by_id ) {
			$by_id = [];
			foreach ( (array) get_option( Tabula_Media::OPTION, [] ) as $slug => $att ) {
				$by_id[ (int) $att ] = (string) preg_replace( '/^icon:/', '', (string) $slug );
			}
		}
		$src = $e['settings']['svg']['value'] ?? [];
		$url = (string) ( $src['url']['value'] ?? '' );
		if ( $url ) {
			return (string) preg_replace( '/\.svg$/', '', basename( $url ) );
		}
		return $by_id[ (int) ( $src['id']['value'] ?? 0 ) ] ?? '';
	}

	/** Signatures des héros et titres de page de la bibliothèque (versions claire et sombre comprises). */
	private static function signatures(): array {
		static $out = null;
		if ( null === $out ) {
			$out = [];
			foreach ( Tabula_Library::blocks() as $id => $b ) {
				if ( ! in_array( $b['cat'], [ 'hero', 'page-header' ], true ) ) {
					continue;
				}
				foreach ( array_merge( [ '' ], (array) ( $b['variants'] ?? [] ) ) as $tone ) {
					$raw = Tabula_Library::block_elements_raw( $id, $tone );
					if ( $raw ) {
						$out[ $id ][] = self::signature( $raw[0] );
					}
				}
			}
		}
		return $out;
	}

	/**
	 * Fond d'une section telle qu'elle est sur la page : 'dark' (section ou panneau sombre, ou photo
	 * sous voile sombre) ou 'light'.
	 */
	private static function tone_of( array $el ): string {
		$labels = array_flip( Tabula_Design_System::classes() );
		$has    = function ( array $e, array $want ) use ( $labels ): bool {
			foreach ( (array) ( $e['settings']['classes']['value'] ?? [] ) as $cid ) {
				if ( in_array( $labels[ (string) $cid ] ?? '', $want, true ) ) {
					return true;
				}
			}
			return false;
		};
		$dark = [ 'tb-bg-contrast', 'tb-on-photo', 'tb-card-contrast' ];
		if ( $has( $el, $dark ) ) {
			return 'dark';
		}
		// Panneau (héros encadré) : son fond fait celui de la section.
		foreach ( (array) ( $el['elements'] ?? [] ) as $c ) {
			if ( $has( $c, [ 'tb-panel' ] ) ) {
				return $has( $c, $dark ) ? 'dark' : 'light';
			}
		}
		return 'light';
	}

	/** La première section d'une page est-elle son titre (ou un héros) ? */
	private static function is_header( array $el ): bool {
		foreach ( self::candidates( $el ) as $id ) {
			if ( in_array( Tabula_Library::blocks()[ $id ]['cat'] ?? '', [ 'hero', 'page-header' ], true ) ) {
				return true;
			}
		}
		$h = self::find( $el, fn( $e ) => 'e-heading' === ( $e['widgetType'] ?? '' ) );
		return $h && 'h1' === ( $h['settings']['tag']['value'] ?? '' );
	}

	/** Version (« light », « dark » ou '' = telle quelle) d'un titre de page pour un fond voulu. */
	private static function header_tone( string $header, string $tone ): string {
		$b      = Tabula_Library::blocks()[ $header ] ?? [];
		$native = 'photo' === ( $b['tone'] ?? '' ) ? 'dark' : (string) ( $b['tone'] ?? '' );
		return $native !== $tone && in_array( $tone, (array) ( $b['variants'] ?? [] ), true ) ? $tone : '';
	}

	/**
	 * État : héros de l'accueil, titre assorti (et sa version), pages concernées.
	 *
	 * @param bool $saved  Appel juste après l'enregistrement de l'accueil : dit si son héros a changé
	 *                     depuis l'enregistrement précédent (et retient le nouveau).
	 * @param bool $opened Ouverture de l'accueil dans Elementor : retient son héros s'il ne l'a jamais
	 *                     été, pour que le premier changement enregistré soit reconnu.
	 */
	public static function status( bool $saved = false, bool $opened = false ): array {
		if ( $opened && ! $saved && false !== get_option( self::OPTION, false ) ) {
			return [ 'recorded' => true ]; // Déjà retenu : rien à calculer à l'ouverture de l'éditeur.
		}
		$blocks = Tabula_Library::blocks();
		$home   = self::home_id();
		$first  = $home ? ( self::data( $home )[0] ?? [] ) : [];
		$hero   = '';
		$tone   = 'light';
		if ( $first ) {
			$tone   = self::tone_of( $first );
			$marked = self::marked( $first );
			$ids    = $marked && 'hero' === ( $blocks[ $marked ]['cat'] ?? '' ) ? [ $marked ] : array_values( array_filter( self::candidates( $first ), fn( $id ) => 'hero' === ( $blocks[ $id ]['cat'] ?? '' ) ) );
			// Plusieurs héros de même structure (ex. une version claire et une sombre) : celui du même fond.
			if ( count( $ids ) > 1 ) {
				$same_tone = array_values( array_filter( $ids, fn( $id ) => ( 'photo' === ( $blocks[ $id ]['tone'] ?? '' ) ? 'dark' : ( $blocks[ $id ]['tone'] ?? 'light' ) ) === $tone ) );
				$ids       = $same_tone ?: $ids;
			}
			// Toujours plusieurs : seulement s'ils mènent tous au même titre (sinon, rien plutôt qu'un titre sans rapport).
			$headers = array_unique( array_map( fn( $id ) => (string) ( $blocks[ $id ]['header'] ?? '' ), $ids ) );
			$hero    = $ids && 1 === count( $headers ) ? $ids[0] : '';
		}
		$header = $hero ? (string) ( $blocks[ $hero ]['header'] ?? '' ) : '';
		$htone  = $header ? self::header_tone( $header, $tone ) : '';
		// Fond réel du titre posé : celui de l'accueil s'il existe dans ce fond, sinon son fond d'origine.
		$native = $header ? ( 'photo' === ( $blocks[ $header ]['tone'] ?? '' ) ? 'dark' : (string) ( $blocks[ $header ]['tone'] ?? 'light' ) ) : '';
		$target = $htone ?: $native;

		// « héros:ton », ou « -:élément » pour une première section qui ne vient pas de la bibliothèque.
		$changed = false;
		$other   = false;
		$key     = $hero ? $hero . ':' . $tone : '-:' . (string) ( $first['id'] ?? '' );
		$before  = get_option( self::OPTION, false );
		if ( $saved ) {
			$changed = false !== $before && $hero && $key !== $before;
			$other   = false !== $before && ! $hero && $first && $key !== $before;
			if ( $key !== $before ) {
				update_option( self::OPTION, $key, false );
			}
		} elseif ( $opened && false === $before && $home ) {
			add_option( self::OPTION, $key, '', false );
		}

		$pages = [];
		foreach ( self::targets() as $type => $id ) {
			$f       = self::data( $id )[0] ?? [];
			$cands   = $f ? ( self::marked( $f ) ? [ self::marked( $f ) ] : self::candidates( $f ) ) : [];
			$current = 1 === count( $cands ) ? $cands[0] : '';
			$pages[] = [
				'id'      => $id,
				'type'    => $type,
				'title'   => get_the_title( $id ),
				'ok'      => $f && self::is_header( $f ),
				'current' => $current,
				'same'    => $header && in_array( $header, $cands, true ) && self::tone_of( $f ) === $target,
			];
		}
		$thumbs = $header ? (array) ( $blocks[ $header ]['thumbs'] ?? [] ) : [];
		return [
			'hero'        => $hero,
			'heroTitle'   => $hero ? (string) ( $blocks[ $hero ]['title'] ?? '' ) : '',
			'tone'        => $tone,
			'header'      => $header,
			'headerTone'  => $htone,
			'sameTone'    => $target === $tone,
			'headerTitle' => $header ? (string) ( $blocks[ $header ]['title'] ?? '' ) : '',
			'headerThumb' => $header ? (string) ( $htone && ! empty( $thumbs[ $htone ] ) ? $thumbs[ $htone ] : ( $blocks[ $header ]['thumb'] ?? '' ) ) : '',
			'changed'     => $changed,
			'other'       => $other,
			'pages'       => $pages,
		];
	}

	/**
	 * Remplace le titre des pages choisies par le titre équivalent au héros de l'accueil, dans le
	 * même fond que lui.
	 *
	 * @return array|WP_Error Pages modifiées.
	 */
	public static function apply( array $page_ids ) {
		if ( ! Tabula::elementor_ready() ) {
			return new WP_Error( 'tabula_no_elementor', __( 'Elementor 4 doit être activé.', 'tabula' ) );
		}
		$st = self::status();
		if ( ! $st['header'] ) {
			return new WP_Error( 'tabula_headers', __( 'Le héros de l’accueil n’a pas été reconnu : aucun titre équivalent à proposer.', 'tabula' ) );
		}
		$allowed = array_column( $st['pages'], 'ok', 'id' );
		$done    = [];
		// Héros de l'accueil resté hors thème (sombre en thème Light…) : les titres assortis aussi.
		$home  = self::home_id();
		$fixed = Tabula_Library::hors_theme_id();
		$keep  = $fixed && $home && in_array( $fixed, (array) ( self::data( $home )[0]['settings']['classes']['value'] ?? [] ), true );
		foreach ( array_map( 'absint', $page_ids ) as $id ) {
			if ( empty( $allowed[ $id ] ) ) {
				continue;
			}
			$data = self::data( $id );
			$new  = Tabula_Library::block( $st['header'], [ 'media' => 'attach', 'tone' => $st['headerTone'] ] );
			if ( ! $data || ! $new ) {
				continue;
			}
			update_post_meta( $id, '_tabula_before_header', wp_slash( (string) get_post_meta( $id, '_elementor_data', true ) ) );
			$new[0] = self::carry( $data[0], $new[0] );
			$new    = $keep ? Tabula_Library::hors_theme( $new ) : $new;
			self::mark( $new, $st['header'], $st['headerTone'] );
			array_splice( $data, 0, 1, $new );
			$data     = Tabula_Spacing::rejoin( $data );
			$document = \Elementor\Plugin::$instance->documents->get( $id, false );
			if ( $document && $document->save( [ 'elements' => $data ] ) ) {
				delete_post_meta( $id, '_elementor_element_cache' );
				$done[] = get_the_title( $id );
			}
		}
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
		return $done;
	}

	/* ------------------------------------------------------------------
	 * Reprise du contenu
	 * ------------------------------------------------------------------ */

	/** Libellé, titre, introduction et photo de l'ancien titre, posés dans le nouveau. */
	private static function carry( array $old, array $new ): array {
		$labels = array_flip( Tabula_Design_System::classes() ); // identifiant => libellé.
		$has    = fn( array $e, string $cls ) => (bool) array_filter( (array) ( $e['settings']['classes']['value'] ?? [] ), fn( $id ) => ( $labels[ $id ] ?? '' ) === $cls );
		$is_par = fn( array $e ) => 'e-paragraph' === ( $e['widgetType'] ?? '' );
		$roles  = [
			'label' => fn( $e ) => $is_par( $e ) && $has( $e, 'tb-label' ),
			'title' => fn( $e ) => 'e-heading' === ( $e['widgetType'] ?? '' ),
			'intro' => fn( $e ) => $is_par( $e ) && ( $has( $e, 'tb-lead' ) || $has( $e, 'tb-text' ) ),
		];
		$keys = [ 'label' => 'paragraph', 'title' => 'title', 'intro' => 'paragraph' ];
		foreach ( $roles as $role => $match ) {
			$from = self::find( $old, $match );
			$text = $from['settings'][ $keys[ $role ] ]['value'] ?? null;
			if ( is_string( $text ) && '' !== trim( $text ) ) {
				self::set( $new, $match, function ( array $e ) use ( $keys, $role, $text ) {
					$e['settings'][ $keys[ $role ] ]['value'] = $text;
					return $e;
				} );
			}
		}
		// Photo choisie par l'utilisateur (jamais une image de substitution Tabula).
		$photo = self::user_photo( $old );
		if ( $photo ) {
			self::set( $new, fn( $e ) => 'e-image' === ( $e['widgetType'] ?? '' ), function ( array $e ) use ( $photo ) {
				$e['settings']['image']['value']['src'] = [ '$$type' => 'image-src', 'value' => [ 'id' => [ '$$type' => 'image-attachment-id', 'value' => $photo ], 'url' => null ] ];
				return $e;
			} );
			$new = self::set_background( $new, $photo );
		}
		return $new;
	}

	private static function placeholders(): array {
		$map = get_option( Tabula_Media::OPTION, [] );
		return array_map( 'intval', array_values( array_filter( is_array( $map ) ? $map : [], fn( $k ) => 0 === strpos( (string) $k, 'img:' ), ARRAY_FILTER_USE_KEY ) ) );
	}

	/** Première photo (image ou fond) qui n'est pas une image de substitution. */
	private static function user_photo( array $el ): int {
		$json = (string) wp_json_encode( $el );
		preg_match_all( '/"image-attachment-id","value":(\d+)/', $json, $m );
		foreach ( $m[1] as $id ) {
			if ( ! in_array( (int) $id, self::placeholders(), true ) && wp_attachment_is_image( (int) $id ) ) {
				return (int) $id;
			}
		}
		return 0;
	}

	/** Premier fond photo du nouveau titre (section ou panneau) : la photo reprise. */
	private static function set_background( array $el, int $photo ): array {
		$done = false;
		$walk = function ( array $e ) use ( &$walk, &$done, $photo ) {
			foreach ( (array) ( $e['styles'] ?? [] ) as $sid => $style ) {
				foreach ( (array) ( $style['variants'] ?? [] ) as $k => $v ) {
					foreach ( (array) ( $v['props']['background']['value']['background-overlay']['value'] ?? [] ) as $i => $layer ) {
						if ( ! $done && 'background-image-overlay' === ( $layer['$$type'] ?? '' ) ) {
							$e['styles'][ $sid ]['variants'][ $k ]['props']['background']['value']['background-overlay']['value'][ $i ]['value']['image']['value']['src'] = [ '$$type' => 'image-src', 'value' => [ 'id' => [ '$$type' => 'image-attachment-id', 'value' => $photo ], 'url' => null ] ];
							$done = true;
						}
					}
				}
			}
			foreach ( (array) ( $e['elements'] ?? [] ) as $i => $c ) {
				$e['elements'][ $i ] = $walk( $c );
			}
			return $e;
		};
		return $walk( $el );
	}

	/** Premier élément (parcours en profondeur) qui répond au test. */
	private static function find( array $el, callable $test ): ?array {
		if ( $test( $el ) ) {
			return $el;
		}
		foreach ( (array) ( $el['elements'] ?? [] ) as $c ) {
			$hit = self::find( $c, $test );
			if ( $hit ) {
				return $hit;
			}
		}
		return null;
	}

	/** Modifie le premier élément qui répond au test. */
	private static function set( array &$el, callable $test, callable $change ): bool {
		if ( $test( $el ) ) {
			$el = $change( $el );
			return true;
		}
		foreach ( (array) ( $el['elements'] ?? [] ) as $i => $c ) {
			if ( self::set( $el['elements'][ $i ], $test, $change ) ) {
				return true;
			}
		}
		return false;
	}
}
