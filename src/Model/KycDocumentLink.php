<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * A signed link to an uploaded KYC document, such as
 * {@see AccountDetails::$registrationDocument}.
 *
 * The link expires: fetch the record again rather than storing `url`.
 */
final class KycDocumentLink extends Model
{
    /** @param array<string, mixed> $wire */
    private function __construct(
        public readonly ?string $url,
        public readonly ?string $contentType,
        public readonly ?string $fileName,
        array $wire,
    ) {
        parent::__construct($wire);
    }

    /** @param array<string, mixed> $wire */
    public static function fromWire(array $wire): self
    {
        return new self(
            Wire::nstr($wire, 'url'),
            Wire::nstr($wire, 'content_type'),
            Wire::nstr($wire, 'file_name'),
            $wire,
        );
    }
}
