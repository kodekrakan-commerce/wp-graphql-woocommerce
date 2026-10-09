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
 $owner=dirname(__DIR__,2);foreach(['class-cart-session-error.php','class-cart-session-http-boundary.php','class-cart-session-lifecycle.php','class-cart-session-ordinary-checkout-receipt.php','class-cart-session-packlink-binding.php'] as $file){require $owner.'/includes/utils/'.$file;}
 use WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle as Life;use WPGraphQL\WooCommerce\Utils\Cart_Session_Packlink_Binding as Binding;use WPGraphQL\WooCommerce\Utils\QL_Session_Handler as Handler;
 const B_PLUGIN='Packlink\\WooCommerce\\Plugin';const B_ADAPTER='Packlink\\WooCommerce\\Components\\Checkout\\Guarded_Checkout_Adapter';const B_CONFIG='Packlink\\WooCommerce\\Components\\Services\\Config_Service';
 const B_REPO='Packlink\\WooCommerce\\Components\\Repositories\\Base_Repository';const B_REGISTER='Logeecom\\Infrastructure\\ORM\\RepositoryRegistry';const B_SERVICES='Logeecom\\Infrastructure\\ServiceRegister';
 function b_set($target,$field,$value):void{(new ReflectionProperty($target,$field))->setValue(is_object($target)?$target:null,$value);}function b_get($target,$field){return (new ReflectionProperty($target,$field))->getValue(is_object($target)?$target:null);}
 function b_object($class){return (new ReflectionClass($class))->newInstanceWithoutConstructor();}function b_assert($ok){if(!$ok){throw new RuntimeException('Binding assertion');}}
 function b_repo($entity){$r=b_object(B_REPO);b_set($r,'entity_class',$entity);b_set($r,'db',$GLOBALS['wpdb']);b_set($r,'table_name','wp_'.\Packlink\WooCommerce\Components\Utility\Database::BASE_TABLE);return $r;}
 function b_fixture(bool $bind=true):array{
  $GLOBALS['wp_filter']=[];$GLOBALS['wp_actions']=[];$GLOBALS['wp_current_filter']=[];$_POST=[];$GLOBALS['wpdb']=(object)['prefix'=>'wp_'];
  // Invoke only the actual registration methods; no getService constructor, init(), install or registration HTTP.
  b_set(B_SERVICES,'instance',null);foreach(['Logeecom\\Infrastructure\\BootstrapComponent','Packlink\\BusinessLogic\\BootstrapComponent','Packlink\\WooCommerce\\Components\\Bootstrap_Component'] as $bootstrap){(new ReflectionMethod($bootstrap,'initServices'))->invoke(null);}
  (new ReflectionMethod('Packlink\\BusinessLogic\\BootstrapComponent','initDtoRegistry'))->invoke(null);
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
  $handler=new Handler();$life=new Life($handler,'woocommerce-session',[]);$handler->lifecycle=$life;$GLOBALS['binding_wc']=(object)['session'=>$handler];$binding=new Binding($life,$handler);b_set($life,'installed',true);b_set($life,'packlink_binding',$binding);b_set($life,'manifest',$manifest);
  $pins=[];foreach(array_merge(Binding::SOURCES,\WPGraphQL\WooCommerce\Utils\Cart_Session_Ordinary_Checkout_Receipt::PACKLINK_RECEIPT_SOURCES,array_keys((new ReflectionClass(Binding::class))->getConstant('DELEGATES')),array_column((new ReflectionClass(Binding::class))->getConstant('DELEGATES'),0),['WP_Hook',Life::class,Handler::class,'function:get_current_blog_id','function:_config_wp_siteurl','function:wp_timezone_override_offset']) as $source){$file=str_starts_with($source,'function:')?(new ReflectionFunction(substr($source,9)))->getFileName():(new ReflectionClass($source))->getFileName();$pins[$source]=hash_file('sha256',$file);}b_set($life,'sources',$pins);
  foreach(['producer','scope'] as $part){$pins['WPGraphQL\\WooCommerce\\Utils\\Cart_Session_Packlink_'.ucfirst($part)]=hash_file('sha256',dirname(__DIR__,2).'/includes/utils/class-cart-session-packlink-'.$part.'.php');}
  $pins['Packlink\\WooCommerce\\Components\\Checkout\\Guarded_Checkout_Scope']=hash_file('sha256',(new ReflectionClass('Packlink\\WooCommerce\\Components\\Checkout\\Guarded_Checkout_Scope'))->getFileName());b_set($life,'sources',$pins);
  if($bind){b_set($life,'packlink_binding_attempted',true);add_action('all',[$life,'guard_sanitizer_dispatch'],PHP_INT_MIN,1);(new ReflectionMethod($life,'collect_empty_hooks'))->invoke($life);(new ReflectionMethod($life,'install_packlink_binding'))->invoke($life);$binding=b_get($life,'packlink_binding');(new ReflectionMethod($life,'cohort'))->invoke($life,true);}
  return [$life,$handler,$binding,$adapter,$plugin,$handlers,$pins];
 }
 $cases=[];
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
 $failed=[];foreach($cases as $name=>$case){try{$case();}catch(Throwable $e){$failed[]=$name; if($e->getPrevious()){fwrite(STDERR,"CAUSE ".get_class($e->getPrevious())." ".$e->getPrevious()->getMessage()."\n");} fwrite(STDERR,$name.': '.get_class($e).' '.$e->getMessage().' '.$e->getTraceAsString()."\n");}}
 foreach(['flat','pack'] as $part){foreach(glob($settingsRoot.'/'.$part.'/includes/*') as $file){unlink($file);}rmdir($settingsRoot.'/'.$part.'/includes');foreach(glob($settingsRoot.'/'.$part.'/*') as $file){unlink($file);}rmdir($settingsRoot.'/'.$part);}rmdir($settingsRoot);
 echo json_encode(['suite'=>'packlink-physical-binding','cases'=>count($cases),'failed'=>$failed,'php'=>PHP_VERSION,'limits'=>'Actual Pack native registration declarations/getter/adapter and actual Woo binding/Lifecycle; explicit seeded singleton/controller/repo pointers and controlled handler/db. Positive captured binding plus replacement/source/rebind refusal controls. Native constructor/bootstrap/SQL/checkout origin admission remains unqualified.'])."\n";exit($failed?1:0);
}
