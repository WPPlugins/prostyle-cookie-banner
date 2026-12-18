/* Prostyle Cookie Banner visitor script: banner, consent cookie and unblocking. No dependencies. */
(function () {
	'use strict';

	var cfgEl = document.getElementById('psc-config');
	if (!cfgEl) return;
	var C;
	try { C = JSON.parse(cfgEl.textContent); } catch (e) { return; }

	// Language: the first of the visitor's browser languages the banner speaks, else the page's.
	// The server only sends more than one language when the banner is set to "automatic".
	var pageLang = C.lang;
	(navigator.languages || [navigator.language || '']).some(function (l) {
		var code = String(l).slice(0, 2).toLowerCase();
		if (C.L[code]) { C.lang = code; return true; }
		return false;
	});
	var LT = C.L[C.lang];
	C.cats = LT.cats; C.svc = LT.svc; C.t = LT.t; C.ownBody = LT.ownBody;
	var T = C.t;
	var CATS = ['stat', 'mkt', 'med'];
	var COOKIE = 'pscb_consent';
	var root, view, draft, lastFocus;
	var once = {};

	/*
	 * Icons: Lucide, https://lucide.dev (ISC License).
	 * Copyright (c) for portions of Lucide are held by Cole Bemis 2013-2022 as part of Feather (MIT).
	 * All other copyright (c) for Lucide are held by Lucide Contributors 2022.
	 * Permission to use, copy, modify, and/or distribute this software for any purpose with or without
	 * fee is hereby granted, provided that the above copyright notice and this permission notice appear
	 * in all copies. Full texts (ISC and MIT): assets/icons-license.txt.
	 */
	var ICON = {
		ess: '<path d="M7 11V7a5 5 0 0 1 10 0v4"/><rect width="18" height="11" x="3" y="11" rx="2"/>',
		stat: '<path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
		mkt: '<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
		med: '<circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/>',
		cookie: '<path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"/><path d="M8.5 8.5v.01"/><path d="M16 15.5v.01"/><path d="M12 12v.01"/><path d="M11 17v.01"/><path d="M7 14v.01"/>',
		x: '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>'
	};
	function svg(name, size) {
		return '<svg aria-hidden="true" viewBox="0 0 24 24" width="' + (size || 18) + '" height="' + (size || 18) + '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + ICON[name] + '</svg>';
	}
	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}
	function each(sel, fn) { Array.prototype.forEach.call(document.querySelectorAll(sel), fn); }

	/* ---------- consent state ---------- */

	function read() {
		var m = document.cookie.match(/(?:^|;\s*)pscb_consent=([^;]*)/);
		if (!m) return null;
		try { return JSON.parse(decodeURIComponent(m[1])); } catch (e) { return null; }
	}
	function write(o) {
		var d = new Date();
		d.setMonth(d.getMonth() + (C.months || 12));
		document.cookie = COOKIE + '=' + encodeURIComponent(JSON.stringify(o)) + '; expires=' + d.toUTCString() + '; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
	}
	function newUid() {
		var a = new Uint8Array(16);
		(window.crypto || window.msCrypto).getRandomValues(a);
		return Array.prototype.map.call(a, function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
	}

	var saved = read();
	// A consent to this revision or a newer one counts. A page cache may still serve a page with the
	// previous revision for a while; a visitor who already agreed to the newer one is not asked again there.
	var decided = !!(saved && saved.c && +saved.v >= +C.v);
	var choice = { stat: false, mkt: false, med: false };
	// Services switched off one by one inside an allowed category.
	var off = {};
	if (decided) {
		CATS.forEach(function (k) { choice[k] = !!saved.c[k]; });
		(saved.off || []).forEach(function (id) { off[id] = true; });
	}

	function allowed(cat, svc) {
		if (cat === 'ess') return true;
		if (svc && once[svc]) return true;
		return CATS.indexOf(cat) > -1 && !!choice[cat] && !(svc && off[svc]);
	}
	function catOf(id) {
		for (var i = 0; i < C.svc.length; i++) if (C.svc[i].id === id) return C.svc[i].cat;
		return '';
	}
	function offList(map) { return Object.keys(map).filter(function (id) { return map[id]; }); }

	function save(action) {
		var prev = decided && saved && saved.c ? saved.c : null;
		var prevOff = decided && saved ? (saved.off || []) : [];
		var uid = saved && /^[a-f0-9]{32}$/.test(saved.uid || '') ? saved.uid : newUid();
		saved = { v: C.v, uid: uid, c: { stat: choice.stat, mkt: choice.mkt, med: choice.med }, off: offList(off), t: Date.now() };
		decided = true;
		write(saved);
		try {
			fetch(C.rest + 'consent', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ uid: uid, v: C.v, a: action, c: saved.c, off: saved.off }),
				keepalive: true,
				credentials: 'omit'
			}).catch(function () {});
		} catch (e) { /* the choice still applies, only the record is missing */ }
		var revoked = prev && (CATS.some(function (k) { return prev[k] && !choice[k]; }) ||
			saved.off.some(function (id) { return prevOff.indexOf(id) < 0 && prev[catOf(id)]; }));
		if (revoked) {
			// Loaded scripts cannot be unloaded, so clean up and start fresh.
			removeCookies();
			location.reload();
			return;
		}
		consentMode();
		unblock();
		render('idle');
		document.dispatchEvent(new CustomEvent('psc:consent', { detail: { stat: choice.stat, mkt: choice.mkt, med: choice.med } }));
	}

	function removeCookies() {
		var patterns = [];
		C.svc.forEach(function (s) {
			if (!allowed(s.cat, s.id)) s.cookies.forEach(function (c) { patterns.push(c[0]); });
		});
		var host = location.hostname, parts = host.split('.');
		var domains = ['', host, '.' + host];
		if (parts.length > 2) domains.push('.' + parts.slice(-2).join('.'));
		document.cookie.split(';').forEach(function (pair) {
			var name = pair.split('=')[0].trim();
			var hit = patterns.some(function (p) {
				return p.slice(-1) === '*' ? name.indexOf(p.slice(0, -1)) === 0 : name === p;
			});
			if (!hit) return;
			domains.forEach(function (d) {
				document.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/' + (d ? '; domain=' + d : '');
			});
		});
	}

	function consentMode() {
		if (!C.cm) return;
		window.dataLayer = window.dataLayer || [];
		var g = typeof window.gtag === 'function' ? window.gtag : function () { window.dataLayer.push(arguments); };
		// Only categories with services count: an empty one is not shown in the banner, so the
		// visitor never agreed to it (e.g. "accept all" on a site without marketing services).
		var any = function (cat) {
			return C.svc.some(function (s) { return s.cat === cat && allowed(cat, s.id); });
		};
		var a = any('stat') ? 'granted' : 'denied', m = any('mkt') ? 'granted' : 'denied';
		g('consent', 'update', { analytics_storage: a, ad_storage: m, ad_user_data: m, ad_personalization: m });
		// Microsoft Advertising (UET) knows only ad_storage.
		window.uetq = window.uetq || [];
		window.uetq.push('consent', 'update', { ad_storage: m });
	}

	/* ---------- unblocking ---------- */

	function strip(el) {
		['data-psc-href', 'data-psc-rel', 'data-psc-src', 'data-psc-srcset', 'data-psc-cat', 'data-psc-service', 'data-psc-type'].forEach(function (a) { el.removeAttribute(a); });
	}
	function ok(el) { return allowed(el.getAttribute('data-psc-cat'), el.getAttribute('data-psc-service')); }

	function activateBlocker(el) {
		var tpl = el.querySelector('template.psc-cb-tpl');
		if (!tpl || !el.parentNode) return;
		var holder = document.createElement('div');
		holder.innerHTML = tpl.innerHTML;
		var frame = holder.querySelector('iframe');
		if (frame && (!frame.getAttribute('src') || /^(about|data):/i.test(frame.getAttribute('src')))) {
			var lazy = frame.getAttribute('data-orig-src') || frame.getAttribute('data-lazy-src') || frame.getAttribute('data-rocket-src') || frame.getAttribute('data-src') || frame.getAttribute('data-ll-src');
			if (lazy) frame.setAttribute('src', lazy);
		}
		var frag = document.createDocumentFragment();
		while (holder.firstChild) frag.appendChild(holder.firstChild);
		el.parentNode.replaceChild(frag, el);
	}

	function runScripts(list, i) {
		if (i >= list.length) return;
		var old = list[i];
		if (!old.parentNode) { runScripts(list, i + 1); return; }
		var s = document.createElement('script');
		for (var k = 0; k < old.attributes.length; k++) {
			var at = old.attributes[k];
			if (at.name === 'type' || at.name.indexOf('data-psc-') === 0) continue;
			s.setAttribute(at.name, at.value);
		}
		var type = old.getAttribute('data-psc-type');
		if (type) s.type = type;
		var src = old.getAttribute('data-psc-src');
		if (src) {
			var done = false;
			var next = function () { if (!done) { done = true; runScripts(list, i + 1); } };
			s.async = false;
			s.onload = s.onerror = next;
			setTimeout(next, 2500);
			s.src = src;
			old.parentNode.replaceChild(s, old);
		} else {
			s.text = old.text;
			old.parentNode.replaceChild(s, old);
			runScripts(list, i + 1);
		}
	}

	function unblock() {
		each('link[data-psc-href]', function (el) {
			if (!ok(el)) return;
			el.setAttribute('rel', el.getAttribute('data-psc-rel') || 'stylesheet');
			el.setAttribute('href', el.getAttribute('data-psc-href'));
			strip(el);
		});
		each('img[data-psc-src]', function (el) {
			if (!ok(el)) return;
			if (el.getAttribute('data-psc-srcset')) el.setAttribute('srcset', el.getAttribute('data-psc-srcset'));
			el.setAttribute('src', el.getAttribute('data-psc-src'));
			strip(el);
		});
		// Frames a script added later, held back by the guard (assets/guard.js).
		each('iframe[data-psc-src]', function (el) {
			if (!ok(el)) return;
			el.setAttribute('src', el.getAttribute('data-psc-src'));
			strip(el);
		});
		each('.psc-cb', function (el) { if (ok(el)) activateBlocker(el); });
		var list = [];
		each('script[type="text/plain"][data-psc-cat]', function (el) { if (ok(el)) list.push(el); });
		runScripts(list, 0);
	}

	/*
	 * Themes size video frames in different ways; Avada, FitVids and the block editor position the
	 * iframe absolutely inside a padded box. A placeholder in normal flow would land below that box.
	 * A blank probe iframe with the original attributes shows how the theme lays the frame out, and
	 * the placeholder copies exactly that.
	 */
	function fitPlaceholders() {
		each('.psc-cb', function (el) {
			var tpl = el.querySelector('template.psc-cb-tpl');
			if (!tpl || !el.parentNode) return;
			// Start from the server's layout each time, themes may change their CSS after loading.
			if (!el.hasAttribute('data-psc-style')) el.setAttribute('data-psc-style', el.getAttribute('style') || '');
			el.setAttribute('style', el.getAttribute('data-psc-style'));
			el.classList.remove('psc-cb-fill');

			// A box whose height comes only from padding-top is a responsive video frame (FitVids, Avada).
			var parent = el.parentNode, pcs = getComputedStyle(parent);
			el.style.display = 'none';
			var padded = parseFloat(pcs.paddingTop) > 0 && parent.clientHeight - parseFloat(pcs.paddingTop) - parseFloat(pcs.paddingBottom) < 2;
			el.style.display = '';

			var holder = document.createElement('div');
			holder.innerHTML = tpl.innerHTML;
			var orig = holder.querySelector('iframe');
			if (!orig) return;
			var probe = document.createElement('iframe');
			for (var i = 0; i < orig.attributes.length; i++) {
				var n = orig.attributes[i].name;
				if (n === 'src' || n === 'srcdoc' || n.indexOf('data-') === 0) continue;
				probe.setAttribute(n, orig.attributes[i].value);
			}
			probe.setAttribute('aria-hidden', 'true');
			probe.style.visibility = 'hidden';
			parent.insertBefore(probe, el);
			var cs = getComputedStyle(probe);
			// Content size, without the default iframe border.
			var pos = cs.position, w = parseFloat(cs.width) || 0, h = parseFloat(cs.height) || 0;
			var top = cs.top, left = cs.left;
			parent.removeChild(probe);

			if (padded || pos === 'absolute' || pos === 'fixed') {
				if (pcs.position === 'static') parent.style.position = 'relative';
				el.classList.add('psc-cb-fill');
				el.style.top = pos === 'absolute' && top !== 'auto' ? top : '0';
				el.style.left = pos === 'absolute' && left !== 'auto' ? left : '0';
				el.style.width = '100%';
				el.style.height = '100%';
				// The frame decides the size; the size hints from the iframe attributes no longer apply.
				el.style.maxWidth = 'none';
				el.style.aspectRatio = 'auto';
			} else if (w > 0 && h > 0) {
				// The theme gives the frame a fixed size, e.g. width 100% and height 400.
				var full = parent.clientWidth && Math.abs(parent.clientWidth - w) < 2;
				el.style.width = full ? '100%' : w + 'px';
				// Never wider than the screen: a fixed 560 px frame stays inside a phone.
				el.style.maxWidth = '100%';
				el.style.height = Math.min(h, 640) + 'px';
				el.style.aspectRatio = 'auto';
				el.style.minHeight = '0';
			}
			// Small frames (phones) get a compact layout so the button stays visible.
			el.classList.toggle('psc-cb-compact', el.clientHeight > 0 && el.clientHeight < 260);
		});
	}
	function refit() { try { fitPlaceholders(); } catch (e) { /* layout stays as rendered by the server */ } }

	/* ---------- banner ---------- */

	function foot() {
		var links = [];
		if (C.legal.imprint) links.push('<a href="' + esc(C.legal.imprint) + '">' + esc(T.imprint) + '</a>');
		if (C.legal.privacy) links.push('<a href="' + esc(C.legal.privacy) + '">' + esc(T.privacy) + '</a>');
		return '<div class="psc-foot"><span>' + links.join(' · ') + '</span>' + (C.look.powered ? '<a class="psc-pw" href="' + esc(C.look.pwUrl) + '" target="_blank" rel="nofollow noopener">' + (C.look.badge ? '<img src="' + esc(C.look.badge) + '" alt="" width="14" height="14">' : '') + esc(T.powered) + '</a>' : '') + '</div>';
	}

	function bannerHTML() {
		var logo = C.look.logo ? '<img class="psc-logo" src="' + esc(C.look.logo) + '" alt="" style="height:' + (C.look.logoH || 28) + 'px">' : '';
		return '<div class="psc-bn psc-box" role="dialog" aria-labelledby="psc-title" aria-describedby="psc-body" tabindex="-1">' +
			'<div class="psc-txt">' + logo + '<h2 id="psc-title" class="psc-h">' + esc(T.title) + '</h2><p id="psc-body" class="psc-p">' + esc(T.body) + (C.ownBody ? '' : ' ' + esc(T.revokeFab)) + (C.hasUs ? ' ' + esc(T.us) : '') + (C.hasRisk ? ' ' + esc(T.risk) : '') + '</p>' +
			(C.youth ? '<p class="psc-p psc-small">' + esc(T.youth) + '</p>' : '') + '</div>' +
			'<div class="psc-act"><div class="psc-btns"><button type="button" class="psc-b psc-reject" data-psc="reject">' + esc(T.reject) + '</button><button type="button" class="psc-b" data-psc="accept">' + esc(T.accept) + '</button></div>' +
			'<button type="button" class="psc-link" data-psc="panel">' + esc(T.settings) + '</button>' + foot() + '</div></div>';
	}

	function svcItem(s) {
		var parts = [esc(s.purpose)];
		if (s.longest) parts.push(esc(T.storage.replace('%s', s.longest)));
		if (s.land !== 'eu') parts.push(esc(T.transfer.replace('%s', s.landText)));
		var sw = s.cat === 'ess' ? '' : '<button type="button" class="psc-sw psc-sw-sm" role="switch" aria-checked="' + svcOn(s) + '" aria-label="' + esc(s.name) + '" data-psc="svc" data-k="' + esc(s.id) + '"></button>';
		return '<li><div class="psc-li"><div><strong>' + esc(s.name) + '</strong> · ' + esc(s.provider) + '<br>' + parts.join(' ') +
			(s.privacy ? ' <a href="' + esc(s.privacy) + '" target="_blank" rel="noopener">' + esc(T.privacyLink) + '</a>' : '') + '</div>' + sw + '</div></li>';
	}

	/* The panel edits a draft: categories plus services switched off one by one. */
	function svcOn(s) { return !!draft.c[s.cat] && !draft.off[s.id]; }
	function catState(k) {
		var list = C.svc.filter(function (s) { return s.cat === k; });
		if (!draft.c[k]) return 'false';
		return list.some(function (s) { return draft.off[s.id]; }) ? 'mixed' : 'true';
	}
	function syncSwitches() {
		Array.prototype.forEach.call(root.querySelectorAll('[data-psc="toggle"]'), function (el) {
			el.setAttribute('aria-checked', catState(el.getAttribute('data-k')));
		});
		Array.prototype.forEach.call(root.querySelectorAll('[data-psc="svc"]'), function (el) {
			var id = el.getAttribute('data-k');
			el.setAttribute('aria-checked', String(svcOn({ id: id, cat: catOf(id) })));
		});
	}

	function proofHTML() {
		if (!decided || !saved || !saved.uid) return '';
		var d = new Date(saved.t || Date.now());
		var when = d.toLocaleString(C.lang === 'en' ? 'en-GB' : C.lang);
		return '<div class="psc-proof"><strong>' + esc(T.proofTitle) + '</strong><span>' + esc(T.proofLine.replace('%1$s', when).replace('%2$s', saved.v)) + '</span>' +
			'<span class="psc-uid"><code>' + esc(saved.uid) + '</code><button type="button" class="psc-copy" data-psc="copy">' + esc(T.copy) + '</button></span></div>';
	}

	function panelHTML() {
		var h = '';
		['ess'].concat(CATS).forEach(function (k) {
			var c = C.cats[k];
			var list = C.svc.filter(function (s) { return s.cat === k; });
			if (k !== 'ess' && !list.length) return;
			var control = k === 'ess'
				? '<span class="psc-always">' + esc(T.alwaysOn) + '</span>'
				: '<button type="button" class="psc-sw" role="switch" aria-checked="' + catState(k) + '" aria-labelledby="psc-cat-' + k + '" data-psc="toggle" data-k="' + k + '"></button>';
			h += '<div class="psc-item"><div class="psc-row"><span class="psc-ci psc-c-' + k + '">' + svg(k, 16) + '</span>' +
				'<div class="psc-rt"><strong id="psc-cat-' + k + '">' + esc(c.name) + '</strong><span>' + esc(c.desc) + '</span></div>' + control + '</div>' +
				'<details><summary>' + esc(list.length === 1 ? T.showOne : T.showMany.replace('%d', list.length)) + '</summary><ul>' + list.map(svcItem).join('') + '</ul></details></div>';
		});
		return '<div class="psc-backdrop" data-psc="close"></div>' +
			'<div class="psc-bn psc-center psc-panel" role="dialog" aria-modal="true" aria-labelledby="psc-ptitle" tabindex="-1">' +
			'<button type="button" class="psc-x" data-psc="close" aria-label="' + esc(T.close) + '">' + svg('x', 18) + '</button>' +
			'<div><h2 id="psc-ptitle" class="psc-h">' + esc(T.panelTitle) + '</h2><p class="psc-p">' + esc(T.panelBody) + '</p></div>' +
			'<div class="psc-list">' + h + '</div>' +
			'<div class="psc-btns psc-3"><button type="button" class="psc-b psc-reject" data-psc="reject">' + esc(T.reject) + '</button><button type="button" class="psc-b psc-alt" data-psc="save">' + esc(T.save) + '</button><button type="button" class="psc-b" data-psc="accept">' + esc(T.accept) + '</button></div>' +
			proofHTML() + foot() + '</div>';
	}

	function render(next) {
		view = next;
		var html = next === 'banner' ? bannerHTML() : next === 'panel' ? panelHTML() : '';
		if (decided && next !== 'panel') html += '<button type="button" class="psc-fab" data-psc="panel" aria-label="' + esc(T.open) + '">' + svg('cookie', 22) + '</button>';
		root.innerHTML = html;
		var dlg = root.querySelector('.psc-bn[aria-modal="true"]');
		if (dlg) {
			if (!lastFocus) lastFocus = document.activeElement;
			var first = dlg.querySelector('.psc-sw, .psc-b');
			(first || dlg).focus();
		} else if (lastFocus && next === 'idle') {
			try { lastFocus.focus(); } catch (e) { /* element gone */ }
			lastFocus = null;
		}
	}

	function openPanel() {
		var o = {};
		Object.keys(off).forEach(function (id) { if (off[id]) o[id] = true; });
		draft = { c: { stat: choice.stat, mkt: choice.mkt, med: choice.med }, off: o };
		lastFocus = document.activeElement;
		render('panel');
	}

	function onRootClick(e) {
		var t = e.target.closest('[data-psc]');
		if (!t) return;
		var a = t.getAttribute('data-psc');
		if (a === 'accept' || a === 'reject') {
			CATS.forEach(function (k) { choice[k] = a === 'accept'; });
			off = {};
			save(a === 'accept' ? 'accept_all' : 'reject_all');
		} else if (a === 'panel') {
			openPanel();
		} else if (a === 'toggle') {
			// A category switch turns all its services on or off together.
			var k = t.getAttribute('data-k');
			var on = catState(k) !== 'true';
			draft.c[k] = on;
			C.svc.forEach(function (s) { if (s.cat === k) delete draft.off[s.id]; });
			syncSwitches();
		} else if (a === 'svc') {
			var id = t.getAttribute('data-k'), cat = catOf(id);
			var list = C.svc.filter(function (s) { return s.cat === cat; });
			if (svcOn({ id: id, cat: cat })) {
				draft.off[id] = true;
				if (list.every(function (s) { return draft.off[s.id]; })) {
					draft.c[cat] = false;
					list.forEach(function (s) { delete draft.off[s.id]; });
				}
			} else {
				if (!draft.c[cat]) {
					draft.c[cat] = true;
					list.forEach(function (s) { draft.off[s.id] = true; });
				}
				delete draft.off[id];
			}
			syncSwitches();
		} else if (a === 'save') {
			CATS.forEach(function (k) { choice[k] = !!draft.c[k]; });
			off = {};
			Object.keys(draft.off).forEach(function (id) { if (draft.off[id] && choice[catOf(id)]) off[id] = true; });
			save('custom');
		} else if (a === 'copy') {
			var done = function () { t.textContent = T.copied; };
			try { navigator.clipboard.writeText(saved.uid).then(done, function () {}); } catch (x) { /* selection still works */ }
		} else if (a === 'close') {
			render(decided ? 'idle' : 'banner');
		}
	}

	function onKey(e) {
		if (view !== 'panel') return;
		if (e.key === 'Escape' && view === 'panel') {
			render(decided ? 'idle' : 'banner');
			return;
		}
		if (e.key !== 'Tab') return;
		var dlg = root.querySelector('.psc-bn');
		var f = dlg ? dlg.querySelectorAll('button, a[href], summary, input') : [];
		if (!f.length) return;
		var first = f[0], last = f[f.length - 1];
		if (e.shiftKey && document.activeElement === first) { last.focus(); e.preventDefault(); }
		else if (!e.shiftKey && document.activeElement === last) { first.focus(); e.preventDefault(); }
	}

	function onDocClick(e) {
		var open = e.target.closest('[data-psc-open], a[href="#psc-open"]');
		if (open) { e.preventDefault(); openPanel(); return; }
		var load = e.target.closest('.psc-cb-load');
		if (!load) return;
		var box = load.closest('.psc-cb');
		var svc = box.getAttribute('data-psc-service'), cat = box.getAttribute('data-psc-cat');
		var always = box.querySelector('.psc-cb-always input');
		if (always && always.checked && CATS.indexOf(cat) > -1) {
			choice[cat] = true;
			C.svc.forEach(function (x) { if (x.cat === cat) delete off[x.id]; });
			save('custom');
			return;
		}
		once[svc] = true;
		unblock();
	}

	/* ---------- start ---------- */

	/** Placeholders come from the server in the page language; rewrite them in the visitor's. */
	function relabel() {
		var ph = LT.ph;
		each('.psc-cb', function (el) {
			var id = el.getAttribute('data-psc-service') || '', kind = el.getAttribute('data-psc-kind') || '', text, name;
			if (id.indexOf('u:') === 0) {
				name = id.slice(2);
				text = ph.unknown.replace('%s', name);
			} else {
				var s = null;
				C.svc.forEach(function (x) { if (x.id === id) s = x; });
				if (!s) return;
				name = s.name;
				text = (s.land === 'us' || s.land === 'us_dpf' ? ph.textUs : ph.text).replace('%s', s.provider);
			}
			var n = el.querySelector('.psc-cb-name'), p = el.querySelector('.psc-cb-in > p'), a = p && p.querySelector('a');
			var btn = el.querySelector('.psc-cb-load'), lbl = el.querySelector('.psc-cb-always');
			if (n) n.textContent = name;
			if (p && p.firstChild) p.firstChild.nodeValue = text + (a ? ' ' : '');
			if (a) a.textContent = ph.more;
			if (btn) btn.textContent = kind === 'video' ? ph.video : kind === 'map' ? ph.map : ph.load;
			var cat = C.cats[el.getAttribute('data-psc-cat')];
			if (lbl && lbl.lastChild && cat) lbl.lastChild.nodeValue = ' ' + ph.always.replace('%s', cat.name);
			el.setAttribute('lang', C.lang);
		});
	}

	function init() {
		if (C.lang !== pageLang) relabel();
		root = document.createElement('div');
		root.id = 'psc-root';
		root.setAttribute('lang', C.lang);
		var vars = '--psc-c:' + C.look.color + ';--psc-ink:' + C.look.ink + ';--psc-r:' + C.look.radius;
		root.setAttribute('style', vars);
		document.documentElement.style.setProperty('--psc-c', C.look.color);
		document.documentElement.style.setProperty('--psc-ink', C.look.ink);
		document.body.insertBefore(root, document.body.firstChild);
		refit();
		// Themes like Avada add their video CSS with JavaScript after the page has loaded.
		window.addEventListener('load', function () { refit(); setTimeout(refit, 800); });
		var rt;
		window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(refit, 200); });
		root.addEventListener('click', onRootClick);
		document.addEventListener('keydown', onKey);
		document.addEventListener('click', onDocClick);
		if (decided) {
			consentMode();
			unblock();
			render('idle');
		} else {
			render('banner');
		}
	}

	window.ProstyleCookieBanner = {
		open: function () { openPanel(); },
		get: function () { return decided ? { stat: choice.stat, mkt: choice.mkt, med: choice.med } : null; },
		allowed: allowed
	};

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
	else init();
})();
