<?php
/** One genuine native hydration, admitted after operation capture, never at request bootstrap. */
namespace WPGraphQL\WooCommerce\Utils;

final class Cart_Session_Hydration {
 public const SOURCES=[self::class,'WC_Cart','WC_Cart_Session','WC_Customer','WC_Meta_Data','WC_Cart_Fees','WC_Shipping',Cart_Session_Checkout_Identity::class,'function:get_user_meta','function:get_metadata','function:get_metadata_raw','function:get_current_user_id','function:get_current_blog_id','WC_Product_Factory','WC_Product','WC_Product_Simple','WC_Product_Variation','WC_Product_Variable','WC_Data_Store','WC_Product_Data_Store_CPT','WC_Product_Variation_Data_Store_CPT','function:wc_get_product','function:wc_get_cart_item_data_hash','function:wc_format_coupon_code'];
 private Cart_Session_Lifecycle $lifecycle;
 private QL_Session_Handler $handler;
 private $cart; private $session; private $customer; private $shipping; private $product_factory;
 private string $state='deferred'; private ?string $mode=null; private bool $loaded=false; private ?array $loaded_state=null;
 private ?array $data=null; private ?array $loaded_cart=null; private ?array $neutral=null;
 private $persistent=null; private int $owner=0; private int $blog=0;
 private bool $neutral_baseline=false; private ?string $completed_mode=null; private bool $account_adopted=false; private ?array $account_adoption=null; private array $cart_data=[]; private array $placeholder=[];
 public function __construct(Cart_Session_Lifecycle $lifecycle,QL_Session_Handler $handler,\WC_Cart $cart,\WC_Cart_Session $session,\WC_Customer $customer) {
  $this->lifecycle=$lifecycle;$this->handler=$handler;$this->cart=$cart;$this->session=$session;$this->customer=$customer;$this->shipping=\WC()->shipping();$this->product_factory=\WC()->product_factory;if(!is_object($this->product_factory)||get_class($this->product_factory)!=='WC_Product_Factory'){$this->refuse();}$data=self::read($handler,'_data');foreach(['cart','cart_totals','applied_coupons','coupon_discount_totals','coupon_discount_tax_totals','removed_cart_contents','chosen_shipping_methods','shipping_for_package_0'] as $key){$this->cart_data[$key]=[array_key_exists($key,$data),$data[$key]??null];}$this->placeholder=$this->cart_memory();
 }
 private static function read($object,string $field){return(new \ReflectionProperty($object,$field))->getValue($object);}
 private static function capture($object,array $fields): array {$out=[];foreach($fields as $field){$out[$field]=self::read($object,$field);}return $out;}
 private static function restore($object,array $values): void {foreach($values as $field=>$value){(new \ReflectionProperty($object,$field))->setValue($object,$value);}}
 private function refuse(): never {$this->state='failed';$this->handler->fail_checkout_order();}
 private function boundary(): void {
  $this->lifecycle->assert_hydration_owner($this);
  foreach(self::SOURCES as $source){$this->lifecycle->qualify_packlink_source($source);}
  if(\WC()->cart!==$this->cart||\WC()->session!==$this->handler||\WC()->customer!==$this->customer||\WC()->shipping()!==$this->shipping||self::read($this->cart,'session')!==$this->session||\WC()->product_factory!==$this->product_factory){$this->refuse();}
 }
 private function frame(string $hook,int $line): void {
  $this->boundary();if(\current_filter()!==$hook||$this->state!=='loading'){$this->refuse();}
  $dispatch=null;$native=null;$file=(new \ReflectionClass('WC_Cart_Session'))->getFileName();
  foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,48) as $frame){
   if(($frame['function']??null)==='do_action'&&($frame['args'][0]??null)===$hook){$dispatch=$frame;}
   if(($frame['class']??null)==='WC_Cart_Session'&&($frame['function']??null)==='get_cart_from_session'&&($frame['object']??null)===$this->session){$native=$frame;}
  }
  if(!$dispatch||!$native||($dispatch['file']??null)!==$file||($dispatch['line']??null)!==$line||($native['file']??null)!==__FILE__){$this->refuse();}
  $this->handler->assert_cart_hydration_invocation($this->mode);
 }
 public function enter(): void {
  $this->frame('woocommerce_load_cart_from_session',115);
  if($this->loaded||!\WC_Cart_Session::are_updates_enabled_for_cart($this->cart)||[self::read($this->handler,'_data'),self::read($this->handler,'_dirty')]!==$this->data){$this->refuse();}
 }
 public function loaded($cart): void {
  $this->frame('woocommerce_cart_loaded_from_session',300);
  if($cart!==$this->cart||$this->loaded||!\WC_Cart_Session::are_updates_enabled_for_cart($this->cart)){$this->refuse();}$this->loaded=true;$this->loaded_state=[$this->cart_memory(),self::read($this->handler,'_data'),self::read($this->handler,'_dirty')];
  if($this->handler->blocks_ordinary_calculation()){
   $plain=$this->cart->get_cart_contents();foreach($plain as &$line){unset($line['data']);}unset($line);
   if($plain!==$this->handler->get('cart',[])||$this->cart->get_applied_coupons()!==$this->handler->get('applied_coupons',[])||$this->cart->get_totals()!==$this->handler->get('cart_totals')||[self::read($this->handler,'_data'),self::read($this->handler,'_dirty')]!==$this->data){$this->refuse();}
  }
  if($this->mode==='buy_now'){
   $this->loaded_cart=$this->cart_memory();\WC_Cart_Session::set_updates_enabled_for_cart($this->cart,false);
  }
 }
 public function loaded_tail($cart): void {
  $this->frame('woocommerce_cart_loaded_from_session',300);
  if(!$this->loaded||$cart!==$this->cart||\WC_Cart_Session::are_updates_enabled_for_cart($this->cart)!==($this->mode!=='buy_now')||$this->loaded_state!==[$this->cart_memory(),self::read($this->handler,'_data'),self::read($this->handler,'_dirty')]){$this->refuse();}
 }
 private function cart_memory(): array {
  $out=self::capture($this->cart,['cart_contents','removed_cart_contents','applied_coupons','coupon_applied_count','cart_session_data','shipping_methods','has_calculated_shipping','totals','cart_context','default_totals']);
  foreach(['coupon_discount_totals','coupon_discount_tax_totals'] as $field){$out['legacy:'.$field]=property_exists($this->cart,$field)?[true,$this->cart->{'get_'.$field}()]:[false,null];}return $out;
 }
 private function restore_cart(array $out): void {
  foreach(['coupon_discount_totals','coupon_discount_tax_totals'] as $field){[$present,$value]=$out['legacy:'.$field];unset($out['legacy:'.$field]);if($present){$this->cart->{'set_'.$field}($value);}else{unset($this->cart->$field);}}self::restore($this->cart,$out);
 }
 public function hydrate(string $mode): void {
  $this->boundary();$this->handler->assert_cart_hydration_invocation($mode);if($this->state==='hydrated'){return;}if($this->state!=='deferred'||!in_array($mode,['cart_quote','checkout','claim','buy_now','cart_mutation'],true)){$this->refuse();}
  $this->handler->assert_cart_hydration_invocation($mode);
  if(!\WC_Cart_Session::are_updates_enabled_for_cart($this->cart)||isset($_GET['order_again'])||\get_user_meta(\get_current_user_id(),'_woocommerce_load_saved_cart_after_login',false)!==[]){$this->refuse();}
  if($this->handler->blocks_ordinary_calculation()&&($this->handler->get('cart_totals')===null||$this->handler->get('cart')===null)){$this->refuse();}
  $this->data=[self::read($this->handler,'_data'),self::read($this->handler,'_dirty')];$this->mode=$mode;
  if($mode==='buy_now'){
   $fees=self::read($this->cart,'fees_api');if(!is_object($fees)||get_class($fees)!=='WC_Cart_Fees'){$this->refuse();}
   $this->owner=(int)\get_current_user_id();$this->blog=(int)\get_current_blog_id();$this->persistent=\get_user_meta($this->owner,'_woocommerce_persistent_cart_'.$this->blog,true);
   $feeFields=[];foreach(self::read($fees,'fees') as $key=>$fee){if(!is_object($fee)||get_class($fee)!=='stdClass'){$this->refuse();}$feeFields[$key]=Cart_Session_Checkout_Input::copy(get_object_vars($fee));}
   $metaFields=[];foreach(self::read($this->customer,'meta_data')??[] as $meta){if(!is_object($meta)||get_class($meta)!=='WC_Meta_Data'){$this->refuse();}$metaFields[]=[$meta,self::capture($meta,['data','current_data'])];}
   $this->neutral=[$this->cart_memory(),self::capture($this->customer,['data','changes','calculated_shipping','id','data_store','is_vat_exempt','password','meta_data','object_read']),self::capture($this->shipping,['packages','enabled','shipping_methods','shipping_classes']),$fees,self::read($fees,'fees'),\WC_Cart_Session::are_updates_enabled_for_cart($this->cart),$feeFields,$metaFields];
  }
  $this->state='loading';$success=false;
  try{
   $this->session->get_cart_from_session();
   $this->boundary();if(!$this->loaded||\WC_Cart_Session::are_updates_enabled_for_cart($this->cart)!==($mode!=='buy_now')||($this->handler->blocks_ordinary_calculation()&&[self::read($this->handler,'_data'),self::read($this->handler,'_dirty')]!==$this->data)){$this->refuse();}
   if($mode==='buy_now'&&\get_user_meta($this->owner,'_woocommerce_persistent_cart_'.$this->blog,true)!==$this->persistent){$this->refuse();}
   $success=true;
  }finally{
   if($this->neutral!==null){
    [$original,$customer,$shipping,$fees,$feeValues,$flag,$feeFields,$metaFields]=$this->neutral;
    $this->restore_cart($success?($this->loaded_cart??$original):$original);foreach($metaFields as [$meta,$values]){self::restore($meta,$values);}foreach($feeValues as $key=>$fee){foreach(array_keys(get_object_vars($fee)) as $field){unset($fee->$field);}foreach($feeFields[$key] as $field=>$value){$fee->$field=$value;}}self::restore($this->customer,$customer);self::restore($this->shipping,$shipping);(new \ReflectionProperty($fees,'fees'))->setValue($fees,$feeValues);
    self::restore($this->handler,['_data'=>$this->data[0],'_dirty'=>$this->data[1]]);\WC_Cart_Session::set_updates_enabled_for_cart($this->cart,$flag);
    $this->neutral_baseline=$success;
   }
   $this->neutral=null;$this->mode=null;$this->state=$success?'hydrated':'failed';if($success){$this->completed_mode=$mode;}
  }
 }
 /** Carry only the native customer replacement from the existing verified adoption. */
 public function adopt_account_customer(\WC_Customer $guest,\WC_Customer $customer,$context): void {
  $trace=debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,4);$caller=$trace[1]??[];$method=new \ReflectionMethod(Cart_Session_Lifecycle::class,'adopt_checkout_customer');
  if(($caller['class']??null)!==Cart_Session_Lifecycle::class||($caller['function']??null)!=='adopt_checkout_customer'||($caller['object']??null)!==$this->lifecycle||($caller['args']??null)!==[$context]||($trace[0]['file']??null)!==$method->getFileName()||($trace[0]['line']??0)<$method->getStartLine()||($trace[0]['line']??0)>$method->getEndLine()
   ||$this->state!=='hydrated'||$this->completed_mode!=='checkout'||$this->mode!==null||$this->neutral!==null||$this->neutral_baseline||$this->account_adopted||$this->customer!==$guest||get_class($guest)!=='WC_Customer'||get_class($customer)!=='WC_Customer'||$guest===$customer||$guest->get_id()!==0){$this->refuse();}
  $this->lifecycle->assert_hydration_owner($this);foreach(self::SOURCES as $source){$this->lifecycle->qualify_packlink_source($source);}
  if(\WC()->cart!==$this->cart||\WC()->session!==$this->handler||\WC()->customer!==$customer||\WC()->shipping()!==$this->shipping||\WC()->product_factory!==$this->product_factory||self::read($this->cart,'session')!==$this->session){$this->refuse();}
  $this->handler->assert_hydration_account_transition($guest,$customer,$context);
  foreach(['billing','shipping'] as $type){$old=$guest->{'get_'.$type}('edit');$new=$customer->{'get_'.$type}('edit');foreach(['first_name','last_name','company','address_1','address_2','city','state','postcode','country','email','phone'] as $field){if(array_key_exists($field,$old)&&($new[$field]??null)!==$old[$field]){$this->refuse();}}}
  $this->customer=$customer;$this->account_adopted=true;$this->account_adoption=[$guest,$customer,$context];$this->boundary();
 }
 public function assert_account_calculation(bool $adopted): void {
  $this->boundary();if($this->state!=='hydrated'||$this->completed_mode!=='checkout'||$this->mode!==null||$this->neutral!==null||$this->neutral_baseline||$this->account_adopted!==$adopted){$this->refuse();}
  if($adopted){if(!$this->account_adoption||$this->account_adoption[1]!==$this->customer){$this->refuse();}$this->handler->assert_hydration_account_transition(...$this->account_adoption);}
 }
 public function skip_writers(): bool {
  $this->boundary();if($this->state==='loading'||$this->state==='failed'){$this->refuse();}
  if($this->state==='deferred'){
   if($this->cart_memory()!==$this->placeholder){$this->refuse();}
  }
  $skip=$this->neutral_baseline||$this->state==='deferred';if($skip||$this->state==='deferred'){$data=self::read($this->handler,'_data');foreach($this->cart_data as $key=>$expected){if([array_key_exists($key,$data),$data[$key]??null]!==$expected){$this->refuse();}}}return $skip;
 }
 public function assert_calculation_ready(): void {if(!in_array($this->state,['hydrated','loading'],true)){$this->refuse();}}
 public function neutral_loading(): bool {return $this->state==='loading'&&$this->mode==='buy_now';}
 public function is_loading(): bool {return $this->state==='loading';}
}
