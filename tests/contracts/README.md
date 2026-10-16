# Selected source component contracts

These contracts carry the retained owned-session invariants into the actual
1.0.3-derived owner. They use the existing PHP subprocess/contract harness;
individual files identify real native components and controlled seams. Passing
these tests does not qualify an installed WordPress stack, database concurrency,
authentication, payment provider or browser journey.

Supply unpacked, reviewed sources (not a production installation):

```sh
export WL_WORDPRESS_SOURCE=/path/to/wordpress-7.1.3
export WL_WOOCOMMERCE_SOURCE=/path/to/woocommerce-11.2.0
export WL_WPGRAPHQL_SOURCE=/path/to/wp-graphql-2.23.1
export WL_MU_PLUGINS_SOURCE=/path/to/selected-mu-source
export WL_MU_SOURCE="$WL_MU_PLUGINS_SOURCE"
export WL_SETTINGS_SOURCE=/path/to/selected-settings-source
export WL_HEADLESS_LOGIN_SOURCE=/path/to/official-headless-login-0.4.4

for contract in tests/contracts/*-contract.php \
  tests/modernization/session-handler-contract.php \
  tests/modernization/session-operation-contract.php \
  tests/modernization/checkout-session-error-contract.php \
  tests/modernization/checkout-error-causality-contract.php \
  tests/modernization/free-order-completion-contract.php \
  tests/modernization/session-queue.php; do
  php "$contract" || exit 1
done
```

PHP 8.2 is the native target; the 2026-10-08 local selected-component run used
PHP 8.4.11. Set optional `WL_WOOGRAPHQL_BASELINE_SOURCE` to an exported historical 0.21.2.2
bundled dependency root at `63202b2` (the later contract donor already uses JWT7) to run same-key old-library/new-handler token replay and default-key refusal
controls. `WL_WOOGRAPHQL_SOURCE` defaults to this owner.

Some lifecycle integration fixtures retain native refresh helper cases for the
later repaired Headless integration. The donor's native-refresh runner was not
carried: it requires a different repaired source/pin cohort and is not selected
stack evidence. The unchanged native-cookie component is explicitly bounded.
Do not use the historical protected 8106 checkout harness/database.

Keep runtime lifecycle admission fail closed: these controlled test manifests
and source pins are not a generator for installed source/callback trust.

`cart-session-source-digest-contract.php` uses the actual retained lifecycle and
selected WP_Hook with disposable PHP files/autoloaders. Its namespace `hash_file`
and `realpath` counters always invoke the native functions; they are test
instrumentation, never shipped behavior. It verifies request-local raw digest
reuse and successful exact-path hits without repeated canonicalization, while
preserving independent expected-pin comparisons, canonical aliases, distinct
hard-link identities, uncached wrappers/failures, live POST predicates and
autoload/include/reentry boundaries. Deployed PHP is assumed immutable between
ordinary callbacks; fresh requests check source edits/removal/replacement. A host
UID that can read mode0000 reports the unreadable-file case as skipped explicitly.
It needs only `WL_WORDPRESS_SOURCE` and `WL_WPGRAPHQL_SOURCE` from the inputs above;
it does not bootstrap a site, access a database or measure request latency.

The `cart-session-buy-now-*-contract.php` cases cover the finite Woo11.2
same-object DATA adapter, actual WPGraphQL root/final invocation guard, durable
owner/UUID reservation and acknowledged native-save evidence. The order contract
uses actual WC_Order/WC_Abstract_Order::save with a controlled datastore and empty
item groups to isolate native swallowed-save behavior; full line/fee/shipping/tax
readback, actual MySQL concurrency/disconnect, guest credential and HTTP behavior
remain installed-fixture acceptance. These test callbacks/recorders are never
installation trust. No service, site, database or payment provider is started.

The item authority and selector contracts are focused regressions for the reviewed
first-checkpoint gaps. They use the native four item/store classes and existing
lifecycle/WP_Hook recording boundaries. DATA controls include actual cart-session
flush of seeded discount maps. `WL_BUY_NOW_ADAPTER_SOURCE` can point to an exported
prior adapter solely to demonstrate these regressions; it never selects or edits
an installed site. The normal source remains this owner checkout.
