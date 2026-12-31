<?php

declare(strict_types=1);

/** @var \Suqo\Model\Subscription|null $subscription */
/** @var \Suqo\Exception\SuqoError|null $error */
/** @var string $id */
/** @var \Suqo\Model\PlanChangeQuote|null $quote */
/** @var bool|null $applied */
/** @var array<string, mixed>|null $sent */

$quote ??= null;
$applied ??= false;
$sent ??= null;

$status = $subscription?->status;
$statusLabel = $status instanceof \Suqo\Model\SubscriptionStatus ? $status->value : (string) $status;
?>
<h1>Subscription</h1>
<p class="lede"><code><?= e($id) ?></code></p>

<?php require __DIR__ . '/_error.php'; ?>

<?php if ($subscription !== null) { ?>
    <div class="panel">
        <dl class="kv">
            <dt>status</dt><dd><?= e($statusLabel) ?></dd>
            <dt>is_active</dt><dd><?= $subscription->isActive === null ? '—' : ($subscription->isActive ? 'true' : 'false') ?></dd>
            <dt>customer</dt><dd><?= e($subscription->customer?->fullName) ?> &lt;<?= e($subscription->customer?->email) ?>&gt;</dd>
            <dt>pbp_id</dt><dd><?= e($subscription->product?->pbpId) ?></dd>
            <dt>price</dt><dd><?= e($subscription->product?->price) ?> <?= e($subscription->product?->currency) ?></dd>
            <dt>current period</dt><dd><?= e($subscription->currentPeriodStart) ?> → <?= e($subscription->currentPeriodEnd) ?></dd>
            <dt>next billing</dt><dd><?= e($subscription->nextBillingCycle ?? '—') ?></dd>
            <dt>credit balance</dt><dd><?= e($subscription->creditBalance ?? '—') ?></dd>
        </dl>
    </div>

    <?php $scheduled = $subscription->scheduledChange; ?>
    <?php if ($scheduled !== null) { ?>
        <div class="panel">
            <h2 style="margin-top:0">Scheduled plan change <span class="muted">— <code>scheduledChange</code></span></h2>
            <dl class="kv">
                <dt>target</dt><dd><?= e($scheduled->pbpId ?? ($scheduled->custom === null ? '—' : sprintf('%s, %s every %d %s', $scheduled->custom->name, $scheduled->custom->amount, $scheduled->custom->intervalCount ?? 0, $scheduled->custom->intervalType))) ?></dd>
                <dt>switches at</dt><dd><?= e($scheduled->effectiveDate ?? '—') ?></dd>
                <dt>locked</dt><dd><?= $scheduled->locked ? 'true — a renewal was paid at the new price' : 'false' ?></dd>
            </dl>
            <form method="post" action="/subscriptions/scheduled-change/cancel" onsubmit="return confirm('Withdraw the scheduled plan change?')" style="width:auto;margin-top:12px">
                <?= csrfField() ?>
                <input type="hidden" name="subscription_id" value="<?= e($subscription->subscriptionId) ?>">
                <button class="ghost" type="submit">Withdraw — <code>cancelScheduledChange()</code></button>
            </form>
        </div>
    <?php } ?>

    <div class="panel">
        <h2 style="margin-top:0">Act on it</h2>
        <p class="muted" style="margin-top:0">Nothing here says whether it is recurring: match <code><?= e($subscription->product?->pbpId) ?></code> against <a href="/products">Products</a> and read that billing period's <code>interval_type</code>. A <code>one_time</code> purchase refuses all three of these with a 400.</p>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
            <form method="post" action="/subscriptions/cancel" onsubmit="return confirm('Cancel this subscription?')" style="width:auto">
                <?= csrfField() ?>
                <input type="hidden" name="subscription_id" value="<?= e($subscription->subscriptionId) ?>">
                <button class="ghost" type="submit">Cancel</button>
            </form>
            <form method="post" action="/subscriptions/resume" style="width:auto">
                <?= csrfField() ?>
                <input type="hidden" name="subscription_id" value="<?= e($subscription->subscriptionId) ?>">
                <button class="ghost" type="submit">Resume</button>
            </form>
            <form method="post" action="/subscriptions/renew" style="width:auto">
                <?= csrfField() ?>
                <input type="hidden" name="subscription_id" value="<?= e($subscription->subscriptionId) ?>">
                <button type="submit">Renew — open a checkout session</button>
            </form>
        </div>
    </div>

    <div class="panel">
        <h2 style="margin-top:0">Change plan <span class="muted">— <code>changePreview()</code>, then <code>change()</code></span></h2>
        <p class="muted" style="margin-top:0">Target one of your billing periods by <code>pbp_id</code>, <em>or</em> an inline price, never both. Preview costs nothing; apply moves the subscription. An upgrade answers with a <code>checkout_url</code> to collect the difference. With <code>next_billing_date</code> nothing is charged: the change is booked for the current expiry and shows above as a scheduled change. A plan that can't change, or an invalid field, answers 422.</p>
        <form method="post" action="/subscriptions/change">
            <?= csrfField() ?>
            <input type="hidden" name="subscription_id" value="<?= e($subscription->subscriptionId) ?>">
            <div class="row">
                <div><label for="pbp_id">pbp_id</label><input id="pbp_id" name="pbp_id" placeholder="pbp_…"></div>
                <div><label for="item_name">or inline: name</label><input id="item_name" name="item_name"></div>
                <div><label for="item_amount">amount <span class="muted">— a decimal string</span></label><input id="item_amount" name="item_amount" placeholder="1500.00"></div>
                <div>
                    <label for="item_interval_type">interval_type</label>
                    <select id="item_interval_type" name="item_interval_type">
                        <?php foreach (\Suqo\IntervalType::cases() as $case) { ?>
                            <option value="<?= e($case->value) ?>" <?= $case->value === 'month' ? 'selected' : '' ?>><?= e($case->value) ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div><label for="item_interval_count">interval_count</label><input id="item_interval_count" name="item_interval_count" value="1"></div>
                <div>
                    <label for="proration_mode">proration_mode <span class="muted">— <code>withProrationMode()</code></span></label>
                    <select id="proration_mode" name="proration_mode">
                        <option value="">(unset — prorate now)</option>
                        <?php foreach (\Suqo\ProrationMode::cases() as $case) { ?>
                            <option value="<?= e($case->value) ?>"><?= e($case->value) ?></option>
                        <?php } ?>
                    </select>
                </div>
            </div>
            <div class="actions">
                <button class="ghost" type="submit" name="action" value="preview">Preview</button>
                <button type="submit" name="action" value="apply" onclick="return confirm('Apply this plan change?')">Apply</button>
            </div>
        </form>
    </div>

    <?php if ($quote !== null) { ?>
        <div class="panel" style="border-color: var(--ok)">
            <h2 style="margin-top:0"><?= $applied ? 'Applied' : 'Preview' ?> <span class="pill"><?= e($quote->type) ?></span></h2>
            <dl class="kv">
                <dt>basis</dt><dd><?= e($quote->basis) ?></dd>
                <dt>daily rate</dt><dd><?= e($quote->currentDailyRate) ?> → <?= e($quote->newDailyRate) ?></dd>
                <dt>remaining days</dt><dd><?= e($quote->remainingDays === null ? '—' : (string) $quote->remainingDays) ?></dd>
                <dt>amount due</dt><dd><?= e($quote->amountDue === null ? '—' : (string) $quote->amountDue) ?></dd>
                <dt>days added</dt><dd><?= e($quote->daysAdded === null ? '—' : (string) $quote->daysAdded) ?></dd>
                <dt>new expiry</dt><dd><?= e($quote->newExpiryDate ?? '—') ?></dd>
                <dt>proration mode</dt><dd><?= e($quote->prorationMode ?? '—') ?></dd>
                <dt>plans</dt><dd><?= e($quote->currentPlan?->name ?? '—') ?><?= $quote->currentPlan?->planName === null ? '' : ' · ' . e($quote->currentPlan->planName) ?> (<?= e($quote->currentPlan?->price === null ? '—' : (string) $quote->currentPlan->price) ?>) → <?= e($quote->newPlan?->name ?? '—') ?><?= $quote->newPlan?->planName === null ? '' : ' · ' . e($quote->newPlan->planName) ?> (<?= e($quote->newPlan?->price === null ? '—' : (string) $quote->newPlan->price) ?>)</dd>
                <dt>credit added</dt><dd><?= e($quote->creditAdded ?? '—') ?></dd>
                <dt>effective</dt><dd><?= e($quote->effectiveDate ?? '— (when paid)') ?></dd>
                <dt>renewal amount</dt><dd><?= e($quote->renewalAmount === null ? '—' : (string) $quote->renewalAmount) ?></dd>
                <?php if ($applied) { ?>
                    <dt>session reason</dt><dd><?= e($quote->reason ?? '— (no session)') ?></dd>
                <?php } ?>
                <?php if ($quote->checkoutUrl !== null) { ?>
                    <dt>checkout</dt><dd><a href="<?= e($quote->checkoutUrl) ?>"><?= e($quote->checkoutUrl) ?></a></dd>
                <?php } ?>
            </dl>
            <h2>Body sent</h2>
            <pre><?= e(json($sent)) ?></pre>
        </div>
    <?php } ?>

    <h2>Raw <span class="muted">— still says <code>client</code></span></h2>
    <pre><?= e(json($subscription->toArray())) ?></pre>
<?php } ?>

<p><a href="/subscriptions">← back to the list</a></p>
