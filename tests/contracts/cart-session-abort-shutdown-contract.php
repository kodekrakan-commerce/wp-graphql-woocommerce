<?php
/** Offline component controls: actual lifecycle/handler/storage, native WP_Hook,
 * Woo BatchProcessingController constructor/shutdown closure and Guarded_WPDB.
 * Reflection supplies a synthetic original grant without opening a connection;
 * logger and Action Scheduler lookup are explicit seams. No site/SQL/HTTP proof.
 * Inputs: WL_WORDPRESS_SOURCE, WL_WOOCOMMERCE_SOURCE, WL_WPGRAPHQL_SOURCE,
 * WL_MU_PLUGINS_SOURCE. PHP8.2+.
 */
error_reporting( E_ALL );
$owner = dirname( __DIR__, 2 );
$wp = rtrim( getenv( 'WL_WORDPRESS_SOURCE' ) ?: '', '/' );
$wc = rtrim( getenv( 'WL_WOOCOMMERCE_SOURCE' ) ?: '', '/' );
$gql = rtrim( getenv( 'WL_WPGRAPHQL_SOURCE' ) ?: '', '/' );
$mu = rtrim( getenv( 'WL_MU_PLUGINS_SOURCE' ) ?: '', '/' );
$native = [
	$wp . '/wp-includes/class-wp-hook.php' => 'b839c0e5672246bca8db1ab781ec8835f7732f253c375a237cbf6ec536e8d12e',
	$wp . '/wp-includes/class-wpdb.php' => 'e15403e90032dd0508811301505e491d4212de5152581a98f51b744a1a3903bd',
	$wc . '/src/Internal/BatchProcessing/BatchProcessingController.php' => 'e839fb22d1d8d2ee5981d145fd4ac595e855019e4295fbcfa16a8d0378571bcd',
	$mu . '/database/class-guarded-wpdb.php' => 'd0392b5b040fed6c7bd790ef23ab1bba1a47c8b442772efb80b5787ebc8ca370',
];
foreach ( $native as $file => $pin ) {
	if ( ! is_file( $file ) || ! hash_equals( $pin, hash_file( 'sha256', $file ) ) ) { fwrite( STDERR, "Reviewed native component source required: $file\n" ); exit( 2 ); }
}
define( 'ABSPATH', $wp . '/' );
require $wp . '/wp-includes/plugin.php';
require $wp . '/wp-includes/class-wpdb.php';
require $gql . '/vendor/autoload.php';
require $mu . '/database/interface-owned-scope-driver.php';
require $mu . '/database/class-owned-scope-error.php';
require $mu . '/database/class-guarded-wpdb.php';
require $wc . '/includes/abstracts/abstract-wc-session.php';
require $wc . '/includes/class-wc-session-handler.php';
function wc_get_logger() { return new stdClass(); }
function as_has_scheduled_action( ...$args ) { ++$GLOBALS['abort_as_lookups']; return true; }
require $wc . '/src/Internal/BatchProcessing/BatchProcessingController.php';
foreach ( [ 'error', 'method-count', 'checkout-input', 'checkout-identity', 'storage', 'lifecycle' ] as $name ) {
	require $owner . '/includes/utils/class-cart-session-' . $name . '.php';
}
require $owner . '/includes/utils/class-ql-session-handler.php';

use Automattic\WooCommerce\Internal\BatchProcessing\BatchProcessingController;
use WLCommerce\Database\Guarded_WPDB;
use WLCommerce\Database\Owned_Scope_Error;
use WPGraphQL\WooCommerce\Utils\Cart_Session_Error;
use WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle;
use WPGraphQL\WooCommerce\Utils\Cart_Session_Storage;
use WPGraphQL\WooCommerce\Utils\QL_Session_Handler;

function abort_expect( $condition ): void { if ( ! $condition ) { throw new RuntimeException( 'Abort shutdown assertion failed.' ); } }
function abort_set( $object, $property, $value ): void { ( new ReflectionProperty( $object, $property ) )->setValue( $object, $value ); }
function abort_get( $object, $property ) { return ( new ReflectionProperty( $object, $property ) )->getValue( $object ); }
function abort_denied( callable $action ): void {
	try { $action(); } catch ( Cart_Session_Error $error ) { abort_expect( [ 'code' => Cart_Session_Error::UNAVAILABLE ] === $error->getExtensions() ); return; }
	throw new RuntimeException( 'Expected qualification rejection before acquisition.' );
}
function abort_fixture(): array {
	$GLOBALS['wp_filter'] = []; $GLOBALS['wp_actions'] = [ 'wp_loaded' => 1 ]; $GLOBALS['wp_current_filter'] = [];
	$GLOBALS['abort_as_lookups'] = 0; $_POST = [];
	$controller = new BatchProcessingController();
	$entry = array_values( $GLOBALS['wp_filter']['shutdown']->callbacks[10] )[0];
	$callback = $entry['function'];
	$record = [ 'hook' => 'shutdown', 'priority' => 10, 'accepted_args' => 1, 'kind' => 'closure',
		'start' => 129, 'end' => 131, 'scope' => BatchProcessingController::class, 'receiver_class' => BatchProcessingController::class,
		'sha256' => 'e839fb22d1d8d2ee5981d145fd4ac595e855019e4295fbcfa16a8d0378571bcd',
		'stable_registry' => true, 'nonstreaming' => true, 'skip_after_owned_abort' => true ];
	$handler = ( new ReflectionClass( QL_Session_Handler::class ) )->newInstanceWithoutConstructor();
	abort_set( $handler, 'graphql_mode', true );
	$lifecycle = ( new ReflectionClass( Cart_Session_Lifecycle::class ) )->newInstanceWithoutConstructor();
	abort_set( $lifecycle, 'handler', $handler ); abort_set( $lifecycle, 'installed', true ); abort_set( $lifecycle, 'empty_hook_baseline', [] );
	$sources = [];
	foreach ( [ 'WP_Hook', Cart_Session_Lifecycle::class, Cart_Session_Storage::class,
		'WPGraphQL\\WooCommerce\\Utils\\Cart_Session_Checkout_Input', 'WPGraphQL\\WooCommerce\\Utils\\Cart_Session_Checkout_Identity' ] as $class ) {
		$sources[$class] = hash_file( 'sha256', ( new ReflectionClass( $class ) )->getFileName() );
	}
	$sources[BatchProcessingController::class] = $record['sha256'];
	abort_set( $lifecycle, 'sources', $sources ); abort_set( $lifecycle, 'manifest', [ $record ] );
	add_filter( 'all', [ $lifecycle, 'guard_sanitizer_dispatch' ], PHP_INT_MIN, 1 );
	$GLOBALS['wpdb'] = $driver = ( new ReflectionClass( Guarded_WPDB::class ) )->newInstanceWithoutConstructor();
	return [ $lifecycle, $handler, $driver, $callback, $record ];
}
function abort_grant( array $fixture ): array {
	[ $lifecycle, $handler, $driver ] = $fixture;
	$lifecycle->qualify_owned_storage_driver( $driver );
	abort_expect( 'inactive' === abort_get( $driver, 'owned_state' ) && null === abort_get( $driver, 'owned_handle' ) );
	// Controlled grant boundary, after real qualification; no begin/DB connection.
	$handle = new stdClass();
	abort_set( $driver, 'owned_handle', $handle ); abort_set( $driver, 'owned_state', 'active' );
	$storage = ( new ReflectionClass( Cart_Session_Storage::class ) )->newInstanceWithoutConstructor();
	abort_set( $storage, 'driver', $driver ); abort_set( $storage, 'handle', $handle ); abort_set( $storage, 'state', 'active' );
	abort_set( $handler, 'owned_storage', $storage );
	return array_merge( $fixture, [ $storage, $handle ] );
}
function abort_present( $callback ): bool { return 10 === has_action( 'shutdown', $callback ); }
function abort_failed_driver( $driver, $handle ): void {
	abort_expect( [ 'state' => 'failed', 'failed' => true ] === $driver->get_failure_state( $handle ) );
	try { $driver->query( 'SELECT 1' ); } catch ( Owned_Scope_Error $error ) {
		abort_expect( [ 'state' => 'failed', 'failed' => true ] === $driver->get_failure_state( $handle ) ); return;
	}
	throw new RuntimeException( 'Failed driver accepted SQL.' );
}
$cases = [];
$cases['actual native maintenance retained without opt-in'] = function () {
	$f = abort_fixture(); $record = $f[4]; unset( $record['skip_after_owned_abort'] ); abort_set( $f[0], 'manifest', [ $record ] );
	[ $l, $h, $d, $cb, , $storage, $handle ] = abort_grant( $f ); $l->cleanup();
	abort_expect( abort_present( $cb ) && $h->has_aborted_owned_scope() ); abort_failed_driver( $d, $handle );
};
$cases['abort retires only captured native maintenance and retains failed SQL guard'] = function () {
	[ $l, $h, $d, $cb, , $storage, $handle ] = abort_grant( abort_fixture() );
	$unrelated = 0; add_action( 'shutdown', static function () use ( &$unrelated ) { ++$unrelated; }, 10, 0 );
	$l->cleanup(); abort_expect( $h->has_aborted_owned_scope() && ! abort_present( $cb ) && $l->is_terminal() );
	do_action( 'shutdown' ); abort_expect( 1 === $unrelated && 0 === $GLOBALS['abort_as_lookups'] ); abort_failed_driver( $d, $handle );
	$l->cleanup(); abort_expect( ! abort_present( $cb ) );
};
$cases['clean release retains native maintenance execution'] = function () {
	[ $l, $h, $d, $cb, , $storage, $handle ] = abort_grant( abort_fixture() );
	// Connection-free seam for an already successful native release.
	abort_set( $storage, 'state', 'released' ); abort_set( $d, 'owned_state', 'released' ); abort_set( $h, 'owned_finalized', true );
	$l->cleanup(); abort_expect( ! $h->has_aborted_owned_scope() && abort_present( $cb ) );
	do_action( 'shutdown' ); abort_expect( 1 === $GLOBALS['abort_as_lookups'] && [ 'state' => 'released', 'failed' => false ] === $d->get_failure_state( $handle ) );
};
$cases['no acquired storage retains native maintenance'] = function () {
	[ $l, $h, $d, $cb ] = abort_fixture(); $l->qualify_owned_storage_driver( $d ); $l->cleanup();
	abort_expect( ! $h->has_aborted_owned_scope() && abort_present( $cb ) && 'inactive' === abort_get( $d, 'owned_state' ) );
	do_action( 'shutdown' ); abort_expect( 1 === $GLOBALS['abort_as_lookups'] );
};
$cases['already aborted handler retains original evidence for cleanup'] = function () {
	[ $l, $h, $d, $cb, , , $handle ] = abort_grant( abort_fixture() ); $h->discard_owned_scope(); $l->cleanup();
	abort_expect( ! abort_present( $cb ) ); abort_failed_driver( $d, $handle );
};
$cases['replacement global driver never consulted'] = function () {
	[ $l, $h, $d, $cb, , , $handle ] = abort_grant( abort_fixture() ); $GLOBALS['wpdb'] = new stdClass(); $l->cleanup();
	abort_expect( ! abort_present( $cb ) && $h->has_aborted_owned_scope() ); abort_failed_driver( $d, $handle );
};
foreach ( [ 'receiver', 'entry', 'registry', 'profile', 'source', 'binding' ] as $drift ) {
	$cases['cleanup preserves changed ' . $drift] = function () use ( $drift ) {
		[ $l, $h, $d, $cb, $record, , $handle ] = abort_grant( abort_fixture() );
		$id = _wp_filter_build_unique_id( 'shutdown', $cb, 10 ); $replacement = null;
		if ( 'receiver' === $drift ) { $replacement = $cb->bindTo( ( new ReflectionClass( BatchProcessingController::class ) )->newInstanceWithoutConstructor(), BatchProcessingController::class ); remove_action( 'shutdown', $cb, 10 ); add_action( 'shutdown', $replacement, 10, 1 ); }
		if ( 'entry' === $drift ) { $GLOBALS['wp_filter']['shutdown']->callbacks[10][$id]['accepted_args'] = 0; }
		if ( 'registry' === $drift ) { $GLOBALS['wp_filter']['shutdown'] = clone $GLOBALS['wp_filter']['shutdown']; }
		if ( 'profile' === $drift ) { $record['nonstreaming'] = false; abort_set( $l, 'manifest', [ $record ] ); }
		if ( 'source' === $drift ) { $sources = abort_get( $l, 'sources' ); $sources[BatchProcessingController::class] = str_repeat( '0', 64 ); abort_set( $l, 'sources', $sources ); }
		if ( 'binding' === $drift ) { abort_set( $l, 'receivers', [] ); }
		$l->cleanup(); abort_expect( abort_present( $replacement ?: $cb ) ); abort_failed_driver( $d, $handle );
	};
}
foreach ( [ 'false-flag', 'wrong-hook', 'wrong-priority', 'wrong-arity', 'wrong-kind', 'wrong-receiver', 'wrong-source', 'missing-source', 'source-disagreement', 'missing-entry', 'duplicate-record', 'ambiguous-record', 'ambiguous-later-record', 'duplicate-receiver' ] as $bad ) {
	$cases['reject before grant: ' . $bad] = function () use ( $bad ) {
		[ $l, $h, $d, $cb, $record ] = abort_fixture(); $records = [ $record ];
		$fields = [ 'false-flag' => [ 'skip_after_owned_abort', false ], 'wrong-hook' => [ 'hook', 'init' ], 'wrong-priority' => [ 'priority', 11 ],
			'wrong-arity' => [ 'accepted_args', 0 ], 'wrong-kind' => [ 'kind', 'method' ], 'wrong-receiver' => [ 'receiver_class', stdClass::class ], 'wrong-source' => [ 'sha256', str_repeat( '0', 64 ) ] ];
		if ( isset( $fields[$bad] ) ) { [ $key, $value ] = $fields[$bad]; $records[0][$key] = $value; }
		if ( 'missing-source' === $bad || 'source-disagreement' === $bad ) { $sources = abort_get( $l, 'sources' ); unset( $sources[BatchProcessingController::class] ); if ( 'source-disagreement' === $bad ) { $sources[BatchProcessingController::class] = str_repeat( '0', 64 ); } abort_set( $l, 'sources', $sources ); }
		if ( 'missing-entry' === $bad ) { remove_action( 'shutdown', $cb, 10 ); }
		if ( 'duplicate-record' === $bad ) { $records[] = $record; }
		if ( 'ambiguous-record' === $bad ) { $ordinary = $record; unset( $ordinary['skip_after_owned_abort'] ); array_unshift( $records, $ordinary ); }
		if ( 'ambiguous-later-record' === $bad ) { $ordinary = $record; unset( $ordinary['skip_after_owned_abort'] ); $records[] = $ordinary; }
		if ( 'duplicate-receiver' === $bad ) { new BatchProcessingController(); }
		abort_set( $l, 'manifest', $records ); abort_denied( fn() => $l->qualify_owned_storage_driver( $d ) );
		abort_expect( 'inactive' === abort_get( $d, 'owned_state' ) && null === abort_get( $d, 'owned_handle' ) && null === abort_get( $h, 'owned_storage' ) );
	};
}
foreach ( [ 'new', 'active', 'sealed', 'released', 'retired' ] as $state ) {
	$cases['passive discriminator false for storage ' . $state] = function () use ( $state ) {
		[ , $h, $d, , , $s ] = abort_grant( abort_fixture() ); abort_set( $s, 'state', $state ); abort_set( $s, 'failed', true );
		abort_expect( ! $s->has_aborted_owned_scope() && 'active' === abort_get( $d, 'owned_state' ) );
	};
}
$cases['abort without handle unavailable and retains maintenance'] = function () {
	[ $l, $h, $d, $cb, , $s ] = abort_grant( abort_fixture() ); abort_set( $s, 'handle', null ); abort_denied( fn() => $l->cleanup() );
	abort_expect( ! $h->has_aborted_owned_scope() && abort_present( $cb ) && $l->is_terminal() && 'active' === abort_get( $d, 'owned_state' ) );
};
$cases['storage abort cannot reinterpret clean driver release as failure'] = function () {
	[ $l, $h, $d, $cb ] = abort_grant( abort_fixture() ); abort_set( $d, 'owned_state', 'released' ); $l->cleanup();
	abort_expect( ! $h->has_aborted_owned_scope() && abort_present( $cb ) && 'released' === abort_get( $d, 'owned_state' ) );
};
$cases['unavailable passive driver evidence is false'] = function () {
	[ , $h, , , , $s ] = abort_grant( abort_fixture() ); $h->discard_owned_scope(); abort_set( $s, 'driver', new stdClass() );
	abort_expect( ! $h->has_aborted_owned_scope() );
};
$cases['original opaque handle refusal is false and driver stays failed'] = function () {
	[ , $h, $d, , , $s, $handle ] = abort_grant( abort_fixture() ); $h->discard_owned_scope(); abort_set( $s, 'handle', new stdClass() );
	abort_expect( ! $h->has_aborted_owned_scope() ); abort_failed_driver( $d, $handle );
};
$cases['retired storage retains native maintenance'] = function () {
	[ $l, $h, $d, $cb, , $s ] = abort_grant( abort_fixture() ); abort_set( $s, 'state', 'retired' ); $l->cleanup();
	abort_expect( ! $h->has_aborted_owned_scope() && abort_present( $cb ) && 'active' === abort_get( $d, 'owned_state' ) );
};
$cases['repeat qualification never adopts another native receiver'] = function () {
	[ $l, $h, $d, $cb ] = abort_fixture(); $l->qualify_owned_storage_driver( $d ); remove_action( 'shutdown', $cb, 10 ); new BatchProcessingController();
	abort_denied( fn() => $l->qualify_owned_storage_driver( $d ) );
	abort_expect( 'inactive' === abort_get( $d, 'owned_state' ) && null === abort_get( $h, 'owned_storage' ) );
};
$failures = [];
foreach ( $cases as $name => $case ) { try { $case(); } catch ( Throwable $error ) { $failures[$name] = get_class( $error ) . ': ' . $error->getMessage() . ' at ' . $error->getFile() . ':' . $error->getLine(); } }
echo json_encode( [ 'suite' => 'abort-shutdown-maintenance', 'cases' => count( $cases ), 'failed' => $failures, 'skipped' => [], 'php' => PHP_VERSION,
	'native_source_pins' => $native, 'limits' => 'Native constructor/closure/dispatcher/driver and actual handler/storage/lifecycle; synthetic grant and logger/AS seams; no DB, site, HTTP or installed cohort acceptance.' ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n";
exit( $failures ? 1 : 0 );
