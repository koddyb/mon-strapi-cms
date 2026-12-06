<?php
/**
 * Formulaire de contact : WPForms Lite (installé par l'assistant).
 * Tabula crée le formulaire, le relie aux sections « Contact » et aligne son
 * apparence sur la charte (variables CSS de WPForms → variables « tb-… »).
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

final class Tabula_Forms {

	const PLUGIN       = 'wpforms-lite/wpforms.php';
	const OPTION_FORM  = 'tabula_wpforms_contact';
	const OPTION_EMAIL = 'tabula_contact_email';
	const TOKEN        = '%%wpforms_contact%%';
	const OLD_SUBJECT  = 'Nouveau message depuis {site_name}';

	public static function init(): void {
		add_filter( 'wpforms_entry_email_atts', [ __CLASS__, 'email_atts' ], 10, 5 );
		add_action( 'phpmailer_init', [ __CLASS__, 'envelope' ] );
	}

	/**
	 * Expéditeur des notifications : « noreply@ » + domaine du site. Sans SMTP, le message part du
	 * serveur du site : une adresse d'un autre domaine (Gmail, Outlook…) en expéditeur échoue aux
	 * contrôles SPF/DMARC et finit en indésirables, voire est refusée. Domaine local ou adresse IP :
	 * adresse de l'administrateur (aucun envoi réel à protéger).
	 */
	public static function sender(): string {
		$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$host = preg_replace( '/^www\./', '', $host );
		$ok   = $host && false !== strpos( $host, '.' ) && ! filter_var( $host, FILTER_VALIDATE_IP ) && ! preg_match( '/\.(local|localhost|test|invalid|example)$/', $host );
		$mail = $ok ? 'noreply@' . $host : '';
		return $mail && is_email( $mail ) ? $mail : (string) get_option( 'admin_email' );
	}

	/** Expéditeur posé par Tabula (ou valeur par défaut de WPForms) : il suit le domaine actuel du site. */
	private static function is_auto_sender( string $address ): bool {
		return '' === $address || '{admin_email}' === $address || 0 === strpos( $address, 'noreply@' );
	}

	/** Valeur enregistrée : noreply@ en ligne ; sur un domaine local, la balise de WPForms (reste automatique). */
	private static function auto_sender(): string {
		return 0 === strpos( self::sender(), 'noreply@' ) ? self::sender() : '{admin_email}';
	}

	/**
	 * À l'envoi d'une notification d'un formulaire Tabula (contact, newsletter) : expéditeur sur le
	 * domaine du site, même après un changement de domaine.
	 */
	public static function email_atts( $email, $fields, $entry, $form_data, $notification_id ) {
		$fid = (int) ( $form_data['id'] ?? 0 );
		if ( is_array( $email ) && $fid && in_array( $fid, [ self::contact_form_id( false ), self::newsletter_form_id( false ) ], true ) && self::is_auto_sender( (string) ( $email['sender_address'] ?? '' ) ) ) {
			$email['sender_address'] = self::sender();
		}
		return $email;
	}

	/**
	 * Adresse de retour (Return-Path) alignée sur l'expéditeur noreply : SPF vérifié sur le bon
	 * domaine (formulaires et e-mails de commande de WooCommerce).
	 */
	public static function envelope( $phpmailer ): void {
		$sender = self::sender();
		if ( is_object( $phpmailer ) && 0 === strpos( $sender, 'noreply@' ) && isset( $phpmailer->From ) && strtolower( (string) $phpmailer->From ) === $sender && empty( $phpmailer->Sender ) ) {
			$phpmailer->Sender = $sender;
		}
	}

	/** Notification du formulaire de contact : destinataire de l'assistant, expéditeur noreply, objet, réponse au visiteur. */
	private static function notification(): array {
		return [
			'notification_name' => __( 'Notification', 'tabula' ),
			'email'             => self::recipient(),
			/* translators: {field_id="1"} is a WPForms smart tag (visitor name) */
			'subject'           => __( 'Nouvelle demande de contact : {field_id="1"}', 'tabula' ),
			'sender_name'       => '{site_name}',
			'sender_address'    => self::auto_sender(),
			'replyto'           => '{field_id="2"}',
			/* translators: {all_fields} and {page_url} are WPForms smart tags */
			'message'           => __( '{all_fields}<p>Message envoyé depuis la page : {page_url}</p><p>Pour répondre, utilisez simplement « Répondre » : la réponse part au visiteur.</p>', 'tabula' ),
		];
	}

	/**
	 * Formulaires Tabula déjà créés : destinataire à jour ; expéditeur, objet et anti-spam alignés sur
	 * les réglages conseillés tant qu'ils n'ont pas été changés à la main dans WPForms.
	 */
	public static function sync(): void {
		if ( ! self::active() || ! wpforms()->obj( 'form' ) ) {
			return;
		}
		foreach ( [ self::contact_form_id( false ) => true, self::newsletter_form_id( false ) => false ] as $id => $contact ) {
			if ( ! $id ) {
				continue;
			}
			$data = wpforms()->obj( 'form' )->get( $id, [ 'content_only' => true ] );
			if ( ! is_array( $data ) ) {
				continue;
			}
			$before = wp_json_encode( $data );
			$best   = $contact ? self::notification() : [];
			$list   = (array) ( $data['settings']['notifications'] ?? [] );
			foreach ( $list ?: ( $contact ? [ '1' => [] ] : [] ) as $k => $n ) {
				$n['email'] = self::recipient();
				if ( self::is_auto_sender( (string) ( $n['sender_address'] ?? '' ) ) ) {
					$n['sender_address'] = self::auto_sender();
				}
				if ( $contact ) {
					if ( empty( $n['subject'] ) || self::OLD_SUBJECT === $n['subject'] ) {
						$n['subject'] = $best['subject'];
					}
					if ( empty( $n['replyto'] ) ) {
						$n['replyto'] = $best['replyto'];
					}
					if ( empty( $n['message'] ) || '{all_fields}' === $n['message'] ) {
						$n['message'] = $best['message'];
					}
					$n += $best;
				}
				$data['settings']['notifications'][ $k ] = $n;
			}
			if ( $contact ) {
				$data['settings']['notification_enable'] = '1';
			}
			$data['settings']['antispam_v3'] = '1';
			if ( function_exists( 'akismet_http_post' ) || class_exists( 'Akismet' ) ) {
				$data['settings']['akismet'] = '1';
			}
			if ( wp_json_encode( $data ) !== $before ) {
				wp_update_post( [ 'ID' => $id, 'post_content' => wpforms_encode( $data ) ] );
			}
		}
	}

	public static function active(): bool {
		return function_exists( 'wpforms' );
	}

	/** Adresse qui reçoit les messages (celle saisie dans l'assistant). */
	public static function recipient(): string {
		$email = (string) get_option( self::OPTION_EMAIL, '' );
		return is_email( $email ) ? $email : (string) get_option( 'admin_email' );
	}

	/** Réglages WPForms conseillés : balisage moderne, styles complets, RGPD. */
	public static function configure(): void {
		$settings                         = (array) get_option( 'wpforms_settings', [] );
		$settings['modern-markup']        = '1';
		$settings['modern-markup-is-set'] = true;
		$settings['disable-css']          = '1';
		$settings['gdpr']                 = true;
		update_option( 'wpforms_settings', $settings );
		// Ni assistant de démarrage ni écran de bienvenue WPForms à la première visite de
		// l'administration : Tabula a déjà créé et relié le formulaire. Ces deux options sont
		// les interrupteurs prévus par WPForms pour les installations automatisées.
		update_option( 'wpforms_setup_wizard_disabled', true, false );
		delete_transient( 'wpforms_activation_redirect' );
		update_option( 'wpforms_activation_redirect', true );
	}

	/** Identifiant du formulaire de contact Tabula (créé au besoin). */
	public static function contact_form_id( bool $create = true ): int {
		$id = (int) get_option( self::OPTION_FORM, 0 );
		if ( $id && 'wpforms' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ) {
			return $id;
		}
		if ( ! $create || ! self::active() || ! current_user_can( 'manage_options' ) ) {
			return 0;
		}
		return self::create_contact_form();
	}

	/** Lien vers l'éditeur WPForms du formulaire. */
	public static function edit_url(): string {
		$id = self::contact_form_id( false );
		return $id ? admin_url( 'admin.php?page=wpforms-builder&view=fields&form_id=' . $id ) : admin_url( 'admin.php?page=wpforms-overview' );
	}

	private static function form_data( int $id ): array {
		return [
			'id'       => $id,
			'field_id' => 6,
			'fields'   => [
				'1' => [ 'id' => '1', 'type' => 'name', 'label' => __( 'Nom', 'tabula' ), 'format' => 'simple', 'required' => '1', 'size' => 'large', 'css' => 'wpforms-one-half wpforms-first' ],
				'2' => [ 'id' => '2', 'type' => 'email', 'label' => __( 'E-mail', 'tabula' ), 'required' => '1', 'size' => 'large', 'css' => 'wpforms-one-half' ],
				'3' => [ 'id' => '3', 'type' => 'text', 'label' => __( 'Téléphone (facultatif)', 'tabula' ), 'size' => 'large' ],
				'4' => [ 'id' => '4', 'type' => 'textarea', 'label' => __( 'Votre message', 'tabula' ), 'required' => '1', 'size' => 'medium' ],
				'5' => [
					'id'       => '5',
					'type'     => 'gdpr-checkbox',
					'label'    => __( 'Consentement', 'tabula' ),
					'required' => '1',
					'choices'  => [ '1' => [ 'label' => __( 'J’accepte que mes données soient utilisées pour traiter ma demande.', 'tabula' ), 'value' => '', 'image' => '' ] ],
				],
			],
			'settings' => [
				'form_title'             => __( 'Contact', 'tabula' ),
				'form_desc'              => '',
				'submit_text'            => __( 'Envoyer le message', 'tabula' ),
				'submit_text_processing' => __( 'Envoi en cours…', 'tabula' ),
				'antispam_v3'            => '1',
				'akismet'                => class_exists( 'Akismet' ) ? '1' : '',
				'ajax_submit'            => '1',
				'notification_enable'    => '1',
				'notifications'          => [ '1' => self::notification() ],
				'confirmations'          => [
					'1' => [
						'type'           => 'message',
						'message'        => '<p>' . __( 'Merci, votre message a bien été envoyé. Nous vous répondons rapidement.', 'tabula' ) . '</p>',
						'message_scroll' => '1',
					],
				],
			],
			'meta'     => [ 'template' => 'tabula-contact' ],
		];
	}

	private static function create_contact_form(): int {
		$handler = wpforms()->obj( 'form' );
		if ( ! $handler ) {
			return 0;
		}
		$id = (int) $handler->add( __( 'Contact', 'tabula' ), [ 'post_content' => wpforms_encode( self::form_data( 0 ) ) ] );
		if ( ! $id ) {
			return 0;
		}
		wp_update_post( [ 'ID' => $id, 'post_content' => wpforms_encode( self::form_data( $id ) ) ] );
		update_option( self::OPTION_FORM, $id );
		return $id;
	}

	const OPTION_NEWSLETTER = 'tabula_newsletter_form';

	/** Formulaire d'inscription à la newsletter (e-mail + consentement), créé au besoin. */
	public static function newsletter_form_id( bool $create = true ): int {
		$id = (int) get_option( self::OPTION_NEWSLETTER, 0 );
		if ( $id && 'wpforms' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ) {
			return $id;
		}
		if ( ! $create || ! self::active() || ! current_user_can( 'manage_options' ) ) {
			return 0;
		}
		$handler = wpforms()->obj( 'form' );
		if ( ! $handler ) {
			return 0;
		}
		$data = function ( int $fid ) {
			return [
				'id'       => $fid,
				'field_id' => 3,
				'fields'   => [
					'1' => [ 'id' => '1', 'type' => 'email', 'label' => __( 'Votre e-mail', 'tabula' ), 'label_hide' => '1', 'placeholder' => __( 'Votre adresse e-mail', 'tabula' ), 'required' => '1', 'size' => 'large' ],
					'2' => [
						'id'       => '2',
						'type'     => 'gdpr-checkbox',
						'label'    => __( 'Consentement', 'tabula' ),
						'label_hide' => '1',
						'required' => '1',
						'choices'  => [ '1' => [ 'label' => __( 'J’accepte de recevoir la newsletter (désinscription en un clic).', 'tabula' ), 'value' => '', 'image' => '' ] ],
					],
				],
				'settings' => [
					'form_title'             => __( 'Newsletter', 'tabula' ),
					'form_desc'              => '',
					'form_class'             => 'tb-newsletter-form',
					'submit_text'            => __( 'S’inscrire', 'tabula' ),
					'submit_text_processing' => __( 'Inscription…', 'tabula' ),
					'antispam_v3'            => '1',
					'ajax_submit'            => '1',
					'notification_enable'    => '1',
					'notifications'          => [
						'1' => [
							'notification_name' => __( 'Nouvelle inscription', 'tabula' ),
							'email'             => self::recipient(),
							'subject'           => __( 'Nouvelle inscription à la newsletter de {site_name}', 'tabula' ),
							'sender_name'       => '{site_name}',
							'sender_address'    => self::auto_sender(),
							'message'           => '{all_fields}',
						],
					],
					'confirmations'          => [
						'1' => [ 'type' => 'message', 'message' => '<p>' . __( 'Merci, vous êtes inscrit. À très vite dans votre boîte mail.', 'tabula' ) . '</p>', 'message_scroll' => '0' ],
					],
				],
				'meta'     => [ 'template' => 'tabula-newsletter' ],
			];
		};
		$id = (int) $handler->add( __( 'Newsletter', 'tabula' ), [ 'post_content' => wpforms_encode( $data( 0 ) ) ] );
		if ( ! $id ) {
			return 0;
		}
		wp_update_post( [ 'ID' => $id, 'post_content' => wpforms_encode( $data( $id ) ) ] );
		update_option( self::OPTION_NEWSLETTER, $id );
		return $id;
	}

	/** Change l'adresse de notification du formulaire Tabula. */
	public static function update_recipient( string $email ): void {
		if ( ! is_email( $email ) ) {
			return;
		}
		update_option( self::OPTION_EMAIL, $email );
		self::sync();
	}

	/**
	 * Élément de remplacement quand WPForms n'est pas actif (widget Texte d'Elementor).
	 */
	public static function fallback_element(): array {
		return [
			'id'         => Tabula_Library::new_id(),
			'elType'     => 'widget',
			'widgetType' => 'text-editor',
			'settings'   => [ 'editor' => '<p>' . esc_html__( 'Formulaire de contact : activez l’extension WPForms (gratuite) pour l’afficher ici.', 'tabula' ) . '</p>' ],
			'elements'   => [],
		];
	}
}
