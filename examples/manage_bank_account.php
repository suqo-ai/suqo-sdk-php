<?php

declare(strict_types=1);

/**
 * The bank account payouts are paid to. One subcommand per route:
 *
 *   list                                  every account (unpaginated; one per seller)
 *   add <bank> <name> <number> <branch>   add an account; it starts unverified
 *   read <bnkac_id>                       one account
 *   send-otp <bnkac_id>                   email the seller a 6-digit code, valid 10 minutes
 *   verify <bnkac_id> <code> [<branch>]   verify with that code, optionally changing the branch
 *   delete <bnkac_id>                     remove it (refused while a payout to it is pending)
 *
 * Ids are the `bnkac_…` strings `list` and `add` print.
 *
 * SUQO_API_KEY=su_test_key_… php examples/manage_bank_account.php list
 * SUQO_API_KEY=su_test_key_… php examples/manage_bank_account.php add "Nabil Bank" "Himalayan Tea Pvt. Ltd." 0010012345214521 Kathmandu
 * SUQO_API_KEY=su_test_key_… php examples/manage_bank_account.php read bnkac_7Kq2mX9pL4
 * SUQO_API_KEY=su_test_key_… php examples/manage_bank_account.php send-otp bnkac_7Kq2mX9pL4
 * SUQO_API_KEY=su_test_key_… php examples/manage_bank_account.php verify bnkac_7Kq2mX9pL4 123456
 * SUQO_API_KEY=su_test_key_… php examples/manage_bank_account.php delete bnkac_7Kq2mX9pL4
 */

require __DIR__ . '/../vendor/autoload.php';

use Suqo\Exception\SuqoError;
use Suqo\Exception\ValidationError;
use Suqo\Model\BankAccount;
use Suqo\Params\BankAccountParams;
use Suqo\Params\BankAccountUpdateParams;
use Suqo\SuqoClient;

$command = $argv[1] ?? 'list';
$args = array_slice($argv, 2);

/** @param list<string> $args */
function need(array $args, int $count, string $usage): void
{
    if (count($args) < $count) {
        fwrite(STDERR, "usage: php examples/manage_bank_account.php {$usage}\n");
        exit(2);
    }
}

function show(BankAccount $account): void
{
    // The full number while unverified, masked once verified.
    printf(
        "%s  %s  %s  verified %s\n",
        $account->id ?? '-',
        $account->bankName ?? '-',
        $account->accountNumberMasked ?? '-',
        $account->verifiedAt ?? 'no',
    );
}

// Usage errors exit before any client or request.
match ($command) {
    'list' => null,
    'add' => need($args, 4, 'add <bank> <name> <number> <branch>'),
    'read' => need($args, 1, 'read <bnkac_id>'),
    'send-otp' => need($args, 1, 'send-otp <bnkac_id>'),
    'verify' => need($args, 2, 'verify <bnkac_id> <code> [<branch>]'),
    'delete' => need($args, 1, 'delete <bnkac_id>'),
    default => (static function () use ($command): never {
        fwrite(STDERR, "unknown command {$command}: list, add, read, send-otp, verify, delete\n");
        exit(2);
    })(),
};

if ($command === 'verify' && !ctype_digit($args[1])) {
    fwrite(STDERR, "usage: php examples/manage_bank_account.php verify <bnkac_id> <code> [<branch>]  (code: the 6 emailed digits)\n");
    exit(2);
}

$suqo = new SuqoClient();

try {
    switch ($command) {
        case 'list':
            // Unpaginated: a plain array.
            foreach ($suqo->bankAccounts->list() as $account) {
                show($account);
            }
            break;

        case 'add':
            show($suqo->bankAccounts->create(new BankAccountParams(
                bankName: $args[0],
                accountName: $args[1],
                accountNumber: $args[2],
                branch: $args[3],
            )));
            echo 'unverified: run send-otp with that id next.', PHP_EOL;
            break;

        case 'read':
            show($suqo->bankAccounts->read($args[0]));
            break;

        case 'send-otp':
            echo $suqo->bankAccounts->sendOtp($args[0])->detail, PHP_EOL;
            break;

        case 'verify':
            // Every edit needs a fresh code and leaves the account verified.
            show($suqo->bankAccounts->update($args[0], new BankAccountUpdateParams(
                code: (int) $args[1],
                branch: $args[2] ?? null,
            )));
            break;

        case 'delete':
            $suqo->bankAccounts->delete($args[0]);
            echo 'deleted ', $args[0], PHP_EOL;
            break;
    }
} catch (ValidationError $e) {
    // A wrong or expired code is reported against `code`; a pending payout as
    // code bank_account_has_active_payout.
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
} catch (SuqoError $e) {
    fwrite(STDERR, sprintf(
        "suqo error %d (request %s): %s\n",
        $e->status,
        $e->requestId,
        $e->getMessage(),
    ));
    exit(1);
}
