/* Mộc Roastery – product page (T14, CR-01.8): the summary price follows the chosen variation; the form
   gets `is-ready` once every option is chosen (sticky bar button state, LAY-023). Options are selectWoo
   boxes (selects.js). */
(function ($) {
	if (!$) return;
	$('.variations_form').each(function () {
		var $f = $(this), price = $f.closest('.product').find('.summary > .price').first(), orig = price.html();
		function ready(on) {
			$f.toggleClass('is-ready', !!on);
			$(document.body).toggleClass('moc-options-ready', !!on);
			if (on) $f.find('.moc-pick-msg').text('');
		}
		$f.on('found_variation', function (e, v) {
			if (v && v.price_html) price.html($('<div>').html(v.price_html).find('.price').html() || v.price_html);
			ready(true);
		}).on('reset_data hide_variation', function () {
			price.html(orig);
			ready(false);
		});
	});
})(window.jQuery);
