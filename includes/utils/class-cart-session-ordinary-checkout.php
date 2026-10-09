<?php
/** Ordinary checkout identity and durable first-save fence; no account transfer. */
namespace WPGraphQL\WooCommerce\Utils;

final class Cart_Session_Ordinary_Checkout {
 private $handler; private $storage; private $lifecycle;
 private $cart; private $customer; private $checkout; private $owner;
 private bool $recovery=false; private $input_sha256; private $cart_identity_sha256; private $checkout_data; private $record; private $proof; private $fingerprint; private $order; private $store;
 private $phase='preparing'; private $saving=false; private $saved=false;
 private $save_count=0; private $phase_save_count=0; private $success=false; private $outcome; private $failed=false;
 private ?string $operation_uuid=null; private ?Cart_Session_Packlink_Scope $packlink_scope=null;
 public function __construct(QL_Session_Handler $handler,Cart_Session_Storage $storage,Cart_Session_Lifecycle $lifecycle) {
  $this->handler=$handler;$this->storage=$storage;$this->lifecycle=$lifecycle;
  $this->cart=\WC()->cart;$this->customer=\WC()->customer;$this->checkout=\WC()->checkout;$this->owner=(int)\get_current_user_id();
 }
 private function fail(?\Throwable $error=null): never {$this->failed=true;$this->handler->fail_checkout_order($error);}
 private function boundary(): void {
  $this->handler->assert_session_ready();$this->handler->assert_owned_scope();
  if($this->failed||$this->handler->get_ordinary_checkout()!==$this||\WC()->session!==$this->handler
   ||\WC()->cart!==$this->cart||\WC()->customer!==$this->customer||\WC()->checkout!==$this->checkout
   ||$this->owner!==(int)\get_current_user_id()){$this->fail();}
  $this->lifecycle->qualify_ordinary_checkout();
 }
 private static function digest(array $value): string {return hash('sha256',json_encode($value,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES));}
 public function admit(array $data): void {
  $this->boundary();if($this->phase!=='preparing'||$this->checkout_data!==null){$this->fail();}
  try {$this->checkout_data=Cart_Session_Checkout_Input::copy($data);$this->input_sha256=Cart_Session_Checkout_Identity::input($this->checkout_data);}catch(\Throwable $error){$this->fail($error);}
 }
 public function blocks_calculation(): bool {return $this->record!==null;}
 /** Fresh only, after the historical recovery branch and before native effects. */
 public function begin_fresh(): void {
  $this->boundary();if($this->phase!=='preparing'||$this->record||$this->proof||$this->operation_uuid||$this->checkout_data===null||!in_array($this->checkout_data['payment_method']??null,['stripe',''],true)){$this->fail();}
  $b=random_bytes(16);$b[6]=chr((ord($b[6])&15)|64);$b[8]=chr((ord($b[8])&63)|128);$hex=bin2hex($b);
  $this->operation_uuid=substr($hex,0,8).'-'.substr($hex,8,4).'-'.substr($hex,12,4).'-'.substr($hex,16,4).'-'.substr($hex,20);
  $this->handler->end_hydration_prelude();
  $this->packlink_scope=$this->lifecycle->begin_packlink_scope('ordinary',$this->operation_uuid,$this->checkout_data);
 }
 public function verified_recovery(): bool {return $this->recovery&&!$this->handler->has_ordinary_checkout_cart_retirement();}
 public function read_only_recovery(): bool {return $this->verified_recovery()&&$this->handler->ordinary_recovery_can_omit_writers();}
 /** Independent native cart projection before reservation or WC_Checkout creation. */
 public function prepare(array $data): void {
  $this->boundary();if($this->phase!=='preparing'||$this->proof!==null||$data!==$this->checkout_data||!$this->input_sha256){$this->fail();}
  if(!$this->operation_uuid){$this->fail();}
  if(!is_finite((float)$this->cart->get_total('edit'))||(float)$this->cart->get_total('edit')<0||((float)$this->cart->get_total('edit')>0 && ($data['payment_method']??null)!=='stripe')){$this->fail();}
  $selection=$this->packlink_scope?->prepare($data,$this->operation_uuid)->to_array();
  $keys=['first_name','last_name','company','address_1','address_2','city','state','postcode','country','email','phone'];
  $addresses=[];foreach(['billing','shipping'] as $type){foreach($keys as $field){$addresses[$type][$field]=(string)($data[$type.'_'.$field]??'');}}
  $shape=Cart_Session_Buy_Now::cart_shape($this->cart,$addresses['billing'],$addresses['shipping'],'');$shape['rates']=[];
  $methods=$this->handler->get('chosen_shipping_methods',[]);
  foreach(\WC()->shipping()->get_packages() as $key=>$package){
   if(!isset($methods[$key],$package['rates'][$methods[$key]])){$this->fail();}$rate=$package['rates'][$methods[$key]];
   if(!is_object($rate)||get_class($rate)!=='WC_Shipping_Rate'||($selection===null&&($rate->get_method_id()==='packlink_shipping_method'||isset($rate->get_meta_data()['_wl_packlink_quote_v1'])))){$this->fail();}
   $tax=[];foreach($rate->get_taxes() as $id=>$value){$tax[(string)$id]=(string)\wc_format_decimal($value,\wc_get_price_decimals());}ksort($tax);
   $shape['rates'][]=[$rate->get_label(),$rate->get_method_id(),(int)$rate->get_instance_id(),(string)\wc_format_decimal($rate->get_cost(),\wc_get_price_decimals()),$tax];
  }
  $this->proof=Cart_Session_Ordinary_Checkout_Receipt::calculation_proof(self::digest($shape),(string)$data['payment_method'],$this->cart->get_cart_hash(),(string)($data['order_comments']??''),$selection);
  $this->boundary();
 }
 /** Pending bound deferred recovery is observation, never creation/payment replay. */
 public function recover(): ?\WC_Order {
  $this->boundary();if($this->phase!=='preparing'||$this->checkout_data===null||$this->proof!==null){$this->fail();}
  $state=$this->handler->ordinary_recovery_state();if($state===false){return null;}$r=$state['record'];
  if($r['schema']!==2||$r['order_id']<=0||$state['session']['snapshot']['expiry']<=time()||$r['input_sha256']!==$this->input_sha256){$this->fail();}
  try {$identity=Cart_Session_Checkout_Identity::session($state['session']['data']);$memory=Cart_Session_Checkout_Identity::cart($this->cart->get_cart(),$this->cart->get_applied_coupons());$session=Cart_Session_Checkout_Identity::cart($this->handler->get('cart',[]),$this->handler->get('applied_coupons',[]));}catch(\Throwable $error){$this->fail($error);}
  if($memory!==$identity||$session!==$identity||$r['cart_identity_sha256']!==$identity||$r['fingerprint']!==Cart_Session_Checkout_Identity::fingerprint($r['proof'],$this->input_sha256,$identity)){$this->fail();}
  $this->record=$r;$this->proof=$r['proof'];$this->fingerprint=$r['fingerprint'];$this->cart_identity_sha256=$identity;
  $fresh=$this->fresh_readback();$this->assert_deferred($fresh);
  $data=$state['session']['data'];$awaiting=$data['order_awaiting_payment']??null;if(is_string($awaiting)&&ctype_digit($awaiting)&&$awaiting===(string)(int)$awaiting){$awaiting=(int)$awaiting;}
  $receipts=$this->receipts($data['wl_checkout_summary_orders']??null);
  if($awaiting!==$r['order_id']||($receipts[$r['order_id']]??null)!==hash('sha256',$fresh->get_order_key('edit'))){$this->fail();}
  if($this->handler->ordinary_recovery_state()!==$state||$this->storage->read_ordinary_checkout_attempt()!==$r){$this->fail();}
  $this->order=$fresh;$this->store=$fresh->get_data_store();$this->phase='returned';$this->saved=true;$this->recovery=true;$this->handler->retain_read_only_ordinary_recovery($this);return $fresh;
 }
 public function reserve(array $sessionData): void {
  $this->boundary();if($this->phase!=='preparing'||!$this->proof||$this->record||!$this->input_sha256||$this->cart->is_empty()){$this->fail();}
  try {$identity=Cart_Session_Checkout_Identity::session($sessionData);$memory=Cart_Session_Checkout_Identity::cart($this->cart->get_cart(),$this->cart->get_applied_coupons());}catch(\Throwable $error){$this->fail($error);}
  if($identity!==$memory){$this->fail();}$this->cart_identity_sha256=$identity;
  $this->fingerprint=Cart_Session_Checkout_Identity::fingerprint($this->proof,$this->input_sha256,$identity);
  if(!$this->operation_uuid){$this->fail();}
  $this->record=$this->storage->reserve_ordinary_checkout($this->operation_uuid,$this->fingerprint,$this->proof,$sessionData,$this->input_sha256,$this->cart_identity_sha256);$this->phase='creating';
 }
 private function assert_order(\WC_Order $order,bool $persisted): void {
  if(!Cart_Session_Login_Claim::native_order($order)||$order->get_customer_id('edit')!==$this->owner||!Cart_Session_Login_Claim::native_store($order->get_data_store(),'WC_Order_Data_Store_CPT')){$this->fail();}
  $expected=['_wl_checkout_operation_uuid'=>$this->record['operation_uuid'],'_wl_ordinary_checkout_fingerprint'=>$this->record['fingerprint'],'_wl_ordinary_checkout_proof'=>$this->record['proof']];
  foreach($expected as $key=>$value){$rows=[];foreach($order->get_meta_data() as $meta){if(!($meta instanceof \WC_Meta_Data)||get_class($meta)!=='WC_Meta_Data'){$this->fail();}if($meta->key===$key){$rows[]=$meta;}}
   if(count($rows)!==1||$rows[0]->value!==$value||($persisted&&(!is_int($rows[0]->id)||$rows[0]->id<=0))){$this->fail();}}
  if(!hash_equals($this->record['proof'],Cart_Session_Ordinary_Checkout_Receipt::receipt_proof($order))){$this->fail();}
 }
 public function assert_creating_checkout($checkout): void {$this->boundary();if($this->phase!=='creating'||$this->order||$checkout!==$this->checkout){$this->fail();}}

 public function frozen_checkout_input(): array {if($this->checkout_data===null){$this->fail();}return $this->checkout_data;}
 public function capture(\WC_Order $order,array $data): void {
  $this->boundary();if($this->phase!=='creating'||!$this->record||$this->order||$data!==$this->checkout_data||$order->get_id()!==0||get_class($order)!=='WC_Order'){$this->fail();}
  foreach(['_wl_checkout_operation_uuid'=>$this->record['operation_uuid'],'_wl_ordinary_checkout_fingerprint'=>$this->record['fingerprint'],'_wl_ordinary_checkout_proof'=>$this->record['proof']] as $key=>$value){if($order->meta_exists($key)){$this->fail();}$order->add_meta_data($key,$value,true);}
  $this->order=$order;$this->store=$order->get_data_store();$this->assert_order($order,false);
  // Native CPT creation otherwise leaves this source's edit status blank.
  $this->lifecycle->qualify_checkout_pending_status();
  if(!in_array($order->get_status('edit'),['','pending'],true)||$order->is_paid()||$order->get_date_paid('edit')||$order->get_transaction_id('edit')!==''||'pending'!==\apply_filters('woocommerce_default_order_status','pending')){$this->fail();}
  if($order->get_status('edit')===''){$order->set_status('pending');}$this->lifecycle->assert_checkout_pending_status_cohort();
 }
 public function saving($order,$store): void {
  $this->boundary();if(!$this->order||$order!==$this->order||$store!==$this->store||$order->get_data_store()!==$store||$this->saving
   ||!in_array($this->phase,['creating','meta','free'],true)||($this->phase==='creating'?($this->save_count!==0||$order->get_id()!==0):($order->get_id()!==$this->record['order_id']||$this->save_count!==$this->phase_save_count))){$this->fail();}
  $this->assert_order($order,$this->phase!=='creating');$this->saving=true;$this->saved=false;
 }
 public function bind(int $id,\WC_Order $order): void {
  $this->boundary();if($this->phase!=='creating'||!$this->saving||$order!==$this->order||$id<=0||$order->get_id()!==$id){$this->fail();}$this->record=$this->storage->advance_ordinary_checkout($this->record,$id,false);
 }
 public function saved($order,$store): void {
  $this->boundary();if(!$this->saving||$order!==$this->order||$store!==$this->store||$order->get_data_store()!==$store||$this->record['order_id']!==$order->get_id()){$this->fail();}
  $this->assert_order($order,true);$this->saving=false;$this->saved=true;++$this->save_count;
 }
 public function created(int $id): \WC_Order {
  $this->boundary();if(!$this->saved||$this->saving||!$this->order||$id!==$this->record['order_id']||$id!==$this->order->get_id()){$this->fail();}
  $this->fresh_readback();if($this->phase==='creating'){$this->phase='returned';}return $this->order;
 }
 /** Post-save callback authority observes the owning fence without ending creation. */
 public function assert_bound_order(int $id,\WC_Order $order): void {
  $this->boundary();if($this->phase!=='creating'||!$this->saved||$this->saving||$order!==$this->order||$id<=0||$id!==$this->record['order_id']
   ||$order->get_id()!==$id||$order->get_data_store()!==$this->store||$this->storage->read_ordinary_checkout_attempt()!==$this->record){$this->fail();}
  $this->assert_order($order,true);
 }
 public function fresh_readback(): \WC_Order {
  $this->boundary();if(!$this->record||$this->record['order_id']<=0){$this->fail();}$fresh=\wc_get_order($this->record['order_id']);if(!($fresh instanceof \WC_Order)||$fresh===$this->order){$this->fail();}$fresh->read_meta_data(true);$this->assert_order($fresh,true);
  if($fresh->get_id()!==$this->record['order_id']||!$fresh->get_order_key('edit')||($this->order&&$fresh->get_order_key('edit')!==$this->order->get_order_key('edit'))){$this->fail();}return $fresh;
 }
 public function begin_phase(string $phase,\WC_Order $order): void {
  $this->created($order->get_id());if($this->phase!=='returned'||$order!==$this->order||!in_array($phase,['meta','free','deferred'],true)){$this->fail();}$this->phase_save_count=$this->save_count;$this->phase=$phase;
 }
 public function finish_meta(\WC_Order $order): void {
  $this->boundary();if($this->phase!=='meta'||!$this->saved||$this->saving||$order!==$this->order||$this->save_count!==$this->phase_save_count+1){$this->fail();}$this->fresh_readback();$this->phase='returned';
 }
 private function assert_deferred(\WC_Order $order): void {
  if($order->get_payment_method('edit')!=='stripe'||$order->get_status('edit')!=='pending'||$order->is_paid()||$order->get_date_paid('edit')||$order->get_transaction_id('edit')!==''||$order->get_meta('_stripe_source_id',true,'edit')||$order->get_meta('_stripe_intent_id',true,'edit')||$order->get_meta('_woonuxt_deferred_payment',true,'edit')!=='yes'){$this->fail();}
  $rows=[];foreach($order->get_meta_data() as $meta){if($meta->key==='_woonuxt_deferred_payment'){$rows[]=$meta;}}if(count($rows)!==1||!is_int($rows[0]->id)||$rows[0]->id<=0){$this->fail();}
 }
 public function finish_payment(\WC_Order $order,array $result): void {
  $this->boundary();if($this->saving||$order!==$this->order){$this->fail();}$fresh=$this->fresh_readback();
  if($this->phase==='deferred'){$this->lifecycle->assert_checkout_deferred_cohort();$order->read_meta_data(true);$this->assert_order($order,true);$this->assert_deferred($order);$this->assert_deferred($fresh);if($result!==['result'=>'pending','redirect'=>'']||$this->save_count!==$this->phase_save_count){$this->fail();}}
  elseif($this->phase==='free'){if(($result['result']??null)!=='success'||!$this->saved||$this->save_count!==$this->phase_save_count+1||(float)$fresh->get_total('edit')!==0.0||$fresh->needs_payment()||!$fresh->is_paid()||!$fresh->get_date_paid('edit')||$fresh->get_status('edit')!==$order->get_status('edit')){$this->fail();}}
  else{$this->fail();}$this->phase='returned';
 }
 /** WC_Session stores each array value serialized inside its raw DATA map. */
 private function receipts($raw): array {
  $encoded=null;
  if(is_string($raw)){$encoded=$raw;
   if(strlen($raw)>4096){$this->fail();}$decoded=@unserialize($raw,['allowed_classes'=>false]);
   if(!is_array($decoded)){$this->fail();}$raw=$decoded;
  }
  if(!is_array($raw)||count($raw)>10){$this->fail();}
  foreach($raw as $id=>$hash){
   if(!is_int($id)||$id<=0||!is_string($hash)||!preg_match('/\A[a-f0-9]{64}\z/D',$hash)||\ReflectionReference::fromArrayElement($raw,$id)!==null){$this->fail();}
  }
  if($encoded!==null&&serialize($raw)!==$encoded){$this->fail();}
  return $raw;
 }
 public function succeeded(\WC_Order $order,array $result): void {
  $this->created($order->get_id());if($this->phase!=='returned'||$this->success||$order!==$this->order){$this->fail();}$fresh=$this->fresh_readback();
  if(($result['result']??null)==='pending'){$this->assert_deferred($fresh);}elseif(($result['result']??null)!=='success'||!$fresh->is_paid()||$fresh->needs_payment()){$this->fail();}
  $receipts=$this->receipts($this->handler->get('wl_checkout_summary_orders',[]));if(($receipts[$order->get_id()]??null)!==hash('sha256',$fresh->get_order_key('edit'))){$this->fail();}$this->success=true;$this->outcome=$result['result'];
 }
 public function complete(array $data,int $expiry): void {
  $this->boundary();if(!$this->success||$this->phase!=='returned'){$this->fail();}$fresh=$this->fresh_readback();
  if($this->outcome==='pending'){$this->assert_deferred($fresh);}elseif(!$fresh->is_paid()||$fresh->needs_payment()){$this->fail();}
  $receipts=$this->receipts($data['wl_checkout_summary_orders']??null);if(($receipts[$this->record['order_id']]??null)!==hash('sha256',$fresh->get_order_key('edit'))){$this->fail();}
  if($this->verified_recovery()){if(($this->handler->ordinary_recovery_state()['record']??null)!==$this->record){$this->fail();}return;}
  if(!$this->cart->is_empty()){return;} // Non-retired deferral remains pending; never authorizes another order.
  $this->record=$this->storage->advance_ordinary_checkout($this->record,$this->record['order_id'],true,$data,$expiry);$this->phase='complete';
 }
 public function completed(): bool {return $this->phase==='complete';}
}
