(function () {
	'use strict';

	function sortTbody(tbody, col) {
		var switching = true;
		var dir = 'asc';
		var switchcount = 0;

		while (switching) {
			switching = false;
			var rows = tbody.rows;
			var i;
			for (i = 0; i < (rows.length - 1); i++) {
				var shouldSwitch = false;
				var x = rows[i].getElementsByTagName('TD')[col];
				var y = rows[i + 1].getElementsByTagName('TD')[col];
				if (!x || !y) {
					continue;
				}
				var xVal = x.innerHTML.toLowerCase();
				var yVal = y.innerHTML.toLowerCase();
				if (dir === 'asc') {
					if (xVal > yVal) {
						shouldSwitch = true;
						break;
					}
				} else if (xVal < yVal) {
					shouldSwitch = true;
					break;
				}
			}
			if (shouldSwitch) {
				rows[i].parentNode.insertBefore(rows[i + 1], rows[i]);
				switching = true;
				switchcount++;
			} else if (switchcount === 0 && dir === 'asc') {
				dir = 'desc';
				switching = true;
			}
		}
	}

	document.addEventListener('click', function (e) {
		var th = e.target.closest('th.dp-sortable-th');
		if (!th) {
			return;
		}
		var table = th.closest('table');
		if (!table || !table.tBodies.length) {
			return;
		}
		var col = Array.prototype.indexOf.call(th.parentNode.children, th);
		if (col < 0) {
			return;
		}
		sortTbody(table.tBodies[0], col);
	});
})();
jQuery(function ($) {
	var $list = $('#dp-curriculum-sortable');
	if (!$list.length || !$.isFunction($.fn.sortable)) {
		return;
	}

	$list.sortable({
		handle: '.dp-drag-handle',
		update: function () {
			var order = $(this).sortable('toArray', {
				attribute: 'data-id'
			});
			var nonce = (window.dpLmsAdmin && window.dpLmsAdmin.reorderNonce) ? window.dpLmsAdmin.reorderNonce : '';
			var ajaxUrl = (window.dpLmsAdmin && window.dpLmsAdmin.ajaxUrl) ? window.dpLmsAdmin.ajaxUrl : window.ajaxurl;

			$.post(ajaxUrl, {
				action: 'dp_lms_reorder_modules',
				order: order,
				security: nonce
			});
		}
	});
});
jQuery(function ($) {
	var cfg = window.dpLmsAdmin || {};

	$('#upload_pdf_button').on('click', function (e) {
		e.preventDefault();
		if (typeof wp === 'undefined' || !wp.media) {
			return;
		}
		var frame = wp.media({
			title: cfg.pdfTitle || '',
			button: { text: cfg.pdfButton || '' },
			multiple: false,
			library: { type: 'application/pdf' }
		}).on('select', function () {
			var attachment = frame.state().get('selection').first().toJSON();
			$('#m_url').val(attachment.url);
		}).open();
	});

	$('#q_type_selector_module').on('change', function () {
		var val = $(this).val();
		if (val === 'fill_blank') {
			$('#options_section_module').hide();
			$('#answer_hint_module').text(cfg.hintFillBlank || '');
		} else if (val === 'true_false') {
			$('#options_section_module').show();
			$('#options_hint_module').html(cfg.hintTfOptions || '');
			$('#answer_hint_module').html(cfg.hintTfAnswer || '');
		} else if (val === 'multiple_choice') {
			$('#options_section_module').show();
			$('#options_hint_module').text(cfg.hintMcOptions || '');
			$('#answer_hint_module').html(cfg.hintMcAnswer || '');
		} else {
			$('#options_section_module').show();
			$('#options_hint_module').text(cfg.hintDefaultOptions || '');
			$('#answer_hint_module').text(cfg.hintDefaultAnswer || '');
		}
	});
});
jQuery(function ($) {
	var cfg = window.dpLmsAdmin || {};
	var $type = $('#q_type_selector');
	if (!$type.length) {
		return;
	}

	function updateQuestionHints() {
		var val = $type.val();
		if (val === 'fill_blank') {
			$('#options_section').hide();
		} else {
			$('#options_section').show();
		}
		if (val === 'true_false') {
			$('#options_hint').html(cfg.qHintTfOptions || '');
		} else if (val === 'single_choice' || val === 'multiple_choice') {
			$('#options_hint').html(cfg.qHintChoiceOptions || '');
		}
		if (val === 'multiple_choice') {
			$('#answer_hint').html(cfg.qHintMcAnswer || '');
		} else if (val === 'true_false') {
			$('#answer_hint').html(cfg.qHintTfAnswer || '');
		} else if (val === 'fill_blank') {
			$('#answer_hint').html(cfg.qHintFillAnswer || '');
		} else {
			$('#answer_hint').html(cfg.qHintDefaultAnswer || '');
		}
	}

	$type.on('change', updateQuestionHints);
});
document.addEventListener('click', function (e) {
	var link = e.target.closest('a.dp-btn-delete, a.dp-delete-btn, input.dp-delete-btn, button.dp-delete-btn');
	if (!link) {
		return;
	}
	var msg = link.getAttribute('data-dp-confirm');
	if (!msg) {
		msg = 'Delete this item?';
	}
	if (!window.confirm(msg)) {
		e.preventDefault();
	}
});
jQuery(function ($) {
	$(document).on('click', '.js-dp-accordion-header', function () {
		$(this).next('.dp-accordion-grid').toggleClass('dp-accordion-open');
	});
	$(document).on('click', '.js-dp-student-row', function () {
		$(this).next('.dp-student-detail').slideToggle(150);
	});
	$(document).on('click', '.js-dp-student-master', function (e) {
		if ($(e.target).closest('a[href], button, input, select, textarea, form').length) {
			return;
		}
		var id = $(this).attr('data-dp-student-drill');
		if (!id) {
			return;
		}
		$('#dp-drilldown-row-' + id).toggleClass('is-open');
	});
});