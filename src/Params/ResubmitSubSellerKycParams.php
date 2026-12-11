<?php

declare(strict_types=1);

namespace Suqo\Params;

use SplFileInfo;

/**
 * Parameters for `subSellers->resubmitKyc()` (`PATCH /sub-sellers/{id}/kyc/`),
 * sent as `multipart/form-data`.
 *
 * Every field is optional and only what you set is sent, but at least one is
 * required: `resubmitKyc()` refuses an empty one before any request. Field
 * rules and the `UploadFile` shape match {@see RegisterSubSellerParams}.
 */
final class ResubmitSubSellerKycParams
{
    /**
     * @param SplFileInfo|array{filename: string, content: string}|null $registrationDocument
     * @param SplFileInfo|array{filename: string, content: string}|null $businessLogo
     * @param array<string, mixed>                                       $extra Merged into the
     *        form under wire names, verbatim (N1).
     */
    public function __construct(
        public readonly ?string $legalBusinessName = null,
        public readonly ?string $contactPersonName = null,
        public readonly ?string $businessAddress = null,
        public readonly ?string $taxDocumentType = null,
        public readonly ?string $number = null,
        public readonly SplFileInfo|array|null $registrationDocument = null,
        public readonly SplFileInfo|array|null $businessLogo = null,
        public readonly array $extra = [],
    ) {
    }

    /** @return array<string, mixed> */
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
            static fn (mixed $value): bool => $value !== null,
        );

        return $wire + $this->extra;
    }
}
