<?php
/** Exact owned operation and native dispatch frames; the public Packlink interface is not authority. */
namespace WPGraphQL\WooCommerce\Utils;

use Packlink\WooCommerce\Components\Checkout\Guarded_Checkout_Record as Record;
use Packlink\WooCommerce\Components\Checkout\Guarded_Checkout_Scope as Scope;
use Packlink\WooCommerce\Components\ShippingMethod\Packlink_Shipping_Method as Method;

final class Cart_Session_Packlink_Scope implements Scope {

 public const ISLAND_RATE_SOURCES=['function:wl_island_pickup_only_rates','function:wl_is_portuguese_island_package','function:get_option','WC_Shipping_Rate'];

 /** Fixed native constructors and reached constructor/settings/zone helpers. */
 public const NATIVE_SOURCES=[Cart_Session_Login_Claim::class,Cart_Session_Checkout_Input::class,Cart_Session_Buy_Now::class,Cart_Session_Ordinary_Checkout_Receipt::class,'WooCommerce','WC_Countries','WC_Cart','WC_Customer','WC_Checkout','WC_Shipping','WC_Shipping_Zones','WC_Legacy_Shipping_Zone','WC_Shipping_Zone','WC_Shipping_Zone_Data_Store',
  'WC_Legacy_Cart','WC_Cart_Totals','WC_Item_Totals','WC_Discounts','Automattic\\WooCommerce\\Utilities\\NumberUtil','WC_Cart_Session','WC_Settings_API','WC_Shipping_Method','WC_Shipping_Flat_Rate','WC_Shipping_Free_Shipping','WC_Shipping_Local_Pickup','WC_Shipping_Rate','WC_Cart_Fees','WC_Tax','WC_Cache_Helper',
  'WC_Data','WC_Data_Store','WC_Data_Store_WP','WC_Meta_Data','WC_Product','WC_Abstract_Legacy_Product','WC_Product_Simple','WC_Product_Variation','WC_Product_Data_Store_CPT','WC_Product_Variation_Data_Store_CPT','WC_Product_Variable','WC_Product_Variable_Data_Store_CPT',
  'WC_Coupon','WC_Legacy_Coupon','WC_Coupon_Data_Store_CPT','WC_Order','Automattic\\WooCommerce\\Admin\\Overrides\\Order','WC_Abstract_Order','WC_Order_Factory','WC_Order_Data_Store_CPT','Abstract_WC_Order_Data_Store_CPT',
  'WC_Order_Item','WC_Order_Item_Product','WC_Order_Item_Fee','WC_Order_Item_Shipping','WC_Order_Item_Tax','WC_Order_Item_Coupon','WC_Order_Item_Data_Store','Abstract_WC_Order_Item_Type_Data_Store',
  'WC_Order_Item_Product_Data_Store','WC_Order_Item_Fee_Data_Store','WC_Order_Item_Shipping_Data_Store','WC_Order_Item_Tax_Data_Store','WC_Order_Item_Coupon_Data_Store',
  'WC_Object_Data_Store_Interface','WC_Order_Item_Data_Store_Interface','WC_Order_Item_Type_Data_Store_Interface','WC_Order_Item_Product_Data_Store_Interface','Automattic\\WooCommerce\\Internal\\CostOfGoodsSold\\CogsAwareTrait',
  'WP_Term','WP_Term_Query','WP_Meta_Query',
  'function:get_current_user_id','function:get_metadata','function:get_metadata_raw','function:wc_format_decimal','function:wc_get_price_decimals','function:get_woocommerce_currency','function:wp_parse_args','function:esc_html','function:esc_attr','function:admin_url','function:_x','function:translate_with_gettext_context','function:sanitize_text_field','function:wc_string_to_bool',
  'function:wp_prime_option_caches','function:plugin_dir_path','function:untrailingslashit','function:absint','function:wc_get_shipping_method_count','function:get_terms','function:wp_list_pluck','function:wc_shipping_enabled','function:get_option',
  'function:get_locale','function:determine_locale','function:__','function:translate','function:wc_asort_by_locale',
  'file:wc-flat-rate-settings','file:packlink-shipping-settings','file:wc-countries','file:wc-continents','file:wc-states'];
 private ?array $quote_payment=null; private ?array $quote_memory=null; private ?array $quote_side_memory=null; private bool $quote_read=false;
 private $woo; private $countries; private ?array $geography_public=null; private ?string $geography_locale=null; private array $geography_values=[]; private $lifecycle; private $handler; private $binding; private $cart; private $customer; private $shipping; private $checkout; private $owner;
 private string $mode; private ?string $uuid; private ?array $input=null; private string $phase='calculating'; private bool $failed=false;
 private ?array $loader_frame=null; private array $loaded=[]; private array $producers=[]; private ?array $producer=null; private bool $load_only=false;
 private array $selected=[]; private array $rate_state=[]; private ?array $packages=null; private ?array $chosen=null;
 private ?Record $record=null; private $order; private $store; private ?array $create_frame=null; private ?array $persist_frame=null;
 private int $prepared_callbacks=0; private int $persisted_callbacks=0; private bool $tail=false; private ?array $cache_snapshot=null; private ?array $cache_system_values=null;
 private ?\Closure $inner_observer=null; private ?array $observer_acquisition=null; private ?array $observer_invocation=null; private ?Cart_Session_Packlink_Producer $quote_guard=null; private array $fee_callbacks=[];
 private ?array $rates_noop=null; private ?array $fees_noop=null;
 private bool $scratch; private bool $restored=false; private ?string $cart_proof=null; private bool $preparation_read=false;
 private ?array $account_input=null; private $account_context; private $account_info; private array $account_routes=[]; private bool $account_no_shipping=false; private bool $account_adopted=false;
 public function __construct(Cart_Session_Lifecycle $lifecycle,QL_Session_Handler $handler,Cart_Session_Packlink_Binding $binding,string $mode,?string $uuid,?array $input,bool $scratch=false) {
  if(!in_array($mode,['ordinary','buy_now','account','cart_quote','hydration','configuration'],true)){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
  $this->lifecycle=$lifecycle;$this->handler=$handler;$this->binding=$binding;$this->mode=$mode;$this->uuid=$uuid;$this->scratch=$scratch;
  $this->woo=\WC();$this->countries=$this->woo->countries;$this->cart=\WC()->cart;$this->customer=\WC()->customer;$this->shipping=\WC()->shipping();$this->checkout=\WC()->checkout;$this->owner=(int)\get_current_user_id();
  if(in_array($mode,['cart_quote','hydration'],true)&&($uuid!==null||$input!==null||$scratch)){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
  if($mode==='cart_quote'){$this->quote_payment=$this->payment_state();$this->assert_quote_payment();}
  if($input!==null){$this->input=Cart_Session_Checkout_Input::copy($input);}
 }
 public function fail(\Throwable $error): never {$this->failed=true;$this->handler->fail_checkout_order($error);}
 private function refuse(): never {$this->fail(new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE));}
 private static function field($object,string $key){return(new \ReflectionProperty($object,$key))->getValue($object);}
 private function boundary(array $phases): void {
  if($this->failed||!in_array($this->phase,$phases,true)){$this->refuse();}
  if($this->mode==='configuration'){
   $this->lifecycle->assert_packlink_scope_owner($this);$this->lifecycle->assert_shipping_configuration();$this->binding->assert();
   if(\WC()!==$this->woo||\WC()->session!==$this->handler||\WC()->cart!==null||\WC()->customer!==null||\WC()->shipping()!==$this->shipping||\WC()->checkout!==$this->checkout){$this->refuse();}return;
  }
  $this->lifecycle->assert_packlink_scope_owner($this);if($this->mode==='cart_quote'){$this->handler->assert_cart_quote_invocation();$this->assert_quote_payment();}elseif($this->mode==='hydration'){$this->handler->assert_hydration_prelude();}$this->lifecycle->qualify_packlink_source(self::class);$this->handler->assert_session_ready();$this->handler->assert_owned_scope();$this->binding->assert();if($this->record&&$this->record->to_array()['shipping']!==null){$this->assert_packlink_payment();}if($this->geography_locale!==null){$this->qualify_geography();}
  if($this->mode==='buy_now'&&$this->handler->get('chosen_payment_method')!=='stripe'){$this->refuse();}
  if(\WC()!==$this->woo||\WC()->countries!==$this->countries||\WC()->session!==$this->handler||\WC()->cart!==$this->cart||\WC()->customer!==$this->customer||\WC()->shipping()!==$this->shipping||\WC()->checkout!==$this->checkout||(int)\get_current_user_id()!==$this->owner){$this->refuse();}
 }
 public function assert_resolver_use(): void {
  if($this->mode==='configuration'){$this->refuse();}
  $this->boundary(['calculating','preparing','prepared','creating','persisted','returned']);
  if($this->phase==='persisted'){$this->lifecycle->assert_packlink_bound_order($this->order->get_id(),$this->order);}
 }
 /** Exact native do_action call site and receiver; a synthetic hook cannot create these frames. */
 private function native_dispatch(string $hook,string $class,string $method,$receiver,int $line): array {
  if(\current_filter()!==$hook){$this->refuse();}$this->lifecycle->qualify_packlink_source($class);
  $file=(new \ReflectionClass($class))->getFileName();$trace=debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,32);$dispatch=null;$native=null;
  foreach($trace as $frame){if(($frame['function']??null)==='do_action'&&($frame['args'][0]??null)===$hook){$dispatch=$frame;break;}}
  foreach($trace as $frame){if(($frame['class']??null)===$class&&($frame['function']??null)===$method&&($frame['object']??null)===$receiver){$native=$frame;break;}}
  if(!$dispatch||!$native||($dispatch['file']??null)!==$file||($dispatch['line']??null)!==$line){$this->refuse();}return $native['args']??[];
 }
 private function actor(string $role,string $method): void {
  $receiver=$this->binding->receiver($role);$class=get_class($receiver);$found=false;
  foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,32) as $frame){if(($frame['class']??null)===$class&&($frame['function']??null)===$method&&($frame['object']??null)===$receiver){$found=true;break;}}
  if(!$found){$this->refuse();}
 }

 /** Literal native tables, exact physical receivers and locale/override state before lookup. */
 private function qualify_geography(): void {
  foreach(['WooCommerce','WC_Countries','function:get_locale','function:determine_locale','function:__','function:_x','function:translate','function:translate_with_gettext_context','function:wc_asort_by_locale','function:plugin_dir_path','function:untrailingslashit','file:wc-countries','file:wc-continents','file:wc-states'] as $source){$this->lifecycle->qualify_packlink_source($source);}
  if(get_class($this->woo)!=='WooCommerce'||get_class($this->countries)!=='WC_Countries'||\WC()!==$this->woo||$this->woo->countries!==$this->countries||!defined('WC_PLUGIN_FILE')){$this->refuse();}
  $root=dirname((new \ReflectionClass('WC_Countries'))->getFileName(),2);
  if($this->woo->plugin_path()!==$root||dirname(WC_PLUGIN_FILE)!==$root){$this->refuse();}
  $this->lifecycle->qualify_packlink_empty_dependencies(['locale','determine_locale','pre_determine_locale','gettext','gettext_with_context','gettext_woocommerce','gettext_with_context_woocommerce','gettext_packlink-pro-shipping','gettext_packlink_pro_shipping','woocommerce_countries','woocommerce_continents','woocommerce_states','woocommerce_sort_countries','woocommerce_countries_shipping_countries','woocommerce_countries_allowed_countries']);
  $public=[];foreach(['countries','continents','states'] as $key){if(array_key_exists($key,get_object_vars($this->countries))){$this->refuse();}}
  $locale=\determine_locale();$building=self::field($this->countries,'geo_cache_building');if(!is_array($building)){ $this->refuse(); }foreach($building as $table=>$entries){if(!in_array($table,['countries','continents','states'],true)||$entries!==[]){$this->refuse();}}
  if(!is_string($locale)||$locale===''||self::field($this->countries,'country_locale_building')!==false||(new \ReflectionProperty('WC_Countries','locale_resolution_snapshots'))->getValue()!==null){$this->refuse();}
  if($this->geography_locale===null){$this->geography_locale=$locale;$this->geography_public=$public;}
  elseif($locale!==$this->geography_locale||$public!==$this->geography_public){$this->refuse();}
  $cache=Cart_Session_Checkout_Input::copy(self::field($this->countries,'geo_cache'));
  foreach($this->geography_values as $table=>$locales){foreach($locales as $key=>$values){if(($cache[$table][$key]??null)!==$values){$this->refuse();}}}
  foreach($cache as $table=>$locales){if(!in_array($table,['countries','continents','states'],true)||!is_array($locales)){$this->refuse();}foreach($locales as $key=>$values){if(!is_string($key)||!is_array($values)){ $this->refuse(); }if(!isset($this->geography_values[$table][$key])){$this->geography_values[$table][$key]=$values;}}}
 }
 public function assert_shipping_calculation(): void {
  $this->boundary(['calculating']);$this->lifecycle->qualify_packlink_source('WC_Shipping');$file=(new \ReflectionClass('WC_Shipping'))->getFileName();$native=null;$filter=null;
  foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,40) as $frame){if(($frame['class']??null)==='WC_Shipping'&&($frame['function']??null)==='calculate_shipping'&&($frame['object']??null)===$this->shipping){$native=$frame;}if(($frame['function']??null)==='apply_filters'&&($frame['args'][0]??null)==='woocommerce_shipping_packages'){$filter=$frame;}}
  if(!$native||!$filter||($filter['file']??null)!==$file){$this->refuse();}$this->qualify_geography();
 }
 public function admit_tables(): void {$this->boundary(['calculating']);if($this->input!==null&&!in_array($this->input['payment_method']??null,['stripe',''],true)){$this->refuse();}foreach(self::NATIVE_SOURCES as $source){$this->lifecycle->qualify_packlink_source($source);}$this->qualify_geography();if($this->mode==='cart_quote'&&$this->quote_memory===null){$this->quote_memory=$this->account_memory();$this->capture_quote_side_memory();}$this->assert_no_ddp_choices();if($this->input!==null){$this->validate_choices($this->input['shipping_method']??[]);}if(!in_array($this->mode,['cart_quote','hydration'],true)){$this->assert_no_shipping_state();}}
 /** Fixed Stripe policy must precede context, cache and provider work; absence modes cannot borrow it. */
 private function assert_packlink_payment(): void {
  if($this->mode==='cart_quote'){$this->assert_quote_payment();return;}
  if($this->mode==='hydration'||$this->mode==='account'||($this->mode==='ordinary'&&($this->input['payment_method']??null)!=='stripe')||$this->handler->get('chosen_payment_method')!=='stripe'){$this->refuse();}
 }
 private function package_base(array $package): array {unset($package['rates']);return $package;}
 /** Native loader only; source-qualified class selection precedes every method constructor. */
 private function loader(): array {
  if($this->rates_noop!==null||$this->fees_noop!==null){$this->refuse();}
  $this->lifecycle->qualify_packlink_source('WC_Shipping');$file=(new \ReflectionClass('WC_Shipping'))->getFileName();$load=null;$caller=null;
  foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,40) as $frame){
   if(($frame['class']??null)==='WC_Shipping'&&($frame['function']??null)==='load_shipping_methods'&&($frame['object']??null)===$this->shipping){$load=$frame;}
   if(($frame['class']??null)==='WC_Shipping'&&($frame['function']??null)==='calculate_shipping_for_package'&&($frame['object']??null)===$this->shipping){$caller=$frame;}
  }
  if(!$load){$this->refuse();}
  if($this->mode==='configuration'){$this->lifecycle->assert_shipping_configuration();if($caller!==null||($load['args']??[])!==[]){$this->refuse();}return [];}
  $this->qualify_geography();$package=$load['args'][0]??[];if(!is_array($package)){$this->refuse();}
  if($this->load_only){if(($load['file']??null)!==__FILE__){$this->refuse();}}
  elseif($package!==[]){if(!$caller||($load['file']??null)!==$file||($load['line']??null)!==331||($caller['args'][0]??null)!==$package){$this->refuse();}}
  else{if(($load['file']??null)!==$file||($load['line']??null)!==225){$this->refuse();}$this->lifecycle->qualify_packlink_source('function:wc_get_shipping_method_count');$count=false;
   $frames=debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,48);$countFrame=null;$getMethods=null;$cartFrame=null;$countIndex=null;$cartIndex=null;
   foreach($frames as $index=>$frame){
    if(($frame['function']??null)==='wc_get_shipping_method_count'){$countFrame=$frame;$countIndex=$index;}
    if(($frame['class']??null)==='WC_Shipping'&&($frame['function']??null)==='get_shipping_methods'&&($frame['object']??null)===$this->shipping){$getMethods=$frame;}
    if(($frame['class']??null)==='WC_Cart'&&in_array($frame['function']??null,['needs_shipping','show_shipping'],true)&&($frame['object']??null)===$this->cart){$cartFrame=$frame;$cartIndex=$index;}
   }
   $cartFile=(new \ReflectionClass('WC_Cart'))->getFileName();$countFile=(new \ReflectionFunction('wc_get_shipping_method_count'))->getFileName();
   if(!$countFrame||!$getMethods||!$cartFrame||$cartIndex!==$countIndex+1||($countFrame['args']??null)!==[true]||($countFrame['file']??null)!==$cartFile||!in_array($countFrame['line']??null,[1829,1860],true)||($getMethods['file']??null)!==$countFile||($getMethods['line']??null)!==1682){$this->refuse();}
   if($this->mode==='cart_quote'){$this->handler->assert_cart_quote_invocation();}elseif($this->mode==='hydration'){$this->handler->assert_hydration_prelude();}

  }
  return $package;
 }
 public function assert_native_loader(): void {$this->boundary(['calculating','preparing']);$this->loader();}
 private static function native_memory($object,array $fields): array {$values=[];foreach($fields as $field){$values[$field]=self::field($object,$field);}return $values;}
 private function account_memory(): array {
  $products=[];foreach($this->cart->get_cart_contents() as $key=>$line){$product=$line['data']??null;$class=is_object($product)?get_class($product):'';
   if(!in_array($class,['WC_Product_Simple','WC_Product_Variation'],true)){$this->refuse();}$this->lifecycle->qualify_packlink_source($class);
   if(!Cart_Session_Login_Claim::native_store($product->get_data_store(),$class==='WC_Product_Variation'?'WC_Product_Variation_Data_Store_CPT':'WC_Product_Data_Store_CPT')){$this->refuse();}
   $products[$key]=[$product,self::native_memory($product,['data','changes','id','data_store','meta_data'])];
   $metadata=[];foreach($products[$key][1]['meta_data']??[] as $meta){if(!is_object($meta)||get_class($meta)!=='WC_Meta_Data'){$this->refuse();}$metadata[]=Cart_Session_Checkout_Input::copy($meta->get_data());}$products[$key][]=$metadata;
   if($class==='WC_Product_Variation'){$products[$key][]=Cart_Session_Checkout_Input::copy(self::field($product,'parent_data'));}
  }
  $rates=[];foreach($this->shipping->get_packages() as $key=>$package){foreach($package['rates']??[] as $id=>$rate){
   if(!is_object($rate)||get_class($rate)!=='WC_Shipping_Rate'){$this->refuse();}$rates[$key][$id]=[$rate,self::native_memory($rate,['data','meta_data'])];
  }}
  $customer=self::native_memory($this->customer,['data','changes','calculated_shipping','id','data_store','is_vat_exempt','password','meta_data','object_read']);$metadata=[];
  foreach($customer['meta_data']??[] as $key=>$meta){if(!is_object($meta)||get_class($meta)!=='WC_Meta_Data'){$this->refuse();}$metadata[$key]=$meta->get_data();}
  return [$customer,$metadata,self::native_memory($this->cart,['cart_contents','removed_cart_contents','applied_coupons','totals','cart_session_data','has_calculated_shipping']),$products,
   self::native_memory($this->handler,['_data','_dirty','_customer_id','_session_expiration','_session_expiring']),$this->shipping->get_packages(),$rates,$this->owner];
 }
 /** Snapshot callback structure without invoking discovered callbacks or autoloaders. */
 private function registry_memory(): array {
  $state=[];foreach($GLOBALS['wp_filter']??[] as $hook=>$registry){if(!$registry instanceof \WP_Hook||get_class($registry)!=='WP_Hook'){$this->refuse();}$state[$hook]=[$registry,$registry->callbacks];}return $state;
 }
 private function account_registry(array $before,array $methods): void {
  $after=$this->registry_memory();foreach($before as $hook=>[$registry,$callbacks]){
   if(!isset($after[$hook])||$after[$hook][0]!==$registry){$this->refuse();}
   foreach($callbacks as $priority=>$rows){foreach($rows as $id=>$row){if(($after[$hook][1][$priority][$id]??null)!==$row){$this->refuse();}}}
  }
  foreach($after as $hook=>[$registry,$callbacks]){foreach($callbacks as $priority=>$rows){foreach($rows as $id=>$row){
   if(($before[$hook][1][$priority][$id]??null)===$row){continue;}$callback=$row['function']??null;$known=false;
   if($priority===10&&($row['accepted_args']??null)===1&&is_array($callback)&&count($callback)===2){
    foreach($methods as $method){if($callback===[$method,'process_admin_options']&&$hook==='woocommerce_update_options_shipping_'.$method->id){$known=true;}}
    if($hook==='admin_footer'&&$callback===['WC_Shipping_Free_Shipping','enqueue_admin_js']){$known=true;}
   }if(!$known){$this->refuse();}
  }}}
 }
 private function prospective_destination(array $data): array {
  $fields=['country','state','postcode','city','address_1','address_2'];$destination=[];
  foreach($fields as $field){$value=($this->account_input['shipping']['overwrite']??null)===true?'':$this->customer->{'get_shipping_'.$field}('edit');
   if(isset($data['billing_'.$field])){$value=$data['billing_'.$field];}if(isset($data['shipping_'.$field])){$value=$data['shipping_'.$field];}
   if(!is_string($value)){$this->refuse();}$destination[$field]=$value;
  }$destination['address']=$destination['address_1'];return $destination;
 }
 private function account_route(array $package,array $methods,$zone): void {
  if(!is_object($zone)||get_class($zone)!=='WC_Shipping_Zone'){$this->refuse();}$route=['zone'=>$zone->get_id(),'methods'=>[]];
  foreach($methods as $method){$class=get_class($method);
   if($class===Method::class&&(int)$method->instance_id>0&&$method->enabled==='yes'){$this->refuse();}
   if((int)$method->instance_id>0&&$method->enabled==='yes'){$route['methods'][]=[$class,$method->id,$method->instance_id,self::field($method,'instance_settings'),self::field($method,'settings')];}
  }
  $destination=[];foreach(['country','state','postcode','city','address','address_1','address_2'] as $field){$destination[$field]=$package['destination'][$field]??null;if(!is_string($destination[$field])){$this->refuse();}}
  $key=hash('sha256',json_encode($destination,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES));
  $route=Cart_Session_Checkout_Input::copy($route);
  if($this->load_only){if(isset($this->account_routes[$key])&&$this->account_routes[$key]!==$route){$this->refuse();}$this->account_routes[$key]=$route;}
  elseif(!isset($this->account_routes[$key])||$this->account_routes[$key]!==$route){$this->refuse();}
 }
 private function read_account_absence(array $data): void {
  $this->boundary(['calculating']);if($this->mode!=='account'||$this->owner!==0||$this->uuid!==null){$this->refuse();}
  foreach(['WC_Cart','WC_Product','WC_Abstract_Legacy_Product','WC_Product_Simple','WC_Product_Variation','WC_Meta_Data','WC_Shipping_Rate','WC_Shipping','WC_Shipping_Zones','WC_Legacy_Shipping_Zone','WC_Shipping_Zone','WC_Shipping_Zone_Data_Store','function:wc_shipping_enabled','function:get_option'] as $source){$this->lifecycle->qualify_packlink_source($source);}
  $this->lifecycle->qualify_packlink_empty_dependencies(['woocommerce_cart_shipping_packages','woocommerce_shipping_package_name','woocommerce_cart_item_needs_shipping','woocommerce_product_needs_shipping','wc_shipping_enabled',
   'woocommerce_product_get_virtual','woocommerce_product_variation_get_virtual','woocommerce_shipping_zone_shipping_methods','pre_option','pre_option_woocommerce_ship_to_countries','option_woocommerce_ship_to_countries','default_option_woocommerce_ship_to_countries']);
  $before=$this->account_memory();$registry=$this->registry_memory();$noShipping=!\wc_shipping_enabled();
  if(!$noShipping){$noShipping=true;foreach($this->cart->get_cart_contents() as $line){if($line['data']->get_virtual('edit')!==true){$noShipping=false;break;}}}
  $effective=$data['shipping_method']??[];if(!is_array($effective)){$this->refuse();}foreach($effective as $id){if(!is_string($id)||str_starts_with($id,'packlink_shipping_method')){$this->refuse();}}
  if($noShipping){if($this->shipping->get_packages()!==[]){$this->refuse();}foreach($effective as $id){if($id!==''){$this->refuse();}}$this->account_no_shipping=true;
   if($this->account_memory()!==$before){$this->refuse();}return;
  }
  $packages=$this->cart->get_shipping_packages();if(!is_array($packages)||count($packages)!==1||!is_array($package=reset($packages))){$this->refuse();}
  $package['destination']=$this->prospective_destination($data);$this->qualify_geography();$old=self::field($this->shipping,'shipping_methods');$this->load_only=true;
  try{$methods=$this->shipping->load_shipping_methods($package);}
  finally{(new \ReflectionProperty('WC_Shipping','shipping_methods'))->setValue($this->shipping,$old);$this->load_only=false;}
  $this->boundary(['calculating']);if($this->account_memory()!==$before){$this->refuse();}$this->account_registry($registry,$methods);$this->account_no_shipping=false;
 }
 public function account_preflight(array $data,array $input,$context,$info): void {
  $this->boundary(['calculating']);if($this->mode!=='account'||$this->account_input!==null||$this->uuid!==null){$this->refuse();}
  $this->handler->assert_packlink_account_invocation($input,$context,$info);$this->account_input=Cart_Session_Checkout_Input::copy($input);$this->account_context=$context;$this->account_info=$info;
  $this->read_account_absence($data);
 }
 public function reassert_account_creation(array $data,$context,$info): void {
  $this->boundary(['calculating']);if($this->mode!=='account'||$this->account_input===null||$context!==$this->account_context||$info!==$this->account_info||$this->uuid!==null){$this->refuse();}
  $this->handler->assert_packlink_account_invocation($this->account_input,$context,$info);$this->read_account_absence($data);$this->input=Cart_Session_Checkout_Input::copy($data);
 }
 public function bind_account_attempt(string $uuid): void {
  $this->boundary(['calculating']);if($this->mode!=='account'||$this->account_input===null||$this->uuid!==null||!preg_match('/\A[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}\z/D',$uuid)){$this->refuse();}
  $attempt=self::field($this->handler,'checkout_attempt');if(!$attempt||$attempt->uuid!==$uuid||$attempt->adopted){$this->refuse();}$this->uuid=$uuid;
 }
 public function adopt_account_customer(\WC_Customer $customer): void {
  if($this->failed||$this->mode!=='account'||$this->phase!=='calculating'||$this->account_adopted||!$this->uuid||!$this->account_input){$this->refuse();}
  $this->lifecycle->assert_packlink_scope_owner($this);$this->binding->assert();$this->lifecycle->qualify_packlink_source('WC_Customer');
  $native=false;foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,32) as $frame){if(($frame['class']??null)===Cart_Session_Lifecycle::class&&($frame['object']??null)===$this->lifecycle&&($frame['function']??null)==='adopt_checkout_customer'){$native=true;}}
  $attempt=self::field($this->handler,'checkout_attempt');$user=(int)\get_current_user_id();
  if(!$native||!$attempt||!$attempt->adopted||$attempt->uuid!==$this->uuid||$attempt->user_id!==$user||$user<=0||$customer!==\WC()->customer||get_class($customer)!=='WC_Customer'||$customer->get_id()!==$user||\WC()->cart!==$this->cart||\WC()->session!==$this->handler){$this->refuse();}
  $this->customer=$customer;$this->owner=$user;$this->account_adopted=true;$this->boundary(['calculating']);
 }
 public function assert_account_calculation(array $data,$context,$info,bool $adopted): void {
  $this->boundary(['calculating']);$this->assert_calculation_frames_closed();
  if($this->mode!=='account'||$this->account_input===null||$context!==$this->account_context||$info!==$this->account_info||Cart_Session_Checkout_Input::copy($data)!==$this->input||$this->account_adopted!==$adopted||($adopted?!is_string($this->uuid):$this->uuid!==null)){$this->refuse();}
  if(!$adopted){$this->handler->assert_packlink_account_invocation($this->account_input,$context,$info);}
  else{$attempt=self::field($this->handler,'checkout_attempt');if(!$attempt||$attempt->uuid!==$this->uuid||$attempt->user_id!==$this->owner||$this->customer!==\WC()->customer){$this->refuse();}}
  $this->assert_no_ddp_choices();$this->assert_no_shipping_state();
 }
 public function assert_binding_read_entry(): void {
  $this->boundary(['calculating','preparing']);
  if($this->loader_frame!==null){if($this->loader()!==$this->loader_frame['package']){$this->refuse();}return;}
  if($this->observer_invocation!==null){$inv=$this->observer_invocation;if($this->producer_entry($inv['method'],$inv['package'])!==$inv['entry']){$this->refuse();}return;}
  if(\current_filter()==='woocommerce_before_get_rates_for_package'){$this->native_dispatch('woocommerce_before_get_rates_for_package','WC_Shipping','calculate_shipping_for_package',$this->shipping,345);return;}
  if($this->quote_read&&$this->mode==='cart_quote'){$this->handler->assert_cart_quote_invocation();return;}
  if($this->phase==='preparing'){
   $adapter=$this->binding->adapter();$class=get_class($adapter);$this->lifecycle->qualify_packlink_source($class);$found=false;
   foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,40) as $frame){if(($frame['class']??null)===$class&&($frame['function']??null)==='prepare'&&($frame['object']??null)===$adapter&&($frame['args'][0]??null)===$this){$found=true;}}
   if($found){return;}
  }
  $this->refuse();
 }
 public function shipping_classes($classes) {
  $this->boundary(['calculating','preparing']);$package=$this->loader();
  if($this->observer_invocation!==null||$this->observer_acquisition!==null){$this->refuse();}
  if($this->loader_frame===null){$this->loader_frame=['package'=>$package,'calls'=>0,'zone'=>null];$this->binding->begin_read($this);}
  if($this->loader_frame['package']!==$package||++$this->loader_frame['calls']>($package===[]?1:2)){$this->refuse();}
  foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,40) as $frame){if(($frame['class']??null)==='WC_Shipping_Zone'&&($frame['function']??null)==='get_shipping_methods'){
   $zone=$frame['object']??null;if(!is_object($zone)||get_class($zone)!=='WC_Shipping_Zone'||($frame['args'][0]??null)!==true){$this->refuse();}$this->lifecycle->qualify_packlink_source('WC_Shipping_Zone');
   if(!Cart_Session_Login_Claim::native_store(self::field($zone,'data_store'),'WC_Shipping_Zone_Data_Store')){$this->refuse();}$this->loader_frame['zone']=$zone;
  }}
  if($package!==[]&&$this->loader_frame['zone']===null){$this->refuse();}
  $native=['flat_rate'=>'WC_Shipping_Flat_Rate','free_shipping'=>'WC_Shipping_Free_Shipping','local_pickup'=>'WC_Shipping_Local_Pickup','packlink_shipping_method'=>Method::class];
  if(!is_array($classes)){ $this->refuse(); }
  foreach($classes as $key=>$class){if(!isset($native[$key])||$class!==$native[$key]){$this->refuse();}$this->lifecycle->qualify_packlink_source($class);
   if($class==='WC_Shipping_Flat_Rate'){$this->lifecycle->qualify_packlink_source('file:wc-flat-rate-settings');}
   if($class===Method::class){$this->lifecycle->qualify_packlink_source('file:packlink-shipping-settings');}
  }
  return $classes;
 }
 public function loaded_methods(array $package): void {
  $this->boundary(['calculating','preparing']);$args=$this->native_dispatch('woocommerce_load_shipping_methods','WC_Shipping','load_shipping_methods',$this->shipping,185);
  $omitted=$this->mode==='configuration'&&$package===[]&&$args===[];
  if((!$omitted&&($args[0]??null)!==$package)||$this->loader_frame===null||$this->loader_frame['package']!==$package||$this->loader_frame['calls']!==($package===[]?1:2)){$this->refuse();}$methods=$this->shipping->get_shipping_methods();
  $set=[];foreach($methods as $key=>$method){$class=is_object($method)?get_class($method):'';
   $pickup=$this->mode==='configuration'&&$class==='Automattic\\WooCommerce\\Blocks\\Shipping\\PickupLocation'
    &&$key==='pickup_location'&&$method->id==='pickup_location'&&$method->instance_id===0;
   if(!$pickup&&!in_array($class,['WC_Shipping_Flat_Rate','WC_Shipping_Free_Shipping','WC_Shipping_Local_Pickup',Method::class],true)){$this->refuse();}
   $this->lifecycle->qualify_packlink_source($class);$set[$key]=$method;
   if($class===Method::class){$this->binding->capture_shipping_method($method);}
  }
  if($this->mode==='account'&&$package!==[]){$this->account_route($package,$set,$this->loader_frame['zone']);}
  $this->binding->capture_loaded_repositories();$this->loaded[]=['package'=>$this->package_base($package),'methods'=>$set,'reader_only'=>$this->load_only,'zone'=>$this->loader_frame['zone']];$this->binding->end_read($this);$this->loader_frame=null;
 }
 private function loaded_method(array $package,$method): void {
  $found=0;foreach($this->loaded as $load){if($load['package']===$this->package_base($package)){foreach($load['methods'] as $candidate){if($candidate===$method){++$found;}}}}
  if($found!==1){$this->refuse();}
 }
 public function before_rates(array $package,$method): void {
  $this->boundary(['calculating']);$args=$this->native_dispatch('woocommerce_before_get_rates_for_package','WC_Shipping','calculate_shipping_for_package',$this->shipping,345);
  if($this->rates_noop!==null||$this->fees_noop!==null||$this->producer||$this->package_base($args[0]??[])!==$this->package_base($package)){$this->refuse();}$this->loaded_method($package,$method);
  $this->producer=['package'=>$this->package_base($package),'method'=>$method,'key'=>$args[1]??0];
  if(get_class($method)===Method::class){
   $this->assert_packlink_payment();if(!is_int($method->instance_id)||$method->instance_id<=0){$this->refuse();}
   $this->binding->assert_shipping_method($method);$this->binding->begin_read($this);try{$context=$method->guarded_rate_context($package);}finally{$this->binding->end_read($this);}$this->binding->assert_shipping_method($method);
   if(($context['ddp_behavior']??null)!=='none'||($context['mapping_id']??0)<=0){$this->refuse();}
   if(($this->scratch||$this->mode==='cart_quote')&&$this->cache_snapshot===null){
    $systemClass='Packlink\\BusinessLogic\\Http\\DTO\\SystemInfo';$this->lifecycle->qualify_packlink_source($systemClass);$snapshot=$method->guarded_quote_cache_snapshot();
    if($snapshot['system_info']!==null){if(!is_object($snapshot['system_info'])||get_class($snapshot['system_info'])!==$systemClass){$this->refuse();}$this->cache_system_values=[];foreach(['systemId','systemName','currencies','symbols'] as $field){$this->cache_system_values[$field]=self::field($snapshot['system_info'],$field);}$this->cache_system_values=Cart_Session_Checkout_Input::copy($this->cache_system_values);}
    $this->cache_snapshot=$snapshot;if($this->scratch){$method->guarded_quote_cache_reset();}$this->binding->assert_shipping_method($method);
   }
  }
 }
 public function after_rates(array $package,$method): void {
  $this->boundary(['calculating']);$args=$this->native_dispatch('woocommerce_after_get_rates_for_package','WC_Shipping','calculate_shipping_for_package',$this->shipping,357);
  if($this->observer_acquisition!==null||$this->observer_invocation!==null||!$this->producer||$method!==$this->producer['method']||$this->producer['package']!==$this->package_base($package)||$this->producer['key']!==($args[1]??0)){$this->refuse();}
  if(get_class($method)===Method::class){$this->binding->assert_shipping_method($method);}
  $this->producers[]=$this->producer+['rates'=>$method->rates,'rate_values'=>$this->rate_values($method->rates)];$this->producer=null;
 }
 /** Closed no-DDP scalar choice shape; absent/null and [] are genuine native no-choice states. */
 private function validate_choices($choices): void {
  $this->lifecycle->qualify_packlink_source('Packlink\\WooCommerce\\Components\\Checkout\\Ddp_Checkout');
  if($choices===null){return;}if(!is_array($choices)||!array_is_list($choices)||count($choices)>1){$this->refuse();}
  foreach($choices as $choice){if(!is_string($choice)||(($this->mode==='account'||($this->mode==='ordinary'&&($this->input['payment_method']??null)===''))&&explode(':',$choice)[0]==='packlink_shipping_method')||\Packlink\WooCommerce\Components\Checkout\Ddp_Checkout::is_ddp_rate_id($choice)){$this->refuse();}}
 }
 private function assert_no_ddp_choices(): void {$this->validate_choices($this->handler->get('chosen_shipping_methods'));}
 /** The existing pure proof, without needs_shipping's method-count/transient path. */
 private function assert_no_shipping_state(): void {
  $this->lifecycle->qualify_packlink_source('function:wc_shipping_enabled');$noShipping=!\wc_shipping_enabled();
  if(!$noShipping){$noShipping=true;foreach($this->cart->get_cart_contents() as $line){$product=$line['data']??null;$class=is_object($product)?get_class($product):'';if(!in_array($class,['WC_Product_Simple','WC_Product_Variation'],true)){$this->refuse();}$this->lifecycle->qualify_packlink_source($class);if($product->get_virtual('edit')!==true){$noShipping=false;}}}
  if(!$noShipping){return;}$choices=$this->handler->get('chosen_shipping_methods');$this->validate_choices($choices);
  if($this->shipping->get_packages()!==[]){$this->refuse();}foreach($choices??[] as $choice){if($choice!==''){$this->refuse();}}foreach($this->input['shipping_method']??[] as $choice){if($choice!==''){$this->refuse();}}
 }
 private function rate_values(array $rates): array {
  $out=[];foreach($rates as $key=>$rate){if(!is_object($rate)||get_class($rate)!=='WC_Shipping_Rate'){$this->refuse();}$out[$key]=[$rate,Cart_Session_Checkout_Input::copy(self::field($rate,'data')),Cart_Session_Checkout_Input::copy(self::field($rate,'meta_data'))];}return $out;
 }
 private function noop_memory(): array {
  foreach(['WC_Shipping_Rate','WC_Cart_Fees',Method::class,'Packlink\\BusinessLogic\\ShippingMethod\\ShippingCostCalculator','Packlink\\BusinessLogic\\Http\\DTO\\SystemInfo'] as $source){$this->lifecycle->qualify_packlink_source($source);}
  $api=self::field($this->cart,'fees_api');if(!is_object($api)||get_class($api)!=='WC_Cart_Fees'){$this->refuse();}$fees=[];
  foreach(self::field($api,'fees') as $key=>$fee){if(!is_object($fee)||get_class($fee)!=='stdClass'){$this->refuse();}$fees[$key]=[$fee,Cart_Session_Checkout_Input::copy(get_object_vars($fee))];}
  $system=(new \ReflectionProperty('Packlink\\BusinessLogic\\ShippingMethod\\ShippingCostCalculator','systemInfo'))->getValue();$systemValues=null;
  if($system!==null){if(!is_object($system)||get_class($system)!=='Packlink\\BusinessLogic\\Http\\DTO\\SystemInfo'){$this->refuse();}$systemValues=[];foreach(['systemId','systemName','currencies','symbols'] as $field){$systemValues[$field]=self::field($system,$field);}$systemValues=Cart_Session_Checkout_Input::copy($systemValues);}
  return [$this->account_memory(),$api,$fees,Cart_Session_Checkout_Input::copy((new \ReflectionProperty(Method::class,'shipping_services'))->getValue()),Cart_Session_Checkout_Input::copy((new \ReflectionProperty(Method::class,'last_shipping_params'))->getValue()),$system,$systemValues];
 }
 private function rates_frame(array $rates,array $package): int {
  $this->boundary(['calculating']);if($this->loader_frame!==null||$this->producer!==null||$this->observer_acquisition!==null||$this->observer_invocation!==null||$this->quote_guard!==null||$this->fees_noop!==null||($package['rates']??null)!==$rates){$this->refuse();}
  $this->lifecycle->qualify_packlink_source('WC_Shipping');$file=(new \ReflectionClass('WC_Shipping'))->getFileName();$filter=null;$native=null;$calculate=null;
  foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,40) as $frame){if(($frame['function']??null)==='apply_filters'&&($frame['args'][0]??null)==='woocommerce_package_rates'){$filter=$frame;}if(($frame['class']??null)==='WC_Shipping'&&($frame['object']??null)===$this->shipping){if(($frame['function']??null)==='calculate_shipping_for_package'){$native=$frame;}if(($frame['function']??null)==='calculate_shipping'){$calculate=$frame;}}}
  if(\current_filter()!=='woocommerce_package_rates'||!$filter||!$native||!$calculate||($filter['file']??null)!==$file||($filter['line']??null)!==390||count($filter['args'])!==3||$filter['args']!==['woocommerce_package_rates',$rates,$package]||$this->package_base($native['args'][0]??[])!==$this->package_base($package)){ $this->refuse(); }
  $key=$native['args'][1]??null;if(!is_int($key)||$key<0){$this->refuse();}return $key;
 }
 public function rates_noop_enter(array $rates,array $package): void {
  $key=$this->rates_frame($rates,$package);if($this->rates_noop!==null){$this->refuse();}$this->assert_no_ddp_choices();
  $this->lifecycle->qualify_packlink_empty_dependencies(['woocommerce_shipping_rate_id','woocommerce_shipping_rate_method_id','woocommerce_shipping_rate_instance_id']);$this->lifecycle->qualify_packlink_source('function:__');
  $union=[];foreach($this->producers as $producer){if($producer['key']!==$key||$producer['package']!==$this->package_base($package)){continue;}if($this->rate_values($producer['rates'])!==$producer['rate_values']){$this->refuse();}$union+=$producer['rates'];}
  foreach($union as $rate){$id=$rate->get_id();$method=$rate->get_method_id();$instance=$rate->get_instance_id();$label=$rate->get_label();
   if(!is_string($id)||!is_string($method)||!is_int($instance)||!is_string($label)||!in_array($method,['flat_rate','free_shipping','local_pickup','packlink_shipping_method'],true)||\Packlink\WooCommerce\Components\Checkout\Ddp_Checkout::is_ddp_rate_id($id)){$this->refuse();}
   if($method!=='packlink_shipping_method'&&array_key_exists('_wl_packlink_quote_v1',$rate->get_meta_data())){$this->refuse();}
   if($method==='packlink_shipping_method'){if($instance<=0||$label===\__('shipping cost','packlink-pro-shipping')){$this->refuse();}$this->assert_packlink_payment();}
  }
  $expected=$union;if(\get_option('woocommerce_shipping_hide_rates_when_free','no')==='yes'){$free=[];$local=[];foreach($union as $id=>$rate){if($rate->get_method_id()==='free_shipping'){$free[$id]=$rate;}elseif($rate->get_method_id()==='local_pickup'){$local[$id]=$rate;}}if($free!==[]){$expected=array_merge($free,$local);}}
  if($rates!==$expected){$this->refuse();}
  $final=$rates;
  if($this->lifecycle->qualify_packlink_island_rate_policy()&&\get_option('wl_island_pickup_only','no')==='yes'&&\wl_is_portuguese_island_package($package)){
   $final=[];foreach($rates as $id=>$rate){if($rate->get_method_id()==='local_pickup'){$final[$id]=$rate;}}
  }
  $this->rates_noop=[$key,$rates,$this->rate_values($rates),$package,$this->noop_memory(),$final];
 }
 public function rates_noop_leave(array $rates,array $package): void {
  if($this->rates_noop===null){$this->refuse();}$original=$this->rates_noop[1];
  $key=$this->rates_frame($original,$package);$this->assert_no_ddp_choices();if($this->rates_noop!==[$key,$original,$this->rate_values($original),$package,$this->noop_memory(),$rates]){$this->refuse();}$this->rates_noop=null;
 }
 public function has_rate_filter_invocation(): bool {return $this->rates_noop!==null;}
 private function fees_frame($cart): void {
  $this->boundary(['calculating']);if($cart!==$this->cart||!is_object($cart)||get_class($cart)!=='WC_Cart'||$this->rates_noop!==null||$this->loader_frame!==null||$this->producer!==null||$this->observer_acquisition!==null||$this->observer_invocation!==null||$this->quote_guard!==null){$this->refuse();}
  $this->native_dispatch('woocommerce_cart_calculate_fees','WC_Cart','calculate_fees',$cart,2269);$this->lifecycle->qualify_packlink_source('WC_Cart_Totals');$this->lifecycle->qualify_packlink_source('WC_Item_Totals');$totalsFile=(new \ReflectionClass('WC_Cart_Totals'))->getFileName();$cartFile=(new \ReflectionClass('WC_Cart'))->getFileName();$frames=[];
  foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,40) as $frame){if(($frame['class']??null)==='WC_Cart_Totals'&&in_array($frame['function']??null,['get_fees_from_cart','calculate_fee_totals','calculate','__construct'],true)){$frames[$frame['function']]=$frame;}if(($frame['class']??null)==='WC_Cart'&&($frame['object']??null)===$cart&&($frame['function']??null)==='calculate_fees'){$frames['cart_fees']=$frame;}if(($frame['class']??null)==='WC_Cart'&&($frame['object']??null)===$cart&&($frame['function']??null)==='calculate_totals'){$frames['cart_totals']=$frame;}}
  $totals=$frames['get_fees_from_cart']['object']??null;if(!$totals||get_class($totals)!=='WC_Cart_Totals'||self::field($totals,'cart')!==$cart||!isset($frames['cart_totals'])||($frames['cart_fees']['file']??null)!==$totalsFile||($frames['cart_fees']['line']??null)!==283){$this->refuse();}
  foreach(['get_fees_from_cart'=>865,'calculate_fee_totals'=>156,'calculate'=>145,'__construct'=>1606] as $method=>$line){$frame=$frames[$method]??[];if(($frame['object']??null)!==$totals||($frame['file']??null)!==($method==='__construct'?$cartFile:$totalsFile)||($frame['line']??null)!==$line){$this->refuse();}}
 }
 public function fees_noop_enter($cart): void {$this->fees_frame($cart);if($this->fees_noop!==null){$this->refuse();}$this->assert_no_ddp_choices();$this->assert_no_shipping_state();$this->capture_selection();$this->fees_noop=$this->noop_memory();}
 public function fees_noop_leave($cart): void {$this->fees_frame($cart);$this->assert_no_ddp_choices();if($this->fees_noop===null||$this->fees_noop!==$this->noop_memory()){$this->refuse();}$this->fees_noop=null;}
 private function capture_selection(): void {
  if($this->producer||$this->observer_acquisition!==null||$this->observer_invocation!==null||$this->rates_noop!==null||$this->fees_noop!==null){$this->refuse();}$this->assert_no_ddp_choices();$packages=$this->shipping->get_packages();$chosen=$this->handler->get('chosen_shipping_methods',[]);
  if(!is_array($packages)||count($packages)>1||!is_array($chosen)){$this->refuse();}
  $this->packages=$packages;$this->chosen=$chosen;$this->selected=[];$this->rate_state=[];
  foreach($packages as $key=>$package){$id=$chosen[$key]??null;$rate=is_string($id)?($package['rates'][$id]??null):null;
   if(!is_array($package)||!is_object($rate)||get_class($rate)!=='WC_Shipping_Rate'||$rate->get_id()!==$id){$this->refuse();}
   $packlink=$rate->get_method_id()==='packlink_shipping_method';if($this->mode==='account'&&($packlink||$this->account_no_shipping)){$this->refuse();}$entry=['kind'=>$packlink?'packlink':'non_packlink','package'=>$package,'rate'=>$rate];
   if($packlink){$this->assert_packlink_payment();$reader=null;
    foreach($this->producers as $producer){if($producer['key']===$key&&isset($producer['rates'][$id])&&$producer['rates'][$id]===$rate){if($reader!==null){$this->refuse();}$reader=$producer['method'];}}
    if($reader===null){if($this->scratch){$this->refuse();}$before=[$this->cart,$this->customer,$this->shipping->get_packages(),$this->handler->get('chosen_shipping_methods',[])];
     $oldMethods=self::field($this->shipping,'shipping_methods');$this->load_only=true;try{$methods=$this->shipping->load_shipping_methods($package);}finally{(new \ReflectionProperty('WC_Shipping','shipping_methods'))->setValue($this->shipping,$oldMethods);$this->load_only=false;}
     if($before!==[$this->cart,$this->customer,$this->shipping->get_packages(),$this->handler->get('chosen_shipping_methods',[])]){$this->refuse();}
     foreach($methods as $method){if(get_class($method)===Method::class&&(int)$method->instance_id===$rate->get_instance_id()&&$method->id==='packlink_shipping_method'&&$method->enabled==='yes'){if($reader!==null){$this->refuse();}$reader=$method;}}
    }
    if(!is_object($reader)||get_class($reader)!==Method::class||$reader->enabled!=='yes'||(int)$reader->instance_id!==$rate->get_instance_id()){$this->refuse();}
    $this->binding->assert_shipping_method($reader);$entry['shipping_method']=$reader;
   }elseif(isset($rate->get_meta_data()['_wl_packlink_quote_v1'])){$this->refuse();}
   $this->selected[$key]=$entry;$this->rate_state[$key]=[self::field($rate,'data'),self::field($rate,'meta_data')];
  }
 }
 /** The actual native get-rates occurrence, never a synthetic method call. */
 private function producer_entry(Method $method,array $package): string {
  $this->boundary(['calculating']);$this->assert_packlink_payment();if($this->rates_noop!==null||$this->fees_noop!==null){$this->refuse();}$this->binding->assert_shipping_method($method);
  if(!$this->producer||$this->producer['method']!==$method||$this->producer['package']!==$this->package_base($package)||$method->instance_id<=0||$this->load_only){$this->refuse();}
  foreach(['WC_Shipping','WC_Shipping_Method',Method::class] as $source){$this->lifecycle->qualify_packlink_source($source);}
  $shippingFile=(new \ReflectionClass('WC_Shipping'))->getFileName();$baseFile=(new \ReflectionClass('WC_Shipping_Method'))->getFileName();$entry=null;$rates=null;$shipping=null;
  foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,40) as $frame){
   if(($frame['class']??null)===Method::class&&($frame['object']??null)===$method&&in_array($frame['function']??null,['is_available','calculate_shipping'],true)){$entry=$frame;}
   if(($frame['class']??null)==='WC_Shipping_Method'&&($frame['object']??null)===$method&&($frame['function']??null)==='get_rates_for_package'){$rates=$frame;}
   if(($frame['class']??null)==='WC_Shipping'&&($frame['object']??null)===$this->shipping&&($frame['function']??null)==='calculate_shipping_for_package'){$shipping=$frame;}
  }
  if(!$entry||!$rates||!$shipping||($rates['file']??null)!==$shippingFile||($rates['line']??null)!==348||($entry['file']??null)!==$baseFile
   ||($entry['line']??null)!==($entry['function']==='is_available'?258:259)||($entry['args'][0]??null)!==$package||($rates['args'][0]??null)!==$package
   ||$this->package_base($shipping['args'][0]??[])!==$this->producer['package']||($shipping['args'][1]??null)!==$this->producer['key']){$this->refuse();}
  return $entry['function'];
 }
 public function quote_observer(Method $method,array $package): \Closure {
  $entry=$this->producer_entry($method,$package);
  if($this->observer_acquisition!==null||$this->observer_invocation!==null){$this->refuse();}
  $this->lifecycle->qualify_packlink_source(Cart_Session_Packlink_Producer::class);
  if($this->inner_observer===null){$this->inner_observer=function(string $stage,array $facts):void {$this->observe_quote($stage,$facts);};}
  $this->fee_callbacks[spl_object_id($method)]=[$method,'fee'];$this->observer_acquisition=[$method,$package,$entry];return $this->inner_observer;
 }
 private function observe_quote(string $stage,array $facts): void {
  $this->boundary(['calculating']);
  if($stage==='observer.bound'){
   Record::keys($facts,['observer']);if($this->observer_acquisition===null||$this->observer_invocation!==null||!$facts['observer'] instanceof \Closure){$this->refuse();}
   [$method,$package,$entry]=$this->observer_acquisition;if($this->producer_entry($method,$package)!==$entry){$this->refuse();}
   $adapter=$this->binding->adapter();$class=get_class($adapter);$this->lifecycle->qualify_packlink_source($class);$reflection=new \ReflectionFunction($facts['observer']);
   if($reflection->getClosureThis()!==$adapter||$reflection->getClosureScopeClass()?->getName()!==$class||$reflection->getFileName()!==(new \ReflectionClass($class))->getFileName()
    ||$reflection->getStaticVariables()!==['scope'=>$this,'observer'=>$this->inner_observer]||$reflection->getNumberOfParameters()!==2){$this->refuse();}
   $this->observer_invocation=['method'=>$method,'package'=>$package,'entry'=>$entry,'observer'=>$facts['observer']];$this->observer_acquisition=null;
   $this->binding->begin_read($this);try{$this->quote_guard=new Cart_Session_Packlink_Producer($this->lifecycle,$this->binding,$this->observer_invocation,$this->cache_snapshot);}finally{$this->binding->end_read($this);}return;
  }
  if($this->observer_acquisition!==null||$this->observer_invocation===null||$this->quote_guard===null){$this->refuse();}
  $invocation=$this->observer_invocation;if($this->producer_entry($invocation['method'],$invocation['package'])!==$invocation['entry']){$this->refuse();}
  $this->quote_guard->observe($stage,$facts);
  if($stage==='producer.exit'){$this->quote_guard=null;$this->observer_invocation=null;}
 }
 private function capture_quote_side_memory(): void {
  $api=self::field($this->cart,'fees_api');if(!is_object($api)||get_class($api)!=='WC_Cart_Fees'){$this->refuse();}$fees=self::field($api,'fees');$feeValues=[];
  foreach($fees as $key=>$fee){if(!is_object($fee)||get_class($fee)!=='stdClass'){$this->refuse();}$feeValues[$key]=Cart_Session_Checkout_Input::copy(get_object_vars($fee));}
  $legacy=[];foreach(['coupon_discount_totals','coupon_discount_tax_totals'] as $field){$legacy[$field]=property_exists($this->cart,$field)?[true,$this->cart->{'get_'.$field}()]:[false,null];}
  $metadata=[];foreach(array_merge([$this->customer],array_map(static fn($entry)=>$entry[0],$this->quote_memory[3])) as $object){foreach(self::field($object,'meta_data')??[] as $meta){if(!is_object($meta)||get_class($meta)!=='WC_Meta_Data'){$this->refuse();}$metadata[]=[$meta,self::native_memory($meta,['data','current_data'])];}}
  $this->quote_side_memory=[$api,$fees,$feeValues,$legacy,self::native_memory($this->shipping,['packages','enabled','shipping_methods','shipping_classes']),$metadata];
 }
 private function payment_state(): array {
  $data=self::field($this->handler,'_data');if(!is_array($data)){$this->refuse();}return [array_key_exists('chosen_payment_method',$data),$data['chosen_payment_method']??null,$this->handler->get('chosen_payment_method')];
 }
 private function assert_quote_payment(): void {
  $now=$this->payment_state();if($this->quote_payment!==$now||!in_array($now[2],[null,'','stripe'],true)){$this->refuse();}
 }
 private function assert_calculation_frames_closed(): void {
  if($this->loader_frame!==null||$this->producer!==null||$this->observer_acquisition!==null||$this->observer_invocation!==null||$this->quote_guard!==null||$this->rates_noop!==null||$this->fees_noop!==null||$this->load_only||$this->binding->read_active()||$this->record){$this->refuse();}
 }
 private function assert_calculation_closed(): void {
  $this->assert_calculation_frames_closed();if($this->uuid||$this->input){$this->refuse();}
 }
 public function finish_hydration(): void {
  $this->boundary(['calculating']);if($this->mode!=='hydration'){$this->refuse();}$this->assert_calculation_closed();
 }
 public function finish_quote(): void {
  $this->boundary(['calculating']);if($this->mode!=='cart_quote'){$this->refuse();}$this->assert_calculation_closed();$this->assert_no_shipping_state();$this->assert_no_ddp_choices();
  $packages=$this->shipping->get_packages();$chosen=$this->handler->get('chosen_shipping_methods',[]);
  if(!is_array($packages)||count($packages)>1||!is_array($chosen)){$this->refuse();}
  foreach($packages as $key=>$package){
   if(!is_array($package)||!is_array($package['rates']??null)){$this->refuse();}$methods=null;$before=[$this->shipping->get_packages(),$this->payment_state(),self::field($this->handler,'_data'),self::field($this->handler,'_dirty')];
   foreach($package['rates'] as $id=>$rate){
    if(!is_string($id)||!is_object($rate)||get_class($rate)!=='WC_Shipping_Rate'||$rate->get_id()!==$id){$this->refuse();}
    $this->lifecycle->qualify_packlink_source('WC_Shipping_Rate');
    if($rate->get_method_id()!=='packlink_shipping_method'){if(array_key_exists('_wl_packlink_quote_v1',$rate->get_meta_data())){$this->refuse();}continue;}
    $reader=null;foreach($this->producers as $producer){if($producer['key']===$key&&($producer['rates'][$id]??null)===$rate){if($reader!==null){$this->refuse();}$reader=$producer['method'];}}
    if($reader===null){
     if($methods===null){$old=self::field($this->shipping,'shipping_methods');$this->load_only=true;
      try{$methods=$this->shipping->load_shipping_methods($package);}finally{(new \ReflectionProperty('WC_Shipping','shipping_methods'))->setValue($this->shipping,$old);$this->load_only=false;}
     }
     foreach($methods as $method){if(get_class($method)===Method::class&&$method->enabled==='yes'&&$method->instance_id===$rate->get_instance_id()){if($reader!==null){$this->refuse();}$reader=$method;}}
    }
    if(!is_object($reader)||get_class($reader)!==Method::class||$reader->enabled!=='yes'||$reader->instance_id!==$rate->get_instance_id()||$rate->get_instance_id()<=0){$this->refuse();}
    $this->binding->assert_shipping_method($reader);$this->quote_read=true;$this->binding->begin_read($this);
    try{
     $context=$reader->guarded_rate_context($package);$quoteClass='Packlink\\WooCommerce\\Components\\Checkout\\Guarded_Shipping_Quote';$this->lifecycle->qualify_packlink_source($quoteClass);
     if(($context['ddp_behavior']??null)!=='none'||($context['mapping_id']??0)<=0){$this->refuse();}$quoteClass::from_rate($rate,$context,(string)$key);
    }finally{$this->binding->end_read($this);$this->quote_read=false;}
    $this->binding->assert_shipping_method($reader);
   }
   if(isset($chosen[$key])&&(!is_string($chosen[$key])||($chosen[$key]!==''&&!isset($package['rates'][$chosen[$key]])))){$this->refuse();}
   if($before!==[$this->shipping->get_packages(),$this->payment_state(),self::field($this->handler,'_data'),self::field($this->handler,'_dirty')]){$this->refuse();}
  }
  foreach($chosen as $key=>$id){if($id!==''&&!array_key_exists($key,$packages)){$this->refuse();}}
  $this->assert_calculation_closed();$this->assert_quote_payment();
 }
 /** Failed quote memory is restored directly; the owned transaction still discards. */
 public function restore_quote_failure(): void {
  $this->failed=true;if($this->mode!=='cart_quote'){return;}
  if($this->cache_snapshot!==null){if($this->cache_system_values!==null){foreach($this->cache_system_values as $field=>$value){(new \ReflectionProperty('Packlink\\BusinessLogic\\Http\\DTO\\SystemInfo',$field))->setValue($this->cache_snapshot['system_info'],$value);}}foreach(['shipping_services','last_shipping_params'] as $field){(new \ReflectionProperty(Method::class,$field))->setValue(null,$this->cache_snapshot[$field]);}(new \ReflectionProperty('Packlink\\BusinessLogic\\ShippingMethod\\ShippingCostCalculator','systemInfo'))->setValue(null,$this->cache_snapshot['system_info']);}
  if($this->quote_memory!==null){[$customer,$metadata,$cart,$products,$session,$packages,$rates]=$this->quote_memory;
   foreach([[$this->customer,$customer],[$this->cart,$cart],[$this->handler,$session]] as [$object,$values]){foreach($values as $field=>$value){(new \ReflectionProperty($object,$field))->setValue($object,$value);}}
   foreach($products as $entry){foreach($entry[1] as $field=>$value){(new \ReflectionProperty($entry[0],$field))->setValue($entry[0],$value);}}
   (new \ReflectionProperty($this->shipping,'packages'))->setValue($this->shipping,$packages);
   foreach($rates as $entries){foreach($entries as [$rate,$values]){foreach($values as $field=>$value){(new \ReflectionProperty($rate,$field))->setValue($rate,$value);}}}
  }
  if($this->quote_side_memory!==null){[$api,$fees,$feeValues,$legacy,$shipping,$metadata]=$this->quote_side_memory;
   foreach($metadata as [$meta,$values]){foreach($values as $field=>$value){(new \ReflectionProperty($meta,$field))->setValue($meta,$value);}}
   foreach($fees as $key=>$fee){foreach(array_keys(get_object_vars($fee)) as $field){unset($fee->$field);}foreach($feeValues[$key] as $field=>$value){$fee->$field=$value;}}(new \ReflectionProperty($api,'fees'))->setValue($api,$fees);
   foreach($legacy as $field=>[$present,$value]){if($present){(new \ReflectionProperty($this->cart,$field))->setValue($this->cart,$value);}else{unset($this->cart->$field);}}
   foreach($shipping as $field=>$value){(new \ReflectionProperty($this->shipping,$field))->setValue($this->shipping,$value);}
  }
  $this->cleanup_fee_shortcode();$this->clear_native_frames();
 }
 public function prepare(array $input,string $uuid): Record {
  $this->boundary(['calculating']);if(in_array($this->mode,['cart_quote','hydration'],true)){$this->refuse();}$this->assert_no_shipping_state();$copied=Cart_Session_Checkout_Input::copy($input);
  if($this->record||($this->input!==null&&$copied!==$this->input)||($this->uuid!==null&&$uuid!==$this->uuid)){$this->refuse();}
  if(($copied['payment_method']??null)===''&&(!is_finite((float)$this->cart->get_total('edit'))||(float)$this->cart->get_total('edit')!==0.0)){$this->refuse();}
  if(!preg_match('/\A[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}\z/D',$uuid)||!in_array($copied['payment_method']??null,['stripe',''],true)){$this->refuse();}
  $this->input=$copied;$this->uuid=$uuid;$this->phase='preparing';$this->capture_selection();$this->binding->prepare_translation();
  try{$record=$this->binding->adapter()->prepare($this);}
  finally{if($this->preparation_read){$this->preparation_read=false;$this->binding->end_read($this);}}
  $this->boundary(['prepared']);if($this->record!==$record||$this->input!==$copied){$this->refuse();}return $record;
 }
 public function assert_preparing_cart(\WC_Cart $cart): array {
  $this->boundary(['preparing']);if($cart!==$this->cart||!$this->input||!$this->uuid||$this->packages!==$this->shipping->get_packages()||$this->chosen!==$this->handler->get('chosen_shipping_methods',[])){$this->refuse();}
  // Native prepare performs two compare-only assertions and bind reasserts them.
  // The read frame encloses that invocation; assertions do not advance a callback phase.
  if(!$this->preparation_read){$this->binding->begin_read($this);$this->preparation_read=true;}
  foreach($this->selected as $key=>$entry){$rate=$entry['rate'];if([self::field($rate,'data'),self::field($rate,'meta_data')]!==$this->rate_state[$key]){$this->refuse();}if($entry['kind']==='packlink'){$this->binding->assert_shipping_method($entry['shipping_method']);}}
  $address=[];foreach(Record::ADDRESS_FIELDS as $field){$address[$field]=$this->input['shipping_'.$field]??'';}
  return ['operation_uuid'=>$this->uuid,'mode'=>$this->mode,'payment_method'=>$this->input['payment_method'],'currency'=>\get_woocommerce_currency(),'submitted_shipping'=>$address,'selected_rates'=>$this->selected];
 }
 public function bind_prepared_selection(Record $record): void {
  $facts=$this->assert_preparing_cart($this->cart);$a=$record->to_array();
  if($this->record||$a['operation_uuid']!==$this->uuid||$a['mode']!==$this->mode||$a['currency']!==$facts['currency']||$a['payment_method']!==$facts['payment_method']||$a['submitted_shipping']!==$facts['submitted_shipping']){$this->refuse();}
  $this->record=$record;$this->cart_proof=$this->lifecycle->packlink_cart_proof($this->input);$this->phase='prepared';
 }
 public function enter_create(\WC_Order $order,array $input): void {
  $this->boundary(['prepared']);$this->native_dispatch('woocommerce_checkout_create_order','WC_Checkout','create_order',$this->checkout,487);
  if($this->order||$this->create_frame||$order->get_id()!==0||get_class($order)!=='WC_Order'||$input!==$this->input||$order->get_customer_id('edit')!==$this->owner||!Cart_Session_Login_Claim::native_store($order->get_data_store(),'WC_Order_Data_Store_CPT')||$this->cart_proof!==$this->lifecycle->packlink_cart_proof($this->input)){$this->refuse();}
  $this->order=$order;$this->store=$order->get_data_store();$this->create_frame=$input;$this->phase='creating';
 }
 private function preparing_order(\WC_Order $order,array $input,int $sequence): Record {
  $this->boundary(['creating']);$this->native_dispatch('woocommerce_checkout_create_order','WC_Checkout','create_order',$this->checkout,487);
  if(!$this->record||$order!==$this->order||$order->get_id()!==0||$order->get_data_store()!==$this->store||$input!==$this->input||$input!==$this->create_frame||$this->prepared_callbacks!==$sequence||$this->cart_proof!==$this->lifecycle->packlink_cart_proof($this->input)){$this->refuse();}
  ++$this->prepared_callbacks;return $this->record;
 }
 public function assert_preparing_order(\WC_Order $order,array $data): Record {
  if($this->prepared_callbacks===0){$this->actor('address','checkout_update_shipping_address');return $this->preparing_order($order,$data,0);}
  $this->actor('ddp','prepare_on_order');return $this->preparing_order($order,$data,2);
 }
 public function assert_preparing_surcharge(\WC_Order $order): Record {$this->actor('surcharge','add_surcharge_to_order');if($this->input===null){$this->refuse();}return $this->preparing_order($order,$this->input,1);}
 public function capture_tail(\WC_Order $order,array $data): void {
  $this->boundary(['creating']);$this->native_dispatch('woocommerce_checkout_create_order','WC_Checkout','create_order',$this->checkout,487);
  if($this->tail||$this->prepared_callbacks!==3||$order!==$this->order||$data!==$this->input||$order->get_data_store()!==$this->store){$this->refuse();}
  $this->record->assert_matches_order($order);if($order->get_meta(Record::META_KEY,true,'edit')!==$this->record->to_array()){$this->refuse();}$this->tail=true;$this->create_frame=null;
 }
 public function assert_first_save($order,$store): void {
  $this->boundary(['creating']);if(!$this->tail||$order!==$this->order||$store!==$this->store||$this->create_frame!==null){$this->refuse();}$this->record->assert_matches_order($order);
 }
 public function enter_persisted(int $id,array $input): void {
  $this->boundary(['creating']);$this->native_dispatch('woocommerce_checkout_update_order_meta','WC_Checkout','create_order',$this->checkout,514);
  if(!$this->tail||!$this->order||$id<=0||$this->order->get_id()!==$id||$input!==$this->input||$this->persist_frame){$this->refuse();}
  $this->lifecycle->assert_packlink_bound_order($id,$this->order);$this->persist_frame=$input;$this->phase='persisted';
 }
 public function assert_persisted_order(int $orderId,array $storedRecord): void {
  $this->boundary(['persisted']);$this->native_dispatch('woocommerce_checkout_update_order_meta','WC_Checkout','create_order',$this->checkout,514);
  if(!$this->persist_frame||$this->persist_frame!==$this->input||!$this->record||$storedRecord!==$this->record->to_array()||$orderId!==$this->order->get_id()||$this->persisted_callbacks>1){$this->refuse();}
  $this->actor($this->persisted_callbacks===0?'address':'ddp',$this->persisted_callbacks===0?'checkout_update_drop_off':'persist_on_order');
  $this->lifecycle->assert_packlink_bound_order($orderId,$this->order);++$this->persisted_callbacks;
 }
 public function finish_persisted(): void {$this->boundary(['persisted']);if($this->persisted_callbacks!==2){$this->refuse();}$this->persist_frame=null;$this->phase='returned';}
 /** Exact temporary native fee callback only; unrelated and foreign tags survive cleanup. */
 private function cleanup_fee_shortcode(): void {
  $current=$GLOBALS['shortcode_tags']['fee']??null;if($current===null){return;}
  foreach($this->fee_callbacks as $callback){if($current===$callback){unset($GLOBALS['shortcode_tags']['fee']);return;}}
  $this->failed=true;
 }
 public function shortcode_dispatch(string $hook): void {
  if($this->failed){$this->refuse();}$this->lifecycle->qualify_packlink_shortcode_dependencies();
  $fee=$GLOBALS['shortcode_tags']['fee']??null;$packFrame=false;$flatFrame=null;$rates=null;$shipping=null;$calculate=null;$dispatcher=null;$feeFrame=null;
  foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,48) as $frame){
   if(($frame['class']??null)===Method::class&&($frame['function']??null)==='evaluate_cost'){$packFrame=true;}
   if(($frame['class']??null)==='WC_Shipping_Flat_Rate'){
    if(($frame['function']??null)==='evaluate_cost'){$flatFrame=$frame;}
    if(($frame['function']??null)==='calculate_shipping'){$calculate=$frame;}
    if(($frame['function']??null)==='fee'){$feeFrame=$frame;}
   }
   if(($frame['class']??null)==='WC_Shipping_Method'&&($frame['function']??null)==='get_rates_for_package'){$rates=$frame;}
   if(($frame['class']??null)==='WC_Shipping'&&($frame['function']??null)==='calculate_shipping_for_package'){$shipping=$frame;}
   if(($frame['function']??null)==='do_shortcode_tag'){$dispatcher=$frame;}
  }
  $packFee=is_array($fee)&&is_object($fee[0]??null)&&get_class($fee[0])===Method::class;
  if($packFrame||$packFee||$this->observer_acquisition!==null||$this->observer_invocation!==null||$this->quote_guard!==null){
   $this->boundary(['calculating']);
   if($this->observer_acquisition!==null||$this->observer_invocation===null||$this->quote_guard===null){$this->refuse();}
   $invocation=$this->observer_invocation;if($this->producer_entry($invocation['method'],$invocation['package'])!==$invocation['entry']){$this->refuse();}$this->quote_guard->assert_shortcode_dispatch($hook);return;
  }
  if(!$flatFrame&&$this->producer===null){return;} // Existing unrelated shortcode dispatch receives no shipping authority.
  $this->boundary(['calculating']);
  $method=$this->producer['method']??null;
  if(!is_object($method)||get_class($method)!=='WC_Shipping_Flat_Rate'||!$flatFrame||!$calculate||!$rates||!$shipping||!$dispatcher){$this->refuse();}
  foreach(['WC_Shipping_Flat_Rate','WC_Shipping_Method','WC_Shipping','WC_Settings_API','WC_Eval_Math','function:do_shortcode_tag','function:shortcode_atts','function:wc_get_price_decimals'] as $source){$this->lifecycle->qualify_packlink_source($source);}
  $flatFile=(new \ReflectionClass('WC_Shipping_Flat_Rate'))->getFileName();$baseFile=(new \ReflectionClass('WC_Shipping_Method'))->getFileName();$shippingFile=(new \ReflectionClass('WC_Shipping'))->getFileName();
  if(($flatFrame['object']??null)!==$method||($flatFrame['file']??null)!==$flatFile||!in_array($flatFrame['line']??null,[177,203],true)
   ||($calculate['object']??null)!==$method||($calculate['file']??null)!==$baseFile||($calculate['line']??null)!==259
   ||($rates['object']??null)!==$method||($rates['file']??null)!==$shippingFile||($rates['line']??null)!==348
   ||($shipping['object']??null)!==$this->shipping||$this->package_base($shipping['args'][0]??[])!==$this->producer['package']||($shipping['args'][1]??null)!==$this->producer['key']
   ||($calculate['args'][0]??null)!==($rates['args'][0]??null)||$this->package_base($rates['args'][0]??[])!==$this->producer['package']
   ||($dispatcher['args'][0][2]??null)!=='fee'||$fee!==[$method,'fee']
   ||($hook==='shortcode_atts_fee'&&(!$feeFrame||($feeFrame['object']??null)!==$method||($feeFrame['file']??null)!==(new \ReflectionFunction('do_shortcode_tag'))->getFileName()))){$this->refuse();}
 }
 public function clear_native_frames(): void {$this->rates_noop=null;$this->fees_noop=null;$this->create_frame=null;$this->persist_frame=null;$this->observer_acquisition=null;$this->observer_invocation=null;$this->quote_guard=null;$this->loader_frame=null;$this->producer=null;}
 /** Direct finite memory restoration, even after source/driver failure; no application callback. */
 public function restore_scratch_cache(): void {
  if(!$this->scratch||$this->restored){return;}$this->restored=true;
  if($this->cache_snapshot!==null){
   foreach(['shipping_services','last_shipping_params'] as $key){(new \ReflectionProperty(Method::class,$key))->setValue(null,$this->cache_snapshot[$key]);}
   if($this->cache_system_values!==null){foreach($this->cache_system_values as $field=>$value){(new \ReflectionProperty('Packlink\\BusinessLogic\\Http\\DTO\\SystemInfo',$field))->setValue($this->cache_snapshot['system_info'],$value);}}
   (new \ReflectionProperty('Packlink\\BusinessLogic\\ShippingMethod\\ShippingCostCalculator','systemInfo'))->setValue(null,$this->cache_snapshot['system_info']);
  }
  $this->cleanup_fee_shortcode();$this->clear_native_frames();$this->phase='closed';
 }
 public function close(): bool {
  if($this->rates_noop!==null||$this->fees_noop!==null){$this->failed=true;}
  $this->cleanup_fee_shortcode();if($this->binding&&$this->binding->read_active()){$this->binding->abort_read();$this->failed=true;}
  $this->clear_native_frames();$this->phase='closed';$this->input=null;$this->uuid=null;$this->selected=[];$this->packages=null;$this->chosen=null;$this->record=null;
  $this->geography_public=null;$this->geography_locale=null;$this->geography_values=[];$this->account_input=null;$this->account_context=null;$this->account_info=null;$this->account_routes=[];$this->loaded=[];$this->producers=[];$this->rate_state=[];$this->inner_observer=null;return !$this->failed;
 }
 public function record(): ?Record {return $this->record;}
 public function operation_uuid(): ?string {return $this->uuid;}
 public function mode(): string {return $this->mode;}
}
