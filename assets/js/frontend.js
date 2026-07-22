/**
 * Service Booking Pro - Frontend wizard
 */
(function ($) {
	'use strict';

	const cfg = window.sbpFrontend || {};
	const i18n = cfg.i18n || {};

	const state = {
		step: 1,
		selectedCategories: [],
		packages: [],
		extras: [],
		actionType: 'quote',
		catalog: [],
		fields: [],
		sections: [],
		pricing: {},
	};

	const $app = $('#sbp-booking-app');
	if (!$app.length) return;

	const $loader = $app.find('.sbp-loader');
	const $error = $app.find('.sbp-error');
	const $success = $app.find('.sbp-success');
	const $tabs = $app.find('.sbp-tabs');
	const $panels = $app.find('.sbp-tab-panels');
	const $summary = $app.find('.sbp-summary');
	const $pricing = $app.find('.sbp-pricing-summary');
	const $form = $('#sbp-booking-form');

	function showLoader(show) {
		$loader.prop('hidden', !show);
	}

	function showError(msg) {
		$error.text(msg).prop('hidden', false);
		$success.prop('hidden', true);
	}

	function hideMessages() {
		$error.prop('hidden', true);
		$success.prop('hidden', true);
	}

	function ajax(action, data) {
		return $.post(cfg.ajaxUrl, Object.assign({
			action: action,
			nonce: cfg.nonce,
			booking_state: JSON.stringify(getBookingState()),
		}, data || {}));
	}

	function getBookingState() {
		return {
			selectedCategories: state.selectedCategories,
			packages: state.packages,
			extras: state.extras,
		};
	}

	function formatPrice(amount) {
		return parseFloat(amount || 0).toFixed(2);
	}

	function loadCatalog() {
		showLoader(true);
		return ajax('sbp_get_catalog').done(function (res) {
			if (!res.success) return;
			state.catalog = res.data.catalog || [];
			state.fields = res.data.fields || [];
			state.sections = res.data.sections || [];
			renderStep1();
			renderForm();
		}).fail(function () {
			showError(i18n.error || 'Failed to load catalog.');
		}).always(function () {
			showLoader(false);
		});
	}

	function renderStep1() {
		$tabs.empty();
		$panels.empty();

		state.catalog.forEach(function (cat, index) {
			const isActive = index === 0;
			const selected = state.selectedCategories.indexOf(cat.id) !== -1;

			const $tab = $('<button>', {
				type: 'button',
				class: 'sbp-tab' + (isActive ? ' sbp-tab-active' : '') + (selected ? ' sbp-tab-selected' : ''),
				role: 'tab',
				'aria-selected': isActive,
				'data-category-id': cat.id,
				html: (cat.icon ? '<img src="' + cat.icon + '" alt="" />' : '<i class="fa-solid fa-layer-group"></i>') + '<span>' + cat.name + '</span>',
			});
			$tabs.append($tab);

			const $panel = $('<div>', {
				class: 'sbp-tab-panel' + (isActive ? ' sbp-panel-active' : ''),
				'data-category-id': cat.id,
				role: 'tabpanel',
			});

			$panel.append('<h3 class="sbp-panel-title">' + cat.name + '</h3>');
			$panel.append(buildCategoryToggle(cat));

			if (selected) {
				$panel.append(buildPackages(cat));
				$panel.append(buildExtras(cat));
			}

			$panels.append($panel);
		});

		updateContinueButton();
	}

	function buildCategoryToggle(cat) {
		const selected = state.selectedCategories.indexOf(cat.id) !== -1;
		return $('<button>', {
			type: 'button',
			class: 'sbp-btn sbp-btn-outline sbp-toggle-category' + (selected ? ' sbp-selected' : ''),
			'data-category-id': cat.id,
			'data-category-name': cat.name,
			text: selected ? '✓ ' + cat.name : cat.name,
		});
	}

	function buildPackages(cat) {
		const $section = $('<div class="sbp-packages-section"><h4>' + (i18n.packages || 'Packages') + '</h4><div class="sbp-package-grid"></div></div>');
		const $grid = $section.find('.sbp-package-grid');

		(cat.packages || []).forEach(function (pkg) {
			const isSelected = state.packages.some(function (p) {
				return p.category_id === cat.id && p.id === pkg.id;
			});

			const $card = $('<div>', {
				class: 'sbp-package-card' + (isSelected ? ' sbp-selected' : ''),
				'data-package-id': pkg.id,
				'data-category-id': cat.id,
				tabindex: 0,
				role: 'button',
			});

			let html = '';
			if (pkg.icon) html += '<img class="sbp-pkg-icon" src="' + pkg.icon + '" alt="" />';
			if (pkg.badge) html += '<span class="sbp-badge">' + pkg.badge + '</span>';
			html += '<h5>' + pkg.name + '</h5>';
			if (cfg.showPackagePrices) html += '<p class="sbp-price">' + formatPrice(pkg.price) + '</p>';
			if (pkg.description) html += '<p class="sbp-desc">' + pkg.description + '</p>';
			if (pkg.features && pkg.features.length) {
				html += '<ul class="sbp-features">';
				pkg.features.forEach(function (f) { html += '<li>' + f + '</li>'; });
				html += '</ul>';
			}
			$card.html(html);
			$grid.append($card);
		});

		return $section;
	}

	function buildExtras(cat) {
		const $wrap = $('<div class="sbp-extras-section"><h4>' + (i18n.extraServices || 'Extra Services') + '</h4></div>');

		(cat.extras || []).forEach(function (group) {
			const $group = $('<div class="sbp-extra-group"><h5>' + (group.icon ? '<i class="' + group.icon + '"></i> ' : '') + group.name + '</h5></div>');

			(group.categories || []).forEach(function (ec) {
				if (ec.show_title) $group.append('<h6>' + ec.name + '</h6>');
				const $list = $('<div class="sbp-extra-list"></div>');

				(ec.services || []).forEach(function (svc) {
					const existing = state.extras.find(function (e) { return e.id === svc.id; });
					const $item = $('<div class="sbp-extra-item"></div>');
					const $label = $('<label></label>');
					const $cb = $('<input type="checkbox" class="sbp-extra-check" data-extra-id="' + svc.id + '" />');
					$cb.prop('checked', !!existing);
					$label.append($cb).append(' <span>' + svc.name + '</span>');
					if (cfg.showExtraPrices) $label.append(' <span class="sbp-price">' + formatPrice(svc.price) + '</span>');
					$item.append($label);

					if (svc.type === 'quantity') {
						const qty = existing ? existing.quantity : 1;
						const $qty = $('<div class="sbp-qty-selector" style="display:' + (existing ? 'flex' : 'none') + '">' +
							'<button type="button" class="sbp-qty-minus" aria-label="Decrease">-</button>' +
							'<span class="sbp-qty-val">' + qty + '</span>' +
							'<button type="button" class="sbp-qty-plus" aria-label="Increase">+</button></div>');
						$qty.data('extra', Object.assign({}, svc, {
							category_id: cat.id,
							category_name: cat.name,
							group_name: group.name,
							extra_category_name: ec.name,
						}));
						$item.append($qty);
					}

					$cb.data('extra', Object.assign({}, svc, {
						category_id: cat.id,
						category_name: cat.name,
						group_name: group.name,
						extra_category_name: ec.name,
					}));
					$list.append($item);
				});
				$group.append($list);
			});
			$wrap.append($group);
		});

		return $wrap;
	}

	function updateContinueButton() {
		const valid = state.packages.length > 0 || state.extras.length > 0;
		$app.find('.sbp-continue-step1').prop('disabled', !valid);
	}

	function goToStep(step) {
		state.step = step;
		$app.find('.sbp-step').prop('hidden', true);
		$app.find('.sbp-step-' + step).prop('hidden', false);
		$app.find('.sbp-progress-step').removeClass('sbp-active sbp-done');
		$app.find('.sbp-progress-step').each(function () {
			const s = parseInt($(this).data('step'), 10);
			if (s < step) $(this).addClass('sbp-done');
			if (s === step) $(this).addClass('sbp-active');
		});
		hideMessages();
	}

	function refreshPricing(callback) {
		ajax('sbp_calculate_pricing').done(function (res) {
			if (res.success) {
				state.pricing = res.data;
				if (callback) callback();
			}
		});
	}

	function renderSummary() {
		showLoader(true);
		ajax('sbp_get_summary').done(function (res) {
			if (!res.success) return;
			const pricing = res.data.pricing;
			const formatted = res.data.formatted;
			let html = '';

			if (state.sections.length) {
				state.sections.forEach(function (sec) {
					if (sec.section_key === 'packages') html += buildPackagesSummary();
					if (sec.section_key === 'extras') html += buildExtrasSummary();
					if (sec.section_key === 'pricing') html += buildPricingSummary(pricing, formatted);
				});
			} else {
				html += buildPackagesSummary() + buildExtrasSummary() + buildPricingSummary(pricing, formatted);
			}

			$summary.html(html);
			$pricing.html('');
		}).always(function () {
			showLoader(false);
		});
	}

	function buildPackagesSummary() {
		if (!state.packages.length) return '';
		let h = '<div class="sbp-summary-block"><h4>' + (i18n.selectedPackages || 'Selected Packages') + '</h4><ul>';
		state.packages.forEach(function (p) {
			h += '<li><strong>' + p.category_name + '</strong><br>' + p.name + ' — ' + formatPrice(p.price) + '</li>';
		});
		return h + '</ul></div>';
	}

	function buildExtrasSummary() {
		if (!state.extras.length) return '';
		let h = '<div class="sbp-summary-block"><h4>' + (i18n.extraServices || 'Extra Services') + '</h4>';
		const grouped = {};
		state.extras.forEach(function (e) {
			const key = e.category_name || 'Other';
			if (!grouped[key]) grouped[key] = [];
			grouped[key].push(e);
		});
		Object.keys(grouped).forEach(function (catName) {
			h += '<p><strong>' + catName + '</strong></p><ul>';
			grouped[catName].forEach(function (e) {
				const qty = e.quantity || 1;
				h += '<li>' + (e.group_name ? e.group_name + ' → ' : '') + (e.extra_category_name ? e.extra_category_name + ' → ' : '') + e.name;
				if (qty > 1) h += ' ×' + qty;
				h += ' — ' + formatPrice((e.price || 0) * qty) + '</li>';
			});
			h += '</ul>';
		});
		return h + '</div>';
	}

	function buildPricingSummary(pricing, formatted) {
		const f = formatted || {};
		return '<div class="sbp-summary-block sbp-pricing-block">' +
			'<table class="sbp-pricing-table">' +
			'<tr><td>' + (i18n.packagesTotal || 'Packages Total') + '</td><td>' + (f.packages_total || formatPrice(pricing.packages_total)) + '</td></tr>' +
			'<tr><td>' + (i18n.extrasTotal || 'Extra Services Total') + '</td><td>' + (f.extras_total || formatPrice(pricing.extras_total)) + '</td></tr>' +
			'<tr><td>' + (i18n.subtotal || 'Subtotal') + '</td><td>' + (f.subtotal || formatPrice(pricing.subtotal)) + '</td></tr>' +
			'<tr><td>' + (i18n.extraDiscount || 'Extra Service Discount') + '</td><td>-' + (f.extra_discount || formatPrice(pricing.extra_discount)) + '</td></tr>' +
			'<tr><td>' + (i18n.packageDiscount || 'Package Discount') + '</td><td>-' + (f.package_discount || formatPrice(pricing.package_discount)) + '</td></tr>' +
			'<tr class="sbp-total-row"><th>' + (i18n.finalTotal || 'Final Total') + '</th><th>' + (f.final_total || formatPrice(pricing.final_total)) + '</th></tr>' +
			'</table></div>';
	}

	function renderForm() {
		$form.empty();
		state.fields.forEach(function (field) {
			const width = field.width === 'half' ? 'sbp-field-half' : 'sbp-field-full';
			const req = parseInt(field.is_required, 10) ? ' required' : '';
			const $wrap = $('<div class="sbp-form-field ' + width + '"></div>');
			let input = '';

			const opts = field.options ? (typeof field.options === 'string' ? JSON.parse(field.options) : field.options) : [];
			const optLines = Array.isArray(opts) ? opts : String(field.options || '').split('\n').filter(Boolean);

			switch (field.field_type) {
				case 'textarea':
					input = '<label>' + field.label + '</label><textarea name="' + field.field_key + '" placeholder="' + (field.placeholder || '') + '"' + req + '></textarea>';
					break;
				case 'select':
					input = '<label>' + field.label + '</label><select name="' + field.field_key + '"' + req + '><option value="">' + (field.placeholder || '') + '</option>';
					optLines.forEach(function (o) { input += '<option value="' + o + '">' + o + '</option>'; });
					input += '</select>';
					break;
				case 'radio':
					input = '<fieldset><legend>' + field.label + '</legend>';
					optLines.forEach(function (o) {
						input += '<label><input type="radio" name="' + field.field_key + '" value="' + o + '"' + req + '> ' + o + '</label>';
					});
					input += '</fieldset>';
					break;
				case 'checkbox':
					input = '<label><input type="checkbox" name="' + field.field_key + '" value="1"' + req + '> ' + field.label + '</label>';
					break;
				case 'file':
					input = '<label>' + field.label + '</label><input type="file" name="' + field.field_key + '"' + req + ' />';
					break;
				case 'hidden':
					input = '<input type="hidden" name="' + field.field_key + '" value="' + (field.default_value || '') + '" />';
					break;
				case 'html':
					input = field.html_content || '';
					break;
				case 'email':
				case 'phone':
				case 'date':
				case 'text':
				default:
					input = '<label>' + field.label + '</label><input type="' + (field.field_type === 'phone' ? 'tel' : field.field_type) + '" name="' + field.field_key + '" placeholder="' + (field.placeholder || '') + '" value="' + (field.default_value || '') + '"' + req + ' />';
			}
			$wrap.html(input);
			$form.append($wrap);
		});
	}

	// Events
	$app.on('click', '.sbp-tab', function () {
		const id = $(this).data('category-id');
		$app.find('.sbp-tab').removeClass('sbp-tab-active').attr('aria-selected', false);
		$(this).addClass('sbp-tab-active').attr('aria-selected', true);
		$app.find('.sbp-tab-panel').removeClass('sbp-panel-active');
		$app.find('.sbp-tab-panel[data-category-id="' + id + '"]').addClass('sbp-panel-active');
	});

	$app.on('click', '.sbp-toggle-category', function () {
		const id = parseInt($(this).data('category-id'), 10);
		const name = $(this).data('category-name');
		const idx = state.selectedCategories.indexOf(id);

		if (idx === -1) {
			state.selectedCategories.push(id);
		} else {
			state.selectedCategories.splice(idx, 1);
			state.packages = state.packages.filter(function (p) { return p.category_id !== id; });
			state.extras = state.extras.filter(function (e) { return e.category_id !== id; });
		}
		renderStep1();
	});

	$app.on('click keypress', '.sbp-package-card', function (e) {
		if (e.type === 'keypress' && e.which !== 13 && e.which !== 32) return;
		const catId = parseInt($(this).data('category-id'), 10);
		const pkgId = parseInt($(this).data('package-id'), 10);
		const cat = state.catalog.find(function (c) { return c.id === catId; });
		const pkg = cat && cat.packages.find(function (p) { return p.id === pkgId; });

		const existing = state.packages.findIndex(function (p) { return p.category_id === catId; });
		if (existing !== -1 && state.packages[existing].id === pkgId) {
			state.packages.splice(existing, 1);
		} else {
			if (existing !== -1) state.packages.splice(existing, 1);
			state.packages.push({
				id: pkgId,
				category_id: catId,
				category_name: cat.name,
				name: pkg.name,
				price: pkg.price,
			});
		}
		renderStep1();
		refreshPricing();
	});

	$app.on('change', '.sbp-extra-check', function () {
		const data = $(this).data('extra');
		const idx = state.extras.findIndex(function (e) { return e.id === data.id; });
		const $qty = $(this).closest('.sbp-extra-item').find('.sbp-qty-selector');

		if ($(this).is(':checked')) {
			if (idx === -1) {
				state.extras.push(Object.assign({}, data, { quantity: 1 }));
			}
			$qty.show();
		} else {
			if (idx !== -1) state.extras.splice(idx, 1);
			$qty.hide();
		}
		updateContinueButton();
		refreshPricing();
	});

	$app.on('click', '.sbp-qty-minus, .sbp-qty-plus', function () {
		const $sel = $(this).closest('.sbp-qty-selector');
		const data = $sel.data('extra');
		const item = state.extras.find(function (e) { return e.id === data.id; });
		if (!item) return;
		if ($(this).hasClass('sbp-qty-minus')) item.quantity = Math.max(1, (item.quantity || 1) - 1);
		else item.quantity = (item.quantity || 1) + 1;
		$sel.find('.sbp-qty-val').text(item.quantity);
		refreshPricing();
	});

	$app.on('click', '.sbp-continue-step1', function () {
		ajax('sbp_validate_step1').done(function (res) {
			if (res.success) {
				goToStep(2);
				renderSummary();
			}
		}).fail(function (xhr) {
			const msg = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
			showError(msg || i18n.validation);
		});
	});

	$app.on('click', '.sbp-back', function () {
		goToStep(parseInt($(this).data('to'), 10));
	});

	$app.on('click', '.sbp-action-quote, .sbp-action-discount', function () {
		state.actionType = $(this).data('action');
		goToStep(3);
	});

	$form.on('submit', function (e) {
		e.preventDefault();
		if (!this.checkValidity()) {
			this.reportValidity();
			return;
		}

		const customer = {};
		$form.serializeArray().forEach(function (item) {
			customer[item.name] = item.value;
		});

		showLoader(true);
		const payload = {
			action: 'sbp_submit_booking',
			nonce: cfg.nonce,
			booking_state: JSON.stringify(getBookingState()),
			customer: JSON.stringify(customer),
			action_type: state.actionType,
			currency: cfg.currency,
			recaptcha_token: '',
		};

		$.post(cfg.ajaxUrl, payload).done(function (res) {
			if (res.success) {
				$success.text(res.data.message).prop('hidden', false);
				$form[0].reset();
				$app.find('.sbp-step').prop('hidden', true);
				$success.prop('hidden', false);
			} else {
				showError(res.data && res.data.message ? res.data.message : 'Submission failed.');
			}
		}).fail(function (xhr) {
			const msg = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
			showError(msg || 'Submission failed.');
		}).always(function () {
			showLoader(false);
		});
	});

	// Keyboard nav for package cards
	$app.on('keydown', '.sbp-package-card', function (e) {
		if (e.which === 13 || e.which === 32) {
			e.preventDefault();
			$(this).trigger('click');
		}
	});

	loadCatalog();
})(jQuery);
