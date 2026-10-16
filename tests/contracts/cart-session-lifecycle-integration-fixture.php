<?php
/**
 * Actual handler/operation/lifecycle/HTTP + native WP_Hook + graphql-php Executor,
 * InstrumentSchema/WPMutationType. WC cart/customer, SQL/cache/auth and Router
 * are explicitly controlled. Shipping preflight is a fixed-pinned recorder;
 * native count/cache work is covered separately. This file and adapter are pinned.
 * No site bootstrap, native SQL, durable orders, payment or installed-state proof.
 * Controlled read-only Query response cases test real prepared tokens and terminal
 * cleanup; they do not admit native cart/customer mutations or substitute for them.
 * Bootstrap cases invoke the actual WooGraphQL construction callback through
 * init_graphql_request, with a controlled wc_load_cart factory and WC objects.
 */
namespace WPGraphQL\WooCommerce\Data\Mutation {
	final class Checkout_Mutation { public static function is_registration_required() { return false; } }
}
namespace WPGraphQL\WooCommerce\Utils {
 /** Bootstrap ordering recorder only; grants no loader, pricing or provider authority. */
 final class Cart_Session_Method_Count {
  public const HOOKS=[];public const SOURCES=[];public const READ_CALLBACK_HOOKS=[];public const EMPTY_READ_HOOKS=[];
  private QL_Session_Handler $handler;private bool $ran=false;
  public function __construct($lifecycle,QL_Session_Handler $handler){$this->handler=$handler;}
  public function install(): void {}public function active(): bool {return false;}public static function write_hooks(): array {return [];}
  public function owns_callback($hook,$callback,$priority,$arity): bool {return false;}public function dispatch($hook): void {}
  public function run(): void {
   if($this->ran||$this->handler->has_owned_scope()||(\WC()->session??null)!==$this->handler||(\WC()->cart??null)!==null||(\WC()->customer??null)!==null){throw new \RuntimeException('Controlled configuration ordering failed.');}
   $this->ran=true;\HandlerContractBoundary::event('controlled.shipping-preflight');
  }
  public function assert_configuration(): never {throw new \RuntimeException('Recording preflight grants no loader authority.');}
 }
}
namespace {
	error_reporting( E_ALL ); ini_set( 'display_errors', '0' ); ini_set( 'log_errors', '0' );
	function integration_translate( $text ) { $GLOBALS['integration_translations']++; if ( $GLOBALS['integration_forbid_translation'] ) { throw new \RuntimeException( 'Synthetic translation boundary forbidden.' ); } return $text; }
	function __( $text, $domain = null ) { return integration_translate( $text ); }
	function esc_html( $value ) { return $value; }
	function integration_event( $event ) { HandlerContractBoundary::event( $event ); }
	/** Controlled cookie-intent caller; actual native dispatcher/handler perform the work. */
	function integration_cookie_intent($handler): void {
		$registry = $GLOBALS['wp_filter']['graphql_response_headers_to_send']; $before = $registry->callbacks;
		$issued = new ReflectionProperty( $handler, '_issuing_new_token' );
		$expiration = new ReflectionProperty( $handler, '_session_expiration' );
		$timestamp = new ReflectionProperty( $handler, '_session_issued' );
		$claims_before = [ $timestamp->getValue( $handler ), $expiration->getValue( $handler ) ];
		$unissued = false === (bool) $issued->getValue( $handler );
		$no_header_before = ! isset( apply_filters( 'graphql_response_headers_to_send', [] )['woocommerce-session'] );
		WC()->cart->session->maybe_set_cart_cookies();
		$headers = apply_filters( 'graphql_response_headers_to_send', [] );
		$GLOBALS['integration_cookie_registry_stable'] = $registry === $GLOBALS['wp_filter']['graphql_response_headers_to_send'] && $before === $registry->callbacks;
		$GLOBALS['integration_cookie_issuance_preserved'] = $unissued && true === (bool) $issued->getValue( $handler ) && $claims_before === [ $timestamp->getValue( $handler ), $expiration->getValue( $handler ) ];
		$GLOBALS['integration_cookie_token_policy'] = $no_header_before && is_string( $headers['woocommerce-session'] ?? null ) && $headers['woocommerce-session'] === $handler->build_token();
	}
	function integration_trusted_input( $input, $context, $info, $name ) {
		$case=$GLOBALS['integration_current_case'];$db=$GLOBALS['integration_db'];
		if ( 'checkout' === $name ) { $input['account'] = [ 'username' => 'synthetic' ]; integration_event( 'trusted.checkout.input' ); }
		if ( 'Login' === $name ) {
			$input['provider'] = 'sitetoken'; integration_event( 'trusted.login.input' );
			if ( 'detached-unavailable-dominates' === $case ) { $db->report_failed = true; $GLOBALS['integration_forbid_translation'] = true; $GLOBALS['integration_translations'] = 0; }
		}
		return $input;
	}
	/** Controlled factory only; native gateway registration is tested separately. */
	final class WC_Payment_Gateways {
		private static $instance;
		public static function instance() { return self::$instance ??= new self(); }
	}
	final class WC_Customer {
		public function __construct() { add_action( 'shutdown', [ $this, 'save' ], 10, 0 ); }
		public function get_id() { return HandlerContractBoundary::$user; }
		public function save() {
			integration_event( 'customer.save' );
			// Native guest customer session datastore delegates its save to set().
			WC()->session->set( 'customer', [ 'synthetic' => true ] );
			if ( $GLOBALS['integration_marker_case'] ?? false ) {
				$GLOBALS['integration_customer_save_inert'] = 'unchanged' === WC()->session->get( 'customer', 'unchanged' );
			}
		}
	}
	final class WC_Cart {
		public $session;
		// Only the placeholder snapshot consumed by the actual hydration constructor.
		public $cart_contents=[], $removed_cart_contents=[], $applied_coupons=[], $coupon_applied_count=[], $cart_session_data=[], $shipping_methods=[], $has_calculated_shipping=false, $totals=[], $cart_context='shortcode', $default_totals=[];
		public function __construct() { $this->session = new WC_Cart_Session( $this ); add_action( 'woocommerce_add_to_cart', [ $this, 'calculate_totals' ], 20, 0 ); }
		public function calculate_totals() { integration_event( 'cart.calculate' ); }
	}
	final class WC_Cart_Session {
		protected $cart;
		public function __construct( $cart ) {
			$this->cart = $cart;
			$GLOBALS['integration_creation_order'] = null === WC()->cart && null !== WC()->customer && false !== has_action( 'shutdown', [ WC()->customer, 'save' ] );
			$enabled = apply_filters( 'woocommerce_cart_session_initialize', true, $this );
			$GLOBALS['integration_cart_session_enabled'] = $enabled;
			if ( ! $enabled ) { return; }
			add_action( 'shutdown', [ $this, 'maybe_set_cart_cookies' ], 20, 0 );
			add_action( 'woocommerce_after_calculate_totals', [ $this, 'set_session' ], 10, 0 );
		}
		public function set_session() { integration_event( 'cart.set_session' ); WC()->session->set( 'cart', 'synthetic-final-cart' ); }
		public function persistent_cart_update() { integration_event( 'cart.persistent' ); }
		public function maybe_set_cart_cookies() {
			integration_event( 'cart.cookies' ); header( 'Set-Cookie: woocommerce_cart_hash=synthetic; Path=/', false );
			// Controlled cart/cookie implementation, genuine native hook dispatcher:
			// actual WC_Cart_Session::set_cart_cookies() ends with this action.
			do_action( 'woocommerce_set_cart_cookies', true );
		}
	}
	final class WC_Shipping {}
	final class WC_Product_Factory {}
	/** Controlled WC singleton/factory; no native WooCommerce bootstrap claim. */
	final class Integration_WC {
		public $session=null, $customer=null, $cart=null, $product_factory;
		private $shipping;
		public function __construct() { $this->product_factory=new WC_Product_Factory(); $this->shipping=new WC_Shipping(); }
		public function shipping() { return $this->shipping; }
	}
	function wc_load_cart(): void {
		integration_event('controlled.wc_load_cart');
		WC()->session=$GLOBALS['integration_bootstrap_handler']; WC()->session->init();
		WC()->customer=new WC_Customer(); WC()->cart=new WC_Cart();
		$case=$GLOBALS['integration_current_case']; $life=WC()->session->get_owned_lifecycle();
		// Faults are injected after controlled construction, at the real defer entry.
		if (str_ends_with($case,'-callback')) { add_filter('graphql_mutation_input','integration_unadmitted_callback'); }
		if (str_ends_with($case,'-storage')) { $GLOBALS['integration_db']->report_failed=true; }
		if (str_ends_with($case,'-replacement')) { $GLOBALS['wpdb']=new HandlerContractDatabase(); }
		if (str_ends_with($case,'-transition')) { WC()->session->reject_cart_operation(); }
		if (str_ends_with($case,'-occupied')) { (new ReflectionProperty($life,'cart_hydration'))->setValue($life,(new ReflectionClass(\WPGraphQL\WooCommerce\Utils\Cart_Session_Hydration::class))->newInstanceWithoutConstructor()); }
	}
	function integration_unadmitted_callback($value) { integration_event('unadmitted.callback'); return $value; }
	function integration_bootstrap_wrong_caller(): void { wc_load_cart(); WC()->session->get_owned_lifecycle()->defer_cart_hydration(); }
	$case = 'cli' === PHP_SAPI ? ( $argv[1] ?? '' ) : ( $_GET['case'] ?? '' );
	$bootstrap_case = str_starts_with($case,'bootstrap-');
	$owner = dirname( __DIR__, 2 );
	$wp = rtrim( getenv( 'WL_WORDPRESS_SOURCE' ) ?: '', '/' );
	$wc = rtrim( getenv( 'WL_WOOCOMMERCE_SOURCE' ) ?: '', '/' );
	$gql = rtrim( getenv( 'WL_WPGRAPHQL_SOURCE' ) ?: '', '/' );
	$mu = rtrim( getenv( 'WL_MU_PLUGINS_SOURCE' ) ?: '', '/' );
	define( 'WOOGRAPHQL_ACTUAL_LIFECYCLE_CONTRACT', true );
	require $wp . '/wp-includes/plugin.php';
	require $mu . '/database/interface-owned-scope-driver.php';
	require $mu . '/database/class-owned-scope-error.php';
	require __DIR__ . '/cart-session-owned-handler-fixtures.php';
	define( 'ABSPATH', __DIR__ . '/' ); define( 'COOKIEHASH', 'synthetic-owned-contract' ); define( 'DB_NAME', 'offline_synthetic_contract' );
	define( 'WC_SESSION_CACHE_GROUP', 'woocommerce_sessions' ); define( 'MINUTE_IN_SECONDS', 60 );
	define( 'GRAPHQL_WOOCOMMERCE_SECRET_KEY', 'bootstrap-malformed-key'===$case ? 'short' : str_repeat( 'k', 32 ) );
	foreach ( [ '/vendor/autoload.php', '/includes/abstracts/abstract-wc-session.php', '/includes/class-wc-session-handler.php', '/src/Caching/CacheNameSpaceTrait.php', '/includes/class-wc-cache-helper.php' ] as $file ) { require $wc . $file; }
	require $gql . '/vendor/autoload.php';
	// Genuine getter, with schema construction outside this controlled boundary.
	require $gql . '/src/WPGraphQL.php';
	( new \ReflectionProperty( 'WPGraphQL', 'instance' ) )->setValue( null, ( new \ReflectionClass( 'WPGraphQL' ) )->newInstanceWithoutConstructor() );
	$request_params = \GraphQL\Server\OperationParams::create( [ 'query' => 'query Controlled { __typename }' ] );
	( new \ReflectionProperty( 'WPGraphQL', 'schema' ) )->setValue( null, new \stdClass() );
	require $gql . '/src/AppContext.php';
	require $gql . '/src/Utils/InstrumentSchema.php';
	require $gql . '/src/Type/WPMutationType.php';
	require $owner . '/vendor/autoload.php';
	foreach ( [ 'class-cart-session-checkout-input.php', 'class-cart-session-checkout-identity.php', 'class-cart-session-error.php', 'class-cart-session-operation.php', 'class-cart-session-storage.php', 'class-session-transaction-manager.php', 'class-cart-session-http-boundary.php', 'class-cart-session-lifecycle.php', 'class-ql-session-handler.php' ] as $file ) { require $owner . '/includes/utils/' . $file; }
	if ($bootstrap_case) { require $owner.'/includes/class-woocommerce.php'; require $owner.'/includes/utils/class-cart-session-hydration.php'; }

	use WPGraphQL\WooCommerce\Utils\QL_Session_Handler;
	use WPGraphQL\WooCommerce\Vendor\Firebase\JWT\JWT;
	use GraphQL\Utils\BuildSchema;
	use GraphQL\GraphQL;
	use GraphQL\Type\Definition\ObjectType;
	use WPGraphQL\Utils\InstrumentSchema;
	final class Integration_Mutation extends \WPGraphQL\Type\WPMutationType {
		/** Only the WP type registry/constructor boundary is bypassed. Real resolver runs. */
		public function __construct( $name, $callback ) { $this->mutation_name = in_array($name,['login','logout','refreshToken'],true) ? ucfirst($name) : $name; $this->config = [ 'mutateAndGetPayload' => $callback ]; }
		public function resolver() { return $this->get_resolver(); }
	}
	$refresh_case = str_starts_with($case,'refresh-');
	if ($refresh_case) { require __DIR__.'/cart-session-native-refresh-fixtures.php'; }
	$native_result_case = str_starts_with( $case, 'native-rejection' );
	$response_component_case = $native_result_case || in_array($case,['controlled-response-rejection','controlled-response-success','existing-token-cart-cookie'],true);
	$ledger = 'cli' === PHP_SAPI ? ( $argv[2] ?? '' ) : getenv( 'WL_INTEGRATION_HTTP_LEDGER' );
	$GLOBALS['integration_translations'] = 0; $GLOBALS['integration_forbid_translation'] = false;
	$GLOBALS['integration_creation_order'] = false;
	$GLOBALS['integration_format_calls'] = 0; $GLOBALS['integration_format_owned'] = false;
	$GLOBALS['integration_discarded_serialize_calls'] = 0;
	HandlerContractBoundary::$user = 0; HandlerContractBoundary::$graphql = true;
	HandlerContractBoundary::$cache = [ WC_SESSION_CACHE_GROUP . ':wc_' . WC_SESSION_CACHE_GROUP . '_cache_prefix' => 'fixed-prefix' ];
	HandlerContractBoundary::$woocommerce = $bootstrap_case ? new Integration_WC() : (object) [ 'session' => null, 'customer' => null, 'cart' => null ];
	$GLOBALS['wpdb'] = $db = new HandlerContractDatabase(); $_SERVER['REQUEST_METHOD'] = 'POST';
	$id = str_repeat( 'a', 32 ); HandlerContractBoundary::$rows[ $id ] = [ 'cart' => 'authoritative-synthetic' ];
	$marker_case = 1 === preg_match( '/\Amarker-(retirement|creation)-(present|missing|replacement|uncertain)\z/D', $case, $marker_parts );
	if ($bootstrap_case && preg_match('/\Abootstrap-(retirement|creation)(?:-(storage|replacement))?\z/D',$case,$bootstrap_marker)) { $marker_case=true; $marker_parts=['',$bootstrap_marker[1],'present']; }
	$GLOBALS['integration_marker_case'] = $marker_case;
	if ( $marker_case ) {
		$tuple = ''; foreach ( [ DB_NAME, 'contract_woocommerce_sessions', $id ] as $part ) { $tuple .= strlen( $part ) . ':' . $part; } $hash = hash( 'sha256', $tuple );
		$value = 'retirement' === $marker_parts[1]
			? [ 'schema'=>1, 'kind'=>'checkout_guest_retirement', 'source_tuple_sha256'=>$hash, 'destination_tuple_sha256'=>str_repeat('b',64), 'operation_uuid'=>'11111111-1111-4111-8111-111111111111' ]
			: [ 'schema'=>1, 'kind'=>'checkout_creation_attempt', 'source_tuple_sha256'=>$hash, 'operation_uuid'=>'11111111-1111-4111-8111-111111111111' ];
		HandlerContractBoundary::$markers[ ( 'retirement' === $marker_parts[1] ? 'wl_cart_retired_v1_' : 'wl_checkout_creation_v1_' ) . $hash ] = json_encode( $value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES );
		if ( 'missing' === $marker_parts[2] ) { unset( HandlerContractBoundary::$rows[$id] ); }
	}
	if ($refresh_case) {
		$tuple=''; foreach ([DB_NAME,'contract_woocommerce_sessions',str_repeat('b',32)] as $part) { $tuple.=strlen($part).':'.$part; } $hash=hash('sha256',$tuple);
		HandlerContractBoundary::$markers['wl_cart_retired_v1_'.$hash]=json_encode(['schema'=>1,'kind'=>'checkout_guest_retirement','source_tuple_sha256'=>$hash,'destination_tuple_sha256'=>str_repeat('c',64),'operation_uuid'=>'11111111-1111-4111-8111-111111111111'],JSON_THROW_ON_ERROR);
	}
	$original_row = HandlerContractBoundary::$rows[$id] ?? null; $original_markers = HandlerContractBoundary::$markers;
	// Fixture signing must succeed even when the handler's configured key is invalid.
	$token = JWT::encode( [ 'iss' => get_bloginfo( 'url' ), 'iat' => time()-2, 'nbf' => time()-2, 'exp' => time()+172800, 'data' => [ 'customer_id' => $id ] ], str_repeat('k',32), 'HS256' );
	$_SERVER['HTTP_WOOCOMMERCE_SESSION'] = 'Session ' . $token;
	if ($bootstrap_case && str_starts_with($case,'bootstrap-malformed')) { $_SERVER['HTTP_WOOCOMMERCE_SESSION']='Session invalid'; }
	if ('bootstrap-expired'===$case) { $_SERVER['HTTP_WOOCOMMERCE_SESSION']='Session '.JWT::encode(['iss'=>get_bloginfo('url'),'iat'=>time()-3600,'nbf'=>time()-3600,'exp'=>time()-60,'data'=>['customer_id'=>$id]],GRAPHQL_WOOCOMMERCE_SECRET_KEY,'HS256'); }
	if ('bootstrap-valid-guest'===$case) { unset($_SERVER['HTTP_WOOCOMMERCE_SESSION']); }
	if ('bootstrap-valid-account'===$case) { HandlerContractBoundary::$user=17; HandlerContractBoundary::$rows['17']=['cart'=>'account-placeholder']; $_SERVER['HTTP_WOOCOMMERCE_SESSION']='Session '.JWT::encode(['iss'=>get_bloginfo('url'),'iat'=>time()-2,'nbf'=>time()-2,'exp'=>time()+172800,'data'=>['customer_id'=>'17']],GRAPHQL_WOOCOMMERCE_SECRET_KEY,'HS256'); }
	$fixture_hash = getenv( 'WL_INTEGRATION_FIXTURE_SHA' );
	$source_cohort = [
		'WPGraphQL' => '4190187a6b46b630089014c7da77f4965374ce5153f052e6f963f9d3cd00c71a', \GraphQL\Server\OperationParams::class => 'c0b9e23bf6b125fce8a338a1848d6763b373a6a5291412b0cfe63a00414fc52b',
		'WP_Hook' => 'b839c0e5672246bca8db1ab781ec8835f7732f253c375a237cbf6ec536e8d12e',
		'WPGraphQL\\Router' => getenv( 'WL_INTEGRATION_ADAPTER_SHA' ),
		'WC_Customer' => $fixture_hash, 'WC_Cart' => $fixture_hash, 'WC_Cart_Session' => $fixture_hash, 'WC_Payment_Gateways' => $fixture_hash,
		QL_Session_Handler::class => getenv( 'WL_INTEGRATION_HANDLER_SHA' ),
		\WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle::class => getenv( 'WL_INTEGRATION_LIFECYCLE_SHA' ),
		\WPGraphQL\WooCommerce\Utils\Cart_Session_Operation::class => getenv( 'WL_INTEGRATION_OPERATION_SHA' ),
		\WPGraphQL\WooCommerce\Utils\Cart_Session_Method_Count::class => $fixture_hash,
		\GraphQL\Executor\ExecutionResult::class => 'native-rejection-source' === $case ? str_repeat( '0', 64 ) : getenv( 'WL_INTEGRATION_RESULT_SHA' ),
	];
	$source_cohort += json_decode(getenv('WL_INTEGRATION_STORAGE_PINS'),true);
	if ($bootstrap_case) {
		$source_cohort += [\WPGraphQL\WooCommerce\WooCommerce::class=>'bootstrap-malformed-source'===$case ? str_repeat('0',64) : getenv('WL_INTEGRATION_WOOCOMMERCE_SHA'), \WPGraphQL\WooCommerce\Utils\Cart_Session_Hydration::class=>getenv('WL_INTEGRATION_HYDRATION_SHA'),'WC_Shipping'=>$fixture_hash];
	}
	if ($refresh_case) { $source_cohort += refresh_source_fault($case,$GLOBALS['refresh_sources']); }
	define('WOOGRAPHQL_CART_SESSION_SOURCE_COHORT',$source_cohort);
	$callback_cohort = [[ 'hook'=>'graphql_mutation_input','kind'=>'function','function'=>'integration_trusted_input','priority'=>10,'accepted_args'=>4,'stable_registry'=>true,'nonstreaming'=>true,'sha256'=>$fixture_hash ]];
	if ($refresh_case) {
		foreach (['graphql_pre_mutate_and_get_payload'=>'refresh_pre','graphql_mutation_input'=>'refresh_input','graphql_mutation_payload'=>'refresh_payload','graphql_mutation_response'=>'refresh_response_drift'] as $hook=>$function) {
			$callback_cohort[]=['hook'=>$hook,'kind'=>'function','function'=>$function,'priority'=>10,'accepted_args'=>('graphql_mutation_input'===$hook?4:(in_array($hook,['graphql_mutation_response','graphql_pre_mutate_and_get_payload'],true)?6:5)),'stable_registry'=>true,'nonstreaming'=>true,'sha256'=>getenv('WL_REFRESH_FIXTURE_SHA')];
		}
	}
	define('WOOGRAPHQL_CART_SESSION_CALLBACK_COHORT',$callback_cohort);
	$handoff_case = str_starts_with( $case, 'handoff-' );
	if ( $handoff_case && str_ends_with( $case, '-guest' ) ) { unset( $_SERVER['HTTP_WOOCOMMERCE_SESSION'] ); }
	if ( $handoff_case && str_contains( $case, '-throw-' ) ) { $db->throw_qualification = true; }
	if ( $handoff_case && str_contains( $case, '-missing-' ) ) { $GLOBALS['wpdb'] = $db = new HandlerContractMissingQualificationDatabase(); }
	if ($refresh_case && !in_array($case,['refresh-cart-token','refresh-invalid-cart'],true)) { unset($_SERVER['HTTP_WOOCOMMERCE_SESSION']); }
	if ('refresh-invalid-cart'===$case) { $_SERVER['HTTP_WOOCOMMERCE_SESSION']='Session invalid'; }
	if (in_array($case,['refresh-same-actor','refresh-different-actor','refresh-invalid-authenticated'],true)) { HandlerContractBoundary::$user=17; }
	if ('refresh-fresh-viewer'===$case) { $_SERVER['HTTP_AUTHORIZATION']='Bearer '.getenv('WL_REFRESH_BEARER'); HandlerContractBoundary::$user=\WPGraphQL\Login\Auth\ServerAuthentication::instance()->determine_current_user(0); }
	if ('refresh-expired-bearer'===$case) { $_SERVER['HTTP_AUTHORIZATION']='Bearer '.refresh_expired_bearer(); $error=\WPGraphQL\Login\Auth\TokenManager::validate_token(); $GLOBALS['refresh_native_auth_error']=is_wp_error($error)?$error->get_error_code():null; $GLOBALS['refresh_original_bearer']=$_SERVER['HTTP_AUTHORIZATION']; }
	$handler = new QL_Session_Handler(); WC()->session = $handler;
	register_shutdown_function( static function () use ( $ledger, $handler, $db, $id, $original_row, $original_markers, $refresh_case ) {
		do_action( 'shutdown' );
		$state = [ 'creation_order' => $GLOBALS['integration_creation_order'], 'rejection' => $handler->has_session_rejection(), 'detached' => $handler->is_auth_detached(), 'terminal' => $handler->get_owned_lifecycle()->is_terminal(),
			'events' => array_column( HandlerContractBoundary::$events, 'kind' ), 'writes' => $db->writes, 'calls' => $db->calls, 'row_preserved' => $original_row === ( HandlerContractBoundary::$rows[ $id ] ?? null ),
			'markers_preserved' => $original_markers === HandlerContractBoundary::$markers, 'marker_reads' => count($db->marker_reads), 'session_reads' => $db->reads,
			'owned_scope' => $handler->has_owned_scope(), 'cart_session_enabled' => $GLOBALS['integration_cart_session_enabled'] ?? null,
			'replacement_driver_untouched' => ( $GLOBALS['wpdb'] ?? null ) === $db || [] === $GLOBALS['wpdb']->calls,
			'customer_save_inert' => $GLOBALS['integration_customer_save_inert'] ?? null, 'request_rejection_code' => $GLOBALS['integration_request_rejection_code'] ?? null,
			'request_status' => $GLOBALS['integration_request_status'] ?? null, 'emitted_status' => http_response_code(),
			'translations' => $GLOBALS['integration_translations'], 'partial_data_before_terminal' => $GLOBALS['integration_partial'] ?? false, 'partial_token_before_terminal' => $GLOBALS['integration_partial_token'] ?? false,
			'cookie_registry_stable' => $GLOBALS['integration_cookie_registry_stable'] ?? null,
			'result_class' => $GLOBALS['integration_result_class'] ?? null,
			'format_calls' => $GLOBALS['integration_format_calls'], 'format_owned' => $GLOBALS['integration_format_owned'],
			'discarded_serialize_calls' => $GLOBALS['integration_discarded_serialize_calls'],
			'cookie_issuance_preserved' => $GLOBALS['integration_cookie_issuance_preserved'] ?? null,
			'cookie_token_policy' => $GLOBALS['integration_cookie_token_policy'] ?? null,
			'actor'=>HandlerContractBoundary::$user, 'carried_cart_header'=>isset($_SERVER['HTTP_WOOCOMMERCE_SESSION']), 'bearer_preserved'=>!isset($_SERVER['HTTP_AUTHORIZATION']) || $_SERVER['HTTP_AUTHORIZATION']===($GLOBALS['refresh_original_bearer']??'Bearer '.getenv('WL_REFRESH_BEARER')), 'refresh_authority_cleared'=>$GLOBALS['refresh_authority_cleared']??null, 'native_auth_error'=>$GLOBALS['refresh_native_auth_error']??null, 'native_status'=>apply_filters('graphql_response_status_code',200), 'refresh_detached_before_identity'=>$GLOBALS['refresh_detached_before_identity']??null,
			'meta_write_keys'=>array_values(array_map(fn($e)=>substr($e['kind'],12),array_filter(HandlerContractBoundary::$events,fn($e)=>str_starts_with($e['kind'],'native.meta.')))),
			'non_auth_meta_preserved'=>!$refresh_case || refresh_meta_preserved(),
			'orders_preserved'=>!$refresh_case || $GLOBALS['refresh_orders']===$GLOBALS['refresh_orders_original'] ];
		file_put_contents( $ledger, json_encode( $state ), LOCK_EX ); chmod( $ledger, 0600 );
	} );
	if ( $handoff_case ) {
		$handler->init(); $ready = false; $code = null;
		try { $handler->assert_session_ready(); $ready = true; }
		catch ( \WPGraphQL\WooCommerce\Utils\Cart_Session_Error $error ) { $code = $error->getExtensions()['code']; }
		$handler->get_owned_lifecycle()->cleanup();
		while ( ob_get_level() ) { ob_end_clean(); } restore_exception_handler();
		echo json_encode( [ 'ready'=>$ready, 'code'=>$code ] ); exit;
	}
	if ($bootstrap_case) {
		$GLOBALS['integration_bootstrap_handler']=$handler; $GLOBALS['integration_current_case']=$case; $GLOBALS['integration_db']=$db;
		$hook='bootstrap-malformed-filter'===$case ? 'wrong_graphql_request' : 'init_graphql_request';
		$callback='bootstrap-malformed-caller'===$case ? 'integration_bootstrap_wrong_caller' : [\WPGraphQL\WooCommerce\WooCommerce::class,'initialize_session_and_cart'];
		$header_before=$_SERVER['HTTP_WOOCOMMERCE_SESSION']??null;
		add_action($hook,$callback); $bootstrap_code=null; $returned=false; $request_code=null; $field_code=null;
		try { do_action($hook); $returned=true; } catch (\GraphQL\Error\UserError $error) { $bootstrap_code=$error->getExtensions()['code']??null; }
		$life=$handler->get_owned_lifecycle(); $hydration=(new ReflectionProperty($life,'cart_hydration'))->getValue($life);
		if ($returned && $handler->has_session_rejection()) {
			try { do_action('do_graphql_request',$request_params->query,$request_params->operation,$request_params->variables,$request_params); } catch (\GraphQL\Error\UserError $error) { $request_code=$error->getExtensions()['code']??null; }
			$schema=BuildSchema::build('type Query { cart: String }');
			$schema->getQueryType()->getField('cart')->resolveFn=static function(){integration_event('callback.bootstrap_cart');return 'must-not-publish';};
			InstrumentSchema::instrument_resolvers($schema->getQueryType(),'Query');
			$context=(new ReflectionClass(\WPGraphQL\AppContext::class))->newInstanceWithoutConstructor();
			$result=GraphQL::executeQuery($schema,'{ cart }',null,$context)->toArray(); $field_code=$result['errors'][0]['extensions']['code']??null;
		}
		$out=['returned'=>$returned,'bootstrap_code'=>$bootstrap_code,'request_code'=>$request_code,'field_code'=>$field_code,'hydration_present'=>null!==$hydration,'hydration_state'=>$hydration && !str_ends_with($case,'-occupied') ? (new ReflectionProperty($hydration,'state'))->getValue($hydration) : null,'token_prepared'=>(new ReflectionProperty($handler,'token_prepared'))->getValue($handler),'actor'=>get_current_user_id(),'cart_header_preserved'=>($_SERVER['HTTP_WOOCOMMERCE_SESSION']??null)===$header_before];
		$life->cleanup(); while(ob_get_level()){ob_end_clean();} restore_exception_handler(); echo json_encode($out); exit;
	}
	$handler->init(); if ( ! $marker_case && 'refresh-invalid-cart'!==$case ) { $handler->assert_session_ready(); }
	WC()->customer = new WC_Customer(); $cart = new WC_Cart(); WC()->cart = $cart;
	$handler->set( 'cart', 'synthetic-pending-cart' );
	if ( $marker_case && 'replacement' === $marker_parts[2] ) { $GLOBALS['wpdb'] = new HandlerContractDatabase(); }
	if ( $marker_case && 'uncertain' === $marker_parts[2] ) { $db->report_failed = true; }
	$GLOBALS['integration_current_case']=$case;$GLOBALS['integration_db']=$db;
	if ( $native_result_case || in_array( $case, [ 'later-filtered-input', 'detached-input-rejection', 'detached-unavailable-dominates' ], true ) ) { add_filter('graphql_mutation_input','integration_trusted_input',10,4); }
	if ($refresh_case) { add_filter('graphql_pre_mutate_and_get_payload','refresh_pre',10,6); add_filter('graphql_mutation_input','refresh_input',10,4); add_filter('graphql_mutation_payload','refresh_payload',10,5); add_action('graphql_mutation_response','refresh_response_drift',10,6); }
	$status = 200;
	try { do_action( 'do_graphql_request', $request_params->query, $request_params->operation, $request_params->variables, $request_params ); }
	catch ( \WPGraphQL\WooCommerce\Utils\Cart_Session_Error $error ) {
		if ( (! $marker_case && 'refresh-invalid-cart'!==$case) || ['code'=>'WL_CART_SESSION_INVALID'] !== $error->getExtensions() ) { throw $error; }
		// Request's surrounding catch is a controlled boundary. Also exercise the
		// genuine Executor field guard independently with the same rejected handler.
		// Actual WPGraphQL Router::process_http_request catch sets status 500 for
		// this thrown request error. Native installed transport remains pending.
		$status = 500;
		$GLOBALS['integration_request_status'] = $status;
		$GLOBALS['integration_request_rejection_code'] = 'WL_CART_SESSION_INVALID';
	}
	$status=apply_filters('graphql_response_status_code',$status);
	$schema_text = <<<'SDL'
enum Provider { PASSWORD SITETOKEN }
input LoginInput { provider: Provider! }
input RefreshTokenInput { refreshToken: String!, clientMutationId: String }
input EmptyInput { clientMutationId: String }
input AccountInput { username: String }
input CheckoutInput { account: AccountInput }
type Customer { sessionToken: String }
type LoginPayload { authToken: String }
type LogoutPayload { success: Boolean }
type User { databaseId: Int }
type RefreshTokenPayload { authToken: String, authTokenExpiration: String, success: Boolean, clientMutationId: String, user: User, customer: Customer, cart: CartPayload, sessionToken: String }
type CartPayload { success: Boolean, customer: Customer }
type ControlledResponse { success: Boolean, customer: Customer, fault: Boolean }
type Query { ok: Boolean, viewer: User, controlledResponse: ControlledResponse }
type Mutation { refreshToken(input: RefreshTokenInput!): RefreshTokenPayload, logout(input: EmptyInput!): LogoutPayload, login(input: LoginInput!): LoginPayload, addToCart(input: EmptyInput!): CartPayload, checkout(input: CheckoutInput!): CartPayload }
SDL;
	if ('refresh-wrong-payload-type'===$case) { $schema_text=str_replace('RefreshTokenPayload','UnexpectedRefreshPayload',$schema_text); }
	$schema=BuildSchema::build($schema_text);
	$schema->getType( 'Provider' )->getValue( 'PASSWORD' )->value = 'password';
	$schema->getType( 'Provider' )->getValue( 'SITETOKEN' )->value = 'sitetoken';
	foreach ( $schema->getMutationType()->getFields() as $name => $field ) {
		$callback = static function ( $input ) use ( $name, $handler, $case ) {
			integration_event( 'callback.' . $name );
			if ( 'login' === $name ) { HandlerContractBoundary::$user = 23; return [ 'id' => 23, 'user' => (object) [ 'ID' => 23 ], 'authToken' => 'synthetic-auth-token' ]; }
			$handler->set( 'cart', 'synthetic-callback-cart' ); return [ 'success' => true, 'customer' => [] ];
		};
		if ('refreshToken'===$name && $refresh_case) { $callback=\WPGraphQL\Login\Mutation\RefreshToken::mutate_and_get_payload(); if ('refresh-missing-factory'===$case) { $callback=null; } if ('refresh-wrong-factory'===$case) { $callback=static function(){ integration_event('replacement.refresh'); return ['success'=>true]; }; } }
		$mutation = new Integration_Mutation($name,$callback);
		$field->resolveFn = $mutation->resolver();
	}
	$schema->getQueryType()->getField('viewer')->resolveFn=static fn()=>['databaseId'=>get_current_user_id()];
	$schema->getType( 'Customer' )->getField( 'sessionToken' )->resolveFn = static function () use ( $handler, $response_component_case ) {
		$token = $handler->build_customer_token();
		if ( $response_component_case ) { integration_event( 'response.controlled_token' ); }
		return $token;
	};
	// Explicit response component producer: genuine Executor/InstrumentSchema and
	// prepared Handler token, controlled data/WC/SQL/cache. No native cart grant.
	$schema->getQueryType()->getField( 'controlledResponse' )->resolveFn = static function () use ($handler,$case) {
		integration_event( 'callback.controlledResponse' );
		if($case==='existing-token-cart-cookie'){integration_cookie_intent($handler);}
		return [ 'success' => true, 'customer' => [] ];
	};
	$schema->getType( 'ControlledResponse' )->getField( 'fault' )->resolveFn = static function () use ( $handler ) {
		integration_event( 'response.controlled_fault' );
		$handler->reject_cart_operation();
		throw new \WPGraphQL\WooCommerce\Utils\Cart_Session_Transition_Error();
	};
	foreach ( $schema->getTypeMap() as $type ) { if ( $type instanceof ObjectType && 0 !== strpos( $type->name, '__' ) ) { InstrumentSchema::instrument_resolvers( $type, $type->name ); } }
	if ( 'unavailable-dominates' === $case ) { $db->report_failed = true; $GLOBALS['integration_forbid_translation'] = true; $GLOBALS['integration_translations'] = 0; }
	$query = $marker_case ? 'mutation { addToCart(input:{}) { success customer { sessionToken } } }' : match ( $case ) {
		'ordinary-success', 'existing-token-cart-cookie' => 'mutation { addToCart(input:{}) { success customer { sessionToken } } }',
		'mixed-cart-first' => 'mutation { addToCart(input:{}) { success } login(input:{provider:PASSWORD}) { authToken } }',
		'later-filtered-input' => 'mutation { addToCart(input:{}) { success customer { sessionToken } } checkout(input:{}) { success } }',
		'detached-input-rejection', 'detached-unavailable-dominates' => 'mutation { login(input:{provider:PASSWORD}) { authToken } }',
		default => 'mutation { login(input:{provider:PASSWORD}) { authToken } addToCart(input:{}) { success } }',
	};
	if ( $response_component_case ) { $query = in_array($case,['controlled-response-success','existing-token-cart-cookie'],true)
		? 'query { controlledResponse { success customer { sessionToken } } }'
		: 'query { controlledResponse { success customer { sessionToken } fault } }'; }
	if ($refresh_case) { $query=refresh_query($case); }
	$context = ( new \ReflectionClass( \WPGraphQL\AppContext::class ) )->newInstanceWithoutConstructor();
	// Preserve the genuine single-HTTP ExecutionResult through the terminal hook.
	// Only the controlled Router catch for a thrown bootstrap error uses an array.
	if ('refresh-batch'===$case) { try { do_action('graphql_execute_batch_queries', [[],[]]); } catch (\GraphQL\Error\UserError $error) { $response=new \GraphQL\Executor\ExecutionResult(null,[$error]); } }
	else { $response = GraphQL::executeQuery( $schema, $query, null, $context, 'refresh-variable-directives'===$case ? ['run'=>true,'skipCart'=>true] : null ); }
	$partial_key = $response_component_case ? 'controlledResponse' : 'addToCart';
	$GLOBALS['integration_partial'] = true === ( $response->data[$partial_key]['success'] ?? false );
	$GLOBALS['integration_partial_token'] = is_string( $response->data[$partial_key]['customer']['sessionToken'] ?? null );
	if ( $marker_case ) { $response = $response->toArray(); }
	if ( $native_result_case ) {
		$response->data['discarded'] = new class implements \JsonSerializable {
			public function jsonSerialize(): mixed { $GLOBALS['integration_discarded_serialize_calls']++; return 'must-not-publish'; }
		};
		$response->setErrorsHandler( static function ( $errors, $formatter ) use ( $case, $handler, $db ) {
			$GLOBALS['integration_format_calls']++; integration_event( 'response.format' );
			$GLOBALS['integration_format_owned'] = $handler->has_owned_scope() && ! $handler->get_owned_lifecycle()->is_terminal()
				&& ! in_array( 'abort', $db->calls, true ) && ! in_array( 'release', $db->calls, true );
			if ( 'native-rejection-throw' === $case ) { throw new \RuntimeException( 'Controlled formatter failure.' ); }
			if ( 'native-rejection-health' === $case ) { $db->report_failed = true; }
			if ( 'native-rejection-cohort' === $case ) { $GLOBALS['wp_filter']['graphql_mutation_input'] = clone $GLOBALS['wp_filter']['graphql_mutation_input']; }
			if ( 'native-rejection-empty' === $case ) { return []; }
			if ( 'native-rejection-malformed' === $case ) { return [ [ 'message' => 7 ] ]; }
			if ( 'native-rejection-raw-errors' === $case ) { return $errors; }
			$formatted = array_map( $formatter, $errors );
			if ( 'native-rejection-error-object' === $case ) { $formatted[0]['extensions']['unsafe'] = new \stdClass(); }
			return $formatted;
		} );
		if ( 'native-rejection-subclass' === $case ) {
			$response = new class( $response->data, $response->errors ) extends \GraphQL\Executor\ExecutionResult {
				public function toArray( int $debug = 0 ): array { $GLOBALS['integration_format_calls']++; return parent::toArray( $debug ); }
			};
		}
		if ( 'native-rejection-json-object' === $case ) {
			$response = new class implements \JsonSerializable {
				public function jsonSerialize(): mixed { $GLOBALS['integration_format_calls']++; return [ 'errors' => [ [ 'message' => 'must-not-run' ] ] ]; }
			};
		}
	}
	$GLOBALS['integration_result_class'] = is_object( $response ) ? get_class( $response ) : null;
	if ( 'existing-token-cart-cookie' === $case ) {
		$headers = apply_filters( 'graphql_response_headers_to_send', [] );
		if ( isset( $headers['woocommerce-session'] ) ) { header( 'woocommerce-session: ' . $headers['woocommerce-session'] ); }
	} elseif (!$refresh_case || !$handler->is_auth_detached()) { header( 'woocommerce-session: synthetic-queued-cart' ); }
	header( 'Authorization: synthetic-auth' );
	if (!$refresh_case || !$handler->is_auth_detached()) { header( 'Set-Cookie: woocommerce_cart_hash=synthetic; Path=/', false ); } header( 'Set-Cookie: unrelated=preserved; Path=/', false );
	apply_filters( 'graphql_process_http_request_response', $response, null, null, null, null, $status );
	exit( 3 );
}
