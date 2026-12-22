<?php

declare(strict_types=1);

/**
 * Bring your own payment: your payment methods and your own gateway accounts.
 * One subcommand per route:
 *
 *   list                                      every payment method, hidden ones included
 *   turn-on <payment_type_id>                 show the method at checkout (save its credentials first)
 *   turn-off <payment_type_id>                hide it at checkout
 *   set-credentials <payment_type_id> <file>  save gateway credentials from a JSON file
 *   set-fee <payment_type_id> <percent>       the percent your own gateway takes
 *   clear-fee <payment_type_id>               remove that percent
 *
 * Ids are the `payment_type_id` UUIDs `list` prints. The writes answer 403
 * until SUQO has switched the account to BYOP.
 *
 * The credentials file holds the gateway's full set of fields under wire names,
 * e.g. {"product_code": "EPAYTEST", "merchant_secret": "…"} for eSewa. It is a
 * file so the secrets stay out of your shell history.
 *
 * SUQO_API_KEY=su_test_key_… php examples/manage_byop.php list
 * SUQO_API_KEY=su_test_key_… php examples/manage_byop.php turn-on 0b7e4c2a-1f3d-4e5a-9b8c-7d6e5f4a3b2c
 * SUQO_API_KEY=su_test_key_… php examples/manage_byop.php turn-off 0b7e4c2a-1f3d-4e5a-9b8c-7d6e5f4a3b2c
 * SUQO_API_KEY=su_test_key_… php examples/manage_byop.php set-credentials 0b7e4c2a-1f3d-4e5a-9b8c-7d6e5f4a3b2c ./esewa.json
 * SUQO_API_KEY=su_test_key_… php examples/manage_byop.php set-fee 0b7e4c2a-1f3d-4e5a-9b8c-7d6e5f4a3b2c 1.75
 * SUQO_API_KEY=su_test_key_… php examples/manage_byop.php clear-fee 0b7e4c2a-1f3d-4e5a-9b8c-7d6e5f4a3b2c
 */

require __DIR__ . '/../vendor/autoload.php';

use Suqo\Exception\SuqoError;
use Suqo\Exception\ValidationError;
use Suqo\Model\PaymentMethod;
use Suqo\Params\ByopCredentialsParams;
use Suqo\Params\ByopFeeParams;
use Suqo\Params\UpdateByopPaymentMethodParams;
use Suqo\SuqoClient;

$command = $argv[1] ?? 'list';
$args = array_slice($argv, 2);

function usage(string $usage): never
{
    fwrite(STDERR, "usage: php examples/manage_byop.php {$usage}\n");
    exit(2);
}

/** @param list<string> $args */
function need(array $args, int $count, string $usage): void
{
    if (count($args) < $count) {
        usage($usage);
    }
}

function show(PaymentMethod $method): void
{
    // isVerified is tri-state: null means the background check has not run.
    $verified = $method->isVerified === null ? 'unchecked' : ($method->isVerified ? 'yes' : 'no');

    printf(
        "%s  %-10s  active %-3s  configured %-3s  verified %-9s  fee %s\n",
        $method->paymentTypeId ?? '-',
        $method->paymentType ?? '-',
        $method->isActive ? 'yes' : 'no',
        $method->isConfigured ? 'yes' : 'no',
        $verified,
        $method->fee ?? '-',
    );
}

// Usage errors exit before any client or request.
match ($command) {
    'list' => null,
    'turn-on', 'turn-off', 'clear-fee' => need($args, 1, "{$command} <payment_type_id>"),
    'set-credentials' => need($args, 2, 'set-credentials <payment_type_id> <file>'),
    'set-fee' => need($args, 2, 'set-fee <payment_type_id> <percent>'),
    default => usage('list | turn-on | turn-off | set-credentials | set-fee | clear-fee'),
};

$fields = [];

if ($command === 'set-credentials') {
    $fields = is_file($args[1]) ? json_decode((string) file_get_contents($args[1]), true) : null;

    if (!is_array($fields) || $fields === [] || array_is_list($fields)) {
        usage('set-credentials <payment_type_id> <file>  (file: a JSON object of the gateway\'s fields)');
    }
}

$suqo = new SuqoClient();

try {
    switch ($command) {
        case 'list':
            // Unpaginated: a plain array.
            foreach ($suqo->byop->paymentMethods() as $method) {
                show($method);
            }
            break;

        case 'turn-on':
        case 'turn-off':
            // Answers with the method's updated row; its order is kept.
            show($suqo->byop->updatePaymentMethod(
                $args[0],
                new UpdateByopPaymentMethodParams(isActive: $command === 'turn-on'),
            ));
            break;

        case 'set-credentials':
            // Never returned; checked in the background. Run list for the result.
            echo $suqo->byop->updateCredentials($args[0], new ByopCredentialsParams($fields))->detail, PHP_EOL;
            break;

        case 'set-fee':
        case 'clear-fee':
            // A decimal string, never a float. null clears it.
            $fee = $command === 'set-fee' ? $args[1] : null;
            $saved = $suqo->byop->updateFee($args[0], new ByopFeeParams($fee));

            echo 'processing fee now ', $saved->processingFee ?? 'cleared', PHP_EOL;
            break;
    }
} catch (ValidationError $e) {
    // e.g. is_active: "Configure eSewa before turning it on."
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
