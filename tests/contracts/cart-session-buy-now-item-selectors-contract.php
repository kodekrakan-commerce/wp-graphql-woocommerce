<?php
/** Actual lifecycle + native WP_Hook/plugin.php for pre-constructor selectors and
 * frozen metadata boundary. Source classes/ownership and constructors are explicit
 * controlled seams; no native item/store/SQL/HTTP behavior is claimed here. */
const WL_PAID_COHORT_BOOTSTRAP_ONLY=true;require __DIR__.'/cart-session-paid-cohort-contract.php';
function buy_selector_changed($value){return $GLOBALS['buy_selector_changed_value'];}
function buy_selector_normal($hook){return match($hook){
 'woocommerce_data_stores'=>['order-item'=>'WC_Order_Item_Data_Store','order-item-product'=>'WC_Order_Item_Product_Data_Store','order-item-fee'=>'WC_Order_Item_Fee_Data_Store','order-item-shipping'=>'WC_Order_Item_Shipping_Data_Store','order-item-tax'=>'WC_Order_Item_Tax_Data_Store'],
 'woocommerce_get_order_item_classname'=>'WC_Order_Item_Product','get_order_item_metadata'=>null,
 default=>['woocommerce_order-item_data_store'=>'WC_Order_Item_Data_Store','woocommerce_order-item-product_data_store'=>'WC_Order_Item_Product_Data_Store','woocommerce_order-item-fee_data_store'=>'WC_Order_Item_Fee_Data_Store','woocommerce_order-item-shipping_data_store'=>'WC_Order_Item_Shipping_Data_Store','woocommerce_order-item-tax_data_store'=>'WC_Order_Item_Tax_Data_Store'][$hook]};}
function buy_selector_fixture($hook=null,$value=null){[$l,$h]=cohort_fixture();$h->buy_now=true;
 if($hook){$GLOBALS['buy_selector_changed_value']=$value;add_filter($hook,'buy_selector_changed',10,1);$m=(new ReflectionProperty($l,'manifest'))->getValue($l);$m[]=cohort_record($hook,'buy_selector_changed');cohort_set($l,'manifest',$m);}
 $l->qualify_checkout_deferred_payment();return[$l,$h];}
$hooks=['woocommerce_data_stores','woocommerce_order-item_data_store','woocommerce_order-item-product_data_store','woocommerce_order-item-fee_data_store','woocommerce_order-item-shipping_data_store','woocommerce_order-item-tax_data_store','woocommerce_get_order_item_classname','get_order_item_metadata'];
$cases=[];
foreach($hooks as $hook){
 $cases[$hook.' preserves exact native choice']=function()use($hook){[$l,$h]=buy_selector_fixture();$normal=buy_selector_normal($hook);cohort_expect(apply_filters($hook,$normal,'line_item',71)===$normal&&!$h->failed);};
 $cases[$hook.' refuses even reviewed foreign selection before constructor']=function()use($hook){$normal=buy_selector_normal($hook);$changed=$hook==='woocommerce_data_stores'?array_replace($normal,['order-item-product'=>'ForeignProductStore']):($hook==='get_order_item_metadata'?['forged total']:'ForeignProduct');[$l,$h]=buy_selector_fixture($hook,$changed);$effects=0;
  cohort_denied(function()use($hook,$normal,&$effects){apply_filters($hook,$normal,'line_item',71);$effects++;},$h);cohort_expect($effects===0);
 };
 foreach(['unknown','registry','owner-arity'] as $drift){$cases[$hook.' frozen '.$drift.' rejects before callback']=function()use($hook,$drift){[$l,$h]=buy_selector_fixture();if($drift==='registry'){$GLOBALS['wp_filter'][$hook]=clone $GLOBALS['wp_filter'][$hook];}elseif($drift==='owner-arity'){add_filter($hook,[$l,'guard_cohort_entry'],PHP_INT_MIN,2);}else{add_filter($hook,'paid_cohort_unknown',10,1);}cohort_denied(fn()=>apply_filters($hook,buy_selector_normal($hook),'line_item',71),$h);};}
}
$cases['ordinary non-buy-now path retains reviewed selector result']=function(){[$l,$h]=buy_selector_fixture('woocommerce_get_order_item_classname','ForeignProduct');$h->buy_now=false;cohort_expect(apply_filters('woocommerce_get_order_item_classname','WC_Order_Item_Product','line_item',71)==='ForeignProduct'&&!$h->failed);};
foreach(['fee'=>'WC_Order_Item_Fee','shipping'=>'WC_Order_Item_Shipping','tax'=>'WC_Order_Item_Tax'] as $type=>$class){$cases['native classname '.$type.' exact selection allowed']=function()use($type,$class){[$l,$h]=buy_selector_fixture();cohort_expect(apply_filters('woocommerce_get_order_item_classname',$class,$type,71)===$class);};}
$cases['unexpected coupon item rejected before factory constructor']=function(){[$l,$h]=buy_selector_fixture();cohort_denied(fn()=>apply_filters('woocommerce_get_order_item_classname','WC_Order_Item_Coupon','coupon',71),$h);};
$fail=[];foreach($cases as $name=>$test){$level=ob_get_level();try{$test();}catch(Throwable $e){$fail[]=$name;fwrite(STDERR,$name.': '.$e->getMessage()."\n");}finally{if(isset($GLOBALS['paid_cohort_lifecycle'])){(new ReflectionProperty($GLOBALS['paid_cohort_lifecycle'],'boundary'))->getValue($GLOBALS['paid_cohort_lifecycle'])->restore();unset($GLOBALS['paid_cohort_lifecycle']);}while(ob_get_level()>$level){ob_end_clean();}}}
echo json_encode(['suite'=>'buy-now-native-item-selectors','cases'=>count($cases),'failed'=>$fail,'php'=>PHP_VERSION,'limits'=>'Actual lifecycle/WP_Hook/plugin.php terminal selectors and freeze; controlled source classes/ownership/constructor effects. Native classes/store receiver projection is covered separately; no SQL/HTTP acceptance.'])."\n";exit($fail?1:0);
