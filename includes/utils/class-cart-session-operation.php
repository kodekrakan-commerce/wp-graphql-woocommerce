<?php
/** Bounded GraphQL account transitions, independent of cart identity. */
namespace WPGraphQL\WooCommerce\Utils;

use GraphQL\Error\ProvidesExtensions;
use GraphQL\Error\UserError;
use GraphQL\Executor\Values;
use GraphQL\Language\AST\FieldNode;
use GraphQL\Language\AST\FragmentSpreadNode;
use GraphQL\Language\AST\InlineFragmentNode;
use GraphQL\Language\Parser;
use GraphQL\Language\Printer;
use GraphQL\Type\Definition\AbstractType;
use GraphQL\Type\Definition\Directive;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\ResolveInfo;
use GraphQL\Type\Definition\Type;

/** Stable public error; no provider, credential or internal failure details. */
final class Cart_Session_Transition_Error extends UserError implements ProvidesExtensions {
	public function __construct() {
		parent::__construct( __( 'The account transition is not supported in this operation.', 'wp-graphql-woocommerce' ) );
	}
	public function getExtensions(): ?array {
		return [ 'code' => 'WL_CART_SESSION_TRANSITION_INVALID' ];
	}
}

/** One execution permits either ordinary cart work or one confined account transition. */
final class Cart_Session_Operation {
	private $handler;
    private bool $cart_query=false;
    private ?array $cart_coupon_occurrence=null;private int $cart_coupon_completed=0;
    private bool $cart_mutation_held=false;private bool $cart_mutation_preparation_pending=false;
    private ?string $account_preflight_digest=null;
    private $account_receiver=null;private $account_resolver=null;
    private array $cart_query_roots=[];
    private ?array $cart_quote_capture=null;
    private ?object $cart_quote_token=null;
    private array $cart_quote_seen=[];
    private ?array $cart_address_customer=null;
    private ?string $cart_mutation_name=null;private $cart_mutation_key;private ?array $cart_mutation_capture=null;private string $cart_mutation_state='absent';private ?object $cart_mutation_token=null;private ?array $cart_mutation_result=null;private ?array $cart_mutation_final_result=null;private bool $cart_mutation_payload_seen=false;private bool $cart_mutation_response_seen=false;private ?array $cart_mutation_cart_pending=null;private array $cart_mutation_carts=[];private ?object $cart_mutation_executor=null;private ?array $cart_quote_result=null;private ?array $cart_quote_pending_result=null;private ?array $cart_customer_pending=null;private array $cart_customer_seen=[];
	private $operation;
	private $schema;
	private $purpose;
	private $buy_now_name;
	private $buy_now_key;
	private $buy_now_info;
	private $buy_now_context;
	private $buy_now_invocation;
	private $buy_now_receiver;
	private $buy_now_state = 'absent';
	private $claim_key;
	private $claim_receiver;
	private $claim_info;
	private $claim_context;
	private $claim_input;
	private $claim_state = 'absent';
	private $login_claim_requested=false;
	private $login_receiver;
	private $login_input;
	private $login_state = 'absent';
	private $response_key;
	private $provider_login = false;
	private $provider_input;
	private $failed = false;
	private $completed_identity;
	private $starting_identity;
	private $checkout_state = 'absent';
	private $checkout_invocation;
	private $checkout_origin_attempted = false;
	private $checkout_field_info;
	private $checkout_field_context;
	private $checkout_seen_keys = [];
	private $checkout_eligible_key;
    private bool $ordinary_checkout_operation=false;
    private bool $ordinary_checkout_only=false;

	public function __construct( $handler ) {
		$this->handler = $handler;
		add_action( 'graphql_before_resolve_field', [ $this, 'before_field' ], PHP_INT_MIN, 8 );
        add_filter('graphql_mutation_payload',[$this,'capture_cart_mutation_payload'],PHP_INT_MAX,5);
        add_action('graphql_after_resolve_field',[$this,'after_cart_field'],PHP_INT_MAX,9);
        add_filter('customer_restricted_cap',[$this,'capture_cart_customer_constructor'],PHP_INT_MAX,1);
        add_filter('woocommerce_coupon_code',[$this,'cart_coupon_formatter_enter'],PHP_INT_MIN,1);
        add_filter('woocommerce_coupon_code',[$this,'cart_coupon_formatter_exit'],PHP_INT_MAX,1);
        foreach(['woocommerce_applied_coupon','woocommerce_removed_coupon'] as $hook){add_action($hook,[$this,'cart_coupon_action_enter'],PHP_INT_MIN,1);add_action($hook,[$this,'cart_coupon_action_exit'],PHP_INT_MAX,1);}
		add_action( 'graphql_execute_batch_queries', [ $this, 'reject_batch' ], PHP_INT_MIN, 1 );
		add_action( 'graphql_mutation_response', [ $this, 'mutation_response' ], 0, 6 );
		add_filter( 'graphql_pre_mutate_and_get_payload', [ $this, 'before_mutation' ], PHP_INT_MIN, 6 );
		add_filter( 'graphql_pre_mutate_and_get_payload', [ $this, 'capture_checkout_origin' ], PHP_INT_MAX, 6 );
		// Run last so another pre-resolution filter cannot revive the legacy token.
		add_filter( 'graphql_pre_resolve_field', [ $this, 'pre_resolve' ], PHP_INT_MAX, 9 );
	}

	private function reject() {
		$this->failed = true;
		$this->checkout_state = 'failed';
		$this->checkout_invocation = null;
		$this->buy_now_invocation = null; $this->buy_now_state = 'failed';
		$this->checkout_field_info = null; $this->checkout_field_context = null;
		$this->handler->reject_cart_operation();
		throw new Cart_Session_Transition_Error();
	}

	public function reject_batch( $queries ) {
		if ( $this->handler->is_graphql_session() ) {
			$this->reject();
		}
	}

	/** WPGraphQL InstrumentSchema passes all eight arguments here. */
	public function before_field( $source, $args, $context, $info, $resolver, $type_name, $field_key, $field ) {
		if ( ! $this->handler->is_graphql_session() ) {
			return;
		}
		if ( $this->failed || ! $info instanceof ResolveInfo ) {
			$this->reject();
		}
		if ( null === $this->operation ) {
			$this->inspect_operation( $info );
			$this->handler->assert_session_ready();
            if($this->cart_mutation_held){$this->reject();}
			$this->starting_identity = (int) get_current_user_id();
                if($this->cart_mutation_name!==null&&$info->fieldName===$this->cart_mutation_name){$this->capture_cart_mutation_field($source,$args,$context,$info,$resolver,$type_name,$field_key,$field);}
			if ( null !== $this->purpose ) {
				$this->handler->detach_for_auth();
			} else {
                if($this->cart_mutation_name!==null&&$this->cart_mutation_capture===null){$this->cart_mutation_preparation_pending=true;}else{
                $selected=$this->selects_customer_token($info);
                if($this->ordinary_checkout_operation){$this->handler->defer_pending_checkout_preparation($this,$selected,$this->ordinary_checkout_only);}
                $this->handler->prepare_session_token();
                if($selected){$this->handler->prepare_customer_session_token();}
                $this->handler->complete_session_preparation();}
			}
		}
		if ( $this->operation !== $info->operation || $this->schema !== $info->schema ) {
			$this->reject();
		}
		if ( null !== $this->purpose ) {
			if ( ! $this->handler->is_auth_detached() || ! $this->permits_field( $info ) ) {
				$this->reject();
			}
			if ( null !== $this->completed_identity && $this->completed_identity !== (int) get_current_user_id() ) {
				$this->reject();
			}
		} else {
			$this->handler->assert_session_ready();
		}
        if($this->cart_mutation_name!==null&&$this->cart_mutation_capture===null&&$info->path===[$this->cart_mutation_key]&&$info->fieldName===$this->cart_mutation_name){$this->capture_cart_mutation_field($source,$args,$context,$info,$resolver,$type_name,$field_key,$field);if($this->cart_mutation_preparation_pending){$this->handler->prepare_session_token();if($this->selects_customer_token($info)){$this->handler->prepare_customer_session_token();}$this->handler->complete_session_preparation();$this->cart_mutation_preparation_pending=false;}}
        if($this->cart_mutation_name!==null&&count($info->path)===2&&$info->path[0]===$this->cart_mutation_key&&$info->fieldName==='customer'){$this->capture_cart_customer_field($source,$args,$context,$info,$resolver,$type_name,$field_key,$field);}
        if($this->cart_mutation_name!==null&&count($info->path)===2&&$info->path[0]===$this->cart_mutation_key&&$info->fieldName==='cart'){$this->capture_mutation_cart_field($source,$args,$context,$info,$resolver,$type_name,$field_key,$field);}
        if($this->cart_mutation_name!==null&&$info->parentType===$this->schema->getType('Cart')&&in_array($info->fieldName,['total','availableShippingMethods','chosenShippingMethods','needsShippingAddress'],true)&&$this->cart_query_factory($info)===null){$this->reject();}
        if($this->cart_query||$this->cart_mutation_name!==null){$this->capture_cart_query($source,$args,$context,$info,$resolver,$type_name,$field_key,$field);}
        if($info->fieldName==='checkout'&&count($info->path)===1&&$this->checkout_eligible_key===$info->path[0]&&$resolver instanceof \Closure){
            $native=new \ReflectionFunction($resolver);$factory=new \ReflectionMethod(\WPGraphQL\Type\WPMutationType::class,'get_resolver');$receiver=$native->getClosureThis();
            if($receiver instanceof \WPGraphQL\Type\WPMutationType&&get_class($receiver)===\WPGraphQL\Type\WPMutationType::class&&$native->getFileName()===$factory->getFileName()&&$native->getStartLine()===$factory->getStartLine()+1&&$native->getClosureScopeClass()?->getName()===\WPGraphQL\Type\WPMutationType::class){$this->account_receiver=$receiver;$this->account_resolver=$resolver;}
        }
		if (1 === count($info->path) && (($this->claim_key !== null && $info->fieldName === 'prepareGuestCartClaim') || ($this->purpose === 'login' && ($this->provider_login || $this->login_claim_requested) && $info->fieldName === 'login'))) {
			if (!$resolver instanceof \Closure) { $this->reject(); }
			$r = new \ReflectionFunction($resolver); $receiver = $r->getClosureThis();
			$f = new \ReflectionMethod(\WPGraphQL\Type\WPMutationType::class, 'get_resolver');
			if (!$receiver instanceof \WPGraphQL\Type\WPMutationType || get_class($receiver) !== \WPGraphQL\Type\WPMutationType::class
				|| $r->getFileName() !== $f->getFileName() || $r->getStartLine() !== $f->getStartLine()+1 || $r->getClosureScopeClass()?->getName() !== \WPGraphQL\Type\WPMutationType::class) { $this->reject(); }
			if ($this->purpose === 'login') { if ($this->login_receiver !== null) { $this->reject(); } $this->login_receiver = $receiver; }
			else { if ($this->claim_receiver !== null) { $this->reject(); } $this->claim_receiver=$receiver; $this->claim_info=$info; $this->claim_context=$context; }
		}
		if ( null !== $this->buy_now_name && 1 === count( $info->path ) && '__typename' !== $info->fieldName ) {
			if ( $info->fieldName !== $this->buy_now_name || $info->path[0] !== $this->buy_now_key || 'absent' !== $this->buy_now_state ) { $this->reject(); }
			if ( ! $resolver instanceof \Closure ) { $this->reject(); }
			$reflection = new \ReflectionFunction( $resolver );
			$receiver = $reflection->getClosureThis();
			$factory = new \ReflectionMethod( \WPGraphQL\Type\WPMutationType::class, 'get_resolver' );
			if ( ! $receiver instanceof \WPGraphQL\Type\WPMutationType || get_class( $receiver ) !== \WPGraphQL\Type\WPMutationType::class
				|| $reflection->getFileName() !== $factory->getFileName() || $reflection->getStartLine() !== $factory->getStartLine() + 1
				|| $reflection->getClosureScopeClass()?->getName() !== \WPGraphQL\Type\WPMutationType::class ) { $this->reject(); }
			$this->buy_now_receiver = $receiver; $this->buy_now_info = $info; $this->buy_now_context = $context;
		}
		if ( 'checkout' === $info->fieldName && $info->parentType === $info->schema->getMutationType() && 1 === count( $info->path ) ) {
			if ( null !== $this->checkout_invocation ) { $this->reject(); }
			$this->checkout_field_info = $info;
			$this->checkout_field_context = $context;
		}
	}

	/** Inspect final filtered input before any pre-mutation filter or mutation callback. */
	public function before_mutation( $pre, $mutation_name, $callback, $input, $context, $info ) {
		if ( ! $this->handler->is_graphql_session() ) {
			return $pre;
		}
		// WPGraphQL's hook carries the configured mutation name (e.g. checkout or Login), while
		// its actual root field is lcfirst($mutation_name), including Headless Login.
		$name = is_string( $mutation_name ) ? lcfirst( $mutation_name ) : null;
		if ( $this->failed || ! $info instanceof ResolveInfo || $this->operation !== $info->operation
			|| $this->schema !== $info->schema || 1 !== count( $info->path )
			|| $info->parentType !== $info->schema->getMutationType() || $name !== $info->fieldName
			|| ! is_array( $input ) || $this->starting_identity !== (int) get_current_user_id() ) {
			$this->reject();
		}
		if ( null !== $this->purpose ) {
			if ( $name !== $this->purpose || ! $this->handler->is_auth_detached()
				|| ! $this->permits_field( $info ) || null !== $this->completed_identity
				|| ( 'login' === $name && ! $this->provider_login && 'password' !== ( $input['provider'] ?? null ) ) ) {
				$this->reject();
			}
			if ( $this->provider_login ) {
				if ( null !== $pre || $input !== $this->provider_input ) { $this->reject(); }
				$this->assert_provider_shape( $info );
				$this->assert_provider_entry( $callback );
			}
			if ( 'refreshToken' === $name ) {
				if ( null !== $pre || ! isset( $input['refreshToken'] ) || ! is_string( $input['refreshToken'] ) ) { $this->reject(); }
				$this->assert_refresh_entry( $callback );
			}
		} else {
			$this->assert_ordinary_input( $name, $input );
			$this->handler->assert_session_ready();
		}
		return $pre;
	}

	/** Only the reviewed installed native refresh factory may change identity here. */
	private function assert_refresh_entry( $entry ): void {
		try {
			if ( ! $entry instanceof \Closure ) { $this->reject(); }
			$class = \WPGraphQL\Login\Mutation\RefreshToken::class;
			$sources = defined( 'WOOGRAPHQL_CART_SESSION_SOURCE_COHORT' ) ? WOOGRAPHQL_CART_SESSION_SOURCE_COHORT : null;
			foreach ( [ $class, \WPGraphQL\Login\Auth\TokenManager::class, \WPGraphQL\Login\Auth\User::class,
				\WPGraphQL\Login\Utils\Utils::class, \WPGraphQL\Login\Vendor\Firebase\JWT\JWT::class,
				\WPGraphQL\Login\Vendor\Firebase\JWT\Key::class ] as $source ) {
				$expected = is_array( $sources ) ? ( $sources[ $source ] ?? null ) : null;
				$file = ( new \ReflectionClass( $source ) )->getFileName();
				if ( ! is_string( $expected ) || ! preg_match( '/\A[a-f0-9]{64}\z/D', $expected )
					|| ! $file || ! hash_equals( $expected, hash_file( 'sha256', $file ) ) ) { $this->reject(); }
			}
			$reflection = new \ReflectionFunction( $entry );
			$factory = new \ReflectionMethod( $class, 'mutate_and_get_payload' );
			if ( ! $reflection->isStatic() || null !== $reflection->getClosureThis()
				|| ( $reflection->getClosureScopeClass() ? $reflection->getClosureScopeClass()->getName() : null ) !== $class
				|| $factory->getDeclaringClass()->getName() !== $class
				|| $reflection->getFileName() !== $factory->getFileName()
				|| $reflection->getStartLine() !== $factory->getStartLine() + 1 || $reflection->getEndLine() !== $factory->getEndLine() - 1
				|| [] !== $reflection->getStaticVariables() ) { $this->reject(); }
		} catch ( \Throwable $error ) { $this->reject(); }
	}

	/** Interim holds also apply after trusted extensions finish filtering input. */
	private function assert_ordinary_input( $name, array $input ) {
		if ( in_array( $name, [ 'registerCustomer', 'registerUser', 'createAccount', 'forgetSession' ], true ) ) {
			$this->reject();
		}
		if ( 'checkout' === $name && 0 === (int) get_current_user_id() && ! empty( $input['account'] )
			&& null === $this->checkout_eligible_key ) { $this->reject(); }
	}

	/** Copy only scalar/array input: no object, reference or caller policy authority. */
	private function checkout_value( $value, $depth = 0 ) {
		if ( $depth > 32 || ( ! is_array( $value ) && ! is_scalar( $value ) && null !== $value ) ) { $this->reject(); }
		if ( ! is_array( $value ) ) { return $value; }
		$result = [];
		foreach ( $value as $key => $child ) { $result[ $key ] = $this->checkout_value( $child, $depth + 1 ); }
		return $result;
	}

	/** The pinned default factory supplies the sole static self-reference. */
	private function assert_checkout_entry( $entry ): void {
		if ( ! $entry instanceof \Closure ) { $this->reject(); }
		$reflection = new \ReflectionFunction( $entry );
		$factory = new \ReflectionMethod( \WPGraphQL\WooCommerce\Mutation\Checkout::class, 'mutate_and_get_payload' );
		$variables = $reflection->getStaticVariables();
		if ( ! $reflection->isStatic() || null !== $reflection->getClosureThis()
			|| ( $reflection->getClosureScopeClass() ? $reflection->getClosureScopeClass()->getName() : null ) !== \WPGraphQL\WooCommerce\Mutation\Checkout::class
			|| $reflection->getFileName() !== $factory->getFileName()
			|| $reflection->getStartLine() !== $factory->getStartLine() + 1 || $reflection->getEndLine() !== $factory->getEndLine() - 2
			|| [ 'entry' ] !== array_keys( $variables ) || $variables['entry'] !== $entry ) { $this->reject(); }
	}

	/** Compare-only terminal observation, never return a permit or invoke a callback. */
	public function capture_checkout_origin( $pre, $name, $callback, $input, $context, $info ) {
        if($this->cart_mutation_name!==null&&$name===$this->cart_mutation_name){return $this->capture_cart_mutation_origin($pre,$name,$callback,$input,$context,$info);}
		if ($this->handler->is_graphql_session() && is_string($name) && 'login' === lcfirst($name)) {
			$this->before_mutation($pre,$name,$callback,$input,$context,$info);
			if (!$this->provider_login && !array_key_exists('guestCartClaim',$input) && !array_key_exists('accountRevision',$input)) { return $pre; }
			$this->assert_provider_entry($callback);
			$this->assert_native_receiver($this->login_receiver,$callback,$name);
			if ($pre !== null || $this->login_state !== 'absent') { $this->reject(); }
			$this->login_input=$this->checkout_value($input); $this->login_state='captured';
			return $pre;
		}
		if ($this->handler->is_graphql_session() && $name === 'prepareGuestCartClaim') {
			$this->checkout_boundary();
			if ($this->claim_key === null || $pre !== null || $this->claim_state !== 'absent' || $info !== $this->claim_info || $context !== $this->claim_context
				|| !is_array($input) || (int)get_current_user_id() !== 0 || $this->starting_identity !== 0) { $this->reject(); }
			$this->assert_native_receiver($this->claim_receiver,$callback,$name);
			$r=new \ReflectionFunction($callback); $f=new \ReflectionMethod(\WPGraphQL\WooCommerce\Mutation\Prepare_Guest_Cart_Claim::class,'mutate_and_get_payload');
			if (!$callback instanceof \Closure || $r->getFileName() !== $f->getFileName() || $r->getClosureScopeClass()?->getName() !== \WPGraphQL\WooCommerce\Mutation\Prepare_Guest_Cart_Claim::class
				|| !$r->isStatic() || $r->getClosureThis() !== null || $r->getStartLine() !== $f->getStartLine()+1 || $r->getStaticVariables() !== []) { $this->reject(); }
			$this->handler->qualify_login_claim_boundary(); $this->claim_input=$this->checkout_value($input); $this->claim_state='captured'; return $pre;
		}
		if ($this->handler->is_graphql_session() && is_string($name) && 'refreshToken' === lcfirst($name)) { return $this->before_mutation($pre,$name,$callback,$input,$context,$info); }
		if ( $this->handler->is_graphql_session() && in_array( $name, [ 'quoteBuyNow', 'createBuyNowOrder', 'resumeBuyNowOrder' ], true ) ) {
			return $this->capture_buy_now_origin( $pre, $name, $callback, $input, $context, $info );
		}
		if ( ! $this->handler->is_graphql_session() || 'checkout' !== $name ) { return $pre; }
		$this->checkout_boundary();
		if ( $this->failed || null !== $pre || ! $info instanceof ResolveInfo || ! is_array( $input )
			|| $info !== $this->checkout_field_info || $context !== $this->checkout_field_context
			|| $info->operation !== $this->operation || $info->schema !== $this->schema
			|| $info->parentType !== $info->schema->getMutationType() || 'checkout' !== $info->fieldName || 1 !== count( $info->path ) ) { $this->reject(); }
		$this->assert_checkout_entry( $callback );
		// Eligibility was derived once from the initial executable operation.
		$eligible = $this->checkout_eligible_key === $info->path[0];
		if ( null !== $this->checkout_invocation || isset( $this->checkout_seen_keys[ $info->path[0] ] ) || ( $eligible && $this->checkout_origin_attempted )
			|| in_array( $this->checkout_state, [ 'entered', 'creation_consumed', 'failed' ], true ) ) { $this->reject(); }
		if ( $eligible ) { $this->checkout_origin_attempted = true; }
		$this->checkout_seen_keys[ $info->path[0] ] = true;
		$this->checkout_invocation = [ 'callback'=>$callback, 'input'=>$this->checkout_value( $input ), 'context'=>$context,
			'info'=>$info, 'operation'=>$info->operation, 'schema'=>$info->schema, 'key'=>$info->path[0] ];
		$this->checkout_state = 'captured';
		return $pre;
	}

	private function checkout_binding( $context, $info ): bool {
		$record = $this->checkout_invocation;
		return is_array( $record ) && $info instanceof ResolveInfo && $record['context'] === $context && $record['info'] === $info
			&& $record['operation'] === $info->operation && $record['schema'] === $info->schema
			&& $record['key'] === ( $info->path[0] ?? null ) && 1 === count( $info->path ) && 'checkout' === $info->fieldName;
	}

	private function checkout_boundary(): void {
		try { $this->handler->assert_checkout_origin_boundary(); }
		catch ( \Throwable $error ) {
			$this->failed = true; $this->checkout_state = 'failed'; $this->checkout_invocation = null;
			$this->checkout_field_info = null; $this->checkout_field_context = null;
			throw $error;
		}
	}

	public function enter_checkout( $entry, $input, $context, $info ): void {
		$this->checkout_boundary();
		if ( $this->failed || 'captured' !== $this->checkout_state || ! $this->checkout_binding( $context, $info )
			|| $entry !== $this->checkout_invocation['callback'] || ! is_array( $input ) || $this->checkout_value( $input ) !== $this->checkout_invocation['input'] ) { $this->reject(); }
		$this->assert_checkout_entry( $entry );
		$this->checkout_state = 'entered';
	}

	public function consume_ordinary_checkout_origin($data,$context,$info): void {
		$this->checkout_boundary();
		if ($this->failed || 'entered'!==$this->checkout_state || !$this->checkout_binding($context,$info) || !is_array($data)) { $this->reject(); }
		$this->assert_checkout_entry($this->checkout_invocation['callback']);
		$this->checkout_value($data); $this->checkout_state='ordinary_consumed';
	}
 /** Compare the entered account invocation; this does not consume its creation origin. */
 public function assert_account_checkout_preflight(array $input,$context,$info): void {
  $this->checkout_boundary();
  if($this->failed||$this->checkout_state!=='entered'||!$this->checkout_binding($context,$info)||!$this->checkout_origin_attempted
   ||$this->checkout_eligible_key!==$this->checkout_invocation['key']||$this->checkout_value($input)!==$this->checkout_invocation['input']
   ||$this->starting_identity!==0||(int)get_current_user_id()!==0){$this->reject();}
  $this->assert_checkout_entry($this->checkout_invocation['callback']);
 }

	public function consume_checkout_creation_origin( $data, $context, $info ): void {
		$this->checkout_boundary();
		if ( $this->failed || 'entered' !== $this->checkout_state || ! $this->checkout_binding( $context, $info )
			|| $this->checkout_eligible_key !== $this->checkout_invocation['key'] || ! $this->checkout_origin_attempted || ! is_array( $data ) ) { $this->reject(); }
		$this->checkout_state = 'creation_consumed';
		$this->checkout_value( $data ); // Validate without retaining posted passwords.
	}

	/** Exception-safe wipe: no callbacks, errors, SQL or signing in finally. */
	public function leave_checkout( $context, $info ): void {
		if ( null === $this->checkout_invocation ) { $this->checkout_field_info = null; $this->checkout_field_context = null; return; }
		if ( ! $this->checkout_binding( $context, $info ) || ! in_array( $this->checkout_state, [ 'captured', 'entered', 'creation_consumed', 'ordinary_consumed' ], true ) ) {
			$this->failed = true; $this->checkout_state = 'failed';
		} else { $this->checkout_state = 'closed'; }
		$this->checkout_invocation = null;$this->account_preflight_digest=null;$this->account_receiver=null;$this->account_resolver=null;
		$this->checkout_field_info = null; $this->checkout_field_context = null;
	}

	private function buy_now_entry( $name ): string {
		return [ 'quoteBuyNow'=>'woonuxt_quote_buy_now', 'createBuyNowOrder'=>'woonuxt_create_buy_now_order', 'resumeBuyNowOrder'=>'woonuxt_resume_buy_now_order' ][$name];
	}
	private function capture_buy_now_origin( $pre, $name, $callback, $input, $context, $info ) {
		$this->checkout_boundary();
		if ( $this->failed || null !== $pre || $name !== $this->buy_now_name || 'absent' !== $this->buy_now_state
			|| $info !== $this->buy_now_info || $context !== $this->buy_now_context || ! is_array( $input )
			|| $callback !== $this->buy_now_entry( $name ) || $this->starting_identity !== (int) get_current_user_id() ) { $this->reject(); }
		if ( ! $this->buy_now_receiver ) { $this->reject(); }
		$config = ( new \ReflectionProperty( \WPGraphQL\Type\WPMutationType::class, 'config' ) )->getValue( $this->buy_now_receiver );
		$native_name = ( new \ReflectionProperty( \WPGraphQL\Type\WPMutationType::class, 'mutation_name' ) )->getValue( $this->buy_now_receiver );
		if ( $name !== $native_name || ! is_array( $config ) || ( $config['mutateAndGetPayload'] ?? null ) !== $callback ) { $this->reject(); }
		$this->handler->qualify_buy_now_entry( $callback );
		$this->buy_now_invocation = [ 'entry'=>$callback, 'input'=>$this->checkout_value( $input ), 'context'=>$context, 'info'=>$info ];
		$this->buy_now_state = 'captured';
		return $pre;
	}
	public function enter_buy_now( $entry, $input, $context, $info ): void {
		$this->checkout_boundary(); $r = $this->buy_now_invocation;
		if ( $this->failed || 'captured' !== $this->buy_now_state || ! is_array( $r ) || $entry !== $r['entry']
			|| $context !== $r['context'] || $info !== $r['info'] || ! $info instanceof ResolveInfo
			|| $info->operation !== $this->operation || $info->schema !== $this->schema || $info->path !== [ $this->buy_now_key ]
			|| $info->fieldName !== $this->buy_now_name || $info->parentType !== $info->schema->getMutationType()
			|| $this->starting_identity !== (int) get_current_user_id() || ! is_array( $input ) || $this->checkout_value( $input ) !== $r['input'] ) { $this->reject(); }
		$this->handler->qualify_buy_now_entry( $entry ); $this->buy_now_state = 'entered';
	}
	public function leave_buy_now(): void {
		if ( 'entered' !== $this->buy_now_state ) { $this->failed = true; $this->buy_now_state = 'failed'; }
		else { $this->buy_now_state = 'closed'; }
		$this->buy_now_invocation = null; $this->buy_now_info = null; $this->buy_now_context = null;
	}


    /** Hydration never establishes a new operation or borrows a query invocation. */
    public function assert_hydration_invocation(string $mode): void {
        $this->checkout_boundary();if($this->starting_identity!==(int)get_current_user_id()){$this->reject();}
        if($mode==='cart_quote'){
            if($this->cart_quote_token===null){$this->reject();}$this->assert_cart_quote($this->cart_quote_token);return;
        }
        if($mode==='checkout'){
            if(!in_array($this->checkout_state,['entered','ordinary_consumed'],true)||!$this->checkout_invocation){$this->reject();}
            $this->assert_checkout_entry($this->checkout_invocation['callback']);$owner='WPGraphQL\\WooCommerce\\Mutation\\Checkout';
        }elseif($mode==='claim'){
            if($this->claim_state!=='entered'||$this->claim_info?->operation!==$this->operation||$this->claim_info?->schema!==$this->schema){$this->reject();}
            $owner='WPGraphQL\\WooCommerce\\Mutation\\Prepare_Guest_Cart_Claim';
        }elseif($mode==='buy_now'){
            if($this->buy_now_state!=='entered'||!$this->buy_now_invocation){$this->reject();}
            $found=false;foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,48) as $f){if(($f['class']??null)===Cart_Session_Buy_Now::class&&($f['function']??null)==='with_cart'&&($f['object']??null)===$this->handler->get_buy_now()){$found=true;}}
            if(!$found){$this->reject();}return;
        }else{$this->reject();}
        $found=false;foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,48) as $f){if(($f['class']??null)===$owner&&str_contains($f['function']??'','{closure')){$found=true;}}
        if(!$found){$this->reject();}
    }
    /** Record only a digest of the actual completed preflight, never another password copy. */
    public function complete_account_preflight(array $data,array $input,$context,$info): void {
        $this->assert_account_checkout_preflight($input,$context,$info);$this->assert_account_receiver();$trace=debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,4);$handler=$trace[1]??[];$native=$trace[2]??[];$file=(new \ReflectionClass(\WPGraphQL\WooCommerce\Data\Mutation\Checkout_Mutation::class))->getFileName();
        if($this->account_preflight_digest!==null||($handler['class']??null)!==QL_Session_Handler::class||($handler['object']??null)!==$this->handler||($handler['function']??null)!=='prepare_packlink_account_preflight'||($handler['args']??null)!==[$data,$input,$context,$info]||($handler['file']??null)!==$file||($handler['line']??null)!==641||($native['class']??null)!==\WPGraphQL\WooCommerce\Data\Mutation\Checkout_Mutation::class||($native['function']??null)!=='process_checkout'||array_slice($native['args']??[],0,4)!==[$data,$input,$context,$info]){$this->reject();}
        $this->account_preflight_digest=hash('sha256',json_encode($this->checkout_value($data),JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES));
    }
    private function assert_account_receiver(): void {
        $r=$this->checkout_invocation;if(!$r||!$this->account_receiver||!$this->account_resolver){$this->reject();}$this->assert_native_receiver($this->account_receiver,$r['callback'],'checkout');
        $field=$r['info']->parentType->getField('checkout');$definition=$field->resolveFn;if(!$definition instanceof \Closure){$this->reject();}$reflection=new \ReflectionFunction($definition);$captures=$reflection->getStaticVariables();
        if($reflection->getFileName()!==(new \ReflectionClass('WPGraphQL\\Utils\\InstrumentSchema'))->getFileName()||$reflection->getStartLine()!==104||$reflection->getClosureThis()!==null||$reflection->getClosureScopeClass()?->getName()!=='WPGraphQL\\Utils\\InstrumentSchema'||$captures!==['field_resolver'=>$this->account_resolver,'type_name'=>$r['info']->parentType->name,'field_key'=>'checkout','field'=>$field]){$this->reject();}
    }
    public function is_account_checkout_calculation(): bool {
        return $this->account_preflight_digest!==null&&$this->starting_identity===0&&$this->checkout_eligible_key!==null&&$this->checkout_invocation!==null&&in_array($this->checkout_state,['entered','creation_consumed'],true)&&$this->handler->get_ordinary_checkout()===null;
    }
    /** Account calculation is separate from unchanged guest hydration authority. */
    public function account_calculation_origin(bool $adopted): array {
        $this->checkout_boundary();$r=$this->checkout_invocation;
        if($this->failed||!$r||$this->account_preflight_digest===null||$this->starting_identity!==0||$this->checkout_state!==($adopted?'creation_consumed':'entered')||$this->checkout_eligible_key!==$r['key']||!$this->checkout_binding($r['context'],$r['info'])||$r['operation']!==$this->operation||$r['schema']!==$this->schema){$this->reject();}
        $this->assert_checkout_entry($r['callback']);$this->assert_account_receiver();$class=\WPGraphQL\WooCommerce\Data\Mutation\Checkout_Mutation::class;$file=(new \ReflectionClass($class))->getFileName();$trace=debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,64);$calculation=null;
        foreach($trace as $i=>$f){if(($f['class']??null)==='WC_Cart'&&($f['function']??null)==='calculate_totals'&&($f['object']??null)===(\WC()->cart??null)){$calculation=$i;break;}}
        if($calculation===null){$this->reject();}$call=$trace[$calculation];$native=$trace[$calculation+1]??[];$process=$trace[$calculation+2]??[];$entry=$trace[$calculation+3]??[];$mutation=$trace[$calculation+4]??[];
        if(($call['file']??null)!==$file||($call['line']??null)!==($adopted?306:210)||($native['class']??null)!==$class||($native['function']??null)!==($adopted?'process_customer':'update_session')||($native['file']??null)!==$file||($native['line']??null)!==($adopted?711:670)||($process['class']??null)!==$class||($process['function']??null)!=='process_checkout'||($process['file']??null)!==(new \ReflectionClass(\WPGraphQL\WooCommerce\Mutation\Checkout::class))->getFileName()||($process['line']??null)!==183||($entry['class']??null)!==\WPGraphQL\WooCommerce\Mutation\Checkout::class||!str_contains($entry['function']??'','{closure')||($entry['args']??null)!==[$r['input'],$r['context'],$r['info']]||($entry['file']??null)!==(new \ReflectionClass(\WPGraphQL\Type\WPMutationType::class))->getFileName()||($entry['line']??null)!==243||($mutation['class']??null)!==\WPGraphQL\Type\WPMutationType::class||($mutation['object']??null)!==$this->account_receiver||!str_contains($mutation['function']??'','{closure')||count($mutation['args']??[])!==4||($mutation['args'][2]??null)!==$r['context']||($mutation['args'][3]??null)!==$r['info']){$this->reject();}
        $data=$this->checkout_value($process['args'][0]??null);
        if(!hash_equals($this->account_preflight_digest,hash('sha256',json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES)))||($process['args'][1]??null)!==$r['input']||($process['args'][2]??null)!==$r['context']||($process['args'][3]??null)!==$r['info']||($native['args']??null)!==($adopted?[$data,$r['context'],$r['info']]:[$data])){$this->reject();}
        return [$data,$r['context'],$r['info']];
    }

    /** Fixed native factories plus the source-owned MU address entry. */
    public const CART_MUTATIONS=[
        'addToCart'=>['WPGraphQL\\WooCommerce\\Mutation\\Cart_Add_Item',3,true],
        'updateItemQuantities'=>['WPGraphQL\\WooCommerce\\Mutation\\Cart_Update_Item_Quantities',3,true],
        'applyCoupon'=>['WPGraphQL\\WooCommerce\\Mutation\\Cart_Apply_Coupon',1,true],
        'removeCoupons'=>['WPGraphQL\\WooCommerce\\Mutation\\Cart_Remove_Coupons',1,false],
        'emptyCart'=>['WPGraphQL\\WooCommerce\\Mutation\\Cart_Empty',3,null],
        'updateShippingMethod'=>['WPGraphQL\\WooCommerce\\Mutation\\Cart_Update_Shipping_Method',1,true],
        'updateGuestAddress'=>['wl_guest_address_mutation_entry',1,true],
    ];
    private function cart_instrument($resolver,$type,$key,$field): void {
        if(!$field->resolveFn instanceof \Closure){$this->reject();}$r=new \ReflectionFunction($field->resolveFn);
        if($r->getFileName()!==(new \ReflectionClass('WPGraphQL\\Utils\\InstrumentSchema'))->getFileName()||$r->getStartLine()!==104||$r->getClosureThis()!==null||$r->getClosureScopeClass()?->getName()!=='WPGraphQL\\Utils\\InstrumentSchema'||$r->getNumberOfParameters()!==4||$r->getStaticVariables()!==['field_resolver'=>$resolver,'type_name'=>$type,'field_key'=>$key,'field'=>$field]){$this->reject();}
    }

    /** Compare the real native parent execution; array equality alone is not lineage. */
    private function cart_parent_execution($source,array $args,$context,ResolveInfo $info,$field): object {
        $class='GraphQL\\Executor\\ReferenceExecutor';$found=null;
        foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,64) as $frame){
            if(($frame['class']??null)!==$class||($frame['function']??null)!=='resolveFieldValueOrError'){continue;}
            $native=$frame['args']??[];$object=$frame['object']??null;
            if(!is_object($object)||get_class($object)!==$class||count($native)!==7||$native[0]!==$field||$native[1]!==$info->fieldNodes[0]||$native[2]!==$field->resolveFn||$native[4]!==$source||$native[5]!==$info||$native[6]!==$context){$this->reject();}
            $found=$object;break;
        }
        if($found===null||($this->cart_mutation_executor!==null&&$found!==$this->cart_mutation_executor)){$this->reject();}
        return $found;
    }
    private function cart_field_dispatch(string $hook,array $arguments,int $line): void {
        $file=(new \ReflectionClass('WPGraphQL\\Utils\\InstrumentSchema'))->getFileName();$trace=debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,64);$found=false;
        foreach($trace as $i=>$frame){if(($frame['function']??null)!=='do_action'||($frame['args'][0]??null)!==$hook){continue;}
            $native=$trace[$i+1]??[];
            if(($frame['file']??null)!==$file||($frame['line']??null)!==$line||($frame['args']??null)!==array_merge([$hook],$arguments)||($native['class']??null)!=='WPGraphQL\\Utils\\InstrumentSchema'||!str_contains($native['function']??'','{closure')||($native['file']??null)!==(new \ReflectionClass('GraphQL\\Executor\\ReferenceExecutor'))->getFileName()||($native['line']??null)!==749){$this->reject();}
            $found=true;break;
        }if(!$found){$this->reject();}
    }
    private function cart_payload_dispatch(string $hook,array $arguments,int $line,string $function): void {
        $c=$this->cart_mutation_boundary();$trace=debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,64);$found=false;
        foreach($trace as $i=>$frame){if(($frame['function']??null)!==$function||($frame['args'][0]??null)!==$hook){continue;}$native=$trace[$i+1]??[];
            if(($frame['file']??null)!==(new \ReflectionClass(\WPGraphQL\Type\WPMutationType::class))->getFileName()||($frame['line']??null)!==$line||($frame['args']??null)!==array_merge([$hook],$arguments)||($native['object']??null)!==$c['receiver']||($native['class']??null)!==\WPGraphQL\Type\WPMutationType::class||!str_contains($native['function']??'','{closure')||($native['args']??null)!==[null,$c['args'],$c['context'],$c['info']]){$this->reject();}$found=true;break;
        }if(!$found){$this->reject();}
    }
    private function cart_factory($callback): void {
        $map=self::CART_MUTATIONS[$this->cart_mutation_name]??null;if(!$map||!$callback instanceof \Closure){$this->reject();}$r=new \ReflectionFunction($callback);
        if($this->cart_mutation_name==='updateGuestAddress'){
            $f=new \ReflectionFunction('wl_guest_address_mutation_entry');
            if($r->isStatic()||$r->getClosureThis()!==null||$r->getClosureScopeClass()!==null||$r->getFileName()!==$f->getFileName()
                ||$r->getStartLine()!==$f->getStartLine()+1||$r->getEndLine()!==$f->getEndLine()-2||$r->getNumberOfParameters()!==1||$r->getStaticVariables()!==['entry'=>$callback]){$this->reject();}return;
        }
        $f=new \ReflectionMethod($map[0],'mutate_and_get_payload');
        if(!$r->isStatic()||$r->getClosureThis()!==null||$r->getClosureScopeClass()?->getName()!==$map[0]||$r->getFileName()!==$f->getFileName()||$r->getStartLine()!==$f->getStartLine()+1||$r->getEndLine()!==$f->getEndLine()-2||$r->getNumberOfParameters()!==$map[1]||$r->getStaticVariables()!==['entry'=>$callback]){$this->reject();}
    }
    private function capture_cart_mutation_field($source,array $args,$context,ResolveInfo $info,$resolver,$type,$key,$field): void {
        $this->handler->qualify_cart_mutation_sources();if(in_array($this->cart_mutation_name,['applyCoupon','removeCoupons'],true)){$this->handler->qualify_cart_coupon_sources();}
        if($this->cart_mutation_capture!==null||$source!==null||$info->fieldName!==$this->cart_mutation_name||$info->path!==[$this->cart_mutation_key]||$info->parentType!==$this->schema->getMutationType()||$field!==$info->parentType->getField($info->fieldName)||$type!==$info->parentType->name||$key!==$info->fieldName||!$resolver instanceof \Closure||$args!==Values::getArgumentValues($field,$info->fieldNodes[0],$info->variableValues)){$this->reject();}
        $this->cart_field_dispatch('graphql_before_resolve_field',[$source,$args,$context,$info,$resolver,$type,$key,$field],121);$this->cart_mutation_executor=$this->cart_parent_execution($source,$args,$context,$info,$field);
        $this->cart_instrument($resolver,$type,$key,$field);$r=new \ReflectionFunction($resolver);$f=new \ReflectionMethod(\WPGraphQL\Type\WPMutationType::class,'get_resolver');$receiver=$r->getClosureThis();
        if(!$receiver instanceof \WPGraphQL\Type\WPMutationType||get_class($receiver)!==\WPGraphQL\Type\WPMutationType::class||$r->getFileName()!==$f->getFileName()||$r->getStartLine()!==$f->getStartLine()+1||$r->getClosureScopeClass()?->getName()!==\WPGraphQL\Type\WPMutationType::class||$r->getStaticVariables()!==[]){$this->reject();}
        $config=(new \ReflectionProperty($receiver,'config'))->getValue($receiver);$callback=$config['mutateAndGetPayload']??null;$this->cart_factory($callback);$this->assert_native_receiver($receiver,$callback,$this->cart_mutation_name);
        $this->cart_mutation_capture=['source'=>$source,'args'=>$this->checkout_value($args),'context'=>$context,'info'=>$info,'resolver'=>$resolver,'field'=>$field,'definition'=>$field->resolveFn,'receiver'=>$receiver,'callback'=>$callback,'input'=>null];$this->cart_mutation_state='observed';
    }
    private function cart_mutation_boundary(): array {
        $this->checkout_boundary();$this->handler->qualify_cart_mutation_sources();$c=$this->cart_mutation_capture;
        if($this->failed||!$c||$this->operation!==$c['info']->operation||$this->schema!==$c['info']->schema||$this->starting_identity!==(int)get_current_user_id()||$c['info']->path!==[$this->cart_mutation_key]||$c['info']->fieldName!==$this->cart_mutation_name||$c['info']->parentType!==$this->schema->getMutationType()||$c['field']->resolveFn!==$c['definition']||$c['field']!==$c['info']->parentType->getField($this->cart_mutation_name)||$c['args']!==Values::getArgumentValues($c['field'],$c['info']->fieldNodes[0],$c['info']->variableValues)){$this->reject();}
        $this->cart_factory($c['callback']);$this->assert_native_receiver($c['receiver'],$c['callback'],$this->cart_mutation_name);$this->cart_instrument($c['resolver'],$c['info']->parentType->name,$this->cart_mutation_name,$c['field']);return $c;
    }
    private function capture_cart_mutation_origin($pre,$name,$callback,$input,$context,$info) {
        $c=$this->cart_mutation_boundary();if($this->cart_mutation_state!=='observed'||$pre!==null||$name!==$this->cart_mutation_name||$callback!==$c['callback']||$context!==$c['context']||$info!==$c['info']||!is_array($input)){$this->reject();}
        $this->cart_payload_dispatch('graphql_pre_mutate_and_get_payload',[$pre,$name,$callback,$input,$context,$info],238,'apply_filters');$this->cart_mutation_capture['input']=$this->checkout_value($input);$this->cart_mutation_state='captured';return $pre;
    }
    private function cart_mutation_frame(): void {
        $c=$this->cart_mutation_boundary();$map=self::CART_MUTATIONS[$this->cart_mutation_name];$trace=debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,64);$index=null;
        foreach($trace as $i=>$frame){if(($this->cart_mutation_name==='updateGuestAddress'?!isset($frame['class']):($frame['class']??null)===$map[0])&&str_contains($frame['function']??'','{closure')&&($frame['file']??null)===(new \ReflectionClass(\WPGraphQL\Type\WPMutationType::class))->getFileName()&&($frame['line']??null)===243){$index=$i;break;}}
        if($index===null){$this->reject();}$entry=$trace[$index];$native=$trace[$index+1]??[];
        if(($entry['args']??null)!==[$c['input'],$c['context'],$c['info']]||($entry['file']??null)!==(new \ReflectionClass(\WPGraphQL\Type\WPMutationType::class))->getFileName()||($entry['line']??null)!==243||($native['object']??null)!==$c['receiver']||($native['class']??null)!==\WPGraphQL\Type\WPMutationType::class||!str_contains($native['function']??'','{closure')||count($native['args']??[])!==4||($native['args'][0]??null)!==null||($native['args'][1]??null)!==$c['args']||($native['args'][2]??null)!==$c['context']||($native['args'][3]??null)!==$c['info']){$this->reject();}
    }
    public function enter_cart_mutation($entry,array $input,$context,$info): object {
        $c=$this->cart_mutation_boundary();if($this->cart_mutation_state!=='captured'||$entry!==$c['callback']||$input!==$c['input']||$context!==$c['context']||$info!==$c['info']||$this->cart_quote_token!==null){$this->reject();}
        $this->cart_mutation_frame();if($this->cart_mutation_name==='updateGuestAddress'){$this->cart_address_customer=$this->handler->cart_address_customer_binding();}
        $this->cart_mutation_token=new \stdClass();$this->cart_mutation_state='entered';return $this->cart_mutation_token;
    }
    public function is_cart_address_mutation(): bool {return $this->cart_mutation_name==='updateGuestAddress'&&$this->cart_mutation_token!==null;}
    public function assert_cart_address_customer(object $token,$customer): void {
        $this->assert_cart_mutation($token);
        if(!$this->is_cart_address_mutation()||$this->cart_address_customer===null||$customer!==$this->cart_address_customer[0]
            ||$this->handler->cart_address_customer_binding()!==$this->cart_address_customer){$this->reject();}
    }
    public function assert_cart_mutation(object $token): void {
        if($this->cart_mutation_token!==$token||!in_array($this->cart_mutation_state,['entered','succeeded'],true)){$this->reject();}$this->cart_mutation_frame();
    }
    /** A body is not permission for arbitrary nested cart calls. */
    /** Observe the actual formatter result; raw GraphQL input is never rewritten or replayed. */
    private function cart_coupon_direct_frame(string $hook, int $line, string $dispatcher, string $method): array {
        $this->assert_cart_mutation($this->cart_mutation_token);$this->handler->qualify_cart_coupon_sources();
        $trace=debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,80);$cart=\WC()->cart;$cartFile=(new \ReflectionClass('WC_Cart'))->getFileName();$bodyClass=self::CART_MUTATIONS[$this->cart_mutation_name][0];$bodyFile=(new \ReflectionClass($bodyClass))->getFileName();
        foreach($trace as $i=>$frame){if(($frame['function']??null)!==$dispatcher||($frame['args'][0]??null)!==$hook){continue;}
            if($dispatcher==='apply_filters'){
                $formatter=$trace[$i+1]??[];if(($formatter['function']??null)!=='wc_format_coupon_code'||($frame['file']??null)!==(new \ReflectionFunction('wc_format_coupon_code'))->getFileName()||($frame['line']??null)!==374){$this->reject();}
                $parent=$trace[$i+3]??[];$native=$trace[$i+2]??[];if(($native['class']??null)!=='WC_Cart'||!in_array($native['function']??null,['apply_coupon','remove_coupon'],true)){return [];}
                if(($formatter['file']??null)!==$cartFile||($formatter['line']??null)!==$line){$this->reject();}
            }else{$parent=$trace[$i+2]??[];$native=$trace[$i+1]??[];if(($frame['file']??null)!==$cartFile||($frame['line']??null)!==$line){$this->reject();}}
            if(($native['class']??null)!=='WC_Cart'||($native['object']??null)!==$cart||($native['function']??null)!==$method||($native['file']??null)!==$bodyFile||($native['line']??null)!==($method==='apply_coupon'?85:90)||($parent['class']??null)!==$bodyClass||!str_contains($parent['function']??'','{closure')||count($native['args']??[])!==1){$this->reject();}
            return ['cart'=>$cart,'value'=>$frame['args'][1]??null,'native'=>$native['args'][0], 'method'=>$method];
        }$this->reject();
    }
    public function cart_coupon_active(): bool {return $this->cart_mutation_token!==null&&in_array($this->cart_mutation_name,['applyCoupon','removeCoupons'],true);}
    private function cart_coupon_method(): array {return $this->cart_mutation_name==='applyCoupon'?['apply_coupon',2078,'woocommerce_applied_coupon',2157]:['remove_coupon',2245,'woocommerce_removed_coupon',2257];}
    public function cart_coupon_formatter_enter($value){
        if(!$this->cart_coupon_active()){return $value;}[$method,$line]=$this->cart_coupon_method();$frame=$this->cart_coupon_direct_frame('woocommerce_coupon_code',$line,'apply_filters',$method);if($frame===[]){return $value;}
        $input=$this->cart_mutation_capture['input'];$raw=$this->cart_mutation_name==='applyCoupon'?($this->cart_coupon_completed===0?($input['code']??null):null):($input['codes'][$this->cart_coupon_completed]??null);
        if($this->cart_coupon_occurrence!==null||!is_string($raw)||$value!==$raw||$frame['value']!==$raw||$frame['native']!==$raw){$this->reject();}
        $this->cart_coupon_occurrence=['token'=>$this->cart_mutation_token,'cart'=>$frame['cart'],'raw'=>$raw,'method'=>$method,'output'=>null,'phase'=>'formatting'];return $value;
    }
    public function cart_coupon_formatter_exit($value){
        if(!$this->cart_coupon_active()){return $value;}[$method,$line]=$this->cart_coupon_method();$frame=$this->cart_coupon_direct_frame('woocommerce_coupon_code',$line,'apply_filters',$method);if($frame===[]){return $value;}
        $p=$this->cart_coupon_occurrence;if(!$p||$p['phase']!=='formatting'||$p['token']!==$this->cart_mutation_token||$p['cart']!==$frame['cart']||$p['raw']!==$frame['value']||$p['raw']!==$frame['native']||!is_string($value)){$this->reject();}
        $this->cart_coupon_occurrence['output']=$value;$this->cart_coupon_occurrence['phase']='formatted';return $value;
    }
    private function assert_cart_coupon_action($code,bool $enter=false,bool $nested=false): void {
        [$method,,$hook,$line]=$this->cart_coupon_method();if(!$nested&&current_filter()!==$hook){$this->reject();}$frame=$this->cart_coupon_direct_frame($hook,$line,'do_action',$method);$p=$this->cart_coupon_occurrence;
        if(!$p||$p['phase']!==($enter?'formatted':'action')||$p['token']!==$this->cart_mutation_token||$p['cart']!==$frame['cart']||$p['method']!==$method||$p['output']!==$code||$p['output']!==$frame['value']||$p['output']!==$frame['native']){$this->reject();}
    }
    public function cart_coupon_action_enter($code): void {if(!$this->cart_coupon_active()){return;}$this->assert_cart_coupon_action($code,true);$this->cart_coupon_occurrence['phase']='action';}
    public function cart_coupon_action_exit($code): void {if(!$this->cart_coupon_active()){return;}$this->assert_cart_coupon_action($code);$this->cart_coupon_occurrence=null;++$this->cart_coupon_completed;}
    public function assert_cart_mutation_calculation(object $token): void {
        $this->assert_cart_mutation($token);$c=$this->cart_mutation_capture;$map=self::CART_MUTATIONS[$this->cart_mutation_name];$trace=debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,80);$cart=\WC()->cart;$cartFile=(new \ReflectionClass('WC_Cart'))->getFileName();$bodyFile=$this->cart_mutation_name==='updateGuestAddress'?(new \ReflectionFunction($map[0]))->getFileName():(new \ReflectionClass($map[0]))->getFileName();$helper='WPGraphQL\\WooCommerce\\Data\\Mutation\\Cart_Mutation';$helperFile=(new \ReflectionClass($helper))->getFileName();$calculation=null;
        if($this->cart_mutation_name==='updateGuestAddress'){
            $this->assert_cart_address_customer($token,\WC()->customer);
            foreach($trace as $i=>$f){$caller=$trace[$i+1]??[];
                if(($f['class']??null)==='WC_Cart'&&($f['object']??null)===$cart&&($f['args']??null)===[]
                    &&in_array([$f['function']??null,$f['line']??null],[['calculate_shipping',141],['calculate_totals',142]],true)
                    &&($f['file']??null)===$bodyFile&&!isset($caller['class'])&&str_contains($caller['function']??'','{closure')){return;}
            }
        }
        foreach($trace as $i=>$f){if(($f['class']??null)==='WC_Cart'&&($f['function']??null)==='calculate_totals'&&($f['object']??null)===$cart){$calculation=$i;break;}}
        if($calculation===null){
            if($this->cart_mutation_name!=='updateShippingMethod'){$this->reject();}$validation=null;$prepare=null;
            foreach($trace as $f){if(($f['class']??null)===$helper&&($f['function']??null)==='validate_shipping_method'){$validation=$f;}if(($f['class']??null)===$helper&&($f['function']??null)==='prepare_shipping_methods'){$prepare=$f;}}
            if(!$validation||!$prepare||($validation['file']??null)!==$helperFile||($validation['line']??null)!==284||($prepare['file']??null)!==$bodyFile||($prepare['args']??null)!==[$c['input']['shippingMethods']]||!array_key_exists($validation['args'][1]??null,$c['input']['shippingMethods'])||$c['input']['shippingMethods'][$validation['args'][1]]!==($validation['args'][0]??null)){$this->reject();}return;
        }
        $f=$trace[$calculation];$caller=$trace[$calculation+1]??[];
        if(($f['file']??null)===$bodyFile&&($f['line']??null)===(['updateShippingMethod'=>84,'removeCoupons'=>97][$this->cart_mutation_name]??null)&&($caller['class']??null)===$map[0]&&str_contains($caller['function']??'','{closure')){if($this->cart_mutation_name==='removeCoupons'&&($this->cart_coupon_occurrence!==null||$this->cart_coupon_completed!==count($c['input']['codes']))){$this->reject();}return;}
        if(($f['file']??null)===(new \ReflectionClass('WC_Cart_Session'))->getFileName()&&($f['line']??null)===306&&($caller['class']??null)==='WC_Cart_Session'&&($caller['function']??null)==='get_cart_from_session'&&($caller['object']??null)===(new \ReflectionProperty('WC_Cart','session'))->getValue($cart)&&($caller['file']??null)===(new \ReflectionClass(Cart_Session_Hydration::class))->getFileName()){return;}
        if($this->cart_mutation_name==='updateItemQuantities'&&($f['file']??null)===$cartFile&&($f['line']??null)===1564&&($caller['class']??null)==='WC_Cart'&&($caller['object']??null)===$cart&&($caller['function']??null)==='set_quantity'&&($caller['file']??null)===$bodyFile){foreach($c['input']['items'] as $item){if(($caller['args']??null)===[$item['key'],$item['quantity'],true]){return;}}$this->reject();}
        $hooks=['addToCart'=>['woocommerce_add_to_cart',1483,'add_to_cart'],'applyCoupon'=>['woocommerce_applied_coupon',2157,'apply_coupon'],'removeCoupons'=>['woocommerce_removed_coupon',2257,'remove_coupon'],'updateItemQuantities'=>['woocommerce_cart_item_removed',1512,'remove_cart_item']];$expected=$hooks[$this->cart_mutation_name]??null;
        if(!$expected||($f['file']??null)!==(new \ReflectionClass('WP_Hook'))->getFileName()||($caller['class']??null)!=='WP_Hook'||($caller['function']??null)!=='apply_filters'){$this->reject();}
        foreach($trace as $i=>$call){if(($call['function']??null)!=='do_action'||($call['args'][0]??null)!==$expected[0]){continue;}$native=$trace[$i+1]??[];
            if(($call['file']??null)!==$cartFile||($call['line']??null)!==$expected[1]||($native['class']??null)!=='WC_Cart'||($native['object']??null)!==$cart||($native['function']??null)!==$expected[2]||($native['file']??null)!==$bodyFile){$this->reject();}
            if(in_array($this->cart_mutation_name,['applyCoupon','removeCoupons'],true)){$this->assert_cart_coupon_action($call['args'][1]??null,false,true);}
            if($this->cart_mutation_name==='updateItemQuantities'){$valid=false;foreach($c['input']['items'] as $item){if($item['quantity']===0&&($native['args']??null)===[$item['key']]){$valid=true;}}if(!$valid){$this->reject();}}
            return;
        }$this->reject();
    }
    public function finish_cart_mutation(object $token,array $result): void {
        $this->assert_cart_mutation($token);if($this->cart_mutation_state!=='entered'){$this->reject();}
        $keys=array_keys($result);$cart=\WC()->cart;if(in_array($this->cart_mutation_name,['applyCoupon','removeCoupons'],true)&&($this->cart_coupon_occurrence!==null||$this->cart_coupon_completed!==($this->cart_mutation_name==='applyCoupon'?1:count($this->cart_mutation_capture['input']['codes'])))){$this->reject();}
        if($this->cart_mutation_name==='updateGuestAddress'){if($result!==['id'=>'session']){$this->reject();}$this->assert_cart_address_customer($token,\WC()->customer);}
        elseif($this->cart_mutation_name==='addToCart'){if($keys!==['key']||!is_string($result['key'])||$result['key']===''){$this->reject();}}
        elseif($this->cart_mutation_name==='applyCoupon'){if($keys!==['code']||!is_string($result['code'])||$result['code']!==$this->cart_mutation_capture['input']['code']){$this->reject();}}
        elseif($this->cart_mutation_name==='removeCoupons'){if($keys!==['cart']||$result['cart']!==$cart){$this->reject();}}
        elseif($this->cart_mutation_name==='emptyCart'){if($keys!==['cart']||!is_object($result['cart'])||get_class($result['cart'])!=='WC_Cart'||$result['cart']===$cart){$this->reject();}}
        elseif($this->cart_mutation_name==='updateShippingMethod'){if($result!==[]){$this->reject();}}
        elseif($keys!==['removed','updated']||!is_array($result['removed'])||!is_array($result['updated'])){$this->reject();}
        $this->cart_mutation_result=$result;$this->cart_mutation_state='succeeded';
    }
    public function leave_cart_mutation(object $token,bool $success): void {
        if($this->cart_mutation_token!==$token||($success&&$this->cart_mutation_state!=='succeeded')){$this->reject();}$this->cart_mutation_token=null;$this->cart_coupon_occurrence=null;$this->cart_mutation_state=$success?'closed':'failed';if(!$success){$this->failed=true;}
    }
    public function capture_cart_mutation_payload($payload,$name,$input,$context,$info) {
        if($this->cart_mutation_name===null||$name!==$this->cart_mutation_name){return $payload;}$c=$this->cart_mutation_boundary();
        $this->cart_payload_dispatch('graphql_mutation_payload',[$payload,$name,$input,$context,$info],257,'apply_filters');
        if($this->cart_mutation_state!=='closed'||$this->cart_mutation_payload_seen||$payload!==$this->cart_mutation_result||$input!==$c['input']||$context!==$c['context']||$info!==$c['info']){$this->reject();}$this->cart_mutation_payload_seen=true;return $payload;
    }
    private function cart_mutation_response($payload,$input,$unfiltered,$context,$info,$name): void {
        $c=$this->cart_mutation_boundary();$this->cart_payload_dispatch('graphql_mutation_response',[$payload,$input,$unfiltered,$context,$info,$name],273,'do_action');if($this->cart_mutation_state!=='closed'||!$this->cart_mutation_payload_seen||$this->cart_mutation_response_seen||$payload!==$this->cart_mutation_result||$input!==$c['input']||$unfiltered!==($c['args']['input']??null)||$context!==$c['context']||$info!==$c['info']||$name!==$this->cart_mutation_name){$this->reject();}$this->cart_mutation_response_seen=true;
    }
    private function capture_mutation_cart_field($source,array $args,$context,ResolveInfo $info,$resolver,$type,$key,$field): void {
        $c=$this->cart_mutation_boundary();if($this->cart_mutation_state!=='reconciled'||$source!==$this->cart_mutation_final_result||$context!==$c['context']||$args!==[]||$info->parentType!==Type::getNamedType($c['field']->getType())||$info->fieldName!=='cart'||count($info->path)!==2||$info->path[0]!==$this->cart_mutation_key||$field!==$info->parentType->getField('cart')||$key!=='cart'||$type!==$info->parentType->name||!$resolver instanceof \Closure||isset($this->cart_mutation_carts[implode('.', $info->path)])){$this->reject();}
        if($this->cart_mutation_cart_pending!==null){$this->reject();}$this->cart_field_dispatch('graphql_before_resolve_field',[$source,$args,$context,$info,$resolver,$type,$key,$field],121);$this->cart_parent_execution($source,$args,$context,$info,$field);
        $this->handler->assert_cart_mutation_lineage();$this->cart_instrument($resolver,$type,$key,$field);$r=new \ReflectionFunction($resolver);$fallback=self::CART_MUTATIONS[$this->cart_mutation_name][2];
        if($this->cart_mutation_name==='emptyCart'){$f=new \ReflectionMethod('WPGraphQL\\WooCommerce\\Mutation\\Cart_Empty','get_output_fields');$native=$f->invoke(null)['cart']['resolve'];$reference=new \ReflectionFunction($native);if(!$r->isStatic()||$r->getClosureThis()!==null||$r->getClosureScopeClass()?->getName()!=='WPGraphQL\\WooCommerce\\Mutation\\Cart_Empty'||$r->getFileName()!==$reference->getFileName()||$r->getStartLine()!==$reference->getStartLine()||$r->getEndLine()!==$reference->getEndLine()||$r->getStaticVariables()!==[]||$r->getNumberOfParameters()!==0){$this->reject();}}
        else{$f=new \ReflectionMethod('WPGraphQL\\WooCommerce\\Data\\Mutation\\Cart_Mutation','get_cart_field');$reference=new \ReflectionFunction($f->invoke(null,$fallback)['resolve']);if(!$r->isStatic()||$r->getClosureThis()!==null||$r->getClosureScopeClass()?->getName()!=='WPGraphQL\\WooCommerce\\Data\\Mutation\\Cart_Mutation'||$r->getFileName()!==$f->getFileName()||$r->getStartLine()!==$reference->getStartLine()||$r->getEndLine()!==$reference->getEndLine()||$r->getStaticVariables()!==['fallback'=>$fallback]||$r->getNumberOfParameters()!==1){$this->reject();}}
        $this->cart_mutation_cart_pending=['source'=>$source,'args'=>$args,'context'=>$context,'info'=>$info,'resolver'=>$resolver,'field'=>$field,'definition'=>$field->resolveFn,'type'=>$type,'key'=>$key,'path'=>$info->path];
    }
    private function cart_customer_factory($resolver): void {
        $this->handler->qualify_cart_customer_sources();if(!$resolver instanceof \Closure){$this->reject();}$r=new \ReflectionFunction($resolver);$address=$this->cart_mutation_name==='updateGuestAddress';$f=new \ReflectionFunction($address?'wl_guest_address_customer_resolver':'wl_cart_customer_payload_resolver');
        if($r->isStatic()||$r->getClosureThis()!==null||$r->getClosureScopeClass()!==null||$r->getFileName()!==$f->getFileName()||$r->getStartLine()!==$f->getStartLine()+1||$r->getEndLine()!==$f->getEndLine()-1||$r->getNumberOfParameters()!==($address?1:4)||$r->getStaticVariables()!==[]){$this->reject();}
    }
    private function capture_cart_customer_field($source,array $args,$context,ResolveInfo $info,$resolver,$type,$key,$field): void {
        $c=$this->cart_mutation_boundary();if(!in_array($this->cart_mutation_name,['addToCart','updateGuestAddress'],true)||$this->cart_mutation_state!=='reconciled'||$this->cart_customer_pending!==null||$this->cart_mutation_token!==null||$this->cart_quote_token!==null||$source!==$this->cart_mutation_final_result||$args!==[]||$context!==$c['context']||$info->parentType!==Type::getNamedType($c['field']->getType())||$info->fieldName!=='customer'||$field!==$info->parentType->getField('customer')||$type!==$info->parentType->name||$key!=='customer'||isset($this->cart_customer_seen[implode('.', $info->path)])){$this->reject();}
        $this->handler->assert_cart_mutation_lineage();$this->cart_customer_factory($resolver);$this->cart_instrument($resolver,$type,$key,$field);$this->cart_field_dispatch('graphql_before_resolve_field',[$source,$args,$context,$info,$resolver,$type,$key,$field],121);$this->cart_parent_execution($source,$args,$context,$info,$field);
        $this->cart_customer_pending=['source'=>$source,'args'=>$args,'context'=>$context,'info'=>$info,'resolver'=>$resolver,'type'=>$type,'key'=>$key,'field'=>$field,'definition'=>$field->resolveFn,'path'=>$info->path,'customer'=>\WC()->customer,'model'=>null];
    }
    /** Native constructor entry is a witness; completion still requires its returned model. */
    public function capture_cart_customer_constructor($capability) {
        $p=$this->cart_customer_pending;if($p===null){return $capability;}$this->cart_mutation_boundary();$this->cart_customer_factory($p['resolver']);$this->handler->assert_cart_mutation_lineage();$trace=debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,64);$constructor=null;
        foreach($trace as $i=>$f){if(($f['function']??null)!=='apply_filters'||($f['args'][0]??null)!=='customer_restricted_cap'){continue;}$model=$trace[$i+1]??[];$resolver=$trace[$i+2]??[];$instrument=$trace[$i+3]??[];$r=new \ReflectionFunction($p['resolver']);$class=\WPGraphQL\WooCommerce\Model\Customer::class;
            if($capability!==''||($f['args']??null)!==['customer_restricted_cap','']||($f['file']??null)!==(new \ReflectionClass($class))->getFileName()||($f['line']??null)!==61||($model['class']??null)!==$class||($model['function']??null)!=='__construct'||!is_object($model['object']??null)||get_class($model['object'])!==$class||($model['args']??null)!==['session']||($model['file']??null)!==$r->getFileName()||($model['line']??0)<$r->getStartLine()||($model['line']??0)>$r->getEndLine()||!str_contains($resolver['function']??'','{closure')||isset($resolver['class'])||($resolver['args']??null)!==[$p['source'],$p['args'],$p['context'],$p['info']]||($resolver['file']??null)!==(new \ReflectionClass('WPGraphQL\\Utils\\InstrumentSchema'))->getFileName()||($resolver['line']??null)!==161||($instrument['class']??null)!=='WPGraphQL\\Utils\\InstrumentSchema'||!str_contains($instrument['function']??'','{closure')){$this->reject();}
            $constructor=$model['object'];break;
        }
        if($constructor===null||$p['model']!==null||\WC()->customer!==$p['customer']||(new \ReflectionProperty(\WPGraphQL\WooCommerce\Model\Customer::class,'data'))->getValue($constructor)!==$p['customer']){$this->reject();}
        $this->cart_parent_execution($p['source'],$p['args'],$p['context'],$p['info'],$p['field']);$this->cart_customer_pending['model']=$constructor;return $capability;
    }
    /** Source-owned compare-only return observation, without a pricing scope. */
    public function record_cart_payload_result($cart): void {
        $p=$this->cart_mutation_cart_pending;if($this->cart_mutation_name===null||$p===null){return;}$this->cart_mutation_boundary();$this->handler->assert_cart_mutation_lineage();$r=new \ReflectionFunction($p['resolver']);$found=false;
        foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,48) as $frame){if(!str_contains($frame['function']??'','{closure')||($frame['file']??null)!==(new \ReflectionClass('WPGraphQL\\Utils\\InstrumentSchema'))->getFileName()||($frame['line']??null)!==161){continue;}
            if(($frame['args']??null)!==[$p['source'],$p['args'],$p['context'],$p['info']]||($frame['class']??null)!==($r->getClosureScopeClass()?->getName()??null)){$this->reject();}$found=true;break;
        }
        if(!$found||isset($p['result'])||$cart!==\WC()->cart||get_class($cart)!=='WC_Cart'){$this->reject();}$this->cart_mutation_cart_pending['result']=$cart;
    }
    public function after_cart_field($source,$args,$context,$info,$resolver,$type,$key,$field,$result): void {
        $root=$this->cart_mutation_capture;$pending=$this->cart_mutation_cart_pending;$quote=$this->cart_quote_pending_result;$customer=$this->cart_customer_pending;
        if($this->cart_mutation_name===null||($info!==($root['info']??null)&&$info!==($pending['info']??null)&&$info!==($quote['capture']['info']??null)&&$info!==($customer['info']??null))){return;}
        $c=$this->cart_mutation_boundary();$this->cart_field_dispatch('graphql_after_resolve_field',[$source,$args,$context,$info,$resolver,$type,$key,$field,$result],199);$this->cart_parent_execution($source,$args,$context,$info,$field);
        if($customer&&$info===$customer['info']){
            $p=$customer;$this->cart_customer_factory($p['resolver']);if($source!==$p['source']||$args!==$p['args']||$context!==$p['context']||$resolver!==$p['resolver']||$type!==$p['type']||$key!==$p['key']||$field!==$p['field']||$field->resolveFn!==$p['definition']||$info->path!==$p['path']||$p['model']===null||$result!==$p['model']||\WC()->customer!==$p['customer']||(new \ReflectionProperty(\WPGraphQL\WooCommerce\Model\Customer::class,'data'))->getValue($result)!==$p['customer']||(new \ReflectionProperty('WPGraphQL\\Model\\Model','restricted_cap'))->getValue($result)!==''||(new \ReflectionProperty('WPGraphQL\\Model\\Model','owner'))->getValue($result)!==$p['customer']->get_id()||(new \ReflectionProperty('WPGraphQL\\Model\\Model','current_user'))->getValue($result)!==wp_get_current_user()){$this->reject();}
            $this->handler->assert_cart_mutation_lineage();$this->cart_customer_seen[implode('.', $info->path)]=true;$this->cart_customer_pending=null;return;
        }
        if($quote&&$info===$quote['capture']['info']){
            $q=$quote['capture'];if($source!==$q['source']||$args!==$q['args']||$context!==$q['context']||$resolver!==$q['resolver']||$type!==$q['parent']->name||$key!==$q['name']||$field!==$q['field']||$field->resolveFn!==$q['definition']||$info->path!==$q['path']||$result!==$quote['result']||$this->cart_quote_output_memory($result)!==$quote['memory']){$this->reject();}
            $this->handler->assert_cart_mutation_lineage();$this->cart_quote_pending_result=null;return;
        }
        if($info===$c['info']){
            $expected=$this->cart_mutation_result;if(!empty($c['input']['clientMutationId'])){$expected['clientMutationId']=$c['input']['clientMutationId'];}
            if($this->cart_mutation_state!=='closed'||!$this->cart_mutation_payload_seen||!$this->cart_mutation_response_seen||$source!==null||$args!==$c['args']||$context!==$c['context']||$resolver!==$c['resolver']||$type!==$c['info']->parentType->name||$key!==$this->cart_mutation_name||$field!==$c['field']||$result!==$expected){$this->reject();}
            $this->handler->assert_cart_mutation_lineage();$this->cart_mutation_final_result=$result;$this->cart_mutation_state='reconciled';return;
        }
        $pending=$this->cart_mutation_cart_pending;if($pending&&$info===$pending['info']){
            if($source!==$pending['source']||$args!==$pending['args']||$context!==$pending['context']||$resolver!==$pending['resolver']||$type!==$pending['type']||$key!==$pending['key']||$field!==$pending['field']||$field->resolveFn!==$pending['definition']||$info->path!==$pending['path']||($pending['result']??null)!==$result||$result!==\WC()->cart||get_class($result)!=='WC_Cart'){$this->reject();}
            $this->handler->assert_cart_mutation_lineage();$this->cart_mutation_carts[implode('.', $info->path)]=$pending;$this->cart_mutation_cart_pending=null;
        }
    }

    private function cart_query_factory(ResolveInfo $info): ?array {
        if($info->parentType===$this->schema->getQueryType()&&$info->fieldName==='cart'&&count($info->path)===1&&isset($this->cart_query_roots[$info->path[0]])){
            return ['WPGraphQL\\WooCommerce\\Type\\WPObject\\Root_Query','cart_quote_resolver'];
        }
        if(count($info->path)===2&&isset($this->cart_query_roots[$info->path[0]])&&$info->parentType===$this->schema->getType('Cart')){
            $factory=['total'=>'total_quote_resolver','availableShippingMethods'=>'available_shipping_quote_resolver','chosenShippingMethods'=>'chosen_shipping_quote_resolver','needsShippingAddress'=>'needs_shipping_address_quote_resolver'][$info->fieldName]??null;
            return $factory===null?null:['WPGraphQL\\WooCommerce\\Type\\WPObject\\Cart_Type',$factory];
        }
        if($this->cart_mutation_name!==null&&count($info->path)===3&&$info->path[0]===$this->cart_mutation_key&&$info->parentType===$this->schema->getType('Cart')){
            $factory=['total'=>'total_quote_resolver','availableShippingMethods'=>'available_shipping_quote_resolver','chosenShippingMethods'=>'chosen_shipping_quote_resolver','needsShippingAddress'=>'needs_shipping_address_quote_resolver'][$info->fieldName]??null;
            if($factory===null){return null;}$this->cart_mutation_boundary();
            if($this->cart_mutation_state!=='reconciled'||!isset($this->cart_mutation_carts[implode('.',array_slice($info->path,0,2))])){$this->reject();}
            return ['WPGraphQL\\WooCommerce\\Type\\WPObject\\Cart_Type',$factory];
        }
        return null;
    }
    private function capture_cart_query($source,array $args,$context,ResolveInfo $info,$resolver,$type_name,$field_key,$field): void {
        $factory=$this->cart_query_factory($info);if($factory===null){return;}
        if($this->cart_mutation_name!==null){if($context!==$this->cart_mutation_capture['context']||$this->cart_quote_pending_result!==null){$this->reject();}$this->cart_field_dispatch('graphql_before_resolve_field',[$source,$args,$context,$info,$resolver,$type_name,$field_key,$field],121);$this->cart_parent_execution($source,$args,$context,$info,$field);$this->handler->assert_cart_mutation_lineage();}
        if($this->cart_quote_capture!==null||$this->cart_quote_token!==null||isset($this->cart_quote_seen[implode('.', $info->path)])||!$resolver instanceof \Closure
            ||$field!==$info->parentType->getField($info->fieldName)||$type_name!==$info->parentType->name||$field_key!==$info->fieldName){$this->reject();}
        $this->handler->qualify_cart_query_sources();[$class,$method]=$factory;$r=new \ReflectionFunction($resolver);$f=new \ReflectionMethod($class,$method);
        if($r->getFileName()!==$f->getFileName()||$r->getStartLine()!==$f->getStartLine()+1||$r->getClosureThis()!==null||$r->getClosureScopeClass()?->getName()!==$class||$r->getStaticVariables()!==[]||$r->getNumberOfParameters()!==4){$this->reject();}
        $definition=$field->resolveFn;if(!$definition instanceof \Closure){$this->reject();}
        $instrument=new \ReflectionFunction($definition);$captures=$instrument->getStaticVariables();
        if($instrument->getFileName()!==(new \ReflectionClass('WPGraphQL\\Utils\\InstrumentSchema'))->getFileName()
            ||$instrument->getStartLine()!==104||$instrument->getClosureThis()!==null||$instrument->getClosureScopeClass()?->getName()!=='WPGraphQL\\Utils\\InstrumentSchema'||$instrument->getNumberOfParameters()!==4||$captures!==['field_resolver'=>$resolver,'type_name'=>$type_name,'field_key'=>$field_key,'field'=>$field]){$this->reject();}
        if($args!==Values::getArgumentValues($field,$info->fieldNodes[0],$info->variableValues)){$this->reject();}
        if($info->fieldName==='cart'){
            if($source!==null||array_diff(array_keys($args),['recalculateTotals','fees'])!==[]||
                (array_key_exists('recalculateTotals',$args)&&$args['recalculateTotals']!==null&&!is_bool($args['recalculateTotals']))||
                (array_key_exists('fees',$args)&&$args['fees']!==null&&$args['fees']!==[])){$this->reject();}
        }elseif($source!==\WC()->cart||get_class($source)!=='WC_Cart'){$this->reject();}
        $this->cart_quote_capture=['source'=>$source,'args'=>$this->checkout_value($args),'context'=>$context,'info'=>$info,'resolver'=>$resolver,'field'=>$field,'definition'=>$definition,'factory'=>$factory,'path'=>$info->path,'parent'=>$info->parentType,'name'=>$info->fieldName];
    }
    public function enter_cart_quote($source,array $args,$context,ResolveInfo $info): object {
        $this->checkout_boundary();$c=$this->cart_quote_capture;
        if((!$this->cart_query&&$this->cart_mutation_state!=='reconciled')||!$c||$this->cart_mutation_token!==null||$this->cart_quote_token!==null||$this->starting_identity!==(int)get_current_user_id()
            ||$this->operation!==$info->operation||$this->schema!==$info->schema||$c['source']!==$source||$c['args']!==$this->checkout_value($args)||$c['context']!==$context||$c['info']!==$info||$c['field']->resolveFn!==$c['definition']||$c['path']!==$info->path||$c['parent']!==$info->parentType||$c['name']!==$info->fieldName){$this->reject();}
        $this->assert_cart_quote_frame();$this->cart_quote_seen[implode('.', $info->path)]=true;$this->cart_quote_token=new \stdClass();return $this->cart_quote_token;
    }
    private function assert_cart_quote_frame(): void {
        $c=$this->cart_quote_capture;if(!$c||$c['path']!==$c['info']->path||$c['parent']!==$c['info']->parentType||$c['name']!==$c['info']->fieldName||$c['field']->resolveFn!==$c['definition']||$c['info']->parentType->getField($c['info']->fieldName)!==$c['field']||$c['args']!==Values::getArgumentValues($c['field'],$c['info']->fieldNodes[0],$c['info']->variableValues)){$this->reject();}$this->handler->qualify_cart_query_sources();$r=new \ReflectionFunction($c['resolver']);$call=null;$closure=null;
        foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,48) as $frame){
            if(($frame['class']??null)===QL_Session_Handler::class&&($frame['function']??null)==='begin_cart_quote'){$call=$frame;}
            if(($frame['class']??null)===$c['factory'][0]&&str_contains($frame['function']??'','{closure')&&($frame['args']??null)===[$c['source'],$c['args'],$c['context'],$c['info']]){$closure=$frame;}
        }
        if($this->cart_mutation_name!==null&&(!$closure||($closure['file']??null)!==(new \ReflectionClass('WPGraphQL\\Utils\\InstrumentSchema'))->getFileName()||($closure['line']??null)!==161)){$this->reject();}
        if(!$closure||(!$this->cart_quote_token&&(!$call||($call['file']??null)!==$r->getFileName()||($call['line']??0)<$r->getStartLine()||($call['line']??0)>$r->getEndLine()))){$this->reject();}
    }
    public function assert_cart_quote(object $token): void {
        $this->checkout_boundary();if($this->cart_quote_token!==$token||!$this->cart_quote_capture||$this->operation!==$this->cart_quote_capture['info']->operation||$this->schema!==$this->cart_quote_capture['info']->schema||$this->starting_identity!==(int)get_current_user_id()){$this->reject();}
        $this->assert_cart_quote_frame();
    }
    /** Snapshot finite returned native rate fields as well as their physical receivers. */
    private function cart_quote_output_memory($value,int $depth=0) {
        if($depth>16){$this->reject();}if(is_array($value)){$out=[];foreach($value as $key=>$item){$out[$key]=$this->cart_quote_output_memory($item,$depth+1);}return $out;}
        if(is_object($value)){
            $class=get_class($value);if($class==='WC_Shipping_Rate'){
                $this->handler->qualify_cart_rate_source();return [$value,$this->checkout_value((new \ReflectionProperty('WC_Shipping_Rate','data'))->getValue($value)),$this->checkout_value((new \ReflectionProperty('WC_Shipping_Rate','meta_data'))->getValue($value))];
            }
            if(in_array($class,['WC_Product_Simple','WC_Product_Variation'],true)){return [$value];}$this->reject();
        }
        return $this->checkout_value($value);
    }
    public function record_cart_quote_result(object $token,$result): void {
        $this->assert_cart_quote($token);if($this->cart_mutation_name===null){return;}if($this->cart_quote_result!==null){$this->reject();}$c=$this->cart_quote_capture;
        if($c['name']==='total'){if(!is_int($result)&&!is_float($result)&&!is_string($result)){$this->reject();}}
        elseif($c['name']==='needsShippingAddress'){if(!is_bool($result)){$this->reject();}}
        elseif(!is_array($result)){$this->reject();}
        $this->cart_quote_result=['capture'=>$c,'result'=>$result,'memory'=>$this->cart_quote_output_memory($result)];
    }
    public function is_cart_mutation_payload(): bool {return $this->cart_mutation_name!==null&&$this->cart_mutation_state==='reconciled';}
    public function leave_cart_quote(object $token,bool $success=true): void {
        if($this->cart_quote_token!==$token){$this->reject();}if($this->cart_mutation_name!==null){if($success&&$this->cart_quote_result===null){$this->reject();}$this->cart_quote_pending_result=$success?$this->cart_quote_result:null;$this->cart_quote_result=null;if(!$success){$this->failed=true;}}$this->cart_quote_token=null;$this->cart_quote_capture=null;
    }
    public function assert_no_cart_quote(): void {if($this->cart_mutation_preparation_pending||$this->cart_quote_token!==null||$this->cart_quote_capture!==null||$this->cart_mutation_token!==null||$this->cart_mutation_cart_pending!==null||$this->cart_customer_pending!==null||$this->cart_quote_pending_result!==null||($this->cart_mutation_name!==null&&($this->failed||$this->cart_mutation_state!=='reconciled'))){$this->reject();}}

	private function inspect_operation( ResolveInfo $info ) {
		$this->operation = $info->operation;
		$this->schema = $info->schema;
		$type = 'mutation' === $info->operation->operation ? $info->schema->getMutationType() : $info->schema->getQueryType();
		if ( ! $type instanceof ObjectType ) {
			$this->reject();
		}
		$roots = $this->collect( $info->operation->selectionSet, $type, $info );
        if($type===$info->schema->getQueryType()){
            foreach($roots as $key=>$nodes){if($nodes[0]->name->value==='cart'){$this->cart_query=true;$this->cart_query_roots[$key]=$nodes;}}
            if($this->cart_query){foreach($roots as $nodes){if(!in_array($nodes[0]->name->value,['cart','customer','viewer','paymentGateways','loginClients','__typename'],true)){$this->reject();}}}
        }
		$checkout_roots = [];
		foreach ( $roots as $key => $nodes ) { if ( '__typename' !== $nodes[0]->name->value ) { $checkout_roots[ $key ] = $nodes; } }
        if($type===$info->schema->getMutationType()){foreach($checkout_roots as $key=>$nodes){if(isset(self::CART_MUTATIONS[$nodes[0]->name->value])){if(count($checkout_roots)!==1){$this->cart_mutation_held=true;}else{$this->cart_mutation_name=$nodes[0]->name->value;$this->cart_mutation_key=$key;}}}}
		if ( $type === $info->schema->getMutationType() && 0 === (int) get_current_user_id() && 1 === count( $checkout_roots )
			&& 'checkout' === current( $checkout_roots )[0]->name->value ) { $this->checkout_eligible_key = key( $checkout_roots ); }
		foreach ($checkout_roots as $key=>$nodes) {
            if($type===$info->schema->getMutationType()&&$nodes[0]->name->value==='checkout'){$this->ordinary_checkout_operation=true;$this->ordinary_checkout_only=count($checkout_roots)===1;}
			if ($nodes[0]->name->value === 'prepareGuestCartClaim') {
				if ($type !== $info->schema->getMutationType() || count($checkout_roots) !== 1 || count($nodes) !== 1 || (int)get_current_user_id() !== 0) { $this->reject(); }
				$this->claim_key=$key;
			}
		}
		$buy_now = [];
		foreach ( $checkout_roots as $key => $nodes ) {
			if ( in_array( $nodes[0]->name->value, [ 'quoteBuyNow', 'createBuyNowOrder', 'resumeBuyNowOrder' ], true ) ) { $buy_now[$key] = $nodes; }
		}
		if ( $buy_now ) {
			if ( $type !== $info->schema->getMutationType() || 1 !== count( $checkout_roots ) || 1 !== count( $buy_now ) || 1 !== count( current( $buy_now ) ) ) { $this->reject(); }
			$this->buy_now_key = key( $buy_now ); $this->buy_now_name = current( $buy_now )[0]->name->value;
		}
		$auth = [];
		foreach ( $roots as $key => $nodes ) {
			$name = $nodes[0]->name->value;
			if ( $type === $info->schema->getMutationType() ) {
				$root_args = '__typename' === $name ? [] : Values::getArgumentValues( $type->getField( $name ), $nodes[0], $info->variableValues );
                if(in_array($name,['fillCart','updateSession'],true)){$this->cart_mutation_held=true;}
				$this->assert_ordinary_input( $name, $root_args['input'] ?? [] );
			}
			if ( $type === $info->schema->getMutationType() && in_array( $name, [ 'login', 'logout', 'refreshToken' ], true ) ) {
				$auth[ $key ] = $nodes;
			}
		}
		if ( empty( $auth ) ) {
			return;
		}
		if ( 1 !== count( $auth ) ) {
			$this->reject();
		}
		$this->response_key = (string) key( $auth );
		$nodes = current( $auth );
		$this->purpose = $nodes[0]->name->value;
		foreach ( $roots as $key => $group ) {
			if ( (string) $key !== $this->response_key && '__typename' !== $group[0]->name->value ) {
				$this->reject();
			}
		}
		$field = $type->getField( $this->purpose );
		$arguments = Values::getArgumentValues( $field, $nodes[0], $info->variableValues );
		if ($this->purpose==='login') { $initial=$arguments['input'] ?? []; $this->login_claim_requested=array_key_exists('guestCartClaim',$initial) || array_key_exists('accountRevision',$initial); }
		if ( 'login' === $this->purpose && ( 'password' !== ( $arguments['input']['provider'] ?? null )
			|| 'WlProviderLogin' === ( $info->operation->name->value ?? null ) ) ) {
			$this->assert_provider_shape( $info );
			$this->assert_provider_sources();
			$this->provider_login = true;
			$this->provider_input = $this->checkout_value( $arguments['input'] );
			$oauth = $this->provider_input['oauthResponse'] ?? null;
			if ( ! in_array( $this->provider_input['provider'] ?? null, [ 'facebook', 'google', 'github', 'linkedin', 'oauth2-generic' ], true )
				|| 2 !== count( $this->provider_input ) || ! array_key_exists( 'provider', $this->provider_input ) || ! array_key_exists( 'oauthResponse', $this->provider_input ) || ! is_array( $oauth )
				|| 3 !== count( $oauth ) || ! array_key_exists( 'code', $oauth ) || ! array_key_exists( 'state', $oauth ) || ! array_key_exists( 'accountRevision', $oauth )
				|| ! is_string( $oauth['code'] ) || '' === $oauth['code'] || strlen( $oauth['code'] ) > 4096 || preg_match( '/[\x00-\x20\x7f]/', $oauth['code'] )
				|| ! is_string( $oauth['state'] ) || ! preg_match( '/\A[A-Za-z0-9_-]{43}\z/D', $oauth['state'] )
				|| ! is_string( $oauth['accountRevision'] ) || ! preg_match( '/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/Di', $oauth['accountRevision'] ) ) { $this->reject(); }
		}
		$payload_type = Type::getNamedType( $field->getType() );
		$expected_payload = [ 'login' => 'LoginPayload', 'logout' => 'LogoutPayload', 'refreshToken' => 'RefreshTokenPayload' ][ $this->purpose ];
		if ( $payload_type->name !== $expected_payload ) {
			$this->reject();
		}
		foreach ( $nodes as $node ) {
			$this->inspect_payload( $node->selectionSet, $payload_type, $info, [ $this->purpose ] );
		}
	}

	private function assert_native_receiver($receiver,$callback,$name): void {
		if (!$receiver) { $this->reject(); }
		$config=(new \ReflectionProperty(\WPGraphQL\Type\WPMutationType::class,'config'))->getValue($receiver);
		$native=(new \ReflectionProperty(\WPGraphQL\Type\WPMutationType::class,'mutation_name'))->getValue($receiver);
		if ($native !== $name || ($config['mutateAndGetPayload'] ?? null) !== $callback) { $this->reject(); }
	}
	public function enter_claim_preparation($input,$context,$info): void {
		$this->checkout_boundary();
		if ($this->claim_state !== 'captured' || $input !== $this->claim_input || $info !== $this->claim_info || $context !== $this->claim_context || (int)get_current_user_id() !== 0) { $this->reject(); }
		$this->claim_state='entered';
	}
	public function finish_claim_preparation(): void { if ($this->claim_state !== 'entered') { $this->reject(); } $this->claim_state='closed'; }
	/** User/input authority comes only from Headless's private pre-credential frame. */
	public function consume_login_claim(): array {
		$this->handler->qualify_login_claim_boundary();
		if ($this->purpose !== 'login' || $this->login_state !== 'captured' || !$this->handler->is_auth_detached() || (int)get_current_user_id() !== $this->starting_identity || $this->starting_identity !== 0) { $this->reject(); }
		$this->login_state='consumed';
		$frame=\WPGraphQL\Login\Auth\Auth::consume_guest_claim_frame();
		if (($frame['input'] ?? null) !== $this->login_input || !($frame['user'] ?? null) instanceof \WP_User || get_class($frame['user']) !== 'WP_User'
			|| !is_int($frame['user']->ID) || $frame['user']->ID <= 0 || !is_array($frame['claim'] ?? null)) { $this->reject(); }
		return $frame;
	}

	/** Only the fixed BFF operation; formatting/comments do not grant broader selections. */
	private function assert_provider_shape( ResolveInfo $info ): void {
		static $approved;
		if ( null === $approved ) {
			$approved = Printer::doPrint( Parser::parse( <<<'GRAPHQL'
mutation WlProviderLogin($provider: LoginProviderEnum!, $code: String!, $state: String!, $accountRevision: String!) {
  login(input: { provider: $provider, oauthResponse: { code: $code, state: $state, accountRevision: $accountRevision } }) {
    authToken authTokenExpiration refreshToken refreshTokenExpiration user { id databaseId }
  }
}
GRAPHQL
			)->definitions[0] );
		}
		if ( Printer::doPrint( $info->operation ) !== $approved ) { $this->reject(); }
	}

	/** Exact selected Headless guard and dependency source; never infer pins from runtime. */
	private function assert_provider_sources(): void {
		$sources = defined( 'WOOGRAPHQL_CART_SESSION_SOURCE_COHORT' ) ? WOOGRAPHQL_CART_SESSION_SOURCE_COHORT : null;
		try {
			foreach ( [ \WPGraphQL\Login\Mutation\Login::class, \WPGraphQL\Login\Auth\Auth::class,
				\WPGraphQL\Login\Auth\OAuthFlow::class, \WPGraphQL\Login\Auth\Client::class,
				\WPGraphQL\Login\Auth\ProviderRegistry::class, \WPGraphQL\Login\Auth\User::class,
				\WPGraphQL\Login\Utils\Utils::class, \WPGraphQL\Login\Auth\TokenManager::class,
				\WPGraphQL\Login\Auth\ProviderConfig\ProviderConfig::class,
				\WPGraphQL\Login\Auth\ProviderConfig\ProviderConfigStaticTrait::class,
				\WPGraphQL\Login\Auth\ProviderConfig\OAuth2\OAuth2Config::class,
				\WPGraphQL\Login\Auth\ProviderConfig\OAuth2\Google::class,
				\WPGraphQL\Login\Auth\ProviderConfig\OAuth2\Facebook::class,
				\WPGraphQL\Login\Auth\ProviderConfig\OAuth2\GitHub::class,
				\WPGraphQL\Login\Auth\ProviderConfig\OAuth2\LinkedIn::class,
				\WPGraphQL\Login\Auth\ProviderConfig\OAuth2\Generic::class,
				\WPGraphQL\Login\Type\Input\OAuthProviderResponseInput::class,
				\WPGraphQL\Login\Type\Enum\ProviderEnum::class,
				\WPGraphQL\Login\Vendor\Firebase\JWT\JWT::class,
				\WPGraphQL\Login\Vendor\Firebase\JWT\Key::class ] as $source ) {
				$expected = is_array( $sources ) ? ( $sources[ $source ] ?? null ) : null;
				$file = ( new \ReflectionClass( $source ) )->getFileName();
				if ( ! is_string( $expected ) || ! preg_match( '/\A[a-f0-9]{64}\z/D', $expected )
					|| ! $file || ! hash_equals( $expected, hash_file( 'sha256', $file ) ) ) { $this->reject(); }
			}
			$file = dirname( ( new \ReflectionClass( \WPGraphQL\Login\Auth\OAuthFlow::class ) )->getFileName(), 3 ) . '/wp-graphql-headless-login.php';
			$expected = is_array( $sources ) ? ( $sources['headless-login-bootstrap'] ?? null ) : null;
			if ( ! is_string( $expected ) || ! preg_match( '/\A[a-f0-9]{64}\z/D', $expected )
				|| ! is_file( $file ) || ! hash_equals( $expected, hash_file( 'sha256', $file ) ) ) { $this->reject(); }
		} catch ( \Throwable $error ) { $this->reject(); }
	}

	/** Preserve the pinned native Login factory; no replaced callback or prebuilt payload. */
	private function assert_provider_entry( $entry ): void {
		$this->assert_provider_sources();
		try {
			if ( ! $entry instanceof \Closure ) { $this->reject(); }
			$class = \WPGraphQL\Login\Mutation\Login::class;
			$reflection = new \ReflectionFunction( $entry );
			$factory = new \ReflectionMethod( $class, 'mutate_and_get_payload' );
			if ( ! $reflection->isStatic() || null !== $reflection->getClosureThis()
				|| ( $reflection->getClosureScopeClass() ? $reflection->getClosureScopeClass()->getName() : null ) !== $class
				|| $factory->getDeclaringClass()->getName() !== $class
				|| $reflection->getFileName() !== $factory->getFileName()
				|| $reflection->getStartLine() !== $factory->getStartLine() + 1 || $reflection->getEndLine() !== $factory->getEndLine() - 1
				|| [] !== $reflection->getStaticVariables() ) { $this->reject(); }
		} catch ( \Throwable $error ) { $this->reject(); }
	}

	private function inspect_payload( $selection, $type, ResolveInfo $info, array $path ) {
		foreach ( $this->collect( $selection, $type, $info ) as $nodes ) {
			foreach ( $nodes as $node ) {
				$next = array_merge( $path, [ $node->name->value ] );
				if ( ! $this->permits_path( $next, $type->name ) ) {
					$this->reject();
				}
				if ( null !== $node->selectionSet ) {
					$child = Type::getNamedType( $type->getField( $node->name->value )->getType() );
					if ( ! $child instanceof ObjectType ) {
						$this->reject();
					}
					$this->inspect_payload( $node->selectionSet, $child, $info, $next );
				}
			}
		}
	}

	private function permits_path( array $path, $parent_name ) {
		if ( $path[0] !== $this->purpose ) {
			return false;
		}
		if ( $this->provider_login ) {
			return ( 2 === count( $path ) && 'LoginPayload' === $parent_name
				&& in_array( $path[1], [ 'authToken', 'authTokenExpiration', 'refreshToken', 'refreshTokenExpiration', 'user' ], true ) )
				|| ( 3 === count( $path ) && 'user' === $path[1] && 'User' === $parent_name && in_array( $path[2], [ 'id', 'databaseId' ], true ) );
		}
		if ( 'refreshToken' === $this->purpose ) {
			return 2 === count( $path ) && 'RefreshTokenPayload' === $parent_name
				&& in_array( $path[1], [ 'authToken', 'authTokenExpiration', 'success', 'clientMutationId', '__typename' ], true );
		}
		if ( 2 === count( $path ) ) {
			$allowed = 'login' === $this->purpose
				? [ 'authToken', 'authTokenExpiration', 'refreshToken', 'refreshTokenExpiration', 'user', 'customer', 'sessionToken', 'clientMutationId', '__typename' ]
				: [ 'success', 'clientMutationId', '__typename' ];
			return $parent_name === ( 'login' === $this->purpose ? 'LoginPayload' : 'LogoutPayload' ) && in_array( $path[1], $allowed, true );
		}
		if ( 3 === count( $path ) && 'login' === $this->purpose ) {
			if ( 'user' === $path[1] && 'User' === $parent_name ) {
				return in_array( $path[2], [ 'id', 'databaseId', 'name', 'username', '__typename' ], true );
			}
			if ( 'customer' === $path[1] && 'Customer' === $parent_name ) {
				return in_array( $path[2], [ 'id', 'databaseId', 'username', 'firstName', 'lastName', '__typename' ], true );
			}
		}
		return false;
	}

	private function permits_field( ResolveInfo $info ) {
		if ( 1 === count( $info->path ) ) {
			return $info->parentType === $info->schema->getMutationType()
				&& ( ( ! $this->provider_login && '__typename' === $info->fieldName ) || ( (string) $info->path[0] === $this->response_key && $info->fieldName === $this->purpose ) );
		}
		return (string) $info->path[0] === $this->response_key
			&& null !== $this->completed_identity
			&& $this->permits_path( $info->unaliasedPath, $info->parentType->name );
	}

	/** Verify the callback's completed account identity before any payload field. */
	public function mutation_response( $payload, $input, $unfiltered_input, $context, $info, $mutation_name ) {
        if($this->cart_mutation_name!==null&&$mutation_name===$this->cart_mutation_name){$this->cart_mutation_response($payload,$input,$unfiltered_input,$context,$info,$mutation_name);return;}
		if ($this->claim_key !== null) { if ($this->claim_state !== 'closed' || $info !== $this->claim_info || $input !== $this->claim_input || $mutation_name !== 'prepareGuestCartClaim') { $this->reject(); } return; }
		if ( null !== $this->buy_now_name ) {
			if ( $this->failed || 'closed' !== $this->buy_now_state || $mutation_name !== $this->buy_now_name
				|| ! $info instanceof ResolveInfo || $this->operation !== $info->operation || $this->schema !== $info->schema
				|| $this->starting_identity !== (int)get_current_user_id() ) { $this->reject(); }
		}
		if ( null === $this->purpose ) {
			return;
		}
		if ( $this->failed || ! $info instanceof ResolveInfo || $this->operation !== $info->operation
			|| $this->schema !== $info->schema || ! $this->handler->is_auth_detached()
			|| ! is_string( $mutation_name ) || lcfirst( $mutation_name ) !== $this->purpose
			|| ! $this->permits_field( $info ) || null !== $this->completed_identity ) {
			$this->reject();
		}
		$id = (int) get_current_user_id();
		if ( 'login' === $this->purpose ) {
			if ( $id <= 0 || ! is_array( $payload ) || ! isset( $payload['id'], $payload['user']->ID )
				|| $id !== (int) $payload['id'] || $id !== (int) $payload['user']->ID ) {
				$this->reject();
			}
		} elseif ( 'refreshToken' === $this->purpose ) {
			if ( ! is_array( $payload ) || ! isset( $payload['success'] ) || ! is_bool( $payload['success'] ) ) { $this->reject(); }
			if ( true === $payload['success'] ) {
				if ( $id <= 0 || ( $this->starting_identity > 0 && $id !== $this->starting_identity )
					|| ! isset( $payload['authToken'], $payload['authTokenExpiration'] )
					|| ! is_string( $payload['authToken'] ) || '' === trim( $payload['authToken'] )
					|| ! is_int( $payload['authTokenExpiration'] ) || $payload['authTokenExpiration'] <= 0 ) { $this->reject(); }
			} elseif ( $id !== $this->starting_identity || null !== ( $payload['authToken'] ?? null )
				|| null !== ( $payload['authTokenExpiration'] ?? null ) ) { $this->reject(); }
		} elseif ( 0 !== $id ) {
			$this->reject();
		}
		$this->completed_identity = $id;
	}

	public function pre_resolve( $value, $source, $args, $context, $info, $type_name, $field_key, $field, $resolver ) {
		if ( 'login' === $this->purpose && $info instanceof ResolveInfo && $this->operation === $info->operation
			&& $this->schema === $info->schema && $this->handler->is_auth_detached()
			&& $this->permits_field( $info ) && [ 'login', 'sessionToken' ] === $info->unaliasedPath ) {
			return null;
		}
		return $value;
	}

	/** Expand executable fields using the executor's coerced directives and fragment applicability. */
	private function collect( $selection_set, ObjectType $type, ResolveInfo $info, array &$visited = [] ) {
		$fields = [];
		if ( null === $selection_set ) {
			return $fields;
		}
		foreach ( $selection_set->selections as $node ) {
			$skip = Values::getDirectiveValues( Directive::skipDirective(), $node, $info->variableValues, $info->schema );
			$include = Values::getDirectiveValues( Directive::includeDirective(), $node, $info->variableValues, $info->schema );
			if ( true === ( $skip['if'] ?? false ) || false === ( $include['if'] ?? true ) ) {
				continue;
			}
			if ( $node instanceof FieldNode ) {
				$key = $node->alias->value ?? $node->name->value;
				$fields[ $key ][] = $node;
				continue;
			}
			if ( $node instanceof FragmentSpreadNode ) {
				$name = $node->name->value;
				if ( isset( $visited[ $name ] ) || ! isset( $info->fragments[ $name ] ) ) {
					continue;
				}
				$visited[ $name ] = true;
				$node = $info->fragments[ $name ];
			} elseif ( ! $node instanceof InlineFragmentNode ) {
				continue;
			}
			$condition = null === $node->typeCondition ? $type : $info->schema->getType( $node->typeCondition->name->value );
			if ( $condition !== $type && ! ( $condition instanceof AbstractType && $info->schema->isSubType( $condition, $type ) ) ) {
				continue;
			}
			foreach ( $this->collect( $node->selectionSet, $type, $info, $visited ) as $key => $nodes ) {
				$fields[ $key ] = array_merge( $fields[ $key ] ?? [], $nodes );
			}
		}
		return $fields;
	}

	private function selects_customer_token( ResolveInfo $info ) {
		$type = 'mutation' === $info->operation->operation ? $info->schema->getMutationType() : $info->schema->getQueryType();
		return $this->has_customer_token( $info->operation->selectionSet, $type, $info );
	}

	private function has_customer_token( $selection, ObjectType $type, ResolveInfo $info ) {
		foreach ( $this->collect( $selection, $type, $info ) as $nodes ) {
			foreach ( $nodes as $node ) {
				$name = $node->name->value;
				if ( ( 'Customer' === $type->name && 'sessionToken' === $name )
					|| ( 'User' === $type->name && 'wooSessionToken' === $name ) ) {
					return true;
				}
				if ( '__typename' === $name || null === $node->selectionSet ) {
					continue;
				}
				$child = Type::getNamedType( $type->getField( $name )->getType() );
				$types = $child instanceof AbstractType ? $info->schema->getPossibleTypes( $child ) : [ $child ];
				foreach ( $types as $possible ) {
					if ( $possible instanceof ObjectType && $this->has_customer_token( $node->selectionSet, $possible, $info ) ) {
						return true;
					}
				}
			}
		}
		return false;
	}
}
