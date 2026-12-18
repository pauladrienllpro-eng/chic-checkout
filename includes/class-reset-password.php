<?php
/**
 * Mot de passe oublié : page Chic à la place du formulaire WooCommerce du thème, sur
 * l'adresse Mon compte → lost-password (celle du lien envoyé par e-mail).
 *
 * États de la page :
 * - request : saisie de l'e-mail pour recevoir un lien ;
 * - sent    : lien envoyé (réponse identique que l'e-mail ait un compte ou non) ;
 * - reset   : lien valide, choix du nouveau mot de passe ;
 * - invalid : lien expiré ou déjà utilisé, nouvel envoi proposé ;
 * - done    : mot de passe changé, client connecté.
 *
 * Le traitement des formulaires est fait ici (champs et nonce propres à Chic) : le
 * gestionnaire WooCommerce (WC_Form_Handler) ne les reconnaît pas et n'intervient pas.
 * Les points d'extension standard restent appelés (validate_password_reset,
 * password_reset, woocommerce_customer_reset_password…).
 *
 * @package ChicCheckout
 */

namespace ChicCheckout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Reset_Password {

	const NONCE_REQUEST = 'chic_lost_password';
	const NONCE_RESET   = 'chic_reset_password';

	private static ?Reset_Password $instance = null;

	private string $state = 'request';

	private ?\WP_User $user = null;

	/** Message d'erreur du formulaire envoyé (vide si aucun). */
	private string $error = '';

	public function __construct() {
		self::$instance = $this;
		add_action( 'template_redirect', array( $this, 'handle' ), 5 );
		add_filter( 'template_include', array( $this, 'maybe_override_template' ), 99 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		// Lien de l'e-mail WordPress standard (wp-login.php?action=rp) : même page Chic.
		add_action( 'login_form_rp', array( $this, 'redirect_core_link' ) );
		add_action( 'login_form_resetpass', array( $this, 'redirect_core_link' ) );
	}

	public static function instance(): ?Reset_Password {
		return self::$instance;
	}

	public static function should_render(): bool {
		return (bool) apply_filters( 'chic_checkout_render_app', true, 'reset_password' );
	}

	private static function is_page(): bool {
		return function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'lost-password' ) && self::should_render();
	}

	public static function page_url( array $args = array() ): string {
		return add_query_arg( $args, wc_get_endpoint_url( 'lost-password', '', wc_get_page_permalink( 'myaccount' ) ) );
	}

	public function state(): string {
		return $this->state;
	}

	public function error(): string {
		return $this->error;
	}

	public function user(): ?\WP_User {
		return $this->user;
	}

	public function redirect_core_link(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- jeton du lien e-mail, vérifié sur la page.
		if ( ! self::should_render() || ! function_exists( 'wc_get_page_id' ) || wc_get_page_id( 'myaccount' ) <= 0 ) {
			return;
		}
		if ( empty( $_GET['key'] ) || empty( $_GET['login'] ) || ! is_string( $_GET['key'] ) || ! is_string( $_GET['login'] ) ) {
			return;
		}
		wp_safe_redirect(
			self::page_url(
				array(
					'key'   => rawurlencode( wp_unslash( $_GET['key'] ) ),
					'login' => rawurlencode( wp_unslash( $_GET['login'] ) ),
				)
			)
		);
		exit;
		// phpcs:enable
	}

	/**
	 * Avant WooCommerce (priorité 5) : lien de l'e-mail, envois de formulaires, état.
	 */
	public function handle(): void {
		if ( ! self::is_page() ) {
			return;
		}

		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();

		// phpcs:disable WordPress.Security.NonceVerification -- jeton du lien e-mail (GET) ; formulaires vérifiés dans leur traitement.

		// 1. Lien de l'e-mail : le jeton passe dans un cookie puis disparaît de l'adresse
		// (historique, en-tête Referer, outils d'analyse), comme le fait WooCommerce.
		if ( isset( $_GET['key'] ) && is_string( $_GET['key'] ) && ( isset( $_GET['login'] ) || isset( $_GET['id'] ) ) ) {
			$login = '';
			if ( isset( $_GET['login'] ) && is_string( $_GET['login'] ) ) {
				$login = sanitize_user( wp_unslash( $_GET['login'] ) );
			}
			if ( '' === $login && isset( $_GET['id'] ) ) {
				$by_id = get_user_by( 'id', absint( $_GET['id'] ) );
				$login = $by_id ? $by_id->user_login : '';
			}
			self::set_cookie( $login . ':' . sanitize_text_field( wp_unslash( $_GET['key'] ) ) );
			wp_safe_redirect( self::page_url( array( 'show-reset-form' => 'true' ) ) );
			exit;
		}

		// 2. Demande d'un lien.
		if ( isset( $_POST['chic_lost_password_email'] ) ) {
			$this->process_request();
		}

		// 3. Nouveau mot de passe.
		if ( isset( $_POST['chic_new_password'] ) ) {
			$this->process_reset();
		}

		if ( isset( $_GET['reset-link-sent'] ) ) {
			$this->state = 'sent';
		} elseif ( isset( $_GET['password-changed'] ) && is_user_logged_in() ) {
			$this->state = 'done';
		} elseif ( isset( $_GET['show-reset-form'] ) || isset( $_POST['chic_new_password'] ) ) {
			$this->user  = self::user_from_cookie();
			$this->state = $this->user ? 'reset' : 'invalid';
		}
		// phpcs:enable
	}

	private function process_request(): void {
		$nonce = isset( $_POST['_chic_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_chic_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE_REQUEST ) ) {
			$this->error = __( 'The page has expired. Please try again.', 'chic-checkout' );
			return;
		}

		$limited = Rate_Limiter::hit( 'lost_password' );
		if ( is_wp_error( $limited ) ) {
			$this->error = $limited->get_error_message();
			return;
		}

		$email = isset( $_POST['chic_lost_password_email'] ) ? sanitize_email( wp_unslash( $_POST['chic_lost_password_email'] ) ) : '';
		if ( ! is_email( $email ) ) {
			$this->error = __( 'Invalid email address.', 'chic-checkout' );
			return;
		}

		$user = get_user_by( 'email', $email );
		if ( $user ) {
			Auth_Api::send_reset_link( $user );
		}

		wp_safe_redirect( self::page_url( array( 'reset-link-sent' => 'true' ) ) );
		exit;
	}

	private function process_reset(): void {
		$nonce = isset( $_POST['_chic_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_chic_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE_RESET ) ) {
			$this->error = __( 'The page has expired. Please try again.', 'chic-checkout' );
			return;
		}

		$user = self::user_from_cookie();
		if ( ! $user ) {
			return; // État « invalid » affiché par handle().
		}

		// Mot de passe pris tel quel (espaces et caractères spéciaux compris), comme WordPress.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$password = isset( $_POST['chic_new_password'] ) ? (string) wp_unslash( $_POST['chic_new_password'] ) : '';

		$password_error = Password_Policy::validate( $password );
		if ( '' !== $password_error ) {
			$this->error = $password_error;
			return;
		}

		$errors = new \WP_Error();
		do_action( 'validate_password_reset', $errors, $user );
		if ( $errors->has_errors() ) {
			$this->error = $errors->get_error_message();
			return;
		}

		if ( class_exists( '\WC_Shortcode_My_Account' ) ) {
			\WC_Shortcode_My_Account::reset_password( $user, $password );
		} else {
			reset_password( $user, $password );
		}
		self::set_cookie( '' );

		// Le lien de l'e-mail prouve que c'est bien le titulaire du compte : connexion
		// directe, le client reprend ses achats sans ressaisir son mot de passe.
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true, is_ssl() );

		wp_safe_redirect( self::page_url( array( 'password-changed' => 'true' ) ) );
		exit;
	}

	private static function cookie_name(): string {
		return 'wp-resetpass-' . COOKIEHASH;
	}

	/** Cookie du jeton ; valeur vide = suppression. Même nom que WooCommerce. */
	private static function set_cookie( string $value ): void {
		$path = (string) wp_parse_url( self::page_url(), PHP_URL_PATH );
		if ( '' === $value ) {
			setcookie( self::cookie_name(), ' ', time() - YEAR_IN_SECONDS, $path, COOKIE_DOMAIN, is_ssl(), true );
			unset( $_COOKIE[ self::cookie_name() ] );
			return;
		}
		setcookie( self::cookie_name(), $value, 0, $path, COOKIE_DOMAIN, is_ssl(), true );
	}

	private static function user_from_cookie(): ?\WP_User {
		$raw = isset( $_COOKIE[ self::cookie_name() ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::cookie_name() ] ) ) : '';
		if ( '' === $raw || false === strpos( $raw, ':' ) ) {
			return null;
		}
		list( $login, $key ) = explode( ':', $raw, 2 );
		$user = check_password_reset_key( $key, $login );
		return $user instanceof \WP_User ? $user : null;
	}

	public function maybe_override_template( string $template ): string {
		if ( ! self::is_page() ) {
			return $template;
		}
		$custom = CHIC_CHECKOUT_DIR . 'templates/reset-password-app.php';
		return file_exists( $custom ) ? $custom : $template;
	}

	public function enqueue(): void {
		if ( ! self::is_page() ) {
			return;
		}
		Thankyou_Assets::enqueue_styles();
	}
}
