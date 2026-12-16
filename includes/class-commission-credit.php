<?php
/** Read-only CRM user roster and the staff-only Books estimate credit. */
declare( strict_types=1 );

namespace TempControl\Estimate;
use WP_Error;

defined( 'ABSPATH' ) || exit;

final class Commission_Credit {
	private const BOOKS_ORG = '716062087';
	private const EXCLUDED_USER_IDS = array(
		'4535824000000272001', // Shai Lalush.
		'4535824000090500001', // Jessica Levin.
	);
	private const ESTIMATE_FIELD = '2273343000045154001';

	public static function valid_id( mixed $id ): bool {
		return is_string( $id )
			&& preg_match( '/^[0-9]{15,20}$/D', $id )
			&& ! in_array( $id, self::EXCLUDED_USER_IDS, true );
	}

	public static function invalid_selection(): WP_Error {
		return new WP_Error( 'tc_estimate_invalid_credit', __( 'Choose an active eligible CRM user, or leave Credited To unassigned.', 'tc-estimate' ), array( 'status' => 400 ) );
	}

	private static function unavailable(): WP_Error {
		return new WP_Error( 'tc_estimate_credit_roster_unavailable', __( 'Staff names could not be verified. Check the CRM connection and its permission to read users.', 'tc-estimate' ), array( 'status' => 424 ) );
	}

	private static function name( array $user ): string {
		return 'active' === ( $user['status'] ?? '' ) && self::valid_id( $user['id'] ?? null )
			? trim( (string) preg_replace( '/\s+/u', ' ', sanitize_text_field( (string) ( $user['full_name'] ?? '' ) ) ) )
			: '';
	}

	public static function recipients( string $org ): array|WP_Error {
		if ( self::BOOKS_ORG !== $org ) { return self::unavailable(); }
		$people = array();
		for ( $page = 1; ; $page++ ) {
			$response = Zoho_API::instance()->get( Zoho_API::SERVICE_CRM, '/users', array(
				'type' => 'ActiveUsers', 'fields' => 'id,full_name,status', 'per_page' => 200, 'page' => $page,
			) );
			if ( is_wp_error( $response ) || ! is_array( $response['users'] ?? null )
				|| ! is_bool( $response['info']['more_records'] ?? null ) || (int) ( $response['info']['page'] ?? 0 ) !== $page ) {
				return self::unavailable();
			}
			foreach ( $response['users'] as $user ) {
				$name = is_array( $user ) ? self::name( $user ) : '';
				if ( '' !== $name ) { $people[ $user['id'] ] = $name; }
			}
			if ( ! $response['info']['more_records'] ) { break; }
			if ( empty( $response['users'] ) ) { return self::unavailable(); }
		}
		asort( $people, SORT_NATURAL | SORT_FLAG_CASE );
		return $people;
	}

	/** Revalidate membership at generation, even if the operator opened Pricing earlier. */
	public static function books_field( string $org, mixed $id ): array|WP_Error {
		if ( self::BOOKS_ORG !== $org || ! self::valid_id( $id ) ) { return self::invalid_selection(); }
		$response = Zoho_API::instance()->get( Zoho_API::SERVICE_CRM, '/users/' . $id, array( 'fields' => 'id,full_name,status' ) );
		if ( is_wp_error( $response ) || ! is_array( $response['users'] ?? null ) ) { return self::unavailable(); }
		$user = $response['users'][0] ?? null;
		$name = is_array( $user ) ? self::name( $user ) : '';
		if ( '' === $name || $id !== $user['id'] ) { return self::invalid_selection(); }
		return array( 'customfield_id' => self::ESTIMATE_FIELD, 'value' => sprintf( '%s (%s)', $name, $id ) );
	}

	public static function matches( array $estimate, array $expected ): bool {
		foreach ( (array) ( $estimate['custom_fields'] ?? array() ) as $field ) {
			if ( is_array( $field ) && (string) ( $field['customfield_id'] ?? $field['field_id'] ?? '' ) === $expected['customfield_id'] ) {
				return ( $field['value'] ?? null ) === $expected['value'];
			}
		}
		return false;
	}
}
