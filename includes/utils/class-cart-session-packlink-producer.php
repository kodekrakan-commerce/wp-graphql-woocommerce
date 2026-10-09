<?php
/** Finite compare-only observer for one actual native Packlink producer invocation. */
namespace WPGraphQL\WooCommerce\Utils;

use Packlink\WooCommerce\Components\Checkout\Guarded_Checkout_Record as Record;
use Packlink\WooCommerce\Components\ShippingMethod\Packlink_Shipping_Method as Method;

final class Cart_Session_Packlink_Producer {
 private const CALCULATOR='Packlink\\BusinessLogic\\ShippingMethod\\ShippingCostCalculator';
 private const TRANSFORMER='Packlink\\BusinessLogic\\ShippingMethod\\PackageTransformer';
 private const SYSTEM_SERVICE='Packlink\\WooCommerce\\Components\\Services\\System_Info_Service';
 private const SYSTEM='Packlink\\BusinessLogic\\Http\\DTO\\SystemInfo';
 private const PROXY='Packlink\\BusinessLogic\\Http\\Proxy';
 private const CLIENT='Logeecom\\Infrastructure\\Http\\CurlHttpClient';
 private const CLIENT_BASE='Logeecom\\Infrastructure\\Http\\HttpClient';
 private const PROVIDER='Packlink\\WooCommerce\\Components\\IntegrationRegistration\\Integration_Registration_Data_Provider';
 private const PROVIDER_BASE='Packlink\\BusinessLogic\\IntegrationRegistration\\AbstractIntegrationDataProvider';
 private const PACKAGE='Packlink\\BusinessLogic\\Http\\DTO\\Package';
 private const SEARCH='Packlink\\BusinessLogic\\Http\\DTO\\ShippingServiceSearch';
 private const POSTAL='Packlink\\BusinessLogic\\PostalCode\\PostalCodeTransformer';
 private const LOGGER='Logeecom\\Infrastructure\\Logger\\Logger';
 private const LOGGER_CONFIG='Logeecom\\Infrastructure\\Logger\\LoggerConfiguration';
 private const SHOP_LOGGER='Packlink\\WooCommerce\\Components\\Services\\Logger_Service';
 private const TIME='Logeecom\\Infrastructure\\Utility\\TimeProvider';
 private const SERVICES=[
  'Packlink\\BusinessLogic\\ShippingMethod\\PackageTransformer'=>self::TRANSFORMER,
  'Packlink\\BusinessLogic\\SystemInformation\\SystemInfoService'=>self::SYSTEM_SERVICE,
  'Packlink\\BusinessLogic\\Http\\Interfaces\\Proxy'=>self::PROXY,
 ];
 /** Pin the entire finite graph before native constructors/deserializers or logging can run. */
 public const SOURCES=[
  self::class,self::CALCULATOR,self::TRANSFORMER,self::SYSTEM_SERVICE,self::SYSTEM,self::PROXY,self::CLIENT,self::CLIENT_BASE,self::PROVIDER,self::PROVIDER_BASE,
  self::PACKAGE,self::SEARCH,self::POSTAL,self::LOGGER,self::LOGGER_CONFIG,self::SHOP_LOGGER,self::TIME,
  'Logeecom\\Infrastructure\\ServiceRegister','Logeecom\\Infrastructure\\Singleton','Logeecom\\Infrastructure\\Data\\DataTransferObject','Logeecom\\Infrastructure\\ORM\\Entity','Logeecom\\Infrastructure\\ORM\\Configuration\\EntityConfiguration','Logeecom\\Infrastructure\\ORM\\Configuration\\IndexMap',
  'Packlink\\BusinessLogic\\Configuration','Logeecom\\Infrastructure\\Configuration\\Configuration',
  'Packlink\\BusinessLogic\\SystemInformation\\SystemInfoService','Packlink\\BusinessLogic\\Http\\Interfaces\\Proxy',
  'Packlink\\BusinessLogic\\IntegrationRegistration\\Interfaces\\IntegrationRegistrationDataProviderInterface',
  'Packlink\\BusinessLogic\\Brand\\BrandConfigurationService','Packlink\\Brands\\Packlink\\PacklinkConfigurationService','Packlink\\BusinessLogic\\Brand\\DTO\\BrandConfiguration',
  'Packlink\\BusinessLogic\\ShippingMethod\\Models\\ShippingMethod','Packlink\\BusinessLogic\\ShippingMethod\\Models\\ShippingPricePolicy',
  'Packlink\\BusinessLogic\\ShippingMethod\\Models\\ShippingService','Packlink\\BusinessLogic\\Http\\DTO\\ShippingServiceDetails',
  'Packlink\\BusinessLogic\\DTO\\FrontDtoFactory','Packlink\\BusinessLogic\\Http\\DTO\\ParcelInfo','Packlink\\BusinessLogic\\Warehouse\\Warehouse',
  'Logeecom\\Infrastructure\\Http\\HttpResponse','Logeecom\\Infrastructure\\Http\\DTO\\Options',
  'Logeecom\\Infrastructure\\Http\\Exceptions\\HttpBaseException','Logeecom\\Infrastructure\\Http\\Exceptions\\HttpAuthenticationException',
  'Logeecom\\Infrastructure\\Http\\Exceptions\\HttpCommunicationException','Logeecom\\Infrastructure\\Http\\Exceptions\\HttpRequestException',
  'Logeecom\\Infrastructure\\Http\\Exceptions\\HttpUnhandledException',
  'Logeecom\\Infrastructure\\Logger\\LogData','Logeecom\\Infrastructure\\Logger\\LogContextData',
  'Logeecom\\Infrastructure\\Logger\\Interfaces\\ShopLoggerAdapter','Logeecom\\Infrastructure\\Logger\\Interfaces\\LoggerAdapter',
  'Packlink\\WooCommerce\\Components\\Utility\\Shop_Helper',
  'WC_Product','WC_Abstract_Legacy_Product','WC_Product_Simple','WC_Product_Variation','WC_Data','WC_Data_Store','WC_Product_Data_Store_CPT','WC_Product_Variation_Data_Store_CPT',
  'WC_Shipping_Method','WC_Settings_API','WC_Eval_Math','WP_Term','WP_Term_Query',
  'function:add_shortcode','function:remove_shortcode','function:do_shortcode','function:do_shortcode_tag','function:get_shortcode_regex','function:shortcode_parse_atts','function:shortcode_atts',
  'function:get_terms','function:get_term_by','function:get_the_terms','function:wp_get_post_terms','function:wp_get_object_terms','function:wc_get_price_decimal_separator','function:wc_get_dimension','function:wc_get_weight','function:wp_list_pluck',
  'function:get_woocommerce_currency','function:wc_get_price_decimals','function:get_bloginfo','function:get_option','function:wp_get_upload_dir','function:wp_upload_dir','function:wp_mkdir_p',
  'function:get_plugin_data','function:get_file_data','function:plugin_basename',
  'function:is_multisite','function:_wp_upload_dir','function:current_time','function:wp_timezone','function:wp_timezone_string','function:_config_wp_siteurl','function:wp_timezone_override_offset',
  'function:path_join','function:path_is_absolute','function:wp_is_stream','function:wp_normalize_path','function:wp_basename','function:trailingslashit','function:untrailingslashit',
 ];
 private $lifecycle; private $binding; private array $invocation; private $configuration; private array $registration; private array $products=[]; private array $shortcodes=[];
 private string $phase='bound'; private bool $failed=false; private ?string $pending_service=null;
 private $transformer; private $system_service; private $system; private ?array $system_values=null; private $old_system; private ?array $old_system_values=null;
 private string $transformer_class=self::TRANSFORMER; private array $parcel_values=[];
 private $selected_model; private ?array $selected_model_values=null; private array $methods=[]; private array $method_values=[]; private ?array $quote=null; private ?array $packages=null; private $package; private ?array $package_values=null;
 private $proxy; private $client; private $provider; private $params; private ?array $param_values=null; private ?array $query=null; private ?array $http=null; private $response; private ?array $connection_options=null;
 private array $seen_proxies=[]; private int $requests=0; private bool $retry=false; private array $logger=[]; private array $logger_values=[]; private $postal_map;
 public function __construct(Cart_Session_Lifecycle $lifecycle,Cart_Session_Packlink_Binding $binding,array $invocation,?array $scratch) {
  $this->lifecycle=$lifecycle;$this->binding=$binding;$this->invocation=$invocation;$this->old_system=$scratch['system_info']??null;
  $this->sources();$this->binding->assert();$this->transformer_class=$binding->transformer_class();$this->configuration=$binding->configuration();
  if($this->old_system!==null){$this->exact($this->old_system,self::SYSTEM);$this->old_system_values=$this->copy($this->old_system->toArray());}
  $this->registration=[$this->configuration->getAuthorizationToken(),$this->configuration->getIntegrationId()];
  foreach($this->registration as $value){if(!self::opaque($value)){$this->refuse();}}
  $this->postal_map=self::field(self::POSTAL,null,'map');$this->shortcode_prepare();$this->capture_products();$this->logger_prepare();$this->check();
 }
 private static function field(string $class,$object,string $name){return(new \ReflectionProperty($class,$name))->getValue($object);}
 private function refuse(): never {$this->failed=true;throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
 private function sources(): void {foreach(self::SOURCES as $source){$this->lifecycle->qualify_packlink_source($source);}$this->lifecycle->qualify_packlink_native_helpers();if(\is_multisite()){$this->refuse();}}
 private function exact($object,string $class): void {if(!is_object($object)||get_class($object)!==$class){$this->refuse();}$this->lifecycle->qualify_packlink_source($class);}
 private static function opaque($value): bool {return is_string($value)&&strlen($value)>0&&strlen($value)<=16384&&$value!=='0'&&!preg_match('/[\x00-\x1F\x7F]/',$value)&&$value[0]!==' '&&substr($value,-1)!==' ';}
 private function keys(array $facts,array $keys): void {Record::keys($facts,$keys);}
 private function at(array $phases): void {if(!in_array($this->phase,$phases,true)){$this->refuse();}}
 private function copy(array $data): array {return Cart_Session_Checkout_Input::copy($data);}
 private function package_values($package): array {$this->exact($package,self::PACKAGE);return $this->copy(['weight'=>$package->weight,'width'=>$package->width,'height'=>$package->height,'length'=>$package->length]);}
 private function assert_transformer(): void {
  if($this->transformer_class!==$this->binding->transformer_class()){$this->refuse();}
  if($this->transformer!==null){$this->exact($this->transformer,$this->transformer_class);
   if(self::field($this->transformer_class,null,'instance')!==$this->transformer||self::field(self::TRANSFORMER,$this->transformer,'configuration')!==$this->configuration){$this->refuse();}
  }
 }
 private function capture_parcels(array $packages): void {
  if($packages===[]||!array_is_list($packages)){$this->refuse();}$this->packages=$packages;$this->parcel_values=[];
  foreach($packages as $key=>$package){$values=$this->package_values($package);foreach($values as $value){if(!is_scalar($value)){$this->refuse();}}$this->parcel_values[$key]=[$package,$values];}
 }
 private function assert_parcels(): void {if($this->packages!==null){if(count($this->packages)!==count($this->parcel_values)){$this->refuse();}foreach($this->packages as $key=>$package){if([$package,$this->package_values($package)]!==($this->parcel_values[$key]??null)){$this->refuse();}}}}
 private function model_values($method): array {
  $this->exact($method,'Packlink\\BusinessLogic\\ShippingMethod\\Models\\ShippingMethod');
  foreach([['getShippingServices','Packlink\\BusinessLogic\\ShippingMethod\\Models\\ShippingService'],['getPricingPolicies','Packlink\\BusinessLogic\\ShippingMethod\\Models\\ShippingPricePolicy']] as [$getter,$class]){
   $items=$method->$getter();if(!is_array($items)){$this->refuse();}foreach($items as $item){$this->exact($item,$class);}
  }
  return $this->copy($method->toArray());
 }
 private function quotes(array $quotes): void {
  $ids=[];foreach($this->methods as $method){$ids[]=$method->getId();}
  foreach($quotes as $id=>$quote){if(!in_array($id,$ids,true)||!is_array($quote)||($quote['provenance']??null)!=='live'||!is_array($quote['winner']??null)){$this->refuse();}$this->copy($quote);}
 }
 private function capture_products(): void {
  $contents=$this->invocation['package']['contents']??null;if(!is_array($contents)){$this->refuse();}
  foreach($contents as $key=>$line){$product=is_array($line)?($line['data']??null):null;$class=is_object($product)?get_class($product):'';
   if(!in_array($class,['WC_Product_Simple','WC_Product_Variation'],true)){$this->refuse();}$this->exact($product,$class);
   $store=$product->get_data_store();$storeClass=$class==='WC_Product_Variation'?'WC_Product_Variation_Data_Store_CPT':'WC_Product_Data_Store_CPT';
   if(!Cart_Session_Login_Claim::native_store($store,$storeClass)){$this->refuse();}
   $values=[];foreach(['weight','width','height','length','shipping_class_id','virtual'] as $field){$values[$field]=$product->{'get_'.$field}('edit');}
   $parent=$class==='WC_Product_Variation'?$this->copy(self::field($class,$product,'parent_data')):null;
   $line_data=$line;unset($line_data['data']);$this->copy($line_data);
   $this->products[$key]=[$product,$store,$this->copy($values),$parent];
  }
 }
 private function check_products(): void {
  foreach($this->products as [$product,$store,$before,$parent]){$values=[];if($product->get_data_store()!==$store){$this->refuse();}foreach(array_keys($before) as $field){$values[$field]=$product->{'get_'.$field}('edit');}if($this->copy($values)!==$before
   ||($parent!==null&&$this->copy(self::field('WC_Product_Variation',$product,'parent_data'))!==$parent)){$this->refuse();}}
 }
 private function shortcode_prepare(): void {
  $tags=$GLOBALS['shortcode_tags']??null;if(!is_array($tags)||array_key_exists('fee',$tags)){$this->refuse();}$this->shortcodes=$tags;
  $method=$this->invocation['method'];
  foreach(['settings','instance_settings'] as $field){$settings=self::field(Method::class,$method,$field);if(!is_array($settings)){$this->refuse();}
   foreach($settings as $key=>$expression){if($key!=='no_class_cost'&&!str_starts_with((string)$key,'class_cost_')){continue;}
    if(!is_string($expression)&&!is_int($expression)&&!is_float($expression)){$this->refuse();}
    if(preg_match_all('~\[/?([A-Za-z_][A-Za-z0-9_-]*)~',$expression,$matches)){foreach($matches[1] as $tag){if(!in_array($tag,['fee','qty','cost'],true)){$this->refuse();}}}
   }
  }
 }
 public function assert_shortcode_dispatch(string $hook): void {
  $this->check();$this->at(['quoted']);$method=$this->invocation['method'];$frame=null;
  foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,48) as $candidate){if(($candidate['class']??null)===Method::class&&($candidate['object']??null)===$method&&($candidate['function']??null)==='evaluate_cost'){$frame=$candidate;}}
  $tags=$this->shortcodes;$tags['fee']=[$method,'fee'];
  if(!$frame||($frame['file']??null)!==(new \ReflectionClass(Method::class))->getFileName()||($GLOBALS['shortcode_tags']??null)!==$tags||!in_array($hook,['pre_do_shortcode_tag','do_shortcode_tag','shortcode_atts_fee'],true)){$this->refuse();}
  $this->lifecycle->qualify_packlink_shortcode_dependencies();
 }
 private function logger_prepare(): void {
  // Existing native singleton factories, qualified before materialization. No logging here.
  foreach([self::LOGGER,self::LOGGER_CONFIG,self::SHOP_LOGGER,self::TIME] as $class){$old=self::field($class,null,'instance');if($old!==null){$this->exact($old,$class);}$now=$class::getInstance();$this->exact($now,$class);if($old!==null&&$old!==$now){$this->refuse();}$this->logger[$class]=$now;}
  $config=$this->logger[self::LOGGER_CONFIG];
  if($config->isDefaultLoggerEnabled()!==false){$this->refuse();}$config->getMinLogLevel();$config->getIntegrationName();
  if(self::field(self::LOGGER,$this->logger[self::LOGGER],'shopLogger')!==$this->logger[self::SHOP_LOGGER]
   ||self::field(self::LOGGER,$this->logger[self::LOGGER],'timeProvider')!==$this->logger[self::TIME]
   ||self::field(self::LOGGER_CONFIG,$config,'shopConfiguration')!==$this->configuration){$this->refuse();}
  foreach(['isDefaultLoggerEnabled','shopConfiguration','minLogLevel','integrationName'] as $field){$this->logger_values[$field]=self::field(self::LOGGER_CONFIG,$config,$field);}
 }
 private function check(): void {
  if($this->failed){$this->refuse();}$this->sources();$this->binding->assert();
  if($this->configuration!==$this->binding->configuration()||$this->registration!==[$this->configuration->getAuthorizationToken(),$this->configuration->getIntegrationId()]
   ||$this->postal_map!==self::field(self::POSTAL,null,'map')){$this->refuse();}
  foreach($this->logger as $class=>$object){if(self::field($class,null,'instance')!==$object){$this->refuse();}}
  foreach($this->logger_values as $field=>$value){if(self::field(self::LOGGER_CONFIG,$this->logger[self::LOGGER_CONFIG],$field)!==$value){$this->refuse();}}
  if(self::field(self::LOGGER,$this->logger[self::LOGGER],'shopLogger')!==$this->logger[self::SHOP_LOGGER]||self::field(self::LOGGER,$this->logger[self::LOGGER],'timeProvider')!==$this->logger[self::TIME]){$this->refuse();}
  if($this->old_system!==null&&$this->copy($this->old_system->toArray())!==$this->old_system_values){$this->refuse();}
  if($this->selected_model!==null&&$this->model_values($this->selected_model)!==$this->selected_model_values){$this->refuse();}
  foreach($this->methods as $key=>$method){if($this->model_values($method)!==$this->method_values[$key]){$this->refuse();}}
  $this->assert_transformer();$this->assert_parcels();
  if($this->system!==null&&$this->system->toArray()!==$this->system_values){$this->refuse();}
  if($this->package!==null&&$this->package_values($this->package)!==$this->package_values){$this->refuse();}
  if($this->proxy!==null){$this->proxy_graph();if($this->http_options()!==$this->connection_options){$this->refuse();}}
  $this->check_products();$tags=$GLOBALS['shortcode_tags']??null;$active=$this->shortcodes;$active['fee']=[$this->invocation['method'],'fee'];if($tags!==$this->shortcodes&&$tags!==$active){$this->refuse();}$this->wrapper();
 }
 /** Arguments of the actual source-qualified chain must carry the same per-occurrence wrapper. */
 private function wrapper(): void {
  $load=null;$calculator=null;$proxy=null;
  foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,48) as $frame){
   if(($frame['class']??null)===Method::class&&($frame['object']??null)===$this->invocation['method']&&($frame['function']??null)==='load_shipping_costs'){$load=$frame;}
   if(($frame['class']??null)===self::CALCULATOR&&($frame['function']??null)==='getShippingQuotes'){$calculator=$frame;}
   if(($frame['class']??null)===self::PROXY&&($frame['function']??null)==='getShippingServicesDeliveryDetails'){$proxy=$frame;}
  }
  if($load!==null&&($load['args'][2]??null)!==$this->invocation['observer']){$this->refuse();}
  if($calculator!==null&&(!$load||($calculator['args'][8]??null)!==$this->invocation['observer']||($calculator['file']??null)!==(new \ReflectionClass(Method::class))->getFileName())){$this->refuse();}
  if($proxy!==null&&(!$calculator||($proxy['object']??null)!==$this->proxy||($proxy['args'][1]??null)!==$this->invocation['observer']||($proxy['file']??null)!==(new \ReflectionClass(self::CALCULATOR))->getFileName())){$this->refuse();}
  // producer.enter/exit precede/follow load_shipping_costs, but still carry the native method occurrence.
 }
 private function proxy_graph(): void {
  $this->exact($this->proxy,self::PROXY);$this->exact($this->client,self::CLIENT);$this->exact($this->provider,self::PROVIDER);
  if(self::field(self::PROXY,$this->proxy,'configService')!==$this->configuration||self::field(self::PROXY,$this->proxy,'client')!==$this->client
   ||self::field(self::PROXY,$this->proxy,'dataProvider')!==$this->provider||self::field(self::PROXY,$this->proxy,'bffSessionId')!==null
   ||self::field(self::PROVIDER_BASE,$this->provider,'configService')!==$this->configuration||self::field(self::PROVIDER_BASE,$this->provider,'integrationId')!==null
   ||self::field(self::CLIENT_BASE,$this->client,'autoConfigurationMode')!==false){$this->refuse();}
  $config=self::field(self::CLIENT_BASE,$this->client,'configService');if($config!==null&&$config!==$this->configuration){$this->refuse();}
  $options=self::field(self::CLIENT_BASE,$this->client,'httpConfigurationOptions');if($options!==null&&$options!==$this->connection_options){$this->refuse();}
  if(self::field(self::CLIENT_BASE,$this->client,'taskRunnerConfig')!==null){$this->refuse();}
  if(in_array($this->phase,['proxy_resolution','proxy','proxy_entered','registered'],true)
   &&(self::field(self::CLIENT,$this->client,'curlOptions')!==null||self::field(self::CLIENT,$this->client,'curlSession')!==null
    ||self::field(self::CLIENT,$this->client,'followLocation')!==true)){$this->refuse();}
 }
 /** Read only actual configuration options; native Curl will perform its own unchanged initialization. */
 private function http_options(): array {
  $options=$this->configuration->getHttpConfigurationOptions('api.packlink.com');if(!is_array($options)){$this->refuse();}$map=[];
  foreach($options as $option){$this->exact($option,'Logeecom\\Infrastructure\\Http\\DTO\\Options');$name=$option->getName();$value=$option->getValue();if((!is_string($name)&&!is_int($name))||(!is_scalar($value)&&$value!==null)||array_key_exists($name,$map)){$this->refuse();}$map[$name]=$value;}
  return $this->copy($map);
 }
 private function search($params): void {
  $this->exact($params,self::SEARCH);if(!$this->quote||$params->serviceId!==null||$params->fromCountry!==$this->quote['from_country']||$params->fromZip!==$this->quote['from_zip']||$params->toCountry!==$this->quote['to_country']
   ||$params->toZip!==($this->retry?$this->quote['to_zip']:self::POSTAL::transform($this->quote['to_country'],$this->quote['to_zip']))||$params->packages!==[$this->package]){$this->refuse();}
  $values=[$params->serviceId,$params->fromCountry,$params->fromZip,$params->toCountry,$params->toZip,$this->package_values($this->package)];
  $query=$this->copy($params->toArray());if($this->params!==null&&($params!==$this->params||$values!==$this->param_values||$query!==$this->query)){$this->refuse();}
  $this->params=$params;$this->param_values=$values;$this->query=$query;
 }
 public function observe(string $stage,array $facts): void {
  try {$this->check();switch($stage){
   case 'producer.enter':
    $this->keys($facts,['entry','method','package']);$this->at(['bound']);if($facts['entry']!==$this->invocation['entry']||$facts['method']!==$this->invocation['method']||$facts['package']!==$this->invocation['package']){$this->refuse();}$this->phase='entered';break;
   case 'producer.methods':
    $this->keys($facts,['method','shipping_method','methods']);$this->at(['entered']);if($facts['method']!==$this->invocation['method']||!is_array($facts['methods'])||!$facts['methods']){$this->refuse();}
    $this->exact($facts['shipping_method'],'Packlink\\BusinessLogic\\ShippingMethod\\Models\\ShippingMethod');
    $this->selected_model=$facts['shipping_method'];$this->selected_model_values=$this->model_values($this->selected_model);
    $selected=0;$ids=[];foreach($facts['methods'] as $key=>$method){$this->exact($method,'Packlink\\BusinessLogic\\ShippingMethod\\Models\\ShippingMethod');
     if($method->getId()<=0||$method->isDestinationDropOff()||$method->isDepartureDropOff()||$method->getDdpBehavior()!=='none'){$this->refuse();}
     $id=$method->getId();if(in_array($id,$ids,true)){$this->refuse();}$ids[]=$id;$this->methods[$key]=$method;$this->method_values[$key]=$this->model_values($method);if($id===$this->selected_model->getId()){if($this->method_values[$key]!==$this->selected_model_values){$this->refuse();}++$selected;}}
    if($selected!==1){$this->refuse();}$load=null;foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,48) as $frame){if(($frame['class']??null)===Method::class&&($frame['object']??null)===$this->invocation['method']&&($frame['function']??null)==='load_shipping_costs'){$load=$frame;}}if(!$load||($load['args'][1]??null)!==$this->selected_model){$this->refuse();}$this->phase='methods';break;
   case 'producer.cache_hit':
    $this->keys($facts,['method','package','quotes','system_info']);$this->at(['methods']);if($facts['method']!==$this->invocation['method']||$facts['package']!==$this->invocation['package']||!is_array($facts['quotes'])){$this->refuse();}
    $this->exact($facts['system_info'],self::SYSTEM);if($facts['system_info']=== $this->old_system&&$this->old_system!==null){$this->refuse();}$this->system=$facts['system_info'];$this->system_values=$this->copy($this->system->toArray());$this->quotes($facts['quotes']);$this->phase='quoted';break;
   case 'quote.enter':
    $this->keys($facts,['methods','from_country','from_zip','to_country','to_zip','packages','total_price','system_id']);$this->at(['methods']);
    if($facts['methods']!==$this->methods||!is_array($facts['packages'])||$facts['system_id']!=='woocommerce'||!is_numeric($facts['total_price'])||!is_finite((float)$facts['total_price'])||$facts['total_price']<0){$this->refuse();}
    foreach(['from_country','from_zip','to_country','to_zip'] as $key){if(!is_string($facts[$key])||$facts[$key]===''){$this->refuse();}}
    $this->capture_parcels($facts['packages']);$this->quote=$facts;$this->phase='transformer_resolution';break;
   case 'service.before':
    $this->keys($facts,['service']);if($this->pending_service!==null||!isset(self::SERVICES[$facts['service']])){$this->refuse();}
    $expected=match($this->phase){'transformer_resolution'=>self::TRANSFORMER,'system_resolution'=>'Packlink\\BusinessLogic\\SystemInformation\\SystemInfoService','proxy_resolution'=>'Packlink\\BusinessLogic\\Http\\Interfaces\\Proxy',default=>null};
    if($facts['service']!==$expected){$this->refuse();}$this->pending_service=$expected;break;
   case 'service.after':
    $this->keys($facts,['service','object']);if($this->pending_service===null||$facts['service']!==$this->pending_service){$this->refuse();}$this->exact($facts['object'],$this->pending_service===self::TRANSFORMER?$this->transformer_class:self::SERVICES[$this->pending_service]);
    if($this->phase==='transformer_resolution'){$this->transformer=$facts['object'];$this->assert_transformer();$this->phase='transformer';}
    elseif($this->phase==='system_resolution'){$this->system_service=$facts['object'];$this->phase='system';}
    else{foreach($this->seen_proxies as $old){if($old===$facts['object']){$this->refuse();}}$this->proxy=$facts['object'];$this->seen_proxies[]=$this->proxy;$this->client=self::field(self::PROXY,$this->proxy,'client');$this->provider=self::field(self::PROXY,$this->proxy,'dataProvider');$this->connection_options=$this->http_options();$this->proxy_graph();$this->phase='proxy';}
    $this->pending_service=null;break;
   case 'transformer.before':case 'transformer.after':
    $after=$stage==='transformer.after';$this->keys($facts,$after?['transformer','packages','package']:['transformer','packages']);$this->at([$after?'transforming':'transformer']);
    if($facts['transformer']!==$this->transformer||$facts['packages']!==$this->packages){$this->refuse();}
    if($after){$this->package=$facts['package'];$this->package_values=$this->package_values($this->package);$this->phase='system_resolution';}else{$this->phase='transforming';}break;
   case 'system_info.before':case 'system_info.after':
    $after=$stage==='system_info.after';$this->keys($facts,$after?['service','system_id','system_info']:['service','system_id']);$this->at([$after?'system_read':'system']);
    if($facts['service']!==$this->system_service||$facts['system_id']!=='woocommerce'){$this->refuse();}
    if($after){$this->exact($facts['system_info'],self::SYSTEM);if($facts['system_info']===$this->old_system&&$this->old_system!==null){$this->refuse();}$this->system=$facts['system_info'];$this->system_values=$this->copy($this->system->toArray());
     if($this->system->systemId!=='woocommerce'||$this->system->currencies!==[\get_woocommerce_currency()]){$this->refuse();}$this->phase='proxy_resolution';}else{$this->phase='system_read';}break;
   case 'proxy.enter':case 'proxy.before_registration':
    $this->keys($facts,['proxy','params']);$this->at([$stage==='proxy.enter'?'proxy':'proxy_entered']);if($facts['proxy']!==$this->proxy){$this->refuse();}$this->search($facts['params']);$this->phase=$stage==='proxy.enter'?'proxy_entered':'registered';break;
   case 'http.before':
    $this->keys($facts,['proxy','client','params','method','url','headers','body']);$this->at(['registered']);$this->search($facts['params']);
    $headers=['accept'=>'Accept: application/json','content'=>'Content-Type: application/json','token'=>'Authorization: '.$this->registration[0],'Module-Version'=>'X-Module-Version: '.$this->configuration->getModuleVersion(),'Ecommerce-Name'=>'X-Ecommerce-Name: '.$this->configuration->getECommerceName(),'Ecommerce-Version'=>'X-Ecommerce-Version: '.$this->configuration->getECommerceVersion()];
    if($facts['proxy']!==$this->proxy||$facts['client']!==$this->client||$facts['method']!=='GET'||$facts['url']!=='https://api.packlink.com/v1/services?'.http_build_query($this->query)||$facts['headers']!==$headers||$facts['body']!==''||++$this->requests>2){$this->refuse();}
    $this->http=$facts;$this->phase='http';break;
   case 'http.after':
    $this->keys($facts,['proxy','client','params','response']);$this->at(['http']);$this->search($facts['params']);
    if($facts['proxy']!==$this->proxy||$facts['client']!==$this->client){$this->refuse();}$this->exact($facts['response'],'Logeecom\\Infrastructure\\Http\\HttpResponse');$this->response=$facts['response'];$this->phase='response';break;
   case 'postal.retry':
    $this->keys($facts,['from_postcode','to_postcode','error']);$this->at(['response']);$error=$facts['error'];
    if($this->retry||$this->requests!==1||!$error instanceof \Logeecom\Infrastructure\Http\Exceptions\HttpBaseException||$error->getCode()!==400||$error->getMessage()!=='Location not valid for the input data'||$facts['from_postcode']!==$this->params->toZip||$facts['to_postcode']!==$this->quote['to_zip']||$facts['from_postcode']===$facts['to_postcode']){$this->refuse();}
    $this->retry=true;$this->proxy=null;$this->params=null;$this->param_values=null;$this->query=null;$this->http=null;$this->response=null;$this->phase='proxy_resolution';break;
   case 'quote.exit':
    $this->keys($facts,['quotes','system_info']);$this->at(['response']);if($this->pending_service!==null||$facts['system_info']!==$this->system||!is_array($facts['quotes'])){$this->refuse();}
    $this->quotes($facts['quotes']);$this->phase='quoted';break;
   case 'producer.exit':
    $this->keys($facts,['entry','method','package']);$this->at(['entered','quoted']);if(($GLOBALS['shortcode_tags']??null)!==$this->shortcodes){$this->refuse();}if($facts['entry']!==$this->invocation['entry']||$facts['method']!==$this->invocation['method']||$facts['package']!==$this->invocation['package']){$this->refuse();}$this->phase='closed';break;
   case 'producer.failure':case 'quote.failure':$this->refuse();
   default:$this->refuse();
  }$this->check();}catch(\Throwable $error){$this->failed=true;throw $error;}
 }
}
