<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * openapi: the `event` enum of `ExternalWebhook`. One webhook per event per
 * account.
 *
 * §9.3's tolerant read applies: a field typed `WebhookEvent|string` holds a case
 * for a recognised value and the raw wire string for anything else, so an event
 * added server-side surfaces rather than failing deserialisation.
 */
enum WebhookEvent: string
{
    case CheckoutSucceeded = 'checkout.succeeded';
    case CheckoutFailed = 'checkout.failed';
    case SubscriptionStatusChanged = 'subscription.status_changed';
    case ApiKeyCreated = 'api_key.created';
    case ApiKeyDeleted = 'api_key.deleted';
    case ApiKeyExpiringSoon = 'api_key.expiring_soon';
    case ApiKeyExpired = 'api_key.expired';

    /** A renewal reminder for one of your subscriptions is going out. */
    case SubscriptionRenewalReminder = 'subscription.renewal_reminder';

    /**
     * The KYC of your account, or of a sub-seller you act for, was submitted,
     * approved or rejected.
     */
    case KycStatusChanged = 'kyc.status_changed';

    /** A subscription switched plan, immediately or at a scheduled change. */
    case SubscriptionPlanChanged = 'subscription.plan_changed';

    /** A plan change booked for the next billing date was dropped before it applied. */
    case SubscriptionScheduledChangeCancelled = 'subscription.scheduled_change_cancelled';

    /** A fee invoice was issued. */
    case InvoiceIssued = 'invoice.issued';

    /** A fee invoice was paid. */
    case InvoicePaid = 'invoice.paid';

    /** A reminder for an unpaid fee invoice is going out. */
    case InvoiceReminder = 'invoice.reminder';

    /**
     * A recognised value as a case; an unrecognised one as the raw string; an
     * absent or non-string value as null.
     */
    public static function parse(mixed $value): self|string|null
    {
        if (!is_string($value)) {
            return null;
        }

        return self::tryFrom($value) ?? $value;
    }
}
