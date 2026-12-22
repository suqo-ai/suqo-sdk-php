<?php

declare(strict_types=1);

/** @var list<\Suqo\Model\PaymentMethod> $methods */
/** @var \Suqo\Exception\SuqoError|null $error */

$flag = static fn (?bool $value): string => $value === null ? '—' : ($value ? 'yes' : 'no');
?>
<h1>BYOP</h1>
<p class="lede">Bring your own payment: a payment method collects into your own gateway account rather than SUQO's. SUQO switches an account to BYOP; until then the writes answer 403.</p>

<?php require __DIR__ . '/_error.php'; ?>

<?php if ($methods !== []) { ?>
    <div class="panel scroll">
        <table>
            <tr><th>payment type</th><th>payment_type_id</th><th>active</th><th>fee</th><th>configured</th><th>verified</th></tr>
            <?php foreach ($methods as $method) { ?>
                <tr>
                    <td><?= e($method->alias ?? $method->paymentType) ?> <span class="muted"><?= e($method->paymentType) ?></span></td>
                    <td class="num"><?= e($method->paymentTypeId) ?></td>
                    <td><?= $flag($method->isActive) ?></td>
                    <td class="num"><?= e($method->fee ?? '—') ?></td>
                    <td><?= $flag($method->isConfigured) ?></td>
                    <td><?= $flag($method->isVerified) ?></td>
                </tr>
            <?php } ?>
        </table>
    </div>
<?php } elseif ($error === null) { ?>
    <div class="panel muted">No payment methods on this account.</div>
<?php } ?>

<?php
$options = static function () use ($methods): string {
    $html = '';

    foreach ($methods as $method) {
        $html .= '<option value="' . e($method->paymentTypeId) . '">' . e(($method->alias ?? $method->paymentType) . ' — ' . $method->paymentTypeId) . '</option>';
    }

    return $html;
};
?>

<h2>Turn a method on or off <span class="muted">— <code>byop-&gt;updatePaymentMethod()</code></span></h2>
<div class="panel">
    <form method="post" action="/byop/status">
        <?= csrfField() ?>
        <div class="row">
            <div><label for="s_type">payment method</label><select id="s_type" name="payment_type_id"><?= $options() ?></select></div>
            <div><label for="is_active">is_active</label><select id="is_active" name="is_active"><option value="true">true — on at checkout</option><option value="false">false — off</option></select></div>
        </div>
        <div class="actions"><button type="submit">Update</button></div>
    </form>
    <p class="muted" style="margin-bottom:0">Refused before the method's credentials are saved, or when it would leave no method on once you have a verified one. Reordering stays on the dashboard.</p>
</div>

<h2>Gateway credentials <span class="muted">— <code>byop-&gt;updateCredentials()</code></span></h2>
<div class="panel">
    <form method="post" action="/byop/credentials">
        <?= csrfField() ?>
        <div class="row">
            <div><label for="c_type">payment method</label><select id="c_type" name="payment_type_id"><?= $options() ?></select></div>
        </div>
        <label for="fields">fields <span class="muted">— the gateway's full set, under wire names, as a JSON object. Never returned.</span></label>
        <textarea id="fields" name="fields" placeholder='{"product_code": "EPAYTEST", "merchant_secret": "…"}'></textarea>
        <div class="actions"><button type="submit">Save credentials</button></div>
    </form>
    <p class="muted" style="margin-bottom:0">They are checked against the gateway in the background: reload and read <code>verified</code> above.</p>
</div>

<h2>Processing fee <span class="muted">— <code>byop-&gt;updateFee()</code></span></h2>
<div class="panel">
    <form method="post" action="/byop/fee">
        <?= csrfField() ?>
        <div class="row">
            <div><label for="f_type">payment method</label><select id="f_type" name="payment_type_id"><?= $options() ?></select></div>
            <div><label for="processing_fee">processing_fee <span class="muted">— percent; blank clears it</span></label><input id="processing_fee" name="processing_fee" placeholder="1.75"></div>
        </div>
        <div class="actions"><button type="submit">Set fee</button></div>
    </form>
    <p class="muted" style="margin-bottom:0">Refused for Khalti and NPS, which report their own fee on each payment.</p>
</div>
