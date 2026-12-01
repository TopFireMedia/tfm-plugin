/**
 * TFM Tracking Consent — frontend controller.
 *
 * Dependency-free. Shows the banner when no valid consent exists,
 * records the visitor's choice in a first-party cookie, updates
 * Google Consent Mode v2, and re-activates blocked scripts/iframes
 * for granted categories only.
 *
 * @package TFM_Tracking_Consent
 */
(function () {
	'use strict';

	var cfg = window.tfmTcConfig || {};
	var COOKIE = 'tfm_tc_consent';
	var CATS = ['functional', 'analytics', 'advertising', 'personalization'];
	var root, overlay, gtmLoaded = false;
	// Categories currently granted; empty until a stored/explicit decision.
	var granted = {};

	/* ------------------------------------------------------------------ *
	 * Cookie helpers
	 * ------------------------------------------------------------------ */

	function readConsent() {
		var m = document.cookie.match(/(?:^|;\s*)tfm_tc_consent=([^;]+)/);
		if (!m) { return null; }
		try {
			var c = JSON.parse(decodeURIComponent(m[1]));
			if (!c || c.v !== cfg.version || !c.cats) { return null; }
			return c;
		} catch (e) {
			return null;
		}
	}

	function writeConsent(cats) {
		var value = { v: cfg.version, ts: Math.floor(Date.now() / 1000), cats: cats };
		var maxAge = (cfg.expiryDays || 365) * 86400;
		var cookie = COOKIE + '=' + encodeURIComponent(JSON.stringify(value)) +
			'; path=/; max-age=' + maxAge + '; SameSite=Lax';
		if (location.protocol === 'https:') { cookie += '; Secure'; }
		document.cookie = cookie;
		return value;
	}

	function gpcActive() {
		return !!(cfg.respectGpc && navigator.globalPrivacyControl);
	}

	/* ------------------------------------------------------------------ *
	 * Applying consent
	 * ------------------------------------------------------------------ */

	function updateConsentMode(cats) {
		if (!cfg.consentMode || typeof window.gtag !== 'function') { return; }
		window.gtag('consent', 'update', {
			analytics_storage: cats.analytics ? 'granted' : 'denied',
			functionality_storage: cats.functional ? 'granted' : 'denied',
			personalization_storage: cats.personalization ? 'granted' : 'denied',
			ad_storage: cats.advertising ? 'granted' : 'denied',
			ad_user_data: cats.advertising ? 'granted' : 'denied',
			ad_personalization: cats.advertising ? 'granted' : 'denied'
		});
	}

	function unblockScripts(cats) {
		var blocked = document.querySelectorAll('script[type="text/plain"][data-tfm-tc-category]');
		Array.prototype.forEach.call(blocked, function (old) {
			var cat = old.getAttribute('data-tfm-tc-category');
			if (!cats[cat] || old.getAttribute('data-tfm-tc-done')) { return; }
			old.setAttribute('data-tfm-tc-done', '1');

			var s = document.createElement('script');
			for (var i = 0; i < old.attributes.length; i++) {
				var a = old.attributes[i];
				if (a.name === 'type' || a.name.indexOf('data-tfm-tc-') === 0) { continue; }
				s.setAttribute(a.name, a.value);
			}
			var src = old.getAttribute('data-tfm-tc-src');
			if (src) {
				s.src = src;
				s.async = false; // Preserve execution order between unblocked scripts.
			} else {
				s.text = old.text || old.textContent;
			}
			old.parentNode.insertBefore(s, old.nextSibling);
		});
	}

	function unblockIframes(cats) {
		var frames = document.querySelectorAll('iframe[data-tfm-tc-src][data-tfm-tc-category]');
		Array.prototype.forEach.call(frames, function (frame) {
			var cat = frame.getAttribute('data-tfm-tc-category');
			var holder = frame.previousElementSibling;
			if (cats[cat]) {
				var src = frame.getAttribute('data-tfm-tc-src');
				if (frame.getAttribute('data-tfm-tc-autoplay')) {
					src += (src.indexOf('?') === -1 ? '?' : '&') + 'autoplay=1';
					frame.setAttribute('allow', ((frame.getAttribute('allow') || '') + '; autoplay').replace(/^; /, ''));
					frame.removeAttribute('data-tfm-tc-autoplay');
				}
				frame.src = src;
				frame.removeAttribute('data-tfm-tc-src');
				frame.classList.remove('tfm-tc-frame-blocked');
				if (holder && holder.className.indexOf('tfm-tc-placeholder') !== -1) {
					holder.parentNode.removeChild(holder);
				}
			} else if (!holder || holder.className.indexOf('tfm-tc-placeholder') === -1) {
				addPlaceholder(frame, cat);
			}
		});
	}

	/* ------------------------------------------------------------------ *
	 * Video posters
	 *
	 * A blocked video used to be a grey box of consent text, which reads
	 * as a broken page - an agency audit of Ivy Kids called its three
	 * testimonial videos "dead gray boxes". A visitor who wants to watch
	 * the video is already asking for it, so show what it is - thumbnail
	 * and play button - and treat the click as the consent it is.
	 *
	 * The thumbnail comes from i.ytimg.com, YouTube's static image host,
	 * which sets no cookies; the player and its tracking still wait for
	 * the click. Vimeo has no cookie-free thumbnail URL, so it gets the
	 * same poster on a plain dark background.
	 * ------------------------------------------------------------------ */

	function videoInfo(url) {
		if (!url) { return null; }
		var s = String(url);
		var yt = s.match(/(?:youtube(?:-nocookie)?\.com\/(?:embed\/|shorts\/|live\/|watch\?(?:.*&)?v=)|youtu\.be\/)([A-Za-z0-9_-]{11})/);
		if (yt) {
			return { provider: 'YouTube', thumb: 'https://i.ytimg.com/vi/' + yt[1] + '/hqdefault.jpg' };
		}
		if (/vimeo\.com\//.test(s)) { return { provider: 'Vimeo', thumb: '' }; }
		return null;
	}

	function buildPoster(cat, video, onPlay) {
		var holder = document.createElement('div');
		holder.className = 'tfm-tc-placeholder tfm-tc-poster';
		if (video.thumb) { holder.style.backgroundImage = 'url("' + video.thumb + '")'; }

		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'tfm-tc-play';
		btn.setAttribute('aria-label', cfg.videoBtn || 'Play video');
		btn.innerHTML = '<svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true" focusable="false"><path d="M8 5v14l11-7z" fill="currentColor"/></svg>';

		var note = document.createElement('p');
		note.className = 'tfm-tc-poster-note';
		note.textContent = (cfg.videoText || 'Playing this video loads it from %s, which may set cookies.').replace('%s', video.provider);

		btn.addEventListener('click', function () {
			if (onPlay) { onPlay(); }
			var consent = readConsent();
			var cats = consent ? consent.cats : defaultCats();
			cats[cat] = true;
			api.save(cats, 'save_preferences');
		});
		holder.appendChild(btn);
		holder.appendChild(note);
		return holder;
	}

	function buildPlaceholder(cat) {
		var holder = document.createElement('div');
		holder.className = 'tfm-tc-placeholder';
		var text = document.createElement('p');
		text.textContent = cfg.iframeText || 'This embedded content is blocked until you allow the related cookies.';
		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'tfm-tc-btn tfm-tc-btn-primary';
		btn.textContent = cfg.iframeBtn || 'Allow and load';
		btn.addEventListener('click', function () {
			var consent = readConsent();
			var cats = consent ? consent.cats : defaultCats();
			cats[cat] = true;
			api.save(cats, 'save_preferences');
		});
		holder.appendChild(text);
		holder.appendChild(btn);
		return holder;
	}

	function addPlaceholder(frame, cat) {
		var video = videoInfo(frame.getAttribute('data-tfm-tc-src'));
		if (!video) {
			frame.parentNode.insertBefore(buildPlaceholder(cat), frame);
			return;
		}
		var poster = buildPoster(cat, video, function () {
			// The click is a request to watch this video, so start it.
			frame.setAttribute('data-tfm-tc-autoplay', '1');
		});
		// An absolutely positioned frame sits in a ratio box its parent
		// provides; anything else gets the poster's own 16:9 box.
		if (window.getComputedStyle && getComputedStyle(frame).position === 'absolute') {
			poster.className += ' tfm-tc-poster--fill';
		}
		frame.classList.add('tfm-tc-frame-blocked');
		frame.parentNode.insertBefore(poster, frame);
	}

	/* ------------------------------------------------------------------ *
	 * Page-builder video placeholders
	 *
	 * A builder's video widget ships an empty container that its own
	 * JavaScript fills with a provider iframe once the provider API has
	 * loaded. While that API is blocked the iframe is never created, so
	 * the blocked-iframe path above has nothing to attach to, and the
	 * visitor is left looking at blank space - most obviously inside a
	 * carousel, where the slide keeps its full height and simply appears
	 * empty. Match those containers directly and give them the same
	 * placeholder a blocked iframe would get.
	 * ------------------------------------------------------------------ */

	// Representative provider URLs, tested against the active service
	// patterns so a service this site has switched off is left alone.
	var EMBED_PROBES = {
		youtube: 'https://www.youtube.com/embed/',
		vimeo: 'https://player.vimeo.com/video/',
		dailymotion: 'https://www.dailymotion.com/embed/video/',
		videopress: 'https://videopress.com/embed/'
	};

	function widgetSettings(widget) {
		var raw = widget.getAttribute('data-settings');
		if (!raw) { return null; }
		try { return JSON.parse(raw); } catch (e) { return null; }
	}

	function embedCategory(widget) {
		var settings = widgetSettings(widget);
		if (!settings) { return ''; }
		// Self-hosted video is served from this domain and never blocked.
		var probe = EMBED_PROBES[settings.video_type];
		return probe ? matchCategory(probe) : '';
	}

	function embedVideo(widget) {
		var settings = widgetSettings(widget);
		return settings ? videoInfo(settings[settings.video_type + '_url']) : null;
	}

	/**
	 * Ask the builder to start the player it is about to create. Elementor
	 * reads the widget's settings when the provider API arrives, which is
	 * after consent, so setting autoplay now takes effect on that build.
	 * The click that granted consent counts as the user gesture browsers
	 * require for autoplay with sound.
	 */
	function requestAutoplay(widget) {
		var settings = widgetSettings(widget);
		if (!settings) { return; }
		settings.autoplay = 'yes';
		widget.setAttribute('data-settings', JSON.stringify(settings));
		if (window.jQuery) {
			var cached = window.jQuery(widget).data('settings');
			if (cached && typeof cached === 'object') { cached.autoplay = 'yes'; }
		}
	}

	function findEmbedPlaceholder(target) {
		for (var i = 0; i < target.children.length; i++) {
			if (String(target.children[i].className).indexOf('tfm-tc-placeholder') !== -1) {
				return target.children[i];
			}
		}
		return null;
	}

	function markBlockedEmbeds(cats) {
		var widgets = document.querySelectorAll('[data-widget_type^="video."]');
		Array.prototype.forEach.call(widgets, function (widget) {
			var target = widget.querySelector('.elementor-video');
			if (!target) { return; }
			var cat = embedCategory(widget);
			if (!cat) { return; }

			var holder = findEmbedPlaceholder(target);
			if (cats[cat]) {
				// Granted: clear the way so the builder can fill the container.
				if (holder) { target.removeChild(holder); }
				target.classList.remove('tfm-tc-embed-blocked');
				return;
			}
			// Only stand in while the container is genuinely empty; once a
			// player exists there is nothing left to explain.
			if (!holder && !target.children.length) {
				var video = embedVideo(widget);
				holder = video
					? buildPoster(cat, video, function () { requestAutoplay(widget); })
					: buildPlaceholder(cat);
				holder.className += ' tfm-tc-placeholder--embed';
				target.appendChild(holder);
				// The container is auto-height; its parent is what carries the
				// embed's aspect ratio. Without this the placeholder sits in the
				// top of the slot and the rest still reads as blank space.
				target.classList.add('tfm-tc-embed-blocked');
			}
		});
	}

	function maybeLoadGtm(cats) {
		if (!cfg.gtmId || gtmLoaded || cfg.gtmMode !== 'blocked') { return; }
		// Strict mode: only load the container once a measurable category
		// is granted; a full rejection means GTM never loads at all.
		if (!cats.analytics && !cats.advertising) { return; }
		gtmLoaded = true;
		window.dataLayer = window.dataLayer || [];
		window.dataLayer.push({ 'gtm.start': new Date().getTime(), event: 'gtm.js' });
		var s = document.createElement('script');
		s.async = true;
		s.src = 'https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(cfg.gtmId);
		document.head.appendChild(s);
	}

	/* ------------------------------------------------------------------ *
	 * Dynamic-injection guard
	 *
	 * The server-side blocker only sees markup present in the HTML.
	 * Trackers injected later by other JavaScript (page-builder video
	 * widgets, chat loaders, tag containers) are caught here instead.
	 * ------------------------------------------------------------------ */

	function matchCategory(url) {
		if (!cfg.patterns || !url) { return ''; }
		var haystack = String(url).toLowerCase();
		if (haystack.indexOf('tfm-tracking-consent/assets') !== -1) { return ''; }
		for (var pattern in cfg.patterns) {
			if (Object.prototype.hasOwnProperty.call(cfg.patterns, pattern) &&
				haystack.indexOf(pattern.toLowerCase()) !== -1) {
				return cfg.patterns[pattern];
			}
		}
		return '';
	}

	function ensurePlaceholder(el, cat) {
		if (!el.parentNode) { return; }
		var prev = el.previousElementSibling;
		if (prev && prev.className.indexOf('tfm-tc-placeholder') !== -1) { return; }
		addPlaceholder(el, cat);
	}

	function neutralizeElement(el) {
		if (el.getAttribute('data-tfm-tc-ignore') || el.getAttribute('data-tfm-tc-done')) { return; }

		var cat = el.getAttribute('data-tfm-tc-category');
		if (cat) {
			// Already neutralized (server-side or pre-insertion); blocked
			// iframes entering the DOM still need their placeholder.
			if (el.tagName === 'IFRAME' && !granted[cat]) { ensurePlaceholder(el, cat); }
			return;
		}

		var src = el.getAttribute('src');
		cat = matchCategory(src);
		if (!cat || granted[cat]) { return; }

		el.setAttribute('data-tfm-tc-src', src);
		el.setAttribute('data-tfm-tc-category', cat);
		if (el.tagName === 'SCRIPT') {
			el.type = 'text/plain';
			el.removeAttribute('src');
		} else {
			// Navigating to about:blank cancels the pending document load.
			el.src = 'about:blank';
			el.removeAttribute('src');
			ensurePlaceholder(el, cat);
		}
	}

	function sweep(node) {
		if (!node || node.nodeType !== 1) { return; }
		if (node.tagName === 'SCRIPT' || node.tagName === 'IFRAME') {
			neutralizeElement(node);
			return;
		}
		if (node.querySelectorAll) {
			var found = node.querySelectorAll('script[src], iframe[src]');
			for (var i = 0; i < found.length; i++) { neutralizeElement(found[i]); }
		}
	}

	/**
	 * Gate src assignments on dynamically created scripts/iframes BEFORE
	 * they are inserted — a MutationObserver fires too late to stop a
	 * script fetch, so this is the only reliable interception point.
	 */
	function patchCreateElement() {
		if (!cfg.dynamic || !document.createElement) { return; }
		var orig = document.createElement;
		document.createElement = function (name) {
			var el = orig.apply(document, arguments);
			var tag = String(name).toLowerCase();
			if (tag !== 'script' && tag !== 'iframe') { return el; }

			function gate(value, setter) {
				var cat = matchCategory(value);
				if (cat && !granted[cat] && !el.getAttribute('data-tfm-tc-ignore')) {
					el.setAttribute('data-tfm-tc-src', value);
					el.setAttribute('data-tfm-tc-category', cat);
					if (tag === 'script') { el.type = 'text/plain'; }
					return;
				}
				setter(value);
			}

			try {
				var origSetAttribute = el.setAttribute.bind(el);
				Object.defineProperty(el, 'src', {
					configurable: true,
					get: function () { return el.getAttribute('src') || ''; },
					set: function (value) { gate(String(value), function (v) { origSetAttribute('src', v); }); }
				});
				el.setAttribute = function (attr, value) {
					if (String(attr).toLowerCase() === 'src') {
						gate(String(value), function (v) { origSetAttribute('src', v); });
						return;
					}
					return origSetAttribute(attr, value);
				};
			} catch (e) { /* Property descriptors unsupported — observer still guards. */ }
			return el;
		};
	}

	function watchDynamicInjections() {
		if (!cfg.dynamic || !window.MutationObserver) { return; }
		var observer = new MutationObserver(function (mutations) {
			for (var i = 0; i < mutations.length; i++) {
				var added = mutations[i].addedNodes;
				for (var j = 0; j < added.length; j++) { sweep(added[j]); }
			}
		});
		observer.observe(document.documentElement, { childList: true, subtree: true });
		sweep(document.documentElement);
	}

	function applyConsent(cats) {
		granted = cats;
		updateConsentMode(cats);
		unblockScripts(cats);
		unblockIframes(cats);
		markBlockedEmbeds(cats);
		maybeLoadGtm(cats);

		window.dataLayer = window.dataLayer || [];
		window.dataLayer.push({
			event: 'tfm_consent_update',
			tfm_consent: {
				functional: !!cats.functional,
				analytics: !!cats.analytics,
				advertising: !!cats.advertising,
				personalization: !!cats.personalization
			}
		});

		try {
			document.dispatchEvent(new CustomEvent('tfm:consent', { detail: { categories: cats } }));
		} catch (e) { /* CustomEvent unsupported — non-critical. */ }
	}

	function logReceipt(cats, action) {
		if (!cfg.logging || !cfg.restUrl || !window.fetch) { return; }
		try {
			fetch(cfg.restUrl, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ action: action, categories: cats }),
				keepalive: true
			}).catch(function () {});
		} catch (e) { /* Logging must never break the page. */ }
	}

	/* ------------------------------------------------------------------ *
	 * UI
	 * ------------------------------------------------------------------ */

	function defaultCats() {
		var gpc = gpcActive();
		return {
			necessary: true,
			functional: false,
			analytics: false,
			advertising: false,
			personalization: false,
			// GPC only forces ad/personalization off; it never grants anything.
			gpc: gpc
		};
	}

	function decide(cats, action) {
		cats.necessary = true;
		if (gpcActive() && action !== 'save_preferences' && action !== 'accept_all') {
			cats.advertising = false;
			cats.personalization = false;
		}
		writeConsent(cats);
		applyConsent(cats);
		logReceipt(cats, action);
		hideAll();
	}

	function showBanner() {
		if (root) { root.hidden = false; }
	}

	function hideAll() {
		if (overlay) { overlay.hidden = true; }
		if (root) { root.hidden = true; }
	}

	function openPreferences() {
		if (!root || !overlay) { return; }
		root.hidden = false;
		overlay.hidden = false;

		var consent = readConsent();
		var cats = consent ? consent.cats : defaultCats();
		CATS.forEach(function (cat) {
			var toggle = root.querySelector('[data-tfm-tc-category-toggle="' + cat + '"]');
			if (toggle) { toggle.checked = !!cats[cat]; }
		});

		var note = root.querySelector('[data-tfm-tc-gpc-note]');
		if (note) { note.hidden = !gpcActive(); }

		var first = overlay.querySelector('button');
		if (first) { first.focus(); }
	}

	function collectToggles() {
		var cats = { necessary: true };
		CATS.forEach(function (cat) {
			var toggle = root ? root.querySelector('[data-tfm-tc-category-toggle="' + cat + '"]') : null;
			cats[cat] = !!(toggle && toggle.checked);
		});
		return cats;
	}

	/**
	 * CCPA/CPRA "Do Not Sell or Share" — a single click must effect the opt-out.
	 *
	 * Withdraws only the categories that constitute a sale or share
	 * (advertising, personalization) and preserves whatever the visitor already
	 * chose for the rest, since analytics and functional are business purposes.
	 * Because there may be no panel open, it confirms out loud — otherwise the
	 * link would appear to do nothing.
	 */
	function doNotSell() {
		var existing = readConsent();
		var current = existing ? existing.cats : {};
		var next = { necessary: true };
		CATS.forEach(function (cat) {
			next[cat] = (cat === 'advertising' || cat === 'personalization') ? false : !!current[cat];
		});
		decide(next, 'do_not_sell');
		announce(cfg.optOutText || 'You have been opted out of the sale and sharing of your personal information.');
	}

	/**
	 * Transient, screen-reader-announced confirmation. Built here rather than
	 * templated so it works on any page the shortcode is dropped on.
	 */
	function announce(message) {
		var el = document.getElementById('tfm-tc-toast');
		if (!el) {
			el = document.createElement('div');
			el.id = 'tfm-tc-toast';
			el.className = 'tfm-tc-toast';
			el.setAttribute('role', 'status');
			el.setAttribute('aria-live', 'polite');
			document.body.appendChild(el);
		}
		el.textContent = message;
		el.classList.add('is-visible');
		if (el._t) { clearTimeout(el._t); }
		el._t = setTimeout(function () { el.classList.remove('is-visible'); }, 6000);
	}

	function onAction(action) {
		switch (action) {
			case 'accept':
				decide({ necessary: true, functional: true, analytics: true, advertising: true, personalization: true }, 'accept_all');
				break;
			case 'reject':
				decide({ necessary: true, functional: false, analytics: false, advertising: false, personalization: false }, 'reject_all');
				break;
			case 'save':
				decide(collectToggles(), 'save_preferences');
				break;
			case 'optout':
				doNotSell();
				break;
			case 'preferences':
				openPreferences();
				break;
			case 'close':
				if (overlay) { overlay.hidden = true; }
				// If no decision exists yet, the banner stays visible:
				// closing the panel is never treated as consent.
				if (!readConsent() && root) { root.hidden = false; }
				break;
		}
	}

	function bindEvents() {
		document.addEventListener('click', function (e) {
			var el = e.target.closest ? e.target.closest('[data-tfm-tc-action]') : null;
			if (!el) { return; }
			e.preventDefault();
			onAction(el.getAttribute('data-tfm-tc-action'));
		});

		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && overlay && !overlay.hidden) {
				onAction('close');
			}
		});
	}

	/* ------------------------------------------------------------------ *
	 * Public API + boot
	 * ------------------------------------------------------------------ */

	var api = {
		get: readConsent,
		openPreferences: openPreferences,
		acceptAll: function () { onAction('accept'); },
		rejectAll: function () { onAction('reject'); },
		save: function (cats, action) { decide(cats, action || 'save_preferences'); }
	};
	window.tfmConsent = api;

	function init() {
		root = document.getElementById('tfm-tc-root');
		overlay = root ? root.querySelector('.tfm-tc-overlay') : null;
		bindEvents();
		patchCreateElement();
		watchDynamicInjections();

		var consent = readConsent();
		if (consent) {
			applyConsent(consent.cats);
		} else {
			// Prior consent model: nothing non-essential runs. GPC visitors
			// additionally get an explicit opt-out receipt for ad categories.
			if (gpcActive()) { logReceipt(defaultCats(), 'gpc'); }
			unblockIframes({}); // Draw placeholders over blocked embeds.
			markBlockedEmbeds({});
			showBanner();
		}

		// Builder widgets can finish rendering after DOMContentLoaded - a
		// carousel slide in particular - so re-check once the page is done.
		window.addEventListener('load', function () {
			var settled = readConsent();
			markBlockedEmbeds(settled ? settled.cats : {});
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
