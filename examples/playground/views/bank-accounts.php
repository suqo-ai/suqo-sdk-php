<?php

declare(strict_types=1);

/** @var list<\Suqo\Model\BankAccount> $accounts */
/** @var \Suqo\Model\BankAccount|null $detail */
/** @var \Suqo\Exception\SuqoError|null $error */
?>
<h1>Bank accounts</h1>
<p class="lede">The account <a href="/payouts">payouts</a> are paid to. It starts unverified: send its code, then verify with the 6-digit code emailed to the seller. Every edit needs a fresh code. <code>id</code> is a <code>bnkac_…</code> string, and the list is unpaginated.</p>

<?php require __DIR__ . '/_error.php'; ?>

<?php if ($accounts !== []) { ?>
    <div class="panel scroll">
        <table>
            <tr><th>id</th><th>bank</th><th>account name</th><th>number</th><th>branch</th><th>verified</th><th></th></tr>
            <?php foreach ($accounts as $account) { ?>
                <tr>
                    <td class="num"><a href="/bank-accounts?id=<?= e(urlencode((string) $account->id)) ?>"><?= e((string) $account->id) ?></a></td>
                    <td><?= e($account->bankName) ?></td>
                    <td><?= e($account->accountName) ?></td>
                    <td class="num"><?= e($account->accountNumberMasked) ?></td>
                    <td><?= e($account->branch) ?></td>
                    <td class="muted"><?= e($account->verifiedAt ?? 'no') ?></td>
                    <td>
                        <div style="display:flex;gap:6px">
                            <form method="post" action="/bank-accounts/otp">
                                <?= csrfField() ?>
                                <input type="hidden" name="account_id" value="<?= e((string) $account->id) ?>">
                                <button class="ghost" type="submit">Send code</button>
                            </form>
                            <form method="post" action="/bank-accounts/delete" onsubmit="return confirm('Delete this bank account?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="account_id" value="<?= e((string) $account->id) ?>">
                                <button class="ghost" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php } ?>
        </table>
    </div>
<?php } elseif ($error === null) { ?>
    <div class="panel muted">No bank account on this account yet.</div>
<?php } ?>

<?php if ($detail !== null) { ?>
    <h2>Account <?= e((string) $detail->id) ?> <span class="muted">— <code>bankAccounts-&gt;read()</code></span></h2>
    <pre><?= e(json($detail->toArray())) ?></pre>
<?php } ?>

<h2>Add one <span class="muted">— <code>bankAccounts-&gt;create()</code></span></h2>
<div class="panel">
    <form method="post" action="/bank-accounts">
        <?= csrfField() ?>
        <div class="row">
            <div><label for="bank_name">bank_name</label><input id="bank_name" name="bank_name" required placeholder="Nabil Bank"></div>
            <div><label for="account_name">account_name</label><input id="account_name" name="account_name" required></div>
            <div><label for="account_number">account_number <span class="muted">— 7–21 letters and digits</span></label><input id="account_number" name="account_number" required></div>
            <div><label for="branch">branch</label><input id="branch" name="branch" required></div>
        </div>
        <div class="actions"><button type="submit">Add</button></div>
    </form>
</div>

<h2>Verify or edit <span class="muted">— <code>bankAccounts-&gt;update()</code></span></h2>
<div class="panel">
    <form method="post" action="/bank-accounts/update">
        <?= csrfField() ?>
        <div class="row">
            <div><label for="u_account_id">account id</label><input id="u_account_id" name="account_id" required value="<?= e($detail?->id ?? '') ?>"></div>
            <div><label for="code">code <span class="muted">— from the email</span></label><input id="code" name="code" required inputmode="numeric"></div>
        </div>
        <p class="muted">Optional edits — only what you fill in is sent beside the code.</p>
        <div class="row">
            <div><label for="u_bank_name">bank_name</label><input id="u_bank_name" name="bank_name"></div>
            <div><label for="u_account_name">account_name</label><input id="u_account_name" name="account_name"></div>
            <div><label for="u_account_number">account_number</label><input id="u_account_number" name="account_number"></div>
            <div><label for="u_branch">branch</label><input id="u_branch" name="branch"></div>
        </div>
        <div class="actions"><button type="submit">Verify</button></div>
    </form>
</div>
