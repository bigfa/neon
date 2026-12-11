(function ($) {
	'use strict';

	var field = document.querySelector('.neon-cat-cover-field');
	if (!field) {
		return;
	}

	var input = field.querySelector('#neon_category_cover');
	var form = input ? input.form : null;
	var originalValue = form && form.id === 'edittag' ? input.value : null;
	var preview = field.querySelector('.neon-cat-cover-preview');
	var img = preview ? preview.querySelector('img') : null;
	var selectBtn = field.querySelector('.neon-cat-cover-select');
	var removeBtn = field.querySelector('.neon-cat-cover-remove');
	var config = window.neonCategoryCover || {};
	var frame = null;

	function isAllowedUrl(url) {
		if (/[\u0000-\u001f\u007f\\<>"]/.test(url)) {
			return false;
		}
		if (/^\/(?!\/)/.test(url)) {
			return true;
		}
		if (!/^(?:https?:)?\/\/[^/?#]/i.test(url)) {
			return false;
		}
		try {
			return Boolean(new URL(url.indexOf('//') === 0 ? 'https:' + url : url).hostname);
		} catch (_error) {
			return false;
		}
	}

	function validateInput() {
		var url = input.value.trim();
		var valid = url === '' || isAllowedUrl(url);
		var unchanged = input.value === originalValue;
		input.setCustomValidity(valid || unchanged ? '' : (config.invalidUrl || 'Invalid URL.'));
		return valid ? url : '';
	}

	function validateSubmission(event) {
		validateInput();
		if (!input.reportValidity()) {
			event.preventDefault();
			event.stopImmediatePropagation();
		}
	}

	function syncPreview() {
		var url = validateInput();

		if (img && preview) {
			if (url) {
				img.src = url;
				preview.hidden = false;
			} else {
				img.removeAttribute('src');
				preview.hidden = true;
			}
		}

		if (removeBtn) {
			removeBtn.hidden = input.value.trim() === '';
		}
	}

	if (img && preview) {
		img.addEventListener('error', function () {
			preview.hidden = true;
		});
		img.addEventListener('load', function () {
			if (input && isAllowedUrl(input.value.trim())) {
				preview.hidden = false;
			}
		});
	}

	if (input) {
		input.addEventListener('input', syncPreview);
		validateInput();
	}
	if (form) {
		form.addEventListener('submit', validateSubmission);
		if (form.id === 'addtag') {
			// WordPress starts the AJAX request from a click handler before native form validation.
			var submit = form.querySelector('#submit');
			if (submit) {
				submit.addEventListener('click', validateSubmission, true);
			}
		}
	}

	if (selectBtn) {
		selectBtn.addEventListener('click', function (event) {
			event.preventDefault();

			if (!window.wp || !window.wp.media) {
				return;
			}

			if (!frame) {
				frame = window.wp.media({
					title: config.title || 'Select category cover',
					button: {
						text: config.button || 'Use as cover'
					},
					library: {
						type: 'image'
					},
					multiple: false
				});

				frame.on('select', function () {
					var selection = frame.state().get('selection').first();
					if (!selection) {
						return;
					}
					var data = selection.toJSON();
					if (data && data.url && input) {
						input.value = data.url;
							syncPreview();
					}
				});
			}

			frame.open();
		});
	}

	if (input && removeBtn) {
		removeBtn.addEventListener('click', function (event) {
			event.preventDefault();
			input.value = '';
			syncPreview();
		});
	}

	// Reset custom fields cleanly after WordPress adds a category via AJAX on edit-tags.php.
	if ($ && form && form.id === 'addtag') {
		$(document).ajaxSuccess(function (_event, xhr, settings) {
			if (!settings || typeof settings.data !== 'string') {
				return;
			}
			var params = new URLSearchParams(settings.data);
			if (params.get('action') !== 'add-tag' || params.get('taxonomy') !== 'category') {
				return;
			}

			var xml = xhr && xhr.responseXML;
			if (!xml || !xml.documentElement || xml.documentElement.localName !== 'wp_ajax' || xml.querySelector('wp_error')) {
				return;
			}
			var taxonomy = xml.querySelector('wp_ajax > response > taxonomy > supplemental > parents');
			var termId = xml.querySelector('wp_ajax > response > term > supplemental > term_id');
			if (!taxonomy || !termId || !/^[1-9][0-9]*$/.test(termId.textContent.trim())) {
				return;
			}

			input.value = '';
			syncPreview();
			var cardBox = form.querySelector('#neon_category_card');
			if (cardBox) {
				cardBox.checked = false;
			}
		});
	}
})(window.jQuery);
