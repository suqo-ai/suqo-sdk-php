<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * One fee invoice — `GET /fees/invoices/`: an invoice you issued to one of
 * your sub-sellers, or one SUQO issued on your links.
 *
 * `issuer` is the issuing account's `usr_…` id, or the literal `suqo`.
 * `payer` is the paying account's `usr_…` id. `period` is a date (`Y-m-d`).
 * `mode` is `live` or `test`. `amount` and `paidAmount` are decimal strings
 * (§9.1). `status` is `open` or `paid`, and `paidAt` is set once paid. The
 * strings stay strings, so a value added server-side needs no SDK release.
 */
final class FeeInvoice extends Model
{
    /** @param array<string, mixed> $wire */
    private function __construct(
        public readonly ?string $number,
        public readonly ?string $issuer,
        public readonly ?string $payer,
        public readonly ?string $period,
        public readonly ?string $mode,
        public readonly ?string $amount,
        public readonly ?string $paidAmount,
        public readonly ?string $paidAt,
        public readonly ?string $status,
        array $wire,
    ) {
        parent::__construct($wire);
    }

    /** @param array<string, mixed> $wire */
    public static function fromWire(array $wire): self
    {
        return new self(
            Wire::nstr($wire, 'number'),
            Wire::nstr($wire, 'issuer'),
            Wire::nstr($wire, 'payer'),
            Wire::nstr($wire, 'period'),
            Wire::nstr($wire, 'mode'),
            Wire::decimal($wire, 'amount'),
            Wire::decimal($wire, 'paid_amount'),
            Wire::nstr($wire, 'paid_at'),
            Wire::nstr($wire, 'status'),
            $wire,
        );
    }
}
