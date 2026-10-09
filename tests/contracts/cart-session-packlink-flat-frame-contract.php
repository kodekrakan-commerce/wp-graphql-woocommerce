<?php
/** Actual WC shipping/get-rates/flat-cost and WP shortcode dispatch. Bootstrap,
 * zone selection, cart/session and binding/source owner are controlled; no SQL,
 * provider, adapter authority or complete native checkout admission. */
namespace WPGraphQL\WooCommerce\Utils {
 final class QL_Session_Handler {
  public array $data=[];public bool $failed=false;protected array $_data=[];protected bool $_dirty=false;protected string $_customer_id='guest';protected int $_session_expiration=1900000000;protected int $_session_expiring=1900000000;
  public function assert_session_ready(){if($this->failed){throw new \RuntimeException('Sticky failure');}}
  public function assert_owned_scope(){$this->assert_session_ready();}
  public function fail_checkout_order($e=null):never{$this->failed=true;throw $e??new \RuntimeException('Refused');}
  public function get($key,$default=null){return $this->data[$key]??$default;}
  public function set($key,$value){$this->data[$key]=$value;$this->_data[$key]=$value;$this->_dirty=true;}
 }
 final class Cart_Session_Lifecycle {
  public array $pins=[];public $scope;
  public function qualify_packlink_source(string $source):void{
   $file=str_starts_with($source,'function:')?(new \ReflectionFunction(substr($source,9)))->getFileName():(new \ReflectionClass($source))->getFileName();
   if(!isset($this->pins[$source])||!hash_equals($this->pins[$source],hash_file('sha256',$file))){throw new \RuntimeException('Source drift');}
  }
  public function assert_packlink_scope_owner($scope):void{if($scope!==$this->scope){throw new \RuntimeException('Scope receiver');}}
  public function qualify_packlink_empty_dependencies(array $hooks):void{foreach($hooks as $hook){if(isset($GLOBALS['wp_filter'][$hook])&&$GLOBALS['wp_filter'][$hook]->callbacks!==[]){throw new \RuntimeException('Foreign dependency');}}}
  public function qualify_packlink_shortcode_dependencies():void{
   foreach(['pre_do_shortcode_tag','do_shortcode_tag','shortcode_atts_fee'] as $hook){$h=$GLOBALS['wp_filter'][$hook]??null;if($h&&$h->callbacks!==[]){throw new \RuntimeException('Foreign shortcode filter');}}
  }
 }
 final class Cart_Session_Packlink_Binding {public $nativeAdapter;public int $reads=0;public function assert():void{}public function read_active():bool{return false;}public function assert_shipping_method($method):void{}public function adapter(){return $this->nativeAdapter;}public function begin_read($scope):void{++$this->reads;}public function end_read($scope):void{--$this->reads;}}
 final class Cart_Session_Packlink_Producer {public static array $seen=[];public function __construct($life,$binding,array $invocation,$scratch){self::$seen[]=$invocation;}public function observe($stage,$facts):void{throw new \RuntimeException('Reached actual '.$facts['entry'].' before model/provider');}}

 final class Cart_Session_Error extends \RuntimeException {const UNAVAILABLE='WL_CART_SESSION_UNAVAILABLE';}
}
namespace {
 $wc=rtrim(getenv('WL_WOOCOMMERCE_SOURCE')?:'','/');$wp=rtrim(getenv('WL_WORDPRESS_SOURCE')?:'','/');$pack=rtrim(getenv('WL_PACKLINK_SOURCE')?:'','/');
 if(!$wc||!$wp||!$pack){fwrite(STDERR,"Actual source roots required.\n");exit(2);}
 require $wp.'/wp-includes/plugin.php';require $wp.'/wp-includes/shortcodes.php';require $wc.'/vendor/autoload.php';
 define('ABSPATH',$wp.'/');define('WC_ABSPATH',$wc.'/');define('WC_PLUGIN_FILE',$wc.'/woocommerce.php');define('WC_ROUNDING_PRECISION',6);$temp=sys_get_temp_dir().'/wl-flat-frame-'.bin2hex(random_bytes(6));mkdir($temp,0700);
 mkdir($temp.'/includes',0700);copy($wc.'/includes/shipping/flat-rate/includes/settings-flat-rate.php',$temp.'/includes/settings-flat-rate.php');
 foreach(['abstracts/abstract-wc-settings-api.php','abstracts/abstract-wc-shipping-method.php','shipping/flat-rate/class-wc-shipping-flat-rate.php','class-wc-shipping.php'] as $file){copy($wc.'/includes/'.$file,$temp.'/'.basename($file));require $temp.'/'.basename($file);}
 require $wc.'/includes/libraries/class-wc-eval-math.php';require $wc.'/includes/class-wc-shipping-rate.php';
 require $pack.'/vendor/autoload.php';require $pack.'/inc/autoload.php';require $pack.'/Components/ShippingMethod/class-packlink-shipping-method.php';require $pack.'/Components/Checkout/class-guarded-checkout-scope.php';require dirname(__DIR__,2).'/includes/utils/class-cart-session-packlink-scope.php';
 function __($s,$domain=''){return $s;}function _x($s,$context,$domain=''){return $s;}function esc_html($s){return $s;}function admin_url($s){return 'https://example.invalid/'.$s;}
 function get_current_user_id(){return 17;}function get_option($k,$default=false){return $default;}
 function wc_get_price_decimals(){return 2;}function wc_get_price_decimal_separator(){return '.';}function wc_format_decimal($n,$dp=false){return (string)$n;}
 function wp_parse_args($args,$defaults=[]){return array_merge($defaults,$args);}function absint($n){return abs((int)$n);}function esc_attr($s){return $s;}
 function sanitize_text_field($s){return $s;}function sanitize_title($s){return $s;}function wp_json_encode($data){return json_encode($data);}
 function wp_html_split($s){return [$s];}function wc_add_notice(...$args){throw new RuntimeException('Unexpected notice');}
 function wp_prime_option_caches($keys):void{}
 function get_terms(...$args){return (new ReflectionProperty('WC_Shipping','shipping_classes'))->getValue(WC()->shipping())?:[];}
 function is_wp_error($value){return false;}function wc_tax_enabled(){return false;}
 function wc_clean($value){return $value;}
 function wp_list_pluck($items,$key){return array_map(static fn($item)=>is_object($item)?$item->$key:$item[$key],$items);}
 function get_term_by(...$args){return (object)['term_id'=>4];}function wc_string_to_bool($v){return $v==='yes'||$v===true;}
 function WC(){return $GLOBALS['flat_woo'];}
 class WC_Cache_Helper {public static function get_transient_version($group){return 'version';}}
 class WC_Shipping_Zones {public static function get_zone_matching_package($package){return new class{public function get_zone_name(){return 'Controlled zone';}public function get_shipping_methods($enabled){return $GLOBALS['flat_methods']??[7=>$GLOBALS['flat_method']];}};}}
 function flat_field($object,$key,$value):void{(new \ReflectionProperty($object,$key))->setValue($object,$value);}
 function flat_fixture(string $expression,bool $classCost=false):array{
  unset($GLOBALS['flat_methods']);$GLOBALS['wp_filter']=[];$GLOBALS['wp_actions']=[];$GLOBALS['wp_filters']=[];$GLOBALS['wp_current_filter']=[];$GLOBALS['shortcode_tags']=[];
  $handler=new \WPGraphQL\WooCommerce\Utils\QL_Session_Handler();$life=new \WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle();$binding=new \WPGraphQL\WooCommerce\Utils\Cart_Session_Packlink_Binding();
  $method=(new \ReflectionClass('WC_Shipping_Flat_Rate'))->newInstanceWithoutConstructor();$method->id='flat_rate';$method->instance_id=7;$method->enabled='yes';$method->title='Native flat';$method->tax_status='none';$method->type='order';
  $method->supports=['shipping-zones','instance-settings','instance-settings-modal'];$method->instance_settings=['cost'=>$classCost?'':$expression,'class_cost_4'=>$classCost?$expression:'','no_class_cost'=>''];$method->settings=[];$method->instance_form_fields=['cost'=>['default'=>''],'class_cost_4'=>['default'=>''],'no_class_cost'=>['default'=>'']];
  $shipping=(new \ReflectionClass('WC_Shipping'))->newInstanceWithoutConstructor();flat_field($shipping,'enabled',true);flat_field($shipping,'shipping_methods',null);flat_field($shipping,'shipping_classes',$classCost?[(object)['term_id'=>4,'slug'=>'class','name'=>'Class']]:[]);
  $woo=new class{public $cart;public $customer;public $checkout;public $session;public $countries;public $nativeShipping;public function shipping(){return $this->nativeShipping;}public function plugin_path(){return rtrim(WC_ABSPATH,'/');}};
  $woo->cart=(object)['native_cart'=>true];$woo->customer=new class{public function get_is_vat_exempt(){return true;}};$woo->checkout=(object)['native_checkout'=>true];$woo->session=$handler;$woo->nativeShipping=$shipping;$woo->countries=new class{public function get_shipping_countries(){return ['PT'=>'Portugal'];}};$GLOBALS['flat_woo']=$woo;$GLOBALS['flat_method']=$method;
  $scope=new \WPGraphQL\WooCommerce\Utils\Cart_Session_Packlink_Scope($life,$handler,$binding,'ordinary',null,null);$life->scope=$scope;flat_field($scope,'scratch',false);
  foreach([\WPGraphQL\WooCommerce\Utils\Cart_Session_Packlink_Scope::class,'WC_Shipping_Flat_Rate','WC_Shipping_Method','WC_Shipping','WC_Settings_API','WC_Eval_Math','function:do_shortcode_tag','function:shortcode_atts','function:wc_get_price_decimals'] as $source){$file=str_starts_with($source,'function:')?(new ReflectionFunction(substr($source,9)))->getFileName():(new ReflectionClass($source))->getFileName();$life->pins[$source]=hash_file('sha256',$file);}
  add_action('woocommerce_before_get_rates_for_package',static function($package,$actual)use($scope){unset($package['rates']);flat_field($scope,'producer',['package'=>$package,'method'=>$actual,'key'=>0]);},10,2);
  add_action('all',static function($hook)use($scope){if(in_array($hook,['pre_do_shortcode_tag','do_shortcode_tag','shortcode_atts_fee'],true)){$scope->shortcode_dispatch($hook);}},PHP_INT_MIN,1);
  $product=new class{public function get_name(){return 'Native item';}public function needs_shipping(){return true;}public function get_shipping_class(){return 'class';}};
  $package=['contents'=>[['data'=>$product,'quantity'=>1,'line_total'=>10]],'contents_cost'=>10,'destination'=>['country'=>'PT'],'user'=>['ID'=>17]];
  return [$scope,$handler,$life,$method,$shipping,$package];
 }
 $cases=[];
 foreach([false,true] as $classCost){foreach([['[fee percent="10"]',1],['[fee percent="10" min_fee="1.5"]',1.5],['[fee percent="30" max_fee="2.5"]',2.5]] as [$expression,$expected]){
  $cases['actual native '.($classCost?'class':'base').' fee '.$expression]=static function()use($expression,$expected,$classCost){[$scope,$handler,$life,$method,$shipping,$package]=flat_fixture($expression,$classCost);$out=$shipping->calculate_shipping_for_package($package,0);$rate=reset($out['rates']);if((float)$rate->get_cost()!==(float)$expected||isset($GLOBALS['shortcode_tags']['fee'])){throw new RuntimeException('Native flat result');}};
 }}
 $cases['synthetic shortcode dispatch cannot borrow captured flat receiver']=static function(){[$scope,$handler,$life,$method,$shipping,$package]=flat_fixture('[fee percent="10"]');flat_field($scope,'producer',['package'=>$package,'method'=>$method,'key'=>0]);$GLOBALS['shortcode_tags']['fee']=[$method,'fee'];try{do_shortcode('[fee percent="10"]');throw new LogicException('Synthetic accepted');}catch(RuntimeException $e){if(!$handler->failed){throw $e;}}if($GLOBALS['shortcode_tags']['fee']!==[$method,'fee']){throw new RuntimeException('Flat cleanup broadened');}};
 $cases['same-class foreign fee callback refuses before execution']=static function(){[$scope,$handler,$life,$method,$shipping,$package]=flat_fixture('[fee percent="10"]');$foreign=clone $method;add_action('all',static function($hook)use($foreign){if($hook==='pre_do_shortcode_tag'){$GLOBALS['shortcode_tags']['fee']=[$foreign,'fee'];}},PHP_INT_MIN,1);try{$shipping->calculate_shipping_for_package($package,0);throw new LogicException('Foreign accepted');}catch(RuntimeException $e){if(!$handler->failed){throw $e;}}$scope->close();if($GLOBALS['shortcode_tags']['fee']!==[$foreign,'fee']){throw new RuntimeException('Foreign removed');}};
 $cases['foreign shortcode filter drift refuses at native observation']=static function(){[$scope,$handler,$life,$method,$shipping,$package]=flat_fixture('[fee percent="10"]');add_filter('shortcode_atts_fee',static fn($atts)=>$atts,10,1);try{$shipping->calculate_shipping_for_package($package,0);throw new LogicException('Filter accepted');}catch(RuntimeException $e){if($e->getMessage()!=='Foreign shortcode filter'){throw $e;}}};
 $cases['changed native cost source refuses before shortcode callback']=static function()use($temp){[$scope,$handler,$life,$method,$shipping,$package]=flat_fixture('[fee percent="10"]');$file=$temp.'/class-wc-shipping-flat-rate.php';$bytes=file_get_contents($file);try{file_put_contents($file,$bytes."\n// source drift\n");try{$shipping->calculate_shipping_for_package($package,0);throw new LogicException('Source accepted');}catch(RuntimeException $e){if($e->getMessage()!=='Source drift'){throw $e;}}}finally{file_put_contents($file,$bytes);}};

 function actual_observer_fixture(bool $wrong=false):array{
  [$scope,$handler,$life,$flat,$shipping,$package]=flat_fixture('0');flat_field($scope,'input',['payment_method'=>'stripe']);$handler->data['chosen_payment_method']='stripe';$class='Packlink\\WooCommerce\\Components\\ShippingMethod\\Packlink_Shipping_Method';$method=(new ReflectionClass($class))->newInstanceWithoutConstructor();$method->id='packlink_shipping_method';$method->instance_id=7;$method->enabled='yes';$method->supports=['shipping-zones'];
  $GLOBALS['flat_method']=$method;$binding=(new ReflectionProperty($scope,'binding'))->getValue($scope);$adapter=new \Packlink\WooCommerce\Components\Checkout\Guarded_Checkout_Adapter();$binding->nativeAdapter=$adapter;$adapter->bind_scope_resolver(static fn()=>$scope);
  $plugin=(new ReflectionClass('Packlink\\WooCommerce\\Plugin'))->newInstanceWithoutConstructor();(new ReflectionProperty($plugin,'guarded_checkout_adapter'))->setValue($plugin,$adapter);(new ReflectionProperty($plugin,'instance'))->setValue(null,$plugin);
  foreach([$class,get_class($adapter),\WPGraphQL\WooCommerce\Utils\Cart_Session_Packlink_Producer::class] as $source){$life->pins[$source]=hash_file('sha256',(new ReflectionClass($source))->getFileName());}
  if($wrong){add_action('woocommerce_before_get_rates_for_package',static function($package,$actual)use($scope){unset($package['rates']);flat_field($scope,'producer',['package'=>$package,'method'=>clone $actual,'key'=>0]);},20,2);}
  \WPGraphQL\WooCommerce\Utils\Cart_Session_Packlink_Producer::$seen=[];return [$scope,$handler,$life,$method,$shipping,$package,$adapter,$binding];
 }
 $cases['actual native availability binds and carries exact wrapper before model or provider']=static function(){
  [$scope,$handler,$life,$method,$shipping,$package,$adapter,$binding]=actual_observer_fixture();try{$shipping->calculate_shipping_for_package($package,0);throw new LogicException('Did not stop before model');}catch(RuntimeException $e){if(!$handler->failed){throw $e;}}
  $seen=\WPGraphQL\WooCommerce\Utils\Cart_Session_Packlink_Producer::$seen;if(count($seen)!==1||$seen[0]['method']!==$method||$seen[0]['entry']!=='is_available'||!$seen[0]['observer'] instanceof Closure||$binding->reads!==0||!$handler->failed||(new ReflectionProperty($adapter,'failed'))->getValue($adapter)!==true){throw new RuntimeException('Wrapper not retained/sticky');}
  $r=new ReflectionFunction($seen[0]['observer']);$inner=(new ReflectionProperty($scope,'inner_observer'))->getValue($scope);if($r->getClosureThis()!==$adapter||$r->getStaticVariables()!==['scope'=>$scope,'observer'=>$inner]){throw new RuntimeException('Foreign wrapper capture');}$scope->close();
 };
 $cases['native availability same-class replacement receiver refuses before observer construction']=static function(){[$scope,$handler,$life,$method,$shipping,$package]=actual_observer_fixture(true);try{$shipping->calculate_shipping_for_package($package,0);throw new LogicException('Replacement accepted');}catch(RuntimeException $e){if(!$handler->failed){throw $e;}}if(\WPGraphQL\WooCommerce\Utils\Cart_Session_Packlink_Producer::$seen!==[]){throw new RuntimeException('Constructed guard');}$scope->close();};
 $cases['direct native Pack entry without shipping frame refuses before observer construction']=static function(){[$scope,$handler,$life,$method,$shipping,$package]=actual_observer_fixture();try{$method->is_available($package);throw new LogicException('Direct accepted');}catch(RuntimeException $e){if(!$handler->failed){throw $e;}}if(\WPGraphQL\WooCommerce\Utils\Cart_Session_Packlink_Producer::$seen!==[]){throw new RuntimeException('Direct constructed');}$scope->close();};
 $cases['missing wrapper acquisition cannot borrow native flat authority']=static function(){[$scope,$handler,$life,$method,$shipping,$package]=actual_observer_fixture();$GLOBALS['shortcode_tags']['fee']=[$method,'fee'];try{$scope->shortcode_dispatch('pre_do_shortcode_tag');throw new LogicException('Pack fell through');}catch(RuntimeException $e){if(!$handler->failed){throw $e;}}$scope->close();};
 foreach(['empty','account','chosen-drift','buy-drift'] as $mode){$cases['native before-rate payment policy '.$mode.' refuses before context cache or availability']=static function()use($mode){
  [$scope,$handler,$life,$method,$shipping,$package,$adapter,$binding]=actual_observer_fixture();$packageBase=$package;unset($packageBase['rates']);flat_field($scope,'loaded',[['package'=>$packageBase,'methods'=>[$method]]]);
  $GLOBALS['wp_filter']['woocommerce_before_get_rates_for_package']=new \WP_Hook();add_action('woocommerce_before_get_rates_for_package',[$scope,'before_rates'],10,2);
  if($mode==='empty'){flat_field($scope,'input',['payment_method'=>'']);$handler->data['chosen_payment_method']='';}
  if($mode==='account'){flat_field($scope,'mode','account');}
  if($mode==='chosen-drift'){$handler->data['chosen_payment_method']='cod';}
  if($mode==='buy-drift'){flat_field($scope,'mode','buy_now');flat_field($scope,'input',null);$handler->data['chosen_payment_method']='cod';}
  $snapshot=$method->guarded_quote_cache_snapshot();try{$shipping->calculate_shipping_for_package($package,0);throw new LogicException('Payment policy accepted');}catch(RuntimeException $e){if(!$handler->failed){throw $e;}}
  if($method->guarded_quote_cache_snapshot()!==$snapshot||$binding->reads!==0||\WPGraphQL\WooCommerce\Utils\Cart_Session_Packlink_Producer::$seen!==[]||(new ReflectionProperty($scope,'observer_acquisition'))->getValue($scope)!==null){throw new RuntimeException('Context/cache/observer used');}$scope->close();
 };}
 function native_noop_fixture(int $count):array {
  [$scope,$handler,$life,$method,$shipping,$package]=flat_fixture('0');
  foreach(['abstracts/abstract-wc-data.php','class-wc-meta-data.php','legacy/class-wc-legacy-cart.php','class-wc-cart.php','class-wc-cart-fees.php','class-wc-customer.php'] as $file){require_once rtrim(getenv('WL_WOOCOMMERCE_SOURCE'),'/').'/includes/'.$file;}
  require_once dirname(__DIR__,2).'/includes/utils/class-cart-session-checkout-input.php';
  $cart=(new ReflectionClass('WC_Cart'))->newInstanceWithoutConstructor();$fees=(new ReflectionClass('WC_Cart_Fees'))->newInstanceWithoutConstructor();flat_field($cart,'fees_api',$fees);
  $customer=(new ReflectionClass('WC_Customer'))->newInstanceWithoutConstructor();$customer->set_is_vat_exempt(true);$woo=WC();$woo->cart=$cart;$woo->customer=$customer;flat_field($scope,'cart',$cart);flat_field($scope,'customer',$customer);
  $GLOBALS['flat_methods']=[];for($id=0;$id<$count;++$id){$m=clone $method;$m->instance_id=7+$id;$GLOBALS['flat_methods'][7+$id]=$m;}
  if($count===0){$method->instance_settings['cost']='';$GLOBALS['flat_methods']=[7=>$method];}
  $address=(new ReflectionClass('Packlink\WooCommerce\Components\Checkout\Checkout_Handler'))->newInstanceWithoutConstructor();
  foreach(['WC_Shipping_Rate','WC_Cart_Fees',\Packlink\WooCommerce\Components\ShippingMethod\Packlink_Shipping_Method::class,'Packlink\BusinessLogic\ShippingMethod\ShippingCostCalculator','Packlink\BusinessLogic\Http\DTO\SystemInfo','Packlink\WooCommerce\Components\Checkout\Ddp_Checkout','function:__','WC_Cart','function:wc_shipping_enabled'] as $name){$file=str_starts_with($name,'function:')?(new ReflectionFunction(substr($name,9)))->getFileName():(new ReflectionClass($name))->getFileName();$life->pins[$name]=hash_file('sha256',$file);}
  add_action('woocommerce_after_get_rates_for_package',[$scope,'after_rates'],PHP_INT_MAX,2);
  add_filter('woocommerce_package_rates',static function($rates,$package)use($scope){$scope->rates_noop_enter($rates,$package);return $rates;},PHP_INT_MIN,2);add_filter('woocommerce_package_rates',[$address,'check_additional_packlink_rate'],10,1);add_filter('woocommerce_package_rates',[$address,'reset_stale_ddp_selection'],20,1);add_filter('woocommerce_package_rates',static function($rates,$package)use($scope){$scope->rates_noop_leave($rates,$package);return $rates;},PHP_INT_MAX,2);
  return [$scope,$handler,$life,$shipping,$package,$address,$cart];
 }
 foreach([0,1,2] as $count){$cases['genuine native package callback no-op with '.$count.' rates']=static function()use($count){[$scope,$handler,$life,$shipping,$package]=native_noop_fixture($count);$out=$shipping->calculate_shipping([$package]);if(count($out[0]['rates'])!==$count||(new ReflectionProperty($scope,'rates_noop'))->getValue($scope)!==null||$handler->failed){throw new RuntimeException('No-op frame not closed');}$scope->close();};}
 foreach(['default-pack','offered-ddp'] as $bad){$cases['native package refuses '.$bad.' before legacy callbacks']=static function()use($bad){[$scope,$handler,$life,$shipping,$package]=native_noop_fixture(1);$GLOBALS['legacy_rate_entries']=0;
  add_action('woocommerce_after_get_rates_for_package',static function($package,$method)use($bad){foreach($method->rates as $rate){if($bad==='default-pack'){$rate->set_method_id('packlink_shipping_method');$rate->set_instance_id(0);$rate->set_label('shipping cost');}else{$rate->set_id('packlink_shipping_method:7:ddp');}}},0,2);
  add_filter('woocommerce_package_rates',static function($rates){++$GLOBALS['legacy_rate_entries'];return $rates;},1,1);$before=$handler->data;
  try{$shipping->calculate_shipping([$package]);throw new LogicException('Unsupported rate accepted');}catch(RuntimeException $e){if(!$handler->failed){throw $e;}}
  if($GLOBALS['legacy_rate_entries']!==0||$handler->data!==$before){throw new RuntimeException('Unsupported rate reached callback or selection write');}$scope->close();
 };}
 $cases['synthetic package hook cannot reach native legacy callbacks']=static function(){[$scope,$handler,$life,$shipping,$package]=native_noop_fixture(1);try{apply_filters('woocommerce_package_rates',[],$package);throw new LogicException('Synthetic accepted');}catch(RuntimeException $e){if($e instanceof LogicException){throw $e;}}};
 $cases['stale DDP refuses before native fallback selection writes']=static function(){[$scope,$handler,$life,$shipping,$package]=native_noop_fixture(1);$handler->set('chosen_shipping_methods',['packlink_shipping_method:7:ddp']);$before=$handler->data;try{$shipping->calculate_shipping([$package]);throw new LogicException('DDP accepted');}catch(RuntimeException $e){if(!$handler->failed){throw $e;}}if($handler->data!==$before){throw new RuntimeException('Fallback selection wrote');}$scope->close();};
 foreach(['rate-field','rate-replacement','selection','cache'] as $bad){$cases['native package MAX rejects '.$bad.' mutation']=static function()use($bad){[$scope,$handler,$life,$shipping,$package]=native_noop_fixture(1);add_filter('woocommerce_package_rates',static function($rates)use($handler,$bad){if($bad==='rate-field'){reset($rates)->set_label('altered');}if($bad==='rate-replacement'){$key=array_key_first($rates);$rates[$key]=clone $rates[$key];}if($bad==='selection'){$handler->set('chosen_shipping_methods',['flat_rate:99']);}if($bad==='cache'){(new ReflectionProperty(\Packlink\WooCommerce\Components\ShippingMethod\Packlink_Shipping_Method::class,'last_shipping_params'))->setValue(null,['changed']);}return $rates;},30,1);try{$shipping->calculate_shipping([$package]);throw new LogicException('Mutation accepted');}catch(RuntimeException $e){if(!$handler->failed){throw $e;}}$scope->close();};}
 function trailingslashit($value){return rtrim($value,'/').'/';}
 function untrailingslashit($value){return rtrim($value,'/');}
 function wc_shipping_enabled(){return $GLOBALS['fee_shipping_enabled']??false;}
 function wc_prices_include_tax(){return false;}
 function wc_get_rounding_precision(){return 6;}
 function wc_add_number_precision($value,$round=true){return (float)$value*100;}
 function wc_remove_number_precision($value){return (float)$value/100;}
 function wc_add_number_precision_deep($values){if(!is_array($values)){return wc_add_number_precision($values);}return array_map(static fn($v)=>is_array($v)?wc_add_number_precision_deep($v):wc_add_number_precision($v),$values);}
 function wc_remove_number_precision_deep($values){if(!is_array($values)){return wc_remove_number_precision($values);}return array_map(static fn($v)=>is_array($v)?wc_remove_number_precision_deep($v):wc_remove_number_precision($v),$values);}
 function wc_round_discount($v,$precision){return round($v,$precision);}
 function wc_round_tax_total($v,$precision=null){return round($v,$precision??2);}
 function fee_noop_fixture():array {
  [$scope,$handler,$life,$shipping,$package,$address,$cart]=native_noop_fixture(0);$GLOBALS['fee_shipping_enabled']=false;$wc=rtrim(getenv('WL_WOOCOMMERCE_SOURCE'),'/');
  $GLOBALS['wp_actions']['wp_loaded']=1;$GLOBALS['wp_actions']['woocommerce_load_cart_from_session']=1;
  require_once rtrim(getenv('WL_WPGRAPHQL_SOURCE'),'/').'/vendor/autoload.php';require_once $wc.'/includes/class-wc-autoloader.php';require_once $wc.'/includes/traits/trait-wc-item-totals.php';require_once $wc.'/includes/class-wc-cart-totals.php';require_once dirname(__DIR__,2).'/includes/utils/class-cart-session-login-claim.php';
  foreach(['interfaces/class-wc-object-data-store-interface.php','interfaces/class-wc-product-data-store-interface.php','data-stores/class-wc-data-store-wp.php','data-stores/class-wc-product-data-store-cpt.php'] as $file){require_once $wc.'/includes/'.$file;}
  require_once $wc.'/includes/legacy/abstract-wc-legacy-product.php';require_once $wc.'/includes/abstracts/abstract-wc-product.php';
  $product=(new ReflectionClass('WC_Product_Simple'))->newInstanceWithoutConstructor();$product->set_object_read(true);$product->set_price('0');$product->set_virtual(true);flat_field($product,'data_store',new WC_Data_Store('product'));
  $cart->set_cart_contents(['line'=>['data'=>$product,'quantity'=>1,'product_id'=>1,'variation_id'=>0,'variation'=>[],'line_total'=>0,'line_subtotal'=>0,'line_tax'=>0,'line_subtotal_tax'=>0,'line_tax_data'=>['subtotal'=>[],'total'=>[]]]]);
  foreach(['WC_Cart_Totals','WC_Item_Totals','WC_Product_Simple','WC_Product_Data_Store_CPT','WC_Data_Store'] as $name){$life->pins[$name]=hash_file('sha256',(new ReflectionClass($name))->getFileName());}
  $ddp=(new ReflectionClass('Packlink\WooCommerce\Components\Checkout\Ddp_Fee_Handler'))->newInstanceWithoutConstructor();
  add_action('woocommerce_cart_calculate_fees',[$scope,'fees_noop_enter'],PHP_INT_MIN,1);add_action('woocommerce_cart_calculate_fees',[$ddp,'add_fee'],20,1);add_action('woocommerce_cart_calculate_fees',[$scope,'fees_noop_leave'],PHP_INT_MAX,1);
  return [$scope,$handler,$life,$cart,$ddp];
 }
 $cases['native cached package does not fabricate package filter event']=static function(){[$scope,$handler,$life,$shipping,$package]=native_noop_fixture(1);$first=$shipping->calculate_shipping([$package]);$before=$handler->data;$GLOBALS['wp_filter']['woocommerce_package_rates']=new WP_Hook();add_filter('woocommerce_package_rates',static fn()=>throw new RuntimeException('Cached filter unexpectedly ran'),10,2);$again=$shipping->calculate_shipping([$package]);if($again!==$first||$handler->data!==$before){throw new RuntimeException('Cache changed');}$scope->close();};
 $cases['genuine native totals/cart fee chain preserves no-shipping absent choice']=static function(){[$scope,$handler,$life,$cart]=fee_noop_fixture();$cart->calculate_totals();if($cart->get_fees()!==[]||(new ReflectionProperty($scope,'fees_noop'))->getValue($scope)!==null||$handler->failed){throw new RuntimeException('Native fee no-op not closed');}$scope->close();};
 foreach([null,[],['']] as $choice){$cases['native totals fee no-op choice '.json_encode($choice)]=static function()use($choice){[$scope,$handler,$life,$cart]=fee_noop_fixture();$handler->set('chosen_shipping_methods',$choice);$before=$handler->data;$cart->calculate_totals();if($cart->get_fees()!==[]||$handler->data!==$before||(new ReflectionProperty($scope,'fees_noop'))->getValue($scope)!==null){throw new RuntimeException('No-op changed choice');}$scope->close();};}
 foreach(['scalar','coercible','stale-ddp','open-producer'] as $bad){$cases['native fee entry refuses '.$bad.' before legacy fee branch']=static function()use($bad){[$scope,$handler,$life,$cart]=fee_noop_fixture();$GLOBALS['fee_string_casts']=0;
  if($bad==='scalar'){$handler->set('chosen_shipping_methods','flat_rate:7');}if($bad==='coercible'){$handler->set('chosen_shipping_methods',[new class{public function __toString(){++$GLOBALS['fee_string_casts'];return 'flat_rate:7';}}]);}if($bad==='stale-ddp'){$handler->set('chosen_shipping_methods',['packlink_shipping_method:7:ddp']);}if($bad==='open-producer'){flat_field($scope,'producer',['unexpected']);}
  $before=$handler->data;try{$cart->calculate_totals();throw new LogicException('Invalid entry accepted');}catch(RuntimeException $e){if(!$handler->failed){throw $e;}}if($cart->get_fees()!==[]||$handler->data!==$before||$GLOBALS['fee_string_casts']!==0){throw new RuntimeException('Legacy branch or coercion effect');}$scope->close();
 };}
 $cases['direct native cart fee call without totals constructor ancestry refuses']=static function(){[$scope,$handler,$life,$cart]=fee_noop_fixture();try{$cart->calculate_fees();throw new LogicException('Direct accepted');}catch(RuntimeException $e){if(!$handler->failed){throw $e;}}if($cart->get_fees()!==[]){throw new RuntimeException('Fee effect');}$scope->close();};
 foreach(['fee','choice','quote-cache','package'] as $bad){$cases['native fee MAX refuses '.$bad.' mutation']=static function()use($bad){[$scope,$handler,$life,$cart]=fee_noop_fixture();add_action('woocommerce_cart_calculate_fees',static function($actual)use($handler,$bad){if($bad==='fee'){$api=(new ReflectionProperty($actual,'fees_api'))->getValue($actual);flat_field($api,'fees',['foreign'=>(object)['id'=>'foreign','name'=>'foreign','amount'=>1,'taxable'=>false,'tax_class'=>'','total'=>1]]);}if($bad==='choice'){$handler->set('chosen_shipping_methods',['flat_rate:99']);}if($bad==='quote-cache'){(new ReflectionProperty(\Packlink\WooCommerce\Components\ShippingMethod\Packlink_Shipping_Method::class,'last_shipping_params'))->setValue(null,['foreign']);}if($bad==='package'){flat_field(WC()->shipping(),'packages',[['foreign'=>true]]);}},30,1);try{$cart->calculate_totals();throw new LogicException('MAX mutation accepted');}catch(RuntimeException $e){if(!$handler->failed){throw $e;}}$scope->close();};}
 foreach(['virtual','disabled','stale-package','stale-choice'] as $mode){$cases['pure native no-shipping proof '.$mode]=static function()use($mode){[$scope,$handler,$life,$cart]=fee_noop_fixture();$product=$cart->get_cart_contents()['line']['data'];$GLOBALS['fee_shipping_enabled']=$mode!=='disabled';if($mode==='disabled'){$product->set_virtual(false);}if($mode==='stale-package'){flat_field(WC()->shipping(),'packages',[['rates'=>[]]]);}if($mode==='stale-choice'){$handler->set('chosen_shipping_methods',['flat_rate:7']);}$check=fn()=>(new ReflectionMethod($scope,'assert_no_shipping_state'))->invoke($scope);if(in_array($mode,['virtual','disabled'],true)){$check();if($handler->failed){throw new RuntimeException('Natural absence refused');}}else{try{$check();throw new LogicException('Stale absence accepted');}catch(RuntimeException $e){if(!$handler->failed){throw $e;}}}$scope->close();};}
 $fail=[];try{foreach($cases as $name=>$case){try{$case();}catch(Throwable $e){$fail[]=$name;fwrite(STDERR,$name.': '.$e->getMessage().' '.$e->getTraceAsString()."\n");}}}
 finally{unlink($temp.'/includes/settings-flat-rate.php');rmdir($temp.'/includes');foreach(glob($temp.'/*') as $file){unlink($file);}rmdir($temp);}
 echo json_encode(['suite'=>'packlink-native-flat-frame','cases'=>count($cases),'failed'=>$fail,'php'=>PHP_VERSION,'limits'=>'Actual unchanged native WC shipping/get-rates/flat/evaluator and WP shortcode dispatch; temp source copies enable drift tests. Scope capture, lifecycle/binding/source owner, zone, cart/session/options/tax boundaries controlled. Actual native availability→Adapter→Scope wrapper capture/refusal; producer guard is a stop-before-model controlled constructor. Genuine package 0/1/2-rate and native Cart/Cart_Totals no-op frames use native legacy callbacks; source owner/registry, zone, precision/tax/shipping helpers remain controlled. No SQL/HTTP/complete checkout or full pricing authority.'])."\n";exit($fail?1:0);
}
