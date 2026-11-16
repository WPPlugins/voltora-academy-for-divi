window.ajaxurl = (typeof window.dpLmsRegister === 'object' && window.dpLmsRegister && window.dpLmsRegister.ajaxUrl)
	? window.dpLmsRegister.ajaxUrl
	: (window.ajaxurl || '');

jQuery(document).ready(function ($) {
	var ajaxUrl = '';
	if (typeof window.dpLmsRegister === 'object' && window.dpLmsRegister && window.dpLmsRegister.ajaxUrl) {
		ajaxUrl = window.dpLmsRegister.ajaxUrl;
	} else if (typeof window.ajaxurl === 'string') {
		ajaxUrl = window.ajaxurl;
	}

	$('.dp-lms-auth-tab').on('click', function () {
		var target = $(this).attr('data-tab');
		$('.dp-lms-auth-form-wrapper').each(function () {
			$(this).toggle($(this).attr('data-form') === target);
		});
		$('.dp-lms-auth-tab').removeClass('active');
		$(this).addClass('active');
	});

	$('#dp-lms-login-ajax-form').on('submit', function (e) {
		e.preventDefault();
		var fd = new FormData(this);
		fd.append('action', 'voltora_ajax_login');

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: fd,
			processData: false,
			contentType: false,
			success: function (response) {
				if (response.success && response.data && response.data.redirect) {
					window.location.href = response.data.redirect;
				} else {
					alert((response.data && response.data.message) || 'Login failed');
				}
			},
			error: function () {
				alert('Connection error');
			}
		});
	});

	$('#dp-lms-register-ajax-form').on('submit', function (e) {
		e.preventDefault();

		var form = $(this);
		var submitButton = $('#register-submit-btn');
		var originalText = submitButton.html();

		submitButton.prop('disabled', true).html('Processing...');

		var formData = new FormData(form[0]);
		formData.append('action', 'dp_lms_submit_registration');

		$.ajax({
			url: ajaxUrl,
			type: 'POST',
			data: formData,
			processData: false,
			contentType: false,
			success: function (response) {
				submitButton.prop('disabled', false).html(originalText);
				form.find('input, select, textarea').removeAttr('aria-invalid').removeClass('dp-field-error');
				form.siblings('.voltora-validation-error-notice, .voltora-validation-success-notice').remove();

				if (response.success) {
					var notice = $('<div class="voltora-validation-success-notice" role="alert" aria-live="assertive" tabindex="-1">' + response.data.message + '</div>');
					form.before(notice);
					notice.trigger('focus');
					setTimeout(function () {
						window.location.href = response.data.redirect;
					}, 2000);
				} else {
					var errorMsg = (typeof response.data === 'string') ? response.data : 'Registration validation failed. Please check form inputs.';

					if (typeof response.data === 'object' && response.data !== null) {
						$.each(response.data, function (fieldKey, message) {
							var $field = form.find('[name="' + fieldKey + '"]');
							if ($field.length) {
								$field.attr('aria-invalid', 'true').addClass('dp-field-error');
							}
						});
					}

					var notice = $('<div class="voltora-validation-error-notice" role="alert" aria-live="assertive" tabindex="-1">' + errorMsg + '</div>');
					form.before(notice);
					notice.trigger('focus');
				}
			},
			error: function () {
				submitButton.prop('disabled', false).html(originalText);
				form.siblings('.voltora-validation-error-notice, .voltora-validation-success-notice').remove();
				var notice = $('<div class="voltora-validation-error-notice" role="alert" aria-live="assertive" tabindex="-1">Network communication failure. Please verify connection metrics.</div>');
				form.before(notice);
				notice.trigger('focus');
			}
		});
	});

	// Exclusive Accordion Management Layer for Course Curriculum Cards
	var $accordionWrappers = $('.dp-lms-portal-details-wrapper');
	$accordionWrappers.on('click', 'summary', function (e) {
		var $currentDetails = $(this).parent('details');
		if (!$currentDetails.attr('open')) {
			$accordionWrappers.not($currentDetails).removeAttr('open');
		}
	});
	// Registration Form Input Non-Blocking Background Persistence Engine
	var registrationSyncTimeout;
	$('#dp-lms-register-ajax-form').on('input change', 'input, select, textarea', function () {
		var $inputField = $(this);
		var formInstance = $('#dp-lms-register-ajax-form');

		// Skip confidential parameters to ensure data integrity
		if ($inputField.attr('type') === 'password') {
			return;
		}

		clearTimeout(registrationSyncTimeout);
		registrationSyncTimeout = setTimeout(function () {
			var serializedDraft = formInstance.serializeArray();
			serializedDraft.push({ name: 'action', value: 'dp_lms_persist_registration_draft' });

			$.ajax({
				url: ajaxUrl,
				type: 'POST',
				data: serializedDraft,
				dataType: 'json',
				success: function (response) {
					// Silent background preservation update loop
				}
			});
		}, 1500);
	});
	// Course catalog: category filter + title sort (client-side)
	(function () {
		var $cat = $('#dp-lms-filter-category');
		var $sort = $('#dp-lms-filter-sort');
		// Fallback if ids were not deployed yet
		if (!$cat.length) {
			$cat = $('.dp-lms-marketplace-filters select.dp-lms-filter-select').eq(0);
		}
		if (!$sort.length) {
			$sort = $('.dp-lms-marketplace-filters select.dp-lms-filter-select').eq(1);
		}
		var $grid = $('.dp-lms-courses-grid').first();
		if (!$grid.length || !$cat.length) {
			return;
		}

		function applyCatalogFilters() {
			var catVal = String($cat.val() || '0');
			var sortVal = $sort.length ? String($sort.val() || 'title_asc') : 'title_asc';
			var $cards = $grid.find('.dp-lms-course-card');

			$cards.each(function () {
				var $card = $(this);
				var cardCat = String($card.attr('data-category') || '0');
				var show = (catVal === '0' || catVal === '' || catVal === cardCat);
				$card.toggleClass('dp-lms-card-is-hidden', !show);
				// Clear any leftover inline display from older JS
				$card.css('display', '');
			});

			var visible = $grid.find('.dp-lms-course-card').not('.dp-lms-card-is-hidden').get();
			visible.sort(function (a, b) {
				var ta = String($(a).attr('data-title') || $(a).find('h3').first().text() || '').toLowerCase();
				var tb = String($(b).attr('data-title') || $(b).find('h3').first().text() || '').toLowerCase();
				if (ta < tb) {
					return sortVal === 'title_desc' ? 1 : -1;
				}
				if (ta > tb) {
					return sortVal === 'title_desc' ? -1 : 1;
				}
				return 0;
			});
			$.each(visible, function (_, el) {
				$grid.append(el);
			});
		}

		$cat.off('change.dpLmsCatalog').on('change.dpLmsCatalog', applyCatalogFilters);
		if ($sort.length) {
			$sort.off('change.dpLmsCatalog').on('change.dpLmsCatalog', applyCatalogFilters);
		}
	})();
});