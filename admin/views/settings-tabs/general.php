<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
$admin_email     = SBP_Settings::get( 'admin_email', get_option( 'admin_email' ) );
$active_currency = SBP_Settings::get( 'active_currency', 'USD' );
$price_space     = (int) SBP_Settings::get( 'price_space', 0 );
$sticky_sidebar  = (int) SBP_Settings::get( 'sticky_sidebar', 0 );
$redirect_url    = (string) SBP_Settings::get( 'redirect_url', '' );
$redirect_delay  = (int) SBP_Settings::get( 'redirect_delay', 0 );
$show_bundle_details = (int) SBP_Settings::get( 'show_bundle_details', 1 );
$currencies      = SBP_Settings::get_currencies();
$shortcode       = '[service_booking_pro]';
$cats            = SBP_Settings::get_categories();
?>
<div class="sbp-admin-section">
    <h2 class="sbp-admin-section__title">
        <i class="fas fa-gear" aria-hidden="true"></i>
        <?php esc_html_e( 'General Settings', 'service-booking-pro' ); ?>
    </h2>

    <?php if ( isset( $_GET['demo'] ) && $_GET['demo'] === 'loaded' ) : ?>
        <div class="sbp-admin-notice sbp-admin-notice--success">
            <i class="fas fa-circle-check" aria-hidden="true"></i>
            <?php esc_html_e( 'Demo data loaded! Go to Service Categories to see the sample data.', 'service-booking-pro' ); ?>
        </div>
    <?php endif; ?>

    <!-- Demo Data Banner (only shown when no categories exist) -->
    <?php if ( empty( $cats ) ) : ?>
    <div class="sbp-demo-banner">
        <div class="sbp-demo-banner__icon"><i class="fas fa-wand-magic-sparkles"></i></div>
        <div class="sbp-demo-banner__text">
            <strong><?php esc_html_e( 'Get started quickly with demo data', 'service-booking-pro' ); ?></strong>
            <span><?php esc_html_e( 'Load 3 sample service categories (Cleaning, Landscaping, Handyman) with packages and extra services.', 'service-booking-pro' ); ?></span>
        </div>
        <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=sbp-settings&tab=general&sbp_load_demo=1' ), 'sbp_load_demo' ) ); ?>"
           class="sbp-admin-btn sbp-admin-btn--primary">
            <i class="fas fa-wand-magic-sparkles" aria-hidden="true"></i>
            <?php esc_html_e( 'Load Demo Data', 'service-booking-pro' ); ?>
        </a>
    </div>
    <?php endif; ?>

    <div class="sbp-admin-field">
        <label class="sbp-admin-label" for="sbp_admin_email">
            <?php esc_html_e( 'Admin Email', 'service-booking-pro' ); ?>
            <span class="sbp-admin-required">*</span>
        </label>
        <input type="email" id="sbp_admin_email" name="admin_email"
               value="<?php echo esc_attr( $admin_email ); ?>"
               class="sbp-admin-input regular-text" required>
        <p class="sbp-admin-help"><?php esc_html_e( 'Email address to receive booking notifications.', 'service-booking-pro' ); ?></p>
    </div>

    <div class="sbp-admin-field">
        <label class="sbp-admin-label" for="sbp_active_currency">
            <?php esc_html_e( 'Active Currency', 'service-booking-pro' ); ?>
        </label>
        <select id="sbp_active_currency" name="active_currency" class="sbp-admin-select">
            <?php foreach ( $currencies as $cur ) : ?>
                <option value="<?php echo esc_attr( $cur['code'] ); ?>" <?php selected( $active_currency, $cur['code'] ); ?>>
                    <?php echo esc_html( $cur['code'] . ' (' . $cur['symbol'] . ') — ' . $cur['label'] ); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="sbp-admin-help"><?php esc_html_e( 'Add more currencies in the Currencies tab.', 'service-booking-pro' ); ?></p>
    </div>

    <div class="sbp-admin-field sbp-admin-field--inline">
        <label class="sbp-toggle">
            <input type="checkbox" class="sbp-toggle__input" name="price_space" value="1" <?php checked( $price_space, 1 ); ?>>
            <span class="sbp-toggle__track"></span>
            <span class="sbp-toggle__thumb"></span>
        </label>
        <span class="sbp-admin-label"><?php esc_html_e( 'Add a space between price and currency', 'service-booking-pro' ); ?></span>
    </div>
    <p class="sbp-admin-help"><?php esc_html_e( 'e.g. "549.99 JOD" instead of "549.99JOD".', 'service-booking-pro' ); ?></p>

    <div class="sbp-admin-field sbp-admin-field--inline">
        <label class="sbp-toggle">
            <input type="checkbox" class="sbp-toggle__input" name="sticky_sidebar" value="1" <?php checked( $sticky_sidebar, 1 ); ?>>
            <span class="sbp-toggle__track"></span>
            <span class="sbp-toggle__thumb"></span>
        </label>
        <span class="sbp-admin-label"><?php esc_html_e( 'Keep "Your Selection" card fixed while scrolling', 'service-booking-pro' ); ?></span>
    </div>
    <p class="sbp-admin-help"><?php esc_html_e( 'On desktop, the selection summary follows the screen as the user scrolls.', 'service-booking-pro' ); ?></p>

    <div class="sbp-admin-field sbp-admin-field--inline">
        <label class="sbp-toggle">
            <input type="checkbox" class="sbp-toggle__input" name="show_bundle_details" value="1" <?php checked( $show_bundle_details, 1 ); ?>>
            <span class="sbp-toggle__track"></span>
            <span class="sbp-toggle__thumb"></span>
        </label>
        <span class="sbp-admin-label"><?php esc_html_e( 'Show all details for bundles', 'service-booking-pro' ); ?></span>
    </div>
    <p class="sbp-admin-help"><?php esc_html_e( 'When off, bundle cards show only name, price and badge (no description or features).', 'service-booking-pro' ); ?></p>

    <div class="sbp-admin-field">
        <label class="sbp-admin-label" for="sbp_redirect_url"><?php esc_html_e( 'Redirect URL after submission', 'service-booking-pro' ); ?></label>
        <input type="url" id="sbp_redirect_url" name="redirect_url"
               value="<?php echo esc_attr( $redirect_url ); ?>"
               class="sbp-admin-input" placeholder="https://example.com/thank-you">
        <p class="sbp-admin-help"><?php esc_html_e( 'Leave empty to stay on the form and show the success message instead.', 'service-booking-pro' ); ?></p>
    </div>
    <div class="sbp-admin-field">
        <label class="sbp-admin-label" for="sbp_redirect_delay"><?php esc_html_e( 'Redirect delay (seconds)', 'service-booking-pro' ); ?></label>
        <input type="number" id="sbp_redirect_delay" name="redirect_delay"
               value="<?php echo esc_attr( $redirect_delay ); ?>"
               class="sbp-admin-input" min="0" max="60" step="1" style="max-width:160px">
        <p class="sbp-admin-help"><?php esc_html_e( 'How long the success message shows before redirecting (0 = immediate).', 'service-booking-pro' ); ?></p>
    </div>

    <div class="sbp-admin-field">
        <label class="sbp-admin-label"><?php esc_html_e( 'Embed Shortcode', 'service-booking-pro' ); ?></label>
        <div class="sbp-admin-shortcode-wrap">
            <input type="text" id="sbp_shortcode" value="<?php echo esc_attr( $shortcode ); ?>"
                   class="sbp-admin-input sbp-admin-shortcode" readonly>
            <button type="button" class="sbp-admin-btn sbp-admin-btn--ghost" id="sbp-copy-shortcode">
                <i class="fas fa-copy" aria-hidden="true"></i>
                <?php esc_html_e( 'Copy', 'service-booking-pro' ); ?>
            </button>
        </div>
        <p class="sbp-admin-help"><?php esc_html_e( 'Paste this shortcode on any page or post to display the booking form.', 'service-booking-pro' ); ?></p>
    </div>

    <!-- Test Email -->
    <div class="sbp-admin-field">
        <label class="sbp-admin-label"><?php esc_html_e( 'Test Email Delivery', 'service-booking-pro' ); ?></label>
        <button type="button" class="sbp-admin-btn sbp-admin-btn--primary" id="sbp-send-test-email">
            <i class="fas fa-paper-plane" aria-hidden="true"></i>
            <?php esc_html_e( 'Send Test Email to My Account', 'service-booking-pro' ); ?>
        </button>
        <span id="sbp-test-email-result" style="margin-left:12px;font-size:13px;display:none"></span>
        <p class="sbp-admin-help">
            <?php esc_html_e( 'Sends a test email to your WordPress account email. If it fails, install WP Mail SMTP and configure an SMTP provider (Gmail, SendGrid, Mailgun etc.).', 'service-booking-pro' ); ?>
        </p>
    </div>
</div>
