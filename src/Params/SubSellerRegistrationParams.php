<?php

declare(strict_types=1);

namespace Suqo\Params;

/**
 * Parameters for `subSellers->register()` (`POST /sub-sellers/registration/`):
 * a new business and its KYC, in one `multipart/form-data` call.
 *
 * `taxDocumentType` is `pan` or `vat`, and `number` is that document's number
 * (at least 9 characters). `registrationDocument` is a PDF, PNG, JPG or WEBP.
 * `phone` is a Nepali mobile number. Only what you set among the optional
 * fields is sent.
 */
final class SubSellerRegistrationParams
{
    /**
     * @param array<string, string|Upload> $extra Merged into the form under
     *                                            wire names, verbatim (N1).
     */
    public function __construct(
        public readonly string $email,
        public readonly string $legalBusinessName,
        public readonly string $contactPersonName,
        public readonly string $businessAddress,
        public readonly string $taxDocumentType,
        public readonly string $number,
        public readonly Upload $registrationDocument,
        public readonly ?string $phone = null,
        public readonly ?Upload $businessLogo = null,
        public readonly array $extra = [],
    ) {
    }

    /** @return array<string, string|Upload> */
    public function toWire(): array
    {
        $wire = [
            'email' => $this->email,
            'legal_business_name' => $this->legalBusinessName,
            'contact_person_name' => $this->contactPersonName,
            'business_address' => $this->businessAddress,
            'tax_document_type' => $this->taxDocumentType,
            'number' => $this->number,
            'registration_document' => $this->registrationDocument,
        ];

        if ($this->phone !== null) {
            $wire['phone'] = $this->phone;
        }

        if ($this->businessLogo !== null) {
            $wire['business_logo'] = $this->businessLogo;
        }

        return $wire + $this->extra;
    }
}
