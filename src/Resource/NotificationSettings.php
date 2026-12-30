<?php

declare(strict_types=1);

namespace Suqo\Resource;

use Suqo\Cancellation;
use Suqo\Endpoints;
use Suqo\Model\NotificationSettings as NotificationSettingsModel;
use Suqo\Params\UpdateNotificationSettingsParams;

/**
 * The buyer-notification settings for the sub-seller you act for.
 *
 * Only meaningful on a client built with
 * {@see \Suqo\SuqoClient::withAccount()}. Without an account the API answers
 * 400.
 */
final class NotificationSettings extends AbstractResource
{
    /**
     * GET configurations/notifications. Created on first read, switched on.
     *
     * @throws \Suqo\Exception\SuqoError
     */
    public function retrieve(?Cancellation $cancellation = null): NotificationSettingsModel
    {
        $response = $this->transport->request(
            'GET',
            Endpoints::NOTIFICATION_SETTINGS,
            null,
            [],
            $cancellation,
        );

        return NotificationSettingsModel::fromWire($response->object());
    }

    /**
     * PATCH configurations/notifications. Only what you set is sent.
     *
     * @throws \Suqo\Exception\SuqoError
     */
    public function update(
        UpdateNotificationSettingsParams $params,
        ?Cancellation $cancellation = null,
    ): NotificationSettingsModel {
        $response = $this->transport->request(
            'PATCH',
            Endpoints::NOTIFICATION_SETTINGS,
            $params->toWire(),
            [],
            $cancellation,
        );

        return NotificationSettingsModel::fromWire($response->object());
    }
}
