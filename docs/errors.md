# Errors

Every failure the SDK raises derives from `Suqo\Exception\SuqoError`, which
extends `\RuntimeException`. A single `catch (SuqoError)` is total — configuration
faults included.

```
\RuntimeException
└── SuqoError                 the base type
    ├── AuthenticationError   401
    ├── KycRequiredError      403 with a KYC-shaped body
    ├── PermissionDeniedError 403 without one
    ├── ValidationError       400
    ├── NotFoundError         404
    ├── RateLimitError        429
    ├── ServerError           >= 500, and any status not mapped above
    ├── NetworkError          transport failure, timeout, refused URL (status 0)
    ├── CancelledError        caller cancelled (status 0)
    ├── NotImplementedError   unimplemented resource (status 0)
    └── SuqoConfigError       bad configuration, before any request exists

A 3xx is raised as the base SuqoError carrying the redirect status -- see below.
```

The `Error` suffix is kept rather than PHP's `Exception` idiom so type names read
the same across SUQO's SDKs; every type is still a `\Throwable`.

## `SuqoError`

```php
public function __construct(
    string $message,
    int $status = 0,
    string $requestId = '',
    mixed $rawBody = null,
    array $fieldErrors = [],
    ?float $retryAfter = null,
)
```

You rarely construct one — the transport does. What matters is the five readonly
fields, present on every subclass:

| Property | Type | Notes |
| --- | --- | --- |
| `status` | `int` | HTTP status, or `0` for a non-HTTP failure. Also passed to `getCode()`. |
| `requestId` | `string` | The `X-Request-Id` actually sent on the failing attempt. Empty when the error predates a request. Quote it in a support ticket. |
| `rawBody` | `mixed` | The parsed response body, **wire names preserved**. `null` when there was no body or it was not valid JSON. |
| `fieldErrors` | `array<string, list<string>>` | Always present, empty when not applicable. Populated only for a 400 with a field-shaped body. |
| `retryAfter` | `?float` | Seconds, from the `Retry-After` response header. `null` unless the server sent a numeric value. |

`getMessage()` carries the server's message when the body supplied one, else a
per-status default (`'Authentication failed.'`, `'Not found.'`,
`'Validation failed.'`, `'Rate limited.'`, `'Server error (503).'`).

## Catching

Order matters: catch the specific types first, then `SuqoError` as the backstop.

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

## The types

### `AuthenticationError` — 401

A bad, revoked or wrong-environment key. Not retried: retrying a 401 will not fix
it. Check `$suqo->config->environment` against the key you meant to use.

### `ValidationError` — 400

The only type that populates `fieldErrors`, and only when the body is
field-shaped. `getMessage()` is the first message in the body's own key order.

Three endpoints report an illegal state transition as a **bare list** of
strings rather than a field-keyed object — `subscriptions->cancel()`,
`->resume()` and `->renew()`, none of which has a request body to key a message
on. The first message becomes `getMessage()` and `fieldErrors` stays empty.
`subscriptions->create()` has one case of the same shape:
`["You already have a subscription to this product."]`, raised when the client
already holds a live subscription on another billing period of that product.

```php
$emailProblems = $e->fieldErrors['email'] ?? [];   // inside the catch block
```

Keys are **wire** names (`pbp_id`, `billing_email`), not surface names — the body is
reported as it arrived.

### `KycRequiredError` — 403 with a KYC-shaped body

```php
public readonly ?string $kycStatus;
```

The wire field `status_code`, surfaced as `kycStatus` because it sits next to the
HTTP status and means something else entirely. The raw body still carries
`status_code`. Its constructor defaults `$status` to `403`.

A 403 whose body is *not* KYC-shaped yields `PermissionDeniedError` instead — see
below. Catch both if you want to handle every 403.

### `PermissionDeniedError` — 403 without a KYC-shaped body

openapi documents every 403 as a plain authorization failure
(`{"detail": "You are not authorized to access this resource."}`): the key is
valid, but this account may not use this endpoint. The body's `detail` becomes
the message, falling back to that sentence when there is no body.

KYC is the narrower case and is checked first, so a genuine KYC response still
raises `KycRequiredError`.

### `NotFoundError` — 404

An unknown id. Note that a `cancel()` on an id from another environment looks
exactly like this.

Two places where a 404 is routine rather than a mistake:

- `checkoutSessions->read()` serves a session only while it is **open**. Once it
  is paid, or once `expires_at` has passed, it answers 404. That body says which
  in `code` (`already_paid`, `expired` or `not_found`), beside `completed_at` and
  the session's own `return_url`, blank when no such session is yours:

  ```php
  $returnUrl = is_array($e->rawBody) ? ($e->rawBody['return_url'] ?? '') : '';
  ```

  `rawBody` keeps wire names, so it is `return_url` there. That body has two
  keys, so it does not take the single-key `detail` path below — `getMessage()`
  is still the `detail` sentence, and `fieldErrors` stays empty because it is
  attached only on a 400.

- `subscriptions->updateBillingCycle()` never 404s: it names the subscription in
  the body rather than the path, so an unknown or inactive id comes back as a
  400 keyed on `subscription_id`.

### `RateLimitError` — 429

Retried automatically on a `GET` (up to `maxRetries`), and `retryAfter` is honoured
by the retry policy, capped at 60 s. If it still surfaces, you have exhausted the
retries; back off using `$e->retryAfter` when it is non-null.

These calls have a default limit, per account:

| Call | Default limit |
| --- | --- |
| `checkoutSessions->create()` and `subscriptions->renew()` | 20 a minute, shared |
| `byop->updatePaymentMethod()`, `updateCredentials()` and `updateFee()` | 10 a minute, shared |
| `webhooks->testDelivery()` | 10 a minute |
| `subSellers->register()`, `requestConsent()` and `resubmitKyc()` | 10 an hour, shared |
| `subSellers->verifyConsent()` | 20 an hour |

`bankAccounts->sendOtp()` and `update()` are throttled too. The figures are
be-suqo's defaults (`root/settings.py`, `THROTTLE_RATE_…`) and can change
server-side.

They are all **writes**, so none is retried for you: a blind resend could act
twice. The message names the wait, and `retryAfter` carries it in seconds.

### `ServerError` — 5xx, and anything unmapped

Retried automatically on a `GET` when the status is 5xx. `getMessage()` prefers
the body's `detail` or `message`, falling back to `'Server error (%d).'` with the
actual status, so the status is in the log line even without reading `$e->status`.

A status the table above does not name — a `402`, say — also lands here, with the
message `'Request failed with status %d.'`. That mirrors the TypeScript SDK's
`default` arm, so the two bindings classify an unexpected status identically.
Such a status is **not** retried: only a network failure, a 429 or a 5xx is.

### A 3xx redirect — base `SuqoError`

The SDK never follows redirects, because `Authorization` would follow with them
(see [http.md](http.md#redirects-are-never-followed--do-not-re-enable-them)). A
3xx therefore reaches the transport intact and is raised rather than decoded as
if its body were the payload. `status` is the real redirect status.

It is **not** retried: a redirect is a configuration or contract change, not a
transient failure.

Seeing one means either the API started redirecting a route the SDK calls, or an
injected PSR-18 client is configured not to follow redirects — which is the safe
configuration. If your PSR-18 client *does* follow redirects you will never see
this, and the key will already have been sent to the target.

### `NetworkError` — status 0

A transport failure, a DNS failure, a TLS failure or a timeout. Retried on a `GET`.
On a write it means the request may or may not have landed — writes are not retried
pending idempotency keys, so reconcile rather than blindly resend.

### `CancelledError` — status 0

Your `Cancellation` token was tripped. **Never retried**, and deliberately distinct
from the `NetworkError` a timeout produces, so "I stopped it" and "the network
stopped it" stay separable. Honoured before an attempt, mid-flight, during backoff,
and between pages.

### `NotImplementedError` — status 0

**Nothing raises this today.** It was the error every `$suqo->customers` method
returned before those operations were implemented. The type is kept as the
declared error for a resource added to the client's shape ahead of its
operations, so a call site written against a future resource keeps compiling.

### Auto-paging gave up — base `SuqoError`

`autoPaging()` follows the server's `next` link until it is null. If the server
never stops advancing — a `next` that points back at its own page, whether from
a backend bug or a tampered response — the iteration would otherwise run
forever, issuing requests you never asked for.

It stops after `Suqo\Pagination::MAX_PAGES` (10 000) and raises a base
`SuqoError` naming the cause. Reaching it means the server is not advancing, not
that the collection ran out: no real catalogue is that large.

`status` is `0`, because this is the SDK refusing rather than an HTTP failure.
Note that the same-origin guard does **not** catch this case — a link repeating
its own page is on the right host.

### `SuqoConfigError`

```php
final class SuqoConfigError extends SuqoError
```

Raised from `new SuqoClient(...)` or `Config::resolve(...)` — a missing or malformed
key, an `environment` disagreeing with the key prefix, an unparseable `environment`
or `logLevel`, a non-positive `timeout`, a negative `maxRetries`.

It sits **inside** the `SuqoError` tree so that one `catch (SuqoError)` covers
everything the SDK can raise, matching the TypeScript binding. `status` is `0`,
`requestId` is `''` and `rawBody` is `null`, because no request exists — it is a
programming or deployment mistake rather than an API outcome.

An earlier revision extended `\InvalidArgumentException`, which is the more
literal PHP idiom for a construction-time argument fault but split the hierarchy
and surprised callers who had written the obvious catch-all. If you were catching
`\InvalidArgumentException` around client construction, catch `SuqoConfigError`
(or `SuqoError`) instead.

```php
use Suqo\Exception\SuqoConfigError;

try {
    $suqo = new SuqoClient(apiKey: $key);
} catch (SuqoConfigError $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
```

A `catch (SuqoError)` will **not** catch it. Catch both where a single handler must
cover startup and runtime.

## `ErrorMapper::map`

```php
Suqo\Exception\ErrorMapper::map(
    int $status,
    mixed $body,
    string $requestId,
    ?float $retryAfter = null,
): SuqoError
```

Turns a status and parsed body into the right exception instance. The transport is
the only caller; it is public so a custom transport can reuse the mapping rather
than reinvent it. Never throws — it *returns* the error for the caller to throw.

| Parameter | Type | Default | Notes |
| --- | --- | --- | --- |
| `status` | `int` | — | HTTP status. |
| `body` | `mixed` | — | Parsed JSON, or `null` when absent or unparseable. |
| `requestId` | `string` | — | Recorded on the error. |
| `retryAfter` | `?float` | `null` | Seconds. |

### Body classification, in order

The order is normative — the first match wins.

1. **KYC** — the body is an object with both `status_code` and `message`, both
   strings. Message is `message`; `kycStatus` is `status_code`.
2. **Detail** — the body has exactly one key, named `detail`, string-valued.
   Message is that string.
3. **Field errors** — every string or list-of-strings value is collected into
   `fieldErrors`. The message is the first value in the body's own JSON key order
   (`json_decode` preserves document order).
4. **None** — a non-object body (a scalar, a JSON array, an unparseable body) gives
   no message, so the per-status default text is used.

`fieldErrors` is attached only on a 400. A KYC body on a status other than 403
classifies as KYC but maps by status, so its message survives while the type does
not.

```php
use Suqo\Exception\ErrorMapper;

$error = ErrorMapper::map(400, ['email' => ['Enter a valid email.']], 'req_1');

$error instanceof \Suqo\Exception\ValidationError;   // true
$error->getMessage();                                // "Enter a valid email."
$error->fieldErrors['email'][0];                     // "Enter a valid email."
```
