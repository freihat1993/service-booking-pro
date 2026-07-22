<?php
/**
 * Discount calculation engine.
 *
 * @package ServiceBookingPro
 */

declare(strict_types=1);

namespace SBP\Services;

defined( 'ABSPATH' ) || exit;

/**
 * Class Discount
 */
final class Discount {

	/**
	 * Calculate pricing summary from booking state.
	 *
	 * @param array<string, mixed> $state Booking state (packages, extras).
	 * @return array<string, float>
	 */
	public static function calculate( array $state ): array {
		$packages_total = 0.0;
		$extras_total   = 0.0;

		if ( ! empty( $state['packages'] ) && is_array( $state['packages'] ) ) {
			foreach ( $state['packages'] as $pkg ) {
				$packages_total += (float) ( $pkg['price'] ?? 0 );
			}
		}

		if ( ! empty( $state['extras'] ) && is_array( $state['extras'] ) ) {
			foreach ( $state['extras'] as $extra ) {
				$qty   = max( 1, (int) ( $extra['quantity'] ?? 1 ) );
				$price = (float) ( $extra['price'] ?? 0 );
				$extras_total += $price * $qty;
			}
		}

		$subtotal = $packages_total + $extras_total;

		$settings         = Settings::get();
		$extra_discount   = self::apply_discount(
			$extras_total,
			! empty( $settings['extra_discount_enabled'] ),
			$settings['extra_discount_type'] ?? 'percentage',
			(float) ( $settings['extra_discount_value'] ?? 0 )
		);

		$package_discount = self::apply_discount(
			$packages_total,
			! empty( $settings['package_discount_enabled'] ),
			$settings['package_discount_type'] ?? 'percentage',
			(float) ( $settings['package_discount_value'] ?? 0 )
		);

		$final = max( 0, $subtotal - $extra_discount - $package_discount );

		return array(
			'packages_total'   => round( $packages_total, 2 ),
			'extras_total'     => round( $extras_total, 2 ),
			'subtotal'         => round( $subtotal, 2 ),
			'extra_discount'   => round( $extra_discount, 2 ),
			'package_discount' => round( $package_discount, 2 ),
			'final_total'      => round( $final, 2 ),
		);
	}

	/**
	 * Apply discount to amount.
	 *
	 * @param float  $amount  Base amount.
	 * @param bool   $enabled Discount enabled.
	 * @param string $type    percentage|fixed.
	 * @param float  $value   Discount value.
	 */
	private static function apply_discount( float $amount, bool $enabled, string $type, float $value ): float {
		if ( ! $enabled || $amount <= 0 || $value <= 0 ) {
			return 0.0;
		}

		if ( 'fixed' === $type ) {
			return min( $amount, $value );
		}

		return min( $amount, $amount * ( $value / 100 ) );
	}
}
