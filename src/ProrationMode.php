<?php

declare(strict_types=1);

namespace Suqo;

/**
 * How a plan change is billed — the `proration_mode` of
 * `subscriptions.changePreview` and `subscriptions.change`.
 *
 * `ProrateImmediately` is the API's default: the difference is worked out and
 * paid now. `NextBillingDate` charges nothing now: the current plan runs to its
 * expiry, then the plan switches and the renewal is charged at the new price.
 *
 * Inputs take the enum or its wire string; decoded values stay strings so a
 * mode added server-side needs no SDK release.
 */
enum ProrationMode: string
{
    case ProrateImmediately = 'prorate_immediately';
    case NextBillingDate = 'next_billing_date';

    public static function parse(mixed $value): self|string|null
    {
        if (!is_string($value)) {
            return null;
        }

        return self::tryFrom($value) ?? $value;
    }
}
