<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * What `subSellers->register()` returns (Naming Map §11, `SubSellerRegistration`).
 *
 * The API answers with one of two bodies: 201 with the new sub-seller, or 202
 * with a consent request when the email is already on SUQO. `result` tells
 * them apart:
 *
 * - {@see self::CREATED}: `subSeller` is set.
 * - {@see self::CONSENT_REQUESTED}: `consentId` and `detail` are set. Nothing
 *   was created. Send the code the business gives you to
 *   `subSellers->verifyConsent()`.
 *
 * The two `result` strings are SDK values, not wire values: they never appear
 * in `toArray()`, which returns the body exactly as the API sent it.
 */
final class SubSellerRegistration extends Model
{
    public const CREATED = 'created';

    public const CONSENT_REQUESTED = 'consent_requested';

    /** @param array<string, mixed> $wire */
    private function __construct(
        public readonly string $result,
        public readonly ?SubSeller $subSeller,
        public readonly ?string $consentId,
        public readonly ?string $detail,
        array $wire,
    ) {
        parent::__construct($wire);
    }

    /**
     * Decided by shape, not status (I3): only the consent answer carries
     * `consent_id`.
     *
     * @param array<string, mixed> $wire
     */
    public static function fromWire(array $wire): self
    {
        if (array_key_exists('consent_id', $wire)) {
            return new self(
                self::CONSENT_REQUESTED,
                null,
                Wire::nstr($wire, 'consent_id'),
                Wire::nstr($wire, 'detail'),
                $wire,
            );
        }

        return new self(self::CREATED, SubSeller::fromWire($wire), null, null, $wire);
    }
}
