<?php
/** Actual Lifecycle/WP_Hook/Stripe callback and helper; controlled handler and
 * reflection-created Stripe receiver. The qualification-only composition control
 * extracts its exact production method with recorded prerequisite/source seams;
 * it does not qualify the complete customer/cart/checkout graph.
 * No WordPress bootstrap, SQL, HTTP or provider. */
namespace WPGraphQL\WooCommerce\Utils {
 final class QL_Session_Handler {
  public function has_cart_quote_invocation(){return true;}
  public function has_cart_coupon_invocation(){return false;}
  public function protects_checkout_order(){return false;}
  public function is_cart_operation_callback(...$args){return false;}
 }
}
namespace {
 $wp=rtrim(getenv('WL_WORDPRESS_SOURCE')?:'','/');$stripe=rtrim(getenv('WL_STRIPE_SOURCE')?:'','/');
 if(!$wp||!$stripe){fwrite(STDERR,"Native WordPress and Stripe sources required.\n");exit(2);}
 define('ABSPATH',$wp.'/');require $wp.'/wp-includes/plugin.php';require rtrim(getenv('WL_WPGRAPHQL_SOURCE')?:'','/').'/vendor/autoload.php';
 require $stripe.'/includes/compat/trait-wc-stripe-pre-orders.php';
 require $stripe.'/includes/payment-methods/class-wc-stripe-express-checkout-helper.php';
 require $stripe.'/includes/payment-methods/class-wc-stripe-express-checkout-element.php';
 $root=dirname(__DIR__,2);foreach(['error','http-boundary','method-count','lifecycle'] as $file){require $root.'/includes/utils/class-cart-session-'.$file.'.php';}
 use WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle as Lifecycle;
 use WPGraphQL\WooCommerce\Utils\Cart_Session_Error;
 function address_set($object,$key,$value){(new ReflectionProperty($object,$key))->setValue($object,$value);}
 function address_call($object,$method,...$args){return(new ReflectionMethod($object,$method))->invoke($object,...$args);}
 function address_expect($ok){if(!$ok){throw new RuntimeException('Assertion failed');}}
 function address_denied($call){try{$call();}catch(Cart_Session_Error $e){return;}throw new RuntimeException('Expected refusal');}
 /** The final lifecycle's actual qualification body, without fabricating a full
  * WC customer/cart/datastore/checkout graph merely to observe optional autoload.
  * If it invokes the optional dependency, that helper is the actual lifecycle's.
  */
 function address_query_probe(Lifecycle $l): object {
  $method=new ReflectionMethod(Lifecycle::class,'qualify_cart_query_sources');
  $lines=file($method->getFileName());
  $source=implode('',array_slice($lines,$method->getStartLine()-1,$method->getEndLine()-$method->getStartLine()+1));
  return eval('return new class($l) {
   public const CART_QUERY_SOURCES=\\WPGraphQL\\WooCommerce\\Utils\\Cart_Session_Lifecycle::CART_QUERY_SOURCES;
   public array $events=[];
   private $lifecycle;
   public function __construct($l){$this->lifecycle=$l;}
   private function assert_objects(){ $this->events[]="objects"; }
   private function assert_checkout_origin_boundary(){ $this->events[]="origin"; }
   private function qualified_source($source,&$digests){ $this->events[]=$source; }
   private function assert_cart_query_empty_dependencies(){ $this->events[]="empty-dependencies"; }
   private function assert_cart_shipping_address_dependency(){ address_call($this->lifecycle,"assert_cart_shipping_address_dependency"); }
   '.$source.'
  };');
 }
 function address_fixture($freeze=true):array {
  global $wp;$GLOBALS['wp_filter']=[];$GLOBALS['wp_current_filter']=[];$GLOBALS['wp_actions']=[];$_POST=[];
  $receiver=(new ReflectionClass('WC_Stripe_Express_Checkout_Element'))->newInstanceWithoutConstructor();
  $receiver->express_checkout_helper=(new ReflectionClass('WC_Stripe_Express_Checkout_Helper'))->newInstanceWithoutConstructor();
  $l=new Lifecycle(new \WPGraphQL\WooCommerce\Utils\QL_Session_Handler(),'woocommerce-session',[]);
  $sources=['WP_Hook'=>hash_file('sha256',$wp.'/wp-includes/class-wp-hook.php'),'WC_Stripe_Express_Checkout_Helper'=>hash_file('sha256',(new ReflectionClass('WC_Stripe_Express_Checkout_Helper'))->getFileName())];
  address_set($l,'sources',$sources);address_set($l,'manifest',[[
   'hook'=>'woocommerce_cart_needs_shipping_address','priority'=>11,'accepted_args'=>1,'kind'=>'method',
   'class'=>'WC_Stripe_Express_Checkout_Element','method'=>'filter_cart_needs_shipping_address','instance'=>true,
   'sha256'=>hash_file('sha256',(new ReflectionClass($receiver))->getFileName()),'stable_registry'=>true,'nonstreaming'=>true,
  ]]);
  add_filter('all',[$l,'guard_sanitizer_dispatch'],PHP_INT_MIN,1);
  add_filter('woocommerce_cart_needs_shipping_address',[$receiver,'filter_cart_needs_shipping_address'],11,1);
  if($freeze){address_call($l,'cohort',true);}return[$l,$receiver];
 }
 $cases=[];
 $cases['native non-subscription Stripe preserves empty and physical cart address values']=function(){address_fixture();foreach([false,true] as $value){address_expect(apply_filters('woocommerce_cart_needs_shipping_address',$value)===$value);}};
 $cases['qualification-only source checks do not invoke optional subscription autoload']=function(){
  [$l]=address_fixture();$probe=address_query_probe($l);$calls=0;
  $loader=static function($name)use(&$calls){if($name==='WC_Subscriptions_Product'){++$calls;}};spl_autoload_register($loader);
  try{foreach([1,2] as $_){$probe->qualify_cart_query_sources();}address_expect($calls===0);
   $expected=array_merge(['objects','origin'],Lifecycle::CART_QUERY_SOURCES,['empty-dependencies']);address_expect($probe->events===array_merge($expected,$expected));
  }finally{spl_autoload_unregister($loader);}
 };
 $cases['each actual native dispatch re-probes subscription availability']=function(){
  address_fixture();$calls=0;$loader=static function($name)use(&$calls){if($name==='WC_Subscriptions_Product'){++$calls;}};spl_autoload_register($loader);
  try{address_expect(apply_filters('woocommerce_cart_needs_shipping_address',true)===true&&$calls===2);
   address_expect(apply_filters('woocommerce_cart_needs_shipping_address',false)===false&&$calls===4);
  }finally{spl_autoload_unregister($loader);}
 };
 $cases['unchanged autoloader mutating a later dispatch is not negatively cached']=function(){
  address_fixture();$calls=0;$loader=static function($name)use(&$calls){if($name==='WC_Subscriptions_Product'&&++$calls===3){add_filter('woocommerce_cart_needs_shipping_address',static fn($v)=>$v,12);}};spl_autoload_register($loader);
  try{address_expect(apply_filters('woocommerce_cart_needs_shipping_address',true)===true&&$calls===2);
   address_denied(fn()=>apply_filters('woocommerce_cart_needs_shipping_address',true));address_expect($calls===3);
  }finally{spl_autoload_unregister($loader);}
 };
 $cases['helper substitution rejects before native helper invocation']=function(){[$l,$r]=address_fixture();$r->express_checkout_helper=new stdClass();address_denied(fn()=>apply_filters('woocommerce_cart_needs_shipping_address',true));};
 $cases['receiver substitution rejects against frozen binding']=function(){[$l,$r]=address_fixture();remove_filter('woocommerce_cart_needs_shipping_address',[$r,'filter_cart_needs_shipping_address'],11);$replacement=clone $r;add_filter('woocommerce_cart_needs_shipping_address',[$replacement,'filter_cart_needs_shipping_address'],11,1);address_denied(fn()=>apply_filters('woocommerce_cart_needs_shipping_address',true));};
 $cases['additional callback rejects before execution']=function(){address_fixture();$calls=0;add_filter('woocommerce_cart_needs_shipping_address',static function($v)use(&$calls){++$calls;return $v;},12);address_denied(fn()=>apply_filters('woocommerce_cart_needs_shipping_address',true));address_expect($calls===0);};
 $cases['missing helper pin rejects before availability autoload']=function(){[$l]=address_fixture();address_set($l,'sources',['WP_Hook'=>hash_file('sha256',ABSPATH.'wp-includes/class-wp-hook.php')]);$calls=0;$loader=static function($name)use(&$calls){if($name==='WC_Subscriptions_Product'){++$calls;}};spl_autoload_register($loader);try{address_denied(fn()=>apply_filters('woocommerce_cart_needs_shipping_address',true));address_expect($calls===0);}finally{spl_autoload_unregister($loader);}};
 $cases['wrong callback source rejects before optional autoload']=function(){
  [$l]=address_fixture();$records=(new ReflectionProperty($l,'manifest'))->getValue($l);$records[0]['sha256']=str_repeat('0',64);address_set($l,'manifest',$records);
  $calls=0;$loader=static function($name)use(&$calls){if($name==='WC_Subscriptions_Product'){++$calls;}};spl_autoload_register($loader);
  try{address_denied(fn()=>apply_filters('woocommerce_cart_needs_shipping_address',true));address_expect($calls===0);}finally{spl_autoload_unregister($loader);}
 };
 $cases['autoload registry mutation rejects before native callback']=function(){[$l]=address_fixture();$loader=static function($name){if($name==='WC_Subscriptions_Product'){add_filter('woocommerce_cart_needs_shipping_address',static fn($v)=>$v,12);}};spl_autoload_register($loader);try{address_denied(fn()=>apply_filters('woocommerce_cart_needs_shipping_address',true));}finally{spl_autoload_unregister($loader);}};
 $cases['autoload helper receiver mutation rejects before native callback']=function(){
  [$l,$r]=address_fixture();$loader=static function($name)use($r){if($name==='WC_Subscriptions_Product'){$r->express_checkout_helper=clone $r->express_checkout_helper;}};spl_autoload_register($loader);
  try{address_denied(fn()=>apply_filters('woocommerce_cart_needs_shipping_address',true));}finally{spl_autoload_unregister($loader);}
 };
 $cases['autoload source rewrite invalidates digests before callback dispatch']=function(){
  [$l]=address_fixture(false);$path=tempnam(sys_get_temp_dir(),'wl-address-source-');chmod($path,0600);
  $original='<?php function wl_address_source_guard($v){return $v;} // AAA';
  file_put_contents($path,$original);require $path;$records=(new ReflectionProperty($l,'manifest'))->getValue($l);
  $records[]=['hook'=>'graphql_mutation_input','priority'=>10,'accepted_args'=>1,'kind'=>'function','function'=>'wl_address_source_guard','sha256'=>hash_file('sha256',$path),'stable_registry'=>true,'nonstreaming'=>true];
  address_set($l,'manifest',$records);add_filter('graphql_mutation_input','wl_address_source_guard',10,1);address_call($l,'cohort',true);
  $loader=static function($name)use($l,$path,$original){if($name==='WC_Subscriptions_Product'){
   // Populate during autoload too: the after-boundary clear must also survive.
   address_call($l,'source_digest',$path);file_put_contents($path,str_replace('AAA','BBB',$original));
  }};spl_autoload_register($loader);
  try{address_denied(fn()=>apply_filters('woocommerce_cart_needs_shipping_address',true));}finally{spl_autoload_unregister($loader);unlink($path);}
 };
 $cases['throwing optional autoloader retains no successful digest memo']=function(){
  [$l]=address_fixture();address_call($l,'source_digest',ABSPATH.'wp-includes/class-wp-hook.php');
  $loader=static function($name){if($name==='WC_Subscriptions_Product'){throw new LogicException('Controlled optional autoload failure');}};spl_autoload_register($loader);
  try{$thrown=false;try{apply_filters('woocommerce_cart_needs_shipping_address',true);}catch(LogicException $e){$thrown=true;}
   address_expect($thrown&&(new ReflectionProperty($l,'source_digests'))->getValue($l)===[]);
  }finally{spl_autoload_unregister($loader);}
 };
 // Last: PHP classes cannot be unloaded. A resolvable subscription class must
 // refuse before the native helper can enter product/cart/subscription work.
 $cases['autoload-resolvable subscriptions reject before native branch']=function(){address_fixture();$calls=0;$loader=static function($name)use(&$calls){if($name==='WC_Subscriptions_Product'){++$calls;eval('class WC_Subscriptions_Product {}');}};spl_autoload_register($loader);try{address_denied(fn()=>apply_filters('woocommerce_cart_needs_shipping_address',true));address_expect($calls===1);}finally{spl_autoload_unregister($loader);}};
 $failed=[];foreach($cases as $name=>$test){try{$test();}catch(Throwable $e){$failed[]=$name;fwrite(STDERR,$name.': '.$e->getMessage()."\n");}}
 echo json_encode(['suite'=>'native-stripe-shipping-address','cases'=>count($cases),'failed'=>$failed,'limits'=>'Actual callback/helper/lifecycle/WP dispatch; controlled handler and reflection-created Stripe objects. Qualification-only composition extracts the actual method with recorded prerequisite/source seams, not complete cart/checkout graph admission. No SQL, HTTP, provider, full bootstrap or subscription support.'])."\n";exit($failed?1:0);
}
