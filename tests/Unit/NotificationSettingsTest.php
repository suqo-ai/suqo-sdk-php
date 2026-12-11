<?php

declare(strict_types=1);

namespace Suqo\Tests\Unit;

use Suqo\Params\UpdateNotificationSettingsParams;
use Suqo\Resource\NotificationSettings;
use Suqo\SuqoClient;
use Suqo\Tests\Support\MockHttpClient;
use Suqo\Tests\Support\TransportTestCase;

/**
 * Notification settings — `retrieve`, `update`.
 */
final class NotificationSettingsTest extends TransportTestCase
{
    public function testRetrieveHitsItsRoute(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record());

        (new NotificationSettings($this->transport($client)))->retrieve();

        self::assertStringEndsWith('/api/v1/configurations/notifications/', $client->lastRequest()->url);
    }

    public function testRetrieveDecodesBothSwitches(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record(sms: false));

        $settings = (new NotificationSettings($this->transport($client)))->retrieve();

        self::assertSame([true, false], [$settings->buyerEmailNotificationsEnabled, $settings->buyerSmsNotificationsEnabled]);
    }

    public function testUpdateIsAPatch(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record());

        (new NotificationSettings($this->transport($client)))->update(new UpdateNotificationSettingsParams(buyerSmsNotificationsEnabled: false));

        self::assertSame('PATCH', $client->lastRequest()->method);
    }

    public function testUpdateSendsOnlyTheSwitchesSet(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record());

        (new NotificationSettings($this->transport($client)))->update(new UpdateNotificationSettingsParams(buyerSmsNotificationsEnabled: false));

        self::assertSame('{"buyer_sms_notifications_enabled":false}', $client->lastRequest()->body);
    }

    public function testTheResourceIsWiredOntoTheClient(): void
    {
        self::assertInstanceOf(
            NotificationSettings::class,
            (new SuqoClient(apiKey: self::KEY, httpClient: new MockHttpClient()))->notificationSettings,
        );
    }

    /** @return array<string, bool> */
    private static function record(bool $email = true, bool $sms = true): array
    {
        return ['buyer_email_notifications_enabled' => $email, 'buyer_sms_notifications_enabled' => $sms];
    }
}
