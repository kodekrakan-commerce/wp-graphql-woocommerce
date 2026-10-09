<?php
/** Actual Lifecycle/WP_Hook/Stripe callback and helper; controlled handler and
 * reflection-created Stripe receiver. No WordPress bootstrap, SQL or provider. */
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
 $cases['helper substitution rejects before native helper invocation']=function(){[$l,$r]=address_fixture();$r->express_checkout_helper=new stdClass();address_denied(fn()=>apply_filters('woocommerce_cart_needs_shipping_address',true));};
 $cases['receiver substitution rejects against frozen binding']=function(){[$l,$r]=address_fixture();remove_filter('woocommerce_cart_needs_shipping_address',[$r,'filter_cart_needs_shipping_address'],11);$replacement=clone $r;add_filter('woocommerce_cart_needs_shipping_address',[$replacement,'filter_cart_needs_shipping_address'],11,1);address_denied(fn()=>apply_filters('woocommerce_cart_needs_shipping_address',true));};
 $cases['additional callback rejects before execution']=function(){address_fixture();$calls=0;add_filter('woocommerce_cart_needs_shipping_address',static function($v)use(&$calls){++$calls;return $v;},12);address_denied(fn()=>apply_filters('woocommerce_cart_needs_shipping_address',true));address_expect($calls===0);};
 $cases['missing helper pin rejects before availability autoload']=function(){[$l]=address_fixture();address_set($l,'sources',['WP_Hook'=>hash_file('sha256',ABSPATH.'wp-includes/class-wp-hook.php')]);$calls=0;$loader=static function($name)use(&$calls){if($name==='WC_Subscriptions_Product'){++$calls;}};spl_autoload_register($loader);try{address_denied(fn()=>apply_filters('woocommerce_cart_needs_shipping_address',true));address_expect($calls===0);}finally{spl_autoload_unregister($loader);}};
 $cases['autoload registry mutation rejects before native callback']=function(){[$l]=address_fixture();$loader=static function($name){if($name==='WC_Subscriptions_Product'){add_filter('woocommerce_cart_needs_shipping_address',static fn($v)=>$v,12);}};spl_autoload_register($loader);try{address_denied(fn()=>apply_filters('woocommerce_cart_needs_shipping_address',true));}finally{spl_autoload_unregister($loader);}};
 // Last: PHP classes cannot be unloaded. A resolvable subscription class must
 // refuse before the native helper can enter product/cart/subscription work.
 $cases['autoload-resolvable subscriptions reject before native branch']=function(){address_fixture();$calls=0;$loader=static function($name)use(&$calls){if($name==='WC_Subscriptions_Product'){++$calls;eval('class WC_Subscriptions_Product {}');}};spl_autoload_register($loader);try{address_denied(fn()=>apply_filters('woocommerce_cart_needs_shipping_address',true));address_expect($calls===1);}finally{spl_autoload_unregister($loader);}};
 $failed=[];foreach($cases as $name=>$test){try{$test();}catch(Throwable $e){$failed[]=$name;fwrite(STDERR,$name.': '.$e->getMessage()."\n");}}
 echo json_encode(['suite'=>'native-stripe-shipping-address','cases'=>count($cases),'failed'=>$failed,'limits'=>'Actual callback/helper/lifecycle/WP dispatch; controlled handler and reflection-created Stripe objects; no SQL, provider, full bootstrap or subscription support.'])."\n";exit($failed?1:0);
}
