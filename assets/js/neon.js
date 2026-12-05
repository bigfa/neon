/**
 * Neon — Optional Progressive Enhancement (vanilla JS, zero dependencies).
 * Core navigation, search panel, and TOC work without JavaScript via native HTML.
 */
(function () {
	'use strict';

	// 1. Coordinate header <details> disclosures (search, mobile menu, overflow menu):
	//    auto-focus search input, keep only one open at a time, and close on Escape / outside click.
	var disclosures = [];

	function registerDisclosure(details) {
		disclosures.push(details);
		details.addEventListener('toggle', function () {
			if (!details.open) {
				return;
			}
			disclosures.forEach(function (other) {
				if (other !== details && other.open) {
					other.open = false;
				}
			});
			var input = details.querySelector('input[type="search"]');
			if (input && details.classList.contains('site-search-details')) {
				window.requestAnimationFrame(function () {
					input.focus();
				});
			}
		});
	}

	document.querySelectorAll('.site-search-details, .site-mobile-nav').forEach(registerDisclosure);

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

	// 2. Highlight active section in desktop sticky TOC or Archives year rail.
	var tocLinks = Array.prototype.slice.call(
		document.querySelectorAll('.neon-toc-rail .neon-toc-link, .archives-rail .archives-year-link')
	);

	if (tocLinks.length > 0) {
		var linkById = Object.create(null);
		var headings = [];

		tocLinks.forEach(function (link) {
			var href = link.getAttribute('href') || '';
			if (href.charAt(0) !== '#') {
				return;
			}
			var id;
			try {
				id = decodeURIComponent(href.slice(1));
			} catch (error) {
				return;
			}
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

	// 3. Priority+ desktop navigation: move overflowing top-level items into a "More" <details> menu.
	var desktopNav = document.querySelector('.site-header-controls .site-nav');
	var desktopList = desktopNav ? desktopNav.querySelector('.site-nav-list') : null;

	if (desktopNav && desktopList) {
		var navItems = Array.prototype.filter.call(desktopList.children, function (el) {
			return el.tagName === 'LI';
		});

		if (navItems.length > 0) {
			var moreDetails = document.createElement('details');
			moreDetails.className = 'site-nav-more';
			moreDetails.hidden = true;

			var moreSummary = document.createElement('summary');
			moreSummary.className = 'site-nav-more-toggle';
			moreSummary.setAttribute('aria-label', desktopNav.getAttribute('data-more-aria') || 'More navigation items');

			var moreText = document.createElement('span');
			moreText.textContent = desktopNav.getAttribute('data-more-label') || 'More';

			var svgNS = 'http://www.w3.org/2000/svg';
			var caret = document.createElementNS(svgNS, 'svg');
			caret.setAttribute('class', 'site-nav-more-caret');
			caret.setAttribute('viewBox', '0 0 10 6');
			caret.setAttribute('width', '9');
			caret.setAttribute('height', '6');
			caret.setAttribute('fill', 'none');
			caret.setAttribute('stroke', 'currentColor');
			caret.setAttribute('stroke-width', '1.3');
			caret.setAttribute('stroke-linecap', 'round');
			caret.setAttribute('stroke-linejoin', 'round');
			caret.setAttribute('aria-hidden', 'true');
			caret.setAttribute('focusable', 'false');

			var caretPath = document.createElementNS(svgNS, 'path');
			caretPath.setAttribute('d', 'M1 1.25L5 4.75L9 1.25');
			caret.appendChild(caretPath);

			moreSummary.appendChild(moreText);
			moreSummary.appendChild(caret);

			var moreList = document.createElement('ul');
			moreList.className = 'site-nav-more-list';

			moreDetails.appendChild(moreSummary);
			moreDetails.appendChild(moreList);
			desktopNav.appendChild(moreDetails);
			registerDisclosure(moreDetails);

			var lastNavWidth = -1;
			var rafId = 0;

			var isCurrentItem = function (item) {
				return (
					item.classList.contains('current-menu-item') ||
					item.classList.contains('current_page_item') ||
					item.classList.contains('current-menu-ancestor') ||
					item.classList.contains('current_page_ancestor') ||
					Boolean(item.querySelector('[aria-current="page"]'))
				);
			};

			var updateOverflowNav = function (force) {
				try {
					if (desktopNav.offsetParent === null) {
						if (lastNavWidth !== 0) {
							moreDetails.open = false;
							moreDetails.hidden = true;
							moreDetails.classList.remove('has-current');
							desktopList.hidden = false;
							navItems.forEach(function (item) {
								if (item.parentNode !== desktopList) {
									desktopList.appendChild(item);
								}
							});
							lastNavWidth = 0;
						}
						return;
					}

					var available = desktopNav.clientWidth;
					if (!force && available === lastNavWidth) {
						return;
					}
					lastNavWidth = available;

					var activeEl = desktopNav.contains(document.activeElement) ? document.activeElement : null;
					var firstOverflowLink = activeEl === moreSummary ? moreList.querySelector('a[href]') : null;
					var wasOpen = moreDetails.open;

					desktopNav.classList.add('is-measuring');
					desktopList.hidden = false;
					moreDetails.open = false;
					moreDetails.hidden = true;

					navItems.forEach(function (item) {
						if (item.parentNode !== desktopList) {
							desktopList.appendChild(item);
						}
					});

					var listGap = parseFloat(window.getComputedStyle(desktopList).columnGap) || 0;
					var navGap = parseFloat(window.getComputedStyle(desktopNav).columnGap) || 0;
					var widths = navItems.map(function (item) {
						return item.getBoundingClientRect().width;
					});

					var totalWidth = widths.reduce(function (sum, w, idx) {
						return sum + w + (idx > 0 ? listGap : 0);
					}, 0);

					if (totalWidth <= available + 0.5) {
						moreDetails.classList.remove('has-current');
					} else {
						moreDetails.hidden = false;
						var moreWidth = moreDetails.getBoundingClientRect().width;
						var budget = available - moreWidth - navGap;
						var used = 0;
						var cutoff = 0;

						for (var i = 0; i < navItems.length; i++) {
							var step = widths[i] + (i > 0 ? listGap : 0);
							if (used + step <= budget + 0.5) {
								used += step;
								cutoff = i + 1;
							} else {
								break;
							}
						}

						var hasCurrent = false;
						for (var j = cutoff; j < navItems.length; j++) {
							moreList.appendChild(navItems[j]);
							if (!hasCurrent && isCurrentItem(navItems[j])) {
								hasCurrent = true;
							}
						}

						desktopList.hidden = cutoff === 0;
						moreDetails.classList.toggle('has-current', hasCurrent);
						moreDetails.open = wasOpen;
					}

					var focusTarget = activeEl;
					if (activeEl === moreSummary && moreDetails.hidden) {
						focusTarget = firstOverflowLink || desktopList.querySelector('a[href]');
					} else if (activeEl && moreList.contains(activeEl) && !moreDetails.open) {
						focusTarget = moreSummary;
					}
					if (focusTarget && document.activeElement !== focusTarget) {
						try {
							focusTarget.focus({ preventScroll: true });
						} catch (err) {
							focusTarget.focus();
						}
					}
				} finally {
					desktopNav.classList.remove('is-measuring');
					desktopNav.classList.add('is-priority-ready');
				}
			};

			var scheduleUpdate = function (force) {
				if (rafId) {
					window.cancelAnimationFrame(rafId);
				}
				rafId = window.requestAnimationFrame(function () {
					rafId = 0;
					updateOverflowNav(Boolean(force));
				});
			};

			updateOverflowNav(true);

			if (typeof window.ResizeObserver === 'function') {
				var navObserver = new window.ResizeObserver(function () {
					scheduleUpdate(false);
				});
				navObserver.observe(desktopNav);
			} else {
				window.addEventListener('resize', function () {
					scheduleUpdate(false);
				}, { passive: true });
			}

			if (document.fonts && document.fonts.ready) {
				document.fonts.ready.then(function () {
					scheduleUpdate(true);
				});
			}
		}
	}

	// 4. Copy the post permalink and announce the result.
	document.querySelectorAll('.single-share').forEach(function (share) {
		var button = share.querySelector('.neon-copy-link');
		var status = share.querySelector('.neon-copy-status');
		var url = button && button.getAttribute('data-url');
		if (!url || !status) {
			return;
		}

		var resetFeedback;
		button.addEventListener('click', async function () {
			var copied = false;
			if (navigator.clipboard && navigator.clipboard.writeText) {
				try {
					await navigator.clipboard.writeText(url);
					copied = true;
				} catch (error) {
					// Try the selection-based copy below.
				}
			}

			if (!copied && typeof document.execCommand === 'function') {
				var activeElement = document.activeElement;
				var input = document.createElement('textarea');
				input.value = url;
				input.readOnly = true;
				input.style.cssText = 'position:fixed;top:0;left:0;opacity:0';
				document.body.appendChild(input);
				try {
					input.select();
					copied = document.execCommand('copy');
				} catch (error) {
					copied = false;
				} finally {
					input.remove();
					if (activeElement) {
						activeElement.focus({ preventScroll: true });
					}
				}
			}

			status.textContent = button.getAttribute(copied ? 'data-copied' : 'data-failed');
			window.clearTimeout(resetFeedback);
			resetFeedback = window.setTimeout(function () {
				status.textContent = '';
			}, 2500);
		});
		share.hidden = false;
	});
})();
