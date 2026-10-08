<?php
/** Real graphql-php/InstrumentSchema/WPMutationType and operation guard.
 * The three named purchase entry functions, handler/source/registry/SQL boundaries
 * are controlled; this stops before any cart or order work. */
error_reporting(E_ALL);ini_set('display_errors','0');ini_set('log_errors','0');
$gql=rtrim(getenv('WL_WPGRAPHQL_SOURCE')?:'','/');$owner=dirname(__DIR__,2);
require dirname(__DIR__).'/modernization/session-operation/bootstrap.php';require $gql.'/vendor/autoload.php';require $gql.'/src/Utils/InstrumentSchema.php';require $gql.'/src/Type/WPMutationType.php';require $owner.'/includes/utils/class-cart-session-error.php';require $owner.'/includes/utils/class-cart-session-operation.php';
use WPGraphQL\WooCommerce\Utils\Cart_Session_Operation;use WPGraphQL\WooCommerce\Utils\Cart_Session_Error;use GraphQL\GraphQL;use GraphQL\Utils\BuildSchema;use GraphQL\Type\Definition\ObjectType;
final class BuyOriginHandler {
 public array $calls=[]; public function is_graphql_session(){return true;}public function assert_session_ready(){if($GLOBALS['buy_source_failed']??false){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}}
 public function assert_checkout_origin_boundary(){if($GLOBALS['buy_registry_changed']??false){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}}
 public function qualify_buy_now_entry($entry){$this->calls[]='pin';if($GLOBALS['buy_source_failed']??false){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}}
 public function reject_cart_operation(){$this->calls[]='reject';}public function prepare_session_token(){$this->calls[]='prepared';}public function complete_session_preparation(){}public function prepare_customer_session_token(){}public function detach_for_auth(){$this->calls[]='detached';}public function is_auth_detached(){return false;}
}
function woonuxt_quote_buy_now($input,$ctx=null,$info=null){return buy_origin_entry(__FUNCTION__,$input,$ctx,$info);}
function woonuxt_create_buy_now_order($input,$ctx=null,$info=null){return buy_origin_entry(__FUNCTION__,$input,$ctx,$info);}
function woonuxt_resume_buy_now_order($input,$ctx=null,$info=null){return buy_origin_entry(__FUNCTION__,$input,$ctx,$info);}
function buy_origin_entry($entry,$input,$ctx,$info){
 $g=$GLOBALS['buy_guard'];$case=$GLOBALS['buy_case'];
 if($case==='input-drift'){$input['clientMutationId']='later';}if($case==='context-drift'){$ctx=new \WPGraphQL\AppContext();}if($case==='info-drift'){$info=clone $info;}if($case==='identity-drift'){$GLOBALS['op_user']=23;}
 if($case==='operation-drift'){$info->operation=clone $info->operation;}if($case==='schema-drift'){$info->schema=clone $info->schema;}if($case==='path-drift'){$info->path=['changed'];}
 if($case==='entry-source-drift'){$GLOBALS['buy_source_failed']=true;}if($case==='entry-registry-drift'){$GLOBALS['buy_registry_changed']=true;}
 $GLOBALS['buy_info']=$info;$GLOBALS['buy_ctx']=$ctx;$g->enter_buy_now($entry,$input,$ctx,$info);
 try {if($case==='reentry'){$g->enter_buy_now($entry,$input,$ctx,$info);}if($case==='throw') {throw new \GraphQL\Error\UserError('Controlled quote exception.');}$GLOBALS['buy_effects']++;return ['success'=>true];}
 finally{$g->leave_buy_now();}
}
function buy_origin_fixture($case,$field='quoteBuyNow'){
 $GLOBALS['op_hooks']=[];$GLOBALS['op_user']=0;$GLOBALS['buy_effects']=0;$GLOBALS['buy_case']=$case;$GLOBALS['buy_source_failed']=false;$GLOBALS['buy_registry_changed']=false;$GLOBALS['buy_info']=null;
 $h=new BuyOriginHandler();$g=new Cart_Session_Operation($h);$GLOBALS['buy_guard']=$g;
 $schema=BuildSchema::build('input Purchase { clientMutationId:String } type Payload { success:Boolean } type Query { ok:Boolean } type Mutation { quoteBuyNow(input:Purchase!):Payload createBuyNowOrder(input:Purchase!):Payload resumeBuyNowOrder(input:Purchase!):Payload addToCart(input:Purchase!):Payload }');
 foreach(['quoteBuyNow'=>'woonuxt_quote_buy_now','createBuyNowOrder'=>'woonuxt_create_buy_now_order','resumeBuyNowOrder'=>'woonuxt_resume_buy_now_order','addToCart'=>static fn()=>['success'=>true]] as $name=>$entry){
  $m=(new ReflectionClass(\WPGraphQL\Type\WPMutationType::class))->newInstanceWithoutConstructor();(new ReflectionProperty($m,'mutation_name'))->setValue($m,$name);(new ReflectionProperty($m,'config'))->setValue($m,['mutateAndGetPayload'=>$entry]);$schema->getMutationType()->getField($name)->resolveFn=(new ReflectionMethod($m,'get_resolver'))->invoke($m);if($name===$field){$GLOBALS['buy_receiver']=$m;}
 }
 add_filter('graphql_pre_mutate_and_get_payload',function($pre,$name,$entry,$input,$ctx,$info)use($case){
  if($case==='nonnull-pre'){return ['success'=>true];}if($case==='source-drift'){$GLOBALS['buy_source_failed']=true;}if($case==='registry-drift'){$GLOBALS['buy_registry_changed']=true;}
  if($case==='replaced-entry'){(new ReflectionProperty($GLOBALS['buy_receiver'],'config'))->setValue($GLOBALS['buy_receiver'],['mutateAndGetPayload'=>static function(){$GLOBALS['buy_effects']++;return ['success'=>true];}]);}
  return $pre;
 },10,6);
 if($case==='replaced-resolver'){$schema->getMutationType()->getField($field)->resolveFn=static function(){$GLOBALS['buy_effects']++;return ['success'=>true];};}
 foreach($schema->getTypeMap() as $type){if($type instanceof ObjectType&&0!==strpos($type->name,'__')){\WPGraphQL\Utils\InstrumentSchema::instrument_resolvers($type,$type->name);}}
 return [$schema,$h,$g];
}
$cases=[];
foreach(['quoteBuyNow','createBuyNowOrder','resumeBuyNowOrder'] as $field){$cases[$field]=[$field,'mutation { '.$field.'(input:{}){success} __typename }',null,1];}
foreach(['nonnull-pre','replaced-entry','replaced-resolver','input-drift','context-drift','info-drift','identity-drift','operation-drift','schema-drift','path-drift','reentry'] as $case){$cases[$case]=['quoteBuyNow','mutation { quoteBuyNow(input:{}){success} }','WL_CART_SESSION_TRANSITION_INVALID',0];}
foreach(['source-drift','entry-source-drift','registry-drift','entry-registry-drift'] as $case){$cases[$case]=['quoteBuyNow','mutation { quoteBuyNow(input:{}){success} }','WL_CART_SESSION_UNAVAILABLE',0];}
$cases['mixed']=['quoteBuyNow','mutation { quoteBuyNow(input:{}){success} addToCart(input:{}){success} }','WL_CART_SESSION_TRANSITION_INVALID',0];
$cases['two-aliases']=['quoteBuyNow','mutation { first:quoteBuyNow(input:{}){success} second:quoteBuyNow(input:{}){success} }','WL_CART_SESSION_TRANSITION_INVALID',0];
$cases['merged-alias']=['quoteBuyNow','mutation { first:quoteBuyNow(input:{}){success} first:quoteBuyNow(input:{}){success} }','WL_CART_SESSION_TRANSITION_INVALID',0];
$cases['throw']=['quoteBuyNow','mutation { quoteBuyNow(input:{}){success} }','ordinary',0];
$failed=[];
foreach($cases as $case=>[$field,$query,$expected,$effects]){try{[$schema,$h,$g]=buy_origin_fixture($case,$field);$r=GraphQL::executeQuery($schema,$query,null,new \WPGraphQL\AppContext())->toArray();$codes=array_map(fn($e)=>$e['extensions']['code']??'ordinary',$r['errors']??[]);if(($expected===null?$codes!==[]:!in_array($expected,$codes,true))||$GLOBALS['buy_effects']!==$effects||in_array('detached',$h->calls,true)){throw new RuntimeException('Origin invariant failed: '.json_encode($codes));}
 if($expected===null){try{woonuxt_quote_buy_now([],$GLOBALS['buy_ctx'],$GLOBALS['buy_info']);throw new RuntimeException('Replay accepted.');}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Transition_Error $e){}}
 }catch(Throwable $e){$failed[]=$case;fwrite(STDERR,$case.': '.$e->getMessage()."\n");}}
// Direct invocation has no captured native root; no purchase effects may run.
[$schema,$h,$g]=buy_origin_fixture('direct');try{woonuxt_quote_buy_now([],new \WPGraphQL\AppContext(),null);$failed[]='direct';}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Transition_Error $e){}
echo json_encode(['suite'=>'buy-now-native-origin','cases'=>count($cases)+1,'failed'=>$failed,'php'=>PHP_VERSION,'limits'=>'Actual GraphQL executor, native WPMutationType resolver, instrumentation and operation guard. Named Settings entry functions and handler/source/registry are controlled stops; no cart/order/HTTP acceptance.'])."\n";exit($failed?1:0);
