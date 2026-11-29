<?php

/**
 * Règles du mot de passe choisi par le client : création de compte au checkout (et
 * dans la popin du panier) et page « Mot de passe oublié ».
 *
 * Version gratuite : 8 caractères au moins. Version Pro : longueur et types de
 * caractères exigés réglables (Checkout → Identification). Les mêmes règles sont
 * transmises au front (config `passwordRules`) pour la liste affichée sous le champ ;
 * la vérification qui compte reste celle du serveur.
 *
 * @package ChicCheckout
 */
namespace ChicCheckout;

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
final class Password_Policy {
    const DEFAULT_MIN_LENGTH = 8;

    const MIN_LENGTH_FLOOR = 6;

    const MIN_LENGTH_CEIL = 64;

    /** Types de caractères exigibles (version Pro) : clé => motif PCRE. */
    const PATTERNS = array(
        'uppercase' => '/\\p{Lu}/u',
        'lowercase' => '/\\p{Ll}/u',
        'digit'     => '/\\p{N}/u',
        'special'   => '/[^\\p{L}\\p{N}]/u',
    );

    public static function defaults() : array {
        return array(
            'min_length' => self::DEFAULT_MIN_LENGTH,
            'uppercase'  => false,
            'lowercase'  => false,
            'digit'      => false,
            'special'    => false,
        );
    }

    /** Règles en vigueur sur la boutique. */
    public static function rules() : array {
        $rules = self::defaults();
        return (array) apply_filters( 'chic_checkout_password_rules', $rules );
    }

    /**
     * @param mixed $raw
     */
    public static function sanitize( $raw ) : array {
        $raw = ( is_array( $raw ) ? $raw : array() );
        $rules = array(
            'min_length' => min( self::MIN_LENGTH_CEIL, max( self::MIN_LENGTH_FLOOR, absint( $raw['min_length'] ?? self::DEFAULT_MIN_LENGTH ) ) ),
        );
        foreach ( array_keys( self::PATTERNS ) as $key ) {
            $rules[$key] = !empty( $raw[$key] );
        }
        return $rules;
    }

    /** Libellé de chaque règle, dans l'ordre d'affichage (mêmes textes que le front). */
    public static function labels( array $rules ) : array {
        /* translators: %d: nombre minimum de caractères. */
        $min_length = sprintf( __( 'Au moins %d caractères', 'chic-checkout' ), (int) $rules['min_length'] );
        $labels = array(
            'min_length' => $min_length,
        );
        $texts = array(
            'uppercase' => __( 'Une majuscule', 'chic-checkout' ),
            'lowercase' => __( 'Une minuscule', 'chic-checkout' ),
            'digit'     => __( 'Un chiffre', 'chic-checkout' ),
            'special'   => __( 'Un caractère spécial (!, ?, #…)', 'chic-checkout' ),
        );
        foreach ( $texts as $key => $text ) {
            if ( !empty( $rules[$key] ) ) {
                $labels[$key] = $text;
            }
        }
        return $labels;
    }

    /** Règles non respectées par ce mot de passe (clés), vide si tout est bon. */
    public static function failures( string $password, ?array $rules = null ) : array {
        $rules = $rules ?? self::rules();
        $failed = array();
        if ( mb_strlen( $password ) < (int) $rules['min_length'] ) {
            $failed[] = 'min_length';
        }
        foreach ( self::PATTERNS as $key => $pattern ) {
            if ( !empty( $rules[$key] ) && !preg_match( $pattern, $password ) ) {
                $failed[] = $key;
            }
        }
        return $failed;
    }

    /** Message d'erreur à afficher, ou chaîne vide si le mot de passe est accepté. */
    public static function validate( string $password ) : string {
        $rules = self::rules();
        $failed = self::failures( $password, $rules );
        if ( !$failed ) {
            return '';
        }
        $labels = self::labels( $rules );
        $missing = array_map( static function ( string $key ) use($labels) : string {
            return ( function_exists( 'mb_strtolower' ) ? mb_strtolower( $labels[$key] ) : strtolower( $labels[$key] ) );
        }, $failed );
        /* translators: %s: règles manquantes, séparées par des virgules. */
        return sprintf( __( 'Votre mot de passe doit contenir : %s.', 'chic-checkout' ), implode( ', ', $missing ) );
    }

    /** Config transmise au front (voir src/lib/password-rules.ts). */
    public static function for_js() : array {
        $rules = self::rules();
        return array(
            'minLength' => (int) $rules['min_length'],
            'uppercase' => (bool) $rules['uppercase'],
            'lowercase' => (bool) $rules['lowercase'],
            'digit'     => (bool) $rules['digit'],
            'special'   => (bool) $rules['special'],
        );
    }

}
