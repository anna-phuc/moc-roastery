/* Reference for moc-child/assets/js/motion.js (T21). No libraries. Scroll reveal, back-to-top, parallax. Respects prefers-reduced-motion. */
(function () {
  var d = document, root = d.documentElement;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!reduce) { root.classList.add('moc-js'); }

  var items = d.querySelectorAll('.moc-reveal');
  if (!reduce && 'IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) {
        if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    items.forEach(function (el) { io.observe(el); });
  } else {
    items.forEach(function (el) { el.classList.add('is-in'); });
  }

  d.querySelectorAll('.sticky-bar[data-watch]').forEach(function (bar) {
    var t = d.querySelector(bar.getAttribute('data-watch'));
    if (!t || !('IntersectionObserver' in window)) { return; }
    d.body.classList.add('has-sticky');
    new IntersectionObserver(function (es) { bar.classList.toggle('is-hidden', es[0].isIntersecting); }).observe(t);
  });
  var fl = d.querySelector('details.filters'), mq = window.matchMedia('(min-width:1024px)');
  if (fl) { var sync = function () { if (mq.matches) { fl.open = true; } }; sync(); mq.addEventListener('change', sync); }

  var btn = d.querySelector('.to-top');
  var bands = reduce ? [] : [].slice.call(d.querySelectorAll('.moc-parallax'));
  var ticking = false;
  function frame() {
    ticking = false;
    var y = window.pageYOffset, vh = window.innerHeight;
    if (btn) { btn.classList.toggle('is-visible', y > 600); }
    bands.forEach(function (b) {
      var r = b.getBoundingClientRect();
      if (r.bottom < 0 || r.top > vh) { return; }
      var bg = b.querySelector('.moc-parallax__bg');
      var p = (r.top + r.height / 2 - vh / 2) / (vh + r.height); /* -0.5 .. 0.5 */
      if (bg) { bg.style.transform = 'translate3d(0,' + (p * r.height * 0.15).toFixed(1) + 'px,0)'; }
    });
  }
  function onScroll() { if (!ticking) { ticking = true; requestAnimationFrame(frame); } }
  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onScroll, { passive: true });
  frame();

  if (btn) {
    btn.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
      var m = d.getElementById('main');
      if (m) { m.setAttribute('tabindex', '-1'); m.focus({ preventScroll: true }); }
    });
  }
})();
