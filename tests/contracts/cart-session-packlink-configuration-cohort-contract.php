<?php
/** Actual Lifecycle collection/admission/dispatch and native WP hooks. Handler and
 * Scope mode are controlled; no binding bootstrap, native count, constructors or SQL. */
namespace WPGraphQL\WooCommerce\Utils {
 final class QL_Session_Handler {
  public bool $failed=false;public bool $coupon=false;public bool $quote=false;
  public function fail_checkout_order():never{$this->failed=true;throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
  public function protects_checkout_order():bool{return true;}
  public function is_cart_operation_callback($hook,$callback,$priority,$arguments):bool{return false;}
  public function has_cart_coupon_invocation():bool{return $this->coupon;}
  public function has_cart_quote_invocation():bool{return $this->quote;}
  public function has_cart_quote_invocation():bool{return false;}
  public function has_owned_scope():bool{return false;}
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
 function configuration_foreign($value){++$GLOBALS['configuration_calls'];return $value;}
 class Configuration_Receiver {public function known($value){++$GLOBALS['configuration_calls'];return $value;}}
 function WC(){return $GLOBALS['configuration_woo'];}
 // Controlled native entry name provides the actual Method Count run/dispatch frame;
 // no native count/cache implementation is claimed by this pre-effect negative control.
 function wc_get_shipping_method_count($include_legacy=false){apply_filters($GLOBALS['configuration_reached_hook'],[]);return 0;}
 function configuration_field($object,$field,$value):void{(new ReflectionProperty($object,$field))->setValue($object,$value);}
 function configuration_call($object,$method,...$args){return (new ReflectionMethod($object,$method))->invoke($object,...$args);}
 function configuration_expect($value):void{if(!$value){throw new RuntimeException('Configuration cohort assertion');}}
 function configuration_cohort_fixture(array $explicit=[],string $registered_hook='get_terms'):array {
  $GLOBALS['wp_filter']=[];$GLOBALS['wp_current_filter']=[];$GLOBALS['configuration_calls']=0;
  $handler=new \WPGraphQL\WooCommerce\Utils\QL_Session_Handler();$life=(new ReflectionClass(Lifecycle::class))->newInstanceWithoutConstructor();
  configuration_field($life,'handler',$handler);configuration_field($life,'packlink_binding_attempted',true);
  $sources=[];foreach([Lifecycle::class,get_class($handler),'WP_Hook'] as $class){$sources[$class]=hash_file('sha256',(new ReflectionClass($class))->getFileName());}
  configuration_field($life,'sources',$sources);
  $record=['hook'=>$registered_hook,'priority'=>10,'accepted_args'=>1,'kind'=>'function','function'=>'configuration_known','sha256'=>hash_file('sha256',__FILE__),'stable_registry'=>true,'nonstreaming'=>true];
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
 $registration=['woocommerce_shipping_packages','woocommerce_product_get_weight','woocommerce_product_get_width','woocommerce_product_get_height','woocommerce_product_get_length','upload_dir','wp_get_object_terms','extra_plugin_headers'];
 $cases['registration-only list is exact and does not enter count read authority']=static function()use($registration){
  configuration_expect((new ReflectionClass(Lifecycle::class))->getConstant('PACKLINK_REGISTRATION_ONLY_HOOKS')===$registration&&array_intersect($registration,Count::READ_CALLBACK_HOOKS)===[]);
 };
 foreach($registration as $hook){
  $cases[$hook.' reviewed registration is admitted and permanently observed']=static function()use($hook){
   [$life,$handler]=configuration_cohort_fixture([],$hook);add_filter($hook,'configuration_known',10,1);
   configuration_call($life,'cohort',false);$empty=(new ReflectionProperty($life,'empty_hooks'))->getValue($life);
   configuration_expect(!in_array($hook,$empty,true)&&in_array($hook,configuration_call($life,'cohort_hooks'),true)&&!$handler->failed&&$GLOBALS['configuration_calls']===0);
  };
  $cases[$hook.' explicit manifest emptiness still refuses registration']=static function()use($hook){
   [$life,$handler]=configuration_cohort_fixture([$hook],$hook);add_filter($hook,'configuration_known',10,1);
   configuration_denied(static fn()=>configuration_call($life,'cohort',false),$handler);
  };
  $cases[$hook.' configuration reach refuses before reviewed callback']=static function()use($hook){
   [$life,$handler]=configuration_cohort_fixture([],$hook);add_filter($hook,'configuration_known',10,1);configuration_call($life,'cohort',false);
   $GLOBALS['configuration_woo']=(object)['session'=>$handler,'cart'=>null,'customer'=>null];$GLOBALS['configuration_reached_hook']=$hook;
   $count=new Count($life,$handler);configuration_field($life,'shipping_count',$count);
   configuration_denied(static fn()=>$count->run(),$handler);configuration_expect(!$count->active());
  };
  $cases[$hook.' protected pricing reach refuses before reviewed callback']=static function()use($hook){
   [$life,$handler]=configuration_cohort_fixture([],$hook);add_filter($hook,'configuration_known',10,1);configuration_call($life,'cohort',false);
   $scope=(new ReflectionClass(Scope::class))->newInstanceWithoutConstructor();configuration_field($scope,'mode','ordinary');configuration_field($life,'packlink_scope',$scope);
   configuration_denied(static fn()=>apply_filters($hook,[]),$handler);
  };
 }
 foreach(['foreign','source','arity'] as $bad){$cases['registration-only '.$bad.' descriptor fails before effects']=static function()use($bad){
  [$life,$handler]=configuration_cohort_fixture([],'extra_plugin_headers');
  if($bad==='source'){$manifest=(new ReflectionProperty($life,'manifest'))->getValue($life);$manifest[0]['sha256']=str_repeat('0',64);configuration_field($life,'manifest',$manifest);}
  add_filter('extra_plugin_headers',$bad==='foreign'?'configuration_foreign':'configuration_known',10,$bad==='arity'?2:1);
  configuration_denied(static fn()=>configuration_call($life,'cohort',false),$handler);
 };}
 $cases['registration-only same-class receiver replacement loses admission']=static function(){
  [$life,$handler]=configuration_cohort_fixture([],'extra_plugin_headers');$receiver=new Configuration_Receiver();
  $record=['hook'=>'extra_plugin_headers','priority'=>10,'accepted_args'=>1,'kind'=>'method','class'=>Configuration_Receiver::class,'method'=>'known','instance'=>true,'sha256'=>hash_file('sha256',__FILE__),'stable_registry'=>true,'nonstreaming'=>true];
  configuration_field($life,'manifest',[$record]);add_filter('extra_plugin_headers',[$receiver,'known'],10,1);configuration_call($life,'cohort',false);
  remove_filter('extra_plugin_headers',[$receiver,'known'],10);add_filter('extra_plugin_headers',[new Configuration_Receiver(),'known'],10,1);
  configuration_denied(static fn()=>configuration_call($life,'cohort',false),$handler);
 };
 $cases['registration-only hook object replacement is retained in frozen checks']=static function(){
  [$life,$handler]=configuration_cohort_fixture([],'extra_plugin_headers');add_filter('extra_plugin_headers','configuration_known',10,1);configuration_call($life,'cohort',true);
  $GLOBALS['wp_filter']['extra_plugin_headers']=clone $GLOBALS['wp_filter']['extra_plugin_headers'];
  configuration_denied(static fn()=>configuration_call($life,'cohort',false),$handler);
 };
 // Isolate global-key discovery from explicit Pack declarations. Use the actual
 // final Count getter, including null/inactive and independently changing modes.
 function configuration_inventory_fixture():array {
  [$life,$handler]=configuration_cohort_fixture();
  configuration_field($life,'packlink_binding_attempted',false);configuration_field($life,'empty_hooks',[]);configuration_field($life,'manifest',[]);
  $count=new Count($life,$handler);configuration_field($life,'shipping_count',$count);
  return [$life,$handler,$count];
 }
 foreach(['null','inactive','pack','count','both'] as $mode){
  $cases['global inventory exact ordered discovery '.$mode]=static function()use($mode){
   [$life,$handler,$count]=configuration_inventory_fixture();
   if($mode==='null'){configuration_field($life,'shipping_count',null);}
   configuration_field($life,'packlink_binding_attempted',in_array($mode,['pack','both'],true));
   configuration_field($count,'running',in_array($mode,['count','both'],true));
   $base=configuration_call($life,'cohort_hooks');$expected=$base;
   // The expected additions are literal independent cases, not the production
   // classification expression. Numeric/unrelated keys and both exceptions stay out.
   $keys=[
    'default_option_woocommerce_flat_rate_491_settings'=>'active',
    'sanitize_post_meta__woonuxt_deferred_payment_for_inventory'=>'always',
    'option_siteurl'=>'never',
    'sanitize_post_meta__wl_checkout_operation_uuid_for_inventory'=>'always',
    'pre_option_gmt_offset'=>'never',
    'sanitize_post_meta__wl_ordinary_checkout_fingerprint_for_inventory'=>'always',
    'sanitize_post_meta_unrelated_inventory'=>'never',
    'sanitize_post_meta__wl_ordinary_checkout_proof_for_inventory'=>'always',
    'woocommerce_order_get_inventory_dynamic'=>'always',
    'unrelated_inventory_hook'=>'never',
   ];
   $GLOBALS['wp_filter'][491]=new WP_Hook();
   foreach($keys as $hook=>$classification){
    $GLOBALS['wp_filter'][$hook]=new WP_Hook();
    if(($classification==='always'||($classification==='active'&&in_array($mode,['pack','count','both'],true)))&&!in_array($hook,$expected,true)){$expected[]=$hook;}
   }
   configuration_expect(configuration_call($life,'cohort_hooks')===$expected&&$GLOBALS['configuration_calls']===0&&!$handler->failed);
  };
 }
 $cases['inactive inventory rediscovers added and removed dynamic global keys']=static function(){
  [$life,$handler]=configuration_inventory_fixture();$baseline=configuration_call($life,'cohort_hooks');
  foreach(['sanitize_post_meta__wl_checkout_operation_uuid_for_later','woocommerce_order_get_later_inventory'] as $hook){
   $GLOBALS['wp_filter'][$hook]=new WP_Hook();configuration_expect(configuration_call($life,'cohort_hooks')===array_merge($baseline,[$hook]));
   unset($GLOBALS['wp_filter'][$hook]);configuration_expect(configuration_call($life,'cohort_hooks')===$baseline);
  }
  configuration_expect(!$handler->failed&&$GLOBALS['configuration_calls']===0);
 };
 foreach(['pack','count'] as $mode){
  $cases['global inventory recomputes '.$mode.' activation and deactivation']=static function()use($mode){
   [$life,$handler,$count]=configuration_inventory_fixture();$hook='default_option_woocommerce_flat_rate_491_settings';$GLOBALS['wp_filter'][$hook]=new WP_Hook();
   $baseline=configuration_call($life,'cohort_hooks');configuration_expect(!in_array($hook,$baseline,true));
   if($mode==='pack'){configuration_field($life,'packlink_binding_attempted',true);}else{configuration_field($count,'running',true);}
   configuration_expect(in_array($hook,configuration_call($life,'cohort_hooks'),true));
   if($mode==='pack'){configuration_field($life,'packlink_binding_attempted',false);}else{configuration_field($count,'running',false);}
   configuration_expect(configuration_call($life,'cohort_hooks')===$baseline&&!$handler->failed&&$GLOBALS['configuration_calls']===0);
  };
  $cases['frozen inventory '.$mode.' activation observes foreign option callback']=static function()use($mode){
   [$life,$handler,$count]=configuration_inventory_fixture();add_filter('default_option_woocommerce_flat_rate_491_settings','configuration_foreign',10,1);
   configuration_call($life,'cohort',true);
   if($mode==='pack'){configuration_field($life,'packlink_binding_attempted',true);}else{configuration_field($count,'running',true);}
   configuration_denied(static fn()=>configuration_call($life,'cohort',false),$handler);
  };
 }
 foreach(['sanitize_post_meta__wl_checkout_operation_uuid_for_later','woocommerce_order_get_later_inventory'] as $hook){
  $cases['frozen inactive inventory still observes new '.$hook]=static function()use($hook){
   [$life,$handler]=configuration_inventory_fixture();configuration_call($life,'cohort',true);add_filter($hook,'configuration_foreign',10,1);
   configuration_denied(static fn()=>configuration_call($life,'cohort',false),$handler);
  };
 }
 $cases['memo repeated names and caller mutation retain original builder result']=static function(){
  [$life]=configuration_inventory_fixture();$expected=configuration_call($life,'build_cohort_hooks');
  $returned=configuration_call($life,'cohort_hooks');configuration_expect($returned===$expected);$returned[0]='caller_only_change';
  configuration_expect(configuration_call($life,'cohort_hooks')===$expected&&configuration_call($life,'cohort_hooks')===$expected);
 };
 $cases['memo current global key order follows removal and reinsertion']=static function(){
  [$life]=configuration_inventory_fixture();$base=configuration_call($life,'cohort_hooks');$a='woocommerce_order_get_memo_a';$b='woocommerce_order_get_memo_b';
  $GLOBALS['wp_filter'][$a]=new WP_Hook();$GLOBALS['wp_filter'][$b]=new WP_Hook();configuration_expect(configuration_call($life,'cohort_hooks')===array_merge($base,[$a,$b]));
  unset($GLOBALS['wp_filter'][$a]);$GLOBALS['wp_filter'][$a]=new WP_Hook();configuration_expect(configuration_call($life,'cohort_hooks')===array_merge($base,[$b,$a]));
  unset($GLOBALS['wp_filter'][$a],$GLOBALS['wp_filter'][$b]);configuration_expect(configuration_call($life,'cohort_hooks')===$base);
 };
 $cases['memo unrelated current keys and integer key types retain exact builder result']=static function(){
  [$life]=configuration_inventory_fixture();$base=configuration_call($life,'cohort_hooks');
  foreach([491,'memo_unrelated_key'] as $key){$GLOBALS['wp_filter'][$key]=new WP_Hook();configuration_expect(configuration_call($life,'cohort_hooks')===$base&&configuration_call($life,'cohort_hooks')===configuration_call($life,'build_cohort_hooks'));unset($GLOBALS['wp_filter'][$key]);}
  configuration_expect(configuration_call($life,'cohort_hooks')===$base);
 };
 $cases['memo consumed manifest hooks observe add remove rename and order']=static function(){
  [$life]=configuration_inventory_fixture();$base=configuration_call($life,'cohort_hooks');$a='sanitize_post_meta_memo_a';$b='sanitize_post_meta_memo_b';
  foreach([[$a],[$a,$b],[$b,$a],[$b],[]] as $names){configuration_field($life,'manifest',array_map(static fn($hook)=>['hook'=>$hook],$names));configuration_expect(configuration_call($life,'cohort_hooks')===array_merge($base,$names));}
 };
 $cases['memo declared empty names observe add remove and order']=static function(){
  [$life]=configuration_inventory_fixture();$base=configuration_call($life,'cohort_hooks');
  foreach([['memo_empty_a'],['memo_empty_a','memo_empty_b'],['memo_empty_b','memo_empty_a'],['memo_empty_b'],[]] as $names){configuration_field($life,'empty_hooks',$names);configuration_expect(configuration_call($life,'cohort_hooks')===array_merge($base,$names));}
 };
 $cases['memo does not alias referenced empty-hook name']=static function(){
  [$life]=configuration_inventory_fixture();$base=configuration_call($life,'cohort_hooks');$name='memo_empty_before';$names=[&$name];configuration_field($life,'empty_hooks',$names);
  configuration_expect(configuration_call($life,'cohort_hooks')===array_merge($base,[$name]));$name='memo_empty_after';configuration_expect(configuration_call($life,'cohort_hooks')===array_merge($base,[$name]));
 };
 $cases['memo does not alias referenced manifest hook field']=static function(){
  [$life]=configuration_inventory_fixture();$base=configuration_call($life,'cohort_hooks');$name='sanitize_post_meta_memo_before';$records=[['hook'=>&$name]];configuration_field($life,'manifest',$records);
  configuration_expect(configuration_call($life,'cohort_hooks')===array_merge($base,[$name]));$name='sanitize_post_meta_memo_after';configuration_expect(configuration_call($life,'cohort_hooks')===array_merge($base,[$name]));
 };
 $cases['memo does not alias referenced manifest record']=static function(){
  [$life]=configuration_inventory_fixture();$base=configuration_call($life,'cohort_hooks');$record=['hook'=>'sanitize_post_meta_record_before'];$records=[&$record];configuration_field($life,'manifest',$records);
  configuration_expect(configuration_call($life,'cohort_hooks')===array_merge($base,[$record['hook']]));$record=['hook'=>'sanitize_post_meta_record_after'];configuration_expect(configuration_call($life,'cohort_hooks')===array_merge($base,[$record['hook']]));
 };
 $cases['memo name hit still rejects same-registry callback arity mutation']=static function(){
  [$life,$handler]=configuration_cohort_fixture([],'extra_plugin_headers');add_filter('extra_plugin_headers','configuration_known',10,1);configuration_call($life,'cohort',true);$names=configuration_call($life,'cohort_hooks');
  add_filter('extra_plugin_headers','configuration_known',10,2);configuration_expect(configuration_call($life,'cohort_hooks')===$names);configuration_denied(static fn()=>configuration_call($life,'cohort',false),$handler);
 };
 $cases['memo name hit still rejects changed manifest descriptor source']=static function(){
  [$life,$handler]=configuration_cohort_fixture([],'extra_plugin_headers');add_filter('extra_plugin_headers','configuration_known',10,1);configuration_call($life,'cohort',true);$names=configuration_call($life,'cohort_hooks');
  $records=(new ReflectionProperty($life,'manifest'))->getValue($life);$records[0]['sha256']=str_repeat('0',64);configuration_field($life,'manifest',$records);
  configuration_expect(configuration_call($life,'cohort_hooks')===$names);configuration_denied(static fn()=>configuration_call($life,'cohort',false),$handler);
 };
 function configuration_inventory_outcome($life,string $method):array {
  set_error_handler(static function($severity,$message,$file,$line){throw new ErrorException($message,0,$severity,$file,$line);});
  try{return ['value'=>configuration_call($life,$method)];}catch(Throwable $error){return ['error'=>get_class($error),'message'=>$error->getMessage()];}finally{restore_error_handler();}
 }
 $cases['memo noncanonical observations retain original builder results and throws']=static function(){
  [$life]=configuration_inventory_fixture();$base=configuration_call($life,'cohort_hooks');
  foreach([['manifest',['ignored']],['manifest',[['hook'=>false]]],['empty_hooks',[[]]],['manifest',null]] as [$field,$value]){
   configuration_field($life,$field,$value);configuration_expect(configuration_inventory_outcome($life,'cohort_hooks')===configuration_inventory_outcome($life,'build_cohort_hooks'));configuration_field($life,$field,[]);
  }
  $registries=$GLOBALS['wp_filter'];$GLOBALS['wp_filter']=new stdClass();configuration_expect(configuration_inventory_outcome($life,'cohort_hooks')===configuration_inventory_outcome($life,'build_cohort_hooks'));$GLOBALS['wp_filter']=$registries;
  configuration_expect(configuration_call($life,'cohort_hooks')===$base);
 };
 $cases['memo noncanonical warning reentry does not publish an outer stale result']=static function(){
  [$life]=configuration_inventory_fixture();$base=configuration_call($life,'cohort_hooks');configuration_field($life,'manifest',null);$nested=null;$warnings=0;
  set_error_handler(static function()use($life,&$nested,&$warnings){++$warnings;configuration_field($life,'manifest',[]);$GLOBALS['wp_filter']['woocommerce_order_get_reentered_memo']=new WP_Hook();$nested=configuration_call($life,'cohort_hooks');return true;});
  try{$outer=configuration_call($life,'cohort_hooks');}finally{restore_error_handler();}
  $expected=array_merge($base,['woocommerce_order_get_reentered_memo']);configuration_expect($warnings===1&&$nested===$expected&&$outer===$expected&&configuration_call($life,'cohort_hooks')===$expected);
 };
 $cases['immutable membership sets exactly match original ordered string declarations']=static function(){
  $class=new ReflectionClass(Lifecycle::class);
  foreach(['CART_COUPON_EMPTY_HOOKS'=>'CART_COUPON_EMPTY_HOOK_SET','CART_MUTATION_EMPTY_HOOKS'=>'CART_MUTATION_EMPTY_HOOK_SET','CART_QUERY_EMPTY_HOOKS'=>'CART_QUERY_EMPTY_HOOK_SET','LOCAL_DISPATCH_HOOKS'=>'LOCAL_DISPATCH_HOOK_SET','FIELD_DISPATCH_HOOKS'=>'FIELD_DISPATCH_HOOK_SET'] as $list=>$set){
   $names=$class->getConstant($list);$map=$class->getConstant($set);configuration_expect(array_keys($map)===$names&&array_values($map)===array_fill(0,count($names),true));
  }
  $getters=array_values(array_unique(array_filter($class->getConstant('COHORT_HOOKS'),static fn($hook)=>str_starts_with($hook,'woocommerce_order_get_'))));
  configuration_expect(array_keys($class->getConstant('ORDER_GETTER_DISPATCH_HOOK_SET'))===$getters);
 };
 $cases['immutable local dispatch classification preserves strict string membership']=static function(){
  [$life]=configuration_inventory_fixture();$class=new ReflectionClass(Lifecycle::class);$local=$class->getConstant('LOCAL_DISPATCH_HOOKS');$fields=$class->getConstant('FIELD_DISPATCH_HOOKS');$cohort=$class->getConstant('COHORT_HOOKS');
  foreach(array_merge($local,$fields,$cohort,['','0','1','woocommerce_cart_get_fee','woocommerce_order_get_unseen','graphql_before_resolve_field_suffix',"graphql_before_resolve_field\0",' graphql_before_resolve_field']) as $hook){
   $expected=in_array($hook,$local,true)||in_array($hook,$fields,true)||(str_starts_with($hook,'woocommerce_order_get_')&&in_array($hook,$cohort,true));
   configuration_expect(configuration_call($life,'local_dispatch_hook',$hook)===$expected);
  }
 };
 $cases['all-hook nonstring input still exits before immutable membership lookup']=static function(){
  [$life,$handler]=configuration_inventory_fixture();$registries=$GLOBALS['wp_filter'];
  foreach([null,false,true,0,1,1.5,[],new stdClass()] as $hook){configuration_expect(configuration_call($life,'guard_sanitizer_dispatch',$hook)===null);}
  configuration_expect(!$handler->failed&&$GLOBALS['configuration_calls']===0&&$GLOBALS['wp_filter']===$registries);
 };
 foreach(['coupon'=>'pre_post_title','mutation'=>'graphql_woocommerce_new_cart_item_data','query'=>'wc_price_args'] as $family=>$hook){
  $cases['immutable '.$family.' membership retains live empty and foreign-callback guards']=static function()use($family,$hook){
   [$life,$handler]=configuration_inventory_fixture();configuration_call($life,'cohort',true);
   if($family==='coupon'){$handler->coupon=true;}else{$handler->quote=true;}
   configuration_expect(apply_filters($hook,'unchanged')==='unchanged'&&!$handler->failed&&$GLOBALS['configuration_calls']===0);
   add_filter($hook,'configuration_foreign',10,1);configuration_denied(static fn()=>apply_filters($hook,'unchanged'),$handler);
  };
 }
 $failed=[];foreach($cases as $name=>$case){try{$case();}catch(Throwable $error){$failed[]=$name;fwrite(STDERR,$name.': '.$error->getMessage()."\n");}}
 echo json_encode(['suite'=>'packlink-configuration-cohort','cases'=>count($cases),'failed'=>$failed,'limits'=>'Actual Lifecycle finite empty/cohort lists, reviewed descriptor/receiver checks, frozen registry checks, Method Count run/dispatch and WP before-callback dispatch. Handler/Scope mode, named count entry and local source hashes are controlled. No active Pack bootstrap, native count/cache implementation, constructor, native SQL/HTTP or pricing acceptance.'])."\n";exit($failed?1:0);
}
