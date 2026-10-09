<?php
/** Pure versioned retry identities: no product getters, pricing or application serialization. */
namespace WPGraphQL\WooCommerce\Utils;

final class Cart_Session_Checkout_Identity {
 private static function refuse(): never {throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
 /** Float bits and typed ordered keys are preserved, including signed zero and 1 versus 1.0. */
 private static function encode($value): array {
  if(is_array($value)){$entries=[];foreach($value as $key=>$child){$entries[]=[self::encode($key),self::encode($child)];}return ['a',$entries];}
  if(is_string($value)){return ['s',bin2hex($value)];}if(is_int($value)){return ['i',(string)$value];}
  if(is_float($value)){return ['f',bin2hex(pack('E',$value))];}if(is_bool($value)){return ['b',$value];}if($value===null){return ['n'];}self::refuse();
 }
 private static function digest(string $domain,array $data): string {
  $finite=Cart_Session_Checkout_Input::copy($data);
  return hash('sha256',$domain."\0".json_encode(self::encode($finite),JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES));
 }
 public static function fingerprint(string $proof,string $input,string $cart): string {
  return hash('sha256',"wl:ordinary-checkout-fingerprint:v2\0".json_encode(['proof'=>$proof,'input_sha256'=>$input,'cart_identity_sha256'=>$cart],JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES));
 }
 public static function input(array $input): string {return self::digest('wl:ordinary-checkout-input:v2',$input);}
 public static function cart(array $cart,array $coupons): string {
  if(count($cart)>2048||count($coupons)>100){self::refuse();}$selection=[];
  foreach($cart as $key=>$line){
   if(!is_string($key)||$key===''||strlen($key)>128||\ReflectionReference::fromArrayElement($cart,$key)!==null||!is_array($line)){self::refuse();}
   $plain=[];foreach($line as $field=>$value){
    if(!is_string($field)||\ReflectionReference::fromArrayElement($line,$field)!==null){self::refuse();}
    if($field==='data'){
     if(!is_object($value)||!in_array(get_class($value),['WC_Product_Simple','WC_Product_Variation','WC_Product_Variable'],true)){self::refuse();}continue;
    }
    if(in_array($field,['data_hash','line_subtotal','line_subtotal_tax','line_total','line_tax','line_tax_data'],true)){Cart_Session_Checkout_Input::copy([$field=>$value]);continue;}
    $plain[$field]=$value;
   }
   if(!is_int($plain['product_id']??null)||$plain['product_id']<=0||!is_int($plain['variation_id']??null)||$plain['variation_id']<0
    ||(!is_int($plain['quantity']??null)&&!is_float($plain['quantity']??null))||!is_finite((float)$plain['quantity'])||$plain['quantity']<=0||!is_array($plain['variation']??null)){self::refuse();}
   foreach($plain['variation'] as $attribute=>$value){if(!is_string($attribute)||!is_string($value)){self::refuse();}}
   $selection[$key]=Cart_Session_Checkout_Input::copy($plain);
  }
  if(!array_is_list($coupons)){self::refuse();}foreach($coupons as $code){if(!is_string($code)||$code===''||strlen($code)>256){self::refuse();}}
  return self::digest('wl:ordinary-checkout-cart:v2',['cart'=>$selection,'coupons'=>$coupons]);
 }
 /** Decode only the two native raw WC_Session values needed for retry identity. */
 public static function session(array $data): string {
  foreach(['cart','applied_coupons'] as $key){if(array_key_exists($key,$data)&&\ReflectionReference::fromArrayElement($data,$key)!==null){self::refuse();}}
  $cart=$data['cart']??[];$coupons=$data['applied_coupons']??[];
  foreach(['cart'=>&$cart,'coupons'=>&$coupons] as &$value){if(is_string($value)){if(strlen($value)>1048576){self::refuse();}$value=@unserialize($value,['allowed_classes'=>false]);}if(!is_array($value)){self::refuse();}}unset($value);
  return self::cart($cart,$coupons);
 }
}
