<?php

declare(strict_types=1);

/** @var list<\Suqo\Model\SubSeller> $subs */
/** @var \Suqo\Exception\SuqoError|null $error */

$pendingConsent = $_SESSION['suqo_consent'] ?? null;
$pendingConsent = is_string($pendingConsent) ? $pendingConsent : '';

$kycFields = static function (bool $required): string {
    $req = $required ? ' required' : '';
    // The tax document is optional on both forms: registering without it leaves
    // the KYC at KYC_INCOMPLETE, and a resubmission sends only what is set.
    $blank = $required ? '<option value="">none yet</option>' : '<option value="">unchanged</option>';

    return <<<HTML
        <div class="row">
            <div><label>legal_business_name</label><input name="legal_business_name"{$req}></div>
            <div><label>contact_person_name</label><input name="contact_person_name"{$req}></div>
            <div><label>business_address</label><input name="business_address"{$req}></div>
            <div>
                <label>tax_document_type</label>
                <select name="tax_document_type">
                    {$blank}
                    <option value="pan">pan</option>
                    <option value="vat">vat</option>
                </select>
            </div>
            <div><label>number <span class="muted">— at least 9 characters; required with a tax document type</span></label><input name="number"></div>
        </div>
        <div class="row">
            <div><label>registration_document <span class="muted">— PDF, PNG, JPG or WEBP</span></label><input type="file" name="registration_document" accept=".pdf,.png,.jpg,.jpeg,.webp"{$req}></div>
            <div><label>business_logo <span class="muted">— optional</span></label><input type="file" name="business_logo" accept=".png,.jpg,.jpeg,.webp"></div>
        </div>
        HTML;
};
?>
<h1>Sub-sellers</h1>
<p class="lede">The businesses your account acts for. These calls always run as the key's own account: the SDK refuses them on a <code>withAccount()</code> client, so the playground drops the account here even while you act as one.</p>

<?php require __DIR__ . '/_error.php'; ?>

<?php if ($subs !== []) { ?>
    <div class="panel scroll">
        <table>
            <tr><th>id</th><th>business</th><th>email</th><th>kyc</th><th>created</th><th></th></tr>
            <?php foreach ($subs as $sub) { ?>
                <tr>
                    <td class="num"><?= e($sub->id) ?></td>
                    <td><?= e($sub->legalBusinessName ?? '—') ?></td>
                    <td><?= e($sub->email) ?></td>
                    <td>
                        <span class="pill"><?= e($sub->kyc?->status ?? '—') ?></span>
                        <?php if ($sub->kyc?->rejectionReason !== null) { ?>
                            <div class="muted" style="font-size:12px">rejected: <?= e($sub->kyc->rejectionReason) ?></div>
                        <?php } ?>
                    </td>
                    <td class="muted"><?= e($sub->createdAt) ?></td>
                    <td>
                        <?php if (actingAccount() === $sub->id) { ?>
                            <span class="muted">acting</span>
                        <?php } else { ?>
                            <form method="post" action="/act">
                                <?= csrfField() ?>
                                <input type="hidden" name="account" value="<?= e($sub->id) ?>">
                                <button class="ghost" type="submit" title="SuqoClient::withAccount()">Act as</button>
                            </form>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
        </table>
    </div>

    <h2>First record, raw</h2>
    <pre><?= e(json($subs[0]->toArray())) ?></pre>
<?php } elseif ($error === null) { ?>
    <div class="panel muted">No sub-sellers yet. Register one, or ask a business already on SUQO for consent.</div>
<?php } ?>

<h2>Act as one <span class="muted">— <code>$suqo-&gt;withAccount('usr_…')</code></span></h2>
<div class="panel">
    <form class="inline" method="post" action="/act">
        <?= csrfField() ?>
        <div><label for="account">sub-seller id</label><input id="account" name="account" placeholder="usr_…" value="<?= e(actingAccount()) ?>"></div>
        <button type="submit">Act as</button>
    </form>
    <p class="muted" style="margin-bottom:0">Every other page then sends the <code>Suqo-Account</code> header: customers, subscriptions, checkout sessions, webhooks, payouts and bank accounts are the ones you keep for that business. An id that isn't one of your active sub-sellers answers 403.</p>
</div>

<h2>Register a business <span class="muted">— <code>subSellers-&gt;register()</code>, multipart</span></h2>
<div class="panel">
    <form method="post" action="/sub-sellers/register" enctype="multipart/form-data">
        <?= csrfField() ?>
        <div class="row">
            <div><label for="r_email">email</label><input id="r_email" name="email" type="email" required></div>
            <div><label for="r_phone">phone <span class="muted">— optional, Nepali mobile</span></label><input id="r_phone" name="phone"></div>
        </div>
        <?= $kycFields(true) ?>
        <div class="actions"><button type="submit">Register</button></div>
    </form>
    <p class="muted" style="margin-bottom:0">With a tax document it starts at <code>KYC_VERIFICATION_PENDING</code> (without one, <code>KYC_INCOMPLETE</code> until a resubmission completes it), and its billing endpoints are blocked until SUQO approves it. If the email is already on SUQO, nothing is created: the result is <code>consent_requested</code> with a consent id (the API answers 202), and the business gets a code.</p>
</div>

<h2>Add a business already on SUQO <span class="muted">— <code>requestConsent()</code>, then <code>verifyConsent()</code></span></h2>
<div class="panel">
    <form class="inline" method="post" action="/sub-sellers/consent">
        <?= csrfField() ?>
        <div><label for="c_email">email</label><input id="c_email" name="email" type="email" required></div>
        <button type="submit">Ask for consent</button>
    </form>
    <p class="muted">The answer is the same whether or not the email belongs to a business. The code goes to its registered email; the business gives it to you.</p>
    <form class="inline" method="post" action="/sub-sellers/verify">
        <?= csrfField() ?>
        <div><label for="consent_id">consent id</label><input id="consent_id" name="consent_id" required value="<?= e($pendingConsent) ?>"></div>
        <div><label for="v_code">code</label><input id="v_code" name="code" required></div>
        <button type="submit">Verify</button>
    </form>
    <p class="muted" style="margin-bottom:0">5 wrong tries and 10 minutes per consent. Every failure is the same 400.</p>
</div>

<h2>Your MDR <span class="muted">— <code>subSellers-&gt;retrieveMdr()</code> / <code>updateMdr()</code></span></h2>
<div class="panel">
    <form method="post" action="/sub-sellers/mdr">
        <?= csrfField() ?>
        <div class="row">
            <div><label for="mdr_id">sub-seller id</label><input id="mdr_id" name="sub_seller_id" required placeholder="usr_…"></div>
            <div>
                <label for="mdr_type">mdr_type</label>
                <select id="mdr_type" name="mdr_type">
                    <option value="">(leave as is)</option>
                    <option value="percent">percent</option>
                    <option value="fixed">fixed</option>
                </select>
            </div>
            <div><label for="mdr_value">mdr_value <span class="muted">— a decimal string</span></label><input id="mdr_value" name="mdr_value" placeholder="2.50"></div>
        </div>
        <div class="actions">
            <button class="ghost" type="submit" name="action" value="read">Read</button>
            <button type="submit" name="action" value="update">Set</button>
            <button class="ghost" type="submit" name="action" value="clear">Clear</button>
        </div>
    </form>
    <p class="muted" style="margin-bottom:0">Your MDR (merchant discount rate) on that sub-seller's BYOP payments. A <code>PATCH</code>: a blank field is left out, and the saved MDR needs both set or both cleared. The type can differ from its SUQO fee's, and a percent is at most 100. Changing the type doesn't convert the value, so send both. Needs a verified KYC on your account.</p>
</div>

<h2>Resubmit KYC <span class="muted">— <code>subSellers-&gt;resubmitKyc()</code>, multipart</span></h2>
<div class="panel">
    <form method="post" action="/sub-sellers/kyc" enctype="multipart/form-data">
        <?= csrfField() ?>
        <div class="row">
            <div><label for="k_id">sub-seller id</label><input id="k_id" name="sub_seller_id" required placeholder="usr_…"></div>
        </div>
        <?= $kycFields(false) ?>
        <div class="actions"><button type="submit">Resubmit</button></div>
    </form>
    <p class="muted" style="margin-bottom:0">Only what you fill in is sent, and at least one field is required. It works while the KYC is <code>KYC_RE_VERIFICATION</code> or <code>KYC_INCOMPLETE</code>, then moves it to <code>KYC_VERIFICATION_PENDING</code>. From then on only you get its KYC notices; its other parents get none.</p>
</div>
