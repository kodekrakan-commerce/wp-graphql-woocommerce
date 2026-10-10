<?php
/** Prepared guest preservation through the native Headless pre-credential gate. */
namespace WPGraphQL\WooCommerce\Utils;

final class Cart_Session_Login_Claim_Preserved extends \GraphQL\Error\UserError implements \GraphQL\Error\ProvidesExtensions {
	public function __construct() { parent::__construct('The cart claim could not be completed. Both carts have been preserved.'); }
	public function getExtensions(): ?array { return ['code'=>'WL_GUEST_CART_CLAIM_PRESERVED']; }
}
final class Cart_Session_Login_Claim {
	public static function revision($value): string {
		if (!is_string($value) || !preg_match('/\A[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}\z/Di',$value)) { throw new Cart_Session_Error(Cart_Session_Error::INVALID); }
		return $value;
	}
	public static function authenticated_gate(): void {
		$caller=debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS,2)[1] ?? [];
		$handler=\WC()->session;
		if (($caller['class'] ?? null) !== \WPGraphQL\Login\Auth\Auth::class || ($caller['function'] ?? null) !== 'login_after_flow'
			|| !$handler instanceof QL_Session_Handler || get_class($handler) !== QL_Session_Handler::class) { throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE); }
		$handler->authenticated_login_claim();
	}
	/** Only the native password-claim caller may clear the flag recreated by wp_login. */
	public static function complete_authenticated_login(\WP_User $user,int $original_user,int $site): void {
		$caller=debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS,2)[1] ?? [];
		$handler=\WC()->session;
		if (($caller['class'] ?? null)!==\WPGraphQL\Login\Auth\Auth::class || ($caller['function'] ?? null)!=='login_after_flow'
			|| get_class($user)!=='WP_User' || !is_int($user->ID) || $original_user<=0 || $user->ID!==$original_user
			|| get_current_user_id()!==$original_user || $site<=0 || (int)get_current_blog_id()!==$site
			|| !$handler instanceof QL_Session_Handler || get_class($handler)!==QL_Session_Handler::class) { throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE); }
		$handler->complete_authenticated_login_claim($original_user,$site);
	}
	public static function validate_provider_start(string $token,string $revision): void {
		self::revision($revision);
		$sources=defined('WOOGRAPHQL_CART_SESSION_SOURCE_COHORT') ? WOOGRAPHQL_CART_SESSION_SOURCE_COHORT : [];
		foreach ([self::class,Cart_Session_Storage::class,\WPGraphQL\Login\Auth\OAuthFlow::class,\WLCommerce\Database\Guarded_WPDB::class] as $class) {
			$file=(new \ReflectionClass($class))->getFileName(); $expected=$sources[$class] ?? null;
			if (!is_string($expected) || !$file || !hash_equals($expected,hash_file('sha256',$file))) { throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE); }
		}
		if (get_class($GLOBALS['wpdb'])!==\WLCommerce\Database\Guarded_WPDB::class) { throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE); }
		Cart_Session_Storage::inspect_login_claim($token,$revision,(int)get_current_blog_id());
	}
	public static function buy_now_metadata_matches(\WC_Order $order,array $record): bool {
		$expected=['_woonuxt_buy_now_attempt'=>$record['owner'],'_woonuxt_buy_now_fingerprint'=>$record['fingerprint'],'_woonuxt_deferred_payment'=>'yes']; $seen=[];
		foreach ($order->get_meta_data() as $meta) {
			if (!($meta instanceof \WC_Meta_Data) || get_class($meta)!=='WC_Meta_Data') { return false; }
			if (array_key_exists($meta->key,$expected)) { if (isset($seen[$meta->key]) || !is_int($meta->id) || $meta->id<=0 || $meta->value!==$expected[$meta->key]) { return false; } $seen[$meta->key]=true; }
		}
		return count($seen)===count($expected);
	}
	public static function native_order($order): bool { return $order instanceof \WC_Order && in_array(get_class($order),['WC_Order',\Automattic\WooCommerce\Admin\Overrides\Order::class],true); }
	public static function native_store($store,string $class): bool {
		return $store && get_class($store)==='WC_Data_Store' && $store->get_current_class_name()===$class && get_class((new \ReflectionProperty(\WC_Data_Store::class,'instance'))->getValue($store))===$class;
	}
	private static function conflict(): never { throw new Cart_Session_Login_Claim_Preserved(); }
	private static function value($value,int $depth=0): void {
		if ($depth > 8 || (is_array($value) && count($value)>64) || (!is_array($value) && !is_scalar($value) && $value !== null)
			|| (is_string($value) && strlen($value)>4096) || (is_float($value) && !is_finite($value))) { self::conflict(); }
		if (is_array($value)) { foreach ($value as $key=>$child) { if (!is_int($key) && (!is_string($key) || strlen($key)>128)) { self::conflict(); } self::value($child,$depth+1); } }
	}
	/** Native serialized DATA only; never unserialize executable objects. */
	public static function decode(?array $snapshot): array {
		if ($snapshot === null) { return []; }
		$data=@unserialize($snapshot['bytes'],['allowed_classes'=>false]);
		if (!is_array($data)) { self::conflict(); } self::value($data); return $data;
	}
	private static function cart($cart): array {
		if ($cart === null) { return []; }
		if (!is_array($cart) || count($cart)>100) { self::conflict(); }
		$clean=[];
		foreach ($cart as $key=>$line) {
			if (!is_string($key) || !preg_match('/\A[a-f0-9]{32}\z/D',$key) || !is_array($line)) { self::conflict(); }
			self::value($line);
			foreach (['product_id','variation_id','quantity'] as $field) { if (!is_int($line[$field] ?? null) || $line[$field]<('variation_id'===$field ? 0 : 1)) { self::conflict(); } }
			if (!is_array($line['variation'] ?? null) || ($line['key'] ?? $key) !== $key) { self::conflict(); }
			$id=$line['variation_id'] ?: $line['product_id']; $product=wc_get_product($id);
			$class=$line['variation_id'] ? 'WC_Product_Variation' : 'WC_Product_Simple';
			if (!$product || get_class($product) !== $class || $product->get_id() !== $id || $product->get_status('edit') !== 'publish'
				|| ($line['variation_id'] && ($product->get_parent_id('edit') !== $line['product_id'] || array_combine(array_map(static fn($k)=>'attribute_'.$k,array_keys($product->get_attributes('edit'))),array_values($product->get_attributes('edit'))) !== $line['variation']))
				|| (!$line['variation_id'] && $line['variation'] !== []) || $product->get_price('edit')==='' || !in_array($product->get_stock_status('edit'),['instock','onbackorder'],true)
				|| ($product->get_manage_stock('edit') && ($product->get_manage_stock('edit')==='parent' || ($product->get_backorders('edit')==='no' && $product->get_stock_quantity('edit')<$line['quantity'])))
				|| ($product->get_sold_individually('edit') && $line['quantity'] !== 1)) { self::conflict(); }
			if ($line['variation_id'] && !$product->get_manage_stock('edit')) {
				$parent=wc_get_product($line['product_id']); if (!$parent || get_class($parent)!=='WC_Product_Variable' || $parent->get_id()!==$line['product_id'] || !self::native_store($parent->get_data_store(),'WC_Product_Variable_Data_Store_CPT') || $parent->get_manage_stock('edit')) { self::conflict(); }
			}
			$store=$product->get_data_store(); $native_store=$line['variation_id'] ? 'WC_Product_Variation_Data_Store_CPT' : 'WC_Product_Data_Store_CPT';
			if (!$store || get_class($store) !== 'WC_Data_Store' || !self::native_store($store,$native_store)) { self::conflict(); }
			if (!is_string($line['data_hash'] ?? null) || $line['data_hash'] !== wc_get_cart_item_data_hash($product)) { self::conflict(); }
			// Derived prices/taxes are recalculated by the next native hydration.
			foreach (['line_subtotal','line_subtotal_tax','line_total','line_tax','line_tax_data'] as $field) { unset($line[$field]); }
			$extra=$line; foreach(['key','product_id','variation_id','variation','quantity','data_hash'] as $field) { unset($extra[$field]); }
			$cart=\WC()->cart; if (!$cart || get_class($cart)!=='WC_Cart' || $cart->generate_cart_id($line['product_id'],$line['variation_id'],$line['variation'],$extra)!==$key) { self::conflict(); }
			$clean[$key]=$line;
		}
		return $clean;
	}
	private static function field(array $data,string $key,$default=null) {
		$value=$data[$key] ?? $default;
		if (is_string($value) && preg_match('/\A(?:a:[0-9]+:\{|O:|C:|s:|i:|d:|b:|N;)/',$value)) {
			$value=@unserialize($value,['allowed_classes'=>false]); if ($value===false && ($data[$key] ?? null)!=='b:0;') { self::conflict(); }
		}
		self::value($value); return $value;
	}
	public static function merge(array $guest,array $account,?string $persistent,?string $flag,int $user): array {
		foreach ([$guest,$account] as $data) {
			if (!empty(self::field($data,'order_awaiting_payment')) || !empty(self::field($data,'store_api_draft_order'))) { self::conflict(); }
		}
		$saved=[];
		if ($persistent !== null) {
			$decoded=@unserialize($persistent,['allowed_classes'=>false]);
			if (!is_array($decoded) || array_keys($decoded)!==['cart']) { self::conflict(); }
			$saved=self::cart($decoded['cart']);
		}
		$cart=self::field($account,'cart');
		$effective=($cart===null || (bool)$flag) ? array_merge($saved,self::cart($cart)) : self::cart($cart);
		foreach (self::cart(self::field($guest,'cart')) as $key=>$line) {
			if (isset($effective[$key])) {
				$old=$effective[$key]; $quantity=$old['quantity']+$line['quantity']; unset($old['quantity']); $selection=$line; unset($selection['quantity']);
				if ($old!==$selection || !is_int($quantity)) { self::conflict(); }
				$line['quantity']=$quantity;
				self::cart([$key=>$line]);
			}
			$effective[$key]=$line;
		}
		$quantities=[];
		foreach ($effective as $line) { $id=$line['variation_id'] ?: $line['product_id']; $quantities[$id]=($quantities[$id] ?? 0)+$line['quantity']; if (!is_int($quantities[$id])) { self::conflict(); } }
		// Reuse the exact native receiver checks for shared stock across custom keys.
		$stock_cart=$effective;
		foreach ($stock_cart as &$line) { $line['quantity']=$quantities[$line['variation_id'] ?: $line['product_id']]; } unset($line);
		self::cart($stock_cart);
		$coupons=[];
		foreach ([self::field($account,'applied_coupons',[]),self::field($guest,'applied_coupons',[])] as $list) {
			if ($list===null) { continue; } if (!is_array($list) || !array_is_list($list) || count($list)>20) { self::conflict(); }
			foreach ($list as $code) {
				if (!is_string($code) || strlen($code)>200 || $code==='' || wc_format_coupon_code($code)!==$code) { self::conflict(); }
				$coupon=new \WC_Coupon($code); $store=$coupon->get_data_store();
				if (get_class($coupon)!=='WC_Coupon' || $coupon->get_id()<=0 || $coupon->get_code('edit')!==$code || !$store || get_class($store)!=='WC_Data_Store' || !self::native_store($store,'WC_Coupon_Data_Store_CPT')
					|| ($coupon->get_date_expires('edit') && $coupon->get_date_expires('edit')->getTimestamp()<time())) { self::conflict(); }
				if ($coupon->get_email_restrictions('edit') || $coupon->get_usage_limit_per_user('edit') || $coupon->get_product_ids('edit') || $coupon->get_excluded_product_ids('edit') || $coupon->get_product_categories('edit') || $coupon->get_excluded_product_categories('edit') || $coupon->get_exclude_sale_items('edit') || (float)$coupon->get_minimum_amount('edit')>0 || (float)$coupon->get_maximum_amount('edit')>0 || ($coupon->get_usage_limit('edit') && $coupon->get_usage_count('edit') >= $coupon->get_usage_limit('edit'))) { self::conflict(); }
				if ($coupon->get_individual_use('edit') && count(array_unique(array_merge($coupons,[$code])))>1) { self::conflict(); }
				foreach ($coupons as $prior) { if ($prior!==$code && (new \WC_Coupon($prior))->get_individual_use('edit')) { self::conflict(); } }
				if (!in_array($code,$coupons,true)) { $coupons[]=$code; }
			}
		}
		$receipts=[];
		foreach ([self::field($account,'wl_checkout_summary_orders',[]),self::field($guest,'wl_checkout_summary_orders',[])] as $entries) {
			if (!is_array($entries) || count($entries)>10) { self::conflict(); }
			foreach ($entries as $id=>$hash) {
				if (!is_int($id) || $id<=0 || !is_string($hash) || !preg_match('/\A[a-f0-9]{64}\z/D',$hash)) { self::conflict(); }
				$order=wc_get_order($id); $store=$order ? $order->get_data_store() : null;
				if (!$order || !self::native_order($order) || !$store || get_class($store)!=='WC_Data_Store' || !self::native_store($store,'WC_Order_Data_Store_CPT')
					|| !in_array($order->get_customer_id('edit'),[0,$user],true) || !hash_equals($hash,hash('sha256',$order->get_order_key('edit')))
					|| (isset($receipts[$id]) && $receipts[$id]!==$hash)) { self::conflict(); }
				$receipts[$id]=$hash;
			}
		}
		if (count($receipts)>10) { self::conflict(); }
		foreach (array_keys($account) as $key) { if (in_array($key,['cart_totals','coupon_discount_totals','coupon_discount_tax_totals','removed_cart_contents','chosen_shipping_methods','shipping_method_counts','previous_shipping_methods'],true) || str_starts_with($key,'shipping_for_package_')) { unset($account[$key]); } }
		$account['cart']=serialize($effective); $account['applied_coupons']=serialize($coupons);
		if ($receipts) { $account['wl_checkout_summary_orders']=$receipts; }
		return ['session'=>$account,'persistent'=>serialize(['cart'=>$effective])];
	}
}
