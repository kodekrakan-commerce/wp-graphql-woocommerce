# Finite detached provider admission

`Cart_Session_Operation` admits the architecture's exact `WlProviderLogin`
operation for Facebook, Google, GitHub, LinkedIn and deliberately configured
Generic OAuth. The operation returns only token/expiry fields and
`user { id databaseId }`. Its opaque code/state and account revision must match
bounded input formats; the final coerced input must remain unchanged. Comments
and formatting normalize through the actual GraphQL printer. Other operation
names, aliases, fragments, directives, default variables, changed selections,
password values under this reserved name, mixed cart/auth and batches fail closed.

Before detaching, the installed source cohort must pin all 20 selected Headless
class/trait files and its bootstrap. Before the native callback runs, the same
pins are checked again and its static closure must be the genuine
`Mutation\Login::mutate_and_get_payload()` factory. The terminal pre-mutation
observer refuses substituted callbacks, changed input and prebuilt payloads.
The native Headless `Auth::login` / `OAuthFlow` guard then owns cookie/config/state
validation and atomic consumption. Woo does not grant a caller-supplied state
permit. Existing password, refresh, checkout and cart contracts remain separate.

`provider-source-pins.json` is a fixed component-test input selected from Headless
`bf9e6eb72149365a0c042b32776d7a43b7ff53be`; it is not installed configuration or a
runtime pin generator. Update an installed fixture's reviewed
`WOOGRAPHQL_CART_SESSION_SOURCE_COHORT` explicitly with these keys and hashes,
preserving its other cohort entries. Source changes require reviewed new pins.
The prior Headless dependency and Instagram-retirement boundaries remain intact.

Run against actual selected Headless source and genuine WPGraphQL source:

```sh
WL_WPGRAPHQL_SOURCE=/path/to/wp-graphql-2.23.1 \
WL_HEADLESS_LOGIN_SOURCE=/path/to/selected-headless-source \
php tests/modernization/session-operation-contract.php

WL_WPGRAPHQL_SOURCE=/path/to/wp-graphql-2.23.1 \
WL_HEADLESS_LOGIN_SOURCE=/path/to/selected-headless-source \
WL_PROVIDER_BAD_PIN=1 WL_PROVIDER_CASE=provider-source-pin-tamper-refusal \
php tests/modernization/session-operation-contract.php

WL_WPGRAPHQL_SOURCE=/path/to/wp-graphql-2.23.1 \
WL_HEADLESS_LOGIN_SOURCE=/path/to/selected-headless-source \
WL_PROVIDER_OMIT_PIN=1 WL_PROVIDER_CASE=provider-source-pin-tamper-refusal \
php tests/modernization/session-operation-contract.php
```

The focused run has 72 operation controls plus two separate bad/missing pin
controls. It uses the actual GraphQL executor/instrumentation/mutation wrapper,
genuine pinned Headless factory and actual early OAuth guard. The positive
admission case intentionally reaches `oauth_flow_invalid` without a native flow
cookie: it proves factory/guard routing, not provider success. WordPress hooks,
SQL, cart handler and account side effects remain explicit controlled seams.
PHP 8.4.11 was the local host; PHP 8.2 native fixture execution belongs to the
parent. Updated Operation pins also preserve the 36 checkout-origin controls
and 34 CLI lifecycle integration controls on that host. One initial lifecycle
`native-rejection-raw-errors` assertion failed; the isolated child and full rerun
passed with no source change. This is bounded repeat evidence, not a native
HTTP or nondeterminism qualification.

Native options atomicity/concurrency, provider transport/account/JWT success,
installed detached scopes and browser writer/cookie behavior require the sealed
fixture and connected tests. Controlled issuer behavior cannot substitute for
external supported-provider success; the per-provider external issuer gate
remains in release acceptance.
