window.markComplete = function (moduleId) {
	var cfg = window.dpLmsLesson || {};
	var btn = jQuery('#dp-mark-complete');
	if (!btn.length) {
		return;
	}

	var nextUrl = btn.attr('data-next-url') || cfg.nextUrl || '';

	btn.text(cfg.processing || '').prop('disabled', true);

	jQuery.post(cfg.ajaxUrl || window.ajaxurl, {
		action: 'dp_lms_mark_complete',
		module_id: moduleId,
		security: cfg.completeNonce || ''
	}, function (res) {
		if (res.success) {
			btn.text(cfg.saved || '');
			if (nextUrl) {
				setTimeout(function () {
					window.location.href = nextUrl;
				}, 800);
			}
		}
	});
};
jQuery(function () {
	var card = document.querySelector('.dp-lms-welcome-card[data-dp-welcome-redirect]');
	if (!card) {
		return;
	}
	var url = card.getAttribute('data-dp-welcome-redirect');
	if (!url) {
		return;
	}
	setTimeout(function () {
		window.location.href = url;
	}, 4500);
});
jQuery(function ($) {
	$('#dp-mark-complete').on('click', function () {
		var id = parseInt($(this).attr('data-module-id'), 10);
		if (id) {
			window.markComplete(id);
		}
	});
});
document.addEventListener('click', function (e) {
	if (e.target.closest('.dp-lms-history-back')) {
		window.history.back();
	}
});