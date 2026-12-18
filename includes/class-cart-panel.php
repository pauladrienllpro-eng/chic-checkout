<?php

/**
 * Side panel panier (Panier › Général › Type de panier : Side panel).
 *
 * Le bundle de la page panier (src/main-cart.tsx) est chargé sur les pages du thème :
 * il ouvre le panneau au clic sur le panier du thème et, si le réglage le demande,
 * après un ajout au panier. Le script inline ne porte que des réglages identiques pour
 * tous les clients (la page peut être en cache) ; la config propre au client (panier,
 * nonces, compte) est demandée à l'ouverture (ajax_config).
 *
 * @package ChicCheckout
 */
namespace ChicCheckout;

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
class Cart_Panel {
    const HANDLE = 'chic-checkout-cart-panel';

    /** Paramètre ajouté après la redirection depuis la page panier : ouvre le panneau. */
    const OPEN_PARAM = 'chic-cart';

    /** Secours (panneau en erreur) : affiche quand même la page panier, sans redirection. */
    const FULL_PAGE_PARAM = 'chic-full-cart';

    /** @var Cart_Assets */
    private $cart_assets;

    public function __construct( Cart_Assets $cart_assets ) {
        $this->cart_assets = $cart_assets;
        add_action( 'wp_enqueue_scripts', array($this, 'enqueue'), 20 );
        add_action( 'wp_head', array($this, 'maybe_print_dev_preamble'), 1 );
        add_action( 'template_redirect', array($this, 'maybe_redirect_cart_page'), 5 );
        // Point d'accès AJAX front de WooCommerce (?wc-ajax=…) et non admin-ajax.php : dans
        // l'admin, WooCommerce ne démarre pas la Store API (panier initial et upsell vides).
        add_action( 'wc_ajax_chic_cart_panel_config', array($this, 'ajax_config') );
        add_action( 'wc_ajax_chic_cart_panel_add', array($this, 'ajax_add') );
    }

    public static function enabled() : bool {
        return 'panel' === Settings::get()['cart_display'];
    }

    /** Style appliqué : « Verre » n'existe qu'en Pro avec une licence active. */
    public static function style() : string {
        $style = Settings::get()['cart_panel_style'];
        if ( 'glass' === $style ) {
            $style = 'standard';
        }
        return $style;
    }

    /** Réglages d'affichage du panneau, identiques pour tous les clients. */
    public static function front_settings() : array {
        $settings = Settings::get();
        return array(
            'style'           => self::style(),
            'backdrop'        => $settings['cart_panel_backdrop'],
            'width'           => (int) $settings['cart_panel_width'],
            'itemTiles'       => (bool) ($settings['cart_panel_item_tiles'] ?? false),
            'upsellPosition'  => $settings['cart_panel_upsell_position'] ?? 'below',
            'upsellIcon'      => $settings['cart_panel_upsell_icon'] ?? 'plus',
            'nudge'           => (bool) $settings['cart_panel_nudge'],
            'expressDisplay'  => $settings['cart_panel_express_display'] ?? 'list',
            'expressLogos'    => array_values( (array) ($settings['cart_panel_express_logos'] ?? array()) ),
            'expressBtnStyle' => $settings['cart_panel_express_btn_style'] ?? 'same',
            'expressBtnColor' => $settings['cart_panel_express_btn_color'] ?? '#000000',
        );
    }

    /** Pages où le panneau est chargé : toutes celles du thème, sauf panier et checkout. */
    private function should_load() : bool {
        if ( is_admin() || !function_exists( 'WC' ) || !self::enabled() ) {
            return false;
        }
        if ( is_cart() || is_checkout() || is_account_page() ) {
            return false;
        }
        if ( null === Compat::build_entry( 'cart' ) && !Compat::is_dev() ) {
            return false;
        }
        return (bool) apply_filters( 'chic_checkout_load_cart_panel', true );
    }

    public function enqueue() : void {
        if ( !$this->should_load() ) {
            return;
        }
        if ( Compat::is_dev() ) {
            $dev_server = 'http://localhost:5173';
            wp_enqueue_script(
                'chic-checkout-vite-client',
                $dev_server . '/@vite/client',
                array(),
                null,
                false
            );
            wp_enqueue_script(
                self::HANDLE,
                $dev_server . '/src/main-cart.tsx',
                array('chic-checkout-vite-client', 'wp-i18n'),
                null,
                true
            );
            add_filter(
                'script_loader_tag',
                array($this, 'add_module_type'),
                10,
                2
            );
        } else {
            $entry = Compat::build_entry( 'cart' );
            wp_enqueue_script(
                self::HANDLE,
                CHIC_CHECKOUT_URL . Assets::build_dir() . $entry['file'],
                array(
                    'wp-i18n',
                    'react',
                    'react-dom',
                    'react-jsx-runtime'
                ),
                Assets::asset_version( Assets::build_dir() . $entry['file'] ),
                true
            );
        }
        wp_set_script_translations( self::HANDLE, 'chic-checkout', untrailingslashit( Translations::dir() ) );
        Assets::enqueue_shell_styles( false );
        $settings = Settings::get();
        $redirect_add = 'yes' === get_option( 'woocommerce_cart_redirect_after_add' );
        $boot = array_merge( self::front_settings(), array(
            'configUrl'   => esc_url_raw( \WC_AJAX::get_endpoint( 'chic_cart_panel_config' ) ),
            'addUrl'      => esc_url_raw( \WC_AJAX::get_endpoint( 'chic_cart_panel_add' ) ),
            'cartUrls'    => $this->cart_urls(),
            'fallbackUrl' => esc_url_raw( add_query_arg( self::FULL_PAGE_PARAM, '1', wc_get_cart_url() ) ),
            'openParam'   => self::OPEN_PARAM,
            'openOnAdd'   => $settings['cart_panel_open_on_add'] && !$redirect_add,
            'triggers'    => (array) apply_filters( 'chic_checkout_cart_panel_triggers', array('[data-chic-open-cart]', '.chic-open-cart', '.wc-block-mini-cart__button') ),
        ) );
        // Classe posée avant le bundle : cart.css ne touche alors pas à <html>/<body>.
        wp_add_inline_script( self::HANDLE, 'window.chicCartPanel = ' . wp_json_encode( $boot ) . ';document.documentElement.classList.add("chic-cart-panel-page");', 'before' );
    }

    /**
     * Side panel choisi : il n'y a plus de page panier. Une visite de celle-ci (lien direct,
     * redirection « après ajout » de WooCommerce, favori…) ramène à la page d'où vient le
     * client, à défaut à la boutique, avec le panneau ouvert.
     */
    public function maybe_redirect_cart_page() : void {
        if ( !self::enabled() || !function_exists( 'is_cart' ) || !is_cart() || wp_doing_ajax() ) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- simple affichage, aucune action.
        if ( isset( $_GET[self::FULL_PAGE_PARAM] ) ) {
            return;
        }
        // Bundle absent : le panneau ne peut pas s'ouvrir, la page panier reste servie.
        if ( null === Compat::build_entry( 'cart' ) && !Compat::is_dev() ) {
            return;
        }
        if ( !apply_filters( 'chic_checkout_cart_panel_redirect_cart_page', true ) ) {
            return;
        }
        $target = '';
        $referer = wp_get_referer();
        if ( $referer ) {
            $referer = wp_validate_redirect( $referer, '' );
            $path = (string) wp_parse_url( $referer, PHP_URL_PATH );
            $blocked = array_filter( array_merge( $this->cart_urls(), array(wc_get_checkout_url()) ), static fn( $url ) => '' !== $path && untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) ) === untrailingslashit( $path ) );
            if ( $referer && !$blocked ) {
                $target = $referer;
            }
        }
        if ( '' === $target ) {
            $shop = wc_get_page_permalink( 'shop' );
            $target = ( $shop ? $shop : home_url( '/' ) );
        }
        nocache_headers();
        wp_safe_redirect( add_query_arg( self::OPEN_PARAM, 'open', remove_query_arg( self::OPEN_PARAM, $target ) ), 302 );
        exit;
    }

    /** URL du panier, et ses traductions (Polylang). */
    private function cart_urls() : array {
        $urls = array(wc_get_cart_url());
        $page_id = wc_get_page_id( 'cart' );
        if ( $page_id > 0 && function_exists( 'pll_get_post_translations' ) ) {
            foreach ( pll_get_post_translations( $page_id ) as $translation_id ) {
                $urls[] = get_permalink( $translation_id );
            }
        }
        return array_values( array_unique( array_filter( array_map( 'esc_url_raw', $urls ) ) ) );
    }

    public function maybe_print_dev_preamble() : void {
        if ( !Compat::is_dev() || !did_action( 'wp' ) || !$this->should_load() ) {
            return;
        }
        wp_print_inline_script_tag( 'import RefreshRuntime from "http://localhost:5173/@react-refresh";RefreshRuntime.injectIntoGlobalHook(window);window.$RefreshReg$=()=>{};window.$RefreshSig$=()=>(type)=>type;window.__vite_plugin_react_preamble_installed__=true;', array(
            'type' => 'module',
        ) );
    }

    public function add_module_type( string $tag, string $handle ) : string {
        if ( 'chic-checkout-vite-client' !== $handle && self::HANDLE !== $handle ) {
            return $tag;
        }
        return Assets::module_script_tag( $tag );
    }

    private static function ensure_cart() : void {
        if ( function_exists( 'WC' ) && null === WC()->cart && function_exists( 'wc_load_cart' ) ) {
            wc_load_cart();
        }
    }

    /** Config complète du panier, pour le client qui ouvre le panneau. */
    public function ajax_config() : void {
        nocache_headers();
        self::ensure_cart();
        if ( !self::enabled() ) {
            wp_send_json_error( null, 404 );
        }
        wp_send_json_success( $this->cart_assets->build_config() );
    }

    /**
     * Ajout au panier depuis le formulaire d'une fiche produit, sans recharger la page.
     * Le formulaire est envoyé tel quel (variations, champs d'extensions, fichiers) ; le
     * champ add-to-cart arrive renommé (chic_add_to_cart) pour que WooCommerce ne le
     * traite pas tout seul, puis l'ajout passe par son propre traitement de formulaire.
     */
    public function ajax_add() : void {
        nocache_headers();
        self::ensure_cart();
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- même règle que le formulaire WooCommerce (pas de nonce).
        $product_id = ( isset( $_POST['chic_add_to_cart'] ) ? absint( wp_unslash( $_POST['chic_add_to_cart'] ) ) : 0 );
        if ( !$product_id || !self::enabled() || !class_exists( '\\WC_Form_Handler' ) ) {
            wp_send_json_error( array(
                'messages' => array(),
            ), 400 );
        }
        // Avis déjà en attente (ceux d'une autre page) : remis tels quels après l'ajout.
        $previous = ( WC()->session ? WC()->session->get( 'wc_notices', array() ) : array() );
        wc_clear_notices();
        $_REQUEST['add-to-cart'] = (string) $product_id;
        $_POST['add-to-cart'] = (string) $product_id;
        // Pas de redirection : la réponse doit rester du JSON.
        add_filter( 'woocommerce_add_to_cart_redirect', '__return_false', PHP_INT_MAX );
        add_filter( 'pre_option_woocommerce_cart_redirect_after_add', static fn() => 'no', PHP_INT_MAX );
        \WC_Form_Handler::add_to_cart_action();
        $errors = array_map( static function ( $notice ) {
            return html_entity_decode( wp_strip_all_tags( ( is_array( $notice ) ? $notice['notice'] : (string) $notice ) ), ENT_QUOTES, 'UTF-8' );
        }, wc_get_notices( 'error' ) );
        // Le panneau confirme l'ajout : pas de message « ajouté au panier » à la page suivante.
        wc_clear_notices();
        if ( WC()->session && $previous ) {
            WC()->session->set( 'wc_notices', $previous );
        }
        if ( $errors ) {
            wp_send_json_error( array(
                'messages' => array_values( $errors ),
            ), 422 );
        }
        wp_send_json_success();
    }

}
