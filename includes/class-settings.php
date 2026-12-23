<?php

/**
 * Écran de réglages du plugin (wp-admin) : apparence, retour panier, contact.
 *
 * @package ChicCheckout
 */
namespace ChicCheckout;

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
require_once __DIR__ . '/class-password-policy.php';
class Settings {
    const OPTION_KEY = 'chic_checkout_settings';

    const PAGE_SLUG = 'chic-checkout-settings';

    /**
     * Organisation de la page de réglages : menu latéral par groupes, et sous-onglets pour
     * les pages Panier et Checkout. Les champs restent enregistrés par page « historique »
     * (PAGE_SLUG . '_steps', '_cart'…, voir register_settings()) : seule leur place à
     * l'écran change (PANEL_FIELDS), aucun réglage n'est renommé.
     *
     * @return array<int, array{label: string, items: array<string, array{label: string, subs: array<string, string>}>}>
     */
    public static function layout() : array {
        $cart_subs = array(
            'general' => __( 'General', 'chic-checkout' ),
            'upsell'  => __( 'Upsells', 'chic-checkout' ),
        );
        $thankyou_subs = array(
            'general' => __( 'General', 'chic-checkout' ),
        );
        $general = array(
            'appearance'  => array(
                'label' => __( 'Appearance', 'chic-checkout' ),
                'subs'  => array(),
            ),
            'reassurance' => array(
                'label' => __( 'Reassurance', 'chic-checkout' ),
                'subs'  => array(),
            ),
            'footer'      => array(
                'label' => __( 'Footer', 'chic-checkout' ),
                'subs'  => array(),
            ),
            'contact'     => array(
                'label' => __( 'Contact', 'chic-checkout' ),
                'subs'  => array(),
            ),
        );
        $system = array(
            'integrations' => array(
                'label' => __( 'Integrations', 'chic-checkout' ),
                'subs'  => array(),
            ),
            'news'         => array(
                'label' => __( 'What’s new', 'chic-checkout' ),
                'subs'  => array(),
            ),
            'support'      => array(
                'label' => __( 'Support', 'chic-checkout' ),
                'subs'  => array(),
            ),
        );
        return array(
            array(
                'label' => __( 'Pages', 'chic-checkout' ),
                'items' => array(
                    'cart'     => array(
                        'label' => __( 'Cart', 'chic-checkout' ),
                        'subs'  => $cart_subs,
                    ),
                    'checkout' => array(
                        'label' => __( 'Checkout', 'chic-checkout' ),
                        'subs'  => array(
                            'general'  => __( 'General', 'chic-checkout' ),
                            'login'    => __( 'Sign-in', 'chic-checkout' ),
                            'shipping' => __( 'Shipping', 'chic-checkout' ),
                            'payment'  => __( 'Payment', 'chic-checkout' ),
                            'fields'   => __( 'Checkout fields', 'chic-checkout' ),
                        ),
                    ),
                    'thankyou' => array(
                        'label' => __( 'Confirmation page', 'chic-checkout' ),
                        'subs'  => $thankyou_subs,
                    ),
                ),
            ),
            array(
                'label' => __( 'General', 'chic-checkout' ),
                'items' => $general,
            ),
            array(
                'label' => __( 'Data & SEO', 'chic-checkout' ),
                'items' => array(
                    'seo'      => array(
                        'label' => __( 'SEO', 'chic-checkout' ),
                        'subs'  => array(),
                    ),
                    'tracking' => array(
                        'label' => __( 'Tracking', 'chic-checkout' ),
                        'subs'  => array(),
                    ),
                    'stats'    => array(
                        'label' => __( 'Statistics', 'chic-checkout' ),
                        'subs'  => array(),
                    ),
                ),
            ),
            array(
                'label' => __( 'System', 'chic-checkout' ),
                'items' => $system,
            )
        );
    }

    /**
     * Champs de chaque panneau (« page » ou « page-sousonglet »), dans l'ordre d'affichage.
     * Un panneau absent d'ici affiche tels quels les champs de la page historique du même
     * nom (reassurance, footer, contact, texts, seo, tracking, stats, integrations, advanced, news).
     */
    const PANEL_FIELDS = array(
        'cart-general'      => array(
            'cart_display',
            'cart_panel',
            'cart_promo_banner',
            'cart_back',
            'empty_cart_text',
            'cart_image_size',
            'cart_remove_confirm',
            'cart_promo_code_enabled',
            'cart_express_applepay',
            'cart_payment_icons',
            'cart_blocks_order'
        ),
        'cart-gifts'        => array('cart_packaging', 'cart_gift_message', 'cart_gift_carousel'),
        'cart-upsell'       => array('cart_upsell', 'cart_free_shipping', 'cart_loyalty'),
        'checkout-general'  => array(
            'show_stepper',
            'step_numbering',
            'step_name_1',
            'step_name_2',
            'step_name_3',
            'order_summary_label',
            'back_label',
            'back_target'
        ),
        'checkout-login'    => array(
            'post_purchase_account',
            'login_intro_title',
            'login_intro_text',
            'social_logins',
            'cta_login_email_label',
            'cta_login_password_label',
            'cta_login_guest_label',
            'cta_login_register_label',
            'account_perks',
            'password_rules'
        ),
        'checkout-shipping' => array(
            'shipping_pickup_points_info',
            'progressive_shipping_form',
            'google_places_api_key',
            'free_shipping_label',
            'shipping_lead_times',
            'shipping_info_banner',
            'cta_shipping_address_label',
            'cta_shipping_method_label'
        ),
        'checkout-payment'  => array(
            'cta_billing_label',
            'cta_payment_label',
            'show_terms_checkbox',
            'terms_checkbox_label',
            'payment_logo_mode',
            'payment_logos'
        ),
        'thankyou-general'  => array(
            'thankyou_intro_text',
            'thankyou_show_delivery_estimate',
            'thankyou_back_label',
            'thankyou_back_target'
        ),
        'thankyou-reviews'  => array(
            'review_enabled',
            'review_delay',
            'review_fields',
            'review_title'
        ),
        'appearance'        => array(
            'logo_id',
            'logo_text',
            'field_style',
            'style_mode',
            'bg_color',
            'accent_color',
            'cta_color',
            'branding_show'
        ),
    );

    /** Toutes les clés de réglages propres aux fonctions Pro (conservées par la version gratuite). */
    const PRO_KEYS = array(
        'style_mode',
        'bg_color',
        'accent_color',
        'cta_color',
        'payment_logo_mode',
        'payment_logos',
        'shipping_info_banner_text',
        'shipping_info_banner_link_url',
        'social_google_enabled',
        'social_google_client_id',
        'social_apple_enabled',
        'social_apple_services_id',
        'contact_icon_id',
        'field_patterns',
        'review_enabled',
        'review_delay',
        'review_rating_enabled',
        'review_comment_enabled',
        'review_comment_required',
        'review_title',
        'cart_promo_banner_enabled',
        'cart_promo_banner_text',
        'cart_promo_banner_link_url',
        'cart_promo_banner_ends_at',
        'cart_promo_banner_bg_color',
        'cart_promo_banner_position',
        'cart_promo_banner_sticky',
        'cart_promo_banner_countdown',
        'cart_image_size',
        'cart_remove_confirm_enabled',
        'cart_remove_confirm_text',
        'cart_packaging_enabled',
        'cart_packaging_product_ids',
        'cart_packaging_rules',
        'cart_packaging_auto_select',
        'cart_gift_message_enabled',
        'cart_gift_message_max_length',
        'cart_gift_message_allow_empty',
        'cart_gift_message_image_id',
        'cart_gift_carousel_enabled',
        'cart_gift_carousel_product_ids',
        'cart_gift_carousel_threshold',
        'cart_gift_carousel_title',
        'cart_gift_carousel_text',
        'cart_free_shipping_enabled',
        'cart_free_shipping_icon_id',
        'cart_free_shipping_style',
        'cart_free_shipping_icon',
        'cart_free_shipping_threshold',
        'cart_free_shipping_text',
        'cart_free_shipping_text_unlocked',
        'cart_loyalty_enabled',
        'checkout_loyalty_enabled',
        'cart_loyalty_text',
        'cart_express_login_required',
        'cart_panel_express_display',
        'cart_panel_express_logos',
        'cart_panel_express_btn_style',
        'cart_panel_express_btn_color',
        'cart_express_applepay_enabled',
        'cart_express_googlepay_enabled',
        'cart_express_paypal_enabled',
        'text_overrides',
        'cart_blocks_desktop',
        'cart_blocks_mobile',
        'cart_upsell_cheaper_enabled',
        'cart_upsell_related_enabled',
        'cart_upsell_forced_tag_ids',
        'cart_upsell_excluded_tag_ids',
        'cart_upsell_excluded_category_ids',
        'account_perks',
        'password_rules',
        'post_purchase_account'
    );

    /** Anciens noms d'onglet (liens ?chic-tab=…) : page et sous-onglet actuels. */
    const LEGACY_TABS = array(
        'steps'    => array('checkout', 'general'),
        'back'     => array('checkout', 'general'),
        'login'    => array('checkout', 'login'),
        'shipping' => array('checkout', 'shipping'),
    );

    /** Blocs du panier réordonnables (onglet Panier → Ordre des blocs). */
    const CART_BLOCKS = array(
        'packaging',
        'gift_message',
        'gift_carousel',
        'upsell'
    );

    /** Ordre par défaut : desktop (colonne principale) et mobile (« summary » = résumé et bouton « Aller au paiement »). */
    const CART_BLOCKS_DESKTOP_DEFAULT = array(
        'packaging',
        'gift_message',
        'gift_carousel',
        'upsell'
    );

    const CART_BLOCKS_MOBILE_DEFAULT = array(
        'packaging',
        'gift_message',
        'gift_carousel',
        'summary',
        'upsell'
    );

    /** Nombre maximum de liens configurables dans l'onglet Footer. */
    const FOOTER_LINKS_MAX = 5;

    /** Nombre maximum de blocs configurables dans l'onglet Réassurance. */
    const REASSURANCE_ITEMS_MAX = 4;

    /**
     * Réassurance création de compte (version Pro) : bloc affiché sous « Créer un compte »
     * à l'étape Identification. Trois styles : bannière, liste d'avantages, tuiles.
     */
    const ACCOUNT_PERKS_STYLES = array('banner', 'list', 'tiles');

    const ACCOUNT_PERKS_LIST_MAX = 4;

    const ACCOUNT_PERKS_TILES_MAX = 3;

    /** Au-delà, la bannière dépasse trois lignes sur mobile. */
    const ACCOUNT_PERKS_BANNER_TEXT_MAX = 240;

    const ACCOUNT_PERKS_TILE_CAPTION_MAX = 30;

    /** Gris clair neutre : lisible sur un fond de page blanc comme sur un fond de couleur. */
    const ACCOUNT_PERKS_BG_DEFAULT = '#f5f5f4';

    /** Nombre maximum de produits sélectionnables (emballages / cadeaux du carrousel). */
    const CART_PRODUCTS_MAX = 6;

    /** Au-delà, le texte casse la mise en page à 2-3 lignes visée par le design. */
    const REASSURANCE_TITLE_MAX_LENGTH = 40;

    const REASSURANCE_TEXT_MAX_LENGTH = 140;

    /**
     * Icônes prédéfinies (tracés originaux, même style que le reste du plugin — pas de
     * reprise d'assets tiers) proposées en plus de l'upload d'une image personnalisée.
     */
    public static function reassurance_icon_presets() : array {
        return array(
            'card'     => __( 'Payment (card)', 'chic-checkout' ),
            'shield'   => __( 'Security', 'chic-checkout' ),
            'delivery' => __( 'Shipping', 'chic-checkout' ),
            'return'   => __( 'Returns', 'chic-checkout' ),
            'support'  => __( 'Customer service', 'chic-checkout' ),
            'gift'     => __( 'Gift', 'chic-checkout' ),
            'loyalty'  => __( 'Loyalty (star)', 'chic-checkout' ),
            'account'  => __( 'Account / order tracking', 'chic-checkout' ),
        );
    }

    /** Jours ISO-8601 (1 = lundi ... 7 = dimanche), même convention que date('N'). */
    public static function weekdays() : array {
        return array(
            1 => __( 'Monday', 'chic-checkout' ),
            2 => __( 'Tuesday', 'chic-checkout' ),
            3 => __( 'Wednesday', 'chic-checkout' ),
            4 => __( 'Thursday', 'chic-checkout' ),
            5 => __( 'Friday', 'chic-checkout' ),
            6 => __( 'Saturday', 'chic-checkout' ),
            7 => __( 'Sunday', 'chic-checkout' ),
        );
    }

    public function __construct() {
        add_action( 'admin_menu', array($this, 'register_page') );
        add_action( 'admin_init', array($this, 'register_settings') );
        add_action( 'admin_enqueue_scripts', array($this, 'enqueue_admin_assets') );
        add_action( 'admin_enqueue_scripts', array($this, 'enqueue_admin_ui') );
    }

    /** Styles des écrans Chic-checkout (réglages, Performances) et fenêtre d'activation des statistiques. */
    public function enqueue_admin_ui( string $hook ) : void {
        if ( !in_array( $hook, Stats_Onboarding::SCREENS, true ) ) {
            return;
        }
        wp_enqueue_style(
            'chic-checkout-admin-ui',
            CHIC_CHECKOUT_URL . 'assets/css/admin.css',
            array(),
            Assets::asset_version( 'assets/css/admin.css' )
        );
        if ( Stats_Onboarding::should_show() ) {
            wp_enqueue_script(
                'chic-checkout-stats-onboarding',
                CHIC_CHECKOUT_URL . 'assets/js/stats-onboarding.js',
                array(),
                Assets::asset_version( 'assets/js/stats-onboarding.js' ),
                true
            );
        }
    }

    /**
     * Lecture brute d'un réglage, sans les valeurs par défaut (traduites, donc à ne pas
     * calculer avant `init`) : pour les tests faits très tôt, comme l'enregistrement des
     * données Store API sur woocommerce_blocks_loaded.
     *
     * @param mixed $fallback Valeur si le réglage n'a jamais été enregistré.
     * @return mixed
     */
    public static function raw( string $key, $fallback = null ) {
        $stored = get_option( self::OPTION_KEY, array() );
        return ( is_array( $stored ) && array_key_exists( $key, $stored ) ? $stored[$key] : $fallback );
    }

    /**
     * Réglages appliqués à la boutique. Version Pro sans licence valide : les réglages
     * Pro prennent leur valeur inactive (voir inactive_pro_values), mais
     * restent enregistrés (stored()) et reviennent tels quels avec une licence valide.
     */
    public static function get() : array {
        $settings = self::stored();
        return $settings;
    }

    /**
     * Réglages enregistrés (valeurs par défaut comprises), tels qu'affichés à l'écran de
     * réglages, quelle que soit l'édition.
     */
    public static function stored() : array {
        $defaults = array(
            'logo_id'                         => 0,
            'logo_text'                       => '',
            'field_style'                     => 'boxed',
            'order_summary_label'             => __( 'Order summary', 'chic-checkout' ),
            'show_stepper'                    => true,
            'step_name_1'                     => __( 'Sign-in', 'chic-checkout' ),
            'step_name_2'                     => __( 'Shipping', 'chic-checkout' ),
            'step_name_3'                     => __( 'Payment', 'chic-checkout' ),
            'step_numbering'                  => false,
            'cta_billing_label'               => __( 'Continue', 'chic-checkout' ),
            'cta_payment_label'               => __( 'Pay', 'chic-checkout' ),
            'show_terms_checkbox'             => true,
            'terms_checkbox_label'            => __( 'I have read and accept the site’s [terms and conditions of sale].', 'chic-checkout' ),
            'progressive_shipping_form'       => true,
            'google_places_api_key'           => '',
            'free_shipping_label'             => _x( 'Free', 'shipping price', 'chic-checkout' ),
            'cta_shipping_address_label'      => __( 'Continue', 'chic-checkout' ),
            'cta_shipping_method_label'       => __( 'Continue', 'chic-checkout' ),
            'shipping_lead_times'             => array(),
            'back_label'                      => __( 'Cart', 'chic-checkout' ),
            'back_target'                     => 'default',
            'back_custom_url'                 => '',
            'login_intro_title'               => '',
            'login_intro_text'                => '',
            'cta_login_email_label'           => __( 'Continue', 'chic-checkout' ),
            'cta_login_password_label'        => __( 'Sign in', 'chic-checkout' ),
            'cta_login_guest_label'           => __( 'Continue as guest', 'chic-checkout' ),
            'cta_login_register_label'        => __( 'Create my account', 'chic-checkout' ),
            'contact_style'                   => 'icon',
            'contact_label'                   => __( 'Contact', 'chic-checkout' ),
            'contact_popup_title'             => __( 'Contact us', 'chic-checkout' ),
            'contact_popup_text'              => '',
            'contact_page_enabled'            => false,
            'contact_page_url'                => '',
            'contact_email_enabled'           => false,
            'contact_email_address'           => '',
            'contact_whatsapp_enabled'        => false,
            'contact_whatsapp_number'         => '',
            'contact_phone_enabled'           => false,
            'contact_phone_number'            => '',
            'contact_phone_days'              => array(),
            'contact_phone_start'             => '',
            'contact_phone_end'               => '',
            'footer_links'                    => array(),
            'footer_contrast_toggle_enabled'  => true,
            'footer_contrast_toggle_label'    => __( 'High contrast', 'chic-checkout' ),
            'reassurance_items'               => array(),
            'reassurance_mobile_enabled'      => false,
            'thankyou_intro_text'             => __( 'Thank you for your order, {first_name}!', 'chic-checkout' ),
            'thankyou_show_delivery_estimate' => true,
            'thankyou_back_label'             => __( 'Continue shopping', 'chic-checkout' ),
            'thankyou_back_target'            => 'default',
            'thankyou_back_custom_url'        => '',
            'cart_back_target'                => 'shop',
            'cart_back_custom_url'            => '',
            'cart_back_label'                 => __( 'Continue shopping', 'chic-checkout' ),
            'empty_cart_text'                 => __( 'Your cart is currently empty.', 'chic-checkout' ),
            'cart_payment_icons_enabled'      => false,
            'cart_payment_icons_label'        => __( '100% secure payment', 'chic-checkout' ),
            'cart_promo_code_enabled'         => true,
            'cart_display'                    => 'page',
            'cart_panel_style'                => 'standard',
            'cart_panel_backdrop'             => 'darken',
            'cart_panel_width'                => 460,
            'cart_panel_open_on_add'          => true,
            'cart_panel_item_tiles'           => false,
            'cart_panel_upsell_position'      => 'below',
            'cart_panel_upsell_icon'          => 'plus',
            'cart_panel_nudge'                => true,
            'cart_upsell_enabled'             => false,
            'cart_upsell_title'               => __( 'You may also like', 'chic-checkout' ),
            'cart_upsell_count'               => 4,
            'seo_noindex'                     => true,
            'seo_nofollow'                    => true,
            'seo_meta_title'                  => '',
            'seo_meta_description'            => '',
            'tracking_ga4_enabled'            => false,
            'tracking_debug_mode'             => false,
            'integrations'                    => array_fill_keys( Integrations::keys(), false ),
        );
        return wp_parse_args( get_option( self::OPTION_KEY, array() ), $defaults );
    }

    public function register_page() : void {
        add_menu_page(
            __( 'Chic-checkout', 'chic-checkout' ),
            __( 'Chic-checkout', 'chic-checkout' ),
            'manage_woocommerce',
            self::PAGE_SLUG,
            array($this, 'render_page'),
            'dashicons-cart',
            56
        );
    }

    public function enqueue_admin_assets( string $hook ) : void {
        if ( 'toplevel_page_' . self::PAGE_SLUG !== $hook ) {
            return;
        }
        wp_enqueue_media();
        wp_enqueue_style( 'wp-color-picker' );
        // Champ "Rechercher un produit…" de l'onglet Panier (.wc-product-search) : script
        // + styles déjà enregistrés par WooCommerce sur tout wp-admin (WC_Admin_Assets),
        // on ne fait que les enqueue ici, rien à écrire nous-mêmes.
        wp_enqueue_script( 'wc-enhanced-select' );
        wp_enqueue_style( 'woocommerce_admin_styles' );
        wp_enqueue_script(
            'chic-checkout-admin',
            CHIC_CHECKOUT_URL . 'includes/admin-settings.js',
            array('jquery', 'wp-color-picker'),
            // filemtime() plutôt que CHIC_CHECKOUT_VERSION (constant depuis plusieurs
            // sessions malgré de nombreuses modifs de ce fichier) : le cache-busting via
            // la version du plugin exige de penser à l'incrémenter à chaque modif de ce
            // fichier précis, ce qui n'a pas été fait — symptôme observé en direct
            // (bascule "Lien personnalisé" sans effet, JS resté en cache navigateur). Le
            // timestamp du fichier s'auto-invalide à chaque modification, sans y penser.
            (string) filemtime( CHIC_CHECKOUT_DIR . 'includes/admin-settings.js' ),
            true
        );
        $admin = array(
            'chooseMedia'     => __( 'Choose a media file', 'chic-checkout' ),
            'releasesSeenUrl' => ( Releases::has_unseen() ? Releases::seen_url() : '' ),
            'supportUrl'      => admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&chic-tab=support' ),
        );
        wp_localize_script( 'chic-checkout-admin', 'chicCheckoutAdmin', $admin );
    }

    public function register_settings() : void {
        register_setting( self::PAGE_SLUG, self::OPTION_KEY, array($this, 'sanitize') );
        // --- Onglet Apparence ---
        add_settings_section(
            'chic_tab_appearance',
            '',
            '__return_false',
            self::PAGE_SLUG . '_appearance'
        );
        add_settings_field(
            'logo_id',
            __( 'Logo', 'chic-checkout' ),
            array($this, 'render_logo_field'),
            self::PAGE_SLUG . '_appearance',
            'chic_tab_appearance'
        );
        add_settings_field(
            'logo_text',
            __( 'Alt text', 'chic-checkout' ),
            array($this, 'render_logo_text_field'),
            self::PAGE_SLUG . '_appearance',
            'chic_tab_appearance'
        );
        add_settings_field(
            'field_style',
            __( 'Field style', 'chic-checkout' ),
            array($this, 'render_field_style_field'),
            self::PAGE_SLUG . '_appearance',
            'chic_tab_appearance'
        );
        add_settings_field(
            'order_summary_label',
            __( 'Summary text', 'chic-checkout' ),
            array($this, 'render_order_summary_label_field'),
            self::PAGE_SLUG . '_appearance',
            'chic_tab_appearance'
        );
        // --- Onglet Étapes ---
        add_settings_section(
            'chic_tab_steps',
            '',
            '__return_false',
            self::PAGE_SLUG . '_steps'
        );
        add_settings_field(
            'show_stepper',
            __( 'Stepper', 'chic-checkout' ),
            array($this, 'render_show_stepper_field'),
            self::PAGE_SLUG . '_steps',
            'chic_tab_steps'
        );
        add_settings_field(
            'step_numbering',
            __( 'Numbering', 'chic-checkout' ),
            array($this, 'render_step_numbering_field'),
            self::PAGE_SLUG . '_steps',
            'chic_tab_steps'
        );
        add_settings_field(
            'step_name_1',
            __( 'Name - Step 1', 'chic-checkout' ),
            array($this, 'render_step_name_field'),
            self::PAGE_SLUG . '_steps',
            'chic_tab_steps',
            array(
                'index'   => 1,
                'default' => __( 'Sign-in', 'chic-checkout' ),
            )
        );
        add_settings_field(
            'step_name_2',
            __( 'Name - Step 2', 'chic-checkout' ),
            array($this, 'render_step_name_field'),
            self::PAGE_SLUG . '_steps',
            'chic_tab_steps',
            array(
                'index'   => 2,
                'default' => __( 'Shipping', 'chic-checkout' ),
            )
        );
        add_settings_field(
            'step_name_3',
            __( 'Name - Step 3', 'chic-checkout' ),
            array($this, 'render_step_name_field'),
            self::PAGE_SLUG . '_steps',
            'chic_tab_steps',
            array(
                'index'   => 3,
                'default' => __( 'Payment', 'chic-checkout' ),
            )
        );
        add_settings_field(
            'cta_billing_label',
            __( 'Button text - Billing', 'chic-checkout' ),
            array($this, 'render_cta_billing_label_field'),
            self::PAGE_SLUG . '_steps',
            'chic_tab_steps'
        );
        add_settings_field(
            'cta_payment_label',
            __( 'Button text - Payment', 'chic-checkout' ),
            array($this, 'render_cta_payment_label_field'),
            self::PAGE_SLUG . '_steps',
            'chic_tab_steps'
        );
        add_settings_field(
            'show_terms_checkbox',
            __( 'Terms checkbox', 'chic-checkout' ),
            array($this, 'render_show_terms_checkbox_field'),
            self::PAGE_SLUG . '_steps',
            'chic_tab_steps'
        );
        add_settings_field(
            'terms_checkbox_label',
            __( 'Terms checkbox text', 'chic-checkout' ),
            array($this, 'render_terms_checkbox_label_field'),
            self::PAGE_SLUG . '_steps',
            'chic_tab_steps'
        );
        // --- Onglet Livraison ---
        add_settings_section(
            'chic_tab_shipping',
            '',
            '__return_false',
            self::PAGE_SLUG . '_shipping'
        );
        add_settings_field(
            'shipping_pickup_points_info',
            __( 'Pickup points', 'chic-checkout' ),
            array($this, 'render_shipping_pickup_points_info_field'),
            self::PAGE_SLUG . '_shipping',
            'chic_tab_shipping'
        );
        add_settings_field(
            'progressive_shipping_form',
            __( 'Progressive form', 'chic-checkout' ),
            array($this, 'render_progressive_shipping_form_field'),
            self::PAGE_SLUG . '_shipping',
            'chic_tab_shipping'
        );
        add_settings_field(
            'google_places_api_key',
            __( 'Google Places API key', 'chic-checkout' ),
            array($this, 'render_google_places_api_key_field'),
            self::PAGE_SLUG . '_shipping',
            'chic_tab_shipping'
        );
        add_settings_field(
            'free_shipping_label',
            __( 'Label for free shipping', 'chic-checkout' ),
            array($this, 'render_free_shipping_label_field'),
            self::PAGE_SLUG . '_shipping',
            'chic_tab_shipping'
        );
        add_settings_field(
            'cta_shipping_address_label',
            __( 'Button text - Address', 'chic-checkout' ),
            array($this, 'render_cta_shipping_address_label_field'),
            self::PAGE_SLUG . '_shipping',
            'chic_tab_shipping'
        );
        add_settings_field(
            'cta_shipping_method_label',
            __( 'Button text - Shipping method', 'chic-checkout' ),
            array($this, 'render_cta_shipping_method_label_field'),
            self::PAGE_SLUG . '_shipping',
            'chic_tab_shipping'
        );
        add_settings_field(
            'shipping_lead_times',
            __( 'Delivery times', 'chic-checkout' ),
            array($this, 'render_shipping_lead_times_field'),
            self::PAGE_SLUG . '_shipping',
            'chic_tab_shipping'
        );
        // --- Onglet Retour panier ---
        add_settings_section(
            'chic_tab_back',
            '',
            '__return_false',
            self::PAGE_SLUG . '_back'
        );
        add_settings_field(
            'back_label',
            __( 'Link text', 'chic-checkout' ),
            array($this, 'render_back_label_field'),
            self::PAGE_SLUG . '_back',
            'chic_tab_back'
        );
        add_settings_field(
            'back_target',
            __( 'Destination', 'chic-checkout' ),
            array($this, 'render_back_target_field'),
            self::PAGE_SLUG . '_back',
            'chic_tab_back'
        );
        // --- Onglet Connexion ---
        add_settings_section(
            'chic_tab_login',
            '',
            '__return_false',
            self::PAGE_SLUG . '_login'
        );
        add_settings_field(
            'login_intro_title',
            __( 'Intro title', 'chic-checkout' ),
            array($this, 'render_login_intro_title_field'),
            self::PAGE_SLUG . '_login',
            'chic_tab_login'
        );
        add_settings_field(
            'login_intro_text',
            __( 'Intro text', 'chic-checkout' ),
            array($this, 'render_login_intro_text_field'),
            self::PAGE_SLUG . '_login',
            'chic_tab_login'
        );
        add_settings_field(
            'cta_login_email_label',
            __( 'Button text - Check email', 'chic-checkout' ),
            array($this, 'render_cta_login_email_label_field'),
            self::PAGE_SLUG . '_login',
            'chic_tab_login'
        );
        add_settings_field(
            'cta_login_password_label',
            __( 'Button text - Sign in', 'chic-checkout' ),
            array($this, 'render_cta_login_password_label_field'),
            self::PAGE_SLUG . '_login',
            'chic_tab_login'
        );
        add_settings_field(
            'cta_login_guest_label',
            __( 'Button text - Continue as guest', 'chic-checkout' ),
            array($this, 'render_cta_login_guest_label_field'),
            self::PAGE_SLUG . '_login',
            'chic_tab_login'
        );
        add_settings_field(
            'cta_login_register_label',
            __( 'Button text - Create an account', 'chic-checkout' ),
            array($this, 'render_cta_login_register_label_field'),
            self::PAGE_SLUG . '_login',
            'chic_tab_login'
        );
        // --- Onglet Contact ---
        add_settings_section(
            'chic_tab_contact',
            '',
            '__return_false',
            self::PAGE_SLUG . '_contact'
        );
        add_settings_field(
            'contact_style',
            __( 'Style', 'chic-checkout' ),
            array($this, 'render_contact_style_field'),
            self::PAGE_SLUG . '_contact',
            'chic_tab_contact'
        );
        add_settings_field(
            'contact_label',
            __( 'Text / tooltip', 'chic-checkout' ),
            array($this, 'render_contact_label_field'),
            self::PAGE_SLUG . '_contact',
            'chic_tab_contact'
        );
        add_settings_field(
            'contact_popup_content',
            __( 'Popup title and text', 'chic-checkout' ),
            array($this, 'render_contact_popup_content_field'),
            self::PAGE_SLUG . '_contact',
            'chic_tab_contact'
        );
        add_settings_field(
            'contact_channels',
            __( 'Channels', 'chic-checkout' ),
            array($this, 'render_contact_channels_field'),
            self::PAGE_SLUG . '_contact',
            'chic_tab_contact'
        );
        // --- Onglet Footer ---
        add_settings_section(
            'chic_tab_footer',
            '',
            '__return_false',
            self::PAGE_SLUG . '_footer'
        );
        add_settings_field(
            'footer_links',
            __( 'Links', 'chic-checkout' ),
            array($this, 'render_footer_links_field'),
            self::PAGE_SLUG . '_footer',
            'chic_tab_footer'
        );
        add_settings_field(
            'footer_contrast_toggle',
            __( 'High contrast toggle', 'chic-checkout' ),
            array($this, 'render_footer_contrast_toggle_field'),
            self::PAGE_SLUG . '_footer',
            'chic_tab_footer'
        );
        // --- Onglet Réassurance ---
        add_settings_section(
            'chic_tab_reassurance',
            '',
            '__return_false',
            self::PAGE_SLUG . '_reassurance'
        );
        add_settings_field(
            'reassurance_items',
            __( 'Reassurance blocks', 'chic-checkout' ),
            array($this, 'render_reassurance_items_field'),
            self::PAGE_SLUG . '_reassurance',
            'chic_tab_reassurance'
        );
        // --- Onglet Page de confirmation ---
        add_settings_section(
            'chic_tab_thankyou',
            '',
            '__return_false',
            self::PAGE_SLUG . '_thankyou'
        );
        add_settings_field(
            'thankyou_intro_text',
            __( 'Intro text', 'chic-checkout' ),
            array($this, 'render_thankyou_intro_text_field'),
            self::PAGE_SLUG . '_thankyou',
            'chic_tab_thankyou'
        );
        add_settings_field(
            'thankyou_show_delivery_estimate',
            __( 'Estimated delivery time', 'chic-checkout' ),
            array($this, 'render_thankyou_show_delivery_estimate_field'),
            self::PAGE_SLUG . '_thankyou',
            'chic_tab_thankyou'
        );
        add_settings_field(
            'thankyou_back_label',
            __( 'Back link text', 'chic-checkout' ),
            array($this, 'render_thankyou_back_label_field'),
            self::PAGE_SLUG . '_thankyou',
            'chic_tab_thankyou'
        );
        add_settings_field(
            'thankyou_back_target',
            __( 'Back link destination', 'chic-checkout' ),
            array($this, 'render_thankyou_back_target_field'),
            self::PAGE_SLUG . '_thankyou',
            'chic_tab_thankyou'
        );
        // --- Onglet Panier ---
        add_settings_section(
            'chic_tab_cart',
            '',
            '__return_false',
            self::PAGE_SLUG . '_cart'
        );
        add_settings_field(
            'cart_display',
            __( 'Cart type', 'chic-checkout' ),
            array($this, 'render_cart_display_field'),
            self::PAGE_SLUG . '_cart',
            'chic_tab_cart'
        );
        add_settings_field(
            'cart_panel',
            __( 'Side panel', 'chic-checkout' ),
            array($this, 'render_cart_panel_field'),
            self::PAGE_SLUG . '_cart',
            'chic_tab_cart',
            array(
                'class' => 'chic-cart-panel-row',
            )
        );
        add_settings_field(
            'cart_back',
            __( 'Back arrow', 'chic-checkout' ),
            array($this, 'render_cart_back_field'),
            self::PAGE_SLUG . '_cart',
            'chic_tab_cart'
        );
        add_settings_field(
            'empty_cart_text',
            __( 'Empty cart', 'chic-checkout' ),
            array($this, 'render_empty_cart_text_field'),
            self::PAGE_SLUG . '_cart',
            'chic_tab_cart'
        );
        add_settings_field(
            'cart_promo_code_enabled',
            __( 'Promo code', 'chic-checkout' ),
            array($this, 'render_cart_promo_code_field'),
            self::PAGE_SLUG . '_cart',
            'chic_tab_cart'
        );
        add_settings_field(
            'cart_upsell',
            __( 'Upsell carousel', 'chic-checkout' ),
            array($this, 'render_cart_upsell_field'),
            self::PAGE_SLUG . '_cart',
            'chic_tab_cart'
        );
        add_settings_field(
            'cart_payment_icons',
            __( 'Payment methods below the button', 'chic-checkout' ),
            array($this, 'render_cart_payment_icons_field'),
            self::PAGE_SLUG . '_cart',
            'chic_tab_cart'
        );
        // --- Onglet Textes ---
        add_settings_section(
            'chic_tab_texts',
            '',
            '__return_false',
            self::PAGE_SLUG . '_texts'
        );
        // --- Onglet Avancé ---
        add_settings_section(
            'chic_tab_advanced',
            '',
            '__return_false',
            self::PAGE_SLUG . '_advanced'
        );
        // --- Onglet SEO ---
        add_settings_section(
            'chic_tab_seo',
            '',
            '__return_false',
            self::PAGE_SLUG . '_seo'
        );
        add_settings_field(
            'seo_robots',
            __( 'Indexing', 'chic-checkout' ),
            array($this, 'render_seo_robots_field'),
            self::PAGE_SLUG . '_seo',
            'chic_tab_seo'
        );
        add_settings_field(
            'seo_meta_title',
            __( 'Page title', 'chic-checkout' ),
            array($this, 'render_seo_meta_title_field'),
            self::PAGE_SLUG . '_seo',
            'chic_tab_seo'
        );
        add_settings_field(
            'seo_meta_description',
            __( 'Meta description', 'chic-checkout' ),
            array($this, 'render_seo_meta_description_field'),
            self::PAGE_SLUG . '_seo',
            'chic_tab_seo'
        );
        // --- Onglet Intégrations ---
        add_settings_section(
            'chic_tab_integrations',
            '',
            '__return_false',
            self::PAGE_SLUG . '_integrations'
        );
        add_settings_field(
            'integrations',
            __( 'Third-party integrations', 'chic-checkout' ),
            array($this, 'render_integrations_field'),
            self::PAGE_SLUG . '_integrations',
            'chic_tab_integrations'
        );
        add_settings_field(
            'payment_support',
            __( 'Compatible payment methods', 'chic-checkout' ),
            array($this, 'render_payment_support_field'),
            self::PAGE_SLUG . '_integrations',
            'chic_tab_integrations'
        );
        // --- Onglet Nouveautés (lecture seule, voir Releases) ---
        add_settings_section(
            'chic_tab_news',
            '',
            '__return_false',
            self::PAGE_SLUG . '_news'
        );
        add_settings_field(
            'releases',
            __( 'Release notes', 'chic-checkout' ),
            array($this, 'render_releases_field'),
            self::PAGE_SLUG . '_news',
            'chic_tab_news'
        );
        // --- Onglet Support : forum (gratuit) ou e-mail, signalement de bugs et accès
        // support temporaire (Pro) ---
        add_settings_section(
            'chic_tab_support',
            '',
            '__return_false',
            self::PAGE_SLUG . '_support'
        );
        add_settings_field(
            'support_contact',
            __( 'Get help', 'chic-checkout' ),
            array($this, 'render_support_contact_field'),
            self::PAGE_SLUG . '_support',
            'chic_tab_support'
        );
        // --- Onglet Tracking ---
        add_settings_section(
            'chic_tab_tracking',
            '',
            '__return_false',
            self::PAGE_SLUG . '_tracking'
        );
        add_settings_field(
            'tracking_ga4_enabled',
            __( 'Google Analytics 4', 'chic-checkout' ),
            array($this, 'render_tracking_ga4_field'),
            self::PAGE_SLUG . '_tracking',
            'chic_tab_tracking'
        );
        add_settings_field(
            'tracking_debug_mode',
            __( 'Debug mode', 'chic-checkout' ),
            array($this, 'render_tracking_debug_field'),
            self::PAGE_SLUG . '_tracking',
            'chic_tab_tracking'
        );
    }

    /**
     * @param mixed $value
     */
    public function sanitize( $value ) : array {
        $value = ( is_array( $value ) ? $value : array() );
        $clean = array(
            'logo_id'                         => ( isset( $value['logo_id'] ) ? absint( $value['logo_id'] ) : 0 ),
            'logo_text'                       => sanitize_text_field( $value['logo_text'] ?? '' ),
            'field_style'                     => ( in_array( $value['field_style'] ?? '', array('boxed', 'underline'), true ) ? $value['field_style'] : 'boxed' ),
            'order_summary_label'             => ( sanitize_text_field( $value['order_summary_label'] ?? '' ) ?: __( 'Order summary', 'chic-checkout' ) ),
            'show_stepper'                    => !empty( $value['show_stepper'] ),
            'step_name_1'                     => ( sanitize_text_field( $value['step_name_1'] ?? '' ) ?: __( 'Sign-in', 'chic-checkout' ) ),
            'step_name_2'                     => ( sanitize_text_field( $value['step_name_2'] ?? '' ) ?: __( 'Shipping', 'chic-checkout' ) ),
            'step_name_3'                     => ( sanitize_text_field( $value['step_name_3'] ?? '' ) ?: __( 'Payment', 'chic-checkout' ) ),
            'step_numbering'                  => !empty( $value['step_numbering'] ),
            'cta_billing_label'               => ( sanitize_text_field( $value['cta_billing_label'] ?? '' ) ?: __( 'Continue', 'chic-checkout' ) ),
            'cta_payment_label'               => ( sanitize_text_field( $value['cta_payment_label'] ?? '' ) ?: __( 'Pay', 'chic-checkout' ) ),
            'show_terms_checkbox'             => !empty( $value['show_terms_checkbox'] ),
            'terms_checkbox_label'            => ( sanitize_text_field( $value['terms_checkbox_label'] ?? '' ) ?: __( 'I have read and accept the site’s [terms and conditions of sale].', 'chic-checkout' ) ),
            'progressive_shipping_form'       => !empty( $value['progressive_shipping_form'] ),
            'google_places_api_key'           => sanitize_text_field( $value['google_places_api_key'] ?? '' ),
            'free_shipping_label'             => ( sanitize_text_field( $value['free_shipping_label'] ?? '' ) ?: _x( 'Free', 'shipping price', 'chic-checkout' ) ),
            'cta_shipping_address_label'      => ( sanitize_text_field( $value['cta_shipping_address_label'] ?? '' ) ?: __( 'Continue', 'chic-checkout' ) ),
            'cta_shipping_method_label'       => ( sanitize_text_field( $value['cta_shipping_method_label'] ?? '' ) ?: __( 'Continue', 'chic-checkout' ) ),
            'shipping_lead_times'             => array_filter( array_map( 'sanitize_text_field', (array) ($value['shipping_lead_times'] ?? array()) ) ),
            'back_label'                      => ( sanitize_text_field( $value['back_label'] ?? '' ) ?: __( 'Cart', 'chic-checkout' ) ),
            'back_target'                     => ( in_array( $value['back_target'] ?? '', array('default', 'custom'), true ) ? $value['back_target'] : 'default' ),
            'back_custom_url'                 => esc_url_raw( $value['back_custom_url'] ?? '' ),
            'login_intro_title'               => sanitize_text_field( $value['login_intro_title'] ?? '' ),
            'login_intro_text'                => sanitize_textarea_field( $value['login_intro_text'] ?? '' ),
            'cta_login_email_label'           => ( sanitize_text_field( $value['cta_login_email_label'] ?? '' ) ?: __( 'Continue', 'chic-checkout' ) ),
            'cta_login_password_label'        => ( sanitize_text_field( $value['cta_login_password_label'] ?? '' ) ?: __( 'Sign in', 'chic-checkout' ) ),
            'cta_login_guest_label'           => ( sanitize_text_field( $value['cta_login_guest_label'] ?? '' ) ?: __( 'Continue as guest', 'chic-checkout' ) ),
            'cta_login_register_label'        => ( sanitize_text_field( $value['cta_login_register_label'] ?? '' ) ?: __( 'Create my account', 'chic-checkout' ) ),
            'contact_style'                   => ( in_array( $value['contact_style'] ?? '', array('icon', 'icon-filled', 'text'), true ) ? $value['contact_style'] : 'icon' ),
            'contact_label'                   => ( sanitize_text_field( $value['contact_label'] ?? '' ) ?: __( 'Contact', 'chic-checkout' ) ),
            'contact_popup_title'             => ( sanitize_text_field( $value['contact_popup_title'] ?? '' ) ?: __( 'Contact us', 'chic-checkout' ) ),
            'contact_popup_text'              => sanitize_textarea_field( $value['contact_popup_text'] ?? '' ),
            'contact_page_enabled'            => !empty( $value['contact_page_enabled'] ),
            'contact_page_url'                => esc_url_raw( $value['contact_page_url'] ?? '' ),
            'contact_email_enabled'           => !empty( $value['contact_email_enabled'] ),
            'contact_email_address'           => sanitize_email( $value['contact_email_address'] ?? '' ),
            'contact_whatsapp_enabled'        => !empty( $value['contact_whatsapp_enabled'] ),
            'contact_whatsapp_number'         => sanitize_text_field( $value['contact_whatsapp_number'] ?? '' ),
            'contact_phone_enabled'           => !empty( $value['contact_phone_enabled'] ),
            'contact_phone_number'            => sanitize_text_field( $value['contact_phone_number'] ?? '' ),
            'contact_phone_days'              => $this->sanitize_weekdays( $value['contact_phone_days'] ?? array() ),
            'contact_phone_start'             => $this->sanitize_time( $value['contact_phone_start'] ?? '' ),
            'contact_phone_end'               => $this->sanitize_time( $value['contact_phone_end'] ?? '' ),
            'footer_links'                    => $this->sanitize_footer_links( $value['footer_links'] ?? array() ),
            'footer_contrast_toggle_enabled'  => !empty( $value['footer_contrast_toggle_enabled'] ),
            'footer_contrast_toggle_label'    => ( sanitize_text_field( $value['footer_contrast_toggle_label'] ?? '' ) ?: __( 'High contrast', 'chic-checkout' ) ),
            'reassurance_items'               => $this->sanitize_reassurance_items( $value['reassurance_items'] ?? array() ),
            'reassurance_mobile_enabled'      => !empty( $value['reassurance_mobile_enabled'] ),
            'thankyou_intro_text'             => ( sanitize_text_field( $value['thankyou_intro_text'] ?? '' ) ?: __( 'Thank you for your order, {first_name}!', 'chic-checkout' ) ),
            'thankyou_show_delivery_estimate' => !empty( $value['thankyou_show_delivery_estimate'] ),
            'thankyou_back_label'             => ( sanitize_text_field( $value['thankyou_back_label'] ?? '' ) ?: __( 'Continue shopping', 'chic-checkout' ) ),
            'thankyou_back_target'            => ( in_array( $value['thankyou_back_target'] ?? '', array('default', 'custom'), true ) ? $value['thankyou_back_target'] : 'default' ),
            'thankyou_back_custom_url'        => esc_url_raw( $value['thankyou_back_custom_url'] ?? '' ),
            'cart_back_target'                => ( in_array( $value['cart_back_target'] ?? '', array('last_product', 'shop', 'custom'), true ) ? $value['cart_back_target'] : 'shop' ),
            'cart_back_custom_url'            => esc_url_raw( $value['cart_back_custom_url'] ?? '' ),
            'cart_back_label'                 => ( sanitize_text_field( $value['cart_back_label'] ?? '' ) ?: __( 'Continue shopping', 'chic-checkout' ) ),
            'empty_cart_text'                 => ( sanitize_text_field( $value['empty_cart_text'] ?? '' ) ?: __( 'Your cart is currently empty.', 'chic-checkout' ) ),
            'cart_payment_icons_enabled'      => !empty( $value['cart_payment_icons_enabled'] ),
            'cart_payment_icons_label'        => sanitize_text_field( $value['cart_payment_icons_label'] ?? '' ),
            'cart_promo_code_enabled'         => !empty( $value['cart_promo_code_enabled'] ),
            'cart_display'                    => ( in_array( $value['cart_display'] ?? '', array('page', 'panel'), true ) ? $value['cart_display'] : 'page' ),
            'cart_panel_style'                => ( in_array( $value['cart_panel_style'] ?? '', array('standard', 'solid', 'glass'), true ) ? $value['cart_panel_style'] : 'standard' ),
            'cart_panel_backdrop'             => ( in_array( $value['cart_panel_backdrop'] ?? '', array('darken', 'blur', 'none'), true ) ? $value['cart_panel_backdrop'] : 'darken' ),
            'cart_panel_width'                => ( in_array( (int) ($value['cart_panel_width'] ?? 0), array(420, 460, 520), true ) ? (int) $value['cart_panel_width'] : 460 ),
            'cart_panel_open_on_add'          => !empty( $value['cart_panel_open_on_add'] ),
            'cart_panel_item_tiles'           => !empty( $value['cart_panel_item_tiles'] ),
            'cart_panel_upsell_position'      => ( in_array( $value['cart_panel_upsell_position'] ?? '', array('below', 'left'), true ) ? $value['cart_panel_upsell_position'] : 'below' ),
            'cart_panel_upsell_icon'          => ( in_array( $value['cart_panel_upsell_icon'] ?? '', array('plus', 'bag'), true ) ? $value['cart_panel_upsell_icon'] : 'plus' ),
            'cart_panel_nudge'                => !empty( $value['cart_panel_nudge'] ),
            'cart_upsell_enabled'             => !empty( $value['cart_upsell_enabled'] ),
            'cart_upsell_title'               => ( sanitize_text_field( $value['cart_upsell_title'] ?? '' ) ?: __( 'You may also like', 'chic-checkout' ) ),
            'cart_upsell_count'               => min( 5, max( 3, absint( $value['cart_upsell_count'] ?? 4 ) ) ),
            'seo_noindex'                     => !empty( $value['seo_noindex'] ),
            'seo_nofollow'                    => !empty( $value['seo_nofollow'] ),
            'seo_meta_title'                  => sanitize_text_field( $value['seo_meta_title'] ?? '' ),
            'seo_meta_description'            => sanitize_textarea_field( $value['seo_meta_description'] ?? '' ),
            'tracking_debug_mode'             => !empty( $value['tracking_debug_mode'] ),
            'integrations'                    => $this->sanitize_integrations( $value['integrations'] ?? array() ),
        );
        // Version gratuite : les réglages d'une version Pro installée auparavant restent
        // enregistrés tels quels (ignorés ici, repris si la version Pro revient).
        return array_merge( array_intersect_key( self::stored(), array_flip( self::PRO_KEYS ) ), $clean );
    }

    /**
     * Interrupteur d'une intégration dont le plugin n'est pas détecté : grisé, donc
     * absent du formulaire envoyé — on garde la valeur enregistrée plutôt que de
     * l'éteindre, pour qu'elle reprenne telle quelle si le plugin est réactivé.
     *
     * @param mixed $raw
     * @return array<string, bool>
     */
    private function sanitize_integrations( $raw ) : array {
        $raw = ( is_array( $raw ) ? $raw : array() );
        $previous = self::stored()['integrations'];
        $result = array();
        $shown = Integrations::definitions();
        foreach ( Integrations::keys() as $key ) {
            // Absente de l'écran (plugin tiers non détecté) : valeur conservée.
            $result[$key] = ( isset( $shown[$key] ) && Integrations::is_detected( $key ) ? !empty( $raw[$key] ) : !empty( $previous[$key] ) );
        }
        // Intégrations d'une autre édition (version Pro installée auparavant) : conservées.
        return array_merge( ( is_array( $previous ) ? $previous : array() ), $result );
    }

    /**
     * @param mixed $raw
     * @return array<int, array{icon_type: string, icon_preset: string, icon_id: int, title: string, text: string, link_url: string, show_payment_icons: bool}>
     */
    private function sanitize_reassurance_items( $raw ) : array {
        $raw = ( is_array( $raw ) ? array_values( $raw ) : array() );
        $result = array();
        foreach ( array_slice( $raw, 0, self::REASSURANCE_ITEMS_MAX ) as $row ) {
            $row = ( is_array( $row ) ? $row : array() );
            $icon_type = ( 'preset' === ($row['icon_type'] ?? '') ? 'preset' : 'custom' );
            $result[] = array(
                'icon_type'          => $icon_type,
                'icon_preset'        => ( array_key_exists( $row['icon_preset'] ?? '', self::reassurance_icon_presets() ) ? $row['icon_preset'] : '' ),
                'icon_id'            => ( isset( $row['icon_id'] ) ? absint( $row['icon_id'] ) : 0 ),
                'title'              => mb_substr( sanitize_text_field( $row['title'] ?? '' ), 0, self::REASSURANCE_TITLE_MAX_LENGTH ),
                'text'               => mb_substr( sanitize_textarea_field( $row['text'] ?? '' ), 0, self::REASSURANCE_TEXT_MAX_LENGTH ),
                'link_url'           => esc_url_raw( $row['link_url'] ?? '' ),
                'show_payment_icons' => !empty( $row['show_payment_icons'] ),
            );
        }
        return $result;
    }

    /**
     * @param mixed $raw
     * @return int[] jours ISO (1-7) uniques, triés.
     */
    private function sanitize_weekdays( $raw ) : array {
        $raw = ( is_array( $raw ) ? $raw : array() );
        $days = array_values( array_unique( array_map( 'absint', $raw ) ) );
        $days = array_values( array_filter( $days, fn( $day ) => $day >= 1 && $day <= 7 ) );
        sort( $days );
        return $days;
    }

    /**
     * @param mixed $raw
     * @return string Heure au format HH:MM, ou '' si invalide/absente.
     */
    private function sanitize_time( $raw ) : string {
        $raw = ( is_string( $raw ) ? $raw : '' );
        return ( preg_match( '/^([01]\\d|2[0-3]):[0-5]\\d$/', $raw ) ? $raw : '' );
    }

    /**
     * @param mixed $raw
     * @return array<int, array{label: string, type: string, page_id: int, custom_url: string}>
     */
    private function sanitize_footer_links( $raw ) : array {
        $raw = ( is_array( $raw ) ? array_values( $raw ) : array() );
        $result = array();
        foreach ( array_slice( $raw, 0, self::FOOTER_LINKS_MAX ) as $row ) {
            $row = ( is_array( $row ) ? $row : array() );
            $result[] = array(
                'label'      => sanitize_text_field( $row['label'] ?? '' ),
                'type'       => ( in_array( $row['type'] ?? '', array('page', 'custom'), true ) ? $row['type'] : 'page' ),
                'page_id'    => ( isset( $row['page_id'] ) ? absint( $row['page_id'] ) : 0 ),
                'custom_url' => esc_url_raw( $row['custom_url'] ?? '' ),
            );
        }
        return $result;
    }

    /**
     * Champ media picker générique (logo, icône contact...) réutilisé par admin-settings.js
     * via les classes .chic-media-* plutôt que dupliquer le JS par champ.
     */
    /**
     * Champ image (bibliothèque de médias). $hint est obligatoire : chaque image proposée
     * dans les réglages indique son format et sa taille conseillés, d'après la façon dont
     * elle est réellement affichée (taille, recadrage).
     */
    private function render_media_field(
        string $field_key,
        int $attachment_id,
        string $picker_title,
        string $button_label,
        string $hint
    ) : void {
        $image_url = ( $attachment_id ? wp_get_attachment_image_url( $attachment_id, 'medium' ) : '' );
        ?>
		<div class="chic-media-field">
			<img
				class="chic-media-preview"
				src="<?php 
        echo esc_url( $image_url );
        ?>"
				style="max-width:150px;display:<?php 
        echo ( $image_url ? 'block' : 'none' );
        ?>;margin-bottom:10px;"
				alt=""
			/>
			<input
				type="hidden"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[<?php 
        echo esc_attr( $field_key );
        ?>]"
				value="<?php 
        echo esc_attr( (string) $attachment_id );
        ?>"
				class="chic-media-id"
			/>
			<button type="button" class="button chic-media-select" data-title="<?php 
        echo esc_attr( $picker_title );
        ?>">
				<?php 
        echo esc_html( $button_label );
        ?>
			</button>
			<button
				type="button"
				class="button chic-media-remove"
				style="<?php 
        echo ( $image_url ? '' : 'display:none;' );
        ?>"
			>
				<?php 
        esc_html_e( 'Remove', 'chic-checkout' );
        ?>
			</button>
			<p class="description chic-media-hint" style="margin-top:6px;"><?php 
        echo esc_html( $hint );
        ?></p>
		</div>
		<?php 
    }

    public function render_logo_field() : void {
        $settings = self::stored();
        $this->render_media_field(
            'logo_id',
            (int) $settings['logo_id'],
            __( 'Choose a logo', 'chic-checkout' ),
            __( 'Choose a logo', 'chic-checkout' ),
            __( 'Recommended format: PNG with a transparent background (or SVG if your site allows it), 64 px high, any width (displayed 32 px high, doubled for high-resolution screens). Under 100 KB. A single logo for all screen sizes.', 'chic-checkout' )
        );
    }

    public function render_logo_text_field() : void {
        $settings = self::stored();
        ?>
		<input
			type="text"
			class="regular-text"
			name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[logo_text]"
			value="<?php 
        echo esc_attr( $settings['logo_text'] );
        ?>"
			placeholder="<?php 
        echo esc_attr( get_bloginfo( 'name' ) );
        ?>"
		/>
		<p class="description">
			<?php 
        esc_html_e( 'Used if no logo is chosen above. E.g. your brand name, or a message like "Complete my order". If left empty, the name or logo already set in WordPress (Settings > General / Customize) is used automatically.', 'chic-checkout' );
        ?>
		</p>
		<?php 
    }

    public function render_order_summary_label_field() : void {
        $settings = self::stored();
        ?>
		<input
			type="text"
			class="regular-text"
			name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[order_summary_label]"
			value="<?php 
        echo esc_attr( $settings['order_summary_label'] );
        ?>"
			placeholder="<?php 
        esc_attr_e( 'Order summary', 'chic-checkout' );
        ?>"
		/>
		<p class="description">
			<?php 
        esc_html_e( 'Shown collapsed, before the customer expands the order details.', 'chic-checkout' );
        ?>
		</p>
		<?php 
    }

    public function render_show_stepper_field() : void {
        $settings = self::stored();
        ?>
		<label>
			<input
				type="checkbox"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[show_stepper]"
				value="1"
				<?php 
        checked( $settings['show_stepper'] );
        ?>
			/>
			<?php 
        esc_html_e( 'Show the progress bar (steps)', 'chic-checkout' );
        ?>
		</label>
		<p class="description">
			<?php 
        esc_html_e( 'Other stepper layouts (choice of templates) may be offered here later.', 'chic-checkout' );
        ?>
		</p>
		<?php 
    }

    public function render_step_numbering_field() : void {
        $settings = self::stored();
        ?>
		<label>
			<input
				type="checkbox"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[step_numbering]"
				value="1"
				<?php 
        checked( $settings['step_numbering'] );
        ?>
			/>
			<?php 
        esc_html_e( 'Number the steps (e.g. "1 - Sign in")', 'chic-checkout' );
        ?>
		</label>
		<?php 
    }

    /**
     * @param array{index:int,default:string} $args
     */
    public function render_step_name_field( array $args ) : void {
        $settings = self::stored();
        $key = 'step_name_' . $args['index'];
        ?>
		<input
			type="text"
			class="regular-text"
			name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[<?php 
        echo esc_attr( $key );
        ?>]"
			value="<?php 
        echo esc_attr( $settings[$key] );
        ?>"
			placeholder="<?php 
        echo esc_attr( $args['default'] );
        ?>"
		/>
		<?php 
    }

    /**
     * Champ texte générique pour les libellés de boutons CTA, réutilisé par les
     * render_cta_*_label_field() ci-dessous plutôt que de dupliquer le même markup.
     * L'affichage final (frontend) force toujours une casse "Première lettre en
     * majuscule, reste en minuscule" quoi que l'admin saisisse ici — jamais de tout
     * en majuscule dans les CTA (voir toSentenceCase côté React).
     */
    private function render_cta_label_field( string $field_key, string $placeholder ) : void {
        $settings = self::stored();
        ?>
		<input
			type="text"
			class="regular-text"
			name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[<?php 
        echo esc_attr( $field_key );
        ?>]"
			value="<?php 
        echo esc_attr( $settings[$field_key] );
        ?>"
			placeholder="<?php 
        echo esc_attr( $placeholder );
        ?>"
		/>
		<?php 
    }

    public function render_cta_billing_label_field() : void {
        $this->render_cta_label_field( 'cta_billing_label', __( 'Continue', 'chic-checkout' ) );
    }

    public function render_cta_payment_label_field() : void {
        $this->render_cta_label_field( 'cta_payment_label', __( 'Pay', 'chic-checkout' ) );
    }

    public function render_show_terms_checkbox_field() : void {
        $settings = self::stored();
        ?>
		<label>
			<input
				type="checkbox"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[show_terms_checkbox]"
				value="1"
				<?php 
        checked( $settings['show_terms_checkbox'] );
        ?>
			/>
			<?php 
        esc_html_e( 'Show a terms and conditions checkbox before the payment button', 'chic-checkout' );
        ?>
		</label>
		<p class="description">
			<?php 
        esc_html_e( 'The content expanded on click automatically uses the "Terms and conditions" page set in WooCommerce Settings > Advanced > Pages. If no page is set, the checkbox is not shown.', 'chic-checkout' );
        ?>
		</p>
		<?php 
        // Même condition que l'affichage au checkout (Assets::resolve_terms_checkbox()) :
        // une case cochée ici mais absente du checkout, sans explication, passait pour un bug.
        $terms_page_id = ( function_exists( 'wc_terms_and_conditions_page_id' ) ? wc_terms_and_conditions_page_id() : 0 );
        $terms_page = ( $terms_page_id ? get_post( $terms_page_id ) : null );
        if ( !$terms_page || 'publish' !== $terms_page->post_status || !$terms_page->post_content ) {
            ?>
			<div class="notice notice-warning inline" style="margin:10px 0 0;padding:8px 12px;">
				<p style="margin:0;">
					<strong><?php 
            esc_html_e( 'The terms checkbox is not showing at checkout:', 'chic-checkout' );
            ?></strong>
					<?php 
            echo ( $terms_page ? esc_html__( 'the terms page chosen in WooCommerce is not published or is empty.', 'chic-checkout' ) : esc_html__( 'no terms page is chosen in WooCommerce.', 'chic-checkout' ) );
            ?>
					<a href="<?php 
            echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=advanced' ) );
            ?>"><?php 
            esc_html_e( 'Choose the terms page (WooCommerce → Settings → Advanced)', 'chic-checkout' );
            ?></a>
				</p>
			</div>
			<?php 
        }
    }

    public function render_terms_checkbox_label_field() : void {
        $settings = self::stored();
        ?>
		<input
			type="text"
			class="large-text"
			name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[terms_checkbox_label]"
			value="<?php 
        echo esc_attr( $settings['terms_checkbox_label'] );
        ?>"
		/>
		<p class="description">
			<?php 
        esc_html_e( 'The text in square brackets becomes a clickable link that expands the terms page content below.', 'chic-checkout' );
        ?>
		</p>
		<?php 
    }

    /**
     * Purement informatif (pas un réglage) : la sélection de point relais elle-même se
     * configure entièrement dans Boxtal Connect / La Poste Pro Expéditions (identifiants,
     * réseau de points...), voir Assets::maybe_enqueue_boxtal_connect() et
     * maybe_enqueue_laposte() côté code — ce plugin se contente d'afficher leur widget
     * dans le checkout une fois la méthode de livraison activée sur une zone.
     */
    public function render_shipping_pickup_points_info_field() : void {
        ?>
		<p class="description" style="margin-top:4px;">
			<?php 
        esc_html_e( 'This plugin automatically shows the pickup point selector in the checkout as soon as one of these plugins is installed, active, and its shipping method enabled in a zone (WooCommerce Settings > Shipping):', 'chic-checkout' );
        ?>
		</p>
		<ul style="list-style:disc;margin-left:1.2em;">
			<li>
				<a href="https://wordpress.org/plugins/boxtal-connect/" target="_blank" rel="noopener noreferrer">Boxtal Connect</a>
				— <?php 
        esc_html_e( 'Mondial Relay, Chronopost, UPS pickup points...', 'chic-checkout' );
        ?>
			</li>
			<li>
				<a href="https://wordpress.org/plugins/la-poste-pro-expeditions-woocommerce/" target="_blank" rel="noopener noreferrer">La Poste Pro Expéditions</a>
				— <?php 
        esc_html_e( 'La Poste / Colissimo pickup points', 'chic-checkout' );
        ?>
			</li>
		</ul>
		<p class="description">
			<?php 
        esc_html_e( 'Nothing to configure here: credentials, pickup point network, rates... are all set in these plugins themselves.', 'chic-checkout' );
        ?>
		</p>
		<?php 
    }

    public function render_progressive_shipping_form_field() : void {
        $settings = self::stored();
        ?>
		<label>
			<input
				type="checkbox"
				id="chic-progressive-form"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[progressive_shipping_form]"
				value="1"
				<?php 
        checked( $settings['progressive_shipping_form'] );
        ?>
			/>
			<?php 
        esc_html_e( 'Only show first name, last name, country and address at first', 'chic-checkout' );
        ?>
		</label>
		<p class="description">
			<?php 
        esc_html_e( 'Guides the customer step by step and reduces the risk of abandonment by only showing the essentials at first. The rest (address line 2, city, postcode, phone) expands via an "Enter my address manually" button, or automatically if the customer picks a Google suggestion (see below).', 'chic-checkout' );
        ?>
		</p>
		<?php 
    }

    public function render_google_places_api_key_field() : void {
        $settings = self::stored();
        ?>
		<input
			type="text"
			class="regular-text"
			name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[google_places_api_key]"
			value="<?php 
        echo esc_attr( $settings['google_places_api_key'] );
        ?>"
			placeholder="AIza..."
		/>
		<p class="description">
			<?php 
        esc_html_e( 'Enables address autocomplete (progressive form mode only). Without a key, the address field stays a regular text field.', 'chic-checkout' );
        ?>
			<br />
			<?php 
        esc_html_e( 'This key is meant to be visible on the client side (normal for this API) — restrict it by HTTP referrer in the Google Cloud Console.', 'chic-checkout' );
        ?>
		</p>
		<?php 
    }

    public function render_free_shipping_label_field() : void {
        $settings = self::stored();
        ?>
		<input
			type="text"
			class="regular-text"
			name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[free_shipping_label]"
			value="<?php 
        echo esc_attr( $settings['free_shipping_label'] );
        ?>"
			placeholder="<?php 
        echo esc_attr_x( 'Free', 'shipping price', 'chic-checkout' );
        ?>"
		/>
		<p class="description">
			<?php 
        esc_html_e( 'Text shown instead of the price when a shipping method is free (0).', 'chic-checkout' );
        ?>
		</p>
		<?php 
    }

    public function render_cta_shipping_address_label_field() : void {
        $this->render_cta_label_field( 'cta_shipping_address_label', __( 'Continue', 'chic-checkout' ) );
    }

    public function render_cta_shipping_method_label_field() : void {
        $this->render_cta_label_field( 'cta_shipping_method_label', __( 'Continue', 'chic-checkout' ) );
    }

    public function render_shipping_lead_times_field() : void {
        $settings = self::stored();
        $methods = Shipping_Lead_Time::get_configured_methods();
        if ( !$methods ) {
            ?>
			<p class="description">
				<?php 
            esc_html_e( 'No active shipping method yet (WooCommerce Settings > Shipping).', 'chic-checkout' );
            ?>
			</p>
			<?php 
            return;
        }
        foreach ( $methods as $method ) {
            $field_name = sprintf( '%s[shipping_lead_times][%d]', self::OPTION_KEY, $method['instance_id'] );
            $value = $settings['shipping_lead_times'][$method['instance_id']] ?? '';
            ?>
			<p style="margin: 0 0 10px;">
				<label style="display:block;font-weight:600;margin-bottom:4px;">
					<?php 
            echo esc_html( $method['zone_name'] . ' — ' . $method['method_title'] );
            ?>
				</label>
				<input
					type="text"
					class="regular-text"
					name="<?php 
            echo esc_attr( $field_name );
            ?>"
					value="<?php 
            echo esc_attr( $value );
            ?>"
					placeholder="<?php 
            esc_attr_e( 'e.g. 6-8 days', 'chic-checkout' );
            ?>"
				/>
			</p>
			<?php 
        }
        ?>
		<p class="description">
			<?php 
        esc_html_e( 'Free text shown as is below the shipping method name (no date calculation). Leave empty to show nothing.', 'chic-checkout' );
        ?>
		</p>
		<?php 
    }

    public function render_back_label_field() : void {
        $settings = self::stored();
        ?>
		<input
			type="text"
			class="regular-text"
			name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[back_label]"
			value="<?php 
        echo esc_attr( $settings['back_label'] );
        ?>"
			placeholder="<?php 
        esc_attr_e( 'Cart', 'chic-checkout' );
        ?>"
		/>
		<?php 
        if ( 'panel' === $settings['cart_display'] ) {
            ?>
			<p class="description"><?php 
            esc_html_e( 'Side panel cart: unless a custom address is set, this button becomes “Continue shopping” and goes where the same cart button goes (Cart › General › Back arrow).', 'chic-checkout' );
            ?></p>
		<?php 
        }
        ?>
		<?php 
    }

    public function render_back_target_field() : void {
        $settings = self::stored();
        ?>
		<label style="display:block;margin-bottom:8px;">
			<input
				type="radio"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[back_target]"
				value="default"
				<?php 
        checked( $settings['back_target'], 'default' );
        ?>
			/>
			<?php 
        esc_html_e( 'Default WooCommerce cart page', 'chic-checkout' );
        ?>
		</label>
		<label style="display:flex;align-items:center;gap:8px;">
			<input
				type="radio"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[back_target]"
				value="custom"
				<?php 
        checked( $settings['back_target'], 'custom' );
        ?>
			/>
			<?php 
        esc_html_e( 'Custom URL:', 'chic-checkout' );
        ?>
			<input
				type="url"
				class="regular-text"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[back_custom_url]"
				value="<?php 
        echo esc_attr( $settings['back_custom_url'] );
        ?>"
				placeholder="https://..."
			/>
		</label>
		<?php 
    }

    public function render_login_intro_title_field() : void {
        $settings = self::stored();
        ?>
		<input
			type="text"
			class="regular-text"
			name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[login_intro_title]"
			value="<?php 
        echo esc_attr( $settings['login_intro_title'] );
        ?>"
			placeholder="<?php 
        esc_attr_e( 'Sign-in', 'chic-checkout' );
        ?>"
		/>
		<p class="description">
			<?php 
        esc_html_e( 'Shown above the email field. Empty = "Sign in".', 'chic-checkout' );
        ?>
		</p>
		<?php 
    }

    public function render_login_intro_text_field() : void {
        $settings = self::stored();
        ?>
		<textarea
			class="large-text"
			rows="3"
			name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[login_intro_text]"
			placeholder="<?php 
        esc_attr_e( 'Sign in to continue with your order.', 'chic-checkout' );
        ?>"
		><?php 
        echo esc_textarea( $settings['login_intro_text'] );
        ?></textarea>
		<?php 
    }

    public function render_cta_login_email_label_field() : void {
        $this->render_cta_label_field( 'cta_login_email_label', __( 'Continue', 'chic-checkout' ) );
    }

    public function render_cta_login_password_label_field() : void {
        $this->render_cta_label_field( 'cta_login_password_label', __( 'Sign in', 'chic-checkout' ) );
    }

    public function render_cta_login_guest_label_field() : void {
        $this->render_cta_label_field( 'cta_login_guest_label', __( 'Continue as guest', 'chic-checkout' ) );
    }

    public function render_cta_login_register_label_field() : void {
        $this->render_cta_label_field( 'cta_login_register_label', __( 'Create my account', 'chic-checkout' ) );
    }

    /** Champs du checkout, du panier et de la page de confirmation : encadrés ou soulignés. */
    public function render_field_style_field() : void {
        $settings = self::stored();
        $options = array(
            'boxed'     => __( 'Boxed: border all around the field', 'chic-checkout' ),
            'underline' => __( 'Underlined: a single line below the field, cleaner', 'chic-checkout' ),
        );
        foreach ( $options as $value => $option_label ) {
            ?>
			<label style="display:block;margin-bottom:6px;">
				<input
					type="radio"
					name="<?php 
            echo esc_attr( self::OPTION_KEY );
            ?>[field_style]"
					value="<?php 
            echo esc_attr( $value );
            ?>"
					<?php 
            checked( $settings['field_style'], $value );
            ?>
				/>
				<?php 
            echo esc_html( $option_label );
            ?>
			</label>
			<?php 
        }
    }

    public function render_contact_style_field() : void {
        $settings = self::stored();
        $options = array(
            'icon'        => __( 'Simple icon', 'chic-checkout' ),
            'icon-filled' => __( 'Icon with background', 'chic-checkout' ),
            'text'        => __( 'Text spelled out', 'chic-checkout' ),
        );
        foreach ( $options as $value => $option_label ) {
            ?>
			<label style="display:block;margin-bottom:6px;">
				<input
					type="radio"
					name="<?php 
            echo esc_attr( self::OPTION_KEY );
            ?>[contact_style]"
					value="<?php 
            echo esc_attr( $value );
            ?>"
					<?php 
            checked( $settings['contact_style'], $value );
            ?>
				/>
				<?php 
            echo esc_html( $option_label );
            ?>
			</label>
			<?php 
        }
    }

    public function render_contact_label_field() : void {
        $settings = self::stored();
        ?>
		<input
			type="text"
			class="regular-text"
			name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[contact_label]"
			value="<?php 
        echo esc_attr( $settings['contact_label'] );
        ?>"
			placeholder="<?php 
        esc_attr_e( 'Contact', 'chic-checkout' );
        ?>"
		/>
		<p class="description">
			<?php 
        esc_html_e( 'Shown as is in \'text\' mode, used as a tooltip in icon mode.', 'chic-checkout' );
        ?>
		</p>
		<?php 
    }

    public function render_contact_popup_content_field() : void {
        $settings = self::stored();
        ?>
		<p>
			<label>
				<?php 
        esc_html_e( 'Title', 'chic-checkout' );
        ?><br />
				<input
					type="text"
					class="regular-text"
					name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[contact_popup_title]"
					value="<?php 
        echo esc_attr( $settings['contact_popup_title'] );
        ?>"
					placeholder="<?php 
        esc_attr_e( 'Contact us', 'chic-checkout' );
        ?>"
				/>
			</label>
		</p>
		<p>
			<label>
				<?php 
        esc_html_e( 'Text (optional)', 'chic-checkout' );
        ?><br />
				<textarea
					class="large-text"
					rows="2"
					name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[contact_popup_text]"
					placeholder="<?php 
        esc_attr_e( 'e.g. You can contact us via WhatsApp or by phone, and through the contact form', 'chic-checkout' );
        ?>"
				><?php 
        echo esc_textarea( $settings['contact_popup_text'] );
        ?></textarea>
			</label>
		</p>
		<p class="description">
			<?php 
        esc_html_e( 'Shown at the top of the contact window, if at least two channels are enabled below.', 'chic-checkout' );
        ?>
		</p>
		<?php 
    }

    public function render_contact_channels_field() : void {
        $settings = self::stored();
        ?>
		<table class="chic-contact-channels">
			<tr>
				<td>
					<label>
						<input
							type="checkbox"
							name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[contact_page_enabled]"
							value="1"
							<?php 
        checked( $settings['contact_page_enabled'] );
        ?>
						/>
						<?php 
        esc_html_e( 'Contact page', 'chic-checkout' );
        ?>
					</label>
				</td>
				<td>
					<input
						type="url"
						class="regular-text"
						name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[contact_page_url]"
						value="<?php 
        echo esc_attr( $settings['contact_page_url'] );
        ?>"
						placeholder="https://.../contact"
					/>
				</td>
			</tr>
			<tr>
				<td>
					<label>
						<input
							type="checkbox"
							name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[contact_email_enabled]"
							value="1"
							<?php 
        checked( $settings['contact_email_enabled'] );
        ?>
						/>
						<?php 
        esc_html_e( 'Email', 'chic-checkout' );
        ?>
					</label>
				</td>
				<td>
					<input
						type="email"
						class="regular-text"
						name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[contact_email_address]"
						value="<?php 
        echo esc_attr( $settings['contact_email_address'] );
        ?>"
						placeholder="contact@exemple.com"
					/>
				</td>
			</tr>
			<tr>
				<td>
					<label>
						<input
							type="checkbox"
							name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[contact_whatsapp_enabled]"
							value="1"
							<?php 
        checked( $settings['contact_whatsapp_enabled'] );
        ?>
						/>
						<?php 
        esc_html_e( 'WhatsApp', 'chic-checkout' );
        ?>
					</label>
				</td>
				<td>
					<input
						type="text"
						class="regular-text"
						name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[contact_whatsapp_number]"
						value="<?php 
        echo esc_attr( $settings['contact_whatsapp_number'] );
        ?>"
						placeholder="+33612345678"
					/>
				</td>
			</tr>
			<tr>
				<td>
					<label>
						<input
							type="checkbox"
							name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[contact_phone_enabled]"
							value="1"
							<?php 
        checked( $settings['contact_phone_enabled'] );
        ?>
						/>
						<?php 
        esc_html_e( 'Phone', 'chic-checkout' );
        ?>
					</label>
				</td>
				<td>
					<input
						type="text"
						class="regular-text"
						name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[contact_phone_number]"
						value="<?php 
        echo esc_attr( $settings['contact_phone_number'] );
        ?>"
						placeholder="+33612345678"
					/>
					<p class="description" style="margin:10px 0 4px;">
						<?php 
        esc_html_e( 'Availability days and hours (shown in the popup, with a green/red dot depending on availability when the customer opens the window):', 'chic-checkout' );
        ?>
					</p>
					<div style="display:flex;flex-wrap:wrap;gap:2px 12px;margin-bottom:8px;">
						<?php 
        foreach ( self::weekdays() as $day_number => $day_label ) {
            ?>
							<label style="white-space:nowrap;">
								<input
									type="checkbox"
									name="<?php 
            echo esc_attr( self::OPTION_KEY );
            ?>[contact_phone_days][]"
									value="<?php 
            echo esc_attr( $day_number );
            ?>"
									<?php 
            checked( in_array( $day_number, $settings['contact_phone_days'], true ) );
            ?>
								/>
								<?php 
            echo esc_html( mb_substr( $day_label, 0, 3 ) );
            ?>
							</label>
						<?php 
        }
        ?>
					</div>
					<label>
						<?php 
        esc_html_e( 'From', 'chic-checkout' );
        ?>
						<input
							type="time"
							name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[contact_phone_start]"
							value="<?php 
        echo esc_attr( $settings['contact_phone_start'] );
        ?>"
						/>
					</label>
					<label>
						<?php 
        esc_html_e( 'to', 'chic-checkout' );
        ?>
						<input
							type="time"
							name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[contact_phone_end]"
							value="<?php 
        echo esc_attr( $settings['contact_phone_end'] );
        ?>"
						/>
					</label>
				</td>
			</tr>
		</table>
		<p class="description">
			<?php 
        esc_html_e( 'If several channels are enabled, a window will let the customer choose. The chatbot will arrive in a future version.', 'chic-checkout' );
        ?>
		</p>
		<?php 
    }

    /**
     * Jusqu'à FOOTER_LINKS_MAX liens (CGV, mentions légales, politique de
     * confidentialité, politique de retour...), chacun soit vers une page WordPress
     * existante (toujours à jour si son URL change), soit vers un lien personnalisé
     * (page externe, PDF...). Lignes fixes plutôt qu'ajout/suppression dynamique —
     * même parti pris que le tableau des canaux de contact ci-dessus.
     */
    public function render_footer_links_field() : void {
        $settings = self::stored();
        $rows = $settings['footer_links'];
        $pages = get_pages( array(
            'post_status' => 'publish',
            'sort_column' => 'post_title',
        ) );
        ?>
		<p class="description">
			<?php 
        esc_html_e( 'Up to 5 links (terms and conditions, legal notice, privacy policy, returns policy...). A row with no page or link chosen is simply ignored. The footer is only shown if at least one link is set.', 'chic-checkout' );
        ?>
		</p>
		<table class="widefat chic-footer-links-table">
			<thead>
				<tr>
					<th><?php 
        esc_html_e( 'Display name', 'chic-checkout' );
        ?></th>
					<th><?php 
        esc_html_e( 'Type', 'chic-checkout' );
        ?></th>
					<th><?php 
        esc_html_e( 'Page or link', 'chic-checkout' );
        ?></th>
				</tr>
			</thead>
			<tbody>
				<?php 
        for ($index = 0; $index < self::FOOTER_LINKS_MAX; $index++) {
            ?>
					<?php 
            $row = $rows[$index] ?? array();
            $label = $row['label'] ?? '';
            $type = ( ($row['type'] ?? 'page') === 'custom' ? 'custom' : 'page' );
            $page_id = (int) ($row['page_id'] ?? 0);
            $custom_url = $row['custom_url'] ?? '';
            $name_base = sprintf( '%s[footer_links][%d]', self::OPTION_KEY, $index );
            ?>
					<tr class="chic-footer-link-row">
						<td>
							<input
								type="text"
								class="regular-text"
								name="<?php 
            echo esc_attr( $name_base );
            ?>[label]"
								value="<?php 
            echo esc_attr( $label );
            ?>"
								placeholder="<?php 
            esc_attr_e( 'e.g. Returns policy', 'chic-checkout' );
            ?>"
							/>
						</td>
						<td>
							<select class="chic-footer-link-type" name="<?php 
            echo esc_attr( $name_base );
            ?>[type]">
								<option value="page" <?php 
            selected( $type, 'page' );
            ?>><?php 
            esc_html_e( 'WordPress page', 'chic-checkout' );
            ?></option>
								<option value="custom" <?php 
            selected( $type, 'custom' );
            ?>><?php 
            esc_html_e( 'Custom link', 'chic-checkout' );
            ?></option>
							</select>
						</td>
						<td>
							<select
								class="chic-footer-link-page"
								name="<?php 
            echo esc_attr( $name_base );
            ?>[page_id]"
								style="<?php 
            echo ( 'page' === $type ? '' : 'display:none;' );
            ?>"
							>
								<option value="0">— <?php 
            esc_html_e( 'Choose a page', 'chic-checkout' );
            ?> —</option>
								<?php 
            foreach ( $pages as $page ) {
                ?>
									<option value="<?php 
                echo esc_attr( $page->ID );
                ?>" <?php 
                selected( $page_id, $page->ID );
                ?>>
										<?php 
                echo esc_html( $page->post_title );
                ?>
									</option>
								<?php 
            }
            ?>
							</select>
							<input
								type="url"
								class="regular-text chic-footer-link-custom"
								name="<?php 
            echo esc_attr( $name_base );
            ?>[custom_url]"
								value="<?php 
            echo esc_attr( $custom_url );
            ?>"
								placeholder="https://…"
								style="<?php 
            echo ( 'custom' === $type ? '' : 'display:none;' );
            ?>"
							/>
						</td>
					</tr>
				<?php 
        }
        ?>
			</tbody>
		</table>
		<?php 
    }

    public function render_footer_contrast_toggle_field() : void {
        $settings = self::stored();
        ?>
		<label>
			<input
				type="checkbox"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[footer_contrast_toggle_enabled]"
				value="1"
				<?php 
        checked( $settings['footer_contrast_toggle_enabled'] );
        ?>
			/>
			<?php 
        esc_html_e( 'Show the high contrast toggle in the footer', 'chic-checkout' );
        ?>
		</label>
		<p class="description" style="color:#b91c1c;">
			<?php 
        esc_html_e( 'Hiding it is not recommended: this toggle helps visually impaired customers, or those sensitive to strong contrast, use the checkout.', 'chic-checkout' );
        ?>
		</p>
		<p>
			<label for="chic-footer-contrast-toggle-label"><?php 
        esc_html_e( 'Displayed text', 'chic-checkout' );
        ?></label><br />
			<input
				type="text"
				id="chic-footer-contrast-toggle-label"
				class="regular-text"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[footer_contrast_toggle_label]"
				value="<?php 
        echo esc_attr( $settings['footer_contrast_toggle_label'] );
        ?>"
				placeholder="<?php 
        esc_attr_e( 'High contrast', 'chic-checkout' );
        ?>"
			/>
		</p>
		<?php 
    }

    public function render_reassurance_items_field() : void {
        $settings = self::stored();
        $rows = $settings['reassurance_items'];
        ?>
		<p class="description">
			<?php 
        printf( 
            /* translators: 1: max number of characters for the title, 2: for the text */
            esc_html__( 'Up to 4 blocks (e.g. Secure payment, Free shipping, Free returns, In-store pickup), shown in the order below (↑ ↓ arrows to change it). Title limited to %1$d characters, text to %2$d — beyond that, the layout breaks. A block without a title is ignored.', 'chic-checkout' ),
            (int) self::REASSURANCE_TITLE_MAX_LENGTH,
            (int) self::REASSURANCE_TEXT_MAX_LENGTH
         );
        ?>
		</p>
		<div class="chic-reassurance-items">
		<?php 
        for ($index = 0; $index < self::REASSURANCE_ITEMS_MAX; $index++) {
            ?>
			<?php 
            $row = $rows[$index] ?? array();
            $icon_type = ( ($row['icon_type'] ?? 'custom') === 'preset' ? 'preset' : 'custom' );
            $icon_preset = $row['icon_preset'] ?? '';
            $icon_id = (int) ($row['icon_id'] ?? 0);
            $title = $row['title'] ?? '';
            $text = $row['text'] ?? '';
            $link_url = $row['link_url'] ?? '';
            $name_base = sprintf( '%s[reassurance_items][%d]', self::OPTION_KEY, $index );
            ?>
			<div class="chic-reassurance-item-row" style="display:flex;gap:20px;padding:16px 0;border-top:1px solid #dcdcde;">
				<div style="flex:0 0 170px;">
					<p style="margin-top:0;display:flex;align-items:center;gap:6px;">
						<strong class="chic-reassurance-item-number" style="flex:1;">
							<?php 
            /* translators: %d: block position (1, 2, 3…) */
            echo esc_html( sprintf( __( 'Block %d', 'chic-checkout' ), $index + 1 ) );
            ?>
						</strong>
						<button type="button" class="button button-small chic-reassurance-item-up" aria-label="<?php 
            esc_attr_e( 'Move this block up', 'chic-checkout' );
            ?>">↑</button>
						<button type="button" class="button button-small chic-reassurance-item-down" aria-label="<?php 
            esc_attr_e( 'Move this block down', 'chic-checkout' );
            ?>">↓</button>
					</p>
					<?php 
            // Version gratuite : icônes prédéfinies seulement. L'image personnalisée
            // éventuellement choisie avec la version Pro reste enregistrée.
            $has_custom = false;
            if ( !$has_custom ) {
                $icon_type = 'preset';
                printf( '<input type="hidden" name="%1$s[icon_type]" value="preset" /><input type="hidden" name="%1$s[icon_id]" value="%2$d" />', esc_attr( $name_base ), (int) $icon_id );
            }
            ?>
					<div class="chic-reassurance-icon-preset" style="<?php 
            echo ( 'preset' === $icon_type ? '' : 'display:none;' );
            ?>">
						<select name="<?php 
            echo esc_attr( $name_base );
            ?>[icon_preset]">
							<option value="">— <?php 
            esc_html_e( 'Choose', 'chic-checkout' );
            ?> —</option>
							<?php 
            foreach ( self::reassurance_icon_presets() as $preset_key => $preset_label ) {
                ?>
								<option value="<?php 
                echo esc_attr( $preset_key );
                ?>" <?php 
                selected( $icon_preset, $preset_key );
                ?>>
									<?php 
                echo esc_html( $preset_label );
                ?>
								</option>
							<?php 
            }
            ?>
						</select>
					</div>
					<?php 
            ?>
				</div>
				<div style="flex:1;">
					<p>
						<label>
							<?php 
            esc_html_e( 'Title', 'chic-checkout' );
            ?>
							<input
								type="text"
								class="regular-text"
								maxlength="<?php 
            echo esc_attr( self::REASSURANCE_TITLE_MAX_LENGTH );
            ?>"
								name="<?php 
            echo esc_attr( self::OPTION_KEY );
            ?>[reassurance_items][<?php 
            echo esc_attr( $index );
            ?>][title]"
								value="<?php 
            echo esc_attr( $title );
            ?>"
								placeholder="<?php 
            esc_attr_e( 'e.g. Secure payment', 'chic-checkout' );
            ?>"
							/>
						</label>
					</p>
					<p>
						<label>
							<?php 
            esc_html_e( 'Text', 'chic-checkout' );
            ?>
							<textarea
								class="large-text"
								rows="2"
								maxlength="<?php 
            echo esc_attr( self::REASSURANCE_TEXT_MAX_LENGTH );
            ?>"
								name="<?php 
            echo esc_attr( self::OPTION_KEY );
            ?>[reassurance_items][<?php 
            echo esc_attr( $index );
            ?>][text]"
								placeholder="<?php 
            esc_attr_e( 'e.g. Credit and debit card, PayPal and Apple Pay', 'chic-checkout' );
            ?>"
							><?php 
            echo esc_textarea( $text );
            ?></textarea>
						</label>
					</p>
					<p>
						<label>
							<?php 
            esc_html_e( 'Link (optional)', 'chic-checkout' );
            ?>
							<input
								type="url"
								class="regular-text"
								name="<?php 
            echo esc_attr( self::OPTION_KEY );
            ?>[reassurance_items][<?php 
            echo esc_attr( $index );
            ?>][link_url]"
								value="<?php 
            echo esc_attr( $link_url );
            ?>"
								placeholder="https://…"
							/>
						</label>
					</p>
					<p class="description">
						<?php 
            esc_html_e( 'If set, a button (chevron) appears on the block to open this link in a new tab.', 'chic-checkout' );
            ?>
					</p>
					<p>
						<label>
							<input
								type="checkbox"
								name="<?php 
            echo esc_attr( self::OPTION_KEY );
            ?>[reassurance_items][<?php 
            echo esc_attr( $index );
            ?>][show_payment_icons]"
								value="1"
								<?php 
            checked( !empty( $row['show_payment_icons'] ) );
            ?>
							/>
							<?php 
            esc_html_e( 'Show the logos of the available payment methods', 'chic-checkout' );
            ?>
						</label>
					</p>
					<p class="description">
						<?php 
            esc_html_e( 'Below the block text, the same logos as below the cart button (those provided by each payment method enabled in WooCommerce).', 'chic-checkout' );
            ?>
					</p>
				</div>
			</div>
		<?php 
        }
        ?>
		</div>
		<p>
			<label>
				<input
					type="checkbox"
					name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[reassurance_mobile_enabled]"
					value="1"
					<?php 
        checked( $settings['reassurance_mobile_enabled'] );
        ?>
				/>
				<?php 
        esc_html_e( 'Also show on mobile (at the very bottom of the page, below the payment button)', 'chic-checkout' );
        ?>
			</label>
		</p>
		<?php 
    }

    public function render_thankyou_intro_text_field() : void {
        $settings = self::stored();
        ?>
		<input
			type="text"
			class="regular-text"
			name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[thankyou_intro_text]"
			value="<?php 
        echo esc_attr( $settings['thankyou_intro_text'] );
        ?>"
			placeholder="<?php 
        esc_attr_e( 'Thank you for your order, {first_name}!', 'chic-checkout' );
        ?>"
		/>
		<p class="description">
			<?php 
        esc_html_e( 'Available tokens: {first_name} and {last_name}, replaced by the customer’s first/last name when displayed.', 'chic-checkout' );
        ?>
		</p>
		<?php 
    }

    public function render_thankyou_show_delivery_estimate_field() : void {
        $settings = self::stored();
        ?>
		<label>
			<input
				type="checkbox"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[thankyou_show_delivery_estimate]"
				value="1"
				<?php 
        checked( $settings['thankyou_show_delivery_estimate'] );
        ?>
			/>
			<?php 
        esc_html_e( 'Show the estimated delivery time (already set per method in the Shipping tab)', 'chic-checkout' );
        ?>
		</label>
		<?php 
    }

    public function render_thankyou_back_label_field() : void {
        $settings = self::stored();
        ?>
		<input
			type="text"
			class="regular-text"
			name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[thankyou_back_label]"
			value="<?php 
        echo esc_attr( $settings['thankyou_back_label'] );
        ?>"
			placeholder="<?php 
        esc_attr_e( 'Continue shopping', 'chic-checkout' );
        ?>"
		/>
		<?php 
    }

    public function render_thankyou_back_target_field() : void {
        $settings = self::stored();
        ?>
		<label style="display:block;margin-bottom:8px;">
			<input
				type="radio"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[thankyou_back_target]"
				value="default"
				<?php 
        checked( $settings['thankyou_back_target'], 'default' );
        ?>
			/>
			<?php 
        esc_html_e( 'Default shop page', 'chic-checkout' );
        ?>
		</label>
		<label style="display:flex;align-items:center;gap:8px;">
			<input
				type="radio"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[thankyou_back_target]"
				value="custom"
				<?php 
        checked( $settings['thankyou_back_target'], 'custom' );
        ?>
			/>
			<?php 
        esc_html_e( 'Custom URL:', 'chic-checkout' );
        ?>
			<input
				type="url"
				class="regular-text"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[thankyou_back_custom_url]"
				value="<?php 
        echo esc_attr( $settings['thankyou_back_custom_url'] );
        ?>"
				placeholder="https://..."
			/>
		</label>
		<?php 
    }

    public function render_empty_cart_text_field() : void {
        $settings = self::stored();
        ?>
		<input
			type="text"
			class="large-text"
			name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[empty_cart_text]"
			value="<?php 
        echo esc_attr( $settings['empty_cart_text'] );
        ?>"
			placeholder="<?php 
        esc_attr_e( 'Your cart is currently empty.', 'chic-checkout' );
        ?>"
		/>
		<p class="description"><?php 
        esc_html_e( 'Shown below “Your cart is empty”, above the back-to-shop button.', 'chic-checkout' );
        ?></p>
		<?php 
    }

    public function render_cart_back_field() : void {
        $settings = self::stored();
        ?>
		<p style="margin-top:0;">
			<label for="chic-cart-back-label" style="display:block;font-weight:600;margin-bottom:4px;">
				<?php 
        esc_html_e( 'Link text', 'chic-checkout' );
        ?>
			</label>
			<input
				id="chic-cart-back-label"
				type="text"
				class="regular-text"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[cart_back_label]"
				value="<?php 
        echo esc_attr( $settings['cart_back_label'] );
        ?>"
				placeholder="<?php 
        esc_attr_e( 'Continue shopping', 'chic-checkout' );
        ?>"
			/>
		</p>
		<p>
			<label style="display:block;margin-bottom:8px;">
				<input
					type="radio"
					name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[cart_back_target]"
					value="last_product"
					<?php 
        checked( $settings['cart_back_target'], 'last_product' );
        ?>
				/>
				<?php 
        esc_html_e( 'Last product page viewed (via WooCommerce’s "recently viewed products" tracking; falls back to the shop if none)', 'chic-checkout' );
        ?>
			</label>
			<label style="display:block;margin-bottom:8px;">
				<input
					type="radio"
					name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[cart_back_target]"
					value="shop"
					<?php 
        checked( $settings['cart_back_target'], 'shop' );
        ?>
				/>
				<?php 
        esc_html_e( 'Shop page', 'chic-checkout' );
        ?>
			</label>
			<label style="display:flex;align-items:center;gap:8px;">
				<input
					type="radio"
					name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[cart_back_target]"
					value="custom"
					<?php 
        checked( $settings['cart_back_target'], 'custom' );
        ?>
				/>
				<?php 
        esc_html_e( 'Custom URL:', 'chic-checkout' );
        ?>
				<input
					type="url"
					class="regular-text"
					name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[cart_back_custom_url]"
					value="<?php 
        echo esc_attr( $settings['cart_back_custom_url'] );
        ?>"
					placeholder="https://..."
				/>
			</label>
		</p>
		<?php 
    }

    public function render_cart_promo_code_field() : void {
        $settings = self::stored();
        ?>
		<label>
			<input
				type="checkbox"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[cart_promo_code_enabled]"
				value="1"
				<?php 
        checked( $settings['cart_promo_code_enabled'] );
        ?>
			/>
			<?php 
        esc_html_e( 'Show the promo code field on the cart', 'chic-checkout' );
        ?>
		</label>
		<?php 
    }

    /**
     * Premier réglage du panier : la page panier, ou un side panel ouvert par-dessus la
     * boutique. Tous les autres réglages du panier s'appliquent aux deux.
     */
    public function render_cart_display_field() : void {
        $settings = self::stored();
        $choices = array(
            'page'  => array(__( 'Cart page', 'chic-checkout' ), __( 'The Chic-checkout cart page, full page.', 'chic-checkout' )),
            'panel' => array(__( 'Side panel', 'chic-checkout' ), __( 'The cart opens over the shop, without changing pages. It replaces the cart page: visiting it takes the customer back to the shop, with the panel open. The cart options (packaging, message, upsell…) remain those set here.', 'chic-checkout' )),
        );
        ?>
		<fieldset class="chic-choice-cards">
			<legend class="screen-reader-text"><?php 
        esc_html_e( 'Cart type', 'chic-checkout' );
        ?></legend>
			<?php 
        foreach ( $choices as $value => $choice ) {
            ?>
				<label class="chic-choice-card">
					<input type="radio" name="<?php 
            echo esc_attr( self::OPTION_KEY );
            ?>[cart_display]" value="<?php 
            echo esc_attr( $value );
            ?>" <?php 
            checked( $settings['cart_display'], $value );
            ?> />
					<span class="chic-choice-card__preview chic-choice-card__preview--<?php 
            echo esc_attr( $value );
            ?>" aria-hidden="true"><span></span><span></span></span>
					<strong><?php 
            echo esc_html( $choice[0] );
            ?></strong>
					<span class="description"><?php 
            echo esc_html( $choice[1] );
            ?></span>
				</label>
			<?php 
        }
        ?>
		</fieldset>
		<?php 
    }

    /** Balises SVG permises dans les schémas des cartes de choix (écrits dans ce fichier). */
    private static function svg_kses() : array {
        $common = array(
            'x'               => true,
            'y'               => true,
            'width'           => true,
            'height'          => true,
            'rx'              => true,
            'fill'            => true,
            'stroke'          => true,
            'stroke-width'    => true,
            'opacity'         => true,
            'fill-opacity'    => true,
            'stroke-linecap'  => true,
            'stroke-linejoin' => true,
            'transform'       => true,
        );
        return array(
            'svg'    => array(
                'viewbox'         => true,
                'width'           => true,
                'height'          => true,
                'fill'            => true,
                'stroke'          => true,
                'stroke-width'    => true,
                'stroke-linecap'  => true,
                'stroke-linejoin' => true,
                'aria-hidden'     => true,
                'focusable'       => true,
                'class'           => true,
            ),
            'rect'   => $common,
            'circle' => array_merge( $common, array(
                'cx' => true,
                'cy' => true,
                'r'  => true,
            ) ),
            'path'   => array_merge( $common, array(
                'd' => true,
            ) ),
            'g'      => $common,
        );
    }

    /** Schéma 120 × 72 d'une carte de choix. */
    private static function wireframe( string $inner ) : string {
        return '<svg viewBox="0 0 120 72" width="120" height="72" aria-hidden="true" focusable="false">' . $inner . '</svg>';
    }

    /**
     * Choix présentés en cartes (schéma, nom, une ligne d'explication) plutôt qu'en liste de
     * boutons radio. $choices : valeur => array( nom, explication, contenu SVG du schéma ).
     */
    private static function render_choice_cards(
        string $key,
        string $current,
        array $choices,
        string $legend,
        bool $compact = false
    ) : void {
        ?>
		<fieldset class="chic-choice-cards<?php 
        echo ( $compact ? ' chic-choice-cards--compact' : '' );
        ?>">
			<legend class="chic-choice-cards__legend"><?php 
        echo esc_html( $legend );
        ?></legend>
			<div class="chic-choice-cards__grid">
			<?php 
        foreach ( $choices as $value => $choice ) {
            ?>
				<label class="chic-choice-card">
					<input type="radio" name="<?php 
            echo esc_attr( self::OPTION_KEY . '[' . $key . ']' );
            ?>" value="<?php 
            echo esc_attr( (string) $value );
            ?>" <?php 
            checked( $current, (string) $value );
            ?> />
					<?php 
            if ( !empty( $choice[2] ) ) {
                ?>
						<span class="chic-choice-card__art"><?php 
                echo wp_kses( self::wireframe( $choice[2] ), self::svg_kses() );
                ?></span>
					<?php 
            }
            ?>
					<strong><?php 
            echo esc_html( $choice[0] );
            ?></strong>
					<?php 
            if ( '' !== (string) ($choice[1] ?? '') ) {
                ?>
						<span class="description"><?php 
                echo esc_html( $choice[1] );
                ?></span>
					<?php 
            }
            ?>
				</label>
			<?php 
        }
        ?>
			</div>
		</fieldset>
		<?php 
    }

    /** Réglages propres au side panel, affichés seulement quand il est choisi (admin-settings.js). */
    public function render_cart_panel_field() : void {
        $settings = self::stored();
        $name = self::OPTION_KEY;
        // Fond de page et panneau, communs aux schémas.
        $page = '<rect width="120" height="72" fill="#f0f0f1"/><rect x="8" y="10" width="22" height="26" rx="2" fill="#dcdcde"/><rect x="34" y="10" width="22" height="26" rx="2" fill="#dcdcde"/><rect x="8" y="40" width="22" height="24" rx="2" fill="#dcdcde"/><rect x="34" y="40" width="22" height="24" rx="2" fill="#dcdcde"/>';
        $lines = '<rect x="80" y="10" width="22" height="4" rx="2" fill="#1d2327"/><rect x="80" y="20" width="12" height="12" rx="2" fill="#dcdcde"/><rect x="95" y="22" width="16" height="3" rx="1.5" fill="#8c8f94"/><rect x="80" y="36" width="12" height="12" rx="2" fill="#dcdcde"/><rect x="95" y="38" width="14" height="3" rx="1.5" fill="#8c8f94"/>';
        $styles = array(
            'standard' => array(__( 'Standard', 'chic-checkout' ), __( 'Stuck to the edge of the screen.', 'chic-checkout' ), $page . '<rect x="74" y="0" width="46" height="72" fill="#fff"/>' . $lines . '<rect x="80" y="60" width="34" height="7" rx="1.5" fill="#1d2327"/>'),
            'solid'    => array(__( 'Solid', 'chic-checkout' ), __( 'Floating, rounded corners, uppercase titles.', 'chic-checkout' ), $page . '<rect x="72" y="4" width="44" height="64" rx="6" fill="#fff"/>' . $lines . '<rect x="78" y="56" width="32" height="7" rx="3.5" fill="#1d2327"/>'),
        );
        $panel_box = '<rect x="74" y="0" width="46" height="72" fill="#fff"/>' . $lines;
        $backdrops = array(
            'darken' => array(__( 'Darken', 'chic-checkout' ), __( 'Dark overlay on the shop.', 'chic-checkout' ), $page . '<rect width="74" height="72" fill="#1d2327" opacity=".45"/>' . $panel_box),
            'blur'   => array(__( 'Blur', 'chic-checkout' ), __( 'The shop becomes blurred.', 'chic-checkout' ), '<rect width="120" height="72" fill="#f0f0f1"/><rect x="4" y="6" width="30" height="32" rx="12" fill="#dcdcde" opacity=".8"/><rect x="32" y="8" width="30" height="30" rx="12" fill="#dcdcde" opacity=".8"/><rect x="4" y="38" width="30" height="30" rx="12" fill="#dcdcde" opacity=".8"/><rect x="32" y="38" width="30" height="30" rx="12" fill="#dcdcde" opacity=".8"/>' . $panel_box),
            'none'   => array(__( 'Nothing', 'chic-checkout' ), __( 'The shop stays visible as is.', 'chic-checkout' ), $page . $panel_box),
        );
        $upsell_positions = array(
            'below' => array(__( 'Carousel below the content', 'chic-checkout' ), __( 'On desktop and mobile.', 'chic-checkout' ), $page . '<rect x="74" y="0" width="46" height="72" fill="#fff"/><rect x="80" y="8" width="22" height="4" rx="2" fill="#1d2327"/><rect x="80" y="17" width="12" height="12" rx="2" fill="#dcdcde"/><rect x="95" y="19" width="16" height="3" rx="1.5" fill="#8c8f94"/><rect x="80" y="40" width="10" height="13" rx="2" fill="#2271b1" opacity=".75"/><rect x="93" y="40" width="10" height="13" rx="2" fill="#2271b1" opacity=".75"/><rect x="106" y="40" width="10" height="13" rx="2" fill="#2271b1" opacity=".4"/><rect x="80" y="62" width="34" height="6" rx="1.5" fill="#1d2327"/>'),
            'left'  => array(__( 'Column on the left', 'chic-checkout' ), __( 'Large photos, desktop only (carousel on mobile).', 'chic-checkout' ), '<rect width="120" height="72" fill="#f0f0f1"/><rect x="8" y="10" width="20" height="26" rx="2" fill="#dcdcde"/><rect x="8" y="40" width="20" height="24" rx="2" fill="#dcdcde"/><rect x="50" y="0" width="24" height="72" fill="#fafafa"/><rect x="54" y="5" width="16" height="20" rx="2" fill="#2271b1" opacity=".75"/><rect x="54" y="29" width="16" height="20" rx="2" fill="#2271b1" opacity=".75"/><rect x="54" y="53" width="16" height="16" rx="2" fill="#2271b1" opacity=".4"/>' . $panel_box . '<rect x="80" y="60" width="34" height="7" rx="1.5" fill="#1d2327"/>'),
        );
        $plus_icon = '<rect width="120" height="72" fill="#f0f0f1"/><rect x="40" y="6" width="40" height="60" rx="4" fill="#dcdcde"/><rect x="64" y="50" width="12" height="12" rx="3" fill="#1d2327" opacity=".55"/><path d="M70 53v6M67 56h6" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>';
        $bag_icon = '<rect width="120" height="72" fill="#f0f0f1"/><rect x="40" y="6" width="40" height="60" rx="4" fill="#dcdcde"/><rect x="64" y="50" width="12" height="12" rx="3" fill="#1d2327" opacity=".55"/><path d="M67 54h6l-.5 5h-5z" fill="none" stroke="#fff" stroke-width="1.1" stroke-linejoin="round"/><path d="M68.6 54v-.8a1.4 1.4 0 0 1 2.8 0v.8" fill="none" stroke="#fff" stroke-width="1.1"/>';
        $redirect_after_add = 'yes' === get_option( 'woocommerce_cart_redirect_after_add' );
        ?>
		<div class="chic-cart-panel-settings">
			<p class="description" style="margin-top:0;">
				<?php 
        esc_html_e( 'A click on the theme’s cart icon or link opens the side panel. The cart page is no longer shown: its address takes the customer back to the shop, with the panel open.', 'chic-checkout' );
        ?>
			</p>

			<section class="chic-settings-group">
				<h4 class="chic-settings-group__title"><?php 
        esc_html_e( 'Appearance', 'chic-checkout' );
        ?></h4>
				<?php 
        self::render_choice_cards(
            'cart_panel_style',
            (string) $settings['cart_panel_style'],
            $styles,
            __( 'Panel style', 'chic-checkout' )
        );
        ?>
				<p class="description"><?php 
        esc_html_e( 'Panel background and button color: those of the cart page (General › Appearance).', 'chic-checkout' );
        ?></p>

				<?php 
        self::render_choice_cards(
            'cart_panel_backdrop',
            (string) $settings['cart_panel_backdrop'],
            $backdrops,
            __( 'Page behind the panel', 'chic-checkout' )
        );
        ?>

				<div class="chic-settings-inline">
					<label>
						<span class="chic-settings-label"><?php 
        esc_html_e( 'Width on desktop', 'chic-checkout' );
        ?></span>
						<select name="<?php 
        echo esc_attr( $name );
        ?>[cart_panel_width]">
							<?php 
        foreach ( array(420, 460, 520) as $width ) {
            ?>
								<option value="<?php 
            echo esc_attr( (string) $width );
            ?>" <?php 
            selected( (int) $settings['cart_panel_width'], $width );
            ?>><?php 
            echo esc_html( $width . ' px' );
            ?></option>
							<?php 
        }
        ?>
						</select>
					</label>
					<span class="description"><?php 
        esc_html_e( 'On mobile, the panel takes up the whole screen.', 'chic-checkout' );
        ?></span>
				</div>

				<label class="chic-settings-check">
					<input type="checkbox" name="<?php 
        echo esc_attr( $name );
        ?>[cart_panel_item_tiles]" value="1" <?php 
        checked( $settings['cart_panel_item_tiles'] );
        ?> />
					<span>
						<strong><?php 
        esc_html_e( 'Items as tiles', 'chic-checkout' );
        ?></strong>
						<span class="description"><?php 
        esc_html_e( 'Each item (and each suggestion) in a frame.', 'chic-checkout' );
        ?></span>
					</span>
				</label>
			</section>

			<section class="chic-settings-group">
				<h4 class="chic-settings-group__title"><?php 
        esc_html_e( 'Opening', 'chic-checkout' );
        ?></h4>
				<label class="chic-settings-check">
					<input type="checkbox" name="<?php 
        echo esc_attr( $name );
        ?>[cart_panel_open_on_add]" value="1" <?php 
        checked( $settings['cart_panel_open_on_add'] );
        ?> />
					<span>
						<strong><?php 
        esc_html_e( 'Open the panel after adding to cart', 'chic-checkout' );
        ?></strong>
						<span class="description"><?php 
        esc_html_e( 'Instead of the theme’s notification, without reloading the page (product pages included).', 'chic-checkout' );
        ?></span>
					</span>
				</label>
				<?php 
        if ( $redirect_after_add ) {
            ?>
					<div class="notice notice-warning inline" style="margin:0 0 10px;">
						<p>
							<?php 
            esc_html_e( 'The WooCommerce setting “Redirect to the cart page after successful addition” is enabled: it takes precedence over the side panel.', 'chic-checkout' );
            ?>
							<a href="<?php 
            echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=products' ) );
            ?>"><?php 
            esc_html_e( 'Disable it in WooCommerce', 'chic-checkout' );
            ?></a>
						</p>
					</div>
				<?php 
        }
        ?>
				<label class="chic-settings-check">
					<input type="checkbox" name="<?php 
        echo esc_attr( $name );
        ?>[cart_panel_nudge]" value="1" <?php 
        checked( $settings['cart_panel_nudge'] );
        ?> />
					<span>
						<strong><?php 
        esc_html_e( 'Scroll hint', 'chic-checkout' );
        ?></strong>
						<span class="description"><?php 
        esc_html_e( 'A badge invites the customer to scroll down to the options when some are below the screen. It disappears at the first scroll and does not come back.', 'chic-checkout' );
        ?></span>
					</span>
				</label>
			</section>

			<section class="chic-settings-group">
				<h4 class="chic-settings-group__title"><?php 
        esc_html_e( 'Suggestions (upsell)', 'chic-checkout' );
        ?></h4>
				<?php 
        self::render_choice_cards(
            'cart_panel_upsell_position',
            (string) $settings['cart_panel_upsell_position'],
            $upsell_positions,
            __( 'Position', 'chic-checkout' )
        );
        ?>
				<?php 
        self::render_choice_cards(
            'cart_panel_upsell_icon',
            (string) $settings['cart_panel_upsell_icon'],
            array(
                'plus' => array(__( '“+” icon', 'chic-checkout' ), '', $plus_icon),
                'bag'  => array(__( 'Bag icon', 'chic-checkout' ), '', $bag_icon),
            ),
            __( 'Column: button placed on the photo', 'chic-checkout' ),
            true
        );
        ?>
				<p class="description"><?php 
        esc_html_e( 'Suggested products are set in Cart › Upsell.', 'chic-checkout' );
        ?></p>
			</section>

			<?php 
        ?>
			<?php 
        // Version gratuite : maquettes des fonctions Pro du side panel (images seulement).
        if ( !Edition::has_pro_code() ) {
            Pro_Upsell::render_side_panel_previews();
        }
        ?>
		</div>
		<?php 
    }

    /** Fichier qu'Apple lit pour autoriser Apple Pay sur un domaine (déposé par le plugin Stripe). */
    const APPLE_PAY_DOMAIN_FILE = '.well-known/apple-developer-merchantid-domain-association';

    public function render_cart_payment_icons_field() : void {
        $settings = self::stored();
        ?>
		<label style="display:block;margin-bottom:10px;">
			<input
				type="checkbox"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[cart_payment_icons_enabled]"
				value="1"
				<?php 
        checked( $settings['cart_payment_icons_enabled'] );
        ?>
			/>
			<?php 
        esc_html_e( 'Show the icons of the enabled payment methods below the "Proceed to payment" button', 'chic-checkout' );
        ?>
		</label>
		<p class="description chic-cart-panel-hint"><?php 
        esc_html_e( 'Cart page only: never shown in the side panel, where they take up too much height.', 'chic-checkout' );
        ?></p>
		<p>
			<label style="display:block;">
				<?php 
        esc_html_e( 'Text shown above the icons:', 'chic-checkout' );
        ?><br>
				<input
					type="text"
					class="regular-text"
					name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[cart_payment_icons_label]"
					value="<?php 
        echo esc_attr( $settings['cart_payment_icons_label'] );
        ?>"
					placeholder="<?php 
        esc_attr_e( 'e.g. 100% secure payment', 'chic-checkout' );
        ?>"
				/>
			</label>
			<p class="description">
				<?php 
        esc_html_e( 'Leave empty to show only the icons, without text.', 'chic-checkout' );
        ?>
				<?php 
        esc_html_e( 'The icons come directly from the enabled WooCommerce payment methods (Settings > Payments) — nothing to upload here. A payment method without a configured icon simply does not appear.', 'chic-checkout' );
        ?>
			</p>
		</p>
		<?php 
    }

    public function render_cart_upsell_field() : void {
        $settings = self::stored();
        ?>
		<label style="display:block;margin-bottom:10px;">
			<input
				type="checkbox"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[cart_upsell_enabled]"
				value="1"
				<?php 
        checked( $settings['cart_upsell_enabled'] );
        ?>
			/>
			<?php 
        esc_html_e( 'Show a carousel of recommended products on the cart', 'chic-checkout' );
        ?>
		</label>
		<p>
			<label style="display:block;">
				<?php 
        esc_html_e( 'Block title:', 'chic-checkout' );
        ?><br>
				<input
					type="text"
					class="regular-text"
					name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[cart_upsell_title]"
					value="<?php 
        echo esc_attr( $settings['cart_upsell_title'] );
        ?>"
				/>
			</label>
		</p>
		<p>
			<label>
				<?php 
        esc_html_e( 'Number of products shown:', 'chic-checkout' );
        ?>
				<input
					type="number"
					min="3"
					max="5"
					step="1"
					class="small-text"
					name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[cart_upsell_count]"
					value="<?php 
        echo esc_attr( $settings['cart_upsell_count'] );
        ?>"
				/>
			</label>
			<p class="description"><?php 
        esc_html_e( 'Between 3 and 5 — beyond that, the carousel becomes long to browse with horizontal scrolling.', 'chic-checkout' );
        ?></p>
		</p>
		<?php 
        if ( !Edition::has_pro_code() ) {
            ?>
			<p class="description">
				<?php 
            esc_html_e( 'Products offered: the cross-sells (Linked Products tab of the product page) of the cart items, then WooCommerce related products (same category or tag). A product already in the cart is never offered again.', 'chic-checkout' );
            ?>
			</p>
			<?php 
        }
    }

    /**
     * Canal de support : forum WordPress.org et portail d'idées (version gratuite), e-mail
     * prioritaire (version Pro). Version gratuite : guide
     * pas à pas pour installer la version Pro après l'achat (jamais installée
     * automatiquement).
     */
    public function render_support_contact_field() : void {
        ?>
		<p style="margin-top:0;">
			<?php 
        esc_html_e( 'A question, a problem? Ask it on the plugin’s support forum: we answer there, and the answer can help other stores.', 'chic-checkout' );
        ?>
		</p>
		<p>
			<a class="button" href="<?php 
        echo esc_url( Edition::FORUM_URL );
        ?>" target="_blank" rel="noopener noreferrer"><?php 
        esc_html_e( 'WordPress.org support forum', 'chic-checkout' );
        ?><span class="screen-reader-text"> <?php 
        esc_html_e( '(new tab)', 'chic-checkout' );
        ?></span></a>
			<?php 
        if ( '' !== (string) CHIC_CHECKOUT_FEEDBACK_URL ) {
            ?>
				<a class="button" href="<?php 
            echo esc_url( (string) CHIC_CHECKOUT_FEEDBACK_URL );
            ?>" target="_blank" rel="noopener noreferrer"><?php 
            esc_html_e( 'Suggest an idea', 'chic-checkout' );
            ?><span class="screen-reader-text"> <?php 
            esc_html_e( '(new tab)', 'chic-checkout' );
            ?></span></a>
			<?php 
        }
        ?>
		</p>
		<?php 
        if ( !Edition::has_pro_code() ) {
            ?>
			<details style="margin-top:16px;max-width:720px;">
				<summary style="cursor:pointer;font-weight:600;"><?php 
            esc_html_e( 'Have you bought the Pro version? Install it in 4 steps', 'chic-checkout' );
            ?></summary>
				<ol>
					<li><?php 
            esc_html_e( 'Download the Pro version zip: link in the purchase confirmation email, or in your Freemius customer area (users.freemius.com).', 'chic-checkout' );
            ?></li>
					<li><?php 
            esc_html_e( 'In Plugins → Add New Plugin → Upload Plugin, choose this zip, then “Install Now”.', 'chic-checkout' );
            ?></li>
					<li><?php 
            esc_html_e( 'Activate “Chic-checkout Pro”: the free version is deactivated automatically, your settings are kept as they are and the checkout stays online.', 'chic-checkout' );
            ?></li>
					<li><?php 
            esc_html_e( 'Enter your license key if asked (same email), then delete the free version from the Plugins page.', 'chic-checkout' );
            ?></li>
				</ol>
			</details>
		<?php 
        }
        ?>
		<?php 
    }

    /**
     * Écrase, uniquement sur cette page (voir Seo::class), ce que Yoast SEO / Rank
     * Math auraient calculé pour l'indexation — les filtres dédiés qu'ils exposent
     * eux-mêmes pour ce genre de cas sont utilisés côté Seo::class, pas de conflit ni
     * de balise robots dupliquée.
     */
    public function render_seo_robots_field() : void {
        $settings = self::stored();
        ?>
		<label style="display:block;margin-bottom:6px;">
			<input
				type="checkbox"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[seo_noindex]"
				value="1"
				<?php 
        checked( $settings['seo_noindex'] );
        ?>
			/>
			<?php 
        esc_html_e( 'Do not index this page (noindex)', 'chic-checkout' );
        ?>
		</label>
		<label style="display:block;">
			<input
				type="checkbox"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[seo_nofollow]"
				value="1"
				<?php 
        checked( $settings['seo_nofollow'] );
        ?>
			/>
			<?php 
        esc_html_e( 'Do not follow the links on this page (nofollow)', 'chic-checkout' );
        ?>
		</label>
		<p class="description">
			<?php 
        esc_html_e( 'Recommended (ticked by default): the content of this page is specific to each customer and never belongs in search results.', 'chic-checkout' );
        ?>
		</p>
		<?php 
    }

    public function render_seo_meta_title_field() : void {
        $settings = self::stored();
        ?>
		<input
			type="text"
			class="large-text"
			name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[seo_meta_title]"
			value="<?php 
        echo esc_attr( $settings['seo_meta_title'] );
        ?>"
			placeholder="<?php 
        esc_attr_e( 'Leave empty to keep the automatically generated title', 'chic-checkout' );
        ?>"
		/>
		<p class="description">
			<?php 
        esc_html_e( 'Replaces the <title> tag (browser tab, search results) on this page only.', 'chic-checkout' );
        ?>
		</p>
		<?php 
    }

    public function render_seo_meta_description_field() : void {
        $settings = self::stored();
        ?>
		<textarea
			class="large-text"
			rows="3"
			name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[seo_meta_description]"
			placeholder="<?php 
        esc_attr_e( 'Leave empty to keep the automatically generated meta description', 'chic-checkout' );
        ?>"
		><?php 
        echo esc_textarea( $settings['seo_meta_description'] );
        ?></textarea>
		<p class="description">
			<?php 
        esc_html_e( 'No effect here if the page is set to noindex above: search engines ignore the meta description of non-indexed pages.', 'chic-checkout' );
        ?>
		</p>
		<?php 
    }

    /**
     * Rien n'est envoyé à GA4 tant que cette case n'est pas cochée explicitement —
     * contrairement au SEO (bénéfique par défaut), l'admin est seul à savoir si son
     * site a un bandeau de consentement cookies à respecter avant tout envoi.
     */
    public function render_tracking_ga4_field() : void {
        $settings = self::stored();
        ?>
		<p style="margin-top:0;">
			<?php 
        esc_html_e( 'Send checkout funnel events to Google Analytics 4', 'chic-checkout' );
        ?>
			<?php 
        $this->render_integration_state( 'ga4' );
        ?>
		</p>
		<p class="description">
			<?php 
        esc_html_e( 'This plugin does not load GA4 itself: it pushes the events to window.dataLayer (Google Tag Manager) and also sends them directly to window.gtag if already present on the site (GA4 loaded without GTM) — set up GA4 as usual, these events simply plug into it.', 'chic-checkout' );
        ?>
		</p>
		<p class="description">
			<?php 
        esc_html_e( 'These events are only sent for visitors who accepted statistics (WP Consent API "statistics" category). Without WP Consent API, no event is sent — see the notice at the top of this tab.', 'chic-checkout' );
        ?>
		</p>
		<table class="widefat" style="max-width:640px;margin-top:10px;">
			<thead>
				<tr>
					<th><?php 
        esc_html_e( 'Event', 'chic-checkout' );
        ?></th>
					<th><?php 
        esc_html_e( 'Triggered', 'chic-checkout' );
        ?></th>
				</tr>
			</thead>
			<tbody>
				<tr>
					<td><code>begin_checkout</code></td>
					<td><?php 
        esc_html_e( 'On arrival at the checkout, as soon as the cart is available', 'chic-checkout' );
        ?></td>
				</tr>
				<tr>
					<td><code>login</code> / <code>sign_up</code></td>
					<td><?php 
        esc_html_e( 'Successful sign-in or account creation (email/password, Google, Apple)', 'chic-checkout' );
        ?></td>
				</tr>
				<tr>
					<td><code>add_shipping_info</code></td>
					<td><?php 
        esc_html_e( 'Shipping method confirmed (end of the Shipping step)', 'chic-checkout' );
        ?></td>
				</tr>
				<tr>
					<td><code>add_payment_info</code></td>
					<td><?php 
        esc_html_e( 'Entering the Payment step, payment method selected', 'chic-checkout' );
        ?></td>
				</tr>
				<tr>
					<td><code>purchase</code></td>
					<td><?php 
        esc_html_e( 'Order placed — includes a custom checkout_duration_seconds parameter (time elapsed since begin_checkout)', 'chic-checkout' );
        ?></td>
				</tr>
			</tbody>
		</table>
		<?php 
    }

    public function render_tracking_debug_field() : void {
        $settings = self::stored();
        ?>
		<label>
			<input
				type="checkbox"
				name="<?php 
        echo esc_attr( self::OPTION_KEY );
        ?>[tracking_debug_mode]"
				value="1"
				<?php 
        checked( $settings['tracking_debug_mode'] );
        ?>
			/>
			<?php 
        esc_html_e( 'Show each event sent in the browser console', 'chic-checkout' );
        ?>
		</label>
		<p class="description">
			<?php 
        esc_html_e( 'Useful to check the setup (GTM, gtag.js) without opening GA4 DebugView. Untick once the setup is done.', 'chic-checkout' );
        ?>
		</p>
		<?php 
    }

    /**
     * État d'une intégration rappelé dans l'onglet où se trouve sa configuration ;
     * l'interrupteur lui-même vit uniquement dans l'onglet Intégrations.
     */
    private function render_integration_state( string $key ) : void {
        if ( Integrations::is_enabled( $key ) ) {
            echo ' <span style="color:#008a20;font-weight:400;">● ' . esc_html__( 'enabled', 'chic-checkout' ) . '</span>';
        } else {
            echo ' <span style="color:#787c82;font-weight:400;">○ ' . esc_html__( 'disabled', 'chic-checkout' ) . '</span>';
        }
        echo ' <a href="#" class="chic-goto-tab" data-tab="integrations" style="font-weight:400;">' . esc_html__( 'Manage in the Integrations tab', 'chic-checkout' ) . '</a>';
    }

    public function render_integrations_field() : void {
        $settings = self::stored();
        ?>
		<p class="description" style="margin-top:0;max-width:720px;">
			<?php 
        esc_html_e( 'An integration only works if its plugin is installed and active, and its switch is turned on here.', 'chic-checkout' );
        ?>
		</p>
		<table class="widefat striped" style="max-width:860px;margin-top:10px;">
			<tbody>
			<?php 
        foreach ( Integrations::definitions() as $key => $definition ) {
            ?>
				<?php 
            $detected = Integrations::is_detected( $key );
            ?>
				<tr>
					<td style="width:36px;">
						<input
							type="checkbox"
							id="chic-integration-<?php 
            echo esc_attr( $key );
            ?>"
							name="<?php 
            echo esc_attr( self::OPTION_KEY );
            ?>[integrations][<?php 
            echo esc_attr( $key );
            ?>]"
							value="1"
							<?php 
            checked( !empty( $settings['integrations'][$key] ) );
            ?>
							<?php 
            disabled( !$detected );
            ?>
						/>
					</td>
					<td>
						<label for="chic-integration-<?php 
            echo esc_attr( $key );
            ?>"><strong><?php 
            echo esc_html( $definition['label'] );
            ?></strong></label>
						<?php 
            if ( $definition['plugin'] ) {
                ?>
							<?php 
                if ( $detected ) {
                    ?>
								<span style="color:#008a20;margin-left:8px;">● <?php 
                    esc_html_e( 'Plugin detected', 'chic-checkout' );
                    ?></span>
							<?php 
                } elseif ( !empty( $definition['slug'] ) ) {
                    ?>
								<span style="margin-left:8px;"><?php 
                    echo wp_kses_post( Plugin_Links::render( $definition['slug'] ) );
                    ?></span>
							<?php 
                } else {
                    ?>
								<span style="color:#787c82;margin-left:8px;">○ <?php 
                    esc_html_e( 'Plugin not installed', 'chic-checkout' );
                    ?></span>
							<?php 
                }
                ?>
						<?php 
            } else {
                ?>
							<span style="color:#787c82;margin-left:8px;"><?php 
                esc_html_e( 'No plugin required', 'chic-checkout' );
                ?></span>
						<?php 
            }
            ?>
						<p class="description" style="margin:4px 0 0;"><?php 
            echo esc_html( $definition['description'] );
            ?></p>
					</td>
				</tr>
			<?php 
        }
        ?>
			</tbody>
		</table>
		<?php 
    }

    /**
     * Lecture seule : les moyens de paiement se gèrent dans WooCommerce, ce tableau dit
     * seulement lesquels le checkout sait encaisser (voir Payment_Support).
     */
    public function render_payment_support_field() : void {
        $gateways = ( function_exists( 'WC' ) && WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array() );
        $enabled = array_filter( $gateways, static function ( $gateway ) {
            return $gateway instanceof \WC_Payment_Gateway && 'yes' === $gateway->enabled;
        } );
        ?>
		<p class="description" style="margin-top:0;max-width:720px;">
			<?php 
        esc_html_e( 'Supported: card, Apple Pay, Google Pay, Klarna, Wero and Alma (via “Universal Payment Method”, Alma ticked) from Payment Plugins for Stripe WooCommerce, the PayPal button from Payment Plugins for PayPal WooCommerce, myCred, and payment methods without a form (bank transfer, check, cash on delivery, redirect to the bank). The others are hidden in the checkout.', 'chic-checkout' );
        ?>
		</p>
		<p class="description" style="max-width:720px;">
			<?php 
        esc_html_e( 'Beware of similar names: the official “WooCommerce Stripe Gateway”, “WooPayments” and “WooCommerce PayPal Payments” plugins are not compatible. Install the Payment Plugins ones below.', 'chic-checkout' );
        ?>
		</p>
		<table class="widefat striped" style="max-width:860px;margin-top:10px;">
			<tbody>
				<?php 
        $compatible = array(
            Payment_Support::STRIPE_PLUGIN => __( 'Card, Apple Pay, Google Pay, Klarna, Wero, Alma', 'chic-checkout' ),
            Payment_Support::PAYPAL_PLUGIN => __( 'PayPal button', 'chic-checkout' ),
        );
        ?>
				<?php 
        foreach ( $compatible as $slug => $methods ) {
            ?>
					<tr>
						<td>
							<strong><?php 
            echo esc_html( Plugin_Links::name( $slug ) );
            ?></strong>
							<br /><span class="description"><?php 
            echo esc_html( $methods );
            ?></span>
						</td>
						<td><?php 
            echo wp_kses_post( Plugin_Links::render( $slug ) );
            ?></td>
					</tr>
				<?php 
        }
        ?>
			</tbody>
		</table>
		<h4 style="margin:1.5em 0 0;"><?php 
        esc_html_e( 'Payment methods enabled in WooCommerce', 'chic-checkout' );
        ?></h4>
		<?php 
        if ( !$enabled ) {
            ?>
			<p><?php 
            esc_html_e( 'No payment method enabled in WooCommerce.', 'chic-checkout' );
            ?></p>
		<?php 
        } else {
            ?>
			<table class="widefat striped" style="max-width:860px;margin-top:10px;">
				<tbody>
				<?php 
            foreach ( $enabled as $gateway ) {
                ?>
					<?php 
                $supported = Payment_Support::is_supported( $gateway );
                $plugin = ( $supported ? '' : Payment_Support::recommended_plugin( $gateway ) );
                ?>
					<tr>
						<td><strong><?php 
                echo esc_html( Payment_Support::label( $gateway ) );
                ?></strong> <code><?php 
                echo esc_html( $gateway->id );
                ?></code></td>
						<td>
							<?php 
                if ( $supported ) {
                    ?>
								<span style="color:#008a20;">✓ <?php 
                    esc_html_e( 'Compatible', 'chic-checkout' );
                    ?></span>
							<?php 
                } else {
                    ?>
								<span style="color:#b32d2e;">⚠ <?php 
                    esc_html_e( 'Hidden in the checkout', 'chic-checkout' );
                    ?></span>
								<?php 
                    if ( $plugin ) {
                        ?>
									<br />
									<?php 
                        printf( 
                            /* translators: %s: plugin name */
                            esc_html__( 'Install %s to offer this payment method.', 'chic-checkout' ),
                            '<strong>' . esc_html( Plugin_Links::name( $plugin ) ) . '</strong>'
                         );
                        echo '<br />' . wp_kses_post( Plugin_Links::render( $plugin ) );
                        ?>
								<?php 
                    }
                    ?>
							<?php 
                }
                ?>
						</td>
					</tr>
				<?php 
            }
            ?>
				</tbody>
			</table>
		<?php 
        }
        ?>
		<p>
			<a href="<?php 
        echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout' ) );
        ?>"><?php 
        esc_html_e( 'Manage payment methods in WooCommerce', 'chic-checkout' );
        ?></a>
		</p>
		<?php 
    }

    /**
     * Onglet Nouveautés : versions publiées, la plus récente d'abord, avec la version
     * installée repérée et les plus récentes signalées « Disponible ».
     */
    public function render_releases_field() : void {
        $releases = Releases::all();
        $installed = CHIC_CHECKOUT_VERSION;
        ?>
		<p class="description" style="margin-top:0;max-width:720px;">
			<?php 
        esc_html_e( 'Chic-checkout improves every month. Find each version here, its date and what it brings.', 'chic-checkout' );
        ?>
		</p>
		<?php 
        if ( !$releases ) {
            ?>
			<p><?php 
            esc_html_e( 'Release notes are not available at the moment.', 'chic-checkout' );
            ?></p>
			<?php 
            return;
        }
        ?>
		<div style="max-width:760px;margin-top:12px;">
			<?php 
        foreach ( $releases as $index => $release ) {
            ?>
				<?php 
            $newer = version_compare( $release['version'], $installed, '>' );
            $is_installed = $release['version'] === $installed;
            if ( 6 === $index ) {
                echo '<details style="margin-top:4px;"><summary style="cursor:pointer;margin-bottom:12px;">' . esc_html__( 'Previous versions', 'chic-checkout' ) . '</summary>';
            }
            ?>
				<div style="background:#fff;border:1px solid #dcdcde;border-radius:4px;padding:12px 16px;margin-bottom:10px;">
					<p style="margin:0 0 6px;">
						<strong>
							<?php 
            /* translators: %s: version number */
            echo esc_html( sprintf( __( 'Version %s', 'chic-checkout' ), $release['version'] ) );
            ?>
						</strong>
						<?php 
            if ( $release['date'] ) {
                ?>
							<span style="color:#646970;"> · <?php 
                echo esc_html( date_i18n( (string) get_option( 'date_format' ), (int) strtotime( $release['date'] . ' 12:00:00' ) ) );
                ?></span>
						<?php 
            }
            ?>
						<?php 
            if ( $is_installed ) {
                ?>
							<span style="margin-left:8px;color:#008a20;">● <?php 
                esc_html_e( 'Installed', 'chic-checkout' );
                ?></span>
						<?php 
            } elseif ( $newer ) {
                ?>
							<span style="margin-left:8px;color:#996800;">● <?php 
                esc_html_e( 'Available', 'chic-checkout' );
                ?></span>
							<a href="<?php 
                echo esc_url( admin_url( 'update-core.php' ) );
                ?>" style="margin-left:6px;"><?php 
                esc_html_e( 'Update', 'chic-checkout' );
                ?></a>
						<?php 
            }
            ?>
					</p>
					<ul style="list-style:disc;margin:0 0 0 20px;">
						<?php 
            foreach ( $release['notes'] as $note ) {
                ?>
							<li style="margin:2px 0;"><?php 
                echo esc_html( $note );
                ?></li>
						<?php 
            }
            ?>
					</ul>
				</div>
			<?php 
        }
        ?>
			<?php 
        if ( count( $releases ) > 6 ) {
            ?>
				</details>
			<?php 
        }
        ?>
		</div>
		<?php 
    }

    /** Page historique (register_settings) → panneau où afficher un champ non listé dans PANEL_FIELDS. */
    const FALLBACK_PANELS = array(
        'appearance' => 'appearance',
        'steps'      => 'checkout-general',
        'back'       => 'checkout-general',
        'login'      => 'checkout-login',
        'shipping'   => 'checkout-shipping',
        'cart'       => 'cart-general',
        'thankyou'   => 'thankyou-general',
    );

    /**
     * Page et sous-onglet à ouvrir, d'après ?chic-tab=…&chic-sub=… (anciens noms d'onglet
     * acceptés, voir LEGACY_TABS). Par défaut : Panier → Général.
     *
     * @return array{0: string, 1: string}
     */
    private static function requested_tab( array $layout ) : array {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- simple navigation.
        $tab = ( isset( $_GET['chic-tab'] ) ? sanitize_key( wp_unslash( $_GET['chic-tab'] ) ) : '' );
        $sub = ( isset( $_GET['chic-sub'] ) ? sanitize_key( wp_unslash( $_GET['chic-sub'] ) ) : '' );
        // phpcs:enable
        if ( isset( self::LEGACY_TABS[$tab] ) ) {
            list( $tab, $sub ) = self::LEGACY_TABS[$tab];
        }
        // Réassurance était un sous-onglet de Panier avant d'avoir son propre onglet.
        if ( 'cart' === $tab && 'reassurance' === $sub ) {
            list( $tab, $sub ) = array('reassurance', '');
        }
        $items = array();
        foreach ( $layout as $group ) {
            $items += $group['items'];
        }
        if ( !isset( $items[$tab] ) ) {
            $tab = 'cart';
        }
        $subs = array_keys( $items[$tab]['subs'] );
        if ( $subs && !in_array( $sub, $subs, true ) ) {
            $sub = $subs[0];
        }
        return array($tab, ( $subs ? $sub : '' ));
    }

    /**
     * Champs de chaque panneau. Les champs de la page historique d'un panneau générique
     * (footer, seo…) y restent ; ceux des pages réparties sont placés d'après PANEL_FIELDS,
     * et un champ oublié dans PANEL_FIELDS s'affiche quand même (FALLBACK_PANELS).
     *
     * @return array<string, array<int, array>>
     */
    private static function panel_fields() : array {
        global $wp_settings_fields;
        $by_id = array();
        $panels = array();
        foreach ( (array) $wp_settings_fields as $page => $sections ) {
            if ( !str_starts_with( (string) $page, self::PAGE_SLUG . '_' ) ) {
                continue;
            }
            $legacy = substr( (string) $page, strlen( self::PAGE_SLUG ) + 1 );
            foreach ( (array) $sections as $fields ) {
                foreach ( (array) $fields as $id => $field ) {
                    if ( isset( self::FALLBACK_PANELS[$legacy] ) ) {
                        $by_id[$id] = array($field, self::FALLBACK_PANELS[$legacy]);
                    } else {
                        $panels[$legacy][] = $field;
                    }
                }
            }
        }
        foreach ( self::PANEL_FIELDS as $panel => $ids ) {
            foreach ( $ids as $id ) {
                if ( isset( $by_id[$id] ) ) {
                    $panels[$panel][] = $by_id[$id][0];
                    unset($by_id[$id]);
                }
            }
        }
        foreach ( $by_id as $entry ) {
            $panels[$entry[1]][] = $entry[0];
        }
        return $panels;
    }

    /** Lignes de formulaire, comme do_settings_fields(). */
    private static function render_fields( array $fields ) : void {
        foreach ( $fields as $field ) {
            $args = (array) ($field['args'] ?? array());
            echo ( empty( $args['class'] ) ? '<tr><th scope="row">' : '<tr class="' . esc_attr( $args['class'] ) . '"><th scope="row">' );
            if ( !empty( $args['label_for'] ) ) {
                echo '<label for="' . esc_attr( $args['label_for'] ) . '">' . wp_kses_post( $field['title'] ) . '</label>';
            } else {
                echo wp_kses_post( $field['title'] );
            }
            echo '</th><td>';
            call_user_func( $field['callback'], $args );
            echo '</td></tr>';
        }
    }

    /** Couleurs et polices du thème actif : toujours, sauf design maison (version Pro). */
    private static function uses_theme_design() : bool {
        return true;
    }

    /** Bandeaux d'information propres à certains panneaux. */
    private static function render_panel_notice( string $panel ) : void {
        if ( 'checkout-login' === $panel ) {
            ?>
			<div class="notice notice-info inline" style="margin:0 0 1em;padding:12px;">
				<p style="margin:0;">
					<?php 
            esc_html_e( 'The "guest checkout" (offering to continue without creating an account) is managed by the existing WooCommerce setting, not by this plugin.', 'chic-checkout' );
            ?>
					<?php 
            esc_html_e( 'To disable it, go to', 'chic-checkout' );
            ?>
					<a href="<?php 
            echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=account' ) );
            ?>">
						<?php 
            esc_html_e( 'WooCommerce → Settings → Accounts & Privacy', 'chic-checkout' );
            ?>
					</a>.
				</p>
			</div>
			<?php 
        } elseif ( 'appearance' === $panel && self::uses_theme_design() ) {
            ?>
			<p class="description" style="margin:0 0 1em;"><?php 
            esc_html_e( 'The cart, the checkout and the confirmation page use the colors and fonts of your active theme (theme.json).', 'chic-checkout' );
            ?></p>
			<?php 
        } elseif ( 'reassurance' === $panel ) {
            ?>
			<p class="description" style="margin:0 0 1em;"><?php 
            esc_html_e( 'The reassurance blocks are shown on the cart and on the checkout.', 'chic-checkout' );
            ?></p>
			<?php 
        } elseif ( 'seo' === $panel && (defined( 'WPSEO_VERSION' ) || class_exists( 'RankMath' )) ) {
            ?>
			<div class="notice notice-info inline" style="margin:0 0 1em;padding:12px;">
				<p style="margin:0;">
					<?php 
            if ( defined( 'WPSEO_VERSION' ) ) {
                ?>
						<?php 
                esc_html_e( 'Yoast SEO detected: the settings below replace, on this page only, what Yoast would have generated for it.', 'chic-checkout' );
                ?>
					<?php 
            } else {
                ?>
						<?php 
                esc_html_e( 'Rank Math detected: the settings below replace, on this page only, what Rank Math would have generated for it.', 'chic-checkout' );
                ?>
					<?php 
            }
            ?>
				</p>
			</div>
			<?php 
        } elseif ( 'tracking' === $panel ) {
            ?>
			<div class="notice notice-<?php 
            echo ( function_exists( 'wp_has_consent' ) ? 'info' : 'warning' );
            ?> inline" style="margin:0 0 1em;padding:12px;">
				<p style="margin:0;">
					<?php 
            if ( function_exists( 'wp_has_consent' ) ) {
                ?>
						<?php 
                esc_html_e( 'WP Consent API detected: GA4, Google Places (address autocomplete) and social login (Google/Apple) will only load after the visitor’s consent ("statistics"/"marketing" categories), provided your consent banner connects to it (CookieYes does so natively).', 'chic-checkout' );
                ?>
					<?php 
            } else {
                ?>
						<?php 
                printf( 
                    /* translators: %s: link to the WP Consent API plugin install page */
                    esc_html__( 'No consent API detected: no GA4 event is sent, since the visitor’s choice cannot be known. Google Places and social login (Google/Apple) load without a consent check as soon as they are configured. Install %s (compatible with most consent banners, including CookieYes) to enable GA4 and have these services respect the visitor’s choice.', 'chic-checkout' ),
                    '<a href="' . esc_url( admin_url( 'plugin-install.php?s=wp-consent-api&tab=search&type=term' ) ) . '" target="_blank" rel="noopener noreferrer">WP Consent API</a>'
                 );
                ?>
					<?php 
            }
            ?>
				</p>
			</div>
			<?php 
        }
    }

    public static function tab_url( string $tab, string $sub = '' ) : string {
        $args = array(
            'page'     => self::PAGE_SLUG,
            'chic-tab' => $tab,
        );
        if ( '' !== $sub ) {
            $args['chic-sub'] = $sub;
        }
        return add_query_arg( $args, admin_url( 'admin.php' ) );
    }

    public function render_page() : void {
        $layout = self::layout();
        $panels = self::panel_fields();
        list( $active_tab, $active_sub ) = self::requested_tab( $layout );
        ?>
		<div class="wrap chic-settings">
			<h1><?php 
        esc_html_e( 'Chic-checkout', 'chic-checkout' );
        ?></h1>

			<form method="post" action="options.php">
				<?php 
        settings_fields( self::PAGE_SLUG );
        ?>
				<div class="chic-settings__layout">
					<nav class="chic-settings__nav" aria-label="<?php 
        esc_attr_e( 'Chic-checkout settings', 'chic-checkout' );
        ?>">
						<?php 
        foreach ( $layout as $group ) {
            ?>
							<p class="chic-settings__group"><?php 
            echo esc_html( $group['label'] );
            ?></p>
							<ul>
								<?php 
            foreach ( $group['items'] as $tab => $item ) {
                ?>
									<li>
										<a
											href="<?php 
                echo esc_url( self::tab_url( $tab ) );
                ?>"
											class="chic-nav-item<?php 
                echo ( $tab === $active_tab ? ' is-active' : '' );
                ?>"
											data-tab="<?php 
                echo esc_attr( $tab );
                ?>"
											<?php 
                echo ( $tab === $active_tab ? 'aria-current="page"' : '' );
                ?>
										>
											<span><?php 
                echo esc_html( $item['label'] );
                ?></span>
											<?php 
                if ( 'news' === $tab && Releases::has_unseen() ) {
                    ?>
												<span class="chic-news-badge"><?php 
                    esc_html_e( 'New', 'chic-checkout' );
                    ?></span>
											<?php 
                }
                ?>
											<?php 
                ?>
										</a>
									</li>
								<?php 
            }
            ?>
							</ul>
						<?php 
        }
        ?>
					</nav>

					<div class="chic-settings__main">
						<fieldset>
						<?php 
        foreach ( $layout as $group ) {
            ?>
							<?php 
            foreach ( $group['items'] as $tab => $item ) {
                ?>
								<section class="chic-tab-page" data-page="<?php 
                echo esc_attr( $tab );
                ?>"<?php 
                echo ( $tab === $active_tab ? '' : ' hidden' );
                ?>>
									<h2 class="chic-settings__title"><?php 
                echo esc_html( $item['label'] );
                ?></h2>
									<?php 
                if ( $item['subs'] ) {
                    ?>
										<nav class="nav-tab-wrapper chic-subtabs" aria-label="<?php 
                    echo esc_attr( $item['label'] );
                    ?>">
											<?php 
                    foreach ( $item['subs'] as $sub => $sub_label ) {
                        ?>
												<?php 
                        $current = $tab === $active_tab && $sub === $active_sub;
                        ?>
												<a
													href="<?php 
                        echo esc_url( self::tab_url( $tab, $sub ) );
                        ?>"
													class="nav-tab chic-subtab<?php 
                        echo ( $current || $tab !== $active_tab && array_key_first( $item['subs'] ) === $sub ? ' nav-tab-active' : '' );
                        ?>"
													data-tab="<?php 
                        echo esc_attr( $tab );
                        ?>"
													data-sub="<?php 
                        echo esc_attr( $sub );
                        ?>"
												><?php 
                        echo esc_html( $sub_label );
                        ?></a>
											<?php 
                    }
                    ?>
										</nav>
									<?php 
                }
                ?>
									<?php 
                $keys = ( $item['subs'] ? array_keys( $item['subs'] ) : array('') );
                foreach ( $keys as $sub ) {
                    $panel = ( '' === $sub ? $tab : $tab . '-' . $sub );
                    $visible = '' === $sub || (( $tab === $active_tab ? $sub === $active_sub : $sub === $keys[0] ));
                    ?>
										<div class="chic-tab-panel" data-tab-panel="<?php 
                    echo esc_attr( $panel );
                    ?>"<?php 
                    echo ( $visible ? '' : ' hidden' );
                    ?>>
											<?php 
                    self::render_panel_notice( $panel );
                    ?>
											<?php 
                    if ( 'checkout-fields' === $panel ) {
                        Checkout_Fields_Admin::render();
                    }
                    ?>
											<table class="form-table" role="presentation">
												<?php 
                    self::render_fields( $panels[$panel] ?? array() );
                    ?>
											</table>
											<?php 
                    if ( !Edition::has_pro_code() ) {
                        Pro_Upsell::render( $panel );
                    }
                    ?>
										</div>
									<?php 
                }
                ?>
								</section>
							<?php 
            }
            ?>
						<?php 
        }
        ?>
						</fieldset>

						<div class="chic-settings__save"><?php 
        submit_button(
            null,
            'primary',
            'submit',
            false
        );
        ?></div>
					</div>
				</div>
			</form>
		</div>
		<?php 
    }

}
