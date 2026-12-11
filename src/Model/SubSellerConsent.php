<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * The 202 answer to registering an email that already holds a SUQO account:
 * nothing is created, and the business is asked for its consent instead.
 *
 * The answer is the same whether or not a code went out, so it does not say
 * whether the email belongs to a business. Pass `consentId` with the code the
 * business gives you to `subSellers->verifyConsent()`.
 */
final class SubSellerConsent extends Model
{
    /** @param array<string, mixed> $wire */
    private function __construct(
        public readonly ?string $consentId,
        public readonly string $detail,
        array $wire,
    ) {
        parent::__construct($wire);
    }

    /** @param array<string, mixed> $wire */
    public static function fromWire(array $wire): self
    {
        return new self(
            Wire::nstr($wire, 'consent_id'),
            Wire::str($wire, 'detail'),
            $wire,
        );
    }
}
