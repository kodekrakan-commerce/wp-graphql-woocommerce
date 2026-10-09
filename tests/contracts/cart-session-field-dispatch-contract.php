<?php
/**
 * Actual Lifecycle and native WP_Hook field observations. Handler/Operation are
 * recording seams, not GraphQL execution or cart admission. PHP bytes are trusted
 * immutable per request; fresh-request drift touches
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
    $field_operation = field_file('operation.php', <<<'PHP'
<?php
namespace WPGraphQL\WooCommerce\Utils;
final class Cart_Session_Operation {
    public function __construct() {
        add_action('graphql_before_resolve_field', [$this, 'before_field'], PHP_INT_MIN, 8);
        add_filter('graphql_pre_resolve_field', [$this, 'pre_resolve'], PHP_INT_MAX, 9);
        add_action('graphql_after_resolve_field', [$this, 'after_cart_field'], PHP_INT_MAX, 9);
    }
    private function record($value): void {
        $GLOBALS['field_owner_events'][] = [current_filter(), $value, $GLOBALS['field_dispatch_reads']];
    }
    public function before_field($source, $args, $context, $info, $resolver, $type, $key, $field): void { $this->record($source); }
    public function pre_resolve($value, $source, $args, $context, $info, $type, $key, $field, $resolver) { $this->record($value); return $value; }
    public function after_cart_field($source, $args, $context, $info, $resolver, $type, $key, $field, $result): void { $this->record($source); }
}
PHP
    );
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
    function field_fixture(?string $foreign_hook = null, bool $predicate = false, bool $unrelated = false, ?string $cold_change = null): array {
        field_reset_reads();
        $GLOBALS['wp_filter'] = []; $GLOBALS['wp_actions'] = []; $GLOBALS['wp_filters'] = []; $GLOBALS['wp_current_filter'] = [];
        $_POST = []; $GLOBALS['field_during_foreign'] = null;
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
        $handler->operation = new Cart_Session_Operation();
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
            add_filter('graphql_mutation_input', [$lifecycle, 'guard_cohort_entry'], PHP_INT_MIN, 1);
            add_filter('graphql_mutation_input', 'field_unrelated_callback', 10, 1);
            $record = ['hook' => 'graphql_mutation_input', 'kind' => 'function', 'function' => 'field_unrelated_callback',
                'priority' => 10, 'accepted_args' => 1, 'sha256' => hash_file('sha256', (new ReflectionFunction('field_unrelated_callback'))->getFileName()),
                'stable_registry' => true, 'nonstreaming' => true];
            if ($predicate) { $record['requires_absent_post_keys'] = ['field_forbidden_post']; }
            $manifest[] = $record;
        }
        field_set($lifecycle, 'manifest', $manifest);
        if ($cold_change !== null) { field_change($cold_change); }
        foreach (['WP_Hook', Cart_Session_Lifecycle::class, QL_Session_Handler::class, Cart_Session_Operation::class] as $class) { field_call($lifecycle, 'qualified_source', $class); }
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

    $cases = [];
    foreach (FIELD_HOOKS as $hook) {
        $cases[$hook . ' own-only MIN/MAX reuse raw owner digests and preserve value identity'] = static function() use ($hook) {
            field_fixture();
            foreach ([new stdClass(), false, null, 0, 'value'] as $value) {
                field_reset_reads();
                field_expect(field_dispatch($hook, $value) === $value, 'Filter replaced value/sentinel');
                foreach (field_pin_paths() as $path) { field_expect(($GLOBALS['field_dispatch_reads'][$path] ?? 0) === 0, 'Request source unexpectedly reread: ' . basename($path)); }
                foreach ($GLOBALS['field_owner_events'] as [$seen_hook, $seen_value, $reads]) {
                    field_expect($seen_hook === $hook && $seen_value === $value, 'Wrong owned callback argument');
                    foreach (field_pin_paths() as $path) { field_expect(($reads[$path] ?? 0) === 0, 'Owner unexpectedly reread qualified PHP'); }
                }
                field_expect(count($GLOBALS['field_owner_events']) === ($hook === 'graphql_resolve_field' ? 0 : 1), 'Owned callback skipped or replayed');
            }
        };
        $cases[$hook . ' foreign callback source digest is reused at MIN/MAX'] = static function() use ($hook, $field_foreign) {
            field_fixture($hook); $value = new stdClass();
            field_expect(field_dispatch($hook, $value) === $value && $GLOBALS['field_foreign_calls'] === 1);
            field_expect(($GLOBALS['field_dispatch_reads'][$field_foreign] ?? 0) === 0);
        };
        foreach (field_pin_paths() as $path) {
            $cases[$hook . ' fresh request rejects changed ' . basename($path) . ' before field callbacks'] = static function() use ($hook, $path) {
                field_denied(static fn() => field_fixture($hook, false, false, $path));
                field_expect($GLOBALS['field_owner_events'] === [] && $GLOBALS['field_foreign_calls'] === 0);
            };
        }
        $cases[$hook . ' fresh request rejects wrong foreign source pin before callback'] = static function() use ($hook, $field_foreign) {
            field_denied(static fn() => field_fixture($hook, false, false, $field_foreign));
            field_expect($GLOBALS['field_owner_events'] === [] && $GLOBALS['field_foreign_calls'] === 0);
        };
        $cases[$hook . ' trusts already loaded PHP across an ordinary callback'] = static function() use ($hook, $field_operation) {
            field_fixture($hook);
            $GLOBALS['field_during_foreign'] = static fn() => field_change($field_operation);
            field_expect(field_dispatch($hook, null) === null);
            field_expect($GLOBALS['field_foreign_calls'] === 1 && ($GLOBALS['field_dispatch_reads'][$field_operation] ?? 0) === 0);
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
        $cases[$hook . ' retains live predicates on the reached callback'] = static function() use ($hook) {
            field_fixture($hook, true); $_POST['field_forbidden_post'] = 'yes';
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
    $cases['off-hook registry drift waits for complete action boundary'] = static function() use ($field_unrelated) {
        [$lifecycle] = field_fixture(null, false, true); add_filter('graphql_mutation_input', 'field_unrelated_callback', 10, 2);
        foreach (FIELD_HOOKS as $hook) { $value = new stdClass(); field_expect(field_dispatch($hook, $value) === $value); }
        field_expect(($GLOBALS['field_dispatch_reads'][$field_unrelated] ?? 0) === 0 && $GLOBALS['field_unrelated_calls'] === 0);
        field_denied(static fn() => field_call($lifecycle, 'cohort', false));
        field_expect(($GLOBALS['field_dispatch_reads'][$field_unrelated] ?? 0) === 0);
    };
    $cases['foreign all retains complete field-MIN/MAX registry checks without raw rereads'] = static function() use ($field_foreign, $field_unrelated) {
        field_fixture('all', false, true); $value = new stdClass();
        field_expect(field_dispatch('graphql_pre_resolve_field', $value) === $value);
        field_expect($GLOBALS['field_foreign_calls'] === 1 && ($GLOBALS['field_dispatch_reads'][$field_foreign] ?? 0) === 0
            && ($GLOBALS['field_dispatch_reads'][$field_unrelated] ?? 0) === 0);
    };
    $cases['foreign all reached live predicate rejects at field MIN before coordinator'] = static function() {
        field_fixture('all', true); $_POST['field_forbidden_post'] = 'yes';
        field_denied(static fn() => field_dispatch('graphql_pre_resolve_field', new stdClass()));
        // Native all precedes the specific field MIN guard.
        field_expect($GLOBALS['field_foreign_calls'] === 1 && $GLOBALS['field_owner_events'] === []);
    };
    $cases['unfrozen field entry retains complete cohort registry checking'] = static function() use ($field_unrelated) {
        [$lifecycle] = field_fixture(null, false, true);
        field_set($lifecycle, 'frozen', null); field_set($lifecycle, 'dispatch_baseline', null);
        field_set($lifecycle, 'dispatch_bindings', null); field_set($lifecycle, 'dispatch_binding_baseline', null);
        add_filter('graphql_mutation_input', 'field_unrelated_callback', 10, 2);
        field_denied(static fn() => field_dispatch('graphql_before_resolve_field', null));
        field_expect($GLOBALS['field_owner_events'] === [] && ($GLOBALS['field_dispatch_reads'][$field_unrelated] ?? 0) === 0);
    };
    $cases['cached raw file digest cannot authorize a conflicting class pin'] = static function() use ($field_foreign) {
        [$lifecycle] = field_fixture('graphql_pre_resolve_field');
        $sources = field_get($lifecycle, 'sources'); $sources[Field_Dispatch_Foreign::class] = str_repeat('0', 64);
        field_set($lifecycle, 'sources', $sources);
        field_denied(static fn() => field_call($lifecycle, 'qualified_source', Field_Dispatch_Foreign::class));
        field_expect(($GLOBALS['field_dispatch_reads'][$field_foreign] ?? 0) === 0);
    };
    $cases['field boundaries reject changed immutable source and manifest declarations'] = static function() {
        foreach (['sources', 'manifest'] as $property) {
            [$lifecycle] = field_fixture('graphql_pre_resolve_field');
            $value = field_get($lifecycle, $property); $value['foreign-declaration'] = 'changed'; field_set($lifecycle, $property, $value);
            field_denied(static fn() => field_dispatch('graphql_pre_resolve_field', null)); field_expect($GLOBALS['field_owner_events'] === []);
        }
    };
    $cases['off-hook live predicate rejects when reached or at full action boundary'] = static function() {
        [$lifecycle] = field_fixture(null, true, true); $_POST['field_forbidden_post'] = 'yes';
        field_expect(field_dispatch('graphql_pre_resolve_field', null) === null && $GLOBALS['field_unrelated_calls'] === 0);
        field_denied(static fn() => field_call($lifecycle, 'cohort', false));
        field_denied(static fn() => apply_filters('graphql_mutation_input', null));
        field_expect($GLOBALS['field_unrelated_calls'] === 0);
    };

    $getter = 'woocommerce_product_variation_get_attributes';
    $cases['variation attributes preserve original array without unrelated source hashing'] = static function() use ($getter, $field_unrelated) {
        field_fixture(null, false, true); field_change($field_unrelated);
        $value = ['pa_size' => 'large'];
        field_expect(apply_filters($getter, $value, new stdClass()) === $value);
        field_expect(($GLOBALS['field_dispatch_reads'][$field_unrelated] ?? 0) === 0);
    };
    $cases['variation attributes check reached foreign registration at MIN and MAX without source rereads'] = static function() use ($getter, $field_foreign) {
        field_fixture($getter); $value = ['pa_size' => 'large'];
        field_expect(apply_filters($getter, $value, new stdClass()) === $value && $GLOBALS['field_foreign_calls'] === 1);
        field_expect(($GLOBALS['field_dispatch_reads'][$field_foreign] ?? 0) === 0);
        foreach (array_slice(field_pin_paths(), 0, 3) as $path) { field_expect(($GLOBALS['field_dispatch_reads'][$path] ?? 0) === 0); }
    };
    $cases['variation attributes fresh request rejects wrong callback source pin'] = static function() use ($getter, $field_foreign) {
        field_denied(static fn() => field_fixture($getter, false, false, $field_foreign));
        field_expect($GLOBALS['field_foreign_calls'] === 0);
    };
    $cases['variation attributes trust already loaded PHP across callback'] = static function() use ($getter, $field_foreign) {
        field_fixture($getter); $GLOBALS['field_during_foreign'] = static fn() => field_change($field_foreign);
        field_expect(apply_filters($getter, [], new stdClass()) === []);
        field_expect($GLOBALS['field_foreign_calls'] === 1 && ($GLOBALS['field_dispatch_reads'][$field_foreign] ?? 0) === 0);
    };
    $cases['variation attributes preserve complete checks with foreign all'] = static function() use ($getter, $field_foreign, $field_unrelated) {
        field_fixture('all', false, true); $value = ['pa_size' => 'large'];
        field_expect(apply_filters($getter, $value, new stdClass()) === $value);
        field_expect($GLOBALS['field_foreign_calls'] === 1 && ($GLOBALS['field_dispatch_reads'][$field_foreign] ?? 0) === 0
            && ($GLOBALS['field_dispatch_reads'][$field_unrelated] ?? 0) === 0);
    };
    $cases['variation attributes reject changed frozen registry before callback'] = static function() use ($getter) {
        field_fixture($getter); $GLOBALS['wp_filter'][$getter] = clone $GLOBALS['wp_filter'][$getter];
        field_denied(static fn() => apply_filters($getter, [], new stdClass()));
        field_expect($GLOBALS['field_foreign_calls'] === 0);
    };
    $cases['variation attributes retain predicates on reached callbacks'] = static function() use ($getter) {
        field_fixture($getter, true); $_POST['field_forbidden_post'] = 'yes';
        field_denied(static fn() => apply_filters($getter, [], new stdClass()));
    };

    $failures = [];
    foreach ($cases as $name => $case) {
        try { $case(); }
        catch (Throwable $error) { $failures[] = $name; fwrite(STDERR, $name . ': ' . $error->getMessage() . "\n"); }
        finally { foreach ($field_originals as $path => $bytes) { file_put_contents($path, $bytes); } }
    }
    foreach (array_keys($field_originals) as $path) { unlink($path); }
    rmdir($field_dir);
    echo json_encode(['suite' => 'cart-session-field-dispatch', 'cases' => count($cases), 'failed' => $failures, 'php' => PHP_VERSION,
        'limits' => 'Actual byte-identical Lifecycle and native WP_Hook copies; explicit manual registration/freeze and recording Handler/Operation callbacks. Raw PHP digests are per-Lifecycle request state; deployed files are assumed immutable during ordinary callbacks. Off-hook registry/predicate drift is checked when reached or at complete action boundaries. No full GraphQL resolver, cart/customer admission, HTTP, SQL, provider, or installed runtime acceptance. Foreign all drift is detected at the existing specific-field MIN boundary, after native all callbacks.'], JSON_THROW_ON_ERROR) . "\n";
    exit($failures ? 1 : 0);
}
