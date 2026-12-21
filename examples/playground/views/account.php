<?php

declare(strict_types=1);

/** @var \Suqo\Model\AccountDetails|null $account */
/** @var \Suqo\Exception\SuqoError|null $error */

$acting = actingAccount();
?>
<h1>Account</h1>
<p class="lede">The account this session runs as, with the details it was registered with — <code>accountDetails-&gt;retrieve()</code>. <?= $acting === null ? 'Your own account.' : 'The sub-seller <code>' . e($acting) . '</code>, through the <code>Suqo-Account</code> header.' ?></p>

<?php require __DIR__ . '/_error.php'; ?>

<?php if ($account !== null) { ?>
    <div class="panel">
        <dl class="kv">
            <dt>id</dt><dd><?= e($account->id) ?></dd>
            <dt>legal business name</dt><dd><?= e($account->legalBusinessName ?? '—') ?></dd>
            <dt>email</dt><dd><?= e($account->email ?? '—') ?></dd>
            <dt>phone</dt><dd><?= e($account->phone ?? '—') ?></dd>
            <dt>contact person</dt><dd><?= e($account->contactPersonName ?? '—') ?></dd>
            <dt>business address</dt><dd><?= e($account->businessAddress ?? '—') ?></dd>
            <dt>tax document</dt><dd><?= e($account->taxDocumentType ?? '—') ?> <?= e($account->number ?? '') ?></dd>
            <dt>kyc</dt><dd><?= e($account->kyc?->status ?? '—') ?><?= $account->kyc?->rejectionReason !== null ? ' — ' . e($account->kyc->rejectionReason) : '' ?></dd>
            <dt>business logo</dt><dd><?= $account->businessLogo === null ? '—' : '<a href="' . e($account->businessLogo) . '">' . e($account->businessLogo) . '</a>' ?></dd>
            <dt>registration document</dt><dd><?= $account->registrationDocument === null ? '—' : '<a href="' . e($account->registrationDocument->url) . '">' . e($account->registrationDocument->fileName) . '</a> <span class="muted">(signed link, expires)</span>' ?></dd>
            <dt>created</dt><dd><?= e($account->createdAt ?? '—') ?></dd>
        </dl>
    </div>

    <h2>Raw</h2>
    <pre><?= e(json($account->toArray())) ?></pre>
<?php } ?>

<p class="muted">Works whatever the KYC status, so a rejected sub-seller can read why. Act as one on <a href="/sub-sellers">Sub-sellers</a> to read its account instead.</p>
