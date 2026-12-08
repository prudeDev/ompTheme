/**
 * @file plugins/themes/publicTheme/js/publicTheme.js
 *
 * Copyright (c) 2026 VLIM
 * Author: David Prudencio
 * Distributed under the GNU GPL v3. See <https://www.gnu.org/licenses/>.
 *
 * Loads each third-party badge script (Crossmark, PlumX, Dimensions) only
 * when its badge comes into view, once per script, so the book page does
 * not wait for them.
 */
(function () {
	'use strict';

	var loaded = {};

	function load(src) {
		if (!src || loaded[src] || !/^https:\/\//.test(src)) {
			return;
		}
		loaded[src] = true;
		var script = document.createElement('script');
		script.src = src;
		script.async = true;
		document.body.appendChild(script);
	}

	function init() {
		var badges = document.querySelectorAll('[data-pt-lazy]');
		if (!badges.length) {
			return;
		}
		if (!('IntersectionObserver' in window)) {
			Array.prototype.forEach.call(badges, function (el) { load(el.getAttribute('data-pt-lazy')); });
			return;
		}
		var observer = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) {
					load(entry.target.getAttribute('data-pt-lazy'));
					observer.unobserve(entry.target);
				}
			});
		}, { rootMargin: '200px' });
		Array.prototype.forEach.call(badges, function (el) { observer.observe(el); });
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
