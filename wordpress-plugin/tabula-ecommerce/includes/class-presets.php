<?php
/**
 * Le style Tabula : une palette (couleur de marque + couleur de marque alternative),
 * une typographie, le fond (clair / sombre) et les arrondis. Tout le reste est calculé.
 *
 * Les couleurs et polices deviennent des variables globales Elementor V4 (modifiables
 * ensuite dans Elementor › Variables). Les dégradés de marque relient les deux couleurs.
 * Arrondis et réglages des titres sont injectés dans les classes « tb-* ».
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Presets {

	const CUSTOM = 'perso';

	/** Rôles de couleur (libellé de variable => description). */
	public static function color_roles(): array {
		return [
			'tb-bg'            => __( 'Fond de page', 'tabula' ),
			'tb-surface'       => __( 'Fond de section alterné', 'tabula' ),
			'tb-card'          => __( 'Cartes', 'tabula' ),
			'tb-line'          => __( 'Filets et bordures', 'tabula' ),
			'tb-ink'           => __( 'Texte', 'tabula' ),
			'tb-accent'        => __( 'Couleur de marque', 'tabula' ),
			'tb-accent-2'      => __( 'Couleur de marque alternative (dégradés)', 'tabula' ),
			'tb-accent-hover'  => __( 'Marque au survol', 'tabula' ),
			'tb-accent-ink'    => __( 'Texte sur la marque', 'tabula' ),
			'tb-accent-soft'   => __( 'Teinte douce de la marque', 'tabula' ),
			'tb-accent-2-soft' => __( 'Teinte douce de la marque alternative', 'tabula' ),
			'tb-accent-text'   => __( 'Marque lisible en texte', 'tabula' ),
			'tb-accent-2-text' => __( 'Marque alternative lisible en texte', 'tabula' ),
			'tb-glow'          => __( 'Halo de la marque (ombres, lueurs)', 'tabula' ),
			'tb-contrast'      => __( 'Section contrastée', 'tabula' ),
			'tb-contrast-2'    => __( 'Section contrastée (fin du dégradé discret)', 'tabula' ),
			'tb-contrast-card' => __( 'Cartes sur section contrastée', 'tabula' ),
			'tb-on-contrast'   => __( 'Texte sur section contrastée', 'tabula' ),
			'tb-accent-dark'   => __( 'Marque sur section contrastée (boutons, points)', 'tabula' ),
			'tb-accent-dark-hover' => __( 'Marque sur section contrastée, au survol', 'tabula' ),
			'tb-accent-dark-ink' => __( 'Texte sur la marque, section contrastée', 'tabula' ),
			'tb-accent-dark-text' => __( 'Marque lisible en texte, section contrastée', 'tabula' ),
			'tb-contrast-line' => __( 'Filets sur section contrastée', 'tabula' ),
			'tb-glass-dark'    => __( 'Cartes en verre sur section contrastée', 'tabula' ),
			'tb-on-photo'      => __( 'Texte sur photo', 'tabula' ),
			'tb-veil'          => __( 'Voile des photos (fort)', 'tabula' ),
			'tb-veil-mid'      => __( 'Voile des photos (moyen)', 'tabula' ),
			'tb-veil-soft'     => __( 'Voile des photos (léger)', 'tabula' ),
		];
	}

	public static function font_roles(): array {
		return [
			'tb-font-heading' => __( 'Police des titres', 'tabula' ),
			'tb-font-body'    => __( 'Police du texte', 'tabula' ),
			'tb-font-label'   => __( 'Police des étiquettes', 'tabula' ),
		];
	}

	/**
	 * Les trois thèmes : même site, seule la répartition des fonds change.
	 * Light : fonds blancs et gris (les sections contrastées deviennent gris clair) ;
	 * Contraste : héros sombre, puis blanc, gris et sombre en alternance ;
	 * Sombre : tout le site sur fond sombre.
	 */
	public static function themes(): array {
		return [
			'light'     => [ 'label' => __( 'Light', 'tabula' ), 'desc' => __( 'Uniquement des fonds blancs et gris clair.', 'tabula' ) ],
			'contraste' => [ 'label' => __( 'Contraste', 'tabula' ), 'desc' => __( 'Héros sombre, puis fonds blancs, gris et sombres en alternance.', 'tabula' ) ],
			'sombre'    => [ 'label' => __( 'Sombre', 'tabula' ), 'desc' => __( 'Tout le site sur fond sombre.', 'tabula' ) ],
		];
	}

	/** Les deux fonds. */
	public static function modes(): array {
		return [
			'clair'  => [ 'label' => __( 'Fond clair', 'tabula' ) ],
			'sombre' => [ 'label' => __( 'Fond sombre', 'tabula' ) ],
		];
	}

	/** Les trois niveaux d'arrondi (px). */
	public static function radii(): array {
		return [
			'aucun' => [ 'label' => __( 'Angles droits', 'tabula' ), 'r' => [ 'r_btn' => 0, 'r_xs' => 0, 'r_sm' => 0, 'r_md' => 0, 'r_lg' => 0, 'r_xl' => 0, 'r_pill' => 0 ] ],
			'8px'   => [ 'label' => __( 'Arrondis doux', 'tabula' ), 'r' => [ 'r_btn' => 8, 'r_xs' => 4, 'r_sm' => 8, 'r_md' => 12, 'r_lg' => 16, 'r_xl' => 20, 'r_pill' => 999 ] ],
			'rond'  => [ 'label' => __( 'Arrondis ronds', 'tabula' ), 'r' => [ 'r_btn' => 999, 'r_xs' => 8, 'r_sm' => 14, 'r_md' => 22, 'r_lg' => 28, 'r_xl' => 36, 'r_pill' => 999 ] ],
		];
	}

	/**
	 * Palettes : couleur de marque, couleur de marque alternative (le dégradé les relie)
	 * et température des neutres (fond, encre).
	 */
	public static function palettes(): array {
		if ( defined( 'TABULA_EDITION' ) && 'ecommerce' === TABULA_EDITION ) {
			return self::shop_palettes();
		}
		return [
			'volt'      => [ 'label' => __( 'Volt', 'tabula' ), 'accent' => '#B8F03C', 'accent2' => '#46E0A4', 'temp' => 'neutre' ],
			'aurore'    => [ 'label' => __( 'Aurore', 'tabula' ), 'accent' => '#6C5CFF', 'accent2' => '#F05BB8', 'temp' => 'froid' ],
			'ocean'     => [ 'label' => __( 'Océan', 'tabula' ), 'accent' => '#1F6BFF', 'accent2' => '#0B9BD9', 'temp' => 'froid' ],
			'agrume'    => [ 'label' => __( 'Agrume', 'tabula' ), 'accent' => '#FF6A1A', 'accent2' => '#FFB21E', 'temp' => 'chaud' ],
			'corail'    => [ 'label' => __( 'Corail', 'tabula' ), 'accent' => '#FF5B61', 'accent2' => '#FF9E6D', 'temp' => 'chaud' ],
			'emeraude'  => [ 'label' => __( 'Émeraude', 'tabula' ), 'accent' => '#0FA36E', 'accent2' => '#5FD8A9', 'temp' => 'neutre' ],
			'indigo'    => [ 'label' => __( 'Indigo', 'tabula' ), 'accent' => '#3D3AF0', 'accent2' => '#9B5CFF', 'temp' => 'froid' ],
			'framboise' => [ 'label' => __( 'Framboise', 'tabula' ), 'accent' => '#E3196C', 'accent2' => '#F5487F', 'temp' => 'chaud' ],
			'soleil'    => [ 'label' => __( 'Soleil', 'tabula' ), 'accent' => '#FFC31F', 'accent2' => '#FF7D1F', 'temp' => 'chaud' ],
			'sapin'     => [ 'label' => __( 'Sapin', 'tabula' ), 'accent' => '#1F4D3C', 'accent2' => '#6FA98C', 'temp' => 'chaud' ],
			'marine'    => [ 'label' => __( 'Marine', 'tabula' ), 'accent' => '#1B3A6B', 'accent2' => '#4C7BD9', 'temp' => 'froid' ],
			'graphite'  => [ 'label' => __( 'Graphite', 'tabula' ), 'accent' => '#17171B', 'accent2' => '#5A5A63', 'temp' => 'neutre' ],
			// Tabula 3 : la teinte des sections sombres (« contrast ») a sa propre couleur.
			'canopee'   => [ 'label' => __( 'Canopée', 'tabula' ), 'accent' => '#C4F04A', 'accent2' => '#7FD8A0', 'temp' => 'neutre', 'contrast' => '#0F2A20' ],
			'minuit'    => [ 'label' => __( 'Minuit', 'tabula' ), 'accent' => '#4C7DFF', 'accent2' => '#8AA9FF', 'temp' => 'froid', 'contrast' => '#0A1430' ],
			'rouille'   => [ 'label' => __( 'Rouille', 'tabula' ), 'accent' => '#D2491B', 'accent2' => '#F2A541', 'temp' => 'chaud', 'contrast' => '#26170F' ],
			'cacao'     => [ 'label' => __( 'Cacao', 'tabula' ), 'accent' => '#F08A5D', 'accent2' => '#F6C28B', 'temp' => 'chaud', 'contrast' => '#2B1810' ],
			'sarcelle'  => [ 'label' => __( 'Sarcelle', 'tabula' ), 'accent' => '#0F8C83', 'accent2' => '#5CC8BE', 'temp' => 'froid', 'contrast' => '#0B2B2A' ],
			'menthe'    => [ 'label' => __( 'Menthe', 'tabula' ), 'accent' => '#57E3A8', 'accent2' => '#9DEFD0', 'temp' => 'neutre', 'contrast' => '#15181B' ],
			'miel'      => [ 'label' => __( 'Miel', 'tabula' ), 'accent' => '#F2B330', 'accent2' => '#F0855B', 'temp' => 'chaud', 'contrast' => '#2A2116' ],
			'olive'     => [ 'label' => __( 'Olive', 'tabula' ), 'accent' => '#5F6E2E', 'accent2' => '#A9B77A', 'temp' => 'chaud', 'contrast' => '#1F2414' ],
		];
	}

	/**
	 * Palettes de Tabula Ecommerce : une couleur de marque pour les boutons et les icônes, des
	 * neutres pour tout le reste. Quelques palettes posent la boutique sur un fond légèrement
	 * teinté (« paper » : lin, olive, sauge, rose poudré), plus doux qu'un blanc pur pour vendre.
	 */
	public static function shop_palettes(): array {
		return [
			'vvtl'       => [ 'label' => __( 'VVTL', 'tabula' ), 'accent' => '#245B45', 'accent2' => '#B6D957', 'temp' => 'neutre', 'paper' => '#F3F6F1' ],
			'prune'     => [ 'label' => __( 'Prune', 'tabula' ), 'accent' => '#873EFF', 'accent2' => '#B58CFF', 'temp' => 'neutre' ],
			'encre'     => [ 'label' => __( 'Encre', 'tabula' ), 'accent' => '#151515', 'accent2' => '#5A5A5A', 'temp' => 'neutre' ],
			'lin'       => [ 'label' => __( 'Lin', 'tabula' ), 'accent' => '#2A2420', 'accent2' => '#8B6A4F', 'temp' => 'chaud', 'paper' => '#F6F2EB' ],
			'caramel'   => [ 'label' => __( 'Caramel', 'tabula' ), 'accent' => '#9A5B2E', 'accent2' => '#C99566', 'temp' => 'chaud', 'paper' => '#FAF6F0' ],
			'olive'     => [ 'label' => __( 'Olive', 'tabula' ), 'accent' => '#4F5B2A', 'accent2' => '#8E9A63', 'temp' => 'chaud', 'paper' => '#F3F4EC' ],
			'sauge'     => [ 'label' => __( 'Sauge', 'tabula' ), 'accent' => '#2F5D4C', 'accent2' => '#7FA594', 'temp' => 'neutre', 'paper' => '#F1F4F1' ],
			'poudre'    => [ 'label' => __( 'Poudré', 'tabula' ), 'accent' => '#8C3B4E', 'accent2' => '#D49AA7', 'temp' => 'chaud', 'paper' => '#FAF4F3' ],
			'foret'     => [ 'label' => __( 'Forêt', 'tabula' ), 'accent' => '#24473B', 'accent2' => '#5E8C7A', 'temp' => 'neutre' ],
			'marine'    => [ 'label' => __( 'Marine', 'tabula' ), 'accent' => '#1B3A6B', 'accent2' => '#4C7BD9', 'temp' => 'froid' ],
			'ocean'     => [ 'label' => __( 'Océan', 'tabula' ), 'accent' => '#1F6BFF', 'accent2' => '#0B9BD9', 'temp' => 'froid' ],
			'terracotta' => [ 'label' => __( 'Terracotta', 'tabula' ), 'accent' => '#B4532A', 'accent2' => '#E09A6B', 'temp' => 'chaud' ],
			'corail'    => [ 'label' => __( 'Corail', 'tabula' ), 'accent' => '#EE5A4F', 'accent2' => '#F59E7C', 'temp' => 'chaud' ],
			'framboise' => [ 'label' => __( 'Framboise', 'tabula' ), 'accent' => '#D61F69', 'accent2' => '#F06A9C', 'temp' => 'chaud' ],
			'volt'      => [ 'label' => __( 'Volt', 'tabula' ), 'accent' => '#B8F03C', 'accent2' => '#46E0A4', 'temp' => 'neutre' ],
		];
	}

	/** Neutres selon la température : fond clair, encre, fond sombre. */
	private static function neutrals( string $temp ): array {
		$n = [
			'neutre' => [ 'paper' => '#FAFAF9', 'ink' => '#0D0D0F', 'night' => '#0B0B0D' ],
			'froid'  => [ 'paper' => '#F8F9FC', 'ink' => '#0B0D16', 'night' => '#090B12' ],
			'chaud'  => [ 'paper' => '#FAF7F2', 'ink' => '#15120F', 'night' => '#100E0B' ],
		];
		return $n[ $temp ] ?? $n['neutre'];
	}

	/** Typographies proposées (polices Google servies par le site via Elementor). */
	public static function typographies(): array {
		return [
			'moderne'   => [
				'label'  => __( 'Moderne', 'tabula' ),
				'desc'   => __( 'Sans-serif nette et actuelle', 'tabula' ),
				'fonts'  => [ 'tb-font-heading' => 'Inter Tight', 'tb-font-body' => 'Inter', 'tb-font-label' => 'Inter' ],
				'tokens' => [ 'h_scale' => 1, 'h_weight' => '500', 'h_weight_s' => '500', 'h_ls_xl' => -0.035, 'h_ls_l' => -0.028, 'h_ls_m' => -0.012, 'h_lh_xl' => '1.02', 'h_lh_l' => '1.08', 'h_case' => 'none' ],
			],
			'epure'     => [
				'label'  => __( 'Épurée', 'tabula' ),
				'desc'   => __( 'Titres fins et serrés, la taille fait le travail', 'tabula' ),
				'fonts'  => [ 'tb-font-heading' => 'Inter Tight', 'tb-font-body' => 'Inter', 'tb-font-label' => 'Inter' ],
				'tokens' => [ 'h_scale' => 1, 'h_weight' => '400', 'h_weight_s' => '500', 'h_ls_xl' => -0.042, 'h_ls_l' => -0.032, 'h_ls_m' => -0.014, 'h_lh_xl' => '1', 'h_lh_l' => '1.06', 'h_case' => 'none' ],
			],
			'affirme'   => [
				'label'  => __( 'Affirmée', 'tabula' ),
				'desc'   => __( 'Grotesque expressive, pleine de caractère', 'tabula' ),
				'fonts'  => [ 'tb-font-heading' => 'Bricolage Grotesque', 'tb-font-body' => 'Inter', 'tb-font-label' => 'Inter' ],
				'tokens' => [ 'h_scale' => 0.92, 'h_weight' => '600', 'h_weight_s' => '600', 'h_ls_xl' => -0.032, 'h_ls_l' => -0.025, 'h_ls_m' => -0.01, 'h_lh_xl' => '1.02', 'h_lh_l' => '1.08', 'h_case' => 'none' ],
			],
			'editorial' => [
				'label'  => __( 'Éditoriale', 'tabula' ),
				'desc'   => __( 'Grands titres serif, élégants et chaleureux', 'tabula' ),
				'fonts'  => [ 'tb-font-heading' => 'Instrument Serif', 'tb-font-body' => 'Inter', 'tb-font-label' => 'Inter' ],
				'tokens' => [ 'h_scale' => 1.06, 'h_weight' => '400', 'h_weight_s' => '400', 'h_ls_xl' => -0.025, 'h_ls_l' => -0.02, 'h_ls_m' => -0.005, 'h_lh_xl' => '1', 'h_lh_l' => '1.05', 'h_case' => 'none' ],
			],
			'technique' => [
				'label'  => __( 'Technique', 'tabula' ),
				'desc'   => __( 'Grotesque géométrique et étiquettes à chasse fixe', 'tabula' ),
				'fonts'  => [ 'tb-font-heading' => 'Space Grotesk', 'tb-font-body' => 'Inter', 'tb-font-label' => 'JetBrains Mono' ],
				'tokens' => [ 'h_scale' => 0.93, 'h_weight' => '400', 'h_weight_s' => '400', 'h_ls_xl' => -0.04, 'h_ls_l' => -0.03, 'h_ls_m' => -0.012, 'h_lh_xl' => '1', 'h_lh_l' => '1.06', 'h_case' => 'none' ],
			],
			'etendue'   => [
				'label'  => __( 'Étendue', 'tabula' ),
				'desc'   => __( 'Grotesque large et affirmée, très graphique', 'tabula' ),
				'fonts'  => [ 'tb-font-heading' => 'Unbounded', 'tb-font-body' => 'Inter', 'tb-font-label' => 'Inter' ],
				'tokens' => [ 'h_scale' => 0.8, 'h_weight' => '500', 'h_weight_s' => '500', 'h_ls_xl' => -0.045, 'h_ls_l' => -0.035, 'h_ls_m' => -0.015, 'h_lh_xl' => '1.02', 'h_lh_l' => '1.08', 'h_case' => 'none' ],
			],
			'geometrique' => [
				'label'  => __( 'Géométrique', 'tabula' ),
				'desc'   => __( 'Sans-serif ronde et grasse, franche et moderne', 'tabula' ),
				'fonts'  => [ 'tb-font-heading' => 'Plus Jakarta Sans', 'tb-font-body' => 'Plus Jakarta Sans', 'tb-font-label' => 'Plus Jakarta Sans' ],
				'tokens' => [ 'h_scale' => 0.9, 'h_weight' => '700', 'h_weight_s' => '700', 'h_ls_xl' => -0.04, 'h_ls_l' => -0.03, 'h_ls_m' => -0.015, 'h_lh_xl' => '1.02', 'h_lh_l' => '1.08', 'h_case' => 'none' ],
			],
			'chaleureuse' => [
				'label'  => __( 'Chaleureuse', 'tabula' ),
				'desc'   => __( 'Serif douce et généreuse, accueillante', 'tabula' ),
				'fonts'  => [ 'tb-font-heading' => 'Fraunces', 'tb-font-body' => 'Inter', 'tb-font-label' => 'Inter' ],
				'tokens' => [ 'h_scale' => 0.96, 'h_weight' => '400', 'h_weight_s' => '500', 'h_ls_xl' => -0.03, 'h_ls_l' => -0.022, 'h_ls_m' => -0.01, 'h_lh_xl' => '1.04', 'h_lh_l' => '1.1', 'h_case' => 'none' ],
			],
			'accueillante' => [
				'label'  => __( 'Accueillante', 'tabula' ),
				'desc'   => __( 'Sans-serif amicale et très lisible', 'tabula' ),
				'fonts'  => [ 'tb-font-heading' => 'Figtree', 'tb-font-body' => 'Figtree', 'tb-font-label' => 'Figtree' ],
				'tokens' => [ 'h_scale' => 0.95, 'h_weight' => '600', 'h_weight_s' => '600', 'h_ls_xl' => -0.035, 'h_ls_l' => -0.025, 'h_ls_m' => -0.01, 'h_lh_xl' => '1.04', 'h_lh_l' => '1.1', 'h_case' => 'none' ],
			],
			'affiche'   => [
				'label'  => __( 'Affiche', 'tabula' ),
				'desc'   => __( 'Capitales condensées, impact maximal', 'tabula' ),
				'fonts'  => [ 'tb-font-heading' => 'Oswald', 'tb-font-body' => 'Inter', 'tb-font-label' => 'Inter' ],
				'tokens' => [ 'h_scale' => 0.94, 'h_weight' => '600', 'h_weight_s' => '500', 'h_ls_xl' => -0.01, 'h_ls_l' => -0.005, 'h_ls_m' => 0, 'h_lh_xl' => '0.98', 'h_lh_l' => '1.02', 'h_case' => 'uppercase' ],
			],
		];
	}

	public static function defaults(): array {
		$shop = defined( 'TABULA_EDITION' ) && 'ecommerce' === TABULA_EDITION;
		$id   = $shop ? 'vvtl' : 'volt';
		$p    = self::palettes()[ $id ];
		return array_merge( [ 'theme' => $shop ? 'light' : 'contraste', 'mode' => 'clair', 'radius' => $shop ? '8px' : 'rond', 'palette' => $id, 'accent' => $p['accent'], 'accent2' => $p['accent2'], 'typo' => 'moderne' ], Tabula_Header::defaults() );
	}

	/** Correspondance des palettes de la version 1.1. */
	private static function legacy_palettes(): array {
		return [ 'foret' => 'volt', 'electrique' => 'ocean', 'braise' => 'agrume', 'terracotta' => 'agrume', 'lagon' => 'emeraude', 'safran' => 'soleil' ];
	}

	/* ------------------------------------------------------------------
	 * Couleurs
	 * ------------------------------------------------------------------ */

	private static function rgb( string $hex ): array {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		return array_map( 'hexdec', str_split( substr( str_pad( $hex, 6, '0' ), 0, 6 ), 2 ) );
	}

	/** Mélange deux couleurs (t = part de $b). */
	public static function mix( string $a, string $b, float $t ): string {
		$pa = self::rgb( $a );
		$pb = self::rgb( $b );
		$c  = [];
		foreach ( [ 0, 1, 2 ] as $i ) {
			$c[] = (int) round( $pa[ $i ] + ( $pb[ $i ] - $pa[ $i ] ) * $t );
		}
		return sprintf( '#%02X%02X%02X', ...$c );
	}

	public static function rgba( string $hex, float $alpha ): string {
		[ $r, $g, $b ] = self::rgb( $hex );
		return sprintf( 'rgba(%d, %d, %d, %s)', $r, $g, $b, rtrim( rtrim( number_format( $alpha, 2, '.', '' ), '0' ), '.' ) );
	}

	/**
	 * Texte lisible sur une couleur (boutons) : le blanc ou l'encre donnée, celui qui contraste le
	 * mieux selon APCA (contraste perçu). Le calcul WCAG 2 sous-estime le blanc sur les couleurs
	 * vives de luminance moyenne (émeraude, orange, corail) : il y imposait un texte noir.
	 */
	public static function ink_for( string $hex, string $ink = '#121212' ): string {
		return abs( self::apca( '#FFFFFF', $hex ) ) >= abs( self::apca( $ink, $hex ) ) ? '#FFFFFF' : $ink;
	}

	/** Contraste APCA (Lc, signé) d'un texte sur un fond. */
	public static function apca( string $text, string $bg ): float {
		$y = function ( string $hex ): float {
			[ $r, $g, $b ] = array_map( fn( $c ) => ( $c / 255 ) ** 2.4, self::rgb( $hex ) );
			$v             = 0.2126729 * $r + 0.7151522 * $g + 0.0721750 * $b;
			return $v > 0.022 ? $v : $v + ( 0.022 - $v ) ** 1.414;
		};
		$t = $y( $text );
		$b = $y( $bg );
		if ( $b > $t ) {
			$c = ( $b ** 0.56 - $t ** 0.57 ) * 1.14;
			return $c < 0.1 ? 0.0 : ( $c - 0.027 ) * 100;
		}
		$c = ( $b ** 0.65 - $t ** 0.62 ) * 1.14;
		return $c > -0.1 ? 0.0 : ( $c + 0.027 ) * 100;
	}

	/** Texte posé sur le dégradé de marque : blanc s'il reste lisible d'un bout à l'autre, sinon l'encre. */
	public static function ink_on_gradient( string $a, string $b, string $ink ): string {
		$white = min( self::contrast( $a, '#FFFFFF' ), self::contrast( $b, '#FFFFFF' ) );
		$dark  = min( self::contrast( $a, $ink ), self::contrast( $b, $ink ) );
		return $white >= 3.0 || $white >= $dark ? '#FFFFFF' : $ink;
	}

	/**
	 * Marque trop sombre pour un fond sombre : la même teinte, éclaircie en gardant sa saturation
	 * (OKLCH), pour rester reconnaissable (un vert sapin devient un vert clair, pas un gris-vert).
	 * Une marque neutre (Graphite) devient un blanc cassé.
	 */
	public static function lift( string $hex ): string {
		[ $l, $c, $h ] = self::oklch( $hex );
		if ( $c < 0.02 ) {
			return self::mix( $hex, '#FFFFFF', 0.9 );
		}
		$c = min( 0.16, $c * 1.35 );
		for ( ; $c > 0; $c -= 0.002 ) {
			$rgb = self::from_oklch( 0.76, $c, $h );
			if ( min( $rgb ) >= -0.5 && max( $rgb ) <= 255.5 ) {
				break;
			}
		}
		return sprintf( '#%02X%02X%02X', ...array_map( fn( $v ) => (int) max( 0, min( 255, round( $v ) ) ), self::from_oklch( 0.76, max( 0.0, $c ), $h ) ) );
	}

	/** Couleur en OKLCH : [ L, C, h (degrés) ]. */
	private static function oklch( string $hex ): array {
		[ $r, $g, $b ] = array_map( fn( $c ) => ( $c /= 255 ) <= 0.04045 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4, self::rgb( $hex ) );
		$l  = ( 0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b ) ** ( 1 / 3 );
		$m  = ( 0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b ) ** ( 1 / 3 );
		$s  = ( 0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b ) ** ( 1 / 3 );
		$ll = 0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s;
		$aa = 1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s;
		$bb = 0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s;
		return [ $ll, hypot( $aa, $bb ), fmod( rad2deg( atan2( $bb, $aa ) ) + 360, 360 ) ];
	}

	/** OKLCH → sRGB (0-255, hors gamut possible). */
	private static function from_oklch( float $ll, float $c, float $h ): array {
		$aa  = $c * cos( deg2rad( $h ) );
		$bb  = $c * sin( deg2rad( $h ) );
		$l   = ( $ll + 0.3963377774 * $aa + 0.2158037573 * $bb ) ** 3;
		$m   = ( $ll - 0.1055613458 * $aa - 0.0638541728 * $bb ) ** 3;
		$s   = ( $ll - 0.0894841775 * $aa - 1.2914855480 * $bb ) ** 3;
		$lin = [
			4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
			-1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
			-0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
		];
		return array_map( fn( $v ) => 255 * ( $v <= 0.0031308 ? 12.92 * $v : 1.055 * ( $v > 0 ? $v : 0 ) ** ( 1 / 2.4 ) - 0.055 ), $lin );
	}

	/** Teinte de survol : légèrement plus sombre (ou plus claire pour une marque très sombre). */
	public static function hover_for( string $hex ): string {
		return self::luminance( $hex ) < 0.08 ? self::mix( $hex, '#FFFFFF', 0.16 ) : self::mix( $hex, '#000000', 0.1 );
	}

	/**
	 * Variante lisible d'une couleur sur un fond (contraste minimal visé) : éclaircie ou foncée
	 * en gardant sa teinte et sa saturation (OKLCH), pour rester la couleur de la marque.
	 */
	public static function readable( string $hex, string $bg, float $min = 3.2 ): string {
		if ( self::contrast( $hex, $bg ) >= $min ) {
			return $hex;
		}
		$up        = self::luminance( $bg ) <= 0.4;
		[ $l, $c, $h ] = self::oklch( $hex );
		$out       = $hex;
		for ( $i = 1; $i <= 40 && self::contrast( $out, $bg ) < $min; $i++ ) {
			$ll = max( 0.0, min( 1.0, $l + ( $up ? 1 : -1 ) * 0.02 * $i ) );
			for ( $cc = $c; $cc > 0; $cc -= 0.004 ) {
				$rgb = self::from_oklch( $ll, $cc, $h );
				if ( min( $rgb ) >= -0.5 && max( $rgb ) <= 255.5 ) {
					break;
				}
			}
			$out = sprintf( '#%02X%02X%02X', ...array_map( fn( $v ) => (int) max( 0, min( 255, round( $v ) ) ), self::from_oklch( $ll, max( 0.0, $cc ), $h ) ) );
		}
		return $out;
	}

	/** Couleur de marque pour un repère graphique (icône, étoile, numéro) : intacte si elle se voit. */
	public static function mark( string $hex, string $bg ): string {
		return self::contrast( $hex, $bg ) >= 2.5 ? $hex : self::readable( $hex, $bg, 3.0 );
	}

	public static function luminance( string $hex ): float {
		$rgb = array_map( fn( $c ) => $c / 255, self::rgb( $hex ) );
		$lin = array_map( fn( $c ) => $c <= 0.03928 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4, $rgb );
		return 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
	}

	public static function contrast( string $a, string $b ): float {
		$la = self::luminance( $a );
		$lb = self::luminance( $b );
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	public static function sanitize_hex( $hex, string $fallback ): string {
		$hex = strtoupper( trim( (string) $hex ) );
		return preg_match( '/^#[0-9A-F]{6}$/', $hex ) ? $hex : $fallback;
	}

	/** Couleur voisine (teinte décalée) : marque alternative par défaut d'une palette personnalisée. */
	public static function neighbour( string $hex, float $shift = 32.0 ): string {
		[ $r, $g, $b ] = array_map( fn( $c ) => $c / 255, self::rgb( $hex ) );
		$max = max( $r, $g, $b );
		$min = min( $r, $g, $b );
		$l   = ( $max + $min ) / 2;
		$d   = $max - $min;
		$h   = 0.0;
		$s   = 0.0;
		if ( $d > 0 ) {
			$s = $l > 0.5 ? $d / ( 2 - $max - $min ) : $d / ( $max + $min );
			if ( $max === $r ) {
				$h = ( $g - $b ) / $d + ( $g < $b ? 6 : 0 );
			} elseif ( $max === $g ) {
				$h = ( $b - $r ) / $d + 2;
			} else {
				$h = ( $r - $g ) / $d + 4;
			}
			$h /= 6;
		}
		$h   = fmod( $h + $shift / 360 + 1, 1 );
		$l   = min( 0.72, $l + 0.06 );
		$hue = function ( $p, $q, $t ) {
			$t = $t < 0 ? $t + 1 : ( $t > 1 ? $t - 1 : $t );
			if ( $t < 1 / 6 ) {
				return $p + ( $q - $p ) * 6 * $t;
			}
			if ( $t < 1 / 2 ) {
				return $q;
			}
			if ( $t < 2 / 3 ) {
				return $p + ( $q - $p ) * ( 2 / 3 - $t ) * 6;
			}
			return $p;
		};
		if ( 0.0 === $s ) {
			$out = [ $l, $l, $l ];
		} else {
			$q   = $l < 0.5 ? $l * ( 1 + $s ) : $l + $s - $l * $s;
			$p   = 2 * $l - $q;
			$out = [ $hue( $p, $q, $h + 1 / 3 ), $hue( $p, $q, $h ), $hue( $p, $q, $h - 1 / 3 ) ];
		}
		return sprintf( '#%02X%02X%02X', ...array_map( fn( $c ) => (int) round( $c * 255 ), $out ) );
	}

	/** Normalise un style (anciennes versions comprises). */
	public static function normalize( array $style ): array {
		$d        = self::defaults();
		$palettes = self::palettes();
		// Thème (un style d'une version précédente n'a qu'un fond : clair → Contraste, sombre → Sombre).
		$theme    = (string) ( $style['theme'] ?? '' );
		if ( ! isset( self::themes()[ $theme ] ) ) {
			$theme = 'sombre' === ( $style['mode'] ?? '' ) ? 'sombre' : $d['theme'];
		}
		$out      = [
			'theme'  => $theme,
			'mode'   => 'sombre' === $theme ? 'sombre' : 'clair',
			'radius' => isset( self::radii()[ $style['radius'] ?? '' ] ) ? $style['radius'] : $d['radius'],
			'typo'   => isset( self::typographies()[ $style['typo'] ?? '' ] ) ? $style['typo'] : $d['typo'],
		];
		$palette = (string) ( $style['palette'] ?? '' );
		if ( ! isset( $palettes[ $palette ] ) ) {
			$palette = self::legacy_palettes()[ $palette ] ?? $palette; // Anciens noms seulement.
		}
		if ( isset( $palettes[ $palette ] ) ) {
			$out['palette'] = $palette;
			$out['accent']  = $palettes[ $palette ]['accent'];
			$out['accent2'] = $palettes[ $palette ]['accent2'];
		} elseif ( self::CUSTOM === $palette || isset( $style['accent'] ) ) {
			// Palette personnalisée (ou style d'une version précédente : accent seul).
			$out['palette'] = self::CUSTOM;
			$out['accent']  = self::sanitize_hex( $style['accent'] ?? '', $d['accent'] );
			$out['accent2'] = self::sanitize_hex( $style['accent2'] ?? '', self::neighbour( $out['accent'] ) );
		} else {
			$out = array_merge( $out, [ 'palette' => $d['palette'], 'accent' => $d['accent'], 'accent2' => $d['accent2'] ] );
		}
		// En-tête : largeur, transparence, défilement.
		return array_merge( $out, Tabula_Header::normalize( $style ) );
	}

	/** Les couleurs d'un style. */
	public static function colors( array $style ): array {
		$style    = self::normalize( $style );
		$palettes = self::palettes();
		$temp     = $palettes[ $style['palette'] ]['temp'] ?? 'neutre';
		$n        = self::neutrals( $temp );
		// Teinte propre des sections sombres (forêt, marine, chocolat…) ; sinon dérivée de la marque.
		$base     = (string) ( $palettes[ $style['palette'] ]['contrast'] ?? '' );
		$a        = $style['accent'];
		$a2       = $style['accent2'];

		if ( 'sombre' === $style['mode'] ) {
			$bg = $base ? self::mix( $n['night'], $base, 0.5 ) : self::mix( $n['night'], $a, 0.035 );
			// Une marque trop sombre pour un fond sombre s'éclaircit (ex. Graphite).
			if ( self::contrast( $a, $bg ) < 2.2 ) {
				$a  = self::lift( $a );
				$a2 = self::mix( $a2, '#FFFFFF', 0.55 );
			}
			$ink      = self::mix( $n['paper'], '#FFFFFF', 0.4 );
			$contrast = self::mix( $a, $bg, 0.86 );
			$c        = [
				'tb-bg'            => $bg,
				'tb-surface'       => self::mix( $bg, '#FFFFFF', 0.035 ),
				'tb-card'          => self::mix( $bg, '#FFFFFF', 0.075 ), // Se détache aussi sur les sections grises.
				'tb-line'          => 'rgba(255, 255, 255, 0.1)',
				'tb-ink'           => $ink,
				'tb-accent-soft'   => self::mix( $a, $bg, 0.84 ),
				'tb-accent-2-soft' => self::mix( $a2, $bg, 0.84 ),
				'tb-accent-text'   => self::readable( $a, $bg, 4.5 ),
				'tb-accent-2-text' => self::readable( $a2, $bg, 4.5 ),
				'tb-glow'          => self::rgba( $a, 0.22 ),
				'tb-contrast'      => $contrast,
				'tb-contrast-2'    => self::mix( $contrast, $a2, 0.1 ),
				'tb-contrast-card' => self::mix( $contrast, '#FFFFFF', 0.07 ),
				'tb-on-contrast'   => $ink,
			];
			$dark_ink = $n['night'];
		} else {
			// Fonds neutres : blanc, et gris très clair pour les sections alternées (jamais teintés
			// par la marque : une teinte claire de couleur rend mal en grand aplat).
			$bg       = '#FFFFFF';
			$ink      = $n['ink'];
			$contrast = $base ? self::mix( $base, $n['night'], 0.12 ) : self::mix( $n['night'], $a, 0.07 );
			$c        = [
				'tb-bg'            => $bg,
				'tb-surface'       => '#F5F5F4',
				'tb-card'          => '#FFFFFF',
				'tb-line'          => self::rgba( $ink, 0.09 ),
				'tb-ink'           => $ink,
				'tb-accent-soft'   => self::mix( $a, '#FFFFFF', 0.84 ),
				'tb-accent-2-soft' => self::mix( $a2, '#FFFFFF', 0.84 ),
				// Libellés et petits textes de marque : 4,5:1 (texte courant), pas seulement 3:1.
				'tb-accent-text'   => self::readable( $a, '#F5F5F4', 4.5 ), // Lisible sur le blanc et sur le gris des sections alternées.
				'tb-accent-2-text' => self::readable( $a2, '#F5F5F4', 4.5 ),
				'tb-glow'          => self::rgba( $a, 0.16 ),
				'tb-contrast'      => $contrast,
				'tb-contrast-2'    => self::mix( $contrast, $a2, 0.12 ),
				'tb-contrast-card' => self::mix( $contrast, '#FFFFFF', 0.07 ),
				'tb-on-contrast'   => self::mix( $n['paper'], '#FFFFFF', 0.5 ),
			];
			$dark_ink = $ink;
		}
		$c['tb-accent']       = $a;
		$c['tb-accent-2']     = $a2;
		$c['tb-accent-hover'] = self::hover_for( $a );
		$c['tb-accent-ink']   = self::ink_for( $a, $dark_ink );
		$c['tb-on-photo']     = '#FFFFFF';
		// Voiles posés sur les photos (lisibilité du texte) : la teinte sombre de la palette.
		// Dosés pour qu'un texte blanc reste lisible sur une vraie photo claire (mesuré : contraste
		// 4,5:1 pour le texte courant, 3:1 pour les grands titres), même côté « léger » du dégradé.
		$c['tb-veil']      = self::rgba( $c['tb-contrast'], 0.74 );
		$c['tb-veil-mid']  = self::rgba( $c['tb-contrast'], 0.58 );
		$c['tb-veil-soft'] = self::rgba( $c['tb-contrast'], 0.4 );

		// Sur les sections contrastées (et les photos), une marque trop sombre devient un blanc
		// cassé teinté : boutons et points restent visibles quelle que soit la palette.
		$ad                        = self::contrast( $a, $c['tb-contrast'] ) >= 2.4 ? $a : self::lift( $a );
		$c['tb-accent-dark']       = $ad;
		$c['tb-accent-dark-hover'] = self::hover_for( $ad );
		$c['tb-accent-dark-ink']   = self::ink_for( $ad, $n['night'] );
		$c['tb-accent-dark-text']  = self::readable( $ad, $c['tb-contrast'], 4.5 );
		$c['tb-contrast-line']     = 'rgba(255, 255, 255, 0.12)';
		$c['tb-glass-dark']        = 'rgba(12, 12, 14, 0.44)';

		// Thème Light : les sections contrastées (et le pied de page) passent en gris clair, avec
		// leur contenu en couleurs de fond clair. Les voiles des photos restent sombres.
		if ( 'light' === $style['theme'] ) {
			$c['tb-contrast']          = $c['tb-surface'];
			$c['tb-contrast-2']        = $c['tb-surface'];
			$c['tb-contrast-card']     = $c['tb-card'];
			$c['tb-on-contrast']       = $c['tb-ink'];
			$c['tb-accent-dark']       = $a;
			$c['tb-accent-dark-hover'] = $c['tb-accent-hover'];
			$c['tb-accent-dark-ink']   = $c['tb-accent-ink'];
			$c['tb-accent-dark-text']  = $c['tb-accent-text'];
			$c['tb-contrast-line']     = $c['tb-line'];
			$c['tb-glass-dark']        = 'rgba(255, 255, 255, 0.74)';
		}

		// Tabula Ecommerce : une boutique reste très sobre. Fonds blancs, gris clair, gris foncé et
		// noir neutres (jamais teintés par la palette, sans dégradé) ; la marque ne colore que les
		// boutons, les icônes et les petits détails.
		if ( defined( 'TABULA_EDITION' ) && 'ecommerce' === TABULA_EDITION ) {
			$dark  = 'sombre' === $style['mode'];
			$paper = (string) ( $palettes[ $style['palette'] ]['paper'] ?? '' );
			if ( $dark ) {
				$c['tb-bg']      = '#121212';
				$c['tb-surface'] = '#1A1A1A';
				$c['tb-card']    = '#222222';
				$c['tb-ink']     = '#F2F2F0';
			} elseif ( $paper ) {
				// Fond teinté : la page sur le « papier », les sections alternées un ton plus soutenu,
				// les cartes en blanc légèrement réchauffé.
				$c['tb-bg']      = $paper;
				$c['tb-surface'] = self::mix( $paper, $n['ink'], 0.045 );
				$c['tb-card']    = self::mix( $paper, '#FFFFFF', 0.7 );
				$c['tb-line']    = self::rgba( $n['ink'], 0.1 );
			} else {
				$c['tb-surface'] = '#F4F4F3';
			}
			$c['tb-accent-soft']   = $dark ? '#262626' : '#EBEBE9';
			$c['tb-accent-2-soft'] = $c['tb-accent-soft'];
			$c['tb-glow']          = 'rgba(0, 0, 0, 0)';
			if ( 'light' === $style['theme'] ) {
				$c['tb-contrast']      = $c['tb-surface'];
				$c['tb-contrast-2']    = $c['tb-surface'];
				$c['tb-contrast-card'] = $c['tb-card'];
			} else {
				$c['tb-contrast']      = $dark ? '#1C1C1C' : ( $paper ? self::mix( $n['night'], $paper, 0.06 ) : '#141414' );
				$c['tb-contrast-2']    = $c['tb-contrast'];
				$c['tb-contrast-card'] = $dark ? '#262626' : '#202020';
				$c['tb-on-contrast']   = '#F2F2F0';
			}
			// Voiles noirs neutres, dosés pour un texte blanc lisible sur une vraie photo claire
			// (« full » : texte courant ; « bottom » et « left » : du plus léger au plus dense).
			$c['tb-veil']      = 'rgba(0, 0, 0, 0.6)';
			$c['tb-veil-mid']  = 'rgba(0, 0, 0, 0.42)';
			$c['tb-veil-soft'] = 'rgba(0, 0, 0, 0.2)';
			if ( 'light' !== $style['theme'] ) {
				$ad                        = self::contrast( $a, $c['tb-contrast'] ) >= 2.4 ? $a : self::lift( $a );
				$c['tb-accent-dark']       = $ad;
				$c['tb-accent-dark-hover'] = self::hover_for( $ad );
				$c['tb-accent-dark-ink']   = self::ink_for( $ad, '#141414' );
				$c['tb-accent-dark-text']  = self::readable( $ad, $c['tb-contrast'], 4.5 );
			}
			if ( $dark ) {
				$c['tb-line'] = 'rgba(255, 255, 255, 0.1)';
			}
			// Icônes, étoiles, numéros, coches : la couleur des boutons telle quelle (une variante
			// foncée les rend ternes). Ajustée seulement si elle se voit à peine sur le fond (marque
			// très claire : jaune, vert vif…), et juste assez pour un repère visible (3:1).
			$c['tb-accent-text'] = self::mark( $c['tb-accent'], $dark ? $c['tb-bg'] : $c['tb-surface'] );
			$c['tb-accent-dark-text'] = 'light' === $style['theme'] ? $c['tb-accent-text'] : self::mark( $c['tb-accent-dark'], $c['tb-contrast'] );
		}

		$out = [];
		foreach ( array_keys( self::color_roles() ) as $role ) {
			$out[ $role ] = $c[ $role ];
		}
		return $out;
	}

	/**
	 * Résout le style choisi en valeurs concrètes : variables couleur/police et jetons des classes.
	 */
	public static function resolve( array $style ): array {
		$style = self::normalize( $style );
		$radii = self::radii();
		$typo  = self::typographies()[ $style['typo'] ];
		// Tailles des chiffres clés et des prix, multipliées comme les titres par le coefficient de la
		// typographie (--tb-h-scale : une police large ou grasse paraît plus grande à taille égale).
		$scale = (float) ( $typo['tokens']['h_scale'] ?? 1 );
		$sizes = [
			'n_size'   => 'calc(clamp(2.4rem, 1.8rem + 2.2vw, 3.9rem) * var(--tb-h-scale, 1))',
			'n_size_m' => round( 2 * $scale, 3 ),
			'p_size'   => 'calc(clamp(2.3rem, 1.9rem + 1.5vw, 3.3rem) * var(--tb-h-scale, 1))',
		];
		return [
			'colors' => self::colors( $style ),
			'fonts'  => $typo['fonts'],
			'tokens' => array_merge( $radii[ $style['radius'] ]['r'], $sizes, $typo['tokens'] ),
			'dark'   => 'sombre' === $style['mode'],
			'style'  => $style,
		];
	}

	/**
	 * Sections « hors thème » (classe tb-hors-theme, posée à l'insertion depuis la bibliothèque) :
	 * en thème Light ou Sombre, elles gardent les fonds de leur vignette (une section sombre reste
	 * sombre), avec la palette du site. On y redéfinit les couleurs qui diffèrent du thème Contraste,
	 * celui des vignettes.
	 */
	public static function hors_theme_css( array $style ): string {
		$style = self::normalize( $style );
		if ( 'contraste' === $style['theme'] ) {
			return '';
		}
		$mine = self::colors( $style );
		$css  = '';
		foreach ( self::colors( array_merge( $style, [ 'theme' => 'contraste', 'mode' => 'clair' ] ) ) as $role => $value ) {
			if ( ( $mine[ $role ] ?? '' ) !== $value ) {
				$css .= '--' . $role . ':' . $value . ';';
			}
		}
		return $css ? '.tb-hors-theme{' . $css . '}' : '';
	}

	/** Aperçu de chaque palette, en clair et en sombre (pour l'assistant). */
	public static function palettes_preview(): array {
		$out = [];
		foreach ( self::palettes() as $id => $p ) {
			$out[] = [
				'id'      => $id,
				'label'   => $p['label'],
				'accent'  => $p['accent'],
				'accent2' => $p['accent2'],
				'temp'    => $p['temp'],
				'clair'   => self::colors( [ 'palette' => $id, 'mode' => 'clair' ] ),
				'sombre'  => self::colors( [ 'palette' => $id, 'mode' => 'sombre' ] ),
			];
		}
		return $out;
	}

	/** Typographies pour l'assistant. */
	public static function typographies_preview(): array {
		$out = [];
		foreach ( self::typographies() as $id => $t ) {
			$out[] = [ 'id' => $id, 'label' => $t['label'], 'desc' => $t['desc'], 'fonts' => $t['fonts'], 'tokens' => $t['tokens'] ];
		}
		return $out;
	}
}
