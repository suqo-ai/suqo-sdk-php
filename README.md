# SUQO PHP SDK

Official PHP SDK for the [SUQO](https://suqo.ai) API.

This page is the quick start. For a per-method reference — every parameter, return
type and thrown exception — see **[docs/](https://suqo.ai/docs/sdk/php)**. For
code you can run against your own sandbox, see **[examples/](examples/)**.

Requires PHP 8.1+ with `ext-curl`, `ext-json` and `ext-hash`.

```bash
composer require suqo/sdk-php
```

## Quick start

```php
use Suqo\SuqoClient;

$suqo = new SuqoClient();                 // api key from $SUQO_API_KEY
```

The environment is inferred from the key prefix — `su_test_key_` is sandbox,
`su_key_` is live. Passing `environment:` is a _check_, never an override: it can
only agree with the prefix or raise `SuqoConfigError`.

_Full reference: [docs/client.md](docs/client.md)._

```php
$suqo = new SuqoClient(
    apiKey: 'su_test_key_…',
    environment: 'sandbox',   // optional; must agree with the prefix
    timeout: 30.0,            // seconds
    maxRetries: 2,
    logLevel: 'warn',         // or $SUQO_LOG
);
```

## Products

_Full reference: [docs/products.md](docs/products.md). Runnable:
[examples/list_products.php](examples/list_products.php)._

```php
$page = $suqo->products->list(page: 1, pageSize: 50);

echo $page->count;                        // total across all pages

foreach ($page->results as $product) {
    echo $product->productId, ' ', $product->name, PHP_EOL;
    echo '  vat ', $product->vat?->vatPercentage ?? 'n/a',
         ' subscribers ', $product->totalSubscribers, PHP_EOL;

    foreach ($product->plan as $plan) {
        echo '  plan ', $plan->planId, ' ', $plan->planName, PHP_EOL;

        foreach ($plan->billingPeriods as $period) {
            // pbpId is what subscriptions->create() needs.
            echo '    ', $period->pbpId, ' ', $period->label,
                 ' ', $period->price, ' ', $period->currency, PHP_EOL;
        }
    }
}
```

Price is not on the product record — it lives on the plan billing point
(`$plan->billingPeriods[…]->price`), and surfaces again as
`$subscription->product->price` once a subscription exists. `vat` is an object
(`ProductVat`) whose members are null when VAT is switched off, and
`productImage` is a `list<ProductImage>`.

Auto-paging is lazy — a page is fetched only when you exhaust the previous one:

```php
foreach ($suqo->products->autoPaging() as $product) {
    echo $product->name, PHP_EOL;
}
```

## Subscriptions

_Full reference: [docs/subscriptions.md](docs/subscriptions.md). Runnable:
[examples/create_subscription.php](examples/create_subscription.php)._

```php
use Suqo\Params\CreateSubscriptionParams;
use Suqo\Params\CustomerBilling;
use Suqo\Params\CustomerInput;
use Suqo\Params\CustomerShipping;
use Suqo\Params\UpdateBillingCycleParams;

$created = $suqo->subscriptions->create(new CreateSubscriptionParams(
    pbpId: 'pbp_3n9k2x',
    customer: new CustomerInput(
        phone: '9841000100',
        fullName: 'Ram Shrestha',
        email: 'ram@client.com',
        address: 'Kathmandu, Nepal',
        billing: new CustomerBilling(
            billingBusinessName: 'ABC Pvt Ltd.',
            billingEmail: 'ram@client.com',
            billingAddress: 'Kathmandu, Nepal',
            billingPanVat: '9841000100',
        ),
        shipping: new CustomerShipping(
            phone: '9841000100',
            fullName: 'Ram Shrestha',
            email: 'ram@client.com',
        ),
    ),
    returnUrl: 'https://merchant.example.com/thanks',
));

// Send the buyer here to pay. The return is not proof of payment — the real
// outcome arrives on the checkout.succeeded / checkout.failed webhooks.
echo $created->checkoutUrl, PHP_EOL;
echo $created->subscriptionId, ' ', $created->status?->value, PHP_EOL;
```

The 201 body is its own schema, not an echo of the request: `subscriptionId`,
`pbpId`, `status`, `checkoutUrl`, `nextBillingCycle`, `createdAt`. Neither
`return_url` nor `client` comes back. Anything the server adds beyond that is
still reachable through `$created->toArray()` without an SDK upgrade.

The SDK says `customer`; the wire says `client`. The rename is applied in both
directions at the serialisation boundary, and raw error bodies always keep the wire
name.

```php
$page = $suqo->subscriptions->list();

echo $page->totalSubscriptions, ' / ', $page->activeSubscriptions, PHP_EOL;

foreach ($page->results as $subscription) {
    echo $subscription->subscriptionId, ' ', $subscription->customer?->email, PHP_EOL;
    echo '  ', $subscription->product?->pbpId, ' ', $subscription->product?->price,
         ' ', $subscription->product?->currency, PHP_EOL;
    echo '  next billing ', $subscription->nextBillingCycle, PHP_EOL;
    echo '  billed to ', $subscription->customer?->billing?->businessName, PHP_EOL;
}

$subscription = $suqo->subscriptions->read('3fa85f64-5717-4562-b3fc-2c963f66afa6');

// Cancellation is scheduled for the end of the current period, and resume
// undoes it until then. Both are safe to repeat.
$suqo->subscriptions->cancel('3fa85f64-5717-4562-b3fc-2c963f66afa6');
$suqo->subscriptions->resume('3fa85f64-5717-4562-b3fc-2c963f66afa6');

// Collect the next payment: a fresh checkout session on the same customer and
// billing period.
$session = $suqo->subscriptions->renew('3fa85f64-5717-4562-b3fc-2c963f66afa6');
echo $session->checkoutUrl, PHP_EOL;

$suqo->subscriptions->updateBillingCycle(new UpdateBillingCycleParams(
    subscriptionId: '3fa85f64-5717-4562-b3fc-2c963f66afa6',
    nextBillingCycle: '2026-09-03',        // a date, kept as a string
));
```

Nothing on a subscription says whether it is recurring. Match
`$subscription->product?->pbpId` against the catalogue and read that billing
period's `intervalType`: `one_time` cannot be cancelled, resumed or rescheduled,
and is left out of the list counters.

### Changing plan

Preview first — it changes nothing — then apply. A downgrade or a free switch
applies at once; an upgrade returns a `checkoutUrl` and switches once the buyer
pays (the link lasts 30 minutes).

```php
use Suqo\Params\PlanChangeParams;

$target = PlanChangeParams::billingPeriod('pbp_7h2m4q');   // or ::inline(name:, amount:, …)

$quote = $suqo->subscriptions->changePreview($subscriptionId, $target);
echo $quote->type, ': ', $quote->amountDue, ' NPR due, expires ', $quote->newExpiryDate, PHP_EOL;

$result = $suqo->subscriptions->change($subscriptionId, $target);
if ($result->checkoutUrl !== null) {
    echo 'collect payment at ', $result->checkoutUrl, PHP_EOL;
}
```

To charge nothing now and switch at the current expiry instead, book it with
`->withProrationMode(ProrationMode::NextBillingDate)`. It then shows on the
subscription as `scheduledChange`, and `cancelScheduledChange()` withdraws it:

```php
use Suqo\ProrationMode;

$suqo->subscriptions->change($subscriptionId, $target->withProrationMode(ProrationMode::NextBillingDate));

echo $suqo->subscriptions->read($subscriptionId)->scheduledChange?->effectiveDate, PHP_EOL;

$suqo->subscriptions->cancelScheduledChange($subscriptionId);
```

A downgrade can leave renewal credit (`creditBalance` on the subscription);
renewals spend it. When it pays a whole renewal, `renew()` opens no session and
returns a `RenewalCoveredByCredit` instead of a `CheckoutSession`; check with
`instanceof`.

A plan that cannot change — same price, expired, unpaid, cancelled, a change
payment already pending or one already scheduled — answers 422, and so does an
invalid field. Both surface as a `SuqoError` whose `status` is `422`.

### Subscription status

Known values arrive as a `SubscriptionStatus` case; a value the server adds later
arrives as the raw string rather than failing the read.

```php
use Suqo\Model\SubscriptionStatus;

$status = $subscription->status;

if ($status instanceof SubscriptionStatus) {
    match ($status) {
        SubscriptionStatus::Active => activate(),
        SubscriptionStatus::Due    => chase(),
        default                    => null,
    };
} else {
    log("unrecognised status: {$status}");
}
```

## Money is a string

Every monetary and decimal value — `price`, `vatPercentage`, `totalSubscribers`
— is a `string`, end to end, and is never parsed into a float inside the SDK.
`vat_percentage` arrives as a JSON _number_ and is still surfaced as a string,
without ever being cast through a float type. Dates are strings for the same
reason, and they carry microseconds and a `+05:45` offset rather than `Z`.

Parse at your own boundary if you need arithmetic:

```php
$total = bcmul($subscription->product->price, '2', 2);
```

## Errors

_Full reference: [docs/errors.md](docs/errors.md)._

Every SDK error derives from `Suqo\Exception\SuqoError` and carries `status`,
`requestId`, `rawBody`, `fieldErrors` and `retryAfter`.

```php
use Suqo\Exception\KycRequiredError;
use Suqo\Exception\RateLimitError;
use Suqo\Exception\SuqoError;
use Suqo\Exception\ValidationError;

try {
    $suqo->subscriptions->create($params);
} catch (ValidationError $e) {
    foreach ($e->fieldErrors as $field => $messages) {
        echo $field, ': ', implode(', ', $messages), PHP_EOL;
    }
} catch (KycRequiredError $e) {
    echo $e->kycStatus;                 // wire `status_code`
} catch (RateLimitError $e) {
    echo $e->retryAfter;                // seconds, from Retry-After
} catch (SuqoError $e) {
    error_log("suqo {$e->status} req={$e->requestId}: {$e->getMessage()}");
}
```

| Type                    | Raised on                                                                |
| ----------------------- | ------------------------------------------------------------------------ |
| `AuthenticationError`   | 401                                                                      |
| `KycRequiredError`      | 403 with a KYC-shaped body                                               |
| `PermissionDeniedError` | 403 without one — a plain authorization failure                          |
| `ValidationError`       | 400                                                                      |
| `NotFoundError`         | 404                                                                      |
| `RateLimitError`        | 429                                                                      |
| `ServerError`           | ≥ 500, and any status not mapped above                                   |
| `NetworkError`          | transport failure, timeout, or a refused URL (status 0)                  |
| `CancelledError`        | caller cancelled (status 0)                                              |
| `NotImplementedError`   | a resource exposed ahead of its operations (status 0) — currently unused |
| `SuqoError`             | the base type every one of the above derives from                        |

`SuqoConfigError extends SuqoError` and is raised during construction, before any
request exists, so it carries no status, request id or body. A single
`catch (SuqoError)` is therefore total across the SDK.

## Retries

_Full reference: [docs/http.md#retrypolicy](docs/http.md#retrypolicy)._

`GET` requests are retried up to twice — three attempts total — on a network
failure, a timeout, a 429 or a 5xx. Writes are not retried, pending idempotency
keys. Backoff is full jitter over 500 ms → 1 s → … capped at 8 s, and a
server-supplied `Retry-After` wins over the computed delay (capped at 60 s).
Absolute-URL page fetches take the same policy as page 1.

## Cancellation

_Full reference: [docs/http.md#cancellation](docs/http.md#cancellation)._

```php
use Suqo\Cancellation;

$token = new Cancellation();

pcntl_signal(SIGTERM, static fn () => $token->cancel());

foreach ($suqo->subscriptions->autoPaging(cancellation: $token) as $subscription) {
    handle($subscription);
}
```

A cancelled token raises `CancelledError`, which is never retried and stays
distinct from the `NetworkError` a timeout produces. It is honoured before an
attempt, mid-flight, during backoff, and between pages.

## Webhooks

_Full reference: [docs/webhooks.md](docs/webhooks.md). Runnable:
[examples/webhook_handler.php](examples/webhook_handler.php)._

Verification needs no client, no API key and no network — call it straight from a
serverless handler. It never throws; every failure path returns `false`.

```php
use Suqo\Webhook;

$verified = Webhook::verify(
    rawBody: file_get_contents('php://input'),   // the exact bytes received
    signature: $_SERVER['HTTP_X_SUQO_SIGNATURE'] ?? null,
    timestamp: $_SERVER['HTTP_X_SUQO_TIMESTAMP'] ?? null,
    secret: getenv('SUQO_WEBHOOK_SECRET'),
);

if (!$verified) {
    http_response_code(400);
    exit;
}
```

Pass the raw bytes. A body re-serialised from a parse will not verify — the
signature covers bytes, not structure. The comparison is constant-time; the
freshness window is 300 s back (configurable via `maxAge`) and a fixed 60 s
forward.

## Injecting an HTTP client

_Full reference: [docs/http.md#injecting-a-client](docs/http.md#injecting-a-client)._

```php
use Suqo\Http\CurlHttpClient;
use Suqo\Http\Psr18HttpClient;

$suqo = new SuqoClient(httpClient: new CurlHttpClient([CURLOPT_PROXY => '…']));

// Or bring your own PSR-18 client. Note that PSR-18 cannot express a per-request
// timeout or mid-flight cancellation; configure the timeout on your client.
$suqo = new SuqoClient(httpClient: new Psr18HttpClient($client, $requestFactory, $streamFactory));
```

Or implement `Suqo\Http\HttpClientInterface` yourself — one method, and the
transport handles everything else.

## Customers

_Full reference: [docs/customers.md](docs/customers.md). Runnable:
[examples/list_customers.php](examples/list_customers.php)._

A customer record is also created implicitly the first time someone subscribes,
through `subscriptions->create()`'s `customer` field; `create()` records one
without opening a subscription.

```php
use Suqo\Params\CustomerCreateParams;
use Suqo\Params\CustomerUpdateParams;

foreach ($suqo->customers->autoPaging() as $customer) {
    echo $customer->id, ' ', $customer->buyerPhone, ' ', $customer->fullName ?? '-', PHP_EOL;
}

$customer = $suqo->customers->read('cus_0390b1820');

// An upsert: an email or phone you already hold is corrected and answered 200
// rather than 201, which is what makes this safe to retry.
$customer = $suqo->customers->create(new CustomerCreateParams(
    email: 'ram@example.com',
    phone: '9810000001',          // Nepali mobile; +977 accepted and stripped
    fullName: 'Ram Bahadur',
));

// Only what you set is sent. null leaves a field alone; '' clears it.
$suqo->customers->update($customer->id, new CustomerUpdateParams(address: ''));
```

You write `phone` and `email`; you read back `buyerPhone` and `buyerEmail`. The
phone identifies the buyer and cannot be changed once set.

`id` is a prefixed public id (`cus_0390b1820`) — not an integer and not a UUID,
unlike the subscription ids elsewhere in the API. Every field except `id`,
`buyerPhone` and `createdAt` can be `null`.

## Checkout sessions

_Full reference: [docs/checkout-sessions.md](docs/checkout-sessions.md).
Runnable: [examples/checkout_session.php](examples/checkout_session.php)._

One payment for up to ten billing periods, or for lines you price yourself —
the route to a payment that is not a subscription.

```php
use Suqo\Params\CheckoutItem;
use Suqo\Params\CreateCheckoutSessionParams;

$session = $suqo->checkoutSessions->create(new CreateCheckoutSessionParams(
    items: [
        CheckoutItem::billingPeriod('pbp_3n9k2x'),
        CheckoutItem::inline(
            name: 'Setup fee',
            amount: '2500.00',                  // a decimal string, never a float
            intervalType: Suqo\IntervalType::OneTime,
            intervalCount: 0,                   // must be 0 for one_time
        ),
    ],
    returnUrl: 'https://merchant.example.com/orders/1234',
    customerId: null,        // omit to let the buyer identify by OTP at checkout
));

echo $session->checkoutUrl, PHP_EOL;            // send this to the buyer

$detail = $suqo->checkoutSessions->read($session->publicId);
```

An item is **either** a `pbp_id` **or** an inline line, never both — the two
named constructors make the mixture unrepresentable. Prices are snapshotted when
the session opens.

Reading a session back works only while it is open: once paid or expired it
answers 404, carrying its own `return_url` in the error body.

It is rate limited — 20 a minute per account by default — and, being a write, it
is not retried for you. See [every limit](docs/errors.md#ratelimiterror--429).

## Managing webhooks

_Full reference: [docs/webhooks.md#managing-webhooks](docs/webhooks.md#managing-webhooks).
Runnable: [examples/manage_webhooks.php](examples/manage_webhooks.php)._

`$suqo->webhooks` registers and edits the endpoints SUQO delivers to. It is a
different thing from `Webhook::verify()` above, which checks a delivery that has
already arrived.

```php
use Suqo\Model\WebhookEvent;
use Suqo\Params\WebhookParams;
use Suqo\Params\WebhookUpdateParams;

$webhook = $suqo->webhooks->create(new WebhookParams(
    event: WebhookEvent::CheckoutSucceeded,
    endpointUrl: 'https://merchant.example.com/hooks/suqo',
));

$suqo->webhooks->testDelivery($webhook->id);                       // 202, async
$suqo->webhooks->update($webhook->id, new WebhookUpdateParams(isActive: false));
$suqo->webhooks->delete($webhook->id);

// The secret every delivery is signed with — minted on first read.
$secret = $suqo->webhooks->secret()->signingSecret;
```

One webhook per event per account. The endpoint must use https and resolve only
to public addresses, checked both when you register it and again at delivery
time. `list()` is the API's one unpaginated collection: a bare array.

## Payouts

_Full reference: [docs/payouts.md](docs/payouts.md). Runnable:
[examples/request_payout.php](examples/request_payout.php)._

A payout moves everything currently due to your verified bank account, less
gateway fees, the platform fee and unbilled SMS usage.

```php
use Suqo\Exception\ValidationError;

try {
    $payout = $suqo->payouts->create();              // takes no body
} catch (ValidationError $e) {
    // pending_payout_request_exists, bank_account_not_verified, no_transactions_due, …
    echo $e->fieldErrors['code'][0] ?? $e->getMessage(), PHP_EOL;
}

foreach ($suqo->payouts->autoPaging() as $payout) {
    echo $payout->payoutId, ' ', $payout->status, ' ', $payout->netAmount, PHP_EOL;
}

$payout = $suqo->payouts->read('PYT-MF4G9W-CTEP55');  // PENDING → COMPLETED
```

Only one payout may be pending at a time, so a repeat after a success answers
400 instead of paying twice. Amounts are decimal strings at up to three places.

## Bank accounts

_Full reference: [docs/bank-accounts.md](docs/bank-accounts.md). Runnable:
[examples/manage_bank_account.php](examples/manage_bank_account.php)._

The account payouts are paid to — one per seller. It starts unverified; a
6-digit code emailed to the seller verifies it.

```php
use Suqo\Params\BankAccountParams;
use Suqo\Params\BankAccountUpdateParams;

$account = $suqo->bankAccounts->create(new BankAccountParams(
    bankName: 'Nabil Bank',
    accountName: 'Himalayan Tea Pvt. Ltd.',
    accountNumber: '0010012345214521',
    branch: 'Kathmandu',
));

$suqo->bankAccounts->sendOtp($account->id);           // emailed, valid 10 minutes

// Verify — optionally editing in the same call. Every edit needs a fresh code.
$account = $suqo->bankAccounts->update($account->id, new BankAccountUpdateParams(code: 123456));

echo $account->accountNumberMasked, ' verified ', $account->verifiedAt, PHP_EOL;
```

`id` is a `bnkac_…` string (an integer before 2.0.0). `list()` is unpaginated — a bare array. Editing or deleting
is refused while a payout to the account is pending.

## BYOP

_Full reference: [docs/byop.md](docs/byop.md). Runnable:
[examples/manage_byop.php](examples/manage_byop.php)._

Bring your own payment: collect into your own gateway account. SUQO switches an
account to BYOP; until then the writes answer 403.

```php
use Suqo\Params\ByopCredentialsParams;
use Suqo\Params\ByopFeeParams;
use Suqo\Params\UpdateByopPaymentMethodParams;

foreach ($suqo->byop->paymentMethods() as $method) {
    echo $method->paymentType, ' ', $method->paymentTypeId,
         ' configured=', var_export($method->isConfigured, true),
         ' verified=', var_export($method->isVerified, true), PHP_EOL;
}

// The full set of the gateway's fields, under wire names. Never returned.
$suqo->byop->updateCredentials($paymentTypeId, new ByopCredentialsParams([
    'product_code' => 'EPAYTEST',
    'merchant_secret' => getenv('ESEWA_SECRET'),
]));

$suqo->byop->updateFee($paymentTypeId, new ByopFeeParams('1.75'));   // null clears it

// On at checkout; false turns it off. Credentials have to be saved first.
$suqo->byop->updatePaymentMethod($paymentTypeId, new UpdateByopPaymentMethodParams(isActive: true));
```

Credentials are checked against the gateway in the background — read
`isVerified` on `paymentMethods()` afterwards.

## Sub-sellers

_Full reference: [docs/sub-sellers.md](docs/sub-sellers.md). Runnable:
[examples/manage_sub_sellers.php](examples/manage_sub_sellers.php)._

Businesses your account acts for. Register a new one with its KYC, or ask one
already on SUQO for consent. Then act as it with `withAccount()`. That returns a
new client whose every request carries the `Suqo-Account` header.

```php
use Suqo\Model\SubSellerRegistration;
use Suqo\Params\RegisterSubSellerParams;
use Suqo\Params\VerifySubSellerConsentParams;

$result = $suqo->subSellers->register(new RegisterSubSellerParams(
    email: 'tea@example.com',
    legalBusinessName: 'Himalayan Tea Pvt. Ltd.',
    contactPersonName: 'Sita Sharma',
    businessAddress: 'Ilam, Koshi',
    registrationDocument: new SplFileInfo('/srv/kyc/pan.pdf'),
    taxDocumentType: 'pan',                            // optional; or 'vat'
    number: '123456789',
));

$subSeller = $result->subSeller;

if ($result->result === SubSellerRegistration::CONSENT_REQUESTED) {
    // The email is already on SUQO: the business got a code by email.
    $subSeller = $suqo->subSellers->verifyConsent(
        $result->consentId,
        new VerifySubSellerConsentParams(code: '482913'),
    );
}

$shop = $suqo->withAccount($subSeller->id);           // usr_…
$shop->customers->list();                             // its customers, as seen by you

foreach ($suqo->subSellers->autoPaging() as $sub) {
    echo $sub->id, ' ', $sub->kyc?->status, PHP_EOL; // KYC_VERIFICATION_PENDING, …
}
```

A new business with a tax document starts at `KYC_VERIFICATION_PENDING`; without
one it stays `KYC_INCOMPLETE`. Either way its billing endpoints are blocked until
SUQO approves it. After a rejection, `resubmitKyc()` sends the
fields again. `subSellers` calls themselves throw `SuqoConfigError` on a
`withAccount()` client.

Your MDR (merchant discount rate) on a sub-seller's BYOP payments is read with
`retrieveMdr()` and set with `updateMdr()`, a partial update:

```php
use Suqo\Params\UpdateSubSellerMdrParams;

$suqo->subSellers->updateMdr('usr_8c1d2e3f4', new UpdateSubSellerMdrParams(mdrType: 'percent', mdrValue: '2.50'));
```

## Notification settings

_Full reference: [docs/notification-settings.md](docs/notification-settings.md).
Runnable:
[examples/manage_notification_settings.php](examples/manage_notification_settings.php)._

Whether buyers of a sub-seller you act for get email notices from your integration.
It is on until changed, and only exists on a `withAccount()` client.

```php
use Suqo\Params\UpdateNotificationSettingsParams;

$shop = $suqo->withAccount('usr_8c1d2e3f4');

$shop->notificationSettings->update(new UpdateNotificationSettingsParams(
    buyerEmailNotificationsEnabled: false,
));

echo $shop->notificationSettings->retrieve()->buyerEmailNotificationsEnabled ? 'email on' : 'email off';
```

## Account

_Full reference: [docs/account.md](docs/account.md). Runnable:
[examples/show_account.php](examples/show_account.php)._

The account a client runs as, with the details it was registered with: your own,
or the sub-seller a `withAccount()` client acts for. It is `accountDetails`
because `$suqo->account` already reads the bound id.

```php
$account = $suqo->withAccount('usr_8c1d2e3f4')->accountDetails->retrieve();

echo $account->legalBusinessName, ' ', $account->kyc?->status, PHP_EOL;
echo $account->kyc?->rejectionReason ?? '', PHP_EOL;   // readable whatever the KYC status
```

## Fee invoices

_Full reference: [docs/fee-invoices.md](docs/fee-invoices.md). Runnable:
[examples/list_fee_invoices.php](examples/list_fee_invoices.php)._

The fee invoices you issued to your sub-sellers, and SUQO's on your links. Your
own account only: `feeInvoices` throws `SuqoConfigError` on a `withAccount()`
client.

```php
foreach ($suqo->feeInvoices->autoPaging() as $invoice) {
    echo $invoice->number, ' ', $invoice->issuer, ' → ', $invoice->payer, ' ', $invoice->status, PHP_EOL;
}
```

## Examples

Fourteen runnable scripts in [examples/](examples/). Each takes the key from
`$SUQO_API_KEY`, so none of them needs editing:

| Script                                                      | What it shows                                                                                                    |
| ----------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------- |
| [list_products.php](examples/list_products.php)             | Walks the catalogue and prints each plan's billing periods. **Run this first** — it is where `pbpId` comes from. |
| [create_subscription.php](examples/create_subscription.php) | Creates a subscription from a `pbpId` and prints the `checkoutUrl` to send the buyer to.                         |
| [list_customers.php](examples/list_customers.php)           | Auto-pages the customer records, then reads one back by its public id.                                           |
| [webhook_handler.php](examples/webhook_handler.php) | A complete endpoint: verify the signature against the raw bytes, dispatch on `event` (plan changes, the `invoice.*` events, KYC), then acknowledge. |
| [checkout_session.php](examples/checkout_session.php)       | Opens a checkout session from a `pbpId` plus an inline line, prints the pay URL, reads it back.                   |
| [manage_subscription.php](examples/manage_subscription.php) | One subcommand per route on one subscription: `read` (recurring or one-time, credit, scheduled change), `cancel`, `resume`, `renew`, `preview`, `change` (optionally `next` billing date) and `cancel-scheduled-change`. |
| [manage_webhooks.php](examples/manage_webhooks.php)         | Reads the signing secret, registers an endpoint for any event (optional 2nd argument), sends a test delivery, pauses it, deletes it. |
| [manage_bank_account.php](examples/manage_bank_account.php) | One subcommand per bank-account route: `list`, `add`, `read`, `send-otp`, `verify` (with the emailed code) and `delete`, each taking the `bnkac_…` id. |
| [request_payout.php](examples/request_payout.php)           | Requests a payout, reports why when it is refused, and lists past payouts.                                       |
| [manage_byop.php](examples/manage_byop.php)                 | One subcommand per BYOP route: `list`, `turn-on` / `turn-off`, `set-credentials` (from a JSON file) and `set-fee` / `clear-fee`. |
| [manage_sub_sellers.php](examples/manage_sub_sellers.php)   | One subcommand per sub-seller route: `list`, `register` (with its KYC document), `consent`, `verify`, `resubmit-kyc`, `act` to act as one, and `mdr` / `set-mdr` / `clear-mdr` for your MDR on its payments. |
| [manage_notification_settings.php](examples/manage_notification_settings.php) | Reads, and turns on or off, a sub-seller's buyer email notices.                               |
| [show_account.php](examples/show_account.php)               | Shows your own account, or a sub-seller's, with its registration details and KYC state.                          |
| [list_fee_invoices.php](examples/list_fee_invoices.php)     | Lists your fee invoices, optionally only the open or paid ones.                                                  |

```bash
SUQO_API_KEY=su_test_key_… php examples/list_products.php
SUQO_API_KEY=su_test_key_… php examples/create_subscription.php pbp_3n9k2x
SUQO_API_KEY=su_test_key_… php examples/checkout_session.php pbp_3n9k2x
SUQO_API_KEY=su_test_key_… php examples/manage_webhooks.php https://example.com/hooks/suqo
SUQO_API_KEY=su_test_key_… php examples/manage_webhooks.php https://example.com/hooks/suqo kyc.status_changed
SUQO_API_KEY=su_test_key_… php examples/manage_sub_sellers.php register \
    tea@example.com ./pan.pdf "Himalayan Tea Pvt. Ltd." "Sita Sharma" "Ilam, Koshi" pan 123456789
SUQO_API_KEY=su_test_key_… php examples/manage_sub_sellers.php act usr_8c1d2e3f4
SUQO_API_KEY=su_test_key_… php examples/manage_notification_settings.php usr_8c1d2e3f4 email off
SUQO_API_KEY=su_test_key_… php examples/manage_subscription.php change 3fa85f64-5717-4562-b3fc-2c963f66afa6 pbp_7a2e4c91b next
SUQO_API_KEY=su_test_key_… php examples/manage_sub_sellers.php set-mdr usr_8c1d2e3f4 percent 2.50
SUQO_API_KEY=su_test_key_… php examples/show_account.php usr_8c1d2e3f4
SUQO_API_KEY=su_test_key_… php examples/list_fee_invoices.php open
SUQO_API_KEY=su_test_key_… php examples/manage_byop.php turn-on 0b7e4c2a-1f3d-4e5a-9b8c-7d6e5f4a3b2c
SUQO_API_KEY=su_test_key_… php examples/manage_bank_account.php verify bnkac_7Kq2mX9pL4 123456
SUQO_WEBHOOK_SECRET=whsec_… php -S 127.0.0.1:8000 examples/webhook_handler.php
```

## Playground

A local web app that drives every operation, with the API key typed into its
homepage — no file in this project needs editing to switch keys or environments.

```bash
composer playground        # http://127.0.0.1:8000
```

See [examples/playground/README.md](examples/playground/README.md).

## Development

```bash
composer install
composer test        # PHPUnit: the §13 conformance suite
composer stan        # PHPStan, level max
composer lint        # PHP-CS-Fixer, dry run
composer invariants  # the §5.1 I1/I4/I6 grep gate
composer ci          # all of the above
```

## Licence

MIT.
