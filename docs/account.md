# Account

_Runnable: [examples/show_account.php](../examples/show_account.php)._

`$suqo->accountDetails` — `Suqo\Resource\AccountDetails`. The account a request
runs as, with the details it was registered with. With your key alone it is your
own account; on a client built with [`withAccount()`](client.md#withaccount) it
is that sub-seller's.

The property is `accountDetails`, not `account`: `$suqo->account` already reads
the `usr_…` id a `withAccount()` client is bound to.

| Operation | Run it |
| --- | --- |
| [`retrieve`](#retrieve), your own | `php examples/show_account.php` |
| [`retrieve`](#retrieve), a sub-seller's | `php examples/show_account.php <usr_id>` |

## The record

`Suqo\Model\AccountDetails` — the fields of a [`SubSeller`](sub-sellers.md#the-record)
(`id`, `email`, `legalBusinessName`, `kyc`, `createdAt`), plus what was sent at
registration: `phone`, `contactPersonName`, `businessAddress`,
`taxDocumentType`, `number`, `businessLogo` (a URL, or `null`) and
`registrationDocument` (`?KycDocumentLink`: `url`, `contentType`, `fileName`).
All `?string` unless noted, plus `toArray()`.

`registrationDocument->url` is a signed link that expires, so fetch the account
again rather than storing it. `kyc` reads as on `subSellers->list()`, including
`rejectionReason` while the KYC is rejected.

## `retrieve`

```php
public function retrieve(?Cancellation $cancellation = null): AccountDetails
```

`GET /api/v1/account/`.

| Parameter | Type | Default | Notes |
| --- | --- | --- | --- |
| `cancellation` | `?Cancellation` | `null` | See [http.md#cancellation](http.md#cancellation). |

**Returns** `Suqo\Model\AccountDetails`.

**Throws** `AuthenticationError` on 401. `PermissionDeniedError` on 403 when the
`Suqo-Account` id names an account you don't act for. The call works whatever
the KYC status, so it never throws `KycRequiredError`: a rejected sub-seller can
read why. A `GET`, so a network failure, a 429 or a 5xx is retried.

```php
$account = $suqo->withAccount('usr_8c1d2e3f4')->accountDetails->retrieve();

echo $account->legalBusinessName, ' — ', $account->kyc?->status, PHP_EOL;

if ($account->kyc?->rejectionReason !== null) {
    echo 'rejected: ', $account->kyc->rejectionReason, PHP_EOL;
}
```
