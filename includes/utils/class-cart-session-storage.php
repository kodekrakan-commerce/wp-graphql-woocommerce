<?php
/**
 * Authoritative storage for one independently admitted cart identity.
 *
 * Scope/transaction management belongs to the early database driver. This class
 * never activates that driver or publishes session caches. Dormant checkout
 * transfer primitives require future server-only caller authority; they are not
 * wired to credential admission, checkout, authentication or account creation.
 *
 * @package WPGraphQL\WooCommerce\Utils
 */

namespace WPGraphQL\WooCommerce\Utils;

use WLCommerce\Database\Owned_Scope_Driver;

final class Cart_Session_Storage {

	private $driver;
	private $handle;
	private $customer_id;
	private $table;
	private $user_id;
	private $state = 'new';
	private $failed = false;
	private $frozen_snapshot;
	private $transfer_record;
	private $transfer_source_id;
	private $options_table;
	private $creation_record;
	private $checkout_order_record;
	private $buy_now_busy = false;
	private $ordinary_checkout_busy = false;

	/** The caller must already have verified the credential and account binding. */
	public function __construct( $customer_id, $session_table, $bound_user_id = 0 ) {
		$this->driver = $GLOBALS['wpdb'] ?? null;
		if ( ! interface_exists( Owned_Scope_Driver::class )
			|| ! $this->driver instanceof Owned_Scope_Driver
			|| 1 !== Owned_Scope_Driver::CAPABILITY_VERSION
			|| 1 !== $this->driver::CAPABILITY_VERSION
			|| ! is_string( $customer_id ) || ! is_int( $bound_user_id ) || $bound_user_id < 0
			|| ! is_string( $session_table ) || ! $this->valid_identifier( $session_table )
			|| ! isset( $this->driver->prefix ) || $session_table !== $this->driver->prefix . 'woocommerce_sessions'
			|| ! defined( 'DB_NAME' ) || ! is_string( DB_NAME ) || '' === DB_NAME
			|| ( $bound_user_id > 0 ? (string) $bound_user_id !== $customer_id
				: ! preg_match( '/\A(?:[a-f0-9]{32}|t_[a-f0-9]{30})\z/D', $customer_id ) ) ) {
			$this->fail();
		}
		$this->customer_id = $customer_id;
		$this->table       = $session_table;
		$this->user_id     = $bound_user_id;
	}

	private function valid_identifier( $identifier ) {
		return strlen( $identifier ) <= 64 && 1 === preg_match( '/\A[a-zA-Z0-9_]+\z/D', $identifier );
	}

	private function fail() {
		$this->failed = true;
		throw new Cart_Session_Error( Cart_Session_Error::UNAVAILABLE );
	}

	private function assert_driver() {
		if ( ( $GLOBALS['wpdb'] ?? null ) !== $this->driver
			|| $this->table !== $this->driver->prefix . 'woocommerce_sessions'
			|| ( null !== $this->options_table && ( $this->options_table !== ( $this->driver->options ?? null )
				|| $this->options_table !== $this->driver->prefix . 'options' ) ) ) {
			$this->fail();
		}
	}

	/** Acquire BEFORE reading any persisted session or account data. */
	public function acquire( $timeout_seconds = 0 ) {
		if ( $this->failed || 'new' !== $this->state || ! is_int( $timeout_seconds )
			|| $timeout_seconds < 0 || $timeout_seconds > 5 ) {
			$this->fail();
		}
		try {
			$this->assert_driver();
			// Length-prefixing prevents ambiguous DB/table/identity tuple collisions.
			$parts = [ DB_NAME, $this->table, $this->customer_id ];
			$input = '';
			foreach ( $parts as $part ) {
				$input .= strlen( $part ) . ':' . $part;
			}
			$this->handle = $this->driver->begin_owned_scope( [ hash( 'sha256', $input ) ], $timeout_seconds );
			$this->state  = 'active';
			$this->assert_owned();
			$this->evict_session_cache();
		} catch ( \Throwable $error ) {
			$this->fail();
		}
	}

	/** Check the same driver, opaque handle and underlying ownership every time. */
	public function assert_owned() {
		if ( $this->failed || ! is_object( $this->handle )
			|| ! in_array( $this->state, [ 'active', 'sealed' ], true ) ) {
			$this->fail();
		}
		try {
			$this->assert_driver();
			$this->driver->assert_owned( $this->handle );
			$failure = $this->driver->get_failure_state( $this->handle );
			if ( ! isset( $failure['state'], $failure['failed'] ) || false !== $failure['failed']
				|| $this->state !== $failure['state'] ) {
				$this->fail();
			}
			$this->assert_driver();
		} catch ( \Throwable $error ) {
			$this->fail();
		}
	}

	private function assert_active() {
		$this->assert_owned();
		if ( 'active' !== $this->state ) {
			$this->fail();
		}
	}

	private function assert_data_access() {
		if ( ( null !== $this->checkout_order_record && $this->checkout_order_record->busy )
			|| ( null !== $this->creation_record && ! $this->creation_record->commit_acknowledged )
			|| ( null !== $this->transfer_source_id && 'committed' !== $this->transfer_record->phase ) ) {
			$this->fail();
		}
	}

	/** Cache deletion may return false for an absent key; the found flag decides. */
	private function evict_key( $key, $group ) {
		$this->assert_owned();
		wp_cache_delete( $key, $group );
		$this->assert_owned();
		$found = null;
		wp_cache_get( $key, $group, true, $found );
		$this->assert_owned();
		if ( false !== $found ) {
			$this->fail();
		}
	}

	private function evict_session_cache() {
		$this->assert_owned();
		if ( ! defined( 'WC_SESSION_CACHE_GROUP' ) || ! class_exists( '\WC_Cache_Helper' ) ) {
			$this->fail();
		}
		$key = \WC_Cache_Helper::get_cache_prefix( WC_SESSION_CACHE_GROUP ) . $this->customer_id;
		$this->assert_owned();
		$this->evict_key( $key, WC_SESSION_CACHE_GROUP );
	}

	/** Never consult or populate the WooCommerce session cache for a read. */
	public function read( $default_value = false ) {
		$this->assert_data_access();
		$this->assert_active();
		try {
			$sql = $this->driver->prepare( 'SELECT session_value FROM %i WHERE session_key = %s', $this->table, $this->customer_id );
			$this->assert_owned();
			if ( ! is_string( $sql ) || '' === $sql ) {
				$this->fail();
			}
			$value = $this->driver->get_var( $sql );
			$this->assert_owned();
			if ( ! empty( $this->driver->last_error ) || false === $value ) {
				$this->fail();
			}
			if ( null === $value ) {
				return $default_value;
			}
			if ( ! is_string( $value ) ) {
				$this->fail();
			}
			$data = @unserialize( $value, [ 'allowed_classes' => false ] ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
			if ( ! is_array( $data ) ) {
				$this->fail();
			}
			return $data;
		} catch ( \Throwable $error ) {
			$this->fail();
		}
	}

	private function checked_write( $query, array $arguments ) {
		$this->assert_data_access();
		$this->assert_active();
		try {
			$sql = $this->driver->prepare( $query, ...$arguments );
			$this->assert_owned();
			if ( ! is_string( $sql ) || '' === $sql ) {
				$this->fail();
			}
			$result = $this->driver->query( $sql );
			$this->assert_owned();
			if ( ! is_int( $result ) || $result < 0 || ! empty( $this->driver->last_error ) ) {
				$this->fail();
			}
			$this->evict_session_cache();
			return $result;
		} catch ( \Throwable $error ) {
			$this->fail();
		}
	}

	/** Returns affected rows only after persistence AND targeted eviction succeed. */
	public function write( array $data, $expiry ) {
		$this->assert_data_access();
		$this->assert_active();
		if ( ! is_int( $expiry ) || $expiry <= 0 ) {
			$this->fail();
		}
		try {
			$serialized = serialize( $data ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
			return $this->checked_write(
				'INSERT INTO %i (`session_key`, `session_value`, `session_expiry`) VALUES (%s, %s, %d) ON DUPLICATE KEY UPDATE `session_value` = VALUES(`session_value`), `session_expiry` = VALUES(`session_expiry`)',
				[ $this->table, $this->customer_id, $serialized, $expiry ]
			);
		} catch ( \Throwable $error ) {
			$this->fail();
		}
	}

	public function delete() {
		return $this->checked_write( 'DELETE FROM %i WHERE session_key = %s', [ $this->table, $this->customer_id ] );
	}

	public function update_timestamp( $timestamp ) {
		$this->assert_data_access();
		$this->assert_active();
		if ( ! is_int( $timestamp ) || $timestamp <= 0 ) {
			$this->fail();
		}
		return $this->checked_write( 'UPDATE %i SET session_expiry = %d WHERE session_key = %s', [ $this->table, $timestamp, $this->customer_id ] );
	}

	/**
	 * Call before NEW WC_Customer hydration. Qualified core caches: users, user_meta,
	 * userlogins, useremail, userslugs. WC_Customer has an empty WC_Data cache_group
	 * in the qualified source; there is no additional WC customer object cache.
	 * Existing customer objects and request-local GraphQL loaders must be discarded
	 * by the lifecycle owner. No group prefix or users-last-changed is invalidated.
	 */
	public function invalidate_account_caches() {
		$this->assert_data_access();
		$this->assert_active();
		if ( 0 === $this->user_id ) {
			return;
		}
		try {
			$users_table = $this->driver->users ?? null;
			if ( ! is_string( $users_table ) || ! $this->valid_identifier( $users_table ) ) {
				$this->fail();
			}
			// Capture only old alias names, never hydrate an account from this value.
			$old = wp_cache_get( $this->user_id, 'users' );
			$this->assert_owned();
			$sql = $this->driver->prepare( 'SELECT ID, user_login, user_email, user_nicename FROM %i WHERE ID = %d', $users_table, $this->user_id );
			$this->assert_owned();
			if ( ! is_string( $sql ) || '' === $sql ) {
				$this->fail();
			}
			$fresh = $this->driver->get_row( $sql );
			$this->assert_owned();
			if ( ! empty( $this->driver->last_error ) || ! is_object( $fresh )
				|| ! isset( $fresh->ID ) || (string) $this->user_id !== (string) $fresh->ID ) {
				$this->fail();
			}
			foreach ( [ 'user_login' => 'userlogins', 'user_email' => 'useremail', 'user_nicename' => 'userslugs' ] as $property => $group ) {
				if ( ! isset( $fresh->$property ) || ! is_string( $fresh->$property ) ) {
					$this->fail();
				}
				if ( '' !== $fresh->$property ) {
					$this->evict_key( $fresh->$property, $group );
				}
				if ( is_object( $old ) && isset( $old->ID, $old->$property )
					&& (string) $old->ID === (string) $this->user_id && is_string( $old->$property )
					&& '' !== $old->$property && $old->$property !== $fresh->$property ) {
					$alias_id = wp_cache_get( $old->$property, $group );
					$this->assert_owned();
					if ( (string) $alias_id === (string) $this->user_id ) {
						$this->evict_key( $old->$property, $group );
					}
				}
			}
			$this->evict_key( $this->user_id, 'users' );
			$this->evict_key( $this->user_id, 'user_meta' );
		} catch ( \Throwable $error ) {
			$this->fail();
		}
	}

	public function seal() {
		if ( null !== $this->checkout_order_record && $this->checkout_order_record->busy ) { $this->fail(); }
		if ( null !== $this->transfer_source_id && 'pending' === $this->transfer_record->phase ) {
			$this->fail();
		}
		$this->assert_active();
		try {
			$this->driver->seal_owned_scope( $this->handle );
			$this->state = 'sealed';
			$this->assert_owned();
		} catch ( \Throwable $error ) {
			$this->fail();
		}
	}

	public function release() {
		$this->assert_owned();
		if ( 'sealed' !== $this->state ) {
			$this->fail();
		}
		try {
			$this->driver->release_owned_scope( $this->handle );
			$this->assert_driver();
			$this->state = 'released';
		} catch ( \Throwable $error ) {
			$this->fail();
		}
	}

	/** Pure delivery check: no probes, SQL or reacquisition after a clean release. */
	public function assert_response_available() {
		if ( $this->failed || ! is_object( $this->handle )
			|| ! in_array( $this->state, [ 'active', 'sealed', 'released' ], true ) ) {
			$this->fail();
		}
		try {
			$this->assert_driver();
			$failure = $this->driver->get_failure_state( $this->handle );
			$this->assert_driver();
			if ( ! isset( $failure['state'], $failure['failed'] ) || false !== $failure['failed']
				|| $this->state !== $failure['state'] ) {
				$this->fail();
			}
		} catch ( \Throwable $error ) {
			$this->fail();
		}
	}

	/** Failure cleanup uses only the captured opaque handle, never another scope. */
	public function abort() {
		if ( in_array( $this->state, [ 'released', 'aborted', 'retired' ], true ) ) {
			return;
		}
		try {
			if ( ! is_object( $this->handle ) ) {
				$this->fail();
			}
			// Cleanup authority is the captured driver + opaque handle, even if
			// another global wpdb displaced it. Never call the replacement driver
			// or demand active ownership to clean up the original failed scope.
			$this->driver->abort_owned_scope( $this->handle );
			$this->failed = true;
			$this->state  = 'aborted';
		} catch ( \Throwable $error ) {
			$this->fail();
		}
	}

	/** Passive evidence only: never assert live ownership or touch a connection. */
	public function has_aborted_owned_scope(): bool {
		if ( 'aborted' !== $this->state || ! $this->failed || ! is_object( $this->handle )
			|| ! $this->driver instanceof Owned_Scope_Driver ) { return false; }
		try {
			$failure = $this->driver->get_failure_state( $this->handle );
			return 'failed' === ( $failure['state'] ?? null ) && true === ( $failure['failed'] ?? null );
		} catch ( \Throwable $error ) { return false; }
	}

	/** Trusted-caller storage primitive, dormant until T2 supplies one-use authority. */
	private function tuple_hash( $identity ) {
		$input = '';
		foreach ( [ DB_NAME, $this->table, $identity ] as $part ) {
			$input .= strlen( $part ) . ':' . $part;
		}
		return hash( 'sha256', $input );
	}

	private function pin_options_table( $table ) {
		$this->assert_active();
		if ( ! is_string( $table ) || ! $this->valid_identifier( $table )
			|| $table !== ( $this->driver->options ?? null ) || $table !== $this->driver->prefix . 'options' ) {
			$this->fail();
		}
		$this->options_table = $table;
		$this->assert_driver();
	}

	private function transfer_read( $format, array $arguments, $method ) {
		$this->assert_active();
		$sql = $arguments ? $this->driver->prepare( $format, ...$arguments ) : $format;
		$this->assert_owned();
		if ( ! is_string( $sql ) || '' === $sql ) {
			$this->fail();
		}
		$result = $this->driver->$method( $sql );
		$this->assert_owned();
		if ( false === $result || ! empty( $this->driver->last_error ) ) {
			$this->fail();
		}
		return $result;
	}

	private function raw_session_snapshot( $identity ) {
		$row = $this->transfer_read( 'SELECT session_value, session_expiry FROM %i WHERE session_key = %s',
			[ $this->table, $identity ], 'get_row' );
		if ( null === $row ) {
			return null;
		}
		if ( ! is_object( $row ) || ! isset( $row->session_value, $row->session_expiry ) || ! is_string( $row->session_value )
			|| ! ( is_int( $row->session_expiry ) || is_string( $row->session_expiry ) )
			|| ! preg_match( '/\A[1-9][0-9]*\z/D', (string) $row->session_expiry )
			|| (string) (int) $row->session_expiry !== (string) $row->session_expiry ) {
			$this->fail();
		}
		return [ 'bytes' => $row->session_value, 'expiry' => (int) $row->session_expiry ];
	}

	/** Direct ledger read under the admitted guest lock; does not change ordinary read(). */
	public function read_retirement_marker( $options_table ) {
		try {
			$this->assert_active();
			if ( 0 !== $this->user_id ) {
				$this->fail();
			}
			$this->pin_options_table( $options_table );
			$source = $this->tuple_hash( $this->customer_id );
			$value = $this->transfer_read( 'SELECT option_value FROM %i WHERE option_name = %s',
				[ $this->options_table, 'wl_cart_retired_v1_' . $source ], 'get_var' );
			if ( null === $value ) {
				return false;
			}
			if ( ! is_string( $value ) ) {
				$this->fail();
			}
			$marker = json_decode( $value, true, 8, JSON_THROW_ON_ERROR );
			if (is_array($marker) && ($marker['kind'] ?? null)==='login_guest_retirement') {
				if (array_keys($marker)!==['schema','kind','source_tuple_sha256','destination_tuple_sha256','claim_sha256'] || $marker['schema']!==1 || $marker['source_tuple_sha256']!==$source
					|| !is_string($marker['destination_tuple_sha256']) || !preg_match('/\A[a-f0-9]{64}\z/D',$marker['destination_tuple_sha256']) || !is_string($marker['claim_sha256']) || !preg_match('/\A[a-f0-9]{64}\z/D',$marker['claim_sha256'])
					|| json_encode($marker,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES)!==$value) { $this->fail(); }
				return true;
			}
			if ( ! is_array( $marker ) || array_keys( $marker ) !== [ 'schema', 'kind', 'source_tuple_sha256', 'destination_tuple_sha256', 'operation_uuid' ]
				|| 1 !== $marker['schema'] || 'checkout_guest_retirement' !== $marker['kind']
				|| $source !== $marker['source_tuple_sha256'] || ! is_string( $marker['destination_tuple_sha256'] )
				|| ! preg_match( '/\A[a-f0-9]{64}\z/D', $marker['destination_tuple_sha256'] )
				|| ! is_string( $marker['operation_uuid'] ) || ! preg_match( '/\A[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}\z/D', $marker['operation_uuid'] )
				|| json_encode( $marker, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES ) !== $value ) {
				$this->fail();
			}
			return true; // Presence denies future guest admission; never authenticates anyone.
		} catch ( \Throwable $error ) {
			$this->transfer_failure();
		}
	}

	private function creation_marker_value( $identity ) {
		return $this->transfer_read( 'SELECT option_value FROM %i WHERE option_name = %s',
			[ $this->options_table, 'wl_checkout_creation_v1_' . $this->tuple_hash( $identity ) ], 'get_var' );
	}

	private function validate_creation_marker( $value, $identity ) {
		if ( ! is_string( $value ) ) { $this->fail(); }
		$marker = json_decode( $value, true, 8, JSON_THROW_ON_ERROR );
		if ( ! is_array( $marker ) || array_keys( $marker ) !== [ 'schema', 'kind', 'source_tuple_sha256', 'operation_uuid' ]
			|| 1 !== $marker['schema'] || 'checkout_creation_attempt' !== $marker['kind']
			|| $this->tuple_hash( $identity ) !== $marker['source_tuple_sha256'] || ! is_string( $marker['operation_uuid'] )
			|| ! preg_match( '/\A[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}\z/D', $marker['operation_uuid'] )
			|| json_encode( $marker, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES ) !== $value ) {
			$this->fail();
		}
		return $marker;
	}

	/** Presence burns the guest attempt; a marker never grants authentication or resumption. */
	public function read_creation_marker( $options_table ) {
		try {
			$this->assert_active();
			if ( 0 !== $this->user_id ) { $this->fail(); }
			$this->pin_options_table( $options_table );
			$value = $this->creation_marker_value( $this->customer_id );
			if ( null === $value ) { return false; }
			$this->validate_creation_marker( $value, $this->customer_id );
			return true;
		} catch ( \Throwable $error ) {
			$this->transfer_failure();
		}
	}

	private function checkout_order_bytes( $state, $order_id ) {
		return json_encode( [ 'schema' => 1, 'kind' => 'checkout_order_attempt',
			'destination_tuple_sha256' => $this->tuple_hash( $this->customer_id ),
			'operation_uuid' => $this->creation_record->uuid, 'state' => $state, 'order_id' => $order_id ],
			JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES );
	}

	/** Canonical fixed-row fence, read before authenticated session/account hydration. */
	public function read_checkout_order_attempt( $options_table ) {
		try {
			$this->assert_active();
			if ( $this->user_id <= 0 ) { $this->fail(); }
			$this->pin_options_table( $options_table );
			$row = $this->transfer_read( 'SELECT option_value, autoload FROM %i WHERE option_name = %s',
				[ $this->options_table, 'wl_checkout_order_v1_' . $this->tuple_hash( $this->customer_id ) ], 'get_row' );
			if ( null === $row ) { return false; }
			if ( ! is_object( $row ) || ! isset( $row->option_value, $row->autoload ) || 'no' !== $row->autoload ) { $this->fail(); }
			$value = $row->option_value;
			if ( ! is_string( $value ) ) { $this->fail(); }
			$marker = json_decode( $value, true, 8, JSON_THROW_ON_ERROR );
			if ( ! is_array( $marker ) || array_keys( $marker ) !== [ 'schema', 'kind', 'destination_tuple_sha256', 'operation_uuid', 'state', 'order_id' ]
				|| 1 !== $marker['schema'] || 'checkout_order_attempt' !== $marker['kind']
				|| $this->tuple_hash( $this->customer_id ) !== $marker['destination_tuple_sha256']
				|| ! is_string( $marker['operation_uuid'] ) || ! preg_match( '/\A[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}\z/D', $marker['operation_uuid'] )
				|| ! in_array( $marker['state'], [ 'pending', 'complete' ], true ) || ! is_int( $marker['order_id'] )
				|| $marker['order_id'] < 0 || ( 'complete' === $marker['state'] && 0 === $marker['order_id'] )
				|| json_encode( $marker, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES ) !== $value ) { $this->fail(); }
			return $marker;
		} catch ( \Throwable $error ) { $this->transfer_failure(); }
	}

	private function assert_checkout_order_authority( $expected ) {
		$this->assert_active();
		if ( null === $this->creation_record || ! $this->creation_record->commit_acknowledged
			|| null === $this->transfer_source_id || 'committed' !== $this->transfer_record->phase
			|| null === $this->checkout_order_record
			|| $expected !== $this->checkout_order_record->order_id || $this->checkout_order_record->complete ) { $this->fail(); }
		$this->assert_creation_reservation( $this->transfer_source_id );
		$marker = $this->read_checkout_order_attempt( $this->options_table );
		if ( ! is_array( $marker ) || $this->checkout_order_bytes( 'pending', $expected ) !== json_encode( $marker, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES ) ) { $this->fail(); }
		$this->qualify_transfer_tables();
	}

	private function checkout_order_cas( $before, $after ) {
		$this->transfer_command( 'UPDATE %i SET option_value = %s WHERE option_name = %s AND BINARY option_value = BINARY %s AND autoload = %s',
			[ $this->options_table, $after, 'wl_checkout_order_v1_' . $this->tuple_hash( $this->customer_id ), $before, 'no' ], 1 );
	}

	/** Same original creation-backed destination facade only; never resume from row ID. */
	public function bind_checkout_order( int $order_id ) {
		try {
			if ( null === $this->checkout_order_record || $this->checkout_order_record->busy ) { $this->fail(); }
			$this->checkout_order_record->busy = true;
			$this->assert_checkout_order_authority( 0 );
			if ( $order_id <= 0 ) { $this->fail(); }
			$this->checkout_order_record->busy = true;
			$this->transfer_command( 'START TRANSACTION', [], 0 );
			$this->checkout_order_cas( $this->checkout_order_bytes( 'pending', 0 ), $this->checkout_order_bytes( 'pending', $order_id ) );
			$this->transfer_command( 'COMMIT', [], 0 );
			$this->checkout_order_record->order_id = $order_id; $this->checkout_order_record->busy = false;
		} catch ( \Throwable $error ) { $this->transfer_failure(); }
	}

	/** Final empty destination session and completion fence commit atomically. */
	public function complete_checkout_order( array $final_data, int $expiry ) {
		try {
			if ( null === $this->checkout_order_record || $this->checkout_order_record->busy ) { $this->fail(); }
			$this->checkout_order_record->busy = true;
			$id = $this->checkout_order_record->order_id ?? 0;
			$this->assert_checkout_order_authority( $id );
			if ( $id <= 0 || $expiry <= 0 || ! empty( $final_data['cart'] ) || ! empty( $final_data['order_awaiting_payment'] )
				|| ! empty( $final_data['reload_checkout'] ) ) { $this->fail(); }
			$this->checkout_order_record->busy = true;
			$this->transfer_command( 'START TRANSACTION', [], 0 );
			$this->transfer_command( 'UPDATE %i SET session_value = %s, session_expiry = %d WHERE session_key = %s',
				[ $this->table, serialize( $final_data ), $expiry, $this->customer_id ], 1 );
			$this->checkout_order_cas( $this->checkout_order_bytes( 'pending', $id ), $this->checkout_order_bytes( 'complete', $id ) );
			$this->transfer_command( 'COMMIT', [], 0 );
			$this->checkout_order_record->complete = true; $this->checkout_order_record->busy = false;
			$this->evict_session_cache();
		} catch ( \Throwable $error ) { $this->transfer_failure(); }
	}

	/** Distinct ordinary owner fence: never account-creation or buy-now authority. */
	private function ordinary_checkout_key(): string { return 'wl_ordinary_checkout_v1_'.hash('sha256',$this->tuple_hash($this->customer_id).':'.$this->user_id); }
	public function read_ordinary_checkout_attempt(): array|false {
		try {
			$this->assert_active(); $this->pin_options_table($this->driver->options); $key=$this->ordinary_checkout_key();
			$row=$this->transfer_read('SELECT option_value, autoload FROM %i WHERE option_name = %s',[$this->options_table,$key],'get_row');
			if ($row===null) { return false; }
			if (!is_object($row) || !is_string($row->option_value ?? null) || ($row->autoload ?? null)!=='no') { $this->fail(); }
			$r=json_decode($row->option_value,true,16,JSON_THROW_ON_ERROR);
			if (!is_array($r) || !in_array($r['schema']??null,[1,2],true)
                || array_keys($r)!==array_merge(['schema','kind','owner','operation_uuid','fingerprint','phase','order_id','proof'],($r['schema']??null)===2?['input_sha256','cart_identity_sha256']:[])
                || ($r['schema']===2&&(!is_string($r['input_sha256'])||!preg_match('/\A[a-f0-9]{64}\z/D',$r['input_sha256'])||!is_string($r['cart_identity_sha256'])||!preg_match('/\A[a-f0-9]{64}\z/D',$r['cart_identity_sha256']))) || $r['kind']!=='ordinary_checkout' || $r['owner']!==$key
				|| !is_string($r['operation_uuid']) || !preg_match('/\A[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}\z/D',$r['operation_uuid'])
				|| !is_string($r['fingerprint']) || !preg_match('/\A[a-f0-9]{64}\z/D',$r['fingerprint'])
				|| !is_string($r['proof']) || !preg_match('/\A[a-f0-9]{64}\z/D',$r['proof'])
				|| ($r['schema']===2&&$r['fingerprint']!==Cart_Session_Checkout_Identity::fingerprint($r['proof'],$r['input_sha256'],$r['cart_identity_sha256']))
                || !in_array($r['phase'],['pending','complete'],true) || !is_int($r['order_id']) || $r['order_id']<0 || ($r['phase']==='complete' && $r['order_id']===0)
				|| json_encode($r,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES)!==$row->option_value) { $this->fail(); }
			return $r;
		} catch (\Throwable $error) { $this->transfer_failure(); }
	}
	/** Exact original-lock session observation; no native cart hydration or pricing. */
    public function ordinary_recovery_snapshot(array $record): array {
        try {
            if (($record['phase']??null)!=='pending'||$this->read_ordinary_checkout_attempt()!==$record) {$this->fail();}
            $snapshot=$this->raw_session_snapshot($this->customer_id);
            if ($snapshot===null||strlen($snapshot['bytes'])>1048576) {$this->fail();}
            $data=@unserialize($snapshot['bytes'],['allowed_classes'=>false]);
            if (!is_array($data)) {$this->fail();}
            return ['snapshot'=>$snapshot,'data'=>$data];
        } catch (\Throwable $error) {$this->transfer_failure();}
    }
	/** Called only after admitted new-cart proof; a pending row can never be replaced. */
	public function reserve_ordinary_checkout(string $uuid,string $fingerprint,string $proof,array $data,string $input_sha256,string $cart_identity_sha256): array {
		try {
			if ($this->ordinary_checkout_busy || $this->buy_now_busy || empty($data['cart']) || !empty($data['order_awaiting_payment']) || !empty($data['store_api_draft_order'])
				|| !preg_match('/\A[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}\z/D',$uuid)
				|| !preg_match('/\A[a-f0-9]{64}\z/D',$fingerprint) || !preg_match('/\A[a-f0-9]{64}\z/D',$proof)
                || !preg_match('/\A[a-f0-9]{64}\z/D',$input_sha256) || !preg_match('/\A[a-f0-9]{64}\z/D',$cart_identity_sha256)
                || $fingerprint!==Cart_Session_Checkout_Identity::fingerprint($proof,$input_sha256,$cart_identity_sha256)) { $this->fail(); }
			$before=$this->read_ordinary_checkout_attempt(); if ($before && ($before['phase']!=='complete' || $before['operation_uuid']===$uuid)) { $this->fail(); }
			if ($this->user_id===0 && ($this->read_retirement_marker($this->driver->options) || $this->read_creation_marker($this->driver->options))) { $this->fail(); }
			$this->ordinary_checkout_busy=true; $this->qualify_transfer_tables();
			$r=['schema'=>2,'kind'=>'ordinary_checkout','owner'=>$this->ordinary_checkout_key(),'operation_uuid'=>$uuid,'fingerprint'=>$fingerprint,'phase'=>'pending','order_id'=>0,'proof'=>$proof,'input_sha256'=>$input_sha256,'cart_identity_sha256'=>$cart_identity_sha256];
			$this->transfer_command('START TRANSACTION',[],0); $bytes=json_encode($r,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
			if (!$before) { $this->transfer_command('INSERT INTO %i (`option_name`, `option_value`, `autoload`) VALUES (%s, %s, %s)',[$this->options_table,$r['owner'],$bytes,'no'],1); }
			else { $this->transfer_command('UPDATE %i SET option_value = %s WHERE option_name = %s AND BINARY option_value = BINARY %s AND autoload = %s',[$this->options_table,$bytes,$r['owner'],json_encode($before,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES),'no'],1); }
			$this->transfer_command('COMMIT',[],0); $this->ordinary_checkout_busy=false;
			if ($this->read_ordinary_checkout_attempt()!==$r) { $this->fail(); } $this->evict_key($r['owner'],'options'); return $r;
		} catch (\Throwable $error) { $this->transfer_failure(); }
	}
	/** Native first-save binding; completion and exact final cart/receipt are one commit. */
	public function advance_ordinary_checkout(array $before,int $id,bool $complete,?array $data=null,int $expiry=0): array {
		try {
			if ($this->ordinary_checkout_busy || $this->buy_now_busy || $id<=0 || ($before['phase'] ?? null)!=='pending' || $this->read_ordinary_checkout_attempt()!==$before
				|| ($complete ? $id!==$before['order_id'] : $before['order_id']!==0)
				|| ($complete && ($data===null || $expiry<=0 || !empty($data['cart']) || !empty($data['order_awaiting_payment']) || !empty($data['reload_checkout'])))) { $this->fail(); }
			$this->ordinary_checkout_busy=true; $this->qualify_transfer_tables(); $after=$before; $after['order_id']=$id; $after['phase']=$complete?'complete':'pending';
			$this->transfer_command('START TRANSACTION',[],0);
			if ($complete) { $this->checked_write('INSERT INTO %i (session_key, session_value, session_expiry) VALUES (%s, %s, %d) ON DUPLICATE KEY UPDATE session_value = VALUES(session_value), session_expiry = VALUES(session_expiry)',[$this->table,$this->customer_id,serialize($data),$expiry]); }
			$this->transfer_command('UPDATE %i SET option_value = %s WHERE option_name = %s AND BINARY option_value = BINARY %s AND autoload = %s',[$this->options_table,json_encode($after,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES),$before['owner'],json_encode($before,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES),'no'],1);
			$this->transfer_command('COMMIT',[],0); $this->ordinary_checkout_busy=false;
			if ($this->read_ordinary_checkout_attempt()!==$after) { $this->fail(); }
			if ($complete) {
				if ($this->raw_session_snapshot($this->customer_id)!==['bytes'=>serialize($data),'expiry'=>$expiry]) { $this->fail(); }
				$this->evict_session_cache();
			}
			$this->evict_key($after['owner'],'options'); return $after;
		} catch (\Throwable $error) { $this->transfer_failure(); }
	}

	private function buy_now_index_key(): string { return 'wl_buy_now_owner_v1_' . hash('sha256',$this->tuple_hash($this->customer_id).':'.$this->user_id); }
	private function require_login_claim_cutover(int $site): void {
		$this->pin_options_table($this->driver->options);
		$value=$this->transfer_read('SELECT option_value FROM %i WHERE option_name = %s',[$this->options_table,'wl_login_claim_buy_now_cutover_v1'],'get_var');
		$pin=defined('WOOGRAPHQL_LOGIN_CLAIM_CUTOVER_SHA256') ? WOOGRAPHQL_LOGIN_CLAIM_CUTOVER_SHA256 : null;
		if (!is_string($value) || !is_string($pin) || !preg_match('/\A[a-f0-9]{64}\z/D',$pin) || !hash_equals($pin,hash('sha256',$value))) { $this->fail(); }
		$r=json_decode($value,true,8,JSON_THROW_ON_ERROR);
		if (!is_array($r) || array_keys($r)!==['schema','kind','site','inventory_sha256','ready'] || $r['schema']!==1 || $r['kind']!=='login_claim_buy_now_cutover'
			|| $r['site']!==$site || $r['ready']!==true || !is_string($r['inventory_sha256']) || !preg_match('/\A[a-f0-9]{64}\z/D',$r['inventory_sha256']) || json_encode($r,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES)!==$value) { $this->fail(); }
	}
	private function read_buy_now_index(): array {
		$this->pin_options_table($this->driver->options); $key=$this->buy_now_index_key();
		$row=$this->transfer_read('SELECT option_value, autoload FROM %i WHERE option_name = %s',[$this->options_table,$key],'get_row');
		if ($row===null) { return [null,[]]; }
		if (!is_object($row) || !is_string($row->option_value ?? null) || ($row->autoload ?? null)!=='no') { $this->fail(); }
		$r=json_decode($row->option_value,true,16,JSON_THROW_ON_ERROR);
		if (!is_array($r) || array_keys($r)!==['schema','kind','owner','entries'] || $r['schema']!==1 || $r['kind']!=='buy_now_owner' || $r['owner']!==$key
			|| !is_array($r['entries']) || count($r['entries'])>10 || json_encode($r,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES)!==$row->option_value) { $this->fail(); }
		foreach ($r['entries'] as $canonical=>$entry) {
			if (!is_array($entry) || array_keys($entry)!==['attempt','phase','order_id'] || !is_string($entry['attempt']) || $canonical!==$this->buy_now_key($entry['attempt'])
				|| !in_array($entry['phase'],['pending','complete'],true) || !is_int($entry['order_id']) || $entry['order_id']<0 || ($entry['phase']==='complete' && $entry['order_id']===0)) { $this->fail(); }
		}
		return [$row->option_value,$r['entries']];
	}
	private function update_buy_now_index(?string $before,array $entries): void {
		$key=$this->buy_now_index_key(); $value=json_encode(['schema'=>1,'kind'=>'buy_now_owner','owner'=>$key,'entries'=>$entries],JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
		if ($before===null) { $this->transfer_command('INSERT INTO %i (`option_name`, `option_value`, `autoload`) VALUES (%s, %s, %s)',[$this->options_table,$key,$value,'no'],1); }
		elseif ($before!==$value) { $this->transfer_command('UPDATE %i SET option_value = %s WHERE option_name = %s AND BINARY option_value = BINARY %s AND autoload = %s',[$this->options_table,$value,$key,$before,'no'],1); }
	}
	/** Durable per-owner UUID fence; the existing session lock serializes every phase. */
	private function buy_now_key( string $attempt ): string {
		if ( ! preg_match( '/\A[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}\z/D', $attempt ) ) { $this->fail(); }
		return 'wl_buy_now_v1_' . hash( 'sha256', $this->tuple_hash( $this->customer_id ) . ':' . $this->user_id . ':' . $attempt );
	}
	public function read_buy_now_attempt( string $attempt ): array|false {
		try {
			$this->pin_options_table( $this->driver->options );
			$key = $this->buy_now_key( $attempt );
			$row = $this->transfer_read( 'SELECT option_value, autoload FROM %i WHERE option_name = %s', [ $this->options_table, $key ], 'get_row' );
			if (null===$row) { [, $entries]=$this->read_buy_now_index(); if (isset($entries[$key])) { $this->fail(); } return false; }
			if ( ! is_object( $row ) || ! isset( $row->option_value, $row->autoload ) || 'no' !== $row->autoload || ! is_string( $row->option_value ) ) { $this->fail(); }
			$r = json_decode( $row->option_value, true, 16, JSON_THROW_ON_ERROR );
			if ( ! is_array( $r ) || array_keys( $r ) !== [ 'schema', 'kind', 'owner', 'attempt', 'fingerprint', 'phase', 'order_id', 'proof' ]
				|| 1 !== $r['schema'] || 'buy_now' !== $r['kind'] || $key !== $r['owner'] || $attempt !== $r['attempt']
				|| ! is_string( $r['fingerprint'] ) || ! preg_match( '/\A[a-f0-9]{64}\z/D', $r['fingerprint'] )
				|| ! in_array( $r['phase'], [ 'pending', 'complete' ], true ) || ! is_int( $r['order_id'] ) || $r['order_id'] < 0
				|| ( 'complete' === $r['phase'] && 0 === $r['order_id'] ) || ! is_string( $r['proof'] ) || ! preg_match( '/\A[a-f0-9]{64}\z/D', $r['proof'] )
				|| json_encode( $r, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES ) !== $row->option_value ) { $this->fail(); }
			$this->require_login_claim_cutover((int)get_current_blog_id());
			[, $entries]=$this->read_buy_now_index();
			if (($entries[$key] ?? null)!==['attempt'=>$r['attempt'],'phase'=>$r['phase'],'order_id'=>$r['order_id']]) { $this->fail(); }
			return $r;
		} catch ( \Throwable $error ) { $this->transfer_failure(); }
	}
	public function reserve_buy_now_attempt( string $attempt, string $fingerprint, string $proof ): array {
		try {
			if ( $this->buy_now_busy || $this->ordinary_checkout_busy || false !== $this->read_buy_now_attempt( $attempt ) || ! preg_match( '/\A[a-f0-9]{64}\z/D', $fingerprint ) || ! preg_match( '/\A[a-f0-9]{64}\z/D', $proof ) ) { $this->fail(); }
			$this->require_login_claim_cutover((int)get_current_blog_id());
			[$index_before,$entries]=$this->read_buy_now_index(); if (count($entries)>=10) { $this->fail(); }
			if ($this->user_id===0 && ($this->read_retirement_marker($this->driver->options) || $this->read_creation_marker($this->driver->options))) { $this->fail(); }
			$this->buy_now_busy = true; $this->qualify_transfer_tables();
			$r = [ 'schema'=>1, 'kind'=>'buy_now', 'owner'=>$this->buy_now_key( $attempt ), 'attempt'=>$attempt, 'fingerprint'=>$fingerprint, 'phase'=>'pending', 'order_id'=>0, 'proof'=>$proof ];
			$this->transfer_command( 'START TRANSACTION', [], 0 );
			$this->transfer_command( 'INSERT INTO %i (`option_name`, `option_value`, `autoload`) VALUES (%s, %s, %s)', [ $this->options_table, $r['owner'], json_encode( $r, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES ), 'no' ], 1 );
			$entries[$r['owner']]=['attempt'=>$r['attempt'],'phase'=>$r['phase'],'order_id'=>$r['order_id']]; $this->update_buy_now_index($index_before,$entries);
			$this->transfer_command( 'COMMIT', [], 0 ); $this->buy_now_busy = false;
			if ( $r !== $this->read_buy_now_attempt( $attempt ) ) { $this->fail(); }
			$this->evict_key($r['owner'],'options'); $this->evict_key($this->buy_now_index_key(),'options');
			return $r;
		} catch ( \Throwable $error ) { $this->transfer_failure(); }
	}
	/** Bind only a pending unbound fence. Complete and receipt writes share one commit. */
	public function advance_buy_now_attempt( array $before, int $id, bool $complete, ?array $data = null, int $expiry = 0 ): array {
		try {
			if ( $this->buy_now_busy || $this->ordinary_checkout_busy || $id <= 0 || 'pending' !== ( $before['phase'] ?? null ) || $before !== $this->read_buy_now_attempt( $before['attempt'] )
				|| ( $complete ? $id !== $before['order_id'] : 0 !== $before['order_id'] ) || ( $complete && ( null === $data || $expiry <= 0 ) ) ) { $this->fail(); }
			[$index_before,$entries]=$this->read_buy_now_index();
			$this->buy_now_busy = true; $this->qualify_transfer_tables();
			$after = $before; $after['order_id'] = $id; $after['phase'] = $complete ? 'complete' : 'pending';
			$this->transfer_command( 'START TRANSACTION', [], 0 );
			if ( $complete ) {
				$this->checked_write( 'INSERT INTO %i (session_key, session_value, session_expiry) VALUES (%s, %s, %d) ON DUPLICATE KEY UPDATE session_value = VALUES(session_value), session_expiry = VALUES(session_expiry)', [ $this->table, $this->customer_id, serialize( $data ), $expiry ] );
			}
			$this->transfer_command( 'UPDATE %i SET option_value = %s WHERE option_name = %s AND BINARY option_value = BINARY %s AND autoload = %s', [ $this->options_table, json_encode( $after, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES ), $before['owner'], json_encode( $before, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES ), 'no' ], 1 );
			$entries[$after['owner']]=['attempt'=>$after['attempt'],'phase'=>$after['phase'],'order_id'=>$after['order_id']]; $this->update_buy_now_index($index_before,$entries);
			$this->transfer_command( 'COMMIT', [], 0 ); $this->buy_now_busy = false;
			if ( $after !== $this->read_buy_now_attempt( $before['attempt'] ) ) { $this->fail(); }
			if ( $complete ) { $this->evict_session_cache(); }
			$this->evict_key($after['owner'],'options'); $this->evict_key($this->buy_now_index_key(),'options');
			return $after;
		} catch ( \Throwable $error ) { $this->transfer_failure(); }
	}

	private static function login_claim_key(string $token): string {
		if (!preg_match('/\A[A-Za-z0-9_-]{43}\z/D',$token) || rtrim(strtr(base64_encode(base64_decode(strtr($token,'-_','+/').'=',true) ?: ''),'+/','-_'),'=')!==$token) { throw new Cart_Session_Error(Cart_Session_Error::INVALID); }
		return 'wl_guest_cart_claim_v1_'.hash('sha256',$token);
	}
	private function read_login_claim(string $token,int $site): array {
		$this->pin_options_table($this->driver->options);
		$key=self::login_claim_key($token); $row=$this->transfer_read('SELECT option_value, autoload FROM %i WHERE option_name = %s',[$this->options_table,$key],'get_row');
		if (!is_object($row) || !is_string($row->option_value ?? null) || ($row->autoload ?? null)!=='no') { throw new Cart_Session_Error(Cart_Session_Error::INVALID); }
		$r=json_decode($row->option_value,true,16,JSON_THROW_ON_ERROR);
		if (!is_array($r) || array_keys($r)!==['schema','kind','source','source_tuple_sha256','site','snapshot_sha256','credential_expiry','revision','created','expires','phase','destination']
			|| $r['schema']!==1 || $r['kind']!=='guest_login_claim' || !is_string($r['source']) || !preg_match('/\A(?:[a-f0-9]{32}|t_[a-f0-9]{30})\z/D',$r['source'])
			|| $r['source_tuple_sha256']!==$this->tuple_hash($r['source']) || $r['site']!==$site || !is_string($r['snapshot_sha256']) || !preg_match('/\A[a-f0-9]{64}\z/D',$r['snapshot_sha256'])
			|| !is_int($r['credential_expiry']) || !is_int($r['created']) || !is_int($r['expires']) || $r['expires']>$r['credential_expiry'] || $r['expires']-$r['created']>600 || $r['expires']<=$r['created']
			|| !is_string($r['revision']) || Cart_Session_Login_Claim::revision($r['revision'])!==$r['revision'] || !in_array($r['phase'],['prepared','claimed'],true)
			|| ($r['phase']==='prepared' ? $r['destination']!==null : (!is_string($r['destination']) || !preg_match('/\A[a-f0-9]{64}\z/D',$r['destination'])))
			|| json_encode($r,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES)!==$row->option_value) { $this->fail(); }
		return [$r,$row->option_value];
	}
	/** Capability discovery under its own checked lock; then reread under both cart locks. */
	public static function inspect_login_claim(string $token,string $revision,int $site): array {
		$key=self::login_claim_key($token); $db=$GLOBALS['wpdb'] ?? null;
		$s=new self('t_'.substr(hash('sha256',$token),0,30),($db->prefix ?? '').'woocommerce_sessions');
		try {
			$s->handle=$db->begin_owned_scope([hash('sha256',DB_NAME.':'.($db->options ?? '').':'.$key)],5); $s->state='active'; $s->assert_owned();
			$s->require_login_claim_cutover($site); [$claim]=$s->read_login_claim($token,$site);
			if ($claim['phase']!=='prepared' || $claim['revision']!==$revision || $claim['created']>time() || $claim['expires']<=time() || $claim['credential_expiry']<=time()) { throw new Cart_Session_Error(Cart_Session_Error::INVALID); }
			$s->seal(); $s->release(); return $claim;
		} catch (\Throwable $error) { try {$s->abort();} catch(\Throwable $ignored) {} throw $error instanceof Cart_Session_Error ? $error : new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE); }
	}
	public function prepare_login_claim(string $revision,int $credential_expiry,int $site): array {
		try {
			$this->assert_active(); $this->require_login_claim_cutover($site); Cart_Session_Login_Claim::revision($revision);
			if ($this->user_id!==0 || $credential_expiry<=time() || $this->read_retirement_marker($this->driver->options) || $this->read_creation_marker($this->driver->options)) { throw new Cart_Session_Error(Cart_Session_Error::INVALID); }
			$snapshot=$this->raw_session_snapshot($this->customer_id);
			if ($snapshot===null || $snapshot['expiry']<=time()) { throw new Cart_Session_Error(Cart_Session_Error::INVALID); }
			$token=rtrim(strtr(base64_encode(random_bytes(32)),'+/','-_'),'='); $now=time(); $expires=min($now+600,$credential_expiry);
			$r=['schema'=>1,'kind'=>'guest_login_claim','source'=>$this->customer_id,'source_tuple_sha256'=>$this->tuple_hash($this->customer_id),'site'=>$site,
				'snapshot_sha256'=>hash('sha256',serialize($snapshot)),'credential_expiry'=>$credential_expiry,'revision'=>$revision,'created'=>$now,'expires'=>$expires,'phase'=>'prepared','destination'=>null];
			$this->qualify_transfer_tables(); $this->transfer_command('START TRANSACTION',[],0);
			$this->transfer_command('INSERT INTO %i (`option_name`, `option_value`, `autoload`) VALUES (%s, %s, %s)',[$this->options_table,self::login_claim_key($token),json_encode($r,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES),'no'],1);
			$this->transfer_command('COMMIT',[],0);
			if ($this->read_login_claim($token,$site)[0]!==$r) { $this->fail(); }
			return ['claimToken'=>$token,'accountRevision'=>$revision,'expiresAt'=>$expires];
		} catch(\Throwable $error) { if ($error instanceof Cart_Session_Error && $error->getExtensions()['code']===Cart_Session_Error::INVALID) { throw $error; } $this->transfer_failure(); }
	}
	private function login_meta_snapshot(int $site): array {
		$table=$this->driver->usermeta ?? null;
		if (!is_string($table) || !$this->valid_identifier($table) || $table!==$this->driver->base_prefix.'usermeta') { $this->fail(); }
		$rows=$this->transfer_read('SELECT umeta_id, meta_key, meta_value FROM %i WHERE user_id = %d AND meta_key IN (%s, %s) ORDER BY umeta_id',[$table,$this->user_id,'_woocommerce_persistent_cart_'.$site,'_woocommerce_load_saved_cart_after_login'],'get_results');
		if (!is_array($rows) || count($rows)>2) { $this->fail(); } $result=[];
		foreach($rows as $row) {
			if (!is_object($row) || !is_string($row->meta_key ?? null) || isset($result[$row->meta_key]) || !is_string($row->meta_value ?? null)
				|| !preg_match('/\A[1-9][0-9]*\z/D',(string)($row->umeta_id ?? '')) || !in_array($row->meta_key,['_woocommerce_persistent_cart_'.$site,'_woocommerce_load_saved_cart_after_login'],true)) { $this->fail(); }
			$result[$row->meta_key]=['id'=>(int)$row->umeta_id,'value'=>$row->meta_value];
		} return $result;
	}
	private function qualify_login_claim_tables(): void {
		$this->qualify_transfer_tables(); $table=$this->driver->usermeta;
		$rows=$this->transfer_read('SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s',[DB_NAME,$table],'get_results');
		if (!is_array($rows) || count($rows)!==1 || !is_object($rows[0]) || ($rows[0]->TABLE_NAME ?? null)!==$table || ($rows[0]->ENGINE ?? null)!=='InnoDB') { $this->fail(); }
	}
	private function assert_login_claim_attempts(array $data,bool $source,int $destination): void {
		[, $entries]=$this->read_buy_now_index();
		foreach($entries as $entry) {
			$record=$this->read_buy_now_attempt($entry['attempt']);
			if (!$record || $record['phase']!=='complete') { throw new Cart_Session_Login_Claim_Preserved(); }
			$order=wc_get_order($record['order_id']);
            if(!$order||!Cart_Session_Login_Claim::native_order($order)){throw new Cart_Session_Login_Claim_Preserved();}
            $store=$order->get_data_store();
            if(!$store||get_class($store)!=='WC_Data_Store'||!Cart_Session_Login_Claim::native_store($store,'WC_Order_Data_Store_CPT')){throw new Cart_Session_Login_Claim_Preserved();}
            $order->read_meta_data(true);
			$receipts=$data['wl_checkout_summary_orders'] ?? []; if (is_string($receipts)) { $receipts=@unserialize($receipts,['allowed_classes'=>false]); }
			if (!$order || !Cart_Session_Login_Claim::native_order($order) || !$store || get_class($store)!=='WC_Data_Store' || !Cart_Session_Login_Claim::native_store($store,'WC_Order_Data_Store_CPT')
				|| $order->get_customer_id('edit')!==($source ? 0 : $destination) || !Cart_Session_Login_Claim::buy_now_metadata_matches($order,$record)
				|| !hash_equals($record['proof'],Cart_Session_Buy_Now::buy_now_receipt_proof($order,$record['attempt']))
				|| !is_array($receipts) || !is_string($receipts[$record['order_id']] ?? null) || !hash_equals($receipts[$record['order_id']],hash('sha256',$order->get_order_key('edit')))
				|| ($source && (!$order->is_paid() || !$order->get_date_paid('edit') || !$order->get_transaction_id('edit')))) { throw new Cart_Session_Login_Claim_Preserved(); }
		}
	}
	/** Independent ordinary fence under the same source/destination tuple lock. */
	private function assert_login_claim_ordinary_attempt(array $data,bool $source,int $destination): array|false {
		$record=$this->read_ordinary_checkout_attempt();
		if (!$record) { return false; }
		// Payment cannot resolve an unfinished cart/receipt acknowledgement.
		if ($record['phase']!=='complete') { throw new Cart_Session_Login_Claim_Preserved(); }
		$order=wc_get_order($record['order_id']); $store=$order ? $order->get_data_store() : null;
		if (!$order || !Cart_Session_Login_Claim::native_order($order) || !Cart_Session_Login_Claim::native_store($store,'WC_Order_Data_Store_CPT') || $order->get_id()!==$record['order_id']) { throw new Cart_Session_Login_Claim_Preserved(); }
		$order->read_meta_data(true);
		$receipts=$data['wl_checkout_summary_orders'] ?? []; if (is_string($receipts)) { $receipts=@unserialize($receipts,['allowed_classes'=>false]); }
		if (!$order || !Cart_Session_Login_Claim::native_order($order) || !Cart_Session_Login_Claim::native_store($store,'WC_Order_Data_Store_CPT')
			|| $order->get_data_store()!==$store || $order->get_id()!==$record['order_id'] || !is_string($order->get_order_key('edit')) || $order->get_order_key('edit')===''
			|| $order->get_customer_id('edit')!==($source ? 0 : $destination) || !Cart_Session_Ordinary_Checkout_Receipt::metadata_matches($order,$record)
			|| !hash_equals($record['proof'],Cart_Session_Ordinary_Checkout_Receipt::receipt_proof($order))
			|| !is_array($receipts) || !is_string($receipts[$record['order_id']] ?? null) || !hash_equals($receipts[$record['order_id']],hash('sha256',$order->get_order_key('edit')))
			|| ($source && (!in_array($order->get_status('edit'),['processing','completed'],true) || !$order->is_paid() || $order->needs_payment()))) { throw new Cart_Session_Login_Claim_Preserved(); }
		return $record;
	}
	private function adopt_login_claim_response_scope(self $destination): void {
		$destination->assert_response_available();
		if ($destination->driver!==$this->driver || $destination->state!=='released') { $this->fail(); }
		// Keep the detached original facade's identity; adopt only the latest clean
		// release receipt because the driver intentionally recognizes one handle.
		$this->handle=$destination->handle; $this->state='released'; $this->assert_response_available();
	}
	/** Post-login flag cleanup; the native gate has already completed the durable claim. */
	public function complete_authenticated_login_claim(int $user,int $site): void {
		$destination=null;
		try {
			$caller=debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS,2)[1] ?? [];
			if (($caller['class'] ?? null)!==QL_Session_Handler::class || ($caller['function'] ?? null)!=='complete_authenticated_login_claim'
				|| $this->state!=='released' || $this->user_id!==0 || $user<=0 || get_current_user_id()!==$user
				|| $site<=0 || (int)get_current_blog_id()!==$site) { $this->fail(); }
			$this->assert_response_available();
			$destination=new self((string)$user,$this->table,$user);
			$destination->handle=$this->driver->begin_owned_scope([$this->tuple_hash((string)$user)],5);
			$destination->state='active'; $destination->assert_owned();
			$destination->require_login_claim_cutover($site); $destination->qualify_login_claim_tables();
			$flag='_woocommerce_load_saved_cart_after_login'; $meta=$destination->login_meta_snapshot($site);
			if (isset($meta[$flag]) && $meta[$flag]['value']!=='1') { $destination->fail(); }
			if (isset($meta[$flag])) {
				$destination->transfer_command('START TRANSACTION',[],0);
				$destination->transfer_command('DELETE FROM %i WHERE umeta_id = %d AND user_id = %d AND BINARY meta_value = BINARY %s AND meta_key = %s',[$this->driver->usermeta,$meta[$flag]['id'],$user,'1',$flag],1);
				$destination->transfer_command('COMMIT',[],0);
			}
			unset($meta[$flag]);
			if ($destination->login_meta_snapshot($site)!==$meta) { $destination->fail(); }
			$destination->evict_key($user,'user_meta');
			$destination->seal(); $destination->release(); $this->adopt_login_claim_response_scope($destination);
		} catch (\Throwable $error) {
			// The cart claim is already committed; cleanup failure never means preservation.
			$this->failed=true;
			if ($destination) { $destination->transfer_failure(); }
			$this->fail();
		}
	}
	/** Separate login merge; never relax the fresh-account checkout transfer primitive. */
	public function claim_login_cart(string $token,string $revision,int $user,int $site): void {
		$destination=null; $transaction=false; $commit_attempted=false;
		try {
			$this->assert_driver(); if ($this->state!=='released' || $user<=0) { $this->fail(); }
			$initial=self::inspect_login_claim($token,$revision,$site); $this->assert_driver();
			$source=new self($initial['source'],$this->table,0); $destination=new self((string)$user,$this->table,$user);
			$locks=[$this->tuple_hash($initial['source']),$this->tuple_hash((string)$user)]; sort($locks,SORT_STRING);
			$destination->handle=$this->driver->begin_owned_scope($locks,5); $destination->state='active'; $destination->assert_owned();
			$source->handle=$destination->handle; $source->state='active'; $source->options_table=$this->driver->options; $destination->options_table=$this->driver->options;
			$destination->require_login_claim_cutover($site); [$claim,$claim_before]=$source->read_login_claim($token,$site);
			if ($claim!==$initial || $claim['credential_expiry']<=time() || $source->read_retirement_marker($this->driver->options)) { throw new Cart_Session_Error(Cart_Session_Error::INVALID); }
			if ($claim['expires']<=time() || $claim['revision']!==$revision || $source->read_creation_marker($this->driver->options)) { throw new Cart_Session_Login_Claim_Preserved(); }
			$guest=$source->raw_session_snapshot($claim['source']); $account=$destination->raw_session_snapshot((string)$user);
			if ($guest===null || $guest['expiry']<=time() || hash('sha256',serialize($guest))!==$claim['snapshot_sha256']) { throw new Cart_Session_Login_Claim_Preserved(); }
			$fence=$destination->read_checkout_order_attempt($this->driver->options);
			if ($fence && $fence['state']!=='complete') { throw new Cart_Session_Login_Claim_Preserved(); }
			$guest_data=Cart_Session_Login_Claim::decode($guest); $account_data=Cart_Session_Login_Claim::decode($account);
			$ordinary_source=$source->assert_login_claim_ordinary_attempt($guest_data,true,$user);
			$ordinary_destination=$destination->assert_login_claim_ordinary_attempt($account_data,false,$user);
			$source->assert_login_claim_attempts($guest_data,true,$user); $destination->assert_login_claim_attempts($account_data,false,$user);
			$meta=$destination->login_meta_snapshot($site); $persistent_key='_woocommerce_persistent_cart_'.$site; $flag='_woocommerce_load_saved_cart_after_login';
			$merged=Cart_Session_Login_Claim::merge($guest_data,$account_data,$meta[$persistent_key]['value'] ?? null,$meta[$flag]['value'] ?? null,$user);
			$destination->qualify_login_claim_tables();
			if ($source->raw_session_snapshot($claim['source'])!==$guest || $destination->raw_session_snapshot((string)$user)!==$account || $destination->login_meta_snapshot($site)!==$meta || $source->read_login_claim($token,$site)[1]!==$claim_before
				|| $source->read_ordinary_checkout_attempt()!==$ordinary_source || $destination->read_ordinary_checkout_attempt()!==$ordinary_destination) { throw new Cart_Session_Login_Claim_Preserved(); }
			$expiry=max(time()+172800,$account['expiry'] ?? 0); $bytes=serialize($merged['session']);
			$destination->transfer_command('START TRANSACTION',[],0); $transaction=true;
			if ($account===null) { $destination->transfer_command('INSERT INTO %i (`session_key`, `session_value`, `session_expiry`) VALUES (%s, %s, %d)',[$this->table,(string)$user,$bytes,$expiry],1); }
			else { $destination->transfer_command('UPDATE %i SET session_value = %s, session_expiry = %d WHERE session_key = %s AND BINARY session_value = BINARY %s AND session_expiry = %d',[$this->table,$bytes,$expiry,(string)$user,$account['bytes'],$account['expiry']],1); }
			if (isset($meta[$persistent_key])) { $destination->transfer_command('UPDATE %i SET meta_value = %s WHERE umeta_id = %d AND user_id = %d AND BINARY meta_value = BINARY %s',[$this->driver->usermeta,$merged['persistent'],$meta[$persistent_key]['id'],$user,$meta[$persistent_key]['value']],$merged['persistent']===$meta[$persistent_key]['value'] ? 0 : 1); }
			else { $destination->transfer_command('INSERT INTO %i (`user_id`, `meta_key`, `meta_value`) VALUES (%d, %s, %s)',[$this->driver->usermeta,$user,$persistent_key,$merged['persistent']],1); }
			if (isset($meta[$flag])) { $destination->transfer_command('DELETE FROM %i WHERE umeta_id = %d AND user_id = %d AND BINARY meta_value = BINARY %s',[$this->driver->usermeta,$meta[$flag]['id'],$user,$meta[$flag]['value']],1); }
			$marker=['schema'=>1,'kind'=>'login_guest_retirement','source_tuple_sha256'=>$claim['source_tuple_sha256'],'destination_tuple_sha256'=>$this->tuple_hash((string)$user),'claim_sha256'=>hash('sha256',$token)];
			$destination->transfer_command('INSERT INTO %i (`option_name`, `option_value`, `autoload`) VALUES (%s, %s, %s)',[$this->driver->options,'wl_cart_retired_v1_'.$marker['source_tuple_sha256'],json_encode($marker,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES),'no'],1);
			$after=$claim; $after['phase']='claimed'; $after['destination']=$marker['destination_tuple_sha256']; $after_bytes=json_encode($after,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
			$destination->transfer_command('UPDATE %i SET option_value = %s WHERE option_name = %s AND BINARY option_value = BINARY %s AND autoload = %s',[$this->driver->options,$after_bytes,self::login_claim_key($token),$claim_before,'no'],1);
			// Unknown COMMIT is never reported as rollback/preservation.
			$commit_attempted=true; $destination->transfer_command('COMMIT',[],0); $transaction=false;
			if ($source->read_login_claim($token,$site)[1]!==$after_bytes || $destination->raw_session_snapshot((string)$user)!==['bytes'=>$bytes,'expiry'=>$expiry]
				|| $source->read_ordinary_checkout_attempt()!==$ordinary_source || $destination->read_ordinary_checkout_attempt()!==$ordinary_destination
				|| !$source->read_retirement_marker($this->driver->options) || ($destination->login_meta_snapshot($site)[$persistent_key]['value'] ?? null)!==$merged['persistent'] || isset($destination->login_meta_snapshot($site)[$flag])) { $destination->fail(); }
			$source->evict_session_cache(); $destination->evict_session_cache(); $destination->evict_key($user,'user_meta');
			$destination->evict_key(self::login_claim_key($token),'options'); $destination->evict_key('wl_cart_retired_v1_'.$marker['source_tuple_sha256'],'options');
			$destination->seal(); $destination->release(); $this->adopt_login_claim_response_scope($destination);
		} catch(\Throwable $error) {
			if ($destination && $error instanceof Cart_Session_Login_Claim_Preserved && !$commit_attempted) {
				try { $destination->assert_active(); if ($transaction) { $destination->transfer_command('ROLLBACK',[],0); } $destination->seal(); $destination->release(); $this->adopt_login_claim_response_scope($destination); throw $error; }
				catch(Cart_Session_Login_Claim_Preserved $preserved) { throw $preserved; }
				catch(\Throwable $unknown) { $destination->transfer_failure(); }
			}
			if ($destination) { $destination->transfer_failure(); }
			throw $error instanceof Cart_Session_Error ? $error : new Cart_Session_Error(Cart_Session_Error::UNAVAILABLE);
		}
	}

	private function new_operation_uuid() {
		$bytes = random_bytes( 16 );
		$bytes[6] = chr( ( ord( $bytes[6] ) & 15 ) | 64 );
		$bytes[8] = chr( ( ord( $bytes[8] ) & 63 ) | 128 );
		$hex = bin2hex( $bytes );
		return substr( $hex, 0, 8 ) . '-' . substr( $hex, 8, 4 ) . '-' . substr( $hex, 12, 4 ) . '-' . substr( $hex, 16, 4 ) . '-' . substr( $hex, 20 );
	}

	/** Dormant marker-only reservation. Future callers must supply one-use server authority. */
	public function reserve_checkout_creation( $options_table ) {
		try {
			$this->assert_active();
			if ( 0 !== $this->user_id || null !== $this->creation_record || null !== $this->transfer_record ) { $this->fail(); }
			$this->creation_record = (object) [ 'attempted' => true, 'commit_attempted' => false, 'commit_acknowledged' => false ];
			$this->pin_options_table( $options_table );
			$this->qualify_transfer_tables();
			if ( false !== $this->read_creation_marker( $options_table ) || false !== $this->read_retirement_marker( $options_table ) ) { $this->fail(); }
			$this->creation_record->uuid = $this->new_operation_uuid();
			$this->creation_record->bytes = json_encode( [ 'schema' => 1, 'kind' => 'checkout_creation_attempt',
				'source_tuple_sha256' => $this->tuple_hash( $this->customer_id ), 'operation_uuid' => $this->creation_record->uuid ],
				JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES );
			// Exact START must reject any pre-existing transaction; never commit somebody else's work.
			$this->transfer_command( 'START TRANSACTION', [], 0 );
			$this->transfer_command( 'INSERT INTO %i (`option_name`, `option_value`, `autoload`) VALUES (%s, %s, %s)',
				[ $options_table, 'wl_checkout_creation_v1_' . $this->tuple_hash( $this->customer_id ), $this->creation_record->bytes, 'no' ], 1 );
			$this->creation_record->commit_attempted = true;
			$this->transfer_command( 'COMMIT', [], 0 );
			$this->creation_record->commit_acknowledged = true;
			return true;
		} catch ( \Throwable $error ) {
			$this->transfer_failure();
		}
	}

	/** Exact in-memory reservation is required; stored UUIDs are never caller authority. */
	private function assert_creation_reservation( $identity ) {
		$value = $this->creation_marker_value( $identity );
		if ( null === $this->creation_record ) {
			if ( null !== $value ) { $this->fail(); }
			return;
		}
		if ( ! $this->creation_record->commit_acknowledged || $value !== $this->creation_record->bytes ) { $this->fail(); }
		$marker = $this->validate_creation_marker( $value, $identity );
		if ( $marker['operation_uuid'] !== $this->creation_record->uuid
			|| ( null !== $this->transfer_record && $this->transfer_record->uuid !== $this->creation_record->uuid ) ) { $this->fail(); }
	}

	/** Sanitized storage outcome, never a creation/authentication permit. */
	public function checkout_creation_outcome() {
		return [ 'attempted' => (bool) ( $this->creation_record->attempted ?? false ),
			'commit_attempted' => (bool) ( $this->creation_record->commit_attempted ?? false ),
			'commit_acknowledged' => (bool) ( $this->creation_record->commit_acknowledged ?? false ) ];
	}

	/** Persist/fingerprint, then freeze. Caller must separately close captured writers. */
	public function freeze_for_checkout_transfer( array $data, $expiry ) {
		try {
			$this->assert_active();
			if ( 0 !== $this->user_id || null !== $this->transfer_record ) {
				$this->fail();
			}
			if ( null !== $this->creation_record ) { $this->assert_creation_reservation( $this->customer_id ); }
			$this->write( $data, $expiry );
			$snapshot = $this->raw_session_snapshot( $this->customer_id );
			if ( null === $snapshot || $snapshot['bytes'] !== serialize( $data ) || $snapshot['expiry'] !== $expiry ) {
				$this->fail();
			}
			$uuid = null !== $this->creation_record ? $this->creation_record->uuid : $this->new_operation_uuid();
			$this->frozen_snapshot = $snapshot;
			$this->transfer_record = (object) [ 'uuid' => $uuid, 'phase' => 'frozen', 'attempted' => false,
				'commit_attempted' => false, 'commit_acknowledged' => false, 'rollback_acknowledged' => false ];
			$this->state = 'frozen';
			return $uuid;
		} catch ( \Throwable $error ) {
			$this->transfer_failure();
		}
	}

	private function assert_frozen_handle( $expected ) {
		if ( $this->failed || 'frozen' !== $this->state || ! is_object( $this->handle ) ) {
			$this->fail();
		}
		$this->assert_driver();
		$this->driver->assert_owned( $this->handle );
		$status = $this->driver->get_failure_state( $this->handle );
		$this->assert_driver();
		if ( [ 'state' => $expected, 'failed' => false ] !== $status ) {
			$this->fail();
		}
	}

	/**
	 * Dormant staged transaction; pending facade permits scope checks/abort only.
	 * The caller supplies an independently authorized fresh account. This storage
	 * primitive does not establish that authorization or enable checkout creation.
	 */
	public function stage_checkout_transfer( $new_user_id, $options_table, $timeout_seconds = 5 ) {
		$destination = null;
		try {
			$this->assert_frozen_handle( 'active' );
			if ( ! is_int( $new_user_id ) || $new_user_id <= 0 || ! is_int( $timeout_seconds ) || $timeout_seconds < 0 || $timeout_seconds > 5
				|| $this->transfer_record->attempted || ! is_string( $options_table ) || ! $this->valid_identifier( $options_table )
				|| $options_table !== ( $this->driver->options ?? null ) || $options_table !== $this->driver->prefix . 'options' ) {
				$this->fail();
			}
			$this->transfer_record->attempted = true; // No repeat handoff, even after a refusal/failure.
			$this->options_table = $options_table;
			$this->driver->seal_owned_scope( $this->handle );
			$this->assert_frozen_handle( 'sealed' );
			$this->driver->release_owned_scope( $this->handle );
			$this->assert_driver();
			$status = $this->driver->get_failure_state( $this->handle );
			if ( [ 'state' => 'released', 'failed' => false ] !== $status ) {
				$this->fail();
			}
			$this->state = 'retired'; // Old handle cleanup must never abort the later dual grant.
			$destination = new self( (string) $new_user_id, $this->table, $new_user_id );
			$destination->driver = $this->driver;
			$destination->options_table = $options_table;
			$destination->transfer_source_id = $this->customer_id;
			$destination->transfer_record = $this->transfer_record;
			$destination->creation_record = $this->creation_record;
			$locks = [ $this->tuple_hash( $this->customer_id ), $this->tuple_hash( (string) $new_user_id ) ];
			sort( $locks, SORT_STRING );
			$destination->handle = $this->driver->begin_owned_scope( $locks, $timeout_seconds );
			$destination->state = 'active';
			$destination->assert_owned();
			$destination->qualify_transfer_tables();
			$destination->assert_creation_reservation( $this->customer_id );
			if ( $destination->raw_session_snapshot( $this->customer_id ) !== $this->frozen_snapshot
				|| null !== $destination->raw_session_snapshot( (string) $new_user_id )
				|| null !== $destination->transfer_read( 'SELECT option_value FROM %i WHERE option_name = %s',
					[ $options_table, 'wl_cart_retired_v1_' . $this->tuple_hash( $this->customer_id ) ], 'get_var' ) ) {
				$this->fail();
			}
			if ( null !== $destination->creation_record && false !== $destination->read_checkout_order_attempt( $options_table ) ) { $destination->fail(); }
			$destination->transfer_command( 'START TRANSACTION', [], 0 );
			$destination->transfer_record->phase = 'pending';
			$destination->transfer_command( 'INSERT INTO %i (`session_key`, `session_value`, `session_expiry`) VALUES (%s, %s, %d)',
				[ $this->table, (string) $new_user_id, $this->frozen_snapshot['bytes'], $this->frozen_snapshot['expiry'] ], 1 );
			$marker = [ 'schema' => 1, 'kind' => 'checkout_guest_retirement', 'source_tuple_sha256' => $this->tuple_hash( $this->customer_id ),
				'destination_tuple_sha256' => $this->tuple_hash( (string) $new_user_id ), 'operation_uuid' => $this->transfer_record->uuid ];
			$destination->transfer_command( 'INSERT INTO %i (`option_name`, `option_value`, `autoload`) VALUES (%s, %s, %s)',
				[ $options_table, 'wl_cart_retired_v1_' . $marker['source_tuple_sha256'], json_encode( $marker, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES ), 'no' ], 1 );
			if ( null !== $destination->creation_record ) {
				$destination->checkout_order_record = (object) [ 'order_id' => 0, 'busy' => false, 'complete' => false ];
				$destination->transfer_command( 'INSERT INTO %i (`option_name`, `option_value`, `autoload`) VALUES (%s, %s, %s)',
					[ $options_table, 'wl_checkout_order_v1_' . $destination->tuple_hash( (string) $new_user_id ), $destination->checkout_order_bytes( 'pending', 0 ), 'no' ], 1 );
			}
			return $destination;
		} catch ( \Throwable $error ) {
			if ( $destination ) {
				$destination->transfer_failure();
			}
			if ( 'retired' !== $this->state ) {
				try {
					$this->abort();
				} catch ( \Throwable $ignored ) {
					// Captured cleanup is best effort; do not replace the fixed error.
				}
			}
			$this->fail();
		}
	}

	private function qualify_transfer_tables() {
		if ( DB_NAME !== $this->transfer_read( 'SELECT DATABASE()', [], 'get_var' ) ) {
			$this->fail();
		}
		$rows = $this->transfer_read( 'SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = %s AND TABLE_NAME IN (%s, %s)',
			[ DB_NAME, $this->table, $this->options_table ], 'get_results' );
		if ( ! is_array( $rows ) || 2 !== count( $rows ) ) {
			$this->fail();
		}
		$names = [];
		foreach ( $rows as $row ) {
			if ( ! is_object( $row ) || ! isset( $row->TABLE_NAME, $row->ENGINE ) || 'InnoDB' !== $row->ENGINE
				|| ! in_array( $row->TABLE_NAME, [ $this->table, $this->options_table ], true ) || in_array( $row->TABLE_NAME, $names, true ) ) {
				$this->fail();
			}
			$names[] = $row->TABLE_NAME;
		}
	}

	private function transfer_command( $query, array $arguments, $expected ) {
		$this->assert_active();
		$sql = $arguments ? $this->driver->prepare( $query, ...$arguments ) : $query;
		$this->assert_owned();
		if ( ! is_string( $sql ) || '' === $sql ) {
			$this->fail();
		}
		$result = $this->driver->query( $sql );
		$this->assert_owned();
		if ( $expected !== $result || ! empty( $this->driver->last_error ) ) {
			$this->fail();
		}
	}

	private function transfer_failure() {
		$this->failed = true;
		try {
			$this->abort();
		} catch ( \Throwable $ignored ) {
			// Best effort only; never confirmed compensation.
		}
		$this->fail();
	}

	public function commit_checkout_transfer() {
		try {
			$this->assert_active();
			if ( null === $this->transfer_source_id || 'pending' !== $this->transfer_record->phase || $this->transfer_record->commit_attempted ) {
				$this->fail();
			}
			// A lost reply or failed post-query ownership check is an unknown outcome.
			$this->transfer_record->commit_attempted = true;
			$this->transfer_record->phase = 'commit_unknown';
			$this->transfer_command( 'COMMIT', [], 0 );
			$this->transfer_record->commit_acknowledged = true;
			$this->transfer_record->phase = 'committed';
			$this->evict_session_cache();
			$key = \WC_Cache_Helper::get_cache_prefix( WC_SESSION_CACHE_GROUP ) . $this->transfer_source_id;
			$this->assert_owned();
			$this->evict_key( $key, WC_SESSION_CACHE_GROUP );
		} catch ( \Throwable $error ) {
			$this->transfer_failure();
		}
	}

	/** Healthy policy refusal only; query failure must use captured best-effort abort. */
	public function rollback_checkout_transfer() {
		try {
			$this->assert_active();
			if ( null === $this->transfer_source_id || 'pending' !== $this->transfer_record->phase || $this->transfer_record->commit_attempted ) {
				$this->fail();
			}
			$this->transfer_command( 'ROLLBACK', [], 0 );
			$this->transfer_record->rollback_acknowledged = true;
			$this->transfer_record->phase = 'rolled_back';
		} catch ( \Throwable $error ) {
			$this->transfer_failure();
		}
	}

	public function transfer_to_fresh_account( $new_user_id, $options_table, $timeout_seconds = 5 ) {
		$destination = $this->stage_checkout_transfer( $new_user_id, $options_table, $timeout_seconds );
		$destination->commit_checkout_transfer();
		return $destination;
	}

	/** Sanitized storage outcome only; conveys no authentication/transfer authority. */
	public function checkout_transfer_outcome() {
		return [ 'attempted' => (bool) ( $this->transfer_record->attempted ?? false ),
			'commit_attempted' => (bool) ( $this->transfer_record->commit_attempted ?? false ),
			'commit_acknowledged' => (bool) ( $this->transfer_record->commit_acknowledged ?? false ),
			'rollback_acknowledged' => (bool) ( $this->transfer_record->rollback_acknowledged ?? false ) ];
	}

}
