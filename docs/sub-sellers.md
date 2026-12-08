# Sub-sellers

_Runnable: [examples/manage_sub_sellers.php](../examples/manage_sub_sellers.php)._

`$suqo->subSellers` — `Suqo\Resource\SubSellers`. The businesses your account
acts for: ones you registered, and ones already on SUQO that gave you consent.
A business can have several parents. Each parent sees only the customers,
subscriptions and other records it created while acting for that business.

Six operations: [`list`](#list), [`autoPaging`](#autopaging),
[`register`](#register), [`requestConsent`](#requestconsent),
[`verifyConsent`](#verifyconsent) and [`resubmitKyc`](#resubmitkyc). To act as a
sub-seller once you have its `id`, see
[`SuqoClient::withAccount()`](client.md#withaccount).

Every call here needs your own KYC verified (`KycRequiredError` otherwise), and is
refused with 403 (`PermissionDeniedError`) on a client built with `withAccount()`:
only the key's own account manages sub-sellers.

Every operation has a subcommand in the example:

| Operation | Run it |
| --- | --- |
| [`list`](#list) / [`autoPaging`](#autopaging) | `php examples/manage_sub_sellers.php list` |
| [`register`](#register) | `php examples/manage_sub_sellers.php register <email> <pan\|vat> <number> <document> "<legal name>" "<contact>" "<address>"` |
| [`requestConsent`](#requestconsent) | `php examples/manage_sub_sellers.php consent <email>` |
| [`verifyConsent`](#verifyconsent) | `php examples/manage_sub_sellers.php verify <consent_id> <code>` |
| [`resubmitKyc`](#resubmitkyc) | `php examples/manage_sub_sellers.php resubmit-kyc <usr_id> <document>` |
| acting as one ([`withAccount`](client.md#withaccount)) | `php examples/manage_sub_sellers.php act <usr_id>` |

## The record

`Suqo\Model\SubSeller` — `id`, `email`, `legalBusinessName`, `createdAt`
(`?string`), `kyc` (`?SubSellerKyc`), plus `toArray()`.

`id` is a prefixed public id (`usr_…`). `Suqo\Model\SubSellerKyc` — `status`,
`rejectionReason`, `resubmittedAt`, `verifiedAt` (`?string`):

| `status` | Meaning |
| --- | --- |
| `KYC_INCOMPLETE` | Not fully submitted yet. |
| `KYC_VERIFICATION_PENDING` | Under review. Billing endpoints are blocked until it is approved. |
| `KYC_VERIFIED` | Approved. |
| `KYC_RE_VERIFICATION` | Rejected; `rejectionReason` (plain text) says why. |

`status` stays a string so a value added server-side needs no SDK release.
`rejectionReason` is `null` unless the status is `KYC_RE_VERIFICATION`.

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
    SubSellerRegistrationParams $params,
    ?Cancellation $cancellation = null,
): SubSeller|SubSellerConsent
```

`POST /api/v1/sub-sellers/registration/`, as `multipart/form-data`. Creates the
business under your account and submits its KYC in one call. It starts at
`KYC_VERIFICATION_PENDING`. The business is emailed an invitation to set a
password, so it can see its KYC and resubmit it itself.

If the email already holds a SUQO account, nothing is created and the API answers
202: it asks that business for consent instead. You then get a
`SubSellerConsent`, so check which one came back:

```php
use Suqo\Model\SubSellerConsent;
use Suqo\Params\SubSellerRegistrationParams;
use Suqo\Params\Upload;

$result = $suqo->subSellers->register(new SubSellerRegistrationParams(
    email: 'tea@example.com',
    legalBusinessName: 'Himalayan Tea Pvt. Ltd.',
    contactPersonName: 'Sita Sharma',
    businessAddress: 'Ilam, Koshi',
    taxDocumentType: 'pan',
    number: '123456789',
    registrationDocument: Upload::fromPath('/srv/kyc/pan.pdf'),
));

if ($result instanceof SubSellerConsent) {
    // Already on SUQO: ask the business for the code, then verifyConsent().
} else {
    $shop = $suqo->withAccount($result->id);
}
```

**Throws** `ValidationError` (400) on a rejected field, or when you already act
for the account that holds this email. Throws `RateLimitError` (429) past the
registration limit, which defaults to 10 an hour and is shared with
`resubmitKyc`.

## `requestConsent`

```php
public function requestConsent(string $email, ?Cancellation $cancellation = null): SubSellerConsent
```

The same route with only the email, for a business you know is already on SUQO.
If it is a business, a one-time code goes to its registered email. The answer is
the same whether or not a code went out, so it cannot be used to find accounts.

**Returns** `SubSellerConsent`: `consentId` and `detail`. An email with no account
behind it counts as a registration with its KYC fields missing, and is refused
with 400 (`ValidationError`).

## `verifyConsent`

```php
public function verifyConsent(
    string $consentId,
    string $code,
    ?Cancellation $cancellation = null,
): SubSeller
```

`POST /api/v1/sub-sellers/consent/{consent_id}/verify/`. Sends the code the
business gave you. On success you act for the business, the business is told you
were added, and it is returned.

A consent allows 5 wrong tries and lasts 10 minutes. Every failure (wrong,
expired or reused code, unknown `consentId`) is the same 400 (`ValidationError`).

```php
$consent = $suqo->subSellers->requestConsent('tea@example.com');
// …the business reads you the code…
$sub = $suqo->subSellers->verifyConsent($consent->consentId, '482913');
```

## `resubmitKyc`

```php
public function resubmitKyc(
    string $id,
    SubSellerKycParams $params,
    ?Cancellation $cancellation = null,
): SubSeller
```

`PATCH /api/v1/sub-sellers/{id}/kyc/`, as `multipart/form-data`. Sends the KYC
again for a sub-seller you act for. It only works while the KYC is
`KYC_RE_VERIFICATION` or `KYC_INCOMPLETE`, and then moves it to
`KYC_VERIFICATION_PENDING` for every parent. Any active parent of the business
can call it.

Only the fields you set are sent. Send at least one.

```php
use Suqo\Params\SubSellerKycParams;
use Suqo\Params\Upload;

$sub = $suqo->subSellers->resubmitKyc('usr_8c1d2e3f4', new SubSellerKycParams(
    registrationDocument: Upload::fromPath('/srv/kyc/pan-clear.pdf'),
));
```

**Throws** `ValidationError` (400) on an empty resubmission, a rejected field, or a
KYC that is under review or verified. Throws `NotFoundError` (404) when the id
isn't one of your active sub-sellers, and `RateLimitError` (429) past the shared
registration limit.
