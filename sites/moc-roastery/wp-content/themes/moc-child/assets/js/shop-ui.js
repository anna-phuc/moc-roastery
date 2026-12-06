/* Mộc cart/product helpers (T21, DR-03/DR-06, LAY-023): qty −/+ stepper, sticky "Add to cart" button and price,
   inline hint instead of WooCommerce's alert() when options are missing. */
(function () {
var d = document, w = window, R = w.matchMedia('(prefers-reduced-motion: reduce)').matches, tm;
var pr = d.querySelector('.summary > .price'), cp = d.querySelector('[data-moc-price]');
if (pr && cp) new MutationObserver(function () { cp.innerHTML = pr.innerHTML; }).observe(pr, { childList: true, subtree: true, characterData: true });

// Capture phase: runs before WooCommerce's own click handler on the add-to-cart button.
d.addEventListener('click', function (e) {
 var t = e.target, sticky = t.closest('[data-moc-atc]'), real = t.closest('.single_add_to_cart_button'), f, b, x, m, p;
 if (!sticky && !(real && real.classList.contains('disabled'))) return;
 f = d.querySelector('form.cart'); b = f && f.querySelector('.single_add_to_cart_button');
 if (!b) return;
 m = f.querySelector('.moc-pick-msg');
 x = [].filter.call(f.querySelectorAll('.variations select'), function (s) { return !s.value; })[0];
 p = w.wc_add_to_cart_variation_params;
 if (x || (b.classList.contains('wc-variation-is-unavailable') && p)) {
  e.preventDefault(); e.stopPropagation();
  if (m) m.textContent = x ? m.getAttribute('data-msg') : p.i18n_unavailable_text;
  x = x ? (x.parentNode.querySelector('.select2-selection') || x) : b;
  x.scrollIntoView({ block: 'center', behavior: R ? 'auto' : 'smooth' });
  x.focus({ preventScroll: true });
 } else if (sticky) b.click();
}, true);

d.addEventListener('click', function (e) {
 var b = e.target.closest('.qty-btn'), q, dn, up;
 if (!b) return;
 q = b.parentNode.querySelector('input.qty'); dn = b.getAttribute('data-step') !== '1';
 if (!q || q.readOnly || (dn && +q.value <= Math.max(1, +q.min || 0))) return;
 if (dn) q.stepDown(); else q.stepUp();
 q.dispatchEvent(new Event('input', { bubbles: true }));
 q.dispatchEvent(new Event('change', { bubbles: true }));
 // Cart page: update the totals shortly after the last click (WooCommerce AJAX update).
 up = q.form && q.form.querySelector('[name="update_cart"]');
 if (up) { clearTimeout(tm); tm = setTimeout(function () { up.disabled = false; up.click(); }, 700); }
});
})();
