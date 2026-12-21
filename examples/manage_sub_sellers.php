<?php

declare(strict_types=1);

/**
 * Manage the businesses your account acts for. One subcommand per route:
 *
 *   list                                   every sub-seller and its KYC state
 *   register <email> <document> <legal name> <contact> <address> [<pan|vat> <number>]
 *                                          create a business and submit its KYC; without the
 *                                          tax document it stays KYC_INCOMPLETE
 *   consent <email>                        ask a business already on SUQO for consent
 *   verify <consent_id> <code>             add it with the code it gave you
 *   resubmit-kyc <usr_id> <document>       send its KYC document again after a rejection
 *   act <usr_id>                           act as it: list its customers
 *   mdr <usr_id>                           your MDR on its BYOP payments
 *   set-mdr <usr_id> [<percent|fixed>] <value>
 *                                          set that MDR; the type must match its SUQO fee type.
 *                                          Without a type only the value changes (a PATCH)
 *   clear-mdr <usr_id>                     remove the MDR
 *
 * <document> is a path to a PDF, PNG, JPG or WEBP.
 *
 * SUQO_API_KEY=su_test_key_… php examples/manage_sub_sellers.php list
 * SUQO_API_KEY=su_test_key_… php examples/manage_sub_sellers.php register \
 *     tea@example.com ./pan.pdf "Himalayan Tea Pvt. Ltd." "Sita Sharma" "Ilam, Koshi" pan 123456789
 * SUQO_API_KEY=su_test_key_… php examples/manage_sub_sellers.php consent tea@example.com
 * SUQO_API_KEY=su_test_key_… php examples/manage_sub_sellers.php verify con_… 482913
 * SUQO_API_KEY=su_test_key_… php examples/manage_sub_sellers.php resubmit-kyc usr_8c1d2e3f4 ./pan-clear.pdf
 * SUQO_API_KEY=su_test_key_… php examples/manage_sub_sellers.php act usr_8c1d2e3f4
 * SUQO_API_KEY=su_test_key_… php examples/manage_sub_sellers.php mdr usr_8c1d2e3f4
 * SUQO_API_KEY=su_test_key_… php examples/manage_sub_sellers.php set-mdr usr_8c1d2e3f4 percent 2.50
 * SUQO_API_KEY=su_test_key_… php examples/manage_sub_sellers.php set-mdr usr_8c1d2e3f4 3.00
 * SUQO_API_KEY=su_test_key_… php examples/manage_sub_sellers.php clear-mdr usr_8c1d2e3f4
 */

require __DIR__ . '/../vendor/autoload.php';

use Suqo\Exception\SuqoError;
use Suqo\Model\SubSeller;
use Suqo\Model\SubSellerMdr;
use Suqo\Model\SubSellerRegistration;
use Suqo\Params\RegisterSubSellerParams;
use Suqo\Params\ResubmitSubSellerKycParams;
use Suqo\Params\UpdateSubSellerMdrParams;
use Suqo\Params\VerifySubSellerConsentParams;
use Suqo\SuqoClient;

$command = $argv[1] ?? 'list';
$args = array_slice($argv, 2);

/** @param list<string> $args */
function need(array $args, int $count, string $usage): void
{
    if (count($args) < $count) {
        fwrite(STDERR, "usage: php examples/manage_sub_sellers.php {$usage}\n");
        exit(2);
    }
}

function show(SubSeller $sub): void
{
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

function showMdr(SubSellerMdr $mdr): void
{
    echo $mdr->mdrType === null ? 'no MDR' : "{$mdr->mdrType} {$mdr->mdrValue}", PHP_EOL;
}

$suqo = new SuqoClient();

try {
    switch ($command) {
        case 'list':
            foreach ($suqo->subSellers->autoPaging() as $sub) {
                show($sub);
            }
            break;

        case 'register':
            need($args, 5, 'register <email> <document> <legal name> <contact> <address> [<pan|vat> <number>]');
            [$email, $document, $legalName, $contact, $address] = $args;

            // Sent as multipart/form-data. A file is an SplFileInfo (or
            // ['filename' => …, 'content' => …]); one that can't be read throws
            // SuqoConfigError before any request.
            $result = $suqo->subSellers->register(new RegisterSubSellerParams(
                email: $email,
                legalBusinessName: $legalName,
                contactPersonName: $contact,
                businessAddress: $address,
                registrationDocument: new SplFileInfo($document),
                taxDocumentType: $args[5] ?? null,
                number: $args[6] ?? null,
            ));

            if ($result->result === SubSellerRegistration::CONSENT_REQUESTED) {
                // The email is already on SUQO: nothing was created. Ask the
                // business for its code, then run `verify`.
                echo $result->detail, PHP_EOL, 'consent id: ', $result->consentId, PHP_EOL;
            } elseif ($result->subSeller !== null) {
                echo 'registered (KYC under review until SUQO approves it):', PHP_EOL;
                show($result->subSeller);
            }
            break;

        case 'consent':
            need($args, 1, 'consent <email>');

            // The same answer whether or not the email belongs to a business.
            $consent = $suqo->subSellers->requestConsent($args[0]);

            echo $consent->detail, PHP_EOL, 'consent id: ', $consent->consentId, PHP_EOL;
            break;

        case 'verify':
            need($args, 2, 'verify <consent_id> <code>');

            // 5 wrong tries and 10 minutes per consent; every failure is the same 400.
            echo 'now acting for:', PHP_EOL;
            show($suqo->subSellers->verifyConsent($args[0], new VerifySubSellerConsentParams(code: $args[1])));
            break;

        case 'resubmit-kyc':
            need($args, 2, 'resubmit-kyc <usr_id> <document>');

            // Only the fields you set are sent; at least one is required. Works
            // while the KYC is rejected or incomplete, then moves it back to review.
            show($suqo->subSellers->resubmitKyc($args[0], new ResubmitSubSellerKycParams(
                registrationDocument: new SplFileInfo($args[1]),
            )));
            break;

        case 'act':
            need($args, 1, 'act <usr_id>');

            // Every request from $shop carries the Suqo-Account header. $suqo is
            // unchanged and still acts as your own account.
            $shop = $suqo->withAccount($args[0]);

            foreach ($shop->customers->autoPaging() as $customer) {
                echo $customer->id, ' ', $customer->buyerEmail ?? '-', PHP_EOL;
            }
            break;

        case 'mdr':
            need($args, 1, 'mdr <usr_id>');

            showMdr($suqo->subSellers->retrieveMdr($args[0]));
            break;

        case 'set-mdr':
            need($args, 2, 'set-mdr <usr_id> [<percent|fixed>] <value>');

            // A PATCH: only what you pass is sent. Setting an MDR from nothing
            // needs both; a percent is at most 100. A refusal is a ValidationError.
            $params = count($args) >= 3
                ? new UpdateSubSellerMdrParams(mdrType: $args[1], mdrValue: $args[2])
                : new UpdateSubSellerMdrParams(mdrValue: $args[1]);
            showMdr($suqo->subSellers->updateMdr($args[0], $params));
            break;

        case 'clear-mdr':
            need($args, 1, 'clear-mdr <usr_id>');

            showMdr($suqo->subSellers->updateMdr($args[0], UpdateSubSellerMdrParams::clear()));
            break;

        default:
            fwrite(STDERR, "unknown command {$command}: list, register, consent, verify, resubmit-kyc, act, mdr, set-mdr, clear-mdr\n");
            exit(2);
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
