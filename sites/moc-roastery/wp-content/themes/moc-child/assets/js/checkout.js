/* Mộc Roastery – checkout errors (LAY-014). WooCommerce lists every error at the top and again under each
   field. Keep the messages under the fields; at the top show one line with the number of fields to fix,
   linking to the first one. Errors that belong to no field (payment, shipping, coupon) stay listed.
   Also: the Country/State boxes (WooCommerce's selectWoo) get the field label as name – the inner
   role="textbox" span has none (axe aria-input-field-name). Loaded on checkout and My account → Edit address. */
(function ($) {
	if (!$) return;
	function nameBoxes() {
		$('.select2-selection__rendered[role="textbox"]').each(function () {
			var id = $(this).closest('.select2-container').prev('select').attr('id'),
				lab = id && document.querySelector('label[for="' + id + '"]');
			if (lab) this.setAttribute('aria-label', lab.textContent.replace(/\(optional\)|\*/g, '').replace(/\s+/g, ' ').trim());
		});
	}
	$(nameBoxes);
	$(document.body).on('country_to_state_changed updated_checkout checkout_error', function () { setTimeout(nameBoxes, 0); });

	if (!window.mocCheckout) return;
	$(document.body).on('checkout_error', function () {
		var list = document.querySelector('.woocommerce-NoticeGroup-checkout .woocommerce-error'), items, li, a;
		if (!list) return;
		items = [].filter.call(list.querySelectorAll('li[data-id]'), function (x) { return document.getElementById(x.getAttribute('data-id')); });
		if (items.length < 2) return;
		items.forEach(function (x) { x.hidden = true; });
		li = document.createElement('li');
		li.className = 'moc-err-summary';
		a = document.createElement('a');
		a.href = '#' + items[0].getAttribute('data-id');
		a.textContent = window.mocCheckout.many.replace('%d', items.length);
		li.appendChild(a);
		list = list.querySelector('ul') || list; // LAY-030: the items sit in a plain <ul> inside the alert box.
		list.insertBefore(li, list.firstChild);
	});
})(window.jQuery);
