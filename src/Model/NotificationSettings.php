<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * Whether buyers of the sub-seller you act for get email and SMS notices from
 * your integration. One pair per (your account, sub-seller); both are on until
 * changed. The sub-seller's own switch is on its dashboard, not here.
 */
final class NotificationSettings extends Model
{
    /** @param array<string, mixed> $wire */
    private function __construct(
        public readonly ?bool $buyerEmailNotificationsEnabled,
        public readonly ?bool $buyerSmsNotificationsEnabled,
        array $wire,
    ) {
        parent::__construct($wire);
    }

    /** @param array<string, mixed> $wire */
    public static function fromWire(array $wire): self
    {
        return new self(
            Wire::nbool($wire, 'buyer_email_notifications_enabled'),
            Wire::nbool($wire, 'buyer_sms_notifications_enabled'),
            $wire,
        );
    }
}
