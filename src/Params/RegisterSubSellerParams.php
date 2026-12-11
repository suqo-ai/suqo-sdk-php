<?php

declare(strict_types=1);

namespace Suqo\Params;

use SplFileInfo;

/**
 * Parameters for `subSellers->register()` (`POST /sub-sellers/registration/`):
 * a new business and its KYC, in one `multipart/form-data` call.
 *
 * `taxDocumentType` is `pan` or `vat`, and `number` is that document's number
 * (at least 9 characters). Both are optional, but registering without them
 * leaves the KYC at `KYC_INCOMPLETE` until `resubmitKyc()` sends them. Set
 * `number` whenever `taxDocumentType` is set. `phone` is a Nepali mobile
 * number. Only what you set among the optional fields is sent.
 *
 * A file is an `UploadFile`: an `SplFileInfo`, or
 * `['filename' => 'pan.pdf', 'content' => $bytes]`. The extension must match
 * the content, because the API checks the file's leading bytes. PDF, PNG, JPEG
 * or WebP, at most 20 MB.

 */
final class RegisterSubSellerParams
{
    /**
     * @param SplFileInfo|array{filename: string, content: string}      $registrationDocument
     * @param SplFileInfo|array{filename: string, content: string}|null $businessLogo
     * @param array<string, mixed>                                       $extra Merged into the
     *        form under wire names, verbatim (N1).
     */
    public function __construct(
        public readonly string $email,
        public readonly string $legalBusinessName,
        public readonly string $contactPersonName,
        public readonly string $businessAddress,
        public readonly SplFileInfo|array $registrationDocument,
        public readonly ?string $taxDocumentType = null,
        public readonly ?string $number = null,
        public readonly ?string $phone = null,
        public readonly SplFileInfo|array|null $businessLogo = null,
        public readonly array $extra = [],
    ) {
    }

    /** @return array<string, mixed> */
    public function toWire(): array
    {
        $wire = [
            'email' => $this->email,
            'legal_business_name' => $this->legalBusinessName,
            'contact_person_name' => $this->contactPersonName,
            'business_address' => $this->businessAddress,
            'registration_document' => $this->registrationDocument,
        ];

        foreach ([
            'tax_document_type' => $this->taxDocumentType,
            'number' => $this->number,
            'phone' => $this->phone,
            'business_logo' => $this->businessLogo,
        ] as $key => $value) {
            if ($value !== null) {
                $wire[$key] = $value;
            }
        }

        return $wire + $this->extra;
    }
}
