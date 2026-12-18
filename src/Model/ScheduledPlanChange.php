<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * A plan change booked with `ProrationMode::NextBillingDate` — the
 * `scheduled_change` of a {@see Subscription}, or null when none is booked.
 *
 * The plan switches at `effectiveDate`, the current expiry. The target is a
 * `pbpId`, or an inline price in `custom`; never both. `locked` turns true once
 * a renewal was paid at the new plan's price, after which
 * `subscriptions->cancelScheduledChange()` is refused.
 */
final class ScheduledPlanChange extends Model
{
    /** @param array<string, mixed> $wire */
    private function __construct(
        public readonly ?string $pbpId,
        public readonly ?ScheduledPlanChangeCustom $custom,
        public readonly ?string $effectiveDate,
        public readonly ?bool $locked,
        public readonly ?string $createdAt,
        array $wire,
    ) {
        parent::__construct($wire);
    }

    /** @param array<string, mixed> $wire */
    public static function fromWire(array $wire): self
    {
        $custom = Wire::object($wire, 'custom');

        return new self(
            Wire::nstr($wire, 'pbp_id'),
            $custom === null ? null : ScheduledPlanChangeCustom::fromWire($custom),
            Wire::nstr($wire, 'effective_date'),
            Wire::nbool($wire, 'locked'),
            Wire::nstr($wire, 'created_at'),
            $wire,
        );
    }
}
