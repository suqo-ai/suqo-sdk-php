<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * The inline price a scheduled plan change moves to, when it names no
 * `pbp_id`. `amount` is a decimal string (§9.1); `intervalType` stays a
 * string.
 */
final class ScheduledPlanChangeCustom extends Model
{
    /** @param array<string, mixed> $wire */
    private function __construct(
        public readonly ?string $name,
        public readonly ?string $amount,
        public readonly ?string $intervalType,
        public readonly ?int $intervalCount,
        array $wire,
    ) {
        parent::__construct($wire);
    }

    /** @param array<string, mixed> $wire */
    public static function fromWire(array $wire): self
    {
        return new self(
            Wire::nstr($wire, 'name'),
            Wire::decimal($wire, 'amount'),
            Wire::nstr($wire, 'interval_type'),
            Wire::count($wire, 'interval_count'),
            $wire,
        );
    }
}
