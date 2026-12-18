<?php

declare(strict_types=1);

/**
 * Show the account a request runs as, with the details it was registered
 * with: your own, or — given a sub-seller's usr_… id — that sub-seller's.
 *
 * SUQO_API_KEY=su_test_key_… php examples/show_account.php
 * SUQO_API_KEY=su_test_key_… php examples/show_account.php usr_8c1d2e3f4
 */

require __DIR__ . '/../vendor/autoload.php';

use Suqo\Exception\SuqoError;
use Suqo\SuqoClient;

$subSellerId = $argv[1] ?? null;

if ($subSellerId !== null && !str_starts_with($subSellerId, 'usr_')) {
    fwrite(STDERR, "usage: php examples/show_account.php [usr_…]\n");
    exit(2);
}

try {
    $suqo = new SuqoClient();

    // accountDetails, not account: $suqo->account already reads the bound id.
    $account = ($subSellerId === null ? $suqo : $suqo->withAccount($subSellerId))->accountDetails->retrieve();

    echo 'id       ', $account->id ?? '-', PHP_EOL;
    echo 'business ', $account->legalBusinessName ?? '-', PHP_EOL;
    echo 'email    ', $account->email ?? '-', PHP_EOL;
    echo 'phone    ', $account->phone ?? '-', PHP_EOL;
    echo 'contact  ', $account->contactPersonName ?? '-', PHP_EOL;
    echo 'address  ', $account->businessAddress ?? '-', PHP_EOL;
    echo 'tax doc  ', $account->taxDocumentType ?? '-', ' ', $account->number ?? '', PHP_EOL;
    // Works whatever the KYC status, so a rejected sub-seller can read why.
    echo 'kyc      ', $account->kyc?->status ?? '-', PHP_EOL;

    if ($account->kyc?->rejectionReason !== null) {
        echo '  rejected: ', $account->kyc->rejectionReason, PHP_EOL;
    }

    // A signed link that expires: fetch the account again rather than storing it.
    echo 'document ', $account->registrationDocument?->fileName ?? '-', PHP_EOL;
} catch (SuqoError $e) {
    fwrite(STDERR, sprintf(
        "suqo error %d (request %s): %s\n",
        $e->status,
        $e->requestId,
        $e->getMessage(),
    ));
    exit(1);
}
