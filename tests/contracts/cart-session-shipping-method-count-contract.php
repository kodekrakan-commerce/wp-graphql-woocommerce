<?php
/** Native Woo count function and WP hooks; recording transient/SQL/owner boundary. */
namespace WPGraphQL\WooCommerce\Utils {
 final class QL_Session_Handler {
  public bool $owned=false;public bool $admitted=false;
  public function has_owned_scope(){return $this->owned;}
  public function assert_session_ready(){}
  public function assert_owned_scope(){if(!$this->owned){$this->fail_checkout_order();}}
  public function assert_cart_calculation_invocation(){if(!$this->admitted){$this->fail_checkout_order();}}
  public function fail_checkout_order(): never {throw new \RuntimeException('Rejected');}
 }
 final class Cart_Session_Lifecycle {
  public $count;
  public ?\Closure $count_frame_entry=null;
  public function assert_shipping_count_dependencies(?array $hooks=null){
   if($hooks===[]){$hooks=['woocommerce_shipping_init','woocommerce_shipping_methods','woocommerce_load_shipping_methods'];}
   foreach($hooks??Cart_Session_Method_Count::HOOKS as $hook){foreach(($GLOBALS['wp_filter'][$hook]->callbacks??[]) as $priority=>$rows){foreach($rows as $row){
    // Recording-fixture admission for exactly the controlled native-frame entry;
    // all other callbacks and every active configuration observation stay closed.
    $frame_entry=!$this->count->active()&&$this->count_frame_entry!==null&&$hook==='pre_transient_wc_shipping_method_count'&&$priority===PHP_INT_MIN&&$row['accepted_args']===1&&$row['function']===$this->count_frame_entry;
    if(!$frame_entry&&!$this->count->owns_callback($hook,$row['function'],$priority,$row['accepted_args'])){throw new \RuntimeException('Foreign callback');}
   }}}
  }
  public function assert_shipping_configuration_empty_dependency(string $hook){$this->assert_shipping_count_dependencies([$hook]);}
  public function assert_shipping_count_write_dependencies(){ $this->assert_shipping_count_dependencies(Cart_Session_Method_Count::write_hooks()); }
  public function qualify_packlink_source($source){}
 }
}
namespace {
 $wp=rtrim(getenv('WL_WORDPRESS_SOURCE')?:'','/');$woo=rtrim(getenv('WL_WOOCOMMERCE_SOURCE')?:'','/');
 if(!$wp||!$woo){fwrite(STDERR,"Native WordPress and WooCommerce source roots required.\n");exit(2);}
 require $wp.'/wp-includes/plugin.php';require dirname(__DIR__,2).'/includes/utils/class-cart-session-method-count.php';
 // Extract complete named native bodies, without coupling tests to source lines.
 function count_native(string $file,string $name): string {
  $tokens=token_get_all(file_get_contents($file));$record=false;$named=false;$body=false;$depth=0;$code='';
  foreach($tokens as $token){$text=is_array($token)?$token[1]:$token;
   if(!$record){if(is_array($token)&&$token[0]===T_FUNCTION){$record=true;$code=$text;}continue;}
   if(!$named&&is_array($token)&&$token[0]===T_STRING){if($text!==$name){$record=false;$code='';continue;}$named=true;}
   $code.=$text;if($named&&$text==='{'){$body=true;++$depth;}elseif($body&&$text==='}'&&--$depth===0){return $code;}
  }throw new RuntimeException('Native function missing');
 }
 eval(count_native($woo.'/includes/wc-core-functions.php','wc_get_shipping_method_count'));
 eval('class WC_Cache_Helper { public static '.count_native($woo.'/includes/class-wc-cache-helper.php','get_transient_version').'}');
 eval(count_native($wp.'/wp-includes/option.php','add_option'));
 eval(str_replace('function set_transient(', 'function count_set_transient_native(', count_native($wp.'/wp-includes/option.php','set_transient')));
 define('DAY_IN_SECONDS',86400);
 function WC(){return $GLOBALS['count_woo'];}function absint($v){return abs((int)$v);}function esc_sql($v){return $v;}
 function get_transient($name){$value=apply_filters('pre_transient_'.$name,false,$name);if($value!==false){return $value;}return apply_filters('transient_'.$name,$GLOBALS['count_cache'][$name]??false,$name);}
 function set_transient($name,$value,$expiration=0){if($GLOBALS['count_native_options']){$result=count_set_transient_native($name,$value,$expiration);if($result){$GLOBALS['count_cache'][$name]=$value;++$GLOBALS['count_writes'];}return $result;}$value=apply_filters('pre_set_transient_'.$name,$value,$expiration,$name);$GLOBALS['count_cache'][$name]=$value;++$GLOBALS['count_writes'];return true;}
 // Native set_transient/add_option control uses recording storage and option helpers.
 function wp_installing(){return false;}function wp_using_ext_object_cache(){return false;}function wp_prime_option_caches($names){}function wp_protect_special_option($name){}
 function sanitize_option($name,$value){return apply_filters('sanitize_option_'.$name,$value,$name,$value);}
 function get_option($name,$default=false){$value=$GLOBALS['count_options'][$name]??$default;return is_string($value)&&str_starts_with($value,'a:')?unserialize($value):$value;}
 function maybe_serialize($value){return is_array($value)?serialize($value):$value;}
 function wp_determine_option_autoload_value($name,$value,$serialized,$autoload){return $autoload?'on':'off';}function wp_autoload_values_to_autoload(){return ['yes','on','auto-on','auto'];}
 function wp_cache_get($name,$group){return $GLOBALS['count_option_cache'][$name]??false;}function wp_cache_set($name,$value,$group){$GLOBALS['count_option_cache'][$name]=$value;return true;}function wp_load_alloptions($force=false){return [];}
 class WC_Shipping {
  public int $loads=0;
  public function get_shipping_methods(){++$this->loads;do_action('woocommerce_shipping_init');apply_filters('woocommerce_shipping_methods',[]);do_action('woocommerce_load_shipping_methods',[]);if(!empty($GLOBALS['count_nested_hook'])){apply_filters($GLOBALS['count_nested_hook'],false);}return [];}
 }
 class Count_Woo {public $session;public $cart=null;public $customer=null;public $shipping;public function shipping(){return $this->shipping;}}
 class Count_DB {public string $prefix='wp_';public string $options='wp_options';public int $reads=0;public int $optionWrites=0;private array $write=[];public function get_var($sql){++$this->reads;return str_contains($sql,'is_enabled=1')?2:1;}public function prepare($sql,...$values){$this->write=$values;return 'recorded native option write';}public function query($sql){++$this->optionWrites;$GLOBALS['count_options'][$this->write[0]]=$this->write[1];return 1;}}
 function count_fixture(array $cache): array {
  $GLOBALS['count_nested_hook']=null;
  $GLOBALS['wp_filter']=[];$GLOBALS['wp_current_filter']=[];$GLOBALS['wp_actions']=[];$GLOBALS['count_cache']=$cache;$GLOBALS['count_writes']=0;$GLOBALS['count_native_options']=false;$GLOBALS['count_options']=[];$GLOBALS['count_option_cache']=[];
  $handler=new \WPGraphQL\WooCommerce\Utils\QL_Session_Handler();$life=new \WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle();$count=$life->count=new \WPGraphQL\WooCommerce\Utils\Cart_Session_Method_Count($life,$handler);
  $woo=new Count_Woo();$woo->session=$handler;$woo->shipping=new WC_Shipping();$GLOBALS['count_woo']=$woo;$GLOBALS['wpdb']=new Count_DB();$count->install();
  add_action('all',static function($hook)use($count){$count->dispatch($hook);},PHP_INT_MIN,1);return [$count,$handler,$woo,$GLOBALS['wpdb'],$life];
 }
 function count_expect($value){if(!$value){throw new RuntimeException('Expectation failed');}}
 function count_reject(callable $call){try{$call();}catch(RuntimeException $e){return;}throw new RuntimeException('Expected refusal');}
 $warm=['shipping-transient-version'=>'warm','wc_shipping_method_count'=>['version'=>'warm','legacy'=>1,'enabled'=>2,'disabled'=>3]];$cases=[];
 $cases['warm observations leave cache unchanged and owned count performs no SQL']=function()use($warm){[$count,$h,$woo,$db]=count_fixture($warm);$count->run();count_expect($GLOBALS['count_cache']===$warm&&$GLOBALS['count_writes']===0&&$db->reads===0&&$woo->shipping->loads===0);$h->owned=$h->admitted=true;count_expect(wc_get_shipping_method_count(true)===6&&wc_get_shipping_method_count(false,true)===2&&$db->reads===0);};
 $cases['cold native writes seal matching version and native sum']=function(){[$count,$h,$woo,$db]=count_fixture([]);$count->run();$cache=$GLOBALS['count_cache'];count_expect($cache['wc_shipping_method_count']['version']===$cache['shipping-transient-version']&&$GLOBALS['count_writes']===2&&$db->reads===2&&$woo->shipping->loads===1);$h->owned=$h->admitted=true;count_expect(wc_get_shipping_method_count(true)===3&&$db->reads===2);};
 $cases['configuration changes become visible on the next request']=function()use($warm){[$count,$h]=count_fixture($warm);$count->run();$GLOBALS['count_cache']['wc_shipping_method_count']['enabled']=5;$h->owned=$h->admitted=true;count_expect(wc_get_shipping_method_count(true)===6);[$next,$nextH]=count_fixture($GLOBALS['count_cache']);$next->run();$nextH->owned=$nextH->admitted=true;count_expect(wc_get_shipping_method_count(true)===9);};
 $cases['owned count without invocation refuses before SQL']=function()use($warm){[$count,$h,$woo,$db]=count_fixture($warm);$count->run();$h->owned=true;count_reject(static fn()=>wc_get_shipping_method_count(true));count_expect($db->reads===0);};
 $cases['foreign transient callback is refused before execution']=function()use($warm){[$count]=count_fixture($warm);$calls=0;add_filter('transient_wc_shipping_method_count',static function($v)use(&$calls){++$calls;return $v;});count_reject(static fn()=>$count->run());count_expect($calls===0&&!$count->active());};
 $cases['native cold option write callback is refused before configuration work']=function()use($warm){
  [$control,$controlH,$controlWoo,$controlDb]=count_fixture([]);$calls=0;$callback=static function()use(&$calls){++$calls;};
  add_action('add_option__transient_wc_shipping_method_count',$callback,10,0);
  // Control establishes that the actual WP cold set/add path reaches this callback.
  count_expect(count_set_transient_native('wc_shipping_method_count',$warm['wc_shipping_method_count'],DAY_IN_SECONDS*30)&&$calls===1&&$controlDb->optionWrites===2);
  [$count,$h,$woo,$db]=count_fixture([]);$GLOBALS['count_native_options']=true;$calls=0;add_action('add_option__transient_wc_shipping_method_count',$callback,10,0);
  count_reject(static fn()=>$count->run());count_expect($calls===0&&$db->optionWrites===0&&$db->reads===0&&!$count->active());
 };
 foreach(\WPGraphQL\WooCommerce\Utils\Cart_Session_Method_Count::EMPTY_READ_HOOKS as $hook){$cases['nested configuration dependency '.$hook.' refuses before callback']=function()use($hook){[$count,$h,$woo,$db]=count_fixture([]);$GLOBALS['count_nested_hook']=$hook;$calls=0;add_filter($hook,static function($v)use(&$calls){++$calls;return $v;});count_reject(static fn()=>$count->run());count_expect($calls===0&&!$count->active()&&$db->reads===0);};}
 foreach(['woocommerce_shipping_init','woocommerce_shipping_methods','woocommerce_load_shipping_methods'] as $hook){$cases['constructor entry '.$hook.' checks before foreign callback']=function()use($hook){[$count,$h,$woo,$db]=count_fixture([]);$calls=0;add_action($hook,static function()use(&$calls){++$calls;},10,0);count_reject(static fn()=>$count->run());count_expect($calls===0&&$db->reads===0&&!$count->active());};}
 foreach(['woocommerce_shipping_init','woocommerce_shipping_methods','woocommerce_load_shipping_methods'] as $hook){
  $cases['inactive owned loader '.$hook.' refuses inside native count frame']=function()use($hook,$warm){
   [$count,$h,$woo,$db,$life]=count_fixture($warm);$count->run();$h->owned=$h->admitted=true;$entered=$completed=$calls=0;
   // Enter from the suite's actual named native count body, after preflight is
   // sealed. No substitute count function or production backtrace wrapper.
   $life->count_frame_entry=static function($value)use($hook,&$entered,&$completed){++$entered;do_action($hook);++$completed;return $value;};
   add_filter('pre_transient_wc_shipping_method_count',$life->count_frame_entry,PHP_INT_MIN,1);
   add_action($hook,static function()use(&$calls){++$calls;},10,0);
   count_reject(static fn()=>wc_get_shipping_method_count(true));
   count_expect($entered===1&&$completed===0&&$calls===0&&$db->reads===0&&$db->optionWrites===0&&$woo->shipping->loads===0&&$GLOBALS['count_writes']===0&&$GLOBALS['count_cache']===$warm&&!$count->active());
  };
  $cases['inactive owned loader '.$hook.' remains unhandled outside count frame']=function()use($hook,$warm){
   [$count,$h,$woo,$db]=count_fixture($warm);$count->run();$h->owned=$h->admitted=true;$calls=0;
   count_expect($count->dispatch($hook)===false);add_action($hook,static function()use(&$calls){++$calls;},10,0);do_action($hook);
   count_expect($calls===1&&$db->reads===0&&$db->optionWrites===0&&$woo->shipping->loads===0&&$GLOBALS['count_writes']===0&&$GLOBALS['count_cache']===$warm&&!$count->active());
  };
 }
 $cases['inactive owned unrelated hook remains unhandled inside and outside native count frame']=function()use($warm){
  [$count,$h,$woo,$db,$life]=count_fixture($warm);$count->run();$h->owned=$h->admitted=true;$hook='wl_count_unrelated_control';$calls=0;$inside=null;
  count_expect($count->dispatch($hook)===false);add_action($hook,static function()use(&$calls){++$calls;},10,0);do_action($hook);
  $life->count_frame_entry=static function($value)use($count,$hook,&$inside){$inside=$count->dispatch($hook);do_action($hook);return $value;};
  add_filter('pre_transient_wc_shipping_method_count',$life->count_frame_entry,PHP_INT_MIN,1);
  count_expect(wc_get_shipping_method_count(true)===6&&$inside===false&&$calls===2&&$db->reads===0&&$db->optionWrites===0&&$woo->shipping->loads===0&&$GLOBALS['count_writes']===0&&$GLOBALS['count_cache']===$warm&&!$count->active());
 };
 $cases['preflight cannot run with a cart or customer']=function()use($warm){foreach(['cart','customer'] as $key){[$count,$h,$woo,$db]=count_fixture($warm);$woo->$key=new stdClass();count_reject(static fn()=>$count->run());count_expect($db->reads===0&&!$count->active());}};
 $cases['preflight cannot run in owned storage']=function()use($warm){[$count,$h,$woo,$db]=count_fixture($warm);$h->owned=true;count_reject(static fn()=>$count->run());count_expect($db->reads===0);};
 $failed=[];foreach($cases as $name=>$case){try{$case();}catch(Throwable $e){$failed[]=$name;fwrite(STDERR,$name.': '.$e->getMessage()."\n");}}
 echo json_encode(['suite'=>'shipping-count-preflight-snapshot','cases'=>count($cases),'failed'=>$failed,'limits'=>'Native Woo count/version and WP cold set_transient/add_option bodies plus native WP hooks. Other transient/option helpers, SQL, loader, admission/source checking and owner are recording substitutes. The controlled count-frame entry callback alone has exact identity/hook/priority/arity fixture admission outside active configuration; connected source/lifecycle/HTTP acceptance is separate.'])."\n";exit($failed?1:0);
}
