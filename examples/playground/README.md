# SUQO PHP SDK playground

A small local web app that drives every operation the SDK exposes. The API key is typed into the
homepage — nothing in this project has to be edited to change keys, environments,
timeouts or retry counts.

## Run it

From the repository root:

```bash
composer install          # once
composer playground
```

Then open <http://127.0.0.1:8000>.

Without Composer scripts, the same thing:

```bash
php -S 127.0.0.1:8000 -t examples/playground examples/playground/index.php
```

Stop it with Ctrl-C. Pick a different port by editing the command, not the code.

## What's on each page

| Page | SDK surface exercised |
| --- | --- |
| **Connect** (`/`) | `Config::resolve()` — prefix check and environment inference, entirely offline |
| **Overview** (`/`) | resolved config; `products->list(pageSize: 1)` as a connectivity check |
| **Products** (`/products`) | `products->list()` page by page, and `products->autoPaging()` walking every page lazily |
| **Subscriptions** (`/subscriptions`) | `subscriptions->list()`, `cancel()`, `updateBillingCycle()`; status counts; the `client` → `customer` rename |
| **Subscription** (`/subscriptions/view?id=…`) | `subscriptions->read()` (with `creditBalance` and any `scheduledChange`), `cancel()` / `resume()` / `renew()` on that one record (a renewal covered by credit opens no session), `changePreview()` / `change()` to a `pbp_id` or an inline price with an optional `withProrationMode()`, and `cancelScheduledChange()` |
| **Create** (`/subscriptions/new`) | `subscriptions->create()`, showing the exact request body that went out |
| **Checkout** (`/checkout`) | `checkoutSessions->create()` with either item shape, then `read()` straight back. Rate limited: 20 a minute by default |
| **Customers** (`/customers`) | `customers->list()`, `create()` (an upsert) and `update()`, with `null` vs `""` as a checkbox |
| **Payouts** (`/payouts`) | `payouts->list()` page by page, `create()` (shows the refusal `code` on a 400), and `read()` by payout id |
| **Bank accounts** (`/bank-accounts`) | `bankAccounts->list()`, `create()`, `read()`, `sendOtp()`, `update()` (verify with the emailed code, optionally editing) and `delete()` |
| **BYOP** (`/byop`) | `byop->paymentMethods()`, `updatePaymentMethod()` (turn a method on or off), `updateCredentials()` (fields as a JSON object) and `updateFee()` (blank clears it) |
| **Sub-sellers** (`/sub-sellers`) | `subSellers->autoPaging()`, `register()` and `resubmitKyc()` with file uploads, `requestConsent()` then `verifyConsent()`, `retrieveMdr()` / `updateMdr()` (read, set or clear your MDR), and **Act as**, which is `withAccount()`. These calls always run as the key's own account (the SDK refuses them on a `withAccount()` client). |
| **Notifications** (`/notifications`) | `notificationSettings->retrieve()` / `update()` for the sub-seller you act as |
| **Account** (`/account`) | `accountDetails->retrieve()` — your own account, or the sub-seller you act as, with its registration details |
| **Fee invoices** (`/fee-invoices`) | `feeInvoices->list()` page by page. Always runs as the key's own account (the SDK refuses it on a `withAccount()` client) |
| **Webhooks** (`/webhooks`) | `webhooks->list()`, `create()`, `update()`, `delete()`, `secret()`, `testDelivery()` (shows its `deliveryId`). This is webhook *management*. The old `/endpoints` address redirects here. |
| **Verify** (`/webhook`) | `Webhook::verify()` — no client, no key, no network. "Sign it for me" produces a valid signature so the page is demonstrable without a real delivery |

Errors are rendered rather than thrown: type, HTTP status, request id, field errors,
`kycStatus` where applicable, `retryAfter` where the server sent one, and the raw
body with wire names intact.

## Acting as a sub-seller

Pick **Act as** on the Sub-sellers page, or type a `usr_…` id there. The header then
shows `acting as usr_…`, and every page sends the `Suqo-Account` header, so customers,
subscriptions, checkout sessions, webhooks, payouts and bank accounts are the ones
you keep for that business. Sub-seller management itself always runs without the
account, because the SDK refuses those calls on a `withAccount()` client. **Stop acting** goes back to your own
account. The choice is kept in the PHP session, like the key.

## About the key

The key is held in the PHP session for your browser and nowhere else. It is not
written into any file in this project, never appears in a URL, and is never
rendered back to the page — the header shows a masked form. **Disconnect** clears
it and rotates the session id.

Two things worth knowing before you point this at a live key:

- PHP writes session data to a file on disk (usually under the system temp
  directory), so the key does touch the filesystem for as long as the session
  lives.
- The server binds to `127.0.0.1`, so it is not reachable from your network. Keep
  it that way, and prefer a `su_test_key_` sandbox key.

This is a development tool. It has no place in a deployment.

## Notes

- Forms that change remote state carry a CSRF token and reject a mismatch.
- Every request goes through the SDK's transport, so retries, backoff, request ids
  and error mapping behave exactly as they do in your own code.
- No JavaScript, no build step, no assets — the CSS is inline in `views/layout.php`
  and adapts to your system light/dark setting.
