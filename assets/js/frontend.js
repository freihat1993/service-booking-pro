/**
 * Service Booking Pro — Frontend JS (Shadow DOM)
 * Author: Mohammad Freihat | Version: 1.0.0
 */
(function ($) {
    'use strict';

    if (typeof sbpData === 'undefined') return;

    /* ── Config ───────────────────────────────────────────────── */
    var pricing      = sbpData.pricingSettings  || {};
    var cats         = sbpData.categories       || [];
    var fields       = sbpData.formFields       || [];
    var summaryOrder = sbpData.summaryOrder     || [];
    var redirect     = { url: '', delay: 0 };
    var showBundleDetails = true;

    /* Fix 5 — currency position: coerce to string, default to 'before' */
    var currency = {
        symbol:   String(sbpData.currencySymbol   || '$'),
        position: String(sbpData.currencyPosition || 'before'),
        space:    parseInt(sbpData.currencySpace, 10) === 1
    };
    function fmtPrice(amount) {
        var n = parseFloat(amount) || 0;
        var s = n.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        var sp = currency.space ? ' ' : '';
        return currency.position === 'after' ? s + sp + currency.symbol : currency.symbol + sp + s;
    }

    /* Fix 2 — price visibility: cast to number then compare.
       Recomputed after live config is fetched (see boot). */
    var pkgPriceVisible, ssPriceVisible, discountEnabled;
    function computePricingFlags() {
        pkgPriceVisible = parseInt(pricing.show_package_prices,   10) !== 0;
        ssPriceVisible  = parseInt(pricing.show_subservice_prices, 10) !== 0;
        discountEnabled = parseInt(pricing.discount_enabled,       10) === 1;
    }
    computePricingFlags();

    /* Discount helpers */
    function calcDiscount(subtotal) {
        if (!discountEnabled) return 0;
        var dv = parseFloat(pricing.discount_value) || 0;
        return pricing.discount_type === 'percentage'
            ? Math.round(subtotal * dv) / 100
            : Math.min(subtotal, dv);
    }

    /* ── State ───────────────────────────────────────────────── */
    var state = {
        step:          1,
        activeTabId:   null,
        selection:     {},
        period:        {},
        submissionType:'quote',
        applyDiscount: false,
        mode:          'bundles',
        bundleSel:     {},
        bundlePeriod:  'oneoff',
        bundlePeriodByCat: {},
        extraPeriod:   {},
        customCats:    []
    };
    function ensureSelection(catId) {
        if (!state.selection[catId]) {
            state.selection[catId] = { package: null, extras: {} };
        }
    }

    /* ── Pricing period helpers (One-Off / Monthly / Annual) ───────── */
    function _periodOf(subId)    { return (state.period && state.period[subId]) || 'oneoff'; }
    function _periodSuffix(subId){ var p=_periodOf(subId); return p==='monthly'?'/mo':(p==='annual'?'/yr':''); }
    function _recurringPrice(item) {
        var r = parseFloat(item.price_recurring) || 0;
        if (r > 0) return r;
        var a = parseFloat(item.price_annual) || 0; if (a > 0) return a;
        return 0;
    }
    function _recurringSuffix(item) {
        if (item.recurring_suffix) return item.recurring_suffix === 'none' ? '' : item.recurring_suffix;
        if ((parseFloat(item.price_annual)||0) > 0 && !((parseFloat(item.price_monthly)||0) > 0)) return '/yr';
        return '/mo';
    }
    function _itemPeriodSuffix(item, subId) {
        var p = _periodOf(subId);
        if (p === 'monthly') return '/mo';
        if (p === 'recurring') return _recurringSuffix(item);
        return '';
    }
    function _extraPeriodOf(subId) { return (state.extraPeriod && state.extraPeriod[subId]) || 'oneoff'; }
    function _ssPrice(ss, subId) {
        var p = _extraPeriodOf(subId);
        if (p === 'monthly') { var m = parseFloat(ss.price_monthly) || 0; return m > 0 ? m : (parseFloat(ss.price) || 0); }
        if (p === 'recurring') { var r = _recurringPrice(ss); return r > 0 ? r : (parseFloat(ss.price) || 0); }
        return parseFloat(ss.price) || 0;
    }
    function _ssSuffix(ss, subId) {
        var p = _extraPeriodOf(subId);
        if (p === 'monthly') return '/mo';
        if (p === 'recurring') return _recurringSuffix(ss);
        return '';
    }
    function _pkgPrice(pkg, subId) {
        var p = _periodOf(subId);
        if (p === 'monthly') { var m = parseFloat(pkg.price_monthly) || 0; return m > 0 ? m : (parseFloat(pkg.price) || 0); }
        if (p === 'recurring') { var r = _recurringPrice(pkg); return r > 0 ? r : (parseFloat(pkg.price) || 0); }
        return parseFloat(pkg.price) || 0;
    }
    function _renderPriceEl(pe, period) {
        var now, orig, mode, suf;
        if (period === 'monthly') { now = parseFloat(pe.dataset.monthly)||0; orig = parseFloat(pe.dataset.monthlyOrig)||0; mode = pe.dataset.monthlyMode; suf = '/mo'; }
        else if (period === 'recurring') { now = parseFloat(pe.dataset.recurring)||0; orig = parseFloat(pe.dataset.recurringOrig)||0; mode = pe.dataset.recurringMode; suf = pe.dataset.suffix || '/mo'; }
        else { now = parseFloat(pe.dataset.oneoff)||0; orig = parseFloat(pe.dataset.oneoffOrig)||0; mode = pe.dataset.oneoffMode; suf = ''; }
        /* Hide the price entirely when this tier has no value entered */
        if (!(now > 0)) { pe.style.display = 'none'; pe.innerHTML = ''; return; }
        pe.style.display = '';
        pe.innerHTML = '';
        if (mode === 'save' && orig > now) {
            var nowEl = el('span', 'sbp-price-now'); txt(nowEl, fmtPrice(now) + suf); pe.appendChild(nowEl);
            var wasEl = el('span', 'sbp-price-was'); txt(wasEl, fmtPrice(orig) + suf); pe.appendChild(wasEl);
            var svEl = el('span', 'sbp-price-save'); txt(svEl, 'Save ' + fmtPrice(orig - now)); pe.appendChild(svEl);
        } else {
            pe.textContent = fmtPrice(now) + suf;
        }
    }

    function _applyPeriod(subId, period) {
        state.period[subId] = period;
        var panel = wrap.querySelector('.sbp-subtab-panel[data-subcat-id="' + subId + '"]');
        if (panel) {
            panel.querySelectorAll('.sbp-period-tab[data-scope="packages"]').forEach(function(t){
                toggleClass(t, 'sbp-period-tab--active', t.dataset.period === period);
            });
            panel.querySelectorAll('.sbp-package-price').forEach(function(pe){ _renderPriceEl(pe, period); });
        }
        updateContinueBtn(); updateStep1Summary();
    }
    function _applyExtraPeriod(subId, period) {
        if (!state.extraPeriod) state.extraPeriod = {};
        state.extraPeriod[subId] = period;
        var panel = wrap.querySelector('.sbp-subtab-panel[data-subcat-id="' + subId + '"]');
        if (panel) {
            panel.querySelectorAll('.sbp-period-tab[data-scope="extras"]').forEach(function(t){
                toggleClass(t, 'sbp-period-tab--active', t.dataset.period === period);
            });
            panel.querySelectorAll('.sbp-sub-service-price').forEach(function(pe){ _renderPriceEl(pe, period); });
        }
        updateContinueBtn(); updateStep1Summary();
    }

    var root, wrap;

    /* ════════════════════════════════════════════════════════════
       BOOT — loads live currency then builds UI
    ════════════════════════════════════════════════════════════ */
    function boot() {
        var host = document.getElementById('sbp-form-host');
        if (!host) return;
        try { root = host.attachShadow({ mode: 'open' }); }
        catch(e) { root = host; }

        var tpl    = document.getElementById('sbp-css-tpl');
        var varTpl = document.getElementById('sbp-vars-tpl');
        if (tpl    && tpl.content)    root.appendChild(tpl.content.cloneNode(true));
        if (varTpl && varTpl.content) root.appendChild(varTpl.content.cloneNode(true));

        /* Outer 2-column layout */
        var outer = el('div', 'sbp-outer-layout');
        root.appendChild(outer);
        wrap = el('div', 'sbp-wrapper');
        append(outer, wrap);
        _buildSidebarEl(outer);
        applyStickySidebar(parseInt(sbpData.stickySidebar, 10) === 1);
        window.addEventListener('resize', positionStickySidebar);

        /*
         * Fetch live currency from PHP before building the form.
         * This bypasses any full-page / CDN / browser cache that might have
         * stale sbpData.currencySymbol baked into the HTML.
         * admin-ajax.php responses are never page-cached.
         */
        $.getJSON(sbpData.ajaxUrl, { action: 'sbp_get_config' })
            .done(function(r) {
                if (r && r.success && r.data) {
                    var d = r.data;
                    /* Fresh nonce — the one baked into cached page HTML may be stale */
                    if (d.nonce) sbpData.nonce = String(d.nonce);
                    if (d.currency) {
                        currency.symbol   = String(d.currency.symbol   || currency.symbol);
                        currency.position = String(d.currency.position || currency.position);
                        currency.space    = !!d.currency.space;
                    }
                    /* Live data — bypasses any full-page / CDN cache that may
                       have stale categories baked into the page HTML. */
                    if (Array.isArray(d.categories))   cats         = d.categories;
                    if (d.pricing)                     pricing      = d.pricing;
                    if (Array.isArray(d.formFields))   fields       = d.formFields;
                    if (Array.isArray(d.summaryOrder)) summaryOrder = d.summaryOrder;
                    if (d.redirect) { redirect.url = String(d.redirect.url || ''); redirect.delay = parseInt(d.redirect.delay, 10) || 0; }
                    if (d.showBundleDetails !== undefined) showBundleDetails = parseInt(d.showBundleDetails,10) !== 0;
                    /* Live design (colors/font) — overrides the baked vars
                       template so design edits show even on cached pages. */
                    if (d.designCss) {
                        var _ds = document.createElement('style');
                        _ds.id = 'sbp-live-vars';
                        _ds.textContent = d.designCss;
                        root.appendChild(_ds);
                    }
                    computePricingFlags();
                    applyStickySidebar(parseInt(d.stickySidebar, 10) === 1);
                }
            })
            .always(function() {
                /* Build the form whether the AJAX succeeded or not */
                _buildUI();
            });
    }

    /** A category is custom-service eligible only if active AND has at least one active sub-category. */
    function _catHasSubcats(c){ return c.active && (c.sub_categories || []).some(function(s){ return s.active; }); }

    /** Build all UI after currency is confirmed fresh */
    function _buildUI() {
        buildShell();
        buildBundlesStep();
        buildStep3Form();
        bindGlobalEvents();
        updateBundlesContinue();
        if (!cats.some(_catHasSubcats)) {
            var _cs = wrap.querySelector('#sbp-custom-service'); if (_cs) _cs.style.display = 'none';
            var _am = wrap.querySelector('#sbp-add-more-cat'); if (_am) _am.style.display = 'none';
        }
        goToStep('bundles');
    }

    /* ── DOM helpers ─────────────────────────────────────────── */
    function q(sel)    { return wrap.querySelector(sel); }
    function qa(sel)   { return Array.prototype.slice.call(wrap.querySelectorAll(sel)); }
    /* Fix 1 — sqe: shadow root uses querySelector, not getElementById */
    function sqe(id)   {
        var el = root.querySelector ? root.querySelector('#' + id) : null;
        return el;
    }
    function el(tag, cls) {
        var e = document.createElement(tag);
        if (cls) e.className = cls;
        return e;
    }
    function btn(cls)        { var b = el('button', cls); b.type = 'button'; return b; }
    function append(p, c)    { if (p && c) p.appendChild(c); }
    function txt(node, str)  { node.textContent = str; }
    /* Whitelist icon class names before they hit innerHTML — admin-saved
       values pass sanitize_text_field, which still allows quotes. */
    function safeFa(cls) { return String(cls || '').replace(/[^a-zA-Z0-9_ -]/g, ''); }
    function icon(faClass)   {
        var i = el('span', 'sbp-icon');
        i.setAttribute('aria-hidden', 'true');
        i.innerHTML = '<i class="fas ' + safeFa(faClass) + '"></i>';
        return i;
    }
    function addClass(e,c)     { if (e) e.classList.add(c); }
    function removeClass(e,c)  { if (e) e.classList.remove(c); }
    function toggleClass(e,c,v){ if (e) e.classList.toggle(c, v); }
    function hasClass(e,c)     { return e && e.classList.contains(c); }

    /* ════════════════════════════════════════════════════════════
       SIDEBAR BUILDER
    ════════════════════════════════════════════════════════════ */
    function _buildSidebarEl(parent) {
        var sidebar = el('div', 'sbp-selection-sidebar');
        sidebar.id = 'sbp-selection-sidebar';

        /* Start hidden — revealed by updateStep1Summary when first selection is made */
        sidebar.style.display   = 'none';
        sidebar.style.opacity   = '0';
        sidebar.style.transform = 'translateY(8px)';
        sidebar._shown = false;

        /* Title */
        var titleEl = el('div', 'sbp-sidebar-title');
        var ti = el('span'); ti.setAttribute('aria-hidden','true');
        ti.innerHTML = '<i class="fas fa-receipt"></i>';
        var tl = el('span'); txt(tl, 'Your Selection');
        append(titleEl, ti); append(titleEl, tl);
        append(sidebar, titleEl);

        /* No empty state — sidebar is fully hidden until first selection */

        /* Items list */
        var items = el('div', 'sbp-sidebar-items');
        items.id = 'sbp-sidebar-items';
        items.style.display = 'none';
        append(sidebar, items);

        /* Total */
        var total = el('div', 'sbp-sidebar-total');
        total.id = 'sbp-sidebar-total';
        total.style.display = 'none';
        var tLabel = el('span'); txt(tLabel, 'Total');
        var tAmt = el('span', 'sbp-sidebar-total-amt');
        tAmt.id = 'sbp-sidebar-total-amt';
        txt(tAmt, fmtPrice(0));
        append(total, tLabel); append(total, tAmt);
        append(sidebar, total);

        append(parent, sidebar);
    }

    /* Sticky "Your Selection" card — follows the screen on scroll (desktop only).
       The CSS rule that turns on position:fixed is gated to >1100px, so on
       tablet/phone the card stays in its normal stacked position. */
    function positionStickySidebar() {
        var sb = sqe('sbp-selection-sidebar');
        if (!sb || !hasClass(sb, 'sbp-selection-sidebar--sticky') || !wrap) return;
        var r = wrap.getBoundingClientRect();
        sb.style.left = (r.left + r.width + 22) + 'px';
        sb.style.top  = '100px';
    }
    function applyStickySidebar(on) {
        var sb = sqe('sbp-selection-sidebar');
        if (!sb) return;
        toggleClass(sb, 'sbp-selection-sidebar--sticky', !!on);
        if (on) { positionStickySidebar(); }
        else    { sb.style.left = ''; sb.style.top = ''; }
    }

    /* ════════════════════════════════════════════════════════════
       SHELL
    ════════════════════════════════════════════════════════════ */
    function buildShell() {
        /* Progress */
        var progress = el('div', 'sbp-progress');
        var steps = [
            { icon: 'fa-box',           label: 'Bundles'      },
            { icon: 'fa-clipboard-list',label: 'Your Request' },
            { icon: 'fa-user-pen',      label: 'Your Details' }
        ];
        steps.forEach(function(s, i) {
            if (i > 0) append(progress, el('div', 'sbp-progress__line'));
            var step = el('div', 'sbp-progress__step' + (i === 0 ? ' sbp-progress__step--active' : ''));
            step.dataset.step = String(i + 1);
            var circle = el('div', 'sbp-progress__circle');
            circle.innerHTML = '<i class="fas ' + safeFa(s.icon) + '" aria-hidden="true"></i>';
            var label = el('span'); txt(label, s.label);
            append(step, circle); append(step, label);
            append(progress, step);
        });
        append(wrap, progress);

        /* Step: BUNDLES (first) */
        var stepB = el('div', 'sbp-step sbp-step--active');
        stepB.dataset.step = 'bundles';
        append(stepB, el('div', 'sbp-bundles-wrap'));
        var sbf = el('div', 'sbp-step-footer sbp-step-footer--end');
        var bActions = el('div', 'sbp-summary-actions');
        var customBtn = btn('sbp-btn sbp-btn--custom'); customBtn.id = 'sbp-custom-service';
        customBtn.innerHTML = '<i class="fas fa-sliders" aria-hidden="true"></i> ';
        customBtn.appendChild(document.createTextNode('Custom Service'));
        var bCont = btn('sbp-btn sbp-btn--primary'); bCont.id = 'sbp-bundles-continue'; bCont.disabled = true;
        bCont.appendChild(document.createTextNode('Continue '));
        var bci = el('span'); bci.setAttribute('aria-hidden','true'); bci.innerHTML = '<i class="fas fa-arrow-right"></i>';
        bCont.appendChild(bci);
        append(bActions, customBtn); append(bActions, bCont);
        append(sbf, bActions);
        append(stepB, sbf);
        append(wrap, stepB);

        /* Step: SELECT SERVICE (custom path) */
        var step1 = el('div', 'sbp-step');
        step1.dataset.step = 'select';
        var tablist = el('div', 'sbp-tabs');
        tablist.setAttribute('role', 'tablist');
        append(step1, tablist);
        var hint = el('div', 'sbp-tabs-hint');
        hint.id = 'sbp-tabs-hint';
        hint.appendChild(icon('fa-hand-pointer'));
        var ht = el('span'); txt(ht, 'Click a service above to begin');
        append(hint, ht);
        append(step1, hint);
        append(step1, el('div', 'sbp-tab-panels'));
        var s1f = el('div', 'sbp-step-footer sbp-step-footer--split');
        var b1 = btn('sbp-btn sbp-btn--ghost sbp-btn--back'); b1.dataset.target = 'bundles';
        b1.innerHTML = '<i class="fas fa-arrow-left" aria-hidden="true"></i> ';
        b1.appendChild(document.createTextNode('Back'));
        var s1actions = el('div', 'sbp-summary-actions');
        var addMore = btn('sbp-btn sbp-btn--custom'); addMore.id = 'sbp-add-more-cat';
        addMore.innerHTML = '<i class="fas fa-plus" aria-hidden="true"></i> ';
        addMore.appendChild(document.createTextNode('Add More Category'));
        var contBtn = btn('sbp-btn-continue');
        contBtn.disabled = true;
        contBtn.appendChild(document.createTextNode('Continue '));
        var ci = el('span'); ci.setAttribute('aria-hidden','true');
        ci.innerHTML = '<i class="fas fa-arrow-right"></i>';
        contBtn.appendChild(ci);
        append(s1actions, addMore); append(s1actions, contBtn);
        append(s1f, b1); append(s1f, s1actions);
        append(step1, s1f);
        append(wrap, step1);

        /* Step: YOUR REQUEST (summary) */
        var step2 = el('div', 'sbp-step'); step2.dataset.step = 'request';
        append(step2, el('div', 'sbp-summary'));
        var s2f = el('div', 'sbp-step-footer sbp-step-footer--split');
        var b2 = btn('sbp-btn sbp-btn--ghost sbp-btn--back'); b2.dataset.target = 'request-back';
        b2.innerHTML = '<i class="fas fa-arrow-left" aria-hidden="true"></i> ';
        b2.appendChild(document.createTextNode('Back'));
        var sa = el('div', 'sbp-summary-actions');
        var db = btn('sbp-btn sbp-btn--accent'); db.id = 'sbp-get-discount';
        db.innerHTML = '<i class="fas fa-tag" aria-hidden="true"></i> ';
        db.appendChild(document.createTextNode('Get your Discount'));
        append(sa, db);
        append(s2f, b2); append(s2f, sa);
        append(step2, s2f);
        append(wrap, step2);

        /* Step: YOUR DETAILS (form) */
        var step3 = el('div', 'sbp-step'); step3.dataset.step = 'details';
        append(step3, el('div', 'sbp-form-fields'));
        var s3f = el('div', 'sbp-step-footer sbp-step-footer--split');
        var b3 = btn('sbp-btn sbp-btn--ghost sbp-btn--back'); b3.dataset.target = 'request';
        b3.innerHTML = '<i class="fas fa-arrow-left" aria-hidden="true"></i> ';
        b3.appendChild(document.createTextNode('Back'));
        var sub = btn('sbp-btn sbp-btn--primary'); sub.id = 'sbp-submit-form';
        sub.innerHTML = '<i class="fas fa-paper-plane" aria-hidden="true"></i> ';
        sub.appendChild(document.createTextNode('Submit'));
        append(s3f, b3); append(s3f, sub);
        append(step3, s3f);
        append(wrap, step3);

        /* Custom Service popup (category picker) */
        var modal = el('div', 'sbp-modal'); modal.id = 'sbp-custom-modal'; modal.style.display = 'none';
        var mOverlay = el('div', 'sbp-modal__overlay'); mOverlay.id = 'sbp-custom-modal-overlay';
        var mDialog = el('div', 'sbp-modal__dialog');
        var mHead = el('div', 'sbp-modal__header');
        var mTitle = el('h3'); txt(mTitle, 'Choose Categories');
        var mClose = btn('sbp-modal__close'); mClose.id = 'sbp-custom-modal-close';
        mClose.innerHTML = '<i class="fas fa-xmark" aria-hidden="true"></i>';
        append(mHead, mTitle); append(mHead, mClose);
        var mBody = el('div', 'sbp-modal__body'); mBody.id = 'sbp-custom-cats';
        var mFoot = el('div', 'sbp-modal__footer');
        var mGo = btn('sbp-btn sbp-btn--primary'); mGo.id = 'sbp-custom-go'; mGo.disabled = true;
        mGo.appendChild(document.createTextNode('Continue to Select Service'));
        append(mFoot, mGo);
        append(mDialog, mHead); append(mDialog, mBody); append(mDialog, mFoot);
        append(modal, mOverlay); append(modal, mDialog);
        append(wrap, modal);

        /* Success */
        var succ = el('div', 'sbp-success'); succ.style.display = 'none';
        succ.innerHTML = '<div class="sbp-success__icon"><i class="fas fa-circle-check" aria-hidden="true"></i></div>';
        var st = el('h2', 'sbp-success__title'); txt(st, 'Request Submitted!');
        var sm = el('p', 'sbp-success__msg'); txt(sm, 'Thank you! We will be in touch shortly.');
        append(succ, st); append(succ, sm);
        append(wrap, succ);

        /* Loading */
        var load = el('div', 'sbp-loading'); load.style.display = 'none';
        load.innerHTML = '<div class="sbp-loading__spinner"><i class="fas fa-circle-notch fa-spin" aria-hidden="true"></i></div>';
        append(wrap, load);
    }

    /* ════════════════════════════════════════════════════════════
       STEP 1 — BUILD
    ════════════════════════════════════════════════════════════ */
    /* ════════════════════════════════════════════════════════════
       BUNDLES STEP + CUSTOM-SERVICE FLOW (Stage 4)
    ════════════════════════════════════════════════════════════ */
    function _bundlePeriodOf(catId) { return (state.bundlePeriodByCat && state.bundlePeriodByCat[catId]) || 'oneoff'; }
    function _bundlePeriodForBundle(b) { if (!_subbndIndex) _buildIndex(); var e = _subbndIndex[b.id]; return _bundlePeriodOf(e ? e.catId : null); }
    function _bundleSuffix(b) { var p=_bundlePeriodForBundle(b); if (p === 'monthly') return '/mo'; if (p === 'recurring') return b ? _recurringSuffix(b) : ''; return ''; }
    function _bundlePrice(b) {
        var p=_bundlePeriodForBundle(b);
        if (p === 'monthly') { var m=parseFloat(b.price_monthly)||0; return m>0?m:(parseFloat(b.price)||0); }
        if (p === 'recurring') { var r=_recurringPrice(b); return r>0?r:(parseFloat(b.price)||0); }
        return parseFloat(b.price)||0;
    }
    function _findBundle(catId, bndId) {
        var c = cats.find(function(x){ return x.id === catId; });
        if (!c) return null;
        return (c.bundles||[]).find(function(b){ return b.id === bndId; }) || null;
    }
    function clearCustom()  { state.selection = {}; state.customCats = []; }
    function clearBundles() { state.bundleSel = {}; }

    function buildBundlesStep() {
        var host = q('.sbp-bundles-wrap');
        if (!host) return;
        host.innerHTML = '';
        function catGroups(c){
            return (c.bundles || []).map(function(g){ return { id:g.id, name:g.name, subs:(g.subbundles||[]).filter(function(b){ return b.active; }) }; }).filter(function(g){ return g.subs.length; });
        }
        var withB = cats.filter(function(c){ return c.active && catGroups(c).length; });
        if (!withB.length) {
            var none = el('div', 'sbp-bundles-empty');
            txt(none, 'No bundles available. Choose "Custom Service" to build your own.');
            append(host, none);
            return;
        }
        if (!state.bundlePeriodByCat) state.bundlePeriodByCat = {};
        withB.forEach(function(cat){
            var catB = [];
            catGroups(cat).forEach(function(g){ g.subs.forEach(function(b){ catB.push(b); }); });
            var periods = [];
            if (catB.some(function(b){ return (parseFloat(b.price)||0) > 0; })) periods.push('oneoff');
            if (catB.some(function(b){ return (parseFloat(b.price_monthly)||0) > 0; })) periods.push('monthly');
            if (catB.some(function(b){ return _recurringPrice(b) > 0; })) periods.push('recurring');
            if (!periods.length) periods.push('oneoff');
            var curP = _bundlePeriodOf(cat.id);
            if (periods.indexOf(curP) < 0) { curP = periods[0]; }
            state.bundlePeriodByCat[cat.id] = curP;
            var grp = el('div', 'sbp-bundle-group');
            grp.dataset.catId = cat.id;
            var gh = el('div', 'sbp-bundle-group-title');
            if (cat.icon) { var gi=el('span'); gi.setAttribute('aria-hidden','true'); gi.innerHTML='<i class="fas '+safeFa(cat.icon)+'"></i>'; append(gh, gi); }
            var gl=el('span'); txt(gl, cat.name); append(gh, gl);
            append(grp, gh);
            if (periods.length > 1) {
                var pstrip = el('div', 'sbp-period-tabs');
                periods.forEach(function(per){
                    var pb = btn('sbp-bundle-period-tab sbp-period-tab' + (per === curP ? ' sbp-period-tab--active' : ''));
                    pb.dataset.period = per;
                    pb.dataset.catId = cat.id;
                    txt(pb, per==='monthly'?'Monthly':per==='recurring'?'Annual':'One-Off');
                    append(pstrip, pb);
                });
                append(grp, pstrip);
            }
            var groups = catGroups(cat);
            var multi = groups.length > 1;
            var gtabs = el('div', 'sbp-pkg-group-tabs');
            if (multi) append(grp, gtabs);
            groups.forEach(function(g, gi){
                if (multi) {
                    var gt = btn('sbp-bnd-group-tab sbp-pkg-group-tab' + (gi===0?' sbp-pkg-group-tab--active':''));
                    gt.dataset.bgId = g.id;
                    var gtl=el('span'); txt(gtl, g.name || ('Group '+(gi+1))); append(gt, gtl);
                    append(gtabs, gt);
                }
                var gp = el('div', 'sbp-bnd-group-panel'); gp.dataset.bgId = g.id;
                if (gi !== 0) gp.style.display = 'none';
                var grid = el('div', 'sbp-packages-grid');
                g.subs.forEach(function(b){ append(grid, buildBundleCard(cat, b, g.id)); });
                append(gp, grid);
                append(grp, gp);
            });
            append(host, grp);
        });
    }

    function buildBundleCard(cat, b, groupId) {
        var card = el('div', 'sbp-package-card sbp-bundle-pick');
        card.dataset.catId = groupId;
        card.dataset.bndId = b.id;
        if (b.badge) { var badge = el('span','sbp-package-badge'); txt(badge, b.badge); append(card, badge); }
        var body = el('div','sbp-package-body');
        var nameRow = el('div','sbp-package-name-row');
        var nameEl = el('span','sbp-package-name-text'); txt(nameEl, b.name);
        var checkEl = el('span','sbp-package-check'); checkEl.setAttribute('aria-hidden','true'); checkEl.innerHTML='<i class="fas fa-check"></i>';
        append(nameRow, nameEl); append(nameRow, checkEl); append(body, nameRow);
        var priceEl = el('div','sbp-package-price sbp-bundle-price');
        priceEl.dataset.oneoff = b.price||0; priceEl.dataset.oneoffOrig = b.price_orig||0; priceEl.dataset.oneoffMode = b.price_mode||'default';
        priceEl.dataset.monthly = b.price_monthly||0; priceEl.dataset.monthlyOrig = b.price_monthly_orig||0; priceEl.dataset.monthlyMode = b.price_monthly_mode||'default';
        priceEl.dataset.recurring = _recurringPrice(b); priceEl.dataset.recurringOrig = b.price_recurring_orig||0; priceEl.dataset.recurringMode = b.price_recurring_mode||'default';
        priceEl.dataset.suffix = _recurringSuffix(b);
        _renderPriceEl(priceEl, _bundlePeriodOf(cat.id));
        append(body, priceEl);
        if (showBundleDetails && b.description) { var d=el('div','sbp-package-desc'); txt(d, b.description); append(body, d); }
        var features = typeof b.features==='string' ? b.features.split('\n').filter(function(l){return l.trim();}) : (b.features||[]);
        if (showBundleDetails && features.length) { var ul=el('ul','sbp-package-features'); features.forEach(function(line){ var li=el('li'); txt(li, line.trim()); append(ul, li); }); append(body, ul); }
        if (showBundleDetails && b.subitems && b.subitems.length) {
            var _bsi = el('div', 'sbp-package-subitems');
            b.subitems.forEach(function(si){ var r=el('div','sbp-subitem'); var nm=el('span','sbp-subitem-name'); txt(nm, si.name); append(r, nm); if ((parseFloat(si.price)||0) > 0) { var pp=el('span','sbp-subitem-price'); txt(pp, fmtPrice(si.price)); append(r, pp); } append(_bsi, r); });
            append(body, _bsi);
        }
        var selBtn = btn('sbp-package-select-btn'); selBtn.setAttribute('aria-pressed','false');
        var si=el('span'); si.setAttribute('aria-hidden','true'); si.innerHTML='<i class="fas fa-check-circle"></i>';
        var sl=el('span','sbp-pkg-lbl'); txt(sl, 'Select'); append(selBtn, si); append(selBtn, sl);
        append(body, selBtn); append(card, body);
        if (state.bundleSel[groupId] === b.id) _markPackageSelected(card, true);
        return card;
    }

    function _pickBundle(catId, bndId) {
        if (state.bundleSel[catId] === bndId) { delete state.bundleSel[catId]; }
        else { state.bundleSel[catId] = bndId; }
        qa('.sbp-bundle-pick[data-cat-id="' + catId + '"]').forEach(function(c){
            _markPackageSelected(c, state.bundleSel[catId] === c.dataset.bndId);
        });
        updateBundlesContinue();
    }
    function updateBundlesContinue() {
        var b = wrap.querySelector('#sbp-bundles-continue');
        if (b) b.disabled = Object.keys(state.bundleSel).length === 0;
    }
    function _applyBundlePeriod(catId, period) {
        if (!state.bundlePeriodByCat) state.bundlePeriodByCat = {};
        state.bundlePeriodByCat[catId] = period;
        var grp = wrap.querySelector('.sbp-bundle-group[data-cat-id="' + catId + '"]');
        if (!grp) return;
        grp.querySelectorAll('.sbp-bundle-period-tab').forEach(function(t){ toggleClass(t,'sbp-period-tab--active', t.dataset.period===period); });
        grp.querySelectorAll('.sbp-bundle-price').forEach(function(pe){ _renderPriceEl(pe, period); });
    }

    /* Custom Service popup */
    function openCustomModal() {
        var body = wrap.querySelector('#sbp-custom-cats');
        var modal = wrap.querySelector('#sbp-custom-modal');
        if (!body || !modal) return;
        body.innerHTML = '';
        cats.filter(_catHasSubcats).forEach(function(c){
            var card = el('div', 'sbp-custom-cat' + (state.customCats.indexOf(c.id)>=0?' sbp-custom-cat--sel':''));
            card.dataset.catId = c.id;
            if (c.icon){ var i=el('span','sbp-custom-cat-icon'); i.setAttribute('aria-hidden','true'); i.innerHTML='<i class="fas '+safeFa(c.icon)+'"></i>'; append(card,i); }
            var l=el('span','sbp-custom-cat-name'); txt(l, c.name); append(card, l);
            var ck=el('span','sbp-custom-cat-check'); ck.setAttribute('aria-hidden','true'); ck.innerHTML='<i class="fas fa-check"></i>'; append(card, ck);
            append(body, card);
        });
        updateCustomGo();
        modal.style.display = '';
    }
    function closeCustomModal(){ var m=wrap.querySelector('#sbp-custom-modal'); if(m) m.style.display='none'; }
    function toggleCustomCat(card){
        var id=card.dataset.catId; var i=state.customCats.indexOf(id);
        if(i>=0){ state.customCats.splice(i,1); removeClass(card,'sbp-custom-cat--sel'); }
        else { state.customCats.push(id); addClass(card,'sbp-custom-cat--sel'); }
        updateCustomGo();
    }
    function updateCustomGo(){ var g=wrap.querySelector('#sbp-custom-go'); if(g) g.disabled = state.customCats.length===0; }
    function startCustom(){
        state.mode='custom'; clearBundles();
        closeCustomModal();
        buildStep1(state.customCats.slice());
        goToStep('select');
    }

    function _buildBundleSummary(sumEl) {
        var totals = _calcTotal(discountEnabled);
        Object.keys(state.bundleSel).forEach(function(catId){
            var b=_subbndById(state.bundleSel[catId]); if(!b) return;
            var _si=_subbndIndex[state.bundleSel[catId]];
            var row=el('div','sbp-bsum-row');
            var l=el('div','sbp-bsum-left');
            var cn=el('span','sbp-bsum-cat'); txt(cn, (_si && _si.catName) || '');
            var nm=el('span','sbp-bsum-name'); txt(nm, b.name + _bundleSuffix(b));
            append(l,cn); append(l,nm);
            var pr=el('span','sbp-bsum-price'); txt(pr, fmtPrice(_bundlePrice(b)));
            append(row,l); append(row,pr); append(sumEl,row);
        });
        var tot=el('div','sbp-bsum-total');
        var tl=el('span'); txt(tl,'Total'); var ta=el('span','sbp-bsum-total-amt'); txt(ta, fmtPrice(totals.total));
        append(tot,tl); append(tot,ta); append(sumEl,tot);
    }

    function buildStep1(filterIds) {
        var tabsEl   = q('.sbp-tabs');
        var panelsEl = q('.sbp-tab-panels');
        tabsEl.innerHTML = ''; panelsEl.innerHTML = '';
        var activeCats = cats.filter(function(c){ return c.active && (!filterIds || filterIds.indexOf(c.id) >= 0); });

        activeCats.forEach(function(cat, idx) {
            /* Main category tab */
            var tab = btn('sbp-tab');
            tab.id = 'sbp-tab-' + cat.id;
            tab.dataset.catId = cat.id;
            tab.setAttribute('role', 'tab');
            tab.setAttribute('aria-selected', 'false');
            tab.setAttribute('aria-controls', 'sbp-panel-' + cat.id);
            tab.tabIndex = idx === 0 ? 0 : -1;
            var ti2 = el('span', 'sbp-tab-icon');
            ti2.setAttribute('aria-hidden', 'true');
            ti2.innerHTML = '<i class="fas ' + safeFa(cat.icon || 'fa-layer-group') + '"></i>';
            append(tab, ti2);
            var tl2 = el('span', 'sbp-tab-label'); txt(tl2, cat.name);
            append(tab, tl2);
            append(tabsEl, tab);

            /* Category panel */
            var panel = el('div', 'sbp-tab-panel');
            panel.id = 'sbp-panel-' + cat.id;
            panel.dataset.catId = cat.id;
            panel.setAttribute('role', 'tabpanel');
            panel.setAttribute('aria-labelledby', 'sbp-tab-' + cat.id);
            panel.setAttribute('aria-hidden', 'true');
            panel.tabIndex = 0;

            if (cat.show_title) {
                var pt = el('div', 'sbp-panel-title');
                if (cat.icon) {
                    var ptI = el('span'); ptI.setAttribute('aria-hidden','true');
                    ptI.innerHTML = '<i class="fas ' + safeFa(cat.icon) + '"></i>';
                    append(pt, ptI);
                }
                var ptL = el('span'); txt(ptL, cat.name);
                append(pt, ptL);
                append(panel, pt);
            }

            /* Sub-categories → second row of sub-tabs */
            var activeSubs = (cat.sub_categories || []).filter(function(s){ return s.active; });
            var subtabsEl   = el('div', 'sbp-subtabs'); subtabsEl.setAttribute('role', 'tablist');
            var subPanelsEl = el('div', 'sbp-subtab-panels');
            var multi = activeSubs.length > 1;
            if (multi) append(panel, subtabsEl);

            activeSubs.forEach(function(sub, sidx) {
                ensureSelection(sub.id);

                if (multi) {
                    var stab = btn('sbp-subtab' + (sidx === 0 ? ' sbp-subtab--active' : ''));
                    stab.dataset.catId = cat.id;
                    stab.dataset.subcatId = sub.id;
                    stab.setAttribute('role', 'tab');
                    var sl = el('span'); txt(sl, sub.name || ('Option ' + (sidx + 1)));
                    append(stab, sl);
                    append(subtabsEl, stab);
                }

                var sp = el('div', 'sbp-subtab-panel');
                sp.dataset.subcatId = sub.id;
                sp.dataset.catId = cat.id;
                if (sidx !== 0) sp.style.display = 'none';

                if (sub.show_title) {
                    var stt = el('div', 'sbp-subpanel-title'); txt(stt, sub.name);
                    append(sp, stt);
                }

                buildPackagesSection(sp, sub);
                buildExtrasSection(sp, sub);
                append(subPanelsEl, sp);
            });
            append(panel, subPanelsEl);
            append(panelsEl, panel);
        });

        if (activeCats.length) activateTab(activeCats[0].id, false);
    }

    /* ── Fix 3 — Packages heading shows "PACKAGES" not category name ── */
    function _lblFor(items, field, def){ for (var i=0;i<items.length;i++){ if (items[i] && items[i][field]) return items[i][field]; } return def; }
    function buildPeriodSelector(panel, sub, prepend, scope) {
        scope = scope || 'packages';
        var isExtras = scope === 'extras';
        var items = [];
        if (isExtras) {
            (sub.extra_groups || []).forEach(function(g){
                if (!g.active) return;
                (g.service_categories || []).forEach(function(sc){
                    if (!sc.active) return;
                    (sc.subservices || []).forEach(function(ss){ items.push(ss); });
                });
            });
        } else {
            (sub.packages || []).forEach(function(g){ (g.subpackages || []).forEach(function(sp){ if (sp.active) items.push(sp); }); });
        }
        var periods = [];
        if (items.some(function(x){ return (parseFloat(x.price)||0) > 0; })) periods.push('oneoff');
        if (items.some(function(x){ return (parseFloat(x.price_monthly)||0) > 0; })) periods.push('monthly');
        if (items.some(function(x){ return _recurringPrice(x) > 0; })) periods.push('recurring');
        if (!periods.length) periods.push('oneoff');
        var store = isExtras ? state.extraPeriod : state.period;
        if (!store) { store = {}; if (isExtras) state.extraPeriod = store; else state.period = store; }
        var cur = store[sub.id] || 'oneoff';
        if (periods.indexOf(cur) < 0) { cur = periods[0]; store[sub.id] = cur; }
        if (periods.length < 2) return;
        var lbl = { oneoff: 'One-Off', monthly: 'Monthly', recurring: 'Annual' };
        if (isExtras) {
            lbl.oneoff    = _lblFor(items, 'price_label', 'One-Off');
            lbl.monthly   = _lblFor(items, 'price_monthly_label', 'Monthly');
            lbl.recurring = _lblFor(items, 'price_recurring_label', 'Annual');
        }
        var pstrip = el('div', 'sbp-period-tabs');
        periods.forEach(function(per){
            var pb = btn('sbp-period-tab' + (per === cur ? ' sbp-period-tab--active' : ''));
            pb.dataset.subcatId = sub.id;
            pb.dataset.period = per;
            pb.dataset.scope = scope;
            txt(pb, per === 'monthly' ? lbl.monthly : per === 'recurring' ? lbl.recurring : lbl.oneoff);
            append(pstrip, pb);
        });
        if (prepend && prepend.nodeType) { prepend.parentNode.insertBefore(pstrip, prepend.nextSibling); }
        else if (prepend === true && panel.firstChild) { panel.insertBefore(pstrip, panel.firstChild); }
        else { append(panel, pstrip); }
    }

    function buildPackagesSection(panel, sub) {
        var groups = (sub.packages || []).map(function(g){
            return { id: g.id, name: g.name, subs: (g.subpackages || []).filter(function(p){ return p.active; }) };
        }).filter(function(g){ return g.subs.length; });
        if (!groups.length) return;

        var sec = el('div', 'sbp-packages-section');
        var hdg = el('div', 'sbp-packages-group-heading');
        var hdgI = el('span'); hdgI.setAttribute('aria-hidden','true');
        hdgI.innerHTML = '<i class="fas fa-box-open"></i>';
        append(hdg, hdgI);
        var hdgL = el('span'); txt(hdgL, 'PACKAGES');
        append(hdg, hdgL);
        append(sec, hdg);

        var multi = groups.length > 1;
        var gtabs = el('div', 'sbp-pkg-group-tabs');
        if (multi) append(sec, gtabs);
        buildPeriodSelector(sec, sub, false, 'packages');

        groups.forEach(function(g, gi){
            ensureSelection(g.id);
            if (multi) {
                var gt = btn('sbp-pkg-group-tab' + (gi === 0 ? ' sbp-pkg-group-tab--active' : ''));
                gt.dataset.pgId = g.id;
                var gl = el('span'); txt(gl, g.name || ('Group ' + (gi+1))); append(gt, gl);
                append(gtabs, gt);
            }
            var gp = el('div', 'sbp-pkg-group-panel');
            gp.dataset.pgId = g.id;
            if (gi !== 0) gp.style.display = 'none';
            var grid = el('div', 'sbp-packages-grid');
            g.subs.forEach(function(pkg){ append(grid, buildPackageCard(pkg, g.id, sub.id)); });
            append(gp, grid);
            append(sec, gp);
        });
        append(panel, sec);
    }

    function buildPackageCard(pkg, groupId, subId) {
        var card = el('div', 'sbp-package-card');
        card.dataset.pkgId = pkg.id;
        card.dataset.catId = groupId;
        card.setAttribute('role', 'article');

        if (pkg.badge) {
            var badge = el('span', 'sbp-package-badge'); txt(badge, pkg.badge); append(card, badge);
        }

        var body = el('div', 'sbp-package-body');
        var nameRow = el('div', 'sbp-package-name-row');
        var nameEl  = el('span', 'sbp-package-name-text'); txt(nameEl, pkg.name);
        var checkEl = el('span', 'sbp-package-check');
        checkEl.setAttribute('aria-hidden','true');
        checkEl.innerHTML = '<i class="fas fa-check"></i>';
        append(nameRow, nameEl); append(nameRow, checkEl);
        append(body, nameRow);

        /* Fix 2 — price visibility (period-aware) */
        if (pkgPriceVisible) {
            var priceEl = el('div', 'sbp-package-price');
            priceEl.dataset.oneoff    = pkg.price || 0;
            priceEl.dataset.oneoffOrig = pkg.price_orig || 0;
            priceEl.dataset.oneoffMode = pkg.price_mode || 'default';
            priceEl.dataset.monthly   = pkg.price_monthly || 0;
            priceEl.dataset.monthlyOrig = pkg.price_monthly_orig || 0;
            priceEl.dataset.monthlyMode = pkg.price_monthly_mode || 'default';
            priceEl.dataset.recurring = _recurringPrice(pkg);
            priceEl.dataset.recurringOrig = pkg.price_recurring_orig || 0;
            priceEl.dataset.recurringMode = pkg.price_recurring_mode || 'default';
            priceEl.dataset.suffix    = _recurringSuffix(pkg);
            _renderPriceEl(priceEl, _periodOf(subId));
            append(body, priceEl);
        }
        if (pkg.description) {
            var descEl = el('div', 'sbp-package-desc'); txt(descEl, pkg.description); append(body, descEl);
        }
        var features = typeof pkg.features === 'string'
            ? pkg.features.split('\n').filter(function(l){ return l.trim(); })
            : (pkg.features || []);
        if (features.length) {
            var ul = el('ul', 'sbp-package-features');
            features.forEach(function(line){ var li = el('li'); txt(li, line.trim()); append(ul, li); });
            append(body, ul);
        }
        if (pkg.subitems && pkg.subitems.length) {
            var _psi = el('div', 'sbp-package-subitems');
            pkg.subitems.forEach(function(si){
                var r = el('div', 'sbp-subitem');
                var nm = el('span', 'sbp-subitem-name'); txt(nm, si.name); append(r, nm);
                if (pkgPriceVisible && (parseFloat(si.price)||0) > 0) { var pp = el('span', 'sbp-subitem-price'); txt(pp, fmtPrice(si.price)); append(r, pp); }
                append(_psi, r);
            });
            append(body, _psi);
        }
        var selBtn = btn('sbp-package-select-btn');
        selBtn.setAttribute('aria-pressed', 'false');
        var selI = el('span'); selI.setAttribute('aria-hidden','true');
        selI.innerHTML = '<i class="fas fa-check-circle"></i>';
        var selL = el('span', 'sbp-pkg-lbl'); txt(selL, 'Select');
        append(selBtn, selI); append(selBtn, selL);
        append(body, selBtn);
        append(card, body);

        if (state.selection[groupId] && state.selection[groupId].package === pkg.id) {
            _markPackageSelected(card, true);
        }
        return card;
    }

    function buildExtrasSection(panel, sub) {
        var groups = (sub.extra_groups || []).filter(function(g){ return g.active; });
        if (!groups.length) return;

        var sec = el('div', 'sbp-extras-section');
        var st2 = el('div', 'sbp-extras-section-title');
        var stI = el('span'); stI.setAttribute('aria-hidden','true');
        stI.innerHTML = '<i class="fas fa-sliders"></i>';
        var stL = el('span'); txt(stL, 'Add-Ons');
        append(st2, stI); append(st2, stL);
        append(sec, st2);
        buildPeriodSelector(sec, sub, false, 'extras');

        groups.forEach(function(grp){ append(sec, buildExtraGroup(grp)); });
        append(panel, sec);
    }

    function buildExtraGroup(grp) {
        var group = el('div', 'sbp-extra-group');
        group.dataset.grpId = grp.id;
        var showTitle = grp.show_title != 0 && grp.show_title !== false && grp.show_title !== '0';

        if (showTitle) {
            var hdr = btn('sbp-extra-group-header');
            hdr.setAttribute('aria-expanded', 'false');
            if (grp.icon) {
                var gI = el('span'); gI.setAttribute('aria-hidden','true');
                gI.innerHTML = '<i class="fas ' + safeFa(grp.icon) + '"></i>';
                append(hdr, gI);
            }
            var gL = el('span', 'sbp-grp-name'); txt(gL, grp.name);
            var chev = el('span', 'sbp-extra-group-chevron');
            chev.setAttribute('aria-hidden','true');
            chev.innerHTML = '<i class="fas fa-chevron-down"></i>';
            append(hdr, gL); append(hdr, chev);
            append(group, hdr);
        }

        var body = el('div', 'sbp-extra-group-body');
        if (!showTitle) addClass(body, 'sbp-extra-group-body--open');

        (grp.service_categories || []).forEach(function(sc) {
            if (!sc.active) return;
            var cat = el('div', 'sbp-extra-category');
            if (sc.show_title != 0 && sc.show_title !== false) {
                var cTitle = el('div', 'sbp-extra-category-title'); txt(cTitle, sc.name); append(cat, cTitle);
            }
            (sc.subservices || []).forEach(function(ss){ append(cat, buildSubService(ss)); });
            append(body, cat);
        });
        append(group, body);
        return group;
    }

    function buildSubService(ss) {
        var isQty = ss.type === 'quantity';
        var row = el('div', 'sbp-sub-service sbp-sub-service--' + (isQty ? 'quantity' : 'checkbox'));
        row.dataset.ssId = ss.id;
        row._ss = ss;

        var nameEl = el('span', 'sbp-sub-service-name'); txt(nameEl, ss.name);
        append(row, nameEl);

        /* Fix 2 — price visibility for sub-services (period-aware) */
        if (ssPriceVisible) {
            var _sid = _getCatIdForSubService(ss.id);
            var priceEl = el('span', 'sbp-sub-service-price');
            priceEl.dataset.oneoff    = ss.price || 0;
            priceEl.dataset.monthly   = ss.price_monthly || 0;
            priceEl.dataset.recurring = _recurringPrice(ss);
            priceEl.dataset.suffix    = _recurringSuffix(ss);
            _renderPriceEl(priceEl, _extraPeriodOf(_sid));
            append(row, priceEl);
        }

        if (isQty) {
            var qw = el('div', 'sbp-qty-wrap');
            var minus = btn('sbp-qty-btn sbp-qty-minus'); minus.setAttribute('aria-label','Decrease'); minus.textContent = '−';
            var inp = document.createElement('input');
            inp.type = 'number'; inp.className = 'sbp-qty-input'; inp.value = '0'; inp.min = '0'; inp.step = '1';
            inp.setAttribute('aria-label', ss.name + ' quantity');
            var plus = btn('sbp-qty-btn sbp-qty-plus'); plus.setAttribute('aria-label','Increase'); plus.textContent = '+';
            append(qw, minus); append(qw, inp); append(qw, plus);
            append(row, qw);
            var catId = _getCatIdForSubService(ss.id);
            if (catId && state.selection[catId] && state.selection[catId].extras[ss.id]) {
                inp.value = String(state.selection[catId].extras[ss.id]);
            }
        } else {
            var cbId = 'sbp-chk-' + ss.id;
            var lbl  = document.createElement('label');
            lbl.className = 'sbp-checkbox-wrap'; lbl.setAttribute('for', cbId);
            var chk = document.createElement('input');
            chk.type = 'checkbox'; chk.id = cbId; chk.className = 'sbp-hidden-check';
            chk.dataset.ssId = ss.id;
            var box = el('span', 'sbp-checkbox');
            box.setAttribute('aria-hidden','true');
            box.innerHTML = '<i class="fas fa-check"></i>';
            append(lbl, chk); append(lbl, box);
            append(row, lbl);
            var catIdCb = _getCatIdForSubService(ss.id);
            if (catIdCb && state.selection[catIdCb] && state.selection[catIdCb].extras[ss.id]) {
                chk.checked = true; addClass(lbl, 'sbp-checked');
            }
        }
        if (ss.description) {
            var _ssLines = String(ss.description).split('\n').filter(function(l){ return l.trim(); });
            if (_ssLines.length) {
                var _ssul = el('ul', 'sbp-sub-service-features');
                _ssLines.forEach(function(line){ var _li = el('li'); txt(_li, line.trim()); append(_ssul, _li); });
                append(row, _ssul);
            }
        }
        return row;
    }

    /* ════════════════════════════════════════════════════════════
       TAB MANAGEMENT
    ════════════════════════════════════════════════════════════ */
    function activateTab(catId, countAsInteraction) {
        state.activeTabId = catId;
        qa('.sbp-tab').forEach(function(tab) {
            var isThis = tab.dataset.catId === catId;
            tab.setAttribute('aria-selected', isThis ? 'true' : 'false');
            tab.tabIndex = isThis ? 0 : -1;
            toggleClass(tab, 'sbp-tab--active', isThis);
        });
        qa('.sbp-tab-panel').forEach(function(panel) {
            var isThis = panel.dataset.catId === catId;
            toggleClass(panel, 'sbp-tab-panel--active', isThis);
            panel.setAttribute('aria-hidden', isThis ? 'false' : 'true');
        });
        var hint = q('#sbp-tabs-hint');
        if (hint) hint.style.display = 'none';
        _syncPanelSelectionUI(catId);
        if (countAsInteraction !== false) updateContinueBtn();
    }

    function activateSubTab(catId, subcatId) {
        var panel = q('#sbp-panel-' + catId);
        if (!panel) return;
        panel.querySelectorAll('.sbp-subtab').forEach(function(t){
            toggleClass(t, 'sbp-subtab--active', t.dataset.subcatId === subcatId);
        });
        panel.querySelectorAll('.sbp-subtab-panel').forEach(function(sp){
            sp.style.display = (sp.dataset.subcatId === subcatId) ? '' : 'none';
        });
    }

    function handleTabKeydown(e) {
        var activeTabs = qa('.sbp-tab');
        if (!activeTabs.length) return;
        var idx  = activeTabs.indexOf(e.target);
        var next = -1;
        if (e.key === 'ArrowRight' || e.key === 'ArrowDown')  next = (idx + 1) % activeTabs.length;
        else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') next = (idx - 1 + activeTabs.length) % activeTabs.length;
        else if (e.key === 'Home') next = 0;
        else if (e.key === 'End')  next = activeTabs.length - 1;
        else return;
        e.preventDefault();
        activeTabs[next].focus();
        activateTab(activeTabs[next].dataset.catId, true);
    }

    /* ════════════════════════════════════════════════════════════
       SELECTION STATE
    ════════════════════════════════════════════════════════════ */
    function handlePackageSelect(selBtn) {
        var card  = selBtn.closest('.sbp-package-card');
        if (!card) return;
        var pkgId = card.dataset.pkgId;
        var catId = card.dataset.catId;
        ensureSelection(catId);
        var alreadySel = state.selection[catId].package === pkgId;
        qa('.sbp-package-card[data-cat-id="' + catId + '"]').forEach(function(c){ _markPackageSelected(c, false); });
        if (!alreadySel) {
            state.selection[catId].package = pkgId;
            _markPackageSelected(card, true);
        } else {
            state.selection[catId].package = null;
        }
        updateContinueBtn(); updateStep1Summary();
    }

    function handleCheckboxChange(chk) {
        var ssId  = chk.dataset.ssId;
        var catId = _getCatIdForSubService(ssId);
        if (!catId) return;
        ensureSelection(catId);
        var lbl = chk.closest('.sbp-checkbox-wrap');
        if (chk.checked) {
            state.selection[catId].extras[ssId] = true; addClass(lbl, 'sbp-checked');
        } else {
            delete state.selection[catId].extras[ssId]; removeClass(lbl, 'sbp-checked');
        }
        updateContinueBtn(); updateStep1Summary();
    }

    function handleQtyChange(inp) {
        var row = inp.closest('.sbp-sub-service');
        if (!row || !row._ss) return;
        var ss    = row._ss;
        var catId = _getCatIdForSubService(ss.id);
        if (!catId) return;
        ensureSelection(catId);
        var qty = Math.max(0, parseInt(inp.value, 10) || 0);
        inp.value = String(qty);
        if (qty >= 1) {
            state.selection[catId].extras[ss.id] = qty;
        } else {
            delete state.selection[catId].extras[ss.id];
        }
        updateContinueBtn(); updateStep1Summary();
    }

    function updateContinueBtn() {
        var b = q('.sbp-btn-continue');
        if (b) b.disabled = !hasAnySelection();
    }

    function hasAnySelection() {
        return Object.keys(state.selection).some(function(catId) {
            var sel = state.selection[catId];
            if (sel.package) return true;
            return Object.keys(sel.extras).some(function(ssId) {
                var v = sel.extras[ssId];
                return v === true || (typeof v === 'number' && v >= 1);
            });
        });
    }

    function _markPackageSelected(card, selected) {
        toggleClass(card, 'sbp-package-card--selected', selected);
        var lbl = card.querySelector('.sbp-pkg-lbl');
        if (lbl) txt(lbl, selected ? 'Selected' : 'Select');
        var selBtn = card.querySelector('.sbp-package-select-btn');
        if (selBtn) selBtn.setAttribute('aria-pressed', selected ? 'true' : 'false');
    }

    function _syncPanelSelectionUI() {
        /* Selection is keyed by sub-category id; sync every control by its own owner. */
        qa('.sbp-package-card').forEach(function(card) {
            var sel = state.selection[card.dataset.catId] || { package: null, extras: {} };
            _markPackageSelected(card, sel.package === card.dataset.pkgId);
        });
        qa('.sbp-hidden-check').forEach(function(chk) {
            var subId = _getCatIdForSubService(chk.dataset.ssId);
            var sel = state.selection[subId] || { extras: {} };
            var isOn = !!sel.extras[chk.dataset.ssId];
            chk.checked = isOn;
            toggleClass(chk.closest('.sbp-checkbox-wrap'), 'sbp-checked', isOn);
        });
        qa('.sbp-sub-service--quantity').forEach(function(row) {
            var ss = row._ss; if (!ss) return;
            var inp = row.querySelector('.sbp-qty-input'); if (!inp) return;
            var subId = _getCatIdForSubService(ss.id);
            var sel = state.selection[subId] || { extras: {} };
            var v = sel.extras[ss.id];
            inp.value = (typeof v === 'number' && v >= 1) ? String(v) : '0';
        });
    }

    /* Selection is keyed by SUB-category id. These indexes map ids across the
       Category -> Sub Category -> (packages | extra_groups) hierarchy. */
    var _ssToCatMap = null;   // subservice id -> sub-category id
    var _subcatIndex = null;  // sub-category id -> sub-category object
    var _subpkgIndex = null;  // sub-package id -> { pkg, subId }
    var _subbndIndex = null;  // sub-bundle id -> { bnd, catName }
    function _buildIndex() {
        _ssToCatMap = {};
        _subcatIndex = {};
        _subpkgIndex = {};
        _subbndIndex = {};
        cats.forEach(function(cat) {
            (cat.bundles || []).forEach(function(bg) {
                (bg.subbundles || []).forEach(function(b) { _subbndIndex[b.id] = { bnd: b, catName: cat.name, catId: cat.id }; });
            });
            (cat.sub_categories || []).forEach(function(sub) {
                _subcatIndex[sub.id] = sub;
                (sub.packages || []).forEach(function(g) {
                    (g.subpackages || []).forEach(function(sp) { _subpkgIndex[sp.id] = { pkg: sp, subId: sub.id }; });
                });
                (sub.extra_groups || []).forEach(function(grp) {
                    (grp.service_categories || []).forEach(function(sc) {
                        (sc.subservices || []).forEach(function(ss) {
                            _ssToCatMap[ss.id] = sub.id;
                        });
                    });
                });
            });
        });
    }
    function _getSubcat(id) {
        if (!_subcatIndex) _buildIndex();
        return _subcatIndex[id] || null;
    }
    function _getSubpkg(id) {
        if (!_subpkgIndex) _buildIndex();
        return _subpkgIndex[id] || null;
    }
    function _subbndById(id) {
        if (!_subbndIndex) _buildIndex();
        return _subbndIndex[id] ? _subbndIndex[id].bnd : null;
    }
    function _getCatIdForSubService(ssId) {
        if (!_ssToCatMap) _buildIndex();
        return _ssToCatMap[ssId] || null;
    }

    /* ════════════════════════════════════════════════════════════
       Fix 1 — STEP 1 LIVE SIDEBAR SUMMARY
    ════════════════════════════════════════════════════════════ */
    function updateStep1Summary() {
        var sidebar = sqe('sbp-selection-sidebar');
        var sbItems = sqe('sbp-sidebar-items');
        var sbTotal = sqe('sbp-sidebar-total');
        var sbAmt   = sqe('sbp-sidebar-total-amt');
        if (!sidebar) return;

        var hasSel = hasAnySelection();

        if (!hasSel) {
            sidebar.style.opacity   = '0';
            sidebar.style.transform = 'translateY(8px)';
            setTimeout(function() {
                if (!hasAnySelection()) sidebar.style.display = 'none';
            }, 200);
            return;
        }

        if (sidebar.style.display === 'none' || !sidebar._shown) {
            sidebar._shown = true;
            sidebar.style.display = '';
            void sidebar.offsetHeight;
            sidebar.style.opacity   = '1';
            sidebar.style.transform = 'translateY(0)';
        }
        if (sbItems) sbItems.style.display = '';
        if (sbTotal) sbTotal.style.display = '';

        if (sbItems) sbItems.innerHTML = '';

        /* Fix 4 — group rows under "Package" and "Extra Services" section headers */
        var hasPkgs   = Object.keys(state.selection).some(function(c){ return !!state.selection[c].package; });
        var hasExtras = Object.keys(state.selection).some(function(c){
            return Object.keys(state.selection[c].extras).some(function(ssId){ var v=state.selection[c].extras[ssId]; return v === true || (typeof v==='number' && v>=1); });
        });

        if (sbItems) {
            if (hasPkgs) {
                /* Section header: 📦 Package */
                var pkgHdr = el('div', 'sbp-sidebar-section-hdr');
                var phI = el('span'); phI.setAttribute('aria-hidden','true');
                phI.innerHTML = '<i class="fas fa-box-open"></i>';
                var phL = el('span'); txt(phL, 'Package');
                append(pkgHdr, phI); append(pkgHdr, phL);
                append(sbItems, pkgHdr);

                Object.keys(state.selection).forEach(function(catId) {
                    var sel = state.selection[catId];
                    if (!sel.package) return;
                    var _sp = _getSubpkg(sel.package);
                    var pkg = _sp ? _sp.pkg : null;
                    var _subId = _sp ? _sp.subId : catId;
                    var cat = _getSubcat(_subId);
                    var row = el('div', 'sbp-sidebar-row');
                    var rLeft = el('div', 'sbp-sidebar-row-left');
                    var rCat = el('span', 'sbp-sidebar-row-cat'); txt(rCat, cat ? cat.name : catId);
                    var rName = el('span', 'sbp-sidebar-row-name'); txt(rName, pkg ? pkg.name : sel.package);
                    append(rLeft, rCat); append(rLeft, rName);
                    var rPrice = el('span', 'sbp-sidebar-row-price');
                    if (pkg && pkgPriceVisible) txt(rPrice, fmtPrice(_pkgPrice(pkg, _subId)) + _itemPeriodSuffix(pkg, _subId));
                    var rmBtn = btn('sbp-sidebar-row-remove');
                    rmBtn.setAttribute('aria-label', 'Remove ' + (pkg ? pkg.name : ''));
                    rmBtn.innerHTML = '<i class="fas fa-xmark" aria-hidden="true"></i>';
                    rmBtn.dataset.removePkg = catId;
                    append(row, rLeft); append(row, rPrice); append(row, rmBtn);
                    append(sbItems, row);
                });
            }

            if (hasExtras) {
                /* Section header: 🎛 Extra Services */
                var extHdr = el('div', 'sbp-sidebar-section-hdr');
                var ehI = el('span'); ehI.setAttribute('aria-hidden','true');
                ehI.innerHTML = '<i class="fas fa-sliders"></i>';
                var ehL = el('span'); txt(ehL, 'Extra Services');
                append(extHdr, ehI); append(extHdr, ehL);
                append(sbItems, extHdr);

                Object.keys(state.selection).forEach(function(catId) {
                    var sel = state.selection[catId];
                    var cat = _getSubcat(catId);
                    Object.keys(sel.extras).forEach(function(ssId) {
                        var val = sel.extras[ssId];
                        if (!val || val < 1) return;
                        var ssObj = _findSubService(ssId);
                        var qty   = typeof val === 'number' ? val : 1;
                        var row2  = el('div', 'sbp-sidebar-row');
                        var r2L   = el('div', 'sbp-sidebar-row-left');
                        var r2C   = el('span', 'sbp-sidebar-row-cat'); txt(r2C, cat ? cat.name : catId);
                        var r2N   = el('span', 'sbp-sidebar-row-name');
                        txt(r2N, ssObj ? (ssObj.name + (qty > 1 ? ' ×' + qty : '')) : ssId);
                        append(r2L, r2C); append(r2L, r2N);
                        var r2P = el('span', 'sbp-sidebar-row-price');
                        if (ssObj && ssPriceVisible) txt(r2P, fmtPrice(_ssPrice(ssObj, catId) * qty) + _ssSuffix(ssObj, catId));
                        var rm2 = btn('sbp-sidebar-row-remove');
                        rm2.setAttribute('aria-label', 'Remove ' + (ssObj ? ssObj.name : ssId));
                        rm2.innerHTML = '<i class="fas fa-xmark" aria-hidden="true"></i>';
                        rm2.dataset.removeSs = ssId; rm2.dataset.removeCat = catId;
                        append(row2, r2L); append(row2, r2P); append(row2, rm2);
                        append(sbItems, row2);
                    });
                });
            }
        }

        if (sbAmt) txt(sbAmt, fmtPrice(_calcTotal(false).total));
    }

    function _findSubService(ssId) {
        var subId = _getCatIdForSubService(ssId);
        var sub   = subId ? _getSubcat(subId) : null;
        if (!sub) return null;
        var found = null;
        (sub.extra_groups || []).forEach(function(grp) {
            (grp.service_categories || []).forEach(function(sc) {
                (sc.subservices || []).forEach(function(ss) { if (ss.id === ssId) found = ss; });
            });
        });
        return found;
    }

    function _calcTotal(applyDisc) {
        if (state.mode === 'bundles') {
            var _bt = 0;
            Object.keys(state.bundleSel).forEach(function(catId){ var b=_subbndById(state.bundleSel[catId]); if(b) _bt += _bundlePrice(b); });
            var _bd = applyDisc ? calcDiscount(_bt) : 0;
            return { pkgTotal:_bt, extTotal:0, subtotal:_bt, discount:_bd, total:Math.max(0,_bt-_bd) };
        }
        var pkgT = 0, extT = 0;
        Object.keys(state.selection).forEach(function(catId) {
            var sel = state.selection[catId];
            if (sel.package) {
                var _sp = _getSubpkg(sel.package);
                if (_sp) pkgT += _pkgPrice(_sp.pkg, _sp.subId);
            }
            Object.keys(sel.extras).forEach(function(ssId) {
                var v = sel.extras[ssId];
                var qty = typeof v === 'number' ? v : (v ? 1 : 0);
                var ss  = _findSubService(ssId);
                if (ss && qty >= 1) extT += _ssPrice(ss, catId) * qty;
            });
        });
        var sub  = pkgT + extT;
        var disc = applyDisc ? calcDiscount(sub) : 0;
        return { pkgTotal: pkgT, extTotal: extT, subtotal: sub, discount: disc, total: Math.max(0, sub - disc) };
    }

    /* ════════════════════════════════════════════════════════════
       STEP 2 — SUMMARY (Fix 6 — discount row)
    ════════════════════════════════════════════════════════════ */
    function buildSummary() {
        var sumEl = q('.sbp-summary');
        if (!sumEl) return;
        sumEl.innerHTML = '';
        if (state.mode === 'bundles') { _buildBundleSummary(sumEl); return; }

        /* Always apply discount in the Step 2 display when discountEnabled.
           state.applyDiscount only controls what gets submitted to PHP. */
        var totals = _calcTotal(discountEnabled);

        summaryOrder.forEach(function(section) {
            if (!section.active) return;

            if (section.id === 'packages') {
                var hasPkgs = Object.keys(state.selection).some(function(cid){ return !!state.selection[cid].package; });
                if (!hasPkgs) return;
                var sec = el('div', 'sbp-summary-section');
                var secT = el('div', 'sbp-summary-section-title'); txt(secT, section.label); append(sec, secT);
                Object.keys(state.selection).forEach(function(catId) {
                    var sel = state.selection[catId];
                    if (!sel.package) return;
                    var _sp = _getSubpkg(sel.package);
                    var pkg = _sp ? _sp.pkg : null;
                    var _subId = _sp ? _sp.subId : catId;
                    var cat = _getSubcat(_subId);
                    if (!pkg) return;
                    var row = el('div', 'sbp-summary-row');
                    var lEl = el('div', 'sbp-summary-row-label');
                    if (cat) { var cs = el('span','sbp-sum-cat-label'); txt(cs, cat.name); append(lEl, cs); }
                    var ns = el('span'); txt(ns, pkg.name); append(lEl, ns);
                    /* Fix 2 — respect Show Package Prices setting in Step 2 */
                    if (pkgPriceVisible) {
                        var pEl = el('div', 'sbp-summary-row-price'); txt(pEl, fmtPrice(_pkgPrice(pkg, _subId)) + _itemPeriodSuffix(pkg, _subId));
                        append(row, lEl); append(row, pEl);
                    } else {
                        append(row, lEl);
                    }
                    append(sec, row);
                });
                append(sumEl, sec);

            } else if (section.id === 'extras') {
                var hasE = Object.keys(state.selection).some(function(cid){
                    return Object.keys(state.selection[cid].extras).length > 0;
                });
                if (!hasE) return;
                var sec2 = el('div', 'sbp-summary-section');
                var sec2T = el('div', 'sbp-summary-section-title'); txt(sec2T, section.label); append(sec2, sec2T);
                Object.keys(state.selection).forEach(function(catId) {
                    Object.keys(state.selection[catId].extras).forEach(function(ssId) {
                        var val = state.selection[catId].extras[ssId];
                        var qty = typeof val === 'number' ? val : 1;
                        if (qty < 1) return;
                        var ss = _findSubService(ssId); if (!ss) return;
                        var r2 = el('div', 'sbp-summary-row');
                        var l2 = el('div', 'sbp-summary-row-label');
                        var n2 = el('span'); txt(n2, ss.name + (qty > 1 ? ' × ' + qty : ''));
                        append(l2, n2);
                        /* Fix 2 — respect Show Sub-service Prices setting in Step 2 */
                        if (ssPriceVisible) {
                            var p2 = el('div', 'sbp-summary-row-price'); txt(p2, fmtPrice(_ssPrice(ss, catId) * qty) + _ssSuffix(ss, catId));
                            append(r2, l2); append(r2, p2);
                        } else {
                            append(r2, l2);
                        }
                        append(sec2, r2);
                    });
                });
                append(sumEl, sec2);

            } else if (section.id === 'totals') {
                /*
                 * Fix 1 — Always show discount in Step 2 when discountEnabled is true.
                 * Previously this checked state.applyDiscount, but that flag is only
                 * set when clicking "Get a Discount" (which jumps straight to Step 3),
                 * so the discount was never visible in the Step 2 summary view.
                 *
                 * Fix 2 — Only show the totals section when at least one price is visible.
                 */
                var showTotals = pkgPriceVisible || ssPriceVisible;
                if (!showTotals) return; /* hide totals when all prices are hidden */

                var tot = el('div', 'sbp-summary-section sbp-totals');

                /* Line items — only the ones whose visibility is on */
                if (pkgPriceVisible) _addTotRow(tot, 'Packages Total', fmtPrice(totals.pkgTotal));
                if (ssPriceVisible)  _addTotRow(tot, 'Extras Total',   fmtPrice(totals.extTotal));
                if (pkgPriceVisible && ssPriceVisible) _addTotRow(tot, 'Subtotal', fmtPrice(totals.subtotal));

                /* Discount — always shown when enabled, regardless of which button will be clicked */
                if (discountEnabled && totals.discount > 0) {
                    var dl = String(pricing.discount_label || 'Discount');
                    if (pricing.discount_type === 'percentage') {
                        dl += ' (' + String(pricing.discount_value || 0) + '%)';
                    }
                    var dRow = _addTotRow(tot, '− ' + dl, '−' + fmtPrice(totals.discount));
                    addClass(dRow, 'sbp-totals-row--discount');
                }

                var tRow = _addTotRow(tot, 'Total', fmtPrice(totals.total));
                addClass(tRow, 'sbp-totals-row--total');
                append(sumEl, tot);
            }
        });
    }

    function _addTotRow(parent, label, value) {
        var row = el('div', 'sbp-totals-row');
        var s1 = el('span'); txt(s1, label);
        var s2 = el('span'); txt(s2, value);
        append(row, s1); append(row, s2);
        append(parent, row);
        return row;
    }

    /* ════════════════════════════════════════════════════════════
       STEP 3 — CONTACT FORM
    ════════════════════════════════════════════════════════════ */
    function buildStep3Form() {
        var container = q('.sbp-form-fields');
        if (!container) return;
        container.innerHTML = '';
        var fArr = Array.isArray(fields) ? fields : Object.values(fields);
        fArr.forEach(function(field) {
            if (!field.visible) return;
            var fld = el('div', 'sbp-form-field');
            fld.dataset.fieldId = field.id;
            var lbl = document.createElement('label');
            lbl.className = 'sbp-form-label';
            lbl.setAttribute('for', 'sbp-f-' + field.id);
            txt(lbl, field.label);
            if (field.required) { var req = el('span','sbp-required'); req.setAttribute('aria-hidden','true'); txt(req,'*'); append(lbl, req); }
            append(fld, lbl);
            var inp;
            if (field.type === 'textarea') {
                inp = document.createElement('textarea'); inp.className = 'sbp-textarea'; inp.rows = 4; inp.placeholder = field.label;
            } else if (field.type === 'select') {
                inp = document.createElement('select'); inp.className = 'sbp-select';
                var defO = document.createElement('option'); defO.value = ''; txt(defO, '— ' + field.label + ' —'); append(inp, defO);
                if (field.options) field.options.split(',').forEach(function(opt){ opt = opt.trim(); var o = document.createElement('option'); o.value = opt; txt(o, opt); append(inp, o); });
            } else {
                inp = document.createElement('input'); inp.className = 'sbp-input';
                var tMap = { phone:'tel', email:'email', number:'number', date:'date' };
                inp.type = tMap[field.type] || 'text'; inp.placeholder = field.label;
            }
            inp.id = 'sbp-f-' + field.id; inp.name = field.id;
            if (field.required) inp.required = true;
            append(fld, inp);
            append(fld, el('div', 'sbp-field-error'));
            append(container, fld);
        });
    }

    /* ════════════════════════════════════════════════════════════
       EVENTS
    ════════════════════════════════════════════════════════════ */
    function bindGlobalEvents() {
        /* Sidebar remove buttons — sidebar is outside wrap */
        var outerEl = wrap.parentNode;
        if (outerEl) {
            outerEl.addEventListener('click', function(e) {
                var rmBtn = e.target.closest('.sbp-sidebar-row-remove');
                if (!rmBtn) return;
                if (rmBtn.dataset.removePkg) {
                    var rCatId = rmBtn.dataset.removePkg;
                    ensureSelection(rCatId);
                    state.selection[rCatId].package = null;
                    _syncPanelSelectionUI(rCatId);
                } else if (rmBtn.dataset.removeSs) {
                    var rSsId  = rmBtn.dataset.removeSs;
                    var rCat   = rmBtn.dataset.removeCat;
                    if (rCat && state.selection[rCat]) { delete state.selection[rCat].extras[rSsId]; _syncPanelSelectionUI(rCat); }
                }
                updateContinueBtn(); updateStep1Summary();
            });
        }

        wrap.addEventListener('click', function(e) {
            var t = e.target;

            /* Stage 4 — bundles step + custom-service popup */
            var _bpt = t.closest('.sbp-bundle-period-tab');
            if (_bpt) { _applyBundlePeriod(_bpt.dataset.catId, _bpt.dataset.period); return; }
            var _bpick = t.closest('.sbp-bundle-pick');
            if (_bpick) { _pickBundle(_bpick.dataset.catId, _bpick.dataset.bndId); return; }
            var _bc = t.closest('#sbp-bundles-continue');
            if (_bc) { if (!_bc.disabled) { state.mode='bundles'; clearCustom(); buildSummary(); goToStep('request'); } return; }
            if (t.closest('#sbp-custom-service') || t.closest('#sbp-add-more-cat')) { openCustomModal(); return; }
            if (t.closest('#sbp-custom-modal-close') || t.closest('#sbp-custom-modal-overlay')) { closeCustomModal(); return; }
            var _cc = t.closest('.sbp-custom-cat');
            if (_cc) { toggleCustomCat(_cc); return; }
            var _cg = t.closest('#sbp-custom-go');
            if (_cg) { if (!_cg.disabled) startCustom(); return; }

            var tab = t.closest('.sbp-tab');
            if (tab) { e.stopPropagation(); activateTab(tab.dataset.catId, true); return; }

            var subtab = t.closest('.sbp-subtab');
            if (subtab) { activateSubTab(subtab.dataset.catId, subtab.dataset.subcatId); return; }

            var _bgt = t.closest('.sbp-bnd-group-tab');
            if (_bgt) {
                var _bgrp = _bgt.closest('.sbp-bundle-group');
                if (_bgrp) {
                    _bgrp.querySelectorAll('.sbp-bnd-group-tab').forEach(function(x){ toggleClass(x, 'sbp-pkg-group-tab--active', x === _bgt); });
                    _bgrp.querySelectorAll('.sbp-bnd-group-panel').forEach(function(pp){ pp.style.display = (pp.dataset.bgId === _bgt.dataset.bgId) ? '' : 'none'; });
                }
                return;
            }
            var _pgt = t.closest('.sbp-pkg-group-tab');
            if (_pgt) {
                var _psec = _pgt.closest('.sbp-packages-section');
                if (_psec) {
                    _psec.querySelectorAll('.sbp-pkg-group-tab').forEach(function(x){ toggleClass(x, 'sbp-pkg-group-tab--active', x === _pgt); });
                    _psec.querySelectorAll('.sbp-pkg-group-panel').forEach(function(pp){ pp.style.display = (pp.dataset.pgId === _pgt.dataset.pgId) ? '' : 'none'; });
                }
                return;
            }

            var ptab = t.closest('.sbp-period-tab');
            if (ptab) {
                if (ptab.dataset.scope === 'extras') { _applyExtraPeriod(ptab.dataset.subcatId, ptab.dataset.period); }
                else { _applyPeriod(ptab.dataset.subcatId, ptab.dataset.period); }
                return;
            }

            var selBtn = t.closest('.sbp-package-select-btn');
            if (selBtn) { handlePackageSelect(selBtn); return; }

            /* Whole card is clickable — select when clicking anywhere on it. */
            var pkgCard = t.closest('.sbp-package-card');
            if (pkgCard) { handlePackageSelect(pkgCard); return; }

            var ghdr = t.closest('.sbp-extra-group-header');
            if (ghdr) {
                var gbody = ghdr.nextElementSibling;
                if (gbody) {
                    var open = hasClass(gbody, 'sbp-extra-group-body--open');
                    toggleClass(gbody, 'sbp-extra-group-body--open', !open);
                    ghdr.setAttribute('aria-expanded', (!open).toString());
                    toggleClass(ghdr.querySelector('.sbp-extra-group-chevron'), 'sbp-rotated', !open);
                }
                return;
            }

            if (t.closest('.sbp-qty-plus')) {
                var qi = t.closest('.sbp-qty-wrap').querySelector('.sbp-qty-input');
                if (qi) { qi.value = String((parseInt(qi.value,10)||0)+1); handleQtyChange(qi); } return;
            }
            if (t.closest('.sbp-qty-minus')) {
                var qi2 = t.closest('.sbp-qty-wrap').querySelector('.sbp-qty-input');
                if (qi2) { qi2.value = String(Math.max(0,(parseInt(qi2.value,10)||0)-1)); handleQtyChange(qi2); } return;
            }

            var cont = t.closest('.sbp-btn-continue');
            if (cont && !cont.disabled) { buildSummary(); goToStep('request'); return; }

            /* Quote → Step 3, no discount applied to submission */
            if (t.closest('#sbp-get-quote')) {
                state.submissionType = 'quote';
                state.applyDiscount  = false;
                goToStep('details');
                return;
            }
            /* Discount → Step 3, discount applied to submission totals */
            if (t.closest('#sbp-get-discount')) {
                state.submissionType = 'discount';
                state.applyDiscount  = discountEnabled;
                goToStep('details');
                return;
            }

            var backEl = t.closest('.sbp-btn--back');
            if (backEl) { var _tgt = backEl.dataset.target; if (_tgt === 'request-back') _tgt = (state.mode === 'custom') ? 'select' : 'bundles'; goToStep(_tgt); return; }

            if (t.closest('#sbp-submit-form')) { submitForm(); return; }
        });

        wrap.addEventListener('keydown', function(e) {
            if (e.target.closest('.sbp-tab')) handleTabKeydown(e);
            else if ((e.key === 'Enter' || e.key === ' ') && e.target.closest('.sbp-package-select-btn')) {
                e.preventDefault(); handlePackageSelect(e.target.closest('.sbp-package-select-btn'));
            }
        });

        wrap.addEventListener('change', function(e) {
            if (e.target.classList.contains('sbp-hidden-check')) handleCheckboxChange(e.target);
        });
        wrap.addEventListener('input', function(e) {
            if (e.target.classList.contains('sbp-qty-input')) handleQtyChange(e.target);
        });
    }

    /* ════════════════════════════════════════════════════════════
       NAVIGATION
    ════════════════════════════════════════════════════════════ */
    function goToStep(id) {
        state.step = id;
        qa('.sbp-step').forEach(function(s){ toggleClass(s, 'sbp-step--active', s.dataset.step === id); });
        var pn = ({ bundles:1, select:1, request:2, details:3 })[id] || 1;
        qa('.sbp-progress__step').forEach(function(s){
            var sn = parseInt(s.dataset.step,10);
            toggleClass(s, 'sbp-progress__step--active', sn === pn);
            toggleClass(s, 'sbp-progress__step--done', sn < pn);
        });
        qa('.sbp-progress__line').forEach(function(l,i){ toggleClass(l,'sbp-progress__line--done', i < pn-1); });
        var sidebar = sqe('sbp-selection-sidebar');
        if (sidebar) sidebar.style.display = (id === 'select') ? '' : 'none';
        wrap.scrollIntoView({ behavior:'smooth', block:'start' });
    }

    /* ════════════════════════════════════════════════════════════
       FIX 6 — SUBMIT (correct discount amount sent to PHP)
    ════════════════════════════════════════════════════════════ */
    function _buildServicesPayload() {
        if (state.mode === 'bundles') {
            var _bp = [];
            Object.keys(state.bundleSel).forEach(function(catId){
                var b=_subbndById(state.bundleSel[catId]); if(!b) return;
                var _bs=_bundleSuffix(b); _bp.push({ id:b.id, name:b.name + (_bs?' ('+_bs+')':''), price:_bundlePrice(b), period:_bundlePeriodForBundle(b) });
            });
            return { packages:_bp, extras:[] };
        }
        var packages = [], extras = [];
        Object.keys(state.selection).forEach(function(catId) {
            var sel = state.selection[catId];
            if (sel.package) {
                var _sp = _getSubpkg(sel.package);
                if (_sp) { var pkg=_sp.pkg, _subId=_sp.subId, _suf=_itemPeriodSuffix(pkg, _subId); packages.push({ id:pkg.id, name:pkg.name + (_suf?' ('+_suf+')':''), price:_pkgPrice(pkg, _subId), period:_periodOf(_subId) }); }
            }
            Object.keys(sel.extras).forEach(function(ssId) {
                var val = sel.extras[ssId];
                var qty = typeof val === 'number' ? val : 1;
                if (qty < 1) return;
                var ss = _findSubService(ssId);
                if (ss) extras.push({ id:ssId, name:ss.name, price:_ssPrice(ss, catId), qty:qty, period:_extraPeriodOf(catId) });
            });
        });
        return { packages:packages, extras:extras };
    }

    function submitForm() {
        if (!validateForm()) return;
        var formData = {};
        qa('.sbp-form-field').forEach(function(fld) {
            var inp = fld.querySelector('input,textarea,select');
            if (inp && inp.name) formData[inp.name] = inp.value;
        });
        var services = _buildServicesPayload();
        var totals   = _calcTotal(state.applyDiscount);

        showLoading(true);
        $.post(sbpData.ajaxUrl, {
            action:            'sbp_submit',
            nonce:             sbpData.nonce,
            form_data:         JSON.stringify(formData),
            selected_services: JSON.stringify(services),
            packages_total:    totals.pkgTotal.toFixed(2),
            extras_total:      totals.extTotal.toFixed(2),
            subtotal:          totals.subtotal.toFixed(2),
            discount:          totals.discount.toFixed(2),   /* Fix 6 — real discount value */
            total:             totals.total.toFixed(2),
            submission_type:   state.submissionType
        })
        .done(function(r) {
            showLoading(false);
            if (r.success) showSuccess();
            else alert(r.data && r.data.message ? r.data.message : 'An error occurred. Please try again.');
        })
        .fail(function() { showLoading(false); alert('An error occurred. Please try again.'); });
    }

    function validateForm() {
        var valid = true;
        qa('.sbp-form-field').forEach(function(fld) {
            var inp = fld.querySelector('input,textarea,select');
            var err = fld.querySelector('.sbp-field-error');
            if (!inp) return;
            inp.classList.remove('sbp-input--error');
            if (err) { err.textContent=''; err.classList.remove('sbp-field-error--visible'); }
            if (inp.required && !inp.value.trim()) {
                inp.classList.add('sbp-input--error');
                if (err) { err.textContent='This field is required.'; err.classList.add('sbp-field-error--visible'); }
                valid = false;
            }
        });
        if (!valid) { var first = q('.sbp-input--error'); if (first) first.scrollIntoView({behavior:'smooth',block:'center'}); }
        return valid;
    }

    function showSuccess() {
        qa('.sbp-step,.sbp-progress').forEach(function(e){ e.style.display='none'; });
        var s = q('.sbp-success'); if (s) s.style.display='';
        /* Optional redirect after submission (General setting). */
        if (redirect.url) {
            setTimeout(function(){ window.location.href = redirect.url; },
                       Math.max(0, redirect.delay) * 1000);
        }
    }
    function showLoading(on) { var l = q('.sbp-loading'); if (l) l.style.display = on ? 'flex' : 'none'; }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
    else boot();

})(jQuery);
