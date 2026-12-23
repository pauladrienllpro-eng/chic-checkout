<?php

/**
 * Écran Réglages → Checkout → Champs du checkout.
 *
 * Les réglages voyagent dans un seul champ caché (JSON, rempli par
 * assets/js/checkout-fields-admin.js à l'enregistrement) : un champ de formulaire par
 * réglage approcherait la limite max_input_vars de PHP, qui tronque sans prévenir.
 *
 * @package ChicCheckout
 */
namespace ChicCheckout;

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
class Checkout_Fields_Admin {
    const RESET_ACTION = 'chic_checkout_reset_fields';

    public function __construct() {
        add_action( 'admin_enqueue_scripts', array($this, 'enqueue') );
        add_action( 'admin_post_' . self::RESET_ACTION, array($this, 'handle_reset') );
    }

    public function enqueue( string $hook ) : void {
        if ( 'toplevel_page_' . Settings::PAGE_SLUG !== $hook ) {
            return;
        }
        $file = 'assets/js/checkout-fields-admin.js';
        wp_enqueue_script(
            'chic-checkout-fields-admin',
            CHIC_CHECKOUT_URL . $file,
            array('jquery'),
            Assets::asset_version( $file ),
            true
        );
    }

    public function handle_reset() : void {
        if ( !current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You are not allowed to do this.', 'chic-checkout' ), '', array(
                'response' => 403,
            ) );
        }
        check_admin_referer( self::RESET_ACTION );
        Checkout_Fields::reset();
        wp_safe_redirect( add_query_arg( array(
            'page'              => Settings::PAGE_SLUG,
            'chic-tab'          => 'checkout',
            'chic-sub'          => 'fields',
            'chic-fields-reset' => 1,
        ), admin_url( 'admin.php' ) ) );
        exit;
    }

    public static function render() : void {
        $steps = Checkout_Fields::step_labels();
        $labels = Checkout_Fields::labels();
        $reset_url = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::RESET_ACTION ), self::RESET_ACTION );
        $is_pro = self::is_pro();
        $confirm = __( 'Go back to the original checkout fields? Your changes to the default fields will be lost.', 'chic-checkout' );
        ?>
		<div class="chic-fields" data-chic-fields <?php 
        echo ( $is_pro ? 'data-pro' : '' );
        ?>>
			<input type="hidden" name="<?php 
        echo esc_attr( Checkout_Fields::OPTION );
        ?>" value="<?php 
        echo esc_attr( (string) wp_json_encode( Checkout_Fields::stored() ) );
        ?>" data-chic-fields-value />
			<?php 
        if ( isset( $_GET['chic-fields-reset'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- simple message.
            ?>
				<div class="notice notice-success inline"><p><?php 
            esc_html_e( 'The checkout fields are back to their original settings.', 'chic-checkout' );
            ?></p></div>
			<?php 
        }
        ?>
			<p class="description chic-fields__intro">
				<?php 
        esc_html_e( 'Choose what your checkout asks for. “Edit” changes the label and the example text shown in an empty field; leave them empty to keep the original text, translated automatically.', 'chic-checkout' );
        ?>
			</p>
			<?php 
        self::render_step(
            'login',
            $steps['login'],
            '',
            $labels
        );
        self::render_step(
            'shipping',
            $steps['shipping'],
            '',
            $labels
        );
        self::render_step(
            'billing',
            $steps['billing'],
            __( 'These address fields appear when the billing address differs from the shipping address.', 'chic-checkout' ),
            $labels
        );
        ?>
			<p>
				<a href="<?php 
        echo esc_url( $reset_url );
        ?>" class="button" data-chic-fields-reset data-confirm="<?php 
        echo esc_attr( $confirm );
        ?>"><?php 
        esc_html_e( 'Reset to default fields', 'chic-checkout' );
        ?></a>
			</p>
		</div>
		<?php 
    }

    /**
     * @param array<string, string> $labels
     */
    private static function render_step(
        string $scope,
        string $title,
        string $note,
        array $labels
    ) : void {
        $keys = Checkout_Fields::natural_order( $scope );
        ?>
		<section class="chic-settings-group chic-fields__step">
			<h3 class="chic-settings-group__title"><?php 
        echo esc_html( $title );
        ?></h3>
			<?php 
        if ( '' !== $note ) {
            ?>
				<p class="chic-fields__subtitle"><?php 
            echo esc_html( $note );
            ?></p>
			<?php 
        }
        ?>
			<?php 
        ?>
			<ul class="chic-fields__list" data-scope="<?php 
        echo esc_attr( $scope );
        ?>" data-order="<?php 
        echo esc_attr( (string) wp_json_encode( $keys ) );
        ?>" data-natural="<?php 
        echo esc_attr( (string) wp_json_encode( Checkout_Fields::natural_order( $scope ) ) );
        ?>">
				<?php 
        foreach ( $keys as $key ) {
            // Champs personnalisés (version Pro) : lignes ajoutées par le script.
            if ( isset( $labels[$key] ) ) {
                self::render_default_field( $scope, $key, $labels[$key] );
            }
        }
        ?>
			</ul>
			<?php 
        ?>
		</section>
		<?php 
    }

    /** Fonctions Pro utilisables (version Pro avec une licence active). */
    private static function is_pro() : bool {
        return false;
    }

    private static function render_default_field( string $scope, string $key, string $name ) : void {
        $stored = Checkout_Fields::stored()['defaults'][$scope][$key] ?? array();
        $lock = Checkout_Fields::lock_reason( $key );
        // Verrouillé : état réellement appliqué. Le réglage enregistré est renvoyé tel quel.
        $rule = ( '' === $lock && 'email' !== $key ? array_merge( Checkout_Fields::original_rule( $key ), $stored ) : Checkout_Fields::original_rule( $key ) );
        $id = 'chic-field-' . $scope . '-' . $key;
        ?>
		<li class="chic-fields__item" data-key="<?php 
        echo esc_attr( $key );
        ?>" data-stored="<?php 
        echo esc_attr( (string) wp_json_encode( (object) $stored ) );
        ?>">
			<div class="chic-fields__row">
				<?php 
        ?>
				<span class="chic-fields__name">
					<strong><?php 
        echo esc_html( ( $stored['label'] ?? '' ?: $name ) );
        ?></strong>
					<?php 
        if ( !empty( $stored['label'] ) ) {
            ?>
						<span class="chic-fields__original"><?php 
            echo esc_html( $name );
            ?></span>
					<?php 
        }
        ?>
					<?php 
        if ( '' !== $lock ) {
            ?>
						<span class="chic-fields__lock" id="<?php 
            echo esc_attr( $id );
            ?>-lock"><?php 
            echo esc_html( $lock );
            ?></span>
					<?php 
        }
        ?>
				</span>
				<?php 
        $flags = array(
            'visible'  => __( 'Shown', 'chic-checkout' ),
            'required' => __( 'Required', 'chic-checkout' ),
        );
        foreach ( $flags as $flag => $flag_label ) {
            ?>
					<label class="chic-fields__flag">
						<input
							type="checkbox"
							data-flag="<?php 
            echo esc_attr( $flag );
            ?>"
							<?php 
            checked( $rule[$flag] );
            ?>
							<?php 
            disabled( '' !== $lock );
            ?>
							<?php 
            if ( '' !== $lock ) {
                ?>
								data-locked aria-describedby="<?php 
                echo esc_attr( $id );
                ?>-lock"
							<?php 
            }
            ?>
						/>
						<?php 
            echo esc_html( $flag_label );
            ?>
						<span class="screen-reader-text"><?php 
            echo esc_html( $name );
            ?></span>
					</label>
				<?php 
        }
        ?>
				<button type="button" class="button button-small chic-fields__edit" aria-expanded="false" aria-controls="<?php 
        echo esc_attr( $id );
        ?>">
					<?php 
        esc_html_e( 'Edit', 'chic-checkout' );
        ?><span class="screen-reader-text"> <?php 
        echo esc_html( $name );
        ?></span>
				</button>
			</div>
			<div class="chic-fields__details" id="<?php 
        echo esc_attr( $id );
        ?>" hidden>
				<label>
					<?php 
        esc_html_e( 'Label', 'chic-checkout' );
        ?>
					<input type="text" class="regular-text" data-text="label" maxlength="<?php 
        echo (int) Checkout_Fields::LABEL_MAX;
        ?>" value="<?php 
        echo esc_attr( $stored['label'] ?? '' );
        ?>" placeholder="<?php 
        echo esc_attr( $name );
        ?>" />
				</label>
				<?php 
        if ( !in_array( $key, array('country', 'state'), true ) ) {
            ?>
					<label>
						<?php 
            esc_html_e( 'Example text (placeholder)', 'chic-checkout' );
            ?>
						<input type="text" class="regular-text" data-text="placeholder" maxlength="<?php 
            echo (int) Checkout_Fields::LABEL_MAX;
            ?>" value="<?php 
            echo esc_attr( $stored['placeholder'] ?? '' );
            ?>" />
					</label>
				<?php 
        }
        ?>
				<?php 
        if ( in_array( $key, array('city', 'postcode', 'state'), true ) ) {
            ?>
					<p class="description"><?php 
            esc_html_e( 'Leave empty to show the name used in each country (“ZIP Code” in the United States). A label entered here replaces it for all countries.', 'chic-checkout' );
            ?></p>
				<?php 
        }
        ?>
			</div>
		</li>
		<?php 
    }

}
