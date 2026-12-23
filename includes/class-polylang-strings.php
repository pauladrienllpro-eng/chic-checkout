<?php

/**
 * Intégration Polylang : traduction du contenu configuré par l'admin (libellés,
 * textes de la popin de contact, blocs de réassurance...). Indépendant des chaînes
 * fixes de l'UI, gérées via wp-i18n/Loco Translate côté React (voir class-assets.php
 * et src/lib/i18n.ts) — ici il s'agit de contenu saisi dans l'écran de réglages, que
 * seul l'admin du site peut traduire lui-même, langue par langue.
 *
 * No-op complet si Polylang n'est pas actif : chaque appel est gardé par
 * function_exists(), aucune dépendance dure sur le plugin.
 *
 * @package ChicCheckout
 */
namespace ChicCheckout;

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
class Polylang_Strings {
    /** Onglet affiché dans Polylang > Traduction des chaînes. */
    const GROUP = 'Chic-checkout';

    /**
     * Libellé lisible (colonne "Chaîne" de l'écran Polylang) pour chaque champ de
     * réglage à texte libre configurable par l'admin. Les champs purement techniques
     * (URLs, identifiants, couleurs...) n'y figurent pas : rien à traduire pour eux.
     */
    public static function fields() : array {
        $fields = array(
            'back_label'                   => __( 'Back to cart button', 'chic-checkout' ),
            'logo_text'                    => __( 'Logo text', 'chic-checkout' ),
            'order_summary_label'          => __( 'Order summary title', 'chic-checkout' ),
            'step_name_1'                  => __( 'Step 1 name', 'chic-checkout' ),
            'step_name_2'                  => __( 'Step 2 name', 'chic-checkout' ),
            'step_name_3'                  => __( 'Step 3 name', 'chic-checkout' ),
            'free_shipping_label'          => __( 'Free shipping label', 'chic-checkout' ),
            'cta_login_email_label'        => __( 'Button - Sign in (email)', 'chic-checkout' ),
            'cta_login_password_label'     => __( 'Button - Sign in (password)', 'chic-checkout' ),
            'cta_login_guest_label'        => __( 'Button - Continue as guest', 'chic-checkout' ),
            'cta_login_register_label'     => __( 'Button - Create my account', 'chic-checkout' ),
            'cta_shipping_address_label'   => __( 'Button - Shipping address', 'chic-checkout' ),
            'cta_shipping_method_label'    => __( 'Button - Shipping method', 'chic-checkout' ),
            'cta_billing_label'            => __( 'Button - Billing', 'chic-checkout' ),
            'cta_payment_label'            => __( 'Button - Payment', 'chic-checkout' ),
            'terms_checkbox_label'         => __( 'Terms and conditions checkbox text', 'chic-checkout' ),
            'login_intro_title'            => __( 'Sign-in step title', 'chic-checkout' ),
            'login_intro_text'             => __( 'Sign-in step text', 'chic-checkout' ),
            'contact_label'                => __( 'Contact button label', 'chic-checkout' ),
            'contact_popup_title'          => __( 'Contact popup title', 'chic-checkout' ),
            'contact_popup_text'           => __( 'Contact popup text', 'chic-checkout' ),
            'footer_contrast_toggle_label' => __( 'Contrast toggle label', 'chic-checkout' ),
            'thankyou_intro_text'          => __( 'Intro text (confirmation page)', 'chic-checkout' ),
            'thankyou_back_label'          => __( 'Back button (confirmation page)', 'chic-checkout' ),
            'cart_back_label'              => __( 'Back button (cart)', 'chic-checkout' ),
            'empty_cart_text'              => __( 'Empty cart text', 'chic-checkout' ),
        );
        return $fields;
    }

    public function __construct() {
        add_action( 'init', array($this, 'register_strings') );
    }

    /**
     * Enregistre chaque chaîne configurée auprès de Polylang. Tourne sur CHAQUE
     * chargement (init), pas seulement à l'activation : c'est ce qui permet à l'écran
     * "Traduction des chaînes" de refléter immédiatement un réglage tout juste modifié,
     * sans étape de synchronisation manuelle.
     */
    public function register_strings() : void {
        if ( !function_exists( 'pll_register_string' ) ) {
            return;
        }
        $settings = Settings::get();
        foreach ( self::fields() as $key => $label ) {
            self::register( $label, (string) ($settings[$key] ?? '') );
        }
        // Listes à taille variable (jusqu'à 5 liens footer, 4 blocs réassurance) :
        // Polylang associe la traduction au CONTENU de la chaîne, pas à ce nom généré —
        // un réordonnancement des lignes en admin ne fait donc perdre aucune traduction
        // déjà saisie, seul le libellé affiché dans son propre écran change de position.
        foreach ( $settings['footer_links'] as $index => $row ) {
            self::register( sprintf( 
                /* translators: %d: row number */
                __( 'Footer - Link %d - Label', 'chic-checkout' ),
                $index + 1
             ), (string) ($row['label'] ?? '') );
        }
        foreach ( $settings['reassurance_items'] as $index => $row ) {
            self::register( sprintf( 
                /* translators: %d: row number */
                __( 'Reassurance - Block %d - Title', 'chic-checkout' ),
                $index + 1
             ), (string) ($row['title'] ?? '') );
            self::register( sprintf( 
                /* translators: %d: row number */
                __( 'Reassurance - Block %d - Text', 'chic-checkout' ),
                $index + 1
             ), (string) ($row['text'] ?? '') );
        }
        foreach ( Checkout_Fields::translatable_strings() as $name => $value ) {
            self::register( $name, $value );
        }
    }

    private static function register( string $name, string $value ) : void {
        if ( '' === $value ) {
            return;
        }
        pll_register_string( $name, $value, self::GROUP );
    }

    /**
     * Traduit une valeur déjà enregistrée dans la langue actuellement affichée —
     * renvoyée telle quelle si Polylang est inactif ou si la chaîne est vide (rien
     * d'enregistré pour une valeur vide, voir register() ci-dessus).
     */
    public static function translate( string $value ) : string {
        if ( '' === $value || !function_exists( 'pll__' ) ) {
            return $value;
        }
        return pll__( $value );
    }

}
