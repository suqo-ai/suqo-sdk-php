<?php

declare(strict_types=1);

namespace Suqo\Params;

/**
 * Parameters for `notificationSettings->update()`
 * (`PATCH /configurations/notifications/`). Only what you set is sent, so
 * `new UpdateNotificationSettingsParams(buyerSmsNotificationsEnabled: false)` leaves
 * email notifications as they are.
 */
final class UpdateNotificationSettingsParams
{
    /**
     * @param array<string, mixed> $extra Merged into the request body under wire
     *                                    names, verbatim (N1).
     */
    public function __construct(
        public readonly ?bool $buyerEmailNotificationsEnabled = null,
        public readonly ?bool $buyerSmsNotificationsEnabled = null,
        public readonly array $extra = [],
    ) {
    }

    /** @return array<string, mixed> */
    public function toWire(): array
    {
        $wire = [];

        if ($this->buyerEmailNotificationsEnabled !== null) {
            $wire['buyer_email_notifications_enabled'] = $this->buyerEmailNotificationsEnabled;
        }

        if ($this->buyerSmsNotificationsEnabled !== null) {
            $wire['buyer_sms_notifications_enabled'] = $this->buyerSmsNotificationsEnabled;
        }

        return $wire + $this->extra;
    }
}
