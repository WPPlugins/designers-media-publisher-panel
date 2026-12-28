(function () {
	'use strict';

	var cfg = window.dmppTrackerConfig;
	if (!cfg || !cfg.postId || !cfg.ajaxUrl) {
		return;
	}

	function sendAjaxSignal(actionName) {
		var body = new URLSearchParams();
		body.set('action', actionName);
		body.set('post_id', String(cfg.postId));
		if (cfg.nonce) {
			body.set('nonce', cfg.nonce);
		}

		if (navigator.sendBeacon) {
			navigator.sendBeacon(cfg.ajaxUrl, body);
			return;
		}

		if (window.fetch) {
			fetch(cfg.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				keepalive: true,
				headers: {
					'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
				},
				body: body.toString()
			}).catch(function () {});
		}
	}

	document.addEventListener('DOMContentLoaded', function () {
		sendAjaxSignal('dmpp_track_load');
	});
})();
