<?php
/** Actual callback qualification; synthetic callback/handler, no WordPress or Stripe execution. */
namespace WPGraphQL\WooCommerce\Utils { class QL_Session_Handler {} }
namespace {
require rtrim(getenv('WL_WPGRAPHQL_SOURCE') ?: '', '/').'/vendor/autoload.php';
require dirname(__DIR__,2).'/includes/utils/class-cart-session-http-boundary.php';
require dirname(__DIR__,2).'/includes/utils/class-cart-session-error.php';
require getenv('WL_LIFECYCLE_TEST_SOURCE') ?: dirname(__DIR__,2).'/includes/utils/class-cart-session-lifecycle.php';
function candidate_inert_form_callback() { throw new RuntimeException('Callback must never execute in qualification'); }
$l=new \WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle(new \WPGraphQL\WooCommerce\Utils\QL_Session_Handler(),'woocommerce-session',[]);
$method=new ReflectionMethod($l,'qualified_callback');$manifest=new ReflectionProperty($l,'manifest');
$record=['hook'=>'woocommerce_checkout_order_processed','kind'=>'function','function'=>'candidate_inert_form_callback','priority'=>10,'accepted_args'=>2,'sha256'=>hash_file('sha256',__FILE__),'stable_registry'=>true,'nonstreaming'=>true,'requires_absent_post_keys'=>['express_checkout_type']];
$checks=0;
$probe=static function($post,$keys,$expected)use($l,$method,$manifest,$record,&$checks){
 $_POST=$post;$r=$record;$r['requires_absent_post_keys']=$keys;$manifest->setValue($l,[$r]);
 $actual=$method->invoke($l,$record['hook'],'candidate_inert_form_callback',10,2);
 if($actual!==$expected)throw new RuntimeException('POST predicate qualification mismatch at case '.($checks+1));++$checks;
};
$probe([],['express_checkout_type'],true);
$probe(['payment_method'=>'stripe'],['express_checkout_type'],true);
foreach(['apple_pay','',null,[],false] as $value)$probe(['express_checkout_type'=>$value],['express_checkout_type'],false);
foreach([null,[],[''],['express_checkout_type','express_checkout_type'],['bad key'],['x'=> 'express_checkout_type']] as $keys)$probe([],$keys,false);
$probe('not-an-array',['express_checkout_type'],false);
$probe([],['express_checkout_type'],true);
$probe(['express_checkout_type'=>'google_pay','payment_method'=>'stripe'],['express_checkout_type'],false);
$probe([],['express_checkout_type'],true);
echo json_encode(['passed'=>$checks,'scope'=>'Actual callback qualification; controlled handler and callback; native HTTP separate']),"\n";
}
