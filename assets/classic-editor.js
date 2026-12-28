(function () {
	'use strict';

	var cfg = window.dmppClassicEditorConfig || {};
	var shortcode = cfg.shortcode || '[my_autokit_widget]';

	function getEditorContent() {
		if (window.tinymce && window.tinymce.get('content') && !window.tinymce.get('content').isHidden()) {
			return window.tinymce.get('content').getContent({ format: 'raw' }) || '';
		}
		var textarea = document.getElementById('content');
		return textarea ? textarea.value : '';
	}

	function showWarning(message) {
		var existing = document.getElementById('dmpp-editor-placement-notice');
		if (!existing) {
			existing = document.createElement('div');
			existing.id = 'dmpp-editor-placement-notice';
			existing.className = 'notice notice-warning is-dismissible';
			existing.style.position = 'relative';
			var anchor = document.getElementById('wp-content-wrap') || document.getElementById('postdivrich');
			if (anchor && anchor.parentNode) {
				anchor.parentNode.insertBefore(existing, anchor);
			}
		}
		existing.innerHTML = '';

		var p = document.createElement('p');
		var strong = document.createElement('strong');
		strong.textContent = 'AutoKit Widget: ';
		p.appendChild(strong);
		p.appendChild(document.createTextNode(message));
		existing.appendChild(p);

		var dismissBtn = document.createElement('button');
		dismissBtn.type = 'button';
		dismissBtn.className = 'notice-dismiss';
		dismissBtn.innerHTML = '<span class="screen-reader-text">Dismiss this notice.</span>';
		dismissBtn.addEventListener('click', function () {
			if (existing.parentNode) {
				existing.parentNode.removeChild(existing);
			}
		});
		existing.appendChild(dismissBtn);

		if (existing.scrollIntoView) {
			existing.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
		}
	}

	function insertAtCursor() {
		if (window.tinymce && window.tinymce.get('content') && !window.tinymce.get('content').isHidden()) {
			window.tinymce.get('content').execCommand('mceInsertContent', false, shortcode);
			return;
		}
		var textarea = document.getElementById('content');
		if (!textarea) {
			return;
		}
		var start = textarea.selectionStart || 0;
		var end = textarea.selectionEnd || 0;
		var val = textarea.value;
		textarea.value = val.slice(0, start) + shortcode + val.slice(end);
		textarea.selectionStart = textarea.selectionEnd = start + shortcode.length;
		textarea.focus();
	}

	document.addEventListener('click', function (e) {
		var btn = e.target.closest('#dmpp-insert-widget-btn');
		if (!btn) {
			return;
		}
		e.preventDefault();

		var content = getEditorContent();
		if (content.indexOf(shortcode) !== -1 || content.indexOf('wp:dmpp/autokit-widget') !== -1) {
			showWarning(cfg.duplicateWarning || 'Only one [my_autokit_widget] shortcode can be inserted per post.');
			return;
		}

		insertAtCursor();
	});
})();
