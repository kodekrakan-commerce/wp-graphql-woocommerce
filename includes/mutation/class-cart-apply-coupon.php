<?php
/**
 * Mutation - applyCoupon
 *
 * Registers mutation for applying a coupon.
 *
 * @package WPGraphQL\WooCommerce\Mutation
 * @since 0.1.0
 */

namespace WPGraphQL\WooCommerce\Mutation;

use GraphQL\Error\UserError;
use WPGraphQL\WooCommerce\Data\Mutation\Cart_Mutation;

/**
 * Class - Cart_Apply_Coupon
 */
class Cart_Apply_Coupon {
	/**
	 * Registers mutation
	 *
	 * @return void
	 */
	public static function register_mutation() {
		register_graphql_mutation(
			'applyCoupon',
			[
				'inputFields'         => self::get_input_fields(),
				'outputFields'        => self::get_output_fields(),
				'mutateAndGetPayload' => self::mutate_and_get_payload(),
			]
		);
	}

	/**
	 * Defines the mutation input field configuration
	 *
	 * @return array
	 */
	public static function get_input_fields() {
		return [
			'code' => [
				'type'        => [ 'non_null' => 'String' ],
				'description' => static function () {
					return __( 'Code of coupon being applied', 'graphql-for-ecommerce' );
				},
			],
		];
	}

	/**
	 * Defines the mutation output field configuration
	 *
	 * @return array
	 */
	public static function get_output_fields() {
		return [
			'applied' => [
				'type'    => 'AppliedCoupon',
				'resolve' => static function ( $payload ) {
					return $payload['code'];
				},
			],
			'cart'    => Cart_Mutation::get_cart_field( true ),
		];
	}

	/**
	 * Defines the mutation data modification closure.
	 *
	 * @return callable
	 */
	public static function mutate_and_get_payload() {
		$entry = static function ( $input ) use ( &$entry ) {
			$arguments = func_get_args(); $context = $arguments[1] ?? null; $info = $arguments[2] ?? null;
			$session = \WC()->session; $handler = $session instanceof \WPGraphQL\WooCommerce\Utils\QL_Session_Handler && $session->is_graphql_session() ? $session : null;
			$token = null; $scope_success = false;
			try {
				if ($handler) { $token = $handler->begin_cart_mutation($entry, $input, $context, $info); }
			Cart_Mutation::check_session_token();

			$reason = '';
			// If validate and successful applied to cart, return payload.
			if ( Cart_Mutation::validate_coupon( $input['code'], $reason ) && \WC()->cart->apply_coupon( $input['code'] ) ) {
				do_action( 'woographql_update_session', true );

				$result = [ 'code' => $input['code'] ]; if ($handler) { $handler->complete_cart_mutation($token, $result); } $scope_success = true; return $result;
			}

			// If any session error notices, capture them.
			$notices = \WC()->session->get( 'wc_notices' );
			if ( ! empty( $notices['error'] ) ) {
				$reason = implode( ' ', array_column( $notices['error'], 'notice' ) );
				\wc_clear_notices();
			}

			// Throw any capture errors.
			if ( ! empty( $reason ) ) {
				throw new UserError( $reason );
			}

			// Throw for unknown failure.
			throw new UserError( __( 'Failed to apply coupon. Check for an individual-use coupon on cart.', 'graphql-for-ecommerce' ) );
			} finally { if ($token !== null) { $handler->end_cart_mutation($token, $scope_success); } }
		};
		return $entry;
	}
}
