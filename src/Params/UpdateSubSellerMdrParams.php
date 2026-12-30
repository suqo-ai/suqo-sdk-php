<?php

declare(strict_types=1);

namespace Suqo\Params;

/**
 * The body of `subSellers->updateMdr()` (`PATCH /sub-sellers/{user_public_id}/mdr/`).
 *
 * A partial update: only what you set is sent, so null leaves a field as it
 * is. The saved MDR must end up with both fields set, or both null (no MDR):
 * to set one from nothing, send both; to remove it, use {@see self::clear()},
 * which sends both as null. `mdrType` is `percent` or `fixed`, whatever type the
 * SUQO fee is. Changing the type doesn't convert the value, so send both.
 * `mdrValue` is a decimal string (§9.1),
 * 0 or more, and at most 100 for a percent.
 */
final class UpdateSubSellerMdrParams
{
    /**
     * @param array<string, mixed> $extra Merged into the body under wire names, verbatim (N1).
     */
    public function __construct(
        public readonly ?string $mdrType = null,
        public readonly ?string $mdrValue = null,
        public readonly array $extra = [],
    ) {
    }

    /** No MDR: sends `mdr_type` and `mdr_value` both as null. */
    public static function clear(): self
    {
        return new self(extra: ['mdr_type' => null, 'mdr_value' => null]);
    }

    /** @return array<string, mixed> */
    public function toWire(): array
    {
        $wire = [];

        if ($this->mdrType !== null) {
            $wire['mdr_type'] = $this->mdrType;
        }

        if ($this->mdrValue !== null) {
            $wire['mdr_value'] = $this->mdrValue;
        }

        return $wire + $this->extra;
    }
}
