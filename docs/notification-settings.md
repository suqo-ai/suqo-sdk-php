# Notification settings

_Runnable: [examples/manage_notification_settings.php](../examples/manage_notification_settings.php)._

`$suqo->notificationSettings` — `Suqo\Resource\NotificationSettings`. Whether
buyers of the sub-seller you act for get email notices from your
integration.

There is one switch for each parent and sub-seller, and it starts on. It only
exists while you act as a sub-seller, so call these on a client built
with [`withAccount()`](client.md#withaccount). Without an account the API
answers 400 (`ValidationError`). The sub-seller's own switch is on its dashboard,
not here.

| Operation | Run it |
| --- | --- |
| [`retrieve`](#retrieve) | `php examples/manage_notification_settings.php <usr_id>` |
| [`update`](#update) | `php examples/manage_notification_settings.php <usr_id> email <on\|off>` |

## The record

`Suqo\Model\NotificationSettings` — `buyerEmailNotificationsEnabled` (`?bool`),
plus `toArray()`.

**Deprecated:** `buyerSmsNotificationsEnabled`, here and on
`UpdateNotificationSettingsParams`. The API withdrew the SMS switch: it no longer
sends it, so the property reads `null`, and it ignores it in an update, which
succeeds and changes nothing. Both are removed in the next major.

## `retrieve`

```php
public function retrieve(?Cancellation $cancellation = null): NotificationSettings
```

`GET /api/v1/configurations/notifications/`. The first read creates the
switch, on, so it never answers 404.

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

`PATCH /api/v1/configurations/notifications/`. Only what you set is sent.

```php
use Suqo\Params\UpdateNotificationSettingsParams;

$shop = $suqo->withAccount('usr_8c1d2e3f4');

$shop->notificationSettings->update(new UpdateNotificationSettingsParams(
    buyerEmailNotificationsEnabled: false,
));
```

**Returns** the settings after the change.
