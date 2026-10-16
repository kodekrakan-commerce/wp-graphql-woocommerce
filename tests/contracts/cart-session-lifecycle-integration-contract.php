<?php
/**
 * Focused composed regression: ACTUAL handler + operation + lifecycle + HTTP;
 * genuine plugin.php/WP_Hook, InstrumentSchema/WPMutationType and Executor.
 * Pinned controlled WC/Router/SQL/cache/auth/count adapter, no site/DB/payment proof.
 * Configure WL_WORDPRESS_SOURCE, WL_WOOCOMMERCE_SOURCE, WL_WPGRAPHQL_SOURCE,
 * WL_MU_PLUGINS_SOURCE. Native subprocesses permit real emit/exit/shutdown.
 * --cli-only skips the localhost server; it does not claim HTTP header proof.
 * Bootstrap cases use actual WooGraphQL construction/hydration with controlled
 * wc_load_cart/WC objects; current owner pins replace historical composed pins.
 */
error_reporting( E_ALL ); ini_set( 'display_errors', '0' ); ini_set( 'log_errors', '0' );
const INTEGRATION_STORAGE_PINS=[
 'WPGraphQL\\WooCommerce\\Utils\\Cart_Session_Checkout_Input'=>'6e2649ef432fe8391566743386a40139a8235ac69cc08aff5421f232a1dd1761',
 'WPGraphQL\\WooCommerce\\Utils\\Cart_Session_Checkout_Identity'=>'29f3ac171647ad42874a177c17eb56faabc232cee98ce07930c4d1cdc88d8b18',
 'WPGraphQL\\WooCommerce\\Utils\\Cart_Session_Storage'=>'cbe69f48b7a91ea25e5652de887a9522aa92cf00350d588cd88e384e80ef3401'
];
const INTEGRATION_FIXTURE_SHA = 'fdf064ee2c01a7d1958c1139ea91bb97a8d93e33befcc9c2c77d51069abaada2';
const INTEGRATION_ADAPTER_SHA = 'fb623f0e4125bfb21efea49a2912c5924ad372e4a58d54b9a91e5cd72b3cdca6';
const INTEGRATION_LIFECYCLE_SHA = '669126f90d785466565b27368208f7cb464468d26bc7e0c280e9be837c0b2d9d';
const INTEGRATION_HANDLER_SHA = '4a0c068b73f7b14d72a1a4bf97b66def75ecf6953c654f3c499386b034323d0f';
const INTEGRATION_RESULT_SHA = '899f37cf608b43eddba734604ba301e178b02f7bf12edf0b8b920b4053435fd9';
const INTEGRATION_WOOCOMMERCE_SHA = 'ad4acfcb6874eb31980b1993a0c98d433de495c69723a22726c651dcc2f9f1fd';
const INTEGRATION_HYDRATION_SHA = '07f9678d24ad9e39337df06299ca1f9a3c0c6b6deea1e99701587abe762b49ac';
putenv('WL_INTEGRATION_STORAGE_PINS='.json_encode(INTEGRATION_STORAGE_PINS));
$owner = dirname( __DIR__, 2 ); $endpoint = __DIR__ . '/cart-session-lifecycle-integration-fixture.php';
$source_files = [ 'handler' => $owner . '/includes/utils/class-ql-session-handler.php', 'fixture' => $endpoint, 'adapter' => __DIR__ . '/cart-session-owned-handler-fixtures.php' ];
foreach ( [ 'handler' => INTEGRATION_HANDLER_SHA, 'fixture' => INTEGRATION_FIXTURE_SHA, 'adapter' => INTEGRATION_ADAPTER_SHA ] as $name => $hash ) {
	if ( ! is_file( $source_files[$name] ) || ! hash_equals( $hash, hash_file( 'sha256', $source_files[$name] ) ) ) { fwrite( STDERR, "Reviewed integration source/fixture hash mismatch.\n" ); exit( 2 ); }
}
foreach ( [ 'WL_WORDPRESS_SOURCE' => '/wp-includes/plugin.php', 'WL_WOOCOMMERCE_SOURCE' => '/includes/class-wc-session-handler.php', 'WL_WPGRAPHQL_SOURCE' => '/vendor/autoload.php', 'WL_MU_PLUGINS_SOURCE' => '/database/interface-owned-scope-driver.php' ] as $input => $file ) {
	if ( ! is_file( rtrim( getenv( $input ) ?: '', '/' ) . $file ) ) { fwrite( STDERR, "Configure genuine integration source environment inputs.\n" ); exit( 2 ); }
}
foreach ( [ 'operation' => 'class-cart-session-operation.php', 'lifecycle' => 'class-cart-session-lifecycle.php', 'HTTP' => 'class-cart-session-http-boundary.php', 'storage' => 'class-cart-session-storage.php' ] as $name => $file ) { $source_files[$name] = $owner . '/includes/utils/' . $file; }
$source_files['WooCommerce'] = $owner . '/includes/class-woocommerce.php'; $source_files['hydration'] = $owner . '/includes/utils/class-cart-session-hydration.php';
foreach (['WooCommerce'=>INTEGRATION_WOOCOMMERCE_SHA,'hydration'=>INTEGRATION_HYDRATION_SHA] as $name=>$hash) {
    if (!hash_equals($hash,hash_file('sha256',$source_files[$name]))) { fwrite(STDERR,"Reviewed construction source differs.\n"); exit(2); }
}
$wp = rtrim( getenv( 'WL_WORDPRESS_SOURCE' ), '/' ); $gql = rtrim( getenv( 'WL_WPGRAPHQL_SOURCE' ), '/' );
$source_files['WPGraphQL'] = $gql . '/src/WPGraphQL.php';
$source_files['OperationParams'] = $gql . '/vendor/webonyx/graphql-php/src/Server/OperationParams.php';
if ( ! hash_equals( 'c0b9e23bf6b125fce8a338a1848d6763b373a6a5291412b0cfe63a00414fc52b', hash_file( 'sha256', $source_files['OperationParams'] ) ) ) { fwrite( STDERR, "Reviewed native request parameters differ.\n" ); exit( 2 ); }
if ( ! hash_equals( '4190187a6b46b630089014c7da77f4965374ce5153f052e6f963f9d3cd00c71a', hash_file( 'sha256', $source_files['WPGraphQL'] ) ) ) { fwrite( STDERR, "Reviewed native schema getter differs.\n" ); exit( 2 ); }
$source_files['WP_Hook'] = $wp . '/wp-includes/class-wp-hook.php'; $source_files['plugin.php'] = $wp . '/wp-includes/plugin.php';
$source_files['InstrumentSchema'] = $gql . '/src/Utils/InstrumentSchema.php'; $source_files['WPMutationType'] = $gql . '/src/Type/WPMutationType.php'; $source_files['AppContext'] = $gql . '/src/AppContext.php';
$source_files['ExecutionResult'] = $gql . '/vendor/webonyx/graphql-php/src/Executor/ExecutionResult.php';
if ( ! hash_equals( INTEGRATION_RESULT_SHA, hash_file( 'sha256', $source_files['ExecutionResult'] ) ) ) { fwrite( STDERR, "Reviewed native ExecutionResult source differs.\n" ); exit( 2 ); }
$source_before = array_map( fn( $file ) => hash_file( 'sha256', $file ), $source_files );
putenv( 'WL_INTEGRATION_FIXTURE_SHA=' . INTEGRATION_FIXTURE_SHA ); putenv( 'WL_INTEGRATION_ADAPTER_SHA=' . INTEGRATION_ADAPTER_SHA ); putenv( 'WL_INTEGRATION_HANDLER_SHA=' . INTEGRATION_HANDLER_SHA );
putenv('WL_INTEGRATION_OPERATION_SHA=3ac1f0a1714559d420c22843a08521c726f9edd8c7e1ae641c48e3bc4885185e');
putenv( 'WL_INTEGRATION_RESULT_SHA=' . INTEGRATION_RESULT_SHA );
putenv( 'WL_INTEGRATION_LIFECYCLE_SHA=' . INTEGRATION_LIFECYCLE_SHA );
putenv('WL_INTEGRATION_WOOCOMMERCE_SHA='.INTEGRATION_WOOCOMMERCE_SHA); putenv('WL_INTEGRATION_HYDRATION_SHA='.INTEGRATION_HYDRATION_SHA);
if ( ! hash_equals( INTEGRATION_LIFECYCLE_SHA, hash_file( 'sha256', $source_files['lifecycle'] ) ) ) { fwrite( STDERR, "Fixed lifecycle source differs.\n" ); exit( 2 ); }
$total = 0; $failures = 0;
function integration_expect( $condition ) { if ( ! $condition ) { throw new RuntimeException( 'Sanitized composed integration assertion failed.' ); } }
function integration_case( $name, callable $action ) {
	global $total, $failures; $total++;
	try { $action(); echo 'PASS ' . $name . PHP_EOL; }
	catch ( Throwable $ignored ) { $failures++; echo 'FAIL ' . $name . ' [sanitized composed assertion or boundary failure]' . PHP_EOL; }
}
function integration_child( $case ) {
	global $endpoint;
	$ledger = tempnam( sys_get_temp_dir(), 'wl-integrated-' ); chmod( $ledger, 0600 );
	try {
		$process = proc_open( [ PHP_BINARY, '-d', 'display_errors=0', '-d', 'log_errors=0', '-d', 'output_buffering=0', $endpoint, $case, $ledger ], [ 0 => [ 'pipe', 'r' ], 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes );
		integration_expect( is_resource( $process ) ); fclose( $pipes[0] );
		$body = stream_get_contents( $pipes[1] ); $err = stream_get_contents( $pipes[2] ); fclose( $pipes[1] ); fclose( $pipes[2] ); $code = proc_close( $process );
		$state = json_decode( file_get_contents( $ledger ), true ); integration_expect( 0 === $code && '' === $err && is_array( $state ) );
		return [ json_decode( $body, true ), $state ];
	} finally { unlink( $ledger ); }
}
function integration_no_flush( $state ) {
	integration_expect( true === $state['creation_order'] && true === $state['terminal'] && 0 === $state['writes'] && true === $state['row_preserved'] && true === $state['markers_preserved'] );
	foreach ( [ 'customer.save', 'cart.set_session', 'cart.persistent', 'cart.cookies', 'cart.calculate', 'db-write', 'timestamp-write', 'cache-write', 'cookie-emitted' ] as $event ) { integration_expect( ! in_array( $event, $state['events'], true ) ); }
}
function integration_assert_rejection( $response, $state, $code = 'WL_CART_SESSION_TRANSITION_INVALID' ) {
	integration_no_flush( $state ); integration_expect( is_array( $response ) && [ 'errors' ] === array_keys( $response ) && ! empty( $response['errors'] ) );
	foreach ( $response['errors'] as $error ) { integration_expect( $code === ( $error['extensions']['code'] ?? null ) ); }
}
foreach ( ['guest','token'] as $credential ) {
    integration_case( 'actual lifecycle handoff precedes begin for '.$credential, function () use ($credential) {
        [$response,$state]=integration_child('handoff-success-'.$credential);
        integration_expect(true===$response['ready'] && null===$response['code']);
        integration_expect(1===count(array_filter($state['calls'],fn($c)=>$c==='qualify')) && 1===count(array_filter($state['calls'],fn($c)=>$c==='begin')));
        integration_expect(array_search('qualify',$state['calls'],true)<array_search('begin',$state['calls'],true) && true===$state['terminal']);
        integration_expect(false!==array_search('scope-begin',$state['events'],true)
            &&array_search('controlled.shipping-preflight',$state['events'],true)<array_search('scope-begin',$state['events'],true)
            && 1===count(array_filter($state['events'],fn($event)=>$event==='controlled.shipping-preflight')));
    });
    foreach ( ['missing','throw'] as $capability ) {
        integration_case( 'actual lifecycle '.$capability.' capability cannot begin for '.$credential, function () use ($capability,$credential) {
            [$response,$state]=integration_child('handoff-'.$capability.'-'.$credential);
            integration_expect(false===$response['ready'] && 'WL_CART_SESSION_UNAVAILABLE'===$response['code'] && true===$state['terminal']);
            integration_expect(!in_array('begin',$state['calls'],true) && 0===$state['session_reads'] && 0===$state['marker_reads'] && 0===$state['writes']);
        });
    }
}
foreach (['malformed','expired','retirement','creation'] as $credential) {
    integration_case('actual GraphQL construction defers rejected '.$credential.' to request and field guards',function() use($credential) {
        [$response,$state]=integration_child('bootstrap-'.$credential);
        integration_expect(true===$response['returned'] && null===$response['bootstrap_code']);
        integration_expect('WL_CART_SESSION_INVALID'===$response['request_code'] && 'WL_CART_SESSION_INVALID'===$response['field_code']);
        integration_expect(false===$response['hydration_present'] && false===$response['token_prepared'] && true===$response['cart_header_preserved'] && 0===$response['actor']);
        integration_bootstrap_no_effects($state);
        integration_expect(0===$state['session_reads'] && (in_array($credential,['retirement','creation'],true)?2:0)===$state['marker_reads']);
        integration_expect(false===$state['cart_session_enabled'] && !in_array('callback.bootstrap_cart',$state['events'],true));
    });
}
foreach (['malformed-source','malformed-callback','malformed-key','malformed-caller','malformed-filter','malformed-occupied','retirement-storage','creation-replacement','valid-transition'] as $fault) {
    integration_case('actual GraphQL construction fails closed for '.$fault,function() use($fault) {
        [$response,$state]=integration_child('bootstrap-'.$fault);
        integration_expect(false===$response['returned'] && ('valid-transition'===$fault?'WL_CART_SESSION_TRANSITION_INVALID':'WL_CART_SESSION_UNAVAILABLE')===$response['bootstrap_code']);
        integration_expect(null===$response['request_code'] && null===$response['field_code'] && false===$response['token_prepared']);
        integration_expect(('malformed-occupied'===$fault)===$response['hydration_present'] && true===$response['cart_header_preserved'] && 0===$response['actor']);
        integration_bootstrap_no_effects($state);
        // Transition rejection follows valid admission/read; sticky INVALID is
        // intentionally never replaced by a later transition rejection.
        integration_expect(!in_array('unadmitted.callback',$state['events'],true) && ('valid-transition'===$fault?1:0)===$state['session_reads']);
        if ('valid-transition'===$fault) { integration_expect(true===$state['cart_session_enabled'] && 3===$state['marker_reads']); }
    });
}
foreach (['guest','token','account'] as $credential) {
    integration_case('actual GraphQL construction preserves deferred valid '.$credential.' hydration',function() use($credential) {
        [$response,$state]=integration_child('bootstrap-valid-'.$credential);
        integration_expect(true===$response['returned'] && null===$response['bootstrap_code'] && null===$response['request_code'] && null===$response['field_code']);
        integration_expect(true===$response['hydration_present'] && 'deferred'===$response['hydration_state'] && true===$response['cart_header_preserved']);
        integration_expect(('account'===$credential?17:0)===$response['actor'] && true===$state['cart_session_enabled'] && false===$state['rejection']);
        integration_bootstrap_no_effects($state);
    });
}
function integration_bootstrap_no_effects($state) {
    integration_expect(true===$state['creation_order'] && true===$state['terminal'] && 0===$state['writes'] && true===$state['row_preserved'] && true===$state['markers_preserved']);
    integration_expect(1===count(array_filter($state['events'],fn($event)=>'controlled.wc_load_cart'===$event)));
    foreach(['cart.set_session','cart.persistent','cart.cookies','cart.calculate','db-write','timestamp-write','cache-write','cookie-emitted','token-built'] as $event){integration_expect(!in_array($event,$state['events'],true));}
}
integration_case( 'unadmitted synthetic cart callback cannot produce data, token or flush', function () {
	[ $response, $state ] = integration_child( 'ordinary-success' );
	integration_assert_rejection($response,$state,'WL_CART_SESSION_UNAVAILABLE');
	integration_expect(!in_array('callback.addToCart',$state['events'],true)&&false===$state['partial_data_before_terminal']&&false===$state['partial_token_before_terminal']);
} );
integration_case( 'controlled response success exercises actual prepared token, flush, recording SQL, seal and release', function () {
	[ $response, $state ] = integration_child( 'controlled-response-success' );
	integration_expect( true === $response['data']['controlledResponse']['success'] && is_string( $response['data']['controlledResponse']['customer']['sessionToken'] ) && true === $state['creation_order'] && true === $state['terminal'] && false === $state['rejection'] );
	integration_expect( 1 === $state['writes'] && 1 === count( array_filter( $state['calls'], fn( $call ) => 'release' === $call ) ) && ! in_array( 'abort', $state['calls'], true ) );
	$events = array_values( array_filter( $state['events'], fn( $event ) => in_array( $event, [ 'callback.controlledResponse', 'customer.save', 'cart.set_session', 'cart.persistent', 'cart.cookies', 'db-write', 'scope-seal', 'scope-release' ], true ) ) );
	integration_expect( [ 'callback.controlledResponse', 'customer.save', 'cart.set_session', 'cart.persistent', 'cart.cookies', 'db-write', 'scope-seal', 'scope-release' ] === $events );
	integration_expect(!in_array('callback.addToCart',$state['events'],true));
} );
integration_case( 'controlled response retains valid token through native cookie hook and checked flush', function () {
	[ $response, $state ] = integration_child( 'existing-token-cart-cookie' );
	integration_expect( true === ( $response['data']['controlledResponse']['success'] ?? null ) && is_string( $response['data']['controlledResponse']['customer']['sessionToken'] ?? null ) );
	integration_expect( true === $state['cookie_registry_stable'] && true === $state['cookie_issuance_preserved'] && true === $state['cookie_token_policy'] );
	integration_expect( 0 === $state['translations'] && false === $state['rejection'] && true === $state['terminal'] && 1 === $state['writes'] );
	integration_expect( ! in_array( 'abort', $state['calls'], true ) && 1 === count( array_filter( $state['calls'], fn( $call ) => 'release' === $call ) ) );
} );
foreach ( [ 'mixed-login-first', 'mixed-cart-first' ] as $case ) {
	integration_case( $case . ' actual operation rejection latches handler then discards with zero callbacks or flush', function () use ( $case ) {
		[ $response, $state ] = integration_child( $case ); integration_assert_rejection( $response, $state );
		integration_expect( true === $state['rejection'] && false === $state['detached'] && 1 === count( array_filter( $state['calls'], fn( $call ) => 'abort' === $call ) ) );
		foreach ( [ 'callback.login', 'callback.addToCart' ] as $event ) { integration_expect( ! in_array( $event, $state['events'], true ) ); }
	} );
}
integration_case( 'mixed cart and checkout roots reject before token, input callback or effects', function () {
	[ $response, $state ] = integration_child( 'later-filtered-input' ); integration_assert_rejection( $response, $state );
	integration_expect( true === $state['rejection'] && false === $state['partial_data_before_terminal'] && false === $state['partial_token_before_terminal'] );
	foreach ( [ 'callback.addToCart', 'callback.checkout', 'trusted.checkout.input', 'token-built' ] as $event ) { integration_expect( ! in_array( $event, $state['events'], true ) ); }
	integration_expect( 1 === count( array_filter( $state['calls'], fn( $call ) => 'abort' === $call ) ) );
} );
integration_case( 'controlled read-only response fault withholds actual earlier data and prepared token', function () {
	[ $response, $state ] = integration_child( 'controlled-response-rejection' ); integration_assert_rejection( $response, $state );
	integration_expect( true === $state['rejection'] && true === $state['partial_data_before_terminal'] && true === $state['partial_token_before_terminal'] );
	integration_response_token_before_fault( $state );
	integration_expect( 1 === count( array_filter( $state['calls'], fn( $call ) => 'abort' === $call ) ) );
} );
function integration_response_token_before_fault( $state ) {
	$token = array_search( 'response.controlled_token', $state['events'], true );
	$fault = array_search( 'response.controlled_fault', $state['events'], true );
	integration_expect( false !== $token && false !== $fault && $token < $fault );
	foreach ( [ 'callback.addToCart', 'callback.checkout', 'trusted.checkout.input' ] as $event ) { integration_expect( ! in_array( $event, $state['events'], true ) ); }
}
foreach ( [ 'native-rejection', 'native-rejection-throw', 'native-rejection-health', 'native-rejection-cohort',
	'native-rejection-empty', 'native-rejection-malformed', 'native-rejection-raw-errors', 'native-rejection-error-object',
	'native-rejection-subclass', 'native-rejection-json-object', 'native-rejection-source' ] as $case ) {
	integration_case( $case . ' formats genuine HTTP result once while owned or rejects before formatting', function () use ( $case ) {
		[ $response, $state ] = integration_child( $case );
		integration_assert_rejection( $response, $state, 'native-rejection' === $case ? 'WL_CART_SESSION_TRANSITION_INVALID' : 'WL_CART_SESSION_UNAVAILABLE' );
		integration_expect( true === $state['partial_data_before_terminal'] && true === $state['partial_token_before_terminal'] && 0 === $state['discarded_serialize_calls'] );
		integration_response_token_before_fault( $state );
		$not_formatted = in_array( $case, [ 'native-rejection-subclass', 'native-rejection-json-object', 'native-rejection-source' ], true );
		integration_expect( ( $not_formatted ? 0 : 1 ) === $state['format_calls'] && ! $not_formatted === $state['format_owned'] );
		if ( ! in_array( $case, [ 'native-rejection-subclass', 'native-rejection-json-object' ], true ) ) {
			integration_expect( 'GraphQL\\Executor\\ExecutionResult' === $state['result_class'] );
		}
		integration_expect( 1 === count( array_filter( $state['calls'], fn( $call ) => 'abort' === $call ) ) );
	} );
}
integration_case( 'detached final-input rejection remains errors-only after clean old-scope release', function () {
	[ $response, $state ] = integration_child( 'detached-input-rejection' ); integration_assert_rejection( $response, $state );
	integration_expect( true === $state['rejection'] && true === $state['detached'] && ! in_array( 'callback.login', $state['events'], true ) );
	integration_expect( 1 === count( array_filter( $state['calls'], fn( $call ) => 'release' === $call ) ) && ! in_array( 'abort', $state['calls'], true ) );
} );
foreach ( [ 'unavailable-dominates', 'detached-unavailable-dominates' ] as $case ) {
	integration_case( $case . ' failed owned storage dominates before translated transition formatting', function () use ( $case ) {
		[ $response, $state ] = integration_child( $case ); integration_assert_rejection( $response, $state, 'WL_CART_SESSION_UNAVAILABLE' );
		integration_expect( 0 === $state['translations'] && false === $state['rejection'] && ! in_array( 'callback.login', $state['events'], true ) );
	} );
}
foreach ( ['retirement','creation'] as $kind ) { foreach ( ['present','missing','replacement','uncertain'] as $condition ) {
	integration_case( 'canonical '.$kind.' with '.$condition.' source follows native construction and safe rejected release', function () use ( $kind, $condition ) {
		[$response,$state]=integration_child('marker-'.$kind.'-'.$condition);
		$code=in_array($condition,['replacement','uncertain'],true)?'WL_CART_SESSION_UNAVAILABLE':'WL_CART_SESSION_INVALID';
		integration_expect(is_array($response)&&['errors']===array_keys($response)&&!empty($response['errors']));
		foreach($response['errors'] as $error){integration_expect($code===($error['extensions']['code']??null));}
		integration_expect(true===$state['creation_order']&&true===$state['terminal']&&false===$state['owned_scope']&&false===$state['detached']);
		integration_expect(0===$state['writes']&&0===$state['session_reads']&&2===$state['marker_reads']&&true===$state['markers_preserved']&&true===$state['row_preserved']);
		integration_expect(false===$state['cart_session_enabled']&&true===$state['customer_save_inert']&&true===$state['replacement_driver_untouched']);
		integration_expect('WL_CART_SESSION_INVALID'===$state['request_rejection_code']);
		// Controlled Router catch follows its actual status-500 thrown-error branch;
		// owned-storage failure still overrides it with the boundary's status 503.
		integration_expect(500===$state['request_status']&&('WL_CART_SESSION_INVALID'===$code?500:503)===$state['emitted_status']);
		foreach(['cart.set_session','cart.persistent','cart.cookies','cart.calculate','callback.addToCart','callback.login','db-write','timestamp-write','cache-write','cookie-emitted','token-built'] as $event){integration_expect(!in_array($event,$state['events'],true));}
		foreach(['scope-seal','scope-release','customer.save'] as $event){integration_expect(1===count(array_filter($state['events'],fn($e)=>$e===$event)));}
		integration_expect(!in_array('abort',$state['calls'],true));
	});
} }

// Native queued-header status is observable only through localhost HTTP.
if ( ! in_array( '--cli-only', $argv, true ) ) {
$socket = stream_socket_server( 'tcp://127.0.0.1:0', $errno, $error );
if ( false === $socket ) { integration_case( 'localhost native HTTP available', fn() => integration_expect( false ) ); }
else {
	$address = stream_socket_get_name( $socket, false ); fclose( $socket );
	$ledger = tempnam( sys_get_temp_dir(), 'wl-integrated-http-' ); chmod( $ledger, 0600 ); putenv( 'WL_INTEGRATION_HTTP_LEDGER=' . $ledger );
	$server = proc_open( [ PHP_BINARY, '-d', 'display_errors=0', '-d', 'log_errors=0', '-d', 'output_buffering=0', '-S', $address, $endpoint ], [ 0 => [ 'pipe', 'r' ], 1 => [ 'file', '/dev/null', 'a' ], 2 => [ 'file', '/dev/null', 'a' ] ], $pipes );
	try {
		integration_expect( is_resource( $server ) ); fclose( $pipes[0] ); $ready = false;
		for ( $attempt = 0; $attempt < 100; $attempt++ ) { $connection = @stream_socket_client( 'tcp://' . $address, $errno, $error, 0.1 ); if ( $connection ) { fclose( $connection ); $ready = true; break; } usleep( 20000 ); }
		integration_expect( $ready );
		foreach ( [ 'mixed-login-first' => 200, 'later-filtered-input' => 200, 'native-rejection' => 200, 'detached-input-rejection' => 200, 'unavailable-dominates' => 503 ] as $case => $status ) {
			integration_case( $case . ' actual HTTP withholds queued cart credentials and partial data', function () use ( $address, $case, $status ) {
				$body = file_get_contents( 'http://' . $address . '/?case=' . $case, false, stream_context_create( [ 'http' => [ 'ignore_errors' => true, 'timeout' => 5 ] ] ) );
				$headers = $http_response_header ?? []; $map = []; integration_expect( str_contains( $headers[0] ?? '', ' ' . $status . ' ' ) );
				foreach ( array_slice( $headers, 1 ) as $header ) { $parts = explode( ':', $header, 2 ); if ( 2 === count( $parts ) ) { $map[strtolower( $parts[0] )][] = trim( $parts[1] ); } }
				integration_expect( ! isset( $map['woocommerce-session'] ) && [ 'synthetic-auth' ] === ( $map['authorization'] ?? [] ) && [ 'unrelated=preserved; Path=/' ] === ( $map['set-cookie'] ?? [] ) );
				$response = json_decode( $body, true ); integration_expect( is_array( $response ) && [ 'errors' ] === array_keys( $response ) );
				integration_expect( ( 503 === $status ? 'WL_CART_SESSION_UNAVAILABLE' : 'WL_CART_SESSION_TRANSITION_INVALID' ) === $response['errors'][0]['extensions']['code'] );
			} );
		}
		integration_case( 'existing-token cart-cookie actual HTTP returns prepared credential and body token after checked release', function () use ( $address ) {
			$body = file_get_contents( 'http://' . $address . '/?case=existing-token-cart-cookie', false, stream_context_create( [ 'http' => [ 'ignore_errors' => true, 'timeout' => 5 ] ] ) );
			$headers = $http_response_header ?? []; $map = []; integration_expect( str_contains( $headers[0] ?? '', ' 200 ' ) );
			foreach ( array_slice( $headers, 1 ) as $header ) { $parts = explode( ':', $header, 2 ); if ( 2 === count( $parts ) ) { $map[strtolower( $parts[0] )][] = trim( $parts[1] ); } }
			$response = json_decode( $body, true ); $token = $response['data']['controlledResponse']['customer']['sessionToken'] ?? null;
			integration_expect( true === ( $response['data']['controlledResponse']['success'] ?? null ) && is_string( $token ) && [ $token ] === ( $map['woocommerce-session'] ?? [] ) );
			integration_expect( [ 'synthetic-auth' ] === ( $map['authorization'] ?? [] ) && ! isset( $response['errors'] ) );
		} );
	} catch ( Throwable $ignored ) { integration_case( 'native localhost fixture startup', fn() => integration_expect( false ) ); }
	finally { if ( is_resource( $server ) ) { proc_terminate( $server ); proc_close( $server ); } unlink( $ledger ); }
}
}
$source_after = array_map( fn( $file ) => hash_file( 'sha256', $file ), $source_files );
integration_case( 'composed actual source cohort stays stable across subprocesses', fn() => integration_expect( $source_before === $source_after ) );
echo 'RESULT ' . $total . ' cases, ' . $failures . ' failures' . PHP_EOL;
echo 'PHP ' . PHP_VERSION . PHP_EOL;
foreach ( $source_after as $name => $hash ) { echo 'SOURCE ' . $name . '-sha256=' . $hash . PHP_EOL; }
exit( $failures ? 1 : 0 );
