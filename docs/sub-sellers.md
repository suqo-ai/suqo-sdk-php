# Sub-sellers

_Runnable: [examples/manage_sub_sellers.php](../examples/manage_sub_sellers.php)._

`$suqo->subSellers` — `Suqo\Resource\SubSellers`. The businesses your account
acts for: ones you registered, and ones already on SUQO that gave you consent.
A business can have several parents. Each parent sees only the customers,
subscriptions and other records it created while acting for that business.

Eight operations: [`list`](#list), [`autoPaging`](#autopaging),
[`register`](#register), [`requestConsent`](#requestconsent),
[`verifyConsent`](#verifyconsent), [`resubmitKyc`](#resubmitkyc),
[`retrieveMdr`](#retrievemdr) and [`updateMdr`](#updatemdr). To act as a
sub-seller once you have its `id`, see
[`SuqoClient::withAccount()`](client.md#withaccount).

Every call here needs your own KYC verified (`KycRequiredError` otherwise). On a
client built with `withAccount()`, every call throws `SuqoConfigError` before any
request: only the key's own account manages sub-sellers, and the API would refuse
the header with 403.

Every operation has a subcommand in the example:

| Operation | Run it |
| --- | --- |
| [`list`](#list) / [`autoPaging`](#autopaging) | `php examples/manage_sub_sellers.php list` |
| [`register`](#register) | `php examples/manage_sub_sellers.php register <email> <document> "<legal name>" "<contact>" "<address>" [<pan\|vat> <number>]` |
| [`requestConsent`](#requestconsent) | `php examples/manage_sub_sellers.php consent <email>` |
| [`verifyConsent`](#verifyconsent) | `php examples/manage_sub_sellers.php verify <consent_id> <code>` |
| [`resubmitKyc`](#resubmitkyc) | `php examples/manage_sub_sellers.php resubmit-kyc <usr_id> <document>` |
| [`retrieveMdr`](#retrievemdr) | `php examples/manage_sub_sellers.php mdr <usr_id>` |
| [`updateMdr`](#updatemdr) | `php examples/manage_sub_sellers.php set-mdr <usr_id> [<percent\|fixed>] <value>`, or `clear-mdr <usr_id>` |
| acting as one ([`withAccount`](client.md#withaccount)) | `php examples/manage_sub_sellers.php act <usr_id>` |

## The record

`Suqo\Model\SubSeller` — `id`, `email`, `legalBusinessName`, `createdAt`
(`?string`), `kyc` (`?SubSellerKyc`), plus `toArray()`.

`id` is a prefixed public id (`usr_…`). `Suqo\Model\SubSellerKyc` — `status`,
`rejectionReason`, `resubmittedAt`, `verifiedAt` (`?string`):

| `status` | Meaning |
| --- | --- |
| `KYC_INCOMPLETE` | Not fully submitted yet, for example registered without a tax document. |
| `KYC_VERIFICATION_PENDING` | Under review. Billing endpoints are blocked until it is approved. |
| `KYC_VERIFIED` | Approved. |
| `KYC_RE_VERIFICATION` | Rejected; `rejectionReason` (plain text) says why. |

`status` stays a string so a value added server-side needs no SDK release.
`rejectionReason` is `null` unless the status is `KYC_RE_VERIFICATION`.

On sandbox nobody reviews KYC, so a submitted one reads `KYC_VERIFIED` straight
away, with `verifiedAt` `null`.

## `list`

```php
public function list(
    ?int $page = null,
    ?int $pageSize = null,
    ?Cancellation $cancellation = null,
): Page
```

`GET /api/v1/sub-sellers/` — newest first, 20 per page by default and 100 at most.
Deactivated ones are left out.

**Returns** `Page<SubSeller>`.

## `autoPaging`

```php
public function autoPaging(
    ?int $page = null,
    ?int $pageSize = null,
    ?Cancellation $cancellation = null,
): Generator
```

**Returns** `Generator<int, SubSeller>`.

```php
foreach ($suqo->subSellers->autoPaging() as $sub) {
    echo $sub->id, ' ', $sub->email, ' ', $sub->kyc?->status ?? '-', PHP_EOL;

    if ($sub->kyc?->rejectionReason !== null) {
        echo '  rejected: ', $sub->kyc->rejectionReason, PHP_EOL;
    }
}
```

## `register`

```php
public function register(
    RegisterSubSellerParams $params,
    ?Cancellation $cancellation = null,
): SubSellerRegistration
```

`POST /api/v1/sub-sellers/registration/`, as `multipart/form-data`. Creates the
business under your account and submits its KYC in one call. The business is
emailed an invitation to set a password, so it can see its KYC and resubmit it
itself.

`taxDocumentType` (`pan` or `vat`) and `number` are optional. With them the KYC
starts at `KYC_VERIFICATION_PENDING`. Without them it stays `KYC_INCOMPLETE`
until [`resubmitKyc`](#resubmitkyc) sends them. Either way, billing endpoints are
blocked until SUQO approves it.

If the email already holds a SUQO account, nothing is created and the API answers
202: it asks that business for consent instead. `SubSellerRegistration` says
which happened:

| `result` | Set | Meaning |
| --- | --- | --- |
| `SubSellerRegistration::CREATED` (`'created'`) | `subSeller` | The new business. |
| `SubSellerRegistration::CONSENT_REQUESTED` (`'consent_requested'`) | `consentId`, `detail` | Already on SUQO. Get the code from the business, then call [`verifyConsent`](#verifyconsent). |

The two `result` strings are SDK values, not wire values (Naming Map §11).
`toArray()` returns the body exactly as the API sent it.

A file is an `UploadFile`: an `SplFileInfo`, or
`['filename' => 'pan.pdf', 'content' => $bytes]`. The extension must match the
content, because the API checks the file's leading bytes. PDF, PNG, JPEG or WebP,
at most 20 MB.

```php
use Suqo\Model\SubSellerRegistration;
use Suqo\Params\RegisterSubSellerParams;

$result = $suqo->subSellers->register(new RegisterSubSellerParams(
    email: 'tea@example.com',
    legalBusinessName: 'Himalayan Tea Pvt. Ltd.',
    contactPersonName: 'Sita Sharma',
    businessAddress: 'Ilam, Koshi',
    registrationDocument: new SplFileInfo('/srv/kyc/pan.pdf'),
    taxDocumentType: 'pan',
    number: '123456789',
));

if ($result->result === SubSellerRegistration::CONSENT_REQUESTED) {
    // Already on SUQO: ask the business for the code, then verifyConsent().
} else {
    $shop = $suqo->withAccount($result->subSeller->id);
}
```

**Throws**:
- `SuqoConfigError` before any request, when a file can't be read.
- `ValidationError` (400) on a rejected field, or when you already act for the
  account that holds this email.
- `RateLimitError` (429) past the registration limit. It defaults to 10 an hour
  (`THROTTLE_RATE_SUB_SELLER_REGISTRATION`) and is shared with `requestConsent`
  and `resubmitKyc`.

## `requestConsent`

```php
public function requestConsent(string $email, ?Cancellation $cancellation = null): SubSellerConsent
```

The same route with only the email, for a business you know is already on SUQO.
It isn't an API operation of its own, so Naming Map §11 registers the name. If the
email belongs to a business, a one-time code goes to its registered email. The
answer is the same whether or not a code went out, so it can't be used to find
accounts.

**Returns** `SubSellerConsent`: `consentId` (`con_…`) and `detail`. An email with no
account behind it counts as a registration with its KYC fields missing, and is
refused with 400 (`ValidationError`).

## `verifyConsent`

```php
public function verifyConsent(
    string $consentId,
    VerifySubSellerConsentParams $params,
    ?Cancellation $cancellation = null,
): SubSeller
```

`POST /api/v1/sub-sellers/consent/{consent_id}/verify/`. Sends the `code` the
business gave you. On success you act for the business, the business is told you
were added, and it is returned.

A consent allows 5 wrong tries and lasts 10 minutes. Every failure (wrong,
expired or reused code, unknown `consentId`) is the same 400 (`ValidationError`),
on `fieldErrors['code']`. Rate-limited per account, 20 an hour by default
(`THROTTLE_RATE_SUB_SELLER_CONSENT`).

```php
use Suqo\Params\VerifySubSellerConsentParams;

$consent = $suqo->subSellers->requestConsent('tea@example.com');
// …the business reads you the code…
$sub = $suqo->subSellers->verifyConsent($consent->consentId, new VerifySubSellerConsentParams(code: '482913'));
```

## `resubmitKyc`

```php
public function resubmitKyc(
    string $subSellerId,
    ResubmitSubSellerKycParams $params,
    ?Cancellation $cancellation = null,
): SubSeller
```

`PATCH /api/v1/sub-sellers/{id}/kyc/`, as `multipart/form-data`. Sends the KYC
again for a sub-seller you act for. It only works while the KYC is
`KYC_RE_VERIFICATION` or `KYC_INCOMPLETE`, and then moves it to
`KYC_VERIFICATION_PENDING`. Any active parent of the business can call it, and
from then on only that parent gets the KYC notices and `kyc.status_changed`
webhooks; the business's other parents get none.

Only the fields you set are sent. Set at least one: an empty
`ResubmitSubSellerKycParams` throws `SuqoConfigError` before any request.

```php
use Suqo\Params\ResubmitSubSellerKycParams;

$sub = $suqo->subSellers->resubmitKyc('usr_8c1d2e3f4', new ResubmitSubSellerKycParams(
    registrationDocument: new SplFileInfo('/srv/kyc/pan-clear.pdf'),
));
```

**Throws**:
- `ValidationError` (400) on a rejected field, or a KYC that is under review or
  verified.
- `NotFoundError` (404) when the id isn't one of your active sub-sellers.
- `RateLimitError` (429) past the shared registration limit.

## `retrieveMdr`

```php
public function retrieveMdr(string $subSellerId, ?Cancellation $cancellation = null): SubSellerMdr
```

`GET /api/v1/sub-sellers/{user_public_id}/mdr/` — your MDR (merchant discount
rate) on one sub-seller's BYOP payments: what you charge it on top of SUQO's
fee, invoiced to it monthly (see [fee invoices](fee-invoices.md)).

| Parameter | Type | Default | Notes |
| --- | --- | --- | --- |
| `subSellerId` | `string` | — | The sub-seller's `usr_…` id. Escaped into the path. |
| `cancellation` | `?Cancellation` | `null` | |

**Returns** `Suqo\Model\SubSellerMdr` — `mdrType` (`percent`, or `fixed` in
NPR per payment) and `mdrValue` (a decimal string). Both are `null` when no MDR
is set, and then you get nothing on that sub-seller's payments.

**Throws** `NotFoundError` on 404 — a business you don't act for, or one that
is deactivated. `KycRequiredError` on 403 while your own KYC isn't verified.
`SuqoConfigError` before any request on a `withAccount()` client.

```php
$mdr = $suqo->subSellers->retrieveMdr('usr_8c1d2e3f4');

echo $mdr->mdrType === null ? 'no MDR' : "{$mdr->mdrType} {$mdr->mdrValue}", PHP_EOL;
```

## `updateMdr`

```php
public function updateMdr(
    string $subSellerId,
    UpdateSubSellerMdrParams $params,
    ?Cancellation $cancellation = null,
): SubSellerMdr
```

`PATCH /api/v1/sub-sellers/{user_public_id}/mdr/` — set, change or clear your
MDR. A partial update: only the fields you set are sent.

| Parameter | Type | Default | Notes |
| --- | --- | --- | --- |
| `subSellerId` | `string` | — | The sub-seller's `usr_…` id. |
| `params` | `UpdateSubSellerMdrParams` | — | `new UpdateSubSellerMdrParams(mdrType: …, mdrValue: …)`, either or both, or `UpdateSubSellerMdrParams::clear()`. |
| `cancellation` | `?Cancellation` | `null` | |

The rules, all checked by the API on the MDR as it would be saved:

- `mdrType` is `percent` or `fixed`, whatever type the SUQO fee on that
  sub-seller is. Changing the type doesn't convert the value, so send both.
- Type and value are both set, with a value of 0 or more, or both `null`. So
  setting an MDR from nothing needs both fields; changing only the value of one
  already set needs just `mdrValue`.
- A `percent` value is at most 100.

A change applies to later payments; fees already recorded keep their MDR.

**Returns** the `SubSellerMdr` as saved.

**Throws** `SuqoConfigError` before any request when `params` sets nothing.
`ValidationError` on 400 — keyed on `mdr_value` for a negative value,
or under `non_field_errors` for the pair and 100% rules. Errors are otherwise as
on [`retrieveMdr`](#retrievemdr). A write, so it is not retried.

```php
use Suqo\Params\UpdateSubSellerMdrParams;

$suqo->subSellers->updateMdr('usr_8c1d2e3f4', new UpdateSubSellerMdrParams(mdrType: 'percent', mdrValue: '2.50'));
$suqo->subSellers->updateMdr('usr_8c1d2e3f4', new UpdateSubSellerMdrParams(mdrValue: '3.00')); // type unchanged
$suqo->subSellers->updateMdr('usr_8c1d2e3f4', UpdateSubSellerMdrParams::clear());
```
