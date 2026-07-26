<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
$form_data = json_decode( $row->form_data, true ) ?: array();
$services  = json_decode( $row->selected_services, true ) ?: array();
?>
<div class="sbp-admin-wrap wrap">
    <h1 class="sbp-admin-page-title">
        <i class="fas fa-file-lines" aria-hidden="true"></i>
        <?php esc_html_e( 'Submission Detail', 'service-booking-pro' ); ?> #<?php echo esc_html( $row->id ); ?>
    </h1>
    <p>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=service-booking-pro' ) ); ?>" class="sbp-btn-sm sbp-btn-sm--ghost">
            <i class="fas fa-arrow-left" aria-hidden="true"></i>
            <?php esc_html_e( 'Back to Submissions', 'service-booking-pro' ); ?>
        </a>
    </p>

    <div class="sbp-admin-detail-grid">
        <!-- Client Info -->
        <div class="sbp-admin-card">
            <div class="sbp-admin-card__header">
                <i class="fas fa-user" aria-hidden="true"></i>
                <?php esc_html_e( 'Client Information', 'service-booking-pro' ); ?>
            </div>
            <div class="sbp-admin-card__body">
                <dl class="sbp-admin-dl">
                    <dt><?php esc_html_e( 'Name', 'service-booking-pro' ); ?></dt>
                    <dd><?php echo esc_html( $row->client_name ); ?></dd>
                    <dt><?php esc_html_e( 'Email', 'service-booking-pro' ); ?></dt>
                    <dd><a href="mailto:<?php echo esc_attr( $row->client_email ); ?>"><?php echo esc_html( $row->client_email ); ?></a></dd>
                    <dt><?php esc_html_e( 'Date', 'service-booking-pro' ); ?></dt>
                    <dd><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $row->created_at ) ) ); ?></dd>
                    <dt><?php esc_html_e( 'Type', 'service-booking-pro' ); ?></dt>
                    <dd><span class="sbp-badge sbp-badge--<?php echo esc_attr( $row->submission_type ); ?>"><?php echo esc_html( ucfirst( $row->submission_type ) ); ?></span></dd>
                </dl>
                <?php if ( ! empty( $form_data ) ) : ?>
                    <hr>
                    <h4><?php esc_html_e( 'Form Data', 'service-booking-pro' ); ?></h4>
                    <dl class="sbp-admin-dl">
                        <?php foreach ( $form_data as $key => $val ) :
                            $label = ucfirst( str_replace( array( 'field_', '_' ), array( '', ' ' ), $key ) ); ?>
                            <dt><?php echo esc_html( $label ); ?></dt>
                            <dd><?php echo esc_html( is_scalar( $val ) ? (string) $val : wp_json_encode( $val ) ); ?></dd>
                        <?php endforeach; ?>
                    </dl>
                <?php endif; ?>
            </div>
        </div>

        <!-- Services & Totals -->
        <div class="sbp-admin-card">
            <div class="sbp-admin-card__header">
                <i class="fas fa-list-check" aria-hidden="true"></i>
                <?php esc_html_e( 'Selected Services', 'service-booking-pro' ); ?>
            </div>
            <div class="sbp-admin-card__body">
                <?php if ( ! empty( $services['packages'] ) ) : ?>
                    <h4><?php esc_html_e( 'Packages', 'service-booking-pro' ); ?></h4>
                    <ul class="sbp-admin-service-list">
                        <?php foreach ( $services['packages'] as $pkg ) : ?>
                            <li>
                                <span><?php echo esc_html( $pkg['name'] ?? '' ); ?></span>
                                <strong><?php echo esc_html( SBP_Settings::format_price( $pkg['price'] ?? 0 ) ); ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php if ( ! empty( $services['extras'] ) ) : ?>
                    <h4><?php esc_html_e( 'Extra Services', 'service-booking-pro' ); ?></h4>
                    <ul class="sbp-admin-service-list">
                        <?php foreach ( $services['extras'] as $extra ) : ?>
                            <li>
                                <span><?php echo esc_html( $extra['name'] ?? '' ); ?></span>
                                <strong><?php echo esc_html( SBP_Settings::format_price( $extra['price'] ?? 0 ) ); ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <div class="sbp-admin-totals">
                    <div class="sbp-admin-totals__row">
                        <span><?php esc_html_e( 'Packages Total', 'service-booking-pro' ); ?></span>
                        <span><?php echo esc_html( SBP_Settings::format_price( $row->packages_total ) ); ?></span>
                    </div>
                    <div class="sbp-admin-totals__row">
                        <span><?php esc_html_e( 'Extras Total', 'service-booking-pro' ); ?></span>
                        <span><?php echo esc_html( SBP_Settings::format_price( $row->extras_total ) ); ?></span>
                    </div>
                    <?php if ( $row->discount_amount > 0 ) : ?>
                    <div class="sbp-admin-totals__row sbp-admin-totals__row--discount">
                        <span><?php esc_html_e( 'Discount', 'service-booking-pro' ); ?></span>
                        <span>-<?php echo esc_html( SBP_Settings::format_price( $row->discount_amount ) ); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="sbp-admin-totals__row sbp-admin-totals__row--total">
                        <strong><?php esc_html_e( 'Total', 'service-booking-pro' ); ?></strong>
                        <strong><?php echo esc_html( SBP_Settings::format_price( $row->total ) ); ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
