/*
 * Prostyle Cookie Banner guard: printed inline at the very top of <head>, before any theme or
 * plugin script. The server-side blocker only sees the page HTML; this catches what scripts add
 * later (a slider's video, a theme loading the YouTube API, a tracking pixel). Elements that belong
 * to a known service without consent are kept in the same waiting state the blocker uses, so the
 * banner releases them on consent. Unknown servers are left to the server-side blocker.
 */
(function () {
	'use strict';
	var cfgEl = document.getElementById('psc-config');
	if (!cfgEl || window.__pscbGuard) return;
	var C;
	try { C = JSON.parse(cfgEl.textContent); } catch (e) { return; }
	window.__pscbGuard = {};

	function host(u) {
		try { return new URL(u, location.href).hostname.toLowerCase().replace(/^www\./, ''); } catch (e) { return ''; }
	}
	function match(h, d) { return h === d || h.slice(-(d.length + 1)) === '.' + d; }

	// Consent from the cookie until the banner script is there, then from the banner itself.
	function allowed(cat, id) {
		if (window.ProstyleCookieBanner) return window.ProstyleCookieBanner.allowed(cat, id);
		var m = document.cookie.match(/(?:^|;\s*)pscb_consent=([^;]*)/), s;
		try { s = m ? JSON.parse(decodeURIComponent(m[1])) : null; } catch (e) { s = null; }
		return !!(s && +s.v >= +C.v && s.c && s.c[cat] && (s.off || []).indexOf(id) < 0);
	}

	/** [cat, id] of the known service behind a URL that may not load yet, else null. */
	function held(url) {
		if (!url || /^(data|blob|about|javascript):/i.test(url)) return null;
		var h = host(url);
		if (!h) return null;
		for (var i = 0; i < C.allow.length; i++) if (match(h, C.allow[i])) return null;
		var path;
		try { path = new URL(url, location.href).pathname.replace(/^\//, ''); } catch (e) { path = ''; }
		// Same order and rules as the server-side match (PSCB_Library::match_url).
		for (var j = 0; j < (C.svcPat || []).length; j++) {
			var p = C.svcPat[j], slash = p[0].indexOf('/');
			var dom = slash < 0 ? p[0] : p[0].slice(0, slash), pre = slash < 0 ? '' : p[0].slice(slash + 1);
			if (!match(h, dom) || (pre && path.indexOf(pre) !== 0)) continue;
			var cat = p[1], id = p[2];
			// gtag.js is shared by Analytics and Ads; the tag id tells them apart.
			if (id === 'ga4' && /[?&]id=(AW|DC)-/i.test(url)) { cat = 'mkt'; id = 'gads'; }
			return allowed(cat, id) ? null : [cat, id, h];
		}
		return null;
	}

	/** True when the cookie banner itself adds the element: it releases what the visitor agreed to. */
	function fromBanner() {
		var m = /(https?:\/\/[^\s'"()]+?\.js)\b/.exec(String((new Error()).stack || ''));
		return !!m && m[1].indexOf('prostyle-cookie-banner') > -1;
	}

	/** Puts the element into the blocker's waiting state; returns true when it was held back. */
	function hold(el, attr, url) {
		var r = held(url);
		if (!r) return false;
		if (fromBanner()) return false;
		el.setAttribute('data-psc-cat', r[0]);
		el.setAttribute('data-psc-service', r[1]);
		if (el.tagName === 'SCRIPT') {
			if (!el.hasAttribute('data-psc-type') && el.type && el.type !== 'text/plain') el.setAttribute('data-psc-type', el.type);
			el.type = 'text/plain';
			el.setAttribute('data-psc-src', url);
		} else if (el.tagName === 'LINK') {
			el.setAttribute('data-psc-href', url);
			el.setAttribute('data-psc-rel', el.getAttribute('rel') || 'stylesheet');
			el.removeAttribute('rel');
		} else {
			el.setAttribute('data-psc-src', url);
		}
		return true;
	}

	var TAGS = { SCRIPT: 'src', IFRAME: 'src', IMG: 'src', LINK: 'href' };
	var protos = { SCRIPT: window.HTMLScriptElement, IFRAME: window.HTMLIFrameElement, IMG: window.HTMLImageElement, LINK: window.HTMLLinkElement };
	Object.keys(protos).forEach(function (tag) {
		var P = protos[tag] && protos[tag].prototype, attr = TAGS[tag];
		var d = P && Object.getOwnPropertyDescriptor(P, attr);
		if (!d || !d.set || !d.configurable) return;
		Object.defineProperty(P, attr, {
			configurable: true,
			enumerable: d.enumerable,
			get: function () { return d.get.call(this); },
			set: function (v) { if (!hold(this, attr, String(v))) d.set.call(this, v); }
		});
	});
	var setAttr = Element.prototype.setAttribute;
	Element.prototype.setAttribute = function (name, value) {
		var attr = TAGS[this.tagName];
		if (attr && String(name).toLowerCase() === attr && hold(this, attr, String(value))) return;
		return setAttr.apply(this, arguments);
	};

	// Elements written as HTML (innerHTML, insertAdjacentHTML) skip the hooks above.
	function scan(node) {
		if (node.nodeType !== 1) return;
		var list = node.matches && node.matches('script[src],iframe[src],img[src],link[href]') ? [node] : [];
		if (node.querySelectorAll) list = list.concat(Array.prototype.slice.call(node.querySelectorAll('script[src],iframe[src],img[src],link[href]')));
		list.forEach(function (el) {
			if (el.hasAttribute('data-psc-cat') || el.hasAttribute('data-psc-ignore')) return;
			var attr = TAGS[el.tagName], url = el.getAttribute(attr);
			if (el.tagName === 'LINK' && !/stylesheet|preconnect|preload|prefetch|dns-prefetch/i.test(el.getAttribute('rel') || '')) return;
			if (hold(el, attr, url)) el.removeAttribute(attr);
		});
	}
	// HTML strings are checked before the browser turns them into elements, so a frame never starts loading.
	var RISKY = /<(iframe|img|script|link)\b/i;
	function clean(html) {
		if (typeof html !== 'string' || !RISKY.test(html)) return html;
		var tpl = document.createElement('template');
		tpl.innerHTML = html;
		Array.prototype.forEach.call(tpl.content.childNodes, scan);
		return tpl.innerHTML;
	}
	var ih = Object.getOwnPropertyDescriptor(Element.prototype, 'innerHTML');
	if (ih && ih.set && ih.configurable) {
		Object.defineProperty(Element.prototype, 'innerHTML', {
			configurable: true,
			enumerable: ih.enumerable,
			get: function () { return ih.get.call(this); },
			set: function (v) { ih.set.call(this, this.tagName === 'TEMPLATE' ? v : clean(v)); }
		});
	}
	var iah = Element.prototype.insertAdjacentHTML;
	Element.prototype.insertAdjacentHTML = function (pos, html) { return iah.call(this, pos, clean(html)); };

	if (window.MutationObserver) {
		new MutationObserver(function (records) {
			records.forEach(function (r) { Array.prototype.forEach.call(r.addedNodes, scan); });
		}).observe(document.documentElement, { childList: true, subtree: true });
	}
})();
