<?php

declare(strict_types=1);

/**
 * A minimal webhook endpoint. No client, no API key, no network access — this file
 * works unchanged in a serverless handler.
 *
 * Verify the signature against the raw bytes, then dispatch on the `event`
 * field every body carries. Deliveries are at least once, so make each branch
 * idempotent (the keys to dedupe on are noted per event).
 *
 * Try it locally:
 *   SUQO_WEBHOOK_SECRET=whsec_… php -S 127.0.0.1:8000 examples/webhook_handler.php
 */

require __DIR__ . '/../vendor/autoload.php';

use Suqo\Model\WebhookEvent;
use Suqo\Webhook;

// The exact bytes received. Never a re-serialised parse: the signature covers
// bytes, not structure.
$rawBody = (string) file_get_contents('php://input');

$verified = Webhook::verify(
    rawBody: $rawBody,
    signature: $_SERVER['HTTP_X_SUQO_SIGNATURE'] ?? null,
    timestamp: $_SERVER['HTTP_X_SUQO_TIMESTAMP'] ?? null,
    secret: (string) getenv('SUQO_WEBHOOK_SECRET'),
);

if (!$verified) {
    http_response_code(400);
    echo 'invalid signature';
    exit;
}

$event = json_decode($rawBody, true);
$event = is_array($event) ? $event : [];

/** Log a line; a real handler would queue the work and return. */
function note(string $format, mixed ...$values): void
{
    error_log(vsprintf($format, array_map(static fn (mixed $v): string => is_scalar($v) ? (string) $v : '-', $values)));
}

// An event the SDK doesn't name yet parses as its raw string, so this never
// rejects a delivery it doesn't understand.
switch (WebhookEvent::parse($event['event'] ?? null)) {
    case WebhookEvent::SubscriptionPlanChanged:
        // Every switch, immediate or booked. Dedupe on subscription_id + effective_date.
        note(
            'subscription %s switched to %s on %s, credit balance %s',
            $event['subscription_id'] ?? null,
            $event['new_plan']['plan_name'] ?? $event['new_plan']['name'] ?? null,
            $event['effective_date'] ?? null,
            $event['credit_balance'] ?? null,
        );
        break;

    case WebhookEvent::SubscriptionScheduledChangeCancelled:
        // reason: seller_cancelled, invalid_target, subscription_ended or
        // replaced_by_immediate_change.
        note('scheduled change on %s dropped: %s', $event['subscription_id'] ?? null, $event['reason'] ?? null);
        break;

    case WebhookEvent::InvoiceIssued:
    case WebhookEvent::InvoicePaid:
        // issuer is "suqo" or the issuing parent's usr_… id; account_id owes it.
        // paid_at is UTC here (FeeInvoice::$paidAt reads in Nepal time).
        note(
            'fee invoice %s from %s to %s for %s: %s, %s NPR',
            $event['invoice_id'] ?? null,
            $event['issuer'] ?? null,
            $event['account_id'] ?? null,
            $event['period'] ?? null,
            $event['status'] ?? null,
            $event['amount'] ?? null,
        );
        break;

    case WebhookEvent::InvoiceReminder:
        // Live-mode fees only, so it never fires on the sandbox.
        note(
            'fees for %s due: %s NPR%s',
            $event['period'] ?? null,
            $event['amount_due'] ?? null,
            ($event['overdue'] ?? false) === true ? ' (overdue)' : '',
        );
        break;

    case WebhookEvent::KycStatusChanged:
        note('KYC of %s is now %s', $event['account_id'] ?? null, $event['current_status'] ?? null);
        break;

    default:
        // checkout.*, subscription.status_changed, api_key.* and anything newer.
        note('received %s', is_string($event['event'] ?? null) ? $event['event'] : 'an event with no name');
}

// Acknowledge quickly; anything slow belongs in a queue.
http_response_code(204);
