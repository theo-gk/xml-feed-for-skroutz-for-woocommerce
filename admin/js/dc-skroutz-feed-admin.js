jQuery(function($) {
	'use strict';

	$('.xml-feed-for-skroutz-for-woocommerce-settings select.select-woo-input').selectWoo({width: '300px'});

	const minutesInput = $('.dicha-skroutz-cron-minute-input-wrapper');

	$('#dicha_skroutz_feed_cron_hour').on('change', function() {
		$(this).val() < 1 ? minutesInput.hide() : minutesInput.show();
	});

	// Optional product fields: the tag select only for Product tag, the meta key only for Custom field, the line about the
	// product page only for Field on the product page, the fixed text for any source but Not used.
	function toggleOptionalInputs() {
		const field = $(this).closest('.dicha-skroutz-optional-field');
		const source = $(this).val();

		field.find('.dicha-skroutz-optional-tag').toggle('tag' === source);
		field.find('.dicha-skroutz-optional-plugin').toggle('plugin_field' === source);
		field.find('.dicha-skroutz-optional-meta').toggle('meta' === source);
		field.find('.dicha-skroutz-optional-text').toggle('' !== source);
	}

	$('.dicha-skroutz-optional-source').on('change', toggleOptionalInputs).each(toggleOptionalInputs);

	// The two buttons of the feed URL box: send the form only after the person confirms the question printed on it.
	$('form[data-dicha-skroutz-confirm]').on('submit', function(event) {
		if (!window.confirm($(this).attr('data-dicha-skroutz-confirm'))) {
			event.preventDefault();
		}
	});

	// remove successful run param from url if exists
	const url = new URL(window.location.href);
	const searchParams = new URLSearchParams(url.search);

	if (searchParams.has('feed_success')) {
		searchParams.delete('feed_success');
		window.history.replaceState(null, '', `${url.origin}${url.pathname}?${searchParams.toString()}`);
	}
});
