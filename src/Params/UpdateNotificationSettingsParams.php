<?php

declare(strict_types=1);

namespace Suqo\Params;

/**
 * Parameters for `notificationSettings->update()`
 * (`PATCH /configurations/notifications/`). Only what you set is sent, so
 * `new UpdateNotificationSettingsParams(buyerEmailNotificationsEnabled: false)` turns
 * buyer emails off.
 *
 * `buyerSmsNotificationsEnabled` is deprecated: the API withdrew the SMS switch and
 * ignores the field, so sending it changes nothing and throws nothing.
 */
final class UpdateNotificationSettingsParams
{
    /**
     * @param array<string, mixed> $extra Merged into the request body under wire
     *                                    names, verbatim (N1).
     */
    public function __construct(
        public readonly ?bool $buyerEmailNotificationsEnabled = null,
        /** @deprecated The API ignores the SMS switch; sending it changes nothing. */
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
