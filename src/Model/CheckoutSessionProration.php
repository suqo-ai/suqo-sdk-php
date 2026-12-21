<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * The `proration` of a plan-change checkout session: the quote the session
 * was opened with.
 *
 * Null for every other `reason`, and for a plan-change session opened before
 * the API saved the quote. The fields mean what they mean on
 * {@see PlanChangeQuote}: the daily rates and `creditAdded` are decimal
 * strings (§9.1), `amountDue` is whole NPR, `newExpiryDate` is `Y-m-d`.
 */
final class CheckoutSessionProration extends Model
{
    /** @param array<string, mixed> $wire */
    private function __construct(
        public readonly ?string $type,
        public readonly ?string $basis,
        public readonly ?string $currentDailyRate,
        public readonly ?string $newDailyRate,
        public readonly ?int $remainingDays,
        public readonly ?int $amountDue,
        public readonly ?string $creditAdded,
        public readonly ?int $daysAdded,
        public readonly ?string $newExpiryDate,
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
            Wire::decimal($wire, 'credit_added'),
            Wire::count($wire, 'days_added'),
            Wire::nstr($wire, 'new_expiry_date'),
            $wire,
        );
    }

    /** @param array<string, mixed> $wire */
    public static function fromWireKey(array $wire, string $key): ?self
    {
        $value = Wire::object($wire, $key);

        return $value === null ? null : self::fromWire($value);
    }
}
