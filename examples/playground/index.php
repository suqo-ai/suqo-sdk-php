<?php

declare(strict_types=1);

/**
 * SUQO PHP SDK playground — front controller.
 *
 * Run it with:
 *   composer playground
 * or:
 *   php -S 127.0.0.1:8000 -t examples/playground examples/playground/index.php
 *
 * Then open http://127.0.0.1:8000 and paste an API key into the form. Nothing in
 * this project needs editing to switch keys or environments.
 */

require __DIR__ . '/bootstrap.php';

use Suqo\Config;
use Suqo\Exception\SuqoConfigError;
use Suqo\Model\WebhookEvent;
use Suqo\Model\RenewalCoveredByCredit;
use Suqo\Model\SubSellerRegistration;
use Suqo\Params\BankAccountParams;
use Suqo\Params\BankAccountUpdateParams;
use Suqo\Params\ByopCredentialsParams;
use Suqo\Params\ByopFeeParams;
use Suqo\Params\CheckoutItem;
use Suqo\Params\CreateCheckoutSessionParams;
use Suqo\Params\CreateSubscriptionParams;
use Suqo\Params\CustomerBilling;
use Suqo\Params\CustomerCreateParams;
use Suqo\Params\CustomerInput;
use Suqo\Params\CustomerShipping;
use Suqo\Params\CustomerUpdateParams;
use Suqo\Params\PlanChangeParams;
use Suqo\Params\RegisterSubSellerParams;
use Suqo\Params\ResubmitSubSellerKycParams;
use Suqo\Params\UpdateSubSellerMdrParams;
use Suqo\Params\UpdateNotificationSettingsParams;
use Suqo\Params\VerifySubSellerConsentParams;
use Suqo\Params\UpdateBillingCycleParams;
use Suqo\Params\UpdateByopPaymentMethodParams;
use Suqo\Params\WebhookParams;
use Suqo\Params\WebhookUpdateParams;
use Suqo\SuqoClient;
use Suqo\Webhook;

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = rtrim(parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/', '/');
$route = $method . ' ' . ($path === '' ? '/' : $path);

// The webhook verifier is the one page that works without a key (§12).
if (!isConnected() && !in_array($route, ['GET /', 'POST /connect', 'GET /webhook', 'POST /webhook'], true)) {
    redirect('/');
}

switch ($route) {
    case 'GET /':
        if (!isConnected()) {
            view('connect');
        }

        view('dashboard', ['config' => client()->config]);

        // no break — view() exits.

    case 'POST /connect':
        assertCsrf();

        $key = post('api_key');
        $timeout = post('timeout');
        $retries = post('max_retries');

        try {
            // Config::resolve does the §4.2 validation offline: prefix check,
            // environment inference, no network involved.
            $config = Config::resolve(
                apiKey: $key,
                timeout: $timeout !== null ? (float) $timeout : null,
                maxRetries: $retries !== null ? (int) $retries : null,
            );
        } catch (SuqoConfigError $e) {
            flash('error', $e->getMessage());
            redirect('/');
        }

        $_SESSION[SESSION_KEY] = $config->apiKey;
        $_SESSION['suqo_timeout'] = $config->timeout;
        $_SESSION['suqo_retries'] = $config->maxRetries;

        flash('ok', sprintf(
            'Connected to %s (%s). The key is held in this browser session only.',
            $config->environment->value,
            $config->baseUrl,
        ));
        redirect('/');

    case 'POST /disconnect':
        assertCsrf();
        $_SESSION = [];
        session_regenerate_id(true);
        flash('info', 'Key discarded.');
        redirect('/');

    case 'GET /ping':
        // Smallest possible live call, to prove the key works.
        [$page, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->products->list(pageSize: 1));

        if ($error === null && $page !== null) {
            flash('ok', sprintf('Reachable. %d product(s) visible to this key.', $page->count));
            redirect('/');
        }

        view('dashboard', ['config' => client()->config, 'error' => $error]);

        // no break — view() exits.

    case 'GET /products':
        $page = queryInt('page');
        $pageSize = queryInt('page_size') ?? 20;
        $walkAll = query('all') === '1';

        if ($walkAll) {
            [$products, $error] = attempt(static function (SuqoClient $suqo) use ($pageSize): array {
                $collected = [];

                // Lazy: pages are fetched only as this loop consumes them.
                foreach ($suqo->products->autoPaging(pageSize: $pageSize) as $product) {
                    $collected[] = $product;

                    if (count($collected) >= 200) {
                        break;
                    }
                }

                return $collected;
            });

            view('products', [
                'products' => $products ?? [],
                'pageObject' => null,
                'error' => $error,
                'page' => null,
                'pageSize' => $pageSize,
                'walkAll' => true,
            ]);
        }

        [$pageObject, $error] = attempt(
            static fn (SuqoClient $suqo) => $suqo->products->list(page: $page, pageSize: $pageSize),
        );

        view('products', [
            'products' => $pageObject?->results ?? [],
            'pageObject' => $pageObject,
            'error' => $error,
            'page' => $page,
            'pageSize' => $pageSize,
            'walkAll' => false,
        ]);

        // no break — view() exits.

    case 'GET /subscriptions':
        $page = queryInt('page');
        $pageSize = queryInt('page_size') ?? 20;

        [$pageObject, $error] = attempt(
            static fn (SuqoClient $suqo) => $suqo->subscriptions->list(page: $page, pageSize: $pageSize),
        );

        view('subscriptions', [
            'pageObject' => $pageObject,
            'error' => $error,
            'page' => $page,
            'pageSize' => $pageSize,
        ]);

        // no break — view() exits.

    case 'GET /subscriptions/new':
        view('create', ['result' => null, 'error' => null, 'sent' => null]);

        // no break — view() exits.

    case 'POST /subscriptions':
        assertCsrf();

        $pbpId = post('pbp_id');
        $phone = post('phone');
        $fullName = post('full_name');
        $email = post('email');

        if ($pbpId === null || $phone === null || $fullName === null || $email === null) {
            flash('error', 'pbp_id, phone, full_name and email are all required by the API.');
            redirect('/subscriptions/new');
        }

        $billing = null;
        if (post('billing_business_name') !== null) {
            $billing = new CustomerBilling(
                billingBusinessName: (string) post('billing_business_name'),
                billingEmail: (string) (post('billing_email') ?? $email),
                billingAddress: (string) (post('billing_address') ?? ''),
                billingPanVat: post('billing_pan_vat'),
            );
        }

        $shipping = null;
        if (post('shipping_full_name') !== null) {
            $shipping = new CustomerShipping(
                phone: (string) (post('shipping_phone') ?? $phone),
                fullName: (string) post('shipping_full_name'),
                email: (string) (post('shipping_email') ?? $email),
                address: post('shipping_address'),
            );
        }

        $params = new CreateSubscriptionParams(
            pbpId: $pbpId,
            customer: new CustomerInput(
                phone: $phone,
                fullName: $fullName,
                email: $email,
                address: post('address'),
                billing: $billing,
                shipping: $shipping,
            ),
            returnUrl: post('return_url'),
        );

        [$result, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->subscriptions->create($params));

        view('create', ['result' => $result, 'error' => $error, 'sent' => $params->toWire()]);

        // no break — view() exits.

    case 'POST /subscriptions/cancel':
        assertCsrf();

        $id = post('subscription_id');

        if ($id === null) {
            flash('error', 'A subscription id is required.');
            redirect('/subscriptions');
        }

        [$result, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->subscriptions->cancel($id));

        if ($error !== null) {
            flash('error', describeError($error));
        } elseif ($result !== null) {
            flash('ok', $result->message);
        }

        redirect('/subscriptions');

    case 'POST /subscriptions/billing-cycle':
        assertCsrf();

        $id = post('subscription_id');
        $next = post('next_billing_cycle');

        if ($id === null || $next === null) {
            flash('error', 'Both a subscription id and a next billing cycle date are required.');
            redirect('/subscriptions');
        }

        $params = new UpdateBillingCycleParams(subscriptionId: $id, nextBillingCycle: $next);

        [$result, $error] = attempt(
            static fn (SuqoClient $suqo) => $suqo->subscriptions->updateBillingCycle($params),
        );

        if ($error !== null) {
            flash('error', describeError($error));
        } elseif ($result !== null) {
            flash('ok', $result->message);
        }

        redirect('/subscriptions');

    case 'GET /subscriptions/view':
        $id = query('id');

        if ($id === null) {
            flash('error', 'A subscription id is required.');
            redirect('/subscriptions');
        }

        [$subscription, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->subscriptions->read($id));

        view('subscription', ['subscription' => $subscription, 'error' => $error, 'id' => $id]);

        // no break — view() exits.

    case 'POST /subscriptions/resume':
        assertCsrf();

        $id = post('subscription_id');

        if ($id === null) {
            flash('error', 'A subscription id is required.');
            redirect('/subscriptions');
        }

        [$result, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->subscriptions->resume($id));

        if ($error !== null) {
            // An illegal transition answers 400 with a bare list of messages,
            // which the mapper surfaces as the error message.
            flash('error', describeError($error));
        } elseif ($result !== null) {
            flash('ok', $result->message);
        }

        redirect('/subscriptions');

    case 'POST /subscriptions/renew':
        assertCsrf();

        $id = post('subscription_id');

        if ($id === null) {
            flash('error', 'A subscription id is required.');
            redirect('/subscriptions');
        }

        [$session, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->subscriptions->renew($id));

        if ($error !== null) {
            flash('error', describeError($error));
            redirect('/subscriptions');
        }

        // Account credit pays the whole renewal: the API answers 200 with no
        // session, and there is nothing to pay.
        if ($session instanceof RenewalCoveredByCredit) {
            flash('info', sprintf(
                '%s Credit left after it: %s.',
                $session->detail ?? 'Covered by credit.',
                $session->coveredByCredit?->creditLeft ?? '-',
            ));
            redirect('/subscriptions/view?id=' . urlencode($id));
        }

        flash('ok', sprintf(
            'Renewal session %s opened — send the buyer to %s',
            $session?->publicId ?? '-',
            $session?->checkoutUrl ?? '-',
        ));
        redirect('/checkout?id=' . urlencode($session?->publicId ?? ''));

    case 'GET /customers':
        [$page, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->customers->list());

        view('customers', ['page' => $page, 'error' => $error]);

        // no break — view() exits.

    case 'POST /customers':
        assertCsrf();

        $email = post('email');

        if ($email === null) {
            flash('error', 'An email is required: it identifies the buyer.');
            redirect('/customers');
        }

        $params = new CustomerCreateParams(
            email: $email,
            phone: post('phone'),
            fullName: post('full_name'),
            address: post('address'),
        );

        [$customer, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->customers->create($params));

        if ($error !== null) {
            flash('error', describeError($error));
        } elseif ($customer !== null) {
            // An email or phone already on the account is corrected and answered
            // 200 rather than 201 — the upsert that makes a retry safe.
            flash('ok', sprintf('Recorded %s (%s).', $customer->id ?? '-', $customer->buyerEmail ?? '-'));
        }

        redirect('/customers');

    case 'POST /customers/update':
        assertCsrf();

        $id = post('customer_id');

        if ($id === null) {
            flash('error', 'A customer id (cus_…) is required.');
            redirect('/customers');
        }

        // '' is a real value here — it clears the field — so the blank-to-null
        // helper is bypassed deliberately for the clearable fields.
        $clearable = static function (string $name): ?string {
            $value = $_POST[$name] ?? null;

            return is_string($value) && trim($value) !== '' ? trim($value) : null;
        };

        $clear = $_POST['clear'] ?? [];
        $clear = is_array($clear) ? $clear : [];

        $params = new CustomerUpdateParams(
            fullName: in_array('full_name', $clear, true) ? '' : $clearable('full_name'),
            email: $clearable('email'),
            address: in_array('address', $clear, true) ? '' : $clearable('address'),
        );

        [$customer, $error] = attempt(
            static fn (SuqoClient $suqo) => $suqo->customers->update($id, $params),
        );

        if ($error !== null) {
            flash('error', describeError($error));
        } elseif ($customer !== null) {
            flash('ok', sprintf('Updated %s. Body sent: %s', $customer->id ?? '-', json_encode($params->toWire())));
        }

        redirect('/customers');

    case 'GET /checkout':
        $id = query('id');
        $detail = null;
        $error = null;

        if ($id !== null) {
            [$detail, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->checkoutSessions->read($id));
        }

        view('checkout', ['session' => null, 'detail' => $detail, 'error' => $error, 'sent' => null, 'id' => $id]);

        // no break — view() exits.

    case 'POST /checkout':
        assertCsrf();

        $items = [];
        $pbpId = post('pbp_id');

        if ($pbpId !== null) {
            $items[] = CheckoutItem::billingPeriod($pbpId);
        }

        $inlineName = post('item_name');
        $inlineAmount = post('item_amount');

        if ($inlineName !== null && $inlineAmount !== null) {
            $items[] = CheckoutItem::inline(
                name: $inlineName,
                amount: $inlineAmount,
                intervalType: post('item_interval_type') ?? 'one_time',
                intervalCount: (int) (post('item_interval_count') ?? '0'),
                discountAmount: post('item_discount_amount'),
            );
        }

        $returnUrl = post('return_url');

        if ($items === [] || $returnUrl === null) {
            flash('error', 'At least one item and a return_url are required.');
            redirect('/checkout');
        }

        $params = new CreateCheckoutSessionParams(
            items: $items,
            returnUrl: $returnUrl,
            customerId: post('customer_id'),
        );

        [$session, $error] = attempt(
            static fn (SuqoClient $suqo) => $suqo->checkoutSessions->create($params),
        );

        $detail = null;

        if ($session !== null && $session->publicId !== null) {
            // Read it straight back: a session is servable only while it is open.
            [$detail] = attempt(
                static fn (SuqoClient $suqo) => $suqo->checkoutSessions->read((string) $session->publicId),
            );
        }

        view('checkout', [
            'session' => $session,
            'detail' => $detail,
            'error' => $error,
            'sent' => $params->toWire(),
            'id' => $session?->publicId,
        ]);

        // no break — view() exits.

    case 'GET /webhooks':
        [$webhooks, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->webhooks->list());
        [$secret] = attempt(static fn (SuqoClient $suqo) => $suqo->webhooks->secret());

        view('webhooks', ['webhooks' => $webhooks ?? [], 'secret' => $secret, 'error' => $error]);

        // no break — view() exits.

    case 'POST /webhooks':
        assertCsrf();

        $event = post('event');
        $endpointUrl = post('endpoint_url');

        if ($event === null || $endpointUrl === null) {
            flash('error', 'An event and an https endpoint URL are both required.');
            redirect('/webhooks');
        }

        $params = new WebhookParams(
            event: WebhookEvent::parse($event) ?? $event,
            endpointUrl: $endpointUrl,
        );

        [$webhook, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->webhooks->create($params));

        if ($error !== null) {
            // https only, must resolve, and must resolve only to public
            // addresses — localhost and a split-horizon host are both refused.
            flash('error', describeError($error));
        } elseif ($webhook !== null) {
            flash('ok', sprintf('Registered %s for %s.', $webhook->id ?? '-', $endpointUrl));
        }

        redirect('/webhooks');

    case 'POST /webhooks/toggle':
        assertCsrf();

        $id = post('webhook_id');
        $active = post('is_active') === '1';

        if ($id === null) {
            flash('error', 'A webhook id (whk_…) is required.');
            redirect('/webhooks');
        }

        // The whole body is {"is_active": …}: PATCH sends only what was set.
        $params = new WebhookUpdateParams(isActive: $active);

        [$webhook, $error] = attempt(
            static fn (SuqoClient $suqo) => $suqo->webhooks->update($id, $params),
        );

        if ($error !== null) {
            flash('error', describeError($error));
        } elseif ($webhook !== null) {
            flash('ok', sprintf('%s is now %s.', $webhook->id ?? '-', ($webhook->isActive ?? false) ? 'active' : 'paused'));
        }

        redirect('/webhooks');

    case 'POST /webhooks/test':
        assertCsrf();

        $id = post('webhook_id');

        if ($id === null) {
            flash('error', 'A webhook id (whk_…) is required.');
            redirect('/webhooks');
        }

        [$result, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->webhooks->testDelivery($id));

        if ($error !== null) {
            flash('error', describeError($error));
        } elseif ($result !== null) {
            // 202 means queued, not delivered. deliveryId is the
            // X-SUQO-Delivery-Id the endpoint will receive.
            flash('ok', sprintf('%s Delivery id: %s', $result->detail, $result->deliveryId ?? '-'));
        }

        redirect('/webhooks');

    case 'POST /webhooks/delete':
        assertCsrf();

        $id = post('webhook_id');

        if ($id === null) {
            flash('error', 'A webhook id (whk_…) is required.');
            redirect('/webhooks');
        }

        [, $error] = attempt(static function (SuqoClient $suqo) use ($id): bool {
            $suqo->webhooks->delete($id);

            return true;
        });

        if ($error !== null) {
            flash('error', describeError($error));
        } else {
            flash('ok', sprintf('Deleted %s. Past delivery records are kept.', $id));
        }

        redirect('/webhooks');

    case 'GET /endpoints':
        // The page was renamed; keep old bookmarks working.
        redirect('/webhooks');

    case 'POST /act':
        assertCsrf();

        $account = post('account');

        if ($account === null) {
            flash('error', 'A sub-seller id (usr_…) is required.');
            redirect('/sub-sellers');
        }

        try {
            // withAccount() validates the id offline: blank or a control
            // character raises SuqoConfigError before any request.
            client(asOwner: true)->withAccount($account);
        } catch (SuqoConfigError $e) {
            flash('error', $e->getMessage());
            redirect('/sub-sellers');
        }

        $_SESSION[ACCOUNT_KEY] = $account;
        flash('ok', sprintf('Acting as %s: every request now carries the Suqo-Account header.', $account));
        redirect('/customers');

    case 'POST /act/stop':
        assertCsrf();
        unset($_SESSION[ACCOUNT_KEY]);
        flash('info', 'Back to the key\'s own account.');
        redirect('/sub-sellers');

    case 'POST /subscriptions/change':
        assertCsrf();

        $id = post('subscription_id');

        if ($id === null) {
            flash('error', 'A subscription id is required.');
            redirect('/subscriptions');
        }

        $pbpId = post('pbp_id');
        $inlineName = post('item_name');
        $inlineAmount = post('item_amount');

        if ($pbpId !== null) {
            $params = PlanChangeParams::billingPeriod($pbpId);
        } elseif ($inlineName !== null && $inlineAmount !== null) {
            $params = PlanChangeParams::inline(
                name: $inlineName,
                amount: $inlineAmount,
                intervalType: post('item_interval_type') ?? 'month',
                intervalCount: (int) (post('item_interval_count') ?? '1'),
            );
        } else {
            flash('error', 'Give a pbp_id, or an inline name and amount.');
            redirect('/subscriptions/view?id=' . urlencode($id));
        }

        // Left unset, the API prorates immediately.
        $mode = post('proration_mode');

        if ($mode !== null) {
            $params = $params->withProrationMode($mode);
        }

        $apply = post('action') === 'apply';

        [$quote, $changeError] = attempt(
            static fn (SuqoClient $suqo) => $apply
                ? $suqo->subscriptions->change($id, $params)
                : $suqo->subscriptions->changePreview($id, $params),
        );
        [$subscription, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->subscriptions->read($id));

        view('subscription', [
            'subscription' => $subscription,
            'error' => $changeError ?? $error,
            'id' => $id,
            'quote' => $quote,
            'applied' => $apply,
            'sent' => $params->toWire(),
        ]);

        // no break — view() exits.

    case 'POST /subscriptions/scheduled-change/cancel':
        assertCsrf();

        $id = post('subscription_id');

        if ($id === null) {
            flash('error', 'A subscription id is required.');
            redirect('/subscriptions');
        }

        [, $error] = attempt(static function (SuqoClient $suqo) use ($id): bool {
            $suqo->subscriptions->cancelScheduledChange($id);

            return true;
        });

        flash(
            $error !== null ? 'error' : 'ok',
            $error !== null ? describeError($error) : 'Scheduled plan change withdrawn. The subscription renews on its current plan.',
        );
        redirect('/subscriptions/view?id=' . urlencode($id));

    case 'GET /payouts':
        $page = queryInt('page');
        $lookup = query('id');
        $detail = null;
        $detailError = null;

        if ($lookup !== null) {
            [$detail, $detailError] = attempt(static fn (SuqoClient $suqo) => $suqo->payouts->read($lookup));
        }

        [$pageObject, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->payouts->list(page: $page));

        view('payouts', [
            'pageObject' => $pageObject,
            'error' => $detailError ?? $error,
            'page' => $page ?? 1,
            'detail' => $detail,
        ]);

        // no break — view() exits.

    case 'POST /payouts':
        assertCsrf();

        [$payout, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->payouts->create());

        if ($error !== null) {
            // The 400 names its reason in a `code` field:
            // pending_payout_request_exists, bank_account_not_verified, …
            flash('error', describeError($error) . ' code: ' . ($error->fieldErrors['code'][0] ?? '-'));
            redirect('/payouts');
        }

        flash('ok', sprintf('Requested %s, net %s.', $payout?->payoutId ?? '-', $payout?->netAmount ?? '-'));
        redirect('/payouts?id=' . urlencode($payout?->payoutId ?? ''));

    case 'GET /bank-accounts':
        $lookup = query('id');
        $detail = null;
        $detailError = null;

        if ($lookup !== null) {
            [$detail, $detailError] = attempt(static fn (SuqoClient $suqo) => $suqo->bankAccounts->read($lookup));
        }

        [$accounts, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->bankAccounts->list());

        view('bank-accounts', [
            'accounts' => $accounts ?? [],
            'error' => $detailError ?? $error,
            'detail' => $detail,
        ]);

        // no break — view() exits.

    case 'POST /bank-accounts':
        assertCsrf();

        $bankName = post('bank_name');
        $accountName = post('account_name');
        $accountNumber = post('account_number');
        $branch = post('branch');

        if ($bankName === null || $accountName === null || $accountNumber === null || $branch === null) {
            flash('error', 'Bank, account name, account number and branch are all required.');
            redirect('/bank-accounts');
        }

        [$account, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->bankAccounts->create(
            new BankAccountParams(
                bankName: $bankName,
                accountName: $accountName,
                accountNumber: $accountNumber,
                branch: $branch,
            ),
        ));

        if ($error !== null) {
            flash('error', describeError($error));
        } elseif ($account !== null) {
            flash('ok', sprintf('Added account %d, unverified. Send its code, then verify.', $account->id ?? 0));
        }

        redirect('/bank-accounts');

    case 'POST /bank-accounts/otp':
        assertCsrf();

        $id = post('account_id');

        if ($id === null) {
            flash('error', 'A bank account id (bnkac_…) is required.');
            redirect('/bank-accounts');
        }

        [$result, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->bankAccounts->sendOtp($id));

        flash($error !== null ? 'error' : 'ok', $error !== null ? describeError($error) : ($result?->detail ?? ''));
        redirect('/bank-accounts');

    case 'POST /bank-accounts/update':
        assertCsrf();

        $id = post('account_id');
        $code = post('code');

        if ($id === null || $code === null || !ctype_digit($code)) {
            flash('error', 'The account id and the emailed 6-digit code are both required.');
            redirect('/bank-accounts');
        }

        // Only the fields filled in are sent beside the code.
        $params = new BankAccountUpdateParams(
            code: (int) $code,
            bankName: post('bank_name'),
            accountName: post('account_name'),
            accountNumber: post('account_number'),
            branch: post('branch'),
        );

        [$account, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->bankAccounts->update($id, $params));

        if ($error !== null) {
            flash('error', describeError($error));
        } elseif ($account !== null) {
            flash('ok', sprintf('Account %s verified at %s.', $account->id ?? '-', $account->verifiedAt ?? '-'));
        }

        redirect('/bank-accounts?id=' . urlencode($id));

    case 'POST /bank-accounts/delete':
        assertCsrf();

        $id = post('account_id');

        if ($id === null) {
            flash('error', 'A bank account id (bnkac_…) is required.');
            redirect('/bank-accounts');
        }

        [, $error] = attempt(static function (SuqoClient $suqo) use ($id): bool {
            $suqo->bankAccounts->delete($id);

            return true;
        });

        flash($error !== null ? 'error' : 'ok', $error !== null ? describeError($error) : sprintf('Deleted account %s.', $id));
        redirect('/bank-accounts');

    case 'GET /byop':
        [$methods, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->byop->paymentMethods());

        view('byop', ['methods' => $methods ?? [], 'error' => $error]);

        // no break — view() exits.

    case 'POST /byop/status':
        assertCsrf();

        $paymentTypeId = post('payment_type_id');
        $isActive = post('is_active');

        if ($paymentTypeId === null || !in_array($isActive, ['true', 'false'], true)) {
            flash('error', 'Pick a payment method and whether to turn it on or off.');
            redirect('/byop');
        }

        [$result, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->byop->updatePaymentMethod(
            $paymentTypeId,
            new UpdateByopPaymentMethodParams(isActive: $isActive === 'true'),
        ));

        // A SuqoConfigError has already flashed; both are null then.
        if ($error !== null) {
            flash('error', describeError($error));
        } elseif ($result !== null) {
            flash('ok', sprintf('%s is now %s.', $result->alias ?? $result->paymentType ?? $paymentTypeId, $result->isActive ? 'on' : 'off'));
        }
        redirect('/byop');

    case 'POST /byop/credentials':
        assertCsrf();

        $paymentTypeId = post('payment_type_id');
        $fields = json_decode((string) post('fields'), true);

        if ($paymentTypeId === null || !is_array($fields) || $fields === [] || array_is_list($fields)) {
            flash('error', 'Pick a payment method and give its credential fields as a JSON object.');
            redirect('/byop');
        }

        [$result, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->byop->updateCredentials(
            $paymentTypeId,
            new ByopCredentialsParams($fields),
        ));

        flash(
            $error !== null ? 'error' : 'ok',
            $error !== null ? describeError($error) : ($result?->detail ?? '') . ' Checked in the background: reload to see is_verified.',
        );
        redirect('/byop');

    case 'POST /byop/fee':
        assertCsrf();

        $paymentTypeId = post('payment_type_id');

        if ($paymentTypeId === null) {
            flash('error', 'Pick a payment method.');
            redirect('/byop');
        }

        // Blank clears the fee: processing_fee is always sent, null included.
        $fee = post('processing_fee');

        [$result, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->byop->updateFee(
            $paymentTypeId,
            new ByopFeeParams($fee),
        ));

        flash(
            $error !== null ? 'error' : 'ok',
            $error !== null ? describeError($error) : sprintf('Processing fee is now %s.', $result?->processingFee ?? 'cleared'),
        );
        redirect('/byop');

    case 'GET /sub-sellers':
        // Sub-sellers are managed by the key's own account only: the API
        // refuses these calls under Suqo-Account, so they skip the header.
        [$subs, $error] = attempt(static function (SuqoClient $suqo): array {
            $collected = [];

            foreach ($suqo->subSellers->autoPaging() as $sub) {
                $collected[] = $sub;

                if (count($collected) >= 200) {
                    break;
                }
            }

            return $collected;
        }, asOwner: true);

        view('sub-sellers', ['subs' => $subs ?? [], 'error' => $error]);

        // no break — view() exits.

    case 'POST /sub-sellers/register':
        assertCsrf();

        $document = uploaded('registration_document');
        $required = ['email', 'legal_business_name', 'contact_person_name', 'business_address'];
        $missing = array_values(array_filter($required, static fn (string $field): bool => post($field) === null));

        if ($missing !== [] || $document === null) {
            flash('error', 'Required: ' . implode(', ', [...$missing, ...($document === null ? ['registration_document'] : [])]) . '.');
            redirect('/sub-sellers');
        }

        // Without a tax document type and number the KYC stays KYC_INCOMPLETE
        // until a resubmission sends them.
        $params = new RegisterSubSellerParams(
            email: (string) post('email'),
            legalBusinessName: (string) post('legal_business_name'),
            contactPersonName: (string) post('contact_person_name'),
            businessAddress: (string) post('business_address'),
            registrationDocument: $document,
            taxDocumentType: post('tax_document_type'),
            number: post('number'),
            phone: post('phone'),
            businessLogo: uploaded('business_logo'),
        );

        [$result, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->subSellers->register($params), asOwner: true);

        if ($error !== null) {
            flash('error', describeError($error));
        } elseif ($result?->result === SubSellerRegistration::CONSENT_REQUESTED) {
            // The email is already on SUQO: nothing was created.
            flash('info', sprintf('%s Consent id: %s', $result->detail ?? '', $result->consentId ?? '-'));
            $_SESSION['suqo_consent'] = $result->consentId;
        } elseif ($result?->subSeller !== null) {
            flash('ok', sprintf('Registered %s, KYC %s.', $result->subSeller->id ?? '-', $result->subSeller->kyc?->status ?? '-'));
        }

        redirect('/sub-sellers');

    case 'POST /sub-sellers/consent':
        assertCsrf();

        $email = post('email');

        if ($email === null) {
            flash('error', 'An email is required.');
            redirect('/sub-sellers');
        }

        [$consent, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->subSellers->requestConsent($email), asOwner: true);

        if ($error !== null) {
            flash('error', describeError($error));
        } elseif ($consent !== null) {
            // The same answer whether or not the email belongs to a business.
            flash('info', sprintf('%s Consent id: %s', $consent->detail, $consent->consentId ?? '-'));
            $_SESSION['suqo_consent'] = $consent->consentId;
        }

        redirect('/sub-sellers');

    case 'POST /sub-sellers/verify':
        assertCsrf();

        $consentId = post('consent_id');
        $code = post('code');

        if ($consentId === null || $code === null) {
            flash('error', 'The consent id and the code the business gave you are both required.');
            redirect('/sub-sellers');
        }

        [$sub, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->subSellers->verifyConsent($consentId, new VerifySubSellerConsentParams(code: $code)), asOwner: true);

        if ($error !== null) {
            flash('error', describeError($error));
        } elseif ($sub !== null) {
            unset($_SESSION['suqo_consent']);
            flash('ok', sprintf('You now act for %s (%s).', $sub->id ?? '-', $sub->legalBusinessName ?? $sub->email ?? '-'));
        }

        redirect('/sub-sellers');

    case 'POST /sub-sellers/kyc':
        assertCsrf();

        $id = post('sub_seller_id');

        if ($id === null) {
            flash('error', 'A sub-seller id (usr_…) is required.');
            redirect('/sub-sellers');
        }

        // Only what is filled in is sent; the SDK refuses an empty one before
        // any request.
        $params = new ResubmitSubSellerKycParams(
            legalBusinessName: post('legal_business_name'),
            contactPersonName: post('contact_person_name'),
            businessAddress: post('business_address'),
            taxDocumentType: post('tax_document_type'),
            number: post('number'),
            registrationDocument: uploaded('registration_document'),
            businessLogo: uploaded('business_logo'),
        );

        [$sub, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->subSellers->resubmitKyc($id, $params), asOwner: true);

        if ($error !== null) {
            flash('error', describeError($error));
        } elseif ($sub !== null) {
            flash('ok', sprintf('Resubmitted %s, KYC now %s.', $sub->id ?? '-', $sub->kyc?->status ?? '-'));
        }

        redirect('/sub-sellers');

    case 'POST /sub-sellers/mdr':
        assertCsrf();

        $id = post('sub_seller_id');

        if ($id === null) {
            flash('error', 'A sub-seller id (usr_…) is required.');
            redirect('/sub-sellers');
        }

        $action = post('action') ?? 'read';

        // A PATCH: a blank field is left out; clear sends both null.
        $params = match ($action) {
            'clear' => UpdateSubSellerMdrParams::clear(),
            'update' => new UpdateSubSellerMdrParams(post('mdr_type'), post('mdr_value')),
            default => null,
        };

        [$mdr, $error] = attempt(
            static fn (SuqoClient $suqo) => $params === null
                ? $suqo->subSellers->retrieveMdr($id)
                : $suqo->subSellers->updateMdr($id, $params),
            asOwner: true,
        );

        if ($error !== null) {
            flash('error', describeError($error));
        } elseif ($mdr !== null) {
            flash($params === null ? 'info' : 'ok', sprintf(
                'MDR on %s: %s.%s',
                $id,
                $mdr->mdrType === null ? 'none' : $mdr->mdrType . ' ' . ($mdr->mdrValue ?? '-'),
                $params === null ? '' : ' Body sent: ' . json_encode($params->toWire()),
            ));
        }

        redirect('/sub-sellers');

    case 'GET /account':
        // The account this session runs as: your own, or the one you act for.
        [$account, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->accountDetails->retrieve());

        view('account', ['account' => $account, 'error' => $error]);

        // no break — view() exits.

    case 'GET /fee-invoices':
        $page = queryInt('page');

        // Your own account's invoices: the SDK refuses this on a withAccount()
        // client, so it always runs as the key's owner.
        [$pageObject, $error] = attempt(
            static fn (SuqoClient $suqo) => $suqo->feeInvoices->list(page: $page),
            asOwner: true,
        );

        view('fee-invoices', ['pageObject' => $pageObject, 'error' => $error, 'page' => $page ?? 1]);

        // no break — view() exits.

    case 'GET /notifications':
        $settings = null;
        $error = null;

        if (actingAccount() !== null) {
            [$settings, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->notificationSettings->retrieve());
        }

        view('notifications', ['settings' => $settings, 'error' => $error]);

        // no break — view() exits.

    case 'POST /notifications':
        assertCsrf();

        // Both switches are sent: an unticked box is an explicit false.
        $params = new UpdateNotificationSettingsParams(
            buyerEmailNotificationsEnabled: post('buyer_email') === '1',
            buyerSmsNotificationsEnabled: post('buyer_sms') === '1',
        );

        [$settings, $error] = attempt(static fn (SuqoClient $suqo) => $suqo->notificationSettings->update($params));

        if ($error !== null) {
            flash('error', describeError($error));
        } else {
            flash('ok', 'Saved. Body sent: ' . json_encode($params->toWire()));
        }

        redirect('/notifications');

    case 'GET /webhook':
        view('webhook', ['verified' => null, 'input' => []]);

        // no break — view() exits.

    case 'POST /webhook':
        assertCsrf();

        $rawBody = $_POST['raw_body'] ?? '';
        $rawBody = is_string($rawBody) ? $rawBody : '';
        $secret = post('secret') ?? '';
        $signature = post('signature');
        $timestamp = post('timestamp');
        $maxAge = post('max_age');

        // Convenience: sign the pasted bytes the way a sender would, so the page
        // is demonstrable without a real delivery.
        if (post('action') === 'sign') {
            $timestamp = (string) time();
            $signature = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
            flash('info', 'Signed the body below with the secret at the current timestamp.');
        }

        $verified = Webhook::verify(
            rawBody: $rawBody,
            signature: $signature,
            timestamp: $timestamp,
            secret: $secret,
            maxAge: $maxAge !== null && ctype_digit($maxAge) ? (int) $maxAge : 300,
        );

        view('webhook', [
            'verified' => $verified,
            'input' => [
                'raw_body' => $rawBody,
                'secret' => $secret,
                'signature' => $signature,
                'timestamp' => $timestamp,
                'max_age' => $maxAge,
            ],
        ]);

        // no break — view() exits.

    default:
        http_response_code(404);
        view('notfound');
}

