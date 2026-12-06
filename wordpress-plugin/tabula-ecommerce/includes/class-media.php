<?php
/**
 * Médias fournis avec Tabula (images de substitution et icônes SVG) :
 * importés dans la médiathèque à la demande, une seule fois. Les images de
 * substitution sont un gris translucide : elles s'accordent à chaque fond.
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Media {

	const OPTION   = 'tabula_media';
	const META_KEY = '_tabula_asset';

	/** Images de substitution : titre dans la médiathèque et texte alternatif. */
	private static function alts(): array {
		return [
			'placeholder'          => __( 'Image à remplacer', 'tabula' ),
			'placeholder-portrait' => __( 'Portrait à remplacer', 'tabula' ),
			'placeholder-logo'     => __( 'Logo à remplacer', 'tabula' ),
			'placeholder-bg'       => __( 'Image de fond à remplacer', 'tabula' ),
		];
	}

	public static function image_keys(): array {
		return array_map( fn( $f ) => basename( $f, '.png' ), glob( TABULA_DIR . 'assets/img/*.png' ) ?: [] );
	}

	public static function image_url( string $key ): string {
		return TABULA_URL . 'assets/img/' . rawurlencode( $key ) . '.png';
	}

	public static function icon_url( string $name ): string {
		return TABULA_URL . 'assets/icons/' . rawurlencode( $name ) . '.svg';
	}

	/**
	 * Identifiant de pièce jointe pour un média Tabula (importé si besoin).
	 *
	 * @param string $type 'img' ou 'icon'.
	 */
	public static function attachment( string $type, string $key ): int {
		$key  = sanitize_key( $key );
		$slug = $type . ':' . $key;
		$map  = get_option( self::OPTION, [] );
		$map  = is_array( $map ) ? $map : [];

		if ( ! empty( $map[ $slug ] ) && 'attachment' === get_post_type( (int) $map[ $slug ] ) ) {
			self::refresh( (int) $map[ $slug ], $type, $key );
			return (int) $map[ $slug ];
		}

		// Option perdue (réinitialisation partielle) : on retrouve la pièce jointe par sa méta.
		$found = get_posts( [
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'meta_key'       => self::META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $slug, // phpcs:ignore WordPress.DB.SlowDBQuery
			'fields'         => 'ids',
			'posts_per_page' => 1,
		] );
		$id = $found ? (int) $found[0] : self::import( $type, $key );

		if ( $id ) {
			$map[ $slug ] = $id;
			update_option( self::OPTION, $map, false );
		}
		return $id;
	}

	/**
	 * Image de substitution ou dessin SVG (icône, fond décoratif) modifié par une version de
	 * Tabula : le fichier déjà importé est remplacé sur place, ses adresses restent les mêmes.
	 * Une image que l'utilisateur a remplacée dans la médiathèque n'est pas concernée : seule
	 * la pièce jointe Tabula d'origine porte la méta de suivi.
	 */
	public static function refresh( int $id, string $type, string $key ): void {
		if ( 'img' !== $type && 'icon' !== $type ) {
			return;
		}
		$source = 'icon' === $type
			? TABULA_DIR . 'assets/icons/' . sanitize_key( $key ) . '.svg'
			: TABULA_DIR . 'assets/img/' . sanitize_key( $key ) . '.png';
		$file   = get_attached_file( $id );
		if ( ! file_exists( $source ) || ! $file ) {
			return;
		}
		$hash = md5_file( $source );
		$prev = (string) get_post_meta( $id, '_tabula_source_hash', true );
		if ( $prev === $hash ) {
			return;
		}
		// Fichier remplacé sur place par l'utilisateur (Enable Media Replace, éditeur d'images) : on n'y touche plus.
		if ( $prev && file_exists( $file ) && md5_file( $file ) !== $prev ) {
			return;
		}
		if ( file_exists( $file ) && md5_file( $file ) !== $hash && @copy( $source, $file ) && 'img' === $type ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$meta = wp_generate_attachment_metadata( $id, $file );
			if ( $meta ) {
				wp_update_attachment_metadata( $id, $meta );
			}
		}
		update_post_meta( $id, '_tabula_source_hash', $hash );
	}

	/** Met à jour toutes les images et tous les dessins déjà importés (après une mise à jour). */
	public static function refresh_all(): void {
		$map = get_option( self::OPTION, [] );
		foreach ( is_array( $map ) ? $map : [] as $slug => $id ) {
			[ $type, $key ] = array_pad( explode( ':', (string) $slug, 2 ), 2, '' );
			if ( in_array( $type, [ 'img', 'icon' ], true ) && 'attachment' === get_post_type( (int) $id ) ) {
				self::refresh( (int) $id, $type, $key );
			}
		}
	}

	private static function import( string $type, string $key ): int {
		$source = 'icon' === $type
			? TABULA_DIR . 'assets/icons/' . $key . '.svg'
			: TABULA_DIR . 'assets/img/' . $key . '.png';
		if ( ! file_exists( $source ) ) {
			return 0;
		}

		$upload = wp_upload_dir();
		if ( ! empty( $upload['error'] ) || ! wp_mkdir_p( $upload['path'] ) ) {
			return 0;
		}
		$filename = wp_unique_filename( $upload['path'], ( 'icon' === $type ? 'tabula-icon-' : 'tabula-' ) . basename( $source ) );
		$target   = trailingslashit( $upload['path'] ) . $filename;
		if ( ! @copy( $source, $target ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return 0;
		}

		$mime  = 'icon' === $type ? 'image/svg+xml' : 'image/png';
		$title = 'icon' === $type
			/* translators: %s: icon name */
			? sprintf( __( 'Icône — %s', 'tabula' ), $key )
			/* translators: %s: placeholder kind */
			: sprintf( __( 'Tabula — %s', 'tabula' ), self::alts()[ $key ] ?? $key );

		$id = wp_insert_attachment( [
			'post_mime_type' => $mime,
			'post_title'     => $title,
			'post_content'   => '',
			'post_status'    => 'inherit',
			'guid'           => trailingslashit( $upload['url'] ) . $filename,
		], $target, 0, true );

		if ( is_wp_error( $id ) || ! $id ) {
			wp_delete_file( $target );
			return 0;
		}

		if ( 'img' === $type ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$meta = wp_generate_attachment_metadata( $id, $target );
			if ( $meta ) {
				wp_update_attachment_metadata( $id, $meta );
			}
			update_post_meta( $id, '_wp_attachment_image_alt', self::alts()[ $key ] ?? '' );
		}
		update_post_meta( $id, self::META_KEY, $type . ':' . $key );
		if ( 'img' === $type ) {
			update_post_meta( $id, '_tabula_source_hash', md5_file( $source ) );
		}
		return (int) $id;
	}

	/**
	 * Importe d'avance une liste de médias (utilisé par l'assistant).
	 */
	public static function import_many( array $slugs ): int {
		$n = 0;
		foreach ( $slugs as $slug ) {
			[ $type, $key ] = array_pad( explode( ':', $slug, 2 ), 2, '' );
			if ( $key && self::attachment( $type, $key ) ) {
				$n++;
			}
		}
		return $n;
	}
}
