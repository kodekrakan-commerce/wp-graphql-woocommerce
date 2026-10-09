<?php
/** Exact finite native checkout data; never application serialization or coercion. */
namespace WPGraphQL\WooCommerce\Utils;

final class Cart_Session_Checkout_Input {
 public static function copy(array $data,int $depth=0): array {
  if($depth>16||count($data)>2048){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
  $copy=[];
  foreach($data as $key=>$value){
   if(\ReflectionReference::fromArrayElement($data,$key)!==null||(!is_int($key)&&!is_string($key))
    ||(is_string($key)&&(strlen($key)>128||str_contains($key,"\0")))){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
   if(is_array($value)){$value=self::copy($value,$depth+1);}
   elseif(!is_scalar($value)&&$value!==null){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
   elseif((is_float($value)&&!is_finite($value))||(is_string($value)&&strlen($value)>16384)){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
   $copy[$key]=$value;
  }
  return $copy;
 }
}
