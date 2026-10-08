# Buy-now integration seam — selected Woo11.2

The owning adapter is `Cart_Session_Buy_Now`; Settings' three named resolvers pass
actual context/info to the separate operation origin. Authentication purpose and
normal checkout retirement/adoption remain separate. Native WPMutationType's
exact receiver/factory and current configured callback are checked at terminal
observation; the input/identity/schema/context/info record is consumed once.

Scratch work uses captured cart/session/customer/cart-session/fees objects and
one captured database lock. Native `WC_Cart_Session::set_updates_enabled_for_cart`
is required (no older-core fallback). Cart lines/coupons/legacy totals/fees,
customer addresses/pending changes and shipping packages are restored in finally;
trusted customer metadata is isolated with finite WC_Meta_Data clones. One named
bootstrap shipping predicate and one named customer-save guard are installed
before registry freeze. Ordinary handler persistence/reload/output/finalization
fails closed inside DATA work. Guard failure aborts the owned database authority
and suppresses credentials without claiming native-order rollback.

Settings quote adds optional billingAddress. Create requires expectedAmount and
expectedCurrency; selection/address/rate validation and fresh native calculation
happen before reservation/save. Existing quote output represents legitimate fees
within productSubtotal so product+shipping+tax equals amount in Stripe minor units.

`wl_buy_now_v1_` canonical options rows bind database/session/account/UUID owner,
normalized input fingerprint, phase, order ID and authoritative item/address/
shipping/fee/tax/totals proof. Pending reservation is committed/read back before
native save. Existing lifecycle create/resume/save hooks dispatch explicit buy-now
mode; exact new order gets metadata before first save, ID binds at new_order, and
successful after-save alone supplies completion evidence. Fresh readback is
required before completion. The original cart is restored before receipt mapping
and attempt completion share one checked transaction; ordinary
order_awaiting_payment is never overwritten. No transient or expiring option lock
is authority. Pending/unbound is in_progress; full bound pending readback can
complete that same canonical order; uncertain persistence exposes no identifiers.
Complete attempts preserve canonical payment status and cannot reprice or create.
Legacy metadata-only attempts are read-only holds for store reconciliation.

Installation is still fail closed and separately coordinated. Extend reviewed
source pins with adapter/storage, WC_Data/WC_Cart_Fees/WC_Shipping/WC_Meta_Data and
the three actual Settings functions; update changed handler/operation/lifecycle
pins. Review selected calculation callbacks, exact native save receiver and
customer metadata/shipping getter hooks in the actual stack. Do not derive
installation trust from these recording tests. Provider-wallet success remains
M5 connected acceptance.

Component checkpoint (8 October2026, host PHP8.4.11, Woo base0f8d273 /
Settings baseb1f3df3): DATA14, origin23, storage15, native-save11 cases pass;
Settings schema/input12 pass. Existing owned-handler89, checkout-origin36,
owned-all-handoff36, lifecycle-integration40, checkout-order48,
source-digest22 and session-operation cases also pass. PHP lint and diff checks
pass. Fixed expected component source hashes were refreshed for the edited
owners/declared fixture. No installed source/admission was edited, no database or
provider was contacted, and no new tooling was installed. Native PHP8.2,
connected totals/items/shipping/receipt recovery, foreign-owner negative cases
and wallet/provider behavior remain the sole fixture owner's next qualification.
One whole-product independent review remains the coordinated final review.

Focused Astra correction (8 October2026): both reviewed P1 findings are corrected.
The optional native coupon_discount_totals/coupon_discount_tax_totals now use
finite native getter/setter capture/reset/restore with original dynamic-property
presence preserved. Seeded account-cart controls execute the actual native
cart-session flush after both success and throwing scratch callbacks, proving
that original discount maps persist. All three controls fail against09697c6.

Order projection qualifies the19 selected native item/factory/store/interface/
trait sources in `woo112-buy-now-items.json` plus the selected WordPress
get_metadata/get_metadata_raw source before the factory/metadata path. Each of
the four compared groups requires exact native item and WC_Data_Store wrapper,
exact concrete store instance/type, native item type and ID/order ownership;
persisted IDs must be positive, unique and match their group keys. Before native
construction, bootstrap terminal guards refuse foreign datastore maps/type
selectors or item classnames; non-null get_order_item_metadata short circuits are
refused in buy-now mode. These eight hooks also participate in the frozen cohort.
No per-resolver hook edits or generic receiver-admission fallback were added.

Corrected DATA17, item authority39, selector/freeze45, first-save11, origin23 and
storage15 cases pass on host PHP8.4.11 (150 buy-now cases). The prior09697c6 adapter
fails35 new item negative controls. Existing paid-cohort87, pending-cohort38,
checkout-origin36, all-handoff36, lifecycle-integration40 and source-digest22
cases pass. Fixed expected owner/test-fixture pins were refreshed; source pins
are installation inputs to review, never an automatically inferred allowlist.
No runtime/services/SQL/provider actions occurred. Settings remainsa8e4cfb.
Root's native PHP8.2 and connected order/readback/recovery checks remain required.
