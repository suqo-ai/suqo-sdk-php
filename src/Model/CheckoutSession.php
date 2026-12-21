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
 * When account credit pays a whole renewal, `renew()` returns a
 * {@see RenewalCoveredByCredit} instead of this class.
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
            CheckoutSessionProration::fromWireKey($wire, 'proration'),
            PlanSwitch::fromWireKey($wire, 'plan_switch'),
            $wire,
        );
    }
}
