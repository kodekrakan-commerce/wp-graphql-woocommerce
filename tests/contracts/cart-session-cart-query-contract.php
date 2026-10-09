<?php
/** Real GraphQL execution/InstrumentSchema/Operation/native Woo query factories.
 * Recording handler and cart: no pricing, hydration, callback admission or HTTP proof. */
namespace WPGraphQL {class AppContext {}}
namespace WPGraphQL\WooCommerce\Utils {
 final class QL_Session_Handler {
  public $operation;public int $entered=0;public int $closed=0;public $cart;public $live=null;public array $success=[];
  public function protects_checkout_order(){return false;}public function is_graphql_session(){return true;}public function assert_session_ready(){}public function assert_owned_scope(){}public function assert_checkout_origin_boundary(){}
  public function prepare_session_token(){}public function prepare_customer_session_token(){}public function complete_session_preparation(){}
  public function qualify_cart_query_sources(){if(\WC()->cart!==$this->cart){throw new \RuntimeException('Cart replacement');}(new \ReflectionMethod(\WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle::class,'assert_cart_query_empty_dependencies'))->invoke($GLOBALS['quote_dependency_lifecycle']);}
  public function begin_cart_quote($source,array $args,$context,$info){if($this->live!==null){throw new \RuntimeException('Nested');}$this->live=$this->operation->enter_cart_quote($source,$args,$context,$info);++$this->entered;return $this->live;}
  public function record_cart_quote_result($token,$result){$this->operation->record_cart_quote_result($token,$result);}
  public function qualify_cart_mutation_sources(){$this->qualify_cart_query_sources();}
  public function end_cart_quote($token,$success){$this->operation->assert_cart_quote($token);$this->operation->leave_cart_quote($token);$this->live=null;++$this->closed;$this->success[]=$success;}
  public function latch_owned_failure(){}public function reject_cart_operation(){}public function has_session_rejection(){return false;}
 }
}
namespace {
 error_reporting(E_ALL);ini_set('display_errors','0');ini_set('log_errors','0');
 $root=dirname(__DIR__,2);$wp=rtrim(getenv('WL_WORDPRESS_SOURCE')?:'','/');$gql=rtrim(getenv('WL_WPGRAPHQL_SOURCE')?:'','/');
 if(!$wp||!$gql){fwrite(STDERR,"Native source roots required.\n");exit(2);}
 require $wp.'/wp-includes/plugin.php';require $gql.'/vendor/autoload.php';require $gql.'/src/Utils/InstrumentSchema.php';
 require $root.'/includes/utils/class-cart-session-error.php';require $root.'/includes/utils/class-cart-session-operation.php';require $root.'/includes/utils/class-cart-session-lifecycle.php';require $root.'/includes/type/object/class-root-query.php';require $root.'/includes/type/object/class-cart-type.php';require $root.'/includes/data/class-factory.php';
 function __($s,$domain=''){return $s;}function esc_html($s){return $s;}function get_current_user_id(){return 17;}function is_user_logged_in(){return true;}function get_option($name,$default=false){return $default;}function WC(){return $GLOBALS['quote_woo'];}function wc_graphql_price($v){return (string)$v;}
 class WC_Cart {public int $totals=0;public bool $throw=false;public $during=null;public function calculate_totals(){++$this->totals;if($this->during){($this->during)();}if($this->throw){throw new RuntimeException('Native calculation failure');}}public function get_totals(){return ['total'=>5];}public function needs_shipping(){return false;}public function needs_shipping_address(){if($this->during){($this->during)();}return true;}}
 use WPGraphQL\WooCommerce\Utils\Cart_Session_Operation as Operation;use WPGraphQL\WooCommerce\Utils\QL_Session_Handler as Handler;use GraphQL\Type\Definition\ObjectType;use GraphQL\Type\Definition\Type;use GraphQL\Type\Schema;use GraphQL\GraphQL;
 function quote_factory($owner,$method){return(new ReflectionMethod($owner,$method))->invoke(null);}
 function quote_fixture():array {
  $GLOBALS['wp_filter']=[];$GLOBALS['wp_actions']=[];$GLOBALS['wp_current_filter']=[];
  $GLOBALS['quote_dependency_lifecycle']=(new ReflectionClass('WPGraphQL\\WooCommerce\\Utils\\Cart_Session_Lifecycle'))->newInstanceWithoutConstructor();$h=new Handler();(new ReflectionProperty($GLOBALS['quote_dependency_lifecycle'],'handler'))->setValue($GLOBALS['quote_dependency_lifecycle'],$h);$cart=$h->cart=new WC_Cart();$GLOBALS['quote_woo']=(object)['session'=>$h,'cart'=>$cart];$h->operation=$op=new Operation($h);
  $cartType=new ObjectType(['name'=>'Cart','fields'=>[
   'total'=>['type'=>Type::string(),'args'=>['format'=>Type::string()],'resolve'=>quote_factory('WPGraphQL\\WooCommerce\\Type\\WPObject\\Cart_Type','total_quote_resolver')],
   'availableShippingMethods'=>['type'=>Type::listOf(Type::string()),'resolve'=>quote_factory('WPGraphQL\\WooCommerce\\Type\\WPObject\\Cart_Type','available_shipping_quote_resolver')],
   'chosenShippingMethods'=>['type'=>Type::listOf(Type::string()),'resolve'=>quote_factory('WPGraphQL\\WooCommerce\\Type\\WPObject\\Cart_Type','chosen_shipping_quote_resolver')],
   'needsShippingAddress'=>['type'=>Type::boolean(),'resolve'=>quote_factory('WPGraphQL\\WooCommerce\\Type\\WPObject\\Cart_Type','needs_shipping_address_quote_resolver')],
  ]]);
  $query=new ObjectType(['name'=>'RootQuery','fields'=>['cart'=>['type'=>$cartType,'args'=>['recalculateTotals'=>Type::boolean(),'fees'=>Type::listOf(Type::string())],'resolve'=>quote_factory('WPGraphQL\\WooCommerce\\Type\\WPObject\\Root_Query','cart_quote_resolver')],'customer'=>['type'=>Type::string(),'resolve'=>static fn()=>'customer'],'other'=>['type'=>Type::string(),'resolve'=>static fn()=>'other']]]);
  $wrap=new ReflectionMethod('WPGraphQL\\Utils\\InstrumentSchema','wrap_fields');$wrap->invoke(null,$query->getFields(),'RootQuery');$wrap->invoke(null,$cartType->getFields(),'Cart');
  return [$h,$op,$cart,new Schema(['query'=>$query]),new WPGraphQL\AppContext()];
 }
 function quote_run(array $fixture,string $query){return GraphQL::executeQuery($fixture[3],$query,null,$fixture[4])->toArray();}
 function quote_expect($condition){if(!$condition){throw new RuntimeException('Expectation failed');}}
 $cases=[];
 $cases['sequential source fields have distinct closed invocations']=function(){[$h,$op,$cart,$schema,$ctx]=$f=quote_fixture();$r=quote_run($f,'{cart(recalculateTotals:true){total(format:"raw") availableShippingMethods chosenShippingMethods}}');quote_expect(!isset($r['errors'])&&$h->entered===4&&$h->closed===4&&$h->live===null&&$cart->totals===2);$op->assert_no_cart_quote();};
 $cases['permitted readonly sibling does not acquire quote authority']=function(){[$h,$op]=$f=quote_fixture();$r=quote_run($f,'{customer cart{total}}');quote_expect(!isset($r['errors'])&&$h->entered===2&&$h->closed===2);};
 $cases['shipping address field reuses a distinct closed source invocation']=function(){[$h,$op,$cart]=$f=quote_fixture();$r=quote_run($f,'{cart{needsShippingAddress also:needsShippingAddress}}');quote_expect(!isset($r['errors'])&&$r['data']['cart']===['needsShippingAddress'=>true,'also'=>true]&&$h->entered===3&&$h->closed===3&&$cart->totals===0);$op->assert_no_cart_quote();};
 $cases['unrelated root fails before cart entry']=function(){[$h]=$f=quote_fixture();$r=quote_run($f,'{cart{total} other}');quote_expect(isset($r['errors'])&&$h->entered===0);};
 $cases['caller fees refused before fee closure installation']=function(){[$h]=$f=quote_fixture();$r=quote_run($f,'{cart(fees:["foreign"]){total}}');quote_expect(isset($r['errors'])&&$h->entered===0&&!isset($GLOBALS['wp_filter']['woocommerce_cart_calculate_fees']));};
 $cases['coercible recalculate input rejected by actual schema']=function(){[$h]=$f=quote_fixture();$r=quote_run($f,'{cart(recalculateTotals:"true"){total}}');quote_expect(isset($r['errors'])&&$h->entered===0);};
 $cases['calculation throw closes owning source finally']=function(){[$h,$op,$cart]=$f=quote_fixture();$cart->throw=true;$r=quote_run($f,'{cart{total}}');quote_expect(isset($r['errors'])&&$h->entered===2&&$h->closed===2&&$h->success===[true,false]&&$h->live===null);$op->assert_no_cart_quote();};
 foreach(['path','definition','cart'] as $drift){$cases['postcapture '.$drift.' drift refuses before resolver effects']=function()use($drift){[$h,$op,$cart]=$f=quote_fixture();add_action('graphql_before_resolve_field',static function($source,$args,$ctx,$info,$resolver,$type,$key,$field)use($drift){if($info->fieldName!=='cart'){return;}if($drift==='path'){$info->path=['foreign'];}elseif($drift==='definition'){$field->resolveFn=static fn()=>null;}else{WC()->cart=new WC_Cart();}},0,8);$r=quote_run($f,'{cart(recalculateTotals:true){total}}');quote_expect(isset($r['errors'])&&$h->entered===0&&$cart->totals===0);};}
 $cases['same invocation replay refuses']=function(){[$h]=$f=quote_fixture();add_filter('graphql_pre_resolve_field',static function($nil,$source,$args,$ctx,$info,$type,$key,$field,$resolver){if($info->fieldName==='cart'){ $resolver($source,$args,$ctx,$info);$resolver($source,$args,$ctx,$info);}return $nil;},0,9);$r=quote_run($f,'{cart{total}}');quote_expect(isset($r['errors'])&&$h->entered===1&&$h->closed===1);};
 foreach([false,true] as $mixed){$cases['unimplemented synthetic cart mutation held before effects '.(int)$mixed]=function()use($mixed){[$h,$op,$cart,$schema,$ctx]=quote_fixture();$effects=0;$mutation=new ObjectType(['name'=>'RootMutation','fields'=>['addToCart'=>['type'=>Type::boolean(),'resolve'=>static function()use(&$effects){++$effects;return true;}],'checkout'=>['type'=>Type::boolean(),'resolve'=>static function()use(&$effects){++$effects;return true;}]]]);$wrap=new ReflectionMethod('WPGraphQL\\Utils\\InstrumentSchema','wrap_fields');$wrap->invoke(null,$mutation->getFields(),'RootMutation');$schema=new Schema(['query'=>$schema->getQueryType(),'mutation'=>$mutation]);$r=GraphQL::executeQuery($schema,$mixed?'mutation{addToCart checkout}':'mutation{addToCart}',null,$ctx)->toArray();quote_expect(isset($r['errors'])&&$effects===0&&$h->entered===0&&$cart->totals===0);};}

 foreach(\WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle::CART_QUERY_EMPTY_HOOKS as $hook){$cases['foreign query dependency '.$hook.' refuses before callback']=function()use($hook){[$h]=$f=quote_fixture();$calls=0;add_filter($hook,static function($v)use(&$calls){++$calls;return $v;},10,1);$r=quote_run($f,'{cart{total}}');quote_expect(isset($r['errors'])&&$h->entered===0&&$calls===0&&($r['errors'][0]['extensions']['code']??null)==='WL_CART_SESSION_UNAVAILABLE');};}
 $cases['late native total delegate callback refuses before execution']=function(){[$h,$op,$cart]=$f=quote_fixture();$calls=0;$cart->during=static function()use(&$calls){add_filter('graphql_woocommerce_cart_get_total',static function($value)use(&$calls){++$calls;return 'foreign';},10,1);};add_action('all',static function($hook)use($h){if($h->live!==null&&in_array($hook,\WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle::CART_QUERY_EMPTY_HOOKS,true)){(new ReflectionMethod(\WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle::class,'assert_cart_query_empty_dependencies'))->invoke($GLOBALS['quote_dependency_lifecycle']);}},PHP_INT_MIN,1);$r=quote_run($f,'{cart{total(format:"raw")}}');quote_expect(isset($r['errors'])&&$h->entered===2&&$calls===0);};
 $failed=[];foreach($cases as $name=>$case){try{$case();}catch(Throwable $e){$failed[]=$name;fwrite(STDERR,$name.': '.get_class($e).' '.$e->getMessage()."\n");}}
 echo json_encode(['suite'=>'cart-query-source-origin','cases'=>count($cases),'failed'=>$failed,'php'=>PHP_VERSION,'limits'=>'Actual query factories/Operation/GraphQL/InstrumentSchema/WP hooks, recording handler/cart. Actual finite Lifecycle empty-dependency predicate; all-hook invocation/ownership is controlled. No native hydration, formatting helper execution, provider, full lifecycle/source admission or HTTP acceptance.'])."\n";exit($failed?1:0);
}
