<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * What moving a subscription to another price costs — returned by both
 * `subscriptions->changePreview()` and `subscriptions->change()`.
 *
 * `type` is `upgrade`, `downgrade` or `lateral`; `basis` is `last_payment` or
 * `current_price` (no payment record was found, so today's price was used).
 * Both stay strings so a value added server-side needs no SDK release.
 *
 * The daily rates are decimal strings (§9.1). `amountDue` is whole NPR with VAT
 * inside, non-zero only on an upgrade. `newExpiryDate` is a date (`Y-m-d`).
 *
 * `checkoutSessionId` and `checkoutUrl` are set only by `change()` on an
 * upgrade — the plan switches once the buyer pays at that URL. They are `null`
 * on every preview and whenever the change applied immediately.
 *
 * `currentPlan` and `newPlan` name both sides of the change. `prorationMode`
 * echoes the mode the quote was worked out for (`prorate_immediately` or
 * `next_billing_date`). With `next_billing_date` nothing is calculated, so
 * `basis`, the daily rates, `remainingDays` and `creditAdded` are null;
 * `renewalAmount` is then one period of the new plan (whole NPR, indicative)
 * and `effectiveDate` the current expiry. With `prorate_immediately`,
 * `effectiveDate` is midnight today when nothing is owed, and null when a
 * payment is due. `creditAdded` is renewal credit kept from the change, a
 * decimal string.
 *
 * `change()` also sets `reason`, `proration` and `planSwitch`, as on
 * {@see CheckoutSession}; all three are null when no session was opened.
 */
final class PlanChangeQuote extends Model
{
    /** @param array<string, mixed> $wire */
    private function __construct(
        public readonly ?string $type,
        public readonly ?string $basis,
        public readonly ?string $currentDailyRate,
        public readonly ?string $newDailyRate,
        public readonly ?int $remainingDays,
        public readonly ?int $amountDue,
        public readonly ?int $daysAdded,
        public readonly ?string $newExpiryDate,
        public readonly ?string $checkoutSessionId,
        public readonly ?string $checkoutUrl,
        public readonly ?PlanSwitchPlan $currentPlan,
        public readonly ?PlanSwitchPlan $newPlan,
        public readonly ?string $creditAdded,
        public readonly ?string $effectiveDate,
        public readonly ?string $prorationMode,
        public readonly ?int $renewalAmount,
        public readonly ?string $reason,
        public readonly ?CheckoutSessionProration $proration,
        public readonly ?PlanSwitch $planSwitch,
        array $wire,
    ) {
        parent::__construct($wire);
    }

    /** @param array<string, mixed> $wire */
    public static function fromWire(array $wire): self
    {
        return new self(
            Wire::nstr($wire, 'type'),
            Wire::nstr($wire, 'basis'),
            Wire::decimal($wire, 'current_daily_rate'),
            Wire::decimal($wire, 'new_daily_rate'),
            Wire::count($wire, 'remaining_days'),
            Wire::count($wire, 'amount_due'),
            Wire::count($wire, 'days_added'),
            Wire::nstr($wire, 'new_expiry_date'),
            Wire::nstr($wire, 'checkout_session_id'),
            Wire::nstr($wire, 'checkout_url'),
            PlanSwitchPlan::fromWireKey($wire, 'current_plan'),
            PlanSwitchPlan::fromWireKey($wire, 'new_plan'),
            Wire::decimal($wire, 'credit_added'),
            Wire::nstr($wire, 'effective_date'),
            Wire::nstr($wire, 'proration_mode'),
            Wire::count($wire, 'renewal_amount'),
            Wire::nstr($wire, 'reason'),
            CheckoutSessionProration::fromWireKey($wire, 'proration'),
            PlanSwitch::fromWireKey($wire, 'plan_switch'),
            $wire,
        );
    }
}
