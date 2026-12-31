<?php

declare(strict_types=1);

namespace Suqo;

/**
 * §6.1 / I4 — the single endpoint table. No URL path literal may appear
 * anywhere else in the SDK. Trailing slashes are appended by the URL builder
 * (§6.2), never stored here.
 */
final class Endpoints
{
    public const PRODUCTS = '/api/v1/products';

    public const CUSTOMERS = '/api/v1/customers';

    public const SUBSCRIPTIONS = '/api/v1/subscriptions';

    public const SUBSCRIPTION_BILLING_CYCLE = '/api/v1/subscriptions/update-billing-cycle';

    /**
     * Renew is the one route under the singular noun. That is the API's
     * spelling, not a typo here.
     */
    public const SUBSCRIPTION_RENEW = '/api/v1/subscription/renew';

    public const CHECKOUT_SESSIONS = '/api/v1/checkout-sessions';

    public const WEBHOOKS = '/api/v1/webhooks';

    public const WEBHOOK_SECRET = '/api/v1/webhooks/secret';

    public const PAYOUTS = '/api/v1/payouts';

    public const BANK_ACCOUNTS = '/api/v1/bank-accounts';

    public const BYOP_PAYMENT_METHODS = '/api/v1/byop/payment-methods';

    public const SUB_SELLERS = '/api/v1/sub-sellers';

    /**
     * Registers a new business, or asks an existing one for consent: the API
     * picks by whether the email already holds a SUQO account.
     */
    public const SUB_SELLER_REGISTRATION = '/api/v1/sub-sellers/registration';

    public const NOTIFICATION_SETTINGS = '/api/v1/configurations/notifications';

    /** The account the request runs as: the key's own, or the acting sub-seller's. */
    public const ACCOUNT = '/api/v1/account';

    public const FEE_INVOICES = '/api/v1/fees/invoices';

    /** @var string Template; interpolate via {@see self::customerRead()}. */
    private const CUSTOMER_READ = '/api/v1/customers/{id}';

    /** @var string Template; interpolate via {@see self::subscriptionRead()}. */
    private const SUBSCRIPTION_READ = '/api/v1/subscriptions/{id}';

    /** @var string Template; interpolate via {@see self::subscriptionCancel()}. */
    private const SUBSCRIPTION_CANCEL = '/api/v1/subscriptions/{id}/cancel';

    /** @var string Template; interpolate via {@see self::subscriptionResume()}. */
    private const SUBSCRIPTION_RESUME = '/api/v1/subscriptions/{id}/resume';

    /** @var string Template; interpolate via {@see self::subscriptionChangePreview()}. */
    private const SUBSCRIPTION_CHANGE_PREVIEW = '/api/v1/subscriptions/{id}/change-preview';

    /** @var string Template; interpolate via {@see self::subscriptionChange()}. */
    private const SUBSCRIPTION_CHANGE = '/api/v1/subscriptions/{id}/change';

    /** @var string Template; interpolate via {@see self::subscriptionScheduledChange()}. */
    private const SUBSCRIPTION_SCHEDULED_CHANGE = '/api/v1/subscriptions/{id}/scheduled-change';

    /** @var string Template; interpolate via {@see self::checkoutSessionRead()}. */
    private const CHECKOUT_SESSION_READ = '/api/v1/checkout-sessions/{id}';

    /** @var string Template; interpolate via {@see self::webhookRead()}. */
    private const WEBHOOK_READ = '/api/v1/webhooks/{id}';

    /** @var string Template; interpolate via {@see self::webhookTestDelivery()}. */
    private const WEBHOOK_TEST_DELIVERY = '/api/v1/webhooks/{id}/test-delivery';

    /** @var string Template; interpolate via {@see self::payoutRead()}. */
    private const PAYOUT_READ = '/api/v1/payouts/{id}';

    /** @var string Template; interpolate via {@see self::bankAccountRead()}. */
    private const BANK_ACCOUNT_READ = '/api/v1/bank-accounts/{id}';

    /** @var string Template; interpolate via {@see self::bankAccountSendOtp()}. */
    private const BANK_ACCOUNT_SEND_OTP = '/api/v1/bank-accounts/{id}/send-otp';

    /** @var string Template; interpolate via {@see self::byopPaymentMethod()}. */
    private const BYOP_PAYMENT_METHOD = '/api/v1/byop/payment-methods/{id}';

    /** @var string Template; interpolate via {@see self::byopCredentials()}. */
    private const BYOP_CREDENTIALS = '/api/v1/byop/credentials/{id}';

    /** @var string Template; interpolate via {@see self::byopFees()}. */
    private const BYOP_FEES = '/api/v1/byop/fees/{id}';

    /** @var string Template; interpolate via {@see self::subSellerKyc()}. */
    private const SUB_SELLER_KYC = '/api/v1/sub-sellers/{id}/kyc';

    /** @var string Template; interpolate via {@see self::subSellerMdr()}. */
    private const SUB_SELLER_MDR = '/api/v1/sub-sellers/{id}/mdr';

    /** @var string Template; interpolate via {@see self::subSellerConsentVerify()}. */
    private const SUB_SELLER_CONSENT_VERIFY = '/api/v1/sub-sellers/consent/{id}/verify';

    public static function customerRead(string $id): string
    {
        return self::interpolate(self::CUSTOMER_READ, $id);
    }

    public static function subscriptionRead(string $id): string
    {
        return self::interpolate(self::SUBSCRIPTION_READ, $id);
    }

    public static function subscriptionCancel(string $id): string
    {
        return self::interpolate(self::SUBSCRIPTION_CANCEL, $id);
    }

    public static function subscriptionResume(string $id): string
    {
        return self::interpolate(self::SUBSCRIPTION_RESUME, $id);
    }

    public static function subscriptionChangePreview(string $id): string
    {
        return self::interpolate(self::SUBSCRIPTION_CHANGE_PREVIEW, $id);
    }

    public static function subscriptionChange(string $id): string
    {
        return self::interpolate(self::SUBSCRIPTION_CHANGE, $id);
    }

    public static function subscriptionScheduledChange(string $id): string
    {
        return self::interpolate(self::SUBSCRIPTION_SCHEDULED_CHANGE, $id);
    }

    public static function checkoutSessionRead(string $id): string
    {
        return self::interpolate(self::CHECKOUT_SESSION_READ, $id);
    }

    public static function webhookRead(string $id): string
    {
        return self::interpolate(self::WEBHOOK_READ, $id);
    }

    public static function webhookTestDelivery(string $id): string
    {
        return self::interpolate(self::WEBHOOK_TEST_DELIVERY, $id);
    }

    public static function payoutRead(string $id): string
    {
        return self::interpolate(self::PAYOUT_READ, $id);
    }

    /** @param int|string $id The `bnkac_…` id; an int is deprecated (pre-2.0.0 ids). */
    public static function bankAccountRead(int|string $id): string
    {
        return self::interpolate(self::BANK_ACCOUNT_READ, (string) $id);
    }

    /** @param int|string $id The `bnkac_…` id; an int is deprecated (pre-2.0.0 ids). */
    public static function bankAccountSendOtp(int|string $id): string
    {
        return self::interpolate(self::BANK_ACCOUNT_SEND_OTP, (string) $id);
    }

    public static function byopPaymentMethod(string $paymentTypeId): string
    {
        return self::interpolate(self::BYOP_PAYMENT_METHOD, $paymentTypeId);
    }

    public static function byopCredentials(string $paymentTypeId): string
    {
        return self::interpolate(self::BYOP_CREDENTIALS, $paymentTypeId);
    }

    public static function byopFees(string $paymentTypeId): string
    {
        return self::interpolate(self::BYOP_FEES, $paymentTypeId);
    }

    public static function subSellerKyc(string $id): string
    {
        return self::interpolate(self::SUB_SELLER_KYC, $id);
    }

    public static function subSellerMdr(string $id): string
    {
        return self::interpolate(self::SUB_SELLER_MDR, $id);
    }

    public static function subSellerConsentVerify(string $consentId): string
    {
        return self::interpolate(self::SUB_SELLER_CONSENT_VERIFY, $consentId);
    }

    private static function interpolate(string $template, string $id): string
    {
        return str_replace('{id}', rawurlencode($id), $template);
    }

    private function __construct()
    {
    }
}
