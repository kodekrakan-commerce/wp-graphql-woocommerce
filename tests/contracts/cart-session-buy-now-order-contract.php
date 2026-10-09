<?php
require_once dirname(__DIR__,2).'/includes/utils/class-cart-session-checkout-input.php';
/** Actual selected WC_Order/WC_Abstract_Order::save and buy-now gates/storage.
 * Native CPT write/new-order callback, lifecycle/source admission and SQL/cache
 * are controlled recorders; no native site/database or complete order creation. */
define('WL_NATIVE_ORDER_BOOTSTRAP_ONLY',true);require __DIR__.'/cart-session-native-order-save-contract.php';
require getenv('WL_BUY_NOW_ADAPTER_SOURCE')?:dirname(__DIR__,2).'/includes/utils/class-cart-session-buy-now.php';require __DIR__.'/cart-session-transfer-fixtures.php';
use WPGraphQL\WooCommerce\Utils\Cart_Session_Buy_Now;use WPGraphQL\WooCommerce\Utils\Cart_Session_Storage;
function storage_expect($condition){owned_expect($condition);}function storage_unavailable($call){owned_error($call);}
const BUY_ORDER_CUTOVER='{"schema":1,"kind":"login_claim_buy_now_cutover","site":1,"inventory_sha256":"aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa","ready":true}';
define('WOOGRAPHQL_LOGIN_CLAIM_CUTOVER_SHA256',hash('sha256',BUY_ORDER_CUTOVER));
function wc_get_order_status_name($status){return $status;}
function get_woocommerce_currencies(){return ['EUR'=>'Euro','USD'=>'Dollar'];}
function wc_get_price_decimals(){return 2;}
final class BuyOrderStore {
 public $scope;public $durable;public $fault;public $writes=0;
 function get_internal_meta_keys(){return [];}
 function create(&$order){$this->writes++;$order->set_id(91);$order->set_order_key('synthetic-key');$id=1;foreach($order->get_meta_data() as $meta){$meta->id=$id++;}$order->apply_changes();$this->durable=['meta'=>array_map(fn($m)=>$m->get_data(),$order->get_meta_data()),'total'=>$order->get_total('edit'),'status'=>$order->get_status('edit')];
  if($this->fault==='before-bind'){throw new RuntimeException('Controlled pre-bind failure.');}do_action('woocommerce_new_order',91,$order);if($this->fault==='after-bind'){throw new RuntimeException('Controlled partial save after bind.');}
 }
 function update(&$order){throw new RuntimeException('Unexpected resave.');}
 function get_payment_token_ids(){return [];}
 function read_items(){return [];}
}
function buy_order_fixture(bool $capture=true){
 [$h]=owned_start(17);$db=new Transfer_Contract_Database();$db->ledger['wl_login_claim_buy_now_cutover_v1']=['value'=>BUY_ORDER_CUTOVER,'autoload'=>'no'];$GLOBALS['wpdb']=$db;$storage=new Cart_Session_Storage('17','wp_woocommerce_sessions',17);$storage->acquire();save_property($h,'owned_storage',$storage);
 $scope=new Cart_Session_Buy_Now($h,$storage,$h->get_owned_lifecycle(),'woonuxt_create_buy_now_order');save_property($h,'buy_now',$scope);save_property($scope,'active',true);
 $keys=['first_name','last_name','company','address_1','address_2','city','state','postcode','country','email','phone'];$address=array_fill_keys($keys,'');
 $shape=['owner'=>17,'currency'=>'eur','billing'=>$address,'shipping'=>$address,'lines'=>[],'fees'=>[],'rates'=>[],'tax'=>[],'totals'=>['5','0','0','0','0','0']];
 $data=['payment_method'=>'stripe','shipping_method'=>['']];foreach(['billing','shipping'] as $type){foreach($address as $key=>$value){$data[$type.'_'.$key]=$value;}}
 $scope->reserve('11111111-1111-4111-8111-111111111111',str_repeat('f',64),$shape,$data);
 $order=(new ReflectionClass(WC_Order::class))->newInstanceWithoutConstructor();$order->set_object_read(true);save_property($order,'meta_data',[]);$order->set_customer_id(17);$order->set_currency('EUR');$order->set_total('5');$order->set_payment_method('stripe');
 save_property($order,'items',['line_items'=>[],'tax_lines'=>[],'shipping_lines'=>[],'fee_lines'=>[],'coupon_lines'=>[]]);
 $store=new BuyOrderStore();$store->scope=$scope;save_property($order,'data_store',$store);
 if($capture){$scope->capture_order($order,$data);}add_action('woocommerce_before_order_object_save',[$scope,'saving'],PHP_INT_MIN,2);add_action('woocommerce_new_order',[$scope,'bind'],PHP_INT_MAX,2);add_action('woocommerce_after_order_object_save',[$scope,'saved'],PHP_INT_MAX,2);
 return [$scope,$h,$storage,$db,$order,$store,$data];
}
if(defined('WL_BUY_NOW_ITEM_BOOTSTRAP_ONLY')&&WL_BUY_NOW_ITEM_BOOTSTRAP_ONLY){return;}
$cases=[];
$cases['finite copy retains native key order and scalar types without invoking serialization']=function(){
 $data=['second'=>['z'=>null,'a'=>false,2=>3.25],'first'=>'0',4=>7];
 $copy=\WPGraphQL\WooCommerce\Utils\Cart_Session_Checkout_Input::copy($data);owned_expect($copy===$data&&array_keys($copy)===['second','first',4]);$data['second']['a']=true;owned_expect($copy['second']['a']===false);
};
foreach(['reference','nested_reference','recursive','object','resource','nonfinite','depth','count','key','string'] as $bad){$cases['finite native input rejects '.$bad.' without object serialization']=function()use($bad){
 $calls=0;$data=['ok'=>'value'];$resource=null;
 switch($bad){
  case 'reference':$value='a';$data['ref']=&$value;break;
  case 'nested_reference':$value='a';$nested=['x'=>&$value];$data['nested']=$nested;break;
  case 'recursive':$data['self']=&$data;break;
  case 'object':$data['object']=new class($calls){private $calls;function __construct(&$calls){$this->calls=&$calls;}function __serialize(){++$this->calls;return [];} };break;
  case 'resource':$resource=fopen('php://memory','r+');$data['resource']=$resource;break;
  case 'nonfinite':$data['float']=INF;break;
  case 'depth':for($j=0;$j<18;$j++){$data=['child'=>$data];}break;
  case 'count':$data=array_fill(0,2049,'x');break;
  case 'key':$data=["bad\0key"=>'x'];break;
  case 'string':$data=['long'=>str_repeat('x',16385)];break;
 }
 try{owned_error(fn()=>\WPGraphQL\WooCommerce\Utils\Cart_Session_Checkout_Input::copy($data));owned_expect($calls===0);}finally{if(is_resource($resource)){fclose($resource);}}
};}
foreach(['extra','method','billing','key_order'] as $change){$cases['actual frozen create data '.$change.' rejects before first native save']=function()use($change){
 [$scope,$h,$storage,$db,$order,$store,$data]=buy_order_fixture(false);
 switch($change){case 'extra':$data['unexpected']='';break;case 'method':$data['payment_method']='cod';break;case 'billing':$data['billing_first_name']='changed';break;case 'key_order':$data=array_reverse($data,true);break;}
 $before=$db->ledger;owned_error(fn()=>$scope->capture_order($order,$data));owned_expect($store->writes===0&&$db->ledger===$before);owned_error(fn()=>$h->assert_session_ready());
};}
$cases['deferred attempt and fingerprint are present before actual first native save']=function(){[$s,$h,$storage,$db,$o,$store]=buy_order_fixture();owned_expect($store->writes===0&&$o->get_meta('_woonuxt_buy_now_fingerprint',true,'edit')===str_repeat('f',64));owned_expect($o->save()===91&&$store->durable['status']==='pending');$r=$storage->read_buy_now_attempt('11111111-1111-4111-8111-111111111111');owned_expect($r['phase']==='pending'&&$r['order_id']===91&&buy_order_prop($s,'saved'));$meta=array_column($store->durable['meta'],'value','key');owned_expect($meta['_woonuxt_deferred_payment']==='yes'&&$meta['_woonuxt_buy_now_attempt']===$r['owner']);};
function buy_order_prop($o,$name){return(new ReflectionProperty($o,$name))->getValue($o);}
foreach(['before-bind','after-bind'] as $phase){$cases['actual swallowed native save '.$phase.' cannot supply completion evidence']=function()use($phase){[$s,$h,$storage,$db,$o,$store]=buy_order_fixture();$store->fault=$phase;$id=$o->save();owned_expect($id===91&&!buy_order_prop($s,'saved'));$r=$storage->read_buy_now_attempt('11111111-1111-4111-8111-111111111111');owned_expect($r['phase']==='pending'&&$r['order_id']===($phase==='before-bind'?0:91));owned_error(fn()=>$s->finish_created($id));owned_expect($store->writes===1);};}
foreach(['total','owner','currency','method','status','metadata'] as $field){$cases['pre-save changed '.$field.' blocks native write']=function()use($field){[$s,$h,$storage,$db,$o,$store]=buy_order_fixture();match($field){'total'=>$o->set_total('6'),'owner'=>$o->set_customer_id(18),'currency'=>$o->set_currency('USD'),'method'=>$o->set_payment_method('other'),'status'=>$o->set_status('processing'),'metadata'=>$o->update_meta_data('_woonuxt_buy_now_fingerprint',str_repeat('a',64))};$o->save();owned_expect($store->writes===0);owned_error(fn()=>$h->assert_session_ready());};}
$cases['foreign or replacement object cannot reach new native save']=function(){[$s,$h,$storage,$db,$o,$store]=buy_order_fixture();$foreign=clone $o;owned_error(fn()=>$s->saving($foreign,$store));owned_expect($store->writes===0);};
$cases['bound attempt forbids another native save']=function(){[$s,$h,$storage,$db,$o,$store]=buy_order_fixture();$o->save();$o->save();owned_expect($store->writes===1);owned_error(fn()=>$h->assert_session_ready());};
$fail=[];foreach($cases as $name=>$case){try{$case();}catch(Throwable $e){$fail[]=$name;fwrite(STDERR,$name.': '.$e->getMessage().' '.$e->getTraceAsString()."\n");}}
echo json_encode(['suite'=>'buy-now-first-native-save','cases'=>count($cases),'failed'=>$fail,'php'=>PHP_VERSION,'limits'=>'Actual WC_Order/WC_Abstract_Order save, adapter and captured storage; controlled CPT callback/write, lifecycle and SQL/cache. Empty item groups deliberately isolate save evidence; full item/readback/native HTTP remains fixture acceptance.'])."\n";exit($fail?1:0);
