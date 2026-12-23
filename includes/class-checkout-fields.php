<?php

/**
 * Champs du checkout : réglages du marchand (afficher, obligatoire, libellé, texte
 * d'exemple) appliqués au formulaire React et aux contrôles du serveur.
 *
 * Réglages dans une seule option (OPTION), versionnée, qui n'enregistre que ce qui
 * diffère du formulaire d'origine : sans option, rien ne change.
 *
 * Un champ masqué n'est ni affiché ni exigé, mais reste connu de WooCommerce : les
 * extensions de taxes, de livraison et de paiement le trouvent toujours, et le nom d'un
 * point relais est encore enregistré dans l'adresse (ligne 2).
 *
 * WooCommerce contrôle facturation et livraison avec les mêmes règles de pays. Pendant une
 * commande Chic-checkout, les champs réglés ici y sont donc rendus facultatifs, puis
 * contrôlés par nos soins, chacun selon son adresse (missing()).
 *
 * @package ChicCheckout
 */
namespace ChicCheckout;

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
class Checkout_Fields {
    const OPTION = 'chic_checkout_fields';

    const VERSION = 1;

    const SCOPES = array('shipping', 'billing');

    /** Champs d'une adresse, dans l'ordre du formulaire. */
    const KEYS = array(
        'first_name',
        'last_name',
        'company',
        'address_1',
        'address_2',
        'city',
        'postcode',
        'country',
        'state',
        'phone'
    );

    /** Champs que le marchand peut masquer ou rendre facultatifs. */
    const OPTIONAL_KEYS = array('company', 'address_2', 'phone');

    const LABEL_MAX = 80;

    public function __construct() {
        add_action( 'admin_init', array($this, 'register_setting') );
        add_filter( 'woocommerce_get_country_locale', array($this, 'relax_locales'), 100 );
        add_filter( 'woocommerce_get_country_locale_default', array($this, 'relax_fields'), 100 );
        add_filter( 'woocommerce_checkout_fields', array($this, 'relax_classic_fields'), 1000 );
        add_action(
            'woocommerce_store_api_checkout_update_order_from_request',
            array($this, 'validate_store_api_order'),
            5,
            2
        );
        add_action(
            'woocommerce_after_checkout_validation',
            array($this, 'validate_classic_order'),
            5,
            2
        );
    }

    public function register_setting() : void {
        // Même groupe que les autres réglages : un seul formulaire, un seul « Enregistrer ».
        register_setting( Settings::PAGE_SLUG, self::OPTION, array(
            'sanitize_callback' => array(self::class, 'sanitize'),
        ) );
    }

    /* ----------------------------------------------------------------- Réglages */
    /**
     * Réglages enregistrés, complets et bien formés.
     *
     * @return array{version:int,defaults:array<string,array<string,array<string,mixed>>>,order:array<string,string[]>,widths:array<string,array<string,string>>,custom:array<int,array<string,mixed>>}
     */
    public static function stored() : array {
        $stored = get_option( self::OPTION, array() );
        $stored = ( is_array( $stored ) ? $stored : array() );
        $empty = array(
            'version'  => self::VERSION,
            'defaults' => array(),
            'order'    => array(),
            'widths'   => array(),
            'custom'   => array(),
        );
        foreach ( array(
            'defaults',
            'order',
            'widths',
            'custom'
        ) as $key ) {
            $empty[$key] = ( is_array( $stored[$key] ?? null ) ? $stored[$key] : array() );
        }
        return $empty;
    }

    /** Règle d'origine d'un champ (formulaire de Chic-checkout sans réglage). */
    public static function original_rule( string $key ) : array {
        return array(
            'visible'     => 'company' !== $key,
            'required'    => !in_array( $key, array('company', 'address_2'), true ),
            'label'       => '',
            'placeholder' => '',
        );
    }

    /**
     * Règle appliquée d'un champ. Un champ verrouillé (voir lock_reason()) reste affiché
     * et obligatoire quel que soit le réglage enregistré, qui revient ensuite tel quel.
     *
     * @return array{visible:bool,required:bool,label:string,placeholder:string,enforced:bool}
     */
    public static function rule( string $scope, string $key ) : array {
        $stored = self::stored()['defaults'][$scope][$key] ?? array();
        $rule = array_merge( self::original_rule( $key ), array_intersect_key( $stored, self::original_rule( $key ) ) );
        $rule['enforced'] = isset( $stored['visible'] ) || isset( $stored['required'] );
        if ( '' !== self::lock_reason( $key ) ) {
            $original = self::original_rule( $key );
            $rule['visible'] = $original['visible'];
            $rule['required'] = $original['required'];
            $rule['enforced'] = false;
        }
        $rule['required'] = $rule['visible'] && $rule['required'];
        return $rule;
    }

    /**
     * Pourquoi un champ ne peut être ni masqué ni rendu facultatif ('' s'il peut l'être).
     */
    public static function lock_reason( string $key ) : string {
        $reason = '';
        if ( 'email' === $key ) {
            $reason = __( 'WooCommerce needs the email to create the order and send the confirmation.', 'chic-checkout' );
        } elseif ( 'country' === $key ) {
            $reason = __( 'The country sets the taxes, shipping methods and address format.', 'chic-checkout' );
        } elseif ( in_array( $key, array('city', 'postcode', 'state'), true ) ) {
            $reason = __( 'Shown and required according to the customer’s country.', 'chic-checkout' );
        } elseif ( !in_array( $key, self::OPTIONAL_KEYS, true ) ) {
            $reason = __( 'Required by WooCommerce and payment methods.', 'chic-checkout' );
        } elseif ( 'phone' === $key ) {
            $carriers = array_filter( array(( Integrations::is_enabled( 'boxtal' ) ? 'Boxtal Connect' : '' ), ( Integrations::is_enabled( 'laposte' ) ? 'La Poste Pro Expéditions' : '' )) );
            if ( $carriers ) {
                /* translators: %s: name of the active shipping plugin(s) */
                $reason = sprintf( __( 'Needed by %s to notify the customer of the delivery.', 'chic-checkout' ), implode( ', ', $carriers ) );
            }
        }
        /**
         * Verrouille (texte d'explication) ou déverrouille un champ du checkout, par exemple
         * pour une extension de paiement ou de livraison qui en a besoin. Seuls la société,
         * l'adresse (ligne 2) et le téléphone peuvent être déverrouillés.
         *
         * @param string $reason Explication affichée au marchand, '' si le champ est libre.
         * @param string $key    Champ (company, address_2, phone…).
         */
        $filtered = (string) apply_filters( 'chic_checkout_field_lock_reason', $reason, $key );
        return ( in_array( $key, self::OPTIONAL_KEYS, true ) || '' !== $filtered ? $filtered : $reason );
    }

    /** Configuration transmise au checkout React (voir src/lib/fields.ts). */
    public static function front_config() : array {
        $config = array();
        foreach ( self::SCOPES as $scope ) {
            foreach ( self::KEYS as $key ) {
                $rule = self::rule( $scope, $key );
                $rule['label'] = Polylang_Strings::translate( $rule['label'] );
                $rule['placeholder'] = Polylang_Strings::translate( $rule['placeholder'] );
                $config[$scope][$key] = $rule;
            }
        }
        $email = self::stored()['defaults']['login']['email'] ?? array();
        $config['email'] = array(
            'label'       => Polylang_Strings::translate( (string) ($email['label'] ?? '') ),
            'placeholder' => Polylang_Strings::translate( (string) ($email['placeholder'] ?? '') ),
        );
        return $config;
    }

    /**
     * Champs d'une étape dans l'ordre du formulaire. Avec le formulaire de livraison
     * progressif, le pays vient avant l'adresse (il guide l'autocomplétion).
     *
     * @return string[]
     */
    public static function natural_order( string $scope ) : array {
        if ( 'login' === $scope ) {
            return array('email');
        }
        if ( 'shipping' === $scope && Settings::get()['progressive_shipping_form'] ) {
            return array(
                'first_name',
                'last_name',
                'company',
                'country',
                'address_1',
                'address_2',
                'city',
                'postcode',
                'state',
                'phone'
            );
        }
        return self::KEYS;
    }

    /**
     * Textes saisis par le marchand, à proposer à la traduction (Polylang).
     *
     * @return array<string, string> Nom lisible => texte.
     */
    public static function translatable_strings() : array {
        $strings = array();
        $labels = self::labels();
        $steps = self::step_labels();
        foreach ( self::stored()['defaults'] as $scope => $fields ) {
            foreach ( (array) $fields as $key => $field ) {
                $name = sprintf( '%s - %s', $steps[$scope] ?? $scope, $labels[$key] ?? $key );
                /* translators: %s: step and field name */
                $strings[sprintf( __( 'Checkout field - %s - Label', 'chic-checkout' ), $name )] = (string) ($field['label'] ?? '');
                /* translators: %s: step and field name */
                $strings[sprintf( __( 'Checkout field - %s - Placeholder', 'chic-checkout' ), $name )] = (string) ($field['placeholder'] ?? '');
            }
        }
        return $strings;
    }

    /** Libellés d'origine des champs, comme dans le formulaire React. */
    public static function labels() : array {
        return array(
            'email'      => __( 'Email', 'chic-checkout' ),
            'first_name' => __( 'First name', 'chic-checkout' ),
            'last_name'  => __( 'Last name', 'chic-checkout' ),
            'company'    => __( 'Company', 'chic-checkout' ),
            'address_1'  => __( 'Address', 'chic-checkout' ),
            'address_2'  => __( 'Address (line 2)', 'chic-checkout' ),
            'city'       => __( 'City', 'chic-checkout' ),
            'postcode'   => __( 'Postcode', 'chic-checkout' ),
            'country'    => __( 'Country', 'chic-checkout' ),
            'state'      => __( 'Region', 'chic-checkout' ),
            'phone'      => __( 'Phone', 'chic-checkout' ),
        );
    }

    /**
     * Parties du formulaire. Textes traduits, et non les noms d'étapes du marchand : ceux-ci
     * sont enregistrés dans une seule langue et ne suivraient pas celle de l'administration.
     */
    public static function step_labels() : array {
        return array(
            'login'    => __( 'Contact', 'chic-checkout' ),
            'shipping' => __( 'Shipping address', 'chic-checkout' ),
            'billing'  => __( 'Billing address', 'chic-checkout' ),
        );
    }

    /**
     * Réglages envoyés par l'écran d'administration (JSON) ou par du code (tableau).
     * Valeur absente ou illisible : réglages actuels conservés.
     *
     * @param mixed $value
     */
    public static function sanitize( $value ) : array {
        $stored = self::stored();
        if ( is_string( $value ) ) {
            $value = json_decode( $value, true );
        }
        if ( !is_array( $value ) ) {
            return $stored;
        }
        $clean = $stored;
        $clean['defaults'] = self::sanitize_defaults( ( is_array( $value['defaults'] ?? null ) ? $value['defaults'] : array() ) );
        return $clean;
    }

    private static function sanitize_defaults( array $raw ) : array {
        $clean = array();
        foreach ( array_merge( array('login'), self::SCOPES ) as $scope ) {
            foreach ( ( 'login' === $scope ? array('email') : self::KEYS ) as $key ) {
                $field = $raw[$scope][$key] ?? null;
                if ( !is_array( $field ) ) {
                    continue;
                }
                $entry = array();
                if ( in_array( $key, self::OPTIONAL_KEYS, true ) ) {
                    $original = self::original_rule( $key );
                    foreach ( array('visible', 'required') as $flag ) {
                        $flag_value = ( isset( $field[$flag] ) ? rest_sanitize_boolean( $field[$flag] ) : $original[$flag] );
                        if ( $flag_value !== $original[$flag] ) {
                            $entry[$flag] = $flag_value;
                        }
                    }
                }
                foreach ( array('label', 'placeholder') as $text ) {
                    $text_value = self::sanitize_text( $field[$text] ?? '' );
                    if ( '' !== $text_value ) {
                        $entry[$text] = $text_value;
                    }
                }
                if ( $entry ) {
                    $clean[$scope][$key] = $entry;
                }
            }
        }
        return $clean;
    }

    /** @param mixed $value */
    public static function sanitize_text( $value, int $max = self::LABEL_MAX ) : string {
        return ( is_scalar( $value ) ? mb_substr( sanitize_text_field( (string) $value ), 0, $max ) : '' );
    }

    /** Retour au formulaire d'origine de Chic-checkout. */
    public static function reset() : void {
        $stored = self::stored();
        $stored['defaults'] = array();
        if ( $stored['order'] || $stored['widths'] || $stored['custom'] ) {
            update_option( self::OPTION, $stored );
            return;
        }
        delete_option( self::OPTION );
    }

    /* ------------------------------------------------------ Contrôles du serveur */
    /** Champs réglés par le marchand sur au moins une adresse. */
    private static function managed_keys() : array {
        return array_values( array_filter( self::OPTIONAL_KEYS, static fn( $key ) => self::rule( 'shipping', $key )['enforced'] || self::rule( 'billing', $key )['enforced'] ) );
    }

    /**
     * Requête d'une commande passée avec le formulaire de Chic-checkout ? Les paiements
     * express du panier n'affichent aucun formulaire : ils gardent les règles de WooCommerce.
     */
    public static function is_chic_request() : bool {
        if ( !empty( $_SERVER['HTTP_X_CHIC_CHECKOUT'] ) ) {
            return empty( $_SERVER['HTTP_X_CHIC_EXPRESS'] );
        }
        return self::is_paypal_request();
    }

    /**
     * Paiement PayPal du checkout : le plugin PayPal finalise la commande par le checkout
     * classique de WooCommerce. lib/paypal.ts signale nos requêtes avec `chic_checkout`.
     */
    private static function is_paypal_request() : bool {
        static $is_paypal = null;
        if ( null === $is_paypal ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- lecture seule, aucune action.
            $is_ppcp = isset( $_GET['wc-ajax'] ) && 'wc_ppcp_frontend_request' === $_GET['wc-ajax'];
            $body = ( $is_ppcp ? json_decode( (string) file_get_contents( 'php://input' ), true ) : null );
            $is_paypal = is_array( $body ) && !empty( $body['chic_checkout'] );
        }
        return $is_paypal;
    }

    /** @param mixed $fields Règles d'un pays (ou par défaut) : champ => propriétés. */
    public function relax_fields( $fields ) {
        if ( !is_array( $fields ) || !self::is_chic_request() ) {
            return $fields;
        }
        foreach ( self::managed_keys() as $key ) {
            if ( isset( $fields[$key] ) ) {
                $fields[$key]['required'] = false;
            }
        }
        return $fields;
    }

    /** @param mixed $locales Pays => règles. */
    public function relax_locales( $locales ) {
        return ( is_array( $locales ) && self::is_chic_request() ? array_map( array($this, 'relax_fields'), $locales ) : $locales );
    }

    /** @param mixed $fieldsets */
    public function relax_classic_fields( $fieldsets ) {
        if ( !is_array( $fieldsets ) || !self::is_chic_request() ) {
            return $fieldsets;
        }
        foreach ( self::SCOPES as $scope ) {
            foreach ( self::managed_keys() as $key ) {
                $id = $scope . '_' . $key;
                if ( isset( $fieldsets[$scope][$id] ) ) {
                    $fieldsets[$scope][$id]['required'] = false;
                } elseif ( self::rule( $scope, $key )['visible'] ) {
                    // Champ coupé dans WooCommerce mais affiché par Chic-checkout : déclaré,
                    // sinon sa valeur serait ignorée à la création de la commande.
                    $fieldsets[$scope][$id] = array(
                        'label'    => self::label( $scope, $key ),
                        'required' => false,
                    );
                }
            }
        }
        return $fieldsets;
    }

    public static function label( string $scope, string $key ) : string {
        $label = Polylang_Strings::translate( self::rule( $scope, $key )['label'] );
        return ( '' !== $label ? $label : self::labels()[$key] );
    }

    /**
     * Messages des champs obligatoires vides.
     *
     * @param callable(string,string):string $value Valeur d'un champ (adresse, champ).
     * @return string[]
     */
    private static function missing( bool $needs_shipping, callable $value ) : array {
        $messages = array();
        foreach ( ( $needs_shipping ? self::SCOPES : array('billing') ) as $scope ) {
            foreach ( self::managed_keys() as $key ) {
                $rule = self::rule( $scope, $key );
                // Adresse non réglée : son formulaire demande le champ, mais une adresse reprise
                // de la livraison n'est pas refusée pour autant.
                if ( $rule['enforced'] && $rule['required'] && '' === trim( $value( $scope, $key ) ) ) {
                    /* translators: %s: field label */
                    $messages[] = sprintf( __( '%s is a required field.', 'chic-checkout' ), self::label( $scope, $key ) );
                }
            }
        }
        return array_values( array_unique( $messages ) );
    }

    /**
     * @throws \Automattic\WooCommerce\StoreApi\Exceptions\RouteException Champ obligatoire vide.
     */
    public function validate_store_api_order( \WC_Order $order, \WP_REST_Request $request ) : void {
        if ( 'POST' !== $request->get_method() || !self::is_chic_request() ) {
            return;
        }
        $messages = self::missing( WC()->cart && WC()->cart->needs_shipping(), static fn( $scope, $key ) => (string) $order->{"get_{$scope}_{$key}"}() );
        if ( $messages ) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- réponse JSON, affichée en texte par React.
            throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException('chic_checkout_required_field', implode( ' ', $messages ), 400);
        }
    }

    /**
     * @param array     $data   Champs envoyés.
     * @param \WP_Error $errors
     */
    public function validate_classic_order( $data, $errors ) : void {
        if ( !self::is_chic_request() ) {
            return;
        }
        $messages = self::missing( WC()->cart && WC()->cart->needs_shipping(), static fn( $scope, $key ) => (string) ($data[$scope . '_' . $key] ?? '') );
        foreach ( $messages as $index => $message ) {
            $errors->add( 'chic_checkout_required_' . $index, esc_html( $message ) );
        }
    }

}
