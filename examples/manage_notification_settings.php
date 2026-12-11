<?php

declare(strict_types=1);

/**
 * Read, and optionally change, whether buyers of one of your sub-sellers get
 * email and SMS notices from your integration.
 *
 * SUQO_API_KEY=su_test_key_… php examples/manage_notification_settings.php usr_8c1d2e3f4
 * SUQO_API_KEY=su_test_key_… php examples/manage_notification_settings.php usr_8c1d2e3f4 sms off
 */

require __DIR__ . '/../vendor/autoload.php';

use Suqo\Exception\SuqoError;
use Suqo\Params\UpdateNotificationSettingsParams;
use Suqo\SuqoClient;

$account = $argv[1] ?? null;
$channel = $argv[2] ?? null;
$state = $argv[3] ?? null;

if ($account === null) {
    fwrite(STDERR, "usage: php examples/manage_notification_settings.php usr_… [email|sms on|off]\n");
    exit(2);
}

try {
    // The settings belong to (your account, this sub-seller), so they are only
    // reachable while acting as it.
    $shop = (new SuqoClient())->withAccount($account);

    if ($channel !== null) {
        $on = $state !== 'off';
        $shop->notificationSettings->update(match ($channel) {
            'email' => new UpdateNotificationSettingsParams(buyerEmailNotificationsEnabled: $on),
            default => new UpdateNotificationSettingsParams(buyerSmsNotificationsEnabled: $on),
        });
    }

    $settings = $shop->notificationSettings->retrieve();

    echo 'email ', $settings->buyerEmailNotificationsEnabled ? 'on' : 'off', PHP_EOL;
    echo 'sms   ', $settings->buyerSmsNotificationsEnabled ? 'on' : 'off', PHP_EOL;
} catch (SuqoError $e) {
    fwrite(STDERR, sprintf(
        "suqo error %d (request %s): %s\n",
        $e->status,
        $e->requestId,
        $e->getMessage(),
    ));
    exit(1);
}
