<?php
/**
 * Texte suggéré pour la politique de confidentialité du site (Réglages >
 * Confidentialité) : données transmises à Freemius pour la licence, et, si le marchand
 * les a activées, statistiques agrégées et pseudonymes (deux versions du texte).
 *
 * Liste alignée sur ce qu'envoie le SDK Freemius 2.13 (Freemius::get_opt_in_params(),
 * FS_Permission_Manager) : les permissions « essentials » et « events » sont exigées
 * par l'activation d'une licence ; « diagnostic » et « extensions » sont facultatives
 * et décochées par défaut (voir chic-checkout.php).
 *
 * @package ChicCheckout
 */

namespace ChicCheckout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Privacy {

	public function __construct() {
		add_action( 'admin_init', array( $this, 'add_policy_content' ) );
	}

	public function add_policy_content(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		// Statistiques locales seules : rien n'est transmis, le texte de base reste exact.
		$stats = class_exists( Stats_Settings::class ) && Stats_Settings::is_sharing();

		$content = '<p class="privacy-policy-tutorial">' . ( $stats
			? esc_html__( 'This text concerns the site’s administration. Chic-checkout statistics are enabled: only daily aggregated counters are sent, no personal data about your customers.', 'chic-checkout' )
			: esc_html__( 'This text concerns the site’s administration, not your customers’ data: Chic-checkout does not send any order or customer data to a third-party service.', 'chic-checkout' ) ) . '</p>'
			. '<p><strong class="privacy-policy-tutorial">' . esc_html__( 'Suggested text:', 'chic-checkout' ) . ' </strong>'
			. ( Edition::has_pro_code()
				? esc_html__( 'This site uses the Chic-checkout plugin, whose license is managed by Freemius, Inc. (United States). When the license is activated, and then during periodic license and update checks, the following is sent to Freemius: the email address, first name and last name of the administrator who activates the license, the site’s address (URL) and a technical site identifier, the license key, the versions of the plugin and of its Freemius SDK, the plugin’s status (active, deactivated, uninstalled) and the server’s IP address. The WordPress and PHP versions, the site title and the site language are only sent if the administrator ticks the optional “Diagnostic info” option during activation. This data is used solely to manage the license, updates and support.', 'chic-checkout' )
				: esc_html__( 'This site uses the Chic-checkout plugin. Only if the administrator has agreed to it (an offer shown after installation, which can be skipped), Freemius, Inc. (United States) receives: this administrator’s email address, first name and last name, the site’s address (URL) and a technical site identifier, the versions of the plugin and of its Freemius SDK, the plugin’s status (active, deactivated, uninstalled) and the server’s IP address. The WordPress and PHP versions, the site title and the site language are only sent if the administrator ticks the optional “Diagnostic info” option. This data is used to notify about important updates and to improve the plugin. Without this consent, nothing is sent to Freemius.', 'chic-checkout' ) )
			. ' ' . ( $stats
				? ( Edition::has_pro_code()
					? esc_html__( 'This site also shares aggregated statistics about the checkout funnel with the publisher of Chic-checkout: only daily counters and ranges (for example the number of carts and checkouts displayed and of paid orders, their breakdown by payment method, shipping method, country, time of day and device type, and the use of checkout features). No personal customer data is sent: no name, email address, postal address or IP address, no entered content and no visitor identifier; no cookie is set for these measurements. Measurements taken in the browser are only taken with the visitor’s consent. These statistics are pseudonymous at site level (random site identifier, linked to its license installation) and hosted in the European Union (Supabase); the host’s technical logs, which contain the IP address of this site’s server, are kept for a few days.', 'chic-checkout' )
					: esc_html__( 'This site also shares aggregated statistics about the checkout funnel with the publisher of Chic-checkout: only daily counters and ranges (for example the number of carts and checkouts displayed and of paid orders, their breakdown by payment method, shipping method, country, time of day and device type, and the use of checkout features). No personal customer data is sent: no name, email address, postal address or IP address, no entered content and no visitor identifier; no cookie is set for these measurements. Measurements taken in the browser are only taken with the visitor’s consent. These statistics are pseudonymous at site level (random site identifier, without the site’s address) and hosted in the European Union (Supabase); the host’s technical logs, which contain the IP address of this site’s server, are kept for a few days.', 'chic-checkout' ) )
				: esc_html__( 'No data about your customers or your orders is sent.', 'chic-checkout' ) )
			. '</p>'
			. '<p>' . sprintf(
				/* translators: %s: link to the Freemius privacy policy */
				esc_html__( 'Freemius privacy policy: %s', 'chic-checkout' ),
				'<a href="https://freemius.com/privacy/">https://freemius.com/privacy/</a>'
			) . '</p>';

		wp_add_privacy_policy_content( 'Chic-checkout', wp_kses_post( $content ) );
	}
}
