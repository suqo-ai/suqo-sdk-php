<?php

declare(strict_types=1);

/**
 * Manage one subscription. One subcommand per route:
 *
 *   read <uuid>                          status, customer, plan, renewal credit and any
 *                                        scheduled plan change
 *   cancel <uuid>                        schedule its cancellation at the period end
 *   resume <uuid>                        undo a scheduled cancellation
 *   renew <uuid>                         open a checkout session for its next payment
 *   preview <uuid> <pbp_id> [next]       what moving onto another price would cost
 *   change <uuid> <pbp_id> [next]        apply that move; `next` books it for the
 *                                        current expiry instead of charging now
 *   cancel-scheduled-change <uuid>       withdraw a change booked with `next`
 *
 * None of cancel, resume or renew applies to a one-time purchase, and nothing on
 * the subscription record says which kind it is: `read` matches its pbpId
 * against the catalogue and reads that billing period's intervalType.
 *
 * SUQO_API_KEY=su_test_key_… php examples/manage_subscription.php read 3fa85f64-5717-4562-b3fc-2c963f66afa6
 * SUQO_API_KEY=su_test_key_… php examples/manage_subscription.php cancel 3fa85f64-5717-4562-b3fc-2c963f66afa6
 * SUQO_API_KEY=su_test_key_… php examples/manage_subscription.php resume 3fa85f64-5717-4562-b3fc-2c963f66afa6
 * SUQO_API_KEY=su_test_key_… php examples/manage_subscription.php renew 3fa85f64-5717-4562-b3fc-2c963f66afa6
 * SUQO_API_KEY=su_test_key_… php examples/manage_subscription.php preview 3fa85f64-… pbp_7a2e4c91b
 * SUQO_API_KEY=su_test_key_… php examples/manage_subscription.php change 3fa85f64-… pbp_7a2e4c91b next
 * SUQO_API_KEY=su_test_key_… php examples/manage_subscription.php cancel-scheduled-change 3fa85f64-…
 */

require __DIR__ . '/../vendor/autoload.php';

use Suqo\Exception\NotFoundError;
use Suqo\Exception\SuqoError;
use Suqo\Exception\ValidationError;
use Suqo\IntervalType;
use Suqo\Model\PlanChangeQuote;
use Suqo\Model\PlanSwitchPlan;
use Suqo\Model\RenewalCoveredByCredit;
use Suqo\Model\SubscriptionStatus;
use Suqo\Params\PlanChangeParams;
use Suqo\ProrationMode;
use Suqo\SuqoClient;

const COMMANDS = 'read, cancel, resume, renew, preview, change, cancel-scheduled-change';

$command = $argv[1] ?? null;
$args = array_slice($argv, 2);

/** @param list<string> $args */
function need(array $args, int $count, string $usage): void
{
    if (count($args) < $count) {
        fwrite(STDERR, "usage: php examples/manage_subscription.php {$usage}\n");
        exit(2);
    }
}

/** @param list<string> $args */
function target(array $args): PlanChangeParams
{
    $params = PlanChangeParams::billingPeriod($args[1]);

    // Left unset, the API prorates immediately. NextBillingDate charges nothing
    // now: the plan switches at the current expiry and the renewal is charged
    // at the new price.
    return ($args[2] ?? null) === 'next'
        ? $params->withProrationMode(ProrationMode::NextBillingDate)
        : $params;
}

/** The product, and its plan when the product is tiered. */
function planLabel(?PlanSwitchPlan $plan): string
{
    $name = $plan?->name ?? '-';

    return $plan?->planName === null ? $name : "{$name} ({$plan->planName})";
}

function showQuote(PlanChangeQuote $quote): void
{
    echo 'change   ', $quote->type ?? '-', ' (', $quote->prorationMode ?? '-', ')', PHP_EOL;
    echo 'from     ', planLabel($quote->currentPlan), ' ', $quote->currentPlan?->price ?? '-', ' NPR', PHP_EOL;
    echo 'to       ', planLabel($quote->newPlan), ' ', $quote->newPlan?->price ?? '-', ' NPR', PHP_EOL;
    echo 'due      ', $quote->amountDue ?? 0, ' NPR', PHP_EOL;
    echo 'credit + ', $quote->creditAdded ?? '-', PHP_EOL;
    echo 'days +   ', $quote->daysAdded ?? 0, ', expires ', $quote->newExpiryDate ?? '-', PHP_EOL;
    // Midnight today for a free switch, null while a payment is due, and the
    // current expiry for a change booked with `next`.
    echo 'starts   ', $quote->effectiveDate ?? 'when paid', PHP_EOL;

    if ($quote->renewalAmount !== null) {
        echo 'renews   ', $quote->renewalAmount, ' NPR (indicative)', PHP_EOL;
    }
}

if ($command === null || !in_array($command, explode(', ', COMMANDS), true)) {
    fwrite(STDERR, 'usage: php examples/manage_subscription.php <' . str_replace(', ', '|', COMMANDS) . "> <uuid> …\n");
    exit(2);
}

need($args, 1, "{$command} <subscription uuid>" . (in_array($command, ['preview', 'change'], true) ? ' <pbp_id> [next]' : ''));

if (in_array($command, ['preview', 'change'], true)) {
    need($args, 2, "{$command} <subscription uuid> <pbp_id> [next]");
}

$suqo = new SuqoClient();
$id = $args[0];

try {
    switch ($command) {
        case 'read':
            $subscription = $suqo->subscriptions->read($id);

            // status is a SubscriptionStatus case for a value the SDK knows, and
            // the raw wire string for anything the server added since.
            $status = $subscription->status;

            echo 'status   ', $status instanceof SubscriptionStatus ? $status->value : ($status ?? '-'), PHP_EOL;
            echo 'customer ', $subscription->customer?->email ?? '-', PHP_EOL;
            echo 'plan     ', $subscription->product?->pbpId ?? '-',
                 ' ', $subscription->product?->price ?? '-',
                 ' ', $subscription->product?->currency ?? '', PHP_EOL;
            echo 'next     ', $subscription->nextBillingCycle ?? '-', PHP_EOL;
            // Renewal credit, spent automatically at the next renewals.
            echo 'credit   ', $subscription->creditBalance ?? '0.00', PHP_EOL;

            $scheduled = $subscription->scheduledChange;

            if ($scheduled !== null) {
                echo 'switches ', $scheduled->pbpId ?? $scheduled->custom?->name ?? '-',
                     ' at ', $scheduled->effectiveDate ?? '-',
                     $scheduled->locked ? ' (locked)' : '', PHP_EOL;
            }

            // Is it recurring? The subscription does not say; the billing period does.
            $pbpId = $subscription->product?->pbpId;
            $recurring = true;

            foreach ($suqo->products->autoPaging() as $product) {
                foreach ($product->plan as $plan) {
                    foreach ($plan->billingPeriods as $period) {
                        if ($period->pbpId === $pbpId) {
                            $recurring = IntervalType::parse($period->intervalType) !== IntervalType::OneTime;
                        }
                    }
                }
            }

            echo 'kind     ', $recurring ? 'recurring' : 'one-time purchase: nothing to cancel, resume or renew', PHP_EOL;
            break;

        case 'cancel':
            // Scheduled for the end of the current period — the subscription
            // stays usable until then, and resume undoes it. Safe to repeat.
            echo $suqo->subscriptions->cancel($id)->message, PHP_EOL;
            break;

        case 'resume':
            echo $suqo->subscriptions->resume($id)->message, PHP_EOL;
            break;

        case 'renew':
            // Usually a fresh checkout session on the same customer and billing
            // period, so nothing is resubmitted.
            $session = $suqo->subscriptions->renew($id);

            if ($session instanceof RenewalCoveredByCredit) {
                // Account credit pays it all: no session, nothing to pay.
                echo $session->detail ?? 'covered by credit', PHP_EOL;
                echo 'renews   ', $session->coveredByCredit?->autoRenewsOn ?? '-', PHP_EOL;
                echo 'credit   ', $session->coveredByCredit?->creditLeft ?? '-', ' left', PHP_EOL;
                break;
            }

            echo 'renew at ', $session->checkoutUrl ?? '-', PHP_EOL;
            echo 'expires  ', $session->expiresAt ?? '-', PHP_EOL;
            break;

        case 'preview':
            // Changes nothing.
            showQuote($suqo->subscriptions->changePreview($id, target($args)));
            break;

        case 'change':
            $quote = $suqo->subscriptions->change($id, target($args));
            showQuote($quote);

            // An upgrade charged now returns a checkout; the plan switches once
            // the buyer pays there.
            if ($quote->checkoutUrl !== null) {
                echo 'pay at   ', $quote->checkoutUrl, PHP_EOL;
            }
            break;

        case 'cancel-scheduled-change':
            // 204, nothing to return. Refused (422) once a renewal was paid at
            // the new price.
            $suqo->subscriptions->cancelScheduledChange($id);
            echo 'scheduled change withdrawn', PHP_EOL;
            break;
    }
} catch (ValidationError $e) {
    // cancel, resume and renew report an illegal state transition as a bare list
    // of messages rather than a field-keyed object, so read getMessage().
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
} catch (NotFoundError $e) {
    // Also a pbp_id that is not one of yours, or no scheduled change.
    fwrite(STDERR, sprintf("not found: %s\n", $e->getMessage()));
    exit(1);
} catch (SuqoError $e) {
    // A plan that cannot change answers 422, with the reason in the message.
    fwrite(STDERR, sprintf(
        "suqo error %d (request %s): %s\n",
        $e->status,
        $e->requestId,
        $e->getMessage(),
    ));
    exit(1);
}
