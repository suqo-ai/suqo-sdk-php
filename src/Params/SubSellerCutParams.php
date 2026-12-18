<?php

declare(strict_types=1);

namespace Suqo\Params;

/**
 * The body of `subSellers->updateCut()` (`PUT /sub-sellers/{id}/cut/`).
 *
 * A `PUT`: both fields are always sent. Set both to clear the cut with
 * {@see self::clear()}, or set a type and a value together. `cutType` is
 * `percent` or `fixed` and must match the SUQO fee type on that sub-seller; a
 * percent `cutValue` is at most 100. `cutValue` is a decimal string (§9.1).
 */
final class SubSellerCutParams
{
    /**
     * @param array<string, mixed> $extra Merged into the body under wire names, verbatim (N1).
     */
    public function __construct(
        public readonly ?string $cutType,
        public readonly ?string $cutValue,
        public readonly array $extra = [],
    ) {
    }

    /** No cut: both fields null. */
    public static function clear(): self
    {
        return new self(null, null);
    }

    /** @return array<string, mixed> */
    public function toWire(): array
    {
        return ['cut_type' => $this->cutType, 'cut_value' => $this->cutValue] + $this->extra;
    }
}
