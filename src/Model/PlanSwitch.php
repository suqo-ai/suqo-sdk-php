<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * The `plan_switch` of a plan-change checkout session: the plan being left
 * (`oldPlan`) and the plan being bought (`newPlan`).
 *
 * Null on every session whose `reason` is not `plan_change`.
 */
final class PlanSwitch extends Model
{
    /** @param array<string, mixed> $wire */
    private function __construct(
        public readonly ?PlanSwitchPlan $oldPlan,
        public readonly ?PlanSwitchPlan $newPlan,
        array $wire,
    ) {
        parent::__construct($wire);
    }

    /** @param array<string, mixed> $wire */
    public static function fromWire(array $wire): self
    {
        return new self(
            PlanSwitchPlan::fromWireKey($wire, 'old_plan'),
            PlanSwitchPlan::fromWireKey($wire, 'new_plan'),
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
