<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
$active_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'general';
$tabs = array(
    'general'          => array( 'label' => __( 'General', 'service-booking-pro' ),          'icon' => 'fa-gear' ),
    'design'           => array( 'label' => __( 'Design', 'service-booking-pro' ),            'icon' => 'fa-palette' ),
    'form_builder'     => array( 'label' => __( 'Form Builder', 'service-booking-pro' ),      'icon' => 'fa-wpforms' ),
    'pricing'          => array( 'label' => __( 'Pricing', 'service-booking-pro' ),           'icon' => 'fa-dollar-sign' ),
    'currencies'       => array( 'label' => __( 'Currencies', 'service-booking-pro' ),        'icon' => 'fa-coins' ),
    'email_templates'  => array( 'label' => __( 'Email Templates', 'service-booking-pro' ),   'icon' => 'fa-envelope' ),
    'security'         => array( 'label' => __( 'Security', 'service-booking-pro' ),          'icon' => 'fa-shield-halved' ),
    'summary_order'    => array( 'label' => __( 'Summary Order', 'service-booking-pro' ),     'icon' => 'fa-bars' ),
);
/* Allowlist — never include a file for a tab slug we don't know */
if ( ! array_key_exists( $active_tab, $tabs ) ) { $active_tab = 'general'; }
/* JSON tabs use their own AJAX save buttons — no footer submit button needed */
$json_tabs = [ 'form_builder', 'currencies', 'summary_order' ];
?>
<div class="sbp-admin-wrap wrap">
    <h1 class="sbp-admin-page-title">
        <i class="fas fa-sliders" aria-hidden="true"></i>
        <?php esc_html_e( 'Service Booking Pro — Settings', 'service-booking-pro' ); ?>
    </h1>

    <!-- Save result notice (filled by JS) -->
    <div id="sbp-save-notice" style="display:none" class="sbp-admin-notice"></div>

    <div class="sbp-admin-settings-layout">
        <!-- Sidebar Nav -->
        <nav class="sbp-admin-tabs-nav" aria-label="<?php esc_attr_e( 'Settings tabs', 'service-booking-pro' ); ?>">
            <?php foreach ( $tabs as $slug => $t ) : ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=sbp-settings&tab=' . $slug ) ); ?>"
                   class="sbp-admin-tabs-nav__item<?php echo $active_tab === $slug ? ' sbp-admin-tabs-nav__item--active' : ''; ?>"
                   <?php echo $active_tab === $slug ? 'aria-current="page"' : ''; ?>>
                    <i class="fas <?php echo esc_attr( $t['icon'] ); ?>" aria-hidden="true"></i>
                    <?php echo esc_html( $t['label'] ); ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- Tab Content -->
        <div class="sbp-admin-tab-content">
            <!--
                IMPORTANT: The form submits via AJAX (intercepted by admin.js #sbp-settings-form submit).
                The traditional admin-post.php POST is kept as a hidden fallback only.
                All saves go through wp_ajax_sbp_save_tab for reliability.
            -->
            <form method="post"
                  action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
                  id="sbp-settings-form"
                  novalidate>

                <?php wp_nonce_field( 'sbp_save_settings', 'sbp_nonce' ); ?>
                <input type="hidden" name="action"   value="sbp_save_settings">
                <input type="hidden" name="sbp_tab"  value="<?php echo esc_attr( $active_tab ); ?>">

                <?php include SBP_PLUGIN_DIR . 'admin/views/settings-tabs/' . $active_tab . '.php'; ?>

                <?php if ( ! in_array( $active_tab, $json_tabs, true ) ) : ?>
                <div class="sbp-admin-form-footer">
                    <button type="submit" class="sbp-admin-btn sbp-admin-btn--primary" id="sbp-save-btn">
                        <i class="fas fa-floppy-disk" aria-hidden="true"></i>
                        <?php esc_html_e( 'Save Settings', 'service-booking-pro' ); ?>
                    </button>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>
