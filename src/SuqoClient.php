<?php

declare(strict_types=1);

namespace Suqo;

use Suqo\Http\HttpClientInterface;
use Suqo\Http\RetryPolicy;
use Suqo\Http\Transport;
use Suqo\Http\UrlBuilder;
use Suqo\Logging\Logger;
use Suqo\Resource\AccountDetails;
use Suqo\Resource\BankAccounts;
use Suqo\Resource\Byop;
use Suqo\Resource\CheckoutSessions;
use Suqo\Resource\Customers;
use Suqo\Resource\FeeInvoices;
use Suqo\Resource\NotificationSettings;
use Suqo\Resource\Payouts;
use Suqo\Resource\Products;
use Suqo\Resource\Subscriptions;
use Suqo\Resource\SubSellers;
use Suqo\Resource\Webhooks;

/**
 * N9 — the client type, named for the vendor.
 *
 * §5 — top-level wiring; exposes resources and nothing else.
 *
 * ```php
 * $suqo = new SuqoClient();                       // key from SUQO_API_KEY
 * $page = $suqo->products->list(pageSize: 50);
 *
 * foreach ($suqo->subscriptions->autoPaging() as $subscription) {
 *     echo $subscription->customer?->email, PHP_EOL;
 * }
 * ```
 */
final class SuqoClient
{
    public readonly Config $config;

    /**
     * The sub-seller this client acts as (sent as `Suqo-Account`), or null for
     * the key's own account.
     */
    public readonly ?string $account;

    public readonly Products $products;

    public readonly Subscriptions $subscriptions;

    public readonly Customers $customers;

    public readonly CheckoutSessions $checkoutSessions;

    /**
     * Webhook *management* — registering and editing the endpoints SUQO
     * delivers to. Verifying an inbound delivery is {@see Webhook::verify()},
     * which needs no client at all.
     */
    public readonly Webhooks $webhooks;

    public readonly Payouts $payouts;

    public readonly BankAccounts $bankAccounts;

    /** Bring-your-own-payment: payment methods, gateway credentials and fees. */
    public readonly Byop $byop;

    /**
     * The businesses this account acts for. Managed by the key's own account
     * only: its calls throw SuqoConfigError on a client built with
     * {@see self::withAccount()}.
     */
    public readonly SubSellers $subSellers;

    /**
     * Buyer-notification settings for the sub-seller this client acts as. Needs
     * a client built with {@see self::withAccount()}.
     */
    public readonly NotificationSettings $notificationSettings;

    /**
     * The account this client runs as, with its registration details: the
     * key's own, or the sub-seller bound by {@see self::withAccount()}. Named
     * `accountDetails` because {@see self::$account} reads the bound id.
     */
    public readonly AccountDetails $accountDetails;

    /**
     * Fee invoices you issued to your sub-sellers, and SUQO's on your links.
     * Read by the key's own account only: its calls throw SuqoConfigError on a
     * client built with {@see self::withAccount()}.
     */
    public readonly FeeInvoices $feeInvoices;

    private readonly Transport $transport;

    /**
     * §4.1 — options. B2: named arguments, so adding an option never breaks an
     * existing call site.
     *
     * @param string|null                  $apiKey      Defaults to $SUQO_API_KEY.
     * @param Environment|string|null      $environment A check against the key
     *        prefix, never an override (§4.2).
     * @param float|null                   $timeout     Seconds; defaults to 30.
     * @param int|null                     $maxRetries  Defaults to 2.
     * @param LogLevel|string|null         $logLevel    Defaults to $SUQO_LOG, else warn.
     * @param HttpClientInterface|null     $httpClient  Defaults to cURL.
     * @param string|null                  $account     A sub-seller's `usr_…`
     *        id to act as, sent as the `Suqo-Account` header on every request.
     *        Null acts as the key's own account.
     *
     * @throws Exception\SuqoConfigError
     */
    public function __construct(
        ?string $apiKey = null,
        Environment|string|null $environment = null,
        ?float $timeout = null,
        ?int $maxRetries = null,
        LogLevel|string|null $logLevel = null,
        ?HttpClientInterface $httpClient = null,
        ?string $account = null,
    ) {
        $this->config = Config::resolve(
            $apiKey,
            $environment,
            $timeout,
            $maxRetries,
            $logLevel,
            $httpClient,
            $account,
        );

        $this->account = $this->config->account;

        $logger = new Logger($this->config->logLevel);

        $this->transport = new Transport(
            $this->config,
            new UrlBuilder($this->config->baseUrl),
            new RetryPolicy($this->config->maxRetries, $logger),
            $logger,
        );

        $this->products = new Products($this->transport);
        $this->subscriptions = new Subscriptions($this->transport);
        $this->customers = new Customers($this->transport);
        $this->checkoutSessions = new CheckoutSessions($this->transport);
        $this->webhooks = new Webhooks($this->transport);
        $this->payouts = new Payouts($this->transport);
        $this->bankAccounts = new BankAccounts($this->transport);
        $this->byop = new Byop($this->transport);
        $this->subSellers = new SubSellers($this->transport);
        $this->notificationSettings = new NotificationSettings($this->transport);
        $this->accountDetails = new AccountDetails($this->transport);
        $this->feeInvoices = new FeeInvoices($this->transport);
    }

    /**
     * A new client with the same key and options that acts as one of your
     * sub-sellers: every request carries its `usr_…` id as the `Suqo-Account`
     * header. This client is left unchanged.
     *
     * ```php
     * $shop = $suqo->withAccount('usr_a1b2c3d4e');
     * $page = $shop->subscriptions->list();
     * ```
     *
     * @throws Exception\SuqoConfigError On a blank id, or one with control
     *         characters.
     */
    public function withAccount(string $subSellerId): self
    {
        return new self(
            apiKey: $this->config->apiKey,
            environment: $this->config->environment,
            timeout: $this->config->timeout,
            maxRetries: $this->config->maxRetries,
            logLevel: $this->config->logLevel,
            httpClient: $this->config->httpClient,
            account: $subSellerId,
        );
    }

    /**
     * §12 — webhook verification does not need a client, and is exposed here only
     * as a convenience alias for discoverability.
     *
     * @see Webhook::verify()
     */
    public static function verifyWebhook(
        string $rawBody,
        ?string $signature,
        ?string $timestamp,
        string $secret,
        int $maxAge = Constants::WEBHOOK_MAX_AGE,
    ): bool {
        return Webhook::verify($rawBody, $signature, $timestamp, $secret, $maxAge);
    }
}
