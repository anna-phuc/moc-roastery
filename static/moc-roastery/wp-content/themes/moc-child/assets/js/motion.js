/* Mộc motion (T21): scroll reveal, back to top, parallax, sticky bar visibility. No library; reduced motion = still. */
(function () {
var d = document, w = window, R = w.matchMedia('(prefers-reduced-motion: reduce)').matches;
d.documentElement.classList.add('moc-js');
var els = d.querySelectorAll('.moc-reveal'), io;
if (!R && 'IntersectionObserver' in w) {
 io = new IntersectionObserver(function (es) {
  es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); } });
 }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
 els.forEach(function (el) { io.observe(el); });
} else { els.forEach(function (el) { el.classList.add('is-in'); }); }

var top = d.querySelector('.to-top'), bands = R ? [] : [].slice.call(d.querySelectorAll('.moc-parallax')), ticking = 0;
function seen(el) {
 if (!el || !el.offsetParent) return false;
 var r = el.getBoundingClientRect();
 return r.bottom > 0 && r.top < w.innerHeight;
}
function frame() {
 ticking = 0;
 var vh = w.innerHeight, on = false;
 d.querySelectorAll('.sticky-bar[data-watch]').forEach(function (b) {
  var h = seen(d.querySelector(b.getAttribute('data-watch')));
  b.classList.toggle('is-hidden', h);
  if (b.getClientRects().length && !h) on = true;
 });
 d.body.classList.toggle('has-sticky', on);
 if (top) top.classList.toggle('is-visible', w.pageYOffset > 600);
 bands.forEach(function (b) {
  var r = b.getBoundingClientRect(), bg = b.querySelector('.moc-parallax__bg');
  if (!bg || r.bottom < 0 || r.top > vh) return;
  bg.style.transform = 'translate3d(0,' + ((r.top + r.height / 2 - vh / 2) / (vh + r.height) * r.height * 0.15).toFixed(1) + 'px,0)';
 });
}
function tick() { if (!ticking) { ticking = 1; w.requestAnimationFrame(frame); } }
w.addEventListener('scroll', tick, { passive: true });
w.addEventListener('resize', tick, { passive: true });
if (w.jQuery) w.jQuery(d.body).on('updated_cart_totals updated_wc_div', tick);
frame();

if (top) top.addEventListener('click', function () {
 w.scrollTo({ top: 0, behavior: R ? 'auto' : 'smooth' });
 var m = d.getElementById('main');
 if (m) { m.setAttribute('tabindex', '-1'); m.focus({ preventScroll: true }); }
});
})();
