/* Mộc Roastery – time trap with a page cache (QC-LK-005). The forms print an empty `moc_ts` field, because a
   value printed in the HTML would be frozen in the cached copy. After the page has loaded, fetch a stamp
   signed now from admin-ajax (never cached). Each form type has its own endpoint URL (`&type=`), because the
   type is signed into the stamp (SEC-MOC-05). A form sent before the stamp arrived waits for it (max 3 s);
   the server rejects anything sent less than 3 s after the stamp. Without JavaScript the field stays empty:
   the form is still accepted (honeypot and rate limit apply) and the inquiry is flagged `moc_no_js`. */
(function () {
	'use strict';
	var fields = document.querySelectorAll('input[name="moc_ts"][data-moc-stamp]');
	if (!fields.length || !window.fetch || !window.Promise) return;
	var jobs = {};

	function refresh(url) {
		if (!jobs[url]) {
			jobs[url] = fetch(url, { credentials: 'same-origin', cache: 'no-store' })
				.then(function (r) { return r.ok ? r.json() : null; })
				.then(function (d) {
					if (!d || !d.ts) return;
					fields.forEach(function (f) { if (f.getAttribute('data-moc-stamp') === url) f.value = d.ts; });
				})
				.catch(function () {});
		}
		return jobs[url];
	}

	function refreshAll() {
		fields.forEach(function (f) { refresh(f.getAttribute('data-moc-stamp')); });
	}

	if (document.readyState === 'complete') refreshAll();
	else window.addEventListener('load', refreshAll);

	// Capture phase: a form sent before the stamp arrived waits for it (at most 3 s), then is sent again.
	document.addEventListener('submit', function (e) {
		var form = e.target, f = form.querySelector && form.querySelector('input[name="moc_ts"][data-moc-stamp]'), btn = e.submitter;
		if (!f || f.value || form.getAttribute('data-moc-stamped')) return;
		e.preventDefault();
		e.stopPropagation();
		Promise.race([refresh(f.getAttribute('data-moc-stamp')), new Promise(function (r) { setTimeout(r, 3000); })]).then(function () {
			setTimeout(function () {
				form.setAttribute('data-moc-stamped', '1');
				if (form.requestSubmit) form.requestSubmit(btn || undefined); else form.submit();
			}, 0);
		});
	}, true);
}());
