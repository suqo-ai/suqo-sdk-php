<?php

declare(strict_types=1);

namespace Suqo\Resource;

use Generator;
use Suqo\Cancellation;
use Suqo\Endpoints;
use Suqo\Exception\SuqoConfigError;
use Suqo\Model\FeeInvoice;
use Suqo\Model\Page;
use Suqo\Pagination;

/**
 * Fee invoices: the ones you issued to your sub-sellers, plus SUQO's
 * invoices on your links.
 *
 * Only the key's own account reads them, and it needs a verified KYC. Every
 * call here throws SuqoConfigError, before any request, on a client built with
 * {@see \Suqo\SuqoClient::withAccount()}.
 */
final class FeeInvoices extends AbstractResource
{
    /**
     * GET fees/invoices — newest period first.
     *
     * @return Page<FeeInvoice>
     *
     * @throws \Suqo\Exception\SuqoError
     */
    public function list(
        ?int $page = null,
        ?int $pageSize = null,
        ?Cancellation $cancellation = null,
    ): Page {
        $this->assertOwnAccount('list');

        $response = $this->transport->request(
            'GET',
            Endpoints::FEE_INVOICES,
            null,
            self::pageQuery($page, $pageSize),
            $cancellation,
        );

        return Page::fromWire(
            $response->object(),
            static fn (array $record): FeeInvoice => FeeInvoice::fromWire($record),
        );
    }

    /**
     * A lazy sequence of fee invoices across every page.
     *
     * @return Generator<int, FeeInvoice>
     *
     * @throws \Suqo\Exception\SuqoError
     */
    public function autoPaging(
        ?int $page = null,
        ?int $pageSize = null,
        ?Cancellation $cancellation = null,
    ): Generator {
        $this->assertOwnAccount('autoPaging');

        return Pagination::autoPage(
            $this->transport,
            $this->transport->url(Endpoints::FEE_INVOICES, self::pageQuery($page, $pageSize)),
            static fn (array $record): FeeInvoice => FeeInvoice::fromWire($record),
            $cancellation,
        );
    }

    private function assertOwnAccount(string $method): void
    {
        if ($this->transport->account() !== null) {
            throw new SuqoConfigError(sprintf(
                "feeInvoices->%s() reads your own account's fee invoices and can't be sent with an account. "
                . 'Call it on a client without withAccount().',
                $method,
            ));
        }
    }
}
