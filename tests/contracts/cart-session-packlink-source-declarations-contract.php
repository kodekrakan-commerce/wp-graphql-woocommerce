<?php
/** Static declaration/source receipt only. Does not construct, autoload, bind or admit callbacks. */
$owner=dirname(__DIR__,2);$pack=rtrim(getenv('WL_PACKLINK_SOURCE')?:'','/');$wc=rtrim(getenv('WL_WOOCOMMERCE_SOURCE')?:'','/');$wp=rtrim(getenv('WL_WORDPRESS_SOURCE')?:'','/');
if(!$pack||!$wc||!$wp){fwrite(STDERR,"Four owning source roots are required.\n");exit(2);}
require $pack.'/Components/Checkout/class-guarded-checkout-scope.php';
foreach(['method-count','lifecycle','hydration','ordinary-checkout-receipt','packlink-binding','packlink-producer','packlink-scope'] as $name){require $owner.'/includes/utils/class-cart-session-'.$name.'.php';}
use WPGraphQL\WooCommerce\Utils\Cart_Session_Method_Count as MethodCount;
use WPGraphQL\WooCommerce\Utils\Cart_Session_Packlink_Binding as Binding;
use WPGraphQL\WooCommerce\Utils\Cart_Session_Packlink_Producer as Producer;
use WPGraphQL\WooCommerce\Utils\Cart_Session_Packlink_Scope as Scope;
use WPGraphQL\WooCommerce\Utils\Cart_Session_Ordinary_Checkout_Receipt as Receipt;
$required=array_merge(Binding::SOURCES,Binding::MU_TRANSFORMER_SOURCES,Producer::SOURCES,Scope::NATIVE_SOURCES,Scope::ISLAND_RATE_SOURCES,Receipt::PACKLINK_RECEIPT_SOURCES,MethodCount::SOURCES,\WPGraphQL\WooCommerce\Utils\Cart_Session_Hydration::SOURCES,\WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle::CART_QUERY_SOURCES,\WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle::CART_MUTATION_SOURCES,\WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle::CART_CUSTOMER_SOURCES,\WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle::CART_COUPON_SOURCES);
foreach((new ReflectionClass(Binding::class))->getConstant('DELEGATES') as $name=>$row){$required[]=$name;$required[]=$row[0];}
$required=array_merge($required,[Scope::class,'WPGraphQL\\WooCommerce\\Utils\\Cart_Session_Lifecycle','WPGraphQL\\WooCommerce\\Utils\\QL_Session_Handler','Packlink\\WooCommerce\\Components\\Checkout\\Guarded_Checkout_Scope','Packlink\\WooCommerce\\Components\\ShippingMethod\\Packlink_Shipping_Method','Packlink\\BusinessLogic\\Language\\Translator','Packlink\\BusinessLogic\\CountryLabels\\CountryService','Packlink\\BusinessLogic\\CountryLabels\\Interfaces\\CountryService','Packlink\\BusinessLogic\\FileResolver\\FileResolverService','function:get_current_blog_id']);
$required=array_values(array_unique($required));sort($required);$receipt=json_decode(file_get_contents(__DIR__.'/source-cohorts/woo112-packlink-bridge.json'),true,512,JSON_THROW_ON_ERROR);$rows=$receipt['files'];$roots=['woo'=>$owner,'packlink'=>$pack,'woocommerce'=>$wc,'wordpress'=>$wp,'mu'=>rtrim(getenv('WL_MU_SOURCE')?:'','/'),'wpgraphql'=>rtrim(getenv('WL_WPGRAPHQL_SOURCE')?:'','/')];
/** Parse declarations without executing a native source/autoloader or mistaking methods for functions. */
function bridge_declarations(string $bytes):array {
 $tokens=token_get_all($bytes);$out=[];$ns='';$depth=0;$classDepth=[];$pending=false;
 for($i=0,$n=count($tokens);$i<$n;++$i){$t=$tokens[$i];if($t==='{'){++$depth;if($pending){$classDepth[]=$depth;$pending=false;}continue;}if($t==='}'){if(end($classDepth)===$depth){array_pop($classDepth);}--$depth;continue;}if(!is_array($t)){continue;}
  if($t[0]===T_NAMESPACE){$ns='';for($j=$i+1;$j<$n;++$j){if(in_array($tokens[$j],[';','{'],true)){break;}if(is_array($tokens[$j])&&in_array($tokens[$j][0],[T_STRING,T_NAME_QUALIFIED,T_NS_SEPARATOR],true)){$ns.=$tokens[$j][1];}}}
  if(in_array($t[0],[T_CLASS,T_INTERFACE,T_TRAIT,T_ENUM],true)&&($tokens[$i-1]??null)!=='::'){$pending=true;for($j=$i+1;$j<$n;++$j){if(is_array($tokens[$j])&&in_array($tokens[$j][0],[T_WHITESPACE,T_COMMENT,T_DOC_COMMENT],true)){continue;}if(is_array($tokens[$j])&&$tokens[$j][0]===T_STRING){$out[]=($ns===''?'':$ns.'\\').$tokens[$j][1];}break;}}
  if($t[0]===T_FUNCTION&&$classDepth===[]){for($j=$i+1;$j<$n;++$j){if($tokens[$j]==='&'||(is_array($tokens[$j])&&in_array($tokens[$j][0],[T_WHITESPACE,T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG],true))){continue;}if(is_array($tokens[$j])&&$tokens[$j][0]===T_STRING){$out[]='function:'.($ns===''?'':$ns.'\\').$tokens[$j][1];}break;}}
 }return $out;
}
$fail=[];$keys=array_keys($rows);sort($keys);if($receipt['schema']!==1||$keys!==$required){$fail[]='exact finite declarations';}
$literal=['file:wc-flat-rate-settings'=>['woocommerce','includes/shipping/flat-rate/includes/settings-flat-rate.php'],'file:packlink-shipping-settings'=>['packlink','Components/ShippingMethod/includes/settings-packlink-shipping.php'],'file:wc-countries'=>['woocommerce','i18n/countries.php'],'file:wc-continents'=>['woocommerce','i18n/continents.php'],'file:wc-states'=>['woocommerce','i18n/states.php']];
foreach($rows as $name=>$row){$base=$roots[$row['owner']]??null;$path=$row['path'];$file=$base.'/'.$path;
 if(!$base||str_starts_with($path,'/')||str_contains($path,'..')||!is_file($file)||!preg_match('/\A[a-f0-9]{64}\z/D',$row['sha256'])||!hash_equals($row['sha256'],hash_file('sha256',$file))){$fail[]=$name.' file/pin';continue;}
 if(str_starts_with($name,'file:')){if(($literal[$name]??null)!==[$row['owner'],$path]){$fail[]=$name.' literal path';}}
 elseif(!in_array($name,bridge_declarations(file_get_contents($file)),true)){$fail[]=$name.' undeclared symbol';}
}
if(in_array('WC_Legacy_Product',$keys,true)||in_array('file:wc-phone',$keys,true)){$fail[]='unsupported legacy/table key';}
$sample=bridge_declarations('<?php namespace Native; class Known {function method() {}} function actual() {}');
if($sample!==['Native\\Known','function:Native\\actual']||in_array('Native\\Foreign',$sample,true)||in_array('function:Native\\method',$sample,true)){$fail[]='declaration parser negative controls';}
echo json_encode(['suite'=>'packlink-required-source-declarations','sources'=>count($rows),'failed'=>$fail,'php'=>PHP_VERSION,'limits'=>'Static source bytes/declarations and closed five include paths, no autoload/constructor/native SQL/HTTP/callback or source authority qualification.'])."\n";exit($fail?1:0);
