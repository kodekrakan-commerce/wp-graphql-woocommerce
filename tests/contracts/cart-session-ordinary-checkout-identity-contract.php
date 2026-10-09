<?php
require_once dirname(__DIR__,2).'/includes/utils/class-cart-session-checkout-input.php';
require_once dirname(__DIR__,2).'/includes/utils/class-cart-session-checkout-identity.php';
/** Genuine WC_Order/CPT wrapper/meta/item projection and ordinary storage.
 * Native insert/item completion, factory lookup, lifecycle/source admission and
 * cart/session are controlled. No native DB/HTTP/gateway acceptance. */
define('WL_ORDINARY_RECEIPT_BOOTSTRAP_ONLY',true);require __DIR__.'/cart-session-ordinary-checkout-receipt-contract.php';
require dirname(__DIR__,2).'/includes/utils/class-cart-session-ordinary-checkout.php';
require_once $wc.'/includes/class-wc-shipping-rate.php';
use WPGraphQL\WooCommerce\Utils\Cart_Session_Ordinary_Checkout;
final class OrdinaryIdentityCart {
 public bool $empty=false;public string $total='5';public array $coupons=[];public array $lines=[];public bool $deny_pricing=false;
 function is_empty(){return $this->empty;}function needs_payment(){return (float)$this->total>0;}
 function get_cart(){return $this->lines;}function get_fees(){if($this->deny_pricing){throw new RuntimeException('Unexpected pricing read');}return [];}function get_total(...$args){if($this->deny_pricing){throw new RuntimeException('Unexpected pricing read');}return $this->total;}
 function get_discount_total(){return '0';}function get_discount_tax(){return '0';}function get_shipping_total(){return '0';}function get_shipping_tax(){return '0';}function get_cart_contents_tax(){return 0;}function get_fee_tax(){return 0;}
 function get_cart_contents_taxes(){return [];}function get_shipping_taxes(){return [];}function get_fee_taxes(){return [];}
 function get_cart_hash(){return 'native-cart-hash';}function get_applied_coupons(){return $this->coupons;}
}
final class OrdinaryIdentityWC {public $session;public $cart;public $customer;public $checkout;public array $packages=[];function shipping(){return $this;}function get_packages(){return $this->packages;}}
function get_woocommerce_currency(){return 'EUR';}
function identity_fixture(string $total='5',bool $capture=true):array {
 [$storage,$db,$persisted,$old,$data]=ordinary_receipt_fixture(false,'stripe','pending',$total);$h=WC()->session;$site=new OrdinaryIdentityWC();$site->session=$h;$site->cart=$cart=new OrdinaryIdentityCart();$cart->total=$total;$site->customer=(object)['native_customer'=>17];$site->checkout=(object)['native_checkout'=>true];HandlerContractBoundary::$woocommerce=$site;
 save_property($h,'owned_storage',$storage);$h->set('cart',[]);$h->set('chosen_shipping_methods',[]);
 $scope=new Cart_Session_Ordinary_Checkout($h,$storage,$h->get_owned_lifecycle());save_property($h,'ordinary_checkout',$scope);
 $args=['payment_method'=>'stripe','order_comments'=>'native-note'];$scope->admit($args);$scope->prepare($args);$scope->reserve(['cart'=>serialize([])]);
 $order=clone $persisted;$order->set_id(0);$order->init_meta_data([]);$order->apply_changes();if($capture){$scope->capture($order,$args);}
 $GLOBALS['ordinary_clone_readback']=true;return [$scope,$h,$storage,$db,$order,$cart,$args];
}
/** Controlled native-insert acknowledgment followed by actual owner CAS/meta proof. */
function identity_bind($scope,$db,$order,bool $after=true):array {
 $scope->saving($order,$order->get_data_store());$order->set_id(91);$rows=[];foreach($order->get_meta_data() as $i=>$meta){$rows[]=(object)['meta_id'=>$i+1,'meta_key'=>$meta->key,'meta_value'=>$meta->value];}$order->init_meta_data($rows);$order->apply_changes();$GLOBALS['ordinary_native_meta']=$rows;$GLOBALS['ordinary_native_order']=$order;
 $scope->bind(91,$order);if($after){$scope->saved($order,$order->get_data_store());}return $rows;
}
final class OrdinaryReceiptMagicObject {function __wakeup(){++$GLOBALS['receipt_unserialize_calls'];}}
if(!function_exists('esc_html')){function esc_html($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}}
require_once $gql.'/src/Utils/InstrumentSchema.php';
$cases=[];
foreach(['extra','method','note','key_order'] as $change){$cases['native ordinary create input '.$change.' rejects before first save']=function()use($change){
 [$scope,$h,$storage,$db,$order,$cart,$data]=identity_fixture('5',false);$before=$db->ledger;
 switch($change){case 'extra':$data['unexpected']='';break;case 'method':$data['payment_method']='cod';break;case 'note':$data['order_comments']='changed';break;case 'key_order':$data=array_reverse($data,true);break;}
 owned_error(fn()=>$scope->capture($order,$data));owned_expect($db->ledger===$before&&$order->get_id()===0);owned_error(fn()=>$h->assert_session_ready());
};}
$cases['canonical zero fence and protected UUID exist before controlled native insert']=function(){[$s,$h,$storage,$db,$o]=identity_fixture();$r=$storage->read_ordinary_checkout_attempt();owned_expect($r['phase']==='pending'&&$r['order_id']===0&&$o->get_id()===0&&$o->get_meta('_wl_checkout_operation_uuid',true,'edit')===$r['operation_uuid']);};
$cases['bound ID alone without after-save evidence cannot supply created order']=function(){[$s,$h,$storage,$db,$o]=identity_fixture();identity_bind($s,$db,$o,false);owned_error(fn()=>$s->created(91));owned_expect($storage->read_ordinary_checkout_attempt()['order_id']===91);};
$cases['completed source save and distinct native readback retain original receiver']=function(){[$s,$h,$storage,$db,$o]=identity_fixture();identity_bind($s,$db,$o);owned_expect($s->created(91)===$o&&$s->fresh_readback()!==$o&&$storage->read_ordinary_checkout_attempt()['phase']==='pending');};
foreach(['total','owner','currency','payment','uuid','store','replacement','reentry'] as $change){$cases['before-save '.$change.' cannot reach native insert']=function()use($change){[$s,$h,$storage,$db,$o]=identity_fixture();$store=$o->get_data_store();switch($change){case 'total':$o->set_total('6');break;case 'owner':$o->set_customer_id(18);break;case 'currency':$o->set_currency('USD');break;case 'payment':$o->set_payment_method('cod');break;case 'uuid':$o->update_meta_data('_wl_checkout_operation_uuid','other');break;case 'store':$store=clone $store;break;case 'replacement':$o=clone $o;break;case 'reentry':$s->saving($o,$store);break;}owned_error(fn()=>$s->saving($o,$store));owned_expect($storage->read_ordinary_checkout_attempt()['order_id']===0);};}
$cases['actual native swallowed resave guard failure retains durable canonical ID']=function(){[$s,$h,$storage,$db,$o]=identity_fixture();identity_bind($s,$db,$o);$s->created(91);add_action('woocommerce_before_order_object_save',[$s,'saving'],PHP_INT_MIN,2);owned_expect($o->save()===91);owned_error(fn()=>$h->assert_session_ready());owned_expect($storage->read_ordinary_checkout_attempt()['order_id']===91);};
$cases['readback must be a distinct object even with matching native facts']=function(){[$s,$h,$storage,$db,$o]=identity_fixture();identity_bind($s,$db,$o);$GLOBALS['ordinary_clone_readback']=false;owned_error(fn()=>$s->created(91));};
$cases['protected persisted missing metadata IDs cannot complete']=function(){[$s,$h,$storage,$db,$o]=identity_fixture();identity_bind($s,$db,$o);$GLOBALS['ordinary_native_meta'][0]->meta_id=0;owned_error(fn()=>$s->created(91));};
$cases['exact captured metadata phase requires exactly one new completed save']=function(){[$s,$h,$storage,$db,$o]=identity_fixture();identity_bind($s,$db,$o);$s->created(91);$s->begin_phase('meta',$o);owned_error(fn()=>$s->finish_meta($o));};
$cases['metadata phase can acknowledge one captured save without replacing order']=function(){[$s,$h,$storage,$db,$o]=identity_fixture();identity_bind($s,$db,$o);$s->created(91);$s->begin_phase('meta',$o);$s->saving($o,$o->get_data_store());$s->saved($o,$o->get_data_store());$s->finish_meta($o);owned_expect($s->created(91)===$o);};
function identity_pending_state($h,$storage,$db):void {
 $record=$storage->read_ordinary_checkout_attempt();
 $data=['cart'=>serialize([]),'order_awaiting_payment'=>$h->get('order_awaiting_payment'),'wl_checkout_summary_orders'=>serialize($h->get('wl_checkout_summary_orders',[]))];
 $db->rows['17']=['bytes'=>serialize($data),'expiry'=>time()+1000];
 save_property($h,'ordinary_pending',$record);save_property($h,'ordinary_pending_snapshot',$storage->ordinary_recovery_snapshot($record));
}
function identity_deferred($scope,$h,$order):void {
 $scope->created(91);$scope->begin_phase('deferred',$order);$GLOBALS['ordinary_native_meta'][]=(object)['meta_id'=>4,'meta_key'=>'_woonuxt_deferred_payment','meta_value'=>'yes'];$order->init_meta_data($GLOBALS['ordinary_native_meta']);$scope->finish_payment($order,['result'=>'pending','redirect'=>'']);$h->set('order_awaiting_payment',91);$h->set('wl_checkout_summary_orders',[91=>hash('sha256',$order->get_order_key('edit'))]);
}
$cases['non-retired deferred response preserves pending fence and original cart']=function(){[$s,$h,$storage,$db,$o,$cart]=identity_fixture();identity_bind($s,$db,$o);identity_deferred($s,$h,$o);$s->succeeded($o,['result'=>'pending','redirect'=>'']);$s->complete(['cart'=>[1],'order_awaiting_payment'=>91,'wl_checkout_summary_orders'=>[91=>hash('sha256',$o->get_order_key('edit'))]],time()+1000);owned_expect(!$s->completed()&&!$cart->empty&&$storage->read_ordinary_checkout_attempt()['phase']==='pending');};
$cases['retired deferred completion commits exact receipt/session and complete fence']=function(){[$s,$h,$storage,$db,$o,$cart]=identity_fixture();identity_bind($s,$db,$o);identity_deferred($s,$h,$o);$s->succeeded($o,['result'=>'pending','redirect'=>'']);$cart->empty=true;$data=['wl_checkout_summary_orders'=>[91=>hash('sha256',$o->get_order_key('edit'))]];$s->complete($data,time()+1000);owned_expect($s->completed()&&$storage->read_ordinary_checkout_attempt()['phase']==='complete'&&$db->rows['17']['bytes']===serialize($data));};
$cases['verified pending deferred recovery reads same canonical ID without any write']=function(){[$s,$h,$storage,$db,$o,$cart,$args]=identity_fixture();identity_bind($s,$db,$o);identity_deferred($s,$h,$o);identity_pending_state($h,$storage,$db);$fresh=new Cart_Session_Ordinary_Checkout($h,$storage,$h->get_owned_lifecycle());save_property($h,'ordinary_checkout',$fresh);$fresh->admit($args);$commands=$db->commands;$r=$fresh->recover();owned_expect($r!==$o&&$r->get_id()===91&&$db->commands===$commands);};
foreach(['zero','unknown','fingerprint','receipt','awaiting','paid'] as $bad){$cases['pending '.$bad.' holds without creation or payment replay']=function()use($bad){[$s,$h,$storage,$db,$o,$cart,$args]=identity_fixture();if($bad!=='zero'){identity_bind($s,$db,$o);if($bad!=='unknown'){identity_deferred($s,$h,$o);}}if($bad==='receipt'){$h->set('wl_checkout_summary_orders',[]);}if($bad==='awaiting'){$h->set('order_awaiting_payment',0);}if($bad==='paid'){$o->set_status('processing');}if($bad==='fingerprint'){$args['order_comments']='changed';}identity_pending_state($h,$storage,$db);$fresh=new Cart_Session_Ordinary_Checkout($h,$storage,$h->get_owned_lifecycle());save_property($h,'ordinary_checkout',$fresh);$fresh->admit($args);$commands=$db->commands;owned_error(fn()=>$fresh->recover());owned_expect($commands===$db->commands);};}
$cases['non-Stripe payable prepare holds before reservation']=function(){[$s,$h,$storage,$db,$o,$cart,$args]=identity_fixture();identity_pending_state($h,$storage,$db);$fresh=new Cart_Session_Ordinary_Checkout($h,$storage,$h->get_owned_lifecycle());save_property($h,'ordinary_checkout',$fresh);$args['payment_method']='cod';$commands=$db->commands;$fresh->admit($args);owned_error(fn()=>$fresh->prepare($args));owned_expect($commands===$db->commands);};
$cases['selected Packlink rate holds before reservation until operation adapter exists']=function(){[$s,$h,$storage,$db,$o,$cart,$args]=identity_fixture();$rate=new WC_Shipping_Rate('packlink_shipping_method:7','Carrier',4,[],'packlink_shipping_method',7);WC()->packages=[0=>['rates'=>[$rate->get_id()=>$rate]]];$h->set('chosen_shipping_methods',[$rate->get_id()]);identity_pending_state($h,$storage,$db);$fresh=new Cart_Session_Ordinary_Checkout($h,$storage,$h->get_owned_lifecycle());save_property($h,'ordinary_checkout',$fresh);$commands=$db->commands;$fresh->admit($args);owned_error(fn()=>$fresh->prepare($args));owned_expect($commands===$db->commands);};
$cases['free completion requires fresh paid native state and exactly one save acknowledgment']=function(){[$s,$h,$storage,$db,$o,$cart]=identity_fixture('0');identity_bind($s,$db,$o);$s->created(91);$s->begin_phase('free',$o);$o->set_status('completed');$o->set_date_paid(time());$s->saving($o,$o->get_data_store());$o->apply_changes();$s->saved($o,$o->get_data_store());$s->finish_payment($o,['result'=>'success','redirect'=>'']);$cart->empty=true;$h->set('wl_checkout_summary_orders',[91=>hash('sha256',$o->get_order_key('edit'))]);$s->succeeded($o,['result'=>'success','redirect'=>'']);$s->complete(['wl_checkout_summary_orders'=>[91=>hash('sha256',$o->get_order_key('edit'))]],time()+1000);owned_expect($s->completed());};
$cases['native swallowed free save cannot reuse initial saved acknowledgment']=function(){[$s,$h,$storage,$db,$o]=identity_fixture('0');identity_bind($s,$db,$o);$s->created(91);$s->begin_phase('free',$o);add_action('woocommerce_before_order_object_save',[$s,'saving'],PHP_INT_MIN,2);add_action('woocommerce_before_order_object_save',static function(){throw new Exception('Controlled post-guard native payment-save failure.');},10,0);owned_expect($o->payment_complete()===true);owned_error(fn()=>$s->finish_payment($o,['result'=>'success','redirect'=>'']));owned_expect($storage->read_ordinary_checkout_attempt()['phase']==='pending');};
$cases['actual serialized native receipt value completes while preserving raw session bytes']=function(){
 [$s,$h,$storage,$db,$o,$cart]=identity_fixture();identity_bind($s,$db,$o);identity_deferred($s,$h,$o);$s->succeeded($o,['result'=>'pending','redirect'=>'']);$cart->empty=true;
 $data=['wl_checkout_summary_orders'=>serialize([91=>hash('sha256',$o->get_order_key('edit'))])];$s->complete($data,time()+1000);
 owned_expect($s->completed()&&$storage->read_ordinary_checkout_attempt()['phase']==='complete'&&$db->rows['17']['bytes']===serialize($data));
};
foreach(['malformed','trailing','object','nested_object','invalid_id','invalid_hash','capacity'] as $bad){$cases['raw native receipt '.$bad.' rejects before terminal commit']=function()use($bad){
 [$s,$h,$storage,$db,$o,$cart]=identity_fixture();identity_bind($s,$db,$o);identity_deferred($s,$h,$o);$s->succeeded($o,['result'=>'pending','redirect'=>'']);$cart->empty=true;
 $GLOBALS['receipt_unserialize_calls']=0;$object=new OrdinaryReceiptMagicObject();
 $raw=match($bad){'malformed'=>'a:1:{broken','trailing'=>serialize([91=>hash('sha256',$o->get_order_key('edit'))]).'extra','object'=>serialize($object),'nested_object'=>serialize([91=>hash('sha256',$o->get_order_key('edit')),92=>$object]),'invalid_id'=>serialize([0=>hash('sha256',$o->get_order_key('edit'))]),'invalid_hash'=>serialize([91=>hash('sha256',$o->get_order_key('edit')),92=>'invalid']),'capacity'=>serialize(array_fill(80,11,hash('sha256',$o->get_order_key('edit'))))};
 $before=$db->ledger;$rows=$db->rows;owned_error(fn()=>$s->complete(['wl_checkout_summary_orders'=>$raw],time()+1000));owned_expect($db->ledger===$before&&$db->rows===$rows&&$GLOBALS['receipt_unserialize_calls']===0);
};}
$cases['post-response receipt drift cannot commit complete fence']=function(){[$s,$h,$storage,$db,$o,$cart]=identity_fixture();identity_bind($s,$db,$o);identity_deferred($s,$h,$o);$s->succeeded($o,['result'=>'pending','redirect'=>'']);$cart->empty=true;$commands=$db->commands;owned_error(fn()=>$s->complete([],time()+1000));owned_expect($commands===$db->commands&&$storage->read_ordinary_checkout_attempt()['phase']==='pending');};
$cases['schema2 retry ignores changed present cart price and preserves original token expiry bytes']=function(){
 [$s,$h,$storage,$db,$o,$cart,$args]=identity_fixture();identity_bind($s,$db,$o);identity_deferred($s,$h,$o);identity_pending_state($h,$storage,$db);
 $before=$db->rows;$commands=$db->commands;$token=(new ReflectionProperty($h,'admitted_token'))->getValue($h);$cart->total='999';$cart->deny_pricing=true;
 $fresh=new Cart_Session_Ordinary_Checkout($h,$storage,$h->get_owned_lifecycle());save_property($h,'ordinary_checkout',$fresh);$fresh->admit($args);owned_expect($fresh->recover()->get_id()===91&&$fresh->read_only_recovery());
 owned_expect((new ReflectionProperty($h,'pending_expiration_update'))->getValue($h)===null&&(new ReflectionProperty($h,'_session_expiration'))->getValue($h)===$before['17']['expiry']);
 $h->prepare_session_token();$h->complete_session_preparation();owned_expect((new ReflectionProperty($h,'prepared_token'))->getValue($h)===$token&&$db->rows===$before&&$db->commands===$commands);
};
$cases['schema1 pending retry preserves old record and refuses without receipt synthesis']=function(){
 [$s,$h,$storage,$db,$o,$cart,$args]=identity_fixture();identity_bind($s,$db,$o);identity_deferred($s,$h,$o);$r=$storage->read_ordinary_checkout_attempt();$r['schema']=1;unset($r['input_sha256'],$r['cart_identity_sha256']);$db->ledger[$r['owner']]['value']=json_encode($r,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);identity_pending_state($h,$storage,$db);
 $before=$db->ledger;$rows=$db->rows;$commands=$db->commands;$fresh=new Cart_Session_Ordinary_Checkout($h,$storage,$h->get_owned_lifecycle());save_property($h,'ordinary_checkout',$fresh);$fresh->admit($args);owned_error(fn()=>$fresh->recover());owned_expect($before===$db->ledger&&$rows===$db->rows&&$commands===$db->commands);
};
foreach(['quantity','options','coupon','input_order'] as $bad){$cases['schema2 changed '.$bad.' refuses with byte exact prior state']=function()use($bad){
 [$s,$h,$storage,$db,$o,$cart,$args]=identity_fixture();identity_bind($s,$db,$o);identity_deferred($s,$h,$o);identity_pending_state($h,$storage,$db);
 if($bad==='input_order'){$args=array_reverse($args,true);}else{$raw=unserialize($db->rows['17']['bytes'],['allowed_classes'=>false]);if($bad==='coupon'){$raw['applied_coupons']=serialize(['changed']);}else{$raw['cart']=serialize(['selected'=>['product_id'=>10,'variation_id'=>0,'quantity'=>$bad==='quantity'?2:1,'variation'=>[],'selection'=>$bad==='options'?'changed':'original']]);}$db->rows['17']['bytes']=serialize($raw);save_property($h,'ordinary_pending_snapshot',$storage->ordinary_recovery_snapshot($storage->read_ordinary_checkout_attempt()));}
 $before=$db->ledger;$rows=$db->rows;$commands=$db->commands;$fresh=new Cart_Session_Ordinary_Checkout($h,$storage,$h->get_owned_lifecycle());save_property($h,'ordinary_checkout',$fresh);$fresh->admit($args);owned_error(fn()=>$fresh->recover());owned_expect($before===$db->ledger&&$rows===$db->rows&&$commands===$db->commands);
};}
$cases['pure identity excludes calculated line facts and preserves typed ordered selections']=function(){
 $class=\WPGraphQL\WooCommerce\Utils\Cart_Session_Checkout_Identity::class;$line=['product_id'=>10,'variation_id'=>0,'quantity'=>1,'variation'=>[],'selection'=>['colour'=>'red'],'line_total'=>'5','data_hash'=>'old'];$hash=$class::cart(['key'=>$line],['coupon']);$line['line_total']='999';$line['data_hash']='new';owned_expect($class::cart(['key'=>$line],['coupon'])===$hash);
 $line['selection']['colour']='blue';owned_expect($class::cart(['key'=>$line],['coupon'])!==$hash);
 owned_expect($class::input(['a'=>1])!==$class::input(['a'=>1.0])&&$class::input(['a'=>0.0])!==$class::input(['a'=>-0.0])&&$class::input(['a'=>1,'b'=>2])!==$class::input(['b'=>2,'a'=>1]));
};
foreach(['object','reference','nonfinite','derived_object','cart_reference'] as $bad){$cases['pure selection '.$bad.' refuses without magic invocation']=function()use($bad){
 $class=\WPGraphQL\WooCommerce\Utils\Cart_Session_Checkout_Identity::class;$line=['product_id'=>10,'variation_id'=>0,'quantity'=>1,'variation'=>[]];$calls=0;$object=new class($calls){private $calls;function __construct(&$calls){$this->calls=&$calls;}function __serialize(){++$this->calls;return [];}};
 if($bad==='object'){$line['selection']=$object;}elseif($bad==='derived_object'){$line['line_total']=$object;}elseif($bad==='reference'){$selection='red';$line['selection']=&$selection;}elseif($bad==='nonfinite'){$line['selection']=INF;}
 $cart=['key'=>$line];if($bad==='cart_reference'){$cart['key']=&$line;}owned_error(fn()=>$class::cart($cart,[]));owned_expect($calls===0);
};}
$cases['read-only recovery finalization cannot complete or persist even if an in-memory cart is emptied']=function(){
 [$s,$h,$storage,$db,$o,$cart,$args]=identity_fixture();identity_bind($s,$db,$o);identity_deferred($s,$h,$o);identity_pending_state($h,$storage,$db);$fresh=new Cart_Session_Ordinary_Checkout($h,$storage,$h->get_owned_lifecycle());save_property($h,'ordinary_checkout',$fresh);$fresh->admit($args);$recovered=$fresh->recover();$fresh->succeeded($recovered,['result'=>'pending','redirect'=>'']);$before=$db->rows;$ledger=$db->ledger;$commands=$db->commands;$cart->empty=true;
 $fresh->complete(['wl_checkout_summary_orders'=>serialize($h->get('wl_checkout_summary_orders'))],time()+9999);owned_expect(!$fresh->completed()&&$before===$db->rows&&$ledger===$db->ledger&&$commands===$db->commands);
};
/** Actual InstrumentSchema/Executor/coordinator/handler composition. Native
 * origin/SQL/insert are still the declared controlled fixture boundaries. */
function identity_execute_pending($h,callable $resolver,string $query){
 $schema=\GraphQL\Utils\BuildSchema::build('input CheckoutInput { note:String } type Customer { sessionToken:String } type Result { orderId:Int customer:Customer } type Query { ok:Boolean } type Mutation { checkout(input:CheckoutInput):Result }');
 $schema->getMutationType()->getField('checkout')->resolveFn=$resolver;$schema->getType('Customer')->getField('sessionToken')->resolveFn=static fn()=>$h->build_customer_token();
 foreach($schema->getTypeMap() as $type){if($type instanceof \GraphQL\Type\Definition\ObjectType&&!str_starts_with($type->name,'__')){\WPGraphQL\Utils\InstrumentSchema::instrument_resolvers($type,$type->name);}}
 $context=(new ReflectionClass(\WPGraphQL\AppContext::class))->newInstanceWithoutConstructor();return \GraphQL\GraphQL::executeQuery($schema,$query,null,$context)->toArray();
}
$cases['actual coordinator defers renewal then prepares selected original token after recovery']=function(){
 [$s,$h,$storage,$db,$o,$cart,$args]=identity_fixture();identity_bind($s,$db,$o);identity_deferred($s,$h,$o);identity_pending_state($h,$storage,$db);save_property($h,'pending_expiration_update',time()+9999);$h->set_customer_session_token(true);
 $before=$db->rows;$ledger=$db->ledger;$commands=$db->commands;$writes=HandlerContractBoundary::count(['timestamp-write']);$token=(new ReflectionProperty($h,'admitted_token'))->getValue($h);$entered=false;
 $result=identity_execute_pending($h,static function()use($h,$storage,$db,$before,$commands,$args,&$entered){$entered=true;owned_expect($db->rows===$before&&$commands===$db->commands&&!(new ReflectionProperty($h,'token_prepared'))->getValue($h));$fresh=new Cart_Session_Ordinary_Checkout($h,$storage,$h->get_owned_lifecycle());save_property($h,'ordinary_checkout',$fresh);$fresh->admit($args);$order=$fresh->recover();return ['orderId'=>$order->get_id(),'customer'=>[]];},'mutation { checkout(input:{}) { orderId customer { sessionToken } } }');
 owned_expect($entered&&empty($result['errors'])&&$result['data']['checkout']['orderId']===91&&$result['data']['checkout']['customer']['sessionToken']===$token&&$h->add_prepared_session_header([])['woocommerce-session']===$token&&$db->rows===$before&&$ledger===$db->ledger&&$commands===$db->commands&&HandlerContractBoundary::count(['timestamp-write'])===$writes);
};
foreach(['input','schema1','missing_receipt'] as $bad){$cases['actual coordinator '.$bad.' rejection cannot update expiry or publish token']=function()use($bad){
 [$s,$h,$storage,$db,$o,$cart,$args]=identity_fixture();identity_bind($s,$db,$o);identity_deferred($s,$h,$o);if($bad==='schema1'){$r=$storage->read_ordinary_checkout_attempt();$r['schema']=1;unset($r['input_sha256'],$r['cart_identity_sha256']);$db->ledger[$r['owner']]['value']=json_encode($r,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);}if($bad==='missing_receipt'){$h->set('wl_checkout_summary_orders',[]);}identity_pending_state($h,$storage,$db);if($bad==='input'){$args['order_comments']='changed';}save_property($h,'pending_expiration_update',time()+9999);$before=$db->rows;$ledger=$db->ledger;$commands=$db->commands;$writes=HandlerContractBoundary::count(['timestamp-write']);
 $result=identity_execute_pending($h,static function()use($h,$storage,$args){$fresh=new Cart_Session_Ordinary_Checkout($h,$storage,$h->get_owned_lifecycle());save_property($h,'ordinary_checkout',$fresh);$fresh->admit($args);$order=$fresh->recover();return ['orderId'=>$order->get_id(),'customer'=>[]];},'mutation { checkout(input:{}) { orderId customer { sessionToken } } }');
 owned_expect(!empty($result['errors'])&&$result['data']['checkout']===null&&$h->add_prepared_session_header([])===[]&&$db->rows===$before&&$ledger===$db->ledger&&$commands===$db->commands&&HandlerContractBoundary::count(['timestamp-write'])===$writes);
};}
$fail=[];foreach($cases as $name=>$case){try{$case();}catch(Throwable $e){$fail[]=$name;fwrite(STDERR,$name.': '.get_class($e).' '.$e->getMessage().' '.$e->getFile().':'.$e->getLine()."\n");}}echo json_encode(['suite'=>'ordinary-checkout-native-identity','cases'=>count($cases),'failed'=>$fail,'php'=>PHP_VERSION,'limits'=>'Actual WC_Order/CPT wrapper/meta/read/shared item proof/storage; controlled native insert/item completion/factory/cart/lifecycle/SQL/cache. Two negatives invoke native swallowed save; positive native creation/free/gateway/HTTP require root integration.'])."\n";exit($fail?1:0);
