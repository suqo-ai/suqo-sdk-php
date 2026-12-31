# Fee invoices

_Runnable: [examples/list_fee_invoices.php](../examples/list_fee_invoices.php)._

`$suqo->feeInvoices` — `Suqo\Resource\FeeInvoices`. The fee invoices you issued
to your sub-sellers, plus SUQO's invoices on your links.

Only the key's own account reads them, and it needs a verified KYC
(`KycRequiredError` otherwise). On a client built with `withAccount()`, every
call throws `SuqoConfigError` before any request: the API would refuse the
`Suqo-Account` header with 403.

| Operation | Run it |
| --- | --- |
| [`list`](#list) / [`autoPaging`](#autopaging) | `php examples/list_fee_invoices.php [open\|paid]` |

The `invoice.issued`, `invoice.paid` and `invoice.reminder`
[webhook events](webhooks.md#managing-webhooks) tell you when these change.

## The record

`Suqo\Model\FeeInvoice`, every property `?string`, plus `toArray()`:

| Property | Notes |
| --- | --- |
| `number` | The invoice number. |
| `issuer` | The `usr_…` id of the account that issued it, or the literal `suqo`. |
| `payer` | The `usr_…` id of the account that pays it. |
| `period` | `Y-m-d`. |
| `mode` | `live` or `test`. |
| `amount` / `paidAmount` | Decimal strings, three places. An invoice from a parent to its sub-seller covers the platform fee plus the parent's MDR; SUQO then invoices the parent for the platform fee. |
| `paidAt` | Set once paid. |
| `status` | `open` or `paid`. |

The strings stay strings, so a value added server-side needs no SDK release.

## `list`

```php
public function list(
    ?int $page = null,
    ?int $pageSize = null,
    ?Cancellation $cancellation = null,
): Page
```

`GET /api/v1/fees/invoices/` — one page, newest period first. The API moved it
here from `/fee-invoices/` in December 2026, so on 2.0.0 this call and
`autoPaging` throw `NotFoundError`. Upgrade to 2.1.0; your code doesn't change.

| Parameter | Type | Default | Notes |
| --- | --- | --- | --- |
| `page` | `?int` | `null` | 1-based. Omitted from the query string when null. |
| `pageSize` | `?int` | `null` | Sent as `page_size`. |
| `cancellation` | `?Cancellation` | `null` | See [http.md#cancellation](http.md#cancellation). |

**Returns** `Suqo\Model\Page<FeeInvoice>` — `count`, `next`, `previous`,
`results`.

**Throws** `KycRequiredError` on 403 while your KYC isn't verified;
`SuqoConfigError` before any request on a `withAccount()` client. A `GET`, so a
network failure, a 429 or a 5xx is retried.

```php
$page = $suqo->feeInvoices->list(pageSize: 50);

foreach ($page->results as $invoice) {
    echo $invoice->number, ' ', $invoice->status, ' ', $invoice->amount, PHP_EOL;
}
```

## `autoPaging`

```php
public function autoPaging(
    ?int $page = null,
    ?int $pageSize = null,
    ?Cancellation $cancellation = null,
): Generator
```

A lazy `Generator<int, FeeInvoice>` across every page, following `next`. See
[http.md#paginationautopage](http.md#paginationautopage).

```php
foreach ($suqo->feeInvoices->autoPaging() as $invoice) {
    if ($invoice->status === 'open') {
        echo $invoice->number, ' owes ', $invoice->amount, PHP_EOL;
    }
}
```
