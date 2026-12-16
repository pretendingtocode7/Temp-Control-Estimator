<?php
/** GET /commission-recipients for signed-in Estimate Builder operators. */
declare( strict_types=1 );

namespace TempControl\Estimate\Endpoints;
use TempControl\Estimate\Commission_Credit;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

final class Commission_Recipients extends Endpoint_Base {
	public function register(): void {
		register_rest_route( TC_ESTIMATE_REST_NS, '/commission-recipients', array(
			'methods' => 'GET',
			'callback' => array( $this, 'handle' ),
			'permission_callback' => array( $this, 'permission_check' ),
		) );
	}

	public function handle( WP_REST_Request $request ) {
		$people = Commission_Credit::recipients( (string) get_option( 'tc_estimate_zoho_org_id', '' ) );
		return is_wp_error( $people ) ? $this->fail( $people ) : $this->ok( (object) $people );
	}
}
