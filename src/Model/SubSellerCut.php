<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * Your cut on one sub-seller's BYOP payments — `GET`/`PUT
 * /sub-sellers/{id}/cut/`.
 *
 * `cutType` is `percent` or `fixed` (NPR) and must match the SUQO fee type on
 * that sub-seller. `cutValue` is a decimal string (§9.1). Both are null when no
 * cut is set.
 */
final class SubSellerCut extends Model
{
    /** @param array<string, mixed> $wire */
    private function __construct(
        public readonly ?string $cutType,
        public readonly ?string $cutValue,
        array $wire,
    ) {
        parent::__construct($wire);
    }

    /** @param array<string, mixed> $wire */
    public static function fromWire(array $wire): self
    {
        return new self(
            Wire::nstr($wire, 'cut_type'),
            Wire::decimal($wire, 'cut_value'),
            $wire,
        );
    }
}
