<?php
/** Woo 11.2 same-object temporary DATA and durable order-first buy-now scope. */
namespace WPGraphQL\WooCommerce\Utils;

final class Cart_Session_Buy_Now {
	private $handler;
	private $storage;
	private $lifecycle;
	private $name;
	private $active = false;
	private $used = false;
	private $destination = false;
	private $record;
	private $order;
	private $store;
	private $saving = false;
	private $saved = false;
	private $save_started = false;
	private $expected;
	private $checkout_data;
	private ?Cart_Session_Packlink_Scope $packlink_scope=null;

	public function __construct( QL_Session_Handler $handler, Cart_Session_Storage $storage, Cart_Session_Lifecycle $lifecycle, string $name ) {
		$this->handler = $handler; $this->storage = $storage; $this->lifecycle = $lifecycle; $this->name = $name;
	}
	public function active(): bool { return $this->active; }
	public function protects_order(): bool { return null !== $this->record; }
	private function fail(): never { $this->handler->fail_buy_now(); }
	private static function property( $object, string $name, ...$value ) {
		$p = new \ReflectionProperty( $object, $name );
		if ( $value ) { $p->setValue( $object, $value[0] ); return null; }
		return $p->getValue( $object );
	}
	private static function snapshot( $object, array $keys ): array {
		$r = []; foreach ( $keys as $key ) { $r[$key] = self::property( $object, $key ); } return $r;
	}
	private static function restore( $object, array $data ): void {
		foreach ( $data as $key=>$value ) { self::property( $object, $key, $value ); }
	}
	/** Metadata values are finite scalar data; arbitrary mutable objects are refused. */
	private function assert_plain_metadata( $value, int $depth = 0 ): void {
		if ( $depth > 16 || ( ! is_array( $value ) && ! is_scalar( $value ) && null !== $value ) ) { $this->fail(); }
		if ( is_array( $value ) ) { foreach ( $value as $child ) { $this->assert_plain_metadata( $child, $depth + 1 ); } }
	}

	/** Only this bootstrap callback may suppress shipping without a destination. */
	public function shipping_ready( $ready ) { return $this->active && ! $this->destination ? false : $ready; }
	public function with_cart( array $input, callable $callback ) {
		if ( $this->used || $this->active || ! in_array( $this->name, [ 'woonuxt_quote_buy_now', 'woonuxt_create_buy_now_order' ], true ) ) { $this->fail(); }
		$this->lifecycle->qualify_buy_now( $this->name ); $this->handler->assert_owned_scope(); $this->used = true;
        $this->handler->begin_hydration_prelude('buy_now');$this->handler->end_hydration_prelude();
		$wc = \WC(); $cart = $wc->cart; $customer = $wc->customer; $shipping = $wc->shipping();
		$cart_session = self::property( $cart, 'session' ); $fees = self::property( $cart, 'fees_api' );
		if ( ! $shipping instanceof \WC_Shipping || 'WC_Shipping' !== get_class( $shipping ) || ! $fees instanceof \WC_Cart_Fees || 'WC_Cart_Fees' !== get_class( $fees ) ) { $this->fail(); }
		// Load trusted account metadata under the original lock before isolating it.
		$customer->get_meta_data();
		$cart_state = self::snapshot( $cart, [ 'cart_contents', 'removed_cart_contents', 'applied_coupons', 'coupon_applied_count', 'cart_session_data', 'shipping_methods', 'has_calculated_shipping', 'totals', 'cart_context', 'default_totals' ] );
		// Woo11.2 keeps these as optional legacy dynamic fields, not declared properties.
		$coupon_totals_present = property_exists( $cart, 'coupon_discount_totals' );
		$coupon_tax_present = property_exists( $cart, 'coupon_discount_tax_totals' );
		$coupon_totals = $coupon_totals_present ? $cart->get_coupon_discount_totals() : [];
		$coupon_tax = $coupon_tax_present ? $cart->get_coupon_discount_tax_totals() : [];
		$customer_state = self::snapshot( $customer, [ 'data', 'changes', 'calculated_shipping', 'id', 'data_store', 'is_vat_exempt', 'password', 'meta_data', 'object_read' ] );
		$shipping_state = self::snapshot( $shipping, [ 'packages', 'enabled', 'shipping_methods', 'shipping_classes' ] );
		$meta_before = []; $meta_scratch = $customer_state['meta_data'];
		if ( is_array( $meta_scratch ) ) {
			foreach ( $meta_scratch as $key=>$meta ) {
				if ( ! $meta instanceof \WC_Meta_Data || 'WC_Meta_Data' !== get_class( $meta ) ) { $this->fail(); }
				$meta_before[$key] = $meta->get_data();
				$this->assert_plain_metadata( $meta_before[$key] ); $meta_scratch[$key] = clone $meta;
			}
		}
		$fee_state = self::property( $fees, 'fees' ); $flag = \WC_Cart_Session::are_updates_enabled_for_cart( $cart );
		$session_state = $this->handler->begin_buy_now_data();
		$this->active = true; $this->destination = ! empty( $input['shippingAddress']['country'] ) && ! empty( $input['shippingAddress']['postcode'] );
		$violation = false;
		try {
			\WC_Cart_Session::set_updates_enabled_for_cart( $cart, false );
			self::property( $customer, 'meta_data', $meta_scratch );
			$cart->set_coupon_discount_totals( [] ); $cart->set_coupon_discount_tax_totals( [] );
			$cart->set_cart_contents( [] ); $cart->set_removed_cart_contents( [] ); $cart->set_applied_coupons( [] ); $cart->set_totals( [] );
			self::property( $cart, 'coupon_applied_count', [] ); self::property( $cart, 'cart_session_data', [] ); self::property( $cart, 'shipping_methods', [] ); self::property( $cart, 'has_calculated_shipping', false );
			$fees->remove_all_fees(); $shipping->reset_shipping();
			// Keep account ID, tax/VAT and nonaddress trusted state. Remove old address
			// pending changes so only this selection supplies its destination.
			$d = $customer_state['data']; $c = $customer_state['changes'];
			foreach ( [ 'billing', 'shipping' ] as $key ) { $d[$key] = array_fill_keys( array_keys( $d[$key] ), '' ); unset( $c[$key] ); }
			self::property( $customer, 'data', $d ); self::property( $customer, 'changes', $c ); $customer->set_calculated_shipping( false );
			$this->packlink_scope=$this->lifecycle->begin_packlink_scope('buy_now',null,null,true);
			$result = $callback();
			if ($this->handler->get('chosen_payment_method') !== 'stripe') { $this->fail(); }
			$this->lifecycle->assert_buy_now_objects();
			return $result;
		} finally {
			if($this->packlink_scope){try{$this->packlink_scope->restore_scratch_cache();$this->lifecycle->end_packlink_scope($this->packlink_scope);}catch(\Throwable $error){$violation=true;}finally{$this->packlink_scope=null;}}
			// No SQL or source callbacks are required for memory restoration, even after disconnect.
			try {
				$now = self::snapshot( $customer, array_keys( $customer_state ) );
				foreach ( [ 'data', 'changes' ] as $key ) {
					$before = $customer_state[$key]; $after = $now[$key];
					unset( $before['billing'], $before['shipping'], $after['billing'], $after['shipping'] );
					if ( $before !== $after ) { $violation = true; }
				}
				foreach ( [ 'id', 'data_store', 'is_vat_exempt', 'password', 'object_read' ] as $key ) { if ( $now[$key] !== $customer_state[$key] ) { $violation = true; } }
				$meta_after = [];
				if ( is_array( $now['meta_data'] ) ) { foreach ( $now['meta_data'] as $key=>$meta ) { if ( ! $meta instanceof \WC_Meta_Data || 'WC_Meta_Data' !== get_class( $meta ) ) { $violation = true; break; } $meta_after[$key] = $meta->get_data(); } }
				if ( $meta_before !== $meta_after || gettype( $now['meta_data'] ) !== gettype( $customer_state['meta_data'] ) ) { $violation = true; }
				if ( $wc->session !== $this->handler || $wc->cart !== $cart || $wc->customer !== $customer || $wc->shipping() !== $shipping
					|| self::property( $cart, 'session' ) !== $cart_session || self::property( $cart, 'fees_api' ) !== $fees
					|| \WC_Cart_Session::are_updates_enabled_for_cart( $cart ) ) { $violation = true; }
				self::restore( $cart, $cart_state );
				if ( $coupon_totals_present ) { $cart->set_coupon_discount_totals( $coupon_totals ); } else { unset( $cart->coupon_discount_totals ); }
				if ( $coupon_tax_present ) { $cart->set_coupon_discount_tax_totals( $coupon_tax ); } else { unset( $cart->coupon_discount_tax_totals ); }
				self::restore( $customer, $customer_state ); self::restore( $shipping, $shipping_state ); self::property( $fees, 'fees', $fee_state );
				$this->handler->restore_buy_now_data( $session_state ); \WC_Cart_Session::set_updates_enabled_for_cart( $cart, $flag );
				if ( property_exists( $cart, 'coupon_discount_totals' ) !== $coupon_totals_present || property_exists( $cart, 'coupon_discount_tax_totals' ) !== $coupon_tax_present
					|| ( $coupon_totals_present && $cart->get_coupon_discount_totals() !== $coupon_totals ) || ( $coupon_tax_present && $cart->get_coupon_discount_tax_totals() !== $coupon_tax )
					|| self::snapshot( $cart, array_keys( $cart_state ) ) !== $cart_state || self::snapshot( $customer, array_keys( $customer_state ) ) !== $customer_state
					|| self::snapshot( $shipping, array_keys( $shipping_state ) ) !== $shipping_state || self::property( $fees, 'fees' ) !== $fee_state
					|| $flag !== \WC_Cart_Session::are_updates_enabled_for_cart( $cart ) ) { $violation = true; }
			} catch ( \Throwable $error ) { $violation = true; }
			$this->active = false;
			if ( $violation ) { $this->fail(); }
			$this->lifecycle->assert_buy_now_objects();
		}
	}
	public function read_attempt( string $attempt, ?string $fingerprint = null ): array|false {
		$this->lifecycle->qualify_buy_now( $this->name );
		$r = $this->storage->read_buy_now_attempt( $attempt );
		if ( $r && null !== $fingerprint && ! hash_equals( $r['fingerprint'], $fingerprint ) ) { throw new \RuntimeException( 'This checkout attempt has changed or is unavailable.' ); }
		return $r;
	}
	private static function decimal( $value ): string { return (string) \wc_format_decimal( $value, \wc_get_price_decimals() ); }
	private static function taxes( array $values ): array {
		$r = []; foreach ( $values as $key=>$value ) { $r[(string)$key] = self::decimal( $value ); } ksort( $r ); return $r;
	}
	private static function digest( array $shape ): string { return hash( 'sha256', json_encode( $shape, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES ) ); }
	/** Finite expected native item/totals representation, independent of order IDs. */
	public static function cart_shape( $cart, array $billing, array $shipping, string $method ): array {
		$lines = []; foreach ( $cart->get_cart() as $line ) {
			$lines[] = [ (int)$line['product_id'], (int)$line['variation_id'], (int)$line['quantity'], self::decimal( $line['line_subtotal'] ), self::decimal( $line['line_total'] ), self::decimal( $line['line_subtotal_tax'] ), self::decimal( $line['line_tax'] ), self::taxes( $line['line_tax_data']['subtotal'] ), self::taxes( $line['line_tax_data']['total'] ) ];
		}
		$fees = []; foreach ( $cart->get_fees() as $fee ) { $fees[] = [ $fee->name, $fee->taxable ? $fee->tax_class : '', $fee->taxable ? 'taxable' : 'none', self::decimal( $fee->total ), self::decimal( $fee->tax ), self::taxes( $fee->tax_data ) ]; }
		$rates = []; foreach ( \WC()->shipping()->get_packages() as $package ) {
			if ( isset( $package['rates'][$method] ) ) { $r = $package['rates'][$method]; $rates[] = [ $r->get_label(), $r->get_method_id(), (int)$r->get_instance_id(), self::decimal( $r->get_cost() ), self::taxes( $r->get_taxes() ) ]; }
		}
		$tax = []; foreach ( array_keys( $cart->get_cart_contents_taxes() + $cart->get_shipping_taxes() + $cart->get_fee_taxes() ) as $id ) { if ( $id && 'zero-rated' !== $id ) { $tax[] = [ (int)$id, self::decimal( $cart->get_tax_amount( $id ) ), self::decimal( $cart->get_shipping_tax_amount( $id ) ) ]; } }
		return [ 'owner'=>(int)\get_current_user_id(), 'currency'=>strtolower( \get_woocommerce_currency() ), 'billing'=>$billing, 'shipping'=>$shipping,
			'lines'=>$lines, 'fees'=>$fees, 'rates'=>$rates, 'tax'=>$tax, 'totals'=>array_map( [ self::class, 'decimal' ], [ $cart->get_total( 'edit' ), $cart->get_discount_total(), $cart->get_discount_tax(), $cart->get_shipping_total(), $cart->get_shipping_tax(), $cart->get_cart_contents_tax() + $cart->get_fee_tax() ] ) ];
	}

	private static function native_shape_items( \WC_Order $order, string $type, array &$seen ): array {
		$map = [ 'line_item'=>[ 'WC_Order_Item_Product', 'WC_Order_Item_Product_Data_Store', 'order-item-product' ],
			'fee'=>[ 'WC_Order_Item_Fee', 'WC_Order_Item_Fee_Data_Store', 'order-item-fee' ],
			'shipping'=>[ 'WC_Order_Item_Shipping', 'WC_Order_Item_Shipping_Data_Store', 'order-item-shipping' ],
			'tax'=>[ 'WC_Order_Item_Tax', 'WC_Order_Item_Tax_Data_Store', 'order-item-tax' ] ];
		$items = $order->get_items( $type );
		if ( ! is_array( $items ) ) { throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE); }
		foreach ( $items as $key=>$item ) {
			if ( ! is_object( $item ) || get_class( $item ) !== $map[$type][0] || $type !== $item->get_type() ) { throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE); }
			$store = $item->get_data_store();
			if ( ! $store instanceof \WC_Data_Store || get_class( $store ) !== 'WC_Data_Store'
				|| $store->get_current_class_name() !== $map[$type][1] || self::property( $store, 'object_type' ) !== $map[$type][2] ) { throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE); }
			$receiver = self::property( $store, 'instance' );
			if ( ! is_object( $receiver ) || get_class( $receiver ) !== $map[$type][1] ) { throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE); }
			$id = $item->get_id(); $owner = $item->get_order_id( 'edit' ); $order_id = $order->get_id();
			if ( ! is_int( $id ) || ! is_int( $owner ) || $owner !== $order_id
				|| ( $order_id > 0 ? ( $id <= 0 || ! is_int( $key ) || $key !== $id || isset( $seen[$id] ) ) : 0 !== $id ) ) { throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE); }
			if ( $id > 0 ) { $seen[$id] = true; }
		}
		return $items;
	}
	private function order_shape( \WC_Order $order, array $billing_keys, array $shipping_keys ): array {
		$this->lifecycle->qualify_buy_now_item_sources();
		try { $shape=self::receipt_order_shape($order,$billing_keys,$shipping_keys); }
		catch (\Throwable $error) { $this->fail(); }
		$this->lifecycle->qualify_buy_now_item_sources(); return $shape;
	}

	private static function receipt_order_shape( \WC_Order $order, array $billing_keys, array $shipping_keys ): array {
		$seen = [];
		$lines = []; foreach ( self::native_shape_items( $order, 'line_item', $seen ) as $i ) { $t=$i->get_taxes( 'edit' ); $lines[] = [ $i->get_product_id( 'edit' ), $i->get_variation_id( 'edit' ), $i->get_quantity( 'edit' ), self::decimal( $i->get_subtotal( 'edit' ) ), self::decimal( $i->get_total( 'edit' ) ), self::decimal( $i->get_subtotal_tax( 'edit' ) ), self::decimal( $i->get_total_tax( 'edit' ) ), self::taxes( $t['subtotal'] ), self::taxes( $t['total'] ) ]; }
		$fees = []; foreach ( self::native_shape_items( $order, 'fee', $seen ) as $i ) { $fees[] = [ $i->get_name( 'edit' ), $i->get_tax_class( 'edit' ), $i->get_tax_status( 'edit' ), self::decimal( $i->get_total( 'edit' ) ), self::decimal( $i->get_total_tax( 'edit' ) ), self::taxes( $i->get_taxes( 'edit' )['total'] ) ]; }
		$rates = []; foreach ( self::native_shape_items( $order, 'shipping', $seen ) as $i ) { $rates[] = [ $i->get_method_title( 'edit' ), $i->get_method_id( 'edit' ), (int)$i->get_instance_id( 'edit' ), self::decimal( $i->get_total( 'edit' ) ), self::taxes( $i->get_taxes( 'edit' )['total'] ) ]; }
		$tax = []; foreach ( self::native_shape_items( $order, 'tax', $seen ) as $i ) { $tax[] = [ (int)$i->get_rate_id( 'edit' ), self::decimal( $i->get_tax_total( 'edit' ) ), self::decimal( $i->get_shipping_tax_total( 'edit' ) ) ]; }
		$billing = []; $shipping = [];
		foreach ( $billing_keys as $key ) { $billing[$key] = $order->{'get_billing_' . $key}( 'edit' ); }
		foreach ( $shipping_keys as $key ) { $shipping[$key] = is_callable( [ $order, 'get_shipping_' . $key ] ) ? $order->{'get_shipping_' . $key}( 'edit' ) : (string)$order->get_meta( '_shipping_' . $key, true, 'edit' ); }
		return [ 'owner'=>(int)$order->get_customer_id( 'edit' ), 'currency'=>strtolower( $order->get_currency( 'edit' ) ), 'billing'=>$billing, 'shipping'=>$shipping,
			'lines'=>$lines, 'fees'=>$fees, 'rates'=>$rates, 'tax'=>$tax, 'totals'=>array_map( [ self::class, 'decimal' ], [ $order->get_total( 'edit' ), $order->get_discount_total( 'edit' ), $order->get_discount_tax( 'edit' ), $order->get_shipping_total( 'edit' ), $order->get_shipping_tax( 'edit' ), $order->get_cart_tax( 'edit' ) ] ) ];
	}

	/** Read-only proof for a qualified claim scope; finite native items/receivers only. */
	public static function receipt_proof(\WC_Order $order): string {
		$keys=['first_name','last_name','company','address_1','address_2','city','state','postcode','country','email','phone'];
		return self::digest(self::receipt_order_shape($order,$keys,$keys));
	}

	/** Same encoder for a new reservation and its historical persisted readback. */
	private static function buy_now_calculation_proof(string $calculation, ?array $selection): string {
		return $selection===null ? $calculation : self::digest(['domain'=>'wl_buy_now_packlink_proof_v1','calculation'=>$calculation,'packlink'=>$selection]);
	}
	/** Historical selection: no quote expiry, current rates, provider or preparation. */
	public static function buy_now_receipt_proof(\WC_Order $order,string $attempt): string {
		if(!preg_match('/\A[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}\z/D',$attempt)){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
		$calculation=self::receipt_proof($order);$selection=null;
		if($order->meta_exists('_wl_packlink_quote_v1')){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
		if(!$order->meta_exists('_wl_packlink_checkout_v1')){
			foreach($order->get_items('shipping') as $item){if($item->get_method_id('edit')==='packlink_shipping_method'||$item->meta_exists('_wl_packlink_quote_v1')){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}}
			return $calculation;
		}
		$sources=defined('WOOGRAPHQL_CART_SESSION_SOURCE_COHORT')?WOOGRAPHQL_CART_SESSION_SOURCE_COHORT:[];
		foreach(Cart_Session_Ordinary_Checkout_Receipt::PACKLINK_RECEIPT_SOURCES as $source){
			$expected=$sources[$source]??null;
			if(!is_string($expected)||!preg_match('/\A[a-f0-9]{64}\z/D',$expected)||!class_exists($source,false)){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
			$file=(new \ReflectionClass($source))->getFileName();if(!$file||!hash_equals($expected,hash_file('sha256',$file))){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
		}
		$class='Packlink\\WooCommerce\\Components\\Checkout\\Guarded_Checkout_Record';$rows=[];
		foreach($order->get_meta_data() as $meta){
			if(!$meta instanceof \WC_Meta_Data||get_class($meta)!=='WC_Meta_Data'){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
			if($meta->key===$class::META_KEY){$rows[]=$meta;}
			if($order->get_id()>0&&in_array($meta->key,$class::protected_meta_keys(),true)&&(!is_int($meta->id)||$meta->id<=0)){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
		}
		if(count($rows)!==1||!is_array($rows[0]->value)){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
		if($order->get_id()>0){$record=$class::read_order($order);if(!$record){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}}
		else{$record=$class::from_array($rows[0]->value);$record->assert_matches_order($order);}
		foreach($order->get_items('shipping') as $item){$quoteRows=[];foreach($item->get_meta_data() as $meta){if($meta->key==='_wl_packlink_quote_v1'){$quoteRows[]=$meta;}}
			if($item->get_method_id('edit')==='packlink_shipping_method'?count($quoteRows)!==1:count($quoteRows)!==0){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
			foreach($quoteRows as $meta){if($order->get_id()>0&&(!is_int($meta->id)||$meta->id<=0)){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}}
		}
		$selection=$record->to_array();if($selection['mode']!=='buy_now'||$selection['operation_uuid']!==$attempt){throw new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);}
		return self::buy_now_calculation_proof($calculation,$selection);
	}

	public function reserve( string $attempt, string $fingerprint, array $shape, array $checkout_data ): void {
		if ( ! $this->active || $this->record || $this->checkout_data !== null || 'woonuxt_create_buy_now_order' !== $this->name ) { $this->fail(); }
		$this->lifecycle->qualify_buy_now($this->name); $this->handler->assert_owned_scope();
		try {$copied=Cart_Session_Checkout_Input::copy($checkout_data);} catch(\Throwable $error) {$this->fail();}
		if (($copied['payment_method']??null)!=='stripe' || !is_array($copied['shipping_method']??null) || !array_is_list($copied['shipping_method']) || count($copied['shipping_method'])!==1 || !is_string($copied['shipping_method'][0])) {$this->fail();}
		foreach(['billing','shipping'] as $type){foreach($shape[$type]??[] as $field=>$value){if(($copied[$type.'_'.$field]??null)!==$value){$this->fail();}}}
		$this->checkout_data=$copied;
		$selection=$this->packlink_scope?->prepare($copied,$attempt)->to_array();
		if($selection===null){foreach($shape['rates']??[] as $rate){if(($rate[1]??null)==='packlink_shipping_method'){$this->fail();}}}
		$this->expected = $shape; $this->record = $this->storage->reserve_buy_now_attempt( $attempt, $fingerprint, self::buy_now_calculation_proof(self::digest($shape),$selection) );
	}
	public function frozen_checkout_input(): array {
		if (!$this->active || !$this->record || $this->checkout_data===null) {$this->fail();}
		return $this->checkout_data;
	}
	public function capture_order( $order, array $data ): void {
		if ( ! $this->protects_order() ) { $this->fail(); }
		if ( ! $this->active || $this->order || $this->checkout_data === null || $data !== $this->checkout_data || ! $order instanceof \WC_Order || 'WC_Order' !== get_class( $order ) || 0 !== $order->get_id()
			|| $this->order_shape( $order, array_keys( $this->expected['billing'] ), array_keys( $this->expected['shipping'] ) ) !== $this->expected ) { $this->fail(); }
		$this->order = $order; $this->store = $order->get_data_store();
		$this->lifecycle->qualify_checkout_pending_status();
		if ( ! in_array( $order->get_status( 'edit' ), [ '', 'pending' ], true ) || $order->is_paid() || $order->get_date_paid( 'edit' )
			|| '' !== $order->get_transaction_id( 'edit' ) || $order->get_meta( '_stripe_source_id', true, 'edit' ) || $order->get_meta( '_stripe_intent_id', true, 'edit' )
			|| 'pending' !== \apply_filters( 'woocommerce_default_order_status', 'pending' ) ) { $this->fail(); }
		if ( '' === $order->get_status( 'edit' ) ) {
			if ( [ 'from'=>'pending', 'to'=>'pending' ] !== $order->set_status( 'pending' ) ) { $this->fail(); }
		}
		$this->lifecycle->assert_checkout_pending_status_cohort();
		foreach ( [ '_woonuxt_buy_now_attempt'=>$this->record['owner'], '_woonuxt_buy_now_fingerprint'=>$this->record['fingerprint'], '_woonuxt_deferred_payment'=>'yes' ] as $key=>$value ) { $order->update_meta_data( $key, $value ); }
		$this->assert_order( $order, false );
	}
	public function saving( $order, $store ): void {
		if ( ! $this->protects_order() ) { $this->fail(); }
		if ( $order !== $this->order || $store !== $this->store || $this->saving || $this->save_started || ! $this->active ) { $this->fail(); }
		$this->assert_order( $order, false ); $this->save_started = true; $this->saving = true;
	}
	public function bind( $id, $order ): void {
		if ( ! $this->protects_order() ) { $this->fail(); }
		if ( $order !== $this->order || ! $this->saving || ! is_int( $id ) || $id <= 0 || $id !== $order->get_id() ) { $this->fail(); }
		$this->record = $this->storage->advance_buy_now_attempt( $this->record, $id, false );
	}
	public function saved( $order, $store ): void {
		if ( ! $this->protects_order() ) { $this->fail(); }
		if ( $order !== $this->order || $store !== $this->store || ! $this->saving || $this->record['order_id'] !== $order->get_id() ) { $this->fail(); }
		$this->assert_order( $order, false ); $this->saving = false; $this->saved = true;
	}
	private function assert_order( $order, bool $persisted ): void {
		$this->handler->assert_owned_scope();
		if ( ! $order instanceof \WC_Order || 'WC_Order' !== get_class( $order ) || (int)$order->get_customer_id( 'edit' ) !== (int)\get_current_user_id()
			|| 'stripe' !== $order->get_payment_method( 'edit' )
			|| ( 'complete' !== $this->record['phase'] && ( 'pending' !== $order->get_status( 'edit' ) || $order->is_paid() || $order->get_date_paid( 'edit' ) || '' !== $order->get_transaction_id( 'edit' ) || $order->get_meta( '_stripe_source_id', true, 'edit' ) || $order->get_meta( '_stripe_intent_id', true, 'edit' ) ) )
			|| ( 'complete' === $this->record['phase'] && ! in_array( $order->get_status( 'edit' ), [ 'pending', 'failed', 'on-hold', 'processing', 'completed', 'cancelled', 'refunded' ], true ) )
			|| 'yes' !== $order->get_meta( '_woonuxt_deferred_payment', true, 'edit' ) || $this->record['owner'] !== $order->get_meta( '_woonuxt_buy_now_attempt', true, 'edit' )
			|| $this->record['fingerprint'] !== $order->get_meta( '_woonuxt_buy_now_fingerprint', true, 'edit' ) ) { $this->fail(); }
		if ( $persisted ) {
			foreach ( [ '_woonuxt_deferred_payment', '_woonuxt_buy_now_attempt', '_woonuxt_buy_now_fingerprint' ] as $key ) {
				$rows = []; foreach ( $order->get_meta_data() as $m ) { if ( $m->key === $key ) { $rows[] = $m; } }
				if ( 1 !== count( $rows ) || ! is_int( $rows[0]->id ) || $rows[0]->id <= 0 ) { $this->fail(); }
			}
		}
		$keys = [ 'first_name','last_name','company','address_1','address_2','city','state','postcode','country','email','phone' ];
		$shape = $this->order_shape( $order, $keys, $keys );
		if ( ! hash_equals( $this->record['proof'], self::buy_now_receipt_proof( $order, $this->record['attempt'] ) ) ) { $this->fail(); }
	}
	/** Fresh datastore read bypasses the object cache and verifies persisted metadata/items. */
	public function read_order( array $record ): \WC_Order {
		$this->record = $record;
		if ( $record['order_id'] <= 0 ) { $this->fail(); }
		$this->lifecycle->qualify_buy_now( $this->name );
		$order = new \WC_Order( $record['order_id'] );
		if ( $order->get_id() !== $record['order_id'] || ! $order->get_order_key( 'edit' ) ) { $this->fail(); }
		$order->read_meta_data( true ); $this->assert_order( $order, true ); return $order;
	}
	public function finish_created( $id ): \WC_Order {
		if ( ! is_int( $id ) || ! $this->saved || $this->saving || ! $this->order || $id !== $this->record['order_id'] || $id !== $this->order->get_id() ) { $this->fail(); }
		$fresh = $this->read_order( $this->record );
		if ( $fresh->get_order_key( 'edit' ) !== $this->order->get_order_key( 'edit' ) ) { $this->fail(); }
		return $fresh;
	}
 public function assert_bound_order(int $id,\WC_Order $order): void {
  $this->lifecycle->qualify_buy_now($this->name);$this->handler->assert_owned_scope();
  if(!$this->active||!$this->record||!$this->saved||$this->saving||$order!==$this->order||$id<=0||$id!==$this->record['order_id']
   ||$id!==$order->get_id()||$order->get_data_store()!==$this->store||$this->storage->read_buy_now_attempt($this->record['attempt'])!==$this->record){$this->fail();}
  $this->assert_order($order,true);
 }
	public function complete( \WC_Order $order ): void {
		if ( $this->active || ! $this->record || $this->record['order_id'] !== $order->get_id() ) { $this->fail(); }
		$this->assert_order( $order, true ); $this->lifecycle->assert_buy_now_objects();
		if ( 'pending' === $this->record['phase'] ) { $this->handler->complete_buy_now_receipt( $this->record, $order ); }
		else { $this->handler->bind_buy_now_receipt( $order ); }
	}
}
