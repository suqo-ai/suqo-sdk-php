<?php

declare(strict_types=1);

namespace Suqo\Params;

/**
 * Parameters for `byop.updatePaymentMethod` (openapi:
 * `byop_payment-methods_partial_update`).
 *
 * `isActive` is required and always sent: `true` turns the method on at
 * checkout, `false` turns it off.
 */
final class UpdateByopPaymentMethodParams
{
    /**
     * @param array<string, mixed> $extra Merged into the request body under wire
     *                                    names, verbatim (N1).
     */
    public function __construct(
        public readonly bool $isActive,
        public readonly array $extra = [],
    ) {
    }

    /** @return array<string, mixed> */
    public function toWire(): array
    {
        return ['is_active' => $this->isActive] + $this->extra;
    }
}
