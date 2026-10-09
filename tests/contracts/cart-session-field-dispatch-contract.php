<?php
/**
 * Actual Lifecycle and native WP_Hook field observations. Handler/Operation are
 * recording seams (the passive accessor is copied from actual Operation source).
 * --native-first-preparation uses the actual Operation with a recording Handler.
 * No resolver execution or cart admission. Source drift touches
 * disposable byte-identical copies only; no installed files, HTTP, SQL or orders.
 */
namespace WPGraphQL\WooCommerce\Utils {
    function hash_file($algorithm, $filename, $binary = false): string|false {
        $GLOBALS['field_dispatch_reads'][$filename] = ($GLOBALS['field_dispatch_reads'][$filename] ?? 0) + 1;
        return \hash_file($algorithm, $filename, $binary);
    }
}
namespace {
    error_reporting(E_ALL);
    $wp = rtrim(getenv('WL_WORDPRESS_SOURCE') ?: '', '/');
    $gql = rtrim(getenv('WL_WPGRAPHQL_SOURCE') ?: '', '/');
    $owner = dirname(__DIR__, 2);
    $lifecycle_input = getenv('WL_LIFECYCLE_TEST_SOURCE') ?: $owner . '/includes/utils/class-cart-session-lifecycle.php';
    if (!is_file($wp . '/wp-includes/plugin.php') || !is_file($gql . '/vendor/autoload.php')
        || !is_file($wp . '/wp-includes/class-wp-filter-sentinel.php')
        || !hash_equals('b839c0e5672246bca8db1ab781ec8835f7732f253c375a237cbf6ec536e8d12e', hash_file('sha256', $wp . '/wp-includes/class-wp-hook.php'))) {
        fwrite(STDERR, "Selected native WordPress dispatcher and WPGraphQL vendor required.\n");
        exit(2);
    }
    $field_dir = tempnam(sys_get_temp_dir(), 'wl-field-dispatch-');
    unlink($field_dir);
    mkdir($field_dir, 0700);
    $field_originals = [];
    function field_file(string $name, string $bytes): string {
        global $field_dir, $field_originals;
        $path = $field_dir . '/' . $name;
        file_put_contents($path, $bytes);
        chmod($path, 0600);
        $field_originals[$path] = $bytes;
        return $path;
    }
    foreach (['plugin.php', 'class-wp-hook.php', 'class-wp-filter-sentinel.php'] as $native) {
        field_file($native, file_get_contents($wp . '/wp-includes/' . $native));
    }
    $field_lifecycle = field_file('lifecycle.php', file_get_contents($lifecycle_input));
    $field_handler = field_file('handler.php', <<<'PHP'
<?php
namespace WPGraphQL\WooCommerce\Utils;
final class QL_Session_Handler {
    public $operation;
    public int $ready = 0; public int $prepared = 0; public int $completed = 0; public int $customer_prepared = 0;
    public function is_graphql_session(): bool { return true; }
    public function assert_session_ready(): void { ++$this->ready; }
    public function prepare_session_token(): void { ++$this->prepared; }
    public function complete_session_preparation(): void { ++$this->completed; }
    public function prepare_customer_session_token(): void { ++$this->customer_prepared; }
    public function reject_cart_operation(): void { throw new \RuntimeException('Unexpected Operation rejection'); }
    public function protects_checkout_order(): bool { return false; }
    public function has_cart_quote_invocation(): bool { return false; }
    public function has_cart_coupon_invocation(): bool { return false; }
    public function get_buy_now() { return null; }
    public function get_ordinary_checkout() { return null; }
    public function is_cart_operation_callback($hook, $callback, $priority, $arity): bool {
        $spec = [
            'graphql_before_resolve_field' => ['before_field', PHP_INT_MIN, 8],
            'graphql_pre_resolve_field' => ['pre_resolve', PHP_INT_MAX, 9],
            'graphql_after_resolve_field' => ['after_cart_field', PHP_INT_MAX, 9],
        ][$hook] ?? null;
        return $spec !== null && $callback === [$this->operation, $spec[0]] && $priority === $spec[1] && $arity === $spec[2];
    }
}
PHP
    );
    $operation_bytes = file_get_contents($owner . '/includes/utils/class-cart-session-operation.php');
    $accessor_start = strpos($operation_bytes, '    /** State only;');
    $accessor_end = $accessor_start === false ? false : strpos($operation_bytes, "\n\tpublic function reject_batch", $accessor_start);
    if ($accessor_start === false || $accessor_end === false) { throw new RuntimeException('Actual passive accessor missing'); }
    $passive_accessor = substr($operation_bytes, $accessor_start, $accessor_end - $accessor_start);
    $native_preparation = in_array('--native-first-preparation', $argv, true);
    $field_operation = field_file('operation.php', $native_preparation ? $operation_bytes : str_replace('/* ACTUAL_PASSIVE_ACCESSOR */', $passive_accessor, <<<'PHP'
<?php
namespace WPGraphQL\WooCommerce\Utils;
final class Cart_Session_Operation {
    private $operation; private $schema; private $purpose; private $failed = false; private ?string $cart_mutation_name = null;
    /* ACTUAL_PASSIVE_ACCESSOR */
    public function __construct() {
        add_action('graphql_before_resolve_field', [$this, 'before_field'], PHP_INT_MIN, 8);
        add_filter('graphql_pre_resolve_field', [$this, 'pre_resolve'], PHP_INT_MAX, 9);
        add_action('graphql_after_resolve_field', [$this, 'after_cart_field'], PHP_INT_MAX, 9);
    }
    private function record($value): void {
        $GLOBALS['field_owner_events'][] = [current_filter(), $value, $GLOBALS['field_dispatch_reads']];
        if (is_callable($GLOBALS['field_during_owner'] ?? null)) { ($GLOBALS['field_during_owner'])(); }
    }
    public function before_field($source, $args, $context, $info, $resolver, $type, $key, $field): void { $this->record($source); }
    public function pre_resolve($value, $source, $args, $context, $info, $type, $key, $field, $resolver) { $this->record($value); return $value; }
    public function after_cart_field($source, $args, $context, $info, $resolver, $type, $key, $field, $result): void { $this->record($source); }
}
PHP
    ));
    $field_foreign = field_file('foreign.php', <<<'PHP'
<?php
final class Field_Dispatch_Foreign {
    public function filter($value) {
        ++$GLOBALS['field_foreign_calls'];
        if (is_callable($GLOBALS['field_during_foreign'] ?? null)) { ($GLOBALS['field_during_foreign'])(); }
        return $value;
    }
}
PHP
    );
    $field_unrelated = field_file('unrelated.php', <<<'PHP'
<?php
function field_unrelated_callback($value) { ++$GLOBALS['field_unrelated_calls']; return $value; }
PHP
    );
    require $field_dir . '/plugin.php';
    require $gql . '/vendor/autoload.php';
    require $field_handler;
    require $field_operation;
    require $field_foreign;
    require $field_unrelated;
    require $owner . '/includes/utils/class-cart-session-error.php';
    require $owner . '/includes/utils/class-cart-session-method-count.php';
    require $owner . '/includes/utils/class-cart-session-http-boundary.php';
    require $field_lifecycle;

    use WPGraphQL\WooCommerce\Utils\Cart_Session_Error;
    use WPGraphQL\WooCommerce\Utils\Cart_Session_Lifecycle;
    use WPGraphQL\WooCommerce\Utils\Cart_Session_Operation;
    use WPGraphQL\WooCommerce\Utils\QL_Session_Handler;

    const FIELD_HOOKS = ['graphql_before_resolve_field', 'graphql_pre_resolve_field', 'graphql_resolve_field', 'graphql_after_resolve_field'];
    function get_current_user_id(): int { return 0; }
    function field_expect(bool $ok, string $message = 'Field dispatch assertion failed'): void {
        if (!$ok) { throw new RuntimeException($message); }
    }
    function field_set($object, string $property, $value): void { (new ReflectionProperty($object, $property))->setValue($object, $value); }
    function field_get($object, string $property) { return (new ReflectionProperty($object, $property))->getValue($object); }
    function field_call($object, string $method, ...$args) { return (new ReflectionMethod($object, $method))->invoke($object, ...$args); }
    function field_denied(callable $callback): void {
        try { $callback(); } catch (Cart_Session_Error $error) {
            field_expect($error->getExtensions() === ['code' => Cart_Session_Error::UNAVAILABLE], 'Wrong rejection');
            return;
        }
        throw new RuntimeException('Expected field dispatch rejection');
    }
    function field_reset_reads(): void {
        $GLOBALS['field_dispatch_reads'] = [];
        $GLOBALS['field_owner_events'] = [];
        $GLOBALS['field_foreign_calls'] = 0;
        $GLOBALS['field_unrelated_calls'] = 0;
    }
    function field_pin_paths(): array {
        return array_map(static fn($class) => (new ReflectionClass($class))->getFileName(), [
            'WP_Hook', Cart_Session_Lifecycle::class, QL_Session_Handler::class, Cart_Session_Operation::class,
        ]);
    }
    /** Manual registration mirrors install -> Operation construction -> pre-freeze arm order. */
    function field_fixture(?string $foreign_hook = null, bool $predicate = false, bool $unrelated = false): array {
        $GLOBALS['wp_filter'] = []; $GLOBALS['wp_actions'] = []; $GLOBALS['wp_filters'] = []; $GLOBALS['wp_current_filter'] = [];
        global $native_preparation;
        $_POST = []; $GLOBALS['field_during_foreign'] = null; $GLOBALS['field_during_owner'] = null;
        $handler = new QL_Session_Handler();
        $lifecycle = new Cart_Session_Lifecycle($handler, 'woocommerce-session', []);
        $sources = [];
        foreach (['WP_Hook', Cart_Session_Lifecycle::class, QL_Session_Handler::class, Cart_Session_Operation::class] as $class) {
            $sources[$class] = hash_file('sha256', (new ReflectionClass($class))->getFileName());
        }
        field_set($lifecycle, 'sources', $sources);
        add_filter('all', [$lifecycle, 'guard_sanitizer_dispatch'], PHP_INT_MIN, 1);
        foreach (array_merge(FIELD_HOOKS, ['woocommerce_product_variation_get_attributes']) as $hook) {
            add_filter($hook, [$lifecycle, 'guard_cohort_entry'], PHP_INT_MIN, 1);
            add_filter($hook, [$lifecycle, 'guard_dispatch_tail'], PHP_INT_MAX, 1);
        }
        if ($native_preparation) {
            $handler->operation = (new ReflectionClass(Cart_Session_Operation::class))->newInstanceWithoutConstructor();
            field_set($handler->operation, 'handler', $handler);
            add_action('graphql_before_resolve_field', [$handler->operation, 'before_field'], PHP_INT_MIN, 8);
            add_filter('graphql_pre_resolve_field', [$handler->operation, 'pre_resolve'], PHP_INT_MAX, 9);
            add_action('graphql_after_resolve_field', [$handler->operation, 'after_cart_field'], PHP_INT_MAX, 9);
        } else { $handler->operation = new Cart_Session_Operation(); }
        $manifest = []; $foreign = null;
        if ($foreign_hook !== null) {
            $foreign = new Field_Dispatch_Foreign();
            add_filter($foreign_hook, [$foreign, 'filter'], 10, 1);
            $record = ['hook' => $foreign_hook, 'kind' => 'method', 'class' => Field_Dispatch_Foreign::class,
                'method' => 'filter', 'instance' => true, 'priority' => 10, 'accepted_args' => 1,
                'sha256' => hash_file('sha256', (new ReflectionClass($foreign))->getFileName()), 'stable_registry' => true, 'nonstreaming' => true];
            if ($predicate) { $record['requires_absent_post_keys'] = ['field_forbidden_post']; }
            $manifest[] = $record;
        }
        if ($unrelated) {
            add_filter('graphql_mutation_input', 'field_unrelated_callback', 10, 1);
            $record = ['hook' => 'graphql_mutation_input', 'kind' => 'function', 'function' => 'field_unrelated_callback',
                'priority' => 10, 'accepted_args' => 1, 'sha256' => hash_file('sha256', (new ReflectionFunction('field_unrelated_callback'))->getFileName()),
                'stable_registry' => true, 'nonstreaming' => true];
            if ($predicate) { $record['requires_absent_post_keys'] = ['field_forbidden_post']; }
            $manifest[] = $record;
        }
        field_set($lifecycle, 'manifest', $manifest);
        $before_arm = [];
        foreach (FIELD_HOOKS as $hook) { $rows = $GLOBALS['wp_filter'][$hook]->callbacks[PHP_INT_MAX]; $before_arm[$hook] = end($rows)['function']; }
        field_call($lifecycle, 'arm_terminals');
        field_call($lifecycle, 'cohort', true);
        field_reset_reads();
        return [$lifecycle, $handler, $foreign, $before_arm];
    }
    function field_dispatch(string $hook, $value) {
        $args = array_fill(0, $hook === 'graphql_before_resolve_field' ? 7 : 8, null);
        if (in_array($hook, ['graphql_before_resolve_field', 'graphql_after_resolve_field'], true)) {
            do_action($hook, $value, ...$args);
            return $value;
        }
        return apply_filters($hook, $value, ...$args);
    }
    function field_change(string $path): void { file_put_contents($path, file_get_contents($path) . "\n// controlled source drift\n"); }
    function field_initialized($operation): void {
        field_set($operation, 'operation', new stdClass()); field_set($operation, 'schema', new stdClass());
    }

    $cases = [];
    foreach (FIELD_HOOKS as $hook) {
        $cases[$hook . ' own-only boundaries preserve value identity and required source reads'] = static function() use ($hook) {
            field_fixture();
            foreach ([new stdClass(), false, null, 0, 'value'] as $value) {
                field_reset_reads();
                field_expect(field_dispatch($hook, $value) === $value, 'Filter replaced value/sentinel');
                foreach (field_pin_paths() as $path) { field_expect(($GLOBALS['field_dispatch_reads'][$path] ?? 0) === ($hook === 'graphql_resolve_field' ? 0 : 2), 'Wrong fresh source count: ' . basename($path)); }
                foreach ($GLOBALS['field_owner_events'] as [$seen_hook, $seen_value, $reads]) {
                    field_expect($seen_hook === $hook && $seen_value === $value, 'Wrong owned callback argument');
                    foreach (field_pin_paths() as $path) { field_expect(($reads[$path] ?? 0) === 1, 'Owner did not run between fresh MIN/MAX observations'); }
                }
                field_expect(count($GLOBALS['field_owner_events']) === ($hook === 'graphql_resolve_field' ? 0 : 1), 'Owned callback skipped or replayed');
            }
        };
        $cases[$hook . ' foreign callback source is fresh at MIN/MAX'] = static function() use ($hook, $field_foreign) {
            field_fixture($hook); $value = new stdClass();
            field_expect(field_dispatch($hook, $value) === $value && $GLOBALS['field_foreign_calls'] === 1);
            field_expect(($GLOBALS['field_dispatch_reads'][$field_foreign] ?? 0) === 2);
        };
        foreach (field_pin_paths() as $path) {
            $cases[$hook . ' rejects changed ' . basename($path) . ' before field callbacks'] = static function() use ($hook, $path) {
                field_fixture($hook); field_change($path);
                field_denied(static fn() => field_dispatch($hook, new stdClass()));
                field_expect($GLOBALS['field_owner_events'] === [] && $GLOBALS['field_foreign_calls'] === 0);
            };
        }
        $cases[$hook . ' rejects reached foreign source drift before callback'] = static function() use ($hook, $field_foreign) {
            field_fixture($hook); field_change($field_foreign);
            field_denied(static fn() => field_dispatch($hook, null));
            field_expect($GLOBALS['field_owner_events'] === [] && $GLOBALS['field_foreign_calls'] === 0);
        };
        $cases[$hook . ' MAX rereads Operation after an admitted callback'] = static function() use ($hook, $field_operation) {
            field_fixture($hook);
            $GLOBALS['field_during_foreign'] = static fn() => field_change($field_operation);
            field_denied(static fn() => field_dispatch($hook, null));
            field_expect($GLOBALS['field_foreign_calls'] === 1 && ($GLOBALS['field_dispatch_reads'][$field_operation] ?? 0) === 2);
        };
        foreach (['registry', 'unknown', 'receiver', 'arity', 'all-registry', 'failure'] as $drift) {
            $cases[$hook . ' rejects ' . $drift . ' before field callbacks'] = static function() use ($hook, $drift) {
                [$lifecycle, $handler, $foreign] = field_fixture($hook);
                if ($drift === 'registry') { $GLOBALS['wp_filter'][$hook] = clone $GLOBALS['wp_filter'][$hook]; }
                elseif ($drift === 'unknown') { add_filter($hook, static function($value) { ++$GLOBALS['field_foreign_calls']; return $value; }, 9, 1); }
                elseif ($drift === 'receiver') { remove_filter($hook, [$foreign, 'filter'], 10); add_filter($hook, [new Field_Dispatch_Foreign(), 'filter'], 10, 1); }
                elseif ($drift === 'arity') { add_filter($hook, [$lifecycle, 'guard_cohort_entry'], PHP_INT_MIN, 2); }
                elseif ($drift === 'all-registry') { $GLOBALS['wp_filter']['all'] = clone $GLOBALS['wp_filter']['all']; }
                else { field_set($lifecycle, 'packlink_failed', true); }
                field_denied(static fn() => field_dispatch($hook, null));
                field_expect($GLOBALS['field_owner_events'] === [] && $GLOBALS['field_foreign_calls'] === 0);
            };
        }
        $cases[$hook . ' retains live predicates on unrelated frozen callbacks'] = static function() use ($hook) {
            field_fixture(null, true, true); $_POST['field_forbidden_post'] = 'yes';
            field_denied(static fn() => field_dispatch($hook, null));
            field_expect($GLOBALS['field_owner_events'] === [] && $GLOBALS['field_unrelated_calls'] === 0);
        };
    }
    $cases['arm_terminals moves field tails after subsequently registered Operation MAX callbacks'] = static function() {
        [$lifecycle, $handler, $foreign, $before] = field_fixture();
        foreach (['graphql_pre_resolve_field' => 'pre_resolve', 'graphql_after_resolve_field' => 'after_cart_field'] as $hook => $method) {
            field_expect($before[$hook] === [$handler->operation, $method], 'Fixture did not reproduce registration order');
        }
        foreach (FIELD_HOOKS as $hook) {
            $rows = $GLOBALS['wp_filter'][$hook]->callbacks[PHP_INT_MAX];
            field_expect(end($rows) === ['function' => [$lifecycle, 'guard_dispatch_tail'], 'accepted_args' => 1], 'Field tail not last');
        }
    };
    $cases['unrelated source waits for complete boundary instead of being hashed on each field'] = static function() use ($field_unrelated) {
        [$lifecycle] = field_fixture(null, false, true); field_change($field_unrelated);
        foreach (FIELD_HOOKS as $hook) { $value = new stdClass(); field_expect(field_dispatch($hook, $value) === $value); }
        field_expect(($GLOBALS['field_dispatch_reads'][$field_unrelated] ?? 0) === 0 && $GLOBALS['field_unrelated_calls'] === 0);
        field_denied(static fn() => field_call($lifecycle, 'cohort', false));
        field_expect(($GLOBALS['field_dispatch_reads'][$field_unrelated] ?? 0) === 1);
    };
    $cases['foreign all uses complete field-MIN/MAX scans including unrelated callback sources'] = static function() use ($field_foreign, $field_unrelated) {
        field_fixture('all', false, true); $value = new stdClass();
        field_expect(field_dispatch('graphql_pre_resolve_field', $value) === $value);
        field_expect($GLOBALS['field_foreign_calls'] === 1 && ($GLOBALS['field_dispatch_reads'][$field_foreign] ?? 0) === 2
            && ($GLOBALS['field_dispatch_reads'][$field_unrelated] ?? 0) === 2);
    };
    $cases['foreign all source drift rejects at field MIN before the field coordinator'] = static function() use ($field_foreign) {
        field_fixture('all'); field_change($field_foreign);
        field_denied(static fn() => field_dispatch('graphql_pre_resolve_field', new stdClass()));
        // Native all runs before the specific field MIN guard. This preserves the
        // existing detection boundary; it does not claim before-all protection.
        field_expect($GLOBALS['field_foreign_calls'] === 1 && $GLOBALS['field_owner_events'] === []
            && ($GLOBALS['field_dispatch_reads'][$field_foreign] ?? 0) === 1);
    };
    $cases['unfrozen field entry retains complete cohort source checking'] = static function() use ($field_unrelated) {
        [$lifecycle] = field_fixture(null, false, true);
        field_set($lifecycle, 'frozen', null); field_set($lifecycle, 'dispatch_baseline', null);
        field_set($lifecycle, 'dispatch_bindings', null); field_set($lifecycle, 'dispatch_binding_baseline', null);
        field_change($field_unrelated);
        field_denied(static fn() => field_dispatch('graphql_before_resolve_field', null));
        field_expect($GLOBALS['field_owner_events'] === [] && ($GLOBALS['field_dispatch_reads'][$field_unrelated] ?? 0) === 1);
    };

    foreach (['graphql_pre_resolve_field', 'graphql_after_resolve_field'] as $hook) {
        $cases[$hook . ' initialized passive callbacks execute once with unchanged identity and no source reread'] = static function() use ($hook) {
            [$lifecycle, $handler] = field_fixture(); field_initialized($handler->operation);
            foreach ([new stdClass(), false, null, 0, 'value'] as $value) {
                field_reset_reads(); field_expect(field_dispatch($hook, $value) === $value);
                field_expect($GLOBALS['field_dispatch_reads'] === [] && count($GLOBALS['field_owner_events']) === 1);
                field_expect($GLOBALS['field_owner_events'][0][1] === $value);
            }
        };
        foreach (['operation', 'schema', 'failed', 'active'] as $state) {
            $cases[$hook . ' ' . $state . ' retains fresh owner sources'] = static function() use ($hook, $state) {
                [$lifecycle, $handler] = field_fixture(); field_initialized($handler->operation);
                if ($state === 'active') { field_set($handler->operation, $hook === 'graphql_pre_resolve_field' ? 'purpose' : 'cart_mutation_name', $hook === 'graphql_pre_resolve_field' ? 'login' : 'addToCart'); }
                else { field_set($handler->operation, $state, $state === 'failed' ? true : null); }
                field_dispatch($hook, null);
                foreach (field_pin_paths() as $path) { field_expect(($GLOBALS['field_dispatch_reads'][$path] ?? 0) === 2); }
            };
        }
        foreach ([false, true] as $starts_active) {
            $cases[$hook . ' recomputes state between MIN and MAX ' . (int)$starts_active] = static function() use ($hook, $starts_active) {
                [$lifecycle, $handler] = field_fixture(); field_initialized($handler->operation);
                $property = $hook === 'graphql_pre_resolve_field' ? 'purpose' : 'cart_mutation_name';
                $active = $hook === 'graphql_pre_resolve_field' ? 'login' : 'addToCart';
                field_set($handler->operation, $property, $starts_active ? $active : null);
                $GLOBALS['field_during_owner'] = static fn() => field_set($handler->operation, $property, $starts_active ? null : $active);
                field_dispatch($hook, null);
                foreach (field_pin_paths() as $path) {
                    field_expect(($GLOBALS['field_dispatch_reads'][$path] ?? 0) === 1);
                    field_expect(($GLOBALS['field_owner_events'][0][2][$path] ?? 0) === (int)$starts_active);
                }
            };
        }
        foreach (['replace', 'null'] as $receiver) {
            $cases[$hook . ' rejects stale Handler owned receiver ' . $receiver] = static function() use ($hook, $receiver) {
                [$lifecycle, $handler] = field_fixture(); field_initialized($handler->operation);
                $handler->operation = $receiver === 'null' ? null : (new ReflectionClass(Cart_Session_Operation::class))->newInstanceWithoutConstructor();
                field_denied(static fn() => field_dispatch($hook, null)); field_expect($GLOBALS['field_owner_events'] === []);
            };
        }
        $cases[$hook . ' MAX rejects Handler receiver replaced by its owned callback'] = static function() use ($hook) {
            [$lifecycle, $handler] = field_fixture(); field_initialized($handler->operation);
            $GLOBALS['field_during_owner'] = static function() use ($handler) { $handler->operation = null; };
            field_denied(static fn() => field_dispatch($hook, null)); field_expect(count($GLOBALS['field_owner_events']) === 1);
        };
        foreach ([$hook, 'all'] as $foreign_hook) {
            $cases[$hook . ' passive state retains foreign checks on ' . $foreign_hook] = static function() use ($hook, $foreign_hook, $field_foreign) {
                [$lifecycle, $handler] = field_fixture($foreign_hook); field_initialized($handler->operation);
                field_dispatch($hook, null);
                foreach (field_pin_paths() as $index => $path) {
                    // The existing complete cohort hashes WP_Hook, the registered
                    // Operation and descriptors, rather than the local four-pin set.
                    $expected = $foreign_hook === 'all' && in_array($index, [1, 2], true) ? 0 : 2;
                    field_expect(($GLOBALS['field_dispatch_reads'][$path] ?? 0) === $expected);
                }
                field_expect(($GLOBALS['field_dispatch_reads'][$field_foreign] ?? 0) === 2 && $GLOBALS['field_foreign_calls'] === 1);
            };
        }
        foreach (['registry', 'all', 'callback', 'arity', 'predicate'] as $drift) {
            $cases[$hook . ' passive state refuses frozen ' . $drift . ' drift'] = static function() use ($hook, $drift) {
                [$lifecycle, $handler] = field_fixture(null, true, true); field_initialized($handler->operation);
                if ($drift === 'registry') { $GLOBALS['wp_filter'][$hook] = clone $GLOBALS['wp_filter'][$hook]; }
                elseif ($drift === 'all') { $GLOBALS['wp_filter']['all'] = clone $GLOBALS['wp_filter']['all']; }
                elseif ($drift === 'callback') { add_filter($hook, static fn($value) => $value, 10, 1); }
                elseif ($drift === 'arity') { add_filter($hook, [$handler->operation, $hook === 'graphql_pre_resolve_field' ? 'pre_resolve' : 'after_cart_field'], PHP_INT_MAX, 8); }
                else { $_POST['field_forbidden_post'] = 'yes'; }
                field_denied(static fn() => field_dispatch($hook, null)); field_expect($GLOBALS['field_owner_events'] === []);
            };
        }
    }

    $cases['resolve hook owner-only shortcut still rejects frozen registry drift'] = static function() {
        field_fixture(); $GLOBALS['wp_filter']['graphql_resolve_field'] = clone $GLOBALS['wp_filter']['graphql_resolve_field'];
        field_denied(static fn() => field_dispatch('graphql_resolve_field', null));
    };

    $getter = 'woocommerce_product_variation_get_attributes';
    $cases['variation attributes preserve original array without unrelated source hashing'] = static function() use ($getter, $field_unrelated) {
        field_fixture(null, false, true); field_change($field_unrelated);
        $value = ['pa_size' => 'large'];
        field_expect(apply_filters($getter, $value, new stdClass()) === $value);
        field_expect(($GLOBALS['field_dispatch_reads'][$field_unrelated] ?? 0) === 0);
    };
    $cases['variation attributes freshly check reached foreign callback at MIN and MAX'] = static function() use ($getter, $field_foreign) {
        field_fixture($getter); $value = ['pa_size' => 'large'];
        field_expect(apply_filters($getter, $value, new stdClass()) === $value && $GLOBALS['field_foreign_calls'] === 1);
        field_expect(($GLOBALS['field_dispatch_reads'][$field_foreign] ?? 0) === 2);
        foreach (array_slice(field_pin_paths(), 0, 3) as $path) { field_expect(($GLOBALS['field_dispatch_reads'][$path] ?? 0) === 2); }
    };
    $cases['variation attributes reject reached source drift before callback'] = static function() use ($getter, $field_foreign) {
        field_fixture($getter); field_change($field_foreign);
        field_denied(static fn() => apply_filters($getter, [], new stdClass()));
        field_expect($GLOBALS['field_foreign_calls'] === 0);
    };
    $cases['variation attributes MAX rereads foreign source after callback'] = static function() use ($getter, $field_foreign) {
        field_fixture($getter); $GLOBALS['field_during_foreign'] = static fn() => field_change($field_foreign);
        field_denied(static fn() => apply_filters($getter, [], new stdClass()));
        field_expect($GLOBALS['field_foreign_calls'] === 1 && ($GLOBALS['field_dispatch_reads'][$field_foreign] ?? 0) === 2);
    };
    $cases['variation attributes preserve complete checks with foreign all'] = static function() use ($getter, $field_foreign, $field_unrelated) {
        field_fixture('all', false, true); $value = ['pa_size' => 'large'];
        field_expect(apply_filters($getter, $value, new stdClass()) === $value);
        field_expect($GLOBALS['field_foreign_calls'] === 1 && ($GLOBALS['field_dispatch_reads'][$field_foreign] ?? 0) === 2
            && ($GLOBALS['field_dispatch_reads'][$field_unrelated] ?? 0) === 2);
    };
    $cases['variation attributes reject changed frozen registry before callback'] = static function() use ($getter) {
        field_fixture($getter); $GLOBALS['wp_filter'][$getter] = clone $GLOBALS['wp_filter'][$getter];
        field_denied(static fn() => apply_filters($getter, [], new stdClass()));
        field_expect($GLOBALS['field_foreign_calls'] === 0);
    };
    $cases['variation attributes retain predicates on unrelated frozen callbacks'] = static function() use ($getter) {
        field_fixture(null, true, true); $_POST['field_forbidden_post'] = 'yes';
        field_denied(static fn() => apply_filters($getter, [], new stdClass()));
    };

    if ($native_preparation) {
        $cases = ['actual Operation before-field prepares once and remains active on subsequent fields' => static function() {
            [$lifecycle, $handler] = field_fixture();
            $query = new \GraphQL\Type\Definition\ObjectType(['name' => 'Query', 'fields' => ['ping' => \GraphQL\Type\Definition\Type::string()]]);
            $schema = new \GraphQL\Type\Schema(['query' => $query]);
            $operation = \GraphQL\Language\Parser::parse('{ ping }')->definitions[0];
            $node = $operation->selectionSet->selections[0]; $field = $query->getField('ping');
            $info = new \GraphQL\Type\Definition\ResolveInfo($field, new ArrayObject([$node]), $query, ['ping'], $schema, [], null, $operation, [], ['ping']);
            $resolver_calls = 0; $resolver = static function() use (&$resolver_calls) { ++$resolver_calls; };
            field_expect(!$handler->operation->passive_field_dispatch('graphql_pre_resolve_field'));
            for ($i = 0; $i < 2; ++$i) {
                field_reset_reads();
                do_action('graphql_before_resolve_field', null, [], new stdClass(), $info, $resolver, 'Query', 'ping', $field);
                foreach (field_pin_paths() as $path) { field_expect(($GLOBALS['field_dispatch_reads'][$path] ?? 0) === 2); }
                field_expect($handler->prepared === 1 && $handler->completed === 1 && $handler->customer_prepared === 0);
                field_expect(field_get($handler->operation, 'operation') === $operation && field_get($handler->operation, 'schema') === $schema);
                foreach (['graphql_pre_resolve_field', 'graphql_resolve_field', 'graphql_after_resolve_field'] as $hook) {
                    field_reset_reads(); $value = new stdClass(); field_expect(field_dispatch($hook, $value) === $value);
                    field_expect($GLOBALS['field_dispatch_reads'] === []);
                }
            }
            field_expect($handler->ready === 3 && $resolver_calls === 0);
        }];
    }
    $failures = [];
    foreach ($cases as $name => $case) {
        try { $case(); }
        catch (Throwable $error) { $failures[] = $name; fwrite(STDERR, $name . ': ' . $error->getMessage() . "\n"); }
        finally { foreach ($field_originals as $path => $bytes) { file_put_contents($path, $bytes); } }
    }
    foreach (array_keys($field_originals) as $path) { unlink($path); }
    rmdir($field_dir);
    echo json_encode(['suite' => 'cart-session-field-dispatch', 'cases' => count($cases), 'failed' => $failures, 'php' => PHP_VERSION,
        'limits' => $native_preparation
            ? 'Actual byte-identical Lifecycle/Operation and native WP_Hook/vendor AST; manually registered field callbacks with reflection-created Operation and recording Handler preparation methods. No resolver execution, real session token/cart/customer admission, HTTP, SQL, provider, or installed runtime acceptance.'
            : 'Actual byte-identical Lifecycle/native WP_Hook and copied actual pure Operation accessor; explicit manual registration/freeze, reflection-seeded state and recording Handler/Operation callbacks. No full GraphQL resolver, cart/customer admission, HTTP, SQL, provider, or installed runtime acceptance. Foreign all drift is detected at the existing specific-field MIN boundary, after native all callbacks.'], JSON_THROW_ON_ERROR) . "\n";
    exit($failures ? 1 : 0);
}
