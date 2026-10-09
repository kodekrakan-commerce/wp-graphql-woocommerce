<?php
/** Finite, request-local physical Packlink bootstrap binding. No scope or rate authority by itself. */
namespace WPGraphQL\WooCommerce\Utils;

final class Cart_Session_Packlink_Binding {
 private const PLUGIN='Packlink\\WooCommerce\\Plugin';
 private const ADAPTER='Packlink\\WooCommerce\\Components\\Checkout\\Guarded_Checkout_Adapter';
 private const CHECKOUT='Packlink\\WooCommerce\\Components\\Checkout\\Checkout_Handler';
 private const SURCHARGE='Packlink\\WooCommerce\\Components\\Checkout\\Surcharge_Handler';
 private const DDP='Packlink\\WooCommerce\\Components\\Checkout\\Ddp_Fee_Handler';
 private const CONFIG='Packlink\\WooCommerce\\Components\\Services\\Config_Service';
 private const OFFLINE='Packlink\\WooCommerce\\Components\\Services\\Offline_Payments_Service';
 private const SERVICE_REGISTER='Logeecom\\Infrastructure\\ServiceRegister';
 private const REPOSITORY_REGISTER='Logeecom\\Infrastructure\\ORM\\RepositoryRegistry';
 private const REPOSITORY='Packlink\\WooCommerce\\Components\\Repositories\\Base_Repository';
 private const SHIPPING_SERVICE='Packlink\\BusinessLogic\\ShippingMethod\\ShippingMethodService';
 private const SHOP_SERVICE='Packlink\\WooCommerce\\Components\\ShippingMethod\\Shop_Shipping_Method_Service';
 private const TRANSFORMER='Packlink\\BusinessLogic\\ShippingMethod\\PackageTransformer';
 private const MU_TRANSFORMER='WL_Packlink_Smart_Package_Transformer';
 public const MU_TRANSFORMER_SOURCES=['function:wl_init_smart_package_transformer',self::MU_TRANSFORMER];
 private const ENTITIES=['Logeecom\\Infrastructure\\Configuration\\ConfigEntity','Packlink\\BusinessLogic\\ShippingMethod\\Models\\ShippingMethod','Packlink\\WooCommerce\\Components\\ShippingMethod\\Shipping_Method_Map'];
 /** Constructor, finite row decoder and nested DTO dependencies, before any read frame. */
 public const SOURCES=[self::class,self::PLUGIN,self::ADAPTER,self::CHECKOUT,self::SURCHARGE,self::DDP,self::CONFIG,self::OFFLINE,
  self::SERVICE_REGISTER,self::REPOSITORY_REGISTER,self::REPOSITORY,self::SHIPPING_SERVICE,self::SHOP_SERVICE,
  'Logeecom\\Infrastructure\\Singleton','Logeecom\\Infrastructure\\Configuration\\Configuration','Logeecom\\Infrastructure\\Configuration\\ConfigEntity',
  'Logeecom\\Infrastructure\\ORM\\Entity','Logeecom\\Infrastructure\\ORM\\Interfaces\\RepositoryInterface',
  'Logeecom\\Infrastructure\\ORM\\Configuration\\EntityConfiguration','Logeecom\\Infrastructure\\ORM\\Configuration\\IndexMap',
  'Logeecom\\Infrastructure\\ORM\\Utility\\IndexHelper','Logeecom\\Infrastructure\\ORM\\QueryFilter\\QueryFilter','Logeecom\\Infrastructure\\ORM\\QueryFilter\\QueryCondition',
  'Logeecom\\Infrastructure\\ORM\\QueryFilter\\Operators','Packlink\\BusinessLogic\\BaseService','Packlink\\BusinessLogic\\ShippingMethod\\Interfaces\\ShippingMethodServiceInterface',
  'Logeecom\\Infrastructure\\ORM\\Exceptions\\QueryFilterInvalidParamException','Logeecom\\Infrastructure\\ORM\\Exceptions\\RepositoryNotRegisteredException',
  'Packlink\\WooCommerce\\Components\\Utility\\Database','Packlink\\BusinessLogic\\Configuration',
  'Packlink\\BusinessLogic\\Controllers\\CashOnDeliveryController','Packlink\\BusinessLogic\\Controllers\\ShippingMethodController',
  'Packlink\\BusinessLogic\\CashOnDelivery\\Services\\CashOnDeliveryService','Packlink\\BusinessLogic\\CashOnDelivery\\Interfaces\\CashOnDeliveryServiceInterface',
  'Packlink\\BusinessLogic\\CashOnDelivery\\Model\\CashOnDelivery','Packlink\\BusinessLogic\\CashOnDelivery\\Services\\OfflinePaymentsServices',
  'Packlink\\BusinessLogic\\ShippingMethod\\Interfaces\\ShopShippingMethodService','Packlink\\BusinessLogic\\ShippingMethod\\Models\\ShippingMethod',
  'Packlink\\WooCommerce\\Components\\ShippingMethod\\Shipping_Method_Map','Packlink\\BusinessLogic\\DTO\\FrontDtoFactory','Packlink\\BusinessLogic\\DTO\\FrontDto',
  'Packlink\\BusinessLogic\\Warehouse\\Warehouse','Packlink\\BusinessLogic\\Http\\DTO\\ParcelInfo',
  'Packlink\\BusinessLogic\\ShippingMethod\\Models\\ShippingPricePolicy','Packlink\\BusinessLogic\\ShippingMethod\\Models\\ShippingService',
  'Packlink\\BusinessLogic\\ShippingMethod\\Models\\CashOnDeliveryConfig',
  'Packlink\\WooCommerce\\Components\\Services\\System_Info_Service','Packlink\\BusinessLogic\\SystemInformation\\SystemInfoService',
 ];
 /** Exact selected bootstrap delegate declarations; never invoke a discovered replacement. */
 private const DELEGATES=[
  'Logeecom\\Infrastructure\\Configuration\\Configuration'=>['Packlink\\WooCommerce\\Components\\Bootstrap_Component',88,90],
  'Packlink\\BusinessLogic\\ShippingMethod\\ShippingMethodService'=>['Packlink\\BusinessLogic\\BootstrapComponent',149,151],
  'Packlink\\BusinessLogic\\ShippingMethod\\Interfaces\\ShopShippingMethodService'=>['Packlink\\WooCommerce\\Components\\Bootstrap_Component',190,192],
  'Packlink\\BusinessLogic\\CashOnDelivery\\Services\\OfflinePaymentsServices'=>['Packlink\\WooCommerce\\Components\\Bootstrap_Component',176,178],
  'Packlink\\BusinessLogic\\CashOnDelivery\\Interfaces\\CashOnDeliveryServiceInterface'=>['Packlink\\BusinessLogic\\BootstrapComponent',264,266],
  'Packlink\\BusinessLogic\\CountryLabels\\Interfaces\\CountryService'=>['Packlink\\BusinessLogic\\BootstrapComponent',283,288],
  'Packlink\\BusinessLogic\\FileResolver\\FileResolverService'=>['Packlink\\WooCommerce\\Components\\Bootstrap_Component',234,240],
  'Packlink\\BusinessLogic\\ShippingMethod\\PackageTransformer'=>['Packlink\\BusinessLogic\\BootstrapComponent',209,211],
  'Packlink\\BusinessLogic\\SystemInformation\\SystemInfoService'=>['Packlink\\WooCommerce\\Components\\Bootstrap_Component',227,229],
  'Packlink\\BusinessLogic\\Http\\Interfaces\\Proxy'=>['Packlink\\BusinessLogic\\BootstrapComponent',90,100],
  'Logeecom\\Infrastructure\\Http\\HttpClient'=>['Packlink\\WooCommerce\\Components\\Bootstrap_Component',213,215],
  'Packlink\\BusinessLogic\\IntegrationRegistration\\Interfaces\\IntegrationRegistrationDataProviderInterface'=>['Packlink\\WooCommerce\\Components\\Bootstrap_Component',95,99],
  'Logeecom\\Infrastructure\\Logger\\Interfaces\\ShopLoggerAdapter'=>['Packlink\\WooCommerce\\Components\\Bootstrap_Component',169,171],
  'Logeecom\\Infrastructure\\Utility\\TimeProvider'=>['Logeecom\\Infrastructure\\BootstrapComponent',33,35],
  'Packlink\\BusinessLogic\\Brand\\BrandConfigurationService'=>['Packlink\\WooCommerce\\Components\\Bootstrap_Component',162,164],
 ];
 private $lifecycle; private $handler; private $plugin; private $adapter; private $resolver;
 private string $transformer_class=self::TRANSFORMER;
 private $handlers=[]; private $graph=[]; private $delegates=[]; private $registry; private $repo_map=[];
 private $cod_repositories=[]; private $repos=[]; private $dto_map=[]; private $installed=false; private $failed=false;
 private $shipping_repository; private $shop_repository; private $shipping_graph=[]; private $config_repository; private $system_id; private $read_frame=false; private $translation; private $configuration; private $shipping_service; private $shop_service;
 public function __construct(Cart_Session_Lifecycle $lifecycle,QL_Session_Handler $handler) {$this->lifecycle=$lifecycle;$this->handler=$handler;}
 /** Only named selected native declarations are reflected; no arbitrary object snapshot. */
 private static function field($class,$object,string $name) {return (new \ReflectionProperty($class,$name))->getValue($object);}
 private function refuse(?\Throwable $error=null): never {$this->failed=true;$this->handler->fail_checkout_order($error);}
 private function source(string $class): void {$this->lifecycle->qualify_packlink_source($class);}
 private function exact($object,string $class): void {if(!is_object($object)||get_class($object)!==$class){$this->refuse();}$this->source($class);}
 /** Fixed MU declaration/alias only; never materialize its singleton while binding. */
 private function assert_mu_transformer(): void {
  foreach(self::MU_TRANSFORMER_SOURCES as $source){$this->source($source);}$this->source(self::TRANSFORMER);
  $function=new \ReflectionFunction('wl_init_smart_package_transformer');$class=new \ReflectionClass(self::MU_TRANSFORMER);
  if(!class_exists('WL\\Packlink\\Smart_Package_Transformer',false)){$this->refuse();}$alias=new \ReflectionClass('WL\\Packlink\\Smart_Package_Transformer');
  if($class->getName()!==self::MU_TRANSFORMER||$alias->getName()!==self::MU_TRANSFORMER||$class->getParentClass()?->getName()!==self::TRANSFORMER
   ||$class->getFileName()!==$function->getFileName()||$alias->getFileName()!==$function->getFileName()){$this->refuse();}
 }
 private function capture_delegate(string $key,\Closure $delegate,string $scope,int $start,int $end): void {
  $r=new \ReflectionFunction($delegate);$declaring=$r->getClosureScopeClass();
  if($r->getClosureThis()!==null||$r->getStaticVariables()!==[]||$r->getNumberOfParameters()!==0){$this->refuse();}
  if($declaring&&$declaring->getName()===$scope&&$r->getFileName()===(new \ReflectionClass($scope))->getFileName()&&$r->getStartLine()===$start&&$r->getEndLine()===$end){$this->source($scope);}
  elseif($key===self::TRANSFORMER&&$declaring===null&&$r->getStartLine()===61&&$r->getEndLine()===63){
   $this->assert_mu_transformer();if($r->getFileName()!==(new \ReflectionFunction('wl_init_smart_package_transformer'))->getFileName()){$this->refuse();}$this->transformer_class=self::MU_TRANSFORMER;
  }else{$this->refuse();}
  $this->delegates[$key]=$delegate;
 }
 public function transformer_class(): string {if(!$this->installed||$this->failed){$this->refuse();}return $this->transformer_class;}
 private function remember($object,string $class,array $fields): void {
  $this->exact($object,$class);$values=[];foreach($fields as $field){$values[$field]=self::field($class,$object,$field);}
  $this->graph[]=[$object,$class,$values];
 }
 private function assert_cart_callbacks(): void {
  if($this->callback('woocommerce_package_rates',10,self::CHECKOUT,'check_additional_packlink_rate',1)!==$this->handlers['address']||$this->callback('woocommerce_package_rates',20,self::CHECKOUT,'reset_stale_ddp_selection',1)!==$this->handlers['address']||$this->callback('woocommerce_cart_calculate_fees',20,self::DDP,'add_fee',1)!==$this->handlers['ddp']){$this->refuse();}
 }
 private function callback(string $hook,int $priority,string $class,string $method,int $arity) {
  $registry=$GLOBALS['wp_filter'][$hook]??null;$found=[];
  if(!$registry instanceof \WP_Hook||get_class($registry)!=='WP_Hook'){$this->refuse();}
  foreach($registry->callbacks[$priority]??[] as $row){$c=$row['function']??null;
   if(is_array($c)&&count($c)===2&&is_object($c[0])&&get_class($c[0])===$class&&$c[1]===$method){if(($row['accepted_args']??null)!==$arity){$this->refuse();}$found[]=$c[0];}}
  if(count($found)!==1){$this->refuse();}$this->source($class);return $found[0];
 }
 public function install(\Closure $resolver): void {
  try {
   if($this->installed||$this->failed){$this->refuse();}$this->lifecycle->assert_packlink_binding_owner($this);
   foreach(array_merge(self::SOURCES,Cart_Session_Ordinary_Checkout_Receipt::PACKLINK_RECEIPT_SOURCES) as $class){$this->source($class);}
   $this->plugin=self::field(self::PLUGIN,null,'instance');$this->exact($this->plugin,self::PLUGIN);
   $this->adapter=self::PLUGIN::guarded_checkout_adapter();$this->exact($this->adapter,self::ADAPTER);
   if(self::field(self::PLUGIN,$this->plugin,'guarded_checkout_adapter')!==$this->adapter||$this->plugin->db!==($GLOBALS['wpdb']??null)){$this->refuse();}
   $this->handlers['address']=$this->callback('woocommerce_checkout_create_order',10,self::CHECKOUT,'checkout_update_shipping_address',2);
   if($this->callback('woocommerce_checkout_update_order_meta',10,self::CHECKOUT,'checkout_update_drop_off',2)!==$this->handlers['address']){$this->refuse();}
   $this->handlers['surcharge']=$this->callback('woocommerce_checkout_create_order',20,self::SURCHARGE,'add_surcharge_to_order',1);
   $this->handlers['ddp']=$this->callback('woocommerce_checkout_create_order',25,self::DDP,'prepare_on_order',2);
   if($this->callback('woocommerce_checkout_update_order_meta',30,self::DDP,'persist_on_order',1)!==$this->handlers['ddp']){$this->refuse();}
   $this->assert_cart_callbacks();
   $config=self::field(self::CONFIG,null,'instance');$this->exact($config,self::CONFIG);$this->configuration=$config;
   $this->source('Logeecom\\Infrastructure\\Configuration\\Configuration');$this->remember($config,self::CONFIG,['context']);
   $this->shipping_service=self::field(self::SHIPPING_SERVICE,null,'instance');$this->exact($this->shipping_service,self::SHIPPING_SERVICE);
   $this->shop_service=self::field(self::SHOP_SERVICE,null,'instance');$this->exact($this->shop_service,self::SHOP_SERVICE);
   if(self::field(self::SHIPPING_SERVICE,$this->shipping_service,'shopShippingMethodService')!==$this->shop_service){$this->refuse();}
   $this->remember($this->shipping_service,self::SHIPPING_SERVICE,['shopShippingMethodService']);
   $this->shipping_repository=self::field(self::SHIPPING_SERVICE,$this->shipping_service,'shippingMethodRepository');
   $this->shop_repository=self::field(self::SHOP_SERVICE,$this->shop_service,'repository');
   if(self::field(self::PLUGIN,$this->plugin,'config_service')!==$config){$this->refuse();}
   $this->remember($this->plugin,self::PLUGIN,['db','config_service','guarded_checkout_adapter']);
   foreach($this->handlers as $handler){$class=get_class($handler);
    if(self::field($class,$handler,'guarded_checkout_adapter')!==$this->adapter){$this->refuse();}
    $fields=['guarded_checkout_adapter'];
    if($class!==self::DDP){$fields[]='offline_payments_service';$offline=self::field($class,$handler,'offline_payments_service');$this->exact($offline,self::OFFLINE);
     if(self::field(self::OFFLINE,$offline,'configuration')!==$config){$this->refuse();}
     $this->remember($offline,self::OFFLINE,['controller','shippingMethodController','configuration','cashOnDeliveryService','knownOffline']);
     $controller=self::field(self::OFFLINE,$offline,'controller');$this->remember($controller,'Packlink\\BusinessLogic\\Controllers\\CashOnDeliveryController',['configuration','cashOnDeliveryService']);
     $shipping=self::field(self::OFFLINE,$offline,'shippingMethodController');$this->remember($shipping,'Packlink\\BusinessLogic\\Controllers\\ShippingMethodController',['shippingMethodService','shopShippingService','systemInfoService','configService','customsConfigured']);
     if(self::field($controller,$controller,'configuration')!==$config||self::field($shipping,$shipping,'shippingMethodService')!==$this->shipping_service
      ||self::field($shipping,$shipping,'shopShippingService')!==$this->shop_service||!in_array(self::field($shipping,$shipping,'configService'),[null,$config],true)){$this->refuse();}
     $system=self::field($shipping,$shipping,'systemInfoService');$this->remember($system,'Packlink\\WooCommerce\\Components\\Services\\System_Info_Service',[]);
     foreach([self::field(self::OFFLINE,$offline,'cashOnDeliveryService'),self::field('Packlink\\BusinessLogic\\Controllers\\CashOnDeliveryController',$controller,'cashOnDeliveryService')] as $cod){
      $codClass='Packlink\\BusinessLogic\\CashOnDelivery\\Services\\CashOnDeliveryService';$this->exact($cod,$codClass);
      if(self::field($codClass,$cod,'configurationService')!==$config){$this->refuse();}
      $repository=self::field($codClass,$cod,'repository');$this->assert_repository('Packlink\\BusinessLogic\\CashOnDelivery\\Model\\CashOnDelivery',$repository);$this->cod_repositories[]=$repository;
      $this->remember($cod,$codClass,['repository','configurationService']);
     }
    }$this->remember($handler,$class,$fields);
   }
   $this->registry=self::field(self::SERVICE_REGISTER,null,'instance');$this->exact($this->registry,self::SERVICE_REGISTER);
   $services=self::field(self::SERVICE_REGISTER,$this->registry,'services');
   foreach(self::DELEGATES as $key=>[$scope,$start,$end]){$this->source($scope);$delegate=$services[$key]??null;
    if(!$delegate instanceof \Closure){$this->refuse();}$this->capture_delegate($key,$delegate,$scope,$start,$end);
   }
   $this->source('function:get_current_blog_id');$this->system_id=\get_current_blog_id();
   $this->config_repository=self::field(self::CONFIG,$config,'repository');
   $registrations=self::field(self::REPOSITORY_REGISTER,null,'repositories');$instances=self::field(self::REPOSITORY_REGISTER,null,'instantiated');
   foreach(self::ENTITIES as $entity){$this->source($entity);if(($registrations[$entity]??null)!==self::REPOSITORY){$this->refuse();}$this->repo_map[$entity]=self::REPOSITORY;$this->repos[$entity]=$instances[$entity]??null;if($this->repos[$entity]!==null){$this->assert_repository($entity,$this->repos[$entity]);}}
   $map=self::field('Packlink\\BusinessLogic\\DTO\\FrontDtoFactory',null,'registry');
   foreach(['Packlink\\BusinessLogic\\Warehouse\\Warehouse','Packlink\\BusinessLogic\\Http\\DTO\\ParcelInfo','Packlink\\BusinessLogic\\ShippingMethod\\Models\\ShippingPricePolicy'] as $dto){$key=$dto::CLASS_KEY;if(($map[$key]??null)!==$dto){$this->refuse();}$this->dto_map[$key]=$dto;}
   $r=new \ReflectionFunction($resolver);
   if($r->getClosureThis()!==$this->lifecycle||$r->getClosureScopeClass()?->getName()!==Cart_Session_Lifecycle::class||$r->getFileName()!==(new \ReflectionClass($this->lifecycle))->getFileName()||$r->getNumberOfParameters()!==0||$r->getStaticVariables()!==[]){$this->refuse();}
   if(self::field(self::ADAPTER,$this->adapter,'scope_resolver_bound')!==false||self::field(self::ADAPTER,$this->adapter,'scope_resolver')!==null||self::field(self::ADAPTER,$this->adapter,'resolving')!==false||self::field(self::ADAPTER,$this->adapter,'failed')!==false){$this->refuse();}
   $this->resolver=$resolver;$this->adapter->bind_scope_resolver($resolver);$this->installed=true;$this->assert();
  } catch(\Throwable $error){$this->refuse($error);}
 }
 private function assert_repository(string $entity,$repository): void {
  $this->exact($repository,self::REPOSITORY);$this->source('Packlink\\WooCommerce\\Components\\Utility\\Database');
  if(self::field(self::REPOSITORY,$repository,'entity_class')!==$entity||self::field(self::REPOSITORY,$repository,'db')!==($GLOBALS['wpdb']??null)
   ||self::field(self::REPOSITORY,$repository,'table_name')!==$GLOBALS['wpdb']->prefix.\Packlink\WooCommerce\Components\Utility\Database::BASE_TABLE){$this->refuse();}
 }
 /** Permit exactly absent-to-native repository initialization in the qualified loader frame. */
 public function capture_loaded_repositories(): void {
  if(!$this->read_frame){$this->refuse();}$this->assert();$instances=self::field(self::REPOSITORY_REGISTER,null,'instantiated');
  $config_repo=self::field(self::CONFIG,$this->configuration,'repository');
  if($config_repo!==null){if(($instances[self::ENTITIES[0]]??null)!==$config_repo){$this->refuse();}$this->assert_repository(self::ENTITIES[0],$config_repo);if($this->config_repository!==null&&$this->config_repository!==$config_repo){$this->refuse();}$this->config_repository=$config_repo;}
  foreach([[self::SHIPPING_SERVICE,$this->shipping_service,'shippingMethodRepository','shipping_repository',self::ENTITIES[1]],[self::SHOP_SERVICE,$this->shop_service,'repository','shop_repository',self::ENTITIES[2]]] as [$class,$service,$field,$slot,$entity]){
   $now=self::field($class,$service,$field);if($this->$slot!==null&&$this->$slot!==$now){$this->refuse();}
   if($now!==null){if(($instances[$entity]??null)!==$now){$this->refuse();}$this->assert_repository($entity,$now);$this->$slot=$now;}
  }
  foreach(self::ENTITIES as $entity){$now=$instances[$entity]??null;if($this->repos[$entity]!==null&&$this->repos[$entity]!==$now){$this->refuse();}if($now!==null){$this->assert_repository($entity,$now);$this->repos[$entity]=$now;}}
 }
 public function assert(): void {
  if(!$this->installed||$this->failed){$this->refuse();}$this->lifecycle->assert_packlink_binding_owner($this);$this->assert_cart_callbacks();
  foreach(array_merge(self::SOURCES,Cart_Session_Ordinary_Checkout_Receipt::PACKLINK_RECEIPT_SOURCES) as $source){$this->source($source);}$this->source(Cart_Session_Lifecycle::class);
  if($this->plugin->db!==($GLOBALS['wpdb']??null)||self::field(self::PLUGIN,null,'instance')!==$this->plugin||self::PLUGIN::guarded_checkout_adapter()!==$this->adapter
   ||self::field(self::ADAPTER,$this->adapter,'scope_resolver_bound')!==true||self::field(self::ADAPTER,$this->adapter,'scope_resolver')!==$this->resolver||self::field(self::ADAPTER,$this->adapter,'failed')!==false){$this->refuse();}
  $r=new \ReflectionFunction($this->resolver);if($r->getClosureThis()!==$this->lifecycle||$r->getClosureScopeClass()?->getName()!==Cart_Session_Lifecycle::class){$this->refuse();}
  $resolving=self::field(self::ADAPTER,$this->adapter,'resolving');if(!is_bool($resolving)){$this->refuse();}if($resolving){$this->assert_resolver_frame();}
  foreach($this->graph as [$object,$class,$values]){$this->source($class);foreach($values as $key=>$value){if(self::field($class,$object,$key)!==$value){$this->refuse();}}}
  $this->source(self::SERVICE_REGISTER);$this->source(self::REPOSITORY_REGISTER);$this->source('function:get_current_blog_id');
  if(\get_current_blog_id()!==$this->system_id){$this->refuse();}
  $config_repo=self::field(self::CONFIG,$this->configuration,'repository');if($config_repo!==$this->config_repository&&!($this->read_frame&&$this->config_repository===null)){$this->refuse();}if($config_repo!==null){$this->assert_repository(self::ENTITIES[0],$config_repo);}
  if(self::field(self::SERVICE_REGISTER,null,'instance')!==$this->registry){$this->refuse();}$services=self::field(self::SERVICE_REGISTER,$this->registry,'services');
  foreach($this->delegates as $key=>$delegate){if($key===self::TRANSFORMER&&$this->transformer_class===self::MU_TRANSFORMER){$this->assert_mu_transformer();}else{$this->source(self::DELEGATES[$key][0]);}if(($services[$key]??null)!==$delegate){$this->refuse();}}
  if(self::field(self::CONFIG,null,'instance')!==$this->configuration||self::field(self::SHIPPING_SERVICE,null,'instance')!==$this->shipping_service||self::field(self::SHOP_SERVICE,null,'instance')!==$this->shop_service){$this->refuse();}
  foreach([[self::SHIPPING_SERVICE,$this->shipping_service,'shippingMethodRepository',$this->shipping_repository,self::ENTITIES[1]],[self::SHOP_SERVICE,$this->shop_service,'repository',$this->shop_repository,self::ENTITIES[2]]] as [$class,$service,$field,$old,$entity]){
   $now=self::field($class,$service,$field);if($now!==$old&&!($this->read_frame&&$old===null)){$this->refuse();}if($now!==null){$this->assert_repository($entity,$now);}
  }
  foreach($this->cod_repositories as $repository){$this->assert_repository('Packlink\\BusinessLogic\\CashOnDelivery\\Model\\CashOnDelivery',$repository);}
  $map=self::field(self::REPOSITORY_REGISTER,null,'repositories');$instances=self::field(self::REPOSITORY_REGISTER,null,'instantiated');
  foreach($this->repo_map as $entity=>$class){if(($map[$entity]??null)!==$class){$this->refuse();}if(($instances[$entity]??null)!==$this->repos[$entity]&&!($this->read_frame&&$this->repos[$entity]===null)){$this->refuse();}if($this->repos[$entity]!==null){$this->assert_repository($entity,$this->repos[$entity]);}}
  $this->source('Packlink\\BusinessLogic\\DTO\\FrontDtoFactory');$dtos=self::field('Packlink\\BusinessLogic\\DTO\\FrontDtoFactory',null,'registry');foreach($this->dto_map as $key=>$class){$this->source($class);if(($dtos[$key]??null)!==$class){$this->refuse();}}
 }

 /** Only the current scope may open a finite native load/context read. */
 public function begin_read(Cart_Session_Packlink_Scope $scope): void {
  $this->assert();$this->lifecycle->assert_packlink_scope_owner($scope);$scope->assert_binding_read_entry();
  if($this->read_frame){$this->refuse();}$this->read_frame=true;
 }
 public function end_read(Cart_Session_Packlink_Scope $scope): void {
  $this->lifecycle->assert_packlink_scope_owner($scope);
  if(!$this->read_frame){$this->refuse();}
  try{$this->capture_loaded_repositories();}catch(\Throwable $error){$this->failed=true;throw $error;}finally{$this->read_frame=false;}
  $this->assert();
 }
 /** A native constructor under the attested loader may create this exact receiver. */
 public function capture_shipping_method($method): void {
  if(!$this->read_frame){$this->refuse();}$class='Packlink\WooCommerce\Components\ShippingMethod\Packlink_Shipping_Method';$this->exact($method,$class);
  if(self::field($class,$method,'configuration')!==$this->configuration||self::field($class,$method,'shipping_method_service')!==$this->shipping_service){$this->refuse();}
  $repository=self::field($class,$method,'repository');$this->assert_repository(self::ENTITIES[2],$repository);
  if((self::field(self::REPOSITORY_REGISTER,null,'instantiated')[self::ENTITIES[2]]??null)!==$repository){$this->refuse();}
  $fields=['configuration','shipping_method_service','repository','id','instance_id','enabled','instance_settings','settings','price_policy','class_cost_calculation_type','tax_status'];$values=[];
  foreach($fields as $field){$values[$field]=self::field($class,$method,$field);}
  if(!is_int($values['instance_id'])||$values['instance_id']<0||$values['id']!=='packlink_shipping_method'){$this->refuse();}
  foreach($this->shipping_graph as [$old]){if($old===$method){$this->refuse();}}
  $this->shipping_graph[]=[$method,$class,$values];
 }
 public function assert_shipping_method($method): void {
  $this->assert();$found=false;
  foreach($this->shipping_graph as [$object,$class,$values]){if($object!==$method){continue;}$found=true;$this->source($class);
   foreach($values as $key=>$value){if(self::field($class,$object,$key)!==$value){$this->refuse();}}
   $this->assert_repository(self::ENTITIES[2],$values['repository']);
  }
  if(!$found){$this->refuse();}
 }
 /** Initialize exactly the selected native Translator service, with delegates already frozen. */
 public function prepare_translation(): void {
  $this->assert();$translator='Packlink\BusinessLogic\Language\Translator';$country='Packlink\BusinessLogic\CountryLabels\CountryService';$files='Packlink\BusinessLogic\FileResolver\FileResolverService';
  foreach([$translator,$country,$files,'function:__','function:translate'] as $source){$this->source($source);}
  $current=self::field($translator,null,'countryService');
  if($this->translation!==null){if($current!==$this->translation){$this->refuse();}return;}
  if($current===null){$current=(new \ReflectionMethod($translator,'getCountryService'))->invoke(null);}
  $this->exact($current,$country);$resolver=self::field($country,$current,'fileResolverService');$this->exact($resolver,$files);
  $directory=dirname((new \ReflectionClass('Packlink\WooCommerce\Components\Bootstrap_Component'))->getFileName());
  if(self::field($files,$resolver,'folders')!==[$directory.'/../resources/packlink/brand/countries',$directory.'/../resources/packlink/countries',$directory.'/../resources/countries']){$this->refuse();}
  $this->remember($current,$country,['fileResolverService']);$this->remember($resolver,$files,['folders']);$this->translation=$current;$this->assert();
 }
 /** resolving=true belongs only to the exact source-qualified native adapter invocation. */
 public function assert_resolver_frame(): void {
  $this->source(self::ADAPTER);$file=(new \ReflectionClass(self::ADAPTER))->getFileName();$found=false;
  foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,32) as $frame){if(($frame['class']??null)===self::ADAPTER&&($frame['function']??null)==='resolve_scope'&&($frame['object']??null)===$this->adapter&&($frame['file']??null)===$file){$found=true;}}
  if(!$found||self::field(self::ADAPTER,$this->adapter,'resolving')!==true){$this->refuse();}
 }
 public function configuration() {$this->assert();return $this->configuration;}
 /** The enclosing scope owns the read frame; a returned value is not authority. */
 public function read_active(): bool {return $this->read_frame;}
 /** Failure-only memory cleanup; cannot create a new read admission. */
 public function abort_read(): void {$this->failed=true;$this->read_frame=false;}
 public function adapter() {$this->assert();return $this->adapter;}
 public function receiver(string $role) {$this->assert();if(!isset($this->handlers[$role])){$this->refuse();}return $this->handlers[$role];}
}
