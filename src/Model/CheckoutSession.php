<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * The 201 of `checkout-sessions_create`, and of `subscription_renew_create`,
 * which opens a session for the next payment on an existing subscription.
 *
 * `checkoutUrl` is the whole point: send it to the buyer to collect payment.
 * The session stops being servable once it is paid or `expiresAt` passes.
 *
 * `reason` says why the session was opened: `new`, `renewal`, `plan_change`
 * or `billing_fee` (kept a string). `proration` and `planSwitch` are set only
 * on a `plan_change` session.
 *
 * `renew()` can also answer 200 with no session at all, when account credit
 * pays the whole renewal. That body carries `code` `covered_by_credit`, a
 * `detail` message and the `coveredByCredit` block, and every session field is
 * null. Tell the two apart by {@see self::isCoveredByCredit()}, never by
 * status. On every other response `code`, `detail` and `coveredByCredit` are
 * null.
 *
 * Returned by {@see \Suqo\Resource\CheckoutSessions::create()} and
 * {@see \Suqo\Resource\Subscriptions::renew()}.
 */
final class CheckoutSession extends Model
{
    /** @param array<string, mixed> $wire */
    private function __construct(
        public readonly ?string $publicId,
        public readonly ?string $expiresAt,
        public readonly ?string $checkoutUrl,
        public readonly ?string $reason,
        public readonly ?CheckoutSessionProration $proration,
        public readonly ?PlanSwitch $planSwitch,
        public readonly ?string $code,
        public readonly ?string $detail,
        public readonly ?CoveredByCredit $coveredByCredit,
        array $wire,
    ) {
        parent::__construct($wire);
    }

    /** @param array<string, mixed> $wire */
    public static function fromWire(array $wire): self
    {
        return new self(
            Wire::nstr($wire, 'public_id'),
            Wire::nstr($wire, 'expires_at'),
            Wire::nstr($wire, 'checkout_url'),
            Wire::nstr($wire, 'reason'),
            self::prorationFromWire($wire),
            self::planSwitchFromWire($wire),
            Wire::nstr($wire, 'code'),
            Wire::nstr($wire, 'detail'),
            self::coveredByCreditFromWire($wire),
            $wire,
        );
    }

    /**
     * True when `renew()` opened no session because account credit pays the
     * whole renewal: there is no `checkoutUrl`, and nothing to pay.
     */
    public function isCoveredByCredit(): bool
    {
        return $this->code === 'covered_by_credit';
    }

    /**
     * @internal Shared with {@see PlanChangeQuote}.
     *
     * @param array<string, mixed> $wire
     */
    public static function prorationFromWire(array $wire): ?CheckoutSessionProration
    {
        $value = Wire::object($wire, 'proration');

        return $value === null ? null : CheckoutSessionProration::fromWire($value);
    }

    /**
     * @internal Shared with {@see PlanChangeQuote}.
     *
     * @param array<string, mixed> $wire
     */
    public static function planSwitchFromWire(array $wire): ?PlanSwitch
    {
        $value = Wire::object($wire, 'plan_switch');

        return $value === null ? null : PlanSwitch::fromWire($value);
    }

    /** @param array<string, mixed> $wire */
    private static function coveredByCreditFromWire(array $wire): ?CoveredByCredit
    {
        $value = Wire::object($wire, 'covered_by_credit');

        return $value === null ? null : CoveredByCredit::fromWire($value);
    }
}
