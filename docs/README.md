# SUQO PHP SDK — API reference

Per-method reference for `suqo/sdk-php`. The [README](../README.md) is the quick
start and explains the cross-cutting rules; this folder documents every public
method, one entry each.

Everything is namespaced under `Suqo\`, PSR-4 from `src/`.

## Pages

| Page | Covers |
| --- | --- |
| [client.md](client.md) | `SuqoClient`, `Config`, `Environment`, `LogLevel` |
| [products.md](products.md) | `Resource\Products` |
| [subscriptions.md](subscriptions.md) | `Resource\Subscriptions` |
| [customers.md](customers.md) | `Resource\Customers` — `list`, `autoPaging`, `read`, `create`, `update` |
| [checkout-sessions.md](checkout-sessions.md) | `Resource\CheckoutSessions` — `create`, `read` |
| [payouts.md](payouts.md) | `Resource\Payouts` — `list`, `autoPaging`, `create`, `read` |
| [bank-accounts.md](bank-accounts.md) | `Resource\BankAccounts` — `list`, `create`, `read`, `update`, `delete`, `sendOtp` |
| [byop.md](byop.md) | `Resource\Byop` — `paymentMethods`, `updatePaymentMethod`, `updateCredentials`, `updateFee` |
| [sub-sellers.md](sub-sellers.md) | `Resource\SubSellers` — `list`, `autoPaging`, `register`, `requestConsent`, `verifyConsent`, `resubmitKyc`, `retrieveMdr`, `updateMdr` |
| [notification-settings.md](notification-settings.md) | `Resource\NotificationSettings` — `retrieve`, `update` |
| [account.md](account.md) | `Resource\AccountDetails` — `retrieve` |
| [fee-invoices.md](fee-invoices.md) | `Resource\FeeInvoices` — `list`, `autoPaging` |
| [webhooks.md](webhooks.md) | `Webhook::verify`, `SuqoClient::verifyWebhook`, and `Resource\Webhooks` — the eight management operations |
| [errors.md](errors.md) | the exception hierarchy, error fields, `ErrorMapper` |
| [models.md](models.md) | response models, params objects, `SubscriptionStatus` |
| [http.md](http.md) | the HTTP layer, retries, pagination, cancellation, logging |

Every resource page opens with a link to its runnable script in
[examples/](../examples/), and every API route has a call in one of them. The
[README](../README.md#examples) lists the scripts.

## Method map

Everything callable, in one table.

| Call | Returns | Page |
| --- | --- | --- |
| `new SuqoClient(…)` | `SuqoClient` | [client](client.md#__construct) |
| `$suqo->withAccount(…)` / `$suqo->account` | `SuqoClient` / `?string` | [client](client.md#withaccount) |
| `SuqoClient::verifyWebhook(…)` | `bool` | [webhooks](webhooks.md#suqoclientverifywebhook) |
| `$suqo->products->list(…)` | `Page<Product>` | [products](products.md#list) |
| `$suqo->products->autoPaging(…)` | `Generator<int, Product>` | [products](products.md#autopaging) |
| `$suqo->subscriptions->list(…)` | `SubscriptionPage` | [subscriptions](subscriptions.md#list) |
| `$suqo->subscriptions->autoPaging(…)` | `Generator<int, Subscription>` | [subscriptions](subscriptions.md#autopaging) |
| `$suqo->subscriptions->read(…)` | `Subscription` | [subscriptions](subscriptions.md#read) |
| `$suqo->subscriptions->create(…)` | `CreateSubscriptionResponse` | [subscriptions](subscriptions.md#create) |
| `$suqo->subscriptions->cancel(…)` | `MessageResponse` | [subscriptions](subscriptions.md#cancel) |
| `$suqo->subscriptions->resume(…)` | `MessageResponse` | [subscriptions](subscriptions.md#resume) |
| `$suqo->subscriptions->renew(…)` | `CheckoutSession\|RenewalCoveredByCredit` | [subscriptions](subscriptions.md#renew) |
| `$suqo->subscriptions->updateBillingCycle(…)` | `MessageResponse` | [subscriptions](subscriptions.md#updatebillingcycle) |
| `$suqo->subscriptions->changePreview(…)` | `PlanChangeQuote` | [subscriptions](subscriptions.md#changepreview) |
| `$suqo->subscriptions->change(…)` | `PlanChangeQuote` | [subscriptions](subscriptions.md#change) |
| `$suqo->subscriptions->cancelScheduledChange(…)` | `void` | [subscriptions](subscriptions.md#cancelscheduledchange) |
| `$suqo->customers->list(…)` | `Page<Customer>` | [customers](customers.md#list) |
| `$suqo->customers->autoPaging(…)` | `Generator<int, Customer>` | [customers](customers.md#autopaging) |
| `$suqo->customers->read(…)` | `Customer` | [customers](customers.md#read) |
| `$suqo->customers->create(…)` | `Customer` | [customers](customers.md#create) |
| `$suqo->customers->update(…)` | `Customer` | [customers](customers.md#update) |
| `$suqo->checkoutSessions->create(…)` | `CheckoutSession` | [checkout-sessions](checkout-sessions.md#create) |
| `$suqo->checkoutSessions->read(…)` | `CheckoutSessionDetail` | [checkout-sessions](checkout-sessions.md#read) |
| `$suqo->payouts->list(…)` | `Page<Payout>` | [payouts](payouts.md#list) |
| `$suqo->payouts->autoPaging(…)` | `Generator<int, Payout>` | [payouts](payouts.md#autopaging) |
| `$suqo->payouts->create(…)` | `Payout` | [payouts](payouts.md#create) |
| `$suqo->payouts->read(…)` | `Payout` | [payouts](payouts.md#read) |
| `$suqo->bankAccounts->list(…)` | `list<BankAccount>` | [bank-accounts](bank-accounts.md#list) |
| `$suqo->bankAccounts->create(…)` | `BankAccount` | [bank-accounts](bank-accounts.md#create) |
| `$suqo->bankAccounts->read(…)` | `BankAccount` | [bank-accounts](bank-accounts.md#read) |
| `$suqo->bankAccounts->update(…)` | `BankAccount` | [bank-accounts](bank-accounts.md#update) |
| `$suqo->bankAccounts->delete(…)` | `void` | [bank-accounts](bank-accounts.md#delete) |
| `$suqo->bankAccounts->sendOtp(…)` | `DetailResponse` | [bank-accounts](bank-accounts.md#sendotp) |
| `$suqo->byop->paymentMethods(…)` | `list<PaymentMethod>` | [byop](byop.md#paymentmethods) |
| `$suqo->byop->updatePaymentMethod(…)` | `PaymentMethod` | [byop](byop.md#updatepaymentmethod) |
| `$suqo->byop->updateCredentials(…)` | `DetailResponse` | [byop](byop.md#updatecredentials) |
| `$suqo->byop->updateFee(…)` | `ByopFee` | [byop](byop.md#updatefee) |
| `$suqo->subSellers->list(…)` | `Page<SubSeller>` | [sub-sellers](sub-sellers.md#list) |
| `$suqo->subSellers->autoPaging(…)` | `Generator<int, SubSeller>` | [sub-sellers](sub-sellers.md#autopaging) |
| `$suqo->subSellers->register(…)` | `SubSellerRegistration` | [sub-sellers](sub-sellers.md#register) |
| `$suqo->subSellers->requestConsent(…)` | `SubSellerConsent` | [sub-sellers](sub-sellers.md#requestconsent) |
| `$suqo->subSellers->verifyConsent(…)` | `SubSeller` | [sub-sellers](sub-sellers.md#verifyconsent) |
| `$suqo->subSellers->resubmitKyc(…)` | `SubSeller` | [sub-sellers](sub-sellers.md#resubmitkyc) |
| `$suqo->subSellers->retrieveMdr(…)` | `SubSellerMdr` | [sub-sellers](sub-sellers.md#retrievemdr) |
| `$suqo->subSellers->updateMdr(…)` | `SubSellerMdr` | [sub-sellers](sub-sellers.md#updatemdr) |
| `$suqo->notificationSettings->retrieve(…)` | `NotificationSettings` | [notification-settings](notification-settings.md#retrieve) |
| `$suqo->notificationSettings->update(…)` | `NotificationSettings` | [notification-settings](notification-settings.md#update) |
| `$suqo->accountDetails->retrieve(…)` | `AccountDetails` | [account](account.md#retrieve) |
| `$suqo->feeInvoices->list(…)` | `Page<FeeInvoice>` | [fee-invoices](fee-invoices.md#list) |
| `$suqo->feeInvoices->autoPaging(…)` | `Generator<int, FeeInvoice>` | [fee-invoices](fee-invoices.md#autopaging) |
| `PlanChangeParams::…->withProrationMode(…)` | `PlanChangeParams` | [models](models.md#planchangeparams) |
| `$suqo->webhooks->list(…)` | `list<WebhookEndpoint>` | [webhooks](webhooks.md#list) |
| `$suqo->webhooks->create(…)` | `WebhookEndpoint` | [webhooks](webhooks.md#create) |
| `$suqo->webhooks->read(…)` | `WebhookEndpoint` | [webhooks](webhooks.md#read) |
| `$suqo->webhooks->replace(…)` | `WebhookEndpoint` | [webhooks](webhooks.md#replace) |
| `$suqo->webhooks->update(…)` | `WebhookEndpoint` | [webhooks](webhooks.md#update) |
| `$suqo->webhooks->delete(…)` | `void` | [webhooks](webhooks.md#delete) |
| `$suqo->webhooks->secret(…)` | `SigningSecret` | [webhooks](webhooks.md#secret) |
| `$suqo->webhooks->testDelivery(…)` | `DetailResponse` | [webhooks](webhooks.md#testdelivery) |
| `Webhook::verify(…)` | `bool` | [webhooks](webhooks.md#verify) |
| `Config::resolve(…)` / `->withAccount(…)` | `Config` | [client](client.md#configresolve) |
| `Environment::baseUrl()` | `string` | [client](client.md#environmentbaseurl) |
| `LogLevel::severity()` / `::emits()` | `int` / `bool` | [client](client.md#loglevelseverity) |
| `Model::toArray()` | `array` | [models](models.md#modeltoarray) |
| `Page::fromWire(…)` | `Page<T>` | [models](models.md#pagefromwire) |
| `SubscriptionPage::fromSubscriptionsWire(…)` | `SubscriptionPage` | [models](models.md#subscriptionpagefromsubscriptionswire) |
| `<Record>::fromWire(…)` | that record | [models](models.md#record-models) |
| `SubscriptionStatus::parse(…)` | `SubscriptionStatus\|string\|null` | [models](models.md#subscriptionstatusparse) |
| `WebhookEvent::parse(…)` | `WebhookEvent\|string\|null` | [models](models.md#webhookevent) |
| `IntervalType::parse(…)` | `IntervalType\|string\|null` | [models](models.md#intervaltype) |
| `CheckoutItem::billingPeriod(…)` / `::inline(…)` | `CheckoutItem` | [models](models.md#checkoutitem) |
| `PlanChangeParams::billingPeriod(…)` / `::inline(…)` | `PlanChangeParams` | [models](models.md#planchangeparams) |
| `<Params>::toWire()` / `::fromWire(…)` | `array` / that params object | [models](models.md#params-objects) |
| `Cancellation::none()` / `->cancel()` / `->isCancelled()` | `Cancellation` / `void` / `bool` | [http](http.md#cancellation) |
| `Pagination::autoPage(…)` | `Generator<int, T>` | [http](http.md#paginationautopage) |
| `Transport::request()` / `->requestMultipart()` / `->url()` / `->getAbsolute()` | `TransportResponse` / `TransportResponse` / `string` / `TransportResponse` | [http](http.md#transport) |
| `RetryPolicy::execute()` / `::isEligible()` / `::computeDelayMs()` | `mixed` / `bool` / `int` | [http](http.md#retrypolicy) |
| `UrlBuilder::build(…)` | `string` | [http](http.md#urlbuilderbuild) |
| `HttpClientInterface::send(…)` | `HttpResponse` | [http](http.md#httpclientinterfacesend) |
| `HttpResponse::header(…)` | `?string` | [http](http.md#httpresponse) |
| `TransportResponse::object()` | `array` | [http](http.md#transportresponse) |
| `Logger::debug/info/warn/error()` / `->level()` | `void` / `LogLevel` | [http](http.md#logger) |
| `Endpoints::subscriptionCancel(…)` and friends | `string` | [http](http.md#endpoints) |
| `Constants::writesRetryable()` / `::msgEnvConflict()` | `bool` / `string` | [http](http.md#constants) |
| `ErrorMapper::map(…)` | `SuqoError` | [errors](errors.md#errormappermap) |

## Conventions across the whole surface

- **Named arguments.** Every optional parameter is passed by name, so a future
  version can add one without breaking a call site.
- **Money and decimals are strings.** `price`, `vat`, `totalSubscribers` and every
  date stay `string` end to end and are never parsed into a float inside the SDK.
- **Wire names survive.** `toArray()` on any model returns the decoded payload with
  the server's own keys, so a field the SDK does not yet type is still reachable.
- **`cancellation` is always last and always optional.** See
  [http.md#cancellation](http.md#cancellation).
- **Errors are a hierarchy.** Every failure raised after construction derives from
  `Suqo\Exception\SuqoError`; construction itself raises `SuqoConfigError`.
