<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
$pricing = SBP_Settings::get_pricing();
$step1_summary = SBP_Settings::get_step1_summary_enabled();
?>
<div class="sbp-admin-section">
    <h2 class="sbp-admin-section__title">
        <i class="fas fa-dollar-sign" aria-hidden="true"></i>
        <?php esc_html_e( 'Pricing', 'service-booking-pro' ); ?>
    </h2>

    <div class="sbp-admin-card">
        <div class="sbp-admin-card__body">
            <h3 class="sbp-admin-sub-title"><?php esc_html_e( 'Step 1 — Live Selection Summary', 'service-booking-pro' ); ?></h3>
            <div class="sbp-admin-field sbp-admin-field--inline">
                <label class="sbp-toggle">
                    <input type="checkbox" class="sbp-toggle__input" name="step1_summary_enabled" id="sbp_step1_summary_enabled" value="1" <?php checked( $step1_summary, 1 ); ?>>
                    <span class="sbp-toggle__track"></span>
                    <span class="sbp-toggle__thumb"></span>
                </label>
                <span class="sbp-admin-label"><?php esc_html_e( 'Show live selection summary in Step 1', 'service-booking-pro' ); ?></span>
            </div>
            <p class="sbp-admin-help"><?php esc_html_e( 'Displays a live running total of selected packages and extras inside the service selection step.', 'service-booking-pro' ); ?></p>
        </div>
    </div>

    <div class="sbp-admin-card sbp-admin-card--mt">
        <div class="sbp-admin-card__body">
            <h3 class="sbp-admin-sub-title"><?php esc_html_e( 'Price Visibility', 'service-booking-pro' ); ?></h3>
            <div class="sbp-admin-field sbp-admin-field--inline">
                <label class="sbp-toggle">
                    <input type="checkbox" class="sbp-toggle__input" name="show_package_prices" value="1" <?php checked( $pricing['show_package_prices'], 1 ); ?>>
                    <span class="sbp-toggle__track"></span>
                    <span class="sbp-toggle__thumb"></span>
                </label>
                <span class="sbp-admin-label"><?php esc_html_e( 'Show Package Prices', 'service-booking-pro' ); ?></span>
            </div>
            <div class="sbp-admin-field sbp-admin-field--inline">
                <label class="sbp-toggle">
                    <input type="checkbox" class="sbp-toggle__input" name="show_subservice_prices" value="1" <?php checked( $pricing['show_subservice_prices'], 1 ); ?>>
                    <span class="sbp-toggle__track"></span>
                    <span class="sbp-toggle__thumb"></span>
                </label>
                <span class="sbp-admin-label"><?php esc_html_e( 'Show Sub-service Prices', 'service-booking-pro' ); ?></span>
            </div>
        </div>
    </div>

    <div class="sbp-admin-card sbp-admin-card--mt">
        <div class="sbp-admin-card__body">
            <h3 class="sbp-admin-sub-title"><?php esc_html_e( 'Extra Service Discount', 'service-booking-pro' ); ?></h3>
            <div class="sbp-admin-field sbp-admin-field--inline">
                <label class="sbp-toggle">
                    <input type="checkbox" class="sbp-toggle__input" name="discount_enabled" id="sbp_discount_enabled" value="1" <?php checked( $pricing['discount_enabled'], 1 ); ?>>
                    <span class="sbp-toggle__track"></span>
                    <span class="sbp-toggle__thumb"></span>
                </label>
                <span class="sbp-admin-label"><?php esc_html_e( 'Enable Discount', 'service-booking-pro' ); ?></span>
            </div>
            <div class="sbp-discount-fields <?php echo empty( $pricing['discount_enabled'] ) ? 'sbp-hidden' : ''; ?>">
                <div class="sbp-form-grid sbp-form-grid--3">
                    <div class="sbp-admin-field">
                        <label class="sbp-admin-label"><?php esc_html_e( 'Discount Label', 'service-booking-pro' ); ?></label>
                        <input type="text" name="discount_label" class="sbp-admin-input"
                               value="<?php echo esc_attr( $pricing['discount_label'] ); ?>">
                    </div>
                    <div class="sbp-admin-field">
                        <label class="sbp-admin-label"><?php esc_html_e( 'Discount Type', 'service-booking-pro' ); ?></label>
                        <select name="discount_type" class="sbp-admin-select">
                            <option value="percentage" <?php selected( $pricing['discount_type'], 'percentage' ); ?>><?php esc_html_e( 'Percentage (%)', 'service-booking-pro' ); ?></option>
                            <option value="fixed"      <?php selected( $pricing['discount_type'], 'fixed' ); ?>><?php esc_html_e( 'Fixed Amount', 'service-booking-pro' ); ?></option>
                        </select>
                    </div>
                    <div class="sbp-admin-field">
                        <label class="sbp-admin-label"><?php esc_html_e( 'Discount Value', 'service-booking-pro' ); ?></label>
                        <input type="number" name="discount_value" class="sbp-admin-input"
                               value="<?php echo esc_attr( $pricing['discount_value'] ); ?>"
                               min="0" step="0.01">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
