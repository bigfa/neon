/**
 * Neon — Optional Progressive Enhancement (vanilla JS, zero dependencies).
 * Core navigation, search panel, and TOC work without JavaScript via native HTML.
 */
(function () {
	'use strict';

	// 1. Focus search input when opening the desktop search <details> panel,
	//    and close open header disclosures on Escape or outside click.
	var disclosures = document.querySelectorAll('.site-search-details, .site-mobile-nav');

	disclosures.forEach(function (details) {
		details.addEventListener('toggle', function () {
			if (!details.open) {
				return;
			}
			var input = details.querySelector('input[type="search"]');
			if (input && details.classList.contains('site-search-details')) {
				window.requestAnimationFrame(function () {
					input.focus();
				});
			}
		});
	});

	document.addEventListener('keydown', function (event) {
		if (event.key !== 'Escape') {
			return;
		}
		disclosures.forEach(function (details) {
			if (details.open) {
				details.open = false;
				var summary = details.querySelector('summary');
				if (summary) {
					summary.focus();
				}
			}
		});
	});

	document.addEventListener('click', function (event) {
		disclosures.forEach(function (details) {
			if (details.open && !details.contains(event.target)) {
				details.open = false;
			}
		});
	});

	// 2. Highlight active heading in the desktop sticky TOC rail (handles scrolling both ways).
	var tocLinks = Array.prototype.slice.call(
		document.querySelectorAll('.neon-toc-rail .neon-toc-link')
	);

	if (tocLinks.length > 0) {
		var linkById = Object.create(null);
		var headings = [];

		tocLinks.forEach(function (link) {
			var href = link.getAttribute('href') || '';
			if (href.charAt(0) !== '#') {
				return;
			}
			var id = href.slice(1);
			var target = document.getElementById(id);
			if (target) {
				linkById[id] = link;
				headings.push(target);
			}
		});

		var activeId = '';
		var updateActive = function () {
			if (headings.length === 0) {
				return;
			}
			var current = headings[0].id;
			var offset = 140;
			for (var i = 0; i < headings.length; i++) {
				if (headings[i].getBoundingClientRect().top <= offset) {
					current = headings[i].id;
				} else {
					break;
				}
			}
			// If scrolled to the very bottom of the page, highlight the last heading.
			if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 40) {
				current = headings[headings.length - 1].id;
			}
			if (current !== activeId) {
				activeId = current;
				tocLinks.forEach(function (link) {
					link.classList.toggle('is-active', link === linkById[activeId]);
				});
			}
		};

		var ticking = false;
		var onScroll = function () {
			if (!ticking) {
				ticking = true;
				window.requestAnimationFrame(function () {
					updateActive();
					ticking = false;
				});
			}
		};

		window.addEventListener('scroll', onScroll, { passive: true });
		window.addEventListener('resize', onScroll, { passive: true });
		updateActive();
	}

	// 3. Quiet "copy permalink" button in single post colophon.
	var copyButtons = document.querySelectorAll('.neon-copy-link');
	copyButtons.forEach(function (button) {
		button.addEventListener('click', function () {
			var url = button.getAttribute('data-url') || window.location.href;
			var original = button.getAttribute('data-label') || button.textContent;
			var copied = button.getAttribute('data-copied') || 'Link copied';

			var showFeedback = function () {
				button.textContent = copied;
				window.setTimeout(function () {
					button.textContent = original;
				}, 1800);
			};

			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(url).then(showFeedback).catch(function () {});
			} else {
				var temp = document.createElement('input');
				temp.value = url;
				document.body.appendChild(temp);
				temp.select();
				try {
					document.execCommand('copy');
					showFeedback();
				} catch (err) {
					// Ignore silently.
				}
				document.body.removeChild(temp);
			}
		});
	});
})();
