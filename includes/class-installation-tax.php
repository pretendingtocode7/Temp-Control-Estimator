<?php
/** Estimate-level use of Temp Control's verified Books "Tax Exempt" 0% rate. */
declare( strict_types=1 );
namespace TempControl\Estimate;

defined( 'ABSPATH' ) || exit;

final class Installation_Tax {
	// Books tax IDs are scoped to the organization that owns them.
	public static function rate_id( string $org ): string {
		return '716062087' === $org ? '2273343000000816005' : '';
	}

	/** Confirm the recorded rate on every line as well as the resulting tax. */
	public static function matches( array $estimate, string $org ): bool {
		$id = self::rate_id( $org );
		if ( '' === $id || empty( $estimate['line_items'] ) || ! is_array( $estimate['line_items'] )
			|| ! self::is_zero( $estimate['tax_total'] ?? null ) ) {
			return false;
		}
		foreach ( $estimate['line_items'] as $line ) {
			if ( ! is_array( $line ) || $id !== (string) ( $line['tax_id'] ?? '' )
				|| ! self::is_zero( $line['tax_percentage'] ?? 0 ) || ! self::is_zero( $line['tax_amount'] ?? 0 ) ) {
				return false;
			}
		}
		foreach ( (array) ( $estimate['taxes'] ?? array() ) as $tax ) {
			if ( ! is_array( $tax ) || ! self::is_zero( $tax['tax_amount'] ?? $tax['amount'] ?? null ) ) {
				return false;
			}
		}
		return true;
	}

	private static function is_zero( mixed $value ): bool {
		return is_numeric( $value ) && 0.0 === (float) $value;
	}
}
