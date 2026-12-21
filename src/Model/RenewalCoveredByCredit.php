<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * The other answer of `subscriptions->renew()`: account credit pays the whole
 * renewal, so the API opens no checkout session and answers 200 with
 * `code: covered_by_credit`. There is nothing to pay; the subscription renews
 * itself on `coveredByCredit->autoRenewsOn`.
 *
 * `renew()` returns this or a {@see CheckoutSession}; check with
 * `instanceof`. The SDK tells the two apart by the body's `code`, never by
 * the status (I3).
 *
 * Naming Map §11, `SubscriptionRenewal` / `RenewalCoveredByCredit`.
 */
final class RenewalCoveredByCredit extends Model
{
    /** The wire `code` this body carries (R1: never translated). */
    public const CODE = 'covered_by_credit';

    /** @param array<string, mixed> $wire */
    private function __construct(
        public readonly ?string $code,
        public readonly ?string $detail,
        public readonly ?CoveredByCredit $coveredByCredit,
        array $wire,
    ) {
        parent::__construct($wire);
    }

    /** @param array<string, mixed> $wire */
    public static function fromWire(array $wire): self
    {
        $covered = Wire::object($wire, 'covered_by_credit');

        return new self(
            Wire::nstr($wire, 'code'),
            Wire::nstr($wire, 'detail'),
            $covered === null ? null : CoveredByCredit::fromWire($covered),
            $wire,
        );
    }
}
