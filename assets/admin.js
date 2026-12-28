(function () {
	'use strict';

	var jobPollTimer = null;

	function postAjax(action, nonce, extraParams) {
		var cfg = window.dmppAdminConfig || {};
		var ajaxUrl = cfg.ajaxUrl || window.ajaxurl || '/wp-admin/admin-ajax.php';
		var body = new URLSearchParams();
		body.set('action', action);
		body.set('nonce', nonce || '');

		if (extraParams) {
			Object.keys(extraParams).forEach(function (key) {
				body.set(key, extraParams[key]);
			});
		}

		return fetch(ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
			},
			body: body.toString()
		}).then(function (response) {
			return response.text().then(function (text) {
				try {
					return JSON.parse(text);
				} catch (e) {
					return {
						success: false,
						data: {
							message: cfg.errorText || 'Unable to complete the request. Please try again.'
						}
					};
				}
			});
		});
	}

	function setResult(el, statusClass, message) {
		if (!el) {
			return;
		}
		el.className = 'dmpp-connection-result ' + statusClass;
		el.textContent = message;
	}

	function renderCartStatusCell(cell, data) {
		var cfg = window.dmppAdminConfig || {};
		cell.textContent = '';
		var badge = document.createElement('span');

		if (data.status === 'assigned') {
			badge.className = 'dmpp-status-badge dmpp-status-assigned';
			var icon = document.createElement('span');
			icon.className = 'dashicons dashicons-yes-alt';
			icon.setAttribute('aria-hidden', 'true');
			badge.appendChild(icon);
			badge.appendChild(document.createTextNode(' ' + (cfg.assignedText || 'Assigned')));
			cell.appendChild(badge);
			return;
		}

		if (data.status === 'unapproved') {
			badge.className = 'dmpp-status-badge dmpp-status-unapproved';
			badge.textContent = cfg.unapprovedText || 'Not Onboarded';
			cell.appendChild(badge);
			return;
		}

		badge.className = 'dmpp-status-badge dmpp-status-unassigned';
		badge.textContent = cfg.unassignedText || 'Not Assigned';
		cell.appendChild(badge);
	}

	function handleTestConnection(button) {
		var cfg = window.dmppAdminConfig || {};
		var result = document.getElementById('dmpp-connection-result');
		button.disabled = true;
		setResult(result, 'is-loading', cfg.checkingText || 'Checking connection...');

		postAjax('dmpp_test_connection', cfg.nonce)
			.then(function (payload) {
				if (payload && payload.success && payload.data && payload.data.message) {
					setResult(result, 'is-success', payload.data.message);
				} else {
					var msg = payload && payload.data && payload.data.message
						? payload.data.message
						: (cfg.errorText || 'Connection check failed.');
					setResult(result, 'is-error', msg);
				}
			})
			.catch(function () {
				setResult(result, 'is-error', cfg.errorText || 'Connection check failed.');
			})
			.finally(function () {
				button.disabled = false;
			});
	}

	function handleCheckDuplicates(button) {
		var cfg = window.dmppAdminConfig || {};
		var result = document.getElementById('dmpp-duplicates-result');
		button.disabled = true;
		setResult(result, 'is-loading', cfg.checkingDupText || 'Scanning latest post...');

		postAjax('dmpp_check_duplicates', cfg.duplicatesNonce)
			.then(function (payload) {
				if (payload && payload.success && payload.data && payload.data.message) {
					setResult(result, 'is-success', payload.data.message);
				} else {
					var msg = payload && payload.data && payload.data.message
						? payload.data.message
						: (cfg.errorText || 'Check failed.');
					setResult(result, 'is-error', msg);
				}
			})
			.catch(function () {
				setResult(result, 'is-error', cfg.errorText || 'Check failed.');
			})
			.finally(function () {
				button.disabled = false;
			});
	}

	function handleCheckCartButton(button) {
		var cfg = window.dmppAdminConfig || {};
		var postId = button.getAttribute('data-post-id');
		var row = button.closest('tr');
		if (!postId || !row) {
			return;
		}

		var feedback = row.querySelector('.dmpp-row-feedback');
		var originalLabel = button.textContent;
		button.disabled = true;
		button.textContent = cfg.checkingCartText || 'Checking...';
		if (feedback) {
			feedback.className = 'dmpp-row-feedback is-loading';
			feedback.textContent = '';
		}

		postAjax('dmpp_check_cart_status', cfg.postsNonce, { post_id: postId })
			.then(function (payload) {
				if (!payload || !payload.success || !payload.data) {
					if (payload && payload.data && (payload.data.locked || payload.data.status === 'unapproved')) {
						window.location.reload();
						return;
					}
					var errMsg = payload && payload.data && payload.data.message
						? payload.data.message
						: (cfg.errorText || 'Check failed.');
					if (feedback) {
						feedback.className = 'dmpp-row-feedback is-error';
						feedback.textContent = errMsg;
					}
					button.disabled = false;
					button.textContent = originalLabel;
					return;
				}

				if (payload.data.status === 'unapproved' || payload.data.locked) {
					window.location.reload();
					return;
				}

				var statusCell = row.querySelector('.dmpp-cart-status-cell');
				if (statusCell) {
					renderCartStatusCell(statusCell, payload.data);
				}

				var actionsCell = row.querySelector('.dmpp-actions-cell');
				if (actionsCell) {
					var existingPreview = actionsCell.querySelector('.dmpp-preview-cart-link');
					if (payload.data.status === 'assigned' && payload.data.preview_url) {
						if (!existingPreview) {
							var link = document.createElement('a');
							link.className = 'button button-primary button-small dmpp-preview-cart-link';
							link.target = '_blank';
							link.rel = 'noopener noreferrer';
							link.textContent = cfg.previewText || 'Preview Cart';
							link.href = payload.data.preview_url;
							actionsCell.insertBefore(link, button);
						} else {
							existingPreview.href = payload.data.preview_url;
						}
					} else if (existingPreview) {
						existingPreview.remove();
					}
				}

				button.disabled = false;
				button.textContent = originalLabel;

				if (feedback && payload.data.message) {
					feedback.className = 'dmpp-row-feedback ' + (payload.data.status === 'assigned' ? 'is-success' : 'is-error');
					feedback.textContent = payload.data.message;
				}
			})
			.catch(function () {
				if (feedback) {
					feedback.className = 'dmpp-row-feedback is-error';
					feedback.textContent = cfg.errorText || 'Unable to complete the request. Please try again.';
				}
				button.disabled = false;
				button.textContent = originalLabel;
			});
	}

	function updateJobBanner(status, message) {
		var banner = document.getElementById('dmpp-cart-job-banner');
		var msgEl = document.getElementById('dmpp-cart-job-message');
		var dismissBtn = document.getElementById('dmpp-dismiss-cart-job');
		if (!banner || !msgEl) {
			return;
		}

		var stateClass = 'is-idle';
		if (status === 'running') {
			stateClass = 'is-running';
		} else if (status === 'completed') {
			stateClass = 'is-completed';
		} else if (status === 'stopped_unapproved') {
			stateClass = 'is-warning';
		} else if (status === 'error') {
			stateClass = 'is-error';
		}

		banner.className = 'dmpp-job-banner ' + stateClass;
		banner.setAttribute('data-job-status', status);
		msgEl.textContent = message || 'Click Check All to refresh cart statuses in the background.';

		if (dismissBtn) {
			dismissBtn.style.display = (status === 'completed' || status === 'stopped_unapproved') ? '' : 'none';
		}
	}

	function startJobPolling() {
		if (jobPollTimer) {
			return;
		}
		var cfg = window.dmppAdminConfig || {};
		jobPollTimer = setInterval(function () {
			postAjax('dmpp_cart_job_status', cfg.postsNonce)
				.then(function (payload) {
					if (!payload || !payload.success || !payload.data) {
						return;
					}
					var data = payload.data;
					updateJobBanner(data.status, data.message);
					if (data.status === 'completed' || data.status === 'stopped_unapproved') {
						clearInterval(jobPollTimer);
						jobPollTimer = null;
						window.location.reload();
					} else if (data.status === 'idle') {
						clearInterval(jobPollTimer);
						jobPollTimer = null;
						var btn = document.getElementById('dmpp-refresh-all-carts');
						if (btn) {
							btn.disabled = false;
						}
					}
				})
				.catch(function () {});
		}, 4000);
	}

	function handleRefreshAll(button) {
		var cfg = window.dmppAdminConfig || {};
		button.disabled = true;
		updateJobBanner('running', cfg.refreshingAllText || 'Starting background cart check...');

		postAjax('dmpp_refresh_all_carts', cfg.postsNonce)
			.then(function (payload) {
				if (payload && payload.success && payload.data) {
					var data = payload.data;
					if (data.status === 'running') {
						updateJobBanner('running', data.message);
						startJobPolling();
					} else if (data.status === 'completed' || data.status === 'stopped_unapproved') {
						updateJobBanner(data.status, data.message);
						window.location.reload();
					} else {
						updateJobBanner('idle', data.message || '');
						button.disabled = false;
					}
				} else {
					if (payload && payload.data && (payload.data.locked || payload.data.status === 'unapproved')) {
						window.location.reload();
						return;
					}
					var msg = payload && payload.data && payload.data.message
						? payload.data.message
						: (cfg.errorText || 'Unable to complete the request. Please try again.');
					updateJobBanner('error', msg);
					button.disabled = false;
				}
			})
			.catch(function () {
				updateJobBanner('error', cfg.errorText || 'Unable to complete the request. Please try again.');
				button.disabled = false;
			});
	}

	function handleDismissJob(button) {
		var cfg = window.dmppAdminConfig || {};
		button.disabled = true;
		postAjax('dmpp_dismiss_cart_job', cfg.postsNonce)
			.then(function () {
				updateJobBanner('idle', '');
			})
			.catch(function () {
				button.disabled = false;
			});
	}

	function handleCopyDiagnostics(copyBtn) {
		var cfg = window.dmppAdminConfig || {};
		var table = document.getElementById('dmpp-env-table');
		if (!table) {
			return;
		}

		var lines = [];
		var rows = table.querySelectorAll('tr');
		rows.forEach(function (row) {
			var th = row.querySelector('th');
			var td = row.querySelector('td');
			if (th && td) {
				lines.push(th.textContent.trim() + ': ' + td.textContent.trim());
			}
		});

		var payloadText = lines.join('\n');
		var originalText = copyBtn.textContent;
		var showCopied = function () {
			copyBtn.textContent = cfg.copiedText || 'Copied!';
			setTimeout(function () {
				copyBtn.textContent = originalText;
			}, 1800);
		};

		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(payloadText).then(showCopied).catch(function () {});
			return;
		}

		var tempArea = document.createElement('textarea');
		tempArea.value = payloadText;
		tempArea.setAttribute('readonly', '');
		tempArea.style.position = 'fixed';
		tempArea.style.opacity = '0';
		document.body.appendChild(tempArea);
		tempArea.select();
		try {
			if (document.execCommand('copy')) {
				showCopied();
			}
		} finally {
			document.body.removeChild(tempArea);
		}
	}

	document.addEventListener('DOMContentLoaded', function () {
		var banner = document.getElementById('dmpp-cart-job-banner');
		if (banner && banner.getAttribute('data-job-status') === 'running') {
			startJobPolling();
		}
	});

	document.addEventListener('click', function (event) {
		var target = event.target && event.target.closest ? event.target.closest('button') : null;
		if (!target) {
			return;
		}

		if (target.id === 'dmpp-test-connection') {
			handleTestConnection(target);
		} else if (target.id === 'dmpp-check-duplicates') {
			handleCheckDuplicates(target);
		} else if (target.classList.contains('dmpp-check-cart-btn')) {
			handleCheckCartButton(target);
		} else if (target.id === 'dmpp-refresh-all-carts') {
			handleRefreshAll(target);
		} else if (target.id === 'dmpp-dismiss-cart-job') {
			handleDismissJob(target);
		} else if (target.id === 'dmpp-copy-diagnostics') {
			handleCopyDiagnostics(target);
		}
	});
})();
