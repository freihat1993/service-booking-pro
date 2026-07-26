<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<div class="sbp-admin-section" id="sbp-currencies-section">
    <div class="sbp-admin-section__header">
        <h2 class="sbp-admin-section__title">
            <i class="fas fa-coins" aria-hidden="true"></i>
            <?php esc_html_e( 'Currencies', 'service-booking-pro' ); ?>
        </h2>
        <button type="button" class="sbp-admin-btn sbp-admin-btn--primary" id="sbp-add-currency">
            <i class="fas fa-plus" aria-hidden="true"></i>
            <?php esc_html_e( 'Add Currency', 'service-booking-pro' ); ?>
        </button>
    </div>

    <div class="sbp-admin-card">
        <table class="sbp-admin-table widefat" id="sbp-currencies-table">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Code', 'service-booking-pro' ); ?></th>
                    <th><?php esc_html_e( 'Symbol', 'service-booking-pro' ); ?></th>
                    <th><?php esc_html_e( 'Label', 'service-booking-pro' ); ?></th>
                    <th><?php esc_html_e( 'Position', 'service-booking-pro' ); ?></th>
                    <th><?php esc_html_e( 'Default', 'service-booking-pro' ); ?></th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="sbp-currencies-tbody">
                <!-- Populated by JS -->
            </tbody>
        </table>
    </div>

    <div class="sbp-admin-form-footer">
        <button type="submit" class="sbp-admin-btn sbp-admin-btn--primary" id="sbp-save-currencies">
            <i class="fas fa-floppy-disk" aria-hidden="true"></i>
            <?php esc_html_e( 'Save Currencies', 'service-booking-pro' ); ?>
        </button>
    </div>

    <template id="sbp-tmpl-currency-row">
        <tr class="sbp-currency-row">
            <td><input type="text" class="sbp-admin-input sbp-cur-code" placeholder="USD" maxlength="5"></td>
            <td><input type="text" class="sbp-admin-input sbp-cur-symbol" placeholder="$" maxlength="5"></td>
            <td><input type="text" class="sbp-admin-input sbp-cur-label" placeholder="US Dollar"></td>
            <td>
                <select class="sbp-admin-select sbp-cur-position">
                    <option value="before"><?php esc_html_e( 'Before', 'service-booking-pro' ); ?></option>
                    <option value="after"><?php esc_html_e( 'After', 'service-booking-pro' ); ?></option>
                </select>
            </td>
            <td class="sbp-col-center">
                <input type="radio" class="sbp-cur-default" name="default_currency" value="">
            </td>
            <td>
                <button type="button" class="sbp-admin-btn sbp-admin-btn--danger sbp-cur-delete">
                    <i class="fas fa-trash" aria-hidden="true"></i>
                </button>
            </td>
        </tr>
    </template>
</div>
