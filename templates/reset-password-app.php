<?php

/**
 * Page « Mot de passe oublié » (Mon compte → lost-password) : même en-tête et même
 * carte centrée que la page de confirmation, footer du thème. PHP pur, quelques lignes
 * de JS seulement pour afficher le mot de passe et le chargement du bouton.
 * États : voir Reset_Password.
 *
 * @package ChicCheckout
 */
use ChicCheckout\Reset_Password;
use ChicCheckout\Settings;
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
$chic_checkout_page = Reset_Password::instance();
$chic_checkout_state = ( $chic_checkout_page ? $chic_checkout_page->state() : 'request' );
$chic_checkout_error = ( $chic_checkout_page ? $chic_checkout_page->error() : '' );
$chic_checkout_settings = Settings::get();
$chic_checkout_style_mode = 'theme';
$chic_checkout_accent = 'var(--wp--preset--color--primary, #1c1917)';
$chic_checkout_bg = 'var(--wp--preset--color--base, #ffffff)';
$chic_checkout_cta = '#44403c';
list( $chic_checkout_logo_url, $chic_checkout_logo_text ) = \ChicCheckout\Assets::resolve_logo( $chic_checkout_settings );
$chic_checkout_shop_url = wc_get_page_permalink( 'shop' );
$chic_checkout_has_cart = function_exists( 'WC' ) && WC()->cart && !WC()->cart->is_empty();
$chic_checkout_rules = \ChicCheckout\Password_Policy::rules();
$chic_checkout_request_form = in_array( $chic_checkout_state, array('request', 'invalid'), true );
?><!DOCTYPE html>
<html <?php 
language_attributes();
?>>
<head>
	<meta charset="<?php 
bloginfo( 'charset' );
?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<?php 
\ChicCheckout\Branding::generator_meta();
?>
	<?php 
wp_head();
?>
</head>
<body <?php 
body_class( 'chic-reset-password-page' );
?>>
<?php 
wp_body_open();
?>

<div id="chic-checkout-root"<?php 
\ChicCheckout\Branding::print_root_attribute();
?>>
	<div
		class="chic-checkout chic-checkout--<?php 
echo esc_attr( $chic_checkout_style_mode );
?> chic-checkout--fields-<?php 
echo esc_attr( $chic_checkout_settings['field_style'] );
?>"
		style="--chic-accent:<?php 
echo esc_attr( $chic_checkout_accent );
?>;--chic-bg:<?php 
echo esc_attr( $chic_checkout_bg );
?>;--chic-cta:<?php 
echo esc_attr( $chic_checkout_cta );
?>;"
	>
		<header class="chic-thankyou-header">
			<div class="chic-thankyou-header__inner">
				<a class="chic-thankyou-header__back" href="<?php 
echo esc_url( $chic_checkout_shop_url );
?>">
					<svg viewBox="0 0 24 24" width="16" height="16" fill="none" aria-hidden="true">
						<path d="m15 6-6 6 6 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
					</svg>
					<?php 
esc_html_e( 'Retour à la boutique', 'chic-checkout' );
?>
				</a>

				<?php 
if ( $chic_checkout_logo_url ) {
    ?>
					<a class="chic-logo" href="<?php 
    echo esc_url( home_url( '/' ) );
    ?>"><img src="<?php 
    echo esc_url( $chic_checkout_logo_url );
    ?>" alt=""></a>
				<?php 
} else {
    ?>
					<a class="chic-logo chic-logo--text" href="<?php 
    echo esc_url( home_url( '/' ) );
    ?>"><span><?php 
    echo esc_html( $chic_checkout_logo_text );
    ?></span></a>
				<?php 
}
?>

				<span aria-hidden="true"></span>
			</div>
		</header>

		<main>
			<div class="chic-thankyou-shell">
				<div class="chic-thankyou-fallback chic-reset">

					<?php 
if ( 'reset' === $chic_checkout_state ) {
    ?>

						<span class="chic-reset__icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" width="22" height="22" fill="none"><rect x="5" y="10.5" width="14" height="9.5" rx="2" stroke="currentColor" stroke-width="1.5"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
						</span>
						<h1><?php 
    esc_html_e( 'Choisissez un nouveau mot de passe', 'chic-checkout' );
    ?></h1>
						<p>
							<?php 
    printf( 
        /* translators: %s: adresse e-mail du compte. */
        esc_html__( 'Pour le compte %s.', 'chic-checkout' ),
        '<strong>' . esc_html( $chic_checkout_page->user()->user_email ) . '</strong>'
     );
    ?>
						</p>
						<form method="post" class="chic-thankyou-verify" data-chic-reset-form>
							<?php 
    wp_nonce_field( Reset_Password::NONCE_RESET, '_chic_nonce' );
    ?>
							<label for="chic-new-password"><?php 
    esc_html_e( 'Nouveau mot de passe', 'chic-checkout' );
    ?></label>
							<div class="chic-reset__password">
								<input id="chic-new-password" type="password" name="chic_new_password" autocomplete="new-password" required
									minlength="<?php 
    echo esc_attr( (string) $chic_checkout_rules['min_length'] );
    ?>"
									aria-describedby="chic-new-password-hint<?php 
    echo ( $chic_checkout_error ? ' chic-reset-error' : '' );
    ?>"
									<?php 
    echo ( $chic_checkout_error ? 'aria-invalid="true"' : '' );
    ?> autofocus />
								<button type="button" class="chic-reset__toggle" data-chic-reset-toggle
									aria-label="<?php 
    esc_attr_e( 'Afficher le mot de passe', 'chic-checkout' );
    ?>"
									data-label-show="<?php 
    esc_attr_e( 'Afficher le mot de passe', 'chic-checkout' );
    ?>"
									data-label-hide="<?php 
    esc_attr_e( 'Masquer le mot de passe', 'chic-checkout' );
    ?>">
									<svg viewBox="0 0 24 24" width="18" height="18" fill="none" aria-hidden="true"><path d="M2 12s3.5-6.5 10-6.5S22 12 22 12s-3.5 6.5-10 6.5S2 12 2 12Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.5"/></svg>
								</button>
							</div>
							<ul id="chic-new-password-hint" class="chic-password-rules" data-chic-password-rules data-min="<?php 
    echo esc_attr( (string) $chic_checkout_rules['min_length'] );
    ?>">
								<?php 
    foreach ( \ChicCheckout\Password_Policy::labels( $chic_checkout_rules ) as $chic_checkout_rule => $chic_checkout_rule_label ) {
        ?>
									<li data-rule="<?php 
        echo esc_attr( $chic_checkout_rule );
        ?>"><?php 
        echo esc_html( $chic_checkout_rule_label );
        ?></li>
								<?php 
    }
    ?>
							</ul>
							<?php 
    if ( $chic_checkout_error ) {
        ?>
								<p id="chic-reset-error" class="chic-thankyou-verify__error" role="alert"><?php 
        echo esc_html( $chic_checkout_error );
        ?></p>
							<?php 
    }
    ?>
							<button type="submit" class="chic-thankyou-hero__cta"><?php 
    esc_html_e( 'Enregistrer et me connecter', 'chic-checkout' );
    ?></button>
						</form>

					<?php 
} elseif ( 'sent' === $chic_checkout_state ) {
    ?>

						<span class="chic-reset__icon chic-reset__icon--success" aria-hidden="true">
							<svg viewBox="0 0 24 24" width="22" height="22" fill="none"><rect x="3" y="5.5" width="18" height="13" rx="2" stroke="currentColor" stroke-width="1.5"/><path d="m4 7 8 6 8-6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
						</span>
						<h1><?php 
    esc_html_e( 'Vérifiez votre boîte mail', 'chic-checkout' );
    ?></h1>
						<p><?php 
    esc_html_e( 'Si un compte existe pour cet e-mail, un lien pour réinitialiser votre mot de passe vient de vous être envoyé. Pensez à regarder dans vos spams.', 'chic-checkout' );
    ?></p>
						<a class="chic-thankyou-hero__cta" href="<?php 
    echo esc_url( $chic_checkout_shop_url );
    ?>"><?php 
    esc_html_e( 'Retour à la boutique', 'chic-checkout' );
    ?></a>

					<?php 
} elseif ( 'done' === $chic_checkout_state ) {
    ?>

						<span class="chic-reset__icon chic-reset__icon--success" aria-hidden="true">
							<svg viewBox="0 0 24 24" width="22" height="22" fill="none"><path d="m5 12.5 4.5 4.5L19 7.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
						</span>
						<h1><?php 
    esc_html_e( 'Mot de passe modifié', 'chic-checkout' );
    ?></h1>
						<p><?php 
    esc_html_e( 'C’est tout bon, vous êtes connecté à votre compte.', 'chic-checkout' );
    ?></p>
						<?php 
    if ( $chic_checkout_has_cart ) {
        ?>
							<a class="chic-thankyou-hero__cta" href="<?php 
        echo esc_url( wc_get_checkout_url() );
        ?>"><?php 
        esc_html_e( 'Reprendre ma commande', 'chic-checkout' );
        ?></a>
						<?php 
    } else {
        ?>
							<a class="chic-thankyou-hero__cta" href="<?php 
        echo esc_url( $chic_checkout_shop_url );
        ?>"><?php 
        esc_html_e( 'Continuer mes achats', 'chic-checkout' );
        ?></a>
						<?php 
    }
    ?>
						<a class="chic-reset__secondary" href="<?php 
    echo esc_url( wc_get_page_permalink( 'myaccount' ) );
    ?>"><?php 
    esc_html_e( 'Voir mon compte', 'chic-checkout' );
    ?></a>

					<?php 
} else {
    ?>

						<span class="chic-reset__icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" width="22" height="22" fill="none"><rect x="5" y="10.5" width="14" height="9.5" rx="2" stroke="currentColor" stroke-width="1.5"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
						</span>
						<?php 
    if ( 'invalid' === $chic_checkout_state ) {
        ?>
							<h1><?php 
        esc_html_e( 'Ce lien a expiré', 'chic-checkout' );
        ?></h1>
							<p><?php 
        esc_html_e( 'Il a peut-être déjà été utilisé. Saisissez votre e-mail pour en recevoir un nouveau.', 'chic-checkout' );
        ?></p>
						<?php 
    } else {
        ?>
							<h1><?php 
        esc_html_e( 'Mot de passe oublié ?', 'chic-checkout' );
        ?></h1>
							<p><?php 
        esc_html_e( 'Saisissez votre e-mail, nous vous envoyons un lien pour en choisir un nouveau.', 'chic-checkout' );
        ?></p>
						<?php 
    }
    ?>
					<?php 
}
?>

					<?php 
if ( $chic_checkout_request_form ) {
    ?>
						<form method="post" action="<?php 
    echo esc_url( Reset_Password::page_url() );
    ?>" class="chic-thankyou-verify" data-chic-reset-form>
							<?php 
    wp_nonce_field( Reset_Password::NONCE_REQUEST, '_chic_nonce' );
    ?>
							<label for="chic-lost-password-email"><?php 
    esc_html_e( 'Adresse e-mail', 'chic-checkout' );
    ?></label>
							<input id="chic-lost-password-email" type="email" name="chic_lost_password_email" autocomplete="email" required
								<?php 
    echo ( $chic_checkout_error ? 'aria-invalid="true" aria-describedby="chic-reset-error"' : '' );
    ?> />
							<?php 
    if ( $chic_checkout_error ) {
        ?>
								<p id="chic-reset-error" class="chic-thankyou-verify__error" role="alert"><?php 
        echo esc_html( $chic_checkout_error );
        ?></p>
							<?php 
    }
    ?>
							<button type="submit" class="chic-thankyou-hero__cta"><?php 
    esc_html_e( 'Recevoir le lien', 'chic-checkout' );
    ?></button>
						</form>
					<?php 
}
?>

				</div>
			</div>
		</main>
	</div>
</div>

<?php 
wp_print_inline_script_tag( <<<'JS'
(function () {
  document.querySelectorAll('[data-chic-reset-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = btn.parentNode.querySelector('input');
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-label', show ? btn.dataset.labelHide : btn.dataset.labelShow);
      btn.classList.toggle('is-visible', show);
    });
  });
  var tests = {
    uppercase: /\p{Lu}/u,
    lowercase: /\p{Ll}/u,
    digit: /\p{N}/u,
    special: /[^\p{L}\p{N}]/u
  };
  document.querySelectorAll('[data-chic-password-rules]').forEach(function (list) {
    var input = list.parentNode.querySelector('input[name="chic_new_password"]');
    var min = parseInt(list.dataset.min, 10) || 0;
    if (!input) { return; }
    input.addEventListener('input', function () {
      var value = input.value;
      list.querySelectorAll('[data-rule]').forEach(function (item) {
        var rule = item.dataset.rule;
        var ok = rule === 'min_length' ? Array.from(value).length >= min : tests[rule] ? tests[rule].test(value) : true;
        item.classList.toggle('is-met', ok);
      });
    });
  });
  document.querySelectorAll('[data-chic-reset-form]').forEach(function (form) {
    form.addEventListener('submit', function () {
      var btn = form.querySelector('button[type="submit"]');
      if (!btn || btn.disabled) { return; }
      btn.style.minWidth = btn.offsetWidth + 'px';
      btn.disabled = true;
      btn.setAttribute('aria-busy', 'true');
      btn.innerHTML = '<span class="chic-spinner" aria-hidden="true"></span>';
    });
  });
})();
JS
 );
get_footer();