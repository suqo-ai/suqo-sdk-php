<?php

declare(strict_types=1);

/** @var \Suqo\Model\NotificationSettings|null $settings */
/** @var \Suqo\Exception\SuqoError|null $error */

$account = actingAccount();
?>
<h1>Notifications</h1>
<p class="lede">Whether buyers of the sub-seller you act for get email and SMS notices from your integration — <code>notificationSettings-&gt;read()</code> / <code>update()</code>. One pair per (your account, sub-seller), both on until changed. The sub-seller's own switch is on its dashboard, not here.</p>

<?php if ($account === null) { ?>
    <div class="panel muted">These settings only exist while acting as a sub-seller: without the <code>Suqo-Account</code> header the API answers 400. Pick one to act as on <a href="/sub-sellers">Sub-sellers</a>.</div>
<?php } else { ?>
    <?php require __DIR__ . '/_error.php'; ?>

    <?php if ($settings !== null) { ?>
        <div class="panel">
            <form method="post" action="/notifications">
                <?= csrfField() ?>
                <p style="margin-top:0">For <code><?= e($account) ?></code>:</p>
                <label style="display:flex;gap:8px;align-items:center;font-size:14px;color:inherit">
                    <input type="checkbox" name="buyer_email" value="1" style="width:auto" <?= $settings->buyerEmailNotificationsEnabled ? 'checked' : '' ?>>
                    buyer_email_notifications_enabled
                </label>
                <label style="display:flex;gap:8px;align-items:center;font-size:14px;color:inherit;margin-top:8px">
                    <input type="checkbox" name="buyer_sms" value="1" style="width:auto" <?= $settings->buyerSmsNotificationsEnabled ? 'checked' : '' ?>>
                    buyer_sms_notifications_enabled
                </label>
                <div class="actions" style="margin-top:14px"><button type="submit">Save</button></div>
            </form>
        </div>

        <h2>Raw</h2>
        <pre><?= e(json($settings->toArray())) ?></pre>
    <?php } ?>
<?php } ?>
