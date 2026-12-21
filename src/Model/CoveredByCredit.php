<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * The `covered_by_credit` block of a renewal that account credit pays in
 * full — `subscriptions->renew()` answering 200 with
 * `code: covered_by_credit`. No checkout session is opened and there is
 * nothing to pay: the subscription renews itself on `autoRenewsOn`.
 *
 * Dates are `Y-m-d`. `renewalPrice`, `youPay` (always `0.00` here) and
 * `creditLeft` are decimal strings (§9.1). `intervalLabel` is a display label
 * such as `Monthly`.
 */
final class CoveredByCredit extends Model
{
    /** @param array<string, mixed> $wire */
    private function __construct(
        public readonly ?string $today,
        public readonly ?string $autoRenewsOn,
        public readonly ?string $coveredUntil,
        public readonly ?string $planName,
        public readonly ?string $intervalLabel,
        public readonly ?string $currency,
        public readonly ?string $renewalPrice,
        public readonly ?string $youPay,
        public readonly ?string $creditLeft,
        array $wire,
    ) {
        parent::__construct($wire);
    }

    /** @param array<string, mixed> $wire */
    public static function fromWire(array $wire): self
    {
        return new self(
            Wire::nstr($wire, 'today'),
            Wire::nstr($wire, 'auto_renews_on'),
            Wire::nstr($wire, 'covered_until'),
            Wire::nstr($wire, 'plan_name'),
            Wire::nstr($wire, 'interval_label'),
            Wire::nstr($wire, 'currency'),
            Wire::decimal($wire, 'renewal_price'),
            Wire::decimal($wire, 'you_pay'),
            Wire::decimal($wire, 'credit_left'),
            $wire,
        );
    }
}
