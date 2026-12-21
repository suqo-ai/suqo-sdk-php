<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * One bank account payouts are paid to.
 *
 * `id` is the account's public id (`bnkac_…`), the value `bankAccounts->read()`
 * and the other id-taking calls expect. It was an integer before 2.0.0; an
 * integer still on the wire is read as its string form.
 * `accountNumberMasked` carries the full number while the account is
 * unverified, so it can be checked before verifying, and is masked
 * (`****4521`) once `verifiedAt` is set. The account number itself is never
 * returned under its own name.
 */
final class BankAccount extends Model
{
    /** @param array<string, mixed> $wire */
    private function __construct(
        public readonly ?string $id,
        public readonly ?string $bankName,
        public readonly ?string $accountName,
        public readonly ?string $branch,
        public readonly ?string $accountNumberMasked,
        public readonly ?string $verifiedAt,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
        array $wire,
    ) {
        parent::__construct($wire);
    }

    /** @param array<string, mixed> $wire */
    public static function fromWire(array $wire): self
    {
        return new self(
            self::id($wire),
            Wire::nstr($wire, 'bank_name'),
            Wire::nstr($wire, 'account_name'),
            Wire::nstr($wire, 'branch'),
            Wire::nstr($wire, 'account_number_masked'),
            Wire::nstr($wire, 'verified_at'),
            Wire::nstr($wire, 'created_at'),
            Wire::nstr($wire, 'updated_at'),
            $wire,
        );
    }

    /** @param array<string, mixed> $wire */
    private static function id(array $wire): ?string
    {
        $value = $wire['id'] ?? null;

        if (is_int($value)) {
            return (string) $value;
        }

        return is_string($value) && $value !== '' ? $value : null;
    }
}
