# Bounded owned-session port

Source base: `a03794934147412fbe3702564df68d00f2b00570` (upstream 1.0.3-derived).
Immutable contract donor: `77afba51fd36380eb413fe09e59682e264fe3f85`.
The donor's whole changed 0.21 files were not installed over the 1.x source.

| Actual source seam | Carried contract |
| --- | --- |
| `includes/utils/class-cart-session-{error,operation,storage,http-boundary,lifecycle}.php` | Typed failure; selected root/invocation provenance; checked owned-all storage; nonstreaming response/failure cleanup; finite source/callback admission, creation/adoption/order/retirement lifecycle. |
| `includes/utils/class-ql-session-handler.php` | Admission before persisted reads; strict identity and key/token validation; prepared credentials; owned storage through flush; detached authentication fences; armed transfer/account creation, captured customer/order receiver, free/deferred completion and cart retirement proofs. |
| `includes/utils/class-session-transaction-manager.php` | Legacy native compatibility queue remains an explicit seam. GraphQL callers assert the existing owned-all scope and cannot enqueue, persist or finalize independently. The handler creates no manager on either GraphQL or ordinary native-cookie init. |
| `includes/class-wp-graphql-woocommerce.php` | Loads the five utilities before the actual 1.x session handler. |
| `includes/type/object/class-customer-type.php`, `includes/class-compatibility.php` | Existing Customer/User/LoginPayload JWT fields read the single prepared token. No removed legacy JWT filter file is reintroduced; no Store API field activation. |
| `includes/data/mutation/class-checkout-mutation.php` | Preserve native WP_Error validation/phone/notices; protected account creation, exact order receiver and fresh metadata readback; authoritative needs_payment and literal native free completion; protected deferral and negotiated ordinary pending Stripe retirement. |
| `includes/mutation/class-checkout.php` | Bind the actual 1.x closure/root; revalidate protected success after hooks; retain typed failure/cause and durable order; finalize checkout provenance. |

The fresh metadata lookup is retained for 1.x compatibility. Its ID, customer,
key, currency, total, status, operation UUID and complete metadata must agree
with the captured native receiver. It never replaces that protected receiver for
subsequent writes or payment. Ordinary 1.x checkouts still use the refreshed
object. Public validation error/notices formatting and existing account payload
semantics remain at the selected base.

## Transport and admission

Only the existing Woo JWT transport is admitted. Unsupported configured
`set_session_token_type` values fail before protected access; an alternate
`HTTP_CART_TOKEN` header is invalid. Store API validator/emitter compatibility
methods explicitly refuse that authority. Customer token resolvers are pure
prepared reads; signing and customer-token filtering occur in operation
preparation, once.

`WOOGRAPHQL_CART_SESSION_SOURCE_COHORT` and
`WOOGRAPHQL_CART_SESSION_CALLBACK_COHORT` must be supplied by the separately
reviewed finite integration adapter. The source default is `[]`. Historical donor
hash constants describe the required source groups, not default admission.
Unknown relevant callbacks remain unavailable. No installed-file inventory is
promoted automatically into trusted runtime configuration. The one current
literal pending-status exception is WooCommerce 11.2.0 DraftOrders SHA256
`ea250541fcff025224ec1478197ae28d4ec78b19cd9572f89b232551eda41e45`; its append callback
was reviewed against the historical source before the component pin changed.

## Focused evidence, 2026-10-08

The selected component sources are WordPress 7.1.3, WooCommerce 11.2.0 and
WPGraphQL 2.23.1 unpacked from the held inputs. Headless native cookie calling is
only an unchanged official 0.4.4 component control. Settings and MU source are
explicit supplied owner inputs. Tests use the existing PHP contract harness,
controlled SQL/cache/identity/lifecycle seams and real selected native methods
where the individual test declares them. Static test-source pins bind reviewed
components/substitutes; they do not authorize runtime callbacks.

The full selected component set passed under local PHP 8.4.11. Representative
counts: 91 handler/admission, 81 transfer, 75 creation, 48 checkout-order storage,
50 protected payment/readback, 34 retirement, 38 pending callback cohort,
87 paid callback cohort and 176 empty-hook cohort cases; storage, lifecycle,
HTTP boundary, origin, owned-all handoff, native order/pending/customer adoption,
operation, error-causality and free-order controls passed as well. The actual
1.x Customer/User/LoginPayload token resolvers and no-second-manager controls
pass within 89 owned-handler cases. An additional historical `63202b2` vendor
export passed all 94 handler cases, including same-key old/new replay/rollback and
short-default token refusal. The legacy queue harness passes 13 controlled cases, including preservation of ordinary
native-cookie persistence without creating a manager. All 25 bundled dependency
files match their original manifest, PHP syntax checks pass and diff whitespace
checks pass.

PHP 8.2 and the actual selected installed fixture are not claimed by this local
run. Native bootstrap/HTTP, overlapping cart A/B requests plus a fresh C read,
failure/shutdown no-write, actual database disconnect/cache behavior, account
creation/adoption/renewal, invalid/retired bearer and cart retirement require the
parent's new synthetic fixture and reviewed adapter. Native renewal must use the
repaired selected Headless payload; the old donor native-refresh runner/pins were
not carried as a runnable selected-stack test. Provider acceptance stays in M5.
CPT/single-site is the initial bounded target; HPOS remains separate.

## Native resolver-error correction

The selected PHP8.2/WordPress fixture exposed an inherited response-finalization
gap: an ordinary exception after `addToCart` became a GraphQL error result, but
the lifecycle still flushed the dirty cart because no identity-rejection flag
was set. `send_response` now discards the owned cart scope and partial response
data on ordinary array/ExecutionResult errors. Protected checkout creation keeps
its stricter existing durable-order failure path. Detached authentication has no
owned cart scope and is unchanged.

Two genuine GraphQL executor cases reproduce the defect before the correction
and assert zero customer/cart/cookie/complete writers afterward. All54 lifecycle
cases pass; the affected lifecycle integration, owned-all handoff, checkout-origin
and native Headless cookie component suites also pass under PHP8.2.34. Parent
native failure/shutdown recheck remains separate evidence, not inferred from
these controlled cases.

A native connection-close probe also found that Router prepares headers outside
its execution catch: Smart Cache could touch a closed mysqli handle before the
terminal response check. The existing minimum-priority header cohort guard now
asserts response health before any admitted header callback. Its regression
failed before this change and passes afterward; all55 lifecycle cases plus
lifecycle integration and native-cookie controls pass under PHP8.2.34. This keeps
the typed failure boundary ahead of WordPress database-dependent formatting.

### Conditional native form callbacks

An explicit callback record may declare `requires_absent_post_keys`, a nonempty
unique list of literal form keys. Qualification checks absence by key (including
null/empty values) on every cohort observation, before any frozen receiver is
accepted. Invalid predicates fail closed. This admits a reviewed callback's inert
JSON path without admitting its separate native form behavior. The Stripe11.0.1
Express `add_order_meta` receiver requires `express_checkout_type` to be absent;
its native form branch remains unqualified. This is a request predicate in
addition to the exact source/receiver/registry bindings, never their replacement.

The focused17-case regression uses the actual qualification method and controlled
handler/callback seams; it fails the pre-fix lifecycle at the first supplied form
key. Native Stripe/WordPress HTTP is a separate qualification gate.

### Digests within one synchronous cohort observation

One `cohort()` call now passes an empty local raw SHA256 map through its source
and callback checks. Identical absolute local-file pathnames are read once in
that observation; every record still validates and compares its own expected
pin. Different pathnames, including hard links, are separate keys, and wrappers
retain uncached reads. No digest survives the scan or a later observation, even
in the same request. Standalone source/callback checks still read afresh.

Reflection of an unloaded class clears the map before and after the potential
autoloader, including a throw. POST/empty-hook predicates, signatures, source
locations, receivers, priority/arity, registry identity and ordered freeze checks
remain live on every observation. Guarded-wpdb and its before-query checks are
unchanged. This is neither a request-wide admission cache nor atomic attestation
against an independently changing filesystem.

The new22-case source-digest contract passes on host PHP8.4.11 with zero skips,
using the actual lifecycle/WP_Hook, disposable PHP source files and a namespace
counter that always forwards to native `hash_file`. It covers conflicting pins,
fresh standalone/later scans, same-size drift with preserved mtime, removed,
unreadable and replaced files, failed reads, POST drift, separate path identities,
reentry and autoload return/throw boundaries. Temporary controls that omit either
autoload clearing boundary, retain a static map, or skip an individual pin all
fail. The unchanged POST/paid/pending/empty-hook/gateway contracts pass too.
Including lifecycle, lifecycle-integration, checkout-origin and owned-all handoff,
the focused host run passes513cases. The independent source-contract review
found no actionable defects in the digest change or its new controls.
These are source-component results, not installed WordPress/DB/HTTP acceptance
or proof of a checkout latency cause. Parent owns native PHP8.2 binding/timing.

### Fresh schema bootstrap and introspection (2026-10-16)

Before freezing the callback registry, the request guard now completes native
WPGraphQL introspection classification and schema initialization, then the existing
gateway initialization. A fresh HPOS settings schema can load WordPress admin
filters and its already-admitted new-user pointer callback; registering it after
freeze correctly failed closed. Calling the schema getter before native
introspection classification instead omitted eagerly registered variation types
from introspection, so the guard receives the native four request arguments and
classifies them before the early getter. The normal native classifier remains.

The integration profile must additionally pin `GraphQL\Server\OperationParams`
to the exact selected defining source. First initialization rejects absent or
subclass parameter objects. Independent source/callback qualification and late
registry-drift rejection are unchanged; no new callback is admitted by this fix.
The focused seventeen-case native-forwarding regression passes on PHP8.4 and
PHP8.2, including introspection aliases, ordinary string literals, stale flags,
wrong parameter source and late admitted-callback additions. Its application
schema is controlled; the owning M8 record separately establishes native HTTP
introspection and fresh frontend consumption. This source checkpoint alone is
not production/new-store release clearance.

### Reviewed maintenance after an owned abort (2026-10-16)

An explicit callback record may opt the native WooCommerce
`Automattic\WooCommerce\Internal\BatchProcessing\BatchProcessingController`
shutdown closure into `skip_after_owned_abort: true`. This finite policy accepts
only a bound, zero-parameter closure at shutdown priority10/accepted_args1, with
the usual exact location, receiver, source hash, stable-registry and nonstreaming
checks. The same externally reviewed source pin must also appear in the source
cohort. Conflicting declarations, duplicate native receivers, malformed opt-ins
and unavailable callbacks reject before acquisition. No callback or source is
discovered and trusted from runtime inventory.

The lifecycle captures that exact registry object, entry, closure, receiver and
manifest record during driver qualification, before storage acquisition. After
discard, it retires only the unchanged captured entry when the original storage
successfully aborted and the original opaque handle passively reports driver
state `failed` with `failed === true`. This evidence check issues no SQL, live
ownership assertion, connection probe or reconnect and never consults a replaced
global driver. Missing or refused evidence leaves the callback registered. Clean
release, retirement and no-owned paths preserve native maintenance; unrelated
shutdown callbacks remain registered. The failed driver continues to reject SQL.
Profiles without this explicit opt-in retain their existing behavior.

The focused abort-shutdown contract uses actual handler/storage/lifecycle,
WordPress dispatcher, native Woo constructor/shutdown closure and guarded driver.
An explicit reflection seam supplies a synthetic grant without a connection;
logger and Action Scheduler lookup are controlled boundaries. Its37cases pass on
host PHP8.4.11 with zero skips, including ambiguous declarations, replaced
receiver/registry/entry/profile/source, original-handle refusal and continued SQL
rejection. Native PHP8.2.34 also passes the37abort controls,57lifecycle controls
and52composed CLI controls against frozen source bytes. These remain component
evidence with the stated seams.

A separate isolated native HTTP check sent one deliberately invalid cart query,
without checkout, payment or a new order. The normal lifecycle acquired and
aborted its real database scope; the captured maintenance callback was absent at
shutdown. A post-shutdown diagnostic `SELECT 1` remained refused with the query
count unchanged and the driver still failed. No new PHP error-log bytes appeared;
a retained notice does not establish arbitrary clean-shutdown compatibility.
All57non-options tables and schema remained exact; only two routine numeric
cache/outage expiries advanced, with their row IDs/autoload unchanged. Order15,
cart, stock, local mail and cutover stayed exact. Temporary source/profile/config
were restored and owned services stopped. The M8 owner retains complete receipts
and SQL snapshots under `qualification/m8-v87-20261016/fresh-shutdown-*.json`.
This verifies the named abort shutdown path with explicit fresh-profile opt-in,
not Composer consumption, all other profiles, or the original request's primary
failure. The original stack and failed journey remain preserved.

### Optional Stripe dependency checks at actual dispatch (2026-10-16)

General cart query/mutation source qualification no longer probes the optional
`WC_Subscriptions_Product` class. The absent-class lookup previously invoked
autoloaders and cleared the successful raw-digest map before and after every
query/lineage qualification, even when no shipping-address callback ran. A
retained isolated trace reports79,527digest calls taking5.088exclusive seconds
within an8.425second instrumented request. It does not separately count these
invalidations or establish a speedup from this correction.

The existing `all` dispatch guard still probes at every actual
`woocommerce_cart_needs_shipping_address` invocation during a cart quote or
mutation, before the native Stripe callback. Both autoload invalidations,
post-autoload cohort/source checks, receiver/registry checks, all other query
source checks and empty dependencies remain unchanged. Quote/mutation tokens
exist before native hydration/cart work and survive through its finally block.
No absent-class result, autoloader identity or callback admission is cached.

The fourteen-case Stripe component contract passes on host PHP8.4.11, including
repeat actual dispatch, an unchanged loader mutating a later call, source rewrites
and memo population during autoload, throwing loaders, receiver substitution and
wrong source pins. Its qualification-only composition control extracts the exact
production method and records prerequisite/source seams; it does not substitute
for full cart/checkout graph admission. The61digest controls also pass with zero
skips. No HTTP, database or provider runs were performed for these source checks;
native PHP8.2 and changed-input latency acceptance remain parent-owned evidence.
