<?php
/**
 * Affichage des taxes tel que réglé dans WooCommerce (WooCommerce → Réglages → Taxes).
 *
 * WooCommerce reste seul à calculer : cette classe ne fait que transmettre ses lignes de
 * taxe au panier, au side panel et au checkout (extension Store API « chic-taxes »), et à
 * la page de confirmation. Rien n'est recalculé en JavaScript.
 *
 * L'extension complète la Store API sur trois points : `tax_lines` y est vide en mode
 * « total unique », rien ne donne la part des taxes de livraison (retirées tant que le
 * client n'a pas choisi de mode de livraison), ni si l'adresse du client est connue. Et
 * tous ses montants sont hors taxes, quel que soit l'affichage choisi : `display` donne
 * ceux à afficher quand le panier s'affiche taxes comprises.
 *
 * @package ChicCheckout
 */

namespace ChicCheckout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Tax_Display {

	const EXTEND_NAMESPACE = 'chic-taxes';

	public function __construct() {
		// Le service container de la Store API n'est prêt qu'à ce hook.
		add_action( 'woocommerce_blocks_loaded', array( $this, 'register_extend_schema' ) );
	}

	public function register_extend_schema(): void {
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}
		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema::IDENTIFIER,
				'namespace'       => self::EXTEND_NAMESPACE,
				'data_callback'   => array( $this, 'get_data' ),
				'schema_callback' => array( $this, 'get_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
	}

	/**
	 * Montants en unité mineure (centimes), comme le reste de la Store API.
	 *
	 * @return array{enabled:bool,inclusive:bool,on_billing:bool,address_known:bool,label:string,price_label:string,lines:array<int,array{label:string,amount:string,amount_without_shipping:string}>,display:?array<string,mixed>}
	 */
	public function get_data(): array {
		$cart = WC()->cart;
		$data = array(
			'enabled'       => wc_tax_enabled(),
			'inclusive'     => self::is_inclusive(),
			// Paiement express : l'adresse de facturation n'est connue qu'une fois le montant approuvé.
			'on_billing'    => 'billing' === get_option( 'woocommerce_tax_based_on' ),
			'address_known' => true,
			'label'         => '',
			'price_label'   => '',
			'lines'         => array(),
			'display'       => null,
		);
		if ( ! $data['enabled'] || ! $cart || ! WC()->customer || WC()->customer->is_vat_exempt() ) {
			return $data;
		}

		// Prix taxes comprises : comme WooCommerce, pas d'« estimation » pour un client du pays
		// de la boutique (la taxe est déjà dans le prix qu'il voit).
		$data['address_known'] = self::is_address_known() || ( $data['inclusive'] && ! WC()->customer->is_customer_outside_base() );
		$data['label']         = self::text( WC()->countries->tax_or_vat() );
		$data['lines']         = self::is_itemized() ? self::itemized_lines( $cart ) : self::single_line( $cart, $data['label'] );
		$data['price_label']   = self::price_label( $data['inclusive'] );
		$data['display']       = $data['inclusive'] ? self::inclusive_amounts( $cart ) : null;

		return $data;
	}

	public function get_schema(): array {
		$boolean = array(
			'type'     => 'boolean',
			'context'  => array( 'view', 'edit' ),
			'readonly' => true,
		);
		return array(
			'enabled'       => array( 'description' => 'Taxes enabled.' ) + $boolean,
			'inclusive'     => array( 'description' => 'Cart prices displayed including tax.' ) + $boolean,
			'on_billing'    => array( 'description' => 'Taxes based on the billing address.' ) + $boolean,
			'address_known' => array( 'description' => 'Customer address known: taxes are not an estimate.' ) + $boolean,
			'label'         => array(
				'description' => 'Tax or VAT label.',
				'type'        => 'string',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
			'price_label'   => array(
				'description' => 'Label shown after a price: (incl. tax), (ex. tax) or empty.',
				'type'        => 'string',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
			'display'       => array(
				'description' => 'Amounts to display when cart prices include tax.',
				'type'        => array( 'object', 'null' ),
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
			'lines'         => array(
				'description' => 'Tax lines, as displayed by WooCommerce.',
				'type'        => 'array',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
		);
	}

	/** Une ligne par taux (« détaillé »), et non un total unique. */
	private static function is_itemized(): bool {
		return 'itemized' === get_option( 'woocommerce_tax_total_display' );
	}

	/** Prix du panier affichés taxes comprises (filtre de WooCommerce compris). */
	private static function is_inclusive(): bool {
		return WC()->cart ? (bool) WC()->cart->display_prices_including_tax() : 'incl' === get_option( 'woocommerce_tax_display_cart' );
	}

	/**
	 * L'adresse qui sert au calcul des taxes a-t-elle été saisie ? Sinon WooCommerce se base
	 * sur l'adresse par défaut du client (souvent celle de la boutique) : simple estimation.
	 */
	private static function is_address_known(): bool {
		$based_on = get_option( 'woocommerce_tax_based_on' );
		if ( 'base' === $based_on ) {
			return true;
		}
		$customer = WC()->customer;
		$fields   = 'billing' === $based_on
			? array( $customer->get_billing_postcode(), $customer->get_billing_city(), $customer->get_billing_address_1() )
			: array( $customer->get_shipping_postcode(), $customer->get_shipping_city(), $customer->get_shipping_address_1() );
		return '' !== implode( '', $fields );
	}

	/**
	 * Mention « (TTC) » ou « (HT) » de WooCommerce, seulement quand les prix sont saisis d'une
	 * façon et affichés de l'autre (voir WC_Cart::get_product_subtotal()).
	 */
	private static function price_label( bool $inclusive ): string {
		if ( wc_prices_include_tax() === $inclusive ) {
			return '';
		}
		return self::text( $inclusive ? WC()->countries->inc_tax_or_vat() : WC()->countries->ex_tax_or_vat() );
	}

	/**
	 * Montants taxes comprises. Additionnés ici avant l'arrondi : additionner en JavaScript
	 * les montants déjà arrondis de la Store API donnerait parfois un centime d'écart.
	 *
	 * @return array{items:object,subtotal:string,shipping:string,coupons:object,fees:object} `items`, `coupons` et `fees` : clé => montant.
	 */
	private static function inclusive_amounts( \WC_Cart $cart ): array {
		$items = array();
		foreach ( $cart->get_cart() as $key => $item ) {
			$items[ $key ] = array(
				'total'    => self::minor_units( (float) ( $item['line_total'] ?? 0 ) + (float) ( $item['line_tax'] ?? 0 ) ),
				'subtotal' => self::minor_units( (float) ( $item['line_subtotal'] ?? 0 ) + (float) ( $item['line_subtotal_tax'] ?? 0 ) ),
			);
		}
		$coupons = array();
		foreach ( $cart->get_applied_coupons() as $code ) {
			$coupons[ $code ] = self::minor_units( (float) $cart->get_coupon_discount_amount( $code, false ) );
		}
		$fees = array();
		foreach ( $cart->get_fees() as $fee ) {
			$fees[ $fee->id ] = self::minor_units( (float) $fee->total + (float) $fee->tax );
		}
		return array(
			'items'    => (object) $items,
			'subtotal' => self::minor_units( (float) $cart->get_subtotal() + (float) $cart->get_subtotal_tax() ),
			'shipping' => self::minor_units( (float) $cart->get_shipping_total() + (float) $cart->get_shipping_tax() ),
			'coupons'  => (object) $coupons,
			'fees'     => (object) $fees,
		);
	}

	private static function itemized_lines( \WC_Cart $cart ): array {
		// Même regroupement (par code de taux) et même arrondi que WC_Cart::get_tax_totals().
		$shipping = array();
		foreach ( $cart->get_shipping_taxes() as $rate_id => $amount ) {
			$code              = \WC_Tax::get_rate_code( $rate_id );
			$shipping[ $code ] = ( $shipping[ $code ] ?? 0 ) + round( (float) $amount, wc_get_price_decimals() );
		}
		$lines = array();
		foreach ( $cart->get_tax_totals() as $code => $tax ) {
			$lines[] = self::line( (string) $tax->label, (float) $tax->amount, (float) ( $shipping[ $code ] ?? 0 ) );
		}
		return $lines;
	}

	private static function single_line( \WC_Cart $cart, string $label ): array {
		$amount = (float) $cart->get_taxes_total();
		return $amount > 0 ? array( self::line( $label, $amount, (float) $cart->get_shipping_tax() ) ) : array();
	}

	private static function line( string $label, float $amount, float $shipping ): array {
		return array(
			'label'                   => self::text( $label ),
			'amount'                  => self::minor_units( $amount ),
			'amount_without_shipping' => self::minor_units( max( 0, $amount - $shipping ) ),
		);
	}

	private static function minor_units( float $amount ): string {
		return (string) (int) round( $amount * ( 10 ** wc_get_price_decimals() ) );
	}

	/** Texte brut : React et esc_html() échappent eux-mêmes. */
	private static function text( string $value ): string {
		return html_entity_decode( wp_strip_all_tags( $value ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Livraison ou code promo d'une commande, HT ou TTC selon le réglage d'affichage.
	 */
	public static function order_amount( \WC_Order $order, float $amount, float $tax ): string {
		return wc_price(
			$amount + ( 'incl' === get_option( 'woocommerce_tax_display_cart' ) ? $tax : 0 ),
			array( 'currency' => $order->get_currency() )
		);
	}

	/**
	 * Mention « (TTC) » ou « (HT) » de la livraison d'une commande, comme dans les e-mails.
	 */
	public static function order_shipping_label( \WC_Order $order ): string {
		if ( ! wc_tax_enabled() || (float) $order->get_shipping_tax() <= 0 ) {
			return '';
		}
		$inclusive = 'incl' === get_option( 'woocommerce_tax_display_cart' );
		if ( $order->get_prices_include_tax() === $inclusive ) {
			return '';
		}
		return self::text( $inclusive ? WC()->countries->inc_tax_or_vat() : WC()->countries->ex_tax_or_vat() );
	}

	/**
	 * Prix d'une carte produit (recommandations, emballages, cadeaux) avec le suffixe de la
	 * boutique, comme sur ses pages produit. Texte brut.
	 */
	public static function product_price( \WC_Product $product ): string {
		return self::text( wc_price( (float) wc_get_price_to_display( $product ) ) . $product->get_price_suffix() );
	}

	/**
	 * Lignes de taxe d'une commande, pour la page de confirmation. Vide quand les prix
	 * s'affichent taxes comprises, comme dans les e-mails de WooCommerce.
	 *
	 * @return array<int, array{label:string,value:string}> Libellé brut, montant en HTML.
	 */
	public static function order_lines( \WC_Order $order ): array {
		if ( ! wc_tax_enabled() || 'incl' === get_option( 'woocommerce_tax_display_cart' ) ) {
			return array();
		}
		if ( self::is_itemized() ) {
			$lines = array();
			foreach ( $order->get_tax_totals() as $tax ) {
				$lines[] = array(
					'label' => self::text( (string) $tax->label ),
					'value' => (string) $tax->formatted_amount,
				);
			}
			return $lines;
		}
		$total = (float) $order->get_total_tax();
		return $total > 0
			? array(
				array(
					'label' => self::text( WC()->countries->tax_or_vat() ),
					'value' => wc_price( $total, array( 'currency' => $order->get_currency() ) ),
				),
			)
			: array();
	}
}
