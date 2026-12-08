<?php

declare(strict_types=1);

/** @var \Suqo\Model\Page<\Suqo\Model\Payout>|null $pageObject */
/** @var \Suqo\Model\Payout|null $detail */
/** @var \Suqo\Exception\SuqoError|null $error */
/** @var int $page */
?>
<h1>Payouts</h1>
<p class="lede">A payout moves everything currently due to your verified <a href="/bank-accounts">bank account</a>, less gateway fees, the platform fee and unbilled SMS usage. Amounts are decimal strings at up to three places.</p>

<?php require __DIR__ . '/_error.php'; ?>

<div class="panel">
    <h2 style="margin-top:0">Request one <span class="muted">— <code>payouts-&gt;create()</code>, no body</span></h2>
    <p class="muted" style="margin-top:0">Only one can be pending at a time, so a repeat answers 400 instead of paying twice. The refusal carries a <code>code</code>: <code>pending_payout_request_exists</code>, <code>bank_account_not_verified</code>, <code>no_transactions_due</code>, …</p>
    <form method="post" action="/payouts" onsubmit="return confirm('Request a payout of everything due?')">
        <?= csrfField() ?>
        <div class="actions"><button type="submit">Request payout</button></div>
    </form>
</div>

<div class="panel">
    <h2 style="margin-top:0">Read one <span class="muted">— <code>payouts-&gt;read()</code></span></h2>
    <form class="inline" method="get" action="/payouts">
        <div><label for="id">payout id</label><input id="id" name="id" placeholder="PYT-…" value="<?= e($detail?->payoutId) ?>"></div>
        <button type="submit">Read</button>
    </form>
    <?php if ($detail !== null) { ?>
        <pre style="margin-top:12px"><?= e(json($detail->toArray())) ?></pre>
    <?php } ?>
</div>

<?php if ($pageObject !== null) { ?>
    <p class="muted"><?= (int) $pageObject->count ?> total — <code>payouts-&gt;list()</code>, newest first.</p>
    <div class="scroll">
        <table>
            <tr><th>payout id</th><th>status</th><th>amount</th><th>fees</th><th>sms</th><th>net</th><th>requested</th><th>paid</th></tr>
            <?php foreach ($pageObject->results as $payout) { ?>
                <tr>
                    <td class="num"><a href="/payouts?id=<?= e(urlencode((string) $payout->payoutId)) ?>"><?= e($payout->payoutId) ?></a></td>
                    <td><span class="pill"><?= e($payout->status) ?></span></td>
                    <td class="num"><?= e($payout->amount) ?></td>
                    <td class="num"><?= e($payout->providerCharge) ?> + <?= e($payout->suqoPlatformFee) ?></td>
                    <td class="num"><?= e($payout->smsCharge) ?></td>
                    <td class="num"><?= e($payout->netAmount) ?></td>
                    <td class="muted"><?= e($payout->requestedDate) ?></td>
                    <td class="muted"><?= e($payout->paidDate ?? '—') ?></td>
                </tr>
            <?php } ?>
        </table>
    </div>
    <?php if ($pageObject->results === []) { ?>
        <p class="muted">No payouts on this account yet.</p>
    <?php } ?>
    <div class="pager">
        <?php if ($pageObject->previous !== null && $page > 1) { ?><a href="/payouts?page=<?= $page - 1 ?>">← previous</a><?php } ?>
        <span class="muted">page <?= $page ?></span>
        <?php if ($pageObject->next !== null) { ?><a href="/payouts?page=<?= $page + 1 ?>">next →</a><?php } ?>
    </div>
<?php } ?>
