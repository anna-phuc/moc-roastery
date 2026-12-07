/* Mộc Roastery – selectWoo (WooCommerce's select2 fork) boxes.
   1. The shop sort box and the product options become selectWoo boxes (CR-01.2, CR-01.8). Keyboard: Enter/Space/↓
      open, ↑↓ move, Enter choose, Esc close. Without JavaScript the native <select> stays and works.
   2. Every selectWoo list on the page – these and WooCommerce's own country/state boxes on the cart, checkout and
      My account – behaves like the moc-fc combobox of moc-core (form-controls.js, docs/form-controls-ux.md):
      opens under the box (above only when there is not enough room below and more room above; the list is
      shortened to fit), the highlighted option gets a focus ring when it was reached with the keyboard, the
      expanded combobox gets aria-controls. The look (same tokens as moc-fc) is in main.css. */
(function ($) {
	if (!$ || !$.fn.selectWoo) return;
	var GAP = 6, EDGE = 8, MIN = 120, byKey = false;

	// Product options: the empty-value option ("Choose an option") is a placeholder – muted, like the moc-fc
	// placeholder – in the list (a span) and in the box (selectWoo prints the box as text only, so the class goes
	// on the rendered element). Not on the sort box, where the empty value is a real choice ("Featured").
	function empty(data) {
		var el = data && data.element;
		return !!(el && '' === el.value && el.parentNode && el.parentNode.hasAttribute && el.parentNode.hasAttribute('data-attribute_name'));
	}
	function result(data) {
		return empty(data) ? $('<span class="moc-s2-placeholder"></span>').text(data.text) : data.text;
	}
	function selection(data, $rendered) {
		if ($rendered && $rendered.toggleClass) $rendered.toggleClass('moc-s2-placeholder', empty(data));
		return data.text;
	}

	function init(scope) {
		$(scope).find('select.moc-select, .variations select').each(function () {
			var $s = $(this), shop = $s.closest('#moc-shop').length;
			if ($s.data('select2')) return;
			$s.addClass('moc-select').selectWoo({
				minimumResultsForSearch: Infinity,
				width: '100%',
				dropdownCssClass: 'moc-select2-dropdown',
				templateResult: result,
				templateSelection: selection
			});
			// The shop filter script listens with addEventListener: send it a native change event too.
			if (shop) $s.on('select2:select', function () { this.dispatchEvent(new Event('change', { bubbles: true })); });
		});
	}

	// Place the open list like moc-fc: below when it fits (or when there is no more room above), else above;
	// shortened (not below 120 px) to the room on that side. selectWoo then positions it on that side.
	// The open parts are looked up in the DOM, not through $(select).data('select2'): WooCommerce's country-select.js
	// calls selectWoo() again on every country change, so that instance is not always the one that opened.
	function fit(select) {
		var $box = $(select).nextAll('.select2-container--open').first(), $dd = $('.select2-container--open > .select2-dropdown').last(),
			$list = $dd.find('.select2-results__options').first(), s2 = $(select).data('select2'), box, h, extra, below, above, up, room;
		if (!$box.length || !$list.length) return;
		$list.css('max-height', '');
		box = $box.find('.select2-selection')[0].getBoundingClientRect();
		h = $dd.outerHeight();
		extra = h - $list.outerHeight();
		below = window.innerHeight - box.bottom - GAP - EDGE;
		above = box.top - GAP - EDGE;
		up = h > below && above > below;
		room = up ? above : below;
		if (h > room) $list.css('max-height', Math.max(MIN, room - extra) + 'px');
		// selectWoo keeps the side it used last time: start again from "below", then let it place the list.
		$dd.removeClass('select2-dropdown--above select2-dropdown--below');
		$box.removeClass('select2-container--above select2-container--below');
		if (s2 && s2.$dropdown && s2.$dropdown[0] === $dd[0] && s2.dropdown && 'function' === typeof s2.dropdown._positionDropdown) {
			s2.dropdown._positionDropdown();
		} else {
			window.dispatchEvent(new Event('scroll')); // selectWoo repositions the open list on window scroll.
		}
	}

	// Visible label of a select ("Country / Region"), without "*" / "(optional)".
	function labelOf(select) {
		var lab = select.id && document.querySelector('label[for="' + select.id + '"]');
		return lab ? lab.textContent.replace(/\(optional\)|\*/g, '').replace(/\s+/g, ' ').trim() : '';
	}
	function named(el) {
		var by = el.getAttribute('aria-labelledby');
		return !!(el.getAttribute('aria-label') || (by && by.split(/\s+/).every(function (id) { return document.getElementById(id); })));
	}
	// axe aria-input-field-name: selectWoo boxes that WooCommerce leaves without a name (cart shipping calculator;
	// checkout.js does the same on the checkout and Edit address) get the field label.
	function nameBoxes() {
		$('select.select2-hidden-accessible').each(function () {
			var text = labelOf(this);
			if (!text) return;
			$(this).nextAll('.select2-container').first().find('.select2-selection[role="combobox"], .select2-selection__rendered[role="textbox"]').each(function () {
				if (!named(this)) this.setAttribute('aria-label', text);
			});
		});
	}

	$(document).on('select2:open', 'select', function () {
		var select = this, $box = $(select).nextAll('.select2-container--open').first(), sel = $box.find('.select2-selection');
		// ARIA 1.2: an expanded combobox needs aria-controls (selectWoo only sets aria-owns).
		if (sel.attr('aria-owns')) sel.attr('aria-controls', sel.attr('aria-owns'));
		// After selectWoo has attached, filled and placed the list (same task, before the next paint).
		Promise.resolve().then(function () {
			var $dd = $('.select2-container--open > .select2-dropdown').last(), $search = $dd.find('.select2-search__field');
			$dd.attr('data-input', byKey ? 'keyboard' : 'pointer');
			$dd.off('mousemove.moc').on('mousemove.moc', function () { $dd.attr('data-input', 'pointer'); });
			// Search box of the country/state lists: role="combobox" with aria-owns only and no name (axe).
			if ($search.attr('aria-owns')) $search.attr('aria-controls', $search.attr('aria-owns'));
			if ($search.length && !named($search[0]) && labelOf(select)) $search.attr('aria-label', labelOf(select));
			fit(select);
		});
	});
	$(nameBoxes);
	$(document.body).on('country_to_state_changed updated_wc_div updated_cart_totals updated_checkout', function () { setTimeout(nameBoxes, 0); });
	document.addEventListener('keydown', function (e) {
		var dd;
		if ('Tab' === e.key || 'Shift' === e.key || e.metaKey || e.ctrlKey) return;
		byKey = true;
		dd = document.querySelector('.select2-container--open .select2-dropdown');
		if (dd) dd.setAttribute('data-input', 'keyboard');
	}, true);
	document.addEventListener('pointerdown', function () { byKey = false; }, true);

	init(document);
	// Shop AJAX: values copied from the new page → refresh the rendered box (namespaced: no reload loop).
	document.body.addEventListener('moc:products-updated', function () { $('select.moc-select').trigger('change.select2'); });
	// Product page: WooCommerce rebuilds the option list when a variation is chosen.
	$(document.body).on('woocommerce_update_variation_values', '.variations_form', function () {
		$(this).find('.variations select').trigger('change.select2');
	});
})(window.jQuery);
