/* Réglages → Checkout → Champs du checkout (voir Checkout_Fields_Admin). */
jQuery(function ($) {
	var $root = $('[data-chic-fields]');
	if (!$root.length) {
		return;
	}
	var $value = $root.find('[data-chic-fields-value]');

	$root.on('click', '.chic-fields__edit', function () {
		var open = $(this).attr('aria-expanded') !== 'true';
		$(this).attr('aria-expanded', String(open));
		$(document.getElementById($(this).attr('aria-controls'))).prop('hidden', !open);
	});

	// Un champ masqué ne peut pas être obligatoire.
	function syncRequired($item) {
		var visible = $item.find('[data-flag="visible"]');
		var required = $item.find('[data-flag="required"]').not('[data-locked]');
		if (!visible.length || !required.length) {
			return;
		}
		required.prop('disabled', !visible.prop('checked'));
		if (!visible.prop('checked')) {
			required.prop('checked', false);
		}
	}
	$root.on('change', '[data-flag="visible"]', function () {
		syncRequired($(this).closest('.chic-fields__item'));
	});
	$root.find('.chic-fields__item').each(function () {
		syncRequired($(this));
	});

	function collectDefaults() {
		var defaults = {};
		$root.find('.chic-fields__list').each(function () {
			var scope = $(this).data('scope');
			defaults[scope] = {};
			$(this)
				.children('.chic-fields__item[data-stored]')
				.each(function () {
					// Réglage d'un champ verrouillé : renvoyé tel qu'enregistré, il
					// s'appliquera de nouveau quand le champ sera libéré.
					var field = $.extend({}, JSON.parse($(this).attr('data-stored')));
					$(this)
						.find('[data-flag]')
						.not('[data-locked]')
						.each(function () {
							field[$(this).data('flag')] = this.checked;
						});
					$(this)
						.find('[data-text]')
						.each(function () {
							field[$(this).data('text')] = this.value;
						});
					defaults[scope][$(this).data('key')] = field;
				});
		});
		return defaults;
	}

	$root.closest('form').on('submit', function () {
		var config = JSON.parse($value.val());
		config.defaults = collectDefaults();
		// Fonctions ajoutées par la version Pro (ordre, champs personnalisés).
		$root.trigger('chic-fields:collect', [config]);
		$value.val(JSON.stringify(config));
	});

	$root.on('click', '[data-chic-fields-reset]', function (event) {
		// eslint-disable-next-line no-alert -- confirmation demandée avant une remise à zéro.
		if (!window.confirm($(this).data('confirm'))) {
			event.preventDefault();
		}
	});
});
