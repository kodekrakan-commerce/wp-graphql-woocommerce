<?php
/** Existing native receipt bootstrap; direct cleanup only, no scope/producer authority fixture. */
define('WL_ORDINARY_RECEIPT_BOOTSTRAP_ONLY',true);require __DIR__.'/cart-session-ordinary-checkout-receipt-contract.php';
foreach(['abstracts/abstract-wc-settings-api.php','abstracts/abstract-wc-shipping-method.php'] as $file){require_once $wc.'/includes/'.$file;}
require_once $pack.'/vendor/packlink/integration-core/src/Infrastructure/Data/DataTransferObject.php';
require_once $pack.'/vendor/packlink/integration-core/src/BusinessLogic/Http/DTO/SystemInfo.php';
require_once $pack.'/vendor/packlink/integration-core/src/BusinessLogic/ShippingMethod/ShippingCostCalculator.php';
require_once $pack.'/Components/ShippingMethod/class-packlink-shipping-method.php';
require_once $pack.'/Components/Checkout/class-guarded-checkout-scope.php';
require dirname(__DIR__,2).'/includes/utils/class-cart-session-packlink-scope.php';
use WPGraphQL\WooCommerce\Utils\Cart_Session_Packlink_Scope as BridgeScope;
use Packlink\WooCommerce\Components\ShippingMethod\Packlink_Shipping_Method as ActualMethod;
use Packlink\BusinessLogic\ShippingMethod\ShippingCostCalculator as ActualCalculator;
use Packlink\BusinessLogic\Http\DTO\SystemInfo as ActualSystem;
function bridge_field($object,string $field,$value):void{(new ReflectionProperty($object,$field))->setValue($object,$value);}
function bridge_memory_scope(bool $scratch=false):array {
 $scope=(new ReflectionClass(BridgeScope::class))->newInstanceWithoutConstructor();$method=(new ReflectionClass(ActualMethod::class))->newInstanceWithoutConstructor();
 bridge_field($scope,'scratch',$scratch);bridge_field($scope,'fee_callbacks',[spl_object_id($method)=>[$method,'fee']]);
 $GLOBALS['shortcode_tags']=['unrelated'=>static function(){++$GLOBALS['bridge_callback_calls'];}];$GLOBALS['bridge_callback_calls']=0;
 return [$scope,$method,$GLOBALS['shortcode_tags']];
}
$cases=[];
$cases['successful close preserves original tags without callback calls']=function(){[$s,$m,$tags]=bridge_memory_scope();$s->close();owned_expect($GLOBALS['shortcode_tags']===$tags&&$GLOBALS['bridge_callback_calls']===0);};
$cases['throw before native parser registration leaves tags untouched']=function(){[$s,$m,$tags]=bridge_memory_scope();bridge_field($s,'failed',true);$s->close();owned_expect($GLOBALS['shortcode_tags']===$tags&&$GLOBALS['bridge_callback_calls']===0);};
$cases['throw inside native parser removes exact owned temporary fee only']=function(){[$s,$m,$tags]=bridge_memory_scope();bridge_field($s,'failed',true);$GLOBALS['shortcode_tags']['fee']=[$m,'fee'];$s->close();owned_expect($GLOBALS['shortcode_tags']===$tags&&$GLOBALS['bridge_callback_calls']===0);};
$cases['foreign fee replacement survives cleanup and keeps failed state']=function(){[$s,$m,$tags]=bridge_memory_scope();$foreign=static function(){++$GLOBALS['bridge_callback_calls'];};$GLOBALS['shortcode_tags']['fee']=$foreign;$clean=$s->close();owned_expect(!$clean&&$GLOBALS['shortcode_tags']===$tags+['fee'=>$foreign]&&(new ReflectionProperty($s,'failed'))->getValue($s)===true&&$GLOBALS['bridge_callback_calls']===0);};
$cases['another native method fee is foreign to this occurrence']=function(){[$s,$m,$tags]=bridge_memory_scope();$other=(new ReflectionClass(ActualMethod::class))->newInstanceWithoutConstructor();$GLOBALS['shortcode_tags']['fee']=[$other,'fee'];$s->close();owned_expect($GLOBALS['shortcode_tags']['fee']===[ $other,'fee']&&(new ReflectionProperty($s,'failed'))->getValue($s)===true);};
$cases['unrelated registry insertion and replacement survive exact fee cleanup']=function(){[$s,$m]=bridge_memory_scope();$new=static function(){++$GLOBALS['bridge_callback_calls'];};$GLOBALS['shortcode_tags']['unrelated']=$new;$GLOBALS['shortcode_tags']['new_tag']=$new;$tags=$GLOBALS['shortcode_tags'];$GLOBALS['shortcode_tags']['fee']=[$m,'fee'];$s->close();owned_expect($GLOBALS['shortcode_tags']===$tags&&$GLOBALS['bridge_callback_calls']===0);};
foreach(['success','quote-failure','post-save-failure'] as $outcome){$cases['scratch exact native three-field and DTO restoration after '.$outcome]=function()use($outcome){
 [$s,$m,$tags]=bridge_memory_scope(true);$old=ActualSystem::fromArray(['system_id'=>'woocommerce','system_name'=>'old','currencies'=>['EUR'],'symbols'=>['EUR'=>'€']]);$values=['systemId'=>$old->systemId,'systemName'=>$old->systemName,'currencies'=>$old->currencies,'symbols'=>$old->symbols];
 $snapshot=['shipping_services'=>[9=>['amount'=>4]],'last_shipping_params'=>['native-old'],'system_info'=>$old];bridge_field($s,'cache_snapshot',$snapshot);bridge_field($s,'cache_system_values',$values);bridge_field($s,'failed',$outcome!=='success');
 (new ReflectionProperty(ActualMethod::class,'shipping_services'))->setValue(null,[9=>['amount'=>8]]);(new ReflectionProperty(ActualMethod::class,'last_shipping_params'))->setValue(null,['scratch']);
 (new ReflectionProperty(ActualCalculator::class,'systemInfo'))->setValue(null,ActualSystem::fromArray(['system_id'=>'woocommerce','currencies'=>['USD']]));$old->systemName='mutated';$old->currencies=['USD'];$old->symbols=['USD'=>'$'];$GLOBALS['shortcode_tags']['fee']=[$m,'fee'];
 $s->restore_scratch_cache();owned_expect((new ReflectionProperty(ActualMethod::class,'shipping_services'))->getValue()===$snapshot['shipping_services']&&(new ReflectionProperty(ActualMethod::class,'last_shipping_params'))->getValue()===$snapshot['last_shipping_params']&&(new ReflectionProperty(ActualCalculator::class,'systemInfo'))->getValue()===$old&&$old->toArray()===['system_id'=>'woocommerce','system_name'=>'old','currencies'=>['EUR'],'symbols'=>['EUR'=>'€']]&&$GLOBALS['shortcode_tags']===$tags&&$GLOBALS['bridge_callback_calls']===0);
 $s->restore_scratch_cache();owned_expect((new ReflectionProperty(ActualCalculator::class,'systemInfo'))->getValue()===$old);
};}
$fail=[];foreach($cases as $name=>$case){try{$case();}catch(Throwable $e){$fail[]=$name;fwrite(STDERR,$name.': '.get_class($e).' '.$e->getMessage()."\n");}}
echo json_encode(['suite'=>'packlink-scope-direct-memory','cases'=>count($cases),'failed'=>$fail,'php'=>PHP_VERSION,'limits'=>'Actual native WC shipping base/Pack method/calculator/SystemInfo and Woo cleanup code; explicit reflection-seeded state. No constructor, binding/origin/producer/source admission, native SQL/HTTP or provider acceptance.'])."\n";exit($fail?1:0);
