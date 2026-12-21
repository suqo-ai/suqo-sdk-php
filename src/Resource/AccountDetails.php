<?php

declare(strict_types=1);

namespace Suqo\Resource;

use Suqo\Cancellation;
use Suqo\Endpoints;
use Suqo\Model\AccountDetails as AccountDetailsModel;

/**
 * The account a request runs as, with the details it was registered with.
 *
 * Hung off the client as `accountDetails`, because `$suqo->account` already
 * reads the bound `Suqo-Account` id (Naming Map §11).
 */
final class AccountDetails extends AbstractResource
{
    /**
     * GET account. With your key alone it is your own account; on a
     * {@see \Suqo\SuqoClient::withAccount()} client it is that sub-seller's.
     *
     * Works whatever the KYC status, so a rejected sub-seller can read why in
     * `kyc->rejectionReason`. An account you don't act for throws
     * {@see \Suqo\Exception\PermissionDeniedError}.
     *
     * @throws \Suqo\Exception\SuqoError
     */
    public function retrieve(?Cancellation $cancellation = null): AccountDetailsModel
    {
        $response = $this->transport->request(
            'GET',
            Endpoints::ACCOUNT,
            null,
            [],
            $cancellation,
        );

        return AccountDetailsModel::fromWire($response->object());
    }
}
