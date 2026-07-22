/**
 * Service Booking Pro - Admin
 */
(function ($) {
	'use strict';

	const cfg = window.sbpAdmin || {};

	function initSortable() {
		$('.sbp-sortable').sortable({
			handle: '.dashicons-menu',
			update: function () {
				const entity = $(this).data('entity');
				const order = $(this).find('.sbp-crud-item').map(function () {
					return $(this).data('id');
				}).get();

				$.post(cfg.ajaxUrl, {
					action: 'sbp_admin_sort',
					nonce: cfg.nonce,
					entity_type: entity,
					order: order,
				});
			},
		});
	}

	function serializeForm($form) {
		const data = {};
		$form.serializeArray().forEach(function (item) {
			if (item.name === 'status' || item.name === 'is_required' || item.name === 'is_visible' || item.name === 'show_title' || item.name === 'is_default') {
				data[item.name] = 1;
			} else {
				data[item.name] = item.value;
			}
		});
		$form.find('input[type=checkbox]').each(function () {
			if (!this.checked && ['status', 'is_required', 'is_visible', 'show_title', 'is_default'].indexOf(this.name) !== -1) {
				data[this.name] = 0;
			}
		});
		if (data.options && typeof data.options === 'string') {
			data.options = data.options.split('\n').filter(Boolean);
		}
		return data;
	}

	$(document).on('submit', '.sbp-add-form', function (e) {
		e.preventDefault();
		const $form = $(this);
		const entity = $form.data('entity');
		const data = serializeForm($form);

		$.post(cfg.ajaxUrl, {
			action: 'sbp_admin_save',
			nonce: cfg.nonce,
			entity_type: entity,
			data: JSON.stringify(data),
		}).done(function (res) {
			if (res.success) {
				window.location.reload();
			} else {
				alert(cfg.i18n.error);
			}
		});
	});

	$(document).on('click', '.sbp-delete', function () {
		if (!confirm(cfg.i18n.confirmDelete)) return;
		const type = $(this).data('type');
		const id = $(this).data('id');

		$.post(cfg.ajaxUrl, {
			action: 'sbp_admin_delete',
			nonce: cfg.nonce,
			entity_type: type,
			id: id,
		}).done(function () {
			window.location.reload();
		});
	});

	$(document).on('click', '.sbp-media-upload', function (e) {
		e.preventDefault();
		const $input = $(this).siblings('.sbp-icon-url, input[name=icon]').first();
		const frame = wp.media({
			title: 'Select Icon',
			button: { text: 'Use this image' },
			multiple: false,
		});
		frame.on('select', function () {
			const attachment = frame.state().get('selection').first().toJSON();
			$input.val(attachment.url);
		});
		frame.open();
	});

	$('.sbp-color-picker').wpColorPicker();
	initSortable();
})(jQuery);
