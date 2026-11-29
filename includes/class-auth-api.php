<?php

/**
 * API REST du checkout pour la connexion : login, création de compte, mot de passe oublié et déconnexion
 * (plus, en version Pro, la détection d'un compte existant). Accessible aux visiteurs anonymes (nécessaire pour un
 * checkout invité) : le permission_callback exige le nonce REST standard, pas d'être
 * déjà connecté.
 *
 * @package ChicCheckout
 */
namespace ChicCheckout;

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
class Auth_Api {
    const NAMESPACE_ = 'chic-checkout/v1';

    public function __construct() {
        add_action( 'rest_api_init', array($this, 'register_routes') );
    }

    public function register_routes() : void {
        register_rest_route( self::NAMESPACE_, '/login', array(
            'methods'             => 'POST',
            'callback'            => array($this, 'login'),
            'permission_callback' => array(self::class, 'verify_nonce'),
            'args'                => array(
                'email'    => array(
                    'required' => true,
                ),
                'password' => array(
                    'required' => true,
                ),
            ),
        ) );
        register_rest_route( self::NAMESPACE_, '/register', array(
            'methods'             => 'POST',
            'callback'            => array($this, 'register'),
            'permission_callback' => array(self::class, 'verify_nonce'),
            'args'                => array(
                'email'    => array(
                    'required' => true,
                ),
                'password' => array(
                    'required' => true,
                ),
            ),
        ) );
        register_rest_route( self::NAMESPACE_, '/lost-password', array(
            'methods'             => 'POST',
            'callback'            => array($this, 'lost_password'),
            'permission_callback' => array(self::class, 'verify_nonce'),
            'args'                => array(
                'email' => array(
                    'required' => true,
                ),
            ),
        ) );
        register_rest_route( self::NAMESPACE_, '/logout', array(
            'methods'             => 'POST',
            'callback'            => array($this, 'logout'),
            'permission_callback' => array(self::class, 'verify_nonce'),
        ) );
    }

    /**
     * permission_callback des routes du checkout : nonce REST obligatoire. Les routes
     * restent ouvertes aux visiteurs anonymes (connexion, création de compte, commande
     * invité) : le nonce prouve que la requête vient de nos pages, pas d'un autre site.
     */
    public static function verify_nonce( \WP_REST_Request $request ) {
        $nonce = $request->get_header( 'X-WP-Nonce' );
        if ( !$nonce || !wp_verify_nonce( $nonce, 'wp_rest' ) ) {
            return new \WP_Error('chic_invalid_nonce', __( 'Nonce invalide.', 'chic-checkout' ), array(
                'status' => 403,
            ));
        }
        return true;
    }

    /**
     * Création de compte autorisée par le marchand (WooCommerce → Réglages → Comptes et
     * confidentialité → « Autoriser les clients à créer un compte pendant la validation de
     * commande »). Vérifiée côté serveur : masquer le bouton ne suffit pas.
     */
    public static function registration_enabled() : bool {
        return 'yes' === get_option( 'woocommerce_enable_signup_and_login_from_checkout' );
    }

    public function login( \WP_REST_Request $request ) {
        $limited = Rate_Limiter::hit( 'login' );
        if ( is_wp_error( $limited ) ) {
            return $limited;
        }
        $email = sanitize_email( (string) $request->get_param( 'email' ) );
        $password = (string) $request->get_param( 'password' );
        $user = wp_signon( array(
            'user_login'    => $email,
            'user_password' => $password,
            'remember'      => true,
        ), is_ssl() );
        if ( is_wp_error( $user ) ) {
            return new \WP_REST_Response(array(
                'success' => false,
                'message' => __( 'Email ou mot de passe incorrect.', 'chic-checkout' ),
            ), 401);
        }
        // Le frontend recharge la page après un succès (voir LoginStep.tsx) : le nonce
        // initial de cette requête n'a pas besoin d'être renouvelé ici — un nonce généré
        // dans cette même requête PHP ne serait de toute façon pas valide pour la suivante
        // (le token de session ne reflète le nouveau cookie qu'après un vrai aller-retour HTTP).
        return new \WP_REST_Response(array(
            'success' => true,
        ), 200);
    }

    public function register( \WP_REST_Request $request ) {
        if ( !self::registration_enabled() ) {
            return new \WP_REST_Response(array(
                'success' => false,
                'message' => __( 'La création de compte n’est pas disponible sur cette boutique.', 'chic-checkout' ),
            ), 403);
        }
        $limited = Rate_Limiter::hit( 'register' );
        if ( is_wp_error( $limited ) ) {
            return $limited;
        }
        $email = sanitize_email( (string) $request->get_param( 'email' ) );
        $password = (string) $request->get_param( 'password' );
        if ( !is_email( $email ) ) {
            return new \WP_REST_Response(array(
                'success' => false,
                'message' => __( 'Adresse email invalide.', 'chic-checkout' ),
            ), 400);
        }
        $password_error = Password_Policy::validate( $password );
        if ( '' !== $password_error ) {
            return new \WP_REST_Response(array(
                'success' => false,
                'message' => $password_error,
            ), 400);
        }
        if ( email_exists( $email ) ) {
            return new \WP_REST_Response(array(
                'success' => false,
                'message' => __( 'Impossible de créer un compte avec cet email. Si vous avez déjà un compte, connectez-vous.', 'chic-checkout' ),
            ), 409);
        }
        // Username vide : WooCommerce le génère automatiquement à partir de l'email
        // (cohérent avec le réglage 'woocommerce_registration_generate_username' du site).
        $user_id = wc_create_new_customer( $email, '', $password );
        if ( is_wp_error( $user_id ) ) {
            return new \WP_REST_Response(array(
                'success' => false,
                'message' => $user_id->get_error_message(),
            ), 400);
        }
        wp_set_current_user( $user_id );
        wp_set_auth_cookie( $user_id, true, is_ssl() );
        // 'active' aujourd'hui : WordPress/WooCommerce ne demandent pas de vérification
        // email par défaut. Le champ existe pour accueillir ce cas si un jour un plugin
        // l'exige, sans avoir à changer le contrat de l'API à ce moment-là.
        return new \WP_REST_Response(array(
            'success' => true,
            'status'  => 'active',
        ), 200);
    }

    /**
     * Mot de passe oublié, sans quitter le checkout : envoie le lien de réinitialisation
     * par e-mail. Réponse identique que l'e-mail ait un compte ou non, pour ne pas
     * révéler les clients de la boutique (la version gratuite ne le révèle nulle part).
     *
     * E-mail WooCommerce « Réinitialiser le mot de passe » quand il est actif (lien vers
     * la page Mon compte, au style de la boutique), sinon e-mail standard de WordPress.
     */
    public function lost_password( \WP_REST_Request $request ) {
        $limited = Rate_Limiter::hit( 'lost_password' );
        if ( is_wp_error( $limited ) ) {
            return $limited;
        }
        $email = sanitize_email( (string) $request->get_param( 'email' ) );
        if ( !is_email( $email ) ) {
            return new \WP_REST_Response(array(
                'success' => false,
                'message' => __( 'Adresse email invalide.', 'chic-checkout' ),
            ), 400);
        }
        $user = get_user_by( 'email', $email );
        if ( $user ) {
            self::send_reset_link( $user );
        }
        return new \WP_REST_Response(array(
            'success' => true,
        ), 200);
    }

    /** Aussi utilisée par la page Chic « Mot de passe oublié » (Reset_Password). */
    public static function send_reset_link( \WP_User $user ) : void {
        $mailer = ( function_exists( 'WC' ) ? WC()->mailer() : null );
        $wc_emails = ( $mailer ? $mailer->get_emails() : array() );
        $wc_reset = $wc_emails['WC_Email_Customer_Reset_Password'] ?? null;
        $use_wc_mail = $wc_reset && $wc_reset->is_enabled();
        if ( !$use_wc_mail ) {
            // Contrôles (lostpassword_post, allow_password_reset) et envoi par WordPress.
            retrieve_password( $user->user_login );
            return;
        }
        // Mêmes étapes que le formulaire « Mot de passe perdu » de Mon compte
        // (WC_Shortcode_My_Account::retrieve_password), sans passer par $_POST ni les notices.
        $errors = new \WP_Error();
        do_action( 'lostpassword_post', $errors, $user );
        if ( $errors->has_errors() ) {
            return;
        }
        do_action( 'retrieve_password', $user->user_login );
        $allow = apply_filters( 'allow_password_reset', true, $user->ID );
        if ( !$allow || is_wp_error( $allow ) ) {
            return;
        }
        $key = get_password_reset_key( $user );
        if ( is_wp_error( $key ) ) {
            return;
        }
        do_action( 'woocommerce_reset_password_notification', $user->user_login, $key );
    }

    public function logout( \WP_REST_Request $request ) {
        wp_logout();
        return new \WP_REST_Response(array(
            'success' => true,
        ), 200);
    }

}
