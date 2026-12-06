/* Mộc Roastery – WooCommerce's selectWoo (select2 fork, shipped with WooCommerce) on the shop sort box and the
   product options (CR-01.2, CR-01.8). Keyboard: Enter/Space/↓ open, ↑↓ move, Enter choose, Esc close.
   Without JavaScript the native <select> stays and works. */
(function ($) {
	if (!$ || !$.fn.selectWoo) return;
	function init(scope) {
		$(scope).find('select.moc-select, .variations select').each(function () {
			var $s = $(this), shop = $s.closest('#moc-shop').length;
			if ($s.data('select2')) return;
			$s.addClass('moc-select').selectWoo({
				minimumResultsForSearch: Infinity,
				width: '100%',
				dropdownCssClass: 'moc-select2-dropdown'
			});
			// The shop filter script listens with addEventListener: send it a native change event too.
			if (shop) $s.on('select2:select', function () { this.dispatchEvent(new Event('change', { bubbles: true })); });
			// LAY-032: the list is exactly as wide as the box (selectWoo default); long option names wrap (CSS).
			$s.on('select2:open', function () {
				var s2 = $s.data('select2'), sel;
				// ARIA 1.2: an expanded combobox needs aria-controls (selectWoo only sets aria-owns).
				sel = s2 && s2.$container.find('.select2-selection');
				if (sel && sel.attr('aria-owns')) sel.attr('aria-controls', sel.attr('aria-owns'));
			});
		});
	}
	init(document);
	// Shop AJAX: values copied from the new page → refresh the rendered box (namespaced: no reload loop).
	document.body.addEventListener('moc:products-updated', function () { $('select.moc-select').trigger('change.select2'); });
	// Product page: WooCommerce rebuilds the option list when a variation is chosen.
	$(document.body).on('woocommerce_update_variation_values', '.variations_form', function () {
		$(this).find('.variations select').trigger('change.select2');
	});
})(window.jQuery);
