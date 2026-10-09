<?php
/**
 * Mutation - updateShippingMethod
 *
 * Registers mutation for update the shipping method for the order.
 *
 * @package WPGraphQL\WooCommerce\Mutation
 * @since 0.3.2
 */

namespace WPGraphQL\WooCommerce\Mutation;

use GraphQL\Error\UserError;
use WPGraphQL\WooCommerce\Data\Mutation\Cart_Mutation;

/**
 * Class - Cart_Update_Shipping_Method
 */
class Cart_Update_Shipping_Method {
	/**
	 * Registers mutation
	 *
	 * @return void
	 */
	public static function register_mutation() {
		register_graphql_mutation(
			'updateShippingMethod',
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
			'shippingMethods' => [
				'type' => [ 'list_of' => 'String' ],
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
			'cart' => Cart_Mutation::get_cart_field( true ),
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

			if ( empty( $input['shippingMethods'] ) ) {
				throw new UserError( __( 'No shipping method provided', 'graphql-for-ecommerce' ) );
			}

			$chosen_shipping_methods = Cart_Mutation::prepare_shipping_methods( $input['shippingMethods'] );

			// Set updated shipping methods in session.
			\WC()->session->set( 'chosen_shipping_methods', $chosen_shipping_methods );

			// Recalculate totals.
			\WC()->cart->calculate_totals();

			do_action( 'woographql_update_session', true );

			$result = []; if ($handler) { $handler->complete_cart_mutation($token, $result); } $scope_success = true; return $result;
			} finally { if ($token !== null) { $handler->end_cart_mutation($token, $scope_success); } }
		};
		return $entry;
	}
}
