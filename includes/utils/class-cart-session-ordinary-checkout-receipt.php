<?php
/** Read-only native ordinary receipt and persisted shipping proof; no creation authority. */
namespace WPGraphQL\WooCommerce\Utils;

final class Cart_Session_Ordinary_Checkout_Receipt {
 /** Finite native calculation plus the immutable shipping selection persisted at first save. */
 public static function receipt_proof(\WC_Order $order): string {
  $calculation=Cart_Session_Buy_Now::receipt_proof($order); $selection=null;
  if(!$order->meta_exists('_wl_packlink_checkout_v1')){
   foreach($order->get_items('shipping') as $item){if($item->get_method_id('edit')==='packlink_shipping_method'||$item->meta_exists('_wl_packlink_quote_v1')){throw new Cart_Session_Login_Claim_Preserved();}}
  }
  if($order->meta_exists('_wl_packlink_checkout_v1')){
   $class='Packlink\\WooCommerce\\Components\\Checkout\\Guarded_Checkout_Record';
   // The active lifecycle must have qualified this finite optional reader graph.
   $sources=defined('WOOGRAPHQL_CART_SESSION_SOURCE_COHORT') ? WOOGRAPHQL_CART_SESSION_SOURCE_COHORT : [];
   foreach(self::PACKLINK_RECEIPT_SOURCES as $source){
    $expected=$sources[$source] ?? null;
    if(!is_string($expected)||!preg_match('/\A[a-f0-9]{64}\z/D',$expected)||!class_exists($source,false)) { throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE); }
    $file=(new \ReflectionClass($source))->getFileName();
    if(!$file||!hash_equals($expected,hash_file('sha256',$file))){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
   }
   foreach($order->get_meta_data() as $meta){if(in_array($meta->key,$class::protected_meta_keys(),true)&&$order->get_id()>0&&(!is_int($meta->id)||$meta->id<=0)){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}}
   foreach($order->get_items('shipping') as $item){
    $rows=[];foreach($item->get_meta_data() as $meta){if(!($meta instanceof \WC_Meta_Data)||get_class($meta)!=='WC_Meta_Data'){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}if($meta->key==='_wl_packlink_quote_v1'){$rows[]=$meta;}}
    if($item->get_method_id('edit')==='packlink_shipping_method' ? count($rows)!==1 : count($rows)!==0){throw new Cart_Session_Login_Claim_Preserved();}
    foreach($rows as $meta){if($order->get_id()>0&&(!is_int($meta->id)||$meta->id<=0)){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}}
   }
   if($order->get_id()>0){$selection=$class::read_order($order)->to_array();}
   else {
    $rows=[];foreach($order->get_meta_data() as $meta){if($meta->key==='_wl_packlink_checkout_v1'){$rows[]=$meta;}}
    if(count($rows)!==1||!is_array($rows[0]->value)){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
    $record=$class::from_array($rows[0]->value);$record->assert_matches_order($order);$selection=$record->to_array();
   }
   if($selection['mode']!=='ordinary'||$selection['operation_uuid']!==$order->get_meta('_wl_checkout_operation_uuid',true,'edit')){throw new Cart_Session_Login_Claim_Preserved();}
  }
  return self::calculation_proof($calculation,$order->get_payment_method('edit'),$order->get_cart_hash('edit'),$order->get_customer_note('edit'),$selection);
 }
 public const PACKLINK_RECEIPT_SOURCES=[
  'Packlink\\WooCommerce\\Components\\Checkout\\Guarded_Checkout_Record',
  'Packlink\\WooCommerce\\Components\\Checkout\\Guarded_Checkout_Preparer',
  'Packlink\\WooCommerce\\Components\\Checkout\\Guarded_Shipping_Quote',
  'Packlink\\WooCommerce\\Components\\Checkout\\Guarded_Checkout_Exception',
  'Packlink\\WooCommerce\\Components\\Checkout\\Ddp_Checkout',
 ];
 public static function calculation_proof(string $calculation,string $payment,string $cartHash,string $note,?array $selection): string {
  return hash('sha256',json_encode(['calculation'=>$calculation,'payment_method'=>$payment,'cart_hash'=>$cartHash,'customer_note'=>$note,'packlink'=>$selection],JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES));
 }
 public static function metadata_matches(\WC_Order $order,array $record): bool {
  $expected=['_wl_checkout_operation_uuid'=>$record['operation_uuid'],'_wl_ordinary_checkout_fingerprint'=>$record['fingerprint'],'_wl_ordinary_checkout_proof'=>$record['proof']];$seen=[];
  foreach($order->get_meta_data() as $meta){
   if(!($meta instanceof \WC_Meta_Data)||get_class($meta)!=='WC_Meta_Data'){return false;}
   if(array_key_exists($meta->key,$expected)){
    if(isset($seen[$meta->key])||!is_int($meta->id)||$meta->id<=0||$meta->value!==$expected[$meta->key]){return false;}$seen[$meta->key]=true;
   }
  }
  return count($seen)===count($expected);
 }
}
