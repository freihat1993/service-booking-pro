<?php
/**
 * Frontend booking wizard template.
 *
 * @package ServiceBookingPro
 */

defined( 'ABSPATH' ) || exit;
?>
<div id="sbp-booking-app" class="sbp-wizard <?php echo esc_attr( $atts['class'] ?? '' ); ?>" role="region" aria-label="<?php esc_attr_e( 'Service Booking', 'service-booking-pro' ); ?>">
	<div class="sbp-progress" role="navigation" aria-label="<?php esc_attr_e( 'Booking steps', 'service-booking-pro' ); ?>">
		<div class="sbp-progress-step sbp-active" data-step="1">
			<span class="sbp-step-num">1</span>
			<span class="sbp-step-label"><?php esc_html_e( 'Select Services', 'service-booking-pro' ); ?></span>
		</div>
		<div class="sbp-progress-connector" aria-hidden="true"></div>
		<div class="sbp-progress-step" data-step="2">
			<span class="sbp-step-num">2</span>
			<span class="sbp-step-label"><?php esc_html_e( 'Your Request', 'service-booking-pro' ); ?></span>
		</div>
		<div class="sbp-progress-connector" aria-hidden="true"></div>
		<div class="sbp-progress-step" data-step="3">
			<span class="sbp-step-num">3</span>
			<span class="sbp-step-label"><?php esc_html_e( 'Your Details', 'service-booking-pro' ); ?></span>
		</div>
	</div>

	<div class="sbp-loader" hidden aria-live="polite">
		<span class="sbp-spinner"></span>
		<span><?php esc_html_e( 'Loading...', 'service-booking-pro' ); ?></span>
	</div>

	<div class="sbp-message sbp-error" role="alert" hidden></div>
	<div class="sbp-message sbp-success" role="status" hidden></div>

	<!-- Step 1 -->
	<div class="sbp-step sbp-step-1" data-step="1">
		<div class="sbp-tabs" role="tablist"></div>
		<div class="sbp-tab-panels"></div>
		<div class="sbp-actions">
			<button type="button" class="sbp-btn sbp-btn-primary sbp-continue-step1" disabled>
				<?php esc_html_e( 'Continue', 'service-booking-pro' ); ?>
			</button>
		</div>
	</div>

	<!-- Step 2 -->
	<div class="sbp-step sbp-step-2" data-step="2" hidden>
		<div class="sbp-summary"></div>
		<div class="sbp-pricing-summary"></div>
		<div class="sbp-action-buttons">
			<button type="button" class="sbp-btn sbp-btn-outline sbp-action-quote" data-action="quote">
				<?php esc_html_e( 'Get a Quote', 'service-booking-pro' ); ?>
			</button>
			<button type="button" class="sbp-btn sbp-btn-primary sbp-action-discount" data-action="discount">
				<?php esc_html_e( 'Get a Discount', 'service-booking-pro' ); ?>
			</button>
		</div>
		<div class="sbp-actions">
			<button type="button" class="sbp-btn sbp-btn-secondary sbp-back" data-to="1"><?php esc_html_e( 'Back', 'service-booking-pro' ); ?></button>
		</div>
	</div>

	<!-- Step 3 -->
	<div class="sbp-step sbp-step-3" data-step="3" hidden>
		<form id="sbp-booking-form" class="sbp-form" novalidate></form>
		<div id="sbp-recaptcha" class="sbp-recaptcha"></div>
		<div class="sbp-actions">
			<button type="button" class="sbp-btn sbp-btn-secondary sbp-back" data-to="2"><?php esc_html_e( 'Back', 'service-booking-pro' ); ?></button>
			<button type="submit" form="sbp-booking-form" class="sbp-btn sbp-btn-primary sbp-submit">
				<?php esc_html_e( 'Submit Booking', 'service-booking-pro' ); ?>
			</button>
		</div>
	</div>
</div>
