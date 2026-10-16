<?php
/** Native configuration preflight, then immutable request-local count cache values. */
namespace WPGraphQL\WooCommerce\Utils;

final class Cart_Session_Method_Count {
 public const READ_CALLBACK_HOOKS=['gettext_woocommerce','gettext_with_context_woocommerce','locale','determine_locale','get_terms_defaults','pre_get_terms','terms_clauses','get_terms'];
 public const EMPTY_READ_HOOKS=['woocommerce_sortable_taxonomies','woocommerce_change_term_counts','wp_doing_ajax','graphql_pre_wp_term_query_cursor_pagination_support','woocommerce_shipping_pickup_location_option','woocommerce_get_checkout_page_id','stylesheet','theme_file_path','wp_cache_themes_persistently','extra_theme_headers',
  'pre_option_pickup_location_pickup_locations','option_pickup_location_pickup_locations','default_option_pickup_location_pickup_locations',
  'pre_option_woocommerce_checkout_page_id','option_woocommerce_checkout_page_id','default_option_woocommerce_checkout_page_id',
  'pre_option_stylesheet','option_stylesheet','default_option_stylesheet'];
 public const HOOKS=['pre_transient_shipping-transient-version','pre_transient_wc_shipping_method_count',
  'transient_shipping-transient-version','transient_wc_shipping_method_count',
  'pre_set_transient_shipping-transient-version','pre_set_transient_wc_shipping_method_count'];
 public const SOURCES=[self::class,
  'Automattic\\WooCommerce\\Blocks\\Shipping\\PickupLocation','Automattic\\WooCommerce\\Blocks\\Utils\\CartCheckoutUtils',
  'WP_Theme','WP_Post','function:wp_is_block_theme','function:wp_get_theme','function:get_stylesheet','function:get_raw_theme_root','function:wc_get_page_id','function:has_block','function:has_blocks','function:get_post','function:get_file_data','WPGraphQL','function:is_graphql_request','WooCommerce','WC_Shipping','WC_Shipping_Method','WC_Settings_API','WC_Cache_Helper',
  'function:taxonomy_is_product_attribute','function:is_admin','function:wp_doing_ajax','function:wc_get_shipping_method_count','function:get_transient','function:set_transient','function:get_option','function:add_option','function:update_option','function:delete_option',
  'function:wp_prime_option_caches','function:wc_shipping_enabled','function:absint','function:esc_sql','function:__','function:translate',
  'WP_Term','WP_Term_Query','WP_Meta_Query','function:get_terms','function:wp_list_pluck','function:_x','function:translate_with_gettext_context','function:admin_url','function:esc_html'];
 private $lifecycle; private $handler; private bool $running=false; private ?array $sealed=null; private array $observed=[]; private $shipping;
 public function __construct(Cart_Session_Lifecycle $lifecycle,QL_Session_Handler $handler){$this->lifecycle=$lifecycle;$this->handler=$handler;}
 private function refuse(): never {$this->handler->fail_checkout_order();}
 public function owns_callback(string $hook,$callback,int $priority,int $arity): bool {
  return in_array($hook,self::HOOKS,true)&&$callback===[$this,'observe']&&$priority===PHP_INT_MAX&&$arity===1;
 }
 public function install(): void {foreach(self::HOOKS as $hook){\add_filter($hook,[$this,'observe'],PHP_INT_MAX,1);}}
 private function count_frame(): ?array {
  foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,48) as $frame){if(($frame['function']??null)==='wc_get_shipping_method_count'){return $frame;}}return null;
 }
 public function active(): bool {return $this->running;}
 /** Only the two count caches and their four native option names participate. */
 public static function write_hooks(): array {
  $hooks=['pre_update_option','add_option','added_option','update_option','updated_option','delete_option','deleted_option',
   'set_transient','setted_transient','wp_default_autoload_value','wp_max_autoloaded_option_size','wp_autoload_values_to_autoload',
   'deprecated_hook_run','deprecated_hook_trigger_error','wp_trigger_error_run'];
  foreach(['shipping-transient-version','wc_shipping_method_count'] as $family){
   foreach(['expiration_of_transient_','set_transient_'] as $prefix){$hooks[]=$prefix.$family;}
   foreach(['_transient_','_transient_timeout_'] as $storage){foreach(['sanitize_option_','pre_update_option_','add_option_','update_option_','delete_option_'] as $prefix){$hooks[]=$prefix.$storage.$family;}}
  }return $hooks;
 }
 public function assert_configuration(): void {
  if(!$this->running||$this->sealed!==null||$this->handler->has_owned_scope()||\WC()->session!==$this->handler
   ||(\WC()->cart??null)!==null||(\WC()->customer??null)!==null){$this->refuse();}
  $frame=$this->count_frame();if(!$frame||($frame['args']??null)!==[true]||($frame['file']??null)!==__FILE__){$this->refuse();}
 }
 public function run(): void {
  if($this->running||$this->sealed!==null){$this->refuse();}
  // Deprecated completion hooks can execute their deprecation callback first.
  // Qualify the complete finite write registry before any native cache operation.
  $this->lifecycle->assert_shipping_count_write_dependencies();$this->running=true;
  try {
   $result=\wc_get_shipping_method_count(true);
   $version=$this->observed['shipping-transient-version']??null;$counts=$this->observed['wc_shipping_method_count']??null;
   if(!is_string($version)||$version===''||!is_array($counts)||($counts['version']??null)!==$version||!is_int($result)){$this->refuse();}
   foreach(['legacy','enabled','disabled'] as $key){if(!isset($counts[$key])||!is_int($counts[$key])||$counts[$key]<0){$this->refuse();}}
   if($counts['legacy']+$counts['enabled']+$counts['disabled']!==$result){$this->refuse();}
   if(\WC()->session!==$this->handler||(\WC()->cart??null)!==null||(\WC()->customer??null)!==null||$this->handler->has_owned_scope()){$this->refuse();}
   $this->sealed=['shipping-transient-version'=>$version,'wc_shipping_method_count'=>$counts];
  } finally {$this->running=false;$this->observed=[];}
 }
 /** Warm reads and native cold writes are observed without replacing their values. */
 public function observe($value){
  $hook=\current_filter();$frame=$this->count_frame();if(!$frame){return $value;}
  $this->lifecycle->assert_shipping_count_dependencies();
  foreach(['shipping-transient-version','wc_shipping_method_count'] as $family){
   if(!str_ends_with($hook,'_'.$family)){continue;}
   if($this->running){
    $this->assert_configuration();
    if(!str_starts_with($hook,'pre_transient_')||$value!==false){$this->observed[$family]=$value;}
    return $value;
   }
   // Only native count reads under existing field/mutation/hydration authority.
   $this->handler->assert_session_ready();$this->handler->assert_owned_scope();$this->handler->assert_cart_calculation_invocation();
   if($this->sealed===null||!str_starts_with($hook,'pre_transient_')){$this->refuse();}
   return $this->sealed[$family];
  }
  $this->refuse();
 }
 /** Configuration loader accepts registered native methods, before constructors. */
 public function shipping_classes($classes){
  $this->assert_configuration();$this->lifecycle->qualify_packlink_source('WC_Shipping');
  $shipping=\WC()->shipping();if(get_class($shipping)!=='WC_Shipping'){$this->refuse();}$this->shipping=$shipping;
  $loader=false;foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,32) as $frame){if(($frame['class']??null)==='WC_Shipping'&&($frame['object']??null)===$shipping&&($frame['function']??null)==='load_shipping_methods'&&($frame['args']??[])===[]){$loader=true;}}
  if(!$loader||!is_array($classes)){$this->refuse();}
  $known=['flat_rate'=>'WC_Shipping_Flat_Rate','free_shipping'=>'WC_Shipping_Free_Shipping','local_pickup'=>'WC_Shipping_Local_Pickup',
   'packlink_shipping_method'=>'Packlink\\WooCommerce\\Components\\ShippingMethod\\Packlink_Shipping_Method'];
  foreach($classes as $id=>$class){if(($known[$id]??null)!==$class){$this->refuse();}$this->lifecycle->qualify_packlink_source($class);
   if($id==='flat_rate'){$this->lifecycle->qualify_packlink_source('file:wc-flat-rate-settings');}
   if($id==='packlink_shipping_method'){$this->lifecycle->qualify_packlink_source('file:packlink-shipping-settings');}
  }return $classes;
 }
 public function loaded_methods($package): void {
  $this->assert_configuration();if($package!==[]||!$this->shipping||\WC()->shipping()!==$this->shipping||$this->shipping->get_packages()!==[]){$this->refuse();}
 }
 /** Guard relevant dependencies before any callback, including warm cache bypasses. */
 public function dispatch(string $hook): bool {
  if($this->running){
   $this->assert_configuration();
   if(in_array($hook,['woocommerce_shipping_init','woocommerce_shipping_methods','woocommerce_load_shipping_methods'],true)){$this->lifecycle->assert_shipping_count_dependencies([]);return true;}
   if(in_array($hook,self::write_hooks(),true)){$this->lifecycle->assert_shipping_count_write_dependencies();return true;}
   if(in_array($hook,['pre_http_request','woocommerce_shipping_packages','woocommerce_before_get_rates_for_package','woocommerce_before_calculate_totals','woocommerce_cart_shipping_packages','woocommerce_cart_session_initialize','woocommerce_before_customer_object_save','woocommerce_before_order_object_save'],true)){$this->refuse();}
   if(in_array($hook,array_merge(self::HOOKS,self::READ_CALLBACK_HOOKS),true)||preg_match('/\A(?:pre_option|option|default_option|pre_set_transient|expiration_of_transient|set_transient)_(?:_transient_(?:timeout_)?(?:shipping-transient-version|wc_shipping_method_count)|shipping-transient-version|wc_shipping_method_count)\z/D',$hook)){$this->lifecycle->assert_shipping_count_dependencies([$hook]);return true;}
   if(in_array($hook,self::EMPTY_READ_HOOKS,true)||in_array($hook,['pre_option','pre_wp_load_alloptions','pre_cache_alloptions','alloptions','wc_shipping_enabled','woocommerce_shipping_method_supports','woocommerce_shipping_method_title','woocommerce_shipping_method_description','locale','determine_locale','pre_determine_locale','gettext','gettext_with_context','gettext_woocommerce','gettext_with_context_woocommerce','gettext_packlink-pro-shipping','gettext_packlink_pro_shipping'],true)
    ||preg_match('/\A(?:(?:pre_option|option|default_option)_woocommerce_(?:.*_settings|ship_to_countries)|woocommerce_(?:shipping_instance_form_fields|settings_api_form_fields)_.*|woocommerce_shipping_(?:flat_rate|free_shipping|local_pickup|packlink_shipping_method)_(?:option|instance_option))\z/D',$hook)){$this->lifecycle->assert_shipping_configuration_empty_dependency($hook);return true;}
  }elseif($this->handler->has_owned_scope()&&in_array($hook,['woocommerce_shipping_init','woocommerce_shipping_methods','woocommerce_load_shipping_methods'],true)&&$this->count_frame()){
   $this->refuse(); // A sealed owned count must never fall through into constructors.
  }
  return false;
 }
}
