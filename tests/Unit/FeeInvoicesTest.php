<?php

declare(strict_types=1);

namespace Suqo\Tests\Unit;

use Suqo\Exception\SuqoConfigError;
use Suqo\Model\FeeInvoice;
use Suqo\Resource\FeeInvoices;
use Suqo\SuqoClient;
use Suqo\Tests\Support\MockHttpClient;
use Suqo\Tests\Support\TransportTestCase;

/**
 * Fee invoices — `GET /fees/invoices/`.
 */
final class FeeInvoicesTest extends TransportTestCase
{
    public function testListHitsItsRouteWithThePageQuery(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::page());

        (new FeeInvoices($this->transport($client)))->list(page: 2, pageSize: 10);

        self::assertStringContainsString('/api/v1/fees/invoices/?page=2&page_size=10', $client->lastRequest()->url);
    }

    public function testListIsAGet(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::page());

        (new FeeInvoices($this->transport($client)))->list();

        self::assertSame('GET', $client->lastRequest()->method);
    }

    public function testListDecodesAnInvoiceYouIssued(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::page());

        $invoice = (new FeeInvoices($this->transport($client)))->list()->results[0];

        self::assertSame(
            ['FI-2026-0001', 'usr_parent01', 'usr_8c1d2e3f4', '2026-11-01', 'live', '1250.500', '0.000', null, 'open'],
            [$invoice->number, $invoice->issuer, $invoice->payer, $invoice->period, $invoice->mode, $invoice->amount, $invoice->paidAmount, $invoice->paidAt, $invoice->status],
        );
    }

    public function testListDecodesAPaidSuqoInvoice(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::page());

        $invoice = (new FeeInvoices($this->transport($client)))->list()->results[1];

        self::assertSame(['suqo', 'paid', '2026-11-05T09:00:00Z'], [$invoice->issuer, $invoice->status, $invoice->paidAt]);
    }

    public function testListReadsTheCount(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::page());

        self::assertSame(2, (new FeeInvoices($this->transport($client)))->list()->count);
    }

    public function testAutoPagingYieldsEveryInvoice(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::page());

        $numbers = array_map(
            static fn (FeeInvoice $invoice): ?string => $invoice->number,
            iterator_to_array((new FeeInvoices($this->transport($client)))->autoPaging(), false),
        );

        self::assertSame(['FI-2026-0001', 'SQ-2026-0042'], $numbers);
    }

    public function testEveryCallIsRefusedWhileActingAsASubSeller(): void
    {
        $http = new MockHttpClient();
        $shop = (new SuqoClient(apiKey: self::KEY, httpClient: $http))->withAccount('usr_8c1d2e3f4');

        try {
            $shop->feeInvoices->list();
            self::fail('Expected SuqoConfigError.');
        } catch (SuqoConfigError) {
            self::assertSame(0, $http->attempts());
        }
    }

    public function testTheResourceIsWiredOntoTheClient(): void
    {
        self::assertInstanceOf(
            FeeInvoices::class,
            (new SuqoClient(apiKey: self::KEY, httpClient: new MockHttpClient()))->feeInvoices,
        );
    }

    /** @return array<string, mixed> */
    private static function page(): array
    {
        return [
            'count' => 2,
            'next' => null,
            'previous' => null,
            'results' => [
                [
                    'number' => 'FI-2026-0001',
                    'issuer' => 'usr_parent01',
                    'payer' => 'usr_8c1d2e3f4',
                    'period' => '2026-11-01',
                    'mode' => 'live',
                    'amount' => '1250.500',
                    'paid_amount' => '0.000',
                    'paid_at' => null,
                    'status' => 'open',
                ],
                [
                    'number' => 'SQ-2026-0042',
                    'issuer' => 'suqo',
                    'payer' => 'usr_parent01',
                    'period' => '2026-11-01',
                    'mode' => 'live',
                    'amount' => '300.000',
                    'paid_amount' => '300.000',
                    'paid_at' => '2026-11-05T09:00:00Z',
                    'status' => 'paid',
                ],
            ],
        ];
    }
}
