<?php
/**
 * Messages d'erreur de paiement affichés au client, en français et modifiables dans
 * l'onglet Textes (Text_Overrides : ce fichier est lu par front_strings()).
 *
 * Le plugin « Payment Plugins for Stripe WooCommerce » traduit lui-même les refus
 * renvoyés par Stripe (code puis decline_code, voir WC_Stripe_Gateway::get_error_message())
 * mais ne fournit pas de traduction française : le client lisait « The card has been
 * declined for an unknown reason. ». Son filtre wc_stripe_get_error_messages permet de
 * remplacer ces messages par code. Les mêmes textes servent côté React pour les erreurs
 * renvoyées par Stripe.js (src/lib/payment-errors.ts) : un remplacement dans l'onglet
 * Textes s'applique aux deux.
 *
 * @package ChicCheckout
 */

namespace ChicCheckout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Payment_Messages {

	public function __construct() {
		add_filter( 'wc_stripe_get_error_messages', array( $this, 'filter_stripe_messages' ), 20 );
	}

	/**
	 * Code d'erreur Stripe (code ou decline_code) => message client.
	 *
	 * Refus pour fraude, carte perdue ou volée : message de refus générique, comme le
	 * recommande Stripe (ne jamais en indiquer la raison au client).
	 *
	 * @return array<string, string>
	 */
	public static function messages(): array {
		$declined     = __( 'Your card was declined. Contact your bank or choose another payment method.', 'chic-checkout' );
		$number       = __( 'The card number is incorrect.', 'chic-checkout' );
		$cvc          = __( 'The security code (CVC) is incorrect.', 'chic-checkout' );
		$expiry       = __( 'The card’s expiry date is incorrect.', 'chic-checkout' );
		$authenticate = __( 'Your bank could not confirm the payment. Try again or choose another payment method.', 'chic-checkout' );

		return array(
			'stripe_cc_generic'                    => __( 'The card payment did not go through. Please try again.', 'chic-checkout' ),
			'processing_error'                     => __( 'An error occurred while processing the card. Please try again.', 'chic-checkout' ),
			'card_declined'                        => $declined,
			'generic_decline'                      => $declined,
			'do_not_honor'                         => $declined,
			'call_issuer'                          => $declined,
			'fraudulent'                           => $declined,
			'lost_card'                            => $declined,
			'stolen_card'                          => $declined,
			'pickup_card'                          => $declined,
			'restricted_card'                      => $declined,
			'security_violation'                   => $declined,
			'transaction_not_allowed'              => $declined,
			'insufficient_funds'                   => __( 'Your card was declined: insufficient funds. Choose another card or another payment method.', 'chic-checkout' ),
			'expired_card'                         => __( 'Your card has expired. Choose another card.', 'chic-checkout' ),
			'card_not_supported'                   => __( 'This card does not allow this type of purchase. Choose another card.', 'chic-checkout' ),
			'currency_not_supported'               => __( 'This card does not allow payments in this currency. Choose another card.', 'chic-checkout' ),
			'card_velocity_exceeded'               => __( 'Too many attempts with this card. Try again later or choose another card.', 'chic-checkout' ),
			'card_decline_rate_limit_exceeded'     => __( 'Too many attempts with this card. Try again later or choose another card.', 'chic-checkout' ),
			'incorrect_number'                     => $number,
			'invalid_number'                       => $number,
			'incomplete_number'                    => __( 'The card number is incomplete.', 'chic-checkout' ),
			'incorrect_cvc'                        => $cvc,
			'invalid_cvc'                          => $cvc,
			'incomplete_cvc'                       => __( 'The security code (CVC) is incomplete.', 'chic-checkout' ),
			'invalid_expiry_month'                 => $expiry,
			'invalid_expiry_year'                  => $expiry,
			'invalid_expiry_year_past'             => $expiry,
			'incomplete_expiry'                    => __( 'The card’s expiry date is incomplete.', 'chic-checkout' ),
			'authentication_required'              => $authenticate,
			'payment_intent_authentication_failure' => $authenticate,
			'payment_cancelled'                    => __( 'The payment was cancelled.', 'chic-checkout' ),
		);
	}

	/**
	 * @param mixed $messages Messages du plugin Stripe, indexés par code.
	 * @return mixed
	 */
	public function filter_stripe_messages( $messages ) {
		if ( ! is_array( $messages ) ) {
			return $messages;
		}
		return array_merge( $messages, self::messages() );
	}
}
