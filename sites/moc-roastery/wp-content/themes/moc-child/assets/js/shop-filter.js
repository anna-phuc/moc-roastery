/* Mộc – AJAX shop filters (T13, CR-01); phones apply with the button. */
(function () {
var d = document, shop = d.getElementById('moc-shop'), form = d.getElementById('moc-filter-form'), res = d.getElementById('moc-results');
if (!shop || !form || !res || !window.fetch) return;
var det = d.getElementById('moc-filters'), st = shop.querySelector('.moc-filter-status'), mq = matchMedia('(min-width: 1024px)'), n = 0;
d.documentElement.classList.add('moc-js-shop');
function wide() { if (mq.matches) det.open = true; }
wide(); mq.addEventListener('change', wide);
// LAY-026: from 1024 px the sidebar is sticky only while it fits the screen (no inner scroll, nothing cut);
// taller (groups unfolded, short screen) it scrolls with the page. Apply/Clear stick to the bottom (CSS).
var aside = shop.querySelector('.shop__filters');
function fit() { aside.classList.toggle('is-sticky', mq.matches && aside.offsetHeight + 32 <= innerHeight); }
fit(); addEventListener('resize', fit); mq.addEventListener('change', fit);
if (window.ResizeObserver) new ResizeObserver(fit).observe(aside);

function url() {
 var u = new URL(form.action, location.href), g = {};
 new FormData(form).forEach(function (v, k) { if (v === '') return; k = k.replace('[]', ''); (g[k] = g[k] || []).push(v); });
 Object.keys(g).forEach(function (k) {
  u.searchParams.set(k, g[k].join(','));
  if (/^filter_/.test(k) && k !== 'filter_cat' && g[k].length > 1) u.searchParams.set('query_type_' + k.slice(7), 'or');
 });
 return u.href;
}

function load(href, push, top) {
 var id = ++n, a = d.activeElement;
 res.style.minHeight = res.offsetHeight + 'px';
 res.setAttribute('aria-busy', 'true');
 if (!mq.matches) det.open = false;
 fetch(href).then(function (r) {
  if (!r.ok) throw 0;
  return r.text();
 }).then(function (t) {
  if (id !== n) return;
  var doc = new DOMParser().parseFromString(t, 'text/html'), s = doc.querySelector('.moc-filter-status');
  ['moc-results', 'moc-chips', 'moc-filter-label'].forEach(function (i) {
   var o = d.getElementById(i), x = doc.getElementById(i);
   if (o && x) o.innerHTML = x.innerHTML;
  });
  shop.querySelectorAll('input[id],select[id],.count[id],.check[id]').forEach(function (e) {
   var x = doc.getElementById(e.id);
   if (!x) return;
   if (e.type === 'checkbox') e.checked = x.checked;
   else if (e.tagName === 'DIV') e.className = x.className;
   else if (e.tagName === 'SPAN') e.textContent = x.textContent;
   else e.value = x.value;
  });
  if (s) st.innerHTML = s.innerHTML;
  if (push) history.pushState({ moc: 1 }, '', href);
  d.title = doc.title;
  res.removeAttribute('aria-busy');
  res.style.minHeight = '';
  if (top || !mq.matches) shop.scrollIntoView();
  if (!d.body.contains(a) || a === d.body) st.focus({ preventScroll: true });
  d.body.dispatchEvent(new Event('moc:products-updated'));
 }).catch(function () { location.href = href; });
}

form.addEventListener('submit', function (e) { e.preventDefault(); load(url(), 1); });
shop.addEventListener('change', function (e) {
 if (e.target.form === form && (mq.matches || e.target.id === 'moc-orderby')) load(url(), 1);
});
shop.addEventListener('click', function (e) {
 var a = e.target.closest('#moc-chips a, .clear-all, .filters__actions a, .woocommerce-pagination a, .empty a');
 if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button) return;
 e.preventDefault();
 load(a.href, 1, !!a.closest('.woocommerce-pagination'));
});
history.replaceState({ moc: 1 }, '');
addEventListener('popstate', function (e) { if (e.state && e.state.moc) load(location.href, 0); });
})();
