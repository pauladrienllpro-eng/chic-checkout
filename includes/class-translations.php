<?php
/**
 * Traductions livrées avec l'extension (dossier languages/), dans les deux éditions.
 *
 * Les chaînes source sont en anglais ; le français (et toute autre langue livrée) vient
 * de chic-checkout-{locale}.mo, dans le dossier de l'édition (voir dir()). WordPress ne cherche de lui-même que dans
 * wp-content/languages/plugins/ (packs de translate.wordpress.org) :
 *  - sans pack pour la langue du site, le filtre lang_dir_for_domain lui indique notre
 *    dossier. Le chargement reste « juste à temps » et suit les changements de langue
 *    (switch_to_locale, langue de l'utilisateur en administration, Polylang) ;
 *  - avec un pack, celui-ci reste prioritaire et le fichier livré est chargé après lui,
 *    pour les seules chaînes que le pack ne traduit pas (pack incomplet ou plus ancien).
 *
 * Les scripts React lisent les fichiers JSON nommés par handle
 * (chic-checkout-{locale}-{handle}.json), que wp_set_script_translations() cherche en
 * premier dans ce même dossier.
 *
 * @package ChicCheckout
 */

namespace ChicCheckout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Translations {

	const DOMAIN = 'chic-checkout';

	public static function register(): void {
		add_filter( 'lang_dir_for_domain', array( self::class, 'lang_dir' ), 10, 3 );
		add_action( 'load_textdomain', array( self::class, 'complete_with_bundled' ), 10, 2 );
	}

	/**
	 * Dossier des traductions livrées : languages/pro/ (jeu complet) dans la version Pro,
	 * languages/ (chaînes de la version gratuite seulement) sinon. languages/pro/ est
	 * retiré de la version gratuite (en-tête @fs_premium_only).
	 */
	public static function dir(): string {
		static $dir = null;
		if ( null === $dir ) {
			$dir = is_dir( CHIC_CHECKOUT_DIR . 'languages/pro' ) ? CHIC_CHECKOUT_DIR . 'languages/pro/' : CHIC_CHECKOUT_DIR . 'languages/';
		}
		return $dir;
	}

	/**
	 * @param string|false $path   Dossier trouvé par WordPress (false : aucun).
	 * @param string       $domain Text domain.
	 * @param string       $locale Langue.
	 * @return string|false
	 */
	public static function lang_dir( $path, $domain, $locale ) {
		if ( self::DOMAIN !== $domain || false !== $path ) {
			return $path;
		}
		return is_readable( self::dir() . self::DOMAIN . '-' . $locale . '.mo' ) ? self::dir() : $path;
	}

	/**
	 * Un fichier d'un autre dossier (pack WordPress.org) vient d'être chargé : le fichier
	 * livré pour la même langue le complète.
	 *
	 * @param string $domain Text domain.
	 * @param string $mofile Fichier chargé.
	 */
	public static function complete_with_bundled( $domain, $mofile ): void {
		// Garde anti-réentrance : notre load_textdomain() relance l'action load_textdomain.
		// Une extension qui redirige elle-même les fichiers (Loco Translate : copie dans
		// languages/loco/) relancerait alors ce chargement sans fin (mémoire épuisée, 1.19.0).
		static $loading = false;
		if ( $loading || self::DOMAIN !== $domain || ! is_string( $mofile ) ) {
			return;
		}
		if ( 0 === strpos( wp_normalize_path( $mofile ), wp_normalize_path( self::dir() ) ) ) {
			return;
		}
		if ( ! preg_match( '/' . preg_quote( self::DOMAIN, '/' ) . '-([A-Za-z_@]+)\.(?:mo|l10n\.php)$/', $mofile, $match ) ) {
			return;
		}
		$bundled = self::dir() . self::DOMAIN . '-' . $match[1] . '.mo';
		if ( is_readable( $bundled ) ) {
			$loading = true;
			try {
				load_textdomain( self::DOMAIN, $bundled, $match[1] );
			} finally {
				$loading = false;
			}
		}
	}
}
