# Changelog

Notable changes to `suqo/sdk-php`.

Format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); this
project follows [Semantic Versioning](https://semver.org/) as described in
[VERSIONING.md](VERSIONING.md).

## [Unreleased]

_Nothing yet._

## [2.1.0] - 2026-12-31

Additive — a **MINOR** change under [VERSIONING.md](VERSIONING.md). Syncs the
`/api/v1` change in be-suqo #1741, released to `main` by #1751 (`1957a64`), and
the later ones up to `56aec5f` (#1756, #1757, #1758, #1786, #1787, #1793, #1828). No
existing class, method, property type or exception parent moves.

### Added

- `$suqo->byop->updatePaymentMethod($paymentTypeId, $params)`:
  `PATCH /byop/payment-methods/{payment_method_id}/` turns one payment method on
  or off at checkout and returns its updated `PaymentMethod`. The method keeps
  its order. Turning it on before its credentials are saved, or turning off the
  last one once you have a verified method, throws a `ValidationError` on
  `is_active`. Adds `UpdateByopPaymentMethodParams`.
- The playground's BYOP page gains a form that turns a method on or off.
- `PlanSwitchPlan::$type` (`simple` or `tiered`) and `$planName` (set only on a
  `tiered` product), on a plan-change quote and a plan-change checkout session.
  `$name` is the product's name. The `subscription.plan_changed` webhook carries
  the same two fields.

### Changed

- `examples/manage_byop.php` is split into one subcommand per route: `list`,
  `turn-on`, `turn-off`, `set-credentials`, `set-fee` and `clear-fee`. The old
  `<payment_type_id> <percent>` arguments are now
  `set-fee <payment_type_id> <percent>`.
- `docs/byop.md` gives the rate limit the BYOP writes share: 10 a minute per
  account by default.
- `checkoutSessions->read()` on a session that is no longer open: the 404's
  `$error->rawBody` now also has `code` (`already_paid`, `expired` or
  `not_found`) and `completed_at`, beside `return_url`.
- An inline checkout item's `discountAmount` can't be negative, and `amount`
  minus `discountAmount` must be at least 50. The API answers 400 otherwise.
- A buyer can retry a checkout session until it is paid or expires, so
  `checkout.succeeded` may follow a `checkout.failed` for the same session.
- `subSellers->updateMdr()`: the API no longer requires `mdrType` to match the
  sub-seller's SUQO fee type.
- `examples/manage_notification_settings.php` and the playground's Notifications
  page only change the email switch.

### Fixed

- `feeInvoices->list()` and `autoPaging()` call `GET /fees/invoices/`, where the
  API moved the route in December 2026. On 2.0.0 they throw `NotFoundError`, so
  **upgrade if you list fee invoices**. Your code doesn't change.
- `docs/webhooks.md`: `invoice.reminder` goes out on the 1st, 4th and 8th of the
  month, for unpaid invoices only, and SUQO's invoice for fees a parent collects
  goes to that parent only.
- `docs/errors.md` lists every call with a default rate limit. The docs called
  `checkoutSessions->create()` the only one.

### Deprecated

- `NotificationSettings::$buyerSmsNotificationsEnabled` and the
  `UpdateNotificationSettingsParams` argument of the same name. The API withdrew
  the SMS switch: the property now reads `null`, and an update that sends it
  succeeds and changes nothing. Both are removed in the next major.

## [2.0.0] - 2026-12-21

A **MAJOR** change under [VERSIONING.md](VERSIONING.md), with two breaking
changes (see Changed): `BankAccount::$id` changes type, because the API stopped
sending integer ids and 1.3.x bank-account calls no longer reach an account;
and `subscriptions->renew()` returns `CheckoutSession|RenewalCoveredByCredit`,
because the API can now answer a renewal without opening a session. Both match
the TypeScript SDK and the Naming Map. Catch-up sync with be-suqo `main` at
`c6114be` (#1724, #1725, #1734, #1736, #1738, #1740). Everything else is
additive: no other class, method, property type or exception parent moves, and
new model properties are nullable.

### Added

- `$suqo->subscriptions->cancelScheduledChange($id)`:
  `DELETE /subscriptions/{id}/scheduled-change/` withdraws a plan change booked
  for the next billing date.
- Plan changes billed at the next billing date: `ProrationMode`
  (`ProrateImmediately`, `NextBillingDate`) and
  `PlanChangeParams::withProrationMode()`, sent as `proration_mode` by
  `changePreview()` and `change()`.
- `PlanChangeQuote`: `currentPlan` and `newPlan` (`PlanSwitchPlan`),
  `creditAdded`, `effectiveDate`, `prorationMode` and `renewalAmount`; and on
  `change()`, `reason`, `proration` (`CheckoutSessionProration`) and
  `planSwitch` (`PlanSwitch`).
- `Subscription::$scheduledChange` (`ScheduledPlanChange`, with
  `ScheduledPlanChangeCustom`) and `Subscription::$creditBalance`, the renewal
  credit.
- `reason`, `proration` and `planSwitch` on every session response:
  `CheckoutSession` (create and renew) and `CheckoutSessionDetail`
  (`checkoutSessions->read()`).
- `RenewalCoveredByCredit` (`code`, `detail`, `coveredByCredit`, a
  `CoveredByCredit`): what `subscriptions->renew()` returns when account credit
  pays the whole renewal and the API opens no session.
- `$suqo->subSellers->retrieveMdr($subSellerId)` and
  `->updateMdr($subSellerId, $params)`: `GET`/`PATCH
  /sub-sellers/{user_public_id}/mdr/`, your MDR (merchant discount rate) on a
  sub-seller's BYOP payments. `updateMdr()` is a partial update. Adds
  `SubSellerMdr` and `UpdateSubSellerMdrParams`.
- `$suqo->accountDetails->retrieve()`: `GET /account/`, the account a client
  runs as with its registration details. Adds `AccountDetails` and `KycDocumentLink`.
- `$suqo->feeInvoices`, `list` and `autoPaging`: `GET /fee-invoices/`. Adds
  `FeeInvoice`. Throws `SuqoConfigError` on a `withAccount()` client.
- Five webhook events in `WebhookEvent`: `SubscriptionPlanChanged`,
  `SubscriptionScheduledChangeCancelled`, `InvoiceIssued`, `InvoicePaid` and
  `InvoiceReminder`. `docs/webhooks.md` describes all five bodies.
- Examples: `show_account.php` and `list_fee_invoices.php`, new subcommands in
  `manage_sub_sellers.php`, and `manage_subscription.php` and
  `manage_bank_account.php` split into one subcommand per route (bank accounts
  by `bnkac_…` id). `webhook_handler.php` now dispatches the plan-change,
  `invoice.*` and KYC events. The playground gains Account and Fee invoices pages, an
  MDR form, a proration mode and a scheduled-change panel.

### Changed

- **Breaking.** `subscriptions->renew()` returns
  `CheckoutSession|RenewalCoveredByCredit` (it returned `CheckoutSession`). When
  renewal credit pays the whole renewal the API answers 200 with no session, and
  `renew()` returns a `RenewalCoveredByCredit`; it picks the model from the
  body's `code`, never the status. Code that reads `checkoutUrl` straight off
  the result needs an `instanceof CheckoutSession` check first.
- **Breaking.** Bank accounts are addressed by public id.
  `BankAccount::$id` is now a `?string` holding the `bnkac_…` id (it was
  `?int`), and
  `bankAccounts->read()`, `update()`, `delete()` and `sendOtp()` and
  `Endpoints::bankAccountRead()`/`bankAccountSendOtp()` take `int|string`.
  Passing an `int` is deprecated: it still compiles, but the API no longer
  knows integer ids. Code that stored or compared `$id` as an int needs to
  store the string.
- The API now answers field errors on `changePreview()` and `change()` with 422
  instead of 400, so they surface as a `SuqoError` with `status` 422 (concretely
  `ServerError`) rather than a `ValidationError`. The field-keyed body is in
  `rawBody`. No SDK code changed. `updateBillingCycle()` also answers 422 while a
  plan change is scheduled.
- On sandbox a submitted KYC now reads `KYC_VERIFIED` straight away, with
  `verifiedAt` null.
- `subscriptions->renew()` on a deleted subscription now throws
  `NotFoundError` (404); the API used to fail with a 500.

## [1.3.0] - 2026-12-11

Additive — a **MINOR** change under [VERSIONING.md](VERSIONING.md). Syncs the
`/api/v1` changes in API v1.6.3, sub-sellers included. No existing class, method,
property type or exception parent moves. Every new constructor argument is
optional and comes last. New names follow the Naming Map v1.4.

### Added

- `SuqoClient::withAccount($subSellerId)` and a new `account` option on
  `SuqoClient` and `Config::resolve()`. They act as one of your sub-sellers by
  sending its `usr_…` id as the `Suqo-Account` header on every request,
  next-page links included. `$suqo->account` reads the bound id. Adds
  `Config::$account` and `Config::withAccount()`. A blank id, or one with a
  control character, raises `SuqoConfigError`.
- `$suqo->subSellers`:
  - `list`, `autoPaging`
  - `register`: `POST /sub-sellers/registration/`. Returns a
    `SubSellerRegistration` whose `result` is `created` (with `subSeller`), or
    `consent_requested` (with `consentId`) when the email is already on SUQO.
    The tax document type and number are optional.
  - `requestConsent`: the same route with only an email
  - `verifyConsent($consentId, $params)`: `POST /sub-sellers/consent/{id}/verify/`
  - `resubmitKyc($subSellerId, $params)`: `PATCH /sub-sellers/{id}/kyc/`. An
    empty one throws `SuqoConfigError` before any request.

  Every `subSellers` call throws `SuqoConfigError` on a `withAccount()` client.
  Adds `SubSeller`, `SubSellerKyc`, `SubSellerConsent`, `SubSellerRegistration`,
  `RegisterSubSellerParams`, `ResubmitSubSellerKycParams` and
  `VerifySubSellerConsentParams`.
- `$suqo->notificationSettings` — `retrieve` and `update`
  (`GET`/`PATCH /configurations/notifications/`). They set a sub-seller's buyer
  email and SMS notices, on a `withAccount()` client. Adds
  `NotificationSettings` and `UpdateNotificationSettingsParams`.
- `multipart/form-data` uploads through `Transport::requestMultipart()`. A file
  (`UploadFile`) is an `SplFileInfo` or `['filename' => …, 'content' => …]`.
  The body is encoded in the transport, so `HttpClientInterface` and both
  bundled clients are unchanged.
- Two webhook events in `WebhookEvent`, both accepted by `webhooks->create()`:
  - `KycStatusChanged` (`kyc.status_changed`): the KYC of your account, or of
    a sub-seller you act for, was submitted, approved or rejected.
  - `SubscriptionRenewalReminder` (`subscription.renewal_reminder`): a renewal
    reminder for one of your subscriptions is going out.

  Their bodies are described in `docs/webhooks.md`.
- BYOP: eSewa credentials take an optional `intent_merchant_secret`, your eSewa
  Intent access key, which turns on eSewa mobile payments for that method.
  `ByopCredentialsParams` already passes it through, so this is documented only.
- `DetailResponse::$deliveryId` (`?string`). `webhooks->testDelivery()` now
  returns the id the test is sent with, which is the `X-SUQO-Delivery-Id` header
  and the `delivery_id` body field the endpoint receives. Every other
  `DetailResponse` leaves it null. The Naming Map has `testDelivery()` return a
  new `WebhookTestDelivery`. In PHP that would change a released return type,
  which is breaking, so it waits for a major version.

### Deprecated

- The API retired the `esewa_intent` BYOP method type: eSewa mobile payments
  now run on `esewa` with `intent_merchant_secret`. Saving credentials for an
  `esewa_intent` method is refused with a `ValidationError`. Older rows can
  still report `paymentType` `esewa_intent`, as a plain string. No SDK type
  changes.

### Not yet exposed

- `GET /products/{public_id}/`. It returns the dashboard's product shape (`id`,
  flat VAT fields, `user`, `plan[].billing_cycles`), not the list's partner
  shape (`product_id`, `vat`, `plan[].billing_periods`), so `Product` can't
  decode it. Held until the API settles which shape it returns.

### Changed

- `Endpoints` gained `SUB_SELLERS`, `SUB_SELLER_REGISTRATION`,
  `NOTIFICATION_SETTINGS`, `subSellerKyc()` and `subSellerConsentVerify()`.
- `PATCH /sub-sellers/{usr_id}/kyc-resubmit/`, listed under *Not yet exposed*
  in 1.2.0, was removed from the API. `resubmitKyc()` uses its replacement.
- Documentation: new `docs/sub-sellers.md` and `docs/notification-settings.md`,
  plus `withAccount` in `docs/client.md`, `requestMultipart` and the header in
  `docs/http.md`, and the new models and params in `docs/models.md`. Every
  resource page now opens with a link to its runnable example.
- Playground: the "Endpoints" page is now "Webhooks" (`/webhooks`), and
  `/endpoints` redirects there. New pages:
  - Payouts, Bank accounts and BYOP, from 1.2.0.
  - Sub-sellers: register and resubmit KYC with file uploads, consent and
    verify, and *Act as*, which is `withAccount()`.
  - Notifications.

  Other changes: a plan-change preview/apply form on the Subscription page,
  the test delivery's id on Webhooks, an "acting as" indicator with *Stop
  acting* in the header, and an updated playground README.
- Examples: new `manage_sub_sellers.php`, with one subcommand per sub-seller
  route (`list`, `register`, `consent`, `verify`, `resubmit-kyc`, `act`), and
  `manage_notification_settings.php`. `manage_webhooks.php` prints the delivery
  id.

## [1.2.0] - 2026-11-25

Additive — a **MINOR** release under [VERSIONING.md](VERSIONING.md). Syncs the
`/api/v1` routes the API gained since 1.1.0, except sub-sellers. No existing
class, method, property type or exception parent moves.

### Added

- `subscriptions->changePreview()` and `->change()` — preview, then apply, a
  move onto another price (`POST /subscriptions/{id}/change-preview/` and
  `/change/`). Adds `PlanChangeParams`, whose `billingPeriod()` and `inline()`
  named constructors keep the two target shapes apart like `CheckoutItem`, and
  `PlanChangeQuote`. An upgrade returns a `checkoutUrl`; a plan that cannot
  change answers 422, which surfaces as a `SuqoError` with `status` 422.
- `$suqo->payouts` — `list`, `autoPaging`, `create`, `read`. Adds `Payout`.
  Amounts are decimal strings at up to three places.
- `$suqo->bankAccounts` — `list` (unpaginated), `create`, `read`, `update`
  (verifies with the emailed OTP), `delete`, `sendOtp`. Adds `BankAccount`,
  `BankAccountParams` and `BankAccountUpdateParams`.
- `$suqo->byop` — `paymentMethods` (unpaginated), `updateCredentials`,
  `updateFee`. Adds `PaymentMethod`, `ByopFee`, `ByopCredentialsParams` and
  `ByopFeeParams`.

### Not yet exposed

- Sub-sellers, deliberately left for a later release: `GET /sub-sellers/`,
  `POST /sub-sellers/registration/`, `PATCH /sub-sellers/{usr_id}/kyc-resubmit/`
  and the `Suqo-Account` header for acting as a sub-seller.

### Changed

- `Endpoints` gained the new routes and interpolators; every URL literal still
  lives there alone (I4).
- Documentation: new `docs/payouts.md`, `docs/bank-accounts.md`,
  `docs/byop.md`; plan change in `docs/subscriptions.md`;
  three new runnable examples — `request_payout.php`,
  `manage_bank_account.php`, `manage_byop.php` — and a plan-change preview in
  `manage_subscription.php`.

## [1.1.0] - 2026-10-05

<!-- Release-As: 1.1.0 -->

### Added

Full parity with the current `/api/v1` document. Every operation openapi
declares is now exposed, so the README's *Not yet exposed* table is gone. All of
it is additive: no existing class, method, property type or exception parent
moves.

- `checkoutSessions->create()` / `->read()` — a checkout session collects one
  payment for up to ten billing periods, or for lines you price yourself. Adds
  `CheckoutSession`, `CheckoutSessionDetail`, `CheckoutSeller`,
  `CreateCheckoutSessionParams` and `CheckoutItem`, whose two named
  constructors — `billingPeriod()` and `inline()` — make the API's mutually
  exclusive item shapes unrepresentable rather than a 400 found at runtime.
  `create` is the one rate-limited endpoint (20/min); being a write, it is not
  retried for you.
- `subscriptions->renew()` — opens a checkout session for the next payment on an
  existing subscription, reusing its customer and billing period. Note the
  API's singular `/subscription/renew/` path.
- `subscriptions->read()` and `->resume()`.
- `customers->create()` and `->update()`. `create` is an upsert: an email or
  phone already on the account is corrected and answered 200 rather than 201,
  which is what makes it safe to retry. Adds `CustomerCreateParams` and
  `CustomerUpdateParams`, which keep `null` (leave the field alone) distinct
  from `''` (clear it).
- `$suqo->webhooks` — the eight management operations: `list`, `create`, `read`,
  `replace` (PUT), `update` (PATCH), `delete`, `secret` and `testDelivery`.
  Adds `WebhookEndpoint`, `WebhookEvent`, `SigningSecret`, `DetailResponse`,
  `WebhookParams` and `WebhookUpdateParams`. This is unrelated to
  `Webhook::verify()`, which still needs no client and no network; the two meet
  at `secret()`. `list` is the API's one unpaginated collection — a bare array.
- `Suqo\IntervalType` — the `day`/`week`/`month`/`year`/`one_time` enum, with
  the same tolerant `parse()` as `SubscriptionStatus`. `BillingPeriod::$intervalType`
  stays a `?string`; retyping a published property would be breaking.
- `Wire::arr()` and `Wire::nflexbool()` — `line_items` is kept exactly as it
  arrives, and `is_expired`, which openapi types as a string, decodes from
  either spelling.

### Changed

- `Endpoints` gained the new routes and interpolators; every URL literal still
  lives there alone (I4).
- Documentation: a new `docs/checkout-sessions.md`, a management half to
  `docs/webhooks.md`, and three new runnable examples —
  `checkout_session.php`, `manage_subscription.php`, `manage_webhooks.php`.

## [1.0.0] - 2026-09-14

### Changed

- **The public surface is now stable.** `1.0.0` is a commitment to hold it:
  from here, a breaking change requires a major version, and additions — the
  operations listed under *Not yet exposed* in the README — arrive as minors.
  Nothing in this release changes behaviour; `0.1.0` and `1.0.0` are the same
  code plus the documentation change below.

### Removed

- `BINDING.md`, the binding companion document. It recorded internal design
  rationale rather than anything a consumer needs, and was never part of the
  published package. The handful of sentences in `README.md` and `docs/` that
  existed only to point into it have been rewritten to stand alone.

## [0.1.0] - 2026-09-14

### Added

- `SuqoClient` — environment inferred from the API key prefix, with
  `SuqoConfigError` raised before any request on a malformed key or a
  conflicting `environment`.
- `products->list()` / `->autoPaging()` — the seller's catalogue, including each
  plan's billing periods. `BillingPeriod::$pbpId` is the input to
  `subscriptions->create()`.
- `subscriptions->list()` / `->create()` / `->cancel()` / `->updateBillingCycle()`
  / `->autoPaging()`.
- `customers->list()` / `->read()` / `->autoPaging()` — read-only.
- `Webhook::verify()` — HMAC-SHA256 signature verification with replay
  protection. No client, no API key, no network.
- Automatic retries for reads on a network failure, `429` or `5xx`, with
  full-jitter backoff and `Retry-After` support. Writes are never retried,
  pending idempotency keys.
- `Cancellation` — an explicit token honoured before an attempt, mid-flight,
  during backoff and between pages.
- Pluggable HTTP layer: `CurlHttpClient` by default, `Psr18HttpClient` for any
  PSR-18 client, or your own `HttpClientInterface`.
- A full `SuqoError` hierarchy, a request id on every attempt, and configurable
  logging via `$SUQO_LOG`.

### Security

- `Transport::getAbsolute()` now refuses an absolute URL whose origin does not
  match the configured base URL. Pagination follows server-supplied `next`
  links, and every request carries the API key, so an off-host link would have
  leaked it.
- A 3xx response is now raised as a `SuqoError` carrying the redirect status,
  rather than being decoded as if its body were the payload. The SDK never
  follows redirects — cURL does not strip a manually-set `Authorization` header
  across one — so a redirect reaching the transport is an error, and raising it
  also surfaces an injected PSR-18 client that is safely configured not to
  follow them.
- `autoPaging()` stops after `Pagination::MAX_PAGES` (10 000) rather than
  following a `next` chain forever. A link pointing back at its own page is
  same-origin, so the origin guard does not catch it.

### Fixed

Against the live API and the current Swagger document:

- `products->list()` no longer discards each plan's billing periods, so `pbpId`
  is reachable from the typed surface instead of only through `toArray()`. Adds
  `BillingPeriod`, `Offer`, `ProductVat` and `ProductImage`.
- `Product::$vat` is a `?ProductVat` object, not a decimal string, and
  `Product::$productImage` is a `list<ProductImage>`, not a string. Both were
  permanently `null` before.
- `CreateSubscriptionResponse` is the real 201 schema — `subscriptionId`,
  `pbpId`, `status`, `checkoutUrl`, `nextBillingCycle`, `createdAt` — rather than
  an echo of the request. `checkoutUrl` is now a typed field.
- `Customer::$id` is `?string` (a `cus_…` public id), not `?int`, and the missing
  `address` field is added.
- A `400` whose body is a bare list of strings, which is how `cancel` and
  `resume` report an illegal state transition, surfaces its message instead of
  dropping it.
- A `403` without a KYC-shaped body raises `PermissionDeniedError` carrying the
  server's `detail`, instead of a bare `SuqoError` with the message discarded.

### Changed

Error handling now follows the TypeScript SDK wherever that is also standard PHP
practice, so both bindings classify a given response the same way:

- **Breaking.** `SuqoConfigError` extends `SuqoError` rather than
  `\InvalidArgumentException`, so `catch (SuqoError)` is total. Callers catching
  `\InvalidArgumentException` around client construction must switch.
- **Breaking.** An unmapped status raises `ServerError` rather than a bare
  `SuqoError`.
- `fieldErrors` collects nested errors into dotted paths, and renames a
  top-level `client` key to `customer`. `rawBody` still keeps wire names.
- `customers->*` no longer raises `NotImplementedError`; the operations are
  implemented. The exception type is kept but is currently raised by nothing.

Releases run on a train; see
[VERSIONING.md](VERSIONING.md#cutting-a-release). Merging a PR into `main` opens
a Release PR, and merging that cuts the release. Entries above move under a
dated version heading automatically, so add new ones under `## [Unreleased]` and
leave the rest alone.

[Unreleased]: https://github.com/Code-Pros-AI/sdk-php/commits/main
[1.0.0]: https://github.com/Code-Pros-AI/sdk-php/releases/tag/v1.0.0
[0.1.0]: https://github.com/Code-Pros-AI/sdk-php/releases/tag/v0.1.0

