(function ($) {
	'use strict';

	function refreshCaptcha($wrap, focus) {
		var url = $wrap.data('ajax');
		if (!url) {
			return $.Deferred().reject().promise();
		}

		$wrap.addClass('akprotect-loading');

		return $.ajax({
			url: url,
			method: 'GET',
			dataType: 'json',
			cache: false
		}).done(function (resp) {
			if (!resp || !resp.ok) {
				return;
			}
			$wrap.find('[data-role="question"]').text(resp.question);
			$wrap.find('[data-role="id"]').val(resp.id);
			$wrap.find('.akprotect-input').val('');
			if (focus !== false) {
				$wrap.find('.akprotect-input').focus();
			}
			syncFormState($wrap.closest('form'));
		}).always(function () {
			$wrap.removeClass('akprotect-loading');
		});
	}

	function findSubmitControls($form) {
		return $form.find(
			'input[type="submit"], button[type="submit"], input[name="qfsubmit"], .qfsubmit input[type="button"], .qfsubmit button'
		);
	}

	function isCaptchaFilled($wrap) {
		return $.trim($wrap.find('.akprotect-input').val() || '').length > 0;
	}

	function clearInlineError($form) {
		$form.find('.akprotect-inline-error').remove();
		$form.find('.akprotect-wrap').removeClass('akprotect-has-error');
	}

	function showInlineError($form, message) {
		var $wrap = $form.find('.akprotect-wrap').first();
		if (!$wrap.length) {
			return;
		}

		clearInlineError($form);
		$wrap.addClass('akprotect-has-error');
		$('<div class="akprotect-inline-error" role="alert"></div>')
			.text(message || 'Неверный ответ. Решите новый пример.')
			.insertAfter($wrap);
	}

	function syncFormState($form) {
		if (!$form || !$form.length) {
			return;
		}

		var $wrap = $form.find('.akprotect-wrap').first();
		if (!$wrap.length) {
			return;
		}

		var filled = isCaptchaFilled($wrap);
		findSubmitControls($form)
			.prop('disabled', !filled)
			.attr('aria-disabled', filled ? 'false' : 'true')
			.toggleClass('akprotect-btn-disabled', !filled);

		if (filled) {
			clearInlineError($form);
		}
	}

	function bindForm($form) {
		if (!$form.length || $form.data('akprotect-bound')) {
			return;
		}

		if (!$form.find('.akprotect-wrap').length) {
			return;
		}

		$form.data('akprotect-bound', 1);
		syncFormState($form);

		$form.on('input.akprotect change.akprotect keyup.akprotect', '.akprotect-input', function () {
			syncFormState($form);
		});

		$form.on('submit.akprotect', function (e) {
			var $wrap = $form.find('.akprotect-wrap').first();
			if (!$wrap.length) {
				return;
			}
			if (!isCaptchaFilled($wrap)) {
				e.preventDefault();
				e.stopImmediatePropagation();
				showInlineError($form, 'Введите ответ на пример');
				$wrap.find('.akprotect-input').focus();
				syncFormState($form);
				return false;
			}
		});
	}

	function initAll(ctx) {
		$(ctx || document).find('form').each(function () {
			bindForm($(this));
		});
		// wraps outside immediate bind (late AJAX forms)
		$(ctx || document).find('.akprotect-wrap').each(function () {
			bindForm($(this).closest('form'));
		});
	}

	function handleServerCaptchaFail($form, message) {
		var text = String(message || '')
			.replace(/^AKPROTECT_ERR:\s*/i, '')
			.replace(/^AKPROTECT_ERR$/i, '')
			.replace(/^Капча не пройдена\.?\s*/i, '')
			.trim();

		if (!text || text === 'AKPROTECT_ERR') {
			text = 'Неверный ответ на пример. Попробуйте ещё раз.';
		}

		var $wrap = $form.find('.akprotect-wrap').first();
		showInlineError($form, text);

		return refreshCaptcha($wrap, true).always(function () {
			$form.find('.akprotect-input').val('');
			syncFormState($form);
			findSubmitControls($form).prop('disabled', true);
		});
	}

		function isCaptchaErrorHtml(html) {
		var raw = '';
		try {
			if (html && html.nodeType) {
				raw = $(html).text();
			} else {
				raw = String(html || '');
			}
		} catch (e) {
			raw = String(html || '');
		}
		if (raw.indexOf('AKPROTECT_ERR') !== -1) {
			return true;
		}
		if (raw.length < 800) {
			return /AKPROTECT_ERR/i.test(raw);
		}
		return false;
	}

	function extractErrorMessage(html) {
		var $box = $('<div>').append($.parseHTML(html));
		var body = $.trim($box.find('.qfsubmitformresbody').text() || $box.find('.cmbf-error').text() || $box.text());
		body = body.replace(/^AKPROTECT_ERR:\s*/i, '').replace(/^AKPROTECT_ERR$/i, '').replace(/^Ошибка\s*/i, '').trim();
		if (!body) {
			body = 'Неверный ответ на пример. Попробуйте ещё раз.';
		}
		return body;
	}

	window.AkProtect = {
		refresh: refreshCaptcha,
		sync: syncFormState,
		init: initAll,
		showError: showInlineError,
		handleFail: handleServerCaptchaFail,
		isCaptchaErrorHtml: isCaptchaErrorHtml,
		extractErrorMessage: extractErrorMessage,
		isFilled: function ($form) {
			var $wrap = ($form && $form.find) ? $form.find('.akprotect-wrap').first() : $('.akprotect-wrap').first();
			return isCaptchaFilled($wrap);
		}
	};

	$(document).on('click', '.akprotect-wrap [data-role="refresh"]', function (e) {
		e.preventDefault();
		var $wrap = $(this).closest('.akprotect-wrap');
		clearInlineError($wrap.closest('form'));
		refreshCaptcha($wrap, true);
	});

	$(function () {
		initAll(document);

		// Перехват до success-колбэка QuickForm, чтобы не мелькала модалка ошибки
		if (window.jQuery && jQuery.ajaxPrefilter) {
			jQuery.ajaxPrefilter(function (options) {
				var originalSuccess = options.success;
				options.success = function (html) {
					var text = typeof html === 'string' ? html : '';
					if (text.indexOf('AKPROTECT_ERR') !== -1 && text.indexOf('qfsubmitformres') !== -1) {
						var $forms = jQuery('form').filter(function () {
							return jQuery(this).find('.akprotect-wrap').length > 0
								&& jQuery(this).find('input[name="mod"][value="qfajax"]').length > 0;
						});
						var $form = $forms.filter(function () {
							return parseFloat(jQuery(this).css('opacity')) < 1;
						}).first();
						if (!$form.length) {
							$form = $forms.last();
						}
						if ($form.length) {
							$form.stop(true, true).show().css({ opacity: 1, height: '', display: '' });
							handleServerCaptchaFail($form, extractErrorMessage(text));
							return;
						}
					}
					if (typeof originalSuccess === 'function') {
						return originalSuccess.apply(this, arguments);
					}
				};
			});
		}
	});

	// формы, подгруженные AJAX (QuickForm modal и т.п.)
	$(document).on('DOMNodeInserted akprotect:reinit', function (e) {
		initAll(e.target === document ? document : e.target);
	});

	// более надёжно для QF3 после перерисовки
	var _initiate = null;
	$(function () {
		if (window.jQuery && $.QuickForm3 && typeof $.QuickForm3.initiate === 'function') {
			_initiate = $.QuickForm3.initiate;
			$.QuickForm3.initiate = function (form) {
				var res = _initiate.apply(this, arguments);
				initAll(form);
				return res;
			};
		}
	});
})(jQuery);
