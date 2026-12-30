<?php

declare(strict_types=1);

namespace Suqo\Tests\Unit;

use Suqo\Exception\NotFoundError;
use Suqo\Exception\ServerError;
use Suqo\Exception\SuqoError;
use Suqo\Exception\ValidationError;
use Suqo\IntervalType;
use Suqo\Model\CheckoutSession;
use Suqo\Model\RenewalCoveredByCredit;
use Suqo\Model\SubscriptionStatus;
use Suqo\Params\PlanChangeParams;
use Suqo\ProrationMode;
use Suqo\Resource\Subscriptions;
use Suqo\Tests\Support\MockHttpClient;
use Suqo\Tests\Support\TransportTestCase;

/**
 * §13 — the subscription operations that address a single record: read, resume
 * and renew. List, create, cancel and updateBillingCycle are covered by
 * SuqoClientTest and RenamesTest.
 */
final class SubscriptionsTest extends TransportTestCase
{
    public function testReadFetchesOneSubscription(): void
    {
        $client = (new MockHttpClient())->pushJson(200, [
            'subscription_id' => '3fa85f64-5717-4562-b3fc-2c963f66afa6',
            'status' => 'active',
            'is_active' => true,
            'client' => ['phone' => '9841000100', 'full_name' => 'Ram Shrestha', 'email' => 'ram@client.com'],
            'product' => ['pbp_id' => 'pbp_3n9k2x', 'price' => '999.00', 'currency' => 'NPR'],
            'current_period_start' => '2026-07-03T00:00:00Z',
            'current_period_end' => '2026-08-03T00:00:00Z',
            'next_billing_cycle' => '2026-08-03T00:00:00Z',
            'created_at' => '2026-07-03T10:15:00Z',
        ]);

        $subscription = (new Subscriptions($this->transport($client)))->read('3fa85f64-5717-4562-b3fc-2c963f66afa6');

        self::assertSame('3fa85f64-5717-4562-b3fc-2c963f66afa6', $subscription->subscriptionId);
        self::assertSame(SubscriptionStatus::Active, $subscription->status);
        // §3 — the wire `client` block reads back as `customer`.
        self::assertSame('ram@client.com', $subscription->customer?->email);
        self::assertSame('pbp_3n9k2x', $subscription->product?->pbpId);
        self::assertSame('GET', $client->lastRequest()->method);
        self::assertStringContainsString(
            '/api/v1/subscriptions/3fa85f64-5717-4562-b3fc-2c963f66afa6/',
            $client->lastRequest()->url,
        );
    }

    /** openapi declares no request body, so none is sent (§6.3). */
    public function testResumePostsToTheResumeEndpointWithNoBody(): void
    {
        $client = (new MockHttpClient())->pushJson(200, ['message' => 'Subscription resumed.']);

        $result = (new Subscriptions($this->transport($client)))->resume('sub_1');

        self::assertSame('Subscription resumed.', $result->message);
        self::assertSame('POST', $client->lastRequest()->method);
        self::assertNull($client->lastRequest()->body);
        self::assertArrayNotHasKey('Content-Type', $client->lastRequest()->headers);
        self::assertStringContainsString('/api/v1/subscriptions/sub_1/resume/', $client->lastRequest()->url);
    }

    /**
     * An illegal state transition answers 400 with a bare list of strings. The
     * message must survive rather than being dropped for want of a field key.
     */
    public function testResumeSurfacesABareListMessage(): void
    {
        $client = (new MockHttpClient())->pushJson(400, ['Cannot resume subscription while it is cancelled.']);

        try {
            (new Subscriptions($this->transport($client)))->resume('sub_1');
            self::fail('Expected a ValidationError.');
        } catch (ValidationError $error) {
            self::assertSame('Cannot resume subscription while it is cancelled.', $error->getMessage());
            self::assertSame([], $error->fieldErrors);
        }
    }

    /**
     * Renew names the subscription in the body and lives under the singular
     * `/subscription/` noun, which is the API's spelling.
     */
    public function testRenewPostsTheSubscriptionIdAndReturnsACheckoutSession(): void
    {
        $client = (new MockHttpClient())->pushJson(201, [
            'public_id' => 'cks_3n9k2xQ7m',
            'expires_at' => '2026-07-03T10:45:00Z',
            'checkout_url' => 'https://app.suqo.ai/checkout/cks_3n9k2xQ7m',
        ]);

        $session = (new Subscriptions($this->transport($client)))
            ->renew('3fa85f64-5717-4562-b3fc-2c963f66afa6');

        if (!$session instanceof CheckoutSession) {
            self::fail('Expected a CheckoutSession.');
        }

        self::assertSame('cks_3n9k2xQ7m', $session->publicId);
        self::assertSame('https://app.suqo.ai/checkout/cks_3n9k2xQ7m', $session->checkoutUrl);
        self::assertSame('POST', $client->lastRequest()->method);
        self::assertStringContainsString('/api/v1/subscription/renew/', $client->lastRequest()->url);

        self::assertSame(
            ['subscription_id' => '3fa85f64-5717-4562-b3fc-2c963f66afa6'],
            json_decode((string) $client->lastRequest()->body, true),
        );
    }

    /** A cancelled subscription cannot be renewed, reported as a bare list. */
    public function testRenewSurfacesABareListMessage(): void
    {
        $client = (new MockHttpClient())->pushJson(400, ['This subscription was cancelled and cannot be renewed.']);

        try {
            (new Subscriptions($this->transport($client)))->renew('sub_1');
            self::fail('Expected a ValidationError.');
        } catch (ValidationError $error) {
            self::assertSame('This subscription was cancelled and cannot be renewed.', $error->getMessage());
        }
    }

    /** The id travels in the path, so it is escaped rather than trusted. */
    public function testReadEscapesThePathSegment(): void
    {
        $client = (new MockHttpClient())->pushJson(200, ['subscription_id' => 'sub_1']);

        (new Subscriptions($this->transport($client)))->read('sub_1/../customers');

        self::assertStringNotContainsString('/../', $client->lastRequest()->url);
    }

    // changePreview / change

    private const PLAN_CHANGE_ID = '3fa85f64-5717-4562-b3fc-2c963f66afa6';

    public function testPreviewPostsABillingPeriodTarget(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::quote());

        (new Subscriptions($this->transport($client)))->changePreview(self::PLAN_CHANGE_ID, PlanChangeParams::billingPeriod('pbp_3n9k2x'));

        self::assertSame(['pbp_id' => 'pbp_3n9k2x'], self::decodeBody($client));
    }

    public function testPreviewHitsTheChangePreviewRoute(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::quote());

        (new Subscriptions($this->transport($client)))->changePreview(self::PLAN_CHANGE_ID, PlanChangeParams::billingPeriod('pbp_3n9k2x'));

        self::assertStringContainsString('/api/v1/subscriptions/' . self::PLAN_CHANGE_ID . '/change-preview/', $client->lastRequest()->url);
    }

    public function testAnInlineTargetSendsAllFourFields(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::quote());

        (new Subscriptions($this->transport($client)))->changePreview(
            self::PLAN_CHANGE_ID,
            PlanChangeParams::inline(name: 'Pro custom', amount: '1500', intervalType: IntervalType::Month, intervalCount: 1),
        );

        self::assertSame(
            ['name' => 'Pro custom', 'amount' => '1500', 'interval_type' => 'month', 'interval_count' => 1],
            self::decodeBody($client),
        );
    }

    public function testPreviewDecodesTheQuote(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::quote());

        $quote = (new Subscriptions($this->transport($client)))->changePreview(self::PLAN_CHANGE_ID, PlanChangeParams::billingPeriod('pbp_1'));

        self::assertSame(['upgrade', 'last_payment', 450, '2026-12-03'], [$quote->type, $quote->basis, $quote->amountDue, $quote->newExpiryDate]);
    }

    /** DRF encodes the rates' Decimals as JSON numbers; they still read as strings. */
    public function testDailyRatesSentAsNumbersDecodeToDecimalStrings(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::quote());

        $quote = (new Subscriptions($this->transport($client)))->changePreview(self::PLAN_CHANGE_ID, PlanChangeParams::billingPeriod('pbp_1'));

        self::assertSame(['33.3333', '50'], [$quote->currentDailyRate, $quote->newDailyRate]);
    }

    public function testAPreviewCarriesNoCheckout(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::quote());

        $quote = (new Subscriptions($this->transport($client)))->changePreview(self::PLAN_CHANGE_ID, PlanChangeParams::billingPeriod('pbp_1'));

        self::assertNull($quote->checkoutUrl);
    }

    public function testAnUpgradeChangeReturnsTheCheckout(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::quote() + [
            'checkout_session_id' => 'cs_9f8e7d',
            'checkout_url' => 'https://app.suqo.ai/checkout/cs_9f8e7d',
        ]);

        $quote = (new Subscriptions($this->transport($client)))->change(self::PLAN_CHANGE_ID, PlanChangeParams::billingPeriod('pbp_1'));

        self::assertSame(['cs_9f8e7d', 'https://app.suqo.ai/checkout/cs_9f8e7d'], [$quote->checkoutSessionId, $quote->checkoutUrl]);
    }

    public function testChangeHitsTheChangeRoute(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::quote());

        (new Subscriptions($this->transport($client)))->change(self::PLAN_CHANGE_ID, PlanChangeParams::billingPeriod('pbp_1'));

        self::assertStringEndsWith('/api/v1/subscriptions/' . self::PLAN_CHANGE_ID . '/change/', $client->lastRequest()->url);
    }

    /** A write: a 5xx is not retried. */
    public function testChangeIsNotRetried(): void
    {
        $client = (new MockHttpClient())->pushJson(503, ['detail' => 'down'], times: 3);

        try {
            (new Subscriptions($this->transport($client)))->change(self::PLAN_CHANGE_ID, PlanChangeParams::billingPeriod('pbp_1'));
        } catch (ServerError) {
        }

        self::assertCount(1, $client->requests);
    }

    public function testAMixedTargetRejectionIsAValidationError(): void
    {
        $client = (new MockHttpClient())->pushJson(400, ['amount' => ['Not allowed with pbp_id; the plan sets this.']]);

        $this->expectException(ValidationError::class);

        (new Subscriptions($this->transport($client)))->change(self::PLAN_CHANGE_ID, PlanChangeParams::billingPeriod('pbp_1', ['amount' => '10']));
    }

    /** 422 has no dedicated mapping; it surfaces with its status and detail intact. */
    public function testAnUnchangeablePlanSurfacesThe422Detail(): void
    {
        $client = (new MockHttpClient())->pushJson(422, ['detail' => 'Resume the subscription before changing its plan.']);

        try {
            (new Subscriptions($this->transport($client)))->change(self::PLAN_CHANGE_ID, PlanChangeParams::billingPeriod('pbp_1'));
            self::fail('Expected a SuqoError.');
        } catch (SuqoError $error) {
            self::assertSame([422, 'Resume the subscription before changing its plan.'], [$error->status, $error->getMessage()]);
        }
    }

    public function testReadDecodesAScheduledChangeAndTheCreditBalance(): void
    {
        $client = (new MockHttpClient())->pushJson(200, [
            'subscription_id' => '3fa85f64-5717-4562-b3fc-2c963f66afa6',
            'credit_balance' => '120.50',
            'scheduled_change' => [
                'pbp_id' => 'pbp_7a2e4c91b',
                'custom' => null,
                'effective_date' => '2027-01-09T10:15:00+05:45',
                'locked' => false,
                'created_at' => '2026-12-09T10:15:00+05:45',
            ],
        ]);

        $subscription = (new Subscriptions($this->transport($client)))->read('3fa85f64-5717-4562-b3fc-2c963f66afa6');

        self::assertSame(
            ['120.50', 'pbp_7a2e4c91b', '2027-01-09T10:15:00+05:45', false],
            [$subscription->creditBalance, $subscription->scheduledChange?->pbpId, $subscription->scheduledChange?->effectiveDate, $subscription->scheduledChange?->locked],
        );
    }

    public function testAScheduledInlinePriceDecodesUnderCustom(): void
    {
        $client = (new MockHttpClient())->pushJson(200, [
            'scheduled_change' => [
                'pbp_id' => null,
                'custom' => ['name' => 'Pro (custom)', 'amount' => '1500.00', 'interval_type' => 'month', 'interval_count' => 1],
                'effective_date' => '2027-01-09T10:15:00+05:45',
                'locked' => true,
                'created_at' => '2026-12-09T10:15:00+05:45',
            ],
        ]);

        $custom = (new Subscriptions($this->transport($client)))->read('3fa85f64-5717-4562-b3fc-2c963f66afa6')->scheduledChange?->custom;

        self::assertSame(['Pro (custom)', '1500.00', 'month', 1], [$custom?->name, $custom?->amount, $custom?->intervalType, $custom?->intervalCount]);
    }

    public function testNoScheduledChangeReadsAsNull(): void
    {
        $client = (new MockHttpClient())->pushJson(200, ['scheduled_change' => null, 'credit_balance' => '0.00']);

        self::assertNull((new Subscriptions($this->transport($client)))->read('3fa85f64-5717-4562-b3fc-2c963f66afa6')->scheduledChange);
    }

    public function testChangeSendsTheProrationModeWhenSet(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::scheduledQuote());

        (new Subscriptions($this->transport($client)))->change(
            self::PLAN_CHANGE_ID,
            PlanChangeParams::billingPeriod('pbp_1')->withProrationMode(ProrationMode::NextBillingDate),
        );

        self::assertSame(['proration_mode' => 'next_billing_date', 'pbp_id' => 'pbp_1'], self::decodeBody($client));
    }

    public function testTheProrationModeTakesTheWireString(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::scheduledQuote());

        (new Subscriptions($this->transport($client)))->changePreview(
            self::PLAN_CHANGE_ID,
            PlanChangeParams::inline('Pro', '1500', IntervalType::Month, 1)->withProrationMode('prorate_immediately'),
        );

        self::assertSame(
            ['proration_mode' => 'prorate_immediately', 'name' => 'Pro', 'amount' => '1500', 'interval_type' => 'month', 'interval_count' => 1],
            self::decodeBody($client),
        );
    }

    public function testWithProrationModeLeavesTheOriginalUnchanged(): void
    {
        $params = PlanChangeParams::billingPeriod('pbp_1');

        $params->withProrationMode(ProrationMode::NextBillingDate);

        self::assertSame(['pbp_id' => 'pbp_1'], $params->toWire());
    }

    public function testAQuoteDecodesBothPlans(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::quote() + self::quotePlans());

        $quote = (new Subscriptions($this->transport($client)))->changePreview(self::PLAN_CHANGE_ID, PlanChangeParams::billingPeriod('pbp_1'));

        self::assertSame(['Basic', 1999], [$quote->currentPlan?->name, $quote->newPlan?->price]);
    }

    public function testAQuoteDecodesThePlanTypeAndPlanName(): void
    {
        $tiered = ['name' => 'Gym Membership', 'type' => 'tiered', 'plan_name' => 'Pro'] + self::plan('Pro', 1999);
        $client = (new MockHttpClient())->pushJson(200, self::quote() + ['new_plan' => $tiered]);

        $quote = (new Subscriptions($this->transport($client)))->changePreview(self::PLAN_CHANGE_ID, PlanChangeParams::billingPeriod('pbp_1'));

        self::assertSame(['Gym Membership', 'tiered', 'Pro'], [$quote->newPlan?->name, $quote->newPlan?->type, $quote->newPlan?->planName]);
    }

    public function testAnInlinePriceHasNoPlanTypeOrPlanName(): void
    {
        $inline = ['pbp_id' => null, 'type' => null, 'plan_name' => null] + self::plan('Custom', 1999);
        $client = (new MockHttpClient())->pushJson(200, self::quote() + ['new_plan' => $inline]);

        $quote = (new Subscriptions($this->transport($client)))->changePreview(self::PLAN_CHANGE_ID, PlanChangeParams::billingPeriod('pbp_1'));

        self::assertSame([null, null], [$quote->newPlan?->type, $quote->newPlan?->planName]);
    }

    public function testAQuoteDecodesTheCreditAndEffectiveDate(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::quote() + self::quotePlans() + [
            'credit_added' => '0.00',
            'effective_date' => null,
            'proration_mode' => 'prorate_immediately',
            'renewal_amount' => null,
        ]);

        $quote = (new Subscriptions($this->transport($client)))->changePreview(self::PLAN_CHANGE_ID, PlanChangeParams::billingPeriod('pbp_1'));

        self::assertSame(['0.00', null, 'prorate_immediately', null], [$quote->creditAdded, $quote->effectiveDate, $quote->prorationMode, $quote->renewalAmount]);
    }

    public function testAScheduledQuoteLeavesTheCalculationNull(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::scheduledQuote());

        $quote = (new Subscriptions($this->transport($client)))->changePreview(self::PLAN_CHANGE_ID, PlanChangeParams::billingPeriod('pbp_1'));

        self::assertSame(
            [null, null, null, null, 1999, '2027-01-09T10:15:00+05:45'],
            [$quote->basis, $quote->currentDailyRate, $quote->remainingDays, $quote->creditAdded, $quote->renewalAmount, $quote->effectiveDate],
        );
    }

    public function testAChangeDecodesItsSessionReasonAndPlanSwitch(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::quote() + [
            'checkout_session_id' => 'cks_3n9k2xQ7m',
            'checkout_url' => 'https://app.suqo.ai/checkout/cks_3n9k2xQ7m',
            'reason' => 'plan_change',
            'proration' => self::quote() + ['credit_added' => '0.00'],
            'plan_switch' => ['old_plan' => self::plan('Basic', 999), 'new_plan' => self::plan('Pro', 1999)],
        ]);

        $quote = (new Subscriptions($this->transport($client)))->change(self::PLAN_CHANGE_ID, PlanChangeParams::billingPeriod('pbp_1'));

        self::assertSame(
            ['plan_change', 450, 'Basic', 'Pro'],
            [$quote->reason, $quote->proration?->amountDue, $quote->planSwitch?->oldPlan?->name, $quote->planSwitch?->newPlan?->name],
        );
    }

    public function testAFreeSwitchHasNoSessionFields(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::quote() + ['reason' => null, 'proration' => null, 'plan_switch' => null]);

        $quote = (new Subscriptions($this->transport($client)))->change(self::PLAN_CHANGE_ID, PlanChangeParams::billingPeriod('pbp_1'));

        self::assertSame([null, null, null], [$quote->reason, $quote->proration, $quote->planSwitch]);
    }

    public function testAFieldErrorNowAnswers422WithItsBodyIntact(): void
    {
        $client = (new MockHttpClient())->pushJson(422, ['amount' => ['Ensure this value is greater than or equal to 50.']]);

        try {
            (new Subscriptions($this->transport($client)))->change(self::PLAN_CHANGE_ID, PlanChangeParams::inline('Pro', '10', IntervalType::Month, 1));
            self::fail('Expected a SuqoError.');
        } catch (SuqoError $error) {
            self::assertSame([422, ['amount' => ['Ensure this value is greater than or equal to 50.']]], [$error->status, $error->rawBody]);
        }
    }

    public function testCancelScheduledChangeIsADeleteToItsRoute(): void
    {
        $client = (new MockHttpClient())->pushJson(204, null);

        (new Subscriptions($this->transport($client)))->cancelScheduledChange(self::PLAN_CHANGE_ID);

        self::assertSame(
            ['DELETE', true],
            [$client->lastRequest()->method, str_ends_with($client->lastRequest()->url, '/api/v1/subscriptions/' . self::PLAN_CHANGE_ID . '/scheduled-change/')],
        );
    }

    public function testCancelScheduledChangeSendsNoBody(): void
    {
        $client = (new MockHttpClient())->pushJson(204, null);

        (new Subscriptions($this->transport($client)))->cancelScheduledChange(self::PLAN_CHANGE_ID);

        self::assertNull($client->lastRequest()->body);
    }

    public function testNoScheduledChangeIsNotFound(): void
    {
        $client = (new MockHttpClient())->pushJson(404, ['detail' => 'No plan change is scheduled.']);

        $this->expectException(NotFoundError::class);

        (new Subscriptions($this->transport($client)))->cancelScheduledChange(self::PLAN_CHANGE_ID);
    }

    public function testALockedScheduledChangeSurfacesThe422Detail(): void
    {
        $message = "A renewal was already paid at the new plan's price, so the plan change can no longer be cancelled.";
        $client = (new MockHttpClient())->pushJson(422, ['detail' => $message]);

        try {
            (new Subscriptions($this->transport($client)))->cancelScheduledChange(self::PLAN_CHANGE_ID);
            self::fail('Expected a SuqoError.');
        } catch (SuqoError $error) {
            self::assertSame([422, $message], [$error->status, $error->getMessage()]);
        }
    }

    public function testRenewDecodesTheSessionReason(): void
    {
        $client = (new MockHttpClient())->pushJson(201, [
            'public_id' => 'cks_3n9k2xQ7m',
            'expires_at' => '2026-07-03T10:45:00Z',
            'checkout_url' => 'https://app.suqo.ai/checkout/cks_3n9k2xQ7m',
            'reason' => 'renewal',
            'proration' => null,
            'plan_switch' => null,
        ]);

        $session = (new Subscriptions($this->transport($client)))->renew(self::PLAN_CHANGE_ID);

        self::assertSame('renewal', $session instanceof CheckoutSession ? $session->reason : null);
    }

    public function testARenewalCoveredByCreditReturnsItsOwnModel(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::coveredByCredit());

        $result = (new Subscriptions($this->transport($client)))->renew(self::PLAN_CHANGE_ID);

        self::assertInstanceOf(RenewalCoveredByCredit::class, $result);
    }

    public function testARenewalCoveredByCreditKeepsItsCodeAndDetail(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::coveredByCredit());

        $result = (new Subscriptions($this->transport($client)))->renew(self::PLAN_CHANGE_ID);

        self::assertSame(
            ['covered_by_credit', 'This renewal is covered by credit and renews automatically on 2026-12-29.'],
            $result instanceof RenewalCoveredByCredit ? [$result->code, $result->detail] : null,
        );
    }

    /** I3: the body decides, not the status. A 201 carrying the code is still the credit answer. */
    public function testTheBodyNotTheStatusDecidesTheRenewalShape(): void
    {
        $client = (new MockHttpClient())->pushJson(201, self::coveredByCredit());

        $result = (new Subscriptions($this->transport($client)))->renew(self::PLAN_CHANGE_ID);

        self::assertInstanceOf(RenewalCoveredByCredit::class, $result);
    }

    public function testARenewalCoveredByCreditDecodesItsDetails(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::coveredByCredit());

        $result = (new Subscriptions($this->transport($client)))->renew(self::PLAN_CHANGE_ID);
        $covered = $result instanceof RenewalCoveredByCredit ? $result->coveredByCredit : null;

        self::assertSame(
            ['2026-12-29', '2026-12-30', 'Daily', '1000.00', '0.00', '2000.00'],
            [$covered?->autoRenewsOn, $covered?->coveredUntil, $covered?->intervalLabel, $covered?->renewalPrice, $covered?->youPay, $covered?->creditLeft],
        );
    }

    /** @return array<string, mixed> */
    private static function coveredByCredit(): array
    {
        return [
            'detail' => 'This renewal is covered by credit and renews automatically on 2026-12-29.',
            'code' => 'covered_by_credit',
            'covered_by_credit' => [
                'today' => '2026-12-15',
                'auto_renews_on' => '2026-12-29',
                'covered_until' => '2026-12-30',
                'plan_name' => 'Test product',
                'interval_label' => 'Daily',
                'currency' => 'NPR',
                'renewal_price' => '1000.00',
                'you_pay' => '0.00',
                'credit_left' => '2000.00',
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function scheduledQuote(): array
    {
        return [
            'type' => 'upgrade',
            'basis' => null,
            'current_daily_rate' => null,
            'new_daily_rate' => null,
            'remaining_days' => null,
            'amount_due' => 0,
            'days_added' => 0,
            'credit_added' => null,
            'new_expiry_date' => '2027-01-09',
            'effective_date' => '2027-01-09T10:15:00+05:45',
            'proration_mode' => 'next_billing_date',
            'renewal_amount' => 1999,
        ] + self::quotePlans();
    }

    /** @return array<string, mixed> */
    private static function quotePlans(): array
    {
        return ['current_plan' => self::plan('Basic', 999), 'new_plan' => self::plan('Pro', 1999)];
    }

    /** @return array<string, mixed> */
    private static function plan(string $name, int $price): array
    {
        return ['pbp_id' => 'pbp_' . strtolower($name), 'name' => $name, 'price' => $price, 'interval_type' => 'month', 'interval_count' => 1];
    }

    /** @return array<string, mixed> */
    private static function quote(): array
    {
        return [
            'type' => 'upgrade',
            'basis' => 'last_payment',
            'current_daily_rate' => 33.3333,
            'new_daily_rate' => 50.0,
            'remaining_days' => 27,
            'amount_due' => 450,
            'days_added' => 0,
            'new_expiry_date' => '2026-12-03',
        ];
    }

    private static function decodeBody(MockHttpClient $client): mixed
    {
        return json_decode((string) $client->lastRequest()->body, true);
    }
}
