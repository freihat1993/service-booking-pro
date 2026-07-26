<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
$client = SBP_Settings::get_email_template( 'client' );
$admin  = SBP_Settings::get_email_template( 'admin' );
$client_tags = array( '{client_name}', '{client_email}', '{total}', '{subtotal}', '{packages_total}', '{extras_total}', '{discount}', '{services}', '{date}', '{time}' );
$admin_tags  = array_merge( $client_tags, array( '{form_data}' ) );
?>
<div class="sbp-admin-section">
    <h2 class="sbp-admin-section__title">
        <i class="fas fa-envelope" aria-hidden="true"></i>
        <?php esc_html_e( 'Email Templates', 'service-booking-pro' ); ?>
    </h2>

    <!-- Client -->
    <div class="sbp-admin-card">
        <div class="sbp-admin-card__header">
            <i class="fas fa-user" aria-hidden="true"></i>
            <?php esc_html_e( 'Client Confirmation Email', 'service-booking-pro' ); ?>
        </div>
        <div class="sbp-admin-card__body">
            <div class="sbp-admin-merge-tags">
                <strong><?php esc_html_e( 'Available Tags:', 'service-booking-pro' ); ?></strong>
                <?php foreach ( $client_tags as $tag ) : ?>
                    <code class="sbp-tag-chip" data-tag="<?php echo esc_attr( $tag ); ?>"><?php echo esc_html( $tag ); ?></code>
                <?php endforeach; ?>
            </div>
            <div class="sbp-admin-field">
                <label class="sbp-admin-label" for="sbp_client_subject"><?php esc_html_e( 'Subject', 'service-booking-pro' ); ?></label>
                <input type="text" id="sbp_client_subject" name="client_subject"
                       value="<?php echo esc_attr( $client['subject'] ); ?>"
                       class="sbp-admin-input widefat">
            </div>
            <div class="sbp-admin-field">
                <label class="sbp-admin-label" for="sbp_client_body"><?php esc_html_e( 'Body', 'service-booking-pro' ); ?></label>
                <textarea id="sbp_client_body" name="client_body" class="sbp-admin-textarea widefat" rows="10"><?php echo esc_textarea( $client['body'] ); ?></textarea>
            </div>
        </div>
    </div>

    <!-- Admin -->
    <div class="sbp-admin-card sbp-admin-card--mt">
        <div class="sbp-admin-card__header">
            <i class="fas fa-user-shield" aria-hidden="true"></i>
            <?php esc_html_e( 'Admin Notification Email', 'service-booking-pro' ); ?>
        </div>
        <div class="sbp-admin-card__body">
            <div class="sbp-admin-merge-tags">
                <strong><?php esc_html_e( 'Available Tags:', 'service-booking-pro' ); ?></strong>
                <?php foreach ( $admin_tags as $tag ) : ?>
                    <code class="sbp-tag-chip" data-tag="<?php echo esc_attr( $tag ); ?>"><?php echo esc_html( $tag ); ?></code>
                <?php endforeach; ?>
            </div>
            <div class="sbp-admin-field">
                <label class="sbp-admin-label" for="sbp_admin_subject"><?php esc_html_e( 'Subject', 'service-booking-pro' ); ?></label>
                <input type="text" id="sbp_admin_subject" name="admin_subject"
                       value="<?php echo esc_attr( $admin['subject'] ); ?>"
                       class="sbp-admin-input widefat">
            </div>
            <div class="sbp-admin-field">
                <label class="sbp-admin-label" for="sbp_admin_body"><?php esc_html_e( 'Body', 'service-booking-pro' ); ?></label>
                <textarea id="sbp_admin_body" name="admin_body" class="sbp-admin-textarea widefat" rows="10"><?php echo esc_textarea( $admin['body'] ); ?></textarea>
            </div>
        </div>
    </div>
</div>
