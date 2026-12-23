<?php
/**
 * Encarts « Pro » de la version gratuite, en fin de section des réglages.
 *
 * Uniquement du texte et des liens : le nom de la fonction, un badge « Pro » et un
 * « À quoi ça sert ? » qui déplie deux lignes d'explication, « Passer en Pro » (page de
 * paiement Freemius dans l'administration) et « Découvrir la version Pro » (site de
 * l'éditeur). Aucun interrupteur, aucune logique de la fonction : son code n'existe pas
 * dans la version gratuite. Affiché sur l'écran de réglages de l'extension seulement,
 * jamais ailleurs dans l'administration ni sur la boutique.
 *
 * @package ChicCheckout
 */

namespace ChicCheckout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Pro_Upsell {

	/**
	 * Fonctions Pro présentées dans chaque panneau des réglages.
	 *
	 * @return array<string, array<int, array{key: string, title: string, text: string}>>
	 */
	public static function features(): array {
		return array(
			'cart-general'      => array(
				array(
					'key'     => 'side-panel-verre',
					'title'   => __( 'Glass-style side panel', 'chic-checkout' ),
					'text'    => __( 'A floating panel with a translucent background, and a choice of colors for the panel and for the cart page.', 'chic-checkout' ),
					'preview' => 'side-panel-verre.svg',
				),
				array(
					'key'     => 'confirmation-retrait',
					'title'   => __( 'Confirmation before removing an item', 'chic-checkout' ),
					'text'    => __( '“Are you sure?” before an item leaves the cart: fewer accidental removals, on the cart page and in the side panel.', 'chic-checkout' ),
					'preview' => 'side-panel-confirm.svg',
				),
				array(
					'key'     => 'paiement-express',
					'title'   => __( 'Express checkout from the cart', 'chic-checkout' ),
					'text'    => __( 'Apple Pay, Google Pay and PayPal right below “Proceed to payment”: the customer pays in two taps, address and shipping included. In the side panel, a single “Express checkout” button with the logos of your choice.', 'chic-checkout' ),
					'preview' => 'side-panel-express.svg',
				),
				array(
					'key'     => 'options-cadeau',
					'preview' => 'side-panel-gift.svg',
					'title'   => __( 'Gift options', 'chic-checkout' ),
					'text'  => __( 'Gift wrapping (by category, tag or shipping class), a personal message and free products above a set amount.', 'chic-checkout' ),
				),
				array(
					'key'   => 'banniere-operation',
					'title' => __( 'Special offer banner', 'chic-checkout' ),
					'text'  => __( 'A message at the top of the cart for your sales or private sales, with a countdown and a link.', 'chic-checkout' ),
				),
				array(
					'key'   => 'ordre-des-blocs',
					'title' => __( 'Block order and tile size', 'chic-checkout' ),
					'text'  => __( 'Choose the order of the cart blocks on desktop and mobile, and the size of product photos (large in the free version).', 'chic-checkout' ),
				),
			),
			'cart-upsell'       => array(
				array(
					'key'   => 'criteres-upsell',
					'title' => __( 'Recommendation criteria', 'chic-checkout' ),
					'text'  => __( 'Choose the products offered: cheaper than the cart, related, featured by tag, with exclusions by category or tag. The free version offers your cross-sells, then related products.', 'chic-checkout' ),
				),
				array(
					'key'   => 'livraison-offerte',
					'title' => __( 'Free shipping progress bar', 'chic-checkout' ),
					'text'  => __( 'Tells customers how much more they need to add to get free shipping: a simple lever to increase the average order value.', 'chic-checkout' ),
				),
				array(
					'key'   => 'points-fidelite',
					'title' => __( 'Loyalty points', 'chic-checkout' ),
					'text'  => __( 'Shows in the cart and checkout the myCred points the order will earn.', 'chic-checkout' ),
				),
			),
			'checkout-login'    => array(
				array(
					'key'   => 'connexion-google-apple',
					'title' => __( 'Sign in with Google and Apple', 'chic-checkout' ),
					'text'  => __( 'Customers sign in with one tap using their Google or Apple account, with no password to remember.', 'chic-checkout' ),
				),
				array(
					'key'   => 'reassurance-compte',
					'title' => __( 'Account creation reassurance', 'chic-checkout' ),
					'text'  => __( 'Below “Create an account”, show what the account brings (free shipping, loyalty points, order tracking) as a banner, a list or visual tiles.', 'chic-checkout' ),
				),
			),
			'checkout-shipping' => array(
				array(
					'key'   => 'banniere-livraison',
					'title' => __( 'Shipping information banner', 'chic-checkout' ),
					'text'  => __( 'A message at the Shipping step: holiday delays, summer closure, special conditions.', 'chic-checkout' ),
				),
				array(
					'key'   => 'validation-champs',
					'title' => __( 'Field validation', 'chic-checkout' ),
					'text'  => __( 'Enforce a format for form fields (phone, postcode…) with your own error message.', 'chic-checkout' ),
				),
			),
			'checkout-payment'  => array(
				array(
					'key'   => 'logos-paiement',
					'title' => __( 'Custom payment logos', 'chic-checkout' ),
					'text'  => __( 'Replace a payment method’s logo with your own, and show it next to its name or instead of it.', 'chic-checkout' ),
				),
			),
			'checkout-fields'   => array(
				array(
					'key'   => 'ordre-des-champs',
					'title' => __( 'Reorder fields', 'chic-checkout' ),
					'text'  => __( 'Drag and drop the checkout fields into the order your customers expect, while keeping each country’s address format.', 'chic-checkout' ),
				),
				array(
					'key'   => 'champs-personnalises',
					'title' => __( 'Custom fields', 'chic-checkout' ),
					'text'  => __( 'Ask for a VAT number, delivery instructions or a date: nine field types, at the step of your choice, saved on the order and shown in emails.', 'chic-checkout' ),
				),
				array(
					'key'   => 'champs-conditionnels',
					'title' => __( 'Conditional fields', 'chic-checkout' ),
					'text'  => __( 'Show a field only when it is useful: depending on another answer, the product category, the shipping method or the country.', 'chic-checkout' ),
				),
			),
			'thankyou-general'  => array(
				array(
					'key'   => 'avis-clients',
					'title' => __( 'Customer reviews', 'chic-checkout' ),
					'text'  => __( 'After the order, a rating out of 5 and an optional comment, saved on your site: keep track of your buyers’ satisfaction.', 'chic-checkout' ),
				),
			),
			'appearance'        => array(
				array(
					'key'   => 'design-maison',
					'title' => __( 'Chic-checkout design and colors', 'chic-checkout' ),
					'text'  => __( 'Instead of following your theme, use the Chic-checkout design and choose the background, accent and button colors.', 'chic-checkout' ),
				),
				array(
					'key'   => 'textes-personnalises',
					'title' => __( 'Custom texts', 'chic-checkout' ),
					'text'  => __( 'Replace any text shown to your customers (cart, checkout, confirmation), without translation or code.', 'chic-checkout' ),
				),
				array(
					'key'   => 'marque-blanche',
					'title' => __( 'White label', 'chic-checkout' ),
					'text'  => __( 'For agencies: no mention of Chic-checkout, neither on the store nor in your clients’ admin.', 'chic-checkout' ),
				),
			),
			'reassurance'       => array(
				array(
					'key'   => 'images-reassurance',
					'title' => __( 'Custom images', 'chic-checkout' ),
					'text'  => __( 'Use your own images for the reassurance blocks, in addition to the icons provided.', 'chic-checkout' ),
				),
			),
			'contact'           => array(
				array(
					'key'   => 'icone-contact',
					'title' => __( 'Custom icon', 'chic-checkout' ),
					'text'  => __( 'Replace the Contact button icon with your own.', 'chic-checkout' ),
				),
			),
			'stats'             => array(
				array(
					'key'   => 'performances',
					'title' => __( 'Full Performance screen', 'chic-checkout' ),
					'text'  => __( 'Drop-offs at each step, average order value with or without upsells and gift options, payment failures, and comparison with similar stores.', 'chic-checkout' ),
				),
			),
			'support'           => array(
				array(
					'key'   => 'support-prioritaire',
					'title' => __( 'Priority support', 'chic-checkout' ),
					'text'  => __( 'A reply by email, bug reports with screenshots from the admin, and secure temporary support access.', 'chic-checkout' ),
				),
			),
		);
	}

	private static function preview_url( string $file ): string {
		return CHIC_CHECKOUT_URL . 'assets/img/pro-previews/' . $file;
	}

	/**
	 * Galerie « Le side panel en version Pro », sous les réglages du side panel : des
	 * maquettes (images), aucune logique Pro. Les fonctions sont décrites plus bas, dans
	 * les encarts « Avec la version Pro ».
	 */
	public static function render_side_panel_previews(): void {
		$keys     = array( 'side-panel-verre', 'paiement-express', 'options-cadeau', 'confirmation-retrait' );
		$features = array();
		foreach ( self::features()['cart-general'] as $feature ) {
			if ( in_array( $feature['key'], $keys, true ) && ! empty( $feature['preview'] ) ) {
				$features[] = $feature;
			}
		}
		if ( ! $features ) {
			return;
		}
		?>
		<div class="chic-pro-previews">
			<p class="chic-pro-previews__title">
				<?php esc_html_e( 'The side panel in the Pro version', 'chic-checkout' ); ?>
				<span class="chic-pro-upsell__badge"><?php esc_html_e( 'Pro', 'chic-checkout' ); ?></span>
			</p>
			<ul class="chic-pro-previews__list">
				<?php foreach ( $features as $feature ) : ?>
					<li class="chic-pro-previews__item">
						<img src="<?php echo esc_url( self::preview_url( $feature['preview'] ) ); ?>" alt="" width="160" height="200" loading="lazy" />
						<span><?php echo esc_html( $feature['title'] ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="chic-pro-upsell__links">
				<a href="<?php echo esc_url( Edition::upgrade_url() ); ?>"><?php esc_html_e( 'Upgrade to Pro', 'chic-checkout' ); ?></a>
				<a href="<?php echo esc_url( Edition::discover_url( 'side-panel' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Discover the Pro version', 'chic-checkout' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(new tab)', 'chic-checkout' ); ?></span></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Encarts d'un panneau des réglages (rien si le panneau n'en a pas).
	 */
	public static function render( string $panel ): void {
		$features = self::features()[ $panel ] ?? array();
		if ( ! $features ) {
			return;
		}

		?>
		<div class="chic-pro-upsell">
			<h3 class="chic-pro-upsell__title"><?php esc_html_e( 'With the Pro version', 'chic-checkout' ); ?></h3>
			<ul class="chic-pro-upsell__list">
				<?php foreach ( $features as $feature ) : ?>
					<li class="chic-pro-upsell__item">
						<details>
							<summary>
								<span class="chic-pro-upsell__name"><?php echo esc_html( $feature['title'] ); ?></span>
								<span class="chic-pro-upsell__badge"><?php esc_html_e( 'Pro', 'chic-checkout' ); ?></span>
								<span class="chic-pro-upsell__why"><?php esc_html_e( 'What is it for?', 'chic-checkout' ); ?></span>
							</summary>
							<?php if ( ! empty( $feature['preview'] ) ) : ?>
								<img class="chic-pro-upsell__preview" src="<?php echo esc_url( self::preview_url( $feature['preview'] ) ); ?>" alt="<?php echo esc_attr( sprintf( /* translators: %s: Pro feature name. */ __( 'Preview: %s', 'chic-checkout' ), $feature['title'] ) ); ?>" width="160" height="200" loading="lazy" />
							<?php endif; ?>
							<p><?php echo esc_html( $feature['text'] ); ?></p>
							<p class="chic-pro-upsell__links">
								<a href="<?php echo esc_url( Edition::upgrade_url() ); ?>"><?php esc_html_e( 'Upgrade to Pro', 'chic-checkout' ); ?></a>
								<a href="<?php echo esc_url( Edition::discover_url( $feature['key'] ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Discover the Pro version', 'chic-checkout' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(new tab)', 'chic-checkout' ); ?></span></a>
							</p>
						</details>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}
}
