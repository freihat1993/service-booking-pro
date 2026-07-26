<?php
/**
 * Email notifications — client confirmation and admin alert.
 *
 * @package ServiceBookingPro
 */
declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) { exit; }

class SBP_Email {

    /**
     * Send the client confirmation email.
     *
     * @param int                  $submission_id
     * @param array<string,string> $form_data  Sanitised form field values.
     * @param array<int,array{label:string,price:float}> $services_summary
     * @param array<string,float>  $totals
     */
    public static function send_client(
        int $submission_id,
        array $form_data,
        array $services_summary,
        array $totals
    ): void {
        $template     = SBP_Settings::get_email_template( 'client' );
        $client_email = sanitize_email( $form_data['field_email'] ?? $form_data['email'] ?? '' );

        if ( ! is_email( $client_email ) ) {
            if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log( sprintf(
                    '[SBP_Email] send_client skipped for submission #%d — no valid email in form_data. Keys: %s',
                    $submission_id,
                    implode( ', ', array_keys( $form_data ) )
                ) );
            }
            return;
        }

        $client_name = $form_data['field_name'] ?? $form_data['name'] ?? '';
        $tags        = self::build_tag_map( $client_name, $client_email, $services_summary, $totals, $form_data );

        // Use raw template body — it was sanitised with wp_kses_post() on save by the admin.
        // Re-running wp_kses_post() here would strip valid email HTML (<table>, inline styles).
        $subject = self::replace( sanitize_text_field( $template['subject'] ), $tags );
        $body    = self::replace( $template['body'], $tags );

        self::dispatch( $client_email, $subject, $body, $submission_id );
    }

    /**
     * Send the admin notification email.
     *
     * @param int                  $submission_id
     * @param array<string,string> $form_data
     * @param array<int,array{label:string,price:float}> $services_summary
     * @param array<string,float>  $totals
     */
    public static function send_admin(
        int $submission_id,
        array $form_data,
        array $services_summary,
        array $totals
    ): void {
        $template    = SBP_Settings::get_email_template( 'admin' );
        $admin_email = sanitize_email(
            (string) SBP_Settings::get( 'admin_email', get_option( 'admin_email', '' ) )
        );

        if ( ! is_email( $admin_email ) ) {
            if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log( sprintf(
                    '[SBP_Email] send_admin skipped for submission #%d — invalid admin email: "%s"',
                    $submission_id,
                    $admin_email
                ) );
            }
            return;
        }

        $client_name  = $form_data['field_name']  ?? $form_data['name']  ?? '';
        $client_email = $form_data['field_email']  ?? $form_data['email'] ?? '';
        $tags         = self::build_tag_map( $client_name, $client_email, $services_summary, $totals, $form_data );

        $subject = self::replace( sanitize_text_field( $template['subject'] ), $tags );
        $body    = self::replace( $template['body'], $tags );

        self::dispatch( $admin_email, $subject, $body, $submission_id );
    }

    // ── Private helpers ──────────────────────────────────────────────

    /**
     * Send an HTML email via wp_mail() with full error logging.
     *
     * @param string $to            Recipient address.
     * @param string $subject       Email subject line.
     * @param string $body          Email body (may contain HTML).
     * @param int    $submission_id For logging context.
     */
    private static function dispatch(
        string $to,
        string $subject,
        string $body,
        int $submission_id = 0
    ): void {
        // Register a one-time failure handler BEFORE calling wp_mail() so we
        // capture the precise PHPMailer error message, not just a boolean false.
        $last_error = '';
        $fail_hook  = static function ( WP_Error $error ) use ( &$last_error ): void {
            $last_error = $error->get_error_message();
        };
        add_action( 'wp_mail_failed', $fail_hook );

        $from_addr = sanitize_email(
            (string) apply_filters( 'sbp_email_from_address', get_option( 'admin_email', '' ) )
        );
        $from_name = sanitize_text_field(
            (string) apply_filters( 'sbp_email_from_name', get_bloginfo( 'name' ) )
        );

        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $from_name . ' <' . $from_addr . '>',
        ];

        $sent = wp_mail(
            $to,
            $subject,
            self::wrap_html( $body, $subject ),
            $headers
        );

        remove_action( 'wp_mail_failed', $fail_hook );

        if ( ! $sent && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log( sprintf(
                '[SBP_Email] wp_mail() failed — submission #%d, to: %s, subject: "%s", error: %s',
                $submission_id,
                $to,
                $subject,
                $last_error ?: '(no PHPMailer error captured)'
            ) );
        }
    }

    /**
     * Build the merge-tag substitution map for a submission.
     *
     * @param string                                     $name
     * @param string                                     $email
     * @param array<int,array{label:string,price:float}> $services
     * @param array<string,float>                        $totals
     * @param array<string,string>                       $form
     * @return array<string,string>
     */
    private static function build_tag_map(
        string $name,
        string $email,
        array  $services,
        array  $totals,
        array  $form
    ): array {
        return [
            '{client_name}'    => esc_html( $name  ),
            '{client_email}'   => esc_html( $email ),
            '{total}'          => esc_html( SBP_Settings::format_price( $totals['total']          ?? 0 ) ),
            '{subtotal}'       => esc_html( SBP_Settings::format_price( $totals['subtotal']       ?? 0 ) ),
            '{packages_total}' => esc_html( SBP_Settings::format_price( $totals['packages_total'] ?? 0 ) ),
            '{extras_total}'   => esc_html( SBP_Settings::format_price( $totals['extras_total']   ?? 0 ) ),
            '{discount}'       => esc_html( SBP_Settings::format_price( $totals['discount']       ?? 0 ) ),
            '{services}'       => self::services_table( $services ),
            '{form_data}'      => self::form_table( $form ),
            '{date}'           => esc_html( (string) wp_date( get_option( 'date_format', 'F j, Y' ) ) ),
            '{time}'           => esc_html( (string) wp_date( get_option( 'time_format', 'g:i a' ) ) ),
            '{site_name}'      => esc_html( get_bloginfo( 'name' ) ),
            '{site_url}'       => esc_url( home_url() ),
        ];
    }

    /**
     * Replace all merge tags in a string.
     *
     * @param string               $text
     * @param array<string,string> $tags
     */
    private static function replace( string $text, array $tags ): string {
        // strtr() — unlike str_replace() — never re-scans replaced text, so a
        // visitor whose name contains "{form_data}" can't expand further tags.
        return strtr( $text, $tags );
    }

    /**
     * Build an HTML table of selected services.
     *
     * @param array<int,array{label:string,price:float}> $services
     */
    private static function services_table( array $services ): string {
        if ( empty( $services ) ) {
            return '<p style="color:#555">' . esc_html__( 'No services selected.', 'service-booking-pro' ) . '</p>';
        }

        $rows = '';
        foreach ( $services as $item ) {
            $rows .= '<tr>'
                . '<td style="padding:10px 12px;border-bottom:1px solid #eee;color:#333">'
                . esc_html( (string) ( $item['label'] ?? '' ) )
                . '</td>'
                . '<td style="padding:10px 12px;border-bottom:1px solid #eee;text-align:right;font-weight:600;color:#2563eb">'
                . esc_html( SBP_Settings::format_price( $item['price'] ?? 0 ) )
                . '</td>'
                . '</tr>';
        }

        return '<table cellpadding="0" cellspacing="0" width="100%" '
            . 'style="border-collapse:collapse;border:1px solid #eee;border-radius:6px;overflow:hidden">'
            . '<thead><tr>'
            . '<th style="padding:10px 12px;background:#f8fafc;text-align:left;font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:#64748b">'
            . esc_html__( 'Service', 'service-booking-pro' )
            . '</th>'
            . '<th style="padding:10px 12px;background:#f8fafc;text-align:right;font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:#64748b">'
            . esc_html__( 'Price', 'service-booking-pro' )
            . '</th>'
            . '</tr></thead>'
            . '<tbody>' . $rows . '</tbody>'
            . '</table>';
    }

    /**
     * Build an HTML table of submitted form field values.
     *
     * @param array<string,string> $form
     */
    private static function form_table( array $form ): string {
        if ( empty( $form ) ) { return ''; }

        $rows = '';
        foreach ( $form as $key => $val ) {
            $label = ucwords( str_replace( [ 'field_', '_' ], [ '', ' ' ], (string) $key ) );
            $rows .= '<tr>'
                . '<td style="padding:9px 12px;font-weight:600;background:#f8fafc;width:38%;color:#374151;border-bottom:1px solid #eee">'
                . esc_html( $label )
                . '</td>'
                . '<td style="padding:9px 12px;color:#555;border-bottom:1px solid #eee">'
                . nl2br( esc_html( (string) $val ) )
                . '</td>'
                . '</tr>';
        }

        return '<table cellpadding="0" cellspacing="0" width="100%" '
            . 'style="border-collapse:collapse;border:1px solid #eee"><tbody>'
            . $rows
            . '</tbody></table>';
    }

    /**
     * Wrap email body in a minimal, responsive HTML shell.
     *
     * @param string $body    Email body HTML (already tag-replaced).
     * @param string $subject Used as the <title>.
     */
    private static function wrap_html( string $body, string $subject ): string {
        $site_name = esc_html( get_bloginfo( 'name' ) );
        $site_url  = esc_url( home_url() );
        $year      = gmdate( 'Y' );

        return '<!DOCTYPE html>'
            . '<html lang="en"><head>'
            . '<meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>' . esc_html( $subject ) . '</title>'
            . '</head>'
            . '<body style="margin:0;padding:0;background:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Arial,sans-serif;-webkit-font-smoothing:antialiased">'
            . '<table cellpadding="0" cellspacing="0" width="100%" style="background:#f1f5f9;padding:30px 0">'
            . '<tr><td align="center">'
            . '<table cellpadding="0" cellspacing="0" width="600" style="max-width:600px;background:#ffffff;border-radius:10px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.08)">'
            // Header
            . '<tr><td style="background:#2563eb;padding:22px 32px">'
            . '<a href="' . $site_url . '" style="color:#ffffff;font-size:20px;font-weight:700;text-decoration:none;letter-spacing:-.01em">'
            . $site_name
            . '</a>'
            . '</td></tr>'
            // Body
            . '<tr><td style="padding:32px;color:#374151;font-size:15px;line-height:1.7">'
            . $body
            . '</td></tr>'
            // Footer
            . '<tr><td style="padding:18px 32px;background:#f8fafc;text-align:center;font-size:12px;color:#94a3b8;border-top:1px solid #e2e8f0">'
            . '&copy; ' . $year . ' ' . $site_name . ' &mdash; '
            . '<a href="' . $site_url . '" style="color:#2563eb;text-decoration:none">Visit our website</a>'
            . '</td></tr>'
            . '</table>'
            . '</td></tr></table>'
            . '</body></html>';
    }
}
