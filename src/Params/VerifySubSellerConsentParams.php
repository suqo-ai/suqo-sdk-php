<?php

declare(strict_types=1);

namespace Suqo\Params;

/**
 * Parameters for `subSellers->verifyConsent($consentId, $params)`
 * (`POST /sub-sellers/consent/{consent_id}/verify/`).
 *
 * `code` is the one-time code the business received by email and gave you.
 */
final class VerifySubSellerConsentParams
{
    /**
     * @param array<string, mixed> $extra Merged into the request body under wire
     *                                    names, verbatim (N1).
     */
    public function __construct(
        public readonly string $code,
        public readonly array $extra = [],
    ) {
    }

    /** @return array<string, mixed> */
    public function toWire(): array
    {
        return ['code' => $this->code] + $this->extra;
    }
}
