# The client

`Suqo\SuqoClient` is the whole entry point: construct it, then reach a resource
through one of its readonly properties. It is `final`, and it exposes resources
and nothing else — no request method, no header hook, no mutable state.

```php
use Suqo\SuqoClient;

$suqo = new SuqoClient();          // api key from $SUQO_API_KEY
```

## `__construct`

```php
public function __construct(
    ?string $apiKey = null,
    Environment|string|null $environment = null,
    ?float $timeout = null,
    ?int $maxRetries = null,
    LogLevel|string|null $logLevel = null,
    ?HttpClientInterface $httpClient = null,
    ?string $account = null,
)
```

Resolves and validates configuration, then wires the transport and the
resources. No network request is made.

| Parameter | Type | Default | Notes |
| --- | --- | --- | --- |
| `apiKey` | `?string` | `$SUQO_API_KEY` | Must start `su_test_key_` (sandbox) or `su_key_` (live). |
| `environment` | `Environment\|string\|null` | inferred | A **check** against the key prefix, never an override. `'live'`, `'sandbox'`, or an `Environment` case. |
| `timeout` | `?float` | `30.0` | Seconds. Must be greater than zero. Applies per attempt, connect and total. |
| `maxRetries` | `?int` | `2` | Retries *after* the first attempt, so `2` means three attempts. Must be zero or greater. |
| `logLevel` | `LogLevel\|string\|null` | `$SUQO_LOG`, else `warn` | `debug`, `info`, `warn`, `error`, `off`. |
| `httpClient` | `?HttpClientInterface` | `new CurlHttpClient()` | See [http.md](http.md#injecting-a-client). |
| `account` | `?string` | `null` | A sub-seller's `usr_…` id. Every request carries it as the `Suqo-Account` header, so the client acts as that sub-seller. See [`withAccount`](#withaccount). Read it back as `$suqo->account`. |

**Throws** `Suqo\Exception\SuqoConfigError` — a missing or malformed key, an
`environment` that disagrees with the key prefix, an unparseable `environment` or
`logLevel` string, `timeout <= 0`, `maxRetries < 0`, or an `account` that is
blank or holds a control character. It extends `SuqoError`,
so a `catch (SuqoError)` does catch it.

```php
$suqo = new SuqoClient(
    apiKey: 'su_test_key_…',
    environment: 'sandbox',   // optional; must agree with the prefix
    timeout: 30.0,
    maxRetries: 2,
    logLevel: 'warn',
);
```

An unrecognised `$SUQO_LOG` value falls back to the default rather than failing
construction — the environment is not the caller's call site. An unrecognised
`logLevel` *argument* does throw.

### Properties

| Property | Type | Notes |
| --- | --- | --- |
| `$suqo->config` | `Config` | The resolved, validated configuration. |
| `$suqo->account` | `?string` | The sub-seller this client acts as, or `null`. |
| `$suqo->products` | `Resource\Products` | See [products.md](products.md). |
| `$suqo->subscriptions` | `Resource\Subscriptions` | See [subscriptions.md](subscriptions.md). |
| `$suqo->customers` | `Resource\Customers` | See [customers.md](customers.md). |
| `$suqo->checkoutSessions` | `Resource\CheckoutSessions` | See [checkout-sessions.md](checkout-sessions.md). |
| `$suqo->webhooks` | `Resource\Webhooks` | See [webhooks.md](webhooks.md#managing-webhooks). |
| `$suqo->payouts` | `Resource\Payouts` | See [payouts.md](payouts.md). |
| `$suqo->bankAccounts` | `Resource\BankAccounts` | See [bank-accounts.md](bank-accounts.md). |
| `$suqo->byop` | `Resource\Byop` | See [byop.md](byop.md). |
| `$suqo->subSellers` | `Resource\SubSellers` | See [sub-sellers.md](sub-sellers.md). |
| `$suqo->notificationSettings` | `Resource\NotificationSettings` | See [notification-settings.md](notification-settings.md). |
| `$suqo->accountDetails` | `Resource\AccountDetails` | The account this client runs as, with its registration details. Not named `account`, which already reads the bound id. See [account.md](account.md). |
| `$suqo->feeInvoices` | `Resource\FeeInvoices` | Your own account's fee invoices; refused on a `withAccount()` client. See [fee-invoices.md](fee-invoices.md). |

All are `readonly`. The `Transport` behind them is private by design.

## `withAccount`

```php
public function withAccount(string $subSellerId): SuqoClient
```

A new client with the same key and options that acts as one of your sub-sellers.
Every request it sends, next-page links included, carries `$subSellerId` as the
`Suqo-Account` header. The client you call it on is not changed; keep it to act
as the key's own account. `$shop->account` reads the bound id, or `null` on a
client without one.

```php
$shop = $suqo->withAccount('usr_8c1d2e3f4');

$shop->subscriptions->list();                 // the sub-seller's subscriptions
$suqo->subscriptions->list();                 // still your own
```

The API decides what acting as a sub-seller means. Its customers, subscriptions,
checkout sessions, webhooks, payouts and bank accounts are kept separately for
each parent that acts for it, so you see only your own rows. `subSellers` calls
throw `SuqoConfigError` on such a client, before any request: only the key's own
account manages sub-sellers. An id that isn't one of your active sub-sellers is also a 403.

**Throws** `SuqoConfigError` on a blank id, or one that holds a control
character such as a line break.

Runnable: `php examples/manage_sub_sellers.php act <usr_id>` in
[examples/manage_sub_sellers.php](../examples/manage_sub_sellers.php).

## `SuqoClient::verifyWebhook`

```php
public static function verifyWebhook(
    string $rawBody,
    ?string $signature,
    ?string $timestamp,
    string $secret,
    int $maxAge = Constants::WEBHOOK_MAX_AGE,   // 300
): bool
```

A pure alias for `Webhook::verify()`, exposed on the client only for
discoverability. It needs no instance, no API key and no network. Documented in
full in [webhooks.md](webhooks.md).

## `Config`

`Suqo\Config` is the resolved configuration — immutable, with a **private**
constructor. The only way to build one is `Config::resolve()`, which
`SuqoClient::__construct()` calls for you.

| Property | Type | Notes |
| --- | --- | --- |
| `apiKey` | `string` | As supplied or read from the environment. |
| `environment` | `Environment` | Inferred from the key prefix. |
| `baseUrl` | `string` | `$environment->baseUrl()`. |
| `timeout` | `float` | Seconds. |
| `maxRetries` | `int` | |
| `logLevel` | `LogLevel` | |
| `httpClient` | `HttpClientInterface` | |
| `account` | `?string` | The sub-seller acted as, or `null`. |

```php
echo $suqo->config->environment->value;   // "sandbox"
echo $suqo->config->baseUrl;              // "https://test-be.suqo.ai"
```

### `Config::resolve`

```php
public static function resolve(
    ?string $apiKey = null,
    Environment|string|null $environment = null,
    ?float $timeout = null,
    ?int $maxRetries = null,
    LogLevel|string|null $logLevel = null,
    ?HttpClientInterface $httpClient = null,
    ?string $account = null,
): self
```

Same parameters as the client constructor, and the same `SuqoConfigError`. Useful on
its own only when you want to validate credentials without building a client.

Resolution order:

1. `apiKey` argument, else `$SUQO_API_KEY` (read via `getenv()`, then `$_ENV`, then
   `$_SERVER`). Empty or absent → `SuqoConfigError`.
2. Environment inferred from the prefix. The sandbox prefix is tested first, because
   both prefixes begin `su_`.
3. An explicit `environment` is compared with the inferred one and must agree.
4. `timeout` defaults to `30.0` and must be `> 0`; `maxRetries` defaults to `2` and
   must be `>= 0`.
5. `logLevel` argument, else `$SUQO_LOG` (case-insensitive, trimmed, unrecognised
   ignored), else `LogLevel::Warn`.
6. `httpClient` argument, else a fresh `CurlHttpClient`.
7. `account` is trimmed; blank, or holding a control character →
   `SuqoConfigError`.

`$config->withAccount(?string $account)` returns the same configuration acting as
another account, with the same check.

```php
use Suqo\Config;
use Suqo\Exception\SuqoConfigError;

try {
    $config = Config::resolve(apiKey: $candidate);
} catch (SuqoConfigError $e) {
    echo 'bad key: ', $e->getMessage();
}
```

## `Environment`

```php
enum Environment: string
{
    case Live = 'live';
    case Sandbox = 'sandbox';
}
```

### `Environment::baseUrl`

```php
public function baseUrl(): string
```

`Live` → `https://be.suqo.ai`, `Sandbox` → `https://test-be.suqo.ai`. (The sandbox
host uses a hyphen, not a dot — this is deliberate and matches the live API.)

```php
use Suqo\Environment;

echo Environment::Sandbox->baseUrl();     // https://test-be.suqo.ai
```

## `LogLevel`

```php
enum LogLevel: string
{
    case Debug = 'debug';
    case Info  = 'info';
    case Warn  = 'warn';
    case Error = 'error';
    case Off   = 'off';
}
```

### `LogLevel::severity`

```php
public function severity(): int
```

`10` debug, `20` info, `30` warn, `40` error, `100` off.

### `LogLevel::emits`

```php
public function emits(self $level): bool
```

Whether a logger configured at `$this` should emit a record of severity `$level` —
that is, `$level->severity() >= $this->severity()`. `Off` emits nothing.

```php
use Suqo\LogLevel;

LogLevel::Warn->emits(LogLevel::Error);   // true
LogLevel::Warn->emits(LogLevel::Debug);   // false
```

Diagnostics go to `STDERR`, so they never contaminate `STDOUT` in a CLI program.
There is no logger injection point — see [http.md#logger](http.md#logger).
