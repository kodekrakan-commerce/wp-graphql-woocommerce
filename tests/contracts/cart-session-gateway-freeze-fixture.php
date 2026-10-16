<?php
/** Actual native WP dispatcher, WC_Payment_Gateways/COD and retained guard_request.
 * No site bootstrap, settings, identity, SQL, order/payment or output boundary.
 * Controlled WC_Payment_Gateway settings base, translation/options, handler
 * callback classifier/scope and schema registry. Native schema getter, request
 * classification, eager-type registration and core pointer registration run.
 * Full schema construction is controlled; no application/site schema claim.
 * A named factory selects native COD only.
 */
namespace GraphQL\Error {
 interface ProvidesExtensions { public function getExtensions(): ?array; }
 class UserError extends \Exception {}
}
namespace WPGraphQL { class AppContext {} }
namespace WPGraphQL\Registry {
 // Controlled application schema construction; the eager-type decision is native.
 class SchemaRegistry {
  public function get_schema() {
   $GLOBALS['schema_calls']++;
   $registry=new TypeRegistry();
   $registry->register_object_type('SimpleProductVariation',['eagerlyLoadType'=>true]);
   $GLOBALS['schema_introspection']=\WPGraphQL::is_introspection_query();
   $GLOBALS['schema_eager_types']=(new \ReflectionProperty(TypeRegistry::class,'eager_type_map'))->getValue($registry);
   if(str_starts_with($GLOBALS['case'],'schema-')){require $GLOBALS['schema_admin_filters'];}
   return new \stdClass();
  }
 }
}
namespace {
 error_reporting(E_ALL);ini_set('display_errors','0');ini_set('log_errors','0');
 define('ABSPATH','/not-a-site/');
 $wp=rtrim(getenv('WL_WORDPRESS_SOURCE'),'/');$woo=rtrim(getenv('WL_WOOCOMMERCE_SOURCE'),'/');$gql=rtrim(getenv('WL_WPGRAPHQL_SOURCE'),'/');
 require $wp.'/wp-includes/plugin.php';
 require dirname(__DIR__,2).'/includes/utils/class-cart-session-error.php';
 require dirname(__DIR__,2).'/includes/utils/class-cart-session-method-count.php';
 require (getenv('WL_GATEWAY_LIFECYCLE_SOURCE')?:dirname(__DIR__,2).'/includes/utils/class-cart-session-lifecycle.php');
 require $gql.'/vendor/autoload.php';
 require $gql.'/src/WPGraphQL.php';
 (new \ReflectionProperty('WPGraphQL','instance'))->setValue(null,(new \ReflectionClass('WPGraphQL'))->newInstanceWithoutConstructor());
 function wp_get_current_user(){return new \stdClass();}
 function get_bloginfo($key){return 'https://synthetic.example.invalid';}
 function is_valid_graphql_name($name){return preg_match('/^[_A-Za-z][_0-9A-Za-z]*$/D',$name)===1;}
 function __($s,$domain=null){return $s;}
 function is_admin(){return false;}
 function is_customize_preview(){return false;}
 function wp_prime_option_caches($keys){$GLOBALS['primed_option_keys']=$keys;}
 function get_option($key,$default=false){return $key==='woocommerce_gateway_order'?[]:$default;}
 #[\AllowDynamicProperties]
 class WC_Payment_Gateway {
  public function init_settings(){}
  public function get_option($key,$default=''){return $default;}
  public function get_option_key(){return 'woocommerce_'.$this->id.'_settings';}
 }
 class GatewayFenceHandler {
  // This gateway-only fixture never enters protected checkout creation.
  public function protects_checkout_order(){return false;}
  public function is_cart_operation_callback($h,$c,$p,$a){return false;}
  public function has_owned_scope(){return false;}
 }
 class UnqualifiedGateway extends WC_Payment_Gateway {
  public $id='unknown';
  public function __construct(){if($GLOBALS['case']==='unknown-completion'){add_action('wc_payment_gateways_initialized','gateway_unknown_completion',11,1);}else{add_filter('woocommerce_payment_complete_order_status','gateway_unknown_status',11,3);}}
 }
 function gateway_unknown_status($v){return $v;}
 function gateway_unknown_completion($manager){$GLOBALS['unknown_completion_calls']++;}
 function gateway_unknown_factory($v){$GLOBALS['unknown_factory_calls']++;return $v;}
 function gateway_selected_factory($v){$GLOBALS['factory_calls']++;return in_array($GLOBALS['case'],['unknown-created-callback','unknown-completion'],true)?['WC_Gateway_COD','UnqualifiedGateway']:['WC_Gateway_COD'];}
 require $woo.'/vendor/automattic/jetpack-constants/src/class-constants.php';
 require $woo.'/includes/gateways/cod/class-wc-gateway-cod.php';
 require $woo.'/includes/class-wc-payment-gateways.php';
 $GLOBALS['case']=$argv[1]??'';$GLOBALS['factory_calls']=0;$GLOBALS['unknown_factory_calls']=0;$GLOBALS['unknown_completion_calls']=0;$GLOBALS['schema_calls']=0;
 function ensure($b){if(!$b){throw new \RuntimeException('Controlled gateway assertion failed');}}
 function singleton(){return (new \ReflectionProperty('WC_Payment_Gateways','_instance'))->getValue();}
 try {
  ensure(hash_file('sha256',$gql.'/src/Registry/TypeRegistry.php')==='f8c3f6af8596a01faa88f09a51637bf0b435ebc86fd3946dcaccdadf45b059cc');
  ensure(hash_file('sha256',$woo.'/includes/class-wc-payment-gateways.php')==='5cafb8ae2ee340945438b9d27bebd6a635a87163efec3f08ff5164eaea4eea21');
  ensure(hash_file('sha256',$wp.'/wp-includes/class-wp-hook.php')==='b839c0e5672246bca8db1ab781ec8835f7732f253c375a237cbf6ec536e8d12e');
  ensure(hash_file('sha256',$woo.'/includes/gateways/cod/class-wc-gateway-cod.php')==='0c0cbfe061653acbc79a8c67b9ea440c9261dfc7399df18b232f5688b404f183');
  $GLOBALS['schema_admin_filters']=$wp.'/wp-admin/includes/admin-filters.php';
  $pointer_file=$wp.'/wp-admin/includes/class-wp-internal-pointers.php';
  ensure(hash_file('sha256',$GLOBALS['schema_admin_filters'])==='cdf2b61a87f8a1e59eca31a7f528178eb8391c3532678594fb3737036ad9320b');
  ensure(hash_file('sha256',$pointer_file)==='d97f51774dc08705066a88b3cdb18d091ea05e468496073935ec8a48c5bbc6b1');
  require_once $pointer_file;
  $reflection=new \ReflectionClass(\WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle::class);$life=$reflection->newInstanceWithoutConstructor();
  $manifest=[['hook'=>'woocommerce_payment_gateways','priority'=>10,'accepted_args'=>1,'kind'=>'function','function'=>'gateway_selected_factory','sha256'=>hash_file('sha256',__FILE__),'stable_registry'=>true,'nonstreaming'=>true],['hook'=>'woocommerce_payment_complete_order_status','priority'=>10,'accepted_args'=>3,'kind'=>'method','class'=>'WC_Gateway_COD','method'=>'change_payment_complete_order_status','instance'=>true,'sha256'=>hash_file('sha256',$woo.'/includes/gateways/cod/class-wc-gateway-cod.php'),'stable_registry'=>true,'nonstreaming'=>true]];
  $manifest[]=['hook'=>'wc_payment_gateways_initialized','priority'=>10,'accepted_args'=>1,'kind'=>'method','class'=>'WC_Payment_Gateways','method'=>'on_payment_gateways_initialized','instance'=>true,'sha256'=>'5cafb8ae2ee340945438b9d27bebd6a635a87163efec3f08ff5164eaea4eea21','stable_registry'=>true,'nonstreaming'=>true];
  $sources=['WP_Hook'=>'b839c0e5672246bca8db1ab781ec8835f7732f253c375a237cbf6ec536e8d12e','WC_Payment_Gateways'=>'5cafb8ae2ee340945438b9d27bebd6a635a87163efec3f08ff5164eaea4eea21'];
  $sources['WPGraphQL']='4190187a6b46b630089014c7da77f4965374ce5153f052e6f963f9d3cd00c71a';
  $sources[\GraphQL\Server\OperationParams::class]='c0b9e23bf6b125fce8a338a1848d6763b373a6a5291412b0cfe63a00414fc52b';
  if($GLOBALS['case']==='request-params-wrong-source'){$sources[\GraphQL\Server\OperationParams::class]=str_repeat('0',64);}
  if($GLOBALS['case']==='schema-wrong-source'){$sources['WPGraphQL']=str_repeat('0',64);}
  if(in_array($GLOBALS['case'],['schema-before-freeze','schema-late-admitted-callback','schema-introspection','schema-type-introspection','schema-ordinary-introspection-text','schema-ordinary-stale-flag'],true)){
   $manifest[]=['hook'=>'user_register','priority'=>10,'accepted_args'=>1,'kind'=>'method','class'=>'WP_Internal_Pointers','method'=>'dismiss_pointers_for_new_users','instance'=>false,'sha256'=>hash_file('sha256',$pointer_file),'stable_registry'=>true,'nonstreaming'=>true];
   if($GLOBALS['case']==='schema-late-admitted-callback'){$record=end($manifest);$record['priority']=20;$manifest[]=$record;}
  }
  if($GLOBALS['case']==='wrong-source'){$sources['WC_Payment_Gateways']=str_repeat('0',64);}
  foreach(['handler'=>new GatewayFenceHandler(),'sources'=>$sources,'manifest'=>$manifest] as $n=>$v){$reflection->getProperty($n)->setValue($life,$v);}
  add_filter('woocommerce_payment_gateways','gateway_selected_factory',10,1);
  add_filter('woocommerce_payment_gateways',[$life,'guard_cohort_entry'],PHP_INT_MIN,1);
  add_filter('wc_payment_gateways_initialized',[$life,'guard_cohort_entry'],PHP_INT_MIN,1);
  if($GLOBALS['case']==='unknown-factory'){add_filter('woocommerce_payment_gateways','gateway_unknown_factory',11,1);}
  $query=match($GLOBALS['case']){
   'schema-introspection'=>'query Inspect { alias: __schema { types { name } } }',
   'schema-type-introspection'=>'query Inspect($name: String!) { alias: __type(name: $name) { possibleTypes { name } } }',
   'schema-ordinary-introspection-text'=>'query Read { echo(text: "__schema __type") }',
   default=>'query Read { __typename }'
  };
  $params=\GraphQL\Server\OperationParams::create(['query'=>$query,'operationName'=>'Read','variables'=>['name'=>'ProductVariation']]);
  $dispatch_params=$params;
  if($GLOBALS['case']==='request-params-missing'){$dispatch_params=null;}
  if($GLOBALS['case']==='request-params-subclass'){$dispatch_params=new class extends \GraphQL\Server\OperationParams {};}
  if($GLOBALS['case']==='schema-ordinary-stale-flag'){WPGraphQL::set_is_introspection_query(true);}
  add_action('do_graphql_request',[$life,'guard_request'],PHP_INT_MIN,4);
  add_action('do_graphql_request',[WPGraphQL::instance(),'introspection_check'],10,4);
  $denied=false;try{do_action('do_graphql_request',$params->query,$params->operation,$params->variables,$dispatch_params);}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $e){ensure($e->getExtensions()['code']==='WL_CART_SESSION_UNAVAILABLE');$denied=true;}
  if(in_array($GLOBALS['case'],['unknown-factory','wrong-source','schema-wrong-source','schema-unreviewed-callback','request-params-wrong-source','request-params-missing','request-params-subclass'],true)){
   ensure($denied && $GLOBALS['factory_calls']===0 && $GLOBALS['unknown_factory_calls']===0 && singleton()===null);
   if($GLOBALS['case']==='request-params-wrong-source'){$sources[\GraphQL\Server\OperationParams::class]=str_repeat('0',64);}
  if(in_array($GLOBALS['case'],['schema-wrong-source','request-params-wrong-source','request-params-missing','request-params-subclass'],true)){ensure($GLOBALS['schema_calls']===0);}
  }elseif($GLOBALS['case']==='unknown-completion'){
   ensure($denied && $GLOBALS['factory_calls']===1 && $GLOBALS['unknown_completion_calls']===0 && singleton()===null && $reflection->getProperty('frozen')->getValue($life)===null);
  }elseif($GLOBALS['case']==='unknown-created-callback'){
   ensure($denied && $GLOBALS['factory_calls']===1 && singleton()===null && $reflection->getProperty('frozen')->getValue($life)===null);
  }else{
   ensure(!$denied && $GLOBALS['factory_calls']===1 && get_class(singleton())==='WC_Payment_Gateways');
   ensure($GLOBALS['schema_calls']===1);
   $expected_introspection=in_array($GLOBALS['case'],['schema-introspection','schema-type-introspection'],true);
   ensure($GLOBALS['schema_introspection']===$expected_introspection);
   ensure($GLOBALS['schema_eager_types']===($expected_introspection?['simpleproductvariation'=>'simpleproductvariation']:[]));
   if(str_starts_with($GLOBALS['case'],'schema-')){ensure(has_action('user_register',['WP_Internal_Pointers','dismiss_pointers_for_new_users'])===10);}
   // A later native schema read is cached and cannot add another registration.
   WPGraphQL::get_schema();
   $schema_calls=$GLOBALS['schema_calls'];
   $manager=singleton();ensure(count($manager->payment_gateways)===1 && get_class(reset($manager->payment_gateways))==='WC_Gateway_COD');
   $before=$reflection->getProperty('frozen')->getValue($life);ensure(is_array($before));
   $life->guard_request();ensure($GLOBALS['schema_calls']===$schema_calls && singleton()===$manager && $GLOBALS['factory_calls']===1 && $reflection->getProperty('frozen')->getValue($life)===$before);
   if($GLOBALS['case']==='schema-late-admitted-callback'){
    add_action('user_register',['WP_Internal_Pointers','dismiss_pointers_for_new_users'],20,1);
    $later_denied=false;try{$life->guard_request();}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $e){$later_denied=true;}
    ensure($later_denied && $reflection->getProperty('frozen')->getValue($life)===$before);
   }
   if($GLOBALS['case']==='late-change'){
    add_filter('woocommerce_payment_complete_order_status','gateway_unknown_status',11,3);
    $later_denied=false;try{$life->guard_request();}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $e){$later_denied=true;}
    ensure($later_denied && $GLOBALS['factory_calls']===1 && $reflection->getProperty('frozen')->getValue($life)===$before);
   }
  }
  echo json_encode(['case'=>$GLOBALS['case'],'passed'=>true,'factory_calls'=>$GLOBALS['factory_calls'],'schema_calls'=>$GLOBALS['schema_calls'],'unknown_factory_calls'=>$GLOBALS['unknown_factory_calls'],'unknown_completion_calls'=>$GLOBALS['unknown_completion_calls'],'denied'=>$denied])."\n";
 }catch(\Throwable $e){echo json_encode(['case'=>$GLOBALS['case'],'passed'=>false,'type'=>get_class($e),'message'=>$e->getMessage(),'unknown_completion_calls'=>$GLOBALS['unknown_completion_calls']])."\n";exit(1);}
}
