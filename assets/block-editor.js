(function (wp) {
	'use strict';

	if (!wp || !wp.blocks || !wp.element || !wp.blockEditor) {
		return;
	}

	var el = wp.element.createElement;
	var registerBlockType = wp.blocks.registerBlockType;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var select = wp.data && wp.data.select;

	registerBlockType('dmpp/autokit-widget', {
		title: 'AutoKit Widget',
		description: 'Overrides the default Materials section placement for the AutoKit widget ([my_autokit_widget]).',
		category: 'widgets',
		icon: 'cart',
		supports: {
			multiple: false,
			html: false
		},
		edit: function () {
			var blockProps = useBlockProps({
				style: {
					padding: '12px 16px',
					border: '1px solid #c3c4c7',
					borderLeft: '4px solid #2271b1',
					borderRadius: '4px',
					backgroundColor: '#f6f7f7',
					fontSize: '13px',
					lineHeight: '1.5'
				}
			});

			var hasDuplicate = false;
			if (select) {
				var editorSelect = select('core/editor');
				var blockEditorSelect = select('core/block-editor');
				if (blockEditorSelect && blockEditorSelect.getBlocks) {
					var blocks = blockEditorSelect.getBlocks();
					var widgetCount = 0;
					var shortcodeCount = 0;
					blocks.forEach(function (b) {
						if (b.name === 'dmpp/autokit-widget') {
							widgetCount += 1;
						}
						if (b.attributes && typeof b.attributes.text === 'string' && b.attributes.text.indexOf('[my_autokit_widget]') !== -1) {
							shortcodeCount += 1;
						}
						if (b.attributes && typeof b.attributes.content === 'string' && b.attributes.content.indexOf('[my_autokit_widget]') !== -1) {
							shortcodeCount += 1;
						}
					});
					if (widgetCount > 1 || shortcodeCount > 0) {
						hasDuplicate = true;
					}
				} else if (editorSelect && editorSelect.getEditedPostContent) {
					var raw = editorSelect.getEditedPostContent() || '';
					if (raw.indexOf('[my_autokit_widget]') !== -1) {
						hasDuplicate = true;
					}
				}
			}

			var children = [
				el(
					'div',
					{ key: 'title', style: { fontWeight: '600', color: '#1d2327', marginBottom: '2px' } },
					'AutoKit Widget Placement'
				),
				el(
					'div',
					{ key: 'desc', style: { color: '#50575e', fontSize: '12px' } },
					'The AutoKit materials cart will render here ([my_autokit_widget]), overriding the default Materials section placement.'
				)
			];

			if (hasDuplicate) {
				children.push(
					el(
						'div',
						{
							key: 'warn',
							style: {
								marginTop: '8px',
								padding: '6px 10px',
								backgroundColor: '#fcf9e8',
								borderLeft: '3px solid #dba617',
								color: '#3c434a',
								fontSize: '12px'
							}
						},
						'Warning: Another [my_autokit_widget] placement was detected in this post. Please keep only one placement.'
					)
				);
			}

			return el('div', blockProps, children);
		},
		save: function () {
			return null;
		}
	});
})(window.wp);
