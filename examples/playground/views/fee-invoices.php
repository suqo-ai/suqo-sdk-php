<?php

declare(strict_types=1);

/** @var \Suqo\Model\Page<\Suqo\Model\FeeInvoice>|null $pageObject */
/** @var \Suqo\Exception\SuqoError|null $error */
/** @var int $page */
?>
<h1>Fee invoices</h1>
<p class="lede">The fee invoices you issued to your sub-sellers, and SUQO's invoices on your links — <code>feeInvoices-&gt;list()</code>, newest period first. Always your own account's: the SDK refuses this call on a <code>withAccount()</code> client, so it runs without the <code>Suqo-Account</code> header even while you act for a sub-seller. Amounts are decimal strings at up to three places.</p>

<?php require __DIR__ . '/_error.php'; ?>

<?php if ($pageObject !== null) { ?>
    <p class="muted"><?= (int) $pageObject->count ?> total.</p>
    <div class="scroll">
        <table>
            <tr><th>number</th><th>period</th><th>status</th><th>issuer</th><th>payer</th><th>mode</th><th>amount</th><th>paid</th><th>paid at</th></tr>
            <?php foreach ($pageObject->results as $invoice) { ?>
                <tr>
                    <td class="num"><?= e($invoice->number) ?></td>
                    <td class="muted"><?= e($invoice->period) ?></td>
                    <td><span class="pill"><?= e($invoice->status) ?></span></td>
                    <td class="num"><?= e($invoice->issuer) ?></td>
                    <td class="num"><?= e($invoice->payer) ?></td>
                    <td><?= e($invoice->mode) ?></td>
                    <td class="num"><?= e($invoice->amount) ?></td>
                    <td class="num"><?= e($invoice->paidAmount) ?></td>
                    <td class="muted"><?= e($invoice->paidAt ?? '—') ?></td>
                </tr>
            <?php } ?>
        </table>
    </div>
    <?php if ($pageObject->results === []) { ?>
        <p class="muted">No fee invoices yet.</p>
    <?php } ?>
    <div class="pager">
        <?php if ($pageObject->previous !== null && $page > 1) { ?><a href="/fee-invoices?page=<?= $page - 1 ?>">← previous</a><?php } ?>
        <span class="muted">page <?= $page ?></span>
        <?php if ($pageObject->next !== null) { ?><a href="/fee-invoices?page=<?= $page + 1 ?>">next →</a><?php } ?>
    </div>
<?php } ?>
