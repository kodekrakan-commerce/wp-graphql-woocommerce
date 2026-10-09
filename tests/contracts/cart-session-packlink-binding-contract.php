<?php
/** Actual Lifecycle/Pack bootstrap delegate declarations/adapter/getter and receiver
 * graph. Native singleton/handler objects are explicitly reflection-seeded without
 * bootstrap, SQL, provider or constructor authority; no positive installed proof. */
namespace WPGraphQL\WooCommerce\Utils {
 final class QL_Session_Handler {
  public $lifecycle;public bool $failed=false;
  public function protects_checkout_order():bool{return false;}
  public function is_cart_operation_callback($callback):bool{return false;}
  public function get_owned_lifecycle(){return $this->lifecycle;}
  public function has_owned_scope():bool{return false;}
  public function fail_checkout_order($e=null):never{$this->failed=true;throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE, $e);}
 }
}
namespace {
 $wp=rtrim(getenv('WL_WORDPRESS_SOURCE')?:'','/');$gql=rtrim(getenv('WL_WPGRAPHQL_SOURCE')?:'','/');$pack=rtrim(getenv('WL_PACKLINK_SOURCE')?:'','/');
 if(!$wp||!$gql||!$pack){exit(2);}require $wp.'/wp-includes/plugin.php';require $gql.'/vendor/autoload.php';require $pack.'/vendor/autoload.php';require $pack.'/inc/autoload.php';

 $wc=rtrim(getenv('WL_WOOCOMMERCE_SOURCE')?:'','/');if(!$wc){exit(2);}
 define('ABSPATH',$wp.'/');define('WPINC','wp-includes');require $wp.'/wp-includes/functions.php';define('WC_ABSPATH',$wc.'/');require $wc.'/vendor/autoload.php';require $wc.'/includes/abstracts/abstract-wc-settings-api.php';require $wc.'/includes/abstracts/abstract-wc-shipping-method.php';
 $settingsRoot=sys_get_temp_dir().'/wl-binding-settings-'.bin2hex(random_bytes(6));mkdir($settingsRoot,0700);
 foreach(['flat','pack'] as $part){mkdir($settingsRoot.'/'.$part,0700);mkdir($settingsRoot.'/'.$part.'/includes',0700);}
 $flatClass=$settingsRoot.'/flat/class-wc-shipping-flat-rate.php';$packClass=$settingsRoot.'/pack/class-packlink-shipping-method.php';
 copy($wc.'/includes/shipping/flat-rate/class-wc-shipping-flat-rate.php',$flatClass);copy($pack.'/Components/ShippingMethod/class-packlink-shipping-method.php',$packClass);
 copy($wc.'/includes/shipping/flat-rate/includes/settings-flat-rate.php',$settingsRoot.'/flat/includes/settings-flat-rate.php');copy($pack.'/Components/ShippingMethod/includes/settings-packlink-shipping.php',$settingsRoot.'/pack/includes/settings-packlink-shipping.php');
 require $flatClass;require $packClass;
 function trailingslashit($path){return rtrim($path,'/').'/';}function WC(){return $GLOBALS['binding_wc'];}function get_current_blog_id(){return 1;}
 $owner=dirname(__DIR__,2);foreach(['class-cart-session-error.php','class-cart-session-http-boundary.php','class-cart-session-method-count.php','class-cart-session-lifecycle.php','class-cart-session-ordinary-checkout-receipt.php','class-cart-session-checkout-input.php','class-cart-session-packlink-binding.php','class-cart-session-packlink-producer.php'] as $file){require $owner.'/includes/utils/'.$file;}
 use WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle as Life;use WPGraphQL\WooCommerce\Utils\Cart_Session_Packlink_Binding as Binding;use WPGraphQL\WooCommerce\Utils\QL_Session_Handler as Handler;
 const B_PLUGIN='Packlink\\WooCommerce\\Plugin';const B_ADAPTER='Packlink\\WooCommerce\\Components\\Checkout\\Guarded_Checkout_Adapter';const B_CONFIG='Packlink\\WooCommerce\\Components\\Services\\Config_Service';
 const B_REPO='Packlink\\WooCommerce\\Components\\Repositories\\Base_Repository';const B_REGISTER='Logeecom\\Infrastructure\\ORM\\RepositoryRegistry';const B_SERVICES='Logeecom\\Infrastructure\\ServiceRegister';
 const B_TRANSFORMER='Packlink\\BusinessLogic\\ShippingMethod\\PackageTransformer';const B_SMART='WL_Packlink_Smart_Package_Transformer';const B_PACKAGE='Packlink\\BusinessLogic\\Http\\DTO\\Package';
 $smartNative=rtrim(getenv('WL_MU_SOURCE')?:'','/').'/wl-packlink-smart-packaging.php';$smartFile=$settingsRoot.'/wl-packlink-smart-packaging.php';
 if(!is_file($smartNative)||!hash_equals('8fdec521f47a88eb8bccb649badce300695e71772771e5805b0987c929f79397',hash_file('sha256',$smartNative))){fwrite(STDERR,"Pinned smart-package MU source required.\n");exit(2);}
 copy($smartNative,$smartFile);require $smartFile;
 function b_set($target,$field,$value):void{(new ReflectionProperty($target,$field))->setValue(is_object($target)?$target:null,$value);}function b_get($target,$field){return (new ReflectionProperty($target,$field))->getValue(is_object($target)?$target:null);}
 function b_object($class){return (new ReflectionClass($class))->newInstanceWithoutConstructor();}function b_assert($ok){if(!$ok){throw new RuntimeException('Binding assertion');}}
 function b_call($object,$method,...$args){return (new ReflectionMethod($object,$method))->invoke($object,...$args);}
 function b_bind($life):Binding{b_set($life,'packlink_binding_attempted',true);add_action('all',[$life,'guard_sanitizer_dispatch'],PHP_INT_MIN,1);b_call($life,'collect_empty_hooks');b_call($life,'install_packlink_binding');$binding=b_get($life,'packlink_binding');b_call($life,'cohort',true);return $binding;}
 function b_repo($entity){$r=b_object(B_REPO);b_set($r,'entity_class',$entity);b_set($r,'db',$GLOBALS['wpdb']);b_set($r,'table_name','wp_'.\Packlink\WooCommerce\Components\Utility\Database::BASE_TABLE);return $r;}
 function b_fixture(bool $bind=true,bool $mu=false):array{
  $GLOBALS['wp_filter']=[];$GLOBALS['wp_actions']=[];$GLOBALS['wp_current_filter']=[];$_POST=[];$GLOBALS['wpdb']=(object)['prefix'=>'wp_'];
  // Invoke only the actual registration methods; no getService constructor, init(), install or registration HTTP.
  b_set(B_SERVICES,'instance',null);foreach(['Logeecom\\Infrastructure\\BootstrapComponent','Packlink\\BusinessLogic\\BootstrapComponent','Packlink\\WooCommerce\\Components\\Bootstrap_Component'] as $bootstrap){(new ReflectionMethod($bootstrap,'initServices'))->invoke(null);}
  (new ReflectionMethod('Packlink\\BusinessLogic\\BootstrapComponent','initDtoRegistry'))->invoke(null);
  b_set(B_TRANSFORMER,'instance',null);if($mu){wl_init_smart_package_transformer();}if(class_exists(B_SMART,false)){b_set(B_SMART,'instance',null);}
  $config=b_object(B_CONFIG);b_set(B_CONFIG,'instance',$config);b_set($config,'context','1');b_set($config,'repository',null);
  $shipping=b_object('Packlink\\BusinessLogic\\ShippingMethod\\ShippingMethodService');b_set(get_class($shipping),'instance',$shipping);b_set($shipping,'shippingMethodRepository',null);
  $shop=b_object('Packlink\\WooCommerce\\Components\\ShippingMethod\\Shop_Shipping_Method_Service');b_set(get_class($shop),'instance',$shop);b_set($shop,'repository',null);b_set($shipping,'shopShippingMethodService',$shop);
  $entities=['Logeecom\\Infrastructure\\Configuration\\ConfigEntity','Packlink\\BusinessLogic\\ShippingMethod\\Models\\ShippingMethod','Packlink\\WooCommerce\\Components\\ShippingMethod\\Shipping_Method_Map'];$map=[];foreach($entities as $entity){$map[$entity]=B_REPO;}b_set(B_REGISTER,'repositories',$map);b_set(B_REGISTER,'instantiated',[]);
  $plugin=b_object(B_PLUGIN);$plugin->db=$GLOBALS['wpdb'];b_set(B_PLUGIN,'instance',$plugin);b_set($plugin,'config_service',$config);$adapter=new \Packlink\WooCommerce\Components\Checkout\Guarded_Checkout_Adapter();b_set($plugin,'guarded_checkout_adapter',$adapter);
  $handlers=[];$rows=[['address','Packlink\\WooCommerce\\Components\\Checkout\\Checkout_Handler','checkout_update_shipping_address',10,2],['surcharge','Packlink\\WooCommerce\\Components\\Checkout\\Surcharge_Handler','add_surcharge_to_order',20,1],['ddp','Packlink\\WooCommerce\\Components\\Checkout\\Ddp_Fee_Handler','prepare_on_order',25,2]];
  $manifest=[];
  foreach($rows as [$role,$class,$method,$priority,$arity]){$receiver=b_object($class);b_set($receiver,'guarded_checkout_adapter',$adapter);$handlers[$role]=$receiver;
   if($role!=='ddp'){$offline=b_object('Packlink\\WooCommerce\\Components\\Services\\Offline_Payments_Service');$controller=b_object('Packlink\\BusinessLogic\\Controllers\\CashOnDeliveryController');$shippingController=b_object('Packlink\\BusinessLogic\\Controllers\\ShippingMethodController');
    $cod=b_object('Packlink\\BusinessLogic\\CashOnDelivery\\Services\\CashOnDeliveryService');b_set($cod,'configurationService',$config);b_set($cod,'repository',b_repo('Packlink\\BusinessLogic\\CashOnDelivery\\Model\\CashOnDelivery'));
    b_set($controller,'configuration',$config);b_set($controller,'cashOnDeliveryService',$cod);b_set($shippingController,'shippingMethodService',$shipping);b_set($shippingController,'shopShippingService',$shop);
    b_set($shippingController,'systemInfoService',b_object('Packlink\\WooCommerce\\Components\\Services\\System_Info_Service'));b_set($shippingController,'configService',null);b_set($shippingController,'customsConfigured',null);
    foreach(['configuration'=>$config,'controller'=>$controller,'shippingMethodController'=>$shippingController,'cashOnDeliveryService'=>$cod,'knownOffline'=>['cod']] as $field=>$value){b_set($offline,$field,$value);}b_set($receiver,'offline_payments_service',$offline);
   }add_action('woocommerce_checkout_create_order',[$receiver,$method],$priority,$arity);$manifest[]=['hook'=>'woocommerce_checkout_create_order','priority'=>$priority,'accepted_args'=>$arity,'kind'=>'method','class'=>$class,'method'=>$method,'instance'=>true,'sha256'=>hash_file('sha256',(new ReflectionClass($class))->getFileName()),'stable_registry'=>true,'nonstreaming'=>true];
  }
  foreach([['address','checkout_update_drop_off',10,2],['ddp','persist_on_order',30,1]] as [$role,$method,$priority,$arity]){$receiver=$handlers[$role];$class=get_class($receiver);add_action('woocommerce_checkout_update_order_meta',[$receiver,$method],$priority,$arity);$manifest[]=['hook'=>'woocommerce_checkout_update_order_meta','priority'=>$priority,'accepted_args'=>$arity,'kind'=>'method','class'=>$class,'method'=>$method,'instance'=>true,'sha256'=>hash_file('sha256',(new ReflectionClass($class))->getFileName()),'stable_registry'=>true,'nonstreaming'=>true];}
  foreach([['address','woocommerce_package_rates','check_additional_packlink_rate',10],['address','woocommerce_package_rates','reset_stale_ddp_selection',20],['ddp','woocommerce_cart_calculate_fees','add_fee',20]] as [$role,$hook,$method,$priority]){$receiver=$handlers[$role];$class=get_class($receiver);add_filter($hook,[$receiver,$method],$priority,1);$manifest[]=['hook'=>$hook,'priority'=>$priority,'accepted_args'=>1,'kind'=>'method','class'=>$class,'method'=>$method,'instance'=>true,'sha256'=>hash_file('sha256',(new ReflectionClass($class))->getFileName()),'stable_registry'=>true,'nonstreaming'=>true];}
  foreach(['option_siteurl'=>'_config_wp_siteurl','pre_option_gmt_offset'=>'wp_timezone_override_offset'] as $hook=>$function){add_filter($hook,$function,10,1);$manifest[]=['hook'=>$hook,'priority'=>10,'accepted_args'=>1,'kind'=>'function','function'=>$function,'sha256'=>hash_file('sha256',(new ReflectionFunction($function))->getFileName()),'stable_registry'=>true,'nonstreaming'=>true];}
  add_action('updated_option',[$plugin,'update_home_url'],10,3);$manifest[]=['hook'=>'updated_option','priority'=>10,'accepted_args'=>3,'kind'=>'method','class'=>B_PLUGIN,'method'=>'update_home_url','instance'=>true,'sha256'=>hash_file('sha256',(new ReflectionClass(B_PLUGIN))->getFileName()),'stable_registry'=>true,'nonstreaming'=>true];
  $handler=new Handler();$life=new Life($handler,'woocommerce-session',[]);$handler->lifecycle=$life;$GLOBALS['binding_wc']=(object)['session'=>$handler];$binding=new Binding($life,$handler);b_set($life,'installed',true);b_set($life,'packlink_binding',$binding);b_set($life,'manifest',$manifest);
  $pins=[];foreach(array_merge(Binding::SOURCES,\WPGraphQL\WooCommerce\Utils\Cart_Session_Ordinary_Checkout_Receipt::PACKLINK_RECEIPT_SOURCES,array_keys((new ReflectionClass(Binding::class))->getConstant('DELEGATES')),array_column((new ReflectionClass(Binding::class))->getConstant('DELEGATES'),0),['WP_Hook',Life::class,Handler::class,'function:get_current_blog_id','function:_config_wp_siteurl','function:wp_timezone_override_offset']) as $source){$file=str_starts_with($source,'function:')?(new ReflectionFunction(substr($source,9)))->getFileName():(new ReflectionClass($source))->getFileName();$pins[$source]=hash_file('sha256',$file);}b_set($life,'sources',$pins);
  $pins[B_PACKAGE]=hash_file('sha256',(new ReflectionClass(B_PACKAGE))->getFileName());$pins['Packlink\\BusinessLogic\\Http\\DTO\\ShippingServiceSearch']=hash_file('sha256',(new ReflectionClass('Packlink\\BusinessLogic\\Http\\DTO\\ShippingServiceSearch'))->getFileName());
  if($mu){foreach(Binding::MU_TRANSFORMER_SOURCES as $source){$pins[$source]=hash_file('sha256',$GLOBALS['smartFile']);}}
  foreach(['producer','scope'] as $part){$pins['WPGraphQL\\WooCommerce\\Utils\\Cart_Session_Packlink_'.ucfirst($part)]=hash_file('sha256',dirname(__DIR__,2).'/includes/utils/class-cart-session-packlink-'.$part.'.php');}
  $pins['Packlink\\WooCommerce\\Components\\Checkout\\Guarded_Checkout_Scope']=hash_file('sha256',(new ReflectionClass('Packlink\\WooCommerce\\Components\\Checkout\\Guarded_Checkout_Scope'))->getFileName());b_set($life,'sources',$pins);
  if($bind){$binding=b_bind($life);}
  return [$life,$handler,$binding,$adapter,$plugin,$handlers,$pins];
 }
 $cases=[];
 // The actual native callback must return before selecting its integration service.
 // This extra delegate is outside Binding's finite captured delegate set.
 function b_update_sentinel():array {
  $key=\Packlink\BusinessLogic\IntegrationRegistration\Interfaces\IntegrationRegistrationServiceInterface::CLASS_NAME;
  b_assert(!array_key_exists($key,(new ReflectionClass(Binding::class))->getConstant('DELEGATES')));
  $registry=b_get(B_SERVICES,'instance');$services=b_get($registry,'services');$GLOBALS['b_update_provider_calls']=0;
  $services[$key]=static function(){++$GLOBALS['b_update_provider_calls'];throw new Error('Unreachable integration/provider delegate');};
  b_set($registry,'services',$services);return [$registry,$services];
 }
 function b_update_denied(callable $callback,$handler):void {
  try{$callback();throw new LogicException('Option update admitted');}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $error){b_assert($handler->failed&&$GLOBALS['b_update_provider_calls']===0);}
 }
 const B_COUNT_OPTIONS=['_transient_shipping-transient-version','_transient_timeout_shipping-transient-version','_transient_wc_shipping_method_count','_transient_timeout_wc_shipping_method_count'];
 foreach(array_merge(B_COUNT_OPTIONS,['wc_plugin_versions']) as $option){$cases['native URL update callback inert for '.$option]=static function()use($option){
  [$life,$handler,$binding,$adapter,$plugin]=b_fixture();[$registry,$services]=b_update_sentinel();
  do_action('updated_option',$option,'old','new');
  b_assert(!$handler->failed&&$GLOBALS['b_update_provider_calls']===0&&b_get($registry,'services')===$services&&b_get($plugin,'config_service')===b_get(B_CONFIG,'instance'));
 };}
 foreach([['home','old','new'],['siteurl','old','new'],['siteurl','same','same'],[null,'old','new'],[[],0,1],['wc_plugin_versions','old'],['wc_plugin_versions','old','new','extra']] as $index=>$arguments){$cases['updated_option rejects unsafe/malformed envelope '.$index]=static function()use($arguments){
  [$life,$handler]=b_fixture();b_update_sentinel();b_update_denied(static fn()=>do_action('updated_option',...$arguments),$handler);
 };}
 foreach(['source','descriptor-source','receiver','singleton','arity','priority','removed','foreign'] as $bad){$cases['updated_option refuses '.$bad.' before native callback']=static function()use($bad){
  [$life,$handler,$binding,$adapter,$plugin,$handlers,$pins]=b_fixture();b_update_sentinel();
  if($bad==='source'){$pins[B_PLUGIN]=str_repeat('0',64);b_set($life,'sources',$pins);}
  if($bad==='descriptor-source'){$manifest=b_get($life,'manifest');foreach($manifest as &$row){if($row['hook']==='updated_option'){$row['sha256']=str_repeat('0',64);}}unset($row);b_set($life,'manifest',$manifest);}
  if($bad==='singleton'){b_set(B_PLUGIN,'instance',clone $plugin);}
  if(in_array($bad,['receiver','arity','priority','removed'],true)){remove_action('updated_option',[$plugin,'update_home_url'],10);if($bad!=='removed'){add_action('updated_option',[$bad==='receiver'?clone $plugin:$plugin,'update_home_url'],$bad==='priority'?11:10,$bad==='arity'?2:3);}}
  if($bad==='foreign'){add_action('updated_option',static function(){++$GLOBALS['b_update_provider_calls'];},9,3);}
  b_update_denied(static fn()=>do_action('updated_option','wc_plugin_versions','old','new'),$handler);
 };}
 foreach(['receiver','arity','descriptor-source'] as $bad){$cases['updated_option initial admission refuses '.$bad]=static function()use($bad){
  [$life,$handler,$binding,$adapter,$plugin]=b_fixture(false);b_update_sentinel();
  if($bad==='descriptor-source'){$manifest=b_get($life,'manifest');foreach($manifest as &$row){if($row['hook']==='updated_option'){$row['sha256']=str_repeat('0',64);}}unset($row);b_set($life,'manifest',$manifest);}
  else{remove_action('updated_option',[$plugin,'update_home_url'],10);add_action('updated_option',[$bad==='receiver'?clone $plugin:$plugin,'update_home_url'],10,$bad==='arity'?2:3);}
  b_update_denied(static fn()=>b_bind($life),$handler);
 };}
 // A controlled count function supplies the actual Count::run call frame and
 // observed values, without executing native count constructors/transient SQL.
 function wc_get_shipping_method_count($include_legacy=false):int {
  b_assert($include_legacy===true);$count=$GLOBALS['b_count_control'];
  foreach($GLOBALS['b_count_updates'] as $arguments){do_action('updated_option',...$arguments);}
  b_set($count,'observed',['shipping-transient-version'=>'controlled-version','wc_shipping_method_count'=>['version'=>'controlled-version','legacy'=>0,'enabled'=>1,'disabled'=>0]]);return 1;
 }
 function b_update_count_fixture($life,$handler,array $updates){
  $count=new \WPGraphQL\WooCommerce\Utils\Cart_Session_Method_Count($life,$handler);b_set($life,'shipping_count',$count);
  // Count preflight runs before the ordinary registry freeze. Remove this
  // fixture's later freeze; retain actual sources, descriptors and receiver graph.
  foreach(['frozen','dispatch_baseline','dispatch_bindings','dispatch_binding_baseline','empty_hook_baseline'] as $field){b_set($life,$field,null);}
  $GLOBALS['b_count_control']=$count;$GLOBALS['b_count_updates']=$updates;return $count;
 }
 $cases['actual Count run frame permits four option names then unrelated cache update after completion']=static function(){
  [$life,$handler]=b_fixture();b_update_sentinel();$updates=array_map(static fn($option)=>[$option,'old','new'],B_COUNT_OPTIONS);$count=b_update_count_fixture($life,$handler,$updates);
  $count->run();b_assert(!$count->active()&&!$handler->failed&&$GLOBALS['b_update_provider_calls']===0);
  do_action('updated_option','wc_plugin_versions','old','new');b_assert(!$handler->failed&&$GLOBALS['b_update_provider_calls']===0);
 };
 foreach(['unrelated','home','missing-frame'] as $bad){$cases['active Count option boundary refuses '.$bad]=static function()use($bad){
  [$life,$handler]=b_fixture();b_update_sentinel();$option=$bad==='home'?'home':($bad==='unrelated'?'wc_plugin_versions':B_COUNT_OPTIONS[0]);$count=b_update_count_fixture($life,$handler,[[$option,'old','new']]);
  if($bad==='missing-frame'){b_set($count,'running',true);try{b_update_denied(static fn()=>do_action('updated_option',$option,'old','new'),$handler);}finally{b_set($count,'running',false);}}
  else{b_update_denied(static fn()=>$count->run(),$handler);b_assert(!$count->active());}
  b_assert(b_get($count,'sealed')===null);
 };}
 foreach(['positive','missing','foreign','priority','arity','source','unadmitted'] as $bad){$cases['native helper callback exact cohort '.$bad]=static function()use($bad){[$life,$handler,$binding,$adapter,$plugin,$handlers,$pins]=b_fixture();
  if($bad==='missing'){remove_filter('option_siteurl','_config_wp_siteurl',10);}
  if($bad==='foreign'){add_filter('option_siteurl',static fn($v)=>$v,11,1);}
  if($bad==='priority'){remove_filter('pre_option_gmt_offset','wp_timezone_override_offset',10);add_filter('pre_option_gmt_offset','wp_timezone_override_offset',11,1);}
  if($bad==='arity'){remove_filter('option_siteurl','_config_wp_siteurl',10);add_filter('option_siteurl','_config_wp_siteurl',10,2);}
  if($bad==='source'){$pins['function:_config_wp_siteurl']=str_repeat('f',64);b_set($life,'sources',$pins);}
  if($bad==='unadmitted'){$rows=b_get($life,'manifest');$rows=array_values(array_filter($rows,static fn($r)=>($r['function']??null)!=='_config_wp_siteurl'));b_set($life,'manifest',$rows);}
  if($bad==='positive'){$life->qualify_packlink_native_helpers();b_assert(!$handler->failed);return;}
  try{$life->qualify_packlink_native_helpers();throw new LogicException('Helper drift accepted');}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $e){b_assert($handler->failed);}
 };}
 foreach(['pre_option_upload_path','option_timezone_string','default_option_active_plugins','extra_plugin_headers'] as $hook){$cases['native helper empty dependency '.$hook]=static function()use($hook){[$life,$handler]=b_fixture();add_filter($hook,static fn($v)=>$v);try{$life->qualify_packlink_native_helpers();throw new LogicException('Helper filter accepted');}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $e){b_assert($handler->failed);}};}

 $cases['actual native registration delegates have exact finite declarations before use']=static function(){[$life,$handler,$binding,$adapter,$plugin,$handlers,$pins]=b_fixture();$delegates=(new ReflectionClass(Binding::class))->getConstant('DELEGATES');$registry=b_get(B_SERVICES,'instance');$services=b_get($registry,'services');foreach($delegates as $key=>[$scope,$start,$end]){$r=new ReflectionFunction($services[$key]);if(!($r->getClosureScopeClass()->getName()===$scope&&$r->getStartLine()===$start&&$r->getEndLine()===$end&&$r->getClosureThis()===null&&$r->getStaticVariables()===[])){throw new RuntimeException('Delegate mismatch '.$key.' '.$r->getClosureScopeClass()->getName().' '.$r->getStartLine().'-'.$r->getEndLine());}}};
 $cases['bootstrap getter returns existing exact adapter without initialization']=static function(){[$life,$handler,$binding,$adapter,$plugin]=b_fixture();$before=$GLOBALS['wp_filter'];b_assert((B_PLUGIN)::guarded_checkout_adapter()===$adapter&&$GLOBALS['wp_filter']===$before&&b_get(B_PLUGIN,'instance')===$plugin);};
 $cases['foreign resolver cannot bind or materialize services']=static function(){[$life,$handler,$binding,$adapter,$plugin]=b_fixture(false);$registry=b_get(B_SERVICES,'instance');$before=b_get($registry,'services');try{$binding->install(static fn()=>null);throw new LogicException('Foreign accepted');}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $e){b_assert($handler->failed&&b_get($adapter,'scope_resolver_bound')===false&&b_get($registry,'services')===$before);}};
 $cases['real owner installs and retains exact one-time physical resolver']=static function(){[$life,$handler,$binding,$adapter]=b_fixture();$resolver=b_get($adapter,'scope_resolver');$r=new ReflectionFunction($resolver);$binding->assert();b_assert(b_get($adapter,'scope_resolver_bound')===true&&$r->getClosureThis()===$life&&$r->getClosureScopeClass()->getName()===Life::class&&$r->getFileName()===(new ReflectionClass(Life::class))->getFileName()&&$r->getStaticVariables()===[]&&!$handler->failed);};
 foreach(['db','controller','delegate','callback','adapter','resolver','dto','table','source','rebind'] as $bad){$cases['bound physical graph refuses '.$bad.' before constructor/provider']=static function()use($bad){[$life,$handler,$binding,$adapter,$plugin,$handlers,$pins]=b_fixture();$registry=b_get(B_SERVICES,'instance');
  switch($bad){case 'db':$GLOBALS['wpdb']=clone $GLOBALS['wpdb'];break;
   case 'controller':$offline=b_get($handlers['address'],'offline_payments_service');b_set($offline,'controller',clone b_get($offline,'controller'));break;
   case 'delegate':$services=b_get($registry,'services');$services['Logeecom\\Infrastructure\\Http\\HttpClient']=static fn()=>throw new RuntimeException('Must not run');b_set($registry,'services',$services);break;
   case 'callback':remove_action('woocommerce_checkout_create_order',[$handlers['address'],'checkout_update_shipping_address'],10);add_action('woocommerce_checkout_create_order',[clone $handlers['address'],'checkout_update_shipping_address'],10,2);break;
   case 'adapter':b_set($plugin,'guarded_checkout_adapter',new \Packlink\WooCommerce\Components\Checkout\Guarded_Checkout_Adapter());break;
   case 'resolver':b_set($adapter,'scope_resolver',static fn()=>null);break;
   case 'dto':$map=b_get('Packlink\\BusinessLogic\\DTO\\FrontDtoFactory','registry');$map['shipping_price_policy']='UnknownNeverAutoload';b_set('Packlink\\BusinessLogic\\DTO\\FrontDtoFactory','registry',$map);break;
   case 'table':$offline=b_get($handlers['address'],'offline_payments_service');$cod=b_get($offline,'cashOnDeliveryService');b_set(b_get($cod,'repository'),'table_name','wp_foreign');break;
   case 'source':$pins[Binding::class]=str_repeat('f',64);b_set($life,'sources',$pins);break;
   case 'rebind':try{$adapter->bind_scope_resolver(b_get($adapter,'scope_resolver'));throw new LogicException('Rebind accepted');}catch(\Packlink\WooCommerce\Components\Checkout\Guarded_Checkout_Exception $e){}break;
  }
  try{$binding->assert();throw new LogicException('Drift accepted');}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $e){}
 };}
 $cases['bound owned origin missing scope cannot fall through native null']=static function(){[$life,$handler,$binding,$adapter]=b_fixture();try{(new ReflectionMethod($adapter,'resolve_scope'))->invoke($adapter);throw new LogicException('Missing scope accepted');}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $e){b_assert(b_get($adapter,'failed')===true);}try{$binding->assert();throw new LogicException('Sticky adapter accepted');}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $e){} };

 foreach(['file:wc-flat-rate-settings'=>['WC_Shipping_Flat_Rate','flat/includes/settings-flat-rate.php'], 'file:packlink-shipping-settings'=>['Packlink\\WooCommerce\\Components\\ShippingMethod\\Packlink_Shipping_Method','pack/includes/settings-packlink-shipping.php']] as $key=>[$ownerClass,$relative]){
  foreach(['positive','missing-pin','replaced','missing-file','foreign-path','owner-pin'] as $bad){$cases['literal settings source '.$key.' '.$bad.' before include']=static function()use($key,$ownerClass,$relative,$settingsRoot,$bad){
   [$life,$handler,$binding,$adapter,$plugin,$handlers,$pins]=b_fixture();$file=$settingsRoot.'/'.$relative;$bytes=file_get_contents($file);
   $pins[$ownerClass]=hash_file('sha256',(new ReflectionClass($ownerClass))->getFileName());$pins[$key]=hash_file('sha256',$file);
   if($bad==='missing-pin'){unset($pins[$key]);}if($bad==='owner-pin'){$pins[$ownerClass]=str_repeat('f',64);}
   if($bad==='foreign-path'){$pins[$key]=hash('sha256','caller-selected include');}
   b_set($life,'sources',$pins);
   try{
    if($bad==='replaced'){file_put_contents($file,$bytes."\n// changed before native include\n");}if($bad==='missing-file'){unlink($file);}
    if($bad==='positive'){$life->qualify_packlink_source($key);b_assert(file_get_contents($file)===$bytes);}
    else{try{$life->qualify_packlink_source($key);throw new LogicException('Settings admitted');}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $e){}}
   }finally{file_put_contents($file,$bytes);}
  };}
 }
 $cases['unknown file source refuses despite supplied correct hash']=static function(){[$life,$handler,$binding,$adapter,$plugin,$handlers,$pins]=b_fixture();$pins['file:caller-selected']=hash_file('sha256',__FILE__);b_set($life,'sources',$pins);try{$life->qualify_packlink_source('file:caller-selected');throw new LogicException('Unknown admitted');}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $e){}};
 foreach([['woocommerce_package_rates',10,'address','check_additional_packlink_rate'],['woocommerce_package_rates',20,'address','reset_stale_ddp_selection'],['woocommerce_cart_calculate_fees',20,'ddp','add_fee']] as [$hook,$priority,$role,$method]){foreach(['receiver','arity','priority','removed'] as $bad){$cases['native no-op callback '.$method.' refuses '.$bad]=static function()use($hook,$priority,$role,$method,$bad){[$life,$handler,$binding,$adapter,$plugin,$handlers]=b_fixture();$registry=$GLOBALS['wp_filter'][$hook];foreach($registry->callbacks[$priority] as $id=>$row){if($row['function']!==[$handlers[$role],$method]){continue;}if($bad==='receiver'){$registry->callbacks[$priority][$id]['function'][0]=clone $handlers[$role];}if($bad==='arity'){$registry->callbacks[$priority][$id]['accepted_args']=2;}if($bad==='priority'){$registry->callbacks[$priority+1][$id]=$row;unset($registry->callbacks[$priority][$id]);}if($bad==='removed'){unset($registry->callbacks[$priority][$id]);}}try{$binding->assert();throw new LogicException('Callback accepted');}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $e){b_assert($handler->failed);}};}}
 foreach([false,true] as $mu){$cases[($mu?'MU':'native').' factory variant captures exact closure without materialization']=static function()use($mu){[$life,$handler,$binding]=b_fixture(true,$mu);$selected=$mu?B_SMART:B_TRANSFORMER;$delegate=b_get(b_get(B_SERVICES,'instance'),'services')[B_TRANSFORMER];b_assert($binding->transformer_class()===$selected&&b_get($binding,'delegates')[B_TRANSFORMER]===$delegate&&b_get(B_TRANSFORMER,'instance')===null&&(!$mu||b_get(B_SMART,'instance')===null)&&b_get(B_CONFIG,'instance')->getContext()==='1');if($mu){$r=new ReflectionFunction($delegate);b_assert($r->getClosureScopeClass()===null&&$r->getClosureThis()===null&&$r->getStaticVariables()===[]&&$r->getNumberOfParameters()===0&&[$r->getStartLine(),$r->getEndLine()]===[61,63]&&(new ReflectionClass('WL\\Packlink\\Smart_Package_Transformer'))->getName()===B_SMART&&(new ReflectionClass(B_SMART))->getParentClass()->getName()===B_TRANSFORMER);}};}
 foreach(['foreign','captures','receiver','scope'] as $bad){$cases['MU factory '.$bad.' declaration refuses before invocation']=static function()use($bad){[$life,$handler]=b_fixture(false,true);$registry=b_get(B_SERVICES,'instance');$services=b_get($registry,'services');$delegate=$services[B_TRANSFORMER];$calls=0;
  if($bad==='foreign'){$delegate=static fn()=>null;}if($bad==='captures'){$delegate=static function()use(&$calls){++$calls;return null;};}if($bad==='receiver'){$delegate=$delegate->bindTo(new stdClass(),null);}if($bad==='scope'){$delegate=$delegate->bindTo(null,Binding::class);}
  $services[B_TRANSFORMER]=$delegate;b_set($registry,'services',$services);try{b_bind($life);throw new LogicException('MU factory drift admitted');}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $error){b_assert($handler->failed&&$calls===0&&b_get(B_SMART,'instance')===null);}
 };}
 foreach(Binding::MU_TRANSFORMER_SOURCES as $source){$cases['MU factory fresh pin refuses '.$source]=static function()use($source){[$life,$handler,$binding,$adapter,$plugin,$handlers,$pins]=b_fixture(true,true);$pins[$source]=str_repeat('0',64);b_set($life,'sources',$pins);try{$binding->assert();throw new LogicException('MU source admitted');}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $error){b_assert($handler->failed&&b_get(B_SMART,'instance')===null);}};}
 $cases['MU source bytes changed after capture refuse without touching installed native file']=static function(){[$life,$handler,$binding]=b_fixture(true,true);$file=$GLOBALS['smartFile'];$before=file_get_contents($file);try{file_put_contents($file,$before."\n// controlled source drift\n");try{$binding->assert();throw new LogicException('MU source drift admitted');}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $error){b_assert($handler->failed&&b_get(B_SMART,'instance')===null);}}finally{file_put_contents($file,$before);}};
 function b_producer_fixture(bool $mu):array {
  [$life,$handler,$binding,$adapter,$plugin,$handlers,$pins]=b_fixture(true,$mu);$class=$binding->transformer_class();$transformer=b_object($class);b_set($class,'instance',$transformer);$config=b_get(B_CONFIG,'instance');(new ReflectionProperty(B_TRANSFORMER,'configuration'))->setValue($transformer,$config);
  $producer=b_object(\WPGraphQL\WooCommerce\Utils\Cart_Session_Packlink_Producer::class);foreach(['lifecycle'=>$life,'binding'=>$binding,'configuration'=>$config,'transformer_class'=>$class,'transformer'=>$transformer] as $field=>$value){b_set($producer,$field,$value);}return [$producer,$life,$handler,$binding,$transformer,$class];
 }
 foreach([false,true] as $mu){$cases[($mu?'MU':'native').' Producer uses selected singleton owner and parent configuration']=static function()use($mu){[$producer,$life,$handler,$binding,$transformer,$class]=b_producer_fixture($mu);if($mu){b_set(B_TRANSFORMER,'instance',b_object(B_TRANSFORMER));}b_call($producer,'assert_transformer');b_assert(!$handler->failed);};
  foreach(['receiver','singleton','configuration'] as $bad){$cases[($mu?'MU':'native').' Producer refuses '.$bad.' drift']=static function()use($mu,$bad){[$producer,$life,$handler,$binding,$transformer,$class]=b_producer_fixture($mu);if($bad==='receiver'){b_set($producer,'transformer',clone $transformer);}if($bad==='singleton'){b_set($class,'instance',clone $transformer);}if($bad==='configuration'){(new ReflectionProperty(B_TRANSFORMER,'configuration'))->setValue($transformer,b_object(B_CONFIG));}try{b_call($producer,'assert_transformer');throw new LogicException('Transformer drift admitted');}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $error){}};}
 }
 foreach(['positive','empty','rekeyed','clone','order','removed','field'] as $bad){$cases['Producer original parcel list '.$bad]=static function()use($bad){[$producer]=b_producer_fixture(true);$one=new \Packlink\BusinessLogic\Http\DTO\Package(1,2,3,4);$two=new \Packlink\BusinessLogic\Http\DTO\Package(2,3,4,5);$list=$bad==='empty'?[]:($bad==='rekeyed'?[2=>$one]:[$one,$two]);try{b_call($producer,'capture_parcels',$list);if($bad==='clone'){b_set($producer,'packages',[clone $one,$two]);}if($bad==='order'){b_set($producer,'packages',[$two,$one]);}if($bad==='removed'){b_set($producer,'packages',[$one]);}if($bad==='field'){$one->weight=9;}b_call($producer,'assert_parcels');if($bad!=='positive'){throw new LogicException('Parcel drift admitted');}}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $error){if($bad==='positive'){throw $error;}}};}
 // Algorithm controls deliberately substitute configuration/units and do not claim
 // that the changed service registry is admitted by the captured Binding.
 class B_Default_Parcel_Config {public function getDefaultParcel(){return \Packlink\BusinessLogic\Http\DTO\ParcelInfo::defaultParcel();}}
 class B_Dimension_Product {private array $values;public function __construct(array $values){$this->values=$values;}public function get_weight(){return $this->values[0];}public function get_width(){return $this->values[1];}public function get_height(){return $this->values[2];}public function get_length(){return $this->values[3];}}
 if(!function_exists('wc_get_weight')){function wc_get_weight($value,$unit){return (float)$value;}}
 if(!function_exists('wc_get_dimension')){function wc_get_dimension($value,$unit){return (float)$value;}}
 foreach([false,true] as $mu){foreach(['one'=>[1,[2,10,20,30]],'quantity-two'=>[2,[2,10,20,30]],'missing'=>[1,[2,0,0,0]],'cap'=>[1,[2,150,150,150]],'minimum'=>[1,[2,1,1,1]]] as $name=>[$quantity,$values]){$cases[($mu?'MU':'native').' genuine per-unit build_parcels '.$name]=static function()use($mu,$name,$quantity,$values){
  [$producer,$life,$handler,$binding,$old,$selected]=b_producer_fixture($mu);$config=new B_Default_Parcel_Config();$registry=b_get(B_SERVICES,'instance');$services=b_get($registry,'services');$services['Logeecom\\Infrastructure\\Configuration\\Configuration']=static fn()=>$config;b_set($registry,'services',$services);b_set($selected,'instance',null);
  $method=b_object('Packlink\\WooCommerce\\Components\\ShippingMethod\\Packlink_Shipping_Method');$parcels=b_call($method,'build_parcels',['contents'=>[['data'=>new B_Dimension_Product($values),'quantity'=>$quantity]]],$config->getDefaultParcel());b_assert(count($parcels)===$quantity&&($quantity===1||$parcels[0]!==$parcels[1]));b_call($producer,'capture_parcels',$parcels);
  $transformer=\Logeecom\Infrastructure\ServiceRegister::getService(B_TRANSFORMER);b_assert(get_class($transformer)===$selected);$package=$transformer->transform($parcels);b_call($producer,'assert_parcels');b_assert(get_class($package)===B_PACKAGE);
  $expected=match($name){'one'=>$mu?['width'=>11,'height'=>22,'length'=>33,'weight'=>2.0]:['width'=>10,'height'=>20,'length'=>30,'weight'=>2.0],'quantity-two'=>$mu?['width'=>11,'height'=>44,'length'=>33,'weight'=>4.0]:['width'=>10,'height'=>10,'length'=>10,'weight'=>4.0],'missing'=>$mu?['width'=>11,'height'=>11,'length'=>11,'weight'=>2.0]:['width'=>10,'height'=>10,'length'=>10,'weight'=>2.0],'cap'=>$mu?['width'=>100,'height'=>100,'length'=>100,'weight'=>2.0]:['width'=>150,'height'=>150,'length'=>150,'weight'=>2.0],'minimum'=>$mu?['width'=>5,'height'=>5,'length'=>5,'weight'=>2.0]:['width'=>1,'height'=>1,'length'=>1,'weight'=>2.0]};b_assert($package->toArray()===$expected);
 };}}
 foreach(['positive','clone','quote','repriced'] as $bad){$cases['Producer returned package search binding '.$bad]=static function()use($bad){[$producer]=b_producer_fixture(true);$package=new \Packlink\BusinessLogic\Http\DTO\Package(2,11,22,33);b_set($producer,'package',$package);b_set($producer,'quote',['from_country'=>'PT','from_zip'=>'1000-001','to_country'=>'PT','to_zip'=>'9000-107']);$params=new \Packlink\BusinessLogic\Http\DTO\ShippingServiceSearch(null,'PT','1000-001','PT','9000-107',[$package]);
  if($bad==='clone'){$params->packages=[clone $package];}if($bad==='quote'){$params->fromZip='foreign';}
  try{b_call($producer,'search',$params);if($bad==='repriced'){$package->weight=99;b_call($producer,'search',$params);}if($bad!=='positive'){throw new LogicException('Search drift admitted');}}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $error){if($bad==='positive'){throw $error;}}
 };}
 // Aliases are immutable in-process. This explicit isolated invocation tests a
 // preexisting foreign alias before the actual MU init function defines its class.
 if(in_array('--foreign-smart-alias',$argv,true)){
  class_alias(B_TRANSFORMER,'WL\\Packlink\\Smart_Package_Transformer');$cases=['foreign preexisting MU alias refuses before factory'=>static function(){try{b_fixture(true,true);throw new LogicException('Foreign MU alias admitted');}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $error){b_assert(WC()->session->failed&&b_get(B_TRANSFORMER,'instance')===null&&!class_exists(B_SMART,false));}}];
 }
 $failed=[];foreach($cases as $name=>$case){try{$case();}catch(Throwable $e){$failed[]=$name; if($e->getPrevious()){fwrite(STDERR,"CAUSE ".get_class($e->getPrevious())." ".$e->getPrevious()->getMessage()."\n");} fwrite(STDERR,$name.': '.get_class($e).' '.$e->getMessage().' '.$e->getTraceAsString()."\n");}}
 foreach(['flat','pack'] as $part){foreach(glob($settingsRoot.'/'.$part.'/includes/*') as $file){unlink($file);}rmdir($settingsRoot.'/'.$part.'/includes');foreach(glob($settingsRoot.'/'.$part.'/*') as $file){unlink($file);}rmdir($settingsRoot.'/'.$part);}unlink($smartFile);rmdir($settingsRoot);
 echo json_encode(['suite'=>'packlink-physical-binding','cases'=>count($cases),'failed'=>$failed,'php'=>PHP_VERSION,'limits'=>'Actual Pack native registration declarations/getter/adapter and actual Woo binding/Lifecycle; explicit seeded singleton/controller/repo pointers and controlled handler/db. Positive captured binding plus replacement/source/rebind refusal controls. Actual native URL-update callback is registered under an exact descriptor and dispatches through native WP all/specific hooks; an uncaptured integration delegate sentinel must remain untouched. Count frame controls call actual Count::run with a controlled count function, seeded observations and unfrozen preflight registries, without native count constructors/transient reads or option SQL. Native/MU factory capture executes no factory. Producer receiver/parcel/search controls use reflection-seeded helper state and do not execute its constructor/check/observer chain. Genuine native build_parcels and unchanged native/MU transforms use controlled product getters, units and default configuration in an explicitly unadmitted algorithm-only registry. Native constructor/bootstrap/SQL/checkout origin/provider admission remains unqualified.'])."\n";exit($failed?1:0);
}
