# Owned WooGraphQL 1.0.3-derived source

The selected owner descends from `a03794934147412fbe3702564df68d00f2b00570`.
Its upstream input is the verified official 1.0.3 distribution, source
`c401cee2f62df80d463145f16192937de2d656ab`, ZIP SHA256
`202099867ce7b7bc9e1d5ed133096a534f11259f6a465732ec6e24b8e9d0d5b2`.
Import checkpoint `db04ae1` descends from owned 0.21.2.2 `63202b2`.
The 25 bundled dependency files remain byte-for-byte as recorded in
`upstream-bundle-sha256.json`. Root Composer metadata retains the package identity,
empty requirements and prebuilt distribution ownership. Do not run Composer
install/update here: the imported Composer lock is provenance, not an installer
input for this distribution manifest.

Application version 1.0.3.1 remains unpublished. The bounded source port from
immutable retained donor `77afba51fd36380eb413fe09e59682e264fe3f85` adds the owned
cart-session HTTP boundary to the actual 1.x seams. See
[owned-session-port.md](owned-session-port.md) for the file mapping, tests and
remaining native integration requirements. This source selection replaces the
previous manager-only experimental architecture disposition. Historical source
and fixture evidence does not qualify the selected installed stack.

The 1.x bootstrap, loaders, customer/order/product schema, native brands,
WP_Error validation, notices and shipping phone remain. Unchecked CheckoutInput
fees, createdVia and authenticate:false were already withheld at the selected
base. Checkout uses the server's order needs_payment decision, narrow deferred
Stripe retry matching, bounded same-session order-summary hashes and browser
metadata validation. Browser paid/transaction claims cannot complete chargeable
orders. Protected metadata updates preserve the 1.x fresh native lookup, verify
its readback, and retain the originally captured order as the write receiver.

The selected transport is `woocommerce-session: Session <JWT>` and prepared
server-bound customer token fields. Store API / both configuration and supplied
Cart-Token authority are refused before protected session access. JWT7 and its
32-byte minimum HS256 key requirement remain. A configured key is resolved once;
no default fallback or normalization silently changes its bytes. Same-key
synthetic old/new token replay remains available in the handler contracts using
`WL_WOOGRAPHQL_BASELINE_SOURCE`. Live key inventory/migration and store acceptance
remain separate rollout requirements.

The lifecycle requires explicit reviewed source and callback cohorts; its source
admission default is empty. It must remain closed until the selected native
stack and reachable callbacks have been reviewed in the finite integration
adapter. The initial bounded native target is PHP 8.2, WordPress 7.1.3,
WooCommerce 11.2.0, WPGraphQL 2.23.1, single site and CPT orders. HPOS, live
parallel database/cache behavior, native account/adoption/refresh/retirement,
provider outcomes and browser/store journeys remain open gates. Components and
syntax/bundle checks alone are not native or full acceptance.

The old `tests/modernization/checkout-contracts.php` belongs to the protected
8106 fixture and is historical. Do not execute it on the new synthetic fixture
or restore its old database/order IDs as part of this source port.
