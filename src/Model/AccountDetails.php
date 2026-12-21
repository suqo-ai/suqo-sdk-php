<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * The account a request runs as, with the details it was registered with —
 * `GET /account/`.
 *
 * With your key alone it is your own account; on a
 * {@see \Suqo\SuqoClient::withAccount()} client it is that sub-seller's. The
 * first five fields are those of {@see SubSeller}. `kyc` reads as on
 * `subSellers->list()`, and the call works whatever the KYC status, so a
 * rejected sub-seller can read why.
 *
 * `businessLogo` is a URL, or null. `registrationDocument` is a signed link
 * that expires, so fetch the account again rather than storing it.
 */
final class AccountDetails extends Model
{
    /** @param array<string, mixed> $wire */
    private function __construct(
        public readonly ?string $id,
        public readonly ?string $email,
        public readonly ?string $legalBusinessName,
        public readonly ?SubSellerKyc $kyc,
        public readonly ?string $createdAt,
        public readonly ?string $phone,
        public readonly ?string $contactPersonName,
        public readonly ?string $businessAddress,
        public readonly ?string $taxDocumentType,
        public readonly ?string $number,
        public readonly ?string $businessLogo,
        public readonly ?KycDocumentLink $registrationDocument,
        array $wire,
    ) {
        parent::__construct($wire);
    }

    /** @param array<string, mixed> $wire */
    public static function fromWire(array $wire): self
    {
        $kyc = Wire::object($wire, 'kyc');
        $document = Wire::object($wire, 'registration_document');

        return new self(
            Wire::nstr($wire, 'id'),
            Wire::nstr($wire, 'email'),
            Wire::nstr($wire, 'legal_business_name'),
            $kyc === null ? null : SubSellerKyc::fromWire($kyc),
            Wire::nstr($wire, 'created_at'),
            Wire::nstr($wire, 'phone'),
            Wire::nstr($wire, 'contact_person_name'),
            Wire::nstr($wire, 'business_address'),
            Wire::nstr($wire, 'tax_document_type'),
            Wire::nstr($wire, 'number'),
            Wire::nstr($wire, 'business_logo'),
            $document === null ? null : KycDocumentLink::fromWire($document),
            $wire,
        );
    }
}
