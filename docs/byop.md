# BYOP

_Runnable: [examples/manage_byop.php](../examples/manage_byop.php)._

`$suqo->byop` — `Suqo\Resource\Byop`. **Bring your own payment**: on a BYOP
account a payment method collects into your own gateway account rather than
SUQO's.

Switching an account to BYOP is done by SUQO, not through this API; until it
is, the three writes answer 403 with `Your own payment account isn't enabled.`

Four operations: [`paymentMethods`](#paymentmethods),
[`updatePaymentMethod`](#updatepaymentmethod),
[`updateCredentials`](#updatecredentials) and [`updateFee`](#updatefee).

Every operation has a subcommand in the example. Ids are the `payment_type_id`
UUIDs `list` prints:

| Operation | Run it |
| --- | --- |
| [`paymentMethods`](#paymentmethods) | `php examples/manage_byop.php list` |
| [`updatePaymentMethod`](#updatepaymentmethod) | `php examples/manage_byop.php turn-on <payment_type_id>` (or `turn-off`) |
| [`updateCredentials`](#updatecredentials) | `php examples/manage_byop.php set-credentials <payment_type_id> <file>` |
| [`updateFee`](#updatefee) | `php examples/manage_byop.php set-fee <payment_type_id> <percent>` (or `clear-fee <payment_type_id>`) |

The three writes share one rate limit, 10 a minute per account by default
(`THROTTLE_RATE_BYOP` in be-suqo). Past it they throw `RateLimitError`; like
every write, they are not retried automatically.

## `paymentMethods`

```php
public function paymentMethods(?Cancellation $cancellation = null): array
```

`GET /api/v1/byop/payment-methods/` (openapi `byop_payment-methods_list`) —
every payment method on your account, hidden ones included. **Not paginated**: a
bare JSON array. Turn a method on or off with
[`updatePaymentMethod`](#updatepaymentmethod); reordering stays on the dashboard.

**Returns** `list<PaymentMethod>`. `Suqo\Model\PaymentMethod`:

| Property | Type | Notes |
| --- | --- | --- |
| `paymentTypeId` | `?string` | A UUID — the id the three writes take. |
| `paymentType` | `?string` | e.g. `esewa`. |
| `alias`, `logo` | `?string` | |
| `companyId` | `?string` | Arrives as a number; kept as its string spelling. |
| `order` | `?int` | Its place at checkout. Changed on the dashboard only. |
| `isActive` | `?bool` | `false` for a method that is turned off (hidden at checkout). |
| `fee` | `?string` | Percent, decimal string. Your own `processing_fee` on BYOP (`0.00` when unset); `null` for Khalti/NPS (they report a fee per payment) and for cash. |
| `isConfigured` | `?bool` | True once credentials have been saved. |
| `isVerified` | `?bool` | The background check on them: `true` accepted, `false` refused, `null` not run yet. |

## `updatePaymentMethod`

```php
public function updatePaymentMethod(
    string $paymentTypeId,
    UpdateByopPaymentMethodParams $params,
    ?Cancellation $cancellation = null,
): PaymentMethod
```

`PATCH /api/v1/byop/payment-methods/{payment_method_id}/` (openapi
`byop_payment-methods_partial_update`) — turn one payment method on or off at
checkout. It keeps its `order`.

`UpdateByopPaymentMethodParams(isActive: true)` — required, and always sent:
`true` turns the method on, `false` turns it off.

**Returns** the method's updated `PaymentMethod`, the same row
[`paymentMethods`](#paymentmethods) lists. Buyers see a method only once its
credentials are verified too, so check `isVerified` as well as `isActive`.

**Throws** `ValidationError` on 400, with the reason in
`fieldErrors['is_active']`: the method was turned on before its credentials were
saved (`Configure eSewa before turning it on.`), or turning it off would leave no
method on once you have a verified one (`At least one payment method must stay
active.`). `PermissionDeniedError` on 403 when the account is not on BYOP.
`NotFoundError` on an unknown id. `RateLimitError` on 429.

```php
use Suqo\Params\UpdateByopPaymentMethodParams;

$method = $suqo->byop->updatePaymentMethod(
    $method->paymentTypeId,
    new UpdateByopPaymentMethodParams(isActive: true),
);

echo $method->isActive ? 'on' : 'off';
```

## `updateCredentials`

```php
public function updateCredentials(
    string $paymentTypeId,
    ByopCredentialsParams $params,
    ?Cancellation $cancellation = null,
): DetailResponse
```

`PATCH /api/v1/byop/credentials/{payment_method_id}/` (openapi
`byop_credentials_partial_update`) — save your gateway credentials for one
payment method.

`ByopCredentialsParams` takes the gateway's fields as an array of wire names,
sent verbatim — they differ per gateway, and the list is in the API reference.
Send the **full set** every time: it replaces what is stored, and unknown keys
are refused. Text and secret values are capped at 500 characters; a `file`
field is a base64 string under 2.5 MB; a `checkbox` field must be `true`.

**Returns** `DetailResponse` — `Credentials saved successfully.` Credentials are
never returned. Each save is checked against the gateway in the background:
read `isVerified` on [`paymentMethods`](#paymentmethods). Replacing saved
credentials emails your company address.

**Throws** `ValidationError` on 400 — a field failed validation (keyed by its
dotted name, never echoing the value), `code: byop_payment_pending` while a
payment on this gateway is still processing, or `payment_method` when the method
cannot be BYOP. `PermissionDeniedError` on 403 when the account is not on BYOP.
`NotFoundError`, `RateLimitError`.

```php
use Suqo\Params\ByopCredentialsParams;

$suqo->byop->updateCredentials($method->paymentTypeId, new ByopCredentialsParams([
    'product_code' => 'EPAYTEST',
    'merchant_secret' => getenv('ESEWA_SECRET'),
    // Optional: your eSewa Intent access key. It turns on eSewa mobile
    // payments for this method; without it, mobile buyers get the web form.
    'intent_merchant_secret' => getenv('ESEWA_INTENT_SECRET'),
]));
```

eSewa mobile payments now run on the `esewa` method, through
`intent_merchant_secret`. The API retired the separate `esewa_intent` method
type: saving credentials for one is refused with a `ValidationError`. Older
payment-method rows can still report `paymentType` `esewa_intent`, which reads
back as that plain string.

## `updateFee`

```php
public function updateFee(
    string $paymentTypeId,
    ByopFeeParams $params,
    ?Cancellation $cancellation = null,
): ByopFee
```

`PATCH /api/v1/byop/fees/{payment_method_id}/` (openapi
`byop_fees_partial_update`) — the percent your own gateway takes from each
payment on this method. It is used as the gateway fee when a BYOP payment
settles, `0` when unset.

`ByopFeeParams(processingFee: '1.75')` — a decimal string, 0 to 100 with two
decimals. `null` **clears** the fee and is sent explicitly, so it is not the
same as leaving the field out.

**Returns** `Suqo\Model\ByopFee` — `processingFee` (`?string`).

**Throws** `ValidationError` on 400 — out of range, or refused for Khalti and
NPS, which report their own fee on each payment. `PermissionDeniedError` on 403
when the account is not on BYOP.

```php
use Suqo\Params\ByopFeeParams;

echo $suqo->byop->updateFee($method->paymentTypeId, new ByopFeeParams('1.75'))->processingFee;
```
