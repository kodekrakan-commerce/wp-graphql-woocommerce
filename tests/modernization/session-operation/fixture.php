<?php
use GraphQL\Type\Definition\Type;
use GraphQL\Utils\BuildSchema;
use GraphQL\GraphQL;
use WPGraphQL\Utils\InstrumentSchema;
use WPGraphQL\WooCommerce\Utils\Cart_Session_Operation;
use WPGraphQL\WooCommerce\Utils\Cart_Session_Error;

// Load the genuine default factory for the actual coordinator's shape comparison.
// Its closure is never invoked by this component fixture.
require_once $plugin_root . '/includes/mutation/class-checkout.php';

/** Recording lifecycle substitute; actual WC handler is exercised in its separate cohort. */
final class OperationRecordingHandler {
	public $detached = false;
	public $calls = [];
	public $mode = true;
	public $failure;
	public $rejected = false;
	public function is_graphql_session() { return $this->mode; }
	public function assert_session_ready() { $this->calls[] = 'assert'; if ( $this->failure ) { throw new Cart_Session_Error( $this->failure ); } }
	/** Recording lifecycle boundary only; actual factory comparison must still run. */
	public function assert_checkout_origin_boundary() { $this->calls[] = 'checkout-boundary'; }
	public function reject_cart_operation() { $this->calls[] = 'reject'; if ( 'WL_CART_SESSION_UNAVAILABLE' === $this->failure ) { throw new Cart_Session_Error( $this->failure ); } $this->rejected = true; }
	public function defer_pending_checkout_preparation($operation,$selected,$checkout_only): bool { return false; } // No durable pending row in this recording boundary.
	public function prepare_session_token() { $this->calls[] = 'session'; }
	public function prepare_customer_session_token() { $this->calls[] = 'customer'; }
	public function complete_session_preparation() { $this->calls[] = 'complete'; }
	public function detach_for_auth() { $this->calls[] = 'detach'; $this->detached = true; }
	public function is_auth_detached() { return $this->detached; }
}

/** Actual WPGraphQL callback/payload hooks without its type registry constructor.
 * The synthetic lowercase checkout callback is deliberately unqualified: inputs
 * can pass identity preflight, but the actual factory-shape guard must reject it.
 * Genuine guest/authenticated lower checkout is covered by the 36 actual-factory
 * origin contracts, including actual native TypeRegistry registration.
 */
final class OperationMutation extends \WPGraphQL\Type\WPMutationType {
	public function __construct( $name, $callback ) { $this->mutation_name = in_array( $name, [ 'login', 'logout' ], true ) ? ucfirst( $name ) : $name; $this->config = [ 'mutateAndGetPayload' => $callback ]; }
	public function resolver() { return $this->get_resolver(); }
}

function operation_fixture( array $options = [] ) {
	$GLOBALS['op_hooks'] = []; $GLOBALS['op_user'] = $options['user'] ?? 0;
	$GLOBALS['op_guest_checkout'] = $options['guest_checkout'] ?? true;
	$GLOBALS['op_effects'] = []; $GLOBALS['op_infos'] = [];
	$handler = new OperationRecordingHandler(); $handler->mode = $options['mode'] ?? true; $handler->failure = $options['failure'] ?? null;
	$guard = new Cart_Session_Operation( $handler );
	$sdl = <<<'SDL'
enum Provider { PASSWORD SITETOKEN }
input Credentials { accepted: Boolean }
input LoginInput { provider: Provider!, credentials: Credentials, clientMutationId: String }
input AccountInput { username: String }
input CheckoutInput { account: AccountInput, clientMutationId: String }
input EmptyInput { clientMutationId: String }
interface Person { id: ID }
type User implements Person { id: ID, databaseId: Int, name: String, username: String, wooSessionToken: String, email: String, customer: Customer, orders: String }
type Customer { id: ID, databaseId: Int, username: String, firstName: String, lastName: String, sessionToken: String, orders: String, billing: String }
type LoginPayload { authToken: String, authTokenExpiration: String, refreshToken: String, refreshTokenExpiration: String, user: User, customer: Customer, sessionToken: String, clientMutationId: String, dangerous: String }
type LogoutPayload { success: Boolean, clientMutationId: String, customer: Customer }
type CartPayload { customer: Customer, success: Boolean }
type Query { cart: CartPayload, customer: Customer, user: User }
type Mutation { login(input: LoginInput!): LoginPayload, logout(input: EmptyInput!): LogoutPayload, addToCart(input: EmptyInput!): CartPayload, checkout(input: CheckoutInput!): CartPayload, registerCustomer(input: EmptyInput!): LoginPayload, registerUser(input: EmptyInput!): LoginPayload, createAccount(input: EmptyInput!): LoginPayload, forgetSession(input: EmptyInput!): CartPayload }
SDL;
	if ( $options['provider_schema'] ?? false ) {
		$sdl = str_replace('enum Provider { PASSWORD SITETOKEN }', 'enum LoginProviderEnum { PASSWORD SITETOKEN FACEBOOK GOOGLE GITHUB LINKEDIN OAUTH2_GENERIC INSTAGRAM }', $sdl);
		$sdl = str_replace('input LoginInput { provider: Provider!, credentials: Credentials, clientMutationId: String }', 'input OAuthProviderResponseInput { code: String!, accountRevision: String, state: String } input LoginInput { oauthResponse: OAuthProviderResponseInput, provider: LoginProviderEnum!, credentials: Credentials, clientMutationId: String }', $sdl);
	}
	$schema = BuildSchema::build($sdl);
		$enum = $schema->getType( ($options['provider_schema'] ?? false) ? 'LoginProviderEnum' : 'Provider' );
	foreach ($enum->getValues() as $value) { $value->value = strtolower(str_replace('_', '-', $value->name)); }
	foreach ( $schema->getMutationType()->getFields() as $name => $field ) {
		$callback = static function ( $input ) use ( $name, $options ) {
			$GLOBALS['op_effects'][] = $name;
			if ( 'login' === $name ) {
				if ( ! ( $input['credentials']['accepted'] ?? true ) ) { throw new \GraphQL\Error\UserError( 'Synthetic credentials rejected.' ); }
				$GLOBALS['op_user'] = 23;
				return [ 'id' => $options['payload_id'] ?? 23, 'user' => (object) [ 'ID' => $options['user_id'] ?? 23 ], 'authToken' => 'synthetic-result' ];
			}
			if ( 'logout' === $name ) { $GLOBALS['op_user'] = $options['logout_user'] ?? 0; return [ 'success' => true ]; }
			return [ 'success' => true ];
		};
		if ( 'login' === $name && ($options['genuine_provider_entry'] ?? false) ) { $callback = \WPGraphQL\Login\Mutation\Login::mutate_and_get_payload(); }
		if ('login'===$name && ($options['genuine_provider_entry'] ?? false)) {
			$mutation=(new \ReflectionClass(\WPGraphQL\Type\WPMutationType::class))->newInstanceWithoutConstructor();
			(new \ReflectionProperty($mutation,'mutation_name'))->setValue($mutation,'Login');
			(new \ReflectionProperty($mutation,'config'))->setValue($mutation,['mutateAndGetPayload'=>$callback]);
			$field->resolveFn=(new \ReflectionMethod($mutation,'get_resolver'))->invoke($mutation);
		} else { $mutation = new OperationMutation($name, $callback); $field->resolveFn = $mutation->resolver(); }
	}
	foreach ( $schema->getQueryType()->getFields() as $name => $field ) {
		$field->resolveFn = static function () use ( $name ) { $GLOBALS['op_effects'][] = $name; return []; };
	}
	foreach ( [ 'LoginPayload', 'LogoutPayload', 'User', 'Customer', 'CartPayload' ] as $type_name ) {
		foreach ( $schema->getType( $type_name )->getFields() as $name => $field ) {
			$field->resolveFn = static function ( $source ) use ( $name, $type_name, $options ) {
				$GLOBALS['op_effects'][] = $type_name . '.' . $name;
				if ( isset( $options['drift_at'] ) && $options['drift_at'] === $type_name . '.' . $name ) { $GLOBALS['op_user'] = 77; }
				if ( in_array( $name, [ 'sessionToken', 'wooSessionToken' ], true ) ) { return apply_filters( 'graphql_customer_session_token', 'synthetic-token' ); }
				if ( in_array( $name, [ 'user', 'customer' ], true ) ) { return (object) [ 'ID' => 23 ]; }
				if ( 'databaseId' === $name ) { return 23; }
				if ( 'success' === $name ) { return true; }
				return 'synthetic-value';
			};
		}
	}
	add_filter( 'graphql_customer_session_token', static function ( $value ) { $GLOBALS['op_effects'][] = 'token-filter'; return $value; } );
	add_action( 'graphql_before_resolve_field', static function ( $source, $args, $context, $info ) { $GLOBALS['op_infos'][] = $info; }, 10, 4 );
	foreach ( $schema->getTypeMap() as $type ) { if ( $type instanceof \GraphQL\Type\Definition\ObjectType && 0 !== strpos( $type->name, '__' ) ) { InstrumentSchema::instrument_resolvers( $type, $type->name ); } }
	return [ $schema, $handler, $guard ];
}

function operation_execute( $query, array $options = [], array $variables = [], $operation_name = null ) {
	[ $schema, $handler, $guard ] = operation_fixture( $options );
	$result = GraphQL::executeQuery( $schema, \GraphQL\Language\Parser::parse( $query ), null, new \WPGraphQL\AppContext(), $variables, $operation_name )->toArray();
	return [ $result, $handler, $guard, $schema ];
}
