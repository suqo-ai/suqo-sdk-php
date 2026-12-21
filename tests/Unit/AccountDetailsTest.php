<?php

declare(strict_types=1);

namespace Suqo\Tests\Unit;

use Suqo\Exception\PermissionDeniedError;
use Suqo\Model\AccountDetails as AccountDetailsModel;
use Suqo\Resource\AccountDetails;
use Suqo\SuqoClient;
use Suqo\Tests\Support\MockHttpClient;
use Suqo\Tests\Support\TransportTestCase;

/**
 * Account details — `GET /account/`.
 */
final class AccountDetailsTest extends TransportTestCase
{
    public function testRetrieveReturnsTheAccountDetailsModel(): void
    {
        $client = (new MockHttpClient())->pushJson(200, ['id' => 'usr_8c1d2e3f4']);

        self::assertInstanceOf(AccountDetailsModel::class, (new AccountDetails($this->transport($client)))->retrieve());
    }

    public function testRetrieveHitsItsRoute(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record());

        (new AccountDetails($this->transport($client)))->retrieve();

        self::assertStringEndsWith('/api/v1/account/', $client->lastRequest()->url);
    }

    public function testRetrieveIsAGetWithNoBody(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record());

        (new AccountDetails($this->transport($client)))->retrieve();

        self::assertSame(['GET', null], [$client->lastRequest()->method, $client->lastRequest()->body]);
    }

    public function testDecodesTheSubSellerFields(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record());

        $account = (new AccountDetails($this->transport($client)))->retrieve();

        self::assertSame(['usr_8c1d2e3f4', 'KYC_RE_VERIFICATION'], [$account->id, $account->kyc?->status]);
    }

    public function testDecodesTheRegistrationFields(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record());

        $account = (new AccountDetails($this->transport($client)))->retrieve();

        self::assertSame(
            ['9841000100', 'Sita Sharma', 'Thamel, Kathmandu', 'PAN', '601234567', 'https://cdn.suqo.ai/logo.png'],
            [$account->phone, $account->contactPersonName, $account->businessAddress, $account->taxDocumentType, $account->number, $account->businessLogo],
        );
    }

    public function testDecodesTheRegistrationDocumentLink(): void
    {
        $client = (new MockHttpClient())->pushJson(200, self::record());

        $document = (new AccountDetails($this->transport($client)))->retrieve()->registrationDocument;

        self::assertSame(['application/pdf', 'registration.pdf'], [$document?->contentType, $document?->fileName]);
    }

    public function testAMissingDocumentAndLogoReadAsNull(): void
    {
        $client = (new MockHttpClient())->pushJson(200, ['registration_document' => null, 'business_logo' => null] + self::record());

        $account = (new AccountDetails($this->transport($client)))->retrieve();

        self::assertSame([null, null], [$account->registrationDocument, $account->businessLogo]);
    }

    public function testRunsAsTheBoundSubSeller(): void
    {
        $http = (new MockHttpClient())->pushJson(200, self::record());

        (new SuqoClient(apiKey: self::KEY, httpClient: $http))->withAccount('usr_8c1d2e3f4')->accountDetails->retrieve();

        self::assertSame('usr_8c1d2e3f4', $http->lastRequest()->headers['Suqo-Account'] ?? null);
    }

    public function testAnAccountYouDontActForIsAPermissionError(): void
    {
        $client = (new MockHttpClient())->pushJson(403, ['detail' => 'No access to this account.']);

        $this->expectException(PermissionDeniedError::class);

        (new AccountDetails($this->transport($client)))->retrieve();
    }

    public function testTheResourceIsWiredOntoTheClient(): void
    {
        self::assertInstanceOf(
            AccountDetails::class,
            (new SuqoClient(apiKey: self::KEY, httpClient: new MockHttpClient()))->accountDetails,
        );
    }

    /** @return array<string, mixed> */
    private static function record(): array
    {
        return [
            'id' => 'usr_8c1d2e3f4',
            'email' => 'tea@example.com',
            'legal_business_name' => 'Himalayan Tea Pvt. Ltd.',
            'kyc' => [
                'status' => 'KYC_RE_VERIFICATION',
                'rejection_reason' => 'The PAN document is unreadable.',
                'resubmitted_at' => null,
                'verified_at' => null,
            ],
            'created_at' => '2026-07-03T10:15:00Z',
            'phone' => '9841000100',
            'contact_person_name' => 'Sita Sharma',
            'business_address' => 'Thamel, Kathmandu',
            'tax_document_type' => 'PAN',
            'number' => '601234567',
            'business_logo' => 'https://cdn.suqo.ai/logo.png',
            'registration_document' => [
                'url' => 'https://cdn.suqo.ai/signed/registration.pdf?sig=abc',
                'content_type' => 'application/pdf',
                'file_name' => 'registration.pdf',
            ],
        ];
    }
}
