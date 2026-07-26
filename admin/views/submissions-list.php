<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<div class="sbp-admin-wrap wrap">
    <h1 class="sbp-admin-page-title">
        <i class="fas fa-inbox" aria-hidden="true"></i>
        <?php esc_html_e( 'Submissions', 'service-booking-pro' ); ?>
        <span class="sbp-admin-count"><?php echo esc_html( SBP_DB::count_submissions() ); ?></span>
    </h1>

    <?php if ( empty( $submissions ) ) : ?>
        <div class="sbp-admin-empty">
            <i class="fas fa-folder-open sbp-admin-empty__icon"></i>
            <p><?php esc_html_e( 'No submissions yet.', 'service-booking-pro' ); ?></p>
        </div>
    <?php else : ?>
        <div class="sbp-admin-card">
            <table class="sbp-admin-table widefat">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Date', 'service-booking-pro' ); ?></th>
                        <th><?php esc_html_e( 'Client Name', 'service-booking-pro' ); ?></th>
                        <th><?php esc_html_e( 'Email', 'service-booking-pro' ); ?></th>
                        <th><?php esc_html_e( 'Type', 'service-booking-pro' ); ?></th>
                        <th><?php esc_html_e( 'Total', 'service-booking-pro' ); ?></th>
                        <th><?php esc_html_e( 'Actions', 'service-booking-pro' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $submissions as $sub ) : ?>
                        <tr class="sbp-submission-row" data-id="<?php echo esc_attr( $sub->id ); ?>">
                            <td><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $sub->created_at ) ) ); ?></td>
                            <td><?php echo esc_html( $sub->client_name ); ?></td>
                            <td><a href="mailto:<?php echo esc_attr( $sub->client_email ); ?>"><?php echo esc_html( $sub->client_email ); ?></a></td>
                            <td>
                                <span class="sbp-badge sbp-badge--<?php echo esc_attr( $sub->submission_type ); ?>">
                                    <?php echo esc_html( ucfirst( $sub->submission_type ) ); ?>
                                </span>
                            </td>
                            <td><strong><?php echo esc_html( SBP_Settings::format_price( $sub->total ) ); ?></strong></td>
                            <td class="sbp-actions">
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=service-booking-pro&action=view&id=' . $sub->id ) ); ?>" class="sbp-btn-sm sbp-btn-sm--primary">
                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                    <?php esc_html_e( 'View', 'service-booking-pro' ); ?>
                                </a>
                                <button class="sbp-btn-sm sbp-btn-sm--danger sbp-delete-submission" data-id="<?php echo esc_attr( $sub->id ); ?>">
                                    <i class="fas fa-trash" aria-hidden="true"></i>
                                    <?php esc_html_e( 'Delete', 'service-booking-pro' ); ?>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
