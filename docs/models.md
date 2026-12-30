# Models and params

Two families. `Suqo\Params\*` are what you build and send; `Suqo\Model\*` are what
you read back. A few types appear in both directions, because openapi reuses the
schema.

## The shared shape

Every read model extends `Suqo\Model\Model`, has a **private** constructor, and is
built by a static `fromWire()`. You never construct one — the SDK does, from a
decoded response.

Every params object is `final`, has a public constructor taking named arguments, and
serialises through `toWire()`.

Reads are tolerant: a field of an unexpected type reads as absent rather than
failing the whole response, so a server-side addition or loosening cannot break an
existing client. That is why nearly every model property is nullable.

### `Model::toArray`

```php
public function toArray(): array
```

The complete decoded payload, **with wire names intact**. This is the
forward-compatibility escape hatch: a field the SDK does not yet type is still
reachable, and a record that arrived as `client` still says `client` here even
though the typed accessor is `customer`.

```php
$product->toArray()['some_new_field'] ?? null;
$subscription->toArray()['client']['email'] ?? null;   // same as ->customer?->email
```

Available on every model, page included.

## Pages

### `Page`

`Suqo\Model\Page<T>` — the page shape, and the only model with a **public**
constructor (so you can build one in a test).

```php
public function __construct(
    public readonly int $count,
    public readonly ?string $next,
    public readonly ?string $previous,
    public readonly array $results,
    array $wire = [],
)
```

| Property | Type | Notes |
| --- | --- | --- |
| `count` | `int` | Total across all pages, not the size of `results`. `0` when absent. |
| `next` | `?string` | Absolute URL, or `null` on the last page. |
| `previous` | `?string` | Absolute URL, or `null` on the first page. |
| `results` | `list<T>` | The records on this page. |

#### `Page::fromWire`

```php
public static function fromWire(array $wire, callable $factory): self
```

| Parameter | Type | Notes |
| --- | --- | --- |
| `wire` | `array<string, mixed>` | A decoded page object. |
| `factory` | `callable(array): R` | Builds one record; also where the read-direction rename happens. |

`count` accepts a JSON number or a numeric string. Non-object entries in `results`
are dropped rather than yielding a broken record.

```php
use Suqo\Model\Page;
use Suqo\Model\Product;

$page = Page::fromWire($decoded, static fn (array $r): Product => Product::fromWire($r));
```

### `SubscriptionPage`

`Suqo\Model\SubscriptionPage extends Page<Subscription>` — a page plus four
account-level counters, each `?int` and each `null` when the server omits it.

| Property | Wire key |
| --- | --- |
| `totalSubscriptions` | `total_subscriptions` |
| `activeSubscriptions` | `active_subscriptions` |
| `dueSubscriptions` | `due_subscriptions` |
| `inactiveSubscriptions` | `inactive_subscriptions` |

Its constructor is public, taking `count, next, previous, results` first, then the
four counters, then `$wire`.

#### `SubscriptionPage::fromSubscriptionsWire`

```php
public static function fromSubscriptionsWire(array $wire): self
```

Named apart from `Page::fromWire()` because it takes no factory — it always builds
`Subscription` records. Counters accept a JSON number or a numeric string.

## Record models

Each has one static factory, `fromWire(array $wire): self`, plus readonly
properties and `toArray()`.

| Model | Properties |
| --- | --- |
| `Product` | `productId`, `name`, `description`, `type`, `isActive` (`?bool`), `termsAndConditions`, `featuresAndBenefits`, `vat` (`?ProductVat`), `productImage` (`list<ProductImage>`), `plan` (`list<ProductPlan>`), `totalSubscribers`, `createdAt`, `updatedAt` |
| `ProductVat` | `isVatActive` (`?bool`), `vatType`, `vatPercentage` |
| `ProductImage` | `image`, `imageOrder` (`?int`) |
| `ProductPlan` | `planId`, `planName`, `description`, `billingPeriods` (`list<BillingPeriod>`) |
| `BillingPeriod` | `pbpId`, `intervalType`, `intervalCount` (`?int`), `label`, `price`, `currency`, `isCurrent` / `isLimited` / `isArchived` (`?bool`), `offers` (`list<Offer>`) |
| `Offer` | `id`, `discountAmount` (`?int`), `startsAt`, `validUntil`, `isActive` (`?bool`) |
| `Subscription` | `subscriptionId`, `status` (`SubscriptionStatus\|string\|null`), `isActive` (`?bool`), `customer` (`?SubscriptionCustomer`, wire `client`), `product` (`?SubscriptionProduct`), `currentPeriodStart`, `currentPeriodEnd`, `nextBillingCycle`, `createdAt`, `scheduledChange` (`?ScheduledPlanChange`), `creditBalance` |
| `ScheduledPlanChange` | `pbpId`, `custom` (`?ScheduledPlanChangeCustom`), `effectiveDate`, `locked` (`?bool`), `createdAt` |
| `ScheduledPlanChangeCustom` | `name`, `amount`, `intervalType`, `intervalCount` (`?int`) |
| `SubscriptionCustomer` | `phone`, `fullName`, `email`, `address`, `billing`, `shipping` |
| `SubscriptionCustomerBilling` | `businessName`, `email`, `address`, `panVat` |
| `SubscriptionCustomerShipping` | `phone`, `fullName`, `email`, `address` |
| `SubscriptionProduct` | `productId`, `name`, `planName`, `pbpId`, `label`, `price`, `currency` |
| `Customer` | `id` (a `cus_…` public id, not an integer), `buyerPhone`, `buyerEmail`, `fullName`, `address`, `createdAt` |
| `CreateSubscriptionResponse` | `subscriptionId`, `pbpId`, `status` (`SubscriptionStatus\|string\|null`), `checkoutUrl`, `nextBillingCycle`, `createdAt` |
| `MessageResponse` | `message` (`string`, non-null, `''` when absent) |
| `DetailResponse` | `detail` (`string`, non-null, `''` when absent), `deliveryId` (`?string`; set only by `webhooks->testDelivery()`) |
| `CheckoutSession` | `publicId`, `expiresAt`, `checkoutUrl`, `reason`, `proration` (`?CheckoutSessionProration`), `planSwitch` (`?PlanSwitch`) |
| `RenewalCoveredByCredit` | `code` (`covered_by_credit`, the `CODE` constant), `detail`, `coveredByCredit` (`?CoveredByCredit`). What `subscriptions->renew()` returns instead of a `CheckoutSession` when renewal credit pays it all |
| `CheckoutSessionProration` | `type`, `basis`, `currentDailyRate`, `newDailyRate`, `remainingDays` / `amountDue` / `daysAdded` (`?int`), `creditAdded`, `newExpiryDate` |
| `PlanSwitch` | `oldPlan`, `newPlan` (`?PlanSwitchPlan`) |
| `PlanSwitchPlan` | `pbpId`, `name` (the product's), `type` (`simple` or `tiered`), `planName` (`tiered` products only), `price` (`?int`, whole NPR), `intervalType`, `intervalCount` (`?int`) |
| `CoveredByCredit` | `today`, `autoRenewsOn`, `coveredUntil`, `planName`, `intervalLabel`, `currency`, `renewalPrice`, `youPay`, `creditLeft` |
| `CheckoutSessionDetail` | `publicId`, `lineItems` (`array`, as it arrived), `customerId`, `sellerDetails` (`?CheckoutSeller`), `returnUrl`, `expiresAt`, `completedAt`, `isExpired` (`?bool`), `reason`, `proration` (`?CheckoutSessionProration`), `planSwitch` (`?PlanSwitch`) |
| `CheckoutSeller` | `id`, `phone`, `businessLogo`, `businessName` |
| `WebhookEndpoint` | `id` (a `whk_…` public id), `event` (`WebhookEvent\|string\|null`), `endpointUrl`, `isActive` (`?bool`), `createdAt` |
| `SigningSecret` | `signingSecret` (`string`, non-null) |
| `PlanChangeQuote` | `type`, `basis`, `currentDailyRate`, `newDailyRate`, `remainingDays` / `amountDue` / `daysAdded` (`?int`), `newExpiryDate`, `checkoutSessionId`, `checkoutUrl`, `currentPlan` / `newPlan` (`?PlanSwitchPlan`), `creditAdded`, `effectiveDate`, `prorationMode`, `renewalAmount` (`?int`), `reason`, `proration` (`?CheckoutSessionProration`), `planSwitch` (`?PlanSwitch`) |
| `SubSeller` | `id` (a `usr_…` public id), `email`, `legalBusinessName`, `kyc` (`?SubSellerKyc`), `createdAt` |
| `SubSellerKyc` | `status`, `rejectionReason` (plain text, only while `KYC_RE_VERIFICATION`), `resubmittedAt`, `verifiedAt` |
| `SubSellerMdr` | `mdrType` (`percent` or `fixed`), `mdrValue` (decimal string); both `null` when no MDR is set |
| `AccountDetails` | `id` (a `usr_…` public id), `email`, `legalBusinessName`, `kyc` (`?SubSellerKyc`), `createdAt`, `phone`, `contactPersonName`, `businessAddress`, `taxDocumentType`, `number`, `businessLogo` (a URL), `registrationDocument` (`?KycDocumentLink`) |
| `KycDocumentLink` | `url` (signed, expires), `contentType`, `fileName` |
| `FeeInvoice` | `number`, `issuer` (a `usr_…` id, or `suqo`), `payer` (a `usr_…` id), `period` (`Y-m-d`), `mode` (`live` or `test`), `amount`, `paidAmount`, `paidAt`, `status` (`open` or `paid`) |
| `SubSellerConsent` | `consentId` (a `con_…` id), `detail` (`string`, non-null) |
| `SubSellerRegistration` | `result` (`SubSellerRegistration::CREATED` or `::CONSENT_REQUESTED`, SDK values), `subSeller` (`?SubSeller`), `consentId`, `detail` |
| `NotificationSettings` | `buyerEmailNotificationsEnabled` (`?bool`), `buyerSmsNotificationsEnabled` (deprecated, always `null`) |
| `Payout` | `payoutId` (a `PYT-…` public id), `status`, `amount`, `providerCharge`, `suqoPlatformFee`, `smsCharge`, `netAmount`, `requestedDate`, `paidDate`, `receiptUrl` |
| `BankAccount` | `id` (`?string`, a `bnkac_…` public id; an `?int` before 2.0.0), `bankName`, `accountName`, `branch`, `accountNumberMasked`, `verifiedAt`, `createdAt`, `updatedAt` |
| `PaymentMethod` | `companyId`, `paymentTypeId`, `paymentType`, `alias`, `logo`, `order` (`?int`), `isActive` / `isConfigured` / `isVerified` (`?bool`), `fee` |
| `ByopFee` | `processingFee` |

Unless noted, every property is `?string`, and every wire key is the snake_case form
of the property name. The renames worth memorising: `customer` ⇄ `client`, and
`kycStatus` ⇄ `status_code` on `KycRequiredError`.

`CreateSubscriptionResponse::$customer` is the *write* shape read back
(`Params\CustomerInput`), not `SubscriptionCustomer`, because openapi declares the
201 body as the same schema as the request.

`WebhookEndpoint` is the read shape of a *registered endpoint*. It is not
`Suqo\Webhook`, the static verifier for an inbound delivery — the bare name was
already taken, which is why the record carries the suffix.

`CheckoutSessionDetail::$isExpired` is the one boolean openapi types as a string.
It decodes from `true`/`"true"`/`1`/`"1"` and their falsy twins, and reads as
`null` for anything else.

### The two billing shapes

Billing has different keys in each direction, and the SDK reflects that rather than
papering over it:

| Direction | Type | Property | Wire key |
| --- | --- | --- | --- |
| write | `Params\CustomerBilling` | `billingBusinessName` | `billing_business_name` |
| read | `Model\SubscriptionCustomerBilling` | `businessName` | `business_name` |

So you send `billingEmail` and read back `email`. Same for address and PAN/VAT.

### Decimals and dates are strings

`price`, `vatPercentage`, `totalSubscribers` and every timestamp or date are `string`, end to
end, and are never parsed into a float inside the SDK. Parse at your own boundary:

```php
$total = bcmul($subscription->product->price, '2', 2);
```

A numeric wire value is stringified rather than rejected, but the API is specified
to send strings.

## `SubscriptionStatus`

```php
enum SubscriptionStatus: string
{
    case PendingCheckout     = 'pending_checkout';
    case Active              = 'active';
    case Due                 = 'due';
    case Cancelled           = 'cancelled';
    case PendingCancellation = 'pending_cancellation';
    case Inactive            = 'inactive';
}
```

### `SubscriptionStatus::parse`

```php
public static function parse(mixed $value): self|string|null
```

A recognised value as a case; an unrecognised one as the raw string; an absent or
non-string value as `null`. That union is why `Subscription::$status` is typed
`SubscriptionStatus|string|null`: a status the server adds later surfaces instead of
failing deserialisation.

```php
use Suqo\Model\SubscriptionStatus;

SubscriptionStatus::parse('active');      // SubscriptionStatus::Active
SubscriptionStatus::parse('paused');      // "paused"
SubscriptionStatus::parse(null);          // null
```

Always narrow with `instanceof` before matching — see
[subscriptions.md#subscription-status](subscriptions.md#subscription-status).

## `WebhookEvent`

```php
enum WebhookEvent: string
{
    case CheckoutSucceeded          = 'checkout.succeeded';
    case CheckoutFailed             = 'checkout.failed';
    case SubscriptionStatusChanged  = 'subscription.status_changed';
    case ApiKeyCreated              = 'api_key.created';
    case ApiKeyDeleted              = 'api_key.deleted';
    case ApiKeyExpiringSoon         = 'api_key.expiring_soon';
    case ApiKeyExpired              = 'api_key.expired';
    case SubscriptionRenewalReminder = 'subscription.renewal_reminder';
    case KycStatusChanged           = 'kyc.status_changed';
    case SubscriptionPlanChanged    = 'subscription.plan_changed';
    case SubscriptionScheduledChangeCancelled = 'subscription.scheduled_change_cancelled';
    case InvoiceIssued              = 'invoice.issued';
    case InvoicePaid                = 'invoice.paid';
    case InvoiceReminder            = 'invoice.reminder';
}
```

`WebhookEvent::parse()` behaves exactly like `SubscriptionStatus::parse()`: a
case, else the raw string, else `null`. `WebhookEndpoint::$event` is typed
`WebhookEvent|string|null` for that reason, and `WebhookParams` accepts either a
case or a raw string, so an event added server-side needs no SDK release.

## `IntervalType`

```php
enum IntervalType: string
{
    case Day     = 'day';
    case Week    = 'week';
    case Month   = 'month';
    case Year    = 'year';
    case OneTime = 'one_time';
}
```

Lives in `Suqo\`, beside `Environment`, not in `Suqo\Model\`.

`one_time` is a single purchase rather than a cadence: no next billing date,
excluded from the counters on `subscriptions->list()`, and its subscriptions can
be neither cancelled, resumed nor rescheduled.

`BillingPeriod::$intervalType` stays a plain `?string` — retyping a published
property would be a breaking change. Use `parse()` when you want a case to
compare:

```php
use Suqo\IntervalType;

if (IntervalType::parse($period->intervalType) === IntervalType::OneTime) {
    // no cancel, no resume, no reschedule
}
```

`CheckoutItem::inline()` accepts either a case or a raw string.

## Params objects

All of them take named arguments and end with `array $extra = []`, which is merged into
the serialised object **under wire names, verbatim**. Use it to send a field the SDK
does not yet type:

```php
new UpdateBillingCycleParams(
    subscriptionId: '3fa85f64-5717-4562-b3fc-2c963f66afa6',
    nextBillingCycle: '2026-09-03',
    extra: ['reason' => 'customer request'],
);
```

`extra` is merged with `+`, so a declared key always wins over an `extra` key of the
same name.

### `CreateSubscriptionParams`

```php
public function __construct(
    public readonly string $pbpId,
    public readonly CustomerInput $customer,
    public readonly ?string $returnUrl = null,
    public readonly array $extra = [],
)
```

| Parameter | Type | Required | Wire key |
| --- | --- | --- | --- |
| `pbpId` | `string` | yes | `pbp_id` |
| `customer` | `CustomerInput` | yes | **`client`** |
| `returnUrl` | `?string` | no | `return_url` — omitted when null |
| `extra` | `array` | no | merged verbatim |

`toWire(): array` performs the write-direction rename. There is no `fromWire()` —
the response side is `Model\CreateSubscriptionResponse`.

### `CustomerInput`

```php
public function __construct(
    public readonly string $phone,
    public readonly string $fullName,
    public readonly string $email,
    public readonly ?string $address = null,
    public readonly ?CustomerBilling $billing = null,
    public readonly ?CustomerShipping $shipping = null,
    public readonly array $extra = [],
)
```

Wire keys: `phone`, `full_name`, `email`, `address`, `billing`, `shipping`. The last
three are omitted from the body when null.

`toWire(): array` serialises nested objects too.

`fromWire(array): self` reads the shape back. It exists because openapi once
declared the 201 body as a reuse of this request schema; it no longer does — the
response is its own shape ({@see CreateSubscriptionResponse}) and carries no
customer at all. Nothing in the SDK calls `fromWire()` today, and it is kept only
so callers who stored a serialised payload can rebuild one. It is tolerant: a
missing or non-string required field becomes `''`, and a nested value that is not
an object becomes `null`.

### `CustomerBilling`

```php
public function __construct(
    public readonly string $billingBusinessName,
    public readonly string $billingEmail,
    public readonly string $billingAddress,
    public readonly ?string $billingPanVat = null,
    public readonly array $extra = [],
)
```

Wire keys keep the `billing_` prefix even though the object is already nested under
`billing`: `billing_business_name`, `billing_email`, `billing_address`,
`billing_pan_vat` (omitted when null). `toWire()` and `fromWire()` both present.

### `CustomerShipping`

```php
public function __construct(
    public readonly string $phone,
    public readonly string $fullName,
    public readonly string $email,
    public readonly ?string $address = null,
    public readonly array $extra = [],
)
```

Wire keys: `phone`, `full_name`, `email`, `address` (omitted when null). `toWire()`
and `fromWire()` both present.

### `UpdateBillingCycleParams`

```php
public function __construct(
    public readonly string $subscriptionId,
    public readonly string $nextBillingCycle,
    public readonly array $extra = [],
)
```

Both fields required. Wire keys `subscription_id` and `next_billing_cycle`.
`nextBillingCycle` is `YYYY-MM-DD` and stays a string. `toWire()` only.

### `CreateCheckoutSessionParams`

```php
public function __construct(
    public readonly array $items,            // list<CheckoutItem>, 1-10
    public readonly string $returnUrl,
    public readonly ?string $customerId = null,
    public readonly array $extra = [],
)
```

Wire keys `items`, `return_url`, `customer_id`. `customer_id` is sent only when
you set it; omitting it lets the buyer identify themselves by OTP.

### `CheckoutItem`

No public constructor — one named constructor per wire shape, because the two
are mutually exclusive and the API rejects a mixture:

```php
CheckoutItem::billingPeriod(string $pbpId, array $extra = []): self

CheckoutItem::inline(
    string $name,
    string $amount,
    IntervalType|string $intervalType,
    int $intervalCount,
    ?string $discountAmount = null,
    array $extra = [],
): self
```

`amount` and `discountAmount` are decimal **strings**, never floats.
`discount_amount` is omitted when null. `toWire()` only.

### `CustomerCreateParams`

```php
public function __construct(
    public readonly string $email,
    public readonly ?string $phone = null,
    public readonly ?string $fullName = null,
    public readonly ?string $address = null,
    public readonly array $extra = [],
)
```

Only `email` is required, and only what you set is sent. Wire keys `email`,
`phone`, `full_name`, `address` — which read back as `buyerEmail` and
`buyerPhone`.

### `CustomerUpdateParams`

```php
public function __construct(
    public readonly ?string $fullName = null,
    public readonly ?string $email = null,
    public readonly ?string $address = null,
    public readonly ?string $phone = null,
    public readonly array $extra = [],
)
```

Everything optional. **`null` omits a field; `''` sends it and clears it** — the
distinction is the whole point of the type. `phone` is accepted only at its
current value, because it identifies the buyer.

### `WebhookParams`

```php
public function __construct(
    public readonly WebhookEvent|string $event,
    public readonly string $endpointUrl,
    public readonly ?bool $isActive = null,
    public readonly array $extra = [],
)
```

For `create` and `replace`, where both `event` and `endpointUrl` are required.

### `WebhookUpdateParams`

```php
public function __construct(
    public readonly WebhookEvent|string|null $event = null,
    public readonly ?string $endpointUrl = null,
    public readonly ?bool $isActive = null,
    public readonly array $extra = [],
)
```

For `update`. Only what you set is sent, so pausing deliveries is
`new WebhookUpdateParams(isActive: false)` — a body of exactly
`{"is_active": false}`.

### `PlanChangeParams`

The target of `subscriptions->changePreview()` and `->change()`. Like
`CheckoutItem`, two named constructors, because the API takes two mutually
exclusive shapes:

```php
PlanChangeParams::billingPeriod(string $pbpId, array $extra = []);
PlanChangeParams::inline(
    string $name,
    string $amount,                     // decimal string, minimum 50
    IntervalType|string $intervalType,  // not one_time
    int $intervalCount,
    array $extra = [],
);

// Either shape, with a billing mode. Returns a copy; the original is unchanged.
$params->withProrationMode(ProrationMode|string $mode);
```

`ProrationMode` (`Suqo\ProrationMode`) is a backed enum: `ProrateImmediately`
(`prorate_immediately`, the API's default) and `NextBillingDate`
(`next_billing_date`). `ProrationMode::parse()` behaves like
`IntervalType::parse()`. Left unset, no `proration_mode` is sent.

### `UpdateSubSellerMdrParams`

The body of `subSellers->updateMdr()`. A `PATCH`, so only what you set is sent
(null leaves a field as it is); the saved MDR has both fields set or both null:

```php
new UpdateSubSellerMdrParams(
    ?string $mdrType = null,    // percent or fixed — must match the sub-seller's SUQO fee type
    ?string $mdrValue = null,   // decimal string, 0 or more; a percent is at most 100
    array $extra = [],
);
UpdateSubSellerMdrParams::clear();   // sends both as null: no MDR
```

### `BankAccountParams`

`bankName`, `accountName`, `accountNumber`, `branch` — all required `string`s,
sent as `bank_name`, `account_name`, `account_number`, `branch`.
`accountNumber` is 7–21 letters and digits (some banks issue numbers with
letters); keep it a string so leading zeros survive.

### `BankAccountUpdateParams`

`code` (`int`, required, sent on every call) plus optional `bankName`,
`accountName`, `accountNumber`, `branch` — only what you set is sent.

### `UpdateByopPaymentMethodParams`

`isActive` (`bool`, required, always sent) — `true` turns the method on at
checkout, `false` turns it off.

### `ByopCredentialsParams`

`fields` — an `array<string, mixed>` of the gateway's credential fields under
wire names, sent verbatim. There is no `extra`: the whole body already is one.

### `ByopFeeParams`

`processingFee` (`?string`) — always sent; `null` clears the fee.

### `RegisterSubSellerParams`

`email`, `legalBusinessName`, `contactPersonName`, `businessAddress` — required
`string`s — and `registrationDocument` (an `UploadFile`, required). Optional:
`taxDocumentType` (`pan` or `vat`), `number` (at least 9 characters, required with
`taxDocumentType`), `phone` and `businessLogo` (an `UploadFile`). Without a tax
document the KYC stays `KYC_INCOMPLETE`. Sent as `multipart/form-data`.

### `ResubmitSubSellerKycParams`

The same KYC fields as `RegisterSubSellerParams` without `email` or `phone`, all
optional. Only what you set is sent, and `resubmitKyc()` refuses an empty one
before any request.

### `VerifySubSellerConsentParams`

`code` (`string`, required): the one-time code the business gave you.

### `UploadFile`

Not a class: the Naming Map's name for a file input. Pass either an
`SplFileInfo` or `['filename' => …, 'content' => …]`. A filename is always
required, because the API checks the extension against the content. The
transport reads the file when it sends the request.

```php
$document = new SplFileInfo('/srv/kyc/pan.pdf');                     // application/pdf
$logo = ['filename' => 'logo.png', 'content' => $bytes];             // image/png
```

A file that can't be read throws `SuqoConfigError` before any request. The
content type comes from the extension (`pdf`, `png`, `jpg`/`jpeg`, `webp`), else
`application/octet-stream`. The API checks the bytes themselves.

### `UpdateNotificationSettingsParams`

`buyerEmailNotificationsEnabled` (`?bool`). Only what you set is sent.
`buyerSmsNotificationsEnabled` is deprecated: the API ignores it.

### Inspecting what will be sent

`toWire()` is public, so you can see the exact body without making a request —
handy when a `ValidationError` names a wire key you did not expect:

```php
$params = new CreateSubscriptionParams(pbpId: 'pbp_3n9k2x', customer: $customer);

echo json_encode($params->toWire(), JSON_PRETTY_PRINT);
// {"pbp_id":"pbp_3n9k2x","client":{"phone":"…","full_name":"…","email":"…"}}
```
