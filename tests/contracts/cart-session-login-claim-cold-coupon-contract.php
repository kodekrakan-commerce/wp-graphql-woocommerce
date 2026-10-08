<?php
/** Actual native autoloader + lifecycle source reflection; no coupon instance or DB. */
namespace WPGraphQL\WooCommerce\Utils {
 final class QL_Session_Handler { public function protects_checkout_order(){return false;} }
}
namespace {
error_reporting(E_ALL);
$wp=rtrim(getenv('WL_WORDPRESS_SOURCE')?:'','/');$wc=rtrim(getenv('WL_WOOCOMMERCE_SOURCE')?:'','/');$owner=dirname(__DIR__,2);
define('ABSPATH',$wp.'/');define('WC_PLUGIN_FILE',$wc.'/woocommerce.php');
function untrailingslashit($value){return rtrim($value,'/\\');}function plugin_dir_path($file){return dirname($file).'/';}
require $wc.'/vendor/autoload.php';require rtrim(getenv('WL_WPGRAPHQL_SOURCE')?:'','/').'/vendor/autoload.php';
require $wc.'/includes/abstracts/abstract-wc-data.php';require $wc.'/includes/class-wc-autoloader.php';
require $owner.'/includes/utils/class-cart-session-error.php';require $owner.'/includes/utils/class-cart-session-lifecycle.php';
$l=(new ReflectionClass(\WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle::class))->newInstanceWithoutConstructor();
(new ReflectionProperty($l,'handler'))->setValue($l,new \WPGraphQL\WooCommerce\Utils\QL_Session_Handler());
(new ReflectionProperty($l,'sources'))->setValue($l,['WC_Coupon'=>hash_file('sha256',$wc.'/includes/class-wc-coupon.php'),'WC_Legacy_Coupon'=>hash_file('sha256',$wc.'/includes/legacy/class-wc-legacy-coupon.php')]);
$qualify=new ReflectionMethod($l,'qualified_source');$cases=[];
$cases['cold legacy parent alone cannot be autoloaded by native Woo']=function()use($l,$qualify){
 if(class_exists('WC_Coupon',false)||class_exists('WC_Legacy_Coupon',false)){throw new RuntimeException('Coupon fixture is not cold.');}
 try{$qualify->invoke($l,'WC_Legacy_Coupon');}catch(\WPGraphQL\WooCommerce\Utils\Cart_Session_Error $e){
  if(($e->getExtensions()['code']??null)!==\WPGraphQL\WooCommerce\Utils\Cart_Session_Error::UNAVAILABLE||class_exists('WC_Legacy_Coupon',false)){throw $e;}return;
 }throw new RuntimeException('Cold native legacy autoload unexpectedly succeeded.');
};
$cases['actual claim qualification order loads coupon before legacy parent']=function()use($l,$qualify,$wc){
 $method=new ReflectionMethod($l,'qualify_login_claim_boundary');$lines=file($method->getFileName());$body=implode('',array_slice($lines,$method->getStartLine()-1,$method->getEndLine()-$method->getStartLine()+1));
 preg_match_all("/'(WC_Coupon|WC_Legacy_Coupon)'/",$body,$matches);
 if($matches[1]!==['WC_Coupon','WC_Legacy_Coupon']){throw new RuntimeException('Actual claim dependency order differs.');}
 foreach($matches[1] as $class){$qualify->invoke($l,$class);}
 if((new ReflectionClass(WC_Coupon::class))->getFileName()!==$wc.'/includes/class-wc-coupon.php'||(new ReflectionClass(WC_Legacy_Coupon::class))->getFileName()!==$wc.'/includes/legacy/class-wc-legacy-coupon.php'||get_parent_class(WC_Coupon::class)!=='WC_Legacy_Coupon'){throw new RuntimeException('Native coupon dependency did not load.');}
};
$failed=[];foreach($cases as $name=>$test){try{$test();}catch(Throwable $e){$failed[]=$name;fwrite(STDERR,$name.': '.get_class($e).' '.$e->getMessage()."\n");}}
echo json_encode(['suite'=>'login-claim-cold-native-coupon','cases'=>count($cases),'failed'=>$failed,'php'=>PHP_VERSION,'limits'=>'Actual native WC_Autoloader, cold WC_Coupon/legacy dependency, actual lifecycle qualified_source and order read from actual method. Source expectations and handler controlled; no coupon instance, DB, bootstrap or HTTP acceptance.'])."\n";exit($failed?1:0);
}
