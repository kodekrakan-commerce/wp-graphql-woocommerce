<?php
namespace WPGraphQL\WooCommerce\Utils {
 /** Controlled handler/storage stop; actual mutation factory and operation used. */
 class QL_Session_Handler {
  public array $calls=[];public $guard;
  function is_graphql_session(){return true;}function assert_session_ready(){if($GLOBALS['claim_drift']){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}}
  function assert_checkout_origin_boundary(){$this->assert_session_ready();}function qualify_login_claim_boundary(){$this->assert_session_ready();}
  function reject_cart_operation(){$this->calls[]='reject';}function prepare_session_token(){$this->calls[]='prepare';}function complete_session_preparation(){}function prepare_customer_session_token(){}function detach_for_auth(){$this->calls[]='detach';}function is_auth_detached(){return false;}
  function prepare_login_claim($input,$ctx,$info):array {
   $case=$GLOBALS['claim_case'];if($case==='input-drift'){$input['accountRevision']='different';}if($case==='context-drift'){$ctx=clone $ctx;}if($case==='info-drift'){$info=clone $info;}if($case==='identity-drift'){$GLOBALS['op_user']=17;}
   $this->guard->enter_claim_preparation($input,$ctx,$info);if($case==='reentry'){$this->guard->enter_claim_preparation($input,$ctx,$info);}
   ++$GLOBALS['claim_effects'];$this->guard->finish_claim_preparation();return ['claimToken'=>str_repeat('a',43),'accountRevision'=>$input['accountRevision'],'expiresAt'=>time()+600];
  }
 }
}
namespace {
 error_reporting(E_ALL);ini_set('display_errors','0');ini_set('log_errors','0');
 $gql=rtrim(getenv('WL_WPGRAPHQL_SOURCE')?:'','/');$owner=dirname(__DIR__,2);
 require dirname(__DIR__).'/modernization/session-operation/bootstrap.php';require $gql.'/vendor/autoload.php';require $gql.'/src/Utils/InstrumentSchema.php';require $gql.'/src/Type/WPMutationType.php';require $owner.'/includes/utils/class-cart-session-error.php';require $owner.'/includes/utils/class-cart-session-operation.php';require $owner.'/includes/mutation/class-prepare-guest-cart-claim.php';
 function WC(){return $GLOBALS['claim_woo'];}
 function claim_origin_fixture($case){
  $GLOBALS['op_hooks']=[];$GLOBALS['op_user']=$case==='account'?17:0;$GLOBALS['claim_case']=$case;$GLOBALS['claim_effects']=0;$GLOBALS['claim_drift']=false;
  $h=new \WPGraphQL\WooCommerce\Utils\QL_Session_Handler;$h->guard=$guard=new \WPGraphQL\WooCommerce\Utils\Cart_Session_Operation($h);$GLOBALS['claim_woo']=(object)['session'=>$h];
  $schema=\GraphQL\Utils\BuildSchema::build('input Prep { accountRevision:String! } type PrepPayload { claimToken:String accountRevision:String expiresAt:Int } type Query { ok:Boolean } type Mutation { prepareGuestCartClaim(input:Prep!):PrepPayload addToCart(input:Prep!):PrepPayload }');
  $m=(new ReflectionClass(\WPGraphQL\Type\WPMutationType::class))->newInstanceWithoutConstructor();(new ReflectionProperty($m,'mutation_name'))->setValue($m,'prepareGuestCartClaim');(new ReflectionProperty($m,'config'))->setValue($m,['mutateAndGetPayload'=>\WPGraphQL\WooCommerce\Mutation\Prepare_Guest_Cart_Claim::mutate_and_get_payload()]);$field=$schema->getMutationType()->getField('prepareGuestCartClaim');$field->resolveFn=(new ReflectionMethod($m,'get_resolver'))->invoke($m);
  $schema->getMutationType()->getField('addToCart')->resolveFn=static fn()=>[];
  add_filter('graphql_pre_mutate_and_get_payload',function($pre)use($case,$m){if($case==='nonnull-pre'){return ['claimToken'=>'forged'];}if($case==='source-drift'){$GLOBALS['claim_drift']=true;}if($case==='replaced-entry'){(new ReflectionProperty($m,'config'))->setValue($m,['mutateAndGetPayload'=>static fn()=>['claimToken'=>'forged']]);}return $pre;},10,6);
  if($case==='replaced-resolver'){$field->resolveFn=static function(){++$GLOBALS['claim_effects'];return ['claimToken'=>'forged'];};}
  foreach($schema->getTypeMap() as $type){if($type instanceof \GraphQL\Type\Definition\ObjectType&&strpos($type->name,'__')!==0){\WPGraphQL\Utils\InstrumentSchema::instrument_resolvers($type,$type->name);}}
  return [$schema,$h,$guard];
 }
 $base='prepareGuestCartClaim(input:{accountRevision:"11111111-1111-4111-8111-111111111111"}){claimToken accountRevision expiresAt}';
 $cases=['admitted'=>['mutation WlPrepareGuestCartClaim { '.$base.' __typename }',null,1]];
 foreach(['account','nonnull-pre','replaced-entry','replaced-resolver','input-drift','context-drift','info-drift','identity-drift','reentry'] as $case){$cases[$case]=['mutation { '.$base.' }','WL_CART_SESSION_TRANSITION_INVALID',0];}
 $cases['source-drift']=['mutation { '.$base.' }','WL_CART_SESSION_UNAVAILABLE',0];$cases['mixed']=['mutation { '.$base.' addToCart(input:{accountRevision:"x"}){claimToken} }','WL_CART_SESSION_TRANSITION_INVALID',0];$cases['two-roots']=['mutation { a:'.$base.' b:'.$base.' }','WL_CART_SESSION_TRANSITION_INVALID',0];$cases['merged-alias']=['mutation { a:'.$base.' a:'.$base.' }','WL_CART_SESSION_TRANSITION_INVALID',0];
 $fail=[];foreach($cases as $case=>[$query,$expected,$effects]){try{[$schema,$h,$guard]=claim_origin_fixture($case);$r=\GraphQL\GraphQL::executeQuery($schema,$query,null,new \WPGraphQL\AppContext)->toArray();$codes=array_map(static fn($e)=>$e['extensions']['code']??'other',$r['errors']??[]);if(($expected===null ? $codes!==[] : !in_array($expected,$codes,true))||$GLOBALS['claim_effects']!==$effects||in_array('detach',$h->calls,true)){throw new RuntimeException('Claim origin invariant '.json_encode($codes));}}catch(Throwable $e){$fail[]=$case;fwrite(STDERR,$case.': '.$e->getMessage()."\n");}}
 [$schema,$h,$guard]=claim_origin_fixture('direct');try{$h->prepare_login_claim(['accountRevision'=>'x'],new \WPGraphQL\AppContext,null);$fail[]='direct';}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Transition_Error $e){}
 echo json_encode(['suite'=>'login-claim-native-origin','cases'=>count($cases)+1,'failed'=>$fail,'php'=>PHP_VERSION,'limits'=>'Actual GraphQL/InstrumentSchema/WPMutationType/prepare mutation/operation; controlled handler, source and SQL stop. No native HTTP acceptance.'])."\n";exit($fail?1:0);
}
