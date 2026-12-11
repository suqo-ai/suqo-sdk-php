# Notification settings

_Runnable: [examples/manage_notification_settings.php](../examples/manage_notification_settings.php)._

`$suqo->notificationSettings` — `Suqo\Resource\NotificationSettings`. Whether
buyers of the sub-seller you act for get email and SMS notices from your
integration.

There is one pair of switches for each parent and sub-seller, and both start on.
They only exist while you act as a sub-seller, so call these on a client built
with [`withAccount()`](client.md#withaccount). Without an account the API
answers 400 (`ValidationError`). The sub-seller's own switch is on its dashboard,
not here.

| Operation | Run it |
| --- | --- |
| [`retrieve`](#retrieve) | `php examples/manage_notification_settings.php <usr_id>` |
| [`update`](#update) | `php examples/manage_notification_settings.php <usr_id> <email\|sms> <on\|off>` |

## The record

`Suqo\Model\NotificationSettings` — `buyerEmailNotificationsEnabled`,
`buyerSmsNotificationsEnabled` (`?bool`), plus `toArray()`.

## `retrieve`

```php
public function retrieve(?Cancellation $cancellation = null): NotificationSettings
```

`GET /api/v1/configurations/notifications/`. The first read creates the pair,
both on, so it never answers 404.

```php
$settings = $suqo->withAccount('usr_8c1d2e3f4')->notificationSettings->retrieve();
```

## `update`

```php
public function update(
    UpdateNotificationSettingsParams $params,
    ?Cancellation $cancellation = null,
): NotificationSettings
```

`PATCH /api/v1/configurations/notifications/`. Only the switches you set are
sent.

```php
use Suqo\Params\UpdateNotificationSettingsParams;

$shop = $suqo->withAccount('usr_8c1d2e3f4');

$shop->notificationSettings->update(new UpdateNotificationSettingsParams(
    buyerSmsNotificationsEnabled: false,
));
```

**Returns** the settings after the change.
