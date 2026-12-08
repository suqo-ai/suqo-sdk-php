<?php

declare(strict_types=1);

namespace Suqo\Resource;

use Generator;
use Suqo\Cancellation;
use Suqo\Endpoints;
use Suqo\Model\Page;
use Suqo\Model\SubSeller;
use Suqo\Model\SubSellerConsent;
use Suqo\Pagination;
use Suqo\Params\SubSellerKycParams;
use Suqo\Params\SubSellerRegistrationParams;

/**
 * The sub-sellers resource: the businesses your account acts for.
 *
 * Only the key's own account manages them. Every call here is refused with 403
 * on a client built with {@see \Suqo\SuqoClient::withAccount()}.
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
        return Pagination::autoPage(
            $this->transport,
            $this->transport->url(Endpoints::SUB_SELLERS, self::pageQuery($page, $pageSize)),
            static fn (array $record): SubSeller => SubSeller::fromWire($record),
            $cancellation,
        );
    }

    /**
     * POST sub-sellers/registration — create a business and submit its KYC.
     *
     * When the email already holds a SUQO account nothing is created: the API
     * answers 202 and asks that business for consent, so this returns a
     * {@see SubSellerConsent} instead of a {@see SubSeller}.
     *
     * @throws \Suqo\Exception\SuqoError
     */
    public function register(
        SubSellerRegistrationParams $params,
        ?Cancellation $cancellation = null,
    ): SubSeller|SubSellerConsent {
        $response = $this->transport->requestMultipart(
            'POST',
            Endpoints::SUB_SELLER_REGISTRATION,
            $params->toWire(),
            $cancellation,
        );

        $body = $response->object();

        // Told apart by shape, not status (I3): only the 202 consent answer
        // carries a consent_id.
        if (array_key_exists('consent_id', $body)) {
            return SubSellerConsent::fromWire($body);
        }

        return SubSeller::fromWire($body);
    }

    /**
     * POST sub-sellers/registration with only an email — ask a business already
     * on SUQO to let you act for it. A one-time code goes to its registered
     * email; pass it to {@see self::verifyConsent()}.
     *
     * An email with no account behind it is a registration missing its KYC
     * fields, and is refused with 400.
     *
     * @throws \Suqo\Exception\SuqoError
     */
    public function requestConsent(string $email, ?Cancellation $cancellation = null): SubSellerConsent
    {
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
        string $code,
        ?Cancellation $cancellation = null,
    ): SubSeller {
        $response = $this->transport->request(
            'POST',
            Endpoints::subSellerConsentVerify($consentId),
            ['code' => $code],
            [],
            $cancellation,
        );

        return SubSeller::fromWire($response->object());
    }

    /**
     * PATCH sub-sellers/{id}/kyc — send a sub-seller's KYC again, after a
     * rejection or to complete it.
     *
     * @throws \Suqo\Exception\SuqoError
     */
    public function resubmitKyc(
        string $id,
        SubSellerKycParams $params,
        ?Cancellation $cancellation = null,
    ): SubSeller {
        $response = $this->transport->requestMultipart(
            'PATCH',
            Endpoints::subSellerKyc($id),
            $params->toWire(),
            $cancellation,
        );

        return SubSeller::fromWire($response->object());
    }
}
