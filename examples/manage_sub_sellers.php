<?php

declare(strict_types=1);

/**
 * Manage the businesses your account acts for.
 *
 * With no argument, lists your sub-sellers and their KYC state.
 * With an email, asks that business (already on SUQO) for consent; a code goes
 * to its registered email. With that consent id and the code the business
 * gives you, adds it. With a usr_… id, acts as that sub-seller: lists its
 * customers.
 *
 * SUQO_API_KEY=su_test_key_… php examples/manage_sub_sellers.php
 * SUQO_API_KEY=su_test_key_… php examples/manage_sub_sellers.php tea@example.com
 * SUQO_API_KEY=su_test_key_… php examples/manage_sub_sellers.php csn_… 482913
 * SUQO_API_KEY=su_test_key_… php examples/manage_sub_sellers.php usr_8c1d2e3f4
 *
 * Registering a new business sends its KYC documents; see
 * docs/sub-sellers.md#register.
 */

require __DIR__ . '/../vendor/autoload.php';

use Suqo\Exception\SuqoError;
use Suqo\SuqoClient;

$suqo = new SuqoClient();
$first = $argv[1] ?? null;
$second = $argv[2] ?? null;

try {
    if ($first === null) {
        foreach ($suqo->subSellers->autoPaging() as $sub) {
            printf(
                "%s  %-28s  %s\n",
                $sub->id ?? '-',
                $sub->legalBusinessName ?? $sub->email ?? '-',
                $sub->kyc?->status ?? '-',
            );

            // Plain text, set only while the KYC is rejected.
            if ($sub->kyc?->rejectionReason !== null) {
                echo '    rejected: ', $sub->kyc->rejectionReason, PHP_EOL;
            }
        }
    } elseif (str_contains($first, '@')) {
        // The same answer whether or not the email belongs to a business.
        $consent = $suqo->subSellers->requestConsent($first);

        echo $consent->detail, PHP_EOL, 'consent id: ', $consent->consentId, PHP_EOL;
    } elseif ($second !== null) {
        $sub = $suqo->subSellers->verifyConsent($first, $second);

        echo 'now acting for ', $sub->id, ' ', $sub->legalBusinessName ?? '', PHP_EOL;
    } else {
        // Every request from $shop carries the Suqo-Account header. $suqo is
        // unchanged and still acts as your own account.
        $shop = $suqo->withAccount($first);

        foreach ($shop->customers->autoPaging() as $customer) {
            echo $customer->id, ' ', $customer->buyerEmail ?? '-', PHP_EOL;
        }
    }
} catch (SuqoError $e) {
    fwrite(STDERR, sprintf(
        "suqo error %d (request %s): %s\n",
        $e->status,
        $e->requestId,
        $e->getMessage(),
    ));
    exit(1);
}
