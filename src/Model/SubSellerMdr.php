<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * Your MDR (merchant discount rate) on one sub-seller's BYOP payments —
 * `GET`/`PATCH /sub-sellers/{user_public_id}/mdr/`.
 *
 * `mdrType` is `percent` or `fixed` (NPR per payment), whatever type the
 * SUQO fee on that sub-seller is. `mdrValue` is a decimal string (§9.1). Both are null
 * when no MDR is set.
 */
final class SubSellerMdr extends Model
{
    /** @param array<string, mixed> $wire */
    private function __construct(
        public readonly ?string $mdrType,
        public readonly ?string $mdrValue,
        array $wire,
    ) {
        parent::__construct($wire);
    }

    /** @param array<string, mixed> $wire */
    public static function fromWire(array $wire): self
    {
        return new self(
            Wire::nstr($wire, 'mdr_type'),
            Wire::decimal($wire, 'mdr_value'),
            $wire,
        );
    }
}
