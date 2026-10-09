<?php
/**
 * Mutation - emptyCart
 *
 * Registers mutation for empty cart of all contents including coupons and fees.
 *
 * @package WPGraphQL\WooCommerce\Mutation
 * @since 0.1.0
 */

namespace WPGraphQL\WooCommerce\Mutation;

use GraphQL\Error\UserError;
use GraphQL\Type\Definition\ResolveInfo;
use WPGraphQL\AppContext;
use WPGraphQL\WooCommerce\Data\Mutation\Cart_Mutation;

/**
 * Class - Cart_Empty
 */
class Cart_Empty {
	/**
	 * Registers mutation
	 *
	 * @return void
	 */
	public static function register_mutation() {
		register_graphql_mutation(
			'emptyCart',
			[
				'inputFields'         => [
					'clearPersistentCart' => [ 'type' => 'Boolean' ],
				],
				'outputFields'        => self::get_output_fields(),
				'mutateAndGetPayload' => self::mutate_and_get_payload(),
			]
		);
	}

	/**
	 * Defines the mutation output field configuration
	 *
	 * @return array
	 */
	public static function get_output_fields() {
		return [
			'deletedCart' => Cart_Mutation::get_cart_field(),
			'cart'        => [
				'type'    => 'Cart',
				'resolve' => static function () {
					$cart=\WC()->cart;$session=\WC()->session;if($session instanceof \WPGraphQL\WooCommerce\Utils\QL_Session_Handler && $session->is_graphql_session()){$session->record_cart_payload_result($cart);}
					return $cart;
				},
			],
		];
	}

	/**
	 * Defines the mutation data modification closure.
	 *
	 * @return callable
	 */
	public static function mutate_and_get_payload() {
		$entry = static function ( $input, AppContext $context, ResolveInfo $info ) use ( &$entry ) {
			$session = \WC()->session; $handler = $session instanceof \WPGraphQL\WooCommerce\Utils\QL_Session_Handler && $session->is_graphql_session() ? $session : null;
			$token = null; $scope_success = false;
			try {
				if ($handler) { $token = $handler->begin_cart_mutation($entry, $input, $context, $info); }
			Cart_Mutation::check_session_token();

			// Get/Clone WC_Cart instance.
			$cloned_cart = clone \WC()->cart;

			if ( $cloned_cart->is_empty() ) {
				throw new UserError( __( 'Cart is empty', 'graphql-for-ecommerce' ) );
			}

			/**
			 * Action fired before cart was cleared/emptied.
			 *
			 * @param object      $cloned_cart Cloned cart.
			 * @param array       $input       Input info.
			 * @param \WPGraphQL\AppContext  $context     Context passed.
			 * @param \GraphQL\Type\Definition\ResolveInfo $info        Resolver info passed.
			 */
			do_action( 'graphql_woocommerce_before_empty_cart', $cloned_cart, $input, $context, $info );

			// Empty cart.
			$clear_persistent_cart = ! empty( $input['clearPersistentCart'] ) ? $input['clearPersistentCart'] : true;
			\WC()->cart->empty_cart( $clear_persistent_cart );

			/**
			 * Action fired after cart was cleared/emptied.
			 *
			 * @param object      $cloned_cart Cloned cart.
			 * @param array       $input       Input info.
			 * @param \WPGraphQL\AppContext  $context     Context passed.
			 * @param \GraphQL\Type\Definition\ResolveInfo $info        Resolver info passed.
			 */
			do_action( 'graphql_woocommerce_after_empty_cart', $cloned_cart, $input, $context, $info );

			do_action( 'woographql_update_session', true );

			$result = [ 'cart' => $cloned_cart ]; if ($handler) { $handler->complete_cart_mutation($token, $result); } $scope_success = true; return $result;
			} finally { if ($token !== null) { $handler->end_cart_mutation($token, $scope_success); } }
		};
		return $entry;
	}
}
