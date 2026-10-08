<?php
/** Real graphql-php + WPGraphQL instrumentation/mutation hooks. Recording handler
 * and synthetic callbacks: checkout origin rejects here; genuine lower-name default
 * factory/native TypeRegistry registration belongs to the 36 origin contracts. */
error_reporting( E_ALL ); ini_set( 'display_errors', '0' ); ini_set( 'log_errors', '0' );
$graphql_root = rtrim( getenv( 'WL_WPGRAPHQL_SOURCE' ) ?: '', '/' );
$plugin_root = rtrim( getenv( 'WL_WOOGRAPHQL_SOURCE' ) ?: dirname( __DIR__, 2 ), '/' );
foreach ( [ $graphql_root . '/vendor/autoload.php', $graphql_root . '/src/Utils/InstrumentSchema.php', $graphql_root . '/src/Type/WPMutationType.php', $plugin_root . '/includes/utils/class-cart-session-operation.php' ] as $file ) {
	if ( ! is_file( $file ) ) { fwrite( STDERR, "Required source unavailable; set WL_WPGRAPHQL_SOURCE and WL_WOOGRAPHQL_SOURCE.\n" ); exit( 2 ); }
}
require __DIR__ . '/session-operation/bootstrap.php';
require $graphql_root . '/vendor/autoload.php';
require $graphql_root . '/src/Utils/InstrumentSchema.php';
require $graphql_root . '/src/Type/WPMutationType.php';
require $plugin_root . '/includes/data/mutation/class-checkout-mutation.php';
require $plugin_root . '/includes/utils/class-cart-session-error.php';
require $plugin_root . '/includes/utils/class-cart-session-operation.php';
$headless_root = rtrim(getenv('WL_HEADLESS_LOGIN_SOURCE') ?: '', '/');
if ($headless_root && is_file($headless_root . '/vendor/autoload.php')) {
	require $headless_root . '/vendor/autoload.php';
	$pins = json_decode(file_get_contents(__DIR__ . '/session-operation/provider-source-pins.json'), true);
	if (getenv('WL_PROVIDER_OMIT_PIN')) { unset($pins['WPGraphQL\\Login\\Auth\\OAuthFlow']); }
	if (getenv('WL_PROVIDER_BAD_PIN')) { $pins['WPGraphQL\\Login\\Auth\\OAuthFlow'] = str_repeat('0', 64); }
	define('WOOGRAPHQL_CART_SESSION_SOURCE_COHORT', $pins);
}
require __DIR__ . '/session-operation/fixture.php';
require __DIR__ . '/session-operation/cases.php';
$failures = 0;
foreach ( operation_cases() as $name => $callback ) {
	if (getenv('WL_PROVIDER_CASE') && getenv('WL_PROVIDER_CASE') !== $name) { continue; }
	ob_start();
	try { $callback(); $ok = true; } catch ( Throwable $error ) { $ok = false; }
	ob_end_clean();
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $name . PHP_EOL;
	if ( ! $ok ) { ++$failures; }
}
echo 'Failures: ' . $failures . PHP_EOL;
exit( $failures ? 1 : 0 );
