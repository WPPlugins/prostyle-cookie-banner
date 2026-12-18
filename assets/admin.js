/* Prostyle Cookie Banner dashboard. Plain JavaScript; all data comes from /wp-json/pscb/v1/admin/. */
(function () {
	'use strict';

	var B = window.PSCB_BOOT;
	var L = window.PSCB_I18N[B.lang] || window.PSCB_I18N.en;
	var EN = window.PSCB_I18N.en;
	var LOCALE = { de: 'de-DE', fr: 'fr-FR', es: 'es-ES' }[B.lang] || 'en-GB';
	var HELP = window.PSCB_HELP[B.lang] || window.PSCB_HELP.en;
	var S = B.state;
	var app = document.getElementById('psc-app');
	if (!app) return;

	var tab = (location.hash || '').replace('#', '') || 'overview';
	var busy = {};
	var wiz = { open: false, step: 0 };
	var reaskArmed = false;
	var textLang = ['de', 'en', 'fr', 'es'].indexOf(S.settings.banner_lang) !== -1 ? S.settings.banner_lang : (S.siteLang || 'de');
	var adv = false;
	try { adv = localStorage.getItem('pscb_adv') === '1'; } catch (e) { /* storage blocked */ }

	/* ---------- helpers ---------- */

	function t(k) {
		var s = L[k] != null ? L[k] : (EN[k] != null ? EN[k] : k);
		for (var i = 1; i < arguments.length; i++) s = s.split('%' + i).join(arguments[i]);
		return s;
	}
	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}
	function $(s) { return app.querySelector(s); }

	/*
	 * Icons: Lucide, https://lucide.dev (ISC License).
	 * Copyright (c) for portions of Lucide are held by Cole Bemis 2013-2022 as part of Feather (MIT).
	 * All other copyright (c) for Lucide are held by Lucide Contributors 2022.
	 * Permission to use, copy, modify, and/or distribute this software for any purpose with or without
	 * fee is hereby granted, provided that the above copyright notice and this permission notice appear
	 * in all copies. Full texts (ISC and MIT): assets/icons-license.txt.
	 */
	var P = {
		'shield-check': '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
		'cookie': '<path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"/><path d="M8.5 8.5v.01"/><path d="M16 15.5v.01"/><path d="M12 12v.01"/><path d="M11 17v.01"/><path d="M7 14v.01"/>',
		'scan-search': '<path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><circle cx="12" cy="12" r="3"/><path d="m16 16-1.9-1.9"/>',
		'ban': '<circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/>',
		'lock': '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
		'history': '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/>',
		'file-text': '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
		'chart-column': '<path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
		'megaphone': '<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
		'circle-play': '<circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/>',
		'building-2': '<path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/>',
		'globe': '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
		'clock': '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
		'sliders-horizontal': '<line x1="21" x2="14" y1="4" y2="4"/><line x1="10" x2="3" y1="4" y2="4"/><line x1="21" x2="12" y1="12" y2="12"/><line x1="8" x2="3" y1="12" y2="12"/><line x1="21" x2="16" y1="20" y2="20"/><line x1="12" x2="3" y1="20" y2="20"/><line x1="14" x2="14" y1="2" y2="6"/><line x1="8" x2="8" y1="10" y2="14"/><line x1="16" x2="16" y1="18" y2="22"/>',
		'languages': '<path d="m5 8 6 6"/><path d="m4 14 6-6 2-3"/><path d="M2 5h12"/><path d="M7 2h1"/><path d="m22 22-5-10-5 10"/><path d="M14 18h6"/>',
		'circle-check': '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
		'triangle-alert': '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
		'circle-x': '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
		'circle-help': '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>',
		'refresh-cw': '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>',
		'download': '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>',
		'chevron-right': '<path d="m9 18 6-6-6-6"/>',
		'x': '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
		'user-check': '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/>',
		'sparkles': '<path d="M9.94 15.5A2 2 0 0 0 8.5 14.06l-6.14-1.58a.5.5 0 0 1 0-.96L8.5 9.94A2 2 0 0 0 9.94 8.5l1.58-6.14a.5.5 0 0 1 .96 0l1.58 6.14a2 2 0 0 0 1.44 1.44l6.14 1.58a.5.5 0 0 1 0 .96l-6.14 1.58a2 2 0 0 0-1.44 1.44l-1.58 6.14a.5.5 0 0 1-.96 0z"/>',
		'rocket': '<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/>',
		'scale': '<path d="m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="m2 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="M7 21h10"/><path d="M12 3v18"/><path d="M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2"/>',
		'monitor': '<rect width="20" height="14" x="2" y="3" rx="2"/><line x1="8" x2="16" y1="21" y2="21"/><line x1="12" x2="12" y1="17" y2="21"/>',
		'smartphone': '<rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><path d="M12 18h.01"/>',
		'eye': '<path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/>',
		'life-buoy': '<circle cx="12" cy="12" r="10"/><path d="m4.93 4.93 4.24 4.24"/><path d="m14.83 9.17 4.24-4.24"/><path d="m14.83 14.83 4.24 4.24"/><path d="m9.17 14.83-4.24 4.24"/><circle cx="12" cy="12" r="4"/>',
		'copy': '<rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>',
	};
	function ic(n, c) { return '<svg class="ic ' + (c || '') + '" viewBox="0 0 24 24" aria-hidden="true">' + (P[n] || '') + '</svg>'; }
	var CAT_ICON = { ess: 'lock', stat: 'chart-column', mkt: 'megaphone', med: 'circle-play' };
	function catIc(k, small) { return '<span class="cat-ic cat-' + k + (small ? ' sm' : '') + '">' + ic(CAT_ICON[k] || 'circle-help', 'sm') + '</span>'; }
	function pill(kind, icon, text) { return '<span class="pill ' + kind + '">' + (icon ? ic(icon, 'xs') : '') + esc(text) + '</span>'; }
	function sw(on, act, key, label) {
		return '<button type="button" class="sw" role="switch" aria-checked="' + !!on + '" data-a="' + act + '" data-k="' + esc(key) + '" aria-label="' + esc(label) + '"></button>';
	}
	function fmtDate(ts) {
		if (!ts) return t('never');
		var d = new Date(ts * 1000), now = Date.now();
		if (now - d.getTime() < 90000) return t('justNow');
		return d.toLocaleString(LOCALE, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
	}
	function lum(hex) {
		var c = hex.replace('#', '');
		return [0, 2, 4].map(function (i) { return parseInt(c.substr(i, 2), 16) / 255; })
			.map(function (x) { return x <= 0.03928 ? x / 12.92 : Math.pow((x + 0.055) / 1.055, 2.4); })
			.reduce(function (s, v, i) { return s + v * [0.2126, 0.7152, 0.0722][i]; }, 0);
	}
	function contrast(a, b) { var A = lum(a), C2 = lum(b); return (Math.max(A, C2) + 0.05) / (Math.min(A, C2) + 0.05); }
	function inkFor(bg) { return contrast(bg, '#ffffff') >= contrast(bg, '#1d1d1f') ? '#ffffff' : '#1d1d1f'; }
	function find(list, fn) { for (var i = 0; i < list.length; i++) if (fn(list[i])) return list[i]; return null; }

	var toastTimer;
	function toast(msg, icon) {
		var el = document.getElementById('psc-toast');
		el.innerHTML = ic(icon || 'circle-check', 'sm') + '<span>' + esc(msg) + '</span>';
		el.classList.add('on');
		clearTimeout(toastTimer);
		toastTimer = setTimeout(function () { el.classList.remove('on'); }, 3200);
	}

	function api(path, body) {
		return fetch(B.rest + path, {
			method: body === undefined ? 'GET' : 'POST',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': B.nonce, 'Content-Type': 'application/json' },
			body: body === undefined ? undefined : JSON.stringify(body)
		}).then(function (r) {
			return r.json().then(function (j) {
				if (!r.ok) throw new Error((j && j.message) || String(r.status));
				return j;
			});
		});
	}
	function call(path, body) {
		return api(path, body).then(function (res) {
			if (res && res.settings) S = res;
			render();
			if (wiz.open) renderWiz();
			return res;
		}).catch(function (e) {
			toast(t('error', e.message), 'circle-x');
			render();
			throw e;
		});
	}

	var saveTimer, pending = {};
	function merge(into, from) {
		Object.keys(from).forEach(function (k) {
			if (from[k] && typeof from[k] === 'object' && !Array.isArray(from[k])) {
				into[k] = into[k] && typeof into[k] === 'object' ? into[k] : {};
				merge(into[k], from[k]);
			} else {
				into[k] = from[k];
			}
		});
		return into;
	}
	// Collects quick successive changes so none of them is lost, then saves once.
	function saveLater(patch, rerender) {
		merge(pending, patch);
		clearTimeout(saveTimer);
		saveTimer = setTimeout(function () {
			var body = pending;
			pending = {};
			api('settings', body).then(function (res) {
				S = res;
				if (rerender) { render(); if (wiz.open) renderWiz(); }
				toast(t('saved'));
			}).catch(function (e) { toast(t('error', e.message), 'circle-x'); });
		}, 450);
	}

	/* ---------- shell ---------- */

	function shell() {
		app.innerHTML =
			'<header class="ph"><div class="brand"><img class="app-ic" src="' + esc(B.icon) + '" alt="" width="40" height="40">' +
			'<div><h1>' + esc(B.name) + '</h1><p id="psc-sub"></p></div></div>' +
			'<div class="ph-r"><button type="button" class="btn" data-a="preview">' + ic('eye', 'sm') + esc(t('preview')) + '</button>' +
			'<button type="button" class="btn" data-a="wizard">' + ic('sparkles', 'sm') + esc(t('wizard')) + '</button>' +
			'<button type="button" class="btn icon-btn" data-a="help" aria-label="' + esc(t('help')) + '" title="' + esc(t('help')) + '">' + ic('life-buoy', 'sm') + '</button>' +
			'<button type="button" class="btn icon-btn" data-a="settings" aria-label="' + esc(t('settings')) + '" title="' + esc(t('settings')) + '">' + ic('sliders-horizontal', 'sm') + '</button></div></header>' +
			'<nav class="seg" id="psc-tabs"></nav><div id="psc-main"></div>' +
			'<footer class="foot"><span class="by">' + esc(t('footBy')) + ' <a href="https://www.prostylemedia.de" target="_blank" rel="noopener"><img class="logo" src="' + esc(B.logo) + '" alt="Prostylemedia"></a></span>' +
			'<span><a href="#" data-a="help">' + esc(t('help')) + '</a><a href="' + esc(B.support) + '" target="_blank" rel="noopener">Support</a><span>' + esc(B.name + ' ' + B.version) + '</span></span></footer>' +
			'<div class="scrim" id="psc-scrim" data-a="close"></div>' +
			'<aside class="sheet" id="psc-sheet" role="dialog" aria-modal="true" aria-labelledby="psc-sheet-title"><div class="sheet-h" id="psc-sheet-h"></div><div class="sheet-b" id="psc-sheet-b"></div><div class="sheet-f" id="psc-sheet-f"></div></aside>' +
			'<div class="modal" id="psc-wiz" role="dialog" aria-modal="true" aria-labelledby="psc-wiz-title">' +
			'<div class="wiz-h"><span class="cat-ic brand-ic">' + ic('sparkles', 'sm') + '</span><div class="row-t"><strong id="psc-wiz-title">' + esc(t('wizard')) + '</strong><span id="psc-wiz-sub"></span></div>' +
			'<button type="button" class="btn icon-btn" data-a="close" aria-label="' + esc(t('close')) + '">' + ic('x', 'sm') + '</button></div>' +
			'<ol class="steps" id="psc-wiz-steps"></ol><div class="wiz-b" id="psc-wiz-b"></div><div class="wiz-f" id="psc-wiz-f"></div></div>' +
			'<div class="toast" id="psc-toast" role="status" aria-live="polite"></div>';
	}

	function render() {
		var sub = esc(t('subtitle', B.version)) + ' ' + (S.settings.live ? pill('ok', 'circle-check', t('live')) : pill('mute', 'ban', t('notLive')));
		var tabs = [['overview', 'tabOverview', 'shield-check'], ['services', 'tabServices', 'cookie'], ['texts', 'texts', 'languages']];
		var views = { overview: vOverview, services: vServices, texts: vTexts, advanced: vAdvanced };
		if (adv) tabs.push(['advanced', 'tabAdvanced', 'sliders-horizontal']);
		$('#psc-sub').innerHTML = sub;
		if (!find(tabs, function (x) { return x[0] === tab; })) tab = 'overview';
		$('#psc-tabs').innerHTML = tabs.map(function (x) {
			return '<button type="button" data-a="tab" data-k="' + x[0] + '" aria-pressed="' + (tab === x[0]) + '">' + ic(x[2], 'sm') + esc(t(x[1])) + '</button>';
		}).join('');
		var view = views[tab];
		$('#psc-main').innerHTML = safeCard() + view();
		if (tab === 'texts') mountPreview();
	}

	/** Emergency brake: the banner pauses on the site after repeated errors from its code. */
	function safeCard() {
		var s = S.support && S.support.safe;
		if (!s) return '';
		var act = '<a class="btn sm" href="' + esc(S.support.zip) + '">' + ic('download', 'sm') + esc(t('supZip')) + '</a>';
		return '<section class="card note-card bad safe-note"><span class="sev bad">' + ic('triangle-alert', 'sm') + '</span><div class="row-t"><strong>' + esc(t('safeTitle')) + '</strong><span>' + esc(t('safeText', fmtWhen(s.t))) + '</span></div>' +
			'<div class="btn-row">' + act +
			'<button type="button" class="btn sm" data-a="safe-off">' + esc(t('safeOff')) + '</button></div></section>';
	}

	/* ---------- overview ---------- */

	function hero() {
		var issues = S.issues, n = issues.length, cls, icon, title, text, btn = '';
		var recheck = '<button type="button" class="btn" data-a="scan"' + (busy.scan ? ' disabled' : '') + '>' + ic('refresh-cw', 'sm' + (busy.scan ? ' spin' : '')) + esc(t('recheck')) + '</button>';
		if (busy.scan) {
			cls = 'scan'; icon = 'scan-search'; title = t('heroScan'); text = t('heroScanText'); btn = recheck;
		} else if (!S.scan) {
			cls = 'scan'; icon = 'scan-search'; title = t('heroNew'); text = t('heroNewText');
			btn = '<button type="button" class="btn primary" data-a="scan">' + ic('scan-search', 'sm') + esc(t('checkNow')) + '</button>';
		} else if (!S.settings.live) {
			cls = 'warn'; icon = 'triangle-alert'; title = t('heroNotLive'); text = t('heroNotLiveText');
			btn = '<button type="button" class="btn primary" data-a="wizard">' + ic('sparkles', 'sm') + esc(t('startSetup')) + '</button>';
		} else if (n) {
			var bad = issues.some(function (i) { return i.sev === 'bad'; });
			cls = bad ? 'bad' : 'warn'; icon = 'triangle-alert'; title = n === 1 ? t('heroIssues1') : t('heroIssuesN', n); text = t('heroIssuesText'); btn = recheck;
		} else {
			cls = 'ok'; icon = 'shield-check'; title = t('heroOk'); text = t('heroOkText'); btn = recheck;
		}
		var meta = busy.scan
			? '<div class="progress indet"><i></i></div>'
			: (S.scan ? '<div class="meta"><span>' + ic('clock', 'sm') + esc(t('lastCheck', fmtDate(S.scan.at))) + '</span><span>' + ic('file-text', 'sm') + esc(t('pagesN', S.scan.pages)) + '</span><span>' + ic('cookie', 'sm') + esc(t('servicesN', S.services.length)) + '</span></div>' : '');
		return '<section class="card hero ' + cls + '"><div class="badge">' + ic(icon) + '</div><div class="hero-txt"><h2>' + esc(title) + '</h2><p>' + esc(text) + '</p>' + meta + '</div>' + btn + '</section>';
	}

	function issueRows(list) {
		var primaryUsed = false;
		return list.map(function (i) {
			var act = i.a.indexOf('help:') === 0 ? 'act_help' : 'act_' + i.a;
			var primary = !primaryUsed && i.sev === 'bad' && i.a === 'legal';
			if (primary) primaryUsed = true;
			var label = busy[i.id] ? ic('refresh-cw', 'sm spin') + esc(t('working')) : esc(t(act));
			return '<div class="row issue"><span class="sev ' + i.sev + '">' + ic(i.sev === 'bad' ? 'circle-x' : 'triangle-alert', 'sm') + '</span>' +
				'<div class="row-t"><strong>' + esc(i.t) + '</strong><span>' + esc(i.d) + '</span>' +
				'</div>' +
				'<button type="button" class="btn sm' + (primary ? ' primary' : '') + '" data-a="issue" data-k="' + esc(i.id) + '"' + (busy[i.id] ? ' disabled' : '') + '>' + label + '</button></div>';
		}).join('');
	}

	function vOverview() {
		var h = '';
		h += hero();
		var n = S.issues.length;
		if (n && S.scan) {
			var bad = S.issues.some(function (i) { return i.sev === 'bad'; });
			h += '<section class="card"><div class="card-h"><h2>' + esc(t('todo')) + '</h2>' + pill(bad ? 'bad' : 'warn', '', t('open', n)) + '</div><div class="card-b list">' + issueRows(S.issues) + '</div></section>';
		}
		// What is blocked and how many consents are kept.
		var tiles = '<div class="grid2">' +
			'<section class="card tile"><div class="lbl">' + ic('ban', 'sm') + esc(t('tileBlocked')) + '</div><div class="num">' + (S.scan ? S.scan.blocked : '–') + '</div><div class="cap">' + esc(S.scan ? t('tileBlockedCap', S.scan.checked) : t('heroNew')) + '</div></section>' +
			'<section class="card tile"><div class="lbl">' + ic('user-check', 'sm') + esc(t('tileRecords')) + '</div><div class="num">' + S.records.toLocaleString() + '</div><div class="cap">' + esc(t('tileRecordsCap')) + '</div>' +
				'<a class="btn sm" href="' + esc(B.exportUrl) + '">' + ic('download', 'sm') + esc(t('recCsv')) + '</a></section></div>';
		h += tiles;
		var cats = Object.keys(S.cats).map(function (k) {
			var c = S.cats[k], cnt = S.services.filter(function (s) { return s.cat === k; }).length;
			return '<div class="row ai-c">' + catIc(k) + '<div class="row-t"><strong>' + esc(c.name) + '</strong><span>' + esc(c.desc) + '</span></div>' + pill('mute', '', cnt === 1 ? t('service1') : t('serviceN', cnt)) + '</div>';
		}).join('');
		var evIcon = { scan: 'scan-search', svc_added: 'cookie', unknown_found: 'circle-help', version: 'history', classified: 'circle-check', allowed: 'circle-check', kept_blocked: 'ban', cookie_ess: 'cookie', live_on: 'rocket', live_off: 'ban', installed: 'sparkles', blocker_error: 'circle-x' };
		var evTone = { unknown_found: 'warn', live_off: 'warn', blocker_error: 'bad', classified: 'ok', allowed: 'ok', live_on: 'ok', cookie_ess: 'ok' };
		var events = S.events.map(function (e) {
			var vals = [];
			for (var k in e.p) if (Object.prototype.hasOwnProperty.call(e.p, k)) vals.push(e.p[k]);
			var tone = e.k === 'scan' ? (e.p.n ? 'warn' : 'ok') : (evTone[e.k] || 'info');
			return '<div class="row ai-c"><span class="sev ' + tone + '">' + ic(evIcon[e.k] || 'history', 'sm') + '</span><div class="row-t"><strong>' + esc(t.apply(null, ['ev_' + e.k].concat(vals))) + '</strong><span>' + esc(fmtDate(e.t)) + '</span></div></div>';
		}).join('');
		h += '<div class="grid2"><section class="card"><div class="card-h"><h2>' + esc(t('categories')) + '</h2><button type="button" class="btn plain sm" data-a="tab" data-k="services">' + esc(t('allServices')) + ic('chevron-right', 'sm') + '</button></div><div class="card-b list">' + cats + '</div></section>' +
			'<section class="card"><div class="card-h"><h2>' + esc(t('history')) + '</h2></div><div class="card-b list">' + events + '</div></section></div>';
		return h;
	}

	/* ---------- services ---------- */

	function svcRow(s) {
		var status = s.cat === 'ess' ? pill('mute', 'lock', t('alwaysActive')) : pill('mute', 'ban', t('afterConsent'));
		// Recognised in the last 14 days, e.g. after a library update.
		if (s.added && Date.now() / 1000 - s.added < 14 * 86400) status = pill('info', 'sparkles', t('newTag')) + ' ' + status;
		return '<button type="button" class="svc" data-a="svc" data-k="' + esc(s.id) + '"><span class="svc-t"><strong>' + esc(s.name) + '</strong><span>' + esc(s.provider) + '</span>' +
			'<span class="chips"><span class="chip">' + ic('globe', 'xs') + esc(s.landText) + '</span><span class="chip">' + ic('cookie', 'xs') + esc(s.cookies.length === 1 ? t('cookie1') : t('cookieN', s.cookies.length)) + '</span>' +
			(s.longest ? '<span class="chip">' + ic('clock', 'xs') + esc(t('upTo', s.longest)) + '</span>' : '') + '</span></span>' + status + ic('chevron-right', 'sm dim') + '</button>';
	}

	function vServices() {
		var h = '<div class="sec-h"><div><h2 class="h2">' + esc(t('servicesTitle')) + '</h2><p class="sub">' + esc(t('servicesSub')) + '</p></div>' +
			'<button type="button" class="btn" data-a="scan"' + (busy.scan ? ' disabled' : '') + '>' + ic('refresh-cw', 'sm' + (busy.scan ? ' spin' : '')) + esc(t('recheck')) + '</button></div>';
		var unknown = S.unknown.filter(function (u) { return u.status === 'new'; });
		if (unknown.length) {
			h += '<section class="card"><div class="group-h"><span class="cat-ic cat-unk">' + ic('circle-help', 'sm') + '</span><div class="row-t"><strong>' + esc(t('unknownTitle')) + '</strong><span>' + esc(t('unknownSub')) + '</span></div>' +
				pill('warn', '', String(unknown.length)) + '</div>' +
				unknown.map(function (u) {
					return '<div class="svc static"><span class="svc-t"><strong>' + esc(u.host) + '</strong><span class="chips">' + (u.types || []).map(function (x) { return '<span class="chip">' + esc(t('kind_' + x)) + '</span>'; }).join('') + '</span></span>' + classifyBtn(u.host) + '</div>';
				}).join('') + '</section>';
		}
		Object.keys(S.cats).forEach(function (k) {
			var c = S.cats[k], list = S.services.filter(function (s) { return s.cat === k; });
			h += '<section class="card"><div class="group-h">' + catIc(k) + '<div class="row-t"><strong>' + esc(c.name) + '</strong><span>' + esc(c.desc) + '</span></div>' + pill('mute', '', String(list.length)) + '</div>' + list.map(svcRow).join('') + '</section>';
		});
		var allowed = S.settings.allow_hosts || [];
		if (allowed.length) {
			h += '<section class="card"><div class="group-h"><span class="cat-ic cat-ess">' + ic('circle-check', 'sm') + '</span><div class="row-t"><strong>' + esc(t('allowedTitle')) + '</strong><span>' + esc(t('allowedSub')) + '</span></div></div>' +
				allowed.map(function (host) { return '<div class="svc static"><span class="svc-t"><strong>' + esc(host) + '</strong></span><button type="button" class="btn sm" data-a="unallow" data-k="' + esc(host) + '">' + esc(t('remove')) + '</button></div>'; }).join('') + '</section>';
		}
		var blocked = S.unknown.filter(function (u) { return u.status === 'blocked'; });
		if (blocked.length) {
			h += '<section class="card"><div class="group-h"><span class="cat-ic cat-ess">' + ic('ban', 'sm') + '</span><div class="row-t"><strong>' + esc(t('blockedTitle')) + '</strong></div></div>' +
				blocked.map(function (u) { return '<div class="svc static"><span class="svc-t"><strong>' + esc(u.host) + '</strong></span>' + classifyBtn(u.host) + '</div>'; }).join('') + '</section>';
		}
		return h;
	}

	/* ---------- thank-you after the setup ---------- */

	/** Right after the setup: a thank-you. */
	function openThanks() {
		openSheet(sheetHead('<img class="cat-ic" src="' + esc(B.badge) + '" alt="" width="34" height="34">', t('thanksTitle'), B.name),
			'<div id="psc-thanks"><p class="sub">' + esc(t('thanksText')) + '</p>' +
			'<div class="card flat thanks-step"><h3 class="h3">' + esc(t('thanksReviewT')) + '</h3><p>' + esc(t('thanksReviewText')) + '</p><a class="btn sm" href="' + esc(B.reviewUrl) + '" target="_blank" rel="noopener">' + ic('sparkles', 'sm') + esc(t('thanksReview')) + '</a></div>' +
			'</div>',
			'<button type="button" class="btn" data-a="close">' + esc(t('thanksDone')) + '</button>');
	}

	/** Decide about an unknown server: classify it as a service that needs consent, allow it or keep it blocked. */
	function classifyBtn(host) {
		return '<button type="button" class="btn sm" data-a="classify" data-k="' + esc(host) + '">' + esc(t('act_classify')) + '</button>';
	}

	/* ---------- sheets ---------- */

	function openSheet(head, body, foot) {
		document.getElementById('psc-sheet-h').innerHTML = head;
		document.getElementById('psc-sheet-b').innerHTML = body;
		document.getElementById('psc-sheet-f').innerHTML = foot;
		document.getElementById('psc-sheet').classList.add('on');
		document.getElementById('psc-scrim').classList.add('on');
		setTimeout(function () { var x = document.querySelector('#psc-sheet [data-a="close"]'); if (x) x.focus(); }, 60);
	}
	function closeAll() {
		document.getElementById('psc-sheet').classList.remove('on');
		document.getElementById('psc-wiz').classList.remove('on');
		document.getElementById('psc-scrim').classList.remove('on');
		wiz.open = false;
	}
	function closeBtn() { return '<button type="button" class="btn icon-btn" data-a="close" aria-label="' + esc(t('close')) + '">' + ic('x', 'sm') + '</button>'; }
	function sheetHead(iconHtml, title, sub) { return iconHtml + '<div class="row-t"><strong id="psc-sheet-title">' + esc(title) + '</strong>' + (sub ? '<span>' + esc(sub) + '</span>' : '') + '</div>' + closeBtn(); }

	function openService(id) {
		var s = find(S.services, function (x) { return x.id === id; });
		if (!s) return;
		var c = S.cats[s.cat];
		var transfer = s.land === 'eu' ? t('transferEu') : (s.land === 'us_dpf' ? t('transferUsDpf') : t('transferOther'));
		var cookies = s.cookies.length
			? '<div class="tbl-wrap"><table><thead><tr><th>' + esc(t('cName')) + '</th><th>' + esc(t('cPurpose')) + '</th><th>' + esc(t('cDuration')) + '</th></tr></thead><tbody>' +
				s.cookies.map(function (x) { return '<tr><td><code>' + esc(x[0]) + '</code></td><td>' + esc(x[1]) + '</td><td>' + esc(x[2]) + '</td></tr>'; }).join('') + '</tbody></table></div>'
			: '<p class="hint">' + esc(t('noCookies')) + '</p>';
		var fixed = s.id === 'psc' || s.id === 'wordpress';
		var catChoice = fixed ? '' : '<div><h3 class="h3">' + esc(t('changeCat')) + '</h3><div class="seg">' +
			Object.keys(S.cats).map(function (k) {
				return '<button type="button" data-a="svc-cat" data-k="' + esc(s.id) + '" data-v="' + k + '" aria-pressed="' + (s.cat === k) + '">' + esc(S.cats[k].name) + '</button>';
			}).join('') + '</div></div>';
		openSheet(sheetHead(catIc(s.cat), s.name, c.name),
			'<dl class="dl"><div><dt>' + ic('file-text', 'xs') + esc(t('purpose')) + '</dt><dd>' + esc(s.purpose || '–') + '</dd></div>' +
			'<div><dt>' + ic('building-2', 'xs') + esc(t('provider')) + '</dt><dd>' + esc(s.provider) + '</dd></div>' +
			'<div><dt>' + ic('globe', 'xs') + esc(t('transfer')) + '</dt><dd>' + esc(transfer) + '</dd></div>' +
			'<div><dt>' + ic('scale', 'xs') + esc(t('legalBasis')) + '</dt><dd>' + esc(s.cat === 'ess' ? t('basisEss') : t('basisConsent')) + '</dd></div></dl>' +
			'<div><h3 class="h3">' + esc(t('cookies')) + '</h3><div class="card flat">' + cookies + '</div></div>' + catChoice +
			(s.custom ? '' : '<p class="note">' + ic('refresh-cw', 'sm') + '<span>' + esc(t('libNote')) + '</span></p>'),
			(s.custom ? '<button type="button" class="btn" data-a="svc-remove" data-k="' + esc(s.id) + '">' + esc(t('removeService')) + '</button>' : '') + '<button type="button" class="btn" data-a="close">' + esc(t('close')) + '</button>');
	}

	function openClassify(host) {
		var cats = ['stat', 'mkt', 'med'].map(function (k) {
			return '<label class="radio"><input type="radio" name="psc-cat" value="' + k + '"' + (k === 'med' ? ' checked' : '') + '>' + catIc(k) + '<span class="row-t"><strong>' + esc(S.cats[k].name) + '</strong><span>' + esc(S.cats[k].desc) + '</span></span></label>';
		}).join('');
		var lands = [['eu', 'landEu'], ['us_dpf', 'landUsDpf'], ['us', 'landUs'], ['other', 'landOther']].map(function (x) {
			return '<option value="' + x[0] + '">' + esc(t(x[1])) + '</option>';
		}).join('');
		var modes = [['service', 'modeService', 'modeServiceText'], ['allow', 'modeAllow', 'modeAllowText'], ['block', 'modeBlock', 'modeBlockText']].map(function (m, i) {
			return '<label class="radio"><input type="radio" name="psc-mode" value="' + m[0] + '"' + (i === 0 ? ' checked' : '') + '><span class="row-t"><strong>' + esc(t(m[1])) + '</strong><span>' + esc(t(m[2])) + '</span></span></label>';
		}).join('');
		openSheet(sheetHead('<span class="cat-ic cat-unk">' + ic('circle-help', 'sm') + '</span>', t('classifyTitle'), host),
			'<p class="sub">' + esc(t('classifyIntro')) + '</p><fieldset class="radios"><legend class="sr">' + esc(t('classifyTitle')) + '</legend>' + modes + '</fieldset>' +
			'<div id="psc-svc-fields" class="fields"><label class="fld-l">' + esc(t('fName')) + '<input type="text" id="psc-f-name" placeholder="' + esc(host) + '"></label>' +
			'<label class="fld-l">' + esc(t('fProvider')) + '<input type="text" id="psc-f-provider"></label>' +
			'<label class="fld-l">' + esc(t('fPurpose')) + '<input type="text" id="psc-f-purpose"></label>' +
			'<label class="fld-l">' + esc(t('fLand')) + '<select id="psc-f-land">' + lands + '</select></label>' +
			'<fieldset class="radios"><legend class="h3">' + esc(t('category')) + '</legend>' + cats + '</fieldset></div>' +
			'<p class="note">' + ic('ban', 'sm') + '<span>' + esc(t('unknownSub')) + '</span>' + '</p>',
			'<button type="button" class="btn" data-a="close">' + esc(t('later')) + '</button><button type="button" class="btn primary" data-a="classify-save" data-k="' + esc(host) + '">' + esc(t('apply')) + '</button>');
	}

	/* ---------- dates and legal pages ---------- */

	/** "5 Nov, 14:02" */
	function fmtWhen(ts) { return ts ? new Date(ts * 1000).toLocaleString(LOCALE, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) : '–'; }

	function openLegal() {
		var opts = function (sel) {
			return '<option value="0">' + esc(t('choosePage')) + '</option>' + S.pages.map(function (p) {
				return '<option value="' + p.id + '"' + (p.id === sel ? ' selected' : '') + '>' + esc(p.title) + '</option>';
			}).join('');
		};
		openSheet(sheetHead('<span class="cat-ic cat-ess">' + ic('scale', 'sm') + '</span>', t('legalTitle'), ''),
			'<label class="fld-l">' + esc(t('imprint')) + '<select id="psc-legal-imprint">' + opts(S.settings.legal.imprint) + '</select></label>' +
			'<label class="fld-l">' + esc(t('privacyPolicy')) + '<select id="psc-legal-privacy">' + opts(S.settings.legal.privacy) + '</select></label>' +
			'<p class="note">' + ic('file-text', 'sm') + '<span>' + esc(t('legalNote')) + '</span></p>' +
			'<p class="hint">' + esc(t('cookieListHint', '[pscb_cookies]')) + '</p>',
			'<button type="button" class="btn" data-a="close">' + esc(t('cancel')) + '</button><button type="button" class="btn primary" data-a="legal-save">' + esc(t('save')) + '</button>');
	}

	function openCookie(name) {
		openSheet(sheetHead('<span class="cat-ic cat-ess">' + ic('cookie', 'sm') + '</span>', t('cookieTitle'), name),
			'<p>' + esc(t('cookieText')) + '</p>',
			'<button type="button" class="btn" data-a="close">' + esc(t('cancel')) + '</button><button type="button" class="btn primary" data-a="cookie-save" data-k="' + esc(name) + '">' + esc(t('act_cookie')) + '</button>');
	}

	/** Logo and name of the cookie banner in the banner, only when the owner wants it. */
	function brandRow() {
		return '<div class="set brand-row"><span class="sev ' + (S.settings.brand ? 'ok' : 'info') + '"><img src="' + esc(B.badge) + '" alt="" width="18" height="18"></span><div class="row-t"><strong>' + esc(t('brandSwitch')) + '</strong><span>' + esc(t('brandSwitchSub')) + '</span></div>' + sw(!!S.settings.brand, 'opt', 'brand', t('brandSwitch')) + '</div>';
	}

	function openSettings() {
		// Logo and name of the cookie banner in the banner: the owner's choice.
		var brand = brandRow();
		openSheet(sheetHead('<span class="cat-ic cat-ess">' + ic('sliders-horizontal', 'sm') + '</span>', t('settingsTitle'), B.name),
			'<div class="list" id="psc-settings-list">' +
			'<div class="set"><span class="sev ' + (S.settings.live ? 'ok' : 'warn') + '">' + ic('rocket', 'sm') + '</span><div class="row-t"><strong>' + esc(t('liveSwitch')) + '</strong><span>' + esc(S.settings.live ? t('liveOn') : t('liveOff')) + '</span></div>' + sw(S.settings.live, 'live-toggle', '', t('liveSwitch')) + '</div>' +
			brand +
			'<div class="set"><span class="sev info">' + ic('refresh-cw', 'sm') + '</span><div class="row-t"><strong>' + esc(t('purgeTitle')) + '</strong><span>' + esc(t('purgeSub')) + '</span></div><button type="button" class="btn sm" data-a="purge"' + (busy.purge ? ' disabled' : '') + '>' + esc(t('purgeBtn')) + '</button></div>' +
			'<div class="set"><span class="sev info">' + ic('scale', 'sm') + '</span><div class="row-t"><strong>' + esc(t('legalTitle')) + '</strong><span>' + esc([S.legal.imprint, S.legal.privacy].filter(Boolean).join(' · ') || '–') + '</span></div><button type="button" class="btn sm" data-a="legal">' + esc(t('act_legal')) + '</button></div>' +
			'<div class="set"><span class="sev info">' + ic('sliders-horizontal', 'sm') + '</span><div class="row-t"><strong>' + esc(t('showAdvanced')) + '</strong><span>' + esc(t('showAdvancedSub')) + '</span></div>' + sw(adv, 'adv-toggle', '', t('showAdvanced')) + '</div>' +
			'</div>',
			'<button type="button" class="btn" data-a="close">' + esc(t('done')) + '</button>');
	}

	function sysText() {
		return Object.keys(S.system).map(function (k) { return k + ': ' + S.system[k]; }).join('\n');
	}

	/** Support package as a ZIP file, and the log to look into. */
	function supportBlock() {
		var L = S.support;
		var lines = L.lines.length ? L.lines.map(function (e) { return fmtWhen(e.t) + '  ' + e.lvl.toUpperCase() + '  ' + e.src + '  ' + e.msg; }).join('\n') : t('supLogEmpty');
		return '<div class="sup" id="psc-support"><h3 class="h3">' + esc(t('supTitle')) + '</h3><p class="sub">' + esc(t('supText')) + '</p>' +
			'<div class="btn-row"><a class="btn sm" href="' + esc(L.zip) + '">' + ic('download', 'sm') + esc(t('supZip')) + '</a>' +
			'<a class="btn sm" href="https://wordpress.org/support/plugin/prostyle-cookie-banner/" target="_blank" rel="noopener">' + ic('life-buoy', 'sm') + esc(t('supForum')) + '</a>' +
			'</div>' +
			'<details class="help sup-log"><summary>' + esc(t('supLog', L.count)) + (L.errors ? ' · ' + esc(t('supLogErr', L.errors)) : '') + '</summary><div class="help-b"><pre class="sys">' + esc(lines) + '</pre><p class="hint">' + esc(t('supLogHint')) + '</p></div></details></div>';
	}
	function scrollSupport() { setTimeout(function () { var x = document.getElementById('psc-support'); if (x) x.scrollIntoView({ block: 'start' }); }, 60); }

	function openHelp(topic) {
		// "How it works" first, then the other topics.
		var keys = Object.keys(HELP).sort(function (a, b) { return (b === 'start') - (a === 'start'); });
		var items = keys.map(function (k) {
			var h = HELP[k];
			return '<details class="help"' + (k === (topic || 'start') ? ' open' : '') + '><summary>' + esc(h[0]) + '</summary><div class="help-b">' + h[1] + '</div></details>';
		}).join('');
		openSheet(sheetHead('<span class="cat-ic brand-ic">' + ic('life-buoy', 'sm') + '</span>', t('helpTitle'), B.name + ' ' + B.version),
			items + '<div><h3 class="h3">' + esc(t('supportTitle')) + '</h3><p class="sub">' + esc(t('supportText')) + '</p><pre class="sys" id="psc-sys">' + esc(sysText()) + '</pre>' +
			'<div class="btn-row"><button type="button" class="btn sm" data-a="copy-sys">' + ic('copy', 'sm') + esc(t('copy')) + '</button><a class="btn sm" href="' + esc(B.support) + '" target="_blank" rel="noopener">' + esc(t('supportLink')) + '</a></div></div>' +
			supportBlock(),
			'<button type="button" class="btn" data-a="close">' + esc(t('close')) + '</button>');
		// A topic asked for from a "?" button is in view right away, not somewhere further down.
		var open = topic ? document.querySelector('#psc-sheet details.help[open]') : null;
		if (open && open.scrollIntoView) open.scrollIntoView({ block: 'start' });
	}

	/* ---------- banner language ---------- */

	function langName(l) { return t('langName_' + l); }
	var NATIVE = { de: 'Deutsch', en: 'English', fr: 'Français', es: 'Español' };
	function bannerLang() { return S.settings.banner_lang || 'auto'; }
	function langSeg() {
		var cur = bannerLang();
		return '<div class="seg lang-seg" role="group" aria-label="' + esc(t('bannerLang')) + '">' + ['auto', 'de', 'en', 'fr', 'es'].map(function (v) {
			// Short labels keep the choice on one line; the full name is the tooltip and the accessible name.
			var full = v === 'auto' ? t('blAutoShort') : NATIVE[v];
			return '<button type="button" data-a="banner-lang" data-k="' + v + '" aria-pressed="' + (cur === v) + '" aria-label="' + esc(full) + '" title="' + esc(full) + '">' + (v === 'auto' ? 'Auto' : v.toUpperCase()) + '</button>';
		}).join('') + '</div>';
	}
	/** A cache in front of the site (Cloudflare, host) keeps old pages until it is emptied. */
	function cacheNote() {
		var c = S.scan && S.scan.cache ? S.scan.cache : [];
		return c.length ? '<p class="note">' + ic('triangle-alert', 'sm') + '<span>' + esc(t('cacheNote', c.join(', '))) + '</span></p>' : '';
	}
	function blHint() {
		var v = S.settings.banner_lang || 'auto';
		if (S.multilingual && (v === 'auto' || v === 'site')) return t('blHintMulti');
		return v === 'auto' ? t('blHintAuto') : v === 'site' ? t('blHintSite') : t('blHintFixed', langName(v));
	}

	/** Banner texts and language. */
	function textField(lang, key, labelKey, area) {
		var val = S.settings.texts[lang][key] || '', ph = S.defaults[lang][key];
		return '<label class="fld-l">' + esc(t(labelKey)) + (area
			? '<textarea rows="4" data-text="' + lang + '.' + key + '" placeholder="' + esc(ph) + '">' + esc(val) + '</textarea>'
			: '<input type="text" data-text="' + lang + '.' + key + '" value="' + esc(val) + '" placeholder="' + esc(ph) + '">') + '</label>';
	}
	function vTexts() {
		var dev = (function () { try { return localStorage.getItem('pscb_dev') || 'desktop'; } catch (e) { return 'desktop'; } })();
		return '<div class="sec-h"><div><h2 class="h2">' + esc(t('texts')) + '</h2><p class="sub">' + esc(t('textsSub')) + '</p></div></div>' +
			'<div class="look"><section class="card pad">' +
			'<div class="fld lang-fld"><h3 class="h3">' + ic('globe', 'sm') + esc(t('bannerLang')) + '</h3>' + langSeg() + '<p class="hint" id="psc-bl-hint">' + esc(blHint()) + '</p>' + cacheNote() + '</div>' +
			'<div class="fld"><h3 class="h3">' + esc(t('textsFor')) + '</h3>' +
			'<div class="seg" role="group" aria-label="' + esc(t('texts')) + '">' + ['de', 'en', 'fr', 'es'].map(function (l) {
				return '<button type="button" data-a="text-lang" data-k="' + l + '" aria-pressed="' + (textLang === l) + '">' + l.toUpperCase() + '</button>';
			}).join('') + '</div>' +
			textField(textLang, 'title', 'textTitle') + textField(textLang, 'body', 'textBody', true) +
			'<div class="set"><div class="row-t"><strong>' + esc(t('youth')) + '</strong><span>' + esc(S.banner[textLang].youth) + '</span></div>' + sw(S.settings.youth_note, 'opt', 'youth_note', t('youth')) + '</div>' +
			'<p class="hint">' + esc(t('usAuto')) + '</p></div>' +
			'<p class="note">' + ic('lock', 'sm') + '<span>' + esc(t('equalNote')) + '</span></p></section>' +
			'<section class="card pv-card"><div class="card-h"><h2>' + esc(t('preview')) + '</h2><div class="seg">' +
			'<button type="button" data-a="device" data-k="desktop" aria-pressed="' + (dev === 'desktop') + '">' + ic('monitor', 'sm') + esc(t('desktop')) + '</button>' +
			'<button type="button" data-a="device" data-k="mobile" aria-pressed="' + (dev === 'mobile') + '">' + ic('smartphone', 'sm') + esc(t('mobile')) + '</button></div></div>' +
			'<div class="card-b"><div id="psc-pv" class="pv ' + dev + '"></div></div></section></div>';
	}

	function previewBanner() {
		var lk = S.settings.look, T = S.banner[textLang];
		var own = S.settings.texts[textLang] || {};
		var title = own.title || T.title, body = own.body || (T.body + ' ' + T.revokeFab);
		var consent = S.services.filter(function (s) { return s.cat !== 'ess'; });
		if (consent.some(function (s) { return s.land === 'us' || s.land === 'us_dpf'; })) body += ' ' + T.us;
		if (consent.some(function (s) { return s.land === 'us' || s.land === 'other'; })) body += ' ' + T.risk;
		// The logo and the credit line show only when the site owner turned on the credit.
		var logoUrl = S.settings.brand ? B.badge : '', powered = !!S.settings.brand;
		var n = lk.radius, r = n + 'px';
		var links = [];
		if (S.legal.imprint) links.push('<a href="#">' + esc(T.imprint) + '</a>');
		if (S.legal.privacy) links.push('<a href="#">' + esc(T.privacy) + '</a>');
		return '<div id="psc-root" style="--psc-c:' + lk.color + ';--psc-ink:' + inkFor(lk.color) + ';--psc-r:' + r + '">' +
			'<div class="psc-bn psc-box"><div class="psc-txt">' + (logoUrl ? '<img class="psc-logo" src="' + esc(logoUrl) + '" alt="" style="height:' + lk.logo_height + 'px">' : '') +
			'<h2 class="psc-h">' + esc(title) + '</h2><p class="psc-p">' + esc(body) + '</p>' + (S.settings.youth_note ? '<p class="psc-p psc-small">' + esc(T.youth) + '</p>' : '') + '</div>' +
			'<div class="psc-act"><div class="psc-btns"><button type="button" class="psc-b psc-reject" tabindex="-1">' + esc(T.reject) + '</button><button type="button" class="psc-b" tabindex="-1">' + esc(T.accept) + '</button></div>' +
			'<button type="button" class="psc-link" tabindex="-1">' + esc(T.settings) + '</button><div class="psc-foot"><span>' + links.join(' · ') + '</span>' +
			(powered ? '<span class="psc-pw">' + esc(T.powered) + '</span>' : '') + '</div></div></div></div>';
	}

	function mountPreview() {
		var pv = document.getElementById('psc-pv');
		if (!pv) return;
		pv.innerHTML = '<div class="mk" aria-hidden="true"><div class="mk-nav"><b>' + esc(S.site) + '</b><span></span><span></span><span></span></div><div class="mk-hero"><i style="width:30%"></i><i class="big" style="width:72%"></i><i class="big" style="width:50%"></i><i style="width:62%"></i></div><div class="mk-img"></div></div>' + previewBanner();
		fitPreview(pv);
		// A logo still loading makes the banner taller afterwards.
		Array.prototype.forEach.call(pv.querySelectorAll('img'), function (im) { if (!im.complete) im.addEventListener('load', function () { fitPreview(pv); }, { once: true }); });
	}

	/**
	 * The desktop preview grows with the banner, so it is seen whole, links and credit line
	 * included, without scrolling inside the preview. The phone keeps its fixed shape.
	 */
	function fitPreview(pv) {
		pv.style.minHeight = '';
		if (/mobile/.test(pv.className)) return;
		var bn = pv.querySelector('.psc-bn');
		if (!bn) return;
		bn.style.maxHeight = 'none';
		var need = bn.scrollHeight + 28;
		bn.style.maxHeight = '';
		if (need > pv.clientHeight) pv.style.minHeight = need + 'px';
	}

	function vAdvanced() {
		var s = S.settings;
		var opt = function (k) { return '<div class="set"><div class="row-t"><strong>' + esc(t('o_' + k)) + '</strong><span>' + esc(t('o_' + k + '_d')) + '</span></div>' + sw(s[k], 'opt', k, t('o_' + k)) + '</div>'; };
		return '<div class="sec-h"><div><h2 class="h2">' + esc(t('advTitle')) + '</h2><p class="sub">' + esc(t('advSub')) + '</p></div></div>' +
			'<p class="note">' + ic('shield-check', 'sm') + '<span>' + esc(t('blockAlways')) + '.</span></p>' +
			'<section class="card pad">' +
			opt('consent_mode') +
			opt('disable_emoji') + opt('store_ip') +
			'</section>' +
			'<section class="card pad fields">' +
			'<label class="fld-l">' + esc(t('retention')) + '<input type="number" min="1" max="10" data-opt="retention_years" value="' + s.retention_years + '"></label>' +
			'<label class="fld-l">' + esc(t('months')) + '<input type="number" min="1" max="13" data-opt="consent_months" value="' + s.consent_months + '"></label></section>' +
			'<section class="card pad reask"><h3 class="h3">' + ic('history', 'sm') + esc(t('reask')) + '</h3><p>' + esc(t('reaskText')) + '</p>' +
			'<p class="note">' + ic('circle-check', 'sm') + '<span>' + esc(t('reaskAuto')) + ' <a href="#" data-a="help" data-k="reask">' + esc(t('reaskHelp')) + '</a></span></p>' +
			'<div class="set"><div class="row-t"><span>' + esc(t('reaskCur', S.version, S.version + 1)) + '</span></div>' +
			'<button type="button" class="btn sm' + (reaskArmed ? ' danger' : '') + '" data-a="reask"' + (s.live ? '' : ' disabled') + '>' + esc(t(reaskArmed ? 'reaskConfirm' : 'reaskBtn')) + '</button></div></section>' +
			'<section class="card pad"><h3 class="h3">' + esc(t('system')) + '</h3><pre class="sys">' + esc(sysText()) + '</pre><button type="button" class="btn sm" data-a="copy-sys">' + ic('copy', 'sm') + esc(t('copy')) + '</button></section>';
	}

	/* ---------- setup assistant ---------- */

	var STEPS = ['w_scan', 'w_services', 'w_look', 'w_legal', 'w_live'];

	function renderWiz() {
		var st = wiz.step, b = '', unknown = S.unknown.filter(function (u) { return u.status === 'new'; }).length;
		document.getElementById('psc-wiz-sub').textContent = t('stepOf', st + 1);
		document.getElementById('psc-wiz-steps').innerHTML = STEPS.map(function (k, n) {
			return '<li class="' + (n < st ? 'done' : n === st ? 'cur' : '') + '"><div class="bar"></div><span>' + esc(t(k)) + '</span></li>';
		}).join('');
		if (st === 0) {
			b = '<h2>' + esc(t('w1Title')) + '</h2><p>' + esc(t('w1Text')) + '</p>' +
				(busy.scan ? '<div class="progress indet"><i></i></div>' : '') +
				(S.scan && !busy.scan ? '<p class="note">' + ic('scan-search', 'sm') + '<span><strong>' + esc(t('w1Result', S.scan.pages, S.services.length)) + '</strong> ' + (unknown ? esc(t('w1Unknown', unknown)) : '') + '</span></p>' : '');
		} else if (st === 1) {
			b = '<h2>' + esc(t('w2Title')) + '</h2><p>' + esc(t('w2Text')) + '</p><div class="list">' +
				S.services.map(function (s) { return '<div class="chk">' + catIc(s.cat, true) + '<div class="row-t"><strong>' + esc(s.name) + '</strong><span>' + esc(s.provider) + '</span></div>' + pill('mute', '', S.cats[s.cat].name) + '</div>'; }).join('') +
				S.unknown.filter(function (u) { return u.status === 'new'; }).map(function (u) { return '<div class="chk"><span class="cat-ic cat-unk sm">' + ic('circle-help', 'xs') + '</span><div class="row-t"><strong>' + esc(u.host) + '</strong></div>' + pill('warn', '', t('laterClassify')) + '</div>'; }).join('') + '</div>';
		} else if (st === 2) {
			// One design, bottom left; the owner decides about logo and name in the banner.
			b = '<h2>' + esc(t('w3LookTitle')) + '</h2><p>' + esc(t('w3Look')) + '</p>' + brandRow() + '<p class="hint">' + esc(t('brandWhy')) + '</p>';
		} else if (st === 3) {
			var opts = function (sel) {
				return '<option value="0">' + esc(t('choosePage')) + '</option>' + S.pages.map(function (p) { return '<option value="' + p.id + '"' + (p.id === sel ? ' selected' : '') + '>' + esc(p.title) + '</option>'; }).join('');
			};
			b = '<h2>' + esc(t('w4Title')) + '</h2><p>' + esc(t('w4Text')) + '</p>' +
				'<label class="fld-l">' + esc(t('imprint')) + '<select data-legal="imprint">' + opts(S.settings.legal.imprint) + '</select></label>' +
				'<label class="fld-l">' + esc(t('privacyPolicy')) + '<select data-legal="privacy">' + opts(S.settings.legal.privacy) + '</select></label>' +
				'<p class="note">' + ic('file-text', 'sm') + '<span>' + esc(t('cookieListHint', '[pscb_cookies]')) + '</span></p>';
		} else {
			var legalOk = S.settings.legal.imprint && S.settings.legal.privacy;
			b = '<h2>' + esc(t('w5Title')) + '</h2><p>' + esc(t('w5Text')) + '</p><div class="list">' +
				'<div class="chk">' + ic('circle-check', 'sm c-ok') + '<div class="row-t">' + esc(t('w5Svc', S.services.length)) + '</div></div>' +
				'<div class="chk">' + ic('circle-check', 'sm c-ok') + '<div class="row-t">' + esc(t('w5Equal')) + '</div></div>' +
				'<div class="chk">' + ic(legalOk ? 'circle-check' : 'triangle-alert', 'sm ' + (legalOk ? 'c-ok' : 'c-warn')) + '<div class="row-t">' + esc(t(legalOk ? 'w5Legal' : 'w5LegalMissing')) + '</div></div>' +
				(unknown ? '<div class="chk">' + ic('triangle-alert', 'sm c-warn') + '<div class="row-t">' + esc(t('w5Unknown', unknown)) + '</div></div>' : '') +
				'<div class="chk">' + ic('shield-check', 'sm c-ok') + '<div class="row-t">' + esc(t('w5Guard')) + '</div></div></div>';
		}
		document.getElementById('psc-wiz-b').innerHTML = b;
		var canNext = st !== 0 || (S.scan && !busy.scan);
		var right = st === 0 && !S.scan && !busy.scan
			? '<button type="button" class="btn primary" data-a="wiz-scan">' + ic('scan-search', 'sm') + esc(t('w1Start')) + '</button>'
			: st < 4
				? '<button type="button" class="btn primary" data-a="wiz-next"' + (canNext ? '' : ' disabled') + '>' + esc(t('next')) + '</button>'
				: '<button type="button" class="btn primary" data-a="wiz-live"' + (busy.live ? ' disabled' : '') + '>' + ic('rocket', 'sm') + esc(t('goLive')) + '</button>';
		document.getElementById('psc-wiz-f').innerHTML = '<span>' + (st > 0 ? '<button type="button" class="btn" data-a="wiz-back">' + esc(t('back')) + '</button>' : '') + '</span>' + right;
	}

	function openWizard() {
		wiz.open = true;
		wiz.step = 0;
		document.getElementById('psc-wiz').classList.add('on');
		document.getElementById('psc-scrim').classList.add('on');
		renderWiz();
	}

	function runScan() {
		if (busy.scan) return Promise.resolve();
		busy.scan = true;
		render();
		if (wiz.open) renderWiz();
		return api('scan', {}).then(function (res) {
			S = res;
			busy.scan = false;
			render();
			if (wiz.open) renderWiz();
			toast(S.issues.length ? t('heroIssuesN', S.issues.length) : t('heroOk'), S.issues.length ? 'triangle-alert' : 'circle-check');
		}).catch(function (e) {
			busy.scan = false;
			render();
			if (wiz.open) renderWiz();
			toast(t('error', e.message), 'circle-x');
		});
	}

	/* ---------- events ---------- */

	function onClick(e) {
		var el = e.target.closest('[data-a]');
		if (!el || el.disabled) return;
		var a = el.getAttribute('data-a'), k = el.getAttribute('data-k'), v = el.getAttribute('data-v');
		if (el.tagName === 'A' && el.getAttribute('href') === '#') e.preventDefault();
		switch (a) {
			case 'tab':
				tab = k;
				reaskArmed = false;
				try { history.replaceState(null, '', '#' + k); } catch (x) { /* ignore */ }
				render();
				break;
			case 'banner-lang':
				if (NATIVE[k]) textLang = k;
				S.settings.banner_lang = k;
				render();
				if (wiz.open) renderWiz();
				call('settings', { banner_lang: k }).then(function () { toast(NATIVE[k] ? t('blSaved', langName(k)) : t('saved')); });
				break;
			case 'text-lang':
				textLang = k;
				render();
				break;
			case 'device':
				try { localStorage.setItem('pscb_dev', k); } catch (x) { /* ignore */ }
				render();
				break;
			case 'preview': {
				window.open(S.preview, '_blank', 'noopener');
				break;
			}
			case 'scan': runScan(); break;
			case 'wizard': openWizard(); break;
			case 'help': openHelp(k); break;
			case 'settings': openSettings(); break;
			case 'purge':
				busy.purge = true;
				openSettings();
				api('purge', {}).then(function (res) {
					busy.purge = false;
					S = res;
					render();
					openSettings();
					toast(res.purged.length ? t('purgeDone', res.purged.join(', ')) : t('purgeNone'), 'circle-check');
				}).catch(function (e) { busy.purge = false; openSettings(); toast(t('error', e.message), 'circle-x'); });
				break;
			case 'safe-off': call('safe-off', {}).then(function () { toast(t('safeOffDone')); }); break;
			case 'close': closeAll(); break;
			case 'issue': {
				var i = find(S.issues, function (x) { return x.id === k; });
				if (!i) break;
				if (i.a === 'legal') openLegal();
				else if (i.a.indexOf('help:') === 0) openHelp(i.a.slice(5));
				else if (i.a === 'cookie') openCookie(i.p.name);
				else if (i.a === 'classify') openClassify(i.p.host);
				break;
			}
			case 'svc': openService(k); break;
			case 'svc-cat':
				call('service', { id: k, cat: v }).then(function () { openService(k); });
				break;
			case 'svc-remove':
				call('service', { id: k, remove: true }).then(closeAll);
				break;
			case 'classify': openClassify(k); break;
			case 'classify-save': {
				var mode = (document.querySelector('input[name="psc-mode"]:checked') || {}).value || 'service';
				var body = { host: k, mode: mode };
				if (mode === 'service') {
					body.cat = (document.querySelector('input[name="psc-cat"]:checked') || {}).value || 'med';
					body.name = document.getElementById('psc-f-name').value.trim();
					body.provider = document.getElementById('psc-f-provider').value.trim();
					body.purpose = document.getElementById('psc-f-purpose').value.trim();
					body.land = document.getElementById('psc-f-land').value;
				}
				call('classify', body).then(function () {
					closeAll();
					toast(t(mode === 'service' ? 'ev_classified' : mode === 'allow' ? 'ev_allowed' : 'ev_kept_blocked', k));
				});
				break;
			}
			case 'unallow': call('host', { host: k, mode: 'unallow' }); break;
			case 'cookie-save': call('cookie', { name: k }).then(function () { closeAll(); toast(t('ev_cookie_ess', k)); }); break;
			case 'legal': openLegal(); break;
			case 'legal-save':
				call('settings', { legal: { imprint: +document.getElementById('psc-legal-imprint').value, privacy: +document.getElementById('psc-legal-privacy').value } }).then(function () { closeAll(); toast(t('saved')); });
				break;
			case 'live-toggle':
				call('live', { on: !S.settings.live }).then(function () { openSettings(); toast(S.settings.live ? t('isLive') : t('liveOff'), S.settings.live ? 'rocket' : 'ban'); });
				break;
			case 'adv-toggle':
				adv = !adv;
				try { localStorage.setItem('pscb_adv', adv ? '1' : '0'); } catch (x) { /* ignore */ }
				el.setAttribute('aria-checked', String(adv));
				render();
				break;
			case 'opt': {
				var patch = {}; patch[k] = !S.settings[k];
				// In the settings window the switch moves at once; the window then shows the saved state.
				var inSettings = !!(el.closest && el.closest('#psc-settings-list'));
				if (inSettings) el.setAttribute('aria-checked', String(patch[k]));
				call('settings', patch).then(function () {
					toast(k === 'brand' && S.settings.brand ? t('brandThanks') : t('saved'));
					if (wiz.open) renderWiz();
					if (document.getElementById('psc-thanks')) openThanks();
					else if (inSettings && document.getElementById('psc-settings-list')) {
						openSettings();
						var again = document.querySelector('#psc-settings-list [data-a="opt"][data-k="' + k + '"]');
						if (again) setTimeout(function () { again.focus(); }, 80);
					}
				});
				break;
			}
			case 'reask':
				// Two steps: it affects every visitor, so the first click only asks.
				if (!reaskArmed) { reaskArmed = true; render(); break; }
				reaskArmed = false;
				call('reask', {}).then(function () { toast(t('reasked', S.version), 'history'); });
				break;
			case 'copy-sys': {
				var txt = sysText();
				var done = function () { toast(t('copied')); };
				if (navigator.clipboard) navigator.clipboard.writeText(txt).then(done, function () { selectSys(); });
				else selectSys();
				break;
			}
			case 'wiz-scan': runScan(); break;
			case 'wiz-next': wiz.step++; renderWiz(); break;
			case 'wiz-back': wiz.step--; renderWiz(); break;
			case 'wiz-live': {
				busy.live = true;
				renderWiz();
				api('live', { on: true }).then(function (res) {
					S = res;
					busy.live = false;
					closeAll();
					tab = 'overview';
					render();
					toast(t('isLive'), 'rocket');
					// A thank-you right after the setup.
					openThanks();
				}).catch(function (x) {
					busy.live = false;
					renderWiz();
					toast(t('error', x.message), 'circle-x');
				});
				break;
			}
		}
	}

	function selectSys() {
		var pre = document.querySelector('pre.sys');
		if (!pre) return;
		var r = document.createRange();
		r.selectNodeContents(pre);
		var sel = window.getSelection();
		sel.removeAllRanges();
		sel.addRange(r);
	}

	function onChange(e) {
		var el = e.target;
		if (el.hasAttribute('data-legal')) {
			var lp = {}; lp[el.getAttribute('data-legal')] = +el.value;
			call('settings', { legal: lp });
		} else if (el.hasAttribute('data-opt')) {
			var p = {}, k = el.getAttribute('data-opt');
			p[k] = el.type === 'number' ? +el.value : el.value;
			call('settings', p).then(function () { toast(t('saved')); });
		}
	}

	function onKey(e) {
		var open = document.getElementById('psc-sheet').classList.contains('on') || wiz.open;
		if (e.key === 'Escape' && open) closeAll();
	}

	// Script errors of the dashboard go into the support log.
	window.addEventListener('error', function (ev) {
		if (!ev.filename || ev.filename.indexOf('prostyle-cookie-banner') < 0) return;
		api('client-error', { msg: String(ev.message || ''), where: ev.filename.split('/').pop() + ':' + ev.lineno }).catch(function () {});
	});
	shell();
	render();
	app.addEventListener('click', onClick);
	app.addEventListener('input', function (e) {
		var el = e.target;
		if (!el.hasAttribute || !el.hasAttribute('data-text')) return;
		var parts = el.getAttribute('data-text').split('.');
		S.settings.texts[parts[0]][parts[1]] = el.value;
		mountPreview();
		var tp = {}; tp[parts[0]] = {}; tp[parts[0]][parts[1]] = el.value;
		saveLater({ texts: tp }, false);
	});
	app.addEventListener('change', onChange);
	document.addEventListener('keydown', onKey);
	if (!S.scan && !S.settings.setup_done) openWizard();
	else if (location.hash === '#support') { openHelp('start'); scrollSupport(); }
})();
