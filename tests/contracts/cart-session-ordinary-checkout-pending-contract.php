<?php
/** Actual Woo calculate_totals/WP_Hook/lifecycle entry, controlled pending owner.
 * No WC_Cart_Totals, provider, DB or installed-cohort acceptance is claimed. */
const WL_NATIVE_PENDING_CART=true;
const WL_PAID_COHORT_BOOTSTRAP_ONLY=true;
require __DIR__.'/cart-session-paid-cohort-contract.php';
require dirname(__DIR__,2).'/includes/utils/class-cart-session-ordinary-checkout.php';
$cases=[];
$cases['native nonempty calculate_totals stops at original pending guard before totals constructor']=function(){
 [$l,$h]=cohort_fixture();$h->ordinary_pending=true;$l->qualify_checkout_deferred_payment();$cart=WC()->cart;$before=$cart->cart_contents;
 cohort_expect(!class_exists('WC_Cart_Totals',false));cohort_denied(fn()=>$cart->calculate_totals(),$h);cohort_expect($cart->cart_contents===$before&&!class_exists('WC_Cart_Totals',false)&&$GLOBALS['paid_cohort_effect']===0);
};
foreach(['woocommerce_before_get_rates_for_package','woocommerce_cart_shipping_packages'] as $hook){$cases['pending '.$hook.' refuses before admitted producer callback']=function()use($hook){
 [$l,$h]=cohort_fixture();$h->ordinary_pending=true;add_filter($hook,'paid_cohort_unknown',10,1);$manifest=(new ReflectionProperty($l,'manifest'))->getValue($l);$manifest[]=cohort_record($hook,'paid_cohort_unknown');cohort_set($l,'manifest',$manifest);$l->qualify_checkout_deferred_payment();cohort_denied(fn()=>apply_filters($hook,[],new stdClass()),$h);cohort_expect($GLOBALS['paid_cohort_effect']===0);
};}
$cases['unheld ordinary hooks retain exact native values']=function(){[$l,$h]=cohort_fixture();$l->qualify_checkout_deferred_payment();do_action('woocommerce_before_calculate_totals',WC()->cart);do_action('woocommerce_before_get_rates_for_package',[],new stdClass());cohort_expect(apply_filters('woocommerce_cart_shipping_packages',['original'])===['original']&&!$h->failed);};
$cases['pending unrelated registry replacement refuses before native totals constructor']=function(){[$l,$h]=cohort_fixture();$h->ordinary_pending=true;$l->qualify_checkout_deferred_payment();$GLOBALS['wp_filter']['woocommerce_order_get_total']=clone $GLOBALS['wp_filter']['woocommerce_order_get_total'];cohort_denied(fn()=>WC()->cart->calculate_totals(),$h);cohort_expect(!class_exists('WC_Cart_Totals',false));};
$cases['verified read-only scope skips actual response cart customer persistent and cookie writers']=function(){
 [$l,$h]=cohort_fixture();$l->qualify_checkout_deferred_payment();$class=\WPGraphQL\WooCommerce\Utils\Cart_Session_Ordinary_Checkout::class;$scope=(new ReflectionClass($class))->newInstanceWithoutConstructor();cohort_set($scope,'handler',$h);cohort_set($scope,'recovery',true);$h->ordinary_checkout=$scope;
 $sources=(new ReflectionProperty($l,'sources'))->getValue($l);$sources[$class]=hash_file('sha256',(new ReflectionClass($class))->getFileName());cohort_set($l,'sources',$sources);$before=WC()->cart->cart_contents;(new ReflectionMethod($l,'flush_response_cart'))->invoke($l);cohort_expect($before===WC()->cart->cart_contents&&!$h->failed);
 // Controlled customer has no save method; native cart-session writers require
 // unavailable session methods. Any accidental writer entry makes this fail.
};
$failed=[];foreach($cases as $name=>$case){try{$case();}catch(Throwable $e){$failed[]=$name;fwrite(STDERR,$name.': '.get_class($e).' '.$e->getMessage().' '.$e->getLine()."\n");}}
echo json_encode(['suite'=>'ordinary-checkout-pending-native-entry','cases'=>count($cases),'failed'=>$failed,'php'=>PHP_VERSION,'limits'=>'Actual WC_Cart::calculate_totals and installed lifecycle/WP_Hook; controlled pending handler, native cart initialized without constructor/hydration. No DB/provider or full native hydration acceptance.'])."\n";exit($failed?1:0);
