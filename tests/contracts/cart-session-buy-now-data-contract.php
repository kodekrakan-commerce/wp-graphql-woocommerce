<?php
/** Actual pinned Woo cart/customer/shipping/data/session classes and adapter.
 * Object construction, lifecycle admission, hooks, SQL/cache remain controlled.
 * No WordPress bootstrap, database, quote/order/HTTP acceptance. */
define('WL_NATIVE_ORDER_BOOTSTRAP_ONLY',true);
require __DIR__.'/cart-session-native-order-save-contract.php';
require_once $wc.'/includes/legacy/class-wc-legacy-cart.php'; require_once $wc.'/includes/class-wc-cart.php'; require_once $wc.'/includes/class-wc-cart-fees.php'; require_once $wc.'/includes/class-wc-cart-session.php'; require_once $wc.'/includes/class-wc-customer.php'; require_once $wc.'/includes/class-wc-shipping.php';
require getenv('WL_BUY_NOW_ADAPTER_SOURCE')?:dirname(__DIR__,2).'/includes/utils/class-cart-session-buy-now.php';
use WPGraphQL\WooCommerce\Utils\Cart_Session_Buy_Now;
function wc_string_to_bool($value){return $value===true||$value===1||$value==='yes';}
function wp_parse_args($args,$defaults=[]){return array_merge($defaults,$args);}
function did_action($hook){return 1;}
class BuyDataProduct {public $price='original';function needs_shipping(){return true;}}
class BuyDataWoo { public $session; public $customer; public $cart; public $shipping; function shipping(){return $this->shipping;} }
function buy_data_prop($o,$name){return (new ReflectionProperty($o,$name))->getValue($o);}
function buy_data_fixture($user=0,$updates=true){
 [$h,$db]=owned_start($user);
 // This DATA component supplies an explicit recording origin; real operation entry is tested separately.
 save_property($h,'owned_operation',new class{public function assert_no_cart_quote():void{}public function assert_hydration_invocation(string $mode):void{if($mode!=='buy_now'){throw new RuntimeException('Wrong recording origin');}HandlerContractBoundary::event('controlled-buy-hydration-origin');}});
 $woo=new BuyDataWoo();$woo->session=$h;
 $woo->cart=$cart=(new ReflectionClass(WC_Cart::class))->newInstanceWithoutConstructor();
 $woo->customer=$customer=(new ReflectionClass(WC_Customer::class))->newInstanceWithoutConstructor();
 $woo->shipping=$shipping=(new ReflectionClass(WC_Shipping::class))->newInstanceWithoutConstructor();
 $fees=(new ReflectionClass(WC_Cart_Fees::class))->newInstanceWithoutConstructor(); $cartSession=(new ReflectionClass(WC_Cart_Session::class))->newInstanceWithoutConstructor();save_property($cartSession,'cart',$cart);save_property($cart,'session',$cartSession);save_property($cart,'fees_api',$fees);
 $original=new BuyDataProduct();$cart->cart_contents=['old'=>['quantity'=>2,'data'=>$original]];$cart->removed_cart_contents=['removed'=>['data'=>$original]];$cart->applied_coupons=['ACCOUNT'];$cart->coupon_applied_count=['ACCOUNT'=>1];$cart->set_totals(['total'=>43]);save_property($cart,'shipping_methods',['old']);save_property($cart,'has_calculated_shipping',true);
 save_property($customer,'meta_data',[]);$customer->set_id($user);$customer->set_object_read(true);$customer->set_billing_city('Original');$customer->set_shipping_country('PT');$customer->set_calculated_shipping(true);$customer->set_is_vat_exempt(true);
 save_property($fees,'fees',['old'=>(object)['amount'=>3]]);$shipping->packages=['old'=>['rates'=>['old'=>(object)['cost'=>4]]]];
 HandlerContractBoundary::$woocommerce=$woo;
 WC_Cart_Session::set_updates_enabled_for_cart($cart,$updates);
 $scope=new Cart_Session_Buy_Now($h,buy_data_prop($h,'owned_storage'),$h->get_owned_lifecycle(),'woonuxt_quote_buy_now');save_property($h,'buy_now',$scope);
 $h->set('chosen_shipping_methods',['old']);$h->set('order_awaiting_payment',43);$h->set('applied_coupons',['ACCOUNT']);
 return [$scope,$h,$db,$woo,$cartSession,$fees,$original];
}
function buy_data_state($h,$woo,$fees){return [buy_data_prop($h,'_data'),buy_data_prop($h,'_dirty'),buy_data_prop($woo->cart,'cart_contents'),buy_data_prop($woo->cart,'removed_cart_contents'),buy_data_prop($woo->cart,'applied_coupons'),buy_data_prop($woo->cart,'totals'),buy_data_prop($woo->cart,'shipping_methods'),buy_data_prop($woo->customer,'data'),buy_data_prop($woo->customer,'changes'),buy_data_prop($woo->customer,'calculated_shipping'),$woo->shipping->packages,buy_data_prop($fees,'fees'),WC_Cart_Session::are_updates_enabled_for_cart($woo->cart),property_exists($woo->cart,'coupon_discount_totals')? $woo->cart->get_coupon_discount_totals():null,property_exists($woo->cart,'coupon_discount_tax_totals')?$woo->cart->get_coupon_discount_tax_totals():null];}
$cases=[];
foreach([0,17] as $user){foreach([true,false] as $updates){$cases['same physical objects and exact restoration user '.$user.' updates '.(int)$updates]=function()use($user,$updates){[$s,$h,$db,$woo,$cs,$fees,$original]=buy_data_fixture($user,$updates);$before=buy_data_state($h,$woo,$fees);$customer=$woo->customer;$cart=$woo->cart;$shipping=$woo->shipping;$writes=$db->writes;
 $value=$s->with_cart(['shippingAddress'=>['country'=>'PT','postcode'=>'1000']],function()use($s,$h,$woo,$fees,$user,$original){owned_expect($s->active());
owned_expect(!WC_Cart_Session::are_updates_enabled_for_cart($woo->cart));
owned_expect($woo->customer->get_id()===$user);
owned_expect($woo->customer->get_is_vat_exempt());
owned_expect($h->get('order_awaiting_payment')===null&&$h->get('applied_coupons')===null&&$woo->cart->cart_contents===[]);$h->set('chosen_shipping_methods',['new']);$h->set('shipping_for_package_0',['scratch'=>1]);$woo->cart->cart_contents=['scratch'=>['data'=>(object)['new'=>1]]];$woo->customer->set_billing_city('Scratch');$woo->customer->set_shipping_country('US');$woo->customer->set_calculated_shipping(true);$woo->shipping->packages=['scratch'=>[]];save_property($fees,'fees',['new'=>(object)['amount'=>4]]);owned_expect($h->get('chosen_shipping_methods')===['new']);owned_expect($s->shipping_ready(true));return 'payload';});
 owned_expect($value==='payload'&&$before===buy_data_state($h,$woo,$fees)&&$db->writes===$writes&&$woo->session===$h&&$woo->customer===$customer&&$woo->cart===$cart&&$woo->shipping===$shipping&&buy_data_prop($cart,'session')===$cs&&$original->price==='original');$h->set('ordinary','after');owned_expect($h->get('ordinary')==='after');
};}}
$cases['throwing callback restores original dirty data and pending customer changes']=function(){[$s,$h,$db,$woo,$cs,$fees]=buy_data_fixture();$before=buy_data_state($h,$woo,$fees);try{$s->with_cart([],function()use($h,$woo){$h->set('cart','scratch');$woo->customer->set_billing_city('scratch');throw new RuntimeException('Controlled quote exception.');});}catch(RuntimeException $e){owned_expect($e->getMessage()==='Controlled quote exception.');}owned_expect($before===buy_data_state($h,$woo,$fees)&&!$s->active());};
foreach(['save_data','reload_data','get_session','build_token','complete_owned_scope'] as $method){$cases['ordinary '.$method.' cannot publish scratch']=function()use($method){[$s,$h,$db,$woo,$cs,$fees]=buy_data_fixture();$before=buy_data_state($h,$woo,$fees);$writes=$db->writes;owned_error(fn()=>$s->with_cart([],function()use($h,$method){$h->set('cart','scratch');if($method==='get_session'){$h->get_session((string)$h->get_customer_id());}else{$h->$method();}}));owned_expect($before===buy_data_state($h,$woo,$fees)&&$writes===$db->writes&&!$s->active());};}
$cases['nested scratch entry is a sticky guard failure with restored data']=function(){[$s,$h,$db,$woo,$cs,$fees]=buy_data_fixture();$before=buy_data_state($h,$woo,$fees);owned_error(fn()=>$s->with_cart([],fn()=>$s->with_cart([],fn()=>null)));owned_expect($before===buy_data_state($h,$woo,$fees));};
$cases['nonaddress VAT mutation fails after memory restoration']=function(){[$s,$h,$db,$woo,$cs,$fees]=buy_data_fixture();$before=buy_data_state($h,$woo,$fees);owned_error(fn()=>$s->with_cart([],function()use($woo){$woo->customer->set_is_vat_exempt(false);}));owned_expect($before===buy_data_state($h,$woo,$fees));};
$cases['changed native update flag fails after memory restoration']=function(){[$s,$h,$db,$woo,$cs,$fees]=buy_data_fixture();$before=buy_data_state($h,$woo,$fees);owned_error(fn()=>$s->with_cart([],function()use($woo){WC_Cart_Session::set_updates_enabled_for_cart($woo->cart,true);}));owned_expect($before===buy_data_state($h,$woo,$fees));};
$cases['no destination predicate applies only inside scratch']=function(){[$s,$h]=buy_data_fixture();owned_expect($s->shipping_ready(true));$s->with_cart([],function()use($s){owned_expect(false===$s->shipping_ready(true));});owned_expect($s->shipping_ready(true));};
foreach([false,true] as $throws){$cases['discounted account cart survives scratch and native session flush throws '.(int)$throws]=function()use($throws){
 [$s,$h,$db,$woo,$cs,$fees]=buy_data_fixture(17);$woo->cart->set_coupon_discount_totals(['ACCOUNT'=>3.00]);$woo->cart->set_coupon_discount_tax_totals(['ACCOUNT'=>0.69]);
 $h->set('coupon_discount_totals',['ACCOUNT'=>3.00]);$h->set('coupon_discount_tax_totals',['ACCOUNT'=>0.69]);$before=buy_data_state($h,$woo,$fees);
 try{$s->with_cart([],function()use($woo,$throws){owned_expect($woo->cart->get_coupon_discount_totals()===[]&&$woo->cart->get_coupon_discount_tax_totals()===[]);$woo->cart->set_coupon_discount_totals([]);$woo->cart->set_coupon_discount_tax_totals([]);if($throws){throw new RuntimeException('Controlled coupon-free calculation failure.');}});}catch(RuntimeException $e){owned_expect($throws&&$e->getMessage()==='Controlled coupon-free calculation failure.');}
 owned_expect($before===buy_data_state($h,$woo,$fees));$cs->set_session();owned_expect($h->get('coupon_discount_totals')===['ACCOUNT'=>3.00]&&$h->get('coupon_discount_tax_totals')===['ACCOUNT'=>0.69]&&$h->get('applied_coupons')===['ACCOUNT']);
};}
$cases['original absence of native dynamic coupon maps is preserved']=function(){[$s,$h,$db,$woo,$cs,$fees]=buy_data_fixture();owned_expect(!property_exists($woo->cart,'coupon_discount_totals')&&!property_exists($woo->cart,'coupon_discount_tax_totals'));$s->with_cart([],function()use($woo){owned_expect(property_exists($woo->cart,'coupon_discount_totals')&&property_exists($woo->cart,'coupon_discount_tax_totals'));});owned_expect(!property_exists($woo->cart,'coupon_discount_totals')&&!property_exists($woo->cart,'coupon_discount_tax_totals'));};
foreach([false,true] as $throws){$cases['Stripe DATA exists before scratch callback with exact dirty restoration '.$throws]=function()use($throws){[$s,$h,$db,$woo,$cs,$fees]=buy_data_fixture();$h->set('chosen_payment_method','cod');$before=buy_data_state($h,$woo,$fees);try{$s->with_cart([],function()use($h,$throws){owned_expect($h->get('chosen_payment_method')==='stripe'&&buy_data_prop($h,'_dirty')===false);if($throws){throw new RuntimeException('Stripe seed exception.');}});}catch(RuntimeException $e){owned_expect($throws&&$e->getMessage()==='Stripe seed exception.');}owned_expect($before===buy_data_state($h,$woo,$fees));};}
$cases['scratch payment drift fails and restores exact original DATA and dirty']=function(){[$s,$h,$db,$woo,$cs,$fees]=buy_data_fixture();$h->set('chosen_payment_method','cod');$before=buy_data_state($h,$woo,$fees);owned_error(fn()=>$s->with_cart([],function()use($h){$h->set('chosen_payment_method','cod');}));owned_expect($before===buy_data_state($h,$woo,$fees)&&!$s->active());};
$fail=[];foreach($cases as $name=>$test){try{$test();}catch(Throwable $e){$fail[]=$name;fwrite(STDERR,$name.': '.get_class($e).' '.$e->getMessage().' '.$e->getFile().':'.$e->getLine().' '.$e->getTraceAsString()."\n");}}
echo json_encode(['suite'=>'buy-now-same-object-data','cases'=>count($cases),'failed'=>$fail,'php'=>PHP_VERSION,'limits'=>'Actual selected Woo classes/adapter/handler; controlled lifecycle admission, hooks, construction and SQL/cache. No native quote/order/HTTP acceptance.'])."\n";exit($fail?1:0);
