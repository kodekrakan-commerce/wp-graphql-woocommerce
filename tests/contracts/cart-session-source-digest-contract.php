<?php
/** Actual lifecycle/WP_Hook source checks with disposable PHP files and a native
 * hash_file/realpath forwarding counters. PHP bytes are immutable per Lifecycle request.
 * Handler/operation objects are explicit seams;
 * no WordPress bootstrap, DB, order, HTTP or installed-cohort qualification. */
namespace WPGraphQL\WooCommerce\Utils {
	function realpath( $filename ): string|false {
		$GLOBALS['digest_realpaths'][ $filename ] = ( $GLOBALS['digest_realpaths'][ $filename ] ?? 0 ) + 1;
		return \realpath( $filename );
	}
	function hash_file( $algorithm, $filename, $binary = false ): string|false {
		$GLOBALS['digest_reads'][ $filename ] = ( $GLOBALS['digest_reads'][ $filename ] ?? 0 ) + 1;
		return \hash_file( $algorithm, $filename, $binary );
	}
	final class QL_Session_Handler {
		public $operation;
		public function has_cart_quote_invocation(): bool { return true; }
		public function has_cart_coupon_invocation(): bool { return false; }
		public function protects_checkout_order(): bool { return false; }
		public function is_cart_operation_callback( $hook, $callback, $priority, $arguments ): bool {
			return $this->operation && 6 === $arguments && (
				( 'graphql_pre_mutate_and_get_payload' === $hook && (
					( PHP_INT_MIN === $priority && [ $this->operation, 'before_mutation' ] === $callback )
					|| ( PHP_INT_MAX === $priority && [ $this->operation, 'capture_checkout_origin' ] === $callback ) ) )
				|| ( 'graphql_mutation_response' === $hook && 0 === $priority && [ $this->operation, 'mutation_response' ] === $callback ) );
		}
		public function add_prepared_session_header( $value ) { throw new \RuntimeException( 'Qualification must not execute callbacks' ); }
	}
	final class Cart_Session_Operation {
		public function before_mutation() { throw new \RuntimeException( 'Qualification must not execute callbacks' ); }
		public function capture_checkout_origin() { throw new \RuntimeException( 'Qualification must not execute callbacks' ); }
		public function mutation_response() { throw new \RuntimeException( 'Qualification must not execute callbacks' ); }
	}
}
namespace {
	error_reporting( E_ALL );
	$wp = rtrim( getenv( 'WL_WORDPRESS_SOURCE' ) ?: '', '/' );
	$gql = rtrim( getenv( 'WL_WPGRAPHQL_SOURCE' ) ?: '', '/' );
	$hook_file = $wp . '/wp-includes/class-wp-hook.php';
	if ( ! is_file( $wp . '/wp-includes/plugin.php' ) || ! is_file( $gql . '/vendor/autoload.php' )
		|| ! hash_equals( 'b839c0e5672246bca8db1ab781ec8835f7732f253c375a237cbf6ec536e8d12e', hash_file( 'sha256', $hook_file ) ) ) {
		fwrite( STDERR, "Selected WordPress dispatcher and WPGraphQL bundled classes required.\n" ); exit( 2 );
	}
	require $wp . '/wp-includes/plugin.php';
	require $gql . '/vendor/autoload.php';
	$owner = dirname( __DIR__, 2 );
	require $owner . '/includes/utils/class-cart-session-error.php';
	require $owner . '/includes/utils/class-cart-session-method-count.php';
	require $owner . '/includes/utils/class-cart-session-hydration.php';
	require $owner . '/includes/utils/class-cart-session-http-boundary.php';
	require getenv( 'WL_LIFECYCLE_TEST_SOURCE' ) ?: $owner . '/includes/utils/class-cart-session-lifecycle.php';
	use WPGraphQL\WooCommerce\Utils\Cart_Session_Error;
	use WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle;
	use WPGraphQL\WooCommerce\Utils\QL_Session_Handler;

	$dir = tempnam( sys_get_temp_dir(), 'wl-digest-' ); unlink( $dir ); mkdir( $dir, 0700 );
	$file = $dir . '/callbacks.php';
	$original = "<?php\nfunction wl_digest_alpha(\$value) { throw new RuntimeException('Never execute'); }\nfunction wl_digest_beta(\$value) { throw new RuntimeException('Never execute'); }\n// source AAA\n";
	file_put_contents( $file, $original ); chmod( $file, 0600 ); require $file;
	$autoloaders = []; $cases = []; $skipped = []; $failures = [];
	function digest_expect( $ok, $message = 'Digest contract assertion failed' ): void { if ( ! $ok ) { throw new RuntimeException( $message ); } }
	function digest_set( $object, $property, $value ): void { ( new ReflectionProperty( $object, $property ) )->setValue( $object, $value ); }
	function digest_call( $object, $method, ...$arguments ) { return ( new ReflectionMethod( $object, $method ) )->invoke( $object, ...$arguments ); }
	function digest_denied( callable $action ): void {
		try { $action(); } catch ( Cart_Session_Error $error ) {
			digest_expect( [ 'code' => Cart_Session_Error::UNAVAILABLE ] === $error->getExtensions() ); return;
		}
		throw new RuntimeException( 'Expected source/cohort rejection' );
	}
	function digest_record( string $function, int $priority = 10 ): array {
		global $file;
		return [ 'hook' => 'graphql_mutation_input', 'priority' => $priority, 'accepted_args' => 1, 'kind' => 'function',
			'function' => $function, 'sha256' => hash_file( 'sha256', $file ), 'stable_registry' => true, 'nonstreaming' => true ];
	}
	function digest_fixture( array $records = [] ): Cart_Session_Lifecycle {
		global $hook_file;
		$GLOBALS['wp_filter'] = []; $GLOBALS['wp_actions'] = []; $GLOBALS['wp_current_filter'] = []; $_POST = [];
		$lifecycle = new Cart_Session_Lifecycle( new QL_Session_Handler(), 'woocommerce-session', [] );
		digest_set( $lifecycle, 'sources', [ 'WP_Hook' => hash_file( 'sha256', $hook_file ) ] );
		digest_set( $lifecycle, 'manifest', $records );
		foreach ( $records as $record ) {
			$callback = 'method' === $record['kind'] ? [ $record['class'], $record['method'] ] : $record['function'];
			add_filter( $record['hook'], $callback, $record['priority'], $record['accepted_args'] );
		}
		$GLOBALS['digest_reads'] = []; $GLOBALS['digest_realpaths'] = []; return $lifecycle;
	}
	function digest_reads( string $path ): int { return $GLOBALS['digest_reads'][ $path ] ?? 0; }
	function digest_realpaths( string $path ): int { return $GLOBALS['digest_realpaths'][ $path ] ?? 0; }
	function digest_loader( string $class, callable $action ): void {
		global $autoloaders;
		$loader = static function ( $requested ) use ( $class, $action ) { if ( $requested === $class ) { $action(); } };
		spl_autoload_register( $loader, true, true ); $autoloaders[] = $loader;
	}
	function digest_autoload_record( string $class, string $path, int $priority = 20 ): array {
		return [ 'hook' => 'graphql_mutation_input', 'priority' => $priority, 'accepted_args' => 1, 'kind' => 'method',
			'class' => $class, 'method' => 'callback', 'instance' => false, 'sha256' => hash_file( 'sha256', $path ),
			'stable_registry' => true, 'nonstreaming' => true ];
	}
	function digest_class_file( string $class ): string {
		global $dir;
		$path = $dir . '/' . $class . '.php';
		file_put_contents( $path, '<?php final class ' . $class . ' { public static function callback($value) { throw new RuntimeException("Never execute"); } }' );
		chmod( $path, 0600 ); return $path;
	}

	foreach([null,'malformed'] as $pin){$cases['hydration missing or malformed pin rejects before autoload '.($pin??'missing')]=function()use($pin){
		$l=digest_fixture();$hydration=\WPGraphQL\WooCommerce\Utils\Cart_Session_Hydration::class;$sources=[$hydration=>hash_file('sha256',(new ReflectionClass($hydration))->getFileName())];if($pin!==null){$sources['WC_Cart']=$pin;}digest_set($l,'sources',$sources);$calls=0;digest_loader('WC_Cart',static function()use(&$calls){++$calls;throw new RuntimeException('Must not autoload');});digest_denied(fn()=>$l->qualify_cart_hydration_sources());digest_expect($calls===0);
	};}
	foreach(\WPGraphQL\WooCommerce\Utils\Cart_Session_Method_Count::READ_CALLBACK_HOOKS as $hook){
		$cases['reviewed configuration translation '.$hook]=function()use($hook){$record=digest_record('wl_digest_alpha');$record['hook']=$hook;$l=digest_fixture([$record]);$h=(new ReflectionProperty($l,'handler'))->getValue($l);$count=new \WPGraphQL\WooCommerce\Utils\Cart_Session_Method_Count($l,$h);digest_set($count,'running',true);digest_set($l,'shipping_count',$count);$l->assert_shipping_count_dependencies([$hook]);digest_set($count,'running',false);digest_denied(fn()=>$l->assert_shipping_count_dependencies([$hook]));};
		$cases['unreviewed configuration translation '.$hook]=function()use($hook){$l=digest_fixture();$h=(new ReflectionProperty($l,'handler'))->getValue($l);$count=new \WPGraphQL\WooCommerce\Utils\Cart_Session_Method_Count($l,$h);digest_set($count,'running',true);digest_set($l,'shipping_count',$count);$calls=0;add_filter($hook,static function($v)use(&$calls){++$calls;return $v;});digest_denied(fn()=>$l->assert_shipping_count_dependencies([$hook]));digest_expect($calls===0);};
	}

    function digest_configuration_fixture(array $records=[]): Cart_Session_Lifecycle {
        $l=digest_fixture($records);$h=(new ReflectionProperty($l,'handler'))->getValue($l);
        $count=new \WPGraphQL\WooCommerce\Utils\Cart_Session_Method_Count($l,$h);
        digest_set($count,'running',true);digest_set($l,'shipping_count',$count);
        add_filter('all',[$l,'guard_sanitizer_dispatch'],PHP_INT_MIN,1);
        return $l;
    }
    $cases['unfrozen passive configuration checks no unrelated source files']=function()use($file){$l=digest_configuration_fixture([digest_record('wl_digest_alpha')]);$l->assert_shipping_configuration_empty_dependency('pre_option');digest_expect(digest_reads($file)===0);};
    $cases['late passive configuration callback rejects without execution']=function(){$l=digest_configuration_fixture();$calls=0;add_filter('pre_option',static function($v)use(&$calls){++$calls;return $v;});digest_denied(fn()=>$l->assert_shipping_configuration_empty_dependency('pre_option'));digest_expect($calls===0);};
    $cases['changed all during configuration rejects without execution']=function(){$l=digest_configuration_fixture();$calls=0;add_filter('all',static function()use(&$calls){++$calls;});digest_denied(fn()=>$l->assert_shipping_configuration_empty_dependency('pre_option'));digest_expect($calls===0);};
    $cases['passive configuration retains declared empty dependency identity']=function(){$l=digest_configuration_fixture();digest_set($l,'empty_hooks',['declared_empty']);digest_set($l,'empty_hook_baseline',digest_call($l,'empty_hook_state'));add_filter('declared_empty',static fn($v)=>$v);digest_denied(fn()=>$l->assert_shipping_configuration_empty_dependency('pre_option'));};
    foreach(['gettext_woocommerce','add_option'] as $hook){$cases['configuration source drift refuses before '.$hook]=function()use($hook,$file,$original){$record=digest_record('wl_digest_alpha');$record['hook']=$hook;$l=digest_configuration_fixture([$record]);$l->assert_shipping_configuration_empty_dependency('pre_option');file_put_contents($file,str_replace('AAA','BBB',$original));digest_denied(function()use($l,$hook){if($hook==='add_option'){$l->assert_shipping_count_write_dependencies();}else{$l->assert_shipping_count_dependencies([$hook]);}});};}
	function digest_query_fixture(array $records=[],$freeze=true) {
		$l=digest_fixture($records);add_filter('all',[$l,'guard_sanitizer_dispatch'],PHP_INT_MIN,1);if($freeze){digest_call($l,'cohort',true);}$GLOBALS['digest_reads']=[];return $l;
	}
	$cases['frozen owner-only empty query dispatch does not hash unrelated callback files']=function()use($file){$l=digest_query_fixture([digest_record('wl_digest_alpha')]);apply_filters('pre_option',false);digest_expect(digest_reads($file)===0);};
	$cases['late query callback is rejected before execution']=function(){ $l=digest_query_fixture();$calls=0;add_filter('pre_option',static function($v)use(&$calls){++$calls;return $v;});digest_denied(fn()=>apply_filters('pre_option',false));digest_expect($calls===0);};
	$cases['changed all registry is rejected before foreign dispatch']=function(){ $l=digest_query_fixture();$calls=0;add_filter('all',static function()use(&$calls){++$calls;});digest_denied(fn()=>apply_filters('pre_option',false));digest_expect($calls===0);};
	$cases['query empty path still rejects unrelated frozen registry drift']=function(){ $l=digest_query_fixture([digest_record('wl_digest_alpha')]);remove_filter('graphql_mutation_input','wl_digest_alpha',10);digest_denied(fn()=>apply_filters('pre_option',false));};
	$cases['query empty path retains live absent-post predicate']=function(){ $record=digest_record('wl_digest_alpha');$record['requires_absent_post_keys']=['guarded'];$l=digest_query_fixture([$record]);$_POST['guarded']='present';digest_denied(fn()=>apply_filters('pre_option',false));};
	$cases['unfrozen empty query falls back to source checks']=function()use($file){$l=digest_query_fixture([digest_record('wl_digest_alpha')],false);apply_filters('pre_option',false);digest_expect(digest_reads($file)===1);};
	$cases['admitted foreign all retains full source check fallback']=function()use($file){$record=digest_record('wl_digest_alpha');$record['hook']='all';$l=digest_query_fixture([$record]);$l->guard_sanitizer_dispatch('pre_option');digest_expect(digest_reads($file)===0);};
	$cases['unrepresented passive query retains full registry fallback']=function()use($file){$l=digest_query_fixture([digest_record('wl_digest_alpha')]);apply_filters('pre_option',false);digest_expect(digest_reads($file)===0);remove_filter('graphql_mutation_input','wl_digest_alpha',10);digest_denied(fn()=>digest_call($l,'cohort',false));};

	$cases['duplicate callback file is hashed once per Lifecycle request across frozen scans'] = function () use ( $file, $hook_file ) {
		$l = digest_fixture( [ digest_record( 'wl_digest_alpha' ), digest_record( 'wl_digest_beta', 20 ) ] );
		digest_call( $l, 'cohort', true ); digest_expect( 1 === digest_reads( $file ) && 1 === digest_reads( $hook_file ) );
		digest_call( $l, 'cohort', false ); digest_expect( 1 === digest_reads( $file ) && 1 === digest_reads( $hook_file ) );
		digest_expect( 1 === digest_realpaths( $file ) && 1 === digest_realpaths( $hook_file ), 'Repeated source qualification canonicalized a successful exact path' );
	};
	$cases['every record still compares its own conflicting expected digest'] = function () use ( $file ) {
		$a = digest_record( 'wl_digest_alpha' ); $b = digest_record( 'wl_digest_beta', 20 ); $b['sha256'] = hash( 'sha256', 'different bytes' );
		$l = digest_fixture( [ $a, $b ] ); digest_denied( fn() => digest_call( $l, 'cohort', false ) );
		digest_expect( 1 === digest_reads( $file ) );
	};
	$cases['wrong candidate pin cannot poison a later matching descriptor for the same callback'] = function () use ( $file ) {
		$good = digest_record( 'wl_digest_alpha' ); $wrong = $good; $wrong['sha256'] = hash( 'sha256', 'wrong candidate' );
		$l = digest_fixture( [ $wrong, $good ] ); digest_call( $l, 'cohort', false ); digest_expect( 1 === digest_reads( $file ) );
	};
	$cases['a successful first record cannot admit an invalid expected-hash format on the next'] = function () {
		$a = digest_record( 'wl_digest_alpha' ); $b = digest_record( 'wl_digest_beta', 20 ); $b['sha256'] = 'invalid';
		$l = digest_fixture( [ $a, $b ] ); digest_denied( fn() => digest_call( $l, 'cohort', false ) );
	};
	$cases['owned handler and operation share raw request digests while every pin is compared'] = function () {
		$l = digest_fixture(); $handler = ( new ReflectionProperty( $l, 'handler' ) )->getValue( $l );
		$handler->operation = new \WPGraphQL\WooCommerce\Utils\Cart_Session_Operation();
		$sources = ( new ReflectionProperty( $l, 'sources' ) )->getValue( $l );
		foreach ( [ QL_Session_Handler::class, get_class( $handler->operation ) ] as $class ) { $sources[ $class ] = hash_file( 'sha256', __FILE__ ); }
		digest_set( $l, 'sources', $sources );
		add_filter( 'graphql_response_headers_to_send', [ $handler, 'add_prepared_session_header' ], 10, 1 );
		add_filter( 'graphql_pre_mutate_and_get_payload', [ $handler->operation, 'before_mutation' ], PHP_INT_MIN, 6 );
		add_filter( 'graphql_pre_mutate_and_get_payload', [ $handler->operation, 'capture_checkout_origin' ], PHP_INT_MAX, 6 );
		add_filter( 'graphql_mutation_response', [ $handler->operation, 'mutation_response' ], 0, 6 );
		digest_call( $l, 'cohort', false ); digest_expect( 1 === digest_reads( __FILE__ ) );
		digest_call( $l, 'cohort', false ); digest_expect( 1 === digest_reads( __FILE__ ) );
	};
	$cases['standalone source checks reuse raw digest after successful scan'] = function () use ( $file ) {
		$l = digest_fixture( [ digest_record( 'wl_digest_alpha' ) ] );
		$sources = ( new ReflectionProperty( $l, 'sources' ) )->getValue( $l ); $sources['function:wl_digest_alpha'] = hash_file( 'sha256', $file ); digest_set( $l, 'sources', $sources );
		digest_call( $l, 'cohort', false ); digest_call( $l, 'qualified_source', 'function:wl_digest_alpha' ); digest_call( $l, 'qualified_source', 'function:wl_digest_alpha' );
		digest_expect( 1 === digest_reads( $file ) );
	};
	$cases['standalone callback qualification reuses raw request digest'] = function () use ( $file ) {
		$l = digest_fixture( [ digest_record( 'wl_digest_alpha' ) ] );
		for ( $i = 0; $i < 2; ++$i ) { digest_expect( digest_call( $l, 'qualified_callback', 'graphql_mutation_input', 'wl_digest_alpha', 10, 1 ) ); }
		digest_expect( 1 === digest_reads( $file ) );
	};
	$cases['same-size drift is refused by a fresh request and not promised between ordinary callbacks'] = function () use ($file, $original) {
        $records=[digest_record('wl_digest_alpha'),digest_record('wl_digest_beta',20)];$l=digest_fixture($records);digest_call($l,'cohort',true);
        $mtime=filemtime($file);file_put_contents($file,str_replace('AAA','BBB',$original));touch($file,$mtime);clearstatcache(true,$file);
        digest_expect(strlen($original)===filesize($file)&&$mtime===filemtime($file));digest_call($l,'cohort',false);digest_expect(digest_reads($file)===1);
        $fresh=digest_fixture($records);digest_denied(fn()=>digest_call($fresh,'cohort',false));digest_expect(digest_reads($file)===1);
	};
	$cases['fresh request refuses removed source'] = function () use ($file) {
        $records=[digest_record('wl_digest_alpha')];$l=digest_fixture($records);digest_call($l,'cohort',false);unlink($file);clearstatcache(true,$file);
        $fresh=digest_fixture($records);digest_denied(fn()=>digest_call($fresh,'cohort',false));digest_expect(digest_reads($file)===1);
	};
	$cases['fresh request refuses unreadable source'] = function () use ($file,&$skipped) {
        $records=[digest_record('wl_digest_alpha')];$l=digest_fixture($records);digest_call($l,'cohort',false);chmod($file,0000);clearstatcache(true,$file);
        if(is_readable($file)){$skipped[]='unreadable source: host UID can read mode0000';return;}
        $fresh=digest_fixture($records);digest_denied(fn()=>digest_call($fresh,'cohort',false));digest_expect(digest_reads($file)===1);
	};
	$cases['fresh request refuses replaced source at same path'] = function () use ($file,$original) {
        $records=[digest_record('wl_digest_alpha')];$l=digest_fixture($records);digest_call($l,'cohort',false);unlink($file);
        file_put_contents($file,str_replace('AAA','CCC',$original));chmod($file,0600);clearstatcache(true,$file);
        $fresh=digest_fixture($records);digest_denied(fn()=>digest_call($fresh,'cohort',false));digest_expect(digest_reads($file)===1);
	};
	$cases['wrong successful raw digest remains unauthorised until a fresh request'] = function () use ($file,$original) {
        $records=[digest_record('wl_digest_alpha'),digest_record('wl_digest_beta',20)];$l=digest_fixture($records);
        file_put_contents($file,str_replace('AAA','BBB',$original));digest_denied(fn()=>digest_call($l,'cohort',false));
        file_put_contents($file,$original);digest_denied(fn()=>digest_call($l,'cohort',false));digest_expect(digest_reads($file)===1);
        $fresh=digest_fixture($records);digest_call($fresh,'cohort',false);digest_expect(digest_reads($file)===1);
	};
	$cases['POST absence is rechecked after a successful frozen pass even for null form input'] = function () use ( $file ) {
		$a = digest_record( 'wl_digest_alpha' ); $a['requires_absent_post_keys'] = [ 'express_checkout_type' ];
		$l = digest_fixture( [ $a ] ); digest_call( $l, 'cohort', true ); $_POST['express_checkout_type'] = null;
		digest_denied( fn() => digest_call( $l, 'cohort', false ) ); digest_expect( 1 === digest_reads( $file ) );
		$_POST = []; digest_call( $l, 'cohort', false ); digest_expect( 1 === digest_reads( $file ) );
	};
	$cases['distinct hard-link paths never share a digest identity'] = function () use ( $file, $dir ) {
		$alias = $dir . '/alias.php'; digest_expect( link( $file, $alias ) ); $l = digest_fixture(); $digests = [];
		$m = new ReflectionMethod( $l, 'source_digest' );
		$m->invokeArgs( $l, [ $file, &$digests ] ); $m->invokeArgs( $l, [ $alias, &$digests ] );
		digest_expect( 1 === digest_reads( $file ) && 1 === digest_reads( $alias ) && 2 === count( $digests ) ); unlink( $alias );
	};
	$cases['canonical aliases share bytes and each successful exact path resolves once'] = function () use ( $file, $dir ) {
		$canonical = realpath( $file ); digest_expect( is_string( $canonical ) );
		$alias = $dir . '/symlink.php'; digest_expect( symlink( $file, $alias ) ); $l = digest_fixture();
		$expected = hash_file( 'sha256', $file );
		try {
			foreach ( [ $alias, $canonical, $alias, $canonical ] as $path ) { digest_expect( $expected === digest_call( $l, 'source_digest', $path ) ); }
			digest_expect( 1 === digest_reads( $alias ) && 0 === digest_reads( $canonical ) );
			digest_expect( 1 === digest_realpaths( $alias ) && 0 === digest_realpaths( $canonical ) );
			// Resolve an unseen alias against an already memoized canonical source.
			$l = digest_fixture();
			foreach ( [ $canonical, $alias, $alias, $canonical ] as $path ) { digest_expect( $expected === digest_call( $l, 'source_digest', $path ) ); }
			digest_expect( 1 === digest_reads( $canonical ) && 0 === digest_reads( $alias ) );
			digest_expect( 1 === digest_realpaths( $canonical ) && 1 === digest_realpaths( $alias ) );
		} finally { unlink( $alias ); }
	};
	$cases['file wrappers retain uncached reads'] = function () use ( $file ) {
		$l = digest_fixture(); $digests = []; $m = new ReflectionMethod( $l, 'source_digest' ); $wrapper = 'file://' . $file;
		$m->invokeArgs( $l, [ $wrapper, &$digests ] ); $m->invokeArgs( $l, [ $wrapper, &$digests ] );
		digest_expect( 2 === digest_reads( $wrapper ) && [] === $digests && 0 === digest_realpaths( $wrapper ) );
	};
	$cases['failed native reads are never cached as success'] = function () use ( $dir ) {
		$l = digest_fixture(); $digests = []; $m = new ReflectionMethod( $l, 'source_digest' ); $missing = $dir . '/missing.php';
		for ( $i = 0; $i < 2; ++$i ) { digest_expect( false === $m->invokeArgs( $l, [ $missing, &$digests ] ) ); }
		digest_expect( 2 === digest_reads( $missing ) && [] === $digests && 2 === digest_realpaths( $missing ) );
	};
	foreach ( [ false, true ] as $throws ) {
		$cases['autoload clears before and after resolution including foreign ' . ( $throws ? 'throw' : 'return' )] = function () use ( $file, $throws ) {
			$l = digest_fixture(); $class = $throws ? 'WlDigestLoaderThrow' : 'WlDigestLoaderReturn'; $path = digest_class_file( $class ); $digests = [ $file => 'previous digest' ];
			$m = new ReflectionMethod( $l, 'source_digest' );
            $m->invoke($l,$file);digest_expect((new ReflectionProperty($l,'source_digests'))->getValue($l)!==[]);
			digest_loader( $class, function () use ( &$digests, $m, $l, $file, $path, $throws ) {
				digest_expect( [] === $digests, 'Earlier digests crossed into autoloader' );
                digest_expect((new ReflectionProperty($l,'source_digests'))->getValue($l)===[], 'Request memo crossed into autoloader');
				$m->invokeArgs( $l, [ $file, &$digests ] ); digest_expect( isset( $digests[ $file ] ) );
				if ( $throws ) { throw new LogicException( 'Controlled autoloader failure' ); } require $path;
			} );
			try { ( new ReflectionMethod( $l, 'source_reflection' ) )->invokeArgs( $l, [ $class, &$digests, 'callback' ] ); digest_expect( ! $throws ); }
			catch ( LogicException $error ) { digest_expect( $throws ); }
			digest_expect( [] === $digests, 'Autoloader digests crossed into resumed scan' );
            digest_expect((new ReflectionProperty($l,'source_digests'))->getValue($l)===[], 'Request memo survived autoloader');
			$m->invoke( $l, $file );
			digest_expect( 3 === digest_reads( $file ) && 3 === digest_realpaths( $file ), 'Autoload did not invalidate exact path before and after resolution' );
		};
	}
    $cases['new autoloaded class still requires its correct expected source pin'] = function () {
        $l=digest_fixture();$class='WlDigestWrongClassPin';$path=digest_class_file($class);$calls=0;
        $sources=(new ReflectionProperty($l,'sources'))->getValue($l);$sources[$class]=str_repeat('0',64);digest_set($l,'sources',$sources);
        digest_loader($class,static function()use($path,&$calls){++$calls;require $path;});
        digest_denied(fn()=>digest_call($l,'qualified_source',$class));digest_expect($calls===1&&digest_reads($path)===1);
    };
    // Invoke the actual private include boundary with controlled literal helper
    // files; native include selection/source admission remains the caller's job.
    foreach([false,true] as $freeze){$cases['literal include invalidates raw request memo '.(int)$freeze]=function()use($file,$freeze){
        $l=digest_fixture([digest_record('wl_digest_alpha')]);digest_call($l,'cohort',$freeze);digest_expect(digest_reads($file)===1);
        $path=digest_class_file($freeze?'WlDigestFrozenInclude':'WlDigestUnfrozenInclude');digest_call($l,'include_source',$path);
        digest_expect(digest_call($l,'qualified_callback','graphql_mutation_input','wl_digest_alpha',10,1));digest_expect(digest_reads($file)===2&&digest_realpaths($file)===2);
    };}
	foreach ( [ false, true ] as $throws ) {
		$cases['literal include clears before and after foreign ' . ( $throws ? 'throw' : 'return' )] = function () use ( $file, $throws ) {
			$l = digest_fixture(); digest_call( $l, 'source_digest', $file );
			$path = digest_class_file( $throws ? 'WlDigestIncludeThrow' : 'WlDigestIncludeReturn' );
			file_put_contents( $path, '<?php ($GLOBALS["digest_include_probe"])();' );
			$GLOBALS['digest_include_probe'] = static function () use ( $l, $file, $throws ) {
				digest_expect( [] === ( new ReflectionProperty( $l, 'source_digests' ) )->getValue( $l ), 'Request memo crossed into literal include' );
				digest_call( $l, 'source_digest', $file );
				if ( $throws ) { throw new LogicException( 'Controlled include failure' ); }
			};
			try { digest_call( $l, 'include_source', $path ); digest_expect( ! $throws ); }
			catch ( LogicException $error ) { digest_expect( $throws ); }
			finally { unset( $GLOBALS['digest_include_probe'] ); }
			digest_expect( [] === ( new ReflectionProperty( $l, 'source_digests' ) )->getValue( $l ), 'Request memo survived literal include' );
			digest_call( $l, 'source_digest', $file );
			digest_expect( 3 === digest_reads( $file ) && 3 === digest_realpaths( $file ), 'Include did not invalidate exact path before and after execution' );
		};
	}
    $cases['literal include rechecks complete frozen registry before returning'] = function () {
        $l=digest_fixture([digest_record('wl_digest_alpha')]);digest_call($l,'cohort',true);$path=digest_class_file('WlDigestIncludeRegistry');
        file_put_contents($path,file_get_contents($path)."\nadd_filter('graphql_mutation_input',static fn(\$value)=>\$value,20,1);\n");
        digest_denied(fn()=>digest_call($l,'include_source',$path));
    };
	$cases['a real callback autoload invalidates a prior file digest before the next callback'] = function () use ( $file, $original ) {
		$class = 'WlDigestSourceDrift'; $path = digest_class_file( $class );
		$l = digest_fixture( [ digest_record( 'wl_digest_alpha' ), digest_autoload_record( $class, $path ), digest_record( 'wl_digest_beta', 30 ) ] );
		digest_loader( $class, function () use ( $file, $original, $path ) { require $path; file_put_contents( $file, str_replace( 'AAA', 'BBB', $original ) ); } );
		digest_denied( fn() => digest_call( $l, 'cohort', false ) ); digest_expect( 2 === digest_reads( $file ) );
	};
	$cases['a standalone class-source autoload cannot retain earlier or autoloader-populated digests'] = function () use ( $file ) {
		$l = digest_fixture(); $class = 'WlDigestQualifiedClass'; $path = digest_class_file( $class );
		$sources = ( new ReflectionProperty( $l, 'sources' ) )->getValue( $l ); $sources[ $class ] = hash_file( 'sha256', $path ); digest_set( $l, 'sources', $sources );
		$digests = [ $file => 'previous digest' ];
		digest_loader( $class, function () use ( &$digests, $file, $path ) { digest_expect( [] === $digests ); $digests[ $file ] = 'foreign digest'; require $path; } );
		( new ReflectionMethod( $l, 'qualified_source' ) )->invokeArgs( $l, [ $class, &$digests ] );
		digest_expect( ! isset( $digests[ $file ] ) && isset( $digests[ $path ] ) );
	};
	$cases['reentrant cohort observations use separate maps and resumed outer scan detects drift'] = function () use ( $file, $original ) {
		$inner = digest_fixture( [ digest_record( 'wl_digest_alpha' ) ] ); $inner_registry = $GLOBALS['wp_filter'];
		$class = 'WlDigestReentry'; $path = digest_class_file( $class );
		$outer = digest_fixture( [ digest_record( 'wl_digest_alpha' ), digest_autoload_record( $class, $path ), digest_record( 'wl_digest_beta', 30 ) ] );
		$outer_registry = $GLOBALS['wp_filter'];
		digest_loader( $class, function () use ( $inner, $inner_registry, $outer_registry, $file, $original, $path ) {
			$GLOBALS['wp_filter'] = $inner_registry;
			try { digest_call( $inner, 'cohort', false ); } finally { $GLOBALS['wp_filter'] = $outer_registry; }
			require $path; file_put_contents( $file, str_replace( 'AAA', 'BBB', $original ) );
		} );
		digest_denied( fn() => digest_call( $outer, 'cohort', false ) ); digest_expect( 3 === digest_reads( $file ) );
	};
	$cases['live POST predicates remain separate from digests within a scan across autoload'] = function () {
		$class = 'WlDigestPostDrift'; $path = digest_class_file( $class ); $beta = digest_record( 'wl_digest_beta', 30 ); $beta['requires_absent_post_keys'] = [ 'express_checkout_type' ];
		$l = digest_fixture( [ digest_record( 'wl_digest_alpha' ), digest_autoload_record( $class, $path ), $beta ] );
		digest_loader( $class, function () use ( $path ) { require $path; $_POST['express_checkout_type'] = null; } );
		digest_denied( fn() => digest_call( $l, 'cohort', false ) );
	};

	// Native missing/unreadable-file warnings are expected negatives, not synthetic digests.
	set_error_handler( static function ( $severity, $message ) use ( $dir ) { return E_WARNING === $severity && str_contains( $message, $dir ); } );
	try {
		foreach ( $cases as $name => $test ) {
			try { $test(); } catch ( Throwable $error ) { $failures[] = $name; fwrite( STDERR, 'FAIL ' . $name . ': ' . $error->getMessage() . "\n" ); }
			finally {
				foreach ( $autoloaders as $loader ) { spl_autoload_unregister( $loader ); } $autoloaders = [];
				if ( is_file( $file ) ) { chmod( $file, 0600 ); } file_put_contents( $file, $original ); chmod( $file, 0600 ); clearstatcache();
			}
		}
	} finally {
		restore_error_handler(); foreach ( glob( $dir . '/*' ) as $path ) { chmod( $path, 0600 ); unlink( $path ); } rmdir( $dir );
	}
	echo json_encode( [ 'suite' => 'request-local-source-digests', 'cases' => count( $cases ), 'passed' => count( $cases ) - count( $failures ) - count( $skipped ),
		'failed' => $failures, 'skipped' => $skipped, 'php' => PHP_VERSION,
		'limits' => 'Actual lifecycle/WP_Hook/native SHA256 and realpath forwarding counters; disposable callback/autoloader files and controlled handler/operation. Source digests are raw successful exact/canonical local-file hashes per Lifecycle request, every expected pin remains compared, and actual autoload/include invalidates them. Deployed PHP is assumed immutable between ordinary callbacks; file edits/removal/replacement are checked in fresh requests. No WordPress bootstrap, DB/order/HTTP or native latency attribution.' ], JSON_THROW_ON_ERROR ), "\n";
	exit( $failures ? 1 : 0 );
}
