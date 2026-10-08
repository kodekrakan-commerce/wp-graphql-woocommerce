<?php
/** Actual four native item classes, WC_Data_Store/concrete stores and order
 * projection. Construction/SQL/cache and lifecycle source admission are controlled;
 * separate lifecycle hook contracts cover exact selector/freeze predicates. */
define('WL_BUY_NOW_ITEM_BOOTSTRAP_ONLY',true);require __DIR__.'/cart-session-buy-now-order-contract.php';
foreach(['interfaces/class-wc-object-data-store-interface.php','interfaces/class-wc-order-item-data-store-interface.php','interfaces/class-wc-order-item-type-data-store-interface.php','interfaces/class-wc-order-item-product-data-store-interface.php','class-wc-data-store.php','data-stores/class-wc-data-store-wp.php','data-stores/class-wc-order-item-data-store.php','data-stores/abstract-wc-order-item-type-data-store.php','class-wc-order-item.php'] as $file){require_once $wc.'/includes/'.$file;}
foreach(['product','fee','shipping','tax'] as $type){require_once $wc.'/includes/class-wc-order-item-'.$type.'.php';require_once $wc.'/includes/data-stores/class-wc-order-item-'.$type.'-data-store.php';}
use WPGraphQL\WooCommerce\Utils\Cart_Session_Buy_Now;
$native_pins=json_decode(file_get_contents(__DIR__.'/source-cohorts/woo112-buy-now-items.json'),true,16,JSON_THROW_ON_ERROR);
foreach($native_pins['sources'] as $class=>$pin){if(!is_file($wc.'/'.$pin['path'])||!hash_equals($pin['sha256'],hash_file('sha256',$wc.'/'.$pin['path']))){fwrite(STDERR,'Fixed native item source differs: '.$class."\n");exit(2);}}
function wc_stock_amount($value){return (int)$value;}
function wp_parse_args($args,$defaults=[]){return array_merge($defaults,$args);}
function buy_item_fixture($type,$persisted=true){
 [$s,$h,$storage,$db,$order]=$fixture=buy_order_fixture();$class=['line_item'=>'WC_Order_Item_Product','fee'=>'WC_Order_Item_Fee','shipping'=>'WC_Order_Item_Shipping','tax'=>'WC_Order_Item_Tax'][$type];$item=new $class();
 $item->set_id($persisted?71:0);$item->set_order_id($persisted?91:0);if($persisted){$order->set_id(91);}
 $group=['line_item'=>'line_items','fee'=>'fee_lines','shipping'=>'shipping_lines','tax'=>'tax_lines'][$type];$items=buy_order_prop($order,'items');$items[$group]=[$persisted?71:'new:item'=>$item];save_property($order,'items',$items);
 return [$s,$h,$order,$item,$group];
}
function buy_item_projection($scope,$order){return(new ReflectionMethod(Cart_Session_Buy_Now::class,'order_shape'))->invoke($scope,$order,[],[]);}
class ForeignBuyProduct extends WC_Order_Item_Product {public function get_total($context='view'){$GLOBALS['buy_item_effects']++;return parent::get_total($context);}}
class ForeignBuyProductStore extends WC_Order_Item_Product_Data_Store {}
$cases=[];
foreach(['line_item','fee','shipping','tax'] as $type){
 $cases['native persisted '.$type.' exact store type ID owner accepted']=function()use($type){[$s,$h,$o,$i]=buy_item_fixture($type);$shape=buy_item_projection($s,$o);owned_expect(count($shape[['line_item'=>'lines','fee'=>'fees','shipping'=>'rates','tax'=>'tax'][$type]])===1);};
 foreach(['foreign-owner','zero-id','wrong-array-id','duplicate-id','wrong-wrapper-type','wrong-store-name','wrong-store-receiver','nonwrapper-store'] as $fault){$cases[$type.' rejects '.$fault.' before projecting values']=function()use($type,$fault){[$s,$h,$o,$i,$group]=buy_item_fixture($type);$store=$i->get_data_store();
  switch($fault){case 'foreign-owner':$i->set_order_id(92);break;case 'zero-id':$i->set_id(0);break;case 'wrong-array-id':$items=buy_order_prop($o,'items');$items[$group]=[72=>$i];save_property($o,'items',$items);break;case 'duplicate-id':$items=buy_order_prop($o,'items');$items[$group][72]=$i;save_property($o,'items',$items);break;case 'wrong-wrapper-type':save_property($store,'object_type','customer');break;case 'wrong-store-name':save_property($store,'current_class_name','WC_Order_Item_Product_Data_Store');if($type==='line_item'){save_property($store,'current_class_name','WC_Order_Item_Tax_Data_Store');}break;case 'wrong-store-receiver':save_property($store,'instance',new stdClass());break;case 'nonwrapper-store':save_property($i,'data_store',new stdClass());break;}
  owned_error(fn()=>buy_item_projection($s,$o));
 };}
}
$cases['unsaved native item only belongs to its unsaved order']=function(){[$s,$h,$o,$i]=buy_item_fixture('line_item',false);buy_item_projection($s,$o);$i->set_order_id(91);owned_error(fn()=>buy_item_projection($s,$o));};
$cases['foreign subclass getter is rejected before any getter side effect']=function(){[$s,$h,$o,$i,$group]=buy_item_fixture('line_item');$foreign=new ForeignBuyProduct();$foreign->set_id(71);$foreign->set_order_id(91);$items=buy_order_prop($o,'items');$items[$group]=[71=>$foreign];save_property($o,'items',$items);$GLOBALS['buy_item_effects']=0;owned_error(fn()=>buy_item_projection($s,$o));owned_expect($GLOBALS['buy_item_effects']===0);};
$cases['concrete store subclass cannot impersonate pinned store classname']=function(){[$s,$h,$o,$i]=buy_item_fixture('line_item');save_property($i->get_data_store(),'instance',new ForeignBuyProductStore());owned_error(fn()=>buy_item_projection($s,$o));};
$fail=[];foreach($cases as $name=>$test){try{$test();}catch(Throwable $e){$fail[]=$name;fwrite(STDERR,$name.': '.$e->getMessage().' '.$e->getFile().':'.$e->getLine()."\n");}}
echo json_encode(['suite'=>'buy-now-native-item-authority','cases'=>count($cases),'failed'=>$fail,'php'=>PHP_VERSION,'limits'=>'Actual four native item classes/datastore wrappers/concrete stores and projection, controlled construction/SQL/cache/lifecycle admission. No native database/order readback/HTTP acceptance.'])."\n";exit($fail?1:0);
