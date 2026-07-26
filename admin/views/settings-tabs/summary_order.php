<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<div class="sbp-admin-section" id="sbp-summary-order-section">
    <div class="sbp-admin-section__header">
        <h2 class="sbp-admin-section__title">
            <i class="fas fa-bars" aria-hidden="true"></i>
            <?php esc_html_e( 'Order Summary Sections', 'service-booking-pro' ); ?>
        </h2>
        <button type="button" class="sbp-admin-btn sbp-admin-btn--primary" id="sbp-add-summary-section">
            <i class="fas fa-plus" aria-hidden="true"></i>
            <?php esc_html_e( 'Add Section', 'service-booking-pro' ); ?>
        </button>
    </div>
    <p class="sbp-admin-help">
        <?php esc_html_e( 'Drag to reorder sections shown in Step 2 (Order Summary).', 'service-booking-pro' ); ?>
    </p>

    <div class="sbp-admin-card">
        <ul class="sbp-summary-order-list" id="sbp-summary-order-list">
            <!-- Populated by JS -->
        </ul>
    </div>

    <div class="sbp-admin-form-footer">
        <button type="submit" class="sbp-admin-btn sbp-admin-btn--primary" id="sbp-save-summary-order">
            <i class="fas fa-floppy-disk" aria-hidden="true"></i>
            <?php esc_html_e( 'Save Order', 'service-booking-pro' ); ?>
        </button>
    </div>

    <template id="sbp-tmpl-summary-section">
        <li class="sbp-summary-section-item">
            <div class="sbp-summary-section-item__drag-handle"><i class="fas fa-grip-vertical" aria-hidden="true"></i></div>
            <input type="text" class="sbp-admin-input sbp-ss-label" placeholder="<?php esc_attr_e( 'Section Label', 'service-booking-pro' ); ?>">
            <label class="sbp-toggle">
                <input type="checkbox" class="sbp-toggle__input sbp-ss-active" value="1" checked>
                <span class="sbp-toggle__track"></span>
                <span class="sbp-toggle__thumb"></span>
            </label>
            <button type="button" class="sbp-admin-btn sbp-admin-btn--danger sbp-ss-delete">
                <i class="fas fa-trash" aria-hidden="true"></i>
            </button>
        </li>
    </template>
</div>
