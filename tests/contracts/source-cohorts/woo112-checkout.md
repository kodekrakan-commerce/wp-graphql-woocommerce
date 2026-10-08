# Selected Woo 11.2 checkout source handoff

The retained order-first application needs no additional version repair for the
reviewed native paths. The candidate has WordPress 7.1.3, WooCommerce 11.2.0,
WPGraphQL 2.23.1 and Stripe 11.0.1. The application source remains
`9c2d5a46009f1ad54e66f4e760b43142835e9e42`; provider Operation admission is
preserved. `woo112-checkout.json` contains exact file paths and 69 source keys
for the existing lifecycle external cohort seam. It contains four finite
callback descriptors and two Stripe callback review candidates, deliberately
outside those descriptors. Merge source keys and separately review/bind actual
participating receivers and ordered hook registries in the parent's single
fixture adapter. This file does not generate trust from an installed inventory.

The read-only comparison was
`evidence/m1-cohort-20261008/woo-native-source-diff.txt`. The parent reviewed cart,
WC_Checkout, WC_Order and the non-coupon WC_Abstract_Order ranges. This owner
reviewed the remaining user functions, coupon portion, CPT stores, order
functions and metadata changes, with the actual candidate defining files.

| Source change | Retained boundary and disposition |
| --- | --- |
| Woo user functions | `wc_create_new_customer` and `wc_set_customer_auth_cookie` are unchanged in the selected diff. Reservation precedes insertion; exact customer role/data and cookie capsule checks remain. Past-order lookup now handles a missing user; purchase-history aggregation changes do not authorize account creation. Last-active updates use an explicit threshold filter and checked prior meta value. Existing callbacks must retain their reviewed source/receiver; no account target or role comes from these additions. |
| Coupon portion | Added edited-total coupon helper is intended for admin editing and is not invoked by the checkout path. Coupon removal adds an action; any actual participating callback still needs review. Checkout reads its cart totals and creates native items; this slice does not admit an admin refund/coupon mutation. |
| Native CPT create/status | `WC_Order_Data_Store_CPT::create` still delegates to the base create and emits `woocommerce_new_order` for the same captured pending order. Pending materialization before the sole initial save prevents the raw-empty/persisted-pending mismatch. Pending key length remains under the new 20-character status warning threshold. Order object/store/customer/UUID and native save start/completion remain checked. |
| New deferred item deletion | Native item deletion captures IDs and deletes on save; new store methods reject failed SQL. Fresh order creation has no old persisted item deletion authority. No resume/foreign order path is admitted. The native source components still exercise fresh constructor/CPT create, and native save failure cannot reuse an earlier saved latch. |
| Refund/cache/restore changes | Refund aggregation and cache priming changed; fresh metadata read remains forced before deferral succeeds. Trash restore temporarily wraps transactional email listeners; checkout never invokes trash restore. Do not qualify a restore or refund flow from this checkout manifest. |
| WC_Data / WC_Meta_Data / metadata store | WC_Data can clear its raw meta cache and handles virtual meta with no ID as zero. Protected deferral continues to require exactly one positive persisted metadata ID for both deferral and UUID, so virtual zero-ID meta cannot authorize success. WC_Meta_Data changes are annotations. Date-query precision changes do not change positive metadata persistence checks. |
| Order functions | Default and paid-status functions retain their selected behavior. Cache invalidation avoids redundant user-meta deletion; refund attribution/tax handling fixes are outside checkout admission. Old guest cart retirement still requires confirmed destination, fresh persisted order deferral, exact receipt and same-request acknowledgement. |
| DraftOrders | Entire file is byte-identical to the retained hard-coded pin `ea250541fcff025224ec1478197ae28d4ec78b19cd9572f89b232551eda41e45`. Its native register callback only appends draft; it does not replace pending/default/status getter behavior. The two payment-status callbacks also append draft. Keep the exact receiver, 10/1 registration and 999/1 append descriptors; do not admit other status writers. |
| Settings deferred receiver | Exact four-argument callback receives the already captured order, refuses invalid supplied receivers without fallback, writes metadata only and returns pending/no redirect. Fresh positive-ID metadata read precedes cart retirement. It does not execute Stripe payment processing. |
| Stripe participating files | `WC_Stripe::add_gateways` uses configured gateway instances; the existing native cart configuration remains the owning review. Express `add_order_meta` returns early for ordinary JSON GraphQL; its POST express branch can save a separate order/custom metadata. That branch remains unqualified. Two exact source hashes are supplied for parent reconciliation; no new gateway/express/payment authority is granted. |

All 12 previously pinned native-pending class/interface/utility files already
match the selected candidate bytes. The pending component now also pins the
actual `woocommerce.php` header and uses a declared `WC_VERSION=11.2.0` bootstrap
constant, correcting its stale 10.6 label. No source hashes were changed merely
to stop a runtime refusal. Application lifecycle/handler/Operation bytes did not
change in this checkpoint.

The JSON covers the AppContext/base-loader plus selected default and owned Woo
loader classes. Loading a class is not callback admission. The existing guard
still requires the exact instantiated loader sources, empty pending buffers,
unchanged loader identities and `clear_all()` after checked customer replacement.
Unlisted extension loaders or callbacks retain refusal. If the parent's pending
Headless/lifecycle fix changes an included defining file, review and update only
that source entry before installed execution.

Focused checks against candidate files on host PHP 8.4.11:

- 25 native fresh-pending controls: actual constructor/setters/getters/save and
  inherited CPT creation; SQL, cache, metadata, account fence and qualification
  remain recording seams.
- 2 native order-save controls: actual swallowed payment-save failure and fresh
  successful save evidence; controlled datastore/auth/hook boundaries.
- 38 pending callback-cohort controls: actual lifecycle, WP_Hook/plugin.php and
  pinned DraftOrders callback; controlled ownership/source class seams.
- 50 paid checkout component controls: actual WC_Order/WC_Data/WC_Meta_Data and
  Settings receiver; controlled metadata store, SQL/adoption and qualification.
- 87 paid callback-cohort controls: actual lifecycle/native WordPress metadata
  sanitizers and hooks; controlled ownership/order classes, no writer execution.

Use existing runners with `WL_WORDPRESS_SOURCE`, `WL_WOOCOMMERCE_SOURCE`,
`WL_WPGRAPHQL_SOURCE`, `WL_MU_PLUGINS_SOURCE` and `WL_SETTINGS_SOURCE` pointing to
selected source roots. Run the five `cart-session-{native-pending,
native-order-save,pending-cohort,paid-checkout,paid-cohort}-contract.php` files.
The parent owns PHP 8.2 installed execution and all fixture operations.

These checks do not qualify native storage/account creation, installed callback
composition, live payment/provider behavior, shipping/email integration or the
connected browser. Parent must reconcile actual callbacks without suppressing
required features, then prove synthetic order-first checkout, durable order and
cart retirement/receipt behavior in the sealed fixture. HPOS, external Stripe
payment/webhook/receipt parity and unsupported express/admin paths remain
explicit gates. No native fixture operation, provider request or publication was
performed in this owner slice.
