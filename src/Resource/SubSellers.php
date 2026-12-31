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
use Suqo\Model\SubSellerMdr;
use Suqo\Model\SubSellerRegistration;
use Suqo\Pagination;
use Suqo\Params\RegisterSubSellerParams;
use Suqo\Params\ResubmitSubSellerKycParams;
use Suqo\Params\UpdateSubSellerMdrParams;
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
     * GET sub-sellers/{user_public_id}/mdr — your MDR (merchant discount rate)
     * on one sub-seller's BYOP payments. Both fields are null when no MDR is set.
     *
     * Needs a verified KYC on your account. A sub-seller you don't act for,
     * or one that is deactivated, throws {@see \Suqo\Exception\NotFoundError}.
     *
     * @param string $subSellerId The sub-seller's `usr_…` id.
     *
     * @throws \Suqo\Exception\SuqoError
     */
    public function retrieveMdr(string $subSellerId, ?Cancellation $cancellation = null): SubSellerMdr
    {
        $this->assertOwnAccount('retrieveMdr');

        $response = $this->transport->request(
            'GET',
            Endpoints::subSellerMdr($subSellerId),
            null,
            [],
            $cancellation,
        );

        return SubSellerMdr::fromWire($response->object());
    }

    /**
     * PATCH sub-sellers/{user_public_id}/mdr — set, change or clear your MDR
     * on one sub-seller's BYOP payments. Only the fields you set are sent.
     *
     * The type doesn't have to match the SUQO fee's. A percent is at most 100,
     * the value isn't converted when only the type changes, and the saved MDR has both fields set or both null
     * ({@see UpdateSubSellerMdrParams::clear()}). A refusal throws
     * {@see \Suqo\Exception\ValidationError}: keyed on `mdr_type` or
     * `mdr_value`, or under `non_field_errors` for the pair and 100% rules.
     * A change applies to later payments only.
     *
     * @param string $subSellerId The sub-seller's `usr_…` id.
     *
     * @throws SuqoConfigError When $params sets nothing, before any request.
     * @throws \Suqo\Exception\SuqoError
     */
    public function updateMdr(
        string $subSellerId,
        UpdateSubSellerMdrParams $params,
        ?Cancellation $cancellation = null,
    ): SubSellerMdr {
        $this->assertOwnAccount('updateMdr');

        $body = $params->toWire();
        if ($body === []) {
            throw new SuqoConfigError('subSellers->updateMdr() needs mdrType, mdrValue or both.');
        }

        $response = $this->transport->request(
            'PATCH',
            Endpoints::subSellerMdr($subSellerId),
            $body,
            [],
            $cancellation,
        );

        return SubSellerMdr::fromWire($response->object());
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
