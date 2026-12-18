<?php

declare(strict_types=1);

/**
 * List the fee invoices you issued to your sub-sellers, and SUQO's invoices
 * on your links, newest period first. Optionally only the open ones.
 *
 * SUQO_API_KEY=su_test_key_… php examples/list_fee_invoices.php
 * SUQO_API_KEY=su_test_key_… php examples/list_fee_invoices.php open
 */

require __DIR__ . '/../vendor/autoload.php';

use Suqo\Exception\SuqoError;
use Suqo\SuqoClient;

$filter = $argv[1] ?? null;

if ($filter !== null && !in_array($filter, ['open', 'paid'], true)) {
    fwrite(STDERR, "usage: php examples/list_fee_invoices.php [open|paid]\n");
    exit(2);
}

try {
    // Your own account only: on a withAccount() client this throws
    // SuqoConfigError before any request.
    foreach ((new SuqoClient())->feeInvoices->autoPaging() as $invoice) {
        if ($filter !== null && $invoice->status !== $filter) {
            continue;
        }

        printf(
            "%-14s %s  %-6s %s → %s  %s (paid %s)\n",
            $invoice->number ?? '-',
            $invoice->period ?? '-',
            $invoice->status ?? '-',
            // `suqo`, or the usr_… id of the account that issued it.
            $invoice->issuer ?? '-',
            $invoice->payer ?? '-',
            $invoice->amount ?? '-',
            $invoice->paidAmount ?? '-',
        );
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
