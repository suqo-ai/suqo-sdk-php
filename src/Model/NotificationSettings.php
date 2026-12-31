<?php

declare(strict_types=1);

namespace Suqo\Model;

/**
 * Whether buyers of the sub-seller you act for get email notices from your
 * integration. One switch per (your account, sub-seller), on until changed. The
 * sub-seller's own switch is on its dashboard, not here.
 *
 * `buyerSmsNotificationsEnabled` is deprecated: the API no longer sends the SMS
 * switch, so it reads null.
 */
final class NotificationSettings extends Model
{
    /** @param array<string, mixed> $wire */
    private function __construct(
        public readonly ?bool $buyerEmailNotificationsEnabled,
        /** @deprecated The API no longer sends the SMS switch; always null. */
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
