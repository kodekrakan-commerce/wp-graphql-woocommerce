<?php
/**
 * Captured GraphQL HTTP cart lifecycle. Activation requires an explicitly reviewed
 * source/callback cohort; unknown callbacks, streaming and object replacement are
 * refused. This is not an arbitrary-plugin sandbox or a payment rollback layer.
 */
namespace WPGraphQL\WooCommerce\Utils;

final class Cart_Session_Lifecycle {
    public const CART_QUERY_SOURCES=[Cart_Session_Hydration::class,Cart_Session_Operation::class,\WPGraphQL\WooCommerce\WooCommerce::class,\WPGraphQL\WooCommerce\Type\WPObject\Root_Query::class,\WPGraphQL\WooCommerce\Type\WPObject\Cart_Type::class,\WPGraphQL\WooCommerce\Data\Factory::class,'GraphQL\\Executor\\Values','GraphQL\\Type\\Definition\\ResolveInfo','function:wc_get_notices','function:wc_graphql_price','function:wp_parse_args','function:wc_get_price_thousand_separator','function:wc_get_price_decimal_separator','function:wc_get_price_decimals','function:get_woocommerce_price_format','function:get_woocommerce_currency','function:get_woocommerce_currency_symbols','function:get_woocommerce_currency_symbol','function:wc_trim_zeros','function:wc_ship_to_billing_address_only'];

    public const CART_MUTATION_EMPTY_HOOKS=['graphql_woocommerce_session_token_errors','graphql_woocommerce_new_cart_item_data','graphql_woocommerce_before_set_item_quantities','graphql_woocommerce_before_remove_item','graphql_woocommerce_after_remove_item','graphql_woocommerce_before_set_item_quantity','graphql_woocommerce_after_set_item_quantity','graphql_woocommerce_before_empty_cart','graphql_woocommerce_after_empty_cart','woocommerce_shipping_package_details_array'];
    /** Query delegates only; these do not retire callbacks outside quote work. */
    public const CART_QUERY_EMPTY_HOOKS=['graphql_woocommerce_cart_get_total','wc_price_args','raw_woocommerce_price','formatted_woocommerce_price','woocommerce_price_trim_zeros','graphql_woocommerce_price','wc_get_price_thousand_separator','wc_get_price_decimal_separator','wc_get_price_decimals','woocommerce_price_format','woocommerce_currency_symbols','woocommerce_currency_symbol','pre_option','pre_wp_load_alloptions','pre_cache_alloptions','alloptions',
        'woocommerce_cart_needs_shipping',
        'pre_option_woocommerce_ship_to_destination','option_woocommerce_ship_to_destination','default_option_woocommerce_ship_to_destination',
        'pre_option_woocommerce_currency','option_woocommerce_currency','default_option_woocommerce_currency',
        'pre_option_woocommerce_price_thousand_sep','option_woocommerce_price_thousand_sep','default_option_woocommerce_price_thousand_sep',
        'pre_option_woocommerce_price_decimal_sep','option_woocommerce_price_decimal_sep','default_option_woocommerce_price_decimal_sep',
        'pre_option_woocommerce_price_num_decimals','option_woocommerce_price_num_decimals','default_option_woocommerce_price_num_decimals',
        'pre_option_woocommerce_currency_pos','option_woocommerce_currency_pos','default_option_woocommerce_currency_pos'];
	private const PENDING_DRAFT_STATUS_SOURCE = 'ea250541fcff025224ec1478197ae28d4ec78b19cd9572f89b232551eda41e45';

	// Historical donor hashes document source groups only. No default admission.
	private const SOURCE_COHORT = [
		'WPGraphQL\\WooCommerce\\Utils\\QL_Session_Handler' => '302fe31cc05c2436b9feee565f82e7126deee0a4aa96e4a94803a7144f46608f',
		'WP_Hook' => 'b839c0e5672246bca8db1ab781ec8835f7732f253c375a237cbf6ec536e8d12e',
		'WPGraphQL\\Router' => '4c85426fdc7223c69358ed70e68ba45e4c5f632a4234f860ebba41d68ec32ea7',
		'WC_Customer' => '14ca0da46d63445e72053cba79fad368393490e7bf416e53936eeb17c579a452',
		'WC_Cart' => 'fd1ca75de053a52c7032822ee865da2ae4f3d299afd5f50ac362d888b2703824',
		'WC_Cart_Session' => '5e871b805ec488e7b1497e33eb83d43334ebd33c1f5feaa670deb2dfa12dd25e',
		'WC_Payment_Gateways' => 'd474b55ac2bfc8cc6ee5d47ef8c836c9447dba66d5a76b7c9db70e73d13ae758',
	];
	private const ORIGIN_SOURCE_COHORT = [
		'WPGraphQL\\WooCommerce\\Utils\\Cart_Session_Operation' => '0a1f6e9b48e46db49032568b1baf5de17e887b508362e446454968dbfe0834a2',
		'WPGraphQL\\WooCommerce\\Mutation\\Checkout' => '786ef32dfb568e7172884debc29c81ea495e0f2f673f1449bf699257648a99a3',
		'WPGraphQL\\WooCommerce\\Data\\Mutation\\Checkout_Mutation' => '42822ccbcb7a56803b48cec2b374682785361e298a7e4fb595e5562d39810eba',
		'WPGraphQL\\Type\\WPMutationType' => '33bfcaeec264a56c94367a9d49dfa61d1e9f21d24acfe903adca9fc4295207e7',
		'WPGraphQL\\Utils\\InstrumentSchema' => '6f3bf9d2bd1b49798a0adc22aa843b8f5b74e89f73ebcb91916ea12957ba529c',
	];
	private const RESPONSE_SOURCE_COHORT = [
		'GraphQL\\Executor\\ExecutionResult' => '899f37cf608b43eddba734604ba301e178b02f7bf12edf0b8b920b4053435fd9',
	];
	private const CREATION_SOURCE_COHORT = [
		'WP_User' => 'a6330b51ec04dbfe0b968a1130148aedb63e28b64fc533f24c1da563e11d5fe2',
		'function:wp_validate_auth_cookie' => '3a2482a65b50d62ebae75a728be98b78985d3a3f5a3e007cb2d0c1338bf05777',
		'function:wp_insert_user' => 'c837321fbf722f89a080324f3c742b0c44e5853c9bd6d305cb894b5f664fc6cc',
		'function:wp_set_current_user' => '3a2482a65b50d62ebae75a728be98b78985d3a3f5a3e007cb2d0c1338bf05777',
		'function:wp_set_auth_cookie' => '3a2482a65b50d62ebae75a728be98b78985d3a3f5a3e007cb2d0c1338bf05777',
		'function:wp_generate_auth_cookie' => '3a2482a65b50d62ebae75a728be98b78985d3a3f5a3e007cb2d0c1338bf05777',
		'function:wc_create_new_customer' => '3443eb7b280e7c1806592b8574e0a4d64aba962c21c7306480a3751b46c1387d',
		'function:wc_set_customer_auth_cookie' => '3443eb7b280e7c1806592b8574e0a4d64aba962c21c7306480a3751b46c1387d',
		'WPGraphQL\\AppContext' => 'ddf6a8696e7e134452e6de07f11f8168dd45da70d81529c5829ccce7a43480b3',
		'WPGraphQL\\Data\\Loader\\AbstractDataLoader' => '2608a64e9a4d41c0ffd5883fb49636b2301204ab133e4aa6ac5f175a4a09c93c',
		'WP_Session_Tokens' => '0708de7171949675139eda1e476935763f65e8a3a0cf40fc534dfffa00fb04cb',
		'WP_User_Meta_Session_Tokens' => 'bd32717507322f0e15234d546c4938c8e2d092d7166d4055f8ec6815ed09daa8',
		'WC_Checkout' => 'be61337296f7e69544acbb61bb6ffa0f895b52b896ed7565bb12f91b117b5642',
		'WC_Order' => 'b00e1aef43fca2f4c173c59ceaaac2aa1954cf666836e4fc3deed837434a7d41',
		'WC_Abstract_Order' => '59a07e58b30a198491977da76cbff3c01f497fc09f5fdac818c6806fdc3b2ff6',
		'WC_Data_Store' => 'e7b9c236bb0d879c5388ba7bfe0ff0afb7775c085422d33e6206481a32178f43',
		'WC_Order_Data_Store_CPT' => '1f1b0e4523c53a13c0b04be74300f76e8c79180d5d23fc123ddbaf95ed180192',
		'Abstract_WC_Order_Data_Store_CPT' => '24ef4dc8f6234360f9a1d06b2f6b5adbd4dfdf1e12b0a987ab19fc8a2840e662',
		'function:wc_get_order_statuses' => '4b1132af35887f07a18c99520325323bd2eeca16f135b5d8cb6780f9124ad2dd',
	];
	private const DEFERRED_SOURCE_COHORT = [
		'function:wc_get_is_paid_statuses' => '4b1132af35887f07a18c99520325323bd2eeca16f135b5d8cb6780f9124ad2dd',
		'function:woonuxt_defer_stripe_checkout' => 'ee2232b4c2fa54f6ed017fd99d3d501512960ea1212cf6259cdb5ca53268be58',
		'WC_Data' => 'a62ab1ea96c7aee3413110d0e5895abe27e9031ae6eca16940635ee60d5ec4d7',
		'WC_Meta_Data' => '185aa239222c773932e5f1f23b71079d1157d682764a3fecdf77060b7d8321e8',
		'WC_Data_Store_WP' => '8b0d25372e19517bb8d7ccab613c303aef62be78c0751c1403c9448c2dbac2ca',
		'function:add_metadata' => 'b1b49d1d3ddbf10d0f17286f53c30ce9582c636a4679f9a0ef92ee5ebb020a3e',
		'function:update_metadata_by_mid' => 'b1b49d1d3ddbf10d0f17286f53c30ce9582c636a4679f9a0ef92ee5ebb020a3e',
		'function:delete_metadata_by_mid' => 'b1b49d1d3ddbf10d0f17286f53c30ce9582c636a4679f9a0ef92ee5ebb020a3e',
	];
	/** Only these newly added selectors are dormant outside private claim reads. */
	private const LOGIN_CLAIM_SELECTORS = [ 'get_post_metadata', 'woocommerce_product_class', 'woocommerce_order_class',
		'woocommerce_product_data_store', 'woocommerce_product-variation_data_store', 'woocommerce_product-variable_data_store',
		'woocommerce_coupon_data_store', 'woocommerce_order_data_store' ];
	private function dormant_login_claim_selector(string $hook): bool {
		return $this->packlink_scope===null && false===$this->login_claim_reads && !($this->handler->get_ordinary_checkout() && in_array($hook,['get_post_metadata','woocommerce_order_class','woocommerce_order_data_store','woocommerce_coupon_data_store'],true)) && in_array($hook,self::LOGIN_CLAIM_SELECTORS,true);
	}
	/** Scope presence includes buy-now resume/readback outside its scratch DATA view. */
	private function dormant_protected_data_store_selector(): bool {
		return $this->packlink_scope===null && null===$this->handler->get_buy_now() && null===$this->handler->get_ordinary_checkout() && false===$this->login_claim_reads;
	}
	private const OWN_CALLBACKS = [
		'graphql_process_http_request_response' => 'send_response',
		'graphql_response_headers_to_send' => 'send_early_auth_response',
		'graphql_authentication_error_status_code' => 'capture_auth_error',
		'woocommerce_cart_session_initialize' => 'capture_cart_session',
        'woocommerce_load_cart_from_session'=>'guard_cart_hydration_entry',
        'woocommerce_cart_loaded_from_session'=>'guard_cart_hydration_loaded',
		'woocommerce_cart_ready_to_calc_shipping' => 'buy_now_shipping_ready',
		'woocommerce_before_customer_object_save' => 'buy_now_customer_saving',
		'woocommerce_data_stores' => 'guard_buy_now_data_stores',
		'woocommerce_order-item_data_store' => 'guard_buy_now_item_store',
		'woocommerce_order-item-product_data_store' => 'guard_buy_now_item_store',
		'woocommerce_order-item-fee_data_store' => 'guard_buy_now_item_store',
		'woocommerce_order-item-shipping_data_store' => 'guard_buy_now_item_store',
		'woocommerce_order-item-tax_data_store' => 'guard_buy_now_item_store',
		'woocommerce_order-item-coupon_data_store' => 'guard_buy_now_item_store',
		'woocommerce_get_order_item_classname' => 'guard_buy_now_item_classname',
		'get_order_item_metadata' => 'guard_buy_now_item_metadata',
		'woocommerce_product_class'=>'guard_login_claim_product_class', 'woocommerce_order_class'=>'guard_login_claim_order_class',
		'woocommerce_product_data_store'=>'guard_login_claim_store', 'woocommerce_product-variation_data_store'=>'guard_login_claim_store', 'woocommerce_product-variable_data_store'=>'guard_login_claim_store',
		'woocommerce_coupon_data_store'=>'guard_login_claim_store', 'woocommerce_order_data_store'=>'guard_login_claim_store',
		'get_post_metadata'=>'guard_login_claim_post_metadata',
		'woocommerce_new_customer_data' => 'guard_checkout_customer_data',
		'secure_auth_cookie' => 'capture_secure_auth', 'secure_logged_in_cookie' => 'capture_secure_logged_in',
		'set_auth_cookie' => 'capture_auth_cookie', 'set_logged_in_cookie' => 'capture_logged_in_cookie',
		'send_auth_cookies' => 'capture_send_auth_cookies', 'session_token_manager' => 'guard_session_token_manager',
		'woocommerce_create_order' => 'guard_checkout_create_order',
		'woocommerce_resume_order' => 'guard_checkout_resume_order',
		'woocommerce_checkout_create_order' => 'capture_checkout_order',
		'woocommerce_new_order' => 'bind_checkout_order',
		'woocommerce_before_order_object_save' => 'checkout_order_saving',
		'woocommerce_after_order_object_save' => 'checkout_order_saved',
        'woocommerce_cart_shipping_packages'=>'guard_pending_shipping_packages',
	];
	private const COHORT_HOOKS = [
        'woocommerce_before_calculate_totals','woocommerce_cart_shipping_packages','woocommerce_before_get_rates_for_package',
		'all', 'graphql_process_http_request_response', 'graphql_response_headers_to_send',
		'graphql_authentication_error_status_code', 'graphql_response_set_headers',
		'woocommerce_load_cart_from_session','woocommerce_cart_loaded_from_session', 'woocommerce_cart_session_initialize', 'woocommerce_cart_ready_to_calc_shipping', 'woocommerce_before_customer_object_save',
		'woocommerce_data_stores', 'woocommerce_order-item_data_store', 'woocommerce_order-item-product_data_store',
		'woocommerce_order-item-fee_data_store', 'woocommerce_order-item-shipping_data_store', 'woocommerce_order-item-tax_data_store', 'woocommerce_order-item-coupon_data_store',
		'woocommerce_get_order_item_classname', 'get_order_item_metadata',
		'woocommerce_product_class', 'woocommerce_product_data_store', 'woocommerce_product-variation_data_store', 'woocommerce_product-variable_data_store', 'woocommerce_coupon_data_store', 'woocommerce_cart_id', 'woocommerce_cart_item_data_to_validate', 'woocommerce_product_variation_get_attributes', 'woocommerce_coupon_code', 'woocommerce_applied_coupon', 'woocommerce_removed_coupon', 'woocommerce_persistent_cart_enabled',
		'get_post_metadata', 'woocommerce_order_class', 'woocommerce_order_data_store', 'woocommerce_order_get_status', 'woocommerce_order_is_paid_statuses',
		'wp_login', 'authenticate', 'wp_authenticate_user', 'wp_authenticate',
		'graphql_login_client_init', 'graphql_login_validate_client', 'graphql_login_before_authenticate', 'graphql_login_authenticated_user_data', 'graphql_login_after_authenticate',
		'graphql_login_pre_get_user_from_data', 'graphql_login_get_user_from_data', 'graphql_login_mapped_user_data', 'graphql_login_create_user_data', 'graphql_login_payload', 'graphql_login_after_successful_login',
		'graphql_mutation_input', 'graphql_pre_mutate_and_get_payload',
		'graphql_mutation_payload', 'graphql_mutation_response', 'customer_restricted_cap','graphql_before_resolve_field','graphql_pre_resolve_field','graphql_resolve_field','graphql_after_resolve_field','woographql_update_session',
		'woocommerce_new_customer_data', 'woocommerce_register_post', 'woocommerce_registration_errors',
		'woocommerce_created_customer', 'wp_pre_insert_user_data', 'insert_user_meta', 'insert_custom_user_meta',
		'user_register', 'set_user_role', 'add_user_role', 'added_user_meta', 'updated_user_meta',
		'auth_cookie_expiration', 'secure_auth_cookie', 'secure_logged_in_cookie', 'auth_cookie',
		'set_auth_cookie', 'set_logged_in_cookie', 'send_auth_cookies', 'set_current_user', 'session_token_manager',
		'auth_cookie_valid', 'auth_cookie_malformed', 'auth_cookie_bad_username', 'auth_cookie_bad_hash', 'auth_cookie_bad_session_token', 'auth_cookie_expired',
		'woocommerce_payment_gateways', 'wc_payment_gateways_initialized',
		'woocommerce_get_cart_contents','woocommerce_cart_get_fees','woocommerce_cart_hash','woocommerce_currency','woocommerce_price_num_decimals',
		'woocommerce_shipping_rate_id','woocommerce_shipping_rate_method_id','woocommerce_shipping_rate_instance_id','woocommerce_shipping_rate_label','woocommerce_shipping_rate_cost','woocommerce_shipping_rate_taxes',
		'woocommerce_create_order', 'woocommerce_resume_order', 'woocommerce_checkout_customer_id',
		'woocommerce_checkout_create_order_line_item_object','woocommerce_checkout_create_order_line_item','woocommerce_checkout_create_order_fee_item','woocommerce_checkout_create_order_shipping_item','woocommerce_checkout_create_order_tax_item','woocommerce_checkout_create_order_coupon_item','woocommerce_new_order_data',
		'woocommerce_checkout_create_order', 'woocommerce_new_order', 'woocommerce_before_order_object_save', 'woocommerce_after_order_object_save',
		'woocommerce_checkout_order_exception', 'woocommerce_checkout_order_created', 'woocommerce_checkout_update_order_meta',
		'woocommerce_pre_payment_complete', 'woocommerce_valid_order_statuses_for_payment_complete',
		'woocommerce_payment_complete', 'woocommerce_payment_complete_order_status',
		'woocommerce_checkout_order_processed', 'graphql_woocommerce_after_checkout',
		'graphql_woocommerce_before_checkout_meta_save', 'graphql_woocommerce_checkout_payment_result',
		'woocommerce_order_is_paid', 'woocommerce_order_needs_payment', 'woocommerce_valid_order_statuses_for_payment', 'woocommerce_order_is_paid_statuses',
		'woocommerce_order_get_payment_method', 'woocommerce_order_get_status', 'woocommerce_order_get_transaction_id',
		'woocommerce_default_order_status', 'wc_order_statuses',
		'woocommerce_order_get_discount_total','woocommerce_order_get_discount_tax','woocommerce_order_get_shipping_total','woocommerce_order_get_shipping_tax','woocommerce_order_get_cart_tax','woocommerce_order_get_total_tax','woocommerce_order_get_total_discount','woocommerce_order_get_subtotal','woocommerce_order_get_tax_totals',
		'woocommerce_order_get_total', 'woocommerce_order_get_currency', 'woocommerce_order_get_customer_id', 'woocommerce_order_get_order_key',
		'woocommerce_order_get__woonuxt_deferred_payment', 'woocommerce_order_get__stripe_source_id', 'woocommerce_order_get__stripe_intent_id',
		'added_order_meta', 'updated_order_meta', 'deleted_order_meta', 'woocommerce_data_store_wp_post_read_meta', 'woocommerce_data_store_wp_order_item_read_meta',
		'add_post_metadata', 'update_post_metadata_by_mid', 'delete_post_metadata_by_mid', 'get_post_metadata_by_mid',
		'add_post_meta', 'added_post_meta', 'update_post_meta', 'updated_post_meta', 'update_postmeta', 'updated_postmeta',
		'delete_post_meta', 'deleted_post_meta', 'delete_postmeta', 'deleted_postmeta',
		'get_object_subtype_post', 'sanitize_post_meta__woonuxt_deferred_payment', 'sanitize_post_meta__wl_checkout_operation_uuid',
		'sanitize_post_meta__wl_ordinary_checkout_fingerprint','sanitize_post_meta__wl_ordinary_checkout_proof',
		'sanitize_post_meta__wl_ordinary_checkout_fingerprint_for_shop_order','sanitize_post_meta__wl_ordinary_checkout_proof_for_shop_order',
		'sanitize_post_meta__woonuxt_deferred_payment_for_shop_order', 'sanitize_post_meta__wl_checkout_operation_uuid_for_shop_order',
	];
	private $handler;
	private $boundary;
	private $installed = false;
	private $terminal = false;
	private $writers_closed = false;
	private $customer;
	private $cart;
	private $cart_session;
    private ?Cart_Session_Hydration $cart_hydration=null;
	private $login_claim_reads=false;
	private $auth_error;
	private $auth_status;
	private $manifest = [];
	private $abort_shutdown_callbacks;
	private $sources;
	private $receivers = [];
	private $frozen;
    private $dispatch_baseline;
    private $dispatch_bindings;
    private $dispatch_binding_baseline;
	private $empty_hooks = [];
	private $empty_hook_baseline;
    private ?array $cohort_hook_memo=null;
	private $creation_context;
	private $creation_loaders;
	private $cookie_capsule;
    private ?Cart_Session_Packlink_Binding $packlink_binding=null;
    private ?Cart_Session_Packlink_Scope $packlink_scope=null;
    private bool $packlink_binding_attempted=false;
    private bool $packlink_failed=false;
    private ?Cart_Session_Method_Count $shipping_count=null;
    /** Optional hooks are admitted only with the actual already initialized Pack bootstrap. */
    private const PACKLINK_CALLBACKS=[
        'woocommerce_shipping_methods'=>['packlink_shipping_classes',PHP_INT_MAX,1],
        'woocommerce_load_shipping_methods'=>['packlink_loaded_methods',PHP_INT_MAX,1],
        'woocommerce_after_get_rates_for_package'=>['packlink_after_rates',PHP_INT_MAX,2],
        'woocommerce_shipping-zone_data_store'=>['packlink_zone_store',PHP_INT_MAX,1],
        'woocommerce_package_rates'=>['packlink_rates_leave',PHP_INT_MAX,2],
        'woocommerce_cart_calculate_fees'=>['packlink_fees_leave',PHP_INT_MAX,1],
    ];
    private const PACKLINK_HOOKS=['woocommerce_shipping_init','woocommerce_shipping_methods','woocommerce_load_shipping_methods','woocommerce_after_get_rates_for_package',
        'woocommerce_shipping-zone_data_store','woocommerce_shipping_zone_shipping_methods','woocommerce_shipping_packages','woocommerce_package_rates','woocommerce_get_shipping_classes',
        'option_siteurl','pre_option_gmt_offset','woocommerce_evaluate_shipping_cost_args','woocommerce_cart_calculate_fees','pre_do_shortcode_tag','do_shortcode_tag','shortcode_atts_fee'];
    /** Reviewed registrations remain observed; this list does not permit callback execution. */
    private const PACKLINK_REGISTRATION_ONLY_HOOKS=['woocommerce_shipping_packages','woocommerce_product_get_weight','woocommerce_product_get_width','woocommerce_product_get_height','woocommerce_product_get_length','upload_dir','wp_get_object_terms','extra_plugin_headers'];
    private const ISLAND_RATE_EMPTY_HOOKS=['pre_option_wl_island_pickup_only','option_wl_island_pickup_only','default_option_wl_island_pickup_only','pre_option','pre_wp_load_alloptions','pre_cache_alloptions','alloptions','wp_autoload_values_to_autoload','woocommerce_shipping_rate_method_id'];
    private const PACKLINK_EMPTY_HOOKS=['pre_do_shortcode_tag','do_shortcode_tag','shortcode_atts_fee','woocommerce_evaluate_shipping_cost_args','wc_get_price_decimals','wc_get_price_decimal_separator',
        'woocommerce_shipping_zone_shipping_methods','woocommerce_shipping_package_name','woocommerce_shipping_method_supports','woocommerce_shipping_method_add_rate_args','woocommerce_shipping_method_add_rate','woocommerce_shipping_prices_include_tax',
        'woocommerce_cart_item_needs_shipping','woocommerce_product_needs_shipping','wc_shipping_enabled','woocommerce_shipping_packages','woocommerce_get_shipping_classes',
        'woocommerce_product_get_weight','woocommerce_product_get_width','woocommerce_product_get_height','woocommerce_product_get_length','woocommerce_product_get_shipping_class_id','woocommerce_product_get_virtual',
        'woocommerce_product_variation_get_weight','woocommerce_product_variation_get_width','woocommerce_product_variation_get_height','woocommerce_product_variation_get_length','woocommerce_product_variation_get_shipping_class_id','woocommerce_product_variation_get_virtual',
        'woocommerce_customer_get_shipping_country','woocommerce_customer_get_shipping_state','woocommerce_customer_get_shipping_postcode','woocommerce_customer_get_shipping_city','woocommerce_customer_get_shipping_address_1','woocommerce_customer_get_shipping_address_2',
        'woocommerce_shipping_rate_tax_status','woocommerce_shipping_rate_description','woocommerce_shipping_rate_delivery_time','upload_dir',
        'locale','determine_locale','pre_determine_locale','gettext','gettext_with_context','gettext_woocommerce','gettext_with_context_woocommerce','gettext_packlink-pro-shipping','gettext_packlink_pro_shipping',
        'woocommerce_countries','woocommerce_continents','woocommerce_states','woocommerce_sort_countries','woocommerce_countries_shipping_countries','woocommerce_countries_allowed_countries',
        'get_terms_defaults','parse_term_query','pre_get_terms','get_terms_args','list_terms_exclusions','get_terms_fields','terms_clauses','terms_pre_query','get_terms_orderby','get_terms','get_term','get_shipping_class','get_the_terms','wp_get_object_terms_args','wp_get_object_terms',
        'woocommerce_shipping_package_hash_ignored_fields','woocommerce_shipping_method_title','woocommerce_shipping_method_description',
        'woocommerce_shipping_flat_rate_is_available','woocommerce_shipping_flat_rate_option','woocommerce_shipping_flat_rate_instance_option','woocommerce_shipping_instance_form_fields_flat_rate','woocommerce_settings_api_form_fields_flat_rate',
        'woocommerce_shipping_free_shipping_is_available','woocommerce_shipping_free_shipping_option','woocommerce_shipping_free_shipping_instance_option','woocommerce_shipping_instance_form_fields_free_shipping','woocommerce_settings_api_form_fields_free_shipping',
        'woocommerce_shipping_local_pickup_is_available','woocommerce_shipping_local_pickup_option','woocommerce_shipping_local_pickup_instance_option','woocommerce_shipping_instance_form_fields_local_pickup','woocommerce_settings_api_form_fields_local_pickup',
        'woocommerce_shipping_packlink_shipping_method_is_available','woocommerce_shipping_packlink_shipping_method_option','woocommerce_shipping_packlink_shipping_method_instance_option','woocommerce_shipping_instance_form_fields_packlink_shipping_method','woocommerce_settings_api_form_fields_packlink_shipping_method',
        'extra_plugin_headers','pre_option','pre_option_woocommerce_ship_to_countries','option_woocommerce_ship_to_countries','default_option_woocommerce_ship_to_countries'];

	public function __construct( QL_Session_Handler $handler, string $credential_header, array $owned_cookie_names ) {
		$this->handler = $handler;
		$this->sources = defined( 'WOOGRAPHQL_CART_SESSION_SOURCE_COHORT' )
			? WOOGRAPHQL_CART_SESSION_SOURCE_COHORT : [];
		$this->manifest = defined( 'WOOGRAPHQL_CART_SESSION_CALLBACK_COHORT' )
			? WOOGRAPHQL_CART_SESSION_CALLBACK_COHORT : [];
		$this->boundary = new Cart_Session_HTTP_Boundary( [ $this, 'cleanup' ], [ $credential_header ], $owned_cookie_names );
	}

	private function reject(): never {
		if($this->packlink_binding_attempted){$this->packlink_failed=true;$this->handler->fail_checkout_order();}
		if ( $this->handler->protects_checkout_order() ) { $this->handler->fail_checkout_order(); }
		throw new Cart_Session_Error( Cart_Session_Error::UNAVAILABLE );
	}

    /** Deployed PHP is immutable during this request; only raw bytes are memoized. */
    private array $source_digests=[];
	/** Exact/canonical successful local paths share the same invalidation storage.
	 * Every caller still compares its own expected pin; this is not admission state. */
	private function source_digest( string $file, ?array &$digests = null ): string|false {
		if ( isset( $this->source_digests[ $file ] ) ) { return $this->source_digests[ $file ]; }
		$local = str_starts_with( $file, '/' ) && ! str_contains( $file, "\0" );
        $key=$local?realpath($file):false;
        if($key!==false&&isset($this->source_digests[$key])){return $this->source_digests[$file]=$this->source_digests[$key];}
		$digest = hash_file( 'sha256', $file );
        if($key!==false&&is_string($digest)&&is_file($file)){$this->source_digests[$file]=$this->source_digests[$key]=$digest;}
		if ( null !== $digests && $local && is_string( $digest ) ) { $digests[ $file ] = $digest; }
		return $digest;
	}

	/** Reflection can execute an autoloader. No earlier/later digest crosses that boundary. */
	private function source_reflection( string $class, ?array &$digests = null, ?string $method = null ): \ReflectionClass|\ReflectionMethod {
		$autoload = ! class_exists( $class, false ) && ! interface_exists( $class, false ) && ! trait_exists( $class, false );
		if ($autoload) {$this->source_digests=[];if(null!==$digests){$digests=[];}}
		try {
			return null === $method ? new \ReflectionClass( $class ) : new \ReflectionMethod( $class, $method );
		} finally {
			if ($autoload) {$this->source_digests=[];if(null!==$digests){$digests=[];}if($this->frozen!==null){$this->cohort(false);}}
		}
	}

	private function qualified_source( string $class, ?array &$digests = null ): void {
		try {
			$expected = is_array( $this->sources ) ? ( $this->sources[ $class ] ?? null ) : null;
            if(!is_string($expected)||!preg_match('/\A[a-f0-9]{64}\z/D',$expected)){$this->reject();}
			$file = str_starts_with( $class, 'function:' )
				? ( new \ReflectionFunction( substr( $class, 9 ) ) )->getFileName() : $this->source_reflection( $class, $digests )->getFileName();
			if ( ! is_string( $expected ) || ! preg_match( '/\A[a-f0-9]{64}\z/D', $expected )
				|| ! $file || ! hash_equals( $expected, $this->source_digest( $file, $digests ) ) ) {
				$this->reject();
			}
		} catch ( \Throwable $error ) {
			$this->reject();
		}
	}
    /** Literal includes are executable boundaries too, even without autoload. */
    private function include_source(string $file): void {
        $this->source_digests=[];
        try{require_once $file;}finally{$this->source_digests=[];if($this->frozen!==null){$this->cohort(false);}}
    }

	/** Install the native output boundary before any owned storage construction. */
	public function install(): void {
		if ( $this->installed ) { $this->reject(); }
		$this->boundary->install();
		$this->installed = true;
		$this->qualified_source(Cart_Session_Method_Count::class);
		$this->shipping_count=new Cart_Session_Method_Count($this,$this->handler);
		$this->shipping_count->install();
		$this->packlink_binding_attempted=class_exists('Packlink\\WooCommerce\\Plugin',false);
		foreach ( self::SOURCE_COHORT as $class => $unused ) { $this->qualified_source( $class ); }
		if ( ! is_array( $this->manifest ) ) { $this->reject(); }
		$this->collect_empty_hooks();
		foreach ( self::COHORT_HOOKS as $hook ) {
			// Core sanitize_meta uses has_filter(subtype) to select subtype over generic.
			// An owned specific guard would invent a subtype and skip the real generic callback.
			if ( 'all' !== $hook && ! str_starts_with( $hook, 'sanitize_post_meta_' ) ) { add_filter( $hook, [ $this, 'guard_cohort_entry' ], PHP_INT_MIN, 1 ); }
		}
		add_filter( 'all', [ $this, 'guard_sanitizer_dispatch' ], PHP_INT_MIN, 1 );
		add_filter( 'woocommerce_cart_session_initialize', [ $this, 'capture_cart_session' ], PHP_INT_MAX, 2 );
		add_filter( 'woocommerce_cart_ready_to_calc_shipping', [ $this, 'buy_now_shipping_ready' ], PHP_INT_MAX, 1 );
		add_action( 'woocommerce_before_customer_object_save', [ $this, 'buy_now_customer_saving' ], PHP_INT_MAX, 1 );
		add_action( 'do_graphql_request', [ $this, 'guard_request' ], PHP_INT_MIN, 4 );
		add_action( 'wp_loaded', [ $this, 'guard_created_objects' ], PHP_INT_MIN, 0 );
		add_action( 'woocommerce_init', [ $this, 'guard_created_objects' ], PHP_INT_MAX, 0 );
		add_filter( 'graphql_authentication_error_status_code', [ $this, 'capture_auth_error' ], PHP_INT_MAX, 2 );
		foreach ( [ 'woocommerce_new_customer_data' => [ 'guard_checkout_customer_data', 1 ],
			'woocommerce_data_stores' => [ 'guard_buy_now_data_stores', 1 ],
			'woocommerce_order-item_data_store' => [ 'guard_buy_now_item_store', 1 ],
			'woocommerce_order-item-product_data_store' => [ 'guard_buy_now_item_store', 1 ],
			'woocommerce_order-item-fee_data_store' => [ 'guard_buy_now_item_store', 1 ],
			'woocommerce_order-item-shipping_data_store' => [ 'guard_buy_now_item_store', 1 ],
			'woocommerce_order-item-tax_data_store' => [ 'guard_buy_now_item_store', 1 ],
			'woocommerce_order-item-coupon_data_store' => [ 'guard_buy_now_item_store', 1 ],
			'woocommerce_get_order_item_classname' => [ 'guard_buy_now_item_classname', 3 ],
			'get_order_item_metadata' => [ 'guard_buy_now_item_metadata', 1 ],
			'woocommerce_product_class'=>['guard_login_claim_product_class',4], 'woocommerce_order_class'=>['guard_login_claim_order_class',3],
			'woocommerce_product_data_store'=>['guard_login_claim_store',1], 'woocommerce_product-variation_data_store'=>['guard_login_claim_store',1], 'woocommerce_product-variable_data_store'=>['guard_login_claim_store',1],
			'woocommerce_coupon_data_store'=>['guard_login_claim_store',1], 'woocommerce_order_data_store'=>['guard_login_claim_store',1],
			'get_post_metadata'=>['guard_login_claim_post_metadata',1],
			'secure_auth_cookie' => [ 'capture_secure_auth', 2 ], 'secure_logged_in_cookie' => [ 'capture_secure_logged_in', 3 ],
			'set_auth_cookie' => [ 'capture_auth_cookie', 6 ], 'set_logged_in_cookie' => [ 'capture_logged_in_cookie', 6 ],
			'send_auth_cookies' => [ 'capture_send_auth_cookies', 6 ], 'session_token_manager' => [ 'guard_session_token_manager', 1 ],
			'woocommerce_create_order' => [ 'guard_checkout_create_order', 2 ], 'woocommerce_resume_order' => [ 'guard_checkout_resume_order', 1 ],
			'woocommerce_checkout_create_order' => [ 'capture_checkout_order', 2 ], 'woocommerce_new_order' => [ 'bind_checkout_order', 2 ],
			'woocommerce_after_order_object_save' => [ 'checkout_order_saved', 2 ] ] as $hook => [ $method, $arguments ] ) {
			add_filter( $hook, [ $this, $method ], PHP_INT_MAX, $arguments );
		}
		add_action( 'woocommerce_before_order_object_save', [ $this, 'checkout_order_saving' ], PHP_INT_MIN, 2 );
        if($this->packlink_binding_attempted){
            foreach(self::PACKLINK_HOOKS as $hook){if(!in_array($hook,$this->empty_hooks,true)&&!in_array($hook,['woocommerce_package_rates','woocommerce_cart_calculate_fees'],true)){add_filter($hook,[$this,'guard_cohort_entry'],PHP_INT_MIN,1);}}
            foreach(self::PACKLINK_CALLBACKS as $hook=>[$method,$priority,$arity]){add_filter($hook,[$this,$method],$priority,$arity);}
            add_filter('woocommerce_package_rates',[$this,'packlink_rates_enter'],PHP_INT_MIN,2);
            add_action('woocommerce_cart_calculate_fees',[$this,'packlink_fees_enter'],PHP_INT_MIN,1);
            add_action('woocommerce_checkout_create_order',[$this,'packlink_enter_create'],PHP_INT_MIN,2);
            add_action('woocommerce_checkout_update_order_meta',[$this,'packlink_enter_persisted'],PHP_INT_MIN,2);
            add_action('woocommerce_checkout_update_order_meta',[$this,'packlink_finish_persisted'],PHP_INT_MAX,2);
        }
        add_action('woocommerce_load_cart_from_session',[$this,'guard_cart_hydration_entry'],PHP_INT_MIN,0);
        add_action('woocommerce_cart_loaded_from_session',[$this,'guard_cart_hydration_loaded'],PHP_INT_MIN,1);
        add_action('woocommerce_cart_loaded_from_session',[$this,'guard_cart_hydration_tail'],PHP_INT_MAX,1);
        add_action('woocommerce_before_calculate_totals',[$this,'guard_pending_totals'],PHP_INT_MIN,1);
        add_action('woocommerce_before_get_rates_for_package',[$this,'guard_pending_rates'],PHP_INT_MIN,2);
        add_filter('woocommerce_cart_shipping_packages',[$this,'guard_pending_shipping_packages_entry'],PHP_INT_MIN,1);
        add_filter('woocommerce_cart_shipping_packages',[$this,'guard_pending_shipping_packages'],PHP_INT_MAX,1);
        foreach(self::COHORT_HOOKS as $hook){if($this->local_dispatch_hook($hook)&&!isset(self::OWN_CALLBACKS[$hook])){add_filter($hook,[$this,'guard_dispatch_tail'],PHP_INT_MAX,1);}}
		$this->arm_terminals();
		add_action( 'shutdown', [ $this, 'abort_at_shutdown' ], PHP_INT_MIN, 0 );
		$this->cohort( false );
        if($this->packlink_binding_attempted){$this->install_packlink_binding();}
	}

	/** Version-1 storage drivers also need this explicit callback capability here. */
	public function qualify_owned_storage_driver( $driver ): void {
		try {
			if ( ! $this->installed || $this->terminal || null === $this->empty_hook_baseline ) { $this->reject(); }
			// Retain installation absence/object identity without freezing ordinary hooks.
			$this->cohort( false );
			$callback = [ $this, 'guard_sanitizer_dispatch' ];
			$id = _wp_filter_build_unique_id( 'all', $callback, PHP_INT_MIN );
			$registry = $GLOBALS['wp_filter']['all'] ?? null;
			if ( ! $registry instanceof \WP_Hook || \WP_Hook::class !== get_class( $registry )
				|| ( $registry->callbacks[ PHP_INT_MIN ][ $id ] ?? null ) !== [ 'function' => $callback, 'accepted_args' => 1 ] ) { $this->reject(); }
			// The expected self pin is external; no self checksum belongs in SOURCE_COHORT.
			$this->qualified_source( self::class );
            foreach([Cart_Session_Checkout_Input::class,Cart_Session_Checkout_Identity::class,Cart_Session_Storage::class] as $source){$this->qualified_source($source);}
			$expected = $this->sources[ self::class ];
			if ( ( $GLOBALS['wpdb'] ?? null ) !== $driver || ! $driver instanceof \WLCommerce\Database\Owned_Scope_Driver
				|| 1 !== $driver::CAPABILITY_VERSION || ! method_exists( $driver, 'qualify_stable_callback' )
				|| ! is_callable( [ $driver, 'qualify_stable_callback' ] ) ) { $this->reject(); }
			$method = new \ReflectionMethod( $driver, 'qualify_stable_callback' );
			if ( ! $method->isPublic() || $method->isStatic() ) { $this->reject(); }
			$driver->qualify_stable_callback( 'all', $callback, $expected );
			if ( ( $GLOBALS['wpdb'] ?? null ) !== $driver ) { $this->reject(); }
			$this->capture_abort_shutdown_callbacks();
		} catch ( \Throwable $error ) { $this->reject(); }
	}

	/** Optional finite maintenance policy, captured before any owned acquisition. */
	private function capture_abort_shutdown_callbacks(): void {
		$class = 'Automattic\\WooCommerce\\Internal\\BatchProcessing\\BatchProcessingController';
		$captured = [];
		foreach ( $this->manifest as $index => $record ) {
			if ( ! is_array( $record ) || ! array_key_exists( 'skip_after_owned_abort', $record ) ) { continue; }
			if ( true !== $record['skip_after_owned_abort'] || 'shutdown' !== ( $record['hook'] ?? null )
				|| 10 !== ( $record['priority'] ?? null ) || 1 !== ( $record['accepted_args'] ?? null )
				|| 'closure' !== ( $record['kind'] ?? null ) || $class !== ( $record['scope'] ?? null )
				|| $class !== ( $record['receiver_class'] ?? null ) || [] !== $captured ) { $this->reject(); }
			foreach ( $this->manifest as $other_index => $other ) {
				if ( $other_index === $index || ! is_array( $other ) ) { continue; }
				$identity = [ 'hook', 'priority', 'accepted_args', 'kind', 'start', 'end', 'scope', 'receiver_class' ];
				foreach ( $identity as $key ) { if ( ( $other[$key] ?? null ) !== ( $record[$key] ?? null ) ) { continue 2; } }
				$this->reject();
			}
			$this->qualified_source( $class );
			if ( ( $this->sources[$class] ?? null ) !== ( $record['sha256'] ?? null ) ) { $this->reject(); }
			$registry = $GLOBALS['wp_filter']['shutdown'] ?? null;
			if ( ! $registry instanceof \WP_Hook || \WP_Hook::class !== get_class( $registry ) ) { $this->reject(); }
			$matches = 0;
			foreach ( $registry->callbacks[10] ?? [] as $id => $entry ) {
				$callback = $entry['function'] ?? null;
				if ( ! $callback instanceof \Closure || 1 !== ( $entry['accepted_args'] ?? null ) ) { continue; }
				$reflection = new \ReflectionFunction( $callback );
				$receiver = $reflection->getClosureThis();
				if ( $reflection->getStartLine() !== ( $record['start'] ?? null ) || $reflection->getEndLine() !== ( $record['end'] ?? null )
					|| ( $reflection->getClosureScopeClass() ? $reflection->getClosureScopeClass()->getName() : null ) !== $class
					|| ! is_object( $receiver ) || get_class( $receiver ) !== $class ) { continue; }
				if ( ++$matches > 1 || $reflection->isStatic() || 0 !== $reflection->getNumberOfParameters() ) { $this->reject(); }
				$descriptor = null;
				$digests = null;
				if ( ! $this->qualified_callback( 'shutdown', $callback, 10, 1, $digests, $descriptor ) || $index !== $descriptor['index'] ) { $this->reject(); }
				$captured[] = [ $index, $record, $registry, $id, $entry, $descriptor['binding'] ];
			}
			if ( 1 !== count( $captured ) ) { $this->reject(); }
		}
		if ( null !== $this->abort_shutdown_callbacks && $this->abort_shutdown_callbacks !== $captured ) { $this->reject(); }
		$this->abort_shutdown_callbacks = $captured;
	}

	/** Never discover or adopt callbacks on failure; drift leaves the guard closed. */
	private function retire_aborted_shutdown_callbacks(): void {
		if ( ! $this->abort_shutdown_callbacks || ! $this->handler->has_aborted_owned_scope() ) { return; }
		foreach ( $this->abort_shutdown_callbacks as [ $index, $record, $registry, $id, $entry, $binding ] ) {
			$class = $record['receiver_class'];
			if ( ( $this->manifest[$index] ?? null ) !== $record || ( $this->sources[$class] ?? null ) !== $record['sha256']
				|| ( $this->receivers[$index] ?? null ) !== $binding || ( $GLOBALS['wp_filter']['shutdown'] ?? null ) !== $registry
				|| ( $registry->callbacks[10][$id] ?? null ) !== $entry ) { continue; }
			if ( remove_action( 'shutdown', $entry['function'], 10 ) ) { $this->retire_frozen_writer( 'shutdown', $registry, 10, $id, $entry ); }
		}
	}

	/** Reappend only owned terminals before dispatch, then bind the ordered cohort. */
	private function arm_terminals(): void {
		foreach ( [ 'graphql_process_http_request_response' => 'send_response', 'graphql_response_headers_to_send' => 'send_early_auth_response' ] as $hook => $method ) {
			remove_filter( $hook, [ $this, $method ], PHP_INT_MAX );
			add_filter( $hook, [ $this, $method ], PHP_INT_MAX, 'send_response' === $method ? 6 : 1 );
		}
        foreach (self::FIELD_DISPATCH_HOOKS as $hook) {
            remove_filter($hook, [$this, 'guard_dispatch_tail'], PHP_INT_MAX);
            add_filter($hook, [$this, 'guard_dispatch_tail'], PHP_INT_MAX, 1);
        }
	}

	/** Exact known owner callbacks are not a file-wide whitelist. */
	private function owned_callback( string $hook, $callback, int $priority, int $arguments, ?array &$digests = null ): bool {
        if($this->shipping_count?->owns_callback($hook,$callback,$priority,$arguments)){return true;}
        if(in_array($hook,['woocommerce_shipping_methods','woocommerce_load_shipping_methods'],true)
            &&$callback===[$this,$hook==='woocommerce_shipping_methods'?'packlink_shipping_classes':'packlink_loaded_methods']){return $priority===PHP_INT_MAX&&$arguments===1;}
        if($this->packlink_binding_attempted){
            if(isset(self::PACKLINK_CALLBACKS[$hook])){[$method,$p,$a]=self::PACKLINK_CALLBACKS[$hook];if($callback===[$this,$method]){return $priority===$p&&$arguments===$a;}}
            foreach(['woocommerce_package_rates'=>['packlink_rates_enter',PHP_INT_MIN,2],'woocommerce_cart_calculate_fees'=>['packlink_fees_enter',PHP_INT_MIN,1],'woocommerce_checkout_create_order'=>['packlink_enter_create',PHP_INT_MIN,2], 'woocommerce_checkout_update_order_meta'=>['packlink_enter_persisted',PHP_INT_MIN,2]] as $h=>[$m,$p,$a]){if($hook===$h&&$callback===[$this,$m]){return $priority===$p&&$arguments===$a;}}
            if($hook==='woocommerce_checkout_update_order_meta'&&$callback===[$this,'packlink_finish_persisted']){return $priority===PHP_INT_MAX&&$arguments===2;}
        }
		if(($hook==='woocommerce_load_cart_from_session'&&$callback===[$this,'guard_cart_hydration_entry']&&$priority===PHP_INT_MIN&&$arguments===0)||($hook==='woocommerce_cart_loaded_from_session'&&$callback===[$this,'guard_cart_hydration_loaded']&&$priority===PHP_INT_MIN&&$arguments===1)||($hook==='woocommerce_cart_loaded_from_session'&&$callback===[$this,'guard_cart_hydration_tail']&&$priority===PHP_INT_MAX&&$arguments===1)){return true;}
		if (($hook==='woocommerce_before_calculate_totals'&&$callback===[$this,'guard_pending_totals']&&$priority===PHP_INT_MIN&&$arguments===1)||($hook==='woocommerce_before_get_rates_for_package'&&$callback===[$this,'guard_pending_rates']&&$priority===PHP_INT_MIN&&$arguments===2)||($hook==='woocommerce_cart_shipping_packages'&&$callback===[$this,'guard_pending_shipping_packages_entry']&&$priority===PHP_INT_MIN&&$arguments===1)) {return true;}
        if ($hook==='woocommerce_persistent_cart_enabled' && method_exists($this->handler,'is_persistent_cart_callback') && $this->handler->is_persistent_cart_callback($callback)) { $this->qualified_source(QL_Session_Handler::class,$digests); return $priority===10 && $arguments===1; }
        if($this->local_dispatch_hook($hook)&&!isset(self::OWN_CALLBACKS[$hook])&&$callback===[$this,'guard_dispatch_tail']){return $priority===PHP_INT_MAX&&$arguments===1;}
		if ( 'all' === $hook && [ $this, 'guard_sanitizer_dispatch' ] === $callback ) {
			return PHP_INT_MIN === $priority && 1 === $arguments;
		}
		if ( 'all' !== $hook && ! str_starts_with( $hook, 'sanitize_post_meta_' ) && [ $this, 'guard_cohort_entry' ] === $callback ) {
			return PHP_INT_MIN === $priority && 1 === $arguments;
		}
		if ( 'woocommerce_before_order_object_save' === $hook && [ $this, 'checkout_order_saving' ] === $callback ) {
			return PHP_INT_MIN === $priority && 2 === $arguments;
		}
		if ( isset( self::OWN_CALLBACKS[ $hook ] ) && [ $this, self::OWN_CALLBACKS[ $hook ] ] === $callback ) {
			$expected = 'woocommerce_product_class' === $hook ? 4 : ('woocommerce_order_class' === $hook ? 3 : (in_array( $hook, [ 'set_auth_cookie', 'set_logged_in_cookie', 'send_auth_cookies' ], true ) ? 6
				: ( in_array( $hook, [ 'secure_logged_in_cookie', 'woocommerce_get_order_item_classname' ], true ) ? 3 : ( in_array( $hook, [ 'secure_auth_cookie', 'woocommerce_create_order', 'woocommerce_checkout_create_order', 'woocommerce_new_order', 'woocommerce_after_order_object_save' ], true ) ? 2 : ( 'graphql_process_http_request_response' === $hook ? 6
				: ( in_array( $hook, [ 'graphql_authentication_error_status_code', 'woocommerce_cart_session_initialize' ], true ) ? 2 : 1 ) ) ) )));
			return PHP_INT_MAX === $priority && $expected === $arguments;
		}
		if ( 'woographql_update_session' === $hook && [ $this->handler, 'set_customer_session_token' ] === $callback ) {
			$this->qualified_source( QL_Session_Handler::class, $digests );
			return 10 === $priority && 1 === $arguments;
		}
		if ( 'graphql_response_headers_to_send' === $hook
			&& [ $this->handler, 'add_prepared_session_header' ] === $callback ) {
			$this->qualified_source( QL_Session_Handler::class, $digests );
			return 10 === $priority && 1 === $arguments;
		}
		if ( $this->handler->is_cart_operation_callback( $hook, $callback, $priority, $arguments ) ) {
			$this->qualified_source( Cart_Session_Operation::class, $digests );
			return true;
		}
		return false;
	}

	/** Explicit installation records pin location, signature, effects and receiver. */
	private function qualified_callback( string $hook, $callback, int $priority, int $arguments, ?array &$digests = null, ?array &$descriptor = null ): bool {
		if ( 'woocommerce_before_order_object_save' === $hook && PHP_INT_MIN === $priority ) { return false; }
		foreach ( $this->manifest as $index => $record ) {
			if ( ! is_array( $record ) || ( $record['hook'] ?? null ) !== $hook
				|| ( $record['priority'] ?? null ) !== $priority || ( $record['accepted_args'] ?? null ) !== $arguments
				|| ( 'woocommerce_checkout_order_exception' === $hook && true !== ( $record['preserves_created_order'] ?? null ) )
				|| true !== ( $record['stable_registry'] ?? null ) || true !== ( $record['nonstreaming'] ?? null ) ) { continue; }
			// Some installed callbacks are inert only outside a native form path.
			// Recheck the declared request predicate on every cohort observation,
			// including after a prior successful qualification or registry freeze.
			if ( array_key_exists( 'requires_absent_post_keys', $record ) ) {
				$keys = $record['requires_absent_post_keys'];
				if ( ! is_array( $keys ) || ! array_is_list( $keys ) || [] === $keys || ! is_array( $_POST ?? [] ) ) { continue; }
				$seen = [];
				foreach ( $keys as $key ) {
					if ( ! is_string( $key ) || ! preg_match( '/\A[a-zA-Z_][a-zA-Z0-9_]{0,127}\z/D', $key )
						|| in_array( $key, $seen, true ) || array_key_exists( $key, $_POST ?? [] ) ) { continue 2; }
					$seen[] = $key;
				}
			}
			try {
				$receiver = null;
				if ( 'closure' === ( $record['kind'] ?? null ) && $callback instanceof \Closure ) {
					$reflection = new \ReflectionFunction( $callback );
					$receiver = $reflection->getClosureThis();
					if ( $reflection->getStartLine() !== ( $record['start'] ?? null ) || $reflection->getEndLine() !== ( $record['end'] ?? null )
						|| ( $reflection->getClosureScopeClass() ? $reflection->getClosureScopeClass()->getName() : null ) !== ( $record['scope'] ?? null )
						|| ( $receiver ? get_class( $receiver ) : null ) !== ( $record['receiver_class'] ?? null ) ) { continue; }
				} elseif ( 'method' === ( $record['kind'] ?? null ) && is_array( $callback ) && 2 === count( $callback ) ) {
					$class = is_object( $callback[0] ) ? get_class( $callback[0] ) : $callback[0];
					if ( $class !== ( $record['class'] ?? null ) || $callback[1] !== ( $record['method'] ?? null )
						|| is_object( $callback[0] ) !== ( $record['instance'] ?? null ) ) { continue; }
					$reflection = $this->source_reflection( $class, $digests, $callback[1] );
					$receiver = is_object( $callback[0] ) ? $callback[0] : null;
				} elseif ( 'function' === ( $record['kind'] ?? null ) && is_string( $callback ) && $callback === ( $record['function'] ?? null ) ) {
					$reflection = new \ReflectionFunction( $callback );
				} else { continue; }
				$file = $reflection->getFileName(); $hash = $record['sha256'] ?? null;
				if ( ! $file || ! is_string( $hash ) || ! preg_match( '/\A[a-f0-9]{64}\z/D', $hash )
					|| ! hash_equals( $hash, $this->source_digest( $file, $digests ) ) ) { continue; }
				$binding = [ $callback, $receiver ];
				if ( isset( $this->receivers[ $index ] ) && $this->receivers[ $index ] !== $binding ) { continue; }
				$this->receivers[ $index ] = $binding;
                $descriptor=['index'=>$index,'record'=>$record,'reflection'=>$reflection,'binding'=>$binding];
				return true;
			} catch ( \Throwable $error ) { $this->reject(); }
		}
		return false;
	}

	/** Literal source dependencies are collected even when the declaring callback is absent. */
	private function collect_empty_hooks(): void {
		$declared = $this->packlink_binding_attempted ? array_values(array_diff(self::PACKLINK_EMPTY_HOOKS,array_merge(Cart_Session_Method_Count::READ_CALLBACK_HOOKS,self::PACKLINK_REGISTRATION_ONLY_HOOKS))) : [];
        if($this->packlink_binding_attempted){foreach(['active_plugins','blogname','siteurl','upload_path','upload_url_path','uploads_use_yearmonth_folders','timezone_string','gmt_offset'] as $option){foreach(['pre_option_','option_','default_option_'] as $prefix){$hook=$prefix.$option;if(!in_array($hook,['option_siteurl','pre_option_gmt_offset'],true)){$declared[]=$hook;}}}}
		foreach ( $this->manifest as $record ) {
			if ( ! is_array( $record ) || ! array_key_exists( 'requires_empty_hooks', $record ) ) { continue; }
			$hooks = $record['requires_empty_hooks'];
			if ( ! is_array( $hooks ) || ! array_is_list( $hooks ) || [] === $hooks ) { $this->reject(); }
			$seen = [];
			foreach ( $hooks as $hook ) {
				if ( ! is_string( $hook ) || '' === $hook || str_contains( $hook, "\0" ) || 'all' === $hook
					|| in_array( $hook, $seen, true ) ) { $this->reject(); }
				$seen[] = $hook;
				if ( ! in_array( $hook, $declared, true ) ) { $declared[] = $hook; }
			}
		}
		$this->empty_hooks = $declared;
	}

	/** Keep installation absence/object identity separate from the later ordinary freeze. */
	private function empty_hook_state(): array {
		$current = [];
		foreach ( $this->empty_hooks as $hook ) {
			$present = array_key_exists( $hook, $GLOBALS['wp_filter'] );
			$registry = $present ? $GLOBALS['wp_filter'][ $hook ] : null;
			if ( $present && ( ! $registry instanceof \WP_Hook || \WP_Hook::class !== get_class( $registry )
				|| [] !== $registry->callbacks ) ) { $this->reject(); }
			$current[ $hook ] = [ $present, $registry, [] ];
		}
		if ( $this->empty_hooks ) {
			$registry = $GLOBALS['wp_filter']['all'] ?? null;
			$callback = [ $this, 'guard_sanitizer_dispatch' ];
			$id = _wp_filter_build_unique_id( 'all', $callback, PHP_INT_MIN );
			if ( ! $registry instanceof \WP_Hook || \WP_Hook::class !== get_class( $registry )
				|| [ PHP_INT_MIN => [ $id => [ 'function' => $callback, 'accepted_args' => 1 ] ] ] !== $registry->callbacks ) { $this->reject(); }
			$current['all'] = [ true, $registry, $registry->callbacks ];
		}
		if ( null !== $this->empty_hook_baseline && $this->empty_hook_baseline !== $current ) { $this->reject(); }
		return $current;
	}


    /** Closed native option/term dependency families; these permit no foreign callback. */
    private function packlink_empty_family(string $hook): bool {
        if(!$this->packlink_binding_attempted&&!$this->shipping_count?->active()){return false;}
        if(in_array($hook,['option_siteurl','pre_option_gmt_offset'],true)){return false;}
        if(preg_match('/\A(?:pre_option|option|default_option)_(?:active_plugins|blogname|siteurl|upload_path|upload_url_path|uploads_use_yearmonth_folders|timezone_string|gmt_offset)\z/D',$hook)){return true;}
        return (bool) preg_match('/\A(?:(?:pre_option|option|default_option)_woocommerce_(?:(?:flat_rate|free_shipping|local_pickup|packlink_shipping_method)(?:_[0-9]+)?_settings|dimension_unit|weight_unit|currency|price_num_decimals|shipping_debug_mode|shipping_hide_rates_when_free|ship_to_countries|allowed_countries|specific_ship_to_countries|specific_allowed_countries|calc_taxes|tax_display_cart|shipping_tax_class|prices_include_tax|tax_based_on|tax_round_at_subtotal)|get_product_shipping_class)\z/D',$hook);
    }
	/** Watch protected sanitizer families and explicit declarations, including absence. */
	private function cohort_hooks(): array {
        // Only names are reusable. Every caller still observes live registries.
        // Noncanonical inputs retain the original builder's warning/throw path.
        if(!class_exists(Cart_Session_Method_Count::class,false)||!is_array($GLOBALS['wp_filter']??[])
            ||!is_array($this->empty_hooks)||!is_array($this->manifest)){return $this->build_cohort_hooks();}
        $empty=[];$declared=[];
        foreach($this->empty_hooks as $hook){if(!is_string($hook)){return $this->build_cohort_hooks();}$empty[]=(string)$hook;}
        foreach($this->manifest as $record){
            $hook=is_array($record)?($record['hook']??null):null;
            if(!is_string($hook)){return $this->build_cohort_hooks();}
            if(str_starts_with($hook,'sanitize_post_meta_')){$declared[]=(string)$hook;}
        }
        // Fresh scalar value vectors do not retain mutable PHP reference cells.
        $key=[array_keys($GLOBALS['wp_filter']??[]),$empty,$declared,$this->packlink_binding_attempted,(bool)$this->shipping_count?->active()];
        if($this->cohort_hook_memo!==null&&$this->cohort_hook_memo[0]===$key){return $this->cohort_hook_memo[1];}
        $hooks=$this->build_cohort_hooks();
        $this->cohort_hook_memo=[$key,$hooks];
        return $hooks;
    }

    /** Original pure builder; malformed observations are never memoized. */
    private function build_cohort_hooks(): array {
		$hooks = self::COHORT_HOOKS;$hooks[]='woocommerce_cart_needs_shipping_address';
        foreach(Cart_Session_Method_Count::HOOKS as $hook){$hooks[]=$hook;}
        if($this->shipping_count?->active()){foreach(array_merge(['woocommerce_shipping_init','woocommerce_shipping_methods','woocommerce_load_shipping_methods'],Cart_Session_Method_Count::READ_CALLBACK_HOOKS,Cart_Session_Method_Count::write_hooks()) as $hook){if(!in_array($hook,$hooks,true)){$hooks[]=$hook;}}}
        if($this->packlink_binding_attempted){foreach(array_merge(self::PACKLINK_HOOKS,Cart_Session_Method_Count::READ_CALLBACK_HOOKS,self::PACKLINK_REGISTRATION_ONLY_HOOKS,self::ISLAND_RATE_EMPTY_HOOKS) as $hook){if(!in_array($hook,$hooks,true)){$hooks[]=$hook;}}}
		foreach ( $this->empty_hooks as $hook ) {
			if ( ! in_array( $hook, $hooks, true ) ) { $hooks[] = $hook; }
		}
		foreach ( $this->manifest as $record ) {
			$hook = is_array( $record ) ? ( $record['hook'] ?? null ) : null;
			if ( is_string( $hook ) && str_starts_with( $hook, 'sanitize_post_meta_' ) && ! in_array( $hook, $hooks, true ) ) { $hooks[] = $hook; }
		}
		// This loop invokes no callbacks; mode is stable only for this inventory.
		$packlink_empty_active = $this->packlink_binding_attempted || $this->shipping_count?->active();
		foreach ( array_keys( $GLOBALS['wp_filter'] ?? [] ) as $hook ) {
			if(is_string($hook)&&$packlink_empty_active&&$this->packlink_empty_family($hook)&&!in_array($hook,$hooks,true)){$hooks[]=$hook;}
			if ( is_string( $hook ) && ( str_starts_with( $hook, 'sanitize_post_meta__woonuxt_deferred_payment_for_' )
				|| str_starts_with( $hook, 'sanitize_post_meta__wl_checkout_operation_uuid_for_' )
				|| str_starts_with( $hook, 'sanitize_post_meta__wl_ordinary_checkout_fingerprint_for_' )
				|| str_starts_with( $hook, 'sanitize_post_meta__wl_ordinary_checkout_proof_for_' )
				|| str_starts_with( $hook, 'woocommerce_order_get_' ) ) && ! in_array( $hook, $hooks, true ) ) { $hooks[] = $hook; }
		}
		return $hooks;
	}

	/** Compare registry objects AND their ordered callback/priority/argument entries. */
	private function cohort( bool $freeze ): void {
        if($this->packlink_failed){$this->reject();}
        if($this->frozen!==null&&$this->dispatch_baseline!==null){$this->assert_dispatch_structure();}
		$digests = [];
		$this->qualified_source( 'WP_Hook', $digests );
		$empty_state = $this->empty_hook_state();
		$current = []; $bindings=[];
		foreach ( $this->cohort_hooks() as $hook ) {
			$registry = $GLOBALS['wp_filter'][ $hook ] ?? null;
			$entries = [];
			if ( null !== $registry ) {
				if ( ! $registry instanceof \WP_Hook || \WP_Hook::class !== get_class( $registry ) ) { $this->reject(); }
				foreach ( $registry->callbacks as $priority => $callbacks ) {
					if ( ! is_int( $priority ) ) { $this->reject(); }
					foreach ( $callbacks as $id => $entry ) {
						$callback = $entry['function'] ?? null; $arguments = $entry['accepted_args'] ?? null;
                        $descriptor=null;
                        if(!is_int($arguments)){$this->reject();}
                        $own=$this->owned_callback($hook,$callback,(int)$priority,$arguments,$digests);
                        if(!$own&&!$this->qualified_callback($hook,$callback,(int)$priority,$arguments,$digests,$descriptor)){$this->reject();}
                        $bindings[$hook][]=['own'=>$own,'descriptor'=>$descriptor];
						$entries[] = [ (int) $priority, $id, $arguments, $callback ];
					}
				}
			}
			$current[ $hook ] = [ $registry, $entries ];
		}
		if ( null !== $this->frozen && $this->frozen !== $current ) { $this->reject(); }
		if ( null === $this->empty_hook_baseline ) { $this->empty_hook_baseline = $empty_state; }
		if ( $freeze ) {
            $baseline=$this->dispatch_structure();
            if($this->dispatch_baseline!==null&&$this->dispatch_baseline!==$baseline){$this->reject();}
            $this->frozen = $current;
            if($this->dispatch_baseline===null){$this->dispatch_baseline=$baseline;$this->dispatch_bindings=$bindings;$this->dispatch_binding_baseline=$bindings;}
        }
	}

    /** Active GraphQL coordinators retain fresh owner pins at both field boundaries. */
    private const FIELD_DISPATCH_HOOKS = [
        'graphql_before_resolve_field', 'graphql_pre_resolve_field',
        'graphql_resolve_field', 'graphql_after_resolve_field',
    ];

    /** Closed read/metadata dispatch set; dynamic getters remain complete observations. */
    private const LOCAL_DISPATCH_HOOKS = [
        'woocommerce_get_cart_contents','woocommerce_cart_get_fees','woocommerce_cart_hash','woocommerce_currency','woocommerce_price_num_decimals',
        'woocommerce_shipping_rate_id','woocommerce_shipping_rate_method_id','woocommerce_shipping_rate_instance_id','woocommerce_shipping_rate_label','woocommerce_shipping_rate_cost','woocommerce_shipping_rate_taxes',
        'woocommerce_data_stores','woocommerce_product_class','woocommerce_order_class','woocommerce_get_order_item_classname',
        'woocommerce_product_data_store','woocommerce_product-variation_data_store','woocommerce_product-variable_data_store','woocommerce_coupon_data_store','woocommerce_order_data_store',
        'woocommerce_order-item_data_store','woocommerce_order-item-product_data_store','woocommerce_order-item-fee_data_store','woocommerce_order-item-shipping_data_store','woocommerce_order-item-tax_data_store','woocommerce_order-item-coupon_data_store',
        'get_post_metadata','get_order_item_metadata','woocommerce_data_store_wp_post_read_meta','woocommerce_data_store_wp_order_item_read_meta',
        'woocommerce_product_variation_get_attributes',
        'get_object_subtype_post','add_post_metadata','update_post_metadata_by_mid','delete_post_metadata_by_mid','get_post_metadata_by_mid',
        'add_post_meta','added_post_meta','update_post_meta','updated_post_meta','update_postmeta','updated_postmeta','delete_post_meta','deleted_post_meta','delete_postmeta','deleted_postmeta',
        'added_order_meta','updated_order_meta','deleted_order_meta',
    ];
    /** Immutable string membership only; ordered lists remain the declaration source. */
    private const CART_COUPON_EMPTY_HOOK_SET = [
        'pre_post_title'=>true,'title_save_pre'=>true,'pre_kses'=>true,
        'wp_kses_allowed_html'=>true,'pre_option_blog_charset'=>true,'option_blog_charset'=>true,
        'default_option_blog_charset'=>true,
    ];
    private const CART_MUTATION_EMPTY_HOOK_SET = [
        'graphql_woocommerce_session_token_errors'=>true,'graphql_woocommerce_new_cart_item_data'=>true,'graphql_woocommerce_before_set_item_quantities'=>true,
        'graphql_woocommerce_before_remove_item'=>true,'graphql_woocommerce_after_remove_item'=>true,'graphql_woocommerce_before_set_item_quantity'=>true,
        'graphql_woocommerce_after_set_item_quantity'=>true,'graphql_woocommerce_before_empty_cart'=>true,'graphql_woocommerce_after_empty_cart'=>true,
        'woocommerce_shipping_package_details_array'=>true,
    ];
    private const CART_QUERY_EMPTY_HOOK_SET = [
        'graphql_woocommerce_cart_get_total'=>true,'wc_price_args'=>true,'raw_woocommerce_price'=>true,
        'formatted_woocommerce_price'=>true,'woocommerce_price_trim_zeros'=>true,'graphql_woocommerce_price'=>true,
        'wc_get_price_thousand_separator'=>true,'wc_get_price_decimal_separator'=>true,'wc_get_price_decimals'=>true,
        'woocommerce_price_format'=>true,'woocommerce_currency_symbols'=>true,'woocommerce_currency_symbol'=>true,
        'pre_option'=>true,'pre_wp_load_alloptions'=>true,'pre_cache_alloptions'=>true,
        'alloptions'=>true,'woocommerce_cart_needs_shipping'=>true,'pre_option_woocommerce_ship_to_destination'=>true,
        'option_woocommerce_ship_to_destination'=>true,'default_option_woocommerce_ship_to_destination'=>true,'pre_option_woocommerce_currency'=>true,
        'option_woocommerce_currency'=>true,'default_option_woocommerce_currency'=>true,'pre_option_woocommerce_price_thousand_sep'=>true,
        'option_woocommerce_price_thousand_sep'=>true,'default_option_woocommerce_price_thousand_sep'=>true,'pre_option_woocommerce_price_decimal_sep'=>true,
        'option_woocommerce_price_decimal_sep'=>true,'default_option_woocommerce_price_decimal_sep'=>true,'pre_option_woocommerce_price_num_decimals'=>true,
        'option_woocommerce_price_num_decimals'=>true,'default_option_woocommerce_price_num_decimals'=>true,'pre_option_woocommerce_currency_pos'=>true,
        'option_woocommerce_currency_pos'=>true,'default_option_woocommerce_currency_pos'=>true,
    ];
    private const LOCAL_DISPATCH_HOOK_SET = [
        'woocommerce_get_cart_contents'=>true,'woocommerce_cart_get_fees'=>true,'woocommerce_cart_hash'=>true,
        'woocommerce_currency'=>true,'woocommerce_price_num_decimals'=>true,'woocommerce_shipping_rate_id'=>true,
        'woocommerce_shipping_rate_method_id'=>true,'woocommerce_shipping_rate_instance_id'=>true,'woocommerce_shipping_rate_label'=>true,
        'woocommerce_shipping_rate_cost'=>true,'woocommerce_shipping_rate_taxes'=>true,'woocommerce_data_stores'=>true,
        'woocommerce_product_class'=>true,'woocommerce_order_class'=>true,'woocommerce_get_order_item_classname'=>true,
        'woocommerce_product_data_store'=>true,'woocommerce_product-variation_data_store'=>true,'woocommerce_product-variable_data_store'=>true,
        'woocommerce_coupon_data_store'=>true,'woocommerce_order_data_store'=>true,'woocommerce_order-item_data_store'=>true,
        'woocommerce_order-item-product_data_store'=>true,'woocommerce_order-item-fee_data_store'=>true,'woocommerce_order-item-shipping_data_store'=>true,
        'woocommerce_order-item-tax_data_store'=>true,'woocommerce_order-item-coupon_data_store'=>true,'get_post_metadata'=>true,
        'get_order_item_metadata'=>true,'woocommerce_data_store_wp_post_read_meta'=>true,'woocommerce_data_store_wp_order_item_read_meta'=>true,
        'woocommerce_product_variation_get_attributes'=>true,'get_object_subtype_post'=>true,'add_post_metadata'=>true,
        'update_post_metadata_by_mid'=>true,'delete_post_metadata_by_mid'=>true,'get_post_metadata_by_mid'=>true,
        'add_post_meta'=>true,'added_post_meta'=>true,'update_post_meta'=>true,
        'updated_post_meta'=>true,'update_postmeta'=>true,'updated_postmeta'=>true,
        'delete_post_meta'=>true,'deleted_post_meta'=>true,'delete_postmeta'=>true,
        'deleted_postmeta'=>true,'added_order_meta'=>true,'updated_order_meta'=>true,
        'deleted_order_meta'=>true,
    ];
    private const FIELD_DISPATCH_HOOK_SET = [
        'graphql_before_resolve_field'=>true,'graphql_pre_resolve_field'=>true,'graphql_resolve_field'=>true,
        'graphql_after_resolve_field'=>true,
    ];
    private const ORDER_GETTER_DISPATCH_HOOK_SET = [
        'woocommerce_order_get_status'=>true,'woocommerce_order_get_payment_method'=>true,'woocommerce_order_get_transaction_id'=>true,
        'woocommerce_order_get_discount_total'=>true,'woocommerce_order_get_discount_tax'=>true,'woocommerce_order_get_shipping_total'=>true,
        'woocommerce_order_get_shipping_tax'=>true,'woocommerce_order_get_cart_tax'=>true,'woocommerce_order_get_total_tax'=>true,
        'woocommerce_order_get_total_discount'=>true,'woocommerce_order_get_subtotal'=>true,'woocommerce_order_get_tax_totals'=>true,
        'woocommerce_order_get_total'=>true,'woocommerce_order_get_currency'=>true,'woocommerce_order_get_customer_id'=>true,
        'woocommerce_order_get_order_key'=>true,'woocommerce_order_get__woonuxt_deferred_payment'=>true,'woocommerce_order_get__stripe_source_id'=>true,
        'woocommerce_order_get__stripe_intent_id'=>true,
    ];
    private function local_dispatch_hook(string $hook): bool {
        return isset(self::LOCAL_DISPATCH_HOOK_SET[$hook])
            || isset(self::FIELD_DISPATCH_HOOK_SET[$hook])
            || (str_starts_with($hook,'woocommerce_order_get_')&&isset(self::ORDER_GETTER_DISPATCH_HOOK_SET[$hook]));
    }
    /** Pure structural observation: no source reflection, callbacks or autoload. */
    private function dispatch_structure(): array {
        $empty=$this->empty_hook_state();$registry=[];
        foreach($this->cohort_hooks() as $hook){
            $present=array_key_exists($hook,$GLOBALS['wp_filter']);$object=$GLOBALS['wp_filter'][$hook]??null;
            if($present&&(!$object instanceof \WP_Hook||get_class($object)!=='WP_Hook')){$this->reject();}
            $registry[$hook]=[$present,$object,$object?$object->callbacks:[]];
        }
        return [$registry,$empty,$this->manifest,$this->sources,$this->receivers,$this->empty_hooks];
    }
    private function assert_dispatch_structure(?string $hook=null): void {
        if($hook!==null){$this->assert_local_dispatch_structure($hook);return;}
        if($this->dispatch_baseline===null||$this->dispatch_bindings!==$this->dispatch_binding_baseline||$this->dispatch_baseline!==$this->dispatch_structure()){$this->reject();}
        foreach($this->dispatch_bindings as $bindings){foreach($bindings as $binding){
            if($binding['own']){continue;}$descriptor=$binding['descriptor'];$record=$descriptor['record'];
            if(($this->receivers[$descriptor['index']]??null)!==$descriptor['binding']){$this->reject();}
            if(array_key_exists('requires_absent_post_keys',$record)){
                if(!is_array($_POST??null)){$this->reject();}
                foreach($record['requires_absent_post_keys'] as $key){if(array_key_exists($key,$_POST)){$this->reject();}}
            }
        }}
    }
    /** Observe only reached registries/dependencies; full action boundaries remain complete. */
    private function assert_local_dispatch_structure(string $hook): void {
        $baseline=$this->dispatch_baseline;
        if($baseline===null||$this->dispatch_bindings!==$this->dispatch_binding_baseline
            ||$this->manifest!==$baseline[2]||$this->sources!==$baseline[3]||$this->empty_hooks!==$baseline[5]){$this->reject();}
        if(!array_key_exists($hook,$baseline[0])){$this->assert_dispatch_structure();return;}
        $hooks=array_values(array_unique([$hook,'all']));
        foreach($hooks as $current){
            if(!array_key_exists($current,$baseline[0])){$this->reject();}
            $present=array_key_exists($current,$GLOBALS['wp_filter']);$registry=$GLOBALS['wp_filter'][$current]??null;
            if($present&&(!$registry instanceof \WP_Hook||get_class($registry)!=='WP_Hook')){$this->reject();}
            if($baseline[0][$current]!==[$present,$registry,$registry?$registry->callbacks:[]]){$this->reject();}
            if(in_array($current,$this->empty_hooks,true)&&($baseline[1][$current]??null)!==[$present,$registry,[]]){$this->reject();}
            foreach($this->dispatch_bindings[$current]??[] as $binding){
                if($binding['own']){continue;}$descriptor=$binding['descriptor'];$record=$descriptor['record'];
                if(($this->receivers[$descriptor['index']]??null)!==$descriptor['binding']){$this->reject();}
                if(array_key_exists('requires_absent_post_keys',$record)){
                    if(!is_array($_POST??null)){$this->reject();}
                    foreach($record['requires_absent_post_keys'] as $key){if(array_key_exists($key,$_POST)){$this->reject();}}
                }
                foreach($record['requires_empty_hooks']??[] as $dependency){
                    $exists=array_key_exists($dependency,$GLOBALS['wp_filter']);$empty=$GLOBALS['wp_filter'][$dependency]??null;
                    if(($exists&&(!$empty instanceof \WP_Hook||get_class($empty)!=='WP_Hook'||$empty->callbacks!==[]))
                        ||($baseline[1][$dependency]??null)!==[$exists,$empty,[]]){$this->reject();}
                }
            }
        }
    }
    /** Only native targets already enumerated by the owning scope are eligible. */
    private function dispatch_targets(string $hook,$selection): array {
        if($hook==='woocommerce_data_stores'){return ['WC_Data_Store'];}
        $protected=$this->packlink_scope!==null||$this->handler->get_buy_now()!==null||$this->handler->get_ordinary_checkout()!==null||$this->login_claim_reads;
        $claim=$this->login_claim_reads||$this->packlink_scope!==null;$ordinary=$this->handler->get_ordinary_checkout()!==null;
        $stores=['woocommerce_product_data_store'=>'WC_Product_Data_Store_CPT','woocommerce_product-variation_data_store'=>'WC_Product_Variation_Data_Store_CPT','woocommerce_product-variable_data_store'=>'WC_Product_Variable_Data_Store_CPT','woocommerce_coupon_data_store'=>'WC_Coupon_Data_Store_CPT','woocommerce_order_data_store'=>'WC_Order_Data_Store_CPT',
            'woocommerce_order-item_data_store'=>'WC_Order_Item_Data_Store','woocommerce_order-item-product_data_store'=>'WC_Order_Item_Product_Data_Store','woocommerce_order-item-fee_data_store'=>'WC_Order_Item_Fee_Data_Store','woocommerce_order-item-shipping_data_store'=>'WC_Order_Item_Shipping_Data_Store','woocommerce_order-item-tax_data_store'=>'WC_Order_Item_Tax_Data_Store','woocommerce_order-item-coupon_data_store'=>'WC_Order_Item_Coupon_Data_Store'];
        if(isset($stores[$hook])&&((str_starts_with($hook,'woocommerce_order-item')&&$protected)||$claim||($ordinary&&in_array($hook,['woocommerce_order_data_store','woocommerce_coupon_data_store'],true)))){return [$stores[$hook]];}
        $classes=[];
        if($claim&&$hook==='woocommerce_product_class'){$classes=['WC_Product_Simple','WC_Product_Variation','WC_Product_Variable','WC_Product_Grouped','WC_Product_External'];}
        if(($claim||$ordinary)&&$hook==='woocommerce_order_class'){$classes=['WC_Order','Automattic\\WooCommerce\\Admin\\Overrides\\Order'];}
        if($protected&&$hook==='woocommerce_get_order_item_classname'){$classes=['WC_Order_Item_Product','WC_Order_Item_Fee','WC_Order_Item_Shipping','WC_Order_Item_Tax'];if($ordinary||$this->packlink_scope){$classes[]='WC_Order_Item_Coupon';}}
        $name=is_string($selection)?ltrim($selection,'\\'):null;
        return in_array($name,$classes,true)?[$name]:[];
    }
    /** Registry/predicate observations are live at MIN/MAX; raw PHP bytes are request-local. */
    private function dispatch_observation(string $hook,$selection=null): void {
        if($this->packlink_failed){$this->reject();}
        if(!$this->local_dispatch_hook($hook)||$this->frozen===null||$this->dispatch_baseline===null||$this->dispatch_bindings===null){$this->cohort(false);return;}
        $this->assert_dispatch_structure($hook);
        if(!array_key_exists($hook,$this->dispatch_bindings)){$this->cohort(false);return;}
        // Preserve only the original dormant selector predicates. Their MIN/MAX
        // still compare the reached registries/predicates; they never resolve code.
        if($this->dormant_login_claim_selector($hook)||($hook==='woocommerce_data_stores'&&$this->dormant_protected_data_store_selector())){return;}
        $bindings=$this->dispatch_bindings[$hook]??[];
        $selector=$hook==='woocommerce_data_stores'||$hook==='woocommerce_product_class'||$hook==='woocommerce_order_class'||$hook==='woocommerce_get_order_item_classname'||str_ends_with($hook,'_data_store');
        $foreign=array_filter($bindings,static fn($binding)=>!$binding['own']);
        $field=in_array($hook,self::FIELD_DISPATCH_HOOKS,true);
        if($field||$hook==='woocommerce_product_variation_get_attributes'){
            $all=$GLOBALS['wp_filter']['all']??null;$callback=[$this,'guard_sanitizer_dispatch'];$id=_wp_filter_build_unique_id('all',$callback,PHP_INT_MIN);
            if(!$all instanceof \WP_Hook||get_class($all)!=='WP_Hook'||$all->callbacks!==[PHP_INT_MIN=>[$id=>['function'=>$callback,'accepted_args'=>1]]]){$this->cohort(false);return;}
        }
        if(!$foreign&&!$selector&&!$field){return;} // Frozen own-only passive read: no constructor/callback.
        $required=['WP_Hook',self::class,QL_Session_Handler::class];
        if($field){$required[]=Cart_Session_Operation::class;}
        foreach($required as $source){if(!isset($this->sources[$source])){$this->cohort(false);return;}}
        $targets=$this->dispatch_targets($hook,$selection);$reflections=[];
        // Missing finite dependency keeps the complete path, never invents a pin.
        foreach($targets as $target){if(!isset($this->sources[$target])){$this->cohort(false);return;}}
        foreach($targets as $target){
            try{$reflection=$this->source_reflection($target);}catch(\Throwable $error){$this->reject();}$queue=[$reflection];
            while($queue){$current=array_shift($queue);$name=$current->getName();
                if(isset($reflections[$name])){continue;}if(!isset($this->sources[$name])){$this->cohort(false);return;}
                $reflections[$name]=$current;if($parent=$current->getParentClass()){$queue[]=$parent;}foreach($current->getTraits() as $trait){$queue[]=$trait;}
            }
        }
        // Target autoload may reenter/change source/registries. Reobserve before hashing.
        if($targets!==[]){$this->assert_dispatch_structure($hook);}$digests=[];
        foreach($required as $source){$this->qualified_source($source,$digests);}
        foreach($foreign as $binding){$descriptor=$binding['descriptor'];$file=$descriptor['reflection']->getFileName();$expected=$descriptor['record']['sha256'];
            if(!$file||!$this->dispatch_hash_matches($expected,$file,$digests)){$this->reject();}
        }
        foreach($reflections as $name=>$reflection){if(!$this->dispatch_hash_matches($this->sources[$name],$reflection->getFileName(),$digests)){$this->reject();}}
        $this->assert_dispatch_structure($hook);
    }
    private function dispatch_hash_matches($expected,$file,array &$digests): bool {
        try{$actual=$this->source_digest($file,$digests);return is_string($expected)&&preg_match('/\A[a-f0-9]{64}\z/D',$expected)&&is_string($actual)&&hash_equals($expected,$actual);}catch(\Throwable $error){return false;}
    }
    public function guard_dispatch_tail($value){$this->require_tail(current_filter(),'guard_dispatch_tail',$value);return $value;}

	private function require_tail( string $hook, string $method, $selection=null ): void {
		$this->dispatch_observation($hook,$selection);
		$registry = $GLOBALS['wp_filter'][ $hook ] ?? null;
		$entries = $registry instanceof \WP_Hook ? ( $registry->callbacks[ PHP_INT_MAX ] ?? [] ) : [];
		$last = $entries ? end( $entries ) : null;
		if ( ! is_array( $last ) || ( $last['function'] ?? null ) !== [ $this, $method ] ) { $this->reject(); }
	}

	/** This entry runs before resolvers, but all-hook stability is qualified separately. */
	public function guard_request( ?string $query = null, ?string $operation = null, ?array $variables = null, $params = null ): void {
		$this->cohort( false );
		if ( null === $this->frozen ) {
			$this->qualified_source( 'WPGraphQL' );
			$this->qualified_source( \GraphQL\Server\OperationParams::class );
			if ( ! $params instanceof \GraphQL\Server\OperationParams || \GraphQL\Server\OperationParams::class !== get_class( $params ) ) { $this->reject(); }
			// The native priority-10 classification must precede this early schema creation too.
			\WPGraphQL::instance()->introspection_check( $query, $operation, $variables, $params );
			// Schema/settings initialization can register native callbacks; finish it before freezing.
			\WPGraphQL::get_schema();
			$this->qualified_source( 'WC_Payment_Gateways' );
			// Native gateway constructors register callbacks; load them before freezing the registry.
			$gateways = \WC_Payment_Gateways::instance();
			if ( ! $gateways instanceof \WC_Payment_Gateways || 'WC_Payment_Gateways' !== get_class( $gateways ) ) { $this->reject(); }
			$this->arm_terminals();
			$this->cohort( true );
		}
		if ( $this->handler->has_owned_scope() ) { $this->assert_objects(); }
	}

	/** The participating mutation hooks must already be frozen before any input. */
	public function assert_checkout_origin_boundary(): void {
		if ( null === $this->frozen || $this->terminal ) { $this->reject(); }
		$this->cohort( false );
		foreach ( [ Cart_Session_Operation::class, \WPGraphQL\WooCommerce\Mutation\Checkout::class,
			\WPGraphQL\WooCommerce\Data\Mutation\Checkout_Mutation::class,
			\WPGraphQL\Type\WPMutationType::class, \WPGraphQL\Utils\InstrumentSchema::class ] as $class ) {
			$this->qualified_source( $class );
		}
		$registry = $GLOBALS['wp_filter']['graphql_pre_mutate_and_get_payload'] ?? null;
		$entries = $registry instanceof \WP_Hook ? ( $registry->callbacks[ PHP_INT_MAX ] ?? [] ) : [];
		$last = $entries ? end( $entries ) : null;
		if ( ! is_array( $last ) || ! $this->handler->is_cart_operation_callback(
			'graphql_pre_mutate_and_get_payload', $last['function'] ?? null, PHP_INT_MAX, $last['accepted_args'] ?? null ) ) { $this->reject(); }
	}

	/** Reject a changed specific-hook cohort before its non-owner callbacks run. */
	public function guard_cohort_entry( $value ) {
		$this->dispatch_observation(current_filter(),$value);
		// Router prepares headers outside its execution catch. Stop before cache
		// or auth header callbacks can touch a failed native database connection.
		if ( 'graphql_response_headers_to_send' === current_filter() ) {
			$this->handler->assert_response_available();
		}
		return $value;
	}

	/** Native all dispatch checks declared empty dependencies without creating their hooks. */
	public function guard_sanitizer_dispatch( $hook ): void {
        if(!is_string($hook)){return;}
        if($this->shipping_count?->dispatch($hook)){return;}
        if($this->shipping_count?->active()&&(in_array($hook,self::PACKLINK_EMPTY_HOOKS,true)||$this->packlink_empty_family($hook))){$this->assert_shipping_configuration_empty_dependency($hook);return;}
        if($this->packlink_scope&&$this->packlink_scope->mode()!=='configuration'&&in_array($hook,array_merge(Cart_Session_Method_Count::READ_CALLBACK_HOOKS,self::PACKLINK_REGISTRATION_ONLY_HOOKS),true)){$this->cohort(false);$this->assert_packlink_empty($hook);return;}
        if($this->packlink_scope?->has_rate_filter_invocation()&&in_array($hook,self::ISLAND_RATE_EMPTY_HOOKS,true)){$this->cohort(false);$this->assert_packlink_empty($hook);return;}
        if(isset(self::CART_COUPON_EMPTY_HOOK_SET[$hook])&&$this->handler->has_cart_coupon_invocation()){$this->cohort(false);$this->assert_packlink_empty($hook);return;}
        if(isset(self::CART_MUTATION_EMPTY_HOOK_SET[$hook])&&$this->handler->has_cart_quote_invocation()){$this->cohort(false);$this->assert_packlink_empty($hook);return;}
        if($hook==='woocommerce_cart_needs_shipping_address'&&$this->handler->has_cart_quote_invocation()){$this->cohort(false);$this->assert_cart_shipping_address_dependency();return;}
        if(isset(self::CART_QUERY_EMPTY_HOOK_SET[$hook])&&$this->handler->has_cart_quote_invocation()){
            $all=$GLOBALS['wp_filter']['all']??null;$callback=[$this,'guard_sanitizer_dispatch'];$id=_wp_filter_build_unique_id('all',$callback,PHP_INT_MIN);
            // Empty query dependencies cannot dispatch foreign code when all is owner-only.
            if($this->frozen!==null&&$this->dispatch_baseline!==null&&$all instanceof \WP_Hook&&get_class($all)==='WP_Hook'
                &&$all->callbacks===[PHP_INT_MIN=>[$id=>['function'=>$callback,'accepted_args'=>1]]]){$this->assert_dispatch_structure($hook);}
            else{$this->cohort(false);}
            $this->assert_cart_query_empty_dependencies();return;
        }
        if($this->packlink_empty_family($hook)){$this->cohort(false);$this->assert_packlink_empty($hook);return;}
        if($this->packlink_scope&&$hook==='woocommerce_shipping_packages'){$this->packlink_scope->assert_shipping_calculation();}
        if($this->packlink_binding_attempted&&in_array($hook,['pre_do_shortcode_tag','do_shortcode_tag','shortcode_atts_fee'],true)){
            try{$this->cohort(false);$this->qualify_packlink_shortcode_dependencies();
                if($this->packlink_scope){$this->packlink_scope->shortcode_dispatch($hook);}}
            catch(\Throwable $error){$this->packlink_failed=true;$this->handler->fail_checkout_order($error);}return;
        }
        if(in_array($hook,$this->empty_hooks,true)){
            if($this->frozen!==null&&$this->dispatch_baseline!==null){$this->assert_dispatch_structure($hook);}else{$this->cohort(false);}return;
        }
        if(str_starts_with($hook,'sanitize_post_meta_')){
            $registry=$GLOBALS['wp_filter'][$hook]??null;
            if($this->frozen!==null&&$this->dispatch_baseline!==null&&(!$registry||($registry instanceof \WP_Hook&&get_class($registry)==='WP_Hook'&&$registry->callbacks===[]))){
                $this->assert_dispatch_structure($hook);return;
            }
            $this->cohort(false);
            if(!in_array($hook,$this->cohort_hooks(),true)&&$registry!==null){$this->reject();}
        }
        if(str_starts_with($hook,'woocommerce_order_get_')&&!$this->local_dispatch_hook($hook)){$this->cohort(false);}
    }

	public function guard_created_objects(): void {
		if ( null !== $this->cart_session && ! $this->terminal && ! $this->handler->is_auth_detached() ) { $this->assert_objects(); }
	}

	/** Core calls this before assigning WC()->cart; read only the pinned back-reference. */
	public function capture_cart_session( $enabled, $session ) {
		$this->require_tail( 'woocommerce_cart_session_initialize', 'capture_cart_session' );
		if ( ! $enabled ) { return $enabled; } // Do not adopt disabled secondary carts.
		if ( ! $this->handler->has_owned_scope() ) { return false; }
		$this->handler->assert_owned_scope();
		if ( null !== $this->cart_session || ! $session instanceof \WC_Cart_Session || get_class( $session ) !== 'WC_Cart_Session' ) { $this->reject(); }
		$this->qualified_source( 'WC_Cart_Session' );
		$property = new \ReflectionProperty( \WC_Cart_Session::class, 'cart' );
		$cart = $property->getValue( $session ); $wc = \WC(); $customer = $wc->customer ?? null;
		if ( ( $wc->session ?? null ) !== $this->handler || ! $cart instanceof \WC_Cart || get_class( $cart ) !== 'WC_Cart'
			|| ! $customer instanceof \WC_Customer || get_class( $customer ) !== 'WC_Customer' ) { $this->reject(); }
		$this->customer = $customer; $this->cart = $cart; $this->cart_session = $session;
		return $enabled;
	}

    /** Called solely by the captured native GraphQL construction callback. */
    public function defer_cart_hydration(): void {
        $this->cohort(false);$this->qualified_source(\WPGraphQL\WooCommerce\WooCommerce::class);
        $frame=null;foreach(debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT,32) as $f){if(($f['class']??null)===\WPGraphQL\WooCommerce\WooCommerce::class&&($f['function']??null)==='initialize_session_and_cart'){$frame=$f;}}
        if(!$frame||$this->cart_hydration!==null||current_filter()!=='init_graphql_request'){$this->reject();}
        try{$this->assert_objects();}
        catch(Cart_Session_Error $error){
            if(['code'=>Cart_Session_Error::INVALID]!==$error->getExtensions()){throw $error;}
            // WC construction precedes Router's execution catch. Keep a rejected
            // credential unhydrated for the existing request/field guards;
            // unavailable storage must still fail at this boundary.
            $this->handler->assert_response_available();return;
        }
        $this->qualified_source(Cart_Session_Hydration::class);$this->qualified_source('WC_Shipping');
        $this->cart_hydration=new Cart_Session_Hydration($this,$this->handler,$this->cart,$this->cart_session,$this->customer);
    }
    public function assert_hydration_owner(Cart_Session_Hydration $state): void {
        $this->assert_objects();if($this->cart_hydration!==$state||$this->terminal){$this->reject();}
    }
    public function hydrate_cart(string $mode): void {
        $this->assert_objects();if($this->cart_hydration!==null){$this->cart_hydration->hydrate($mode);}
    }
    public function assert_account_cart_hydration(bool $adopted): void {if(!$this->cart_hydration){$this->reject();}$this->cart_hydration->assert_account_calculation($adopted);}
    public function guard_cart_hydration_entry(): void {
        $this->cohort(false);if($this->cart_hydration===null){$this->reject();}$this->cart_hydration->enter();
    }
    public function guard_cart_hydration_loaded($cart): void {
        $this->cohort(false);if($this->cart_hydration===null){$this->reject();}$this->cart_hydration->loaded($cart);
    }
    public function guard_cart_hydration_tail($cart): void {
        $this->require_tail('woocommerce_cart_loaded_from_session','guard_cart_hydration_tail',$cart);if($this->cart_hydration===null){$this->reject();}$this->cart_hydration->loaded_tail($cart);
    }
    private function skip_unhydrated_cart_writers(): bool {return $this->cart_hydration!==null&&$this->cart_hydration->skip_writers();}
    public function qualify_cart_query_sources(): void {
        $this->assert_objects();$this->assert_checkout_origin_boundary();
        // Optional Stripe availability is checked at its actual all-hook dispatch,
        // before the native callback; unrelated source checks must not probe subscriptions.
        $digests=[];foreach(self::CART_QUERY_SOURCES as $source){$this->qualified_source($source,$digests);}$this->assert_cart_query_empty_dependencies();
    }
    public function qualify_cart_hydration_sources(): void {
        $digests=[];foreach(Cart_Session_Hydration::SOURCES as $source){
            $expected=$this->sources[$source]??null;
            if(!is_string($expected)||!preg_match('/\A[a-f0-9]{64}\z/D',$expected)){$this->reject();}
            $this->qualified_source($source,$digests);
        }
    }
    public const CART_MUTATION_SOURCES=[\WPGraphQL\WooCommerce\Mutation\Cart_Add_Item::class,\WPGraphQL\WooCommerce\Mutation\Cart_Update_Item_Quantities::class,\WPGraphQL\WooCommerce\Mutation\Cart_Apply_Coupon::class,\WPGraphQL\WooCommerce\Mutation\Cart_Remove_Coupons::class,\WPGraphQL\WooCommerce\Mutation\Cart_Empty::class,\WPGraphQL\WooCommerce\Mutation\Cart_Update_Shipping_Method::class,\WPGraphQL\WooCommerce\Data\Mutation\Cart_Mutation::class,'GraphQL\\Executor\\ReferenceExecutor',Cart_Session_Checkout_Identity::class,
        'function:wl_guest_address_mutation_entry','function:wl_guest_address_customer_resolver','WC_Data','WC_Data_Store','WC_Customer_Data_Store_Session','function:sanitize_text_field','function:_sanitize_text_fields','function:sanitize_email'];
    public const CART_CUSTOMER_SOURCES=['function:wl_cart_customer_payload_resolver',\WPGraphQL\WooCommerce\Model\Customer::class,\WPGraphQL\WooCommerce\Type\WPObject\Customer_Type::class,'WPGraphQL\\Model\\Model','WP_User','function:wp_get_current_user','function:_wp_get_current_user'];
    public function qualify_cart_customer_sources(): void {
        $this->qualify_cart_mutation_sources();foreach(self::CART_CUSTOMER_SOURCES as $source){$this->qualified_source($source);}
        $registry=$GLOBALS['wp_filter']['customer_restricted_cap']??null;if(!$registry instanceof \WP_Hook||get_class($registry)!=='WP_Hook'){$this->reject();}
        foreach($registry->callbacks as $priority=>$rows){foreach($rows as $row){if($row['function']===[$this,'guard_cohort_entry']&&$priority===PHP_INT_MIN&&$row['accepted_args']===1){continue;}if($this->handler->is_cart_operation_callback('customer_restricted_cap',$row['function'],$priority,$row['accepted_args'])){continue;}$this->reject();}}
    }
    public const CART_COUPON_SOURCES=['function:wc_format_coupon_code','function:wc_sanitize_coupon_code','function:wc_strtolower','function:wc_maybe_define_constant','function:wc_is_same_coupon','function:sanitize_post_field','function:wp_kses','function:get_bloginfo','function:current_user_can'];
    public const CART_COUPON_EMPTY_HOOKS=['pre_post_title','title_save_pre','pre_kses','wp_kses_allowed_html','pre_option_blog_charset','option_blog_charset','default_option_blog_charset'];
    /** Native normalizers require the existing externally admitted cohort; nested sanitizer branches stay closed. */
    public function qualify_cart_coupon_sources(): void {
        $this->cohort(false);foreach(self::CART_COUPON_SOURCES as $source){$this->qualified_source($source);}
        $registry=$GLOBALS['wp_filter']['woocommerce_coupon_code']??null;if(!$registry instanceof \WP_Hook||get_class($registry)!=='WP_Hook'){$this->reject();}$native=[];
        foreach($registry->callbacks as $priority=>$rows){foreach($rows as $row){if($this->owned_callback('woocommerce_coupon_code',$row['function'],$priority,$row['accepted_args'])){continue;}$native[]=[$priority,$row['function'],$row['accepted_args']];}}
        if($native!==[[10,'wc_sanitize_coupon_code',1],[10,'wc_strtolower',1]]){$this->reject();}foreach(self::CART_COUPON_EMPTY_HOOKS as $hook){$this->assert_packlink_empty($hook);}
    }
    public function qualify_cart_mutation_sources(): void {
        $this->qualify_cart_query_sources();foreach(self::CART_MUTATION_SOURCES as $source){$this->qualified_source($source);}foreach(self::CART_MUTATION_EMPTY_HOOKS as $hook){$this->assert_packlink_empty($hook);}
    }
    /** Address setters may persist only the captured customer's native session store. */
    public function cart_address_customer_binding(): array {
        $this->assert_objects();$this->qualify_cart_mutation_sources();$customer=$this->customer;
        if(!is_object($customer)||get_class($customer)!=='WC_Customer'){$this->reject();}
        $store=(new \ReflectionProperty('WC_Data','data_store'))->getValue($customer);
        if(!is_object($store)||get_class($store)!=='WC_Data_Store'){$this->reject();}
        $instance=(new \ReflectionProperty('WC_Data_Store','instance'))->getValue($store);
        if(!is_object($instance)||get_class($instance)!=='WC_Customer_Data_Store_Session'
            ||(new \ReflectionProperty('WC_Data_Store','object_type'))->getValue($store)!=='customer-session'
            ||(new \ReflectionProperty('WC_Data_Store','current_class_name'))->getValue($store)!=='WC_Customer_Data_Store_Session'){$this->reject();}
        return [$customer,$store,$instance];
    }
    /** Native Stripe is inert here only while subscriptions are unavailable. */
    private function assert_cart_shipping_address_dependency(): void {
        $hook='woocommerce_cart_needs_shipping_address';if(!array_key_exists($hook,$GLOBALS['wp_filter'])){return;}$registry=$GLOBALS['wp_filter'][$hook];
        if(!$registry instanceof \WP_Hook||get_class($registry)!=='WP_Hook'){$this->reject();}
        $rows=$registry->callbacks;
        foreach($rows as $priority=>$entries){foreach($entries as $entry){$callback=$entry['function']??null;
            if($priority!==11||($entry['accepted_args']??null)!==1||!is_array($callback)||count($callback)!==2||!is_object($callback[0])
                ||get_class($callback[0])!=='WC_Stripe_Express_Checkout_Element'||$callback[1]!=='filter_cart_needs_shipping_address'
                ||!$this->qualified_callback($hook,$callback,11,1)){$this->reject();}
            $helper=$callback[0]->express_checkout_helper??null;
            if(!is_object($helper)||get_class($helper)!=='WC_Stripe_Express_Checkout_Helper'){$this->reject();}
            $this->qualify_packlink_source('WC_Stripe_Express_Checkout_Helper');
            $autoload=!class_exists('WC_Subscriptions_Product',false);
            if($autoload){$this->source_digests=[];}
            try{if(class_exists('WC_Subscriptions_Product')){$this->reject();}}
            finally{if($autoload){$this->source_digests=[];}}
            // Autoload may mutate registries or source files; no approval crosses it.
            $this->cohort(false);$this->qualify_packlink_source('WC_Stripe_Express_Checkout_Helper');
            if(($GLOBALS['wp_filter'][$hook]??null)!==$registry||$registry->callbacks!==$rows||$callback[0]->express_checkout_helper!==$helper){$this->reject();}
        }}
    }
    private function assert_cart_query_empty_dependencies(): void {
        foreach(self::CART_QUERY_EMPTY_HOOKS as $hook){$registry=$GLOBALS['wp_filter'][$hook]??null;if(array_key_exists($hook,$GLOBALS['wp_filter'])&&(!$registry instanceof \WP_Hook||get_class($registry)!=='WP_Hook'||$registry->callbacks!==[])){$this->reject();}}
    }

	private function assert_objects(): void {
		$this->cohort( false );
		$this->handler->assert_session_ready(); $this->handler->assert_owned_scope();
		$wc = \WC();
		if ( null === $this->customer || null === $this->cart || null === $this->cart_session
			|| ( $wc->session ?? null ) !== $this->handler || ( $wc->customer ?? null ) !== $this->customer || ( $wc->cart ?? null ) !== $this->cart
			|| (int) $this->customer->get_id() !== (int) get_current_user_id() ) { $this->reject(); }
		foreach ( [ 'WC_Customer', 'WC_Cart', 'WC_Cart_Session' ] as $class ) { $this->qualified_source( $class ); }
		$property = new \ReflectionProperty( \WC_Cart_Session::class, 'cart' );
		if ( $property->getValue( $this->cart_session ) !== $this->cart ) { $this->reject(); }
	}

    /** Finite optional graph; a missing external pin is refused before autoload. */
    private function install_packlink_binding(): void {
        $this->qualify_packlink_source('Packlink\\WooCommerce\\Plugin');
        $this->qualify_packlink_source('Packlink\\WooCommerce\\Components\\Checkout\\Guarded_Checkout_Scope');
        foreach(['binding','producer','scope'] as $part){
            $class=__NAMESPACE__.'\\Cart_Session_Packlink_'.ucfirst($part);$file=__DIR__.'/class-cart-session-packlink-'.$part.'.php';$pin=$this->sources[$class]??null;
            if(!is_string($pin)||!preg_match('/\A[a-f0-9]{64}\z/D',$pin)||!is_file($file)||!hash_equals($pin,$this->source_digest($file))){$this->reject();}
            if(!class_exists($class,false)){$this->include_source($file);}$this->qualify_packlink_source($class);
        }
        $this->packlink_binding=new Cart_Session_Packlink_Binding($this,$this->handler);
        $this->packlink_binding->install(function(){
            if(!$this->packlink_binding||$this->packlink_failed){$this->reject();}
            $this->packlink_binding->assert();$this->packlink_binding->assert_resolver_frame();
            // This closure is installed only on the actual GraphQL lifecycle.
            // Missing operation authority cannot fall back to legacy callbacks.
            if(!$this->packlink_scope){$this->reject();}
            $this->packlink_scope->assert_resolver_use();return $this->packlink_scope;
        });
    }
    public function begin_packlink_scope(string $mode,?string $uuid,?array $input,bool $scratch=false): ?Cart_Session_Packlink_Scope {
        $this->assert_objects();if(!$this->packlink_binding_attempted){return null;}
        if(!$this->packlink_binding||$this->packlink_scope){$this->reject();}$this->packlink_binding->assert();
        $this->qualify_packlink_source(Cart_Session_Packlink_Scope::class);
        $scope=new Cart_Session_Packlink_Scope($this,$this->handler,$this->packlink_binding,$mode,$uuid,$input,$scratch);
        $this->packlink_scope=$scope;
        try{$scope->admit_tables();return $scope;}catch(\Throwable $error){if($mode==='cart_quote'){$scope->restore_quote_failure();}$scope->close();$this->packlink_scope=null;$this->packlink_failed=true;$this->handler->fail_checkout_order($error);}
    }
    public function packlink_scope(): ?Cart_Session_Packlink_Scope {return $this->packlink_scope;}
    private function required_packlink_scope(): Cart_Session_Packlink_Scope {
        $this->cohort(false);if(!$this->packlink_binding||!$this->packlink_scope){$this->reject();}return $this->packlink_scope;
    }
    /** Configuration is resolved once, before the MU driver acquires its transaction. */
    public function preflight_shipping_configuration(): void {
        $this->cohort(false);
        if(!$this->installed||$this->terminal||!$this->shipping_count||$this->handler->has_owned_scope()||\WC()->session!==$this->handler
            ||(\WC()->cart??null)!==null||(\WC()->customer??null)!==null||$this->packlink_scope!==null){$this->reject();}
        foreach(Cart_Session_Method_Count::SOURCES as $source){$this->qualify_packlink_source($source);}
        $temporary=!$this->packlink_binding_attempted;
        if($temporary){foreach(['woocommerce_shipping_methods'=>'packlink_shipping_classes','woocommerce_load_shipping_methods'=>'packlink_loaded_methods'] as $hook=>$method){add_filter($hook,[$this,$method],PHP_INT_MAX,1);}}
        try{$this->shipping_count->run();$this->cohort(false);}
        finally{
            if($this->packlink_scope?->mode()==='configuration'){$this->end_packlink_scope($this->packlink_scope);}
            if($temporary){foreach(['woocommerce_shipping_methods'=>'packlink_shipping_classes','woocommerce_load_shipping_methods'=>'packlink_loaded_methods'] as $hook=>$method){remove_filter($hook,[$this,$method],PHP_INT_MAX);}}
        }
    }
    public function assert_shipping_configuration(): void {
        $this->cohort(false);if(!$this->shipping_count){$this->reject();}$this->shipping_count->assert_configuration();
    }
    /** Reached empty configuration hooks cannot dispatch foreign code with owner-only all. */
    public function assert_shipping_configuration_empty_dependency(string $hook): void {
        if(!$this->shipping_count?->active()){$this->reject();}
        $all=$GLOBALS['wp_filter']['all']??null;$callback=[$this,'guard_sanitizer_dispatch'];$id=_wp_filter_build_unique_id('all',$callback,PHP_INT_MIN);
        if($all instanceof \WP_Hook&&get_class($all)==='WP_Hook'&&$all->callbacks===[PHP_INT_MIN=>[$id=>['function'=>$callback,'accepted_args'=>1]]]){
            if($this->frozen!==null&&$this->dispatch_baseline!==null){$this->assert_dispatch_structure($hook);}
            else{$this->empty_hook_state();}
        }else{$this->cohort(false);}
        $this->assert_packlink_empty($hook);
    }
    public function assert_shipping_count_dependencies(?array $hooks=null): void {
        $this->cohort(false);foreach($hooks??Cart_Session_Method_Count::HOOKS as $hook){
            if($this->shipping_count?->active()&&in_array($hook,Cart_Session_Method_Count::READ_CALLBACK_HOOKS,true)){$this->assert_shipping_configuration_callbacks([$hook]);}
            else{$this->assert_packlink_empty($hook);}
        }
    }
    /** Native option helpers use the existing explicit reviewed callback admission. */
    public function assert_shipping_count_write_dependencies(): void {
        $this->cohort(false);$this->assert_shipping_configuration_callbacks(Cart_Session_Method_Count::write_hooks());
    }
    private function assert_shipping_configuration_callbacks(array $hooks): void {
        foreach($hooks as $hook){
            $registry=$GLOBALS['wp_filter'][$hook]??null;if($registry===null){continue;}
            if(!$registry instanceof \WP_Hook||get_class($registry)!=='WP_Hook'){$this->reject();}
            foreach($registry->callbacks as $priority=>$rows){foreach($rows as $row){$callback=$row['function']??null;$arity=$row['accepted_args']??null;
                if(!is_int($priority)||!is_int($arity)||(!$this->owned_callback($hook,$callback,$priority,$arity)&&!$this->qualified_callback($hook,$callback,$priority,$arity))){$this->reject();}
            }}
        }
    }
    public function packlink_shipping_classes($classes){
        $this->require_tail('woocommerce_shipping_methods','packlink_shipping_classes');
        if($this->shipping_count?->active()){
            $classes=$this->shipping_count->shipping_classes($classes);
            if(!$this->packlink_binding_attempted){return $classes;}
            if($this->packlink_scope===null){
                $this->qualify_packlink_source(Cart_Session_Packlink_Scope::class);
                $this->packlink_scope=new Cart_Session_Packlink_Scope($this,$this->handler,$this->packlink_binding,'configuration',null,null);
            }
        }
        return $this->required_packlink_scope()->shipping_classes($classes);
    }
    public function packlink_loaded_methods($package): void {
        $this->require_tail('woocommerce_load_shipping_methods','packlink_loaded_methods');if(!is_array($package)){$this->reject();}
        if($this->shipping_count?->active()){$this->shipping_count->loaded_methods($package);if(!$this->packlink_binding_attempted){return;}}
        $this->required_packlink_scope()->loaded_methods($package);
    }
    public function packlink_after_rates($package,$method): void {$this->require_tail('woocommerce_after_get_rates_for_package','packlink_after_rates');if(!is_array($package)){$this->reject();}$this->required_packlink_scope()->after_rates($package,$method);}
    public function packlink_zone_store($store){$this->require_tail('woocommerce_shipping-zone_data_store','packlink_zone_store');$this->required_packlink_scope()->assert_native_loader();if($store!=='WC_Shipping_Zone_Data_Store'){$this->reject();}$this->qualify_packlink_source($store);return $store;}
    public function packlink_rates_enter($rates,$package){try{$this->cohort(false);if(!is_array($rates)||!is_array($package)){$this->reject();}$this->required_packlink_scope()->rates_noop_enter($rates,$package);return $rates;}catch(\Throwable $error){$this->packlink_failed=true;$this->handler->fail_checkout_order($error);}}
    /** Exact admitted registration enables the finite subset policy; presence of a function does not. */
    public function qualify_packlink_island_rate_policy(): bool {
        $this->cohort(false);$registry=$GLOBALS['wp_filter']['woocommerce_package_rates']??null;$found=false;
        if($registry!==null){foreach($registry->callbacks as $priority=>$rows){foreach($rows as $row){
            if(($row['function']??null)!=='wl_island_pickup_only_rates'){continue;}
            if($found||$priority!==9999||($row['accepted_args']??null)!==2){$this->reject();}$found=true;
        }}}
        if(!$found){return false;}
        foreach(Cart_Session_Packlink_Scope::ISLAND_RATE_SOURCES as $source){$this->qualified_source($source);}
        $this->qualify_packlink_empty_dependencies(self::ISLAND_RATE_EMPTY_HOOKS);return true;
    }
    public function packlink_rates_leave($rates,$package){try{$this->require_tail('woocommerce_package_rates','packlink_rates_leave');if(!is_array($rates)||!is_array($package)){$this->reject();}$this->required_packlink_scope()->rates_noop_leave($rates,$package);return $rates;}catch(\Throwable $error){$this->packlink_failed=true;$this->handler->fail_checkout_order($error);}}
    public function packlink_fees_enter($cart): void {try{$this->cohort(false);$this->required_packlink_scope()->fees_noop_enter($cart);}catch(\Throwable $error){$this->packlink_failed=true;$this->handler->fail_checkout_order($error);}}
    public function packlink_fees_leave($cart): void {try{$this->require_tail('woocommerce_cart_calculate_fees','packlink_fees_leave');$this->required_packlink_scope()->fees_noop_leave($cart);}catch(\Throwable $error){$this->packlink_failed=true;$this->handler->fail_checkout_order($error);}}
    public function packlink_enter_create($order,$input): void {$this->cohort(false);$this->required_packlink_scope()->enter_create($order,$input);}
    public function packlink_enter_persisted($id,$input): void {$this->cohort(false);$this->required_packlink_scope()->enter_persisted($id,$input);}
    public function packlink_finish_persisted($id,$input): void {$this->require_tail('woocommerce_checkout_update_order_meta','packlink_finish_persisted');$this->required_packlink_scope()->finish_persisted();}
    public function assert_packlink_bound_order(int $id,\WC_Order $order): void {
        $this->assert_objects();$this->qualify_buy_now_item_sources();
        foreach(['WC_Order_Factory','Automattic\\WooCommerce\\Admin\\Overrides\\Order','WC_Order','WC_Abstract_Order','WC_Data','WC_Meta_Data','WC_Data_Store','WC_Order_Data_Store_CPT','Abstract_WC_Order_Data_Store_CPT','WC_Data_Store_WP'] as $source){$this->qualify_packlink_source($source);}
        if($buy=$this->handler->get_buy_now()){$buy->assert_bound_order($id,$order);}
        elseif($ordinary=$this->handler->get_ordinary_checkout()){$ordinary->assert_bound_order($id,$order);}
        elseif($this->handler->protects_checkout_order()){$this->handler->verify_checkout_order_return($id,$order);}
        else{$this->reject();}
    }
    public function qualify_packlink_source(string $source): void {
        $expected=$this->sources[$source]??null;
        if(!is_string($expected)||!preg_match('/\\A[a-f0-9]{64}\\z/D',$expected)){$this->reject();}
        if(str_starts_with($source,'file:')){
            [$owner,$relative,$depth]=match($source){
                'file:wc-flat-rate-settings'=>['WC_Shipping_Flat_Rate','/includes/settings-flat-rate.php',1],
                'file:packlink-shipping-settings'=>['Packlink\\WooCommerce\\Components\\ShippingMethod\\Packlink_Shipping_Method','/includes/settings-packlink-shipping.php',1],
                'file:wc-countries'=>['WC_Countries','/i18n/countries.php',2],
                'file:wc-continents'=>['WC_Countries','/i18n/continents.php',2],
                'file:wc-states'=>['WC_Countries','/i18n/states.php',2],
                default=>$this->reject(),
            };
            $this->qualified_source($owner);$ownerFile=(new \ReflectionClass($owner))->getFileName();$file=dirname($ownerFile,$depth).$relative;
            if(!$ownerFile||!is_file($file)||!hash_equals($expected,$this->source_digest($file))){$this->reject();}return;
        }
        if($source==='WC_Legacy_Shipping_Zone'&&!class_exists($source,false)){
            $this->qualified_source('WC_Shipping');$file=dirname((new \ReflectionClass('WC_Shipping'))->getFileName()).'/legacy/class-wc-legacy-shipping-zone.php';
            if(!is_file($file)||!hash_equals($expected,$this->source_digest($file))){$this->reject();}$this->include_source($file);
        }
        if($source==='WC_Eval_Math'&&!class_exists($source,false)){
            $this->qualified_source('WC_Shipping');$file=dirname((new \ReflectionClass('WC_Shipping'))->getFileName()).'/libraries/class-wc-eval-math.php';
            if(!is_file($file)||!hash_equals($expected,$this->source_digest($file))){$this->reject();}$this->include_source($file);
        }
        if($source==='function:get_plugin_data'&&!function_exists('get_plugin_data')){
            $this->qualified_source('WP_Hook');$file=dirname((new \ReflectionClass('WP_Hook'))->getFileName()).'/../wp-admin/includes/plugin.php';
            if(!is_file($file)||!hash_equals($expected,$this->source_digest($file))){$this->reject();}$this->include_source($file);
        }
        $this->qualified_source($source);
    }
    public function assert_packlink_binding_owner(Cart_Session_Packlink_Binding $binding): void {
        $this->cohort(false);
        if(!$this->installed||$this->terminal||$binding!==$this->packlink_binding||($this->handler->get_owned_lifecycle()!==$this)||\WC()->session!==$this->handler){$this->reject();}
    }
    public function assert_packlink_scope_owner(Cart_Session_Packlink_Scope $scope): void {
        $this->cohort(false);
        if(!$this->packlink_binding||$this->terminal||$scope!==$this->packlink_scope||\WC()->session!==$this->handler){$this->reject();}
    }
    public function end_packlink_scope(Cart_Session_Packlink_Scope $scope): void {
        if($this->packlink_scope!==$scope){$this->packlink_failed=true;return;}
        if(!$scope->close()){$this->packlink_failed=true;}$this->packlink_scope=null;
    }
    public function qualify_packlink_shortcode_dependencies(): void {
        $this->cohort(false);foreach(['pre_do_shortcode_tag','do_shortcode_tag','shortcode_atts_fee'] as $hook){$this->assert_packlink_empty($hook);}
    }
    /** The two unchanged WP helper callbacks are admitted only by the external cohort. */
    public function qualify_packlink_native_helpers(): void {
        $this->cohort(false);
        foreach(['option_siteurl'=>'_config_wp_siteurl','pre_option_gmt_offset'=>'wp_timezone_override_offset'] as $hook=>$function){
            $this->qualify_packlink_source('function:'.$function);
            $registry=$GLOBALS['wp_filter'][$hook]??null;
            if(!$registry instanceof \WP_Hook||get_class($registry)!=='WP_Hook'){$this->reject();}
            $seen=0;
            foreach($registry->callbacks as $priority=>$entries){foreach($entries as $entry){
                if(($entry['function']??null)===$function&&$priority===10&&($entry['accepted_args']??null)===1){++$seen;continue;}
                if(!$this->owned_callback($hook,$entry['function']??null,$priority,$entry['accepted_args']??null)){$this->reject();}
            }}
            if($seen!==1){$this->reject();}
        }
    }
    public function qualify_packlink_empty_dependencies(array $hooks): void {
        $this->cohort(false);foreach($hooks as $hook){if(!is_string($hook)||$hook==='all'){$this->reject();}$this->assert_packlink_empty($hook);}
    }
    /** Only known empty dependencies plus this lifecycle's exact guards are allowed. */
    private function assert_packlink_empty(string $hook): void {
        $registry=$GLOBALS['wp_filter'][$hook]??null;if($registry===null){return;}
        if(!$registry instanceof \WP_Hook||get_class($registry)!=='WP_Hook'){$this->reject();}
        foreach($registry->callbacks as $priority=>$rows){foreach($rows as $row){if(!$this->owned_callback($hook,$row['function']??null,$priority,$row['accepted_args']??null)){$this->reject();}}}
    }
    /** Same native calculation encoder used by the ordinary first-save proof. */
    public function packlink_cart_proof(array $data): string {
        $this->assert_objects();$data=Cart_Session_Checkout_Input::copy($data);$keys=['first_name','last_name','company','address_1','address_2','city','state','postcode','country','email','phone'];$addresses=[];
        foreach(['billing','shipping'] as $type){foreach($keys as $field){$addresses[$type][$field]=(string)($data[$type.'_'.$field]??'');}}
        $shape=Cart_Session_Buy_Now::cart_shape($this->cart,$addresses['billing'],$addresses['shipping'],'');$shape['rates']=[];$chosen=$this->handler->get('chosen_shipping_methods',[]);
        foreach(\WC()->shipping()->get_packages() as $key=>$package){$rate=$package['rates'][$chosen[$key]??'']??null;
            if(!is_object($rate)||get_class($rate)!=='WC_Shipping_Rate'){$this->reject();}$tax=[];foreach($rate->get_taxes() as $id=>$value){$tax[(string)$id]=(string)\wc_format_decimal($value,\wc_get_price_decimals());}ksort($tax);
            $shape['rates'][]=[$rate->get_label(),$rate->get_method_id(),(int)$rate->get_instance_id(),(string)\wc_format_decimal($rate->get_cost(),\wc_get_price_decimals()),$tax];
        }
        return hash('sha256',json_encode($shape,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES));
    }

	public function qualify_login_claim_boundary(): void {
		if ($this->terminal || $this->frozen === null) { $this->reject(); }
		$this->cohort(false);
		if ($this->handler->is_auth_detached() && ((\WC()->session ?? null)!==$this->handler || (\WC()->cart ?? null)!==$this->cart || (\WC()->customer ?? null)!==$this->customer)) { $this->reject(); }
		foreach ([Cart_Session_Checkout_Input::class, Cart_Session_Checkout_Identity::class, Cart_Session_Login_Claim::class, Cart_Session_Buy_Now::class, Cart_Session_Ordinary_Checkout_Receipt::class, Cart_Session_Storage::class, Cart_Session_Operation::class,
			\WPGraphQL\WooCommerce\Mutation\Prepare_Guest_Cart_Claim::class, \WPGraphQL\Type\WPMutationType::class,
			\WPGraphQL\Utils\InstrumentSchema::class, \WPGraphQL\Login\Mutation\Login::class, \WPGraphQL\Login\Auth\Auth::class,
			\WPGraphQL\Login\Auth\OAuthFlow::class, 'WP_User', 'WC_Cart', 'WC_Cart_Session', 'WC_Product_Factory', 'WC_Product', 'WC_Product_Simple', 'WC_Product_Variation', 'WC_Product_Variable', 'WC_Product_Grouped', 'WC_Product_External', 'WC_Data_Store_WP', 'WC_Object_Data_Store_Interface', 'WC_Product_Data_Store_Interface', 'Automattic\\WooCommerce\\Internal\\CostOfGoodsSold\\CogsAwareTrait',
			'WC_Data', 'WC_Meta_Data', 'WC_Abstract_Legacy_Product', 'WC_Coupon', 'WC_Legacy_Coupon', 'Abstract_WC_Order_Data_Store_CPT', 'WC_Order_Data_Store_Interface', 'WC_Coupon_Data_Store_Interface',
			'WC_Data_Store', 'WC_Product_Data_Store_CPT', 'WC_Product_Variation_Data_Store_CPT', 'WC_Product_Variable_Data_Store_CPT', 'WC_Product_Variable_Data_Store_Interface', 'WC_Order', 'Automattic\\WooCommerce\\Admin\\Overrides\\Order', 'Automattic\\WooCommerce\\Admin\\Overrides\\OrderTraits', 'WC_Abstract_Order', 'WC_Order_Factory', 'WC_Order_Data_Store_CPT',
			'WC_Coupon_Data_Store_CPT', 'WC_DateTime', 'function:wc_get_order', 'function:wc_get_product', 'function:wc_get_cart_item_data_hash', 'function:wc_format_coupon_code'] as $source) { $this->qualified_source($source); }
		// Optional finite Packlink reader graph, never callback admission. A present
		// guarded record fails if this complete source graph was not qualified.
		$packlink=Cart_Session_Ordinary_Checkout_Receipt::PACKLINK_RECEIPT_SOURCES;
		if (array_intersect($packlink,array_keys($this->sources))) { foreach($packlink as $source) { $this->qualified_source($source); } }
	}
	public function begin_login_claim_reads(): void { $this->qualify_login_claim_boundary(); if ($this->login_claim_reads || !$this->handler->is_auth_detached()) { $this->reject(); } $this->login_claim_reads=true; try { $this->qualify_buy_now_item_sources(); } catch(\Throwable $error) { $this->login_claim_reads=false; throw $error; } }
	public function end_login_claim_reads(): void { $this->login_claim_reads=false; }
	public function flush_login_claim_cart(): void {
		$this->assert_objects(); $this->qualify_login_claim_boundary(); if($this->skip_unhydrated_cart_writers()){return;} $this->cart_session->set_session();
		$this->assert_objects();
	}
	public function assert_buy_now_objects(): void { $this->assert_objects(); }
	public function qualify_ordinary_checkout(): void {
		$this->assert_objects(); $this->assert_checkout_origin_boundary(); $this->qualify_buy_now_item_sources();
		foreach ([Cart_Session_Checkout_Identity::class,Cart_Session_Checkout_Input::class,Cart_Session_Ordinary_Checkout::class,Cart_Session_Ordinary_Checkout_Receipt::class,Cart_Session_Login_Claim::class,Cart_Session_Buy_Now::class,Cart_Session_Storage::class,
			'WC_Coupon','WC_Legacy_Coupon','WC_Coupon_Data_Store_CPT','WC_Order_Item_Coupon','WC_Order_Item_Coupon_Data_Store','WC_Checkout','WC_Order','Automattic\\WooCommerce\\Admin\\Overrides\\Order','Automattic\\WooCommerce\\Admin\\Overrides\\OrderTraits','WC_Abstract_Order','WC_Data','WC_Meta_Data','WC_Shipping_Rate','WC_Shipping','WC_Data_Store','WC_Order_Data_Store_CPT','Abstract_WC_Order_Data_Store_CPT','WC_Order_Data_Store_Interface','function:wc_get_order','function:get_woocommerce_currency','function:wc_format_decimal','function:wc_get_price_decimals'] as $source) { $this->qualified_source($source); }
	}
	public function flush_ordinary_checkout_cart(): void {
		$this->qualify_ordinary_checkout(); $this->cart_session->set_session(); $this->assert_objects();
	}

	public function qualify_buy_now( string $entry ): void {
		if ( ! in_array( $entry, [ 'woonuxt_quote_buy_now', 'woonuxt_create_buy_now_order', 'woonuxt_resume_buy_now_order' ], true ) ) { $this->reject(); }
		$this->assert_objects(); $this->assert_checkout_origin_boundary();
		$this->qualify_buy_now_item_sources();
		foreach ( [ Cart_Session_Checkout_Input::class, Cart_Session_Buy_Now::class, Cart_Session_Storage::class, 'WC_Data', 'WC_Cart_Fees', 'WC_Shipping', 'WC_Checkout', 'WC_Order', 'WC_Abstract_Order', 'WC_Data_Store', 'WC_Order_Data_Store_CPT', 'Abstract_WC_Order_Data_Store_CPT', 'WC_Meta_Data', 'function:' . $entry ] as $class ) { $this->qualified_source( $class ); }
	}
	/** Exact Woo11.2 projection receivers and factories, including native metadata readers. */
	public function qualify_buy_now_item_sources(): void {
		if (!$this->login_claim_reads) { $this->assert_objects(); } $this->cohort( false );
		foreach ( [ 'WC_Order_Factory', 'WC_Order_Item', 'WC_Order_Item_Product', 'WC_Order_Item_Fee', 'WC_Order_Item_Shipping', 'WC_Order_Item_Tax',
			'WC_Data_Store', 'WC_Data_Store_WP', 'Abstract_WC_Order_Item_Type_Data_Store', 'WC_Order_Item_Data_Store',
			'WC_Order_Item_Product_Data_Store', 'WC_Order_Item_Fee_Data_Store', 'WC_Order_Item_Shipping_Data_Store', 'WC_Order_Item_Tax_Data_Store',
			'WC_Object_Data_Store_Interface', 'WC_Order_Item_Data_Store_Interface', 'WC_Order_Item_Type_Data_Store_Interface', 'WC_Order_Item_Product_Data_Store_Interface',
			'Automattic\\WooCommerce\\Internal\\CostOfGoodsSold\\CogsAwareTrait', 'function:get_metadata', 'function:get_metadata_raw' ] as $source ) { $this->qualified_source( $source ); }
		$this->cohort( false );
	}

	private const BUY_NOW_ITEM_STORES = [ 'order-item'=>'WC_Order_Item_Data_Store', 'order-item-product'=>'WC_Order_Item_Product_Data_Store',
		'order-item-fee'=>'WC_Order_Item_Fee_Data_Store', 'order-item-shipping'=>'WC_Order_Item_Shipping_Data_Store', 'order-item-tax'=>'WC_Order_Item_Tax_Data_Store' ];
	/** Refuse a foreign constructor at the last native selector, before it executes. */
	public function guard_buy_now_data_stores( $stores ) {
		$this->require_tail( 'woocommerce_data_stores', 'guard_buy_now_data_stores',$stores );
		if ($this->dormant_protected_data_store_selector()) { return $stores; }
		if ( $this->packlink_scope || $this->handler->get_buy_now() || $this->handler->get_ordinary_checkout() || $this->login_claim_reads ) {
			if ( ! is_array( $stores ) ) { $this->handler->fail_buy_now(); }
			foreach ( self::BUY_NOW_ITEM_STORES as $type=>$class ) { if ( ( $stores[$type] ?? null ) !== $class ) { $this->handler->fail_buy_now(); } }
		}
		if ($this->handler->get_ordinary_checkout() && (($stores['order'] ?? null)!=='WC_Order_Data_Store_CPT' || ($stores['order-item-coupon'] ?? null)!=='WC_Order_Item_Coupon_Data_Store' || ($stores['coupon'] ?? null)!=='WC_Coupon_Data_Store_CPT')) { $this->reject(); }
		if ($this->login_claim_reads) { foreach (['product'=>'WC_Product_Data_Store_CPT','product-variation'=>'WC_Product_Variation_Data_Store_CPT','product-variable'=>'WC_Product_Variable_Data_Store_CPT','coupon'=>'WC_Coupon_Data_Store_CPT','order'=>'WC_Order_Data_Store_CPT'] as $type=>$class) { if (($stores[$type] ?? null)!==$class) { $this->reject(); } } }
        if($this->packlink_scope){foreach(['order-item-coupon'=>'WC_Order_Item_Coupon_Data_Store','coupon'=>'WC_Coupon_Data_Store_CPT','shipping-zone'=>'WC_Shipping_Zone_Data_Store','product'=>'WC_Product_Data_Store_CPT','product-variation'=>'WC_Product_Variation_Data_Store_CPT','product-variable'=>'WC_Product_Variable_Data_Store_CPT','order'=>'WC_Order_Data_Store_CPT'] as $type=>$class){if(($stores[$type]??null)!==$class){$this->reject();}$this->qualify_packlink_source($class);}}
		return $stores;
	}
	public function guard_buy_now_item_store( $store ) {
		$hook = \current_filter(); $this->require_tail( $hook, 'guard_buy_now_item_store',$store );
		if ( ($this->packlink_scope || $this->handler->get_buy_now() || $this->handler->get_ordinary_checkout() || $this->login_claim_reads) ) {
			$expected = self::BUY_NOW_ITEM_STORES[ substr( $hook, 12, -11 ) ] ?? null;
			if (($this->packlink_scope||$this->handler->get_ordinary_checkout()) && $hook==='woocommerce_order-item-coupon_data_store') { $expected='WC_Order_Item_Coupon_Data_Store'; }
			if ( null === $expected || $expected !== $store ) { $this->handler->fail_buy_now(); } if($this->packlink_scope){$this->qualify_packlink_source($store);}
		}
		return $store;
	}
	public function guard_buy_now_item_metadata( $check ) {
		$this->require_tail( 'get_order_item_metadata', 'guard_buy_now_item_metadata' );
		if ( ($this->packlink_scope || $this->handler->get_buy_now() || $this->handler->get_ordinary_checkout() || $this->login_claim_reads) && null !== $check ) { $this->handler->fail_buy_now(); }
		return $check;
	}
	public function guard_buy_now_item_classname( $class, $type, $id ) {
		$this->require_tail( 'woocommerce_get_order_item_classname', 'guard_buy_now_item_classname',$class );
		if ( ($this->packlink_scope || $this->handler->get_buy_now() || $this->handler->get_ordinary_checkout() || $this->login_claim_reads) ) {
			$expected = [ 'line_item'=>'WC_Order_Item_Product', 'product'=>'WC_Order_Item_Product', 'fee'=>'WC_Order_Item_Fee', 'shipping'=>'WC_Order_Item_Shipping', 'tax'=>'WC_Order_Item_Tax' ][$type] ?? null;
			if (($this->packlink_scope||$this->handler->get_ordinary_checkout()) && $type==='coupon') { $expected='WC_Order_Item_Coupon'; }
			if ( null === $expected || $expected !== $class ) { $this->handler->fail_buy_now(); } if($this->packlink_scope){$this->qualify_packlink_source($class);}
		}
		return $class;
	}

	public function guard_login_claim_store($store) {
		$hook=current_filter();$this->require_tail($hook,'guard_login_claim_store',$store);if ($this->dormant_login_claim_selector($hook)) { return $store; }
		$expected=['woocommerce_product_data_store'=>'WC_Product_Data_Store_CPT','woocommerce_product-variation_data_store'=>'WC_Product_Variation_Data_Store_CPT','woocommerce_product-variable_data_store'=>'WC_Product_Variable_Data_Store_CPT','woocommerce_coupon_data_store'=>'WC_Coupon_Data_Store_CPT','woocommerce_order_data_store'=>'WC_Order_Data_Store_CPT'][$hook] ?? null;
		if (($this->packlink_scope || $this->login_claim_reads || ($this->handler->get_ordinary_checkout() && in_array($hook,['woocommerce_order_data_store','woocommerce_coupon_data_store'],true))) && $store!==$expected) { $this->reject(); } return $store;
	}
	public function guard_login_claim_product_class($class,$type,$post_type,$id) {
		$this->require_tail('woocommerce_product_class','guard_login_claim_product_class',$class);
		if ($this->dormant_login_claim_selector('woocommerce_product_class')) { return $class; }
		$expected=['simple'=>'WC_Product_Simple','variation'=>'WC_Product_Variation','variable'=>'WC_Product_Variable','grouped'=>'WC_Product_Grouped','external'=>'WC_Product_External'][$type] ?? null;
		if (($this->packlink_scope || $this->login_claim_reads) && ($expected===null || $class!==$expected)) { $this->reject(); }
        if($this->packlink_scope){$this->qualify_packlink_source($class);}return $class;
	}
	public function guard_login_claim_order_class($class,$type,$id) {
		$this->require_tail('woocommerce_order_class','guard_login_claim_order_class',$class);
		if ($this->dormant_login_claim_selector('woocommerce_order_class')) { return $class; }
		if (($this->packlink_scope || $this->login_claim_reads || $this->handler->get_ordinary_checkout()) && (!is_string($class) || !in_array(ltrim($class,'\\'),['WC_Order',\Automattic\WooCommerce\Admin\Overrides\Order::class],true))) { $this->reject(); } if($this->packlink_scope){$this->qualify_packlink_source($class);}return $class;
	}
	public function guard_login_claim_post_metadata($check) {
		$this->require_tail('get_post_metadata','guard_login_claim_post_metadata',$check);
		if ($this->dormant_login_claim_selector('get_post_metadata')) { return $check; }
		if (($this->packlink_scope || $this->login_claim_reads || $this->handler->get_ordinary_checkout()) && $check!==null) { $this->reject(); } return $check;
	}

    public function guard_pending_totals($cart): void {
        $this->cohort(false);
        if($this->cart_hydration!==null){$this->handler->assert_cart_calculation_invocation();}
        if($this->cart_hydration!==null){$this->cart_hydration->assert_calculation_ready();}
        if($this->handler->blocks_ordinary_calculation()) {$this->handler->fail_checkout_order();}
    }
    public function guard_pending_rates($package,$method): void {
        $this->cohort(false);if($this->cart_hydration!==null){$this->handler->assert_cart_calculation_invocation();}
        if($this->handler->blocks_ordinary_calculation()) {$this->handler->fail_checkout_order();}
        if($this->packlink_binding_attempted){if(!is_array($package)){$this->reject();}$this->required_packlink_scope()->before_rates($package,$method);}
    }
    public function guard_pending_shipping_packages_entry($packages) {
        $this->cohort(false);
        if($this->handler->blocks_ordinary_calculation()) {$this->handler->fail_checkout_order();}return $packages;
    }
    public function guard_pending_shipping_packages($packages) {
        $this->require_tail('woocommerce_cart_shipping_packages','guard_pending_shipping_packages');
        if($this->handler->blocks_ordinary_calculation()) {$this->handler->fail_checkout_order();}return $packages;
    }
	public function buy_now_customer_saving( $customer ): void {
		$this->require_tail( 'woocommerce_before_customer_object_save', 'buy_now_customer_saving' );
		if ( ($this->cart_hydration!==null&&$this->cart_hydration->neutral_loading()) || $this->handler->get_buy_now()?->active() ) { $this->handler->fail_buy_now(); }
        $this->handler->assert_cart_address_customer_save($customer);
	}
	public function buy_now_shipping_ready( $ready ) {
		$this->require_tail( 'woocommerce_cart_ready_to_calc_shipping', 'buy_now_shipping_ready' );
		$scope = $this->handler->get_buy_now(); return $scope ? $scope->shipping_ready( $ready ) : $ready;
	}

	/** No pending loader work may retain the guest across the identity replacement. */
	private function checked_checkout_loaders( $context ): array {
		if ( ! $context instanceof \WPGraphQL\AppContext || get_class( $context ) !== \WPGraphQL\AppContext::class ) { $this->reject(); }
		$this->qualified_source( \WPGraphQL\AppContext::class );
		$this->qualified_source( \WPGraphQL\Data\Loader\AbstractDataLoader::class );
		$loaders = $context->loaders;
		if ( ! is_array( $loaders ) ) { $this->reject(); }
		$buffer = new \ReflectionProperty( \WPGraphQL\Data\Loader\AbstractDataLoader::class, 'buffer' );
		foreach ( $loaders as $loader ) {
			if ( ! $loader instanceof \WPGraphQL\Data\Loader\AbstractDataLoader || [] !== $buffer->getValue( $loader ) ) { $this->reject(); }
			$this->qualified_source( get_class( $loader ) );
		}
		return $loaders;
	}

	public function qualify_checkout_creation( $context ): void {
		$this->assert_objects(); $this->assert_checkout_origin_boundary();
		if ( null !== $this->creation_context || ! function_exists( 'is_multisite' ) || is_multisite() ) { $this->reject(); }
		foreach ( [ 'wc_create_new_customer', 'wp_insert_user', 'wc_set_customer_auth_cookie', 'wp_set_current_user',
			'wp_set_auth_cookie', 'wp_generate_auth_cookie', 'wp_validate_auth_cookie' ] as $function ) { $this->qualified_source( 'function:' . $function ); }
		foreach ( [ 'WP_User', 'WP_Session_Tokens', 'WP_User_Meta_Session_Tokens', 'WC_Checkout', 'WC_Order', 'WC_Abstract_Order', 'WC_Data_Store', 'WC_Order_Data_Store_CPT', 'Abstract_WC_Order_Data_Store_CPT', 'function:wc_get_order_statuses', 'WC_Data', 'WC_Meta_Data', 'WC_Data_Store_WP', 'function:add_metadata', 'function:update_metadata_by_mid', 'function:delete_metadata_by_mid' ] as $class ) { $this->qualified_source( $class ); }
		$this->creation_loaders = $this->checked_checkout_loaders( $context ); $this->creation_context = $context;
	}

	public function guard_checkout_customer_data( $data ) {
		$this->require_tail( 'woocommerce_new_customer_data', 'guard_checkout_customer_data' );
		if ( ! $this->handler->has_checkout_creation() ) { return $data; }
		if ( ! is_array( $data ) || 'customer' !== ( $data['role'] ?? null )
			|| array_diff( array_keys( $data ), [ 'first_name', 'last_name', 'source', 'user_login', 'user_pass', 'user_email', 'role' ] ) ) { $this->reject(); }
		foreach ( $data as $value ) { if ( ! is_string( $value ) ) { $this->reject(); } }
		return $data;
	}

	public function arm_checkout_cookie_capsule( int $user_id ): void {
		$this->cohort( false );
		if ( null !== $this->cookie_capsule || null === $this->creation_context || $user_id <= 0 ) { $this->reject(); }
		$user = get_userdata( $user_id );
		if ( ! $user instanceof \WP_User || [ 'customer' ] !== array_values( $user->roles ) || [ 'customer' => true ] !== $user->caps ) { $this->reject(); }
		$this->cookie_capsule = (object) [ 'user_id' => $user_id, 'secure_auth' => null, 'secure_logged_in' => null,
			'auth' => null, 'logged_in' => null, 'send' => null, 'consumed' => false ];
	}

	public function guard_session_token_manager( $class ) {
		$this->require_tail( 'session_token_manager', 'guard_session_token_manager' );
		if ( $this->handler->has_checkout_creation() && 'WP_User_Meta_Session_Tokens' !== $class ) { $this->reject(); }
		return $class;
	}

	public function capture_secure_auth( $secure, $id ) {
		$this->require_tail( 'secure_auth_cookie', 'capture_secure_auth' );
		if ( ! $this->cookie_capsule ) { return $secure; }
		if ( $id !== $this->cookie_capsule->user_id || ! is_bool( $secure ) || null !== $this->cookie_capsule->secure_auth ) { $this->reject(); }
		$this->cookie_capsule->secure_auth = $secure; return $secure;
	}
	public function capture_secure_logged_in( $secure, $id, $auth_secure ) {
		$this->require_tail( 'secure_logged_in_cookie', 'capture_secure_logged_in' );
		if ( ! $this->cookie_capsule ) { return $secure; }
		if ( $id !== $this->cookie_capsule->user_id || ! is_bool( $secure ) || null !== $this->cookie_capsule->secure_logged_in
			|| $auth_secure !== $this->cookie_capsule->secure_auth ) { $this->reject(); }
		$this->cookie_capsule->secure_logged_in = $secure; return $secure;
	}
	private function capture_cookie( string $slot, $cookie, $expire, $expiration, $id, $scheme, $token ): void {
		$c = $this->cookie_capsule;
		if ( ! $c ) { return; }
		if ( $c->consumed || null !== $c->$slot || $id !== $c->user_id || ! is_string( $cookie ) || '' === $cookie
			|| preg_match( '/[\r\n\x00]/', $cookie ) || ! is_int( $expire ) || ! is_int( $expiration )
			|| $expiration <= time() || $expire <= $expiration || ! is_string( $token ) || '' === $token
			|| ( 'auth' === $slot ? ( $c->secure_auth ? 'secure_auth' : 'auth' ) : 'logged_in' ) !== $scheme ) { $this->reject(); }
		$c->$slot = [ $cookie, $expire, $expiration, $id, $scheme, $token ];
		if ( 'logged_in' === $slot && ( ! $c->auth || array_slice( $c->auth, 1, 3 ) !== [ $expire, $expiration, $id ] || $c->auth[5] !== $token ) ) { $this->reject(); }
	}
	public function capture_auth_cookie( $cookie, $expire, $expiration, $id, $scheme, $token ): void {
		$this->require_tail( 'set_auth_cookie', 'capture_auth_cookie' ); $this->capture_cookie( 'auth', $cookie, $expire, $expiration, $id, $scheme, $token );
	}
	public function capture_logged_in_cookie( $cookie, $expire, $expiration, $id, $scheme, $token ): void {
		$this->require_tail( 'set_logged_in_cookie', 'capture_logged_in_cookie' ); $this->capture_cookie( 'logged_in', $cookie, $expire, $expiration, $id, $scheme, $token );
	}
	public function capture_send_auth_cookies( $send, $expire = null, $expiration = null, $id = null, $scheme = null, $token = null ) {
		$this->require_tail( 'send_auth_cookies', 'capture_send_auth_cookies' );
		$c = $this->cookie_capsule; if ( ! $c ) { return $send; }
		if ( 6 !== func_num_args() || null !== $c->send || ! is_bool( $send ) || ! $c->auth || ! $c->logged_in
			|| array_slice( $c->auth, 1 ) !== [ $expire, $expiration, $id, $scheme, $token ] ) { $this->reject(); }
		$c->send = $send; return false;
	}
	public function consume_checkout_cookie_capsule(): bool {
		$this->cohort( false ); $c = $this->cookie_capsule;
		if ( ! $c || $c->consumed || true !== $c->send || ! is_bool( $c->secure_auth ) || ! is_bool( $c->secure_logged_in ) ) { $this->reject(); }
		if ( $c->user_id !== wp_validate_auth_cookie( $c->auth[0], $c->auth[4] )
			|| $c->user_id !== wp_validate_auth_cookie( $c->logged_in[0], 'logged_in' ) ) { $this->reject(); }
		$this->cohort( false );
		$c->consumed = true; return true;
	}
	public function adopt_checkout_customer( $context ): void {
		if ( $context !== $this->creation_context || $this->checked_checkout_loaders( $context ) !== $this->creation_loaders
			|| ! $this->cookie_capsule || ! $this->cookie_capsule->consumed ) { $this->reject(); }
		$this->cohort( false );
		$guest=$this->customer;
		$customer = new \WC_Customer( $this->cookie_capsule->user_id, true );
		$this->copy_checkout_customer_addresses( $this->customer, $customer );
		if ( $customer->get_id() !== $this->cookie_capsule->user_id ) { $this->reject(); }
		\WC()->customer = $customer; $this->customer = $customer;
        if($this->cart_hydration){$this->cart_hydration->adopt_account_customer($guest,$customer,$context);}
        if($this->packlink_scope&&$this->packlink_scope->mode()==='account'){$this->packlink_scope->adopt_account_customer($customer);}
		$context->viewer = wp_get_current_user();
		foreach ( $this->creation_loaders as $loader ) { $loader->clear_all(); }
		$this->assert_objects();
	}
	/** Only checkout addresses survive the guest/account session identity boundary. */
	private function copy_checkout_customer_addresses( \WC_Customer $guest, \WC_Customer $customer ): void {
		// Native session read intentionally rejects the old guest ID. Carry only the
		// validated address values on the captured guest customer, never its identity.
		$addresses = [ 'billing' => $guest->get_billing( 'edit' ), 'shipping' => $guest->get_shipping( 'edit' ) ];
		foreach ( $addresses as $type => $address ) {
			foreach ( [ 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country', 'email', 'phone' ] as $field ) {
				$setter = "set_{$type}_{$field}";
				if ( array_key_exists( $field, $address ) && is_callable( [ $customer, $setter ] ) ) { $customer->$setter( $address[ $field ] ); }
			}
		}
	}

	public function guard_checkout_create_order( $id, $checkout ) {
		$this->require_tail( 'woocommerce_create_order', 'guard_checkout_create_order' );
		$scope = $this->handler->get_buy_now();
		if ($ordinary=$this->handler->get_ordinary_checkout()) { $ordinary->assert_creating_checkout($checkout); }
		if ( $scope && ( ! $scope->active() || ! $scope->protects_order() ) ) { $this->reject(); }
		if ( ( $this->handler->protects_checkout_order() || $this->handler->get_buy_now() || $this->handler->get_ordinary_checkout() ) && ( null !== $id || $checkout !== \WC()->checkout ) ) { $this->reject(); }
		return $id;
	}
	public function guard_checkout_resume_order( $id ): void {
		$this->require_tail( 'woocommerce_resume_order', 'guard_checkout_resume_order' );
		if ( $this->handler->protects_checkout_order() || $this->handler->get_buy_now() || $this->handler->get_ordinary_checkout() ) { $this->reject(); }
	}
	public function capture_checkout_order( $order, $data ): void {
		$this->require_tail( 'woocommerce_checkout_create_order', 'capture_checkout_order' );
        if($this->packlink_binding_attempted){$this->required_packlink_scope()->capture_tail($order,$data);}
		if ( $this->handler->protects_checkout_order() || $this->handler->get_buy_now() || $this->handler->get_ordinary_checkout() ) {
			$store = $order instanceof \WC_Order ? $order->get_data_store() : null;
			if ( ! $store instanceof \WC_Data_Store || get_class( $store ) !== 'WC_Data_Store' || 'WC_Order_Data_Store_CPT' !== $store->get_current_class_name() ) { $this->reject(); }
			$this->qualified_source( 'WC_Data_Store' ); $this->qualified_source( 'WC_Order_Data_Store_CPT' );
		}
		$scope = $this->handler->get_buy_now();
		if ( $scope ) { $scope->capture_order( $order, $data ); } elseif ($ordinary=$this->handler->get_ordinary_checkout()) { $ordinary->capture($order,$data); } else { $this->handler->capture_checkout_order( $order, $data ); }
	}
	public function bind_checkout_order( $id, $order ): void {
		$this->require_tail( 'woocommerce_new_order', 'bind_checkout_order' ); $scope = $this->handler->get_buy_now();
		if ( $scope ) { $scope->bind( $id, $order ); } elseif ($ordinary=$this->handler->get_ordinary_checkout()) { $ordinary->bind( $id, $order ); } else { $this->handler->bind_checkout_order( $id, $order ); }
	}
	public function checkout_order_saving( $order, $store ): void {
		$this->cohort( false ); $scope = $this->handler->get_buy_now();
        if($this->packlink_binding_attempted&&$order instanceof \WC_Order&&$order->get_id()===0){$this->required_packlink_scope()->assert_first_save($order,$store);}
		if ( $scope ) { $scope->saving( $order, $store ); } elseif ($ordinary=$this->handler->get_ordinary_checkout()) { $ordinary->saving( $order, $store ); } else { $this->handler->checkout_order_saving( $order, $store ); }
	}
	public function checkout_order_saved( $order, $store ): void {
		$this->require_tail( 'woocommerce_after_order_object_save', 'checkout_order_saved' ); $scope = $this->handler->get_buy_now();
		if ( $scope ) { $scope->saved( $order, $store ); } elseif ($ordinary=$this->handler->get_ordinary_checkout()) { $ordinary->saved( $order, $store ); } else { $this->handler->checkout_order_saved( $order, $store ); }
	}
	/** Canonical pending plus the exact native append-only DraftOrders callback.
	 * Its explicit installation record and frozen receiver remain mandatory. */
	public function qualify_checkout_pending_status(): void {
		$this->assert_objects(); $this->cohort( false );
		foreach ( [ 'WC_Order', 'WC_Abstract_Order', 'WC_Data', 'WC_Data_Store', 'WC_Order_Data_Store_CPT',
			'Abstract_WC_Order_Data_Store_CPT', 'function:wc_get_order_statuses' ] as $class ) { $this->qualified_source( $class ); }
		$draft_callbacks = 0;
		foreach ( [ 'woocommerce_default_order_status', 'wc_order_statuses', 'woocommerce_order_get_status' ] as $hook ) {
			$registry = $GLOBALS['wp_filter'][ $hook ] ?? null;
			if ( $registry instanceof \WP_Hook ) {
				foreach ( $registry->callbacks as $priority => $callbacks ) {
					foreach ( $callbacks as $entry ) {
						$callback = $entry['function'] ?? null;
						$arguments = $entry['accepted_args'] ?? null;
						// The status getter also has the exact owned dispatch MAX guard.
						if ( is_int( $arguments ) && $this->owned_callback( $hook, $callback, $priority, $arguments ) ) { continue; }
						$class = 'Automattic\\WooCommerce\\Blocks\\Domain\\Services\\DraftOrders';
						if ( 'wc_order_statuses' !== $hook || 10 !== $priority || 1 !== ( $entry['accepted_args'] ?? null )
							|| ! is_array( $callback ) || 2 !== count( $callback ) || ! is_object( $callback[0] )
							|| $class !== get_class( $callback[0] ) || 'register_draft_order_status' !== $callback[1]
							|| ! $this->qualified_callback( $hook, $callback, $priority, 1 ) ) { $this->reject(); }
						$method = new \ReflectionMethod( $class, $callback[1] ); $file = $method->getFileName();
						if ( $class !== $method->getDeclaringClass()->getName() || ! $file
							|| ! hash_equals( self::PENDING_DRAFT_STATUS_SOURCE, hash_file( 'sha256', $file ) )
							|| ++$draft_callbacks > 1 ) { $this->reject(); }
					}
				}
			}
		}
		$this->cohort( true );
	}
	public function assert_checkout_pending_status_cohort(): void {
		$this->qualify_checkout_pending_status();
	}
	/** Exact Settings writer, explicit fourth receiver argument, frozen ordered registry. */
	public function qualify_checkout_deferred_payment(): void {
		$this->assert_objects(); $this->cohort( false );
		foreach ( self::DEFERRED_SOURCE_COHORT as $class => $unused ) { $this->qualified_source( $class ); }
		$this->qualified_source( 'function:woonuxt_defer_stripe_checkout' );
		$registry = $GLOBALS['wp_filter']['graphql_woocommerce_checkout_payment_result'] ?? null;
		$writers = [];
		if ( $registry instanceof \WP_Hook ) {
			foreach ( $registry->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $entry ) {
					if ( [ $this, 'guard_cohort_entry' ] === ( $entry['function'] ?? null ) ) { continue; }
					$writers[] = [ $priority, $entry['function'] ?? null, $entry['accepted_args'] ?? null ];
				}
			}
		}
		if ( [ [ 10, 'woonuxt_defer_stripe_checkout', 4 ] ] !== $writers ) { $this->reject(); }
		$this->cohort( true );
	}
	public function assert_checkout_deferred_cohort(): void {
		$this->assert_objects(); $this->cohort( false );
		foreach ( self::DEFERRED_SOURCE_COHORT as $class => $unused ) { $this->qualified_source( $class ); }
		$this->qualified_source( 'function:woonuxt_defer_stripe_checkout' );
	}

	public function flush_empty_checkout_cart(): void {
		$this->assert_objects();
		if ( ! $this->handler->protects_checkout_order() || ! $this->cart->is_empty() ) { $this->reject(); }
		$this->cart_session->destroy_cart_session(); $this->assert_objects();
	}
	private function checkout_cookie_batch(): array {
		$c = $this->cookie_capsule;
		if ( ! $c || ! $c->consumed || true !== $c->send ) { $this->reject(); }
		foreach ( [ 'AUTH_COOKIE', 'SECURE_AUTH_COOKIE', 'LOGGED_IN_COOKIE', 'PLUGINS_COOKIE_PATH', 'ADMIN_COOKIE_PATH', 'COOKIEPATH', 'SITECOOKIEPATH', 'COOKIE_DOMAIN' ] as $constant ) {
			if ( ! defined( $constant ) || ! is_string( constant( $constant ) ) ) { $this->reject(); }
		}
		$auth_name = $c->secure_auth ? SECURE_AUTH_COOKIE : AUTH_COOKIE;
		$batch = [ [ $auth_name, $c->auth[0], $c->auth[1], PLUGINS_COOKIE_PATH, COOKIE_DOMAIN, $c->secure_auth, true ],
			[ $auth_name, $c->auth[0], $c->auth[1], ADMIN_COOKIE_PATH, COOKIE_DOMAIN, $c->secure_auth, true ],
			[ LOGGED_IN_COOKIE, $c->logged_in[0], $c->logged_in[1], COOKIEPATH, COOKIE_DOMAIN, $c->secure_logged_in, true ] ];
		if ( COOKIEPATH !== SITECOOKIEPATH ) { $batch[] = [ LOGGED_IN_COOKIE, $c->logged_in[0], $c->logged_in[1], SITECOOKIEPATH, COOKIE_DOMAIN, $c->secure_logged_in, true ]; }
		return $batch;
	}

	/** Exact known writers only; preserve every unrelated object and callback. */
	private function retire_frozen_writer( string $hook, \WP_Hook $registry, int $priority, $id, array $entry ): void {
		if ( ! isset( $this->frozen[$hook], $this->dispatch_baseline[0][$hook] )
			|| $this->frozen[$hook][0] !== $registry || $this->dispatch_baseline[0][$hook][1] !== $registry
			|| ( $this->dispatch_baseline[0][$hook][2][$priority][$id] ?? null ) !== $entry ) { return; }
		$expected = [ $priority, $id, $entry['accepted_args'], $entry['function'] ];
		$index = array_search( $expected, $this->frozen[$hook][1], true );
		if ( false === $index ) { return; }
		// Subtract only the exact admitted row we removed; never adopt live drift.
		unset( $this->frozen[$hook][1][$index], $this->dispatch_baseline[0][$hook][2][$priority][$id] );
		$this->frozen[$hook][1] = array_values( $this->frozen[$hook][1] );
		if ( [] === $this->dispatch_baseline[0][$hook][2][$priority] ) { unset( $this->dispatch_baseline[0][$hook][2][$priority] ); }
	}

	/** Exact known writers only; preserve every unrelated object and callback. */
	public function close_writers(): void {
		$writers = [ [ $this->handler, 'save_data', 'shutdown' ] ];
		if ( null !== $this->customer ) { $writers[] = [ $this->customer, 'save', 'shutdown' ]; }
		if ( null !== $this->cart_session ) {
			foreach ( [ 'wp_loaded' => [ 'get_cart_from_session' ], 'woocommerce_cart_emptied' => [ 'destroy_cart_session' ],
				'woocommerce_after_calculate_totals' => [ 'set_session' ], 'woocommerce_removed_coupon' => [ 'set_session' ],
				'woocommerce_add_to_cart' => [ 'persistent_cart_update', 'maybe_set_cart_cookies' ],
				'woocommerce_cart_item_removed' => [ 'persistent_cart_update' ], 'woocommerce_cart_item_restored' => [ 'persistent_cart_update' ],
				'woocommerce_cart_item_set_quantity' => [ 'persistent_cart_update' ], 'wp' => [ 'maybe_set_cart_cookies' ],
				'shutdown' => [ 'maybe_set_cart_cookies' ], 'template_redirect' => [ 'clean_up_removed_cart_contents' ] ] as $hook => $methods ) {
				foreach ( $methods as $method ) { $writers[] = [ $this->cart_session, $method, $hook ]; }
			}
		}
		if ( null !== $this->cart ) {
			foreach ( [ 'woocommerce_add_to_cart', 'woocommerce_applied_coupon', 'woocommerce_removed_coupon', 'woocommerce_cart_item_removed', 'woocommerce_cart_item_restored' ] as $hook ) {
				$writers[] = [ $this->cart, 'calculate_totals', $hook ];
			}
		}
		foreach ( $writers as [ $object, $method, $hook ] ) {
			$registry = $GLOBALS['wp_filter'][ $hook ] ?? null;
			if ( ! $registry instanceof \WP_Hook ) { continue; }
			foreach ( $registry->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $id => $entry ) {
					if ( ( $entry['function'] ?? null ) === [ $object, $method ] && remove_action( $hook, [ $object, $method ], (int) $priority ) ) {
						$this->retire_frozen_writer( $hook, $registry, (int) $priority, $id, $entry );
					}
				}
			}
		}
		$this->writers_closed = true;
	}

	public function is_terminal(): bool { return $this->terminal; }

	/** Must run before any accepted account callback; old authority is discarded. */
	public function cleanup(): void {
		$this->close_writers();
		try {
			$this->handler->discard_owned_scope();
			$this->retire_aborted_shutdown_callbacks();
		}
		finally { $this->terminal = true; }
	}

	/** Shutdown only aborts unfinished work; it never declares a successful save. */
	public function abort_at_shutdown(): void {
		if ( ! $this->terminal ) { $this->cleanup(); }
	}

	public function capture_auth_error( $status, $error ) {
		$this->require_tail( 'graphql_authentication_error_status_code', 'capture_auth_error' );
		if ( ! $error instanceof \WP_Error || ! is_int( $status ) || $status < 100 || $status > 599 || null !== $this->auth_error ) { $this->reject(); }
		$this->auth_error = $error; $this->auth_status = $status;
		return $status;
	}

	/** Router calls this before setting headers; send exactly the validated map. */
	public function send_early_auth_response( $headers ) {
		$this->require_tail( 'graphql_response_headers_to_send', 'send_early_auth_response' );
		if ( null === $this->auth_error ) { return $headers; }
		$this->handler->assert_response_available();
		if ( ! is_array( $headers ) ) { $this->reject(); }
		foreach ( $this->manifest as $record ) {
			if ( is_array( $record ) && 'graphql_response_set_headers' === ( $record['hook'] ?? null )
				&& true !== ( $record['skip_after_early_auth'] ?? null ) ) { $this->reject(); }
		}
		foreach ( $headers as $name => $value ) {
			if ( ! is_string( $name ) || ! preg_match( '/\A[!#$%&\'*+.^_`|~0-9A-Za-z-]+\z/D', $name )
				|| ! is_string( $value ) || preg_match( '/[\r\n\x00]/', $value ) ) { $this->reject(); }
			\header( $name . ': ' . $value, true );
		}
		$response = [ 'errors' => [ [ 'message' => $this->auth_error->get_error_message() ] ] ];
		$this->boundary->discard( $response, $this->auth_status );
	}

	/** Reject objects in formatted errors before native JSON can invoke callbacks. */
	private function assert_plain_error_value( $value, int $depth = 0 ): void {
		if ( $depth > 32 || ( ! is_array( $value ) && ! is_scalar( $value ) && null !== $value ) ) { $this->reject(); }
		if ( is_array( $value ) ) {
			foreach ( $value as $child ) { $this->assert_plain_error_value( $child, $depth + 1 ); }
		}
	}

	/** Native HTTP keeps ExecutionResult; Router's thrown-error catch uses arrays. */
	private function rejected_response_errors( $response ): array {
		if ( is_object( $response ) ) {
			if ( get_class( $response ) !== \GraphQL\Executor\ExecutionResult::class ) { $this->reject(); }
			$this->qualified_source( \GraphQL\Executor\ExecutionResult::class );
			try {
				// The native jsonSerialize path runs once before terminal cleanup.
				// Intentional auth detachment already fenced/released its old grant;
				// response health/cohort still apply and old cart access stays closed.
				// Only errors survive; data/extensions are never serialized.
				$response = $response->toArray();
			} catch ( \Throwable $error ) { $this->reject(); }
			$this->handler->assert_response_available();
			$this->require_tail( 'graphql_process_http_request_response', 'send_response' );
		}
		if ( ! is_array( $response ) || empty( $response['errors'] ) || ! is_array( $response['errors'] )
			|| ! array_is_list( $response['errors'] ) ) { $this->reject(); }
		foreach ( $response['errors'] as $error ) {
			if ( ! is_array( $error ) || ! isset( $error['message'] ) || ! is_string( $error['message'] ) ) { $this->reject(); }
		}
		$this->assert_plain_error_value( $response['errors'] );
		return $response['errors'];
	}

    /** Only a verified unretired recovery omits native customer/cart/cookie writers. */
    private function flush_response_cart(): void {
        $ordinary=$this->handler->get_ordinary_checkout();
        if($ordinary){$this->qualified_source(Cart_Session_Ordinary_Checkout::class);}
        if($ordinary&&$ordinary->read_only_recovery()){return;}
        if($this->skip_unhydrated_cart_writers()){return;}
        $this->customer->save(); $this->assert_objects();
        $this->cart_session->set_session(); $this->assert_objects();
        $this->cart_session->persistent_cart_update(); $this->assert_objects();
        $this->cart_session->maybe_set_cart_cookies(); $this->assert_objects();
    }

	/** Final response serialization stays inside ownership; raw emit follows release. */
	public function send_response( $response, $deprecated = null, $operation_name = null, $query = null, $variables = null, $status = null ): never {
		$this->require_tail( 'graphql_process_http_request_response', 'send_response' );
		if ( $this->terminal || null !== $this->auth_error || ! is_int( $status ) ) { $this->reject(); }
		$this->handler->assert_response_available();
		if ( $this->handler->has_session_rejection() ) {
			// Discard healthy but rejected identity work without publishing partial
			// data or any token already serialized by an earlier sibling field.
			$this->boundary->discard( [ 'errors' => $this->rejected_response_errors( $response ) ], $status );
		}
		// GraphQL catches ordinary resolver/hook exceptions in ExecutionResult.
		// A dirty cart must not be persisted merely because HTTP serialization can
		// still succeed. Checkout creation retains its stricter durable-order path.
		if ( $this->handler->has_owned_scope() && ! $this->handler->has_checkout_creation()
			&& ( ( $response instanceof \GraphQL\Executor\ExecutionResult && ! empty( $response->errors ) )
				|| ( is_array( $response ) && ! empty( $response['errors'] ) ) ) ) {
			$this->boundary->discard( [ 'errors' => $this->rejected_response_errors( $response ) ], $status );
		}
		if ( $this->handler->has_checkout_creation() ) {
			$plain = $response;
			if ( is_object( $plain ) ) {
				if ( get_class( $plain ) !== \GraphQL\Executor\ExecutionResult::class ) { $this->reject(); }
				$this->qualified_source( \GraphQL\Executor\ExecutionResult::class );
				try { $plain = $plain->toArray(); } catch ( \Throwable $error ) { $this->reject(); }
				$this->handler->assert_response_available();
				$this->require_tail( 'graphql_process_http_request_response', 'send_response' );
			}
			if ( ! is_array( $plain ) || ! empty( $plain['errors'] ) ) { $this->reject(); }
			$response = $plain;
		}
		$this->boundary->complete( $response, function () {
			if ( $this->handler->is_auth_detached() ) {
				$this->close_writers(); $this->terminal = true; return;
			}
			if ( ! $this->handler->has_owned_scope() ) {
				$this->close_writers(); $this->terminal = true; return;
			}
			$this->cohort( false ); $this->assert_objects(); $this->close_writers();
            $this->flush_response_cart();
			$this->close_writers(); // Recheck any exact captured writers readded by a flush callback.
			$this->handler->complete_owned_scope();
			$this->handler->assert_response_available();
			$this->terminal = true;
			return $this->handler->has_checkout_creation() ? $this->checkout_cookie_batch() : null;
		}, $status );
	}
}
