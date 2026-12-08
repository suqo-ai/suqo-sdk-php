<?php

declare(strict_types=1);

namespace Suqo\Params;

/**
 * Parameters for `subSellers->resubmitKyc()` (`PATCH /sub-sellers/{id}/kyc/`),
 * sent as `multipart/form-data`.
 *
 * Every field is optional and only what you set is sent, but the API refuses an
 * empty resubmission with 400: set at least one. Field rules match
 * {@see SubSellerRegistrationParams}.
 */
final class SubSellerKycParams
{
    /**
     * @param array<string, string|Upload> $extra Merged into the form under
     *                                            wire names, verbatim (N1).
     */
    public function __construct(
        public readonly ?string $legalBusinessName = null,
        public readonly ?string $contactPersonName = null,
        public readonly ?string $businessAddress = null,
        public readonly ?string $taxDocumentType = null,
        public readonly ?string $number = null,
        public readonly ?Upload $registrationDocument = null,
        public readonly ?Upload $businessLogo = null,
        public readonly array $extra = [],
    ) {
    }

    /** @return array<string, string|Upload> */
    public function toWire(): array
    {
        $wire = array_filter(
            [
                'legal_business_name' => $this->legalBusinessName,
                'contact_person_name' => $this->contactPersonName,
                'business_address' => $this->businessAddress,
                'tax_document_type' => $this->taxDocumentType,
                'number' => $this->number,
                'registration_document' => $this->registrationDocument,
                'business_logo' => $this->businessLogo,
            ],
            static fn (string|Upload|null $value): bool => $value !== null,
        );

        return $wire + $this->extra;
    }
}
