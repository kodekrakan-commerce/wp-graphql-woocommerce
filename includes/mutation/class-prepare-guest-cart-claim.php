<?php
/** One confined existing-guest claim preparation mutation. */
namespace WPGraphQL\WooCommerce\Mutation;
final class Prepare_Guest_Cart_Claim {
	public static function register_mutation(): void {
		register_graphql_mutation('prepareGuestCartClaim', [
			'inputFields'=>['accountRevision'=>['type'=>['non_null'=>'String']]],
			'outputFields'=>['claimToken'=>['type'=>'String'],'accountRevision'=>['type'=>'String'],'expiresAt'=>['type'=>'Int']],
			'mutateAndGetPayload'=>self::mutate_and_get_payload(),
		]);
	}
	public static function mutate_and_get_payload(): callable {
		return static function ($input,$context,$info): array {
			$handler=\WC()->session;
			if (!$handler instanceof \WPGraphQL\WooCommerce\Utils\QL_Session_Handler || get_class($handler) !== \WPGraphQL\WooCommerce\Utils\QL_Session_Handler::class) { throw new \WPGraphQL\WooCommerce\Utils\Cart_Session_Error(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error::UNAVAILABLE); }
			return $handler->prepare_login_claim($input,$context,$info);
		};
	}
}
