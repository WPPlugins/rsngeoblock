/* RSNGeoBlock admin. Vanilla JS, no build step. */
(function () {
	'use strict';
	var C = window.RSNGEOBLOCK, $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var form = $('#rsngeoblock-form');
	if (!form || !C) return;

	var names = null;
	try { names = new Intl.DisplayNames([document.documentElement.lang || 'en'], { type: 'region' }); } catch (e) {}
	function flag(code) { return /^[A-Z]{2}$/.test(code) ? String.fromCodePoint.apply(null, code.split('').map(function (c) { return 127397 + c.charCodeAt(0); })) : ''; }
	function nameOf(code) { try { return (names && names.of(code)) || code; } catch (e) { return code; } }

	/* Toast */
	var toast = $('#rsngeoblock-toast'), timer;
	function notify(messages, ok) {
		toast.innerHTML = '';
		[].concat(messages || []).forEach(function (m) { var d = document.createElement('div'); d.className = ok ? 'is-ok' : 'is-error'; d.textContent = m; toast.appendChild(d); });
		toast.hidden = false;
		clearTimeout(timer);
		timer = setTimeout(function () { toast.hidden = true; }, ok ? 4000 : 9000);
	}
	if (!toast.hidden) timer = setTimeout(function () { toast.hidden = true; }, 6000);

	function post(action, data) {
		var fd = data instanceof FormData ? data : new FormData();
		if (!(data instanceof FormData)) Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
		fd.set('action', action);
		fd.set('nonce', C.nonce);
		return fetch(C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (r) { var d = r.data || {}; if (d.messages) notify(d.messages, r.success); return r; })
			.catch(function () { notify(C.i18n.error, false); return { success: false, data: {} }; });
	}
	function busy(btn, on) { btn.disabled = on; btn.setAttribute('aria-busy', on ? 'true' : 'false'); }

	/* Country picker */
	var picker = $('[data-picker]'), list = $('[data-list]', picker), chips = $('[data-chips]', picker), search = $('[data-search]', picker), empty = $('[data-empty]', picker);
	var items = $$('label[data-code]', list).map(function (l) {
		var code = l.dataset.code, name = nameOf(code);
		l.querySelector('span').textContent = flag(code) + '  ' + name + ' (' + code + ')';
		return { el: l, box: l.querySelector('input'), code: code, key: (name + ' ' + code).toLowerCase() };
	});
	items.sort(function (a, b) { return a.key.localeCompare(b.key); }).forEach(function (i) { list.appendChild(i.el); });

	function renderChips() {
		chips.innerHTML = '';
		var on = items.filter(function (i) { return i.box.checked; });
		items.forEach(function (i) { i.el.classList.toggle('is-on', i.box.checked); });
		on.forEach(function (i) {
			var c = document.createElement('span'), b = document.createElement('button');
			c.className = 'rsngeoblock-chip';
			c.textContent = flag(i.code) + ' ' + nameOf(i.code);
			b.type = 'button'; b.textContent = '×'; b.setAttribute('aria-label', C.i18n.remove + ' ' + nameOf(i.code));
			b.addEventListener('click', function () { i.box.checked = false; renderChips(); });
			c.appendChild(b); chips.appendChild(c);
		});
		if (!on.length) { var p = document.createElement('span'); p.className = 'rsngeoblock-muted'; p.textContent = C.i18n.none; chips.appendChild(p); }
		$('[data-count]', picker).textContent = on.length + ' / ' + items.length;
	}
	list.addEventListener('change', renderChips);
	search.addEventListener('input', function () {
		var q = search.value.trim().toLowerCase(), shown = 0;
		items.forEach(function (i) { var hit = !q || i.key.indexOf(q) !== -1; i.el.hidden = !hit; shown += hit; });
		empty.hidden = !!shown; empty.textContent = C.i18n.nomatch;
	});
	search.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); var f = items.filter(function (i) { return !i.el.hidden; }); if (f.length === 1) { f[0].box.checked = !f[0].box.checked; renderChips(); } } });
	$('[data-clear]', picker).addEventListener('click', function () { items.forEach(function (i) { i.box.checked = false; }); renderChips(); });
	renderChips();

	/* Country names in logs */
	$$('[data-country]').forEach(function (el) { var c = el.dataset.country; if (c) el.textContent = flag(c) + ' ' + nameOf(c); });

	/* Action toggle */
	function syncAction() {
		var v = ($('[data-action]:checked') || {}).value;
		$$('[data-show-for]').forEach(function (el) { el.hidden = el.dataset.showFor !== v; });
	}
	$$('[data-action]').forEach(function (r) { r.addEventListener('change', syncAction); });
	syncAction();

	/* Small helpers */
	$$('[data-reveal]').forEach(function (b) { b.addEventListener('click', function () { var i = document.getElementById(b.dataset.reveal); i.type = i.type === 'password' ? 'text' : 'password'; }); });
	function copy(text) { return navigator.clipboard ? navigator.clipboard.writeText(text) : Promise.reject(); }
	$$('[data-confirm]').forEach(function (a) { a.addEventListener('click', function (e) { if (!window.confirm(C.i18n.clearq)) e.preventDefault(); else dirty = false; }); });
	$$('[data-copy]').forEach(function (b) { b.addEventListener('click', function () { var i = document.getElementById(b.dataset.copy); copy(i.value).then(function () { notify(C.i18n.copied, true); }, function () { i.select(); }); }); });
	$$('[data-add-ip]').forEach(function (b) {
		b.addEventListener('click', function () {
			var t = $('#rsngeoblock-allow'), ip = b.dataset.addIp;
			if (ip && t.value.split(/\s+/).indexOf(ip) === -1) t.value = (t.value.trim() ? t.value.trim() + '\n' : '') + ip;
			t.focus();
		});
	});
	$('#rsngeoblock-regen').addEventListener('click', function () {
		var a = new Uint8Array(12); crypto.getRandomValues(a);
		var key = Array.prototype.map.call(a, function (x) { return ('0' + x.toString(16)).slice(-2); }).join('');
		$('#rsngeoblock-bypass-key').value = key;
		var u = new URL(C.home); u.searchParams.set('rsngeoblock_bypass', key); $('#rsngeoblock-bypass-url').value = u.toString();
	});

	/* Database */
	function renderDb(db) {
		if (!db) return;
		var box = $('#rsngeoblock-db');
		box.classList.toggle('is-ok', db.ok); box.classList.toggle('is-warn', !db.ok);
		$('[data-db-text]', box).textContent = db.text;
		$('[data-db-error]', box).textContent = db.error || '';
	}
	$('#rsngeoblock-update-db').addEventListener('click', function () {
		var b = this; busy(b, true);
		post('rsngeoblock_update_db').then(function (r) { renderDb(r.data.db); busy(b, false); });
	});

	/* Test IP */
	$('#rsngeoblock-test-btn').addEventListener('click', function () {
		var b = this, out = $('#rsngeoblock-test-out'); busy(b, true); out.textContent = C.i18n.working; out.className = '';
		post('rsngeoblock_test_ip', { ip: $('#rsngeoblock-test-ip').value }).then(function (r) {
			busy(b, false);
			if (!r.success) { out.textContent = ''; return; }
			var d = r.data, where = d.lookup === 'ok' ? flag(d.country) + ' ' + nameOf(d.country) : C.i18n[d.lookup];
			out.textContent = where + ' — ' + (d.blocked ? C.i18n.blocked + ' (' + d.reason + ')' : C.i18n.allowed);
			out.className = d.blocked ? 'is-blocked' : 'is-allowed';
		});
	});
	$('#rsngeoblock-test-ip').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); $('#rsngeoblock-test-btn').click(); } });

	/* Cloudflare */
	var stateText = { synced: C.i18n.synced, stale: C.i18n.stale, new: C.i18n.notyet };
	function renderCf(cf) {
		if (!cf) return;
		$('#rsngeoblock-cf').value = cf.expr;
		var badge = $('#rsngeoblock-cf-state'); badge.dataset.state = cf.state; badge.textContent = stateText[cf.state] || '';
		var len = $('#rsngeoblock-cf-len'), max = +len.dataset.max;
		len.textContent = cf.expr ? cf.expr.length + ' / ' + max : '';
		len.classList.toggle('is-over', cf.expr.length > max);
		$('#rsngeoblock-cf-copy').disabled = !cf.expr;
	}
	renderCf({ expr: $('#rsngeoblock-cf').value, state: $('#rsngeoblock-cf-state').dataset.state });
	$('#rsngeoblock-cf-copy').addEventListener('click', function () {
		var t = $('#rsngeoblock-cf');
		copy(t.value).then(function () { notify(C.i18n.copied, true); }, function () { t.select(); document.execCommand('copy'); });
		post('rsngeoblock_cf_ack').then(function (r) { if (r.success) renderCf(r.data.cf); });
	});

	/* Save */
	var dirty = false;
	form.addEventListener('input', function () { dirty = true; });
	window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
	form.addEventListener('submit', function (e) {
		e.preventDefault();
		var b = $('#rsngeoblock-submit'); busy(b, true);
		post('rsngeoblock_save', new FormData(form)).then(function (r) {
			busy(b, false);
			if (r.success) dirty = false;
			renderCf(r.data.cf); renderDb(r.data.db);
		});
	});
	document.addEventListener('keydown', function (e) { if ((e.metaKey || e.ctrlKey) && e.key === 's') { e.preventDefault(); form.requestSubmit(); } });
})();
