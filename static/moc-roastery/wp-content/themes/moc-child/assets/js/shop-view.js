/* Mộc Roastery – Grid / List view of the product listing (CR-01.3). The saved choice is applied before the
   first paint by a two-line inline script in template-parts/shop-filter.php; this file handles the clicks.
   Stored in localStorage only (no cookie, no URL change), so the cached page stays the same for everyone. */
(function () {
	var shop = document.getElementById('moc-shop'), box = shop && shop.querySelector('.shop__view');
	if (!box) return;
	box.addEventListener('click', function (e) {
		var b = e.target.closest('[data-view]'), v;
		if (!b) return;
		v = b.getAttribute('data-view');
		shop.classList.toggle('shop--list', v === 'list');
		box.querySelectorAll('[data-view]').forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
		try { localStorage.setItem('mocShopView', v); } catch (err) { /* private mode: the view still changes */ }
	});
})();
