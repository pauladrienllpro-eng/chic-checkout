<?php

/**
 * Onglet « Statistiques » des réglages et état de la collecte.
 *
 * Deux interrupteurs, désactivés par défaut :
 *  - « Mes statistiques » (enabled) : compteurs calculés et gardés sur le site, pour
 *    l'écran Performances. Rien n'est envoyé.
 *  - « Partage » (share, exige enabled) : envoi quotidien à Chic Insights, consentement
 *    distinct et facultatif, qui débloque la comparaison avec les autres boutiques.
 * Un site activé en 1.1.0 (un seul interrupteur, qui valait partage) garde le partage.
 *
 * Niveaux de mesure (partage uniquement pour le niveau 2) :
 *  - niveau 1 (serveur) : actif dès que le marchand a donné son accord ;
 *  - niveau 2 (navigateur) : seulement si la WP Consent API donne le consentement
 *    « statistics-anonymous » (ou « statistics ») du visiteur.
 *
 * Désactiver = arrêt immédiat de la collecte, purge locale et demande de suppression
 * signée à l'API (DELETE). Toujours possible, même licence expirée (lien dédié).
 *
 * @package ChicCheckout
 */
namespace ChicCheckout;

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
final class Stats_Settings {
    const OPTION_KEY = 'chic_checkout_stats';

    const PENDING_DELETE_OPTION = 'chic_checkout_stats_pending_delete';

    const TAB = 'stats';

    const DISABLE_ACTION = 'chic_stats_disable';

    const SEND_NOW_ACTION = 'chic_stats_send_now';

    const TERMS_URL = 'https://pauladrien.fr/chic-checkout/cgv/';

    public function __construct() {
        add_action( 'admin_init', array($this, 'register') );
        add_action(
            'update_option_' . self::OPTION_KEY,
            array($this, 'on_update'),
            10,
            2
        );
        add_action(
            'add_option_' . self::OPTION_KEY,
            array($this, 'on_add'),
            10,
            2
        );
        add_action( 'admin_post_' . self::DISABLE_ACTION, array($this, 'handle_disable_link') );
        add_action( 'admin_post_' . self::SEND_NOW_ACTION, array($this, 'handle_send_now') );
    }

    /** @return array{enabled:bool,share:bool,category:string} */
    public static function get() : array {
        $stored = get_option( self::OPTION_KEY, array() );
        $stored = ( is_array( $stored ) ? $stored : array() );
        $enabled = !empty( $stored['enabled'] );
        return array(
            'enabled'  => $enabled,
            'share'    => $enabled && (( array_key_exists( 'share', $stored ) ? !empty( $stored['share'] ) : true )),
            'category' => ( in_array( $stored['category'] ?? '', Stats_Contract::CATEGORIES, true ) ? $stored['category'] : '' ),
        );
    }

    /** Collecte locale active (écran Performances). */
    public static function is_enabled() : bool {
        return self::get()['enabled'];
    }

    /** Partage avec Chic Insights consenti (envoi quotidien, comparaison). */
    public static function is_sharing() : bool {
        return self::get()['share'];
    }

    /**
     * Le niveau 2 peut-il être actif sur ce site ? (le consentement de chaque visiteur
     * reste vérifié dans le navigateur, voir src/lib/stats.ts)
     */
    public static function browser_possible() : bool {
        $settings = self::get();
        // Les mesures navigateur ne servent qu'au partage (aucun indicateur local ne les utilise).
        // Sans WP Consent API, le choix du visiteur est inconnu : aucune mesure navigateur.
        return $settings['share'] && function_exists( 'wp_has_consent' );
    }

    /** Configuration transmise au front (window.chicCheckout.stats). */
    public static function front_config() : array {
        $settings = self::get();
        return array(
            'enabled' => $settings['enabled'],
            'browser' => self::browser_possible(),
            'url'     => esc_url_raw( rest_url( Stats_Rest::NAMESPACE . Stats_Rest::ROUTE ) ),
        );
    }

    public function register() : void {
        register_setting( Settings::PAGE_SLUG, self::OPTION_KEY, array($this, 'sanitize') );
        $page = Settings::PAGE_SLUG . '_' . self::TAB;
        add_settings_section(
            'chic_tab_' . self::TAB,
            '',
            '__return_false',
            $page
        );
        add_settings_field(
            'stats_enabled',
            __( 'My statistics', 'chic-checkout' ),
            array($this, 'render_enabled_field'),
            $page,
            'chic_tab_' . self::TAB
        );
        add_settings_field(
            'stats_share',
            __( 'Sharing', 'chic-checkout' ),
            array($this, 'render_share_field'),
            $page,
            'chic_tab_' . self::TAB
        );
        add_settings_field(
            'stats_status',
            __( 'Sending status', 'chic-checkout' ),
            array($this, 'render_status_field'),
            $page,
            'chic_tab_' . self::TAB
        );
        add_settings_field(
            'stats_browser',
            __( 'Browser measurements', 'chic-checkout' ),
            array($this, 'render_browser_field'),
            $page,
            'chic_tab_' . self::TAB
        );
        add_settings_field(
            'stats_category',
            __( 'Store category', 'chic-checkout' ),
            array($this, 'render_category_field'),
            $page,
            'chic_tab_' . self::TAB
        );
    }

    /** @param mixed $value */
    public function sanitize( $value ) : array {
        $value = ( is_array( $value ) ? $value : array() );
        $enabled = !empty( $value['enabled'] );
        return array(
            'enabled'  => $enabled,
            'share'    => $enabled && !empty( $value['share'] ),
            'category' => ( in_array( $value['category'] ?? '', Stats_Contract::CATEGORIES, true ) ? $value['category'] : '' ),
        );
    }

    /**
     * Valeur effective (même règle que get()) d'une valeur brute d'option.
     *
     * @param mixed $value
     * @return array{enabled:bool,share:bool}
     */
    private static function flags( $value ) : array {
        $value = ( is_array( $value ) ? $value : array() );
        $enabled = !empty( $value['enabled'] );
        return array(
            'enabled' => $enabled,
            'share'   => $enabled && (( array_key_exists( 'share', $value ) ? !empty( $value['share'] ) : true )),
        );
    }

    /** @param mixed $old @param mixed $new */
    public function on_update( $old, $new ) : void {
        $was = self::flags( $old );
        $now = self::flags( $new );
        if ( $now['enabled'] && !$was['enabled'] ) {
            self::activate();
        }
        if ( $now['share'] && !$was['share'] ) {
            self::start_sharing();
        }
        if ( $was['share'] && !$now['share'] ) {
            self::stop_sharing();
        }
        if ( $was['enabled'] && !$now['enabled'] ) {
            self::disable();
        }
        if ( $now['enabled'] ) {
            Stats_Onboarding::mark_done();
        }
    }

    /** @param string $option @param mixed $value */
    public function on_add( $option, $value ) : void {
        $this->on_update( array(), $value );
    }

    /** Mes statistiques : tables locales et tâche quotidienne (purge, et envoi si partage). */
    public static function activate() : void {
        Stats_Store::maybe_install();
        Stats_Sender::schedule();
    }

    public static function start_sharing() : void {
        Stats_Client::identity();
        Stats_Sender::schedule();
    }

    /**
     * Retrait du consentement au partage : demande de suppression signée de tout ce qui a
     * été envoyé (rejouée chaque jour en cas d'échec réseau). Les statistiques locales
     * restent disponibles.
     */
    public static function stop_sharing() : void {
        delete_option( Stats_Sender::STATE_OPTION );
        Stats_Performance::clear_benchmark();
        if ( !Stats_Client::has_identity() ) {
            return;
        }
        update_option( self::PENDING_DELETE_OPTION, 1, false );
        self::send_pending_delete();
    }

    /** Statistiques désactivées : collecte coupée et compteurs locaux supprimés. */
    public static function disable() : void {
        Stats_Store::delete_all();
    }

    /** Ancien nom (1.1.0) : désactivation complète. */
    public static function withdraw() : void {
        self::stop_sharing();
        self::disable();
    }

    /** Rejoue une suppression en attente ; true si elle est confirmée par l'API. */
    public static function send_pending_delete() : bool {
        if ( !get_option( self::PENDING_DELETE_OPTION ) || !Stats_Client::has_identity() ) {
            delete_option( self::PENDING_DELETE_OPTION );
            return true;
        }
        $response = Stats_Client::request( 'DELETE', Stats_Client::endpoints()['site'] );
        // 401 site inconnu : rien n'a jamais été enregistré côté serveur.
        if ( in_array( $response['status'], array(200, 401, 410), true ) ) {
            Stats_Client::forget_identity();
            delete_option( self::PENDING_DELETE_OPTION );
            return true;
        }
        return false;
    }

    /** Lien « Désactiver les statistiques » (utilisable même quand le formulaire est verrouillé). */
    public function handle_disable_link() : void {
        if ( !current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'Action not allowed.', 'chic-checkout' ) );
        }
        check_admin_referer( self::DISABLE_ACTION );
        $settings = self::get();
        $settings['enabled'] = false;
        update_option( self::OPTION_KEY, $settings );
        wp_safe_redirect( admin_url( 'admin.php?page=' . Settings::PAGE_SLUG ) );
        exit;
    }

    /** Bouton « Envoyer maintenant » : même envoi que le cron de la nuit (journées terminées uniquement). */
    public function handle_send_now() : void {
        if ( !current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'Action not allowed.', 'chic-checkout' ) );
        }
        check_admin_referer( self::SEND_NOW_ACTION );
        Stats_Sender::run();
        wp_safe_redirect( admin_url( 'admin.php?page=' . Settings::PAGE_SLUG . '&chic-tab=' . self::TAB ) );
        exit;
    }

    /** Explication d'un code d'erreur d'envoi (Stats_Sender::send_day). */
    private static function error_message( string $code ) : string {
        if ( 'invalid_site' === $code ) {
            return __( 'Store country or currency not supported: check WooCommerce → Settings → General.', 'chic-checkout' );
        }
        if ( 'http_0' === $code ) {
            return __( 'Statistics server unreachable from this site (firewall, network or host). Will retry at the next send.', 'chic-checkout' );
        }
        if ( 'timestamp_out_of_window' === $code ) {
            return __( 'The server clock is off: ask your host to synchronize it. Will retry at the next send.', 'chic-checkout' );
        }
        if ( in_array( $code, array('rate_limited', 'registration_limit'), true ) ) {
            return __( 'Too many sends in 24 hours: will retry tomorrow.', 'chic-checkout' );
        }
        if ( in_array( $code, array(
            'invalid_json',
            'invalid_payload',
            'date_out_of_window',
            'invalid_days',
            'payload_too_large'
        ), true ) ) {
            return __( 'Day rejected by the statistics server. Contact support and mention this code.', 'chic-checkout' );
        }
        if ( str_starts_with( $code, 'http_5' ) ) {
            return __( 'Statistics server temporarily unavailable. Will retry at the next send.', 'chic-checkout' );
        }
        return __( 'Send rejected. Will retry at the next send.', 'chic-checkout' );
    }

    public function render_status_field() : void {
        $settings = self::get();
        if ( !$settings['share'] ) {
            echo '<p class="description" style="margin-top:0;">' . esc_html__( 'Sharing disabled: nothing is sent, your statistics stay on this site.', 'chic-checkout' ) . '</p>';
            return;
        }
        $status = Stats_Sender::status();
        $format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
        $day = static fn( string $ymd ) => wp_date( (string) get_option( 'date_format' ), (int) strtotime( $ymd . ' 12:00:00' ) );
        $rows = array();
        if ( $status['last_sent_day'] ) {
            /* translators: 1: day of the statistics, 2: date and time of the send */
            $rows[] = array('ok', sprintf( __( 'Last send: day of %1$s, sent on %2$s.', 'chic-checkout' ), $day( $status['last_sent_day'] ), wp_date( $format, $status['last_sent_at'] ) ));
        } elseif ( !$status['has_data'] ) {
            $rows[] = array('wait', __( 'Nothing sent yet: no activity recorded since activation (cart or checkout not yet shown to a visitor).', 'chic-checkout' ));
        } else {
            $rows[] = array('wait', __( 'Nothing sent yet. Only completed days are sent: the first one goes out the night after activation.', 'chic-checkout' ));
        }
        if ( $status['pending'] > 0 ) {
            /* translators: %d: number of days waiting to be sent */
            $rows[] = array('wait', sprintf( _n(
                '%d completed day waiting to be sent.',
                '%d completed days waiting to be sent.',
                $status['pending'],
                'chic-checkout'
            ), $status['pending'] ));
        }
        if ( $status['last_error'] ) {
            $rows[] = array('error', self::error_message( $status['last_error'] ) . ' (' . $status['last_error'] . ')');
        }
        $verification = array(
            'verified'   => array('ok', __( 'License verified: your store counts in the comparison averages.', 'chic-checkout' )),
            'no_install' => array('error', __( 'License not activated on this site: your statistics are received, but do not count in the comparison averages.', 'chic-checkout' )),
            'rejected'   => array('error', __( 'License not recognized (inactive, cancelled or expired): your statistics are received, but do not count in the comparison averages.', 'chic-checkout' )),
        );
        if ( isset( $verification[$status['verification']] ) ) {
            $rows[] = $verification[$status['verification']];
        }
        if ( $status['next_run'] ) {
            /* translators: %s: date and time of the next scheduled send */
            $rows[] = array('info', sprintf( __( 'Next send scheduled: %s.', 'chic-checkout' ), wp_date( $format, $status['next_run'] ) ));
        }
        if ( $status['cron_disabled'] ) {
            $rows[] = array('info', __( 'WordPress cron is disabled on this site (DISABLE_WP_CRON): sending happens when the admin is opened, or via your host’s scheduled task.', 'chic-checkout' ));
        }
        $colors = array(
            'ok'    => '#008a20',
            'wait'  => '#787c82',
            'error' => '#b32d2e',
            'info'  => '#50575e',
        );
        $icons = array(
            'ok'    => '●',
            'wait'  => '○',
            'error' => '●',
            'info'  => '·',
        );
        echo '<ul style="margin:0;max-width:760px;">';
        foreach ( $rows as $row ) {
            printf(
                '<li><span style="color:%1$s;" aria-hidden="true">%2$s</span> %3$s</li>',
                esc_attr( $colors[$row[0]] ),
                esc_html( $icons[$row[0]] ),
                esc_html( $row[1] )
            );
        }
        echo '</ul>';
        ?>
		<p>
			<a class="button" href="<?php 
        echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . self::SEND_NOW_ACTION ), self::SEND_NOW_ACTION ) );
        ?>"><?php 
        esc_html_e( 'Send now', 'chic-checkout' );
        ?></a>
			<span class="description"><?php 
        esc_html_e( 'Sends the completed days waiting to be sent, without waiting for the night.', 'chic-checkout' );
        ?></span>
		</p>
		<?php 
    }

    public static function brand() : string {
        return 'Chic-checkout';
    }

    /** Lien vers les conditions générales. */
    private static function print_terms_link() : void {
        ?>
		<a href="<?php 
        echo esc_url( self::TERMS_URL );
        ?>" target="_blank" rel="noopener noreferrer"><?php 
        esc_html_e( 'Terms and conditions', 'chic-checkout' );
        ?></a>
		<?php 
    }

    public function render_enabled_field() : void {
        $settings = self::get();
        ?>
		<label>
			<input type="checkbox" name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[enabled]" value="1" <?php 
        checked( $settings['enabled'] );
        ?> />
			<?php 
        esc_html_e( 'Enable my statistics', 'chic-checkout' );
        ?>
		</label>
		<p class="description" style="max-width:760px;">
			<?php 
        echo esc_html( ( Edition::has_pro_code() ? __( 'Calculated and kept on this site, nothing is sent: cart → order conversion, checkout completion, drop-off at each step, average order value, effect of upsells and the gift option, in the “Performance” screen. Only daily counters, no personal data about your customers.', 'chic-checkout' ) : __( 'Calculated and kept on this site, nothing is sent: cart and checkout completion rates, in the “Performance” screen. Only daily counters, no personal data about your customers.', 'chic-checkout' ) ) );
        ?>
		</p>
		<?php 
    }

    public function render_share_field() : void {
        $settings = self::get();
        ?>
		<label>
			<input type="checkbox" name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[share]" value="1" <?php 
        checked( $settings['share'] );
        ?> />
			<?php 
        echo esc_html( self::share_label() );
        ?>
		</label>
		<div class="description" style="max-width:760px;margin-top:8px;">
			<p style="margin-top:0;">
				<?php 
        echo esc_html( ( Edition::has_pro_code() ? __( 'Optional, requires “My statistics”. Unlocks the comparison with the average and median of similar stores (Pro and Agency plans).', 'chic-checkout' ) : __( 'Optional, requires “My statistics”. Helps improve Chic-checkout: your figures are never compared or published individually.', 'chic-checkout' ) ) );
        ?>
			</p>
			<p><?php 
        esc_html_e( 'What is shared: only daily counters and ranges (carts and checkouts displayed, steps reached, paid orders and their breakdown by payment method, shipping method, country, time, device; use of checkout features; display errors), sent once a day.', 'chic-checkout' );
        ?></p>
			<p><?php 
        esc_html_e( 'What is never shared: no personal data about your customers (no email, name, address, IP address, no entered text such as the gift message, no product, no visitor or session identifier, no cookie).', 'chic-checkout' );
        ?></p>
			<p><?php 
        echo esc_html( ( Edition::has_pro_code() ? __( 'The data is pseudonymous at the level of your site: a random identifier, linked to your license installation to check that it is active.', 'chic-checkout' ) : __( 'The data is pseudonymous at the level of your site: a random identifier, without your store’s address or any link to your account.', 'chic-checkout' ) ) );
        ?> <?php 
        esc_html_e( 'Hosting: Supabase, in the European Union. The host’s technical logs (including your server’s IP address) are kept for a few days. Published studies only contain results aggregated over at least 5 stores.', 'chic-checkout' );
        ?></p>
			<p>
				<?php 
        esc_html_e( 'Unticking stops sending and requests the deletion of all data already shared; your local statistics remain available.', 'chic-checkout' );
        ?>
				<?php 
        self::print_terms_link();
        ?>
			</p>
		</div>
		<?php 
    }

    /** Texte de la case de partage (onglet et fenêtre d'activation). */
    public static function share_label() : string {
        return sprintf( 
            /* translators: %s: Chic-checkout */
            __( 'I also share aggregated statistics with %s, without any data about my customers, to compare myself with similar stores, improve the plugin and contribute to e-commerce studies.', 'chic-checkout' ),
            self::brand()
         );
    }

    public function render_browser_field() : void {
        ?>
		<p class="description" style="margin-top:0;max-width:760px;">
			<?php 
        esc_html_e( 'With sharing only.', 'chic-checkout' );
        ?>
			<?php 
        esc_html_e( 'Additional measurements calculated in the browser, in memory only (upsell views, free shipping bar, pickup point map, step durations…). They are only active for visitors who accepted statistics via your consent banner (WP Consent API, “statistics-anonymous” or “statistics” category).', 'chic-checkout' );
        ?>
		</p>
		<p>
			<?php 
        if ( function_exists( 'wp_has_consent' ) ) {
            ?>
				<span style="color:#008a20;">● <?php 
            esc_html_e( 'WP Consent API detected: each visitor’s choice is respected.', 'chic-checkout' );
            ?></span>
			<?php 
        } else {
            ?>
				<span style="color:#787c82;">○ <?php 
            esc_html_e( 'WP Consent API not detected: no browser measurements.', 'chic-checkout' );
            ?></span>
			<?php 
        }
        ?>
		</p>
		<?php 
    }

    public function render_category_field() : void {
        $settings = self::get();
        $labels = array(
            'mode_accessoires'      => __( 'Fashion and accessories', 'chic-checkout' ),
            'maroquinerie_luxe'     => __( 'Leather goods and luxury', 'chic-checkout' ),
            'bijoux_horlogerie'     => __( 'Jewelry and watches', 'chic-checkout' ),
            'beaute_cosmetique'     => __( 'Beauty and cosmetics', 'chic-checkout' ),
            'maison_deco'           => __( 'Home and decor', 'chic-checkout' ),
            'alimentation_boissons' => __( 'Food and drink', 'chic-checkout' ),
            'bien_etre'             => __( 'Wellness', 'chic-checkout' ),
            'sport_loisirs'         => __( 'Sports and leisure', 'chic-checkout' ),
            'enfants'               => __( 'Kids', 'chic-checkout' ),
            'culture_creation'      => __( 'Culture and crafts', 'chic-checkout' ),
            'services_reservations' => __( 'Services and bookings', 'chic-checkout' ),
            'produits_digitaux'     => __( 'Digital products', 'chic-checkout' ),
            'autre'                 => __( 'Other', 'chic-checkout' ),
        );
        ?>
		<select name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[category]">
			<option value=""><?php 
        esc_html_e( 'Not specified', 'chic-checkout' );
        ?></option>
			<?php 
        foreach ( $labels as $key => $label ) {
            ?>
				<option value="<?php 
            echo esc_attr( $key );
            ?>" <?php 
            selected( $settings['category'], $key );
            ?>><?php 
            echo esc_html( $label );
            ?></option>
			<?php 
        }
        ?>
		</select>
		<p class="description"><?php 
        esc_html_e( 'Optional, with sharing: lets you compare yourself with stores in the same category.', 'chic-checkout' );
        ?></p>
		<?php 
    }

}
