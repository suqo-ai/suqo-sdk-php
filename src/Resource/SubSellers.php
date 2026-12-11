<?php

declare(strict_types=1);

namespace Suqo\Resource;

use Generator;
use Suqo\Cancellation;
use Suqo\Endpoints;
use Suqo\Exception\SuqoConfigError;
use Suqo\Model\Page;
use Suqo\Model\SubSeller;
use Suqo\Model\SubSellerConsent;
use Suqo\Model\SubSellerRegistration;
use Suqo\Pagination;
use Suqo\Params\RegisterSubSellerParams;
use Suqo\Params\ResubmitSubSellerKycParams;
use Suqo\Params\VerifySubSellerConsentParams;

/**
 * The sub-sellers resource: the businesses your account acts for.
 *
 * Only the key's own account manages them. Every call here throws
 * SuqoConfigError, before any request, on a client built with
 * {@see \Suqo\SuqoClient::withAccount()}.
 */
final class SubSellers extends AbstractResource
{
    /**
     * GET sub-sellers — newest first. Deactivated ones are left out.
     *
     * @return Page<SubSeller>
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
            Endpoints::SUB_SELLERS,
            null,
            self::pageQuery($page, $pageSize),
            $cancellation,
        );

        return Page::fromWire(
            $response->object(),
            static fn (array $record): SubSeller => SubSeller::fromWire($record),
        );
    }

    /**
     * A lazy sequence of sub-sellers across every page.
     *
     * @return Generator<int, SubSeller>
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
            $this->transport->url(Endpoints::SUB_SELLERS, self::pageQuery($page, $pageSize)),
            static fn (array $record): SubSeller => SubSeller::fromWire($record),
            $cancellation,
        );
    }

    /**
     * POST sub-sellers/registration — create a business and submit its KYC, as
     * `multipart/form-data`.
     *
     * When the email already holds a SUQO account nothing is created: the API
     * answers 202 and asks that business for consent. The result says which:
     * `SubSellerRegistration::CREATED` (with `subSeller`) or
     * `SubSellerRegistration::CONSENT_REQUESTED` (with `consentId`).
     *
     * @throws \Suqo\Exception\SuqoError
     */
    public function register(
        RegisterSubSellerParams $params,
        ?Cancellation $cancellation = null,
    ): SubSellerRegistration {
        $this->assertOwnAccount('register');

        $response = $this->transport->requestMultipart(
            'POST',
            Endpoints::SUB_SELLER_REGISTRATION,
            $params->toWire(),
            $cancellation,
        );

        return SubSellerRegistration::fromWire($response->object());
    }

    /**
     * POST sub-sellers/registration with only an email — ask a business already
     * on SUQO to let you act for it. A one-time code goes to its registered
     * email; pass it to {@see self::verifyConsent()}.
     *
     * An email with no account behind it is a registration missing its KYC
     * fields, and is refused with 400. Not an API operation of its own: Naming
     * Map §11 registers the name.
     *
     * @throws \Suqo\Exception\SuqoError
     */
    public function requestConsent(string $email, ?Cancellation $cancellation = null): SubSellerConsent
    {
        $this->assertOwnAccount('requestConsent');

        $response = $this->transport->requestMultipart(
            'POST',
            Endpoints::SUB_SELLER_REGISTRATION,
            ['email' => $email],
            $cancellation,
        );

        return SubSellerConsent::fromWire($response->object());
    }

    /**
     * POST sub-sellers/consent/{consent_id}/verify — the code the business gave
     * you. On success you act for it, and it is returned.
     *
     * @throws \Suqo\Exception\SuqoError
     */
    public function verifyConsent(
        string $consentId,
        VerifySubSellerConsentParams $params,
        ?Cancellation $cancellation = null,
    ): SubSeller {
        $this->assertOwnAccount('verifyConsent');

        $response = $this->transport->request(
            'POST',
            Endpoints::subSellerConsentVerify($consentId),
            $params->toWire(),
            [],
            $cancellation,
        );

        return SubSeller::fromWire($response->object());
    }

    /**
     * PATCH sub-sellers/{id}/kyc — send a sub-seller's KYC again, after a
     * rejection or to complete it.
     *
     * @throws \Suqo\Exception\SuqoConfigError When `$params` sets no field,
     *         before any request.
     * @throws \Suqo\Exception\SuqoError
     */
    public function resubmitKyc(
        string $subSellerId,
        ResubmitSubSellerKycParams $params,
        ?Cancellation $cancellation = null,
    ): SubSeller {
        $this->assertOwnAccount('resubmitKyc');

        $fields = $params->toWire();

        if ($fields === []) {
            throw new SuqoConfigError('subSellers->resubmitKyc() needs at least one field to resubmit.');
        }

        $response = $this->transport->requestMultipart(
            'PATCH',
            Endpoints::subSellerKyc($subSellerId),
            $fields,
            $cancellation,
        );

        return SubSeller::fromWire($response->object());
    }

    /**
     * These calls manage the key's own sub-sellers, which the API refuses under
     * the Suqo-Account header. Failing here names the fix instead of a 403.
     *
     * @throws SuqoConfigError
     */
    private function assertOwnAccount(string $method): void
    {
        if ($this->transport->account() !== null) {
            throw new SuqoConfigError(sprintf(
                "subSellers->%s() manages your own sub-sellers and can't be sent with an account. "
                . 'Call it on a client without withAccount().',
                $method,
            ));
        }
    }
}
