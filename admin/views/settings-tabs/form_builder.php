<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<div class="sbp-admin-section">
    <div class="sbp-admin-section__header">
        <h2 class="sbp-admin-section__title">
            <i class="fas fa-wpforms" aria-hidden="true"></i>
            <?php esc_html_e( 'Form Builder', 'service-booking-pro' ); ?>
        </h2>
        <button type="button" class="sbp-admin-btn sbp-admin-btn--primary" id="sbp-add-field">
            <i class="fas fa-plus" aria-hidden="true"></i>
            <?php esc_html_e( 'Add Field', 'service-booking-pro' ); ?>
        </button>
    </div>
    <p class="sbp-admin-help">
        <?php esc_html_e( 'Drag rows to reorder. These fields appear in Step 3 of the booking form.', 'service-booking-pro' ); ?>
    </p>

    <div class="sbp-admin-card">
        <table class="sbp-admin-table sbp-form-builder-table widefat">
            <thead>
                <tr>
                    <th class="sbp-col-drag"></th>
                    <th><?php esc_html_e( 'Label', 'service-booking-pro' ); ?></th>
                    <th><?php esc_html_e( 'Type', 'service-booking-pro' ); ?></th>
                    <th><?php esc_html_e( 'Options (for select)', 'service-booking-pro' ); ?></th>
                    <th><?php esc_html_e( 'Required', 'service-booking-pro' ); ?></th>
                    <th><?php esc_html_e( 'Visible', 'service-booking-pro' ); ?></th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="sbp-form-fields-tbody" class="sbp-sortable-tbody">
                <!-- Populated by JS -->
            </tbody>
        </table>
    </div>

    <div class="sbp-admin-form-footer">
        <button type="submit" class="sbp-admin-btn sbp-admin-btn--primary" id="sbp-save-form-fields">
            <i class="fas fa-floppy-disk" aria-hidden="true"></i>
            <?php esc_html_e( 'Save Form Fields', 'service-booking-pro' ); ?>
        </button>
    </div>

    <template id="sbp-tmpl-form-field-row">
        <tr class="sbp-form-field-row" data-field-id="__FID__">
            <td class="sbp-col-drag">
                <span class="sbp-drag-handle" title="Drag to reorder"><i class="fas fa-grip-vertical" aria-hidden="true"></i></span>
            </td>
            <td>
                <input type="text" class="sbp-admin-input sbp-ff-label" placeholder="<?php esc_attr_e( 'Label', 'service-booking-pro' ); ?>" required>
            </td>
            <td>
                <select class="sbp-admin-select sbp-ff-type">
                    <option value="text"><?php esc_html_e( 'Text', 'service-booking-pro' ); ?></option>
                    <option value="email"><?php esc_html_e( 'Email', 'service-booking-pro' ); ?></option>
                    <option value="phone"><?php esc_html_e( 'Phone', 'service-booking-pro' ); ?></option>
                    <option value="textarea"><?php esc_html_e( 'Textarea', 'service-booking-pro' ); ?></option>
                    <option value="select"><?php esc_html_e( 'Select', 'service-booking-pro' ); ?></option>
                    <option value="number"><?php esc_html_e( 'Number', 'service-booking-pro' ); ?></option>
                    <option value="date"><?php esc_html_e( 'Date', 'service-booking-pro' ); ?></option>
                </select>
            </td>
            <td>
                <input type="text" class="sbp-admin-input sbp-ff-options" placeholder="<?php esc_attr_e( 'Option 1, Option 2', 'service-booking-pro' ); ?>">
            </td>
            <td class="sbp-col-center">
                <label class="sbp-toggle">
                    <input type="checkbox" class="sbp-toggle__input sbp-ff-required" value="1">
                    <span class="sbp-toggle__track"></span>
                    <span class="sbp-toggle__thumb"></span>
                </label>
            </td>
            <td class="sbp-col-center">
                <label class="sbp-toggle">
                    <input type="checkbox" class="sbp-toggle__input sbp-ff-visible" value="1" checked>
                    <span class="sbp-toggle__track"></span>
                    <span class="sbp-toggle__thumb"></span>
                </label>
            </td>
            <td>
                <button type="button" class="sbp-admin-btn sbp-admin-btn--danger sbp-ff-delete">
                    <i class="fas fa-trash" aria-hidden="true"></i>
                </button>
            </td>
        </tr>
    </template>
</div>
