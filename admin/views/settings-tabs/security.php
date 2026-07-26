<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
$security = SBP_Settings::get_security();
?>
<div class="sbp-admin-section">
    <h2 class="sbp-admin-section__title">
        <i class="fas fa-shield-halved" aria-hidden="true"></i>
        <?php esc_html_e( 'Security', 'service-booking-pro' ); ?>
    </h2>

    <div class="sbp-admin-card">
        <div class="sbp-admin-card__header">
            <i class="fa-brands fa-google" aria-hidden="true"></i>
            <?php esc_html_e( 'Google reCAPTCHA v2', 'service-booking-pro' ); ?>
        </div>
        <div class="sbp-admin-card__body">
            <div class="sbp-admin-field sbp-admin-field--inline">
                <label class="sbp-toggle">
                    <input type="checkbox" class="sbp-toggle__input" name="recaptcha_enabled" id="sbp_recaptcha_enabled" value="1" <?php checked( $security['recaptcha_enabled'], 1 ); ?>>
                    <span class="sbp-toggle__track"></span>
                    <span class="sbp-toggle__thumb"></span>
                </label>
                <span class="sbp-admin-label"><?php esc_html_e( 'Enable reCAPTCHA', 'service-booking-pro' ); ?></span>
            </div>
            <div class="sbp-recaptcha-fields <?php echo empty( $security['recaptcha_enabled'] ) ? 'sbp-hidden' : ''; ?>">
                <div class="sbp-form-grid sbp-form-grid--2">
                    <div class="sbp-admin-field">
                        <label class="sbp-admin-label" for="sbp_recaptcha_site_key">
                            <?php esc_html_e( 'Site Key', 'service-booking-pro' ); ?>
                        </label>
                        <input type="text" id="sbp_recaptcha_site_key" name="recaptcha_site_key"
                               value="<?php echo esc_attr( $security['recaptcha_site_key'] ); ?>"
                               class="sbp-admin-input widefat">
                    </div>
                    <div class="sbp-admin-field">
                        <label class="sbp-admin-label" for="sbp_recaptcha_secret">
                            <?php esc_html_e( 'Secret Key', 'service-booking-pro' ); ?>
                        </label>
                        <input type="text" id="sbp_recaptcha_secret" name="recaptcha_secret"
                               value="<?php echo esc_attr( $security['recaptcha_secret'] ); ?>"
                               class="sbp-admin-input widefat">
                    </div>
                </div>
                <p class="sbp-admin-help">
                    <?php printf(
                        /* translators: %s link */
                        esc_html__( 'Get your keys from %s', 'service-booking-pro' ),
                        '<a href="https://www.google.com/recaptcha/admin" target="_blank" rel="noopener">google.com/recaptcha/admin</a>'
                    ); ?>
                </p>
            </div>
        </div>
    </div>
</div>
