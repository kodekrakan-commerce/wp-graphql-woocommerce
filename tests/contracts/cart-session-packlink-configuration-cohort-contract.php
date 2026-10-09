<?php
/** Actual Lifecycle collection/admission/dispatch and native WP hooks. Handler and
 * Scope mode are controlled; no binding bootstrap, native count, constructors or SQL. */
namespace WPGraphQL\WooCommerce\Utils {
 final class QL_Session_Handler {
  public bool $failed=false;
  public function fail_checkout_order():never{$this->failed=true;throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
  public function protects_checkout_order():bool{return true;}
  public function is_cart_operation_callback($hook,$callback,$priority,$arguments):bool{return false;}
  public function has_cart_coupon_invocation():bool{return false;}
  public function has_cart_quote_invocation():bool{return false;}
 }
 final class Cart_Session_Error extends \RuntimeException {public const UNAVAILABLE='WL_CART_SESSION_UNAVAILABLE';}
}
namespace {
 $wp=rtrim(getenv('WL_WORDPRESS_SOURCE')?:'','/');$pack=rtrim(getenv('WL_PACKLINK_SOURCE')?:'','/');
 if(!$wp||!$pack){fwrite(STDERR,"WordPress and Packlink source roots required.\n");exit(2);}
 require $wp.'/wp-includes/plugin.php';
 require $pack.'/Components/Checkout/class-guarded-checkout-scope.php';
 foreach(['method-count','lifecycle','packlink-scope'] as $name){require dirname(__DIR__,2).'/includes/utils/class-cart-session-'.$name.'.php';}
 use WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle as Lifecycle;
 use WPGraphQL\WooCommerce\Utils\Cart_Session_Method_Count as Count;
 use WPGraphQL\WooCommerce\Utils\Cart_Session_Packlink_Scope as Scope;
 function configuration_known($value){++$GLOBALS['configuration_calls'];return $value;}
 function configuration_field($object,$field,$value):void{(new ReflectionProperty($object,$field))->setValue($object,$value);}
 function configuration_call($object,$method,...$args){return (new ReflectionMethod($object,$method))->invoke($object,...$args);}
 function configuration_expect($value):void{if(!$value){throw new RuntimeException('Configuration cohort assertion');}}
 function configuration_cohort_fixture(array $explicit=[]):array {
  $GLOBALS['wp_filter']=[];$GLOBALS['wp_current_filter']=[];$GLOBALS['configuration_calls']=0;
  $handler=new \WPGraphQL\WooCommerce\Utils\QL_Session_Handler();$life=(new ReflectionClass(Lifecycle::class))->newInstanceWithoutConstructor();
  configuration_field($life,'handler',$handler);configuration_field($life,'packlink_binding_attempted',true);
  $sources=[];foreach([Lifecycle::class,get_class($handler),'WP_Hook'] as $class){$sources[$class]=hash_file('sha256',(new ReflectionClass($class))->getFileName());}
  configuration_field($life,'sources',$sources);
  $record=['hook'=>'get_terms','priority'=>10,'accepted_args'=>1,'kind'=>'function','function'=>'configuration_known','sha256'=>hash_file('sha256',__FILE__),'stable_registry'=>true,'nonstreaming'=>true];
  if($explicit){$record['requires_empty_hooks']=$explicit;}
  configuration_field($life,'manifest',[$record]);configuration_call($life,'collect_empty_hooks');
  add_filter('all',[$life,'guard_sanitizer_dispatch'],PHP_INT_MIN,1);
  return [$life,$handler];
 }
 function configuration_denied(callable $call,$handler):void {
  try{$call();}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $error){configuration_expect($handler->failed&&$GLOBALS['configuration_calls']===0);return;}
  throw new RuntimeException('Expected protected refusal');
 }
 $cases=[];
 $cases['automatic Pack empty list excludes only configuration read callbacks']=static function(){
  [$life]=configuration_cohort_fixture();$empty=(new ReflectionProperty($life,'empty_hooks'))->getValue($life);
  configuration_expect(array_intersect(Count::READ_CALLBACK_HOOKS,$empty)===[]&&in_array('gettext',$empty,true)&&in_array('parse_term_query',$empty,true));
 };
 $cases['all eight read hooks remain in attempted Pack cohort after preflight']=static function(){
  [$life]=configuration_cohort_fixture();configuration_expect(array_diff(Count::READ_CALLBACK_HOOKS,configuration_call($life,'cohort_hooks'))===[]);
 };
 $cases['explicit manifest read emptiness still rejects reviewed callback']=static function(){
  [$life,$handler]=configuration_cohort_fixture(['get_terms']);add_filter('get_terms','configuration_known',10,1);
  configuration_denied(static fn()=>configuration_call($life,'cohort',false),$handler);
 };
 $cases['configuration callback admission uses existing reviewed descriptor']=static function(){
  [$life,$handler]=configuration_cohort_fixture();add_filter('get_terms','configuration_known',10,1);
  configuration_call($life,'cohort',false);configuration_call($life,'assert_shipping_configuration_callbacks',['get_terms']);
  configuration_expect(!$handler->failed&&$GLOBALS['configuration_calls']===0);
 };
 $cases['read registry remains qualified outside active count']=static function(){
  [$life,$handler]=configuration_cohort_fixture();add_filter('locale','configuration_known',10,1);
  configuration_denied(static fn()=>configuration_call($life,'cohort',false),$handler);
 };
 $cases['protected pricing dispatch refuses reviewed configuration callback before execution']=static function(){
  [$life,$handler]=configuration_cohort_fixture();add_filter('get_terms','configuration_known',10,1);
  configuration_call($life,'cohort',false);$scope=(new ReflectionClass(Scope::class))->newInstanceWithoutConstructor();configuration_field($scope,'mode','ordinary');configuration_field($life,'packlink_scope',$scope);
  configuration_denied(static fn()=>apply_filters('get_terms',[]),$handler);
 };
 $failed=[];foreach($cases as $name=>$case){try{$case();}catch(Throwable $error){$failed[]=$name;fwrite(STDERR,$name.': '.$error->getMessage()."\n");}}
 echo json_encode(['suite'=>'packlink-configuration-cohort','cases'=>count($cases),'failed'=>$failed,'limits'=>'Actual Lifecycle finite empty/cohort lists, reviewed descriptor check and WP before-callback dispatch. Reflection-seeded handler/Scope mode and local source hashes are controlled. No active Pack bootstrap, count/preflight origin, constructor, native SQL/HTTP or pricing acceptance.'])."\n";exit($failed?1:0);
}
