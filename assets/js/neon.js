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
			if (details.classList.contains('site-mobile-nav')) {
				document.body.classList.toggle('neon-mobile-nav-open', details.open);
			}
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

	var mobileNavDetails = document.querySelector('.site-mobile-nav');
	if (mobileNavDetails) {
		document.addEventListener('focusin', function (event) {
			if (mobileNavDetails.open && !mobileNavDetails.contains(event.target)) {
				mobileNavDetails.open = false;
			}
		});
		window.addEventListener('resize', function () {
			if (window.innerWidth > 820 && mobileNavDetails.open) {
				mobileNavDetails.open = false;
			}
		}, { passive: true });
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

	function fragmentId(fragment) {
		if (fragment.charAt(0) !== '#') {
			return '';
		}
		try {
			return decodeURIComponent(fragment.slice(1));
		} catch (error) {
			return '';
		}
	}

	// 2. Highlight active section in desktop sticky TOC or Archives year rail.
	var tocLinks = Array.prototype.slice.call(
		document.querySelectorAll('.neon-toc-rail .neon-toc-link, .archives-rail .archives-year-link')
	);

	if (tocLinks.length > 0) {
		var linkById = Object.create(null);
		var headings = [];

		tocLinks.forEach(function (link) {
			var id = fragmentId(link.getAttribute('href') || '');
			var target = id && document.getElementById(id);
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

	// Keep the archive year in sync without moving the page when revealing its link.
	var archiveNav = document.querySelector('.archives-cadence');
	if (archiveNav) {
		var archiveYears = [];
		var archiveYearById = Object.create(null);
		archiveNav.querySelectorAll('.archives-cadence-link').forEach(function (link) {
			var id = fragmentId(link.getAttribute('href') || '');
			var section = id && document.getElementById(id);
			if (section) {
				var year = { link: link, section: section };
				archiveYears.push(year);
				archiveYearById[id] = year;
			}
		});

		if (archiveYears.length) {
			var activeYear = null;
			var requestedYear = null;
			var remainingDistance = 0;
			var archiveTicking = false;
			var navWidth = archiveNav.clientWidth;
			var navHeight = archiveNav.clientHeight;
			var navScrollWidth = archiveNav.scrollWidth;
			var navScrollHeight = archiveNav.scrollHeight;

			var revealYear = function (year) {
				if (archiveNav.contains(document.activeElement) && document.activeElement !== year.link) {
					return;
				}
				var navRect = archiveNav.getBoundingClientRect();
				var linkRect = year.link.getBoundingClientRect();
				var left = navRect.left + archiveNav.clientLeft;
				var top = navRect.top + archiveNav.clientTop;
				var x = linkRect.left < left ? linkRect.left - left : Math.max(0, linkRect.right - left - archiveNav.clientWidth);
				var y = linkRect.top < top ? linkRect.top - top : Math.max(0, linkRect.bottom - top - archiveNav.clientHeight);
				if (x) {
					archiveNav.scrollLeft += x;
				}
				if (y) {
					archiveNav.scrollTop += y;
				}
			};

			var setActiveYear = function (current) {
				if (current === activeYear) {
					return;
				}
				if (activeYear) {
					activeYear.link.classList.remove('is-active');
					activeYear.link.removeAttribute('aria-current');
				}
				activeYear = current;
				current.link.classList.add('is-active');
				current.link.setAttribute('aria-current', 'location');
				revealYear(current);
			};

			var updateArchiveYear = function () {
				var scrollTop = window.scrollY;
				var maxScroll = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
				if (requestedYear) {
					// Stick with a native fragment jump while it approaches its landing point,
					// including when several short years land at the same document limit.
					var margin = parseFloat(window.getComputedStyle(requestedYear.section).scrollMarginTop) || 0;
					var destination = Math.max(0, Math.min(maxScroll, requestedYear.section.getBoundingClientRect().top + scrollTop - margin));
					var distance = Math.abs(destination - scrollTop);
					if (distance <= remainingDistance + 2) {
						remainingDistance = Math.min(remainingDistance, distance);
						return;
					}
					requestedYear = null;
				}
				if (maxScroll > 2 && scrollTop >= maxScroll - 2) {
					setActiveYear(archiveYears[archiveYears.length - 1]);
					return;
				}
				var current = archiveYears[0];
				var offset = Math.min(140, window.innerHeight * 0.25);
				for (var i = 0; i < archiveYears.length; i++) {
					if (archiveYears[i].section.getBoundingClientRect().top > offset) {
						break;
					}
					current = archiveYears[i];
				}
				setActiveYear(current);
			};

			var followYearFragment = function (fragment) {
				requestedYear = archiveYearById[fragmentId(fragment)] || null;
				if (requestedYear) {
					remainingDistance = Infinity;
					setActiveYear(requestedYear);
				}
				updateArchiveYear();
			};

			var scheduleArchiveYear = function () {
				if (!archiveTicking) {
					archiveTicking = true;
					window.requestAnimationFrame(function () {
						archiveTicking = false;
						updateArchiveYear();
						if (archiveNav.clientWidth !== navWidth || archiveNav.clientHeight !== navHeight ||
							archiveNav.scrollWidth !== navScrollWidth || archiveNav.scrollHeight !== navScrollHeight) {
							navWidth = archiveNav.clientWidth;
							navHeight = archiveNav.clientHeight;
							navScrollWidth = archiveNav.scrollWidth;
							navScrollHeight = archiveNav.scrollHeight;
							revealYear(activeYear);
						}
					});
				}
			};

			archiveNav.addEventListener('click', function (event) {
				if (!event.defaultPrevented && event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey) {
					var link = event.target.closest('.archives-cadence-link');
					if (link) {
						followYearFragment(link.hash);
					}
				}
			});
			window.addEventListener('hashchange', function () {
				followYearFragment(window.location.hash);
			});
			window.addEventListener('scroll', scheduleArchiveYear, { passive: true });
			window.addEventListener('resize', scheduleArchiveYear, { passive: true });
			if (document.fonts && document.fonts.ready) {
				document.fonts.ready.then(scheduleArchiveYear);
			}
			followYearFragment(window.location.hash);
		}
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

	// Shared clipboard helper for code blocks.
	async function copyText(text) {
		if (navigator.clipboard && navigator.clipboard.writeText) {
			try {
				await navigator.clipboard.writeText(text);
				return true;
			} catch (error) {
				// Fall through to execCommand.
			}
		}
		if (typeof document.execCommand === 'function') {
			var activeElement = document.activeElement;
			var input = document.createElement('textarea');
			input.value = text;
			input.readOnly = true;
			input.style.cssText = 'position:fixed;top:0;left:0;opacity:0';
			document.body.appendChild(input);
			try {
				input.select();
				return document.execCommand('copy');
			} catch (error) {
				return false;
			} finally {
				input.remove();
				if (activeElement && typeof activeElement.focus === 'function') {
					activeElement.focus({ preventScroll: true });
				}
			}
		}
		return false;
	}

	// 5. Light / Dark Sumi theme toggle (follows prefers-color-scheme unless overridden).
	var themeToggle = document.querySelector('.site-theme-toggle');
	if (themeToggle) {
		var rootEl = document.documentElement;
		var mediaDark = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
		var reducedMotion = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
		var switchTimer;

		var isEffectiveDark = function () {
			var explicit = rootEl.getAttribute('data-neon-theme');
			if (explicit === 'dark') {
				return true;
			}
			if (explicit === 'light') {
				return false;
			}
			return Boolean(mediaDark && mediaDark.matches);
		};

		var syncThemeToggle = function () {
			var dark = isEffectiveDark();
			var label = themeToggle.getAttribute(dark ? 'data-label-light' : 'data-label-dark');
			if (label) {
				themeToggle.setAttribute('aria-label', label);
				themeToggle.setAttribute('title', label);
			}
			themeToggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
		};

		var applyTheme = function (next) {
			rootEl.setAttribute('data-neon-theme', next);
			if (!rootEl.hasAttribute('data-neon-customize-preview')) {
				try {
					window.localStorage.setItem('neon-theme', next);
				} catch (error) {
					// Ignore storage errors in restricted contexts.
				}
			}
			syncThemeToggle();
		};

		themeToggle.addEventListener('click', function (event) {
			var next = isEffectiveDark() ? 'light' : 'dark';
			if (reducedMotion && reducedMotion.matches) {
				applyTheme(next);
				return;
			}

			if (typeof document.startViewTransition === 'function') {
				var rect = themeToggle.getBoundingClientRect();
				var x = event.clientX || (rect.left + rect.width / 2);
				var y = event.clientY || (rect.top + rect.height / 2);
				var endRadius = Math.hypot(
					Math.max(x, window.innerWidth - x),
					Math.max(y, window.innerHeight - y)
				);

				var transition = document.startViewTransition(function () {
					applyTheme(next);
				});

				transition.ready.then(function () {
					rootEl.animate(
						{
							clipPath: [
								'circle(0px at ' + x + 'px ' + y + 'px)',
								'circle(' + endRadius + 'px at ' + x + 'px ' + y + 'px)'
							]
						},
						{
							duration: 420,
							easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
							pseudoElement: '::view-transition-new(root)'
						}
					);
				}).catch(function () {
					// Ignore interrupted transitions from rapid toggling.
				});
				return;
			}

			rootEl.classList.add('neon-theme-switching');
			applyTheme(next);
			window.clearTimeout(switchTimer);
			switchTimer = window.setTimeout(function () {
				rootEl.classList.remove('neon-theme-switching');
			}, 360);
		});

		if (mediaDark) {
			var onSchemeChange = function () {
				syncThemeToggle();
			};
			if (typeof mediaDark.addEventListener === 'function') {
				mediaDark.addEventListener('change', onSchemeChange);
			} else if (typeof mediaDark.addListener === 'function') {
				mediaDark.addListener(onSchemeChange);
			}
		}

		syncThemeToggle();
		themeToggle.hidden = false;
	}

	// 6. Single-post reading progress hairline overlaid on top ink border.
	var progressBar = document.querySelector('.neon-reading-progress-bar');
	var progressTarget = document.querySelector('.single-essay .neon-prose') || document.querySelector('.single-essay');
	if (progressBar && progressTarget) {
		var progressTicking = false;
		var updateReadingProgress = function () {
			var rect = progressTarget.getBoundingClientRect();
			var targetTop = rect.top + window.scrollY;
			var targetBottom = targetTop + rect.height;
			var start = Math.max(0, targetTop - window.innerHeight * 0.2);
			var end = Math.max(start + 1, targetBottom - window.innerHeight * 0.72);
			var ratio = (window.scrollY - start) / (end - start);
			if (window.scrollY <= 2) {
				ratio = 0;
			} else {
				ratio = Math.max(0, Math.min(1, ratio));
			}
			progressBar.style.transform = 'scaleX(' + ratio.toFixed(4) + ')';
		};

		var scheduleProgress = function () {
			if (!progressTicking) {
				progressTicking = true;
				window.requestAnimationFrame(function () {
					updateReadingProgress();
					progressTicking = false;
				});
			}
		};

		window.addEventListener('scroll', scheduleProgress, { passive: true });
		window.addEventListener('resize', scheduleProgress, { passive: true });
		updateReadingProgress();
	}

	// 7. Code block copy button & optional language specimen header.
	var copyLabel = document.body.getAttribute('data-neon-copy') || 'Copy';
	var copiedLabel = document.body.getAttribute('data-neon-copied') || 'Copied';
	var failedLabel = document.body.getAttribute('data-neon-copy-failed') || 'Copy failed';

	document.querySelectorAll('.neon-prose pre').forEach(function (pre) {
		if (pre.closest('.neon-code-block')) {
			return;
		}
		var code = pre.querySelector('code');
		var rawText = (code ? code.textContent : pre.textContent) || '';
		if (!rawText.trim()) {
			return;
		}

		var wrapper = pre.parentElement && pre.parentElement.classList.contains('highlight')
			? pre.parentElement
			: null;
		if (!wrapper) {
			wrapper = document.createElement('div');
			pre.parentNode.insertBefore(wrapper, pre);
			wrapper.appendChild(pre);
		}
		wrapper.classList.add('neon-code-block');

		var lang = (wrapper.getAttribute('data-lang') || pre.getAttribute('data-lang') || (code && code.getAttribute('data-lang')) || '').trim();
		if (!lang) {
			var clsSource = ((code ? code.className : '') + ' ' + pre.className);
			var langMatch = clsSource.match(/(?:^|\s)(?:language|lang)-([a-z0-9+#._-]+)/i);
			if (langMatch && langMatch[1] && langMatch[1].toLowerCase() !== 'plaintext' && langMatch[1].toLowerCase() !== 'text') {
				lang = langMatch[1];
			}
		}

		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'neon-code-copy';
		btn.textContent = copyLabel;
		btn.setAttribute('aria-label', copyLabel);

		var resetTimer;
		btn.addEventListener('click', async function () {
			var textToCopy = ((code ? code.textContent : pre.textContent) || '').replace(/\n$/, '');
			var ok = await copyText(textToCopy);
			btn.textContent = ok ? copiedLabel : failedLabel;
			btn.classList.toggle('is-copied', ok);
			window.clearTimeout(resetTimer);
			resetTimer = window.setTimeout(function () {
				btn.textContent = copyLabel;
				btn.classList.remove('is-copied');
			}, 2000);
		});

		if (lang) {
			wrapper.classList.add('has-lang');
			var header = document.createElement('div');
			header.className = 'neon-code-header';
			var langEl = document.createElement('span');
			langEl.className = 'neon-code-lang';
			langEl.textContent = lang;
			header.appendChild(langEl);
			header.appendChild(btn);
			wrapper.insertBefore(header, wrapper.firstChild);
		} else {
			wrapper.appendChild(btn);
		}
	});

	// 8. Minimal editorial image lightbox (<dialog>) for prose, image links & plate photography.
	var imagePathRe = /\.(?:avif|webp|png|jpe?g|gif|svg)(?:![^/]+|!\/both\/\d+x\d+(?:\/[^/]+)*)?$/i;
	var zoomItems = [];
	var supportsModal = typeof HTMLDialogElement !== 'undefined' && typeof HTMLDialogElement.prototype.showModal === 'function';
	var zoomCandidates = supportsModal
		? document.querySelectorAll('.neon-prose img, .neon-prose a[href], .single-plate img, .wide-page-plate img, .gears-plate img')
		: [];
	var zoomLabel = document.body.getAttribute('data-neon-zoom') || 'View larger image';
	var imageFailedLabel = document.body.getAttribute('data-neon-image-failed') || 'Image could not be loaded.';

	function isImageLink(link) {
		if (!link || !link.href) {
			return false;
		}
		if (link.target || link.hasAttribute('data-no-zoom') || link.hasAttribute('download')) {
			return false;
		}
		var protocol = (link.protocol || '').toLowerCase();
		if (protocol !== 'http:' && protocol !== 'https:') {
			return false;
		}
		return imagePathRe.test(link.pathname || '');
	}

	function isUnmodifiedClick(event) {
		return !event.defaultPrevented && event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;
	}

	function bindZoomTrigger(trigger, index) {
		trigger.addEventListener('click', function (event) {
			if (!isUnmodifiedClick(event) || (trigger.tagName === 'A' && !isImageLink(trigger))) {
				return;
			}
			event.preventDefault();
			openLightbox(index, trigger);
		});
	}

	zoomCandidates.forEach(function (node) {
		if (node.tagName === 'A') {
			if (
				node.querySelector('img') ||
				node.closest('.neon-mixtape, .doulist-item, .doulist-post, .avatar, .wp-lightbox-container, .page-links, .neon-code-block') ||
				!isImageLink(node)
			) {
				return;
			}

			var linkCaption = (node.getAttribute('title') || node.textContent || '').trim();
			var linkIndex = zoomItems.length;

			zoomItems.push({
				img: null,
				link: node,
				src: node.href,
				alt: linkCaption,
				caption: linkCaption
			});

			node.classList.add('neon-zoom-link');
			if (!node.getAttribute('aria-label') && !node.textContent.trim()) {
				node.setAttribute('aria-label', linkCaption ? zoomLabel + ': ' + linkCaption : zoomLabel);
			}

			bindZoomTrigger(node, linkIndex);
			return;
		}

		var img = node;
		if (img.hasAttribute('data-no-zoom') || img.closest('.neon-mixtape, .doulist-item, .doulist-post, .avatar, .wp-lightbox-container')) {
			return;
		}
		var parentLink = img.closest('a[href]');
		var fullSrc = '';
		if (parentLink) {
			if (parentLink.dataset.neonZoomBound === '1' || !isImageLink(parentLink)) {
				return;
			}
			fullSrc = parentLink.href;
		}
		var w = img.naturalWidth || img.getAttribute('width') || img.clientWidth || 0;
		if (!parentLink && w > 0 && Number(w) < 96) {
			return;
		}

		var figure = img.closest('figure');
		var captionEl = figure ? figure.querySelector('figcaption, .wp-caption-text') : null;
		var caption = (captionEl ? captionEl.textContent : img.getAttribute('alt') || '').trim();
		var itemIndex = zoomItems.length;

		zoomItems.push({
			img: img,
			link: parentLink,
			src: fullSrc || img.currentSrc || img.src,
			alt: img.getAttribute('alt') || '',
			caption: caption
		});

		var accessibleLabel = caption ? zoomLabel + ': ' + caption : zoomLabel;
		var trigger = parentLink;

		img.classList.add('neon-zoomable');
		if (parentLink) {
			parentLink.dataset.neonZoomBound = '1';
			parentLink.classList.add('neon-zoom-link');
			if (!parentLink.getAttribute('aria-label') && !parentLink.textContent.trim() && !(img.getAttribute('alt') || '').trim()) {
				parentLink.setAttribute('aria-label', accessibleLabel);
			}
		} else {
			var mediaEl = img.parentElement && img.parentElement.tagName === 'PICTURE' ? img.parentElement : img;
			var btnTrigger = document.createElement('button');
			btnTrigger.type = 'button';
			btnTrigger.className = 'neon-zoom-trigger';
			btnTrigger.setAttribute('aria-label', accessibleLabel);
			mediaEl.parentNode.insertBefore(btnTrigger, mediaEl);
			btnTrigger.appendChild(mediaEl);
			trigger = btnTrigger;
		}

		bindZoomTrigger(trigger, itemIndex);
	});

	var lightboxDialog = null;
	var lightboxImg = null;
	var lightboxError = null;
	var lightboxOriginal = null;
	var lightboxStatus = null;
	var lightboxMeta = null;
	var lightboxCaption = null;
	var lightboxNav = null;
	var lightboxCount = null;
	var lightboxIndex = 0;
	var lightboxOpener = null;

	function ensureLightbox() {
		if (lightboxDialog) {
			return lightboxDialog;
		}
		var closeText = document.body.getAttribute('data-neon-close') || 'Close';
		var prevLabel = document.body.getAttribute('data-neon-prev') || 'Previous image';
		var nextLabel = document.body.getAttribute('data-neon-next') || 'Next image';

		var dialog = document.createElement('dialog');
		dialog.className = 'neon-lightbox';
		dialog.setAttribute('aria-label', closeText);

		var closeBtn = document.createElement('button');
		closeBtn.type = 'button';
		closeBtn.className = 'neon-lightbox-close';
		closeBtn.textContent = closeText;
		closeBtn.addEventListener('click', function () {
			dialog.close();
		});

		var stage = document.createElement('div');
		stage.className = 'neon-lightbox-stage';

		var img = document.createElement('img');
		img.className = 'neon-lightbox-img';
		img.alt = '';

		var error = document.createElement('div');
		error.className = 'neon-lightbox-error';
		error.hidden = true;

		var errorMessage = document.createElement('p');
		errorMessage.className = 'neon-lightbox-error-message';
		errorMessage.textContent = imageFailedLabel;
		errorMessage.setAttribute('aria-hidden', 'true');

		var original = document.createElement('a');
		original.className = 'neon-lightbox-original';
		original.textContent = document.body.getAttribute('data-neon-open-original') || 'Open original image';
		original.hidden = true;
		original.addEventListener('click', function (event) {
			if (isUnmodifiedClick(event)) {
				dialog.close();
			}
		});
		error.appendChild(errorMessage);
		error.appendChild(original);

		var status = document.createElement('p');
		status.className = 'screen-reader-text';
		status.setAttribute('role', 'status');

		var meta = document.createElement('div');
		meta.className = 'neon-lightbox-meta';

		var caption = document.createElement('p');
		caption.className = 'neon-lightbox-caption';

		var nav = document.createElement('div');
		nav.className = 'neon-lightbox-nav';

		var prevBtn = document.createElement('button');
		prevBtn.type = 'button';
		prevBtn.className = 'neon-lightbox-btn';
		prevBtn.setAttribute('aria-label', prevLabel);
		prevBtn.innerHTML = '<svg viewBox="0 0 16 16" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.45" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13.5 8h-11M7 3.5L2.5 8 7 12.5"/></svg>';
		prevBtn.addEventListener('click', function () {
			showLightboxItem(lightboxIndex - 1);
		});

		var count = document.createElement('span');
		count.className = 'neon-lightbox-count';

		var nextBtn = document.createElement('button');
		nextBtn.type = 'button';
		nextBtn.className = 'neon-lightbox-btn';
		nextBtn.setAttribute('aria-label', nextLabel);
		nextBtn.innerHTML = '<svg viewBox="0 0 16 16" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.45" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 8h11M9 3.5L13.5 8 9 12.5"/></svg>';
		nextBtn.addEventListener('click', function () {
			showLightboxItem(lightboxIndex + 1);
		});

		nav.appendChild(prevBtn);
		nav.appendChild(count);
		nav.appendChild(nextBtn);
		meta.appendChild(caption);
		meta.appendChild(nav);
		stage.appendChild(img);
		stage.appendChild(error);
		stage.appendChild(meta);
		dialog.appendChild(closeBtn);
		dialog.appendChild(stage);
		dialog.appendChild(status);

		dialog.addEventListener('click', function (event) {
			if (event.target === dialog || event.target === lightboxImg) {
				dialog.close();
			}
		});

		dialog.addEventListener('keydown', function (event) {
			if (zoomItems.length > 1) {
				if (event.key === 'ArrowLeft') {
					event.preventDefault();
					showLightboxItem(lightboxIndex - 1);
				} else if (event.key === 'ArrowRight') {
					event.preventDefault();
					showLightboxItem(lightboxIndex + 1);
				}
			}
		});

		dialog.addEventListener('close', function () {
			if (dialog.open) {
				return;
			}
			document.body.classList.remove('neon-lightbox-open');
			if (lightboxOpener && typeof lightboxOpener.focus === 'function') {
				lightboxOpener.focus({ preventScroll: true });
			}
			lightboxOpener = null;
		});

		document.body.appendChild(dialog);
		lightboxDialog = dialog;
		lightboxImg = img;
		lightboxError = error;
		lightboxOriginal = original;
		lightboxStatus = status;
		lightboxMeta = meta;
		lightboxCaption = caption;
		lightboxNav = nav;
		lightboxCount = count;
		return dialog;
	}

	function showLightboxItem(index) {
		if (zoomItems.length === 0) {
			return;
		}
		lightboxIndex = (index + zoomItems.length) % zoomItems.length;
		var item = zoomItems[lightboxIndex];
		var src = item.link ? item.link.href : (item.img ? (item.img.currentSrc || item.img.src || item.src) : item.src);

		if (lightboxError.contains(document.activeElement)) {
			lightboxDialog.querySelector('.neon-lightbox-close').focus({ preventScroll: true });
		}
		lightboxError.hidden = true;
		lightboxOriginal.hidden = true;
		lightboxOriginal.removeAttribute('href');
		lightboxStatus.textContent = '';

		// Each item has its own request and event target, including when the modal is reopened.
		var img = document.createElement('img');
		img.className = 'neon-lightbox-img';
		img.alt = item.alt;
		var showError = function () {
			img.hidden = true;
			if (/^https?:\/\//i.test(src)) {
				lightboxOriginal.href = src;
				lightboxOriginal.hidden = false;
			}
			lightboxError.hidden = false;
			lightboxStatus.textContent = imageFailedLabel;
		};
		img.addEventListener('error', function () {
			if (img === lightboxImg && lightboxDialog.open) {
				showError();
			}
		});
		lightboxImg.replaceWith(img);
		lightboxImg = img;
		if (src) {
			img.src = src;
		} else {
			showError();
		}

		var hasCaption = Boolean(item.caption);
		lightboxCaption.textContent = item.caption;
		lightboxCaption.hidden = !hasCaption;

		var hasMultiple = zoomItems.length > 1;
		lightboxNav.hidden = !hasMultiple;
		if (hasMultiple) {
			var pad = function (n) { return n < 10 ? '0' + n : String(n); };
			lightboxCount.textContent = pad(lightboxIndex + 1) + ' / ' + pad(zoomItems.length);
		}
		lightboxMeta.hidden = !hasCaption && !hasMultiple;
	}

	function openLightbox(index, opener) {
		var dialog = ensureLightbox();
		showLightboxItem(index);
		if (!dialog.open) {
			lightboxOpener = opener || document.activeElement;
			dialog.showModal();
			dialog.scrollTop = 0;
			document.body.classList.add('neon-lightbox-open');
		}
	}
})();
