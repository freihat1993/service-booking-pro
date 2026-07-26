/**
 * Service Booking Pro — Admin JS
 * Author: Mohammad Freihat | Version: 1.0.0
 */
(function ($) {
    'use strict';

    if (typeof sbpAdminData === 'undefined') return;

    var data = sbpAdminData;
    var i18n = data.i18n || {};

    /* ── helpers ─────────────────────────────────────────────────── */
    function uid() { return 'id_' + Math.random().toString(36).substr(2, 9); }
    function escHtml(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;')
            .replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
    }

    /* ── Toast notification ──────────────────────────────────────── */
    function showToast(msg, type) {
        var $t = $('<div class="sbp-admin-toast sbp-admin-toast--' + (type||'success') + '">' +
            '<i class="fas ' + (type==='error' ? 'fa-circle-xmark' : 'fa-circle-check') + '"></i> ' +
            escHtml(msg) + '</div>');
        $('body').append($t);
        setTimeout(function(){ $t.addClass('sbp-admin-toast--visible'); }, 10);
        setTimeout(function(){ $t.removeClass('sbp-admin-toast--visible');
            setTimeout(function(){ $t.remove(); }, 400); }, 3000);
    }

    /* ── AJAX save helper ────────────────────────────────────────── */
    function ajaxSave(tab, extraData, $btn) {
        var orig = $btn ? $btn.html() : '';
        if ($btn) $btn.html('<i class="fas fa-circle-notch fa-spin"></i> Saving…').prop('disabled', true);
        var payload = $.extend({ action: 'sbp_ajax_save', nonce: data.adminNonce, tab: tab }, extraData);
        $.post(data.ajaxUrl, payload)
            .done(function(r){
                if ($btn) $btn.html(orig).prop('disabled', false);
                if (r.success) showToast(i18n.saved || 'Settings saved.');
                else showToast(r.data && r.data.message ? r.data.message : (i18n.error || 'Error.'), 'error');
            })
            .fail(function(){
                if ($btn) $btn.html(orig).prop('disabled', false);
                showToast(i18n.error || 'Error saving settings.', 'error');
            });
    }

    /* ── Settings form — AJAX save (intercepts the native POST) ─── */
    $('#sbp-settings-form').on('submit', function (e) {
        e.preventDefault(); // stop the traditional page POST

        var $form = $(this);
        var $btn  = $('#sbp-save-btn');
        var $notice = $('#sbp-save-notice');
        var origLabel = $btn.html();

        $btn.html('<i class="fas fa-circle-notch fa-spin"></i> ' +
                  ($btn.text().trim() || 'Saving…')).prop('disabled', true);
        $notice.hide();

        // Collect all form fields as a plain object so we can add the AJAX action
        var formData = $form.serializeArray();

        // Build payload with our AJAX action + nonce
        var payload = {
            action:    'sbp_save_tab',
            nonce:     data.adminNonce,
            sbp_tab:   $form.find('[name="sbp_tab"]').val()
        };
        // Merge all form fields into payload
        $.each(formData, function (_, field) {
            if (field.name !== 'action') { // don't overwrite our ajax action
                payload[field.name] = field.value;
            }
        });

        $.post(data.ajaxUrl, payload)
            .done(function (r) {
                if (r && r.success) {
                    showToast(r.data && r.data.message ? r.data.message : 'Settings saved.', 'success');
                    $notice.text(r.data && r.data.message ? r.data.message : 'Settings saved.')
                           .removeClass('sbp-admin-notice--error')
                           .addClass('sbp-admin-notice sbp-admin-notice--success')
                           .show();
                } else {
                    var msg = (r && r.data && r.data.message) ? r.data.message : 'Error saving settings.';
                    showToast(msg, 'error');
                    $notice.text(msg)
                           .removeClass('sbp-admin-notice--success')
                           .addClass('sbp-admin-notice sbp-admin-notice--error')
                           .show();
                }
            })
            .fail(function (xhr) {
                var msg = 'Save failed (HTTP ' + xhr.status + '). Check your browser console.';
                showToast(msg, 'error');
                $notice.text(msg)
                       .addClass('sbp-admin-notice sbp-admin-notice--error')
                       .show();
            })
            .always(function () {
                $btn.html(origLabel).prop('disabled', false);
                // Scroll notice into view
                $notice[0] && $notice[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            });
    });

    /* ── Copy shortcode ──────────────────────────────────────────── */
    $(document).on('click', '#sbp-copy-shortcode', function () {
        var $input = $('#sbp_shortcode');
        $input[0].select();
        try { document.execCommand('copy'); } catch(e) {}
        var $btn = $(this), orig = $btn.html();
        $btn.html('<i class="fas fa-check"></i> Copied!');
        setTimeout(function () { $btn.html(orig); }, 2000);
    });

    /* ── Send test email ─────────────────────────────────────────── */
    $(document).on('click', '#sbp-send-test-email', function () {
        var $btn    = $(this);
        var $result = $('#sbp-test-email-result');
        $btn.prop('disabled', true).html('<i class="fas fa-circle-notch fa-spin"></i> Sending…');
        $result.hide().removeClass('sbp-notice--success sbp-notice--error');

        $.post(sbpAdminData.ajaxUrl, {
            action: 'sbp_send_test_email',
            nonce:  sbpAdminData.adminNonce
        })
        .done(function (r) {
            if (r.success) {
                $result.text(r.data.message)
                       .css('color', '#059669')
                       .show();
            } else {
                $result.text((r.data && r.data.message) ? r.data.message : 'Unknown error.')
                       .css('color', '#dc2626')
                       .show();
            }
        })
        .fail(function () {
            $result.text('Request failed. Check your browser console.')
                   .css('color', '#dc2626')
                   .show();
        })
        .always(function () {
            $btn.prop('disabled', false)
                .html('<i class="fas fa-paper-plane"></i> Send Test Email to My Account');
        });
    });

    /* ── Conditional toggles ─────────────────────────────────────── */
    $(document).on('change', '#sbp_discount_enabled', function () {
        $('.sbp-discount-fields').toggleClass('sbp-hidden', !$(this).is(':checked'));
    });
    $(document).on('change', '#sbp_recaptcha_enabled', function () {
        $('.sbp-recaptcha-fields').toggleClass('sbp-hidden', !$(this).is(':checked'));
    });

    /* ── Email tag chips ─────────────────────────────────────────── */
    var $lastEmailFocus = null;
    $(document).on('focus', '#sbp_client_body,#sbp_admin_body,#sbp_client_subject,#sbp_admin_subject', function () {
        $lastEmailFocus = $(this);
    });
    $(document).on('click', '.sbp-tag-chip', function () {
        var tag = $(this).data('tag');
        if (!$lastEmailFocus) return;
        var el = $lastEmailFocus[0];
        var s = el.selectionStart, e = el.selectionEnd;
        el.value = el.value.substring(0,s) + tag + el.value.substring(e);
        el.selectionStart = el.selectionEnd = s + tag.length;
        $lastEmailFocus.trigger('focus');
    });

    /* ── WP Color Pickers ────────────────────────────────────────── */
    function initColorPickers() {
        $('.sbp-admin-color-picker').each(function () {
            if (!$(this).hasClass('wp-picker-active')) $(this).wpColorPicker();
        });
    }

    /* ── Delete submission ───────────────────────────────────────── */
    $(document).on('click', '.sbp-delete-submission', function () {
        if (!confirm(i18n.confirmDelete)) return;
        var $btn = $(this), id = $btn.data('id');
        $.post(data.ajaxUrl, { action: 'sbp_admin_delete_submission', nonce: data.adminNonce, id: id })
            .done(function(r){ if (r.success) $btn.closest('tr').fadeOut(300, function(){ $(this).remove(); }); });
    });

    /* ════════════════════════════════════════════════════════════════
       ICON PICKER
    ════════════════════════════════════════════════════════════════ */
    var iconList = [
        'fa-house','fa-star','fa-heart','fa-user','fa-users','fa-gear','fa-wrench',
        'fa-hammer','fa-brush','fa-paint-roller','fa-broom','fa-spray-can-sparkles',
        'fa-screwdriver-wrench','fa-toolbox','fa-car','fa-truck','fa-motorcycle',
        'fa-bicycle','fa-tree','fa-leaf','fa-seedling','fa-sun','fa-cloud',
        'fa-snowflake','fa-fire','fa-water','fa-wind',
        'fa-laptop','fa-mobile-screen','fa-tablet-screen-button','fa-keyboard',
        'fa-print','fa-camera','fa-video','fa-music','fa-headphones',
        'fa-book','fa-bookmark','fa-newspaper','fa-file-lines',
        'fa-cart-shopping','fa-bag-shopping','fa-box','fa-box-open','fa-boxes-stacked',
        'fa-building','fa-city','fa-store','fa-warehouse','fa-school','fa-hospital',
        'fa-hotel','fa-landmark','fa-church',
        'fa-utensils','fa-mug-hot','fa-pizza-slice','fa-burger','fa-ice-cream',
        'fa-dumbbell','fa-person-running','fa-football','fa-baseball-bat-ball',
        'fa-basketball','fa-golf-ball-tee',
        'fa-plane','fa-ship','fa-train','fa-bus','fa-taxi',
        'fa-map-location-dot','fa-map-pin','fa-compass',
        'fa-phone','fa-envelope','fa-comment','fa-comments','fa-bell',
        'fa-calendar','fa-clock','fa-stopwatch','fa-hourglass',
        'fa-lock','fa-unlock','fa-shield-halved','fa-key',
        'fa-chart-bar','fa-chart-line','fa-chart-pie',
        'fa-dollar-sign','fa-euro-sign','fa-coins','fa-wallet',
        'fa-scissors','fa-palette','fa-pen-nib','fa-pencil',
        'fa-lightbulb','fa-bolt','fa-battery-full','fa-plug',
        'fa-magnifying-glass','fa-microscope',
        'fa-stethoscope','fa-pills','fa-syringe','fa-tooth',
        'fa-paw','fa-fish','fa-dove','fa-cat','fa-dog',
        'fa-recycle','fa-globe','fa-earth-americas',
        'fa-award','fa-trophy','fa-medal','fa-certificate',
        'fa-graduation-cap','fa-atom','fa-flask',
        'fa-robot','fa-rocket','fa-satellite',
        'fa-face-smile','fa-thumbs-up','fa-handshake',
        'fa-spa','fa-layer-group','fa-sitemap',
        'fa-tags','fa-tag','fa-wifi','fa-signal',
        'fa-couch','fa-bed','fa-bath','fa-door-open',
        'fa-paint-bucket','fa-ruler','fa-vector-square',
        'fa-person-digging','fa-hard-hat','fa-helmet-safety',
        'fa-charging-station','fa-solar-panel','fa-temperature-high',
        'fa-droplet','fa-pipe-valve','fa-toilet'
    ].filter(function(v,i,a){ return a.indexOf(v)===i; });

    var $iconModal = null, $iconGrid = null, $iconSearchInput = null;
    var $currentIconTarget = null;

    function initIconPicker() {
        $iconModal       = $('#sbp-icon-modal');
        $iconGrid        = $('#sbp-icon-grid');
        $iconSearchInput = $('#sbp-icon-search');
    }

    function openIconPicker($trigger) {
        if (!$iconModal) initIconPicker();
        $currentIconTarget = $trigger;
        renderIconGrid('');
        $iconModal.show();
        if ($iconSearchInput) $iconSearchInput.val('').trigger('focus');
    }
    function closeIconPicker() {
        if ($iconModal) $iconModal.hide();
        $currentIconTarget = null;
    }
    function renderIconGrid(filter) {
        if (!$iconGrid) return;
        $iconGrid.empty();
        var list = filter
            ? iconList.filter(function(ic){ return ic.indexOf(filter.toLowerCase()) !== -1; })
            : iconList;
        $.each(list, function(i, icon){
            $iconGrid.append(
                '<button type="button" class="sbp-icon-option" data-icon="' + escHtml(icon) +
                '" title="' + escHtml(icon.replace('fa-','')) + '">' +
                '<i class="fas ' + escHtml(icon) + '"></i>' +
                '</button>'
            );
        });
    }

    $(document).on('click', '.sbp-icon-trigger', function(e){
        e.preventDefault(); openIconPicker($(this));
    });
    $(document).on('click', '#sbp-icon-modal-close, #sbp-icon-modal-overlay', closeIconPicker);
    $(document).on('input', '#sbp-icon-search', function(){ renderIconGrid($(this).val()); });
    $(document).on('keydown', function(e){ if (e.key==='Escape') closeIconPicker(); });

    $(document).on('click', '.sbp-icon-option', function(){
        var icon = $(this).data('icon');
        if (!$currentIconTarget) return;
        // Update preview icon on the trigger button
        $currentIconTarget.find('.sbp-icon-preview').attr('class', 'fas ' + icon + ' sbp-icon-preview');
        // Store value in hidden sibling input (works for both cat and grp triggers)
        $currentIconTarget.data('selected-icon', icon);
        var $hidden = $currentIconTarget.siblings('input[type="hidden"].sbp-icon-val');
        if ($hidden.length) $hidden.val(icon);
        closeIconPicker();
    });

    /* ════════════════════════════════════════════════════════════════
       SERVICE CATEGORIES BUILDER
    ════════════════════════════════════════════════════════════════ */
    var catIndex = 0;

    function getCatTabOptions() {
        var opts = '<option value="">' + escHtml('— Select tab —') + '</option>';
        $('#sbp-categories-list .sbp-cat-card').each(function(){
            var id   = $(this).data('cat-id');
            var name = $(this).find('.sbp-cat-name').val() || 'Category';
            opts += '<option value="' + escHtml(id) + '">' + escHtml(name) + '</option>';
        });
        return opts;
    }

    /* ── Render helpers ─────────────────────────────────────────── */
    function renderCategory(cat, idx) {
        var $tmpl = $($('#sbp-tmpl-category').prop('content')).find('.sbp-cat-card').clone();
        $tmpl.attr('data-cat-id', cat.id);
        $tmpl.html($tmpl.html().replace(/__IDX__/g, idx).replace(/__CID__/g, escHtml(cat.id)));
        $tmpl.find('.sbp-cat-id-val').val(cat.id);
        $tmpl.find('.sbp-cat-name').val(cat.name || '');
        $tmpl.find('.sbp-cat-active').prop('checked', !!cat.active);
        $tmpl.find('.sbp-cat-show-title').prop('checked', cat.show_title === undefined ? true : !!cat.show_title);
        if (cat.icon) {
            $tmpl.find('.sbp-icon-preview').first().attr('class', 'fas ' + cat.icon + ' sbp-icon-preview');
            $tmpl.find('.sbp-icon-val').first().val(cat.icon);
            $tmpl.find('.sbp-icon-trigger').first().data('selected-icon', cat.icon);
        }
        var $subList = $tmpl.find('.sbp-subcats-list');
        $.each(cat.sub_categories || [], function(si, sub){ $subList.append(renderSubcat(sub)); });
        buildSubcatNav($tmpl);
        var $bgList = $tmpl.find('.sbp-bndgroups-list').first();
        $.each(cat.bundles || [], function(bi, bg){ $bgList.append(renderBundleGroup(bg)); });
        buildBndGroupNav($tmpl);
        return $tmpl;
    }

    function renderSubcat(sub) {
        sub = sub || {};
        var $t = $($('#sbp-tmpl-subcategory').prop('content')).find('.sbp-subcat-card').clone();
        $t.attr('data-subcat-id', sub.id || uid());
        $t.find('.sbp-subcat-name').val(sub.name || '');
        $t.find('.sbp-subcat-active').prop('checked', sub.active === undefined ? true : !!sub.active);
        $t.find('.sbp-subcat-show-title').prop('checked', sub.show_title === undefined ? true : !!sub.show_title);
        var $pgList = $t.find('.sbp-pkggroups-list').first();
        $.each(sub.packages || [], function(pi, pg){ $pgList.append(renderPackageGroup(pg)); });
        buildPkgGroupNav($t);
        var $grpList = $t.find('.sbp-extra-groups-list');
        $.each(sub.extra_groups || [], function(gi, grp){ $grpList.append(renderExtraGroup(grp)); });
        return $t;
    }

    function renderBundleGroup(bg) {
        bg = bg || {};
        var $t = $($('#sbp-tmpl-bndgroup').prop('content')).find('.sbp-bndgroup-card').clone();
        $t.attr('data-bg-id', bg.id || uid());
        $t.find('.sbp-bg-name').val(bg.name || '');
        var $bl = $t.find('.sbp-bundles-list').first();
        $.each(bg.subbundles || [], function(i, sb){ $bl.append(renderBundle(sb)); });
        return $t;
    }
    function buildBndGroupNav($card) {
        var $nav = $card.find('.sbp-bndgroups-nav').first();
        var $list = $card.find('.sbp-bndgroups-list').first();
        if (!$nav.length) return;
        $nav.empty();
        $list.children('.sbp-bndgroup-card').each(function(idx){
            var $c = $(this); var id = $c.data('bg-id');
            var name = $c.find('.sbp-bg-name').first().val() || ('Group ' + (idx+1));
            $nav.append('<button type="button" class="sbp-bndgroup-tab'+(idx===0?' sbp-bndgroup-tab--active':'')+'" data-bg-id="'+escHtml(id)+'"><span class="sbp-bndgroup-tab__label">'+escHtml(name)+'</span></button>');
            $c.toggleClass('sbp-bndgroup-card--active', idx===0);
        });
    }
    function activateBndGroupCard($card, id) {
        $card.find('.sbp-bndgroups-list').first().children('.sbp-bndgroup-card').each(function(){ $(this).toggleClass('sbp-bndgroup-card--active', $(this).data('bg-id') === id); });
        $card.find('.sbp-bndgroups-nav').first().children('.sbp-bndgroup-tab').each(function(){ $(this).toggleClass('sbp-bndgroup-tab--active', $(this).data('bg-id') === id); });
    }

    function renderBundle(b) {
        b = b || {};
        var $t = $($('#sbp-tmpl-bundle').prop('content')).find('.sbp-bundle-card').clone();
        $t.attr('data-bnd-id', b.id || uid());
        $t.find('.sbp-package-card__title').text(b.name || 'Bundle');
        $t.find('.sbp-bnd-name').val(b.name || '');
        $t.find('.sbp-bnd-price').val(b.price || '');
        $t.find('.sbp-bnd-price-monthly').val(b.price_monthly || '');
        $t.find('.sbp-bnd-price-recurring').val(recurringVal(b));
        $t.find('.sbp-bnd-recurring-suffix').val(recurringSuffixVal(b));
        $t.find('.sbp-bnd-price-mode').val(b.price_mode || 'default');
        $t.find('.sbp-bnd-price-orig').val(b.price_orig || '');
        $t.find('.sbp-bnd-price-monthly-mode').val(b.price_monthly_mode || 'default');
        $t.find('.sbp-bnd-price-monthly-orig').val(b.price_monthly_orig || '');
        $t.find('.sbp-bnd-price-recurring-mode').val(b.price_recurring_mode || 'default');
        $t.find('.sbp-bnd-price-recurring-orig').val(b.price_recurring_orig || '');
        $t.find('.sbp-bnd-badge').val(b.badge || '');
        $t.find('.sbp-bnd-description').val(b.description || '');
        $t.find('.sbp-bnd-features').val(b.features || '');
        $t.find('.sbp-bnd-active').prop('checked', b.active === undefined ? true : !!b.active);
        var $bsi = $t.find('.sbp-subitems-list').first();
        $.each(b.subitems || [], function(i, si){ $bsi.append(renderSubitem(si)); });
        return $t;
    }

    function recurringVal(o){ o=o||{}; if (parseFloat(o.price_recurring)>0) return o.price_recurring; var a=parseFloat(o.price_annual)||0; if(a>0) return o.price_annual; return ''; }
    function recurringSuffixVal(o){ o=o||{}; if(o.recurring_suffix) return o.recurring_suffix; if((parseFloat(o.price_annual)||0)>0 && !(parseFloat(o.price_monthly)>0)) return '/yr'; return '/mo'; }

    function renderSubitem(si) {
        si = si || {};
        var $r = $('<div class="sbp-subitem-row"><input type="text" class="sbp-admin-input sbp-si-name" placeholder="Item name"><input type="number" class="sbp-admin-input sbp-si-price" step="0.01" min="0" placeholder="Price (optional)"><button type="button" class="sbp-admin-btn sbp-admin-btn--danger sbp-si-delete"><i class="fas fa-xmark"></i></button></div>');
        $r.find('.sbp-si-name').val(si.name || '');
        $r.find('.sbp-si-price').val((si.price || si.price === 0) ? si.price : '');
        return $r;
    }
    function collectSubitems($el) {
        var out = [];
        $el.find('.sbp-subitems-list').first().children('.sbp-subitem-row').each(function(){
            var $r = $(this);
            var nm = $r.find('.sbp-si-name').val();
            if (!nm) return;
            out.push({ name: nm, price: parseFloat($r.find('.sbp-si-price').val()) || 0 });
        });
        return out;
    }

    function renderPackageGroup(pg) {
        pg = pg || {};
        var $t = $($('#sbp-tmpl-pkggroup').prop('content')).find('.sbp-pkggroup-card').clone();
        $t.attr('data-pg-id', pg.id || uid());
        $t.find('.sbp-pg-name').val(pg.name || '');
        var $pl = $t.find('.sbp-packages-list').first();
        $.each(pg.subpackages || [], function(i, sp){ $pl.append(renderPackage(sp)); });
        return $t;
    }
    function buildPkgGroupNav($card) {
        var $nav = $card.find('.sbp-pkggroups-nav').first();
        var $list = $card.find('.sbp-pkggroups-list').first();
        if (!$nav.length) return;
        $nav.empty();
        $list.children('.sbp-pkggroup-card').each(function(idx){
            var $c = $(this); var id = $c.data('pg-id');
            var name = $c.find('.sbp-pg-name').first().val() || ('Group ' + (idx+1));
            $nav.append('<button type="button" class="sbp-pkggroup-tab'+(idx===0?' sbp-pkggroup-tab--active':'')+'" data-pg-id="'+escHtml(id)+'"><span class="sbp-pkggroup-tab__label">'+escHtml(name)+'</span></button>');
            $c.toggleClass('sbp-pkggroup-card--active', idx===0);
        });
    }
    function activatePkgGroupCard($card, id) {
        $card.find('.sbp-pkggroups-list').first().children('.sbp-pkggroup-card').each(function(){ $(this).toggleClass('sbp-pkggroup-card--active', $(this).data('pg-id') === id); });
        $card.find('.sbp-pkggroups-nav').first().children('.sbp-pkggroup-tab').each(function(){ $(this).toggleClass('sbp-pkggroup-tab--active', $(this).data('pg-id') === id); });
    }

    function renderPackage(pkg) {
        var $t = $($('#sbp-tmpl-package').prop('content')).find('.sbp-package-card').clone();
        $t.attr('data-pkg-id', pkg.id || uid());
        $t.find('.sbp-package-card__title').text(pkg.name || 'Package');
        $t.find('.sbp-pkg-name').val(pkg.name || '');
        $t.find('.sbp-pkg-price').val(pkg.price || '');
        $t.find('.sbp-pkg-price-monthly').val(pkg.price_monthly || '');
        $t.find('.sbp-pkg-price-recurring').val(recurringVal(pkg));
        $t.find('.sbp-pkg-recurring-suffix').val(recurringSuffixVal(pkg));
        $t.find('.sbp-pkg-price-mode').val(pkg.price_mode || 'default');
        $t.find('.sbp-pkg-price-orig').val(pkg.price_orig || '');
        $t.find('.sbp-pkg-price-monthly-mode').val(pkg.price_monthly_mode || 'default');
        $t.find('.sbp-pkg-price-monthly-orig').val(pkg.price_monthly_orig || '');
        $t.find('.sbp-pkg-price-recurring-mode').val(pkg.price_recurring_mode || 'default');
        $t.find('.sbp-pkg-price-recurring-orig').val(pkg.price_recurring_orig || '');
        $t.find('.sbp-pkg-badge').val(pkg.badge || '');
        $t.find('.sbp-pkg-description').val(pkg.description || '');
        $t.find('.sbp-pkg-features').val(pkg.features || '');
        $t.find('.sbp-pkg-active').prop('checked', !!pkg.active);
        var $psi = $t.find('.sbp-subitems-list').first();
        $.each(pkg.subitems || [], function(i, si){ $psi.append(renderSubitem(si)); });
        return $t;
    }

    function renderExtraGroup(grp) {
        var $t = $($('#sbp-tmpl-extra-group').prop('content')).find('.sbp-extra-group-card').clone();
        $t.attr('data-grp-id', grp.id || uid());
        $t.find('.sbp-grp-name').val(grp.name || '');
        $t.find('.sbp-grp-active').prop('checked', !!grp.active);
        $t.find('.sbp-grp-show-title').prop('checked', grp.show_title === undefined ? true : !!grp.show_title);
        if (grp.icon) {
            $t.find('.sbp-icon-preview').attr('class', 'fas ' + grp.icon + ' sbp-icon-preview');
            $t.find('.sbp-icon-val').val(grp.icon);
            $t.find('.sbp-icon-trigger').data('selected-icon', grp.icon);
        }
        $t.data('grp-type', grp.type || '');
        var $scList = $t.find('.sbp-sub-cats-list');
        $.each(grp.service_categories || [], function(sci, sc){ $scList.append(renderSubCat(sc)); });
        return $t;
    }

    function renderSubCat(sc) {
        var $t = $($('#sbp-tmpl-sub-cat').prop('content')).find('.sbp-sub-cat-card').clone();
        $t.find('.sbp-sc-name').val(sc.name || '');
        $t.find('.sbp-sc-active').prop('checked', !!sc.active);
        $t.find('.sbp-sc-show-title').prop('checked', sc.show_title === undefined ? true : !!sc.show_title);
        var $ssList = $t.find('.sbp-subservices-list');
        $.each(sc.subservices || [], function(ssi, ss){ $ssList.append(renderSubService(ss)); });
        return $t;
    }

    function renderSubService(ss) {
        var $t = $($('#sbp-tmpl-subservice').prop('content')).find('.sbp-subservice-row').clone();
        $t.find('.sbp-ss-name').val(ss.name || '');
        $t.find('.sbp-ss-price').val(ss.price || '');
        $t.find('.sbp-ss-price-monthly').val(ss.price_monthly || '');
        $t.find('.sbp-ss-price-recurring').val(recurringVal(ss));
        $t.find('.sbp-ss-recurring-suffix').val(recurringSuffixVal(ss));
        $t.find('.sbp-ss-type').val(ss.type || 'checkbox');
        $t.find('.sbp-ss-desc').val(ss.description || '');
        $t.find('.sbp-ss-price-label').val(ss.price_label || 'One-Off');
        $t.find('.sbp-ss-price-monthly-label').val(ss.price_monthly_label || 'Monthly');
        $t.find('.sbp-ss-price-recurring-label').val(ss.price_recurring_label || 'Annual');
        return $t;
    }

    /* ── Bootstrap ───────────────────────────────────────────────── */
    function rebuildCatNav() {
        var $nav = $('#sbp-cats-nav-list'); if (!$nav.length) return;
        $nav.empty();
        $('#sbp-categories-list .sbp-cat-card').each(function(){
            var $c = $(this); var id = $c.data('cat-id');
            var name = $c.find('.sbp-cat-name').val() || 'Untitled';
            var active = $c.hasClass('sbp-cat-card--active');
            $nav.append('<button type="button" class="sbp-cat-nav-item'+(active?' sbp-cat-nav-item--active':'')+'" data-cat-id="'+escHtml(id)+'"><i class="fas fa-layer-group"></i> <span class="sbp-cat-nav-item__label">'+escHtml(name)+'</span></button>');
        });
    }
    function activateCatCard(id) {
        $('#sbp-categories-list .sbp-cat-card').each(function(){ $(this).toggleClass('sbp-cat-card--active', $(this).data('cat-id') === id); });
        $('#sbp-cats-nav-list .sbp-cat-nav-item').each(function(){ $(this).toggleClass('sbp-cat-nav-item--active', $(this).data('cat-id') === id); });
    }

    function buildSubcatNav($card) {
        var $nav = $card.find('.sbp-subcats-nav').first();
        var $list = $card.find('.sbp-subcats-list').first();
        if (!$nav.length) return;
        $nav.empty();
        $list.children('.sbp-subcat-card').each(function(idx){
            var $c = $(this); var id = $c.data('subcat-id');
            var name = $c.find('.sbp-subcat-name').first().val() || ('Sub ' + (idx+1));
            $nav.append('<button type="button" class="sbp-subcat-tab'+(idx===0?' sbp-subcat-tab--active':'')+'" data-subcat-id="'+escHtml(id)+'"><span class="sbp-subcat-tab__label">'+escHtml(name)+'</span></button>');
            $c.toggleClass('sbp-subcat-card--active', idx===0);
        });
    }
    function activateSubcatCard($card, id) {
        $card.find('.sbp-subcats-list').first().children('.sbp-subcat-card').each(function(){ $(this).toggleClass('sbp-subcat-card--active', $(this).data('subcat-id') === id); });
        $card.find('.sbp-subcats-nav').first().children('.sbp-subcat-tab').each(function(){ $(this).toggleClass('sbp-subcat-tab--active', $(this).data('subcat-id') === id); });
    }

    function initCategories() {
        var $list = $('#sbp-categories-list');
        if (!$list.length) return;
        $list.empty(); catIndex = 0;
        $.each(data.categories || [], function(i, cat){ $list.append(renderCategory(cat, catIndex++)); });
        rebuildCatNav();
        var $first = $('#sbp-categories-list .sbp-cat-card').first();
        if ($first.length) activateCatCard($first.data('cat-id'));
        setTimeout(updateGroupTypeSelects, 60);
        setTimeout(initPackageSortable, 80);
        initCatSortable();
    }

    function updateGroupTypeSelects() {
        var opts = getCatTabOptions();
        $('.sbp-grp-type').each(function(){
            var $s = $(this);
            var cur = $s.val() || $s.closest('.sbp-extra-group-card').data('grp-type') || '';
            $s.html(opts);
            if (cur) $s.val(cur);
        });
    }

    /* ── Category CRUD ───────────────────────────────────────────── */
    $(document).on('click', '#sbp-add-category', function(){
        var id = uid();
        var $card = renderCategory({ id: id, name:'', active:1, icon:'', show_title:1,
            sub_categories:[ { id: uid(), name:'', active:1, show_title:1, packages:[], extra_groups:[] } ] }, catIndex++);
        $('#sbp-categories-list').append($card);
        rebuildCatNav();
        activateCatCard(id);
        $card.find('.sbp-subcat-card__body').first().show();
        $card.find('.sbp-cat-name').trigger('focus');
        initPackageSortable();
    });

    /* ── Sub-category CRUD ───────────────────────────────────────── */
    $(document).on('click', '.sbp-add-subcat', function(){
        var $list = $(this).closest('.sbp-cat-section').find('.sbp-subcats-list').first();
        var $sub = renderSubcat({ id: uid(), name:'', active:1, show_title:1, packages:[], extra_groups:[] });
        $list.append($sub);
        var $card = $(this).closest('.sbp-cat-card');
        buildSubcatNav($card);
        activateSubcatCard($card, $sub.data('subcat-id'));
        $sub.find('.sbp-subcat-name').trigger('focus');
        initPackageSortable();
    });
    $(document).on('click', '.sbp-subcat-delete', function(){
        if (!confirm(i18n.confirmDelete)) return;
        var $card = $(this).closest('.sbp-cat-card');
        $(this).closest('.sbp-subcat-card').remove();
        buildSubcatNav($card);
        var $f = $card.find('.sbp-subcats-list').first().children('.sbp-subcat-card').first();
        if ($f.length) activateSubcatCard($card, $f.data('subcat-id'));
    });
    $(document).on('click', '.sbp-subcat-toggle-body', function(){
        var $body = $(this).closest('.sbp-subcat-card').find('.sbp-subcat-card__body').first();
        $body.toggle();
        $(this).find('i').toggleClass('fa-chevron-down fa-chevron-up');
    });

    /* ── Package Group CRUD ── */
    $(document).on('click', '.sbp-add-pkggroup', function(){
        var $sc = $(this).closest('.sbp-subcat-card');
        var $pg = renderPackageGroup({ id: uid(), name:'', subpackages:[] });
        $sc.find('.sbp-pkggroups-list').first().append($pg);
        buildPkgGroupNav($sc);
        activatePkgGroupCard($sc, $pg.data('pg-id'));
        $pg.find('.sbp-pg-name').trigger('focus');
    });
    $(document).on('click', '.sbp-pg-delete', function(){
        if(!confirm(i18n.confirmDelete)) return;
        var $sc = $(this).closest('.sbp-subcat-card');
        $(this).closest('.sbp-pkggroup-card').remove();
        buildPkgGroupNav($sc);
        var $f = $sc.find('.sbp-pkggroups-list').first().children('.sbp-pkggroup-card').first();
        if($f.length) activatePkgGroupCard($sc, $f.data('pg-id'));
    });
    $(document).on('click', '.sbp-pkggroup-tab', function(){ activatePkgGroupCard($(this).closest('.sbp-subcat-card'), $(this).data('pg-id')); });
    $(document).on('input', '.sbp-pg-name', function(){
        var $sc=$(this).closest('.sbp-subcat-card'); var id=$(this).closest('.sbp-pkggroup-card').data('pg-id');
        $sc.find('.sbp-pkggroups-nav .sbp-pkggroup-tab[data-pg-id="'+id+'"] .sbp-pkggroup-tab__label').text($(this).val()||'Group');
    });

    /* ── Bundle CRUD ───────────────────────── */
    $(document).on('click', '.sbp-add-bundle', function(){
        var $list = $(this).closest('.sbp-bndgroup-card').find('.sbp-bundles-list').first();
        var $b = renderBundle({ id: uid(), name:'', price:0, active:1 });
        $list.append($b);
        $b.find('.sbp-package-card__body').first().show();
        $b.find('.sbp-bnd-name').trigger('focus');
    });

    /* ── Bundle Group CRUD ── */
    $(document).on('click', '.sbp-add-bndgroup', function(){
        var $cat = $(this).closest('.sbp-cat-card');
        var $bg = renderBundleGroup({ id: uid(), name:'', subbundles:[] });
        $cat.find('.sbp-bndgroups-list').first().append($bg);
        buildBndGroupNav($cat);
        activateBndGroupCard($cat, $bg.data('bg-id'));
        $bg.find('.sbp-bg-name').trigger('focus');
    });
    $(document).on('click', '.sbp-bg-delete', function(){
        if(!confirm(i18n.confirmDelete)) return;
        var $cat = $(this).closest('.sbp-cat-card');
        $(this).closest('.sbp-bndgroup-card').remove();
        buildBndGroupNav($cat);
        var $f = $cat.find('.sbp-bndgroups-list').first().children('.sbp-bndgroup-card').first();
        if($f.length) activateBndGroupCard($cat, $f.data('bg-id'));
    });
    $(document).on('click', '.sbp-bndgroup-tab', function(){ activateBndGroupCard($(this).closest('.sbp-cat-card'), $(this).data('bg-id')); });
    $(document).on('input', '.sbp-bg-name', function(){
        var $cat=$(this).closest('.sbp-cat-card'); var id=$(this).closest('.sbp-bndgroup-card').data('bg-id');
        $cat.find('.sbp-bndgroups-nav .sbp-bndgroup-tab[data-bg-id="'+id+'"] .sbp-bndgroup-tab__label').text($(this).val()||'Group');
    });
    $(document).on('click', '.sbp-bnd-delete', function(){
        if (!confirm(i18n.confirmDelete)) return;
        $(this).closest('.sbp-bundle-card').remove();
    });
    $(document).on('click', '.sbp-bnd-toggle-body', function(){
        var $body = $(this).closest('.sbp-bundle-card').find('.sbp-package-card__body').first();
        $body.toggle();
        $(this).find('i').toggleClass('fa-chevron-down fa-chevron-up');
    });
    $(document).on('input', '.sbp-bnd-name', function(){
        $(this).closest('.sbp-bundle-card').find('.sbp-package-card__title').text($(this).val() || 'Bundle');
    });
    $(document).on('click', '.sbp-cat-delete', function(){
        if (!confirm(i18n.confirmDelete)) return;
        var $card = $(this).closest('.sbp-cat-card');
        var wasActive = $card.hasClass('sbp-cat-card--active');
        $card.remove();
        rebuildCatNav();
        if (wasActive) { var $f = $('#sbp-categories-list .sbp-cat-card').first(); if ($f.length) activateCatCard($f.data('cat-id')); }
    });
    $(document).on('click', '.sbp-cat-toggle-body', function(){
        var $body = $(this).closest('.sbp-cat-card').find('.sbp-cat-card__body');
        $body.toggle();
        $(this).find('i').toggleClass('fa-chevron-down fa-chevron-up');
    });
    $(document).on('input', '.sbp-cat-name', updateGroupTypeSelects);
    $(document).on('input', '.sbp-cat-name', function(){
        var id = $(this).closest('.sbp-cat-card').data('cat-id');
        $('#sbp-cats-nav-list .sbp-cat-nav-item[data-cat-id="'+id+'"] .sbp-cat-nav-item__label').text($(this).val() || 'Untitled');
    });
    $(document).on('click', '.sbp-cat-nav-item', function(){ activateCatCard($(this).data('cat-id')); });
    $(document).on('click', '.sbp-subcat-tab', function(){ activateSubcatCard($(this).closest('.sbp-cat-card'), $(this).data('subcat-id')); });
    $(document).on('input', '.sbp-subcat-name', function(){
        var $card=$(this).closest('.sbp-cat-card'); var id=$(this).closest('.sbp-subcat-card').data('subcat-id');
        $card.find('.sbp-subcats-nav .sbp-subcat-tab[data-subcat-id="'+id+'"] .sbp-subcat-tab__label').text($(this).val() || 'Sub');
    });
    $(document).on('click', '.sbp-inner-tab', function(){
        var $card = $(this).closest('.sbp-cat-card'); var which = $(this).data('inner');
        $card.find('.sbp-inner-tab').removeClass('sbp-inner-tab--active');
        $(this).addClass('sbp-inner-tab--active');
        $card.find('.sbp-inner-panel').each(function(){ $(this).toggle($(this).data('inner') === which); });
    });

    /* ── Package CRUD ────────────────────────────────────────────── */
    $(document).on('click', '.sbp-add-package', function(){
        var $pkgList = $(this).closest('.sbp-pkggroup-card').find('.sbp-packages-list').first();
        var $pkg = renderPackage({ id:uid(), name:'', price:0, active:1 });
        $pkgList.append($pkg);
        $pkg.find('.sbp-package-card__body').show();
        $pkg.find('.sbp-pkg-name').trigger('focus');
        initPackageSortable();
    });
    $(document).on('click', '.sbp-add-subitem', function(){
        $(this).closest('.sbp-admin-field').find('.sbp-subitems-list').first().append(renderSubitem({}));
    });
    $(document).on('click', '.sbp-si-delete', function(){ $(this).closest('.sbp-subitem-row').remove(); });
    $(document).on('click', '.sbp-pkg-delete', function(){
        if (!confirm(i18n.confirmDelete)) return;
        $(this).closest('.sbp-package-card').remove();
    });
    $(document).on('click', '.sbp-pkg-toggle-body', function(){
        var $body = $(this).closest('.sbp-package-card').find('.sbp-package-card__body');
        $body.toggle();
        $(this).find('i').toggleClass('fa-chevron-down fa-chevron-up');
    });
    $(document).on('input', '.sbp-pkg-name', function(){
        $(this).closest('.sbp-package-card').find('.sbp-package-card__title').text($(this).val() || 'Package');
    });

    /* ── Extra Group CRUD ────────────────────────────────────────── */
    $(document).on('click', '.sbp-add-extra-group', function(){
        var $grpList = $(this).closest('.sbp-cat-section').find('.sbp-extra-groups-list');
        /* Default the group to the category it is being created under, so it
           appears on the frontend even if the user doesn't touch the dropdown. */
        var parentCatId = $(this).closest('.sbp-cat-card').data('cat-id') || '';
        var $grp = renderExtraGroup({ id:uid(), name:'', active:1, show_title:1, type:parentCatId, service_categories:[] });
        $grpList.append($grp);
        $grp.find('.sbp-grp-type').html(getCatTabOptions());
        if (parentCatId) $grp.find('.sbp-grp-type').val(String(parentCatId));
        $grp.find('.sbp-extra-group-card__body').show();
        $grp.find('.sbp-grp-name').trigger('focus');
    });
    $(document).on('click', '.sbp-grp-delete', function(){
        if (!confirm(i18n.confirmDelete)) return;
        $(this).closest('.sbp-extra-group-card').remove();
    });
    $(document).on('click', '.sbp-grp-toggle-body', function(){
        var $body = $(this).closest('.sbp-extra-group-card').find('.sbp-extra-group-card__body');
        $body.toggle();
        $(this).find('i').toggleClass('fa-chevron-down fa-chevron-up');
    });

    /* ── Sub-category CRUD ───────────────────────────────────────── */
    $(document).on('click', '.sbp-add-sub-cat', function(){
        var $scList = $(this).closest('.sbp-grp-section').find('.sbp-sub-cats-list');
        var $sc = renderSubCat({ name:'', active:1, show_title:1, subservices:[] });
        $scList.append($sc);
        $sc.find('.sbp-sc-name').trigger('focus');
    });
    $(document).on('click', '.sbp-sc-delete', function(){
        if (!confirm(i18n.confirmDelete)) return;
        $(this).closest('.sbp-sub-cat-card').remove();
    });
    $(document).on('click', '.sbp-sc-toggle-body', function(){
        var $body = $(this).closest('.sbp-sub-cat-card').find('.sbp-sub-cat-card__body');
        $body.toggle();
        $(this).find('i').toggleClass('fa-chevron-down fa-chevron-up');
    });

    /* ── Sub-service CRUD ────────────────────────────────────────── */
    $(document).on('click', '.sbp-add-subservice', function(){
        var $ssList = $(this).closest('.sbp-sub-cat-card__body').find('.sbp-subservices-list');
        var $ss = renderSubService({ name:'', price:0, type:'checkbox' });
        $ssList.append($ss);
        $ss.find('.sbp-ss-name').trigger('focus');
    });
    $(document).on('click', '.sbp-ss-delete', function(){
        $(this).closest('.sbp-subservice-row').remove();
    });

    /* ── Collect all categories ──────────────────────────────────── */
    function collectCategories() {
        var result = [];
        $('#sbp-categories-list .sbp-cat-card').each(function(){
            var $c = $(this);
            var cat = {
                id:         $c.data('cat-id'),
                name:       $c.find('.sbp-cat-name').val(),
                icon:       $c.find('.sbp-icon-trigger').first().data('selected-icon') || $c.find('.sbp-icon-val').first().val() || '',
                active:     $c.find('.sbp-cat-active').is(':checked') ? 1 : 0,
                show_title: $c.find('.sbp-cat-show-title').is(':checked') ? 1 : 0,
                sub_categories: []
            };
            $c.find('.sbp-subcats-list > .sbp-subcat-card').each(function(){
                var $s = $(this);
                var sub = {
                    id:         $s.data('subcat-id') || uid(),
                    name:       $s.find('.sbp-subcat-name').val(),
                    icon:       '',
                    active:     $s.find('.sbp-subcat-active').is(':checked') ? 1 : 0,
                    show_title: $s.find('.sbp-subcat-show-title').is(':checked') ? 1 : 0,
                    packages:   [],
                    extra_groups: []
                };
                $s.find('.sbp-pkggroups-list > .sbp-pkggroup-card').each(function(){
                    var $pg = $(this);
                    var _grp = { id: $pg.data('pg-id') || uid(), name: $pg.find('.sbp-pg-name').first().val(), subpackages: [] };
                    $pg.find('.sbp-packages-list > .sbp-package-card').each(function(){
                    var $p = $(this);
                    _grp.subpackages.push({
                        id: $p.data('pkg-id') || uid(),
                        name: $p.find('.sbp-pkg-name').val(),
                        price: parseFloat($p.find('.sbp-pkg-price').val()) || 0,
                        price_monthly: parseFloat($p.find('.sbp-pkg-price-monthly').val()) || 0,
                        price_recurring: parseFloat($p.find('.sbp-pkg-price-recurring').val()) || 0,
                        recurring_suffix: $p.find('.sbp-pkg-recurring-suffix').val() || '/mo',
                        price_mode: $p.find('.sbp-pkg-price-mode').val() || 'default',
                        price_orig: parseFloat($p.find('.sbp-pkg-price-orig').val()) || 0,
                        price_monthly_mode: $p.find('.sbp-pkg-price-monthly-mode').val() || 'default',
                        price_monthly_orig: parseFloat($p.find('.sbp-pkg-price-monthly-orig').val()) || 0,
                        price_recurring_mode: $p.find('.sbp-pkg-price-recurring-mode').val() || 'default',
                        price_recurring_orig: parseFloat($p.find('.sbp-pkg-price-recurring-orig').val()) || 0,
                        badge: $p.find('.sbp-pkg-badge').val(),
                        description: $p.find('.sbp-pkg-description').val(),
                        features: $p.find('.sbp-pkg-features').val(),
                        subitems: collectSubitems($p),
                        active: $p.find('.sbp-pkg-active').is(':checked') ? 1 : 0
                    });
                    });
                    sub.packages.push(_grp);
                });
                $s.find('.sbp-extra-groups-list > .sbp-extra-group-card').each(function(){
                    var $g = $(this);
                    var grp = {
                        id:         $g.data('grp-id') || uid(),
                        name:       $g.find('.sbp-grp-name').val(),
                        icon:       $g.find('.sbp-icon-trigger').first().data('selected-icon') || $g.find('.sbp-icon-val').first().val() || '',
                        type:       sub.id,
                        active:     $g.find('.sbp-grp-active').is(':checked') ? 1 : 0,
                        show_title: $g.find('.sbp-grp-show-title').is(':checked') ? 1 : 0,
                        service_categories: []
                    };
                    $g.find('.sbp-sub-cat-card').each(function(){
                        var $sc = $(this);
                        var sc = {
                            id:         uid(),
                            name:       $sc.find('.sbp-sc-name').val(),
                            active:     $sc.find('.sbp-sc-active').is(':checked') ? 1 : 0,
                            show_title: $sc.find('.sbp-sc-show-title').is(':checked') ? 1 : 0,
                            subservices: []
                        };
                        $sc.find('.sbp-subservice-row').each(function(){
                            var $ss = $(this);
                            sc.subservices.push({
                                id:    uid(),
                                name:  $ss.find('.sbp-ss-name').val(),
                                price: parseFloat($ss.find('.sbp-ss-price').val()) || 0,
                                price_monthly: parseFloat($ss.find('.sbp-ss-price-monthly').val()) || 0,
                                price_recurring: parseFloat($ss.find('.sbp-ss-price-recurring').val()) || 0,
                                recurring_suffix: $ss.find('.sbp-ss-recurring-suffix').val() || '/mo',
                                type:  $ss.find('.sbp-ss-type').val(),
                                description: $ss.find('.sbp-ss-desc').val(),
                                price_label: $ss.find('.sbp-ss-price-label').val(),
                                price_monthly_label: $ss.find('.sbp-ss-price-monthly-label').val(),
                                price_recurring_label: $ss.find('.sbp-ss-price-recurring-label').val()
                            });
                        });
                        grp.service_categories.push(sc);
                    });
                    sub.extra_groups.push(grp);
                });
                cat.sub_categories.push(sub);
            });
            cat.bundles = [];
            $c.find('.sbp-bndgroups-list > .sbp-bndgroup-card').each(function(){
                var $bg = $(this);
                var _bgrp = { id: $bg.data('bg-id') || uid(), name: $bg.find('.sbp-bg-name').first().val(), subbundles: [] };
                $bg.find('.sbp-bundles-list > .sbp-bundle-card').each(function(){
                var $b = $(this);
                _bgrp.subbundles.push({
                    id: $b.data('bnd-id') || uid(),
                    name: $b.find('.sbp-bnd-name').val(),
                    price: parseFloat($b.find('.sbp-bnd-price').val()) || 0,
                    price_monthly: parseFloat($b.find('.sbp-bnd-price-monthly').val()) || 0,
                    price_recurring: parseFloat($b.find('.sbp-bnd-price-recurring').val()) || 0,
                    recurring_suffix: $b.find('.sbp-bnd-recurring-suffix').val() || '/mo',
                    price_mode: $b.find('.sbp-bnd-price-mode').val() || 'default',
                    price_orig: parseFloat($b.find('.sbp-bnd-price-orig').val()) || 0,
                    price_monthly_mode: $b.find('.sbp-bnd-price-monthly-mode').val() || 'default',
                    price_monthly_orig: parseFloat($b.find('.sbp-bnd-price-monthly-orig').val()) || 0,
                    price_recurring_mode: $b.find('.sbp-bnd-price-recurring-mode').val() || 'default',
                    price_recurring_orig: parseFloat($b.find('.sbp-bnd-price-recurring-orig').val()) || 0,
                    badge: $b.find('.sbp-bnd-badge').val(),
                    description: $b.find('.sbp-bnd-description').val(),
                    features: $b.find('.sbp-bnd-features').val(),
                    subitems: collectSubitems($b),
                    active: $b.find('.sbp-bnd-active').is(':checked') ? 1 : 0
                });
                });
                cat.bundles.push(_bgrp);
            });
            result.push(cat);
        });
        return result;
    }

    $(document).on('click', '#sbp-save-categories', function(){
        ajaxSave('service_categories', { categories: JSON.stringify(collectCategories()) }, $(this));
    });

    /* ── Sortable ────────────────────────────────────────────────── */
    function initCatSortable() {
        if (!$.fn.sortable) return;
        $('#sbp-categories-list').sortable({ handle: '.sbp-cat-card__drag-handle', tolerance: 'pointer' });
    }
    function initPackageSortable() {
        if (!$.fn.sortable) return;
        $('#sbp-categories-list .sbp-packages-list').each(function(){
            var $l = $(this);
            if ($l.data('sbpSortable')) return;
            $l.data('sbpSortable', true);
            $l.sortable({ handle: '.sbp-package-card__drag-handle', items: '> .sbp-package-card', tolerance: 'pointer' });
        });
    }

    /* ════════════════════════════════════════════════════════════════
       FORM BUILDER
    ════════════════════════════════════════════════════════════════ */
    function initFormBuilder() {
        var $tbody = $('#sbp-form-fields-tbody');
        if (!$tbody.length) return;
        $tbody.empty();
        $.each(data.formFields || [], function(i, f){ $tbody.append(renderFormFieldRow(f)); });
        if ($.fn.sortable) {
            $tbody.sortable({ handle: '.sbp-drag-handle', axis:'y', tolerance:'pointer' });
        }
    }

    function renderFormFieldRow(field) {
        var $t = $($('#sbp-tmpl-form-field-row').prop('content')).find('.sbp-form-field-row').clone();
        $t.attr('data-field-id', field.id || uid());
        $t.find('.sbp-ff-label').val(field.label || '');
        $t.find('.sbp-ff-type').val(field.type || 'text');
        $t.find('.sbp-ff-options').val(field.options || '');
        $t.find('.sbp-ff-required').prop('checked', !!field.required);
        $t.find('.sbp-ff-visible').prop('checked', field.visible === undefined ? true : (field.visible !== 0 && field.visible !== '0'));
        return $t;
    }

    $(document).on('click', '#sbp-add-field', function(){
        var $row = renderFormFieldRow({ id: uid(), label:'', type:'text', required:0, visible:1 });
        $('#sbp-form-fields-tbody').append($row);
        $row.find('.sbp-ff-label').trigger('focus');
    });
    $(document).on('click', '.sbp-ff-delete', function(){
        $(this).closest('.sbp-form-field-row').remove();
    });

    function collectFormFields() {
        var fields = [];
        $('#sbp-form-fields-tbody .sbp-form-field-row').each(function(){
            var $r = $(this);
            fields.push({
                id:       $r.data('field-id'),
                label:    $r.find('.sbp-ff-label').val(),
                type:     $r.find('.sbp-ff-type').val(),
                options:  $r.find('.sbp-ff-options').val(),
                required: $r.find('.sbp-ff-required').is(':checked') ? 1 : 0,
                visible:  $r.find('.sbp-ff-visible').is(':checked') ? 1 : 0
            });
        });
        return fields;
    }

    $(document).on('click', '#sbp-save-form-fields', function(){
        ajaxSave('form_builder', { form_fields: JSON.stringify(collectFormFields()) }, $(this));
    });

    /* ════════════════════════════════════════════════════════════════
       CURRENCIES
    ════════════════════════════════════════════════════════════════ */
    function initCurrencies() {
        var $tbody = $('#sbp-currencies-tbody');
        if (!$tbody.length) return;
        $tbody.empty();
        $.each(data.currencies || [], function(i, c){ $tbody.append(renderCurrencyRow(c)); });
    }

    function renderCurrencyRow(cur) {
        var $t = $($('#sbp-tmpl-currency-row').prop('content')).find('.sbp-currency-row').clone();
        $t.find('.sbp-cur-code').val(cur.code || '');
        $t.find('.sbp-cur-symbol').val(cur.symbol || '');
        $t.find('.sbp-cur-label').val(cur.label || '');
        $t.find('.sbp-cur-position').val(cur.position || 'before');
        $t.find('.sbp-cur-default').val(cur.code || '').prop('checked', !!cur.default);
        return $t;
    }

    $(document).on('click', '#sbp-add-currency', function(){
        var $row = renderCurrencyRow({ code:'', symbol:'', label:'', position:'before', default:0 });
        $('#sbp-currencies-tbody').append($row);
        $row.find('.sbp-cur-code').trigger('focus');
    });
    $(document).on('click', '.sbp-cur-delete', function(){
        $(this).closest('.sbp-currency-row').remove();
    });

    function collectCurrencies() {
        var result = [];
        $('#sbp-currencies-tbody .sbp-currency-row').each(function(){
            var $r = $(this);
            result.push({
                code:     $r.find('.sbp-cur-code').val().toUpperCase(),
                symbol:   $r.find('.sbp-cur-symbol').val(),
                label:    $r.find('.sbp-cur-label').val(),
                position: $r.find('.sbp-cur-position').val(),
                default:  $r.find('.sbp-cur-default').is(':checked') ? 1 : 0
            });
        });
        return result;
    }

    $(document).on('click', '#sbp-save-currencies', function(){
        ajaxSave('currencies', { currencies: JSON.stringify(collectCurrencies()) }, $(this));
    });

    /* ════════════════════════════════════════════════════════════════
       SUMMARY ORDER
    ════════════════════════════════════════════════════════════════ */
    function initSummaryOrder() {
        var $list = $('#sbp-summary-order-list');
        if (!$list.length) return;
        $list.empty();
        $.each(data.summaryOrder || [], function(i, s){ $list.append(renderSummarySection(s)); });
        if ($.fn.sortable) {
            $list.sortable({ handle: '.sbp-summary-section-item__drag-handle', tolerance: 'pointer' });
        }
    }

    function renderSummarySection(section) {
        var $t = $($('#sbp-tmpl-summary-section').prop('content')).find('.sbp-summary-section-item').clone();
        $t.find('.sbp-ss-label').val(section.label || '');
        $t.data('section-id', section.id || uid());
        $t.find('.sbp-ss-active').prop('checked', !!section.active);
        return $t;
    }

    $(document).on('click', '#sbp-add-summary-section', function(){
        var $item = renderSummarySection({ id: uid(), label:'', active:1 });
        $('#sbp-summary-order-list').append($item);
        $item.find('.sbp-ss-label').trigger('focus');
    });
    $(document).on('click', '.sbp-ss-delete', function(){
        $(this).closest('.sbp-summary-section-item').remove();
    });

    function collectSummaryOrder() {
        var result = [];
        $('#sbp-summary-order-list .sbp-summary-section-item').each(function(){
            var $i = $(this);
            result.push({
                id:     $i.data('section-id') || uid(),
                label:  $i.find('.sbp-ss-label').val(),
                active: $i.find('.sbp-ss-active').is(':checked') ? 1 : 0
            });
        });
        return result;
    }

    $(document).on('click', '#sbp-save-summary-order', function(){
        ajaxSave('summary_order', { summary_order: JSON.stringify(collectSummaryOrder()) }, $(this));
    });

    /* ════════════════════════════════════════════════════════════════
       BOOT
    ════════════════════════════════════════════════════════════════ */
    $(document).ready(function(){
        var tab = (new URLSearchParams(window.location.search)).get('tab') || 'general';
if (tab === 'service_categories' || document.getElementById('sbp-categories-list')) { initCategories(); initIconPicker(); }
        else if (tab === 'form_builder')  { initFormBuilder(); }
        else if (tab === 'currencies')    { initCurrencies(); }
        else if (tab === 'summary_order') { initSummaryOrder(); }
        else if (tab === 'design')        { initColorPickers(); }
    });

})(jQuery);
