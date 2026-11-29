<?php

/**
 * Demande d'avis sur WordPress.org. Le bandeau s'affiche seulement sur les écrans de
 * Chic-checkout, après 14 jours d'utilisation ET 10 commandes payées passées par le
 * checkout de l'extension (Store API) depuis ce début. Site mis à jour qui utilisait déjà
 * l'extension : demande dès la mise à jour, sur toutes ses commandes. Tous les administrateurs voient la
 * même demande, sans filtre sur leur avis : « Laisser un avis » mène au formulaire de
 * WordPress.org, et le lien « Un souci ? » vers le support est proposé à côté, à tout le monde.
 *
 * Choix : « Plus tard » une seule fois (30 jours), puis « Ne plus demander ». Rien ne quitte
 * le site : la date de début, l'état et le nombre de commandes restent dans une option.
 *
 * @package ChicCheckout
 */
namespace ChicCheckout;

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
final class Review_Request {
    /** { started: timestamp, orders_from?: timestamp (0 = tout l'historique), snoozed_until: timestamp, snoozes: int, closed: '', 'rated' ou 'never' }. */
    const OPTION = 'chic_checkout_review_request';

    const MIN_DAYS = 14;

    const MIN_ORDERS = 10;

    const SNOOZE_DAYS = 30;

    const TRANSIENT_KEY = 'chic_checkout_review_orders';

    const ACTION_ARG = 'chic-review';

    const REVIEW_URL = 'https://wordpress.org/support/plugin/chic-checkout/reviews/#new-post';

    public function __construct() {
        add_action( 'admin_init', array($this, 'start') );
        add_action( 'admin_init', array($this, 'handle_action') );
        add_action( 'admin_notices', array($this, 'render_notice') );
    }

    private static function state() : array {
        $state = get_option( self::OPTION );
        return ( is_array( $state ) ? $state : array() );
    }

    private static function save( array $state ) : void {
        update_option( self::OPTION, $state, false );
    }

    /** Installation (ou réactivation) : le décompte des 14 jours part d'aujourd'hui. */
    public static function on_activate() : void {
        if ( empty( self::state()['started'] ) ) {
            self::save( array(
                'started' => time(),
            ) );
        }
    }

    /**
     * Mise à jour d'un site qui utilisait déjà l'extension (aucune activation, donc aucun
     * début enregistré) : il a déjà ses jours d'utilisation, la demande peut venir tout de
     * suite, en comptant toutes ses commandes passées par le checkout de l'extension.
     */
    public function start() : void {
        if ( empty( self::state()['started'] ) ) {
            self::save( array(
                'started'     => time() - self::MIN_DAYS * DAY_IN_SECONDS,
                'orders_from' => 0,
            ) );
        }
    }

    /** Début du compte des commandes : le début du décompte, ou tout l'historique (mise à jour). */
    private static function orders_from( array $state ) : int {
        return (int) ($state['orders_from'] ?? $state['started']);
    }

    /**
     * Commandes payées passées par le checkout de l'extension (Store API) depuis `$since`
     * (0 = tout l'historique), recalculé au plus une fois par jour. S'arrête à MIN_ORDERS : c'est le seul seuil utile.
     */
    public static function orders_since( int $since ) : int {
        $cached = get_transient( self::TRANSIENT_KEY );
        if ( false !== $cached ) {
            return (int) $cached;
        }
        $ids = wc_get_orders( array(
            'status'      => array_map( static fn( $status ) => 'wc-' . $status, wc_get_is_paid_statuses() ),
            'created_via' => 'store-api',
            'date_paid'   => '>' . $since,
            'type'        => 'shop_order',
            'limit'       => 100,
            'return'      => 'ids',
        ) );
        $count = ( is_array( $ids ) ? count( $ids ) : 0 );
        set_transient( self::TRANSIENT_KEY, $count, DAY_IN_SECONDS );
        return $count;
    }

    /** Le bandeau est-il dû maintenant ? (hors écran et droits, vérifiés à l'affichage). */
    public static function is_due( ?int $now = null ) : bool {
        $now = $now ?? time();
        $state = self::state();
        if ( !empty( $state['closed'] ) || empty( $state['started'] ) ) {
            return false;
        }
        if ( $now - (int) $state['started'] < self::MIN_DAYS * DAY_IN_SECONDS ) {
            return false;
        }
        if ( (int) ($state['snoozed_until'] ?? 0) > $now ) {
            return false;
        }
        return self::orders_since( self::orders_from( $state ) ) >= self::MIN_ORDERS;
    }

    private static function is_plugin_screen() : bool {
        $screen = ( function_exists( 'get_current_screen' ) ? get_current_screen() : null );
        return $screen && false !== strpos( (string) $screen->id, 'chic-checkout' );
    }

    private static function action_url( string $action ) : string {
        return wp_nonce_url( add_query_arg( self::ACTION_ARG, $action ), self::ACTION_ARG );
    }

    /** Support : forum WordPress.org (gratuit), onglet Support de l'extension (Pro). */
    private static function support_url() : string {
        return Edition::FORUM_URL;
    }

    public function render_notice() : void {
        if ( !current_user_can( 'manage_woocommerce' ) || !self::is_plugin_screen() ) {
            return;
        }
        /**
         * Permet de ne jamais afficher la demande d'avis (agences, sites clients).
         *
         * @param bool $show Afficher la demande quand elle est due.
         */
        if ( !apply_filters( 'chic_checkout_show_review_request', true ) || !self::is_due() ) {
            return;
        }
        $state = self::state();
        $orders = self::orders_since( self::orders_from( $state ) );
        $snoozed = (int) ($state['snoozes'] ?? 0) > 0;
        /* translators: %s: nombre de commandes passées par le checkout de l'extension. */
        $template = _n(
            'Votre boutique a déjà reçu %s commande avec Chic-checkout. Un avis sur WordPress.org nous aide beaucoup à faire connaître l’extension.',
            'Votre boutique a déjà reçu %s commandes avec Chic-checkout. Un avis sur WordPress.org nous aide beaucoup à faire connaître l’extension.',
            $orders,
            'chic-checkout'
        );
        ?>
		<div class="notice notice-info chic-review-request">
			<p>
				<strong><?php 
        esc_html_e( 'Chic-checkout vous rend service ?', 'chic-checkout' );
        ?></strong>
				<?php 
        echo esc_html( sprintf( $template, ( $orders >= 100 ? '100+' : number_format_i18n( $orders ) ) ) );
        ?>
			</p>
			<p>
				<a class="button button-primary" href="<?php 
        echo esc_url( self::action_url( 'rate' ) );
        ?>" target="_blank" rel="noopener noreferrer" onclick="var n=this.closest('.chic-review-request');setTimeout(function(){n.remove();},0);"><?php 
        esc_html_e( 'Laisser un avis', 'chic-checkout' );
        ?><span class="screen-reader-text"> <?php 
        esc_html_e( '(nouvel onglet)', 'chic-checkout' );
        ?></span></a>
				<?php 
        if ( $snoozed ) {
            ?>
					<a class="button" href="<?php 
            echo esc_url( self::action_url( 'never' ) );
            ?>"><?php 
            esc_html_e( 'Ne plus demander', 'chic-checkout' );
            ?></a>
				<?php 
        } else {
            ?>
					<a class="button" href="<?php 
            echo esc_url( self::action_url( 'later' ) );
            ?>"><?php 
            esc_html_e( 'Plus tard', 'chic-checkout' );
            ?></a>
				<?php 
        }
        ?>
				<a class="button-link" href="<?php 
        echo esc_url( self::action_url( 'done' ) );
        ?>" style="margin-left:8px;"><?php 
        esc_html_e( 'Je l’ai déjà fait', 'chic-checkout' );
        ?></a>
				<span style="margin:0 8px;color:#c3c4c7;" aria-hidden="true">|</span>
				<a href="<?php 
        echo esc_url( self::support_url() );
        ?>"><?php 
        esc_html_e( 'Un souci ? Dites-le-nous', 'chic-checkout' );
        ?></a>
			</p>
		</div>
		<?php 
    }

    /** Lien externe autorisé pour wp_safe_redirect() : le formulaire d'avis de WordPress.org. */
    public static function allow_wporg( array $hosts ) : array {
        $hosts[] = 'wordpress.org';
        return $hosts;
    }

    public function handle_action() : void {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- vérifié juste en dessous.
        if ( !isset( $_GET[self::ACTION_ARG] ) || !current_user_can( 'manage_woocommerce' ) ) {
            return;
        }
        check_admin_referer( self::ACTION_ARG );
        $action = sanitize_key( wp_unslash( $_GET[self::ACTION_ARG] ) );
        $state = self::state();
        switch ( $action ) {
            case 'rate':
                $state['closed'] = 'rated';
                self::save( $state );
                add_filter( 'allowed_redirect_hosts', array(__CLASS__, 'allow_wporg') );
                wp_safe_redirect( self::REVIEW_URL );
                exit;
            case 'done':
                $state['closed'] = 'rated';
                break;
            case 'never':
                $state['closed'] = 'never';
                break;
            case 'later':
                $state['snoozed_until'] = time() + self::SNOOZE_DAYS * DAY_IN_SECONDS;
                $state['snoozes'] = (int) ($state['snoozes'] ?? 0) + 1;
                break;
            default:
                return;
        }
        self::save( $state );
        wp_safe_redirect( remove_query_arg( array(self::ACTION_ARG, '_wpnonce') ) );
        exit;
    }

}
