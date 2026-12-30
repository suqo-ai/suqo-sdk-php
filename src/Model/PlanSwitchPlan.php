<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * One side of a plan change: the plan being left or the plan being bought.
 *
 * Carried by {@see PlanChangeQuote} (`currentPlan`, `newPlan`) and by
 * {@see PlanSwitch} on a plan-change checkout session.
 *
 * `name` is the product's name. `type` is the product's type, `simple` or
 * `tiered`, and `planName` is set only on a `tiered` product. `pbpId`, `type`
 * and `planName` are null for an inline price. `price` is one period at checkout
 * today, in whole NPR, with any offer applied and VAT included.
 * `intervalType` stays a string (`day`, `week`, `month`, `year`).
 */
final class PlanSwitchPlan extends Model
{
    /** @param array<string, mixed> $wire */
    private function __construct(
        public readonly ?string $pbpId,
        public readonly ?string $name,
        public readonly ?int $price,
        public readonly ?string $intervalType,
        public readonly ?int $intervalCount,
        array $wire,
        public readonly ?string $type = null,
        public readonly ?string $planName = null,
    ) {
        parent::__construct($wire);
    }

    /** @param array<string, mixed> $wire */
    public static function fromWire(array $wire): self
    {
        return new self(
            Wire::nstr($wire, 'pbp_id'),
            Wire::nstr($wire, 'name'),
            Wire::count($wire, 'price'),
            Wire::nstr($wire, 'interval_type'),
            Wire::count($wire, 'interval_count'),
            $wire,
            Wire::nstr($wire, 'type'),
            Wire::nstr($wire, 'plan_name'),
        );
    }

    /** @param array<string, mixed> $wire */
    public static function fromWireKey(array $wire, string $key): ?self
    {
        $value = Wire::object($wire, $key);

        return $value === null ? null : self::fromWire($value);
    }
}
